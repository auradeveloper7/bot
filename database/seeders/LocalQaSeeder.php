<?php

namespace Database\Seeders;

use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use App\Billing\SubscriptionPlanService;
use App\Catalog\ProductCatalogService;
use App\Catalog\ProductFileService;
use App\Catalog\ProductImageService;
use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Enums\TrialStatus;
use App\Features\FeatureAssignmentService;
use App\Models\Feature;
use App\Models\Order;
use App\Models\PlatformCardToCardSetting;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\StoreTrial;
use App\Models\SubscriptionPlan;
use App\Models\TelegramBot;
use App\Models\Template;
use App\Models\User;
use App\Payments\PaymentService;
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

    public const QA_TELEGRAM_USER_ID = 99001;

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
        $platformAdmin->role = Role::PlatformAdmin;
        $platformAdmin->save();

        $owner = User::query()->updateOrCreate(
            ['email' => 'qa-owner@local.test'],
            [
                'name' => 'QA Store Owner',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
        $owner->role = Role::StoreOwner;
        $owner->save();

        $storeAdmin = User::query()->updateOrCreate(
            ['email' => 'qa-store-admin@local.test'],
            [
                'name' => 'QA Store Admin',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
        $storeAdmin->role = Role::StoreAdmin;
        $storeAdmin->save();

        $customer = User::query()->updateOrCreate(
            ['email' => 'qa-customer@local.test'],
            [
                'name' => 'QA Customer',
                'password' => $password,
                'email_verified_at' => now(),
                'telegram_user_id' => self::QA_TELEGRAM_USER_ID,
            ],
        );
        $customer->role = Role::Customer;
        $customer->save();

        $customer2 = User::query()->updateOrCreate(
            ['email' => 'qa-customer-2@local.test'],
            [
                'name' => 'QA Customer Two',
                'password' => $password,
                'email_verified_at' => now(),
                'telegram_user_id' => self::QA_TELEGRAM_USER_ID + 1,
            ],
        );
        $customer2->role = Role::Customer;
        $customer2->save();

        $stores = app(StoreProvisioningService::class);
        $store = Store::query()->where('slug', self::QA_STORE_SLUG)->first();
        if ($store === null) {
            $store = $stores->createForOwner($owner, 'QA Demo Store', self::QA_STORE_SLUG);
        }
        $store->status = StoreStatus::Active;
        $store->default_currency = 'IRR';
        $store->name = 'فروشگاه دمو آورا';
        $store->support_phone = '02191000000';
        $store->support_email = 'qa-store@local.test';
        $store->card_to_card_number = '6037991122334455';
        $store->card_to_card_holder_name = 'QA Demo Store';
        $store->card_to_card_instructions = 'Local QA only — transfer then upload a fake receipt.';
        $store->payment_preferences = [
            'card_to_card' => true,
            'online_gateway' => false,
        ];
        $store->save();

        PlatformCardToCardSetting::upsertDestination([
            'card_number' => '6219861020304050',
            'card_holder_name' => 'Aura QA Platform',
            'instructions' => 'Local QA Aura card — not a real account.',
        ]);

        $bindings->bindPlatform('pay.online_gateway_enabled', false);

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
        // Simulated local readiness — no real Telegram API calls.
        $bot->webhook_synced_at = now();
        $bot->menu_button_synced_at = now();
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
        $images = app(ProductImageService::class);
        $files = app(ProductFileService::class);

        foreach (['qa-physical-mug', 'qa-digital-guide'] as $legacySlug) {
            $legacy = Product::query()
                ->where('store_id', $store->id)
                ->where('slug', $legacySlug)
                ->first();
            if ($legacy !== null && $legacy->status !== ProductStatus::Archived) {
                $catalog->archive($owner, $legacy);
            }
        }

        $categoryDefs = [
            ['name' => 'لوازم جانبی', 'slug' => 'accessories', 'sort_order' => 1],
            ['name' => 'الکترونیک', 'slug' => 'electronics', 'sort_order' => 2],
            ['name' => 'مد و پوشاک', 'slug' => 'fashion', 'sort_order' => 3],
            ['name' => 'آموزش', 'slug' => 'education', 'sort_order' => 4],
            ['name' => 'خانه و زندگی', 'slug' => 'home', 'sort_order' => 5],
            ['name' => 'دیجیتال', 'slug' => 'digital', 'sort_order' => 6],
        ];

        $categoriesBySlug = [];
        foreach ($categoryDefs as $def) {
            $category = ProductCategory::query()->updateOrCreate(
                [
                    'store_id' => $store->id,
                    'slug' => $def['slug'],
                ],
                [
                    'name' => $def['name'],
                    'description' => null,
                    'sort_order' => $def['sort_order'],
                ],
            );
            $categoriesBySlug[$def['slug']] = $category;
        }

        $demoProducts = [
            [
                'name' => 'کیف پول چرم طبیعی',
                'slug' => 'leather-wallet',
                'category' => 'accessories',
                'product_type' => 'physical',
                'base_price' => 1250000,
                'compare_at_price' => 1590000,
                'stock_mode' => 'finite',
                'stock_quantity' => 24,
                'requires_shipping' => true,
                'sort_order' => 1,
                'short_description' => 'کیف پول دست‌دوز با چرم گاوی و دوخت مقاوم برای استفاده روزانه.',
                'description' => "کیف پول مینیمال با فضای کارت و اسکناس؛ مناسب هدیه و استفاده روزمره.\n\n• چرم طبیعی گاوی\n• دوخت مقاوم و زیپ فلزی\n• جیب داخلی امن\n• ابعاد جمع‌وجور جیبی",
                'image' => 'leather-wallet.jpg',
                'featured' => true,
            ],
            [
                'name' => 'هدفون بی‌سیم پرو',
                'slug' => 'wireless-headphones',
                'category' => 'electronics',
                'product_type' => 'physical',
                'base_price' => 3490000,
                'compare_at_price' => 4190000,
                'stock_mode' => 'finite',
                'stock_quantity' => 18,
                'requires_shipping' => true,
                'sort_order' => 2,
                'short_description' => 'هدفون بلوتوث با نویزکنسلینگ و باتری طولانی برای کار و سفر.',
                'description' => "صدای شفاف، میکروفون واضح و طراحی سبک برای استفاده تمام‌روز.\n\n• بلوتوث ۵٫۳ پایدار\n• نویزکنسلینگ فعال\n• تا ۳۰ ساعت پخش\n• قاب و کابل شارژ همراه",
                'image' => 'wireless-headphones.jpg',
                'featured' => true,
            ],
            [
                'name' => 'شال کژوال پشمی',
                'slug' => 'wool-scarf',
                'category' => 'fashion',
                'product_type' => 'physical',
                'base_price' => 680000,
                'compare_at_price' => null,
                'stock_mode' => 'finite',
                'stock_quantity' => 40,
                'requires_shipping' => true,
                'sort_order' => 3,
                'short_description' => 'شال نرم و سبک با بافت پشمی برای استایل پاییزه و زمستانی.',
                'description' => "بافت لطیف و رنگ خنثی؛ به‌راحتی با کت و هودی ست می‌شود.\n\n• نخ پشمی نرم\n• مناسب فصل سرد\n• شست‌وشوی آسان\n• یک‌اندازه آزاد",
                'image' => 'wool-scarf.jpg',
                'featured' => false,
            ],
            [
                'name' => 'پک آموزش کسب‌وکار آنلاین',
                'slug' => 'online-business-pack',
                'category' => 'education',
                'product_type' => 'digital',
                'base_price' => 990000,
                'compare_at_price' => 1490000,
                'stock_mode' => 'unlimited',
                'stock_quantity' => null,
                'requires_shipping' => false,
                'sort_order' => 4,
                'short_description' => 'مجموعه‌ای دیجیتال برای راه‌اندازی فروش در تلگرام و شبکه‌های اجتماعی.',
                'description' => "شامل چک‌لیست، قالب محتوا و راهنمای فروش مرحله‌به‌مرحله.\n\n• فایل PDF قابل دانلود\n• قالب‌های آماده محتوا\n• مناسب فروشندگان تازه‌کار\n• دسترسی آنی پس از پرداخت",
                'image' => 'online-business-pack.jpg',
                'featured' => true,
                'digital_file' => true,
            ],
            [
                'name' => 'ماگ سرامیکی مینیمال',
                'slug' => 'ceramic-mug',
                'category' => 'home',
                'product_type' => 'physical',
                'base_price' => 420000,
                'compare_at_price' => null,
                'stock_mode' => 'finite',
                'stock_quantity' => 55,
                'requires_shipping' => true,
                'sort_order' => 5,
                'short_description' => 'ماگ سرامیکی مات با دسته راحت؛ مناسب میز کار و هدیه.',
                'description' => "طراحی مینیمال، ظرفیت مناسب و مقاوم در برابر حرارت روزمره.\n\n• سرامیک مرغوب\n• ظرفیت ۳۵۰ میلی‌لیتر\n• مناسب ماشین ظرفشویی\n• رنگ مات خنثی",
                'image' => 'ceramic-mug.jpg',
                'featured' => false,
            ],
            [
                'name' => 'کیت راه‌اندازی فروشگاه تلگرام',
                'slug' => 'telegram-shop-kit',
                'category' => 'digital',
                'product_type' => 'digital',
                'base_price' => 1590000,
                'compare_at_price' => 1990000,
                'stock_mode' => 'unlimited',
                'stock_quantity' => null,
                'requires_shipping' => false,
                'sort_order' => 6,
                'short_description' => 'بسته دیجیتال شامل قالب پیام، سناریوی فروش و چک‌لیست لانچ Mini App.',
                'description' => "برای فروشندگانی که می‌خواهند سریع فروشگاه تلگرامی حرفه‌ای راه‌اندازی کنند.\n\n• قالب پیام‌های فروش\n• سناریوی پاسخ‌گویی مشتری\n• چک‌لیست لانچ\n• دانلود فوری پس از پرداخت",
                'image' => 'telegram-shop-kit.jpg',
                'featured' => true,
                'digital_file' => true,
            ],
        ];

        foreach ($demoProducts as $def) {
            $product = Product::query()
                ->where('store_id', $store->id)
                ->where('slug', $def['slug'])
                ->first();

            $payload = [
                'name' => $def['name'],
                'slug' => $def['slug'],
                'category_id' => $categoriesBySlug[$def['category']]->id,
                'product_type' => $def['product_type'],
                'product_structure' => 'simple',
                'base_price' => $def['base_price'],
                'compare_at_price' => $def['compare_at_price'],
                'currency' => 'IRR',
                'stock_mode' => $def['stock_mode'],
                'stock_quantity' => $def['stock_quantity'],
                'requires_shipping' => $def['requires_shipping'],
                'sort_order' => $def['sort_order'],
                'short_description' => $def['short_description'],
                'description' => $def['description'],
            ];

            if ($product === null) {
                $product = $catalog->create($owner, $payload);
            } else {
                $product = $catalog->update($owner, $product, $payload);
            }

            if ($product->status !== ProductStatus::Published) {
                $catalog->publish($owner, $product);
            }

            $imagePath = public_path('images/miniapp/products/'.$def['image']);
            if (is_file($imagePath) && $product->images()->count() === 0) {
                $upload = new UploadedFile(
                    $imagePath,
                    $def['image'],
                    'image/jpeg',
                    null,
                    true,
                );
                $images->uploadMany($owner, $product, [$upload]);
            }

            if (($def['digital_file'] ?? false) === true && $product->digitalFiles()->count() === 0) {
                $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aura_demo_'.$def['slug'].'.pdf';
                file_put_contents($tmp, '%PDF-1.4 Demo digital file for '.$def['slug']);
                $upload = new UploadedFile($tmp, $def['slug'].'.pdf', 'application/pdf', null, true);
                $files->upload($owner, $product, $upload);
            }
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
        $existingPlan = SubscriptionPlan::query()->where('slug', 'qa-starter')->first();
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
                    'feature_keys' => ['digital_delivery', 'order_notes'],
                    'rule_keys' => [],
                ],
            ]);
            $plans->publish($platformAdmin, $plan);
        } else {
            $plan = $existingPlan;
        }

        $this->ensureActiveTrial($owner, $store, $plan);
        $this->ensureExtraProductStatuses($owner, $store, $categoriesBySlug, $catalog);
        $this->ensureSampleOrdersAndPayments($owner, $store, $customer, $customer2, $platformAdmin);

        $this->command?->info('Local QA seed complete.');
        $this->command?->info('Store slug: '.self::QA_STORE_SLUG);
        $this->command?->info('Mini App boot: /m/'.self::QA_STORE_SLUG.'/');
        $this->command?->info('Mini App local preview: /m/'.self::QA_STORE_SLUG.'/local-preview');
        $this->command?->info('Fake bot token (local only): '.self::QA_BOT_TOKEN);
        $this->command?->info('Accounts password: '.self::QA_PASSWORD);
    }

    private function ensureActiveTrial(User $owner, Store $store, SubscriptionPlan $plan): void
    {
        $active = StoreTrial::query()
            ->where('store_id', $store->id)
            ->where('status', TrialStatus::Active)
            ->exists();

        if ($active) {
            return;
        }

        $currentSub = app(StoreSubscriptionService::class)->currentForActor($owner);
        if ($currentSub !== null && $currentSub->status?->value === 'active') {
            return;
        }

        try {
            app(StoreTrialService::class)->start($owner, $plan);
        } catch (\Throwable) {
            // Already consumed / blocked — leave existing billing state.
        }
    }

    /**
     * @param  array<string, ProductCategory>  $categoriesBySlug
     */
    private function ensureExtraProductStatuses(
        User $owner,
        Store $store,
        array $categoriesBySlug,
        ProductCatalogService $catalog,
    ): void {
        $draft = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', 'qa-draft-notebook')
            ->first();

        $draftPayload = [
            'name' => 'دفترچه پیش‌نویس QA',
            'slug' => 'qa-draft-notebook',
            'category_id' => $categoriesBySlug['home']->id,
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 150000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 10,
            'requires_shipping' => true,
            'short_description' => 'Draft-only product for Owner UI QA.',
            'description' => 'Not visible in Mini App catalog.',
        ];

        if ($draft === null) {
            $catalog->create($owner, $draftPayload);
        }

        $hidden = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', 'qa-hidden-sticker')
            ->first();

        $hiddenPayload = [
            'name' => 'استیکر مخفی QA',
            'slug' => 'qa-hidden-sticker',
            'category_id' => $categoriesBySlug['accessories']->id,
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 90000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
            'requires_shipping' => true,
            'short_description' => 'Hidden product for status QA.',
            'description' => 'Published then hidden — not in storefront.',
        ];

        if ($hidden === null) {
            $hidden = $catalog->create($owner, $hiddenPayload);
            $catalog->publish($owner, $hidden);
            $catalog->hide($owner, $hidden->fresh());
        } elseif ($hidden->status === ProductStatus::Draft) {
            $catalog->publish($owner, $hidden);
            $catalog->hide($owner, $hidden->fresh());
        }
    }

    private function ensureSampleOrdersAndPayments(
        User $owner,
        Store $store,
        User $customer,
        User $customer2,
        User $platformAdmin,
    ): void {
        $product = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', 'ceramic-mug')
            ->where('status', ProductStatus::Published)
            ->first();

        if ($product === null) {
            return;
        }

        $carts = app(CartService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);

        $this->ensureSampleOrder(
            key: 'pending',
            owner: $owner,
            store: $store,
            customer: $customer2,
            product: $product,
            carts: $carts,
            orders: $orders,
            payments: $payments,
            platformAdmin: $platformAdmin,
            mode: 'pending',
        );

        $this->ensureSampleOrder(
            key: 'awaiting_review',
            owner: $owner,
            store: $store,
            customer: $customer,
            product: $product,
            carts: $carts,
            orders: $orders,
            payments: $payments,
            platformAdmin: $platformAdmin,
            mode: 'awaiting_review',
        );

        $this->ensureSampleOrder(
            key: 'paid',
            owner: $owner,
            store: $store,
            customer: $customer,
            product: $product,
            carts: $carts,
            orders: $orders,
            payments: $payments,
            platformAdmin: $platformAdmin,
            mode: 'paid',
        );

        $this->ensureSampleOrder(
            key: 'completed',
            owner: $owner,
            store: $store,
            customer: $customer2,
            product: $product,
            carts: $carts,
            orders: $orders,
            payments: $payments,
            platformAdmin: $platformAdmin,
            mode: 'completed',
        );

        $this->ensureSampleOrder(
            key: 'rejected',
            owner: $owner,
            store: $store,
            customer: $customer,
            product: $product,
            carts: $carts,
            orders: $orders,
            payments: $payments,
            platformAdmin: $platformAdmin,
            mode: 'rejected',
        );
    }

    private function ensureSampleOrder(
        string $key,
        User $owner,
        Store $store,
        User $customer,
        Product $product,
        CartService $carts,
        OrderService $orders,
        PaymentService $payments,
        User $platformAdmin,
        string $mode,
    ): void {
        $marker = '[QA:'.$key.']';
        if (Order::query()->where('store_id', $store->id)->where('notes', $marker)->exists()) {
            return;
        }

        $carts->clear($customer, $store);
        $carts->addItem($customer, $store, $product->id, 1);
        $order = $orders->checkout($customer, $store, $marker);

        if ($mode === 'pending') {
            return;
        }

        $payment = $payments->createForOrder(
            $customer,
            $order,
            PaymentMethod::CardToCard,
            'qa-sample-'.$key,
        );

        $receipt = UploadedFile::fake()->create('qa-'.$key.'.jpg', 40, 'image/jpeg');
        $payment = $payments->submitCardToCardEvidence($customer, $payment, [
            'payer_name' => $customer->name,
            'transfer_reference' => 'QA-TRX-'.strtoupper($key),
            'transferred_at' => now()->toDateString(),
        ], $receipt);

        if ($mode === 'awaiting_review') {
            return;
        }

        if ($mode === 'rejected') {
            $payments->rejectManualPayment($owner, $payment->fresh(), 'QA sample rejected slip');

            return;
        }

        $payments->approveManualPayment($owner, $payment->fresh());

        if ($mode === 'completed') {
            $orders->transitionStatus($owner, $order->fresh(), OrderStatus::Processing);
            $orders->transitionStatus($owner, $order->fresh(), OrderStatus::Completed);
        }
    }
}
