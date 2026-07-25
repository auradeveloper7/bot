<?php

namespace Tests\Feature\Platform;

use App\Enums\Permission;
use App\Enums\Role;
use App\Identity\PlatformAdminGate;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\LocalQaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PlatformAdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function platformNavRoutes(): array
    {
        return [
            'platform.overview',
            'platform.stores.index',
            'platform.plans.index',
            'platform.subscriptions.index',
            'platform.trials.index',
            'platform.entitlements.index',
            'platform.templates.index',
            'platform.features.index',
            'platform.rules.index',
            'platform.payments.index',
            'platform.card-to-card.edit',
            'notifications.index',
        ];
    }

    public function test_platform_admin_can_open_every_platform_navigation_destination(): void
    {
        $this->withoutVite();
        $platform = User::factory()->platformAdmin()->create();

        $this->assertTrue(PlatformAdminGate::allows($platform));

        foreach ($this->platformNavRoutes() as $name) {
            $this->actingAs($platform)
                ->get(route($name))
                ->assertOk();
        }
    }

    public function test_platform_admin_sees_platform_role_and_not_store_owner_context(): void
    {
        $this->withoutVite();
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->get(route('platform.overview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Overview')
                ->where('auth.user.role', Role::PlatformAdmin->value)
                ->where('auth.user.email', $platform->email));

        $this->actingAs($platform)
            ->get(route('store.settings.edit'))
            ->assertForbidden();

        $this->actingAs($platform)
            ->get(route('store.products.index'))
            ->assertForbidden();

        $this->actingAs($platform)
            ->get(route('store.orders.index'))
            ->assertForbidden();
    }

    public function test_store_owner_does_not_get_platform_navigation_access(): void
    {
        $this->withoutVite();
        $owner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner($owner, 'Owner Nav Shop');

        $this->assertFalse(PlatformAdminGate::allows($owner));

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.role', Role::StoreOwner->value));

        $this->actingAs($owner)
            ->get(route('platform.overview'))
            ->assertForbidden();

        foreach ([
            'platform.stores.index',
            'platform.plans.index',
            'platform.payments.index',
            'platform.rules.index',
        ] as $name) {
            $this->actingAs($owner)
                ->get(route($name))
                ->assertForbidden();
        }

        $this->actingAs($owner)
            ->get(route('store.settings.edit'))
            ->assertOk();
    }

    public function test_customer_remains_denied_from_platform_routes(): void
    {
        $this->withoutVite();
        $customer = User::factory()->customer()->create();

        $this->assertFalse(PlatformAdminGate::allows($customer));

        foreach ([
            'platform.overview',
            'platform.stores.index',
            'platform.payments.index',
        ] as $name) {
            $this->actingAs($customer)
                ->get(route($name))
                ->assertForbidden();
        }
    }

    public function test_qa_platform_admin_uses_canonical_gate_not_email(): void
    {
        $this->withoutVite();
        $this->seed(LocalQaSeeder::class);

        $platform = User::query()->where('email', 'qa-platform@local.test')->firstOrFail();

        $this->assertTrue($platform->hasRole(Role::PlatformAdmin));
        $this->assertTrue(PlatformAdminGate::allows($platform));
        $this->assertTrue(Gate::forUser($platform)->check(Permission::PlatformAccess->value));

        foreach ($this->platformNavRoutes() as $name) {
            $this->actingAs($platform)
                ->get(route($name))
                ->assertOk();
        }
    }
}
