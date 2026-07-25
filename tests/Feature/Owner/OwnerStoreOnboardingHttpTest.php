<?php

namespace Tests\Feature\Owner;

use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerStoreOnboardingHttpTest extends TestCase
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
            'name' => 'فروشگاه تست',
            'slug' => 'qa-demo-shop',
            'description' => 'توضیح کوتاه فروشگاه',
            'support_phone' => '02112345678',
        ], $overrides);
    }

    public function test_owner_without_store_can_create_store(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $response = $this->actingAs($owner)->post(
            route('owner.onboarding.store'),
            $this->validPayload(),
        );

        $response->assertRedirect(route('owner.dashboard'));

        $store = Store::query()->where('owner_user_id', $owner->id)->first();
        $this->assertNotNull($store);
        $this->assertSame('فروشگاه تست', $store->name);
        $this->assertSame('qa-demo-shop', $store->slug);
        $this->assertSame('توضیح کوتاه فروشگاه', $store->description);
        $this->assertSame('02112345678', $store->support_phone);
        $this->assertSame($owner->id, $store->owner_user_id);
    }

    public function test_created_store_is_linked_to_same_owner(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)->post(
            route('owner.onboarding.store'),
            $this->validPayload(['slug' => 'linked-owner-shop']),
        );

        $owner->refresh();
        $this->assertNotNull($owner->ownedStore);
        $this->assertSame('linked-owner-shop', $owner->ownedStore->slug);
    }

    public function test_successful_create_redirects_to_owner_dashboard(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)
            ->post(route('owner.onboarding.store'), $this->validPayload([
                'slug' => 'redirect-shop',
            ]))
            ->assertRedirect(route('owner.dashboard'));
    }

    public function test_empty_name_fails_validation(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)
            ->from(route('owner.onboarding'))
            ->post(route('owner.onboarding.store'), $this->validPayload([
                'name' => '',
            ]))
            ->assertRedirect(route('owner.onboarding'))
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('stores', 0);
    }

    public function test_slug_is_optional_and_generated_by_service(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)->post(
            route('owner.onboarding.store'),
            $this->validPayload([
                'name' => 'Aura Demo Shop',
                'slug' => null,
            ]),
        )->assertRedirect(route('owner.dashboard'));

        $store = Store::query()->where('owner_user_id', $owner->id)->firstOrFail();
        $this->assertNotEmpty($store->slug);
        $this->assertSame('aura-demo-shop', $store->slug);
    }

    public function test_submitted_valid_slug_is_stored(): void
    {
        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)->post(
            route('owner.onboarding.store'),
            $this->validPayload(['slug' => 'my-custom-slug']),
        );

        $this->assertDatabaseHas('stores', [
            'owner_user_id' => $owner->id,
            'slug' => 'my-custom-slug',
        ]);
    }

    public function test_duplicate_slug_is_made_unique_without_failing_create(): void
    {
        $firstOwner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner(
            $firstOwner,
            'Taken',
            'shared-slug',
        );

        $owner = User::factory()->storeOwner()->create();

        $this->actingAs($owner)->post(
            route('owner.onboarding.store'),
            $this->validPayload(['slug' => 'shared-slug']),
        )->assertRedirect(route('owner.dashboard'));

        $store = Store::query()->where('owner_user_id', $owner->id)->firstOrFail();
        $this->assertNotSame('shared-slug', $store->slug);
        $this->assertStringStartsWith('shared-slug', $store->slug);
        $this->assertSame(2, Store::query()->count());
    }

    public function test_owner_with_store_cannot_create_second_store(): void
    {
        $owner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner($owner, 'Existing');

        $this->actingAs($owner)
            ->post(route('owner.onboarding.store'), $this->validPayload([
                'slug' => 'second-attempt',
            ]))
            ->assertRedirect(route('owner.dashboard'));

        $this->assertSame(1, Store::query()->where('owner_user_id', $owner->id)->count());
        $this->assertDatabaseMissing('stores', ['slug' => 'second-attempt']);
    }

    public function test_double_submit_does_not_create_second_store(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $payload = $this->validPayload(['slug' => 'once-only-shop']);

        $this->actingAs($owner)
            ->post(route('owner.onboarding.store'), $payload)
            ->assertRedirect(route('owner.dashboard'));

        $this->actingAs($owner)
            ->post(route('owner.onboarding.store'), $payload)
            ->assertRedirect(route('owner.dashboard'));

        $this->assertSame(1, Store::query()->where('owner_user_id', $owner->id)->count());
    }

    public function test_guest_post_is_redirected_to_login(): void
    {
        $this->post(route('owner.onboarding.store'), $this->validPayload())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('stores', 0);
    }

    public function test_customer_cannot_post_store_creation(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->post(route('owner.onboarding.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('stores', 0);
    }

    public function test_platform_admin_cannot_post_store_creation(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post(route('owner.onboarding.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('stores', 0);
        $this->assertFalse($admin->hasRole(Role::StoreOwner));
    }

    public function test_phase_two_registration_still_lands_on_onboarding_without_store(): void
    {
        $this->post(route('register'), [
            'first_name' => 'فاز',
            'last_name' => 'دو',
            'mobile' => '09123334455',
            'email' => 'phase2-still@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertRedirect(route('owner.onboarding', absolute: false));

        $user = User::query()->where('email', 'phase2-still@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(Role::StoreOwner));
        $this->assertNull($user->ownedStore);
        $this->assertDatabaseCount('stores', 0);
    }

    public function test_owner_with_store_is_redirected_away_from_onboarding_form(): void
    {
        $owner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner($owner, 'Already There');

        $this->actingAs($owner)
            ->get(route('owner.onboarding'))
            ->assertRedirect(route('owner.dashboard'));
    }
}
