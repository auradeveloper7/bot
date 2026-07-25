<?php

namespace Tests\Feature\Owner;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Enums\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OwnerBillingDashboardTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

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
        $this->plans = app(SubscriptionPlanService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->trials = app(StoreTrialService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function publishPlan(User $admin, string $slug, array $featureKeys = ['digital_delivery']): SubscriptionPlan
    {
        $plan = $this->plans->create($admin, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 500000,
            'currency' => 'IRR',
            'trial_days' => 7,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => $featureKeys,
                'rule_keys' => [],
            ],
        ]);

        $published = $this->plans->publish($admin, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', [$slug]);

        return $published;
    }

    public function test_owner_without_subscription_sees_none_state_and_select_plan_cta(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'No Sub Shop');

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Dashboard')
                ->where('billing.state', 'none')
                ->where('billing.message', 'هنوز اشتراکی برای این فروشگاه ثبت نشده است.')
                ->has('billing.ctas', 1)
                ->where('billing.ctas.0.label', 'انتخاب پلن')
                ->where('billing.ctas.0.href', route('store.billing.plans', absolute: false))
            );
    }

    public function test_owner_with_pending_subscription_sees_pending_state(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Pending Shop');
        $plan = $this->publishPlan($admin, 'pending-plan');
        $this->subscriptions->selectPlan($owner, $plan);

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Dashboard')
                ->where('billing.state', 'pending')
                ->where('billing.plan_name', $plan->name)
                ->where('billing.ctas.0.href', route('store.billing.subscription', absolute: false))
            );
    }

    public function test_owner_with_active_subscription_sees_plan_and_dates(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Active Shop');
        $plan = $this->publishPlan($admin, 'active-plan');
        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $active = $this->subscriptions->activate(
            $admin,
            $pending,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Dashboard')
                ->where('billing.state', 'active')
                ->where('billing.plan_name', $plan->name)
                ->where('billing.starts_at', $active->starts_at?->toIso8601String())
                ->where('billing.ends_at', $active->ends_at?->toIso8601String())
                ->where('billing.ctas.0.label', 'مشاهده اشتراک')
            );
    }

    public function test_owner_with_active_trial_sees_trial_state(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Trial Shop');
        $trial = $this->trials->start($owner, null);

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Dashboard')
                ->where('billing.state', 'trial')
                ->where('billing.starts_at', $trial->starts_at?->toIso8601String())
                ->where('billing.ends_at', $trial->ends_at?->toIso8601String())
                ->has('billing.ctas', 2)
                ->where('billing.ctas.0.href', route('store.billing.trial', absolute: false))
                ->where('billing.ctas.1.href', route('store.billing.plans', absolute: false))
            );
    }

    public function test_owner_only_sees_own_store_billing(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($ownerA, 'Shop A');
        $this->stores->createForOwner($ownerB, 'Shop B');
        $plan = $this->publishPlan($admin, 'iso-plan');
        $pending = $this->subscriptions->selectPlan($ownerA, $plan);
        $this->subscriptions->activate(
            $admin,
            $pending,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );

        $this->actingAs($ownerB)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('billing.state', 'none')
                ->where('store.name', 'Shop B')
            );
    }

    public function test_billing_pages_render_inside_owner_shell_props(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Shell Shop');

        $this->actingAs($owner)
            ->get(route('store.billing.plans'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Billing/Plans')
                ->where('storeName', 'Shell Shop')
                ->where('ownerName', $owner->name)
            );

        $this->actingAs($owner)
            ->get(route('store.billing.subscription'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Billing/Subscription')
                ->where('storeName', 'Shell Shop')
            );

        $this->actingAs($owner)
            ->get(route('store.billing.trial'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Billing/Trial')
                ->where('storeName', 'Shell Shop')
            );
    }

    public function test_owner_without_store_is_redirected_to_onboarding(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertRedirect(route('owner.onboarding'));
    }

    public function test_customer_cannot_access_owner_dashboard(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->get(route('owner.dashboard'))
            ->assertForbidden();
    }

    public function test_platform_admin_overview_still_works(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->get(route('platform.overview'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('platform.subscriptions.index'))
            ->assertOk();
    }

    public function test_owner_still_cannot_activate_subscription_directly(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'No Activate');
        $plan = $this->publishPlan($admin, 'no-activate');
        $pending = $this->subscriptions->selectPlan($owner, $plan);

        $this->assertFalse($owner->can('activateSubscription', $pending->store));

        $this->expectException(AuthorizationException::class);
        $this->subscriptions->activate(
            $owner,
            $pending,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );
    }

    public function test_owner_layout_billing_routes_are_reachable(): void
    {
        $owner = User::factory()->storeOwner()->create(['name' => 'Nav Owner']);
        $this->stores->createForOwner($owner, 'Nav Shop');

        foreach ([
            'store.billing.plans',
            'store.billing.subscription',
            'store.billing.trial',
        ] as $routeName) {
            $this->actingAs($owner)
                ->get(route($routeName))
                ->assertOk();
        }

        $this->assertTrue($owner->hasRole(Role::StoreOwner));
    }
}
