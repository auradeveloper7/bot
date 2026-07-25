<?php

namespace Tests\Feature\Platform;

use App\Enums\FeatureStatus;
use App\Enums\PlanStatus;
use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Models\StoreEntitlement;
use App\Models\StoreFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformFeatureCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
    }

    public function test_platform_admin_can_open_features_index(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->get(route('platform.features.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Features/Index')
                ->has('features')
                ->has('enable_statuses'));
    }

    public function test_platform_admin_can_create_category(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->get(route('platform.features.categories.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Platform/Features/CategoryForm'));

        $this->actingAs($platform)
            ->post(route('platform.features.categories.store'), [
                'name' => 'Ops',
                'slug' => 'ops',
                'description' => 'Operations',
                'sort_order' => 5,
            ])
            ->assertRedirect(route('platform.features.index'));

        $this->assertDatabaseHas('feature_categories', [
            'slug' => 'ops',
            'name' => 'Ops',
        ]);
    }

    public function test_platform_admin_can_create_feature(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $category = FeatureCategory::query()->where('slug', 'commerce')->firstOrFail();

        $this->actingAs($platform)
            ->get(route('platform.features.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Features/FeatureForm')
                ->where('feature', null)
                ->has('categories'));

        $this->actingAs($platform)
            ->post(route('platform.features.store'), [
                'feature_category_id' => $category->id,
                'name' => 'Audit Log',
                'slug' => 'audit-log',
                'key' => 'audit_log',
                'description' => 'Track changes',
                'status' => FeatureStatus::Free->value,
                'is_visible' => true,
                'sort_order' => 20,
                'icon' => 'chart',
                'badge_label' => 'New',
                'requires_wizard' => false,
                'tags' => ['ops'],
            ])
            ->assertRedirect(route('platform.features.index'));

        $feature = Feature::query()->where('key', 'audit_log')->firstOrFail();
        $this->assertSame('Audit Log', $feature->name);
        $this->assertSame(FeatureStatus::Free, $feature->status);
        $this->assertSame('chart', $feature->configuration['ui']['icon'] ?? null);
    }

    public function test_create_rejects_invalid_payload(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $category = FeatureCategory::query()->firstOrFail();

        $this->actingAs($platform)
            ->from(route('platform.features.create'))
            ->post(route('platform.features.store'), [
                'feature_category_id' => $category->id,
                'name' => '',
                'key' => '',
                'status' => FeatureStatus::Free->value,
                'icon' => 'not-an-icon',
            ])
            ->assertRedirect(route('platform.features.create'))
            ->assertSessionHasErrors(['name', 'key', 'icon']);
    }

    public function test_create_rejects_duplicate_key(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $category = FeatureCategory::query()->firstOrFail();

        $this->actingAs($platform)
            ->from(route('platform.features.create'))
            ->post(route('platform.features.store'), [
                'feature_category_id' => $category->id,
                'name' => 'Dup',
                'key' => 'digital_delivery',
                'status' => FeatureStatus::Free->value,
                'icon' => 'box',
            ])
            ->assertRedirect(route('platform.features.create'))
            ->assertSessionHasErrors(['key']);
    }

    public function test_platform_admin_can_edit_and_update_feature(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $this->actingAs($platform)
            ->get(route('platform.features.edit', $feature))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Features/FeatureForm')
                ->where('feature.id', $feature->id)
                ->where('feature.key', 'order_notes'));

        $this->actingAs($platform)
            ->post(route('platform.features.update', $feature), [
                'feature_category_id' => $feature->feature_category_id,
                'name' => 'Order Notes Plus',
                'slug' => $feature->slug,
                'key' => 'should_be_ignored',
                'description' => 'Updated',
                'status' => FeatureStatus::Free->value,
                'is_visible' => true,
                'sort_order' => 8,
                'icon' => 'spark',
                'badge_label' => 'Free',
                'requires_wizard' => false,
                'tags' => ['orders'],
            ])
            ->assertRedirect(route('platform.features.index'));

        $feature->refresh();
        $this->assertSame('Order Notes Plus', $feature->name);
        $this->assertSame('order_notes', $feature->key);
        $this->assertSame(8, $feature->sort_order);
    }

    public function test_disable_and_enable_preserve_bindings(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = app(StoreProvisioningService::class)->createForOwner($owner, 'Feat Bind Shop');
        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();

        $assignment = StoreFeature::query()->create([
            'store_id' => $store->id,
            'feature_id' => $feature->id,
            'assigned_by_user_id' => $platform->id,
            'source_status' => FeatureStatus::Free->value,
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $entitlement = StoreEntitlement::query()->create([
            'store_id' => $store->id,
            'feature_id' => $feature->id,
            'entitlement_key' => 'digital_delivery',
            'type' => 'gifted',
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => null,
            'source' => 'platform_gift',
            'granted_by_user_id' => $platform->id,
        ]);

        $plan = SubscriptionPlan::factory()->create([
            'status' => PlanStatus::Draft,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => [],
            ],
        ]);

        $this->actingAs($platform)
            ->post(route('platform.features.disable', $feature))
            ->assertRedirect(route('platform.features.index'));

        $feature->refresh();
        $this->assertSame(FeatureStatus::Disabled, $feature->status);
        $this->assertFalse($feature->is_visible);
        $this->assertDatabaseHas('store_features', [
            'id' => $assignment->id,
            'feature_id' => $feature->id,
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('store_entitlements', [
            'id' => $entitlement->id,
            'feature_id' => $feature->id,
        ]);
        $this->assertSame(
            ['digital_delivery'],
            $plan->fresh()->configuration['feature_keys'] ?? null,
        );

        $this->actingAs($platform)
            ->post(route('platform.features.enable', $feature), [
                'status' => FeatureStatus::Free->value,
                'is_visible' => true,
            ])
            ->assertRedirect(route('platform.features.index'));

        $feature->refresh();
        $this->assertSame(FeatureStatus::Free, $feature->status);
        $this->assertTrue($feature->is_visible);
        $this->assertSame($feature->id, $assignment->fresh()->feature_id);
        $this->assertSame($feature->id, $entitlement->fresh()->feature_id);
        $this->assertSame(
            ['digital_delivery'],
            $plan->fresh()->configuration['feature_keys'] ?? null,
        );
    }

    public function test_owner_and_customer_cannot_manage_features(): void
    {
        $owner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner($owner, 'Owner Feat Shop');
        $customer = User::factory()->customer()->create();
        $feature = Feature::query()->firstOrFail();
        $category = FeatureCategory::query()->firstOrFail();

        foreach ([$owner, $customer] as $user) {
            $this->actingAs($user)
                ->get(route('platform.features.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('platform.features.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.features.store'), [
                    'feature_category_id' => $category->id,
                    'name' => 'Nope',
                    'key' => 'nope_key',
                    'status' => FeatureStatus::Free->value,
                    'icon' => 'spark',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('platform.features.edit', $feature))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.features.update', $feature), [
                    'feature_category_id' => $feature->feature_category_id,
                    'name' => 'Nope',
                    'status' => FeatureStatus::Free->value,
                    'icon' => 'spark',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.features.disable', $feature))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.features.enable', $feature), [
                    'status' => FeatureStatus::Free->value,
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.features.categories.store'), [
                    'name' => 'Nope Cat',
                ])
                ->assertForbidden();
        }
    }
}
