<?php

namespace Tests\Feature\Platform;

use App\Models\User;
use Database\Seeders\LocalQaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaPlatformStoresReproTest extends TestCase
{
    use RefreshDatabase;

    public function test_qa_platform_admin_can_access_platform_stores_routes(): void
    {
        $this->withoutVite();
        $this->seed(LocalQaSeeder::class);

        $platform = User::query()->where('email', 'qa-platform@local.test')->firstOrFail();
        $store = \App\Models\Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->firstOrFail();

        $this->assertTrue($platform->hasRole(\App\Enums\Role::PlatformAdmin));
        $this->assertTrue($platform->hasPermission(\App\Enums\Permission::PlatformAccess));
        $this->assertNotNull($platform->email_verified_at);

        $this->actingAs($platform)
            ->get(route('platform.overview'))
            ->assertOk();

        $this->actingAs($platform)
            ->get(route('platform.stores.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Platform/Stores/Index'));

        $this->actingAs($platform)
            ->get(route('platform.stores.show', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Platform/Stores/Show'));
    }

    public function test_non_platform_roles_cannot_access_platform_stores_routes(): void
    {
        $this->withoutVite();
        $this->seed(LocalQaSeeder::class);

        $store = \App\Models\Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->firstOrFail();

        foreach ([
            'qa-owner@local.test',
            'qa-store-admin@local.test',
            'qa-customer@local.test',
        ] as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('platform.stores.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('platform.stores.show', $store))
                ->assertForbidden();
        }
    }
}
