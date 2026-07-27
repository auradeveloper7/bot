<?php

namespace Tests\Feature\Owner;

use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Enums\Role;
use App\Enums\StockMode;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\StoreMembership;
use App\Models\SubscriptionPlan;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Owner\OwnerSetupWizardProgressResolver;
use App\Rules\RuleBindingService;
use App\Templates\TemplateAssignmentService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OwnerSetupWizardTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private OwnerSetupWizardProgressResolver $wizard;

    private SubscriptionPlanService $plans;

    private StoreTrialService $trials;

    private RuleBindingService $bindings;

    private ProductCatalogService $catalog;

    private TemplateAssignmentService $templates;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->wizard = app(OwnerSetupWizardProgressResolver::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->trials = app(StoreTrialService::class);
        $this->bindings = app(RuleBindingService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->templates = app(TemplateAssignmentService::class);
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function publishPlan(User $admin, string $slug, array $featureKeys = ['order_notes']): SubscriptionPlan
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
        $this->bindings->bindPlatform('trial.capability_pack', $featureKeys);
        $this->bindings->bindPlatform('trial.duration_days', 14);

        return $published;
    }

    private function makeReadyOwner(): User
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Ready Shop');
        $this->publishPlan($admin, 'wizard-ready-plan');
        $this->trials->start($owner);
        $this->templates->assignForActor($owner, Template::query()->where('slug', 'aura-classic')->firstOrFail());
        $store->forceFill([
            'support_phone' => '09120000000',
            'card_to_card_number' => '6037991234567890',
            'card_to_card_holder_name' => 'Owner Name',
            'status' => StoreStatus::Active,
        ])->save();
        TelegramBot::factory()->create([
            'store_id' => $store->id,
            'connection_status' => TelegramBotConnectionStatus::Connected,
            'webhook_synced_at' => now(),
            'menu_button_synced_at' => now(),
        ]);
        $this->catalog->createCategory($owner, ['name' => 'عمومی', 'slug' => 'general']);
        $product = $this->catalog->create($owner, [
            'name' => 'محصول آماده',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Unlimited->value,
        ]);
        $this->catalog->publish($owner, $product);

        return $owner->fresh();
    }

    public function test_owner_without_store_enters_setup_on_store_step(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->get(route('owner.setup'))
            ->assertRedirect(route('owner.setup.show', ['step' => 'store']));

        $this->actingAs($owner)
            ->get(route('owner.setup.show', ['step' => 'store']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Setup/Wizard')
                ->where('step', 'store')
                ->where('wizard.current_step', 'store')
                ->where('wizard.ready', false)
                ->where('wizard.completed_count', 1)
                ->where('wizard.steps.0.key', 'register')
                ->where('wizard.steps.0.complete', true)
                ->where('wizard.steps.1.key', 'store')
                ->where('wizard.steps.1.complete', false)
                ->where('wizard.steps.2.locked', true)
            );
    }

    public function test_incomplete_owner_is_sent_to_current_wizard_step_after_login(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Partial Shop');

        $progress = $this->wizard->forActor($owner->fresh());
        $this->assertNotNull($progress);
        $this->assertSame('template', $progress['current_step']);

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('owner.setup.show', ['step' => 'template'], absolute: false));
    }

    public function test_completed_owner_lands_on_dashboard_after_login(): void
    {
        $owner = $this->makeReadyOwner();
        $progress = $this->wizard->forActor($owner);
        $this->assertTrue($progress['ready']);

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('owner.dashboard', absolute: false));
    }

    public function test_store_staff_cannot_access_owner_setup_wizard(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Staff Shop');
        $staff = User::factory()->storeAdmin()->create(['email_verified_at' => now()]);
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $staff->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $this->actingAs($staff)
            ->get(route('owner.setup'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('owner.setup.show', ['step' => 'store']))
            ->assertForbidden();
    }

    public function test_platform_admin_and_customer_keep_previous_home_redirects(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $customer = User::factory()->customer()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->post('/logout');

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_refresh_keeps_current_step_from_live_progress(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Refresh Shop');

        $this->actingAs($owner)
            ->get(route('owner.setup.show', ['step' => 'template']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('step', 'template')
                ->where('wizard.current_step', 'template')
            );

        $this->actingAs($owner)
            ->get(route('owner.setup'))
            ->assertRedirect(route('owner.setup.show', ['step' => 'template']));
    }

    public function test_locked_future_step_redirects_to_current_step(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Locked Shop');

        $this->actingAs($owner)
            ->get(route('owner.setup.show', ['step' => 'billing']))
            ->assertRedirect(route('owner.setup.show', ['step' => 'template']));
    }

    public function test_existing_owner_pages_remain_reachable_during_setup(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Pages Shop');

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('owner.onboarding'))
            ->assertRedirect(route('owner.dashboard'));

        $this->actingAs($owner)
            ->get(route('owner.settings.edit'))
            ->assertOk();
    }

    public function test_staff_login_still_goes_to_owner_dashboard(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Admin Home Shop');
        $staff = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $staff->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('owner.dashboard', absolute: false));
    }

    public function test_tenant_isolation_summary_only_exposes_owned_store(): void
    {
        $ownerA = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($ownerA, 'Shop A');
        $this->stores->createForOwner($ownerB, 'Shop B');

        $payload = $this->wizard->forActor($ownerA->fresh());
        $this->assertNotNull($payload);
        $this->assertSame('Shop A', $payload['store']['name']);
        $this->assertNotSame('Shop B', $payload['store']['name']);
    }

    public function test_non_owner_roles_are_not_eligible_for_wizard_progress(): void
    {
        $staff = User::factory()->storeAdmin()->create();
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->platformAdmin()->create();

        $this->assertNull($this->wizard->forActor($staff));
        $this->assertNull($this->wizard->forActor($customer));
        $this->assertNull($this->wizard->forActor($admin));
        $this->assertFalse($staff->hasRole(Role::StoreOwner));
    }
}
