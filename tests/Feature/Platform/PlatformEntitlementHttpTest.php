<?php

namespace Tests\Feature\Platform;

use App\Entitlements\StoreEntitlementService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Models\Feature;
use App\Models\StoreEntitlement;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformEntitlementHttpTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private StoreEntitlementService $entitlements;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->entitlements = app(StoreEntitlementService::class);
    }

    public function test_platform_admin_can_gift_entitlement(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Gift Store');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $this->actingAs($platform)
            ->from(route('platform.entitlements.index'))
            ->post(route('platform.entitlements.gift'), [
                'store_id' => $store->id,
                'feature_id' => $feature->id,
            ])
            ->assertRedirect(route('platform.entitlements.index'))
            ->assertSessionHas('status');

        $row = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'order_notes')
            ->firstOrFail();

        $this->assertSame(EntitlementType::Gifted, $row->type);
        $this->assertSame(EntitlementStatus::Active, $row->status);
        $this->assertSame('platform_gift', $row->source);
    }

    public function test_invalid_store_id_returns_validation_error(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $this->actingAs($platform)
            ->from(route('platform.entitlements.index'))
            ->post(route('platform.entitlements.gift'), [
                'store_id' => 999999,
                'feature_id' => $feature->id,
            ])
            ->assertRedirect(route('platform.entitlements.index'))
            ->assertSessionHasErrors('store_id');
    }

    public function test_invalid_feature_id_returns_validation_error(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Gift Feature');

        $this->actingAs($platform)
            ->from(route('platform.entitlements.index'))
            ->post(route('platform.entitlements.gift'), [
                'store_id' => $store->id,
                'feature_id' => 999999,
            ])
            ->assertRedirect(route('platform.entitlements.index'))
            ->assertSessionHasErrors('feature_id');
    }

    public function test_non_platform_roles_cannot_gift(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $customer = User::factory()->customer()->create();
        $store = $this->stores->createForOwner($owner, 'Denied Gift');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        foreach ([$owner, $admin, $customer] as $user) {
            $this->actingAs($user)
                ->post(route('platform.entitlements.gift'), [
                    'store_id' => $store->id,
                    'feature_id' => $feature->id,
                ])
                ->assertForbidden();
        }
    }

    public function test_index_syncs_expired_entitlements_and_keeps_future_active(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Expire Sync');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();
        $other = Feature::query()->where('key', 'digital_delivery')->firstOrFail();

        $due = $this->entitlements->grant(
            actor: $platform,
            store: $store,
            entitlementKey: $feature->key,
            type: EntitlementType::Gifted,
            feature: $feature,
            startsAt: now()->subDays(2),
            endsAt: now()->addDays(2),
            source: 'platform_gift',
            meta: ['gifted_by_user_id' => $platform->id],
        );

        $future = $this->entitlements->grant(
            actor: $platform,
            store: $store,
            entitlementKey: $other->key,
            type: EntitlementType::Gifted,
            feature: $other,
            startsAt: now()->subDay(),
            endsAt: now()->addDay(),
            source: 'platform_gift',
            meta: ['gifted_by_user_id' => $platform->id],
        );

        $due->ends_at = now()->subMinute();
        $due->save();

        $this->assertSame(EntitlementStatus::Active, $due->fresh()->status);

        $this->actingAs($platform)
            ->get(route('platform.entitlements.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Entitlements/Index')
                ->has('entitlements')
                ->where('entitlements', function ($rows) use ($due, $future) {
                    $items = collect($rows);
                    $expired = $items->firstWhere('id', $due->id);
                    $active = $items->firstWhere('id', $future->id);

                    return $expired !== null
                        && ($expired['status'] ?? null) === 'expired'
                        && $active !== null
                        && ($active['status'] ?? null) === 'active';
                }));

        $this->assertSame(EntitlementStatus::Expired, $due->fresh()->status);
        $this->assertSame(EntitlementStatus::Active, $future->fresh()->status);

        // Idempotent second pass.
        $this->actingAs($platform)
            ->get(route('platform.entitlements.index'))
            ->assertOk();

        $this->assertSame(EntitlementStatus::Expired, $due->fresh()->status);
        $this->assertSame(EntitlementStatus::Active, $future->fresh()->status);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('status', EntitlementStatus::Expired)
                ->count(),
        );
    }

    public function test_index_sync_is_tenant_scoped_per_due_store(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'A Sync');
        $storeB = $this->stores->createForOwner($ownerB, 'B Sync');
        $feature = Feature::query()->where('key', 'order_notes')->firstOrFail();

        $dueA = $this->entitlements->grant(
            actor: $platform,
            store: $storeA,
            entitlementKey: $feature->key,
            type: EntitlementType::Gifted,
            feature: $feature,
            startsAt: now()->subDays(2),
            endsAt: now()->addDays(2),
            source: 'platform_gift',
        );

        $activeB = $this->entitlements->grant(
            actor: $platform,
            store: $storeB,
            entitlementKey: $feature->key,
            type: EntitlementType::Gifted,
            feature: $feature,
            startsAt: now()->subDay(),
            endsAt: now()->addDay(),
            source: 'platform_gift',
        );

        $dueA->ends_at = now()->subMinute();
        $dueA->save();

        $this->actingAs($platform)
            ->get(route('platform.entitlements.index'))
            ->assertOk();

        $this->assertSame(EntitlementStatus::Expired, $dueA->fresh()->status);
        $this->assertSame(EntitlementStatus::Active, $activeB->fresh()->status);
        $this->assertSame((int) $storeA->id, (int) $dueA->fresh()->store_id);
        $this->assertSame((int) $storeB->id, (int) $activeB->fresh()->store_id);
    }
}
