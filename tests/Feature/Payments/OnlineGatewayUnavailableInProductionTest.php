<?php

namespace Tests\Feature\Payments;

use App\Catalog\ProductCatalogService;
use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;
use App\Payments\PaymentGateway;
use App\Payments\UnavailablePaymentGateway;
use App\Shipping\ShippingService;
use App\Storefront\StorefrontContextService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase A6 — production must not expose online gateway as a selectable V1 method.
 */
class OnlineGatewayUnavailableInProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
    }

    public function test_unavailable_gateway_hides_online_from_storefront_methods(): void
    {
        $this->app->instance(PaymentGateway::class, new UnavailablePaymentGateway);

        $owner = User::factory()->storeOwner()->create();
        $store = app(StoreProvisioningService::class)->createForOwner($owner, 'No Online');
        $store->status = StoreStatus::Active;
        $store->forceFill([
            'payment_preferences' => [
                'card_to_card' => true,
                'online_gateway' => true,
            ],
        ])->save();
        $this->configureStoreCardDestination($store);

        $methods = app(StorefrontContextService::class)->enabledPaymentMethods($store->fresh());

        $this->assertContains('card_to_card', $methods);
        $this->assertNotContains('online_gateway', $methods);
    }

    public function test_fake_gateway_in_testing_can_still_offer_online(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = app(StoreProvisioningService::class)->createForOwner($owner, 'Test Online');
        $store->status = StoreStatus::Active;
        $store->forceFill([
            'payment_preferences' => [
                'card_to_card' => true,
                'online_gateway' => true,
            ],
        ])->save();
        $this->configureStoreCardDestination($store);

        $methods = app(StorefrontContextService::class)->enabledPaymentMethods($store->fresh());

        $this->assertContains('card_to_card', $methods);
        $this->assertContains('online_gateway', $methods);
    }
}
