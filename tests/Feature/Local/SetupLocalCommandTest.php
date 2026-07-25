<?php

namespace Tests\Feature\Local;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\TrialStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreTrial;
use App\Models\TelegramBot;
use App\Models\User;
use Database\Seeders\LocalQaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SetupLocalCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_setup_local_runs_first_time_and_prints_accounts(): void
    {
        $this->artisan('aura:setup-local')
            ->expectsOutputToContain('Local QA ready')
            ->expectsOutputToContain('qa-owner@local.test')
            ->expectsOutputToContain(LocalQaSeeder::QA_PASSWORD)
            ->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'qa-platform@local.test')->exists());
        $this->assertTrue(User::query()->where('email', 'qa-owner@local.test')->exists());
        $this->assertTrue(User::query()->where('email', 'qa-customer-2@local.test')->exists());

        $store = Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->first();
        $this->assertNotNull($store);
        $this->assertSame('6037991122334455', $store->card_to_card_number);
        $this->assertNotNull($store->support_phone);

        $bot = TelegramBot::query()->where('store_id', $store->id)->first();
        $this->assertNotNull($bot);
        $this->assertSame('connected', $bot->connection_status->value);
        $this->assertNotNull($bot->webhook_synced_at);
        $this->assertNotNull($bot->menu_button_synced_at);

        $this->assertTrue(
            StoreTrial::query()
                ->where('store_id', $store->id)
                ->where('status', TrialStatus::Active)
                ->exists(),
        );

        $this->assertGreaterThanOrEqual(
            5,
            Product::query()->where('store_id', $store->id)->where('status', ProductStatus::Published)->count(),
        );
        $this->assertTrue(
            Product::query()->where('store_id', $store->id)->where('slug', 'qa-draft-notebook')->exists(),
        );

        $this->assertGreaterThanOrEqual(5, Order::query()->where('store_id', $store->id)->where('notes', 'like', '[QA:%')->count());
        $this->assertTrue(Payment::query()->where('store_id', $store->id)->where('status', PaymentStatus::AwaitingReview)->exists());
        $this->assertTrue(Payment::query()->where('store_id', $store->id)->where('status', PaymentStatus::Succeeded)->exists());
        $this->assertTrue(Payment::query()->where('store_id', $store->id)->where('status', PaymentStatus::Failed)->exists());
        $this->assertTrue(
            Order::query()->where('store_id', $store->id)->where('notes', '[QA:completed]')->where('status', OrderStatus::Completed)->exists(),
        );
    }

    public function test_setup_local_is_idempotent_on_second_run(): void
    {
        $this->artisan('aura:setup-local')->assertSuccessful();

        $userCount = User::query()->where('email', 'like', 'qa-%@local.test')->count();
        $orderCount = Order::query()->where('notes', 'like', '[QA:%')->count();
        $productCount = Product::query()->where('store_id', Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->value('id'))->count();

        $this->artisan('aura:setup-local')->assertSuccessful();

        $this->assertSame($userCount, User::query()->where('email', 'like', 'qa-%@local.test')->count());
        $this->assertSame($orderCount, Order::query()->where('notes', 'like', '[QA:%')->count());
        $this->assertSame(
            $productCount,
            Product::query()->where('store_id', Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->value('id'))->count(),
        );
        $this->assertSame(1, Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->count());
    }

    public function test_setup_local_refuses_production_environment(): void
    {
        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        $this->artisan('aura:setup-local')
            ->expectsOutputToContain('cannot run in production')
            ->assertFailed();

        $this->assertSame(0, User::query()->where('email', 'qa-owner@local.test')->count());
    }

    public function test_qa_accounts_are_role_isolated(): void
    {
        $this->artisan('aura:setup-local')->assertSuccessful();

        $platform = User::query()->where('email', 'qa-platform@local.test')->firstOrFail();
        $owner = User::query()->where('email', 'qa-owner@local.test')->firstOrFail();
        $customer = User::query()->where('email', 'qa-customer@local.test')->firstOrFail();

        $this->assertSame(Role::PlatformAdmin, $platform->role);
        $this->assertSame(Role::StoreOwner, $owner->role);
        $this->assertSame(Role::Customer, $customer->role);

        $this->actingAs($customer)
            ->get(route('owner.dashboard'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('platform.overview'))
            ->assertForbidden();

        $this->actingAs($platform)
            ->get(route('platform.overview'))
            ->assertOk();
    }

    public function test_local_preview_still_works_after_setup(): void
    {
        $this->artisan('aura:setup-local')->assertSuccessful();

        $this->app['env'] = 'local';
        config(['app.env' => 'local', 'app.debug' => true]);

        $store = Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->firstOrFail();

        $this->get(route('miniapp.local-preview', $store))
            ->assertRedirect(route('miniapp.home', $store));

        $this->assertAuthenticated();
        $this->assertSame(LocalQaSeeder::QA_TELEGRAM_USER_ID, auth()->user()->telegram_user_id);
    }

    public function test_artisan_list_includes_setup_local(): void
    {
        Artisan::call('list', ['--raw' => true]);
        $this->assertStringContainsString('aura:setup-local', Artisan::output());
    }
}
