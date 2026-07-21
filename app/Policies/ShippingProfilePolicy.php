<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Models\ShippingProfile;
use App\Models\Store;
use App\Models\User;

class ShippingProfilePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function view(User $user, ShippingProfile $profile): bool
    {
        return $this->canViewStore($user, $profile->store);
    }

    public function update(User $user, ShippingProfile $profile): bool
    {
        return $this->isOwner($user, $profile->store);
    }

    private function canViewStore(User $user, ?Store $store): bool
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
