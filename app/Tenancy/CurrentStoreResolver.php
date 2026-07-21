<?php

namespace App\Tenancy;

use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Resolves the current store for store_owner / store_admin without leaking other tenants.
 */
final class CurrentStoreResolver
{
    public function resolve(User $user, ?int $storeId = null): ?Store
    {
        if ($user->hasRole(Role::StoreOwner)) {
            $owned = $user->ownedStore;

            if ($owned === null) {
                return null;
            }

            if ($storeId !== null && (int) $owned->id !== $storeId) {
                return null;
            }

            return $owned;
        }

        if ($user->hasRole(Role::StoreAdmin)) {
            $query = Store::query()
                ->whereHas('memberships', function ($q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->where('status', StoreMembershipStatus::Active);
                });

            if ($storeId !== null) {
                return $query->whereKey($storeId)->first();
            }

            $stores = $query->limit(2)->get();

            return $stores->count() === 1 ? $stores->first() : null;
        }

        return null;
    }

    /**
     * Uniform 403 for missing and forbidden stores (no sequential ID leakage via 404).
     *
     * @throws AuthorizationException
     */
    public function resolveAccessibleOrDeny(User $user, int $storeId): Store
    {
        $store = Store::query()->find($storeId);

        if ($store === null || ! Gate::forUser($user)->allows('view', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }
}
