<?php

namespace Tests\Feature\Auth;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StoreOwnerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'mobile' => '09121234567',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))
            ->assertOk();
    }

    public function test_store_owner_can_register_successfully(): void
    {
        $response = $this->post(route('register'), $this->validPayload());

        $response->assertRedirect(route('owner.onboarding', absolute: false));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'owner@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('علی محمدی', $user->name);
        $this->assertSame('09121234567', $user->mobile);
        $this->assertTrue($user->hasRole(Role::StoreOwner));
        $this->assertFalse($user->hasRole(Role::PlatformAdmin));
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNull($user->ownedStore);
        $this->assertDatabaseCount('stores', 0);
    }

    public function test_registration_requires_all_required_fields(): void
    {
        $this->from(route('register'))
            ->post(route('register'), [])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'first_name',
                'last_name',
                'mobile',
                'email',
                'password',
                'terms',
            ]);

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'owner@example.com',
            'mobile' => '09120000001',
        ]);

        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'mobile' => '09120000002',
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_mobile(): void
    {
        User::factory()->create([
            'email' => 'other@example.com',
            'mobile' => '09121234567',
        ]);

        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'email' => 'fresh@example.com',
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['mobile']);

        $this->assertGuest();
    }

    public function test_registration_rejects_invalid_password(): void
    {
        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'password' => 'short',
                'password_confirmation' => 'short',
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_registration_rejects_unaccepted_terms(): void
    {
        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'terms' => '0',
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['terms']);

        $this->assertGuest();
    }

    public function test_registration_assigns_store_owner_role_only(): void
    {
        $this->post(route('register'), $this->validPayload());

        $user = User::query()->where('email', 'owner@example.com')->firstOrFail();

        $this->assertSame(Role::StoreOwner, $user->role);
        $this->assertFalse($user->hasPermission(Permission::PlatformAccess));
    }

    public function test_registration_logs_user_in_automatically(): void
    {
        $this->post(route('register'), $this->validPayload());

        $this->assertAuthenticated();
        $this->assertSame(
            'owner@example.com',
            auth()->user()?->email
        );
    }

    public function test_registration_redirects_to_onboarding(): void
    {
        $this->post(route('register'), $this->validPayload())
            ->assertRedirect(route('owner.onboarding', absolute: false));

        $this->get(route('owner.onboarding'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Owner/Onboarding')
                ->where('store_status', 'not_created')
                ->where('next_step', 'create_store')
            );
    }

    public function test_store_owner_cannot_access_platform_admin(): void
    {
        $this->post(route('register'), $this->validPayload());

        $this->get(route('platform.overview'))
            ->assertForbidden();
    }

    public function test_platform_admin_access_remains_intact(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->get(route('platform.overview'))
            ->assertOk();
    }

    public function test_guest_cannot_access_owner_onboarding(): void
    {
        $this->get(route('owner.onboarding'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_owner_onboarding(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->get(route('owner.onboarding'))
            ->assertForbidden();
    }

    public function test_authenticated_user_is_redirected_away_from_register(): void
    {
        $user = User::factory()->storeOwner()->create();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_owner_without_store_is_redirected_from_dashboard_to_onboarding(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertRedirect(route('owner.onboarding'));
    }

    public function test_owner_with_store_is_redirected_from_onboarding_to_dashboard(): void
    {
        $owner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner($owner, 'Demo Shop');

        $this->actingAs($owner)
            ->get(route('owner.onboarding'))
            ->assertRedirect(route('owner.dashboard'));
    }
}
