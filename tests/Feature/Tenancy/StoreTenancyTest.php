<?php

namespace Tests\Feature\Tenancy;

use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Identity\SellerStoreConstraint;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Tenancy\CurrentStoreResolver;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class StoreTenancyTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $provisioning;

    private CurrentStoreResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provisioning = app(StoreProvisioningService::class);
        $this->resolver = app(CurrentStoreResolver::class);
    }

    public function test_owner_can_create_exactly_one_store_atomically(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $store = $this->provisioning->createForOwner($owner, 'Aura Demo');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'owner_user_id' => $owner->id,
            'name' => 'Aura Demo',
            'status' => StoreStatus::Draft->value,
        ]);
        $this->assertNotEmpty($store->slug);
        $this->assertSame(1, SellerStoreConstraint::MAX_SHOPS_PER_SELLER);

        $this->expectException(\RuntimeException::class);
        $this->provisioning->createForOwner($owner, 'Second Store');
    }

    public function test_unique_owner_constraint_blocks_duplicate_store(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->provisioning->createForOwner($owner, 'First');

        $this->expectException(\Illuminate\Database\QueryException::class);
        Store::query()->create([
            'owner_user_id' => $owner->id,
            'name' => 'Bypass',
            'slug' => 'bypass-unique',
            'status' => StoreStatus::Draft,
        ]);
    }

    public function test_customer_and_ineligible_users_cannot_own_store(): void
    {
        $customer = User::factory()->customer()->create();

        $this->expectException(\InvalidArgumentException::class);
        $this->provisioning->createForOwner($customer, 'Nope');
    }

    public function test_owner_can_view_only_own_store(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->provisioning->createForOwner($ownerA, 'Store A');
        $storeB = $this->provisioning->createForOwner($ownerB, 'Store B');

        $this->assertTrue(Gate::forUser($ownerA)->allows('view', $storeA));
        $this->assertTrue(Gate::forUser($ownerA)->denies('view', $storeB));
        $this->assertTrue(Gate::forUser($ownerA)->allows('update', $storeA));
        $this->assertTrue(Gate::forUser($ownerA)->denies('update', $storeB));
    }

    public function test_store_admin_access_requires_active_membership(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $other = User::factory()->storeAdmin()->create();
        $store = $this->provisioning->createForOwner($owner, 'Membership Store');

        $this->assertTrue(Gate::forUser($admin)->denies('view', $store));

        $this->provisioning->assignAdmin($store, $admin);
        $this->assertTrue(Gate::forUser($admin)->allows('view', $store));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $store));
        $this->assertTrue(Gate::forUser($other)->denies('view', $store));

        $this->provisioning->revokeAdmin($store, $admin);
        $this->assertTrue(Gate::forUser($admin->fresh())->denies('view', $store));
    }

    public function test_duplicate_membership_is_rejected(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $store = $this->provisioning->createForOwner($owner, 'Dup Membership');

        $this->provisioning->assignAdmin($store, $admin);

        $this->expectException(\RuntimeException::class);
        $this->provisioning->assignAdmin($store, $admin);
    }

    public function test_customer_has_no_store_management_access(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $customer = User::factory()->customer()->create();
        $store = $this->provisioning->createForOwner($owner, 'Customer Deny');

        $this->assertTrue(Gate::forUser($customer)->denies('view', $store));
        $this->assertTrue(Gate::forUser($customer)->denies('update', $store));
        $this->assertTrue(Gate::forUser($customer)->denies('create', Store::class));
    }

    public function test_platform_admin_can_access_any_store_without_global_scope(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $platform = User::factory()->platformAdmin()->create();
        $store = $this->provisioning->createForOwner($owner, 'Platform Visible');

        $this->assertTrue(Gate::forUser($platform)->allows('view', $store));
        $this->assertTrue(Gate::forUser($platform)->allows('update', $store));
        $this->assertDatabaseCount('stores', 1);
        $this->assertSame(1, Store::query()->count());
    }

    public function test_public_policy_denies_store_create(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->assertTrue(Gate::forUser($owner)->denies('create', Store::class));
    }

    public function test_current_store_resolution_for_owner_and_admin(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $store = $this->provisioning->createForOwner($owner, 'Resolve Me');
        $this->provisioning->assignAdmin($store, $admin);

        $this->assertSame($store->id, $this->resolver->resolve($owner)->id);
        $this->assertSame($store->id, $this->resolver->resolve($admin)->id);
        $this->assertNull($this->resolver->resolve($owner, $store->id + 999));
        $this->assertNull($this->resolver->resolve(User::factory()->customer()->create()));
    }

    public function test_resolve_accessible_denies_uniformly_without_404_leak(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeB = $this->provisioning->createForOwner($ownerB, 'Secret');

        try {
            $this->resolver->resolveAccessibleOrDeny($ownerA, $storeB->id);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException $e) {
            $this->assertSame('This action is unauthorized.', $e->getMessage());
        }

        try {
            $this->resolver->resolveAccessibleOrDeny($ownerA, 9_999_999);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException $e) {
            $this->assertSame('This action is unauthorized.', $e->getMessage());
        }
    }

    public function test_slug_is_unique(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();

        $a = $this->provisioning->createForOwner($ownerA, 'Same Name');
        $b = $this->provisioning->createForOwner($ownerB, 'Same Name');

        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_assign_admin_requires_store_admin_role(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $customer = User::factory()->customer()->create();
        $store = $this->provisioning->createForOwner($owner, 'Role Check');

        $this->expectException(\InvalidArgumentException::class);
        $this->provisioning->assignAdmin($store, $customer);
    }

    public function test_revoked_membership_status_persists(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $store = $this->provisioning->createForOwner($owner, 'Revoke Persist');
        $this->provisioning->assignAdmin($store, $admin);
        $this->provisioning->revokeAdmin($store, $admin);

        $membership = StoreMembership::query()
            ->where('store_id', $store->id)
            ->where('user_id', $admin->id)
            ->first();

        $this->assertNotNull($membership);
        $this->assertSame(StoreMembershipStatus::Revoked, $membership->status);
        $this->assertSame(Role::StoreAdmin, $admin->fresh()->role);
    }
}
