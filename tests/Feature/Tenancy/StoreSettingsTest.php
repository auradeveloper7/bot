<?php

namespace Tests\Feature\Tenancy;

use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Models\StoreMembership;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use App\Tenancy\StoreSettingsService;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $provisioning;

    private StoreSettingsService $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        Storage::fake('public');
        $this->provisioning = app(StoreProvisioningService::class);
        $this->settings = app(StoreSettingsService::class);
    }

    public function test_owner_can_update_full_profile_without_changing_status(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->provisioning->createForOwner($owner, 'Original');
        $this->assertSame(StoreStatus::Draft, $store->status);

        $updated = $this->settings->updateForActor($owner, [
            'name' => 'Updated Shop',
            'slug' => 'updated-shop',
            'description' => 'Hello store',
            'primary_color' => '#0F766E',
            'default_language' => 'fa',
            'default_currency' => 'IRR',
            'price_display_unit' => 'toman',
            'timezone' => 'Europe/London',
            'contact_username' => 'aura_shop',
            'support_phone' => '09121234567',
            'contact_instagram' => '@aura_shop',
            'status' => StoreStatus::Active->value,
        ]);

        $this->assertSame('Updated Shop', $updated->name);
        $this->assertSame('updated-shop', $updated->slug);
        $this->assertSame('Hello store', $updated->description);
        $this->assertSame('#0F766E', $updated->primary_color);
        $this->assertSame('fa', $updated->default_language);
        $this->assertSame('IRR', $updated->default_currency);
        $this->assertSame('toman', $updated->price_display_unit);
        $this->assertSame('Asia/Tehran', $updated->timezone);
        $this->assertSame('aura_shop', $updated->contact_username);
        $this->assertSame('09121234567', $updated->support_phone);
        $this->assertSame('aura_shop', $updated->contact_instagram);
        $this->assertSame(StoreStatus::Draft, $updated->status);
    }

    public function test_store_admin_can_edit_safe_fields_but_not_slug(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->provisioning->createForOwner($owner, 'Admin Target');
        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $updated = $this->settings->updateForActor($admin, [
            'name' => 'Hacked Name',
            'slug' => 'hacked-slug',
            'description' => 'Safe edit',
            'default_language' => 'en',
        ]);

        $this->assertSame('Admin Target', $updated->name);
        $this->assertNotSame('hacked-slug', $updated->slug);
        $this->assertSame('Safe edit', $updated->description);
        $this->assertSame('en', $updated->default_language);
    }

    public function test_customer_denied(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->provisioning->createForOwner($owner, 'Denied');
        $customer = User::factory()->customer()->create();

        $this->expectException(AuthorizationException::class);
        $this->settings->updateForActor($customer, ['description' => 'nope']);
    }

    public function test_platform_admin_can_update_any_store_via_service(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->provisioning->createForOwner($owner, 'Platform Target');
        $platform = User::factory()->platformAdmin()->create();

        $updated = $this->settings->updateForStore($platform, $store, [
            'name' => 'Platform Renamed',
            'slug' => 'platform-renamed',
            'description' => 'by platform',
        ]);

        $this->assertSame('Platform Renamed', $updated->name);
        $this->assertSame('platform-renamed', $updated->slug);
    }

    public function test_rejects_unsupported_language_and_currency(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->provisioning->createForOwner($owner, 'Locale Shop');

        try {
            $this->settings->updateForActor($owner, ['default_language' => 'de']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('default_language', $e->errors());
        }

        try {
            $this->settings->updateForActor($owner, ['default_currency' => 'EUR']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('default_currency', $e->errors());
        }
    }

    public function test_owner_http_settings_ignores_foreign_store_context(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->provisioning->createForOwner($ownerA, 'A');
        $storeB = $this->provisioning->createForOwner($ownerB, 'B');

        $this->actingAs($ownerA)
            ->post(route('store.settings.update'), [
                'store_id' => $storeB->id,
                'description' => 'Only A',
                'default_language' => 'fa',
            ])
            ->assertRedirect(route('store.settings.edit'));

        $this->assertSame('Only A', $storeA->refresh()->description);
        $this->assertNull($storeB->refresh()->description);
    }

    public function test_customer_http_forbidden(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->get(route('store.settings.edit'))
            ->assertForbidden();
    }

    private function fakeLogo(string $name = 'logo.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        );

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('aura_logo_', true).'.png';
        file_put_contents($path, $png);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_logo_upload_replace_and_remove_are_store_scoped(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->provisioning->createForOwner($owner, 'Logo Shop');

        $updated = $this->settings->updateForActor($owner, [], $this->fakeLogo('logo.png'));
        $path = $updated->logo_path;
        $this->assertNotNull($path);
        $this->assertStringStartsWith('stores/'.$store->id.'/', $path);
        Storage::disk('public')->assertExists($path);

        $payload = $this->settings->toSettingsPayload($updated);
        $this->assertNotNull($payload['logo_url']);
        $this->assertStringNotContainsString(storage_path(), (string) $payload['logo_url']);

        $updated = $this->settings->updateForActor($owner, [], $this->fakeLogo('logo2.png'));
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists($updated->logo_path);

        $previous = $updated->logo_path;
        $updated = $this->settings->updateForActor($owner, [], null, true);
        $this->assertNull($updated->logo_path);
        Storage::disk('public')->assertMissing($previous);
    }

    public function test_cross_store_logo_delete_refused(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->provisioning->createForOwner($ownerA, 'A');
        $storeB = $this->provisioning->createForOwner($ownerB, 'B');

        $updatedA = $this->settings->updateForActor(
            $ownerA,
            [],
            $this->fakeLogo('a.png'),
        );

        $storeB->logo_path = $updatedA->logo_path;
        $storeB->save();

        $this->expectException(\RuntimeException::class);
        $this->settings->updateForActor($ownerB, [], null, true);
    }

    public function test_duplicate_slug_rejected(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $this->provisioning->createForOwner($ownerA, 'Alpha', 'taken-slug');
        $this->provisioning->createForOwner($ownerB, 'Beta');

        $this->expectException(ValidationException::class);
        $this->settings->updateForActor($ownerB, ['slug' => 'taken-slug']);
    }

    public function test_owner_can_open_settings_page(): void
    {
        $owner = User::factory()->storeOwner()->create([
            'email_verified_at' => now(),
        ]);
        $this->provisioning->createForOwner($owner, 'Visible');

        $this->actingAs($owner)
            ->get(route('store.settings.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Store/Settings')
                ->has('store')
                ->where('canEditSensitive', true));
    }
}
