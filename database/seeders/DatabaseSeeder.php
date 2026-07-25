<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Default Laravel seeder — NOT for production.
 *
 * Production bootstrap (idempotent, secrets via options/env):
 *   php artisan aura:bootstrap-production
 *
 * Local QA dataset (fake credentials only):
 *   php artisan aura:setup-local
 *   php artisan db:seed --class=LocalQaSeeder
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Kept for legacy local `db:seed` compatibility; never use in production.
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
