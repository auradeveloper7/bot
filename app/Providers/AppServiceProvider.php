<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Identity\PlatformAdminGate;
use App\Models\User;
use App\Payments\FakePaymentGateway;
use App\Payments\PaymentGateway;
use App\Payments\UnavailablePaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function ($app) {
            if ($app->environment('testing')) {
                return new FakePaymentGateway;
            }

            return new UnavailablePaymentGateway;
        });
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        $this->configureRateLimiting();

        Gate::before(function (User $user, string $ability): ?bool {
            if (PlatformAdminGate::allows($user)) {
                return true;
            }

            return null;
        });

        foreach (Permission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user): bool => $user->hasPermission($permission)
            );
        }
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('registration', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email', '')));

            return Limit::perMinute(5)->by(
                $email !== '' ? $email.'|'.$request->ip() : (string) $request->ip()
            );
        });

        RateLimiter::for('password-reset-request', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email', '')));

            return Limit::perMinute(5)->by(
                $email !== '' ? $email.'|'.$request->ip() : (string) $request->ip()
            );
        });

        RateLimiter::for('password-reset-submit', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email', '')));

            return Limit::perMinute(5)->by(
                $email !== '' ? $email.'|'.$request->ip() : (string) $request->ip()
            );
        });

        RateLimiter::for('customer-checkout', function (Request $request): Limit {
            $key = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(10)->by('customer-checkout|'.$key);
        });

        RateLimiter::for('customer-payment', function (Request $request): Limit {
            $key = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(10)->by('customer-payment|'.$key);
        });

        RateLimiter::for('payment-evidence', function (Request $request): Limit {
            $userKey = $request->user()?->id ?? $request->ip();
            $payment = $request->route('payment');
            $reference = is_object($payment)
                ? ($payment->public_reference ?? (string) $payment->getKey())
                : (string) $payment;

            return Limit::perMinute(10)->by('payment-evidence|'.$userKey.'|'.$reference);
        });

        RateLimiter::for('subscription-payment', function (Request $request): Limit {
            $userId = $request->user()?->id ?? $request->ip();
            $storeId = $request->user()?->ownedStore?->id ?? 'none';

            return Limit::perMinute(10)->by('subscription-payment|'.$userId.'|'.$storeId);
        });
    }
}
