<?php

namespace Tests\Feature\Entitlements;

use App\Catalog\ProductCatalogService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\StoreStatus;
use App\Entitlements\EntitlementEvaluationService;
use App\Entitlements\StoreEntitlementService;
use App\Features\FeatureAssignmentService;
use App\Models\Feature;
use App\Models\StoreEntitlement;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreEntitlementTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private FeatureAssignmentService $features;

    private StoreEntitlementService $entitlements;

    private EntitlementEvaluationService $evaluator;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->features = app(FeatureAssignmentService::class);
        $this->entitlements = app(StoreEntitlementService::class);
        $this->evaluator = app(EntitlementEvaluationService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_feature_activation_grants_unlimited_free_entitlement(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Entitled');
        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();

        $assignment = $this->features->activateForActor($owner, $feature);

        $this->assertTrue($assignment->is_active);
        $this->assertTrue($this->evaluator->isActive($store, 'digital_delivery'));

        $row = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'digital_delivery')
            ->where('status', EntitlementStatus::Active)
            ->first();

        $this->assertNotNull($row);
        $this->assertSame(EntitlementType::Free, $row->type);
        $this->assertNull($row->ends_at);
        $this->assertTrue($row->isUnlimitedDuration());
    }

    public function test_time_based_entitlement_expires_lazily(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Trial Store');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $this->entitlements->grantForFeature(
            actor: $owner,
            store: $store,
            feature: $feature,
            type: EntitlementType::Trial,
            startsAt: now()->subDays(10),
            endsAt: now()->subDay(),
            source: 'platform_trial',
        );

        $this->assertFalse($this->evaluator->isActive($store, $feature->key));

        $row = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', $feature->key)
            ->first();

        $this->assertSame(EntitlementStatus::Expired, $row->status);
    }

    public function test_prevents_duplicate_active_entitlements_for_same_key(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Dup');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $first = $this->features->activateForActor($owner, $feature);
        $second = $this->features->activateForActor($owner, $feature);

        $this->assertSame($first->feature_id, $second->feature_id);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', $feature->key)
                ->where('status', EntitlementStatus::Active)
                ->count(),
        );
    }

    public function test_max_active_entitlements_via_business_rules(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Capped');
        $this->bindings->bindPlatform('mkt.max_active_entitlements', 1);

        $digital = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        $notes = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $this->features->activateForActor($owner, $digital);

        try {
            $this->features->activateForActor($owner, $notes);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('entitlement', $e->errors());
        }
    }

    public function test_lifecycle_transitions_and_invalid_paths(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Lifecycle');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $entitlement = $this->entitlements->grantForFeature($owner, $store, $feature);
        $suspended = $this->entitlements->transition($owner, $entitlement, EntitlementStatus::Suspended);
        $this->assertSame(EntitlementStatus::Suspended, $suspended->status);
        $this->assertFalse($this->evaluator->isActive($store, $feature->key));

        $reactivated = $this->entitlements->transition($owner, $suspended, EntitlementStatus::Active);
        $this->assertTrue($this->evaluator->isActive($store, $feature->key));

        $cancelled = $this->entitlements->transition($owner, $reactivated, EntitlementStatus::Cancelled);
        $this->assertSame(EntitlementStatus::Cancelled, $cancelled->status);

        try {
            $this->entitlements->transition($owner, $cancelled, EntitlementStatus::Active);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
    }

    public function test_tenant_isolation_for_entitlements(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'A');
        $this->stores->createForOwner($ownerB, 'B');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $entitlement = $this->entitlements->grantForFeature($ownerA, $storeA, $feature);

        try {
            $this->entitlements->findForActor($ownerB, $entitlement->id);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->actingAs($ownerB)
            ->get(route('store.entitlements.show', $entitlement))
            ->assertForbidden();
    }

    public function test_digital_publish_uses_entitlement_evaluation(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Digital Gate');
        $store->status = StoreStatus::Active;
        $store->save();

        $catalog = app(ProductCatalogService::class);
        $product = $catalog->create($owner, [
            'name' => 'Ebook',
            'product_type' => 'digital',
            'product_structure' => 'simple',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => 'unlimited',
        ]);

        try {
            $catalog->publish($owner, $product);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product_type', $e->errors());
        }

        $feature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        $this->features->activateForActor($owner, $feature);
        $published = $catalog->publish($owner, $product->fresh());
        $this->assertTrue($published->status->value === 'published');
    }

    public function test_rule_key_binding_validated_against_catalog(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Rules');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $ok = $this->entitlements->grant(
            actor: $owner,
            store: $store,
            entitlementKey: $feature->key,
            type: EntitlementType::Promotional,
            feature: $feature,
            ruleKey: 'product.max_products',
            source: 'platform_promo',
        );
        $this->assertSame('product.max_products', $ok->rule_key);

        try {
            $this->entitlements->grant(
                actor: $owner,
                store: $store,
                entitlementKey: 'custom.cap',
                type: EntitlementType::Gifted,
                ruleKey: 'not.a.real.rule',
                source: 'platform_gift',
            );
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('rule_key', $e->errors());
        }
    }

    public function test_owner_entitlement_pages(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'UI');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();
        $entitlement = $this->entitlements->grantForFeature($owner, $store, $feature);

        $this->actingAs($owner)
            ->get(route('store.entitlements.index'))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('store.entitlements.show', $entitlement))
            ->assertOk();

        $customer = User::factory()->customer()->create();
        $this->actingAs($customer)
            ->get(route('store.entitlements.index'))
            ->assertForbidden();
    }

    public function test_deactivate_feature_cancels_entitlement(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Cancel');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $this->features->activateForActor($owner, $feature);
        $this->features->deactivateForActor($owner, $feature);

        $this->assertFalse($this->evaluator->isActive($store, $feature->key));
        $this->assertSame(
            EntitlementStatus::Cancelled,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', $feature->key)
                ->first()
                ->status,
        );
    }
}
