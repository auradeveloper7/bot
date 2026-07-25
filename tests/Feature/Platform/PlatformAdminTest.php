<?php

namespace Tests\Feature\Platform;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Enums\EntitlementType;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Feature;
use App\Models\Product;
use App\Models\StoreEntitlement;
use App\Models\StoreTrialEligibility;
use App\Models\User;
use App\Platform\PlatformOverviewService;
use App\Platform\PlatformStoreAdminService;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private PlatformStoreAdminService $platformStores;

    private PlatformOverviewService $overview;

    private SubscriptionPlanService $plans;

    private StoreSubscriptionService $subscriptions;

    private StoreTrialService $trials;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->platformStores = app(PlatformStoreAdminService::class);
        $this->overview = app(PlatformOverviewService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->trials = app(StoreTrialService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_non_admins_cannot_access_platform_routes(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $customer = User::factory()->customer()->create();

        foreach ([$owner, $admin, $customer] as $user) {
            $this->actingAs($user)
                ->get(route('platform.overview'))
                ->assertForbidden();
        }
    }

    public function test_guest_cannot_access_platform_routes(): void
    {
        $this->get(route('platform.overview'))->assertRedirect();
    }

    public function test_platform_admin_sees_overview_counts(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        User::factory()->customer()->create();

        $active = $this->stores->createForOwner($owner, 'Active Shop');
        $active->status = StoreStatus::Active;
        $active->save();

        $suspended = $this->stores->createForOwner(
            User::factory()->storeOwner()->create(),
            'Suspended Shop',
        );
        $suspended->status = StoreStatus::Suspended;
        $suspended->save();

        Product::factory()->create(['store_id' => $active->id]);

        $counts = $this->overview->counts($platform);

        $this->assertSame(2, $counts['total_stores']);
        $this->assertSame(1, $counts['active_stores']);
        $this->assertSame(1, $counts['suspended_stores']);
        $this->assertSame(0, $counts['active_subscriptions']);
        $this->assertSame(0, $counts['active_trials']);
        $this->assertSame(1, $counts['total_products']);
        $this->assertSame(0, $counts['total_orders']);
        $this->assertSame(1, $counts['total_customers']);
        $this->assertArrayHasKey('active_templates', $counts);
        $this->assertArrayHasKey('active_features', $counts);
        $this->assertIsInt($counts['active_templates']);
        $this->assertIsInt($counts['active_features']);

        $recent = $this->overview->recentStores($platform);
        $this->assertCount(2, $recent);
        $this->assertSame($suspended->id, $recent[0]['id']);
        $this->assertSame($active->id, $recent[1]['id']);
        $this->assertArrayHasKey('owner_email', $recent[0]);
        $this->assertArrayHasKey('created_at', $recent[0]);

        $this->actingAs($platform)
            ->get(route('platform.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Overview')
                ->where('counts.total_stores', 2)
                ->where('counts.active_stores', 1)
                ->where('counts.suspended_stores', 1)
                ->where('counts.total_products', 1)
                ->where('counts.total_customers', 1)
                ->where('counts.active_templates', $counts['active_templates'])
                ->where('counts.active_features', $counts['active_features'])
                ->has('recent_stores', 2)
                ->where('recent_stores.0.id', $suspended->id)
                ->where('recent_stores.1.id', $active->id)
                ->missing('recent_activity'));
    }

    public function test_overview_recent_stores_empty_when_no_stores(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->assertSame([], $this->overview->recentStores($platform));

        $this->actingAs($platform)
            ->get(route('platform.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Overview')
                ->where('counts.total_stores', 0)
                ->has('recent_stores', 0));
    }

    public function test_non_admins_cannot_read_overview_service(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->expectException(AuthorizationException::class);
        $this->overview->counts($owner);
    }

    public function test_platform_admin_can_update_store_status(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Status Target');

        $this->actingAs($platform)
            ->post(route('platform.stores.status', $store), [
                'status' => StoreStatus::Suspended->value,
            ])
            ->assertRedirect(route('platform.stores.show', $store));

        $this->assertSame(StoreStatus::Suspended, $store->fresh()->status);
    }

    public function test_owner_cannot_post_store_status(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Owner Store');

        $this->actingAs($owner)
            ->post(route('platform.stores.status', $store), [
                'status' => StoreStatus::Active->value,
            ])
            ->assertForbidden();
    }

    public function test_platform_admin_gifts_entitlement_via_service(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Gift Store');
        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();

        $row = $this->platformStores->giftFeatureEntitlement($platform, $store, $feature);

        $this->assertSame(EntitlementType::Gifted, $row->type);
        $this->assertSame('platform_gift', $row->source);
        $this->assertTrue(
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', 'digital_delivery')
                ->exists(),
        );

        $other = $this->stores->createForOwner(
            User::factory()->storeOwner()->create(),
            'Gift Store 2',
        );

        $this->actingAs($platform)
            ->post(route('platform.entitlements.gift'), [
                'store_id' => $other->id,
                'feature_id' => $feature->id,
            ])
            ->assertRedirect(route('platform.entitlements.index'));

        $this->assertTrue(
            StoreEntitlement::query()
                ->where('store_id', $other->id)
                ->where('entitlement_key', 'digital_delivery')
                ->exists(),
        );
    }

    public function test_platform_admin_activates_pending_subscription(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Sub Store');

        $plan = $this->plans->create($platform, [
            'name' => 'Pro',
            'slug' => 'pro-plat',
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
        $this->plans->publish($platform, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['pro-plat']);

        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->assertSame(SubscriptionStatus::Pending, $pending->status);

        $this->actingAs($platform)
            ->post(route('platform.subscriptions.activate', $pending))
            ->assertRedirect(route('platform.subscriptions.index'));

        $this->assertSame(SubscriptionStatus::Active, $pending->fresh()->status);
    }

    public function test_platform_admin_resets_trial_eligibility(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Trial Store');

        StoreTrialEligibility::query()->updateOrCreate(
            ['store_id' => $store->id],
            [
                'can_start_trial' => false,
                'reset_at' => null,
                'reset_by_user_id' => null,
            ],
        );

        $this->actingAs($platform)
            ->post(route('platform.trials.reset-eligibility'), [
                'store_id' => $store->id,
            ])
            ->assertRedirect(route('platform.trials.index'));

        $elig = StoreTrialEligibility::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertTrue($elig->can_start_trial);
        $this->assertSame($platform->id, $elig->reset_by_user_id);
    }

    public function test_platform_admin_binds_rule_via_engine(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'product.max_products',
                'value' => '50',
            ])
            ->assertRedirect(route('platform.rules.index'));

        $effective = app(BusinessRuleEngine::class)
            ->effectiveValue('product.max_products', new EvaluationContext);

        $this->assertSame(50, $effective);
    }

    public function test_overview_counts_active_subscriptions_and_trials(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerA, 'Sub Count');
        $this->stores->createForOwner($ownerB, 'Trial Count');

        $plan = $this->plans->create($platform, [
            'name' => 'Count Plan',
            'slug' => 'count-plan',
            'billing_period' => 'monthly',
            'price_minor' => 500,
            'currency' => 'IRR',
            'trial_days' => 7,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => [],
                'rule_keys' => [],
            ],
        ]);
        $this->plans->publish($platform, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', ['count-plan']);

        $pending = $this->subscriptions->selectPlan($ownerA, $plan);
        $this->subscriptions->activate(
            $platform,
            $pending,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        $this->trials->start($ownerB, $plan);

        $counts = $this->overview->counts($platform);
        $this->assertSame(1, $counts['active_subscriptions']);
        $this->assertSame(1, $counts['active_trials']);
    }
}
