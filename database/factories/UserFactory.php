<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->role === null) {
                $user->role = Role::Customer;
                $user->saveQuietly();
            }
        });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function platformAdmin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->role = Role::PlatformAdmin;
            $user->saveQuietly();
        });
    }

    public function storeOwner(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->role = Role::StoreOwner;
            $user->saveQuietly();
        });
    }

    public function storeAdmin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->role = Role::StoreAdmin;
            $user->saveQuietly();
        });
    }

    public function customer(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->role = Role::Customer;
            $user->saveQuietly();
        });
    }
}
