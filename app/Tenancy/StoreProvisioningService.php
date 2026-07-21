<?php

namespace App\Tenancy;

use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Identity\SellerStoreConstraint;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Trusted store provisioning — not callable from public self-serve flows.
 */
final class StoreProvisioningService
{
    /**
     * Atomically create the single V1 store for a store_owner.
     */
    public function createForOwner(User $owner, string $name, ?string $slug = null): Store
    {
        if (! SellerStoreConstraint::isEligibleOwner($owner)) {
            throw new InvalidArgumentException('User is not eligible to own a store.');
        }

        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Store name is required.');
        }

        try {
            return DB::transaction(function () use ($owner, $name, $slug): Store {
                User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();

                $existingCount = Store::query()
                    ->where('owner_user_id', $owner->id)
                    ->lockForUpdate()
                    ->count();

                if (! SellerStoreConstraint::canCreateShop($owner, $existingCount)) {
                    throw new RuntimeException('Store owner already has the maximum number of stores.');
                }

                return Store::query()->create([
                    'owner_user_id' => $owner->id,
                    'name' => $name,
                    'slug' => $this->uniqueSlug($slug ?: $name),
                    'status' => StoreStatus::Draft,
                ]);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new RuntimeException('Store owner already has the maximum number of stores.');
            }

            throw $e;
        }
    }

    public function assignAdmin(Store $store, User $admin): StoreMembership
    {
        if (! $admin->hasRole(Role::StoreAdmin)) {
            throw new InvalidArgumentException('Only store_admin users can be assigned as store admins.');
        }

        if ((int) $store->owner_user_id === (int) $admin->id) {
            throw new InvalidArgumentException('Store owner cannot be assigned as store admin membership.');
        }

        try {
            return DB::transaction(function () use ($store, $admin): StoreMembership {
                $existing = StoreMembership::query()
                    ->where('store_id', $store->id)
                    ->where('user_id', $admin->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if ($existing->status === StoreMembershipStatus::Active) {
                        throw new RuntimeException('Store admin membership already exists.');
                    }

                    $existing->status = StoreMembershipStatus::Active;
                    $existing->save();

                    return $existing->refresh();
                }

                return StoreMembership::query()->create([
                    'store_id' => $store->id,
                    'user_id' => $admin->id,
                    'status' => StoreMembershipStatus::Active,
                ]);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new RuntimeException('Store admin membership already exists.');
            }

            throw $e;
        }
    }

    public function revokeAdmin(Store $store, User $admin): void
    {
        StoreMembership::query()
            ->where('store_id', $store->id)
            ->where('user_id', $admin->id)
            ->update(['status' => StoreMembershipStatus::Revoked->value]);
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'store';
        }

        $slug = $base;
        $i = 1;
        while (Store::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? '';
        $driverCode = (string) ($e->errorInfo[1] ?? '');

        return $sqlState === '23000'
            || $driverCode === '1062'
            || str_contains(strtolower($e->getMessage()), 'unique');
    }
}
