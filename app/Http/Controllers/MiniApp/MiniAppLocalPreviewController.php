<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Storefront\StorefrontBootstrapService;
use Database\Seeders\LocalQaSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Local-only Mini App UI preview — signs QA init_data and uses the real session bootstrap.
 */
class MiniAppLocalPreviewController extends Controller
{
    public function __construct(
        private readonly StorefrontBootstrapService $bootstrap,
    ) {}

    public function __invoke(Request $request, Store $store): RedirectResponse
    {
        if (! app()->environment('local') || ! config('app.debug')) {
            abort(404);
        }

        if ($store->slug !== LocalQaSeeder::QA_STORE_SLUG) {
            abort(404);
        }

        $initData = $this->signedQaInitData();

        try {
            $this->bootstrap->open($store, $initData);
        } catch (RuntimeException) {
            abort(404);
        }

        $request->session()->put(StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY, true);

        return redirect()->to($this->resolveTargetUrl($request, $store));
    }

    private function resolveTargetUrl(Request $request, Store $store): string
    {
        $page = (string) $request->query('page', 'home');

        return match ($page) {
            'home' => route('miniapp.home', $store),
            'catalog' => route('miniapp.catalog', $store),
            'product' => route('miniapp.products.show', [
                $store,
                (string) $request->query('product', 'leather-wallet'),
            ]),
            'cart' => route('miniapp.cart', $store),
            'checkout' => route('miniapp.checkout', $store),
            'orders' => route('miniapp.orders.index', $store),
            'downloads' => route('miniapp.downloads.index', $store),
            'notifications' => route('miniapp.notifications.index', $store),
            default => route('miniapp.home', $store),
        };
    }

    private function signedQaInitData(): string
    {
        $user = [
            'id' => LocalQaSeeder::QA_TELEGRAM_USER_ID,
            'first_name' => 'QA',
            'username' => 'qa_customer',
        ];
        $authDate = time();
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
        $secretKey = hash_hmac('sha256', LocalQaSeeder::QA_BOT_TOKEN, 'WebAppData', true);
        $hash = hash_hmac('sha256', $dataCheckString, $secretKey);

        return http_build_query(array_merge($fields, ['hash' => $hash]));
    }
}
