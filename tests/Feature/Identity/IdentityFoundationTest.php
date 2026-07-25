<?php

namespace Tests\Feature\Identity;

use App\Enums\Permission;
use App\Enums\Role;
use App\Identity\SellerStoreConstraint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IdentityFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_v1_roles_are_defined(): void
    {
        $values = array_map(fn (Role $role) => $role->value, Role::cases());

        $this->assertSame(
            ['platform_admin', 'store_owner', 'store_admin', 'customer'],
            $values
        );
    }

    public function test_registration_assigns_store_owner_role(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'mobile' => '09121112233',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('owner.onboarding', absolute: false));

        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(Role::StoreOwner));
        $this->assertTrue($user->hasPermission(Permission::StoreOwn));
        $this->assertFalse($user->hasPermission(Permission::PlatformAccess));
        $this->assertNull($user->ownedStore);
    }

    public function test_role_permission_matrix(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $platform = User::factory()->platformAdmin()->create();
        $customer = User::factory()->customer()->create();

        $this->assertTrue($owner->hasPermission(Permission::StoreOwn));
        $this->assertTrue($owner->hasPermission(Permission::StoreAdminister));
        $this->assertFalse($owner->hasPermission(Permission::PlatformAccess));

        $this->assertTrue($admin->hasPermission(Permission::StoreAdminister));
        $this->assertFalse($admin->hasPermission(Permission::StoreOwn));

        $this->assertTrue($platform->hasPermission(Permission::PlatformManageRules));
        $this->assertFalse($platform->hasPermission(Permission::StoreOwn));

        $this->assertTrue($customer->hasPermission(Permission::CustomerPurchase));
        $this->assertFalse($customer->hasPermission(Permission::StoreAdminister));
    }

    public function test_gates_resolve_permissions(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->assertTrue(Gate::forUser($owner)->allows(Permission::StoreOwn->value));
        $this->assertTrue(Gate::forUser($owner)->denies(Permission::PlatformAccess->value));
    }

    public function test_seller_may_create_only_one_store(): void
    {
        $this->assertSame(1, SellerStoreConstraint::MAX_SHOPS_PER_SELLER);

        $owner = User::factory()->storeOwner()->create();
        $customer = User::factory()->customer()->create();

        $this->assertTrue(SellerStoreConstraint::canCreateShop($owner, 0));
        $this->assertFalse(SellerStoreConstraint::canCreateShop($owner, 1));
        $this->assertFalse(SellerStoreConstraint::canCreateShop($customer, 0));
    }

    public function test_shop_scoped_roles_are_marked(): void
    {
        $this->assertTrue(Role::StoreOwner->requiresShopScope());
        $this->assertTrue(Role::StoreAdmin->requiresShopScope());
        $this->assertFalse(Role::PlatformAdmin->requiresShopScope());
        $this->assertFalse(Role::Customer->requiresShopScope());
    }

    public function test_role_middleware_allows_matching_role(): void
    {
        $routeName = 'identity.test.platform';
        Route::middleware(['web', 'auth', 'role:platform_admin'])
            ->get('/__identity-platform', fn () => response('ok'))
            ->name($routeName);

        $platform = User::factory()->platformAdmin()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($platform)->get('/__identity-platform')->assertOk();
        $this->actingAs($customer)->get('/__identity-platform')->assertForbidden();
    }
}
