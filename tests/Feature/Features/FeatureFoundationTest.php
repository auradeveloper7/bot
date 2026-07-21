<?php

namespace Tests\Feature\Features;

use App\Enums\FeatureStatus;
use App\Enums\StoreMembershipStatus;
use App\Features\FeatureAdminService;
use App\Features\FeatureAssignmentService;
use App\Features\FeatureConfiguration;
use App\Models\Feature;
use App\Models\StoreFeature;
use App\Models\StoreMembership;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FeatureFoundationTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private FeatureAdminService $admin;

    private FeatureAssignmentService $features;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->admin = app(FeatureAdminService::class);
        $this->features = app(FeatureAssignmentService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_demo_features_seeded_independently_of_templates(): void
    {
        $this->assertDatabaseCount('feature_categories', 2);
        $this->assertDatabaseHas('features', ['slug' => 'digital-delivery', 'status' => 'free']);
        $this->assertDatabaseHas('features', ['slug' => 'order-notes', 'status' => 'free']);
        $this->assertDatabaseHas('features', ['slug' => 'priority-support', 'status' => 'paid']);

        $feature = Feature::query()->where('slug', 'digital-delivery')->firstOrFail();
        $config = $feature->appearanceConfiguration();
        $this->assertSame(1, $config->schemaVersion);
        $this->assertSame('box', $config->icon);
        $this->assertArrayNotHasKey('html', $feature->configuration);
        $this->assertArrayNotHasKey('template_id', $feature->configuration);
    }

    public function test_configuration_rejects_disallowed_keys(): void
    {
        $this->expectException(ValidationException::class);
        FeatureConfiguration::validateAndNormalize([
            'schema_version' => 1,
            'ui' => ['icon' => 'spark', 'badge_label' => null],
            'flags' => ['requires_wizard' => false],
            'tags' => [],
            'default_settings' => [],
            'script' => 'alert(1)',
        ]);
    }

    public function test_platform_admin_can_create_and_disable_features(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $category = $this->admin->createCategory($platform, [
            'name' => 'Ops',
            'slug' => 'ops',
        ]);

        $feature = $this->admin->createFeature($platform, [
            'feature_category_id' => $category->id,
            'name' => 'Audit Log',
            'slug' => 'audit-log',
            'key' => 'audit_log',
            'status' => FeatureStatus::Free->value,
            'configuration' => [
                'schema_version' => 1,
                'ui' => ['icon' => 'chart', 'badge_label' => 'New'],
                'flags' => ['requires_wizard' => false],
                'tags' => ['ops'],
                'default_settings' => ['retention_days' => 30],
            ],
        ]);

        $this->assertSame('audit-log', $feature->slug);
        $disabled = $this->admin->disableFeature($platform, $feature);
        $this->assertSame(FeatureStatus::Disabled, $disabled->status);
        $this->assertFalse($disabled->is_visible);
    }

    public function test_owner_can_activate_free_feature_not_paid(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Feat Shop');
        $free = Feature::query()->where('slug', 'digital-delivery')->firstOrFail();
        $paid = Feature::query()->where('slug', 'priority-support')->firstOrFail();

        $assignment = $this->features->activateForActor($owner, $free);
        $this->assertTrue($assignment->is_active);
        $this->assertSame($store->id, $assignment->store_id);

        try {
            $this->features->activateForActor($owner, $paid);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('feature', $e->errors());
        }
    }

    public function test_platform_can_activate_paid_feature_for_store(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Gifted Shop');
        $platform = User::factory()->platformAdmin()->create();
        $paid = Feature::query()->where('slug', 'priority-support')->firstOrFail();

        $assignment = $this->features->activateForStore($platform, $store, $paid);
        $this->assertTrue($assignment->is_active);
        $this->assertSame(FeatureStatus::Paid->value, $assignment->source_status);
    }

    public function test_store_admin_can_view_but_not_activate(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Admin Feat');
        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $catalog = $this->features->catalogForActor($admin);
        $this->assertCount(3, $catalog);

        $this->expectException(AuthorizationException::class);
        $this->features->activateForActor(
            $admin,
            Feature::query()->where('slug', 'order-notes')->firstOrFail(),
        );
    }

    public function test_customer_denied(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Cust Feat');
        $customer = User::factory()->customer()->create();

        $this->expectException(AuthorizationException::class);
        $this->features->catalogForActor($customer);
    }

    public function test_tenant_isolation_and_entitlement_limit(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'A');
        $storeB = $this->stores->createForOwner($ownerB, 'B');
        $freeA = Feature::query()->where('slug', 'digital-delivery')->firstOrFail();
        $freeB = Feature::query()->where('slug', 'order-notes')->firstOrFail();

        $this->features->activateForActor($ownerA, $freeA);
        $this->features->activateForActor($ownerB, $freeB);

        $this->assertSame(1, StoreFeature::query()->where('store_id', $storeA->id)->count());
        $this->assertSame(1, StoreFeature::query()->where('store_id', $storeB->id)->count());

        $this->bindings->bindPlatform('mkt.max_active_entitlements', 1);
        try {
            $this->features->activateForActor($ownerA, $freeB);
            $this->fail('Expected ValidationException for entitlement limit');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('feature', $e->errors());
        }
    }

    public function test_http_catalog_and_activate(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'HTTP Feat');
        $feature = Feature::query()->where('slug', 'order-notes')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('store.features.catalog'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Features/Catalog')
                ->has('features', 3)
                ->where('canActivate', true));

        $this->actingAs($owner)
            ->post(route('store.features.activate'), ['feature_id' => $feature->id])
            ->assertRedirect(route('store.features.active'));

        $this->assertDatabaseHas('store_features', [
            'feature_id' => $feature->id,
            'is_active' => 1,
        ]);
    }

    public function test_customer_http_forbidden(): void
    {
        $customer = User::factory()->customer()->create(['email_verified_at' => now()]);

        $this->actingAs($customer)
            ->get(route('store.features.catalog'))
            ->assertForbidden();
    }
}
