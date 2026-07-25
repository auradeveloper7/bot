<?php

namespace Tests\Feature\Platform;

use App\Billing\StoreSubscriptionService;
use App\Billing\SubscriptionPlanService;
use App\Enums\EntitlementStatus;
use App\Enums\StoreMembershipStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\StoreMembership;
use App\Models\StoreSubscription;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSubscriptionLifecycleHttpTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private StoreSubscriptionService $subscriptions;

    private SubscriptionPlanService $plans;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);

        $this->stores = app(StoreProvisioningService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_platform_admin_list_includes_dates_and_activation_source(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$pending] = $this->makePendingSubscription($platform, 'list-plan');

        $this->actingAs($platform)
            ->get(route('platform.subscriptions.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Subscriptions/Index')
                ->has('subscriptions', 1)
                ->where('subscriptions.0.id', $pending->id)
                ->where('subscriptions.0.status', SubscriptionStatus::Pending->value)
                ->where('subscriptions.0.starts_at', null)
                ->where('subscriptions.0.ends_at', null)
                ->where('subscriptions.0.activation_source', null));

        $this->actingAs($platform)
            ->post(route('platform.subscriptions.activate', $pending), [
                'trusted_source' => 'payment_service',
                'activation_source' => 'payment_service',
            ])
            ->assertRedirect(route('platform.subscriptions.index'));

        $active = $pending->fresh();
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertSame(
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
            $active->meta['activation_source'] ?? null,
        );

        $this->actingAs($platform)
            ->get(route('platform.subscriptions.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('subscriptions.0.status', SubscriptionStatus::Active->value)
                ->where(
                    'subscriptions.0.activation_source',
                    StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
                )
                ->has('subscriptions.0.starts_at')
                ->has('subscriptions.0.ends_at'));
    }

    public function test_activate_pending_and_resume_suspended_via_same_route(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$pending, $owner, $store] = $this->makePendingSubscription($platform, 'act-plan');

        $this->actingAs($platform)
            ->post(route('platform.subscriptions.activate', $pending))
            ->assertRedirect(route('platform.subscriptions.index'));

        $active = $pending->fresh();
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('status', EntitlementStatus::Active)
                ->count(),
        );

        $suspended = $this->subscriptions->suspend($owner, $active);
        $this->assertSame(SubscriptionStatus::Suspended, $suspended->status);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('status', EntitlementStatus::Suspended)
                ->count(),
        );

        $this->actingAs($platform)
            ->post(route('platform.subscriptions.activate', $suspended))
            ->assertRedirect(route('platform.subscriptions.index'));

        $resumed = $suspended->fresh();
        $this->assertSame(SubscriptionStatus::Active, $resumed->status);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('status', EntitlementStatus::Active)
                ->count(),
        );

        $count = StoreEntitlement::query()->where('store_id', $store->id)->count();

        $this->actingAs($platform)
            ->post(route('platform.subscriptions.activate', $resumed))
            ->assertRedirect(route('platform.subscriptions.index'));

        $this->assertSame(SubscriptionStatus::Active, $resumed->fresh()->status);
        $this->assertSame(
            $count,
            StoreEntitlement::query()->where('store_id', $store->id)->count(),
        );
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('status', EntitlementStatus::Active)
                ->count(),
        );
    }

    public function test_owner_store_admin_and_customer_cannot_activate_on_platform(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$pending, $owner, $store] = $this->makePendingSubscription($platform, 'deny-plan');

        $storeAdmin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $storeAdmin->id,
            'status' => StoreMembershipStatus::Active,
        ]);
        $customer = User::factory()->customer()->create();

        foreach ([$owner, $storeAdmin, $customer] as $user) {
            $this->actingAs($user)
                ->get(route('platform.subscriptions.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.subscriptions.activate', $pending), [
                    'activation_source' => 'platform_admin',
                ])
                ->assertForbidden();
        }

        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
    }

    /**
     * @return array{0: StoreSubscription, 1: User, 2: Store}
     */
    private function makePendingSubscription(User $platform, string $slug): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Sub HTTP '.$slug);

        $plan = $this->plans->create($platform, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 1000,
            'currency' => 'IRR',
            'trial_days' => 0,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => [],
            ],
        ]);
        $plan = $this->plans->publish($platform, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', [$slug]);

        $pending = $this->subscriptions->selectPlan($owner, $plan);

        return [$pending, $owner, $store];
    }
}
