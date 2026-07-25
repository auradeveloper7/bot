<?php

namespace App\Http\Controllers\Owner;

use App\Commerce\OrderService;
use App\Http\Controllers\Controller;
use App\Http\Requests\TelegramNotificationPreferenceUpdateRequest;
use App\Models\TelegramChatLink;
use App\Telegram\OwnerTelegramNotifyLinkService;
use App\Telegram\TelegramBotConnectionService;
use App\Telegram\TelegramNotificationPreferenceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class OwnerTelegramBotController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly TelegramBotConnectionService $bots,
        private readonly OwnerTelegramNotifyLinkService $ownerNotifyLinks,
        private readonly TelegramNotificationPreferenceService $preferences,
    ) {}

    public function show(Request $request): Response
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('viewBotStatus', $store);

        $notifyLink = session('notify_deep_link');
        $notifyLink = is_string($notifyLink) && $notifyLink !== '' ? $notifyLink : null;

        $ownerLink = TelegramChatLink::query()
            ->where('store_id', $store->id)
            ->where('user_id', $store->owner_user_id)
            ->first();

        return Inertia::render('Owner/TelegramBot', [
            ...$this->shellProps($request, $store),
            'bot' => $this->bots->safeStatusFor($user, $store),
            'mini_app_url' => $this->bots->miniAppUrlForStore($store),
            'can_manage' => $user->can('manageBot', $store),
            'status' => session('status'),
            'notify_deep_link' => $notifyLink,
            'notify_link_expires_in' => session('notify_link_expires_in'),
            'owner_notify_linked' => $ownerLink !== null,
            'owner_notify_linked_at' => $ownerLink?->linked_at?->toIso8601String(),
            'telegram_preferences' => $this->preferences->getFor($store, $user),
        ]);
    }

    public function updatePreferences(TelegramNotificationPreferenceUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('viewBotStatus', $store);

        $this->preferences->updateFor($store, $user, $request->preferences());

        return redirect()
            ->route('owner.telegram-bot.show')
            ->with('status', 'telegram_preferences_saved');
    }

    public function createNotifyLink(Request $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('manageBot', $store);

        $status = $this->bots->safeStatusFor($user, $store);
        $username = is_array($status) ? ($status['username'] ?? null) : null;
        if (! is_string($username) || $username === '') {
            throw ValidationException::withMessages([
                'notify_link' => 'برای ساخت لینک اعلان، ربات باید متصل باشد و username داشته باشد.',
            ]);
        }

        try {
            $issued = $this->ownerNotifyLinks->issueForOwner($user, $store, $username);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'notify_link' => 'امکان ساخت لینک اعلان وجود ندارد.',
            ]);
        }

        return redirect()
            ->route('owner.telegram-bot.show')
            ->with('status', 'notify_link_created')
            ->with('notify_deep_link', $issued['deep_link'])
            ->with('notify_link_expires_in', $issued['expires_in']);
    }

    public function connect(Request $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('manageBot', $store);

        $validated = $request->validate([
            'bot_token' => ['required', 'string', 'max:200', 'regex:/^\d+:[A-Za-z0-9_-]+$/'],
        ], [
            'bot_token.required' => 'توکن ربات الزامی است.',
            'bot_token.regex' => 'فرمت توکن ربات معتبر نیست.',
        ]);

        try {
            $this->bots->connect($user, $store, $validated['bot_token']);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'bot_token' => $this->safeErrorMessage($e),
            ]);
        }

        return redirect()
            ->route('owner.telegram-bot.show')
            ->with('status', 'bot_connected');
    }

    public function revalidate(Request $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('manageBot', $store);

        try {
            $this->bots->revalidate($user, $store);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'bot' => $this->safeErrorMessage($e),
            ]);
        }

        return redirect()
            ->route('owner.telegram-bot.show')
            ->with('status', 'bot_revalidated');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('manageBot', $store);

        try {
            $this->bots->disconnect($user, $store);
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'bot' => $this->safeErrorMessage($e),
            ]);
        }

        return redirect()
            ->route('owner.telegram-bot.show')
            ->with('status', 'bot_disconnected');
    }

    private function safeErrorMessage(RuntimeException $e): string
    {
        $message = $e->getMessage();

        return match (true) {
            str_contains($message, 'already connected') => 'این ربات قبلاً به فروشگاه دیگری متصل شده است.',
            str_contains($message, 'rejected the bot token'),
            str_contains($message, 'Invalid bot token') => 'توکن ربات نامعتبر است.',
            str_contains($message, 'unreachable') => 'ارتباط با تلگرام برقرار نشد. دوباره تلاش کنید.',
            str_contains($message, 'No Telegram bot') => 'ربات متصل‌شده‌ای یافت نشد.',
            default => 'عملیات ربات انجام نشد.',
        };
    }

    /**
     * @return array{store: array{name: string, slug: string}, owner: array{name: string, email: string}}
     */
    private function shellProps(Request $request, mixed $store): array
    {
        $user = $request->user();

        return [
            'store' => [
                'name' => $store->name ?? 'فروشگاه',
                'slug' => $store->slug ?? '',
            ],
            'owner' => [
                'name' => $user?->name ?? '',
                'email' => $user?->email ?? '',
            ],
        ];
    }
}
