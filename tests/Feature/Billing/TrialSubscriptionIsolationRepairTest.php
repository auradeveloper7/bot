<?php

namespace Tests\Feature\Billing;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Entitlements\EntitlementEvaluationService;
use App\Entitlements\StoreEntitlementService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\SubscriptionStatus;
use App\Enums\TrialStatus;
use App\Models\StoreEntitlement;
use App\Models\StoreTrial;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TrialSubscriptionIsolationRepairTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private SubscriptionPlanService $plans;

    private StoreSubscriptionService $subscriptions;

    private StoreTrialService $trials;

    private StoreEntitlementService $entitlements;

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
        $this->entitlements = app(StoreEntitlementService::class);
        $this->evaluator = app(EntitlementEvaluationService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_active_subscription_blocks_trial_start(): void
    {
        [$admin, $owner, $store, $plan] = $this->seedActivatedSubscription(['digital_delivery']);

        $this->assertSame(SubscriptionStatus::Active, $this->subscriptions->currentForActor($owner)?->status);

        try {
            $this->trials->start($owner);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('trial', $e->errors());
        }

        $this->assertSame(0, StoreTrial::query()->where('store_id', $store->id)->count());
    }

    public function test_suspended_subscription_with_suspended_entitlements_blocks_trial_start(): void
    {
        [$admin, $owner, $store, $plan] = $this->seedActivatedSubscription(['digital_delivery']);
        $subscription = $this->subscriptions->currentForActor($owner);
        $this->subscriptions->suspend($owner, $subscription);

        try {
            $this->trials->start($owner);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('trial', $e->errors());
        }

        $this->assertSame(0, StoreTrial::query()->where('store_id', $store->id)->count());
    }

    public function test_cancelled_subscription_does_not_block_eligible_trial(): void
    {
        [$admin, $owner, $store] = $this->seedActivatedSubscription(['digital_delivery']);
        $subscription = $this->subscriptions->currentForActor($owner);
        $this->subscriptions->cancel($owner, $subscription);
        $this->trials->resetEligibility($admin, $store);
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);

        $trial = $this->trials->start($owner);

        $this->assertSame(TrialStatus::Active, $trial->status);
        $this->assertTrue($this->evaluator->isActive($store, 'order_notes'));
    }

    public function test_expired_subscription_does_not_block_eligible_trial(): void
    {
        [$admin, $owner, $store] = $this->seedActivatedSubscription(['digital_delivery']);
        $subscription = $this->subscriptions->currentForActor($owner);
        $subscription->ends_at = now()->subMinute();
        $subscription->save();
        $this->subscriptions->syncExpiredForStore($store);
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);

        $this->trials->resetEligibility($admin, $store);
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);

        $trial = $this->trials->start($owner);

        $this->assertSame(TrialStatus::Active, $trial->status);
        $this->assertTrue($this->evaluator->isActive($store, 'order_notes'));
    }

    public function test_trial_grant_does_not_overwrite_active_subscription_entitlement(): void
    {
        [$admin, $owner, $store] = $this->seedActivatedSubscription(['digital_delivery']);
        $subscription = $this->subscriptions->currentForActor($owner);

        $before = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'digital_delivery')
            ->firstOrFail();

        $this->entitlements->grantBillingBundle(
            actor: $owner,
            store: $store,
            featureKeys: ['digital_delivery'],
            ruleKeys: [],
            type: EntitlementType::Trial,
            source: 'trial_start',
            startsAt: now(),
            endsAt: now()->addDays(3),
            meta: ['trial_id' => 999, 'plan_id' => null],
        );

        $after = $before->fresh();
        $this->assertSame($before->id, $after->id);
        $this->assertSame(EntitlementType::Subscription, $after->type);
        $this->assertSame('subscription_activation', $after->source);
        $this->assertSame((int) $subscription->id, (int) ($after->meta['subscription_id'] ?? 0));
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));
    }

    public function test_trial_cancel_does_not_affect_subscription_entitlement_with_same_key(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Cancel Isolation');
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $trial = $this->trials->start($owner);
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->subscriptions->activate($admin, $pending, StoreSubscriptionService::SOURCE_PLATFORM_ADMIN);

        $subscriptionEntitlement = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'digital_delivery')
            ->firstOrFail();

        $this->trials->cancel($owner, $trial);

        $this->assertFalse($this->evaluator->isActive($store, 'order_notes'));
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));
        $this->assertSame(EntitlementType::Subscription, $subscriptionEntitlement->fresh()->type);
        $this->assertSame(EntitlementStatus::Active, $subscriptionEntitlement->fresh()->status);
    }

    public function test_trial_expiry_does_not_affect_subscription_entitlement_with_same_key(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Expire Isolation');
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['starter']);

        $trial = $this->trials->start($owner);
        $plan = $this->createPublishedPlan($admin, 'starter', ['digital_delivery']);
        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->subscriptions->activate($admin, $pending, StoreSubscriptionService::SOURCE_PLATFORM_ADMIN);

        $subscriptionEntitlement = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'digital_delivery')
            ->firstOrFail();

        $trial->ends_at = now()->subMinute();
        $trial->save();
        $this->trials->syncExpiredForStore($store);

        $this->assertFalse($this->evaluator->isActive($store, 'order_notes'));
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));
        $this->assertSame(EntitlementType::Subscription, $subscriptionEntitlement->fresh()->type);
        $this->assertSame(EntitlementStatus::Active, $subscriptionEntitlement->fresh()->status);
    }

    public function test_trial_only_entitlements_still_grant_and_expire_normally(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Trial Only');
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('trial.duration_days', 1);

        $trial = $this->trials->start($owner);
        $this->assertTrue($this->evaluator->isActive($store, 'order_notes'));

        $trial->ends_at = now()->subMinute();
        $trial->save();
        $this->trials->syncExpiredForStore($store);

        $this->assertSame(TrialStatus::Expired, $trial->fresh()->status);
        $this->assertFalse($this->evaluator->isActive($store, 'order_notes'));
    }

    /**
     * @param  list<string>  $featureKeys
     * @return array{0: User, 1: User, 2: \App\Models\Store, 3: \App\Models\SubscriptionPlan}
     */
    private function seedActivatedSubscription(array $featureKeys): array
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Sub Store');
        $plan = $this->createPublishedPlan($admin, 'starter-'.uniqid(), $featureKeys);
        $this->bindings->bindPlatform('subscription.plans_enabled', [$plan->slug]);

        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->subscriptions->activate($admin, $pending, StoreSubscriptionService::SOURCE_PLATFORM_ADMIN);

        return [$admin, $owner, $store, $plan];
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function createPublishedPlan(User $admin, string $slug, array $featureKeys): \App\Models\SubscriptionPlan
    {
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
                'rule_keys' => [],
            ],
        ]);

        return $this->plans->publish($admin, $plan);
    }
}
