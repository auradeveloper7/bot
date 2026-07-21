<?php

namespace Tests\Feature\Referral;

use App\Enums\ReferralStatus;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Models\CustomerReward;
use App\Models\Referral;
use App\Models\ReferralReward;
use App\Models\StoreEntitlement;
use App\Models\StoreFeature;
use App\Models\StoreMembership;
use App\Models\User;
use App\Referral\ReferralService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReferralFoundationTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ReferralService $referrals;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->referrals = app(ReferralService::class);
    }

    public function test_owner_configures_program_admin_view_only(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Ref Store');
        $store->status = StoreStatus::Active;
        $store->save();

        $this->actingAs($owner)->get(route('store.referrals.settings'))->assertOk();
        $this->actingAs($owner)->get(route('store.referrals.rewards'))->assertOk();
        $this->actingAs($owner)->get(route('store.referrals.history'))->assertOk();

        $reward = [
            'schema_version' => 1,
            'target' => 'feature_entitlement',
            'key' => 'digital_delivery',
            'duration_days' => 30,
        ];
        $rewardB = [
            'schema_version' => 1,
            'target' => 'feature_access',
            'key' => 'order_notes',
            'duration_days' => 14,
        ];

        $this->actingAs($owner)->put(route('store.referrals.rewards.update'), [
            'reward_referrer' => $reward,
            'reward_referred_customer' => $rewardB,
        ])->assertRedirect(route('store.referrals.rewards'));

        $this->actingAs($owner)->put(route('store.referrals.settings.update'), [
            'enabled' => true,
            'allow_self_referral' => false,
            'description' => 'Invite friends',
        ])->assertRedirect(route('store.referrals.settings'));

        $program = $this->referrals->programForStore($store);
        $this->assertTrue($program->enabled);
        $this->assertSame('digital_delivery', $program->reward_referrer['key']);
        $this->assertSame('feature_access', $program->reward_referred_customer['target']);

        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $this->actingAs($admin)->get(route('store.referrals.settings'))->assertOk();
        $this->actingAs($admin)->get(route('store.referrals.history'))->assertOk();
        $this->actingAs($admin)->put(route('store.referrals.settings.update'), [
            'enabled' => false,
        ])->assertForbidden();
    }

    public function test_referrer_store_side_creates_entitlement_referred_creates_customer_reward(): void
    {
        [$owner, $store] = $this->enabledProgram();

        $referrer = User::factory()->customer()->create();
        $referred = User::factory()->customer()->create();

        $codeA = $this->referrals->ensureCodeForCustomer($store, $referrer);
        $codeB = $this->referrals->ensureCodeForCustomer($store, $referrer);
        $this->assertSame($codeA->id, $codeB->id);

        $otherOwner = User::factory()->storeOwner()->create();
        $otherStore = $this->stores->createForOwner($otherOwner, 'Other');
        $otherStore->status = StoreStatus::Active;
        $otherStore->save();
        $codeOther = $this->referrals->ensureCodeForCustomer($otherStore, $referrer);
        $this->assertNotSame($codeA->id, $codeOther->id);

        $featuresBefore = StoreFeature::query()->where('store_id', $store->id)->count();

        $referral = $this->referrals->applyCode($referred, $store, $codeA->code);

        $this->assertSame(ReferralStatus::Rewarded, $referral->status);
        $this->assertSame(2, ReferralReward::query()->where('referral_id', $referral->id)->count());

        $referrerReward = ReferralReward::query()
            ->where('referral_id', $referral->id)
            ->where('side', 'referrer')
            ->firstOrFail();
        $referredReward = ReferralReward::query()
            ->where('referral_id', $referral->id)
            ->where('side', 'referred')
            ->firstOrFail();

        $this->assertNotNull($referrerReward->store_entitlement_id);
        $this->assertNull($referrerReward->customer_reward_id);
        $this->assertNull($referredReward->store_entitlement_id);
        $this->assertNotNull($referredReward->customer_reward_id);

        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('source', 'referral_reward')
                ->count(),
        );
        $this->assertSame(
            0,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'order_notes')
                ->where('source', 'referral_reward')
                ->count(),
        );
        $this->assertSame(
            1,
            CustomerReward::query()
                ->where('store_id', $store->id)
                ->where('user_id', $referred->id)
                ->where('reward_key', 'order_notes')
                ->count(),
        );
        $this->assertSame(
            0,
            CustomerReward::query()
                ->where('user_id', $referrer->id)
                ->where('store_id', $store->id)
                ->count(),
        );

        // Customer rewards never create StoreEntitlement/StoreFeature for the customer key.
        $this->assertGreaterThanOrEqual($featuresBefore, StoreFeature::query()->where('store_id', $store->id)->count());
        $this->assertFalse(
            StoreFeature::query()
                ->where('store_id', $store->id)
                ->whereHas('feature', fn ($q) => $q->where('key', 'order_notes'))
                ->exists(),
        );

        // Cross-store code rejected
        try {
            $this->referrals->applyCode(
                User::factory()->customer()->create(),
                $store,
                $codeOther->code,
            );
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }

        // Duplicate apply is idempotent when already rewarded
        $again = $this->referrals->applyCode($referred, $store, $codeA->code);
        $this->assertSame($referral->id, $again->id);
        $this->assertSame(1, Referral::query()->where('store_id', $store->id)->count());
        $this->assertSame(2, ReferralReward::query()->where('referral_id', $referral->id)->count());
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('source', 'referral_reward')
                ->count(),
        );
        $this->assertSame(
            1,
            CustomerReward::query()
                ->where('store_id', $store->id)
                ->where('user_id', $referred->id)
                ->count(),
        );
    }

    public function test_customer_cannot_view_another_customers_rewards(): void
    {
        [$owner, $store] = $this->enabledProgram();
        $referrer = User::factory()->customer()->create();
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();
        $code = $this->referrals->ensureCodeForCustomer($store, $referrer);
        $this->referrals->applyCode($customerA, $store, $code->code);

        $this->actingAs($customerA)
            ->get(route('customer.rewards.index', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Referrals/MyRewards')
                ->has('rewards', 1));

        $this->actingAs($customerB)
            ->get(route('customer.rewards.index', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Referrals/MyRewards')
                ->has('rewards', 0));
    }

    public function test_cross_store_reward_access_is_isolated(): void
    {
        [$owner, $store] = $this->enabledProgram();
        $otherOwner = User::factory()->storeOwner()->create();
        $otherStore = $this->stores->createForOwner($otherOwner, 'Other Shop');
        $otherStore->status = StoreStatus::Active;
        $otherStore->save();

        $referrer = User::factory()->customer()->create();
        $referred = User::factory()->customer()->create();
        $code = $this->referrals->ensureCodeForCustomer($store, $referrer);
        $this->referrals->applyCode($referred, $store, $code->code);

        $this->actingAs($referred)
            ->get(route('customer.rewards.index', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('rewards', 1));

        $this->actingAs($referred)
            ->get(route('customer.rewards.index', $otherStore))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('rewards', 0));
    }

    public function test_self_referral_blocked_by_default(): void
    {
        [$owner, $store] = $this->enabledProgram();
        $user = User::factory()->customer()->create();
        $code = $this->referrals->ensureCodeForCustomer($store, $user);

        try {
            $this->referrals->applyCode($user, $store, $code->code);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }
    }

    public function test_customer_http_apply_once(): void
    {
        [$owner, $store] = $this->enabledProgram();
        $referrer = User::factory()->customer()->create();
        $referred = User::factory()->customer()->create();
        $code = $this->referrals->ensureCodeForCustomer($store, $referrer);

        $this->actingAs($referred)
            ->get(route('customer.referrals.show', $store))
            ->assertOk();

        $this->actingAs($referred)
            ->post(route('customer.referrals.apply', $store), ['code' => $code->code])
            ->assertRedirect(route('customer.referrals.show', $store));

        $this->assertSame(1, Referral::query()->where('referred_user_id', $referred->id)->count());
        $this->assertSame(
            ReferralStatus::Rewarded,
            Referral::query()->where('referred_user_id', $referred->id)->first()->status,
        );
        $this->assertSame(
            1,
            CustomerReward::query()->where('user_id', $referred->id)->where('store_id', $store->id)->count(),
        );
    }

    public function test_rejects_unknown_reward_target_key(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Bad Reward');
        $store->status = StoreStatus::Active;
        $store->save();

        $this->expectException(ValidationException::class);
        $this->referrals->updateProgramForActor($owner, [
            'reward_referrer' => [
                'schema_version' => 1,
                'target' => 'feature_entitlement',
                'key' => 'not_a_real_feature',
            ],
        ]);
    }

    /**
     * @return array{0: User, 1: \App\Models\Store}
     */
    private function enabledProgram(): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Live Ref');
        $store->status = StoreStatus::Active;
        $store->save();

        $this->referrals->updateProgram($store, [
            'enabled' => true,
            'allow_self_referral' => false,
            'description' => 'V1',
            'reward_referrer' => [
                'schema_version' => 1,
                'target' => 'feature_entitlement',
                'key' => 'digital_delivery',
                'duration_days' => 30,
            ],
            'reward_referred_customer' => [
                'schema_version' => 1,
                'target' => 'feature_access',
                'key' => 'order_notes',
                'duration_days' => 14,
            ],
        ]);

        return [$owner, $store];
    }
}
