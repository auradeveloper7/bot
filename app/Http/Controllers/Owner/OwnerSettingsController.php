<?php

namespace App\Http\Controllers\Owner;

use App\Commerce\OrderService;
use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerSettingsUpdateRequest;
use App\Models\Store;
use App\Payments\CardToCardDestination;
use App\Shipping\ShippingService;
use App\Tenancy\CurrentStoreResolver;
use App\Tenancy\StoreLogoStorage;
use App\Tenancy\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OwnerSettingsController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly StoreSettingsService $settings,
        private readonly ShippingService $shipping,
        private readonly StoreLogoStorage $logos,
        private readonly CurrentStoreResolver $stores,
    ) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('updateSettings', $store);

        $profile = $this->shipping->profileForStore($store);
        $prefs = is_array($store->payment_preferences) ? $store->payment_preferences : [];

        return Inertia::render('Owner/Settings', [
            ...$this->shellProps($request, $store),
            'settings' => array_merge($this->settings->toSettingsPayload($store), [
                'support_email' => $store->support_email,
                'address' => $store->address,
                'banner_url' => $this->logos->publicUrl($store->banner_path),
                'has_banner' => $store->banner_path !== null && $store->banner_path !== '',
                'customer_notice' => $store->customer_notice,
                'store_open' => $store->status === StoreStatus::Active,
                'can_toggle_store' => ! in_array($store->status, [StoreStatus::Suspended, StoreStatus::Expired], true),
                'payment_card_to_card' => (bool) ($prefs['card_to_card'] ?? true),
                // V1 primary method is card-to-card; online gateway is not integrated.
                'payment_online_gateway' => (bool) ($prefs['online_gateway'] ?? false),
                'card_to_card_number' => $store->card_to_card_number,
                'card_to_card_holder_name' => $store->card_to_card_holder_name,
                'card_to_card_instructions' => $store->card_to_card_instructions,
            ]),
            'shipping' => [
                'method' => $profile?->method?->value ?? 'fixed_price',
                'is_active' => $profile?->is_active ?? true,
                'fixed_amount_minor' => $profile?->fixed_amount_minor ?? 0,
                'currency' => $profile?->currency ?? ($store->default_currency ?: 'IRR'),
            ],
            'shipping_methods' => ['fixed_price', 'free_shipping', 'local_pickup'],
            'can_edit_sensitive' => $user->can('updateSensitiveSettings', $store),
            'can_manage_shipping' => $user->can('manageShipping', $store),
            'status' => session('status'),
        ]);
    }

    public function update(OwnerSettingsUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('updateSettings', $store);

        $canSensitive = $user->can('updateSensitiveSettings', $store);
        $canShipping = $user->can('manageShipping', $store);

        $settingsInput = $request->storeSettingsInput();
        if (! $canSensitive) {
            unset($settingsInput['name']);
        }

        DB::transaction(function () use ($request, $user, $store, $settingsInput, $canShipping): void {
            $updated = $this->settings->updateForStore(
                $user,
                $store,
                $settingsInput,
                $request->file('logo'),
                $request->boolean('remove_logo'),
            );

            $locked = Store::query()->whereKey($updated->id)->lockForUpdate()->firstOrFail();

            if ($request->exists('support_email')) {
                $email = $request->input('support_email');
                $locked->support_email = is_string($email) && trim($email) !== '' ? trim($email) : null;
            }

            if ($request->exists('address')) {
                $address = $request->input('address');
                $locked->address = is_string($address) && trim($address) !== '' ? trim($address) : null;
            }

            if ($request->exists('customer_notice')) {
                $notice = $request->input('customer_notice');
                $locked->customer_notice = is_string($notice) && trim($notice) !== '' ? trim($notice) : null;
            }

            $banner = $request->file('banner');
            $previousBanner = $locked->banner_path;
            $bannerUpdated = false;
            if ($banner !== null) {
                $locked->banner_path = $this->logos->storeBanner($locked, $banner);
                $bannerUpdated = true;
            } elseif ($request->boolean('remove_banner')) {
                $locked->banner_path = null;
                $bannerUpdated = true;
            }

            if ($request->exists('payment_card_to_card') || $request->exists('payment_online_gateway')) {
                $prefs = is_array($locked->payment_preferences) ? $locked->payment_preferences : [];
                if ($request->exists('payment_card_to_card')) {
                    $prefs['card_to_card'] = $request->boolean('payment_card_to_card');
                }
                // V1.0: online gateway is not integrated — never persist as enabled from Owner UI.
                $prefs['online_gateway'] = false;
                $locked->payment_preferences = $prefs;
            }

            if (
                $request->exists('card_to_card_number')
                || $request->exists('card_to_card_holder_name')
                || $request->exists('card_to_card_instructions')
                || $request->exists('payment_card_to_card')
            ) {
                $prefs = is_array($locked->payment_preferences) ? $locked->payment_preferences : [];
                $ctcEnabled = (bool) ($prefs['card_to_card'] ?? true);
                $normalized = CardToCardDestination::normalizeWritableInput(
                    $request->exists('card_to_card_number')
                        ? (string) $request->input('card_to_card_number')
                        : (string) ($locked->card_to_card_number ?? ''),
                    $request->exists('card_to_card_holder_name')
                        ? (string) $request->input('card_to_card_holder_name')
                        : (string) ($locked->card_to_card_holder_name ?? ''),
                    $request->exists('card_to_card_instructions')
                        ? (string) $request->input('card_to_card_instructions')
                        : (string) ($locked->card_to_card_instructions ?? ''),
                    required: $ctcEnabled,
                );

                if ($normalized['card_number'] === '') {
                    $locked->card_to_card_number = null;
                    $locked->card_to_card_holder_name = null;
                    $locked->card_to_card_instructions = null;
                } else {
                    $locked->card_to_card_number = $normalized['card_number'];
                    $locked->card_to_card_holder_name = $normalized['card_holder_name'];
                    $locked->card_to_card_instructions = $normalized['instructions'];
                }
            }

            if (
                $request->exists('store_open')
                && ! in_array($locked->status, [StoreStatus::Suspended, StoreStatus::Expired], true)
            ) {
                $locked->status = $request->boolean('store_open')
                    ? StoreStatus::Active
                    : StoreStatus::Draft;
            }

            $locked->save();

            if (
                $bannerUpdated
                && $previousBanner !== null
                && $previousBanner !== $locked->banner_path
            ) {
                $this->logos->deleteIfOwned($locked, $previousBanner);
            }

            if ($canShipping && $request->filled('shipping_method')) {
                $this->shipping->upsertForStore($locked, [
                    'method' => $request->input('shipping_method'),
                    'fixed_amount_minor' => $request->input('shipping_cost_minor', 0),
                    'currency' => $locked->default_currency ?: 'IRR',
                    'is_active' => $request->exists('shipping_active')
                        ? $request->boolean('shipping_active')
                        : true,
                    'requires_customer_address' => $request->input('shipping_method') !== 'local_pickup',
                ]);
            }
        });

        return redirect()
            ->route('owner.settings.edit')
            ->with('status', 'settings_saved');
    }

    /**
     * @return array{store: array{name: string, slug: string}, owner: array{name: string, email: string}}
     */
    private function shellProps(Request $request, mixed $resolvedStore = null): array
    {
        $user = $request->user();
        $store = $resolvedStore ?? ($user !== null ? $this->stores->resolve($user) : null);

        return [
            'store' => [
                'name' => $store?->name ?? 'فروشگاه دمو آورا',
                'slug' => $store?->slug ?? 'demo-store',
            ],
            'owner' => [
                'name' => $user?->name ?? 'مالک فروشگاه',
                'email' => $user?->email ?? 'owner@demo.test',
            ],
        ];
    }
}
