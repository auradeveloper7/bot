<?php

namespace Tests\Feature\Storefront;

use App\Catalog\ProductCatalogService;
use App\Catalog\ProductVariantService;
use App\Enums\StoreStatus;
use App\Enums\TelegramBotConnectionStatus;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\TelegramBot;
use App\Models\User;
use App\Shipping\ShippingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiniAppVariableProductTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private ProductCatalogService $catalog;

    private ProductVariantService $variants;

    private ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->catalog = app(ProductCatalogService::class);
        $this->variants = app(ProductVariantService::class);
        $this->shipping = app(ShippingService::class);
    }

    public function test_variable_product_detail_payload_options_ordering_and_active_only(): void
    {
        [$store, $token, $owner, $product, $red, $blue, $sizeM, $sizeL] = $this->publishedTwoOptionVariable();

        $disabled = $this->variants->createVariant($owner, $product, [
            'sku' => 'VAR-DISABLED-'.uniqid(),
            'price' => 999000,
            'stock_mode' => 'finite',
            'stock_quantity' => 9,
            'option_value_ids' => [$blue->id, $sizeL->id],
        ]);
        $disabled->status = VariantStatus::Disabled;
        $disabled->save();

        $this->openSession($store, $token, 501);

        $this->get(route('miniapp.products.show', [$store, $product->slug]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Product')
                ->where('product.product_structure', 'variable')
                ->where('product.price_is_from', true)
                ->where('product.base_price', 111000)
                ->has('product.options', 2)
                ->where('product.options.0.name', 'Color')
                ->where('product.options.1.name', 'Size')
                ->where('product.options.0.values.0.value', 'Red')
                ->where('product.options.0.values.1.value', 'Blue')
                ->where('product.options.1.values.0.value', 'M')
                ->where('product.options.1.values.1.value', 'L')
                ->has('product.variants', 3)
                ->where('product.variants.0.price', 111000)
                ->has('product.variants.0.option_value_ids')
                ->has('product.variants.0.in_stock')
                ->has('product.variants.0.max_quantity')
                ->has('product.variants.0.stock_mode')
                ->where(
                    'product.variants',
                    fn ($variants) => collect($variants)->pluck('id')->doesntContain($disabled->id)
                        && collect($variants)->every(fn ($row) => ($row['price'] ?? 0) < 900000),
                )
            );
    }

    public function test_catalog_shows_from_price_and_hides_unpublished_variable(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        [, , $published] = $this->createPublishedVariable($owner, $store, minPrice: 150000, maxPrice: 300000);

        $draft = $this->catalog->create($owner, [
            'name' => 'Hidden Variable',
            'slug' => 'hidden-variable',
            'product_type' => 'physical',
            'product_structure' => 'variable',
            'base_price' => 50000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 0,
        ]);
        $opt = $this->variants->createOption($owner, $draft, ['name' => 'Color']);
        $val = $this->variants->createOptionValue($owner, $draft, $opt, ['value' => 'Green']);
        $this->variants->createVariant($owner, $draft, [
            'sku' => 'DRAFT-G-'.uniqid(),
            'price' => 50000,
            'stock_mode' => 'finite',
            'stock_quantity' => 3,
            'option_value_ids' => [$val->id],
        ]);

        $this->openSession($store, $token, 502);

        $this->get(route('miniapp.catalog', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Catalog')
                ->where('products', fn ($products) => collect($products)->contains(
                    fn ($row) => ($row['slug'] ?? null) === $published->slug
                        && ($row['price_is_from'] ?? false) === true
                        && (int) ($row['base_price'] ?? 0) === 150000
                ))
                ->where('products', fn ($products) => ! collect($products)->contains(
                    fn ($row) => ($row['slug'] ?? null) === 'hidden-variable'
                ))
                ->where('products', fn ($products) => collect($products)->every(
                    fn ($row) => ! array_key_exists('variants', $row) || $row['variants'] === null
                ))
            );
    }

    public function test_simple_product_detail_payload_regression(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        $product = $this->catalog->create($owner, [
            'name' => 'Simple Mug',
            'slug' => 'simple-mug',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 42000,
            'currency' => 'IRR',
            'sku' => 'SMUG-1',
            'stock_mode' => 'finite',
            'stock_quantity' => 7,
        ]);
        $product = $this->catalog->publish($owner, $product);
        $this->openSession($store, $token, 503);

        $this->get(route('miniapp.products.show', [$store, $product->slug]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Product')
                ->where('product.product_structure', 'simple')
                ->where('product.price_is_from', false)
                ->where('product.base_price', 42000)
                ->where('product.sku', 'SMUG-1')
                ->where('product.max_quantity', 7)
                ->missing('product.options')
                ->missing('product.variants')
            );
    }

    public function test_tenant_isolation_for_variable_product_detail(): void
    {
        [$storeA, $tokenA, $ownerA] = $this->activeStoreWithOwner('Shop A', '111000111:AAHvarTokA_storefrontxx');
        [$storeB, $tokenB] = $this->activeStoreWithBot('Shop B', '222000222:AAHvarTokB_storefrontxx');
        [, , $productA] = $this->createPublishedVariable($ownerA, $storeA);

        $this->openSession($storeB, $tokenB, 504);
        $this->get(route('miniapp.products.show', [$storeB, $productA->slug]))
            ->assertNotFound();

        $this->openSession($storeA, $tokenA, 504);
        $this->get(route('miniapp.products.show', [$storeA, $productA->slug]))->assertOk();
    }

    public function test_add_variable_product_with_variant_id_and_cart_combination(): void
    {
        [$store, $token, $owner, $product, $red] = $this->publishedVariableWithCartReady();
        $this->openSession($store, $token, 601);

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $product->id,
            'variant_id' => $red->id,
            'quantity' => 2,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->get(route('miniapp.cart', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MiniApp/Cart')
                ->has('cart.items', 1)
                ->where('cart.items.0.variant_id', $red->id)
                ->where('cart.items.0.unit_price', 111000)
                ->where('cart.items.0.quantity', 2)
                ->where('cart.items.0.variant_sku', 'VAR-RED-variable-tee')
                ->where('cart.items.0.variant_options.0.name', 'Color')
                ->where('cart.items.0.variant_options.0.value', 'Red')
            );
    }

    public function test_missing_variant_id_is_rejected_for_variable_product(): void
    {
        [$store, $token, $owner, $product] = $this->publishedVariableWithCartReady();
        $this->openSession($store, $token, 602);

        $this->from(route('miniapp.products.show', [$store, $product->slug]))
            ->post(route('miniapp.cart.items.store', $store), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('miniapp.products.show', [$store, $product->slug]))
            ->assertSessionHasErrors('variant_id');
    }

    public function test_variant_from_other_product_is_rejected(): void
    {
        [$store, $token, $owner, $product, $red] = $this->publishedVariableWithCartReady();
        [, , $otherProduct, $otherVariant] = $this->createPublishedVariable($owner, $store, minPrice: 50000, maxPrice: 60000, slug: 'other-tee');
        $this->openSession($store, $token, 603);

        $this->from(route('miniapp.products.show', [$store, $product->slug]))
            ->post(route('miniapp.cart.items.store', $store), [
                'product_id' => $product->id,
                'variant_id' => $otherVariant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('miniapp.products.show', [$store, $product->slug]))
            ->assertSessionHasErrors('variant_id');

        $this->assertDatabaseMissing('cart_items', [
            'product_id' => $product->id,
            'variant_id' => $otherVariant->id,
        ]);
        $this->assertNotSame($otherProduct->id, $product->id);
        $this->assertNotSame($red->id, $otherVariant->id);
    }

    public function test_disabled_and_out_of_stock_variants_are_rejected(): void
    {
        [$store, $token, $owner, $product, $red, $blue] = $this->publishedVariableWithCartReady();
        $red->status = VariantStatus::Disabled;
        $red->save();
        $blue->stock_quantity = 0;
        $blue->save();

        $this->openSession($store, $token, 604);

        $this->from(route('miniapp.products.show', [$store, $product->slug]))
            ->post(route('miniapp.cart.items.store', $store), [
                'product_id' => $product->id,
                'variant_id' => $red->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('variant_id');

        $this->from(route('miniapp.products.show', [$store, $product->slug]))
            ->post(route('miniapp.cart.items.store', $store), [
                'product_id' => $product->id,
                'variant_id' => $blue->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_simple_add_to_cart_without_regression_and_two_variants_are_two_lines(): void
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        $simple = $this->catalog->create($owner, [
            'name' => 'Plain Item',
            'slug' => 'plain-item',
            'product_type' => 'physical',
            'product_structure' => 'simple',
            'base_price' => 25000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 10,
        ]);
        $simple = $this->catalog->publish($owner, $simple);
        [, , $variable, $red, $blue] = $this->createPublishedVariable($owner, $store);
        $this->enableFreeShipping($store);
        $this->openSession($store, $token, 605);

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $simple->id,
            'quantity' => 1,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $variable->id,
            'variant_id' => $red->id,
            'quantity' => 1,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->post(route('miniapp.cart.items.store', $store), [
            'product_id' => $variable->id,
            'variant_id' => $blue->id,
            'quantity' => 1,
        ])->assertRedirect(route('miniapp.cart', $store));

        $this->get(route('miniapp.cart', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('cart.items', 3)
                ->where('cart.items.0.variant_id', null)
                ->where('cart.items.0.unit_price', 25000)
                ->where('cart.items', fn ($items) => collect($items)->whereNotNull('variant_id')->count() === 2)
            );
    }

    /**
     * @return array{0: Store, 1: string, 2: User, 3: Product, 4: ProductVariant, 5: ProductVariant, 6: ProductOptionValue, 7: ProductOptionValue}
     */
    private function publishedTwoOptionVariable(): array
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();

        $product = $this->catalog->create($owner, [
            'name' => 'Tee Two Opt',
            'slug' => 'tee-two-opt',
            'product_type' => 'physical',
            'product_structure' => 'variable',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 0,
        ]);

        $color = $this->variants->createOption($owner, $product, ['name' => 'Color', 'sort_order' => 1]);
        $size = $this->variants->createOption($owner, $product, ['name' => 'Size', 'sort_order' => 2]);

        /** @var ProductOptionValue $red */
        $red = $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Red', 'sort_order' => 1]);
        /** @var ProductOptionValue $blue */
        $blue = $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Blue', 'sort_order' => 2]);
        /** @var ProductOptionValue $sizeM */
        $sizeM = $this->variants->createOptionValue($owner, $product, $size, ['value' => 'M', 'sort_order' => 1]);
        /** @var ProductOptionValue $sizeL */
        $sizeL = $this->variants->createOptionValue($owner, $product, $size, ['value' => 'L', 'sort_order' => 2]);

        $v1 = $this->variants->createVariant($owner, $product, [
            'sku' => 'T-RM-'.uniqid(),
            'price' => 111000,
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
            'option_value_ids' => [$red->id, $sizeM->id],
            'sort_order' => 1,
        ]);
        $v2 = $this->variants->createVariant($owner, $product, [
            'sku' => 'T-RL-'.uniqid(),
            'price' => 122000,
            'stock_mode' => 'finite',
            'stock_quantity' => 4,
            'option_value_ids' => [$red->id, $sizeL->id],
            'sort_order' => 2,
        ]);
        $v3 = $this->variants->createVariant($owner, $product, [
            'sku' => 'T-BM-'.uniqid(),
            'price' => 133000,
            'stock_mode' => 'finite',
            'stock_quantity' => 3,
            'option_value_ids' => [$blue->id, $sizeM->id],
            'sort_order' => 3,
        ]);

        $product = $this->catalog->publish($owner, $product->fresh());

        return [$store, $token, $owner, $product, $red, $blue, $sizeM, $sizeL, $v1, $v2, $v3];
    }

    /**
     * @return array{0: Store, 1: string, 2: User, 3: Product, 4: ProductVariant, 5: ProductVariant}
     */
    private function publishedVariableWithCartReady(): array
    {
        [$store, $token, $owner] = $this->activeStoreWithOwner();
        [, , $product, $red, $blue] = $this->createPublishedVariable($owner, $store);
        $this->enableFreeShipping($store);

        return [$store, $token, $owner, $product, $red, $blue];
    }

    /**
     * @return array{0: User, 1: Store, 2: Product, 3: ProductVariant, 4: ProductVariant}
     */
    private function createPublishedVariable(
        User $owner,
        Store $store,
        int $minPrice = 111000,
        int $maxPrice = 222000,
        string $slug = 'variable-tee',
    ): array {
        $product = $this->catalog->create($owner, [
            'name' => 'Variable Tee',
            'slug' => $slug,
            'product_type' => 'physical',
            'product_structure' => 'variable',
            'base_price' => 100000,
            'currency' => 'IRR',
            'stock_mode' => 'finite',
            'stock_quantity' => 0,
        ]);

        $color = $this->variants->createOption($owner, $product, ['name' => 'Color']);
        /** @var ProductOptionValue $redValue */
        $redValue = $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Red']);
        /** @var ProductOptionValue $blueValue */
        $blueValue = $this->variants->createOptionValue($owner, $product, $color, ['value' => 'Blue']);

        $red = $this->variants->createVariant($owner, $product, [
            'sku' => 'VAR-RED-'.uniqid(),
            'price' => $minPrice,
            'stock_mode' => 'finite',
            'stock_quantity' => 5,
            'option_value_ids' => [$redValue->id],
        ]);
        $red->sku = 'VAR-RED-'.$slug;
        $red->save();

        $blue = $this->variants->createVariant($owner, $product, [
            'sku' => 'VAR-BLUE-'.uniqid(),
            'price' => $maxPrice,
            'stock_mode' => 'finite',
            'stock_quantity' => 8,
            'option_value_ids' => [$blueValue->id],
        ]);
        $blue->sku = 'VAR-BLUE-'.$slug;
        $blue->save();

        $product = $this->catalog->publish($owner, $product->fresh());

        return [$owner, $store->fresh(), $product, $red->fresh(), $blue->fresh()];
    }

    /**
     * @return array{0: Store, 1: string, 2: User}
     */
    private function activeStoreWithOwner(
        string $name = 'Variant Mini',
        string $token = '333000333:AAHvarMiniTok_storefrontx',
    ): array {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->attachConnectedBot($store->id, $token);

        return [$store->refresh(), $token, $owner];
    }

    /**
     * @return array{0: Store, 1: string}
     */
    private function activeStoreWithBot(
        string $name = 'Other Mini',
        string $token = '444000444:AAHvarOtherTok_storefront',
    ): array {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, $name);
        $store->status = StoreStatus::Active;
        $store->save();
        $this->attachConnectedBot($store->id, $token);

        return [$store->refresh(), $token];
    }

    private function attachConnectedBot(int $storeId, string $token): void
    {
        $bot = new TelegramBot(['store_id' => $storeId]);
        $bot->setRawToken($token);
        $bot->telegram_bot_id = fake()->unique()->numberBetween(1_000_000, 2_000_000_000);
        $bot->username = 'aura_var_bot';
        $bot->display_name = 'Aura Var';
        $bot->connection_status = TelegramBotConnectionStatus::Connected;
        $bot->verified_at = now();
        $bot->last_checked_at = now();
        $bot->save();
    }

    private function openSession(Store $store, string $token, int $telegramUserId): void
    {
        $initData = $this->signedInitData($token, [
            'id' => $telegramUserId,
            'first_name' => 'User'.$telegramUserId,
        ]);
        $this->post(route('miniapp.session', $store), ['init_data' => $initData])
            ->assertRedirect(route('miniapp.home', $store));
    }

    private function enableFreeShipping(Store $store): void
    {
        $this->shipping->upsertForStore($store, [
            'method' => 'free_shipping',
            'currency' => 'IRR',
            'requires_customer_address' => false,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $user
     */
    private function signedInitData(string $botToken, array $user, ?int $authDate = null): string
    {
        $authDate ??= time();
        $fields = [
            'auth_date' => (string) $authDate,
            'user' => json_encode($user, JSON_THROW_ON_ERROR),
        ];
        ksort($fields);
        $lines = [];
        foreach ($fields as $key => $value) {
            $lines[] = $key.'='.$value;
        }
        $dataCheckString = implode("\n", $lines);
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $hash = hash_hmac('sha256', $dataCheckString, $secretKey);

        return http_build_query(array_merge($fields, ['hash' => $hash]));
    }
}
