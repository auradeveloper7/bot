<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\User;

class ProductPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user, Store $store): bool
    {
        return $this->canAccessStore($user, $store);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->canAccessStore($user, $product->store);
    }

    public function create(User $user, Store $store): bool
    {
        return $this->canManageProducts($user, $store);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->canManageProducts($user, $product->store);
    }

    public function publish(User $user, Product $product): bool
    {
        return $this->canManageProducts($user, $product->store);
    }

    public function hide(User $user, Product $product): bool
    {
        return $this->canManageProducts($user, $product->store);
    }

    /** Upload/replace/delete digital files — same as product management. */
    public function manageFiles(User $user, Product $product): bool
    {
        return $this->canManageProducts($user, $product->store);
    }

    /** Upload/reorder/delete gallery images — same as product management. */
    public function manageImages(User $user, Product $product): bool
    {
        return $this->canManageProducts($user, $product->store);
    }

    /** Options / option values / variants — same as product management (D-101). */
    public function manageVariants(User $user, Product $product): bool
    {
        return $this->canManageProducts($user, $product->store);
    }

    /** Archive is a restricted store-level decision — owner only (platform via before). */
    public function archive(User $user, Product $product): bool
    {
        return $this->isOwner($user, $product->store);
    }

    public function manageCategories(User $user, Store $store): bool
    {
        return $this->canManageProducts($user, $store);
    }

    public function viewCategory(User $user, ProductCategory $category): bool
    {
        return $this->canAccessStore($user, $category->store);
    }

    private function canManageProducts(User $user, ?Store $store): bool
    {
        if ($store === null || ! $user->hasPermission(Permission::StoreAdminister)) {
            return false;
        }

        return $this->isOwner($user, $store) || $this->isActiveMember($user, $store);
    }

    private function canAccessStore(User $user, ?Store $store): bool
    {
        if ($store === null) {
            return false;
        }

        return $this->isOwner($user, $store) || $this->isActiveMember($user, $store);
    }

    private function isOwner(User $user, Store $store): bool
    {
        return $user->hasRole(Role::StoreOwner)
            && (int) $store->owner_user_id === (int) $user->id;
    }

    private function isActiveMember(User $user, Store $store): bool
    {
        if (! $user->hasRole(Role::StoreAdmin)) {
            return false;
        }

        return $store->memberships()
            ->where('user_id', $user->id)
            ->where('status', StoreMembershipStatus::Active)
            ->exists();
    }
}
