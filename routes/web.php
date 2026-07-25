<?php

use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerPaymentController;
use App\Http\Controllers\CustomerReferralController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MiniApp\MiniAppCartController;
use App\Http\Controllers\MiniApp\MiniAppCatalogController;
use App\Http\Controllers\MiniApp\MiniAppCheckoutController;
use App\Http\Controllers\MiniApp\MiniAppDownloadsController;
use App\Http\Controllers\MiniApp\MiniAppHomeController;
use App\Http\Controllers\MiniApp\MiniAppLocalPreviewController;
use App\Http\Controllers\MiniApp\MiniAppNotificationsController;
use App\Http\Controllers\MiniApp\MiniAppOrderController;
use App\Http\Controllers\MiniApp\MiniAppPaymentController;
use App\Http\Controllers\MiniApp\MiniAppProductController;
use App\Http\Controllers\MiniApp\MiniAppSessionController;
use App\Http\Controllers\MiniApp\MiniAppSettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\OwnerCategoryController;
use App\Http\Controllers\Owner\OwnerDashboardController;
use App\Http\Controllers\Owner\OwnerOnboardingController;
use App\Http\Controllers\Owner\OwnerOrderController;
use App\Http\Controllers\Owner\OwnerPaymentController;
use App\Http\Controllers\Owner\OwnerProductController;
use App\Http\Controllers\Owner\OwnerProductVariantController;
use App\Http\Controllers\Owner\OwnerSettingsController;
use App\Http\Controllers\Owner\OwnerTelegramBotController;
use App\Http\Controllers\Platform\PlatformCardToCardSettingsController;
use App\Http\Controllers\Platform\PlatformEntitlementController;
use App\Http\Controllers\Platform\PlatformFeatureController;
use App\Http\Controllers\Platform\PlatformOverviewController;
use App\Http\Controllers\Platform\PlatformPaymentController;
use App\Http\Controllers\Platform\PlatformPlanController;
use App\Http\Controllers\Platform\PlatformRuleController;
use App\Http\Controllers\Platform\PlatformStoreController;
use App\Http\Controllers\Platform\PlatformSubscriptionController;
use App\Http\Controllers\Platform\PlatformTemplateController;
use App\Http\Controllers\Platform\PlatformTrialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoreBillingController;
use App\Http\Controllers\StoreEntitlementController;
use App\Http\Controllers\StoreFeatureController;
use App\Http\Controllers\StoreOrderController;
use App\Http\Controllers\StoreOrderPaymentController;
use App\Http\Controllers\StoreProductController;
use App\Http\Controllers\StoreProductFileController;
use App\Http\Controllers\StoreProductImageController;
use App\Http\Controllers\StoreReferralController;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Controllers\StoreShippingController;
use App\Http\Controllers\StoreSubscriptionPaymentController;
use App\Http\Controllers\StoreTemplateController;
use App\Http\Controllers\Telegram\TelegramWebhookController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/health', HealthController::class)->name('health');

