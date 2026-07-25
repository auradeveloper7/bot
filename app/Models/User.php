<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Identity\RolePermissionMap;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile',
        'password',
        'telegram_user_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'telegram_user_id' => 'integer',
        ];
    }

    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }

    /**
     * @param  list<Role>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(Permission $permission): bool
    {
        return RolePermissionMap::roleHas($this->role, $permission);
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return RolePermissionMap::permissionsFor($this->role);
    }

    public function ownedStore(): HasOne
    {
        return $this->hasOne(Store::class, 'owner_user_id');
    }

    public function storeMemberships(): HasMany
    {
        return $this->hasMany(StoreMembership::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class, 'customer_user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_user_id');
    }
}
