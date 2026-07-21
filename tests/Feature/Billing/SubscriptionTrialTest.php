<?php

namespace Tests\Feature\Billing;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\PlanStatus;
use App\Enums\StoreMembershipStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TrialStatus;
use App\Entitlements\EntitlementEvaluationService;
use App\Models\StoreEntitlement;
use App\Models\StoreMembership;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubscriptionTrialTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private SubscriptionPlanService $plans;

    private StoreSubscriptionService $subscriptions;

    private StoreTrialService $trials;

    private EntitlementEvaluationService $evaluator;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->trials = app(StoreTrialService::class);
        $this->evaluator = app(EntitlementEvaluationService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_platform_admin_creates_publishes_plan_with_integer_price(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $plan = $this->plans->create($admin, [
            'name' => 'Starter',
            'slug' => 'starter',
            'billing_period' => 'monthly',
            'price_minor' => 990000,
            'currency' => 'IRR',
            'trial_days' => 7,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => ['product.max_products'],
            ],
        ]);

        $this->assertSame(PlanStatus::Draft, $plan->status);
        $this->assertSame(990000, $plan->price_minor);
        $this->assertIsInt($plan->price_minor);

        $published = $this->plans->publish($admin, $plan);
        $this->assertSame(PlanStatus::Published, $published->status);
    }

    public function test_rejects_float_price_unknown_currency_and_bad_config(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        try {
            $this->plans->create($admin, [
                'name' => 'Bad',
                'slug' => 'bad',
                'billing_period' => 'monthly',
                'price_minor' => 10.5,
                'currency' => 'IRR',
                'configuration' => ['schema_version' => 1, 'feature_keys' => [], 'rule_keys' => []],
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('price_minor', $e->errors());
        }

        try {
            $this->plans->create($admin, [
                'name' => 'Euro',
                'slug' => 'euro',
                'billing_period' => 'yearly',
                'price_minor' => 100,
                'currency' => 'EUR',
                'configuration' => ['schema_version' => 1, 'feature_keys' => [], 'rule_keys' => []],
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('currency', $e->errors());
        }

        try {
            $this->plans->create($admin, [
                'name' => 'Cfg',
                'slug' => 'cfg',
                'billing_period' => 'monthly',
                'price_minor' => 1,
                'currency' => 'IRR',
                'configuration' => [
                    'schema_version' => 1,
                    'feature_keys' => ['not_a_feature'],
                    'rule_keys' => [],
                    'extra' => true,
                ],
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('configuration', $e->errors());
        }
    }

    public function test_owner_select_creates_pending_without_entitlements(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Pending Store');
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery'], ['product.max_products']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $sub = $this->subscriptions->selectPlan($owner, $plan);

        $this->assertSame(SubscriptionStatus::Pending, $sub->status);
        $this->assertNull($sub->starts_at);
        $this->assertNull($sub->ends_at);
        $this->assertNull($sub->activated_by_user_id);
        $this->assertFalse($this->evaluator->isActive($store, 'digital_delivery'));
        $this->assertFalse($this->evaluator->isActive($store, 'product.max_products'));
        $this->assertSame(
            0,
            StoreEntitlement::query()->where('store_id', $store->id)->count(),
        );
    }

    public function test_owner_cannot_activate_subscription(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Owner Block');
        $plan = $this->createPublishedPlan($admin, 'starter', ['order_notes']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $sub = $this->subscriptions->selectPlan($owner, $plan);

        try {
            $this->subscriptions->activate(
                $owner,
                $sub,
                StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
            );
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->assertSame(SubscriptionStatus::Pending, $sub->fresh()->status);
    }

    public function test_platform_trusted_activation_grants_entitlements_once(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Trusted Act');
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery'], ['product.max_products']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->assertFalse($this->evaluator->isActive($store, 'digital_delivery'));

        $active = $this->subscriptions->activate(
            $admin,
            $pending,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertSame($admin->id, $active->activated_by_user_id);
        $this->assertSame(
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
            $active->meta['activation_source'] ?? null,
        );
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));
        $this->assertTrue($this->evaluator->isActive($store, 'product.max_products'));

        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('status', EntitlementStatus::Active)
                ->count(),
        );

        $ent = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'digital_delivery')
            ->first();
        $this->assertSame(EntitlementType::Subscription, $ent->type);

        // Idempotent second activation.
        $again = $this->subscriptions->activate(
            $admin,
            $active,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );
        $this->assertSame($active->id, $again->id);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->where('status', EntitlementStatus::Active)
                ->count(),
        );

        $this->subscriptions->cancel($owner, $again);
        $this->assertFalse($this->evaluator->isActive($store, 'digital_delivery'));
    }

    public function test_store_admin_and_customer_cannot_activate_or_select(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Roles');
        $plan = $this->createPublishedPlan($admin, 'starter', ['order_notes']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);

        $storeAdmin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $storeAdmin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        try {
            $this->subscriptions->activate(
                $storeAdmin,
                $pending,
                StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
            );
            $this->fail('Expected AuthorizationException for store admin');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $customer = User::factory()->customer()->create();
        try {
            $this->subscriptions->activate(
                $customer,
                $pending,
                StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
            );
            $this->fail('Expected AuthorizationException for customer');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->actingAs($storeAdmin)
            ->post(route('store.billing.plans.select'), ['plan_id' => $plan->id])
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('store.billing.plans'))
            ->assertForbidden();
    }

    public function test_payment_source_activates_via_service_and_http_activate_removed(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Pay Source');
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);

        $active = $this->subscriptions->activate(
            $owner,
            $pending,
            StoreSubscriptionService::SOURCE_PAYMENT_SERVICE,
        );

        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertSame(
            StoreSubscriptionService::SOURCE_PAYMENT_SERVICE,
            $active->meta['activation_source'] ?? null,
        );
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));

        $this->actingAs($owner)
            ->post('/store/billing/subscription/activate', [
                'subscription_id' => $pending->id,
                'status' => 'active',
                'trusted_source' => 'platform_admin',
            ])
            ->assertNotFound();
    }

    public function test_owner_can_replace_pending_and_cancel(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Replace');
        $planA = $this->createPublishedPlan($admin, 'starter', []);
        $planB = $this->createPublishedPlan($admin, 'pro', []);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter', 'pro']);

        $first = $this->subscriptions->selectPlan($owner, $planA);
        $second = $this->subscriptions->selectPlan($owner, $planB);

        $this->assertSame(SubscriptionStatus::Cancelled, $first->fresh()->status);
        $this->assertSame(SubscriptionStatus::Pending, $second->status);
        $this->assertSame($planB->id, $second->subscription_plan_id);

        $this->subscriptions->cancel($owner, $second);
        $this->assertSame(SubscriptionStatus::Cancelled, $second->fresh()->status);
    }

    public function test_prevents_select_when_active_and_archived_plan(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'One Sub');
        $plan = $this->createPublishedPlan($admin, 'starter', ['order_notes']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->subscriptions->activate($admin, $pending, StoreSubscriptionService::SOURCE_PLATFORM_ADMIN);

        try {
            $this->subscriptions->selectPlan($owner, $plan);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('subscription', $e->errors());
        }

        $other = $this->createPublishedPlan($admin, 'pro', []);
        $this->plans->archive($admin, $other);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter', 'pro']);

        try {
            $this->subscriptions->selectPlan($owner, $other->fresh());
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('plan', $e->errors());
        }
    }

    public function test_trial_grants_entitlements_and_one_per_store_with_admin_reset(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Trial Store');
        $this->bindings->bindPlatform('trial.capability_pack', ['digital_delivery']);
        $this->bindings->bindPlatform('trial.duration_days', 3);

        $trial = $this->trials->start($owner);
        $this->assertSame(TrialStatus::Active, $trial->status);
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));

        $ent = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'digital_delivery')
            ->first();
        $this->assertSame(EntitlementType::Trial, $ent->type);
        $this->assertNotNull($ent->ends_at);

        $this->trials->cancel($owner, $trial);
        $this->assertFalse($this->evaluator->isActive($store, 'digital_delivery'));

        try {
            $this->trials->start($owner);
            $this->fail('Expected ValidationException for second trial');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('trial', $e->errors());
        }

        $this->trials->resetEligibility($admin, $store);
        $again = $this->trials->start($owner);
        $this->assertSame(TrialStatus::Active, $again->status);
    }

    public function test_trial_expiry_syncs_entitlements(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Expire Trial');
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('trial.duration_days', 1);

        $trial = $this->trials->start($owner);
        $trial->ends_at = now()->subMinute();
        $trial->save();

        $this->trials->syncExpiredForStore($store);
        $this->assertSame(TrialStatus::Expired, $trial->fresh()->status);
        $this->assertFalse($this->evaluator->isActive($store, 'order_notes'));
    }

    public function test_tenant_isolation_and_owner_pages(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerA, 'A');
        $this->stores->createForOwner($ownerB, 'B');
        $plan = $this->createPublishedPlan($admin, 'starter', ['order_notes']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $pending = $this->subscriptions->selectPlan($ownerA, $plan);
        $sub = $this->subscriptions->activate(
            $admin,
            $pending,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        try {
            $this->subscriptions->cancel($ownerB, $sub);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->actingAs($ownerA)->get(route('store.billing.plans'))->assertOk();
        $this->actingAs($ownerA)->get(route('store.billing.subscription'))->assertOk();
        $this->actingAs($ownerA)->get(route('store.billing.trial'))->assertOk();
        $this->actingAs($ownerA)
            ->from(route('store.billing.plans'))
            ->post(route('store.billing.plans.select'), ['plan_id' => $plan->id])
            ->assertRedirect(route('store.billing.plans'))
            ->assertSessionHasErrors('subscription');
    }

    public function test_non_admin_cannot_manage_plans(): void
    {
        $owner = User::factory()->storeOwner()->create();

        try {
            $this->plans->create($owner, [
                'name' => 'Nope',
                'slug' => 'nope',
                'billing_period' => 'monthly',
                'price_minor' => 1,
                'currency' => 'IRR',
                'configuration' => ['schema_version' => 1, 'feature_keys' => [], 'rule_keys' => []],
            ]);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }

    /**
     * @param  list<string>  $featureKeys
     * @param  list<string>  $ruleKeys
     */
    private function createPublishedPlan(
        User $admin,
        string $slug,
        array $featureKeys,
        array $ruleKeys = [],
    ): \App\Models\SubscriptionPlan {
        $plan = $this->plans->create($admin, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 50000,
            'currency' => 'IRR',
            'trial_days' => 0,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => $featureKeys,
                'rule_keys' => $ruleKeys,
            ],
        ]);

        return $this->plans->publish($admin, $plan);
    }
}