Route::post('/telegram/webhook/{webhookPublicId}', TelegramWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('telegram.webhook');

Route::prefix('m/{store:slug}')->name('miniapp.')->group(function () {
    Route::get('/', [MiniAppSessionController::class, 'boot'])->name('boot');
    Route::post('/session', [MiniAppSessionController::class, 'open'])
        ->middleware('throttle:20,1')
        ->name('session');
    Route::get('/local-preview', MiniAppLocalPreviewController::class)->name('local-preview');

    Route::middleware(['auth', 'verified', 'miniapp'])->group(function () {
        Route::get('/home', MiniAppHomeController::class)->name('home');
        Route::get('/catalog', MiniAppCatalogController::class)->name('catalog');
        Route::get('/products/{product}', MiniAppProductController::class)->name('products.show');

        Route::get('/cart', [MiniAppCartController::class, 'show'])->name('cart');
        Route::post('/cart/items', [MiniAppCartController::class, 'addItem'])->name('cart.items.store');
        Route::put('/cart/items/{item}', [MiniAppCartController::class, 'updateItem'])->name('cart.items.update');
        Route::delete('/cart/items/{item}', [MiniAppCartController::class, 'removeItem'])->name('cart.items.destroy');
        Route::delete('/cart', [MiniAppCartController::class, 'clear'])->name('cart.clear');

        Route::get('/checkout', [MiniAppCheckoutController::class, 'summary'])->name('checkout');
        Route::post('/checkout', [MiniAppCheckoutController::class, 'place'])
            ->middleware('throttle:10,1')
            ->name('checkout.place');

        Route::get('/orders', [MiniAppOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{orderNumber}', [MiniAppOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{orderNumber}/pay', [MiniAppPaymentController::class, 'create'])->name('orders.pay');
        Route::post('/orders/{orderNumber}/pay', [MiniAppPaymentController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('orders.pay.store');

        Route::get('/downloads', [MiniAppDownloadsController::class, 'index'])->name('downloads.index');
        Route::get('/orders/{orderNumber}/files/{file}/download', [MiniAppDownloadsController::class, 'download'])
            ->middleware('throttle:30,1')
            ->name('downloads.file');

        Route::get('/notifications', [MiniAppNotificationsController::class, 'index'])
            ->middleware('throttle:30,1')
            ->name('notifications.index');
        Route::post('/notifications/read-all', [MiniAppNotificationsController::class, 'markAllRead'])
            ->middleware('throttle:30,1')
            ->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [MiniAppNotificationsController::class, 'markRead'])
            ->middleware('throttle:30,1')
            ->name('notifications.read');

        Route::get('/settings', [MiniAppSettingsController::class, 'show'])->name('settings.show');
        Route::post('/settings/telegram-preferences', [MiniAppSettingsController::class, 'update'])
            ->middleware('throttle:30,1')
            ->name('settings.telegram-preferences');

        Route::get('/payments/{payment}', [MiniAppPaymentController::class, 'show'])->name('payments.show');
        Route::post('/payments/{payment}/evidence', [MiniAppPaymentController::class, 'submitEvidence'])
            ->middleware('throttle:payment-evidence')
            ->name('payments.evidence');
    });
});

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('home');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified', 'role:store_owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/onboarding', OwnerOnboardingController::class)->name('onboarding');
        Route::post('/onboarding', [OwnerOnboardingController::class, 'store'])->name('onboarding.store');
    });

Route::middleware(['auth', 'verified', 'role:store_owner,store_admin,platform_admin'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/', OwnerDashboardController::class)->name('dashboard');

        Route::get('/products', [OwnerProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [OwnerProductController::class, 'create'])->name('products.create');
        Route::post('/products', [OwnerProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [OwnerProductController::class, 'edit'])->name('products.edit');
        Route::post('/products/{product}', [OwnerProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/price', [OwnerProductController::class, 'updatePrice'])->name('products.price');
        Route::post('/products/{product}/stock', [OwnerProductController::class, 'updateStock'])->name('products.stock');
        Route::post('/products/{product}/publish', [OwnerProductController::class, 'publish'])->name('products.publish');
        Route::post('/products/{product}/hide', [OwnerProductController::class, 'hide'])->name('products.hide');
        Route::post('/products/{product}/archive', [OwnerProductController::class, 'archive'])->name('products.archive');

        Route::get('/products/{product}/variants', [OwnerProductVariantController::class, 'show'])
            ->name('products.variants.show');
        Route::post('/products/{product}/options', [OwnerProductVariantController::class, 'storeOption'])
            ->name('products.options.store');
        Route::post('/products/{product}/options/{option}', [OwnerProductVariantController::class, 'updateOption'])
            ->name('products.options.update');
        Route::delete('/products/{product}/options/{option}', [OwnerProductVariantController::class, 'destroyOption'])
            ->name('products.options.destroy');
        Route::post('/products/{product}/options/{option}/values', [OwnerProductVariantController::class, 'storeOptionValue'])
            ->name('products.options.values.store');
        Route::post('/products/{product}/options/{option}/values/{value}', [OwnerProductVariantController::class, 'updateOptionValue'])
            ->name('products.options.values.update');
        Route::delete('/products/{product}/options/{option}/values/{value}', [OwnerProductVariantController::class, 'destroyOptionValue'])
            ->name('products.options.values.destroy');
        Route::post('/products/{product}/variants', [OwnerProductVariantController::class, 'storeVariant'])
            ->name('products.variants.store');
        Route::post('/products/{product}/variants/{variant}', [OwnerProductVariantController::class, 'updateVariant'])
            ->name('products.variants.update');
        Route::delete('/products/{product}/variants/{variant}', [OwnerProductVariantController::class, 'destroyVariant'])
            ->name('products.variants.destroy');
        Route::post('/products/{product}/variants/{variant}/options', [OwnerProductVariantController::class, 'syncVariantOptions'])
            ->name('products.variants.options.sync');

        Route::get('/categories', [OwnerCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [OwnerCategoryController::class, 'store'])->name('categories.store');
        Route::post('/categories/{category}', [OwnerCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [OwnerCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/orders', [OwnerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OwnerOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/status', [OwnerOrderController::class, 'updateStatus'])->name('orders.status');

        Route::get('/payments', [OwnerPaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [OwnerPaymentController::class, 'show'])->name('payments.show');
        Route::post('/payments/{payment}/approve', [OwnerPaymentController::class, 'approve'])->name('payments.approve');
        Route::post('/payments/{payment}/reject', [OwnerPaymentController::class, 'reject'])->name('payments.reject');
        Route::get('/payments/{payment}/receipt', [OwnerPaymentController::class, 'receipt'])->name('payments.receipt');

        Route::get('/settings', [OwnerSettingsController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [OwnerSettingsController::class, 'update'])->name('settings.update');

        Route::get('/telegram-bot', [OwnerTelegramBotController::class, 'show'])->name('telegram-bot.show');
        Route::post('/telegram-bot/connect', [OwnerTelegramBotController::class, 'connect'])
            ->middleware('throttle:10,1')
            ->name('telegram-bot.connect');
        Route::post('/telegram-bot/revalidate', [OwnerTelegramBotController::class, 'revalidate'])
            ->middleware('throttle:10,1')
            ->name('telegram-bot.revalidate');
        Route::post('/telegram-bot/disconnect', [OwnerTelegramBotController::class, 'disconnect'])
            ->middleware('throttle:10,1')
            ->name('telegram-bot.disconnect');
        Route::post('/telegram-bot/notify-link', [OwnerTelegramBotController::class, 'createNotifyLink'])
            ->middleware('throttle:10,1')
            ->name('telegram-bot.notify-link');
        Route::post('/telegram-bot/notification-preferences', [OwnerTelegramBotController::class, 'updatePreferences'])
            ->middleware('throttle:30,1')
            ->name('telegram-bot.notification-preferences');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/store/settings', [StoreSettingsController::class, 'edit'])->name('store.settings.edit');
    Route::post('/store/settings', [StoreSettingsController::class, 'update'])->name('store.settings.update');

    Route::get('/store/templates', [StoreTemplateController::class, 'catalog'])->name('store.templates.catalog');
    Route::get('/store/templates/current', [StoreTemplateController::class, 'current'])->name('store.templates.current');
    Route::get('/store/templates/{template}', [StoreTemplateController::class, 'preview'])->name('store.templates.preview');
    Route::post('/store/templates/assign', [StoreTemplateController::class, 'assign'])->name('store.templates.assign');

    Route::get('/store/features', [StoreFeatureController::class, 'catalog'])->name('store.features.catalog');
    Route::get('/store/features/active', [StoreFeatureController::class, 'active'])->name('store.features.active');
    Route::get('/store/features/{feature}', [StoreFeatureController::class, 'show'])->name('store.features.show');
    Route::post('/store/features/activate', [StoreFeatureController::class, 'activate'])->name('store.features.activate');
    Route::post('/store/features/deactivate', [StoreFeatureController::class, 'deactivate'])->name('store.features.deactivate');

    Route::get('/store/entitlements', [StoreEntitlementController::class, 'index'])->name('store.entitlements.index');
    Route::get('/store/entitlements/{entitlement}', [StoreEntitlementController::class, 'show'])->name('store.entitlements.show');

    Route::get('/store/billing/plans', [StoreBillingController::class, 'plans'])->name('store.billing.plans');
    Route::get('/store/billing/subscription', [StoreBillingController::class, 'subscription'])->name('store.billing.subscription');
    Route::get('/store/billing/trial', [StoreBillingController::class, 'trial'])->name('store.billing.trial');
    Route::post('/store/billing/plans/select', [StoreBillingController::class, 'selectPlan'])->name('store.billing.plans.select');
    Route::post('/store/billing/subscription/cancel', [StoreBillingController::class, 'cancelSubscription'])->name('store.billing.subscription.cancel');
    Route::post('/store/billing/trial/start', [StoreBillingController::class, 'startTrial'])->name('store.billing.trial.start');
    Route::post('/store/billing/trial/cancel', [StoreBillingController::class, 'cancelTrial'])->name('store.billing.trial.cancel');

    Route::get('/store/products', [StoreProductController::class, 'index'])->name('store.products.index');
    Route::get('/store/products/create', [StoreProductController::class, 'create'])->name('store.products.create');
    Route::post('/store/products', [StoreProductController::class, 'store'])->name('store.products.store');
    Route::get('/store/products/{product}', [StoreProductController::class, 'show'])->name('store.products.show');
    Route::get('/store/products/{product}/edit', [StoreProductController::class, 'edit'])->name('store.products.edit');
    Route::put('/store/products/{product}', [StoreProductController::class, 'update'])->name('store.products.update');
    Route::post('/store/products/{product}/publish', [StoreProductController::class, 'publish'])->name('store.products.publish');
    Route::post('/store/products/{product}/hide', [StoreProductController::class, 'hide'])->name('store.products.hide');
    Route::post('/store/products/{product}/archive', [StoreProductController::class, 'archive'])->name('store.products.archive');

    Route::get('/store/products/{product}/files', [StoreProductFileController::class, 'index'])->name('store.products.files.index');
    Route::post('/store/products/{product}/files', [StoreProductFileController::class, 'store'])->name('store.products.files.store');
    Route::post('/store/products/{product}/files/{file}/replace', [StoreProductFileController::class, 'replace'])->name('store.products.files.replace');
    Route::delete('/store/products/{product}/files/{file}', [StoreProductFileController::class, 'destroy'])->name('store.products.files.destroy');
    Route::get('/store/products/{product}/files/{file}/download', [StoreProductFileController::class, 'download'])->name('store.products.files.download');

    Route::get('/store/products/{product}/images', [StoreProductImageController::class, 'index'])->name('store.products.images.index');
    Route::post('/store/products/{product}/images', [StoreProductImageController::class, 'store'])->name('store.products.images.store');
    Route::post('/store/products/{product}/images/reorder', [StoreProductImageController::class, 'reorder'])->name('store.products.images.reorder');
    Route::post('/store/products/{product}/images/{image}/primary', [StoreProductImageController::class, 'setPrimary'])->name('store.products.images.primary');
    Route::delete('/store/products/{product}/images/{image}', [StoreProductImageController::class, 'destroy'])->name('store.products.images.destroy');

    Route::get('/store/orders', [StoreOrderController::class, 'index'])->name('store.orders.index');
    Route::get('/store/orders/{order}', [StoreOrderController::class, 'show'])->name('store.orders.show');
    Route::get('/store/orders/{order}/payment', [StoreOrderPaymentController::class, 'show'])->name('store.orders.payment');

    Route::get('/store/shipping', [StoreShippingController::class, 'show'])->name('store.shipping.show');
    Route::get('/store/shipping/settings', [StoreShippingController::class, 'edit'])->name('store.shipping.edit');
    Route::put('/store/shipping', [StoreShippingController::class, 'update'])->name('store.shipping.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/store/referrals', [StoreReferralController::class, 'settings'])->name('store.referrals.settings');
    Route::put('/store/referrals', [StoreReferralController::class, 'updateSettings'])->name('store.referrals.settings.update');
    Route::get('/store/referrals/rewards', [StoreReferralController::class, 'rewards'])->name('store.referrals.rewards');
    Route::put('/store/referrals/rewards', [StoreReferralController::class, 'updateRewards'])->name('store.referrals.rewards.update');
    Route::get('/store/referrals/history', [StoreReferralController::class, 'history'])->name('store.referrals.history');

    Route::get('/store/billing/subscription/pay', [StoreSubscriptionPaymentController::class, 'create'])->name('store.billing.subscription.pay');
    Route::post('/store/billing/subscription/pay', [StoreSubscriptionPaymentController::class, 'store'])
        ->middleware('throttle:subscription-payment')
        ->name('store.billing.subscription.pay.store');

    Route::get('/orders/{order}/pay', [CustomerPaymentController::class, 'createForOrder'])->name('orders.pay');
    Route::post('/orders/{order}/pay', [CustomerPaymentController::class, 'storeForOrder'])
        ->middleware('throttle:customer-payment')
        ->name('orders.pay.store');
    Route::get('/payments/{payment}', [CustomerPaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/evidence', [CustomerPaymentController::class, 'submitEvidence'])
        ->middleware('throttle:payment-evidence')
        ->name('payments.evidence');

    Route::get('/shop/{store}/cart', [CustomerCartController::class, 'show'])->name('customer.cart.show');
    Route::post('/shop/{store}/cart/items', [CustomerCartController::class, 'addItem'])->name('customer.cart.items.store');
    Route::put('/shop/{store}/cart/items/{item}', [CustomerCartController::class, 'updateItem'])->name('customer.cart.items.update');
    Route::delete('/shop/{store}/cart/items/{item}', [CustomerCartController::class, 'removeItem'])->name('customer.cart.items.destroy');
    Route::get('/shop/{store}/checkout', [CustomerCartController::class, 'checkoutSummary'])->name('customer.cart.checkout.summary');
    Route::post('/shop/{store}/checkout', [CustomerCartController::class, 'checkout'])
        ->middleware('throttle:customer-checkout')
        ->name('customer.cart.checkout');

    Route::get('/shop/{store}/referral', [CustomerReferralController::class, 'show'])->name('customer.referrals.show');
    Route::post('/shop/{store}/referral', [CustomerReferralController::class, 'apply'])->name('customer.referrals.apply');
    Route::get('/shop/{store}/rewards', [CustomerReferralController::class, 'rewards'])->name('customer.rewards.index');
});

Route::middleware(['auth', 'verified', 'platform_admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', PlatformOverviewController::class)->name('overview');

    Route::get('/stores', [PlatformStoreController::class, 'index'])->name('stores.index');
    Route::get('/stores/{store}', [PlatformStoreController::class, 'show'])->name('stores.show');
    Route::post('/stores/{store}/status', [PlatformStoreController::class, 'updateStatus'])->name('stores.status');
    Route::post('/stores/{store}/trial-reset', [PlatformStoreController::class, 'resetTrial'])->name('stores.trial-reset');
    Route::post('/stores/{store}/gift-entitlement', [PlatformStoreController::class, 'giftEntitlement'])->name('stores.gift-entitlement');
    Route::post('/stores/{store}/activate-subscription', [PlatformStoreController::class, 'activateSubscription'])->name('stores.activate-subscription');

    Route::get('/plans', [PlatformPlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/create', [PlatformPlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [PlatformPlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [PlatformPlanController::class, 'edit'])->name('plans.edit');
    Route::post('/plans/{plan}', [PlatformPlanController::class, 'update'])->name('plans.update');
    Route::post('/plans/{plan}/publish', [PlatformPlanController::class, 'publish'])->name('plans.publish');
    Route::post('/plans/{plan}/hide', [PlatformPlanController::class, 'hide'])->name('plans.hide');
    Route::post('/plans/{plan}/archive', [PlatformPlanController::class, 'archive'])->name('plans.archive');

    Route::get('/subscriptions', [PlatformSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/{subscription}/activate', [PlatformSubscriptionController::class, 'activate'])->name('subscriptions.activate');

    Route::get('/payments', [PlatformPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [PlatformPaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/approve', [PlatformPaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [PlatformPaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/payments/{payment}/receipt', [PlatformPaymentController::class, 'downloadReceipt'])->name('payments.receipt');

    Route::get('/card-to-card', [PlatformCardToCardSettingsController::class, 'edit'])->name('card-to-card.edit');
    Route::post('/card-to-card', [PlatformCardToCardSettingsController::class, 'update'])->name('card-to-card.update');

    Route::get('/trials', [PlatformTrialController::class, 'index'])->name('trials.index');
    Route::post('/trials/reset-eligibility', [PlatformTrialController::class, 'resetEligibility'])->name('trials.reset-eligibility');

    Route::get('/entitlements', [PlatformEntitlementController::class, 'index'])->name('entitlements.index');
    Route::post('/entitlements/gift', [PlatformEntitlementController::class, 'gift'])->name('entitlements.gift');

    Route::get('/templates', [PlatformTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates/{template}/publish', [PlatformTemplateController::class, 'publish'])->name('templates.publish');
    Route::post('/templates/{template}/hide', [PlatformTemplateController::class, 'hide'])->name('templates.hide');
    Route::post('/templates/{template}/archive', [PlatformTemplateController::class, 'archive'])->name('templates.archive');

    Route::get('/features', [PlatformFeatureController::class, 'index'])->name('features.index');
    Route::get('/features/create', [PlatformFeatureController::class, 'create'])->name('features.create');
    Route::post('/features', [PlatformFeatureController::class, 'store'])->name('features.store');
    Route::get('/features/categories/create', [PlatformFeatureController::class, 'createCategory'])->name('features.categories.create');
    Route::post('/features/categories', [PlatformFeatureController::class, 'storeCategory'])->name('features.categories.store');
    Route::get('/features/{feature}/edit', [PlatformFeatureController::class, 'edit'])->name('features.edit');
    Route::post('/features/{feature}', [PlatformFeatureController::class, 'update'])->name('features.update');
    Route::post('/features/{feature}/enable', [PlatformFeatureController::class, 'enable'])->name('features.enable');
    Route::post('/features/{feature}/disable', [PlatformFeatureController::class, 'disable'])->name('features.disable');

    Route::get('/rules', [PlatformRuleController::class, 'index'])->name('rules.index');
    Route::post('/rules/bind', [PlatformRuleController::class, 'bindPlatform'])->name('rules.bind');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
