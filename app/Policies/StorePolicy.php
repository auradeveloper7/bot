<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    /**
     * Platform Admin may manage any store without a global scope.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function view(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store) || $this->isActiveMember($user, $store);
    }

    public function update(User $user, Store $store): bool
    {
        if (! $user->hasPermission(Permission::StoreAdminister)) {
            return false;
        }

        return $this->isOwner($user, $store) || $this->isActiveMember($user, $store);
    }

    /**
     * Public HTTP must not create stores; trusted service only.
     */
    public function create(User $user): bool
    {
        return false;
    }

    public function manageAdmins(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /**
     * Connect / replace / disconnect Telegram bot — store owner only (platform via before).
     */
    public function manageBot(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /**
     * Safe connection status — owner or active store_admin.
     */
    public function viewBotStatus(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /**
     * Edit store profile/settings (safe fields for store_admin; full via updateSensitiveSettings).
     */
    public function updateSettings(User $user, Store $store): bool
    {
        return $this->update($user, $store);
    }

    /**
     * Edit name/slug — store owner only (platform via before).
     */
    public function updateSensitiveSettings(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /** Owner or active store_admin may browse published catalog / preview. */
    public function viewTemplateCatalog(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Owner or active store_admin may view the currently assigned template. */
    public function viewCurrentTemplate(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Select/replace template — store owner only (platform via before). */
    public function selectTemplate(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /** Owner or active store_admin may browse feature catalog / details. */
    public function viewFeatureCatalog(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Owner or active store_admin may view active store features. */
    public function viewActiveFeatures(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Activate/deactivate features — store owner only (platform via before). */
    public function activateFeature(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /** Owner or active store_admin may view store entitlements. */
    public function viewEntitlements(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Grant/transition entitlements — store owner only (platform via before). */
    public function manageEntitlements(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /** Owner or store_admin may view subscription status. */
    public function viewSubscription(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Owner or store_admin may view trial status. */
    public function viewTrial(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Owner or store_admin may view available plans. */
    public function viewPlans(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Select/replace pending or cancel own subscription — store owner only. Never activates. */
    public function selectSubscription(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /**
     * Trusted subscription activation (platform via before). Owners/admins always false.
     * Future payment service must call StoreSubscriptionService with a trusted source — not HTTP.
     */
    public function activateSubscription(User $user, Store $store): bool
    {
        return false;
    }

    /** Start/cancel trial — store owner only. */
    public function startTrial(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /** View shipping configuration — owner or active store_admin. */
    public function viewShipping(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Create/update shipping profile — store owner only (platform via before). */
    public function manageShipping(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
    }

    /** View referral program / history — owner or active store_admin. */
    public function viewReferrals(User $user, Store $store): bool
    {
        return $this->view($user, $store);
    }

    /** Manage referral program / rewards / cancel — store owner only (platform via before). */
    public function manageReferrals(User $user, Store $store): bool
    {
        return $this->isOwner($user, $store);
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
