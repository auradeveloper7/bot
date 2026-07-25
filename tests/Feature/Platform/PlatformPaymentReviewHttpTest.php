<?php

namespace Tests\Feature\Platform;

use App\Billing\StoreSubscriptionService;
use App\Billing\SubscriptionPlanService;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreMembershipStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\StoreMembership;
use App\Models\StoreSubscription;
use App\Models\User;
use App\Payments\PaymentService;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformPaymentReviewHttpTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private PaymentService $payments;

    private StoreSubscriptionService $subscriptions;

    private SubscriptionPlanService $plans;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        Storage::fake('local');

        $this->stores = app(StoreProvisioningService::class);
        $this->payments = app(PaymentService::class);
        $this->subscriptions = app(StoreSubscriptionService::class);
        $this->plans = app(SubscriptionPlanService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_platform_admin_can_open_queue_with_awaiting_review_at(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$payment] = $this->makeSubscriptionPaymentAwaitingReview($platform);

        $this->actingAs($platform)
            ->get(route('platform.payments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Payments/Index')
                ->has('payments', 1)
                ->where('payments.0.id', $payment->id)
                ->where('payments.0.status', PaymentStatus::AwaitingReview->value)
                ->has('payments.0.awaiting_review_at'));
    }

    public function test_platform_admin_can_open_show_and_approve_subscription_payment(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$payment, $subscription, $store] = $this->makeSubscriptionPaymentAwaitingReview($platform);

        $this->actingAs($platform)
            ->get(route('platform.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Payments/Show')
                ->where('payment.id', $payment->id)
                ->where('payment.status', PaymentStatus::AwaitingReview->value)
                ->has('payment.created_at')
                ->has('payment.awaiting_review_at')
                ->has('payment.purpose')
                ->has('payment.method'));

        $this->actingAs($platform)
            ->post(route('platform.payments.approve', $payment))
            ->assertRedirect(route('platform.payments.show', $payment));

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertGreaterThan(
            0,
            StoreEntitlement::query()->where('store_id', $store->id)->count(),
        );

        $entitlementCount = StoreEntitlement::query()->where('store_id', $store->id)->count();

        $this->actingAs($platform)
            ->post(route('platform.payments.approve', $payment))
            ->assertRedirect(route('platform.payments.show', $payment));

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(
            $entitlementCount,
            StoreEntitlement::query()->where('store_id', $store->id)->count(),
        );
    }

    public function test_reject_requires_reason_and_blocks_after_approve(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$payment] = $this->makeSubscriptionPaymentAwaitingReview($platform);

        $this->actingAs($platform)
            ->from(route('platform.payments.show', $payment))
            ->post(route('platform.payments.reject', $payment), [])
            ->assertRedirect(route('platform.payments.show', $payment))
            ->assertSessionHasErrors(['reason']);

        $this->assertSame(PaymentStatus::AwaitingReview, $payment->fresh()->status);

        $this->actingAs($platform)
            ->post(route('platform.payments.reject', $payment), [
                'reason' => 'Invalid receipt',
            ])
            ->assertRedirect(route('platform.payments.show', $payment));

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('Invalid receipt', $payment->fresh()->failure_reason);

        [$payment2] = $this->makeSubscriptionPaymentAwaitingReview($platform, 'starter-b');

        $this->actingAs($platform)
            ->post(route('platform.payments.approve', $payment2))
            ->assertRedirect();

        $this->actingAs($platform)
            ->from(route('platform.payments.show', $payment2))
            ->post(route('platform.payments.reject', $payment2), [
                'reason' => 'Too late',
            ])
            ->assertRedirect(route('platform.payments.show', $payment2))
            ->assertSessionHasErrors(['status']);

        $this->assertSame(PaymentStatus::Succeeded, $payment2->fresh()->status);
    }

    public function test_non_platform_roles_forbidden_and_receipt_stays_platform_only(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        [$payment] = $this->makeSubscriptionPaymentAwaitingReview($platform);

        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Pay Forbidden Shop');
        $storeAdmin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $storeAdmin->id,
            'status' => StoreMembershipStatus::Active,
        ]);
        $customer = User::factory()->customer()->create();

        foreach ([$owner, $storeAdmin, $customer] as $user) {
            $this->actingAs($user)
                ->get(route('platform.payments.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('platform.payments.show', $payment))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.payments.approve', $payment))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.payments.reject', $payment), [
                    'reason' => 'Nope',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('platform.payments.receipt', $payment))
                ->assertForbidden();
        }

        $this->actingAs($platform)
            ->get(route('platform.payments.receipt', $payment))
            ->assertOk();
    }

    /**
     * @return array{0: Payment, 1: StoreSubscription, 2: Store}
     */
    private function makeSubscriptionPaymentAwaitingReview(User $platform, string $slug = 'starter'): array
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Pay Review '.$slug);
        $plan = $this->plans->create($platform, [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'billing_period' => 'monthly',
            'price_minor' => 50000,
            'currency' => 'IRR',
            'trial_days' => 0,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => [],
            ],
        ]);
        $plan = $this->plans->publish($platform, $plan);
        $this->bindings->bindPlatform('subscription.plans_enabled', [$slug]);

        $pending = $this->subscriptions->selectPlan($owner, $plan);
        $this->configurePlatformCardDestination();
        $payment = $this->payments->createForSubscription(
            $owner,
            $pending,
            PaymentMethod::CardToCard,
        );
        $payment = $this->payments->submitCardToCardEvidence($owner, $payment, [
            'payer_name' => 'Owner Payer',
            'transfer_reference' => 'TRX-'.$slug,
            'transferred_at' => now()->toIso8601String(),
        ], UploadedFile::fake()->create('slip.jpg', 40, 'image/jpeg'));

        return [$payment, $pending, $store];
    }
}
