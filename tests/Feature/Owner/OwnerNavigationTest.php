<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OwnerNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
    }

    /**
     * Owner navigation destinations that must exist and return 200 for store owners.
     *
     * @return list<string>
     */
    private function ownerNavRoutes(): array
    {
        return [
            'owner.dashboard',
            'owner.orders.index',
            'owner.products.index',
            'owner.categories.index',
            'owner.payments.index',
            'owner.settings.edit',
            'owner.telegram-bot.show',
            'store.templates.catalog',
            'store.features.catalog',
            'store.entitlements.index',
            'store.shipping.show',
            'store.referrals.settings',
            'store.billing.plans',
            'store.billing.subscription',
            'store.billing.trial',
            'notifications.index',
            'profile.edit',
        ];
    }

    public function test_all_owner_navigation_routes_exist(): void
    {
        foreach ($this->ownerNavRoutes() as $name) {
            $this->assertTrue(Route::has($name), "Missing route [{$name}]");
        }
    }

    public function test_owner_can_open_every_navigation_destination(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        app(StoreProvisioningService::class)->createForOwner($owner, 'Nav Complete Shop');

        foreach ($this->ownerNavRoutes() as $name) {
            $this->actingAs($owner)
                ->get(route($name))
                ->assertOk("Owner navigation destination [{$name}] failed");
        }
    }

    public function test_dashboard_marks_active_home_and_keeps_checklist(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        app(StoreProvisioningService::class)->createForOwner($owner, 'Active Nav Shop');

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Dashboard')
                ->where('setup_checklist.visible', true)
                ->has('setup_checklist.steps')
            );
    }

    public function test_owner_cannot_open_platform_navigation_routes(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        app(StoreProvisioningService::class)->createForOwner($owner, 'No Platform');

        foreach ([
            'platform.overview',
            'platform.stores.index',
            'platform.plans.index',
            'platform.card-to-card.edit',
        ] as $name) {
            $this->actingAs($owner)
                ->get(route($name))
                ->assertForbidden();
        }
    }

    public function test_platform_admin_does_not_use_owner_navigation_shell(): void
    {
        $admin = User::factory()->platformAdmin()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)
            ->get(route('owner.dashboard'))
            ->assertRedirect(route('owner.onboarding'));

        $this->actingAs($admin)
            ->get(route('platform.overview'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Platform/Overview')
            );
    }

    public function test_customer_cannot_open_owner_navigation_destinations(): void
    {
        $customer = User::factory()->customer()->create(['email_verified_at' => now()]);

        foreach ([
            'owner.dashboard',
            'owner.products.index',
            'owner.settings.edit',
            'store.billing.plans',
            'store.templates.catalog',
        ] as $name) {
            $this->actingAs($customer)
                ->get(route($name))
                ->assertForbidden();
        }
    }

    public function test_checklist_step_links_match_existing_routes(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        app(StoreProvisioningService::class)->createForOwner($owner, 'Checklist Links');

        $expected = [
            route('owner.dashboard', absolute: false),
            route('store.billing.trial', absolute: false),
            route('store.templates.catalog', absolute: false),
            route('owner.settings.edit', absolute: false),
            route('owner.settings.edit', absolute: false),
            route('owner.telegram-bot.show', absolute: false),
            route('owner.telegram-bot.show', absolute: false),
            route('owner.categories.index', absolute: false),
            route('owner.products.index', absolute: false),
            route('owner.settings.edit', absolute: false),
        ];

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page) use ($expected) {
                $page->component('Owner/Dashboard')->has('setup_checklist.steps', count($expected));

                foreach ($expected as $index => $href) {
                    $page->where("setup_checklist.steps.{$index}.href", $href);
                }

                return $page;
            });

        foreach (array_unique($expected) as $href) {
            $this->actingAs($owner)->get($href)->assertOk();
        }
    }
}
