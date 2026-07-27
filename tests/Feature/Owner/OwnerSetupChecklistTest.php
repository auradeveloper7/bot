<?php

namespace Tests\Feature\Owner;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Models\SubscriptionPlan;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Owner\OwnerSetupChecklistBuilder;
use App\Rules\RuleBindingService;
use App\Templates\TemplateAssignmentService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OwnerSetupChecklistTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private SubscriptionPlanService $plans;

    private StoreSubscriptionService $subscriptions;

    private StoreTrialService $trials;

    private RuleBindingService $bindings;

    private ProductCatalogService $catalog;

    private TemplateAssignmentService $templates;

    private OwnerSetupChecklistBuilder $checklist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->trials = app(StoreTrialService::class);
        $this->bindings = app(RuleBindingService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->templates = app(TemplateAssignmentService::class);
        $this->checklist = app(OwnerSetupChecklistBuilder::class);
    }

    /**
     * @param  list<string>  $featureKeys
     */
    private function publishPlan(User $admin, string $slug, array $featureKeys = ['order_notes']): SubscriptionPlan
    {
        $plan = $this->plans->create($admin, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 500000,
            'currency' => 'IRR',
            'trial_days' => 7,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => $featureKeys,
                'rule_keys' => [],
            ],
        ]);

        $published = $this->plans->publish($admin, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', [$slug]);
        $this->bindings->bindPlatform('trial.capability_pack', $featureKeys);
        $this->bindings->bindPlatform('trial.duration_days', 14);

        return $published;
    }

    public function test_fresh_owner_sees_incomplete_checklist_with_store_complete(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Fresh Shop');

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Owner/Dashboard')
                ->where('setup_checklist.visible', true)
                ->where('setup_checklist.ready', false)
                ->where('setup_checklist.completed_count', 1)
                ->where('setup_checklist.total_count', 10)
                ->where('setup_checklist.percent', 10)
                ->where('setup_checklist.next_step_key', 'billing')
                ->where('setup_checklist.steps.0.key', 'store')
                ->where('setup_checklist.steps.0.complete', true)
                ->where('setup_checklist.steps.1.key', 'billing')
                ->where('setup_checklist.steps.1.complete', false)
            );
    }

    public function test_progress_updates_as_real_data_is_completed(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Progress Shop');
        $this->publishPlan($admin, 'setup-plan');

        $payload = $this->checklist->forActor($owner, $store);
        $this->assertNotNull($payload);
        $this->assertSame(1, $payload['completed_count']);

        $this->trials->start($owner);
        $payload = $this->checklist->forActor($owner->fresh(), $store->fresh());
        $this->assertTrue(collect($payload['steps'])->firstWhere('key', 'billing')['complete']);

        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $this->templates->assignForActor($owner, $template);
        $payload = $this->checklist->forActor($owner->fresh(), $store->fresh());
        $this->assertTrue(collect($payload['steps'])->firstWhere('key', 'template')['complete']);

        $store->forceFill([
            'support_phone' => '09120000000',
            'card_to_card_number' => '6037991234567890',
            'card_to_card_holder_name' => 'Owner Name',
        ])->save();

        $payload = $this->checklist->forActor($owner->fresh(), $store->fresh());
        $this->assertTrue(collect($payload['steps'])->firstWhere('key', 'settings')['complete']);
        $this->assertTrue(collect($payload['steps'])->firstWhere('key', 'card')['complete']);

        TelegramBot::factory()->create([
            'store_id' => $store->id,
            'connection_status' => TelegramBotConnectionStatus::Connected,
            'webhook_synced_at' => now(),
            'menu_button_synced_at' => now(),
        ]);

        $this->catalog->createCategory($owner, ['name' => 'عمومی', 'slug' => 'general']);
        $product = $this->catalog->create($owner, [
            'name' => 'محصول آماده',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Unlimited->value,
        ]);
        $this->catalog->publish($owner, $product);

        $store->status = StoreStatus::Active;
        $store->save();

        $payload = $this->checklist->forActor($owner->fresh(), $store->fresh());
        $this->assertTrue($payload['ready']);
        $this->assertSame(100, $payload['percent']);
        $this->assertNull($payload['next_step_key']);
        $this->assertSame(10, $payload['completed_count']);
    }

    public function test_store_without_card_is_not_ready(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'No Card');
        $this->publishPlan($admin, 'no-card-plan');
        $this->trials->start($owner);
        $this->templates->assignForActor($owner, Template::query()->where('slug', 'aura-classic')->firstOrFail());
        $store->forceFill(['support_phone' => '09121112233'])->save();
        TelegramBot::factory()->create([
            'store_id' => $store->id,
            'webhook_synced_at' => now(),
            'menu_button_synced_at' => now(),
        ]);
        $this->catalog->createCategory($owner, ['name' => 'Cat', 'slug' => 'cat']);
        $product = $this->catalog->create($owner, [
            'name' => 'Item',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Unlimited->value,
        ]);
        $this->catalog->publish($owner, $product);
        $store->status = StoreStatus::Active;
        $store->save();

        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertFalse($payload['ready']);
        $this->assertFalse(collect($payload['steps'])->firstWhere('key', 'card')['complete']);
    }

    public function test_store_without_bot_is_not_ready(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'No Bot');
        $this->publishPlan($admin, 'no-bot-plan');
        $this->trials->start($owner);
        $this->templates->assignForActor($owner, Template::query()->where('slug', 'aura-classic')->firstOrFail());
        $store->forceFill([
            'support_phone' => '09121112233',
            'card_to_card_number' => '6037991234567890',
            'card_to_card_holder_name' => 'Owner',
            'status' => StoreStatus::Active,
        ])->save();
        $this->catalog->createCategory($owner, ['name' => 'Cat', 'slug' => 'cat']);
        $product = $this->catalog->create($owner, [
            'name' => 'Item',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Unlimited->value,
        ]);
        $this->catalog->publish($owner, $product);

        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertFalse($payload['ready']);
        $this->assertFalse(collect($payload['steps'])->firstWhere('key', 'bot')['complete']);
        $this->assertFalse(collect($payload['steps'])->firstWhere('key', 'telegram_ready')['complete']);
    }

    public function test_inactive_or_out_of_stock_product_does_not_count(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Stock Shop');

        $draft = $this->catalog->create($owner, [
            'name' => 'Draft',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Unlimited->value,
        ]);
        $this->assertSame(ProductStatus::Draft, $draft->status);

        $payload = $this->checklist->forActor($owner, $store);
        $this->assertFalse(collect($payload['steps'])->firstWhere('key', 'product')['complete']);

        $empty = $this->catalog->create($owner, [
            'name' => 'Empty',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Finite->value,
            'stock_quantity' => 0,
        ]);
        $this->catalog->publish($owner, $empty);

        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertFalse(collect($payload['steps'])->firstWhere('key', 'product')['complete']);

        $ok = $this->catalog->create($owner, [
            'name' => 'Sellable',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Finite->value,
            'stock_quantity' => 3,
        ]);
        $this->catalog->publish($owner, $ok);

        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertTrue(collect($payload['steps'])->firstWhere('key', 'product')['complete']);
    }

    public function test_other_owner_cannot_see_first_store_checklist(): void
    {
        $ownerA = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $ownerB = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $storeA = $this->stores->createForOwner($ownerA, 'Store A');
        $this->stores->createForOwner($ownerB, 'Store B');

        $this->assertNull($this->checklist->forActor($ownerB, $storeA));

        $this->actingAs($ownerB)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('store.name', 'Store B')
                ->where('setup_checklist.visible', true)
            );
    }

    public function test_platform_admin_does_not_receive_owner_checklist(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Admin View');
        $admin = User::factory()->platformAdmin()->create(['email_verified_at' => now()]);

        $this->assertNull($this->checklist->forActor($admin, $store));

        // Platform admins are not store owners; dashboard redirects to onboarding — no checklist leak.
        $this->actingAs($admin)
            ->get(route('owner.dashboard'))
            ->assertRedirect(route('owner.setup.show', ['step' => 'store']));
    }

    public function test_ready_becomes_incomplete_when_store_closes_or_bot_disconnects(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $store = $this->stores->createForOwner($owner, 'Ready Shop');
        $this->publishPlan($admin, 'ready-plan');
        $this->trials->start($owner);
        $this->templates->assignForActor($owner, Template::query()->where('slug', 'aura-classic')->firstOrFail());
        $store->forceFill([
            'support_phone' => '09121112233',
            'card_to_card_number' => '6037991234567890',
            'card_to_card_holder_name' => 'Owner',
            'status' => StoreStatus::Active,
        ])->save();
        $bot = TelegramBot::factory()->create([
            'store_id' => $store->id,
            'webhook_synced_at' => now(),
            'menu_button_synced_at' => now(),
        ]);
        $this->catalog->createCategory($owner, ['name' => 'Cat', 'slug' => 'cat']);
        $product = $this->catalog->create($owner, [
            'name' => 'Item',
            'base_price' => 1000,
            'currency' => 'IRR',
            'stock_mode' => StockMode::Unlimited->value,
        ]);
        $this->catalog->publish($owner, $product);

        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertTrue($payload['ready']);

        $store->status = StoreStatus::Draft;
        $store->save();
        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertFalse($payload['ready']);
        $this->assertSame('store_open', $payload['next_step_key']);

        $store->status = StoreStatus::Active;
        $store->save();
        $bot->connection_status = TelegramBotConnectionStatus::Disconnected;
        $bot->save();

        $payload = $this->checklist->forActor($owner, $store->fresh());
        $this->assertFalse($payload['ready']);
        $this->assertFalse(collect($payload['steps'])->firstWhere('key', 'bot')['complete']);
    }

    public function test_dashboard_exposes_step_links(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'Links Shop');

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('setup_checklist.steps.4.href', route('owner.settings.edit', absolute: false))
                ->where('setup_checklist.steps.5.href', route('owner.telegram-bot.show', absolute: false))
                ->where('setup_checklist.steps.8.href', route('owner.products.index', absolute: false))
            );
    }
}
