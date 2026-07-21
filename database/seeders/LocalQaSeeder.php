<?php

namespace Database\Seeders;

use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Catalog\ProductFileService;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Features\FeatureAssignmentService;
use App\Models\Feature;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Referral\ReferralService;
use App\Rules\RuleBindingService;
use App\Shipping\ShippingService;
use App\Templates\TemplateAssignmentService;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

/**
 * Deterministic local QA dataset — safe fake credentials only. Never use in production.
 */
class LocalQaSeeder extends Seeder
{
    public const QA_PASSWORD = 'qa-local-only';

    public const QA_BOT_TOKEN = '777000777:AAHlocalQaFakeTok_demo';

    public const QA_STORE_SLUG = 'qa-demo-store';

    public function run(): void
    {
        $this->call([
            RuleCatalogSeeder::class,
            DemoFeatureSeeder::class,
            DemoTemplateSeeder::class,
        ]);

        $bindings = app(RuleBindingService::class);
        $bindings->bindPlatform('subscription.plans_enabled', ['qa-starter']);
        $bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $bindings->bindPlatform('trial.duration_days', 7);

        $password = Hash::make(self::QA_PASSWORD);

        $platformAdmin = User::query()->updateOrCreate(
            ['email' => 'qa-platform@local.test'],
            [
                'name' => 'QA Platform Admin',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
        $platformAdmin->role = \App\Enums\Role::PlatformAdmin;
        $platformAdmin->save();

        $owner = User::query()->updateOrCreate(
            ['email' => 'qa-owner@local.test'],
            [
                'name' => 'QA Store Owner',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
        $owner->role = \App\Enums\Role::StoreOwner;
        $owner->save();

        $storeAdmin = User::query()->updateOrCreate(
            ['email' => 'qa-store-admin@local.test'],
            [
                'name' => 'QA Store Admin',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
        $storeAdmin->role = \App\Enums\Role::StoreAdmin;
        $storeAdmin->save();

        $customer = User::query()->updateOrCreate(
            ['email' => 'qa-customer@local.test'],
            [
                'name' => 'QA Customer',
                'password' => $password,
                'email_verified_at' => now(),
                'telegram_user_id' => 99001,
            ],
        );
        $customer->role = \App\Enums\Role::Customer;
        $customer->save();

        $stores = app(StoreProvisioningService::class);
        $store = Store::query()->where('slug', self::QA_STORE_SLUG)->first();
        if ($store === null) {
            $store = $stores->createForOwner($owner, 'QA Demo Store', self::QA_STORE_SLUG);
        }
        $store->status = StoreStatus::Active;
        $store->default_currency = 'IRR';
        $store->save();

        $hasAdmin = StoreMembership::query()
            ->where('store_id', $store->id)
            ->where('user_id', $storeAdmin->id)
            ->where('status', StoreMembershipStatus::Active)
            ->exists();
        if (! $hasAdmin) {
            $stores->assignAdmin($store, $storeAdmin);
        }

        $bot = TelegramBot::query()->firstOrNew(['store_id' => $store->id]);
        $bot->setRawToken(self::QA_BOT_TOKEN);
        $bot->telegram_bot_id = 777000777;
        $bot->username = 'qa_demo_bot';
        $bot->display_name = 'QA Demo Bot';
        $bot->connection_status = TelegramBotConnectionStatus::Connected;
        $bot->verified_at = now();
        $bot->last_checked_at = now();
        $bot->save();

        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        app(TemplateAssignmentService::class)->assignForStore($owner, $store, $template);

        $digitalFeature = Feature::query()->where('key', 'digital_delivery')->firstOrFail();
        app(FeatureAssignmentService::class)->activateForStore($owner, $store, $digitalFeature);

        app(ShippingService::class)->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);

        $catalog = app(ProductCatalogService::class);

        $physical = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', 'qa-physical-mug')
            ->first();
        if ($physical === null) {
            $physical = $catalog->create($owner, [
                'name' => 'QA Physical Mug',
                'slug' => 'qa-physical-mug',
                'product_type' => 'physical',
                'product_structure' => 'simple',
                'base_price' => 150000,
                'currency' => 'IRR',
                'stock_mode' => 'finite',
                'stock_quantity' => 50,
                'requires_shipping' => false,
            ]);
            $catalog->publish($owner, $physical);
        }

        $digital = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', 'qa-digital-guide')
            ->first();
        if ($digital === null) {
            $digital = $catalog->create($owner, [
                'name' => 'QA Digital Guide',
                'slug' => 'qa-digital-guide',
                'product_type' => 'digital',
                'product_structure' => 'simple',
                'base_price' => 99000,
                'currency' => 'IRR',
                'stock_mode' => 'unlimited',
                'requires_shipping' => false,
            ]);
            $catalog->publish($owner, $digital);
        }

        $files = app(ProductFileService::class);
        if ($digital->digitalFiles()->count() === 0) {
            $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aura_qa_sample.pdf';
            file_put_contents($path, '%PDF-1.4 QA sample digital file for local testing only');
            $upload = new UploadedFile($path, 'qa-sample-guide.pdf', 'application/pdf', null, true);
            $files->upload($owner, $digital, $upload);
        }

        app(ReferralService::class)->updateProgram($store, [
            'enabled' => true,
            'allow_self_referral' => false,
            'description' => 'Local QA referral program (fake rewards only).',
            'reward_referrer' => [
                'schema_version' => 1,
                'target' => 'feature_entitlement',
                'key' => 'digital_delivery',
                'duration_days' => 7,
            ],
            'reward_referred_customer' => [
                'schema_version' => 1,
                'target' => 'feature_access',
                'key' => 'order_notes',
                'duration_days' => 7,
            ],
        ]);

        $plans = app(SubscriptionPlanService::class);
        $existingPlan = \App\Models\SubscriptionPlan::query()->where('slug', 'qa-starter')->first();
        if ($existingPlan === null) {
            $plan = $plans->create($platformAdmin, [
                'name' => 'QA Starter',
                'slug' => 'qa-starter',
                'billing_period' => 'monthly',
                'price_minor' => 500000,
                'currency' => 'IRR',
                'trial_days' => 7,
                'configuration' => [
                    'schema_version' => 1,
                    'feature_keys' => ['digital_delivery'],
                    'rule_keys' => [],
                ],
            ]);
            $plans->publish($platformAdmin, $plan);
        }

        $this->command?->info('Local QA seed complete.');
        $this->command?->info('Store slug: '.self::QA_STORE_SLUG);
        $this->command?->info('Mini App boot: /m/'.self::QA_STORE_SLUG.'/');
        $this->command?->info('Fake bot token (local only): '.self::QA_BOT_TOKEN);
    }
}
