<?php

namespace Tests\Feature\Storefront;

use App\Models\Store;
use App\Models\User;
use App\Storefront\StorefrontBootstrapService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\LocalQaSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiniAppLocalPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(LocalQaSeeder::class);
    }

    public function test_local_preview_is_unavailable_outside_local_environment(): void
    {
        $store = $this->qaStore();

        $this->get(route('miniapp.local-preview', $store))->assertNotFound();
    }

    public function test_local_preview_is_unavailable_when_debug_disabled(): void
    {
        $this->useLocalEnvironment();
        config(['app.debug' => false]);

        $store = $this->qaStore();

        $this->get(route('miniapp.local-preview', $store))->assertNotFound();
    }

    public function test_local_preview_is_unavailable_for_non_qa_store(): void
    {
        $this->useLocalEnvironment();
        $owner = User::factory()->storeOwner()->create();
        $other = app(StoreProvisioningService::class)
            ->createForOwner($owner, 'Other Shop', 'other-shop');

        $this->get(route('miniapp.local-preview', $other))->assertNotFound();
    }

    public function test_local_preview_opens_qa_session_and_redirects_home(): void
    {
        $this->useLocalEnvironment();
        $store = $this->qaStore();

        $this->get(route('miniapp.local-preview', $store))
            ->assertRedirect(route('miniapp.home', $store));

        $this->assertAuthenticated();
        $this->assertSame(LocalQaSeeder::QA_TELEGRAM_USER_ID, auth()->user()->telegram_user_id);
        $this->assertSame($store->id, session(StorefrontBootstrapService::SESSION_STORE_KEY));
        $this->assertTrue(session(StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY));
    }

    public function test_local_preview_supports_page_targets(): void
    {
        $this->useLocalEnvironment();
        $store = $this->qaStore();

        $this->get(route('miniapp.local-preview', ['store' => $store, 'page' => 'catalog']))
            ->assertRedirect(route('miniapp.catalog', $store));

        $this->get(route('miniapp.local-preview', [
            'store' => $store,
            'page' => 'product',
            'product' => 'qa-digital-guide',
        ]))->assertRedirect(route('miniapp.products.show', [$store, 'qa-digital-guide']));
    }

    public function test_local_preview_badge_shared_on_storefront_pages(): void
    {
        $this->useLocalEnvironment();
        $store = $this->qaStore();

        $this->get(route('miniapp.local-preview', $store));

        $this->get(route('miniapp.home', $store))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('miniapp.local_preview', true)
            );
    }

    public function test_telegram_session_open_clears_local_preview_flag(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->useLocalEnvironment();
        $store = $this->qaStore();

        $this->followingRedirects()->get(route('miniapp.local-preview', $store));
        $this->assertTrue(session(StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY));

        $initData = $this->signedInitData(LocalQaSeeder::QA_BOT_TOKEN, [
            'id' => LocalQaSeeder::QA_TELEGRAM_USER_ID,
            'first_name' => 'QA',
        ]);

        $this->post(route('miniapp.session', $store), ['init_data' => $initData])
            ->assertRedirect(route('miniapp.home', $store));

        $this->assertFalse(session(StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY, false));
    }

    private function qaStore(): Store
    {
        return Store::query()->where('slug', LocalQaSeeder::QA_STORE_SLUG)->firstOrFail();
    }

    private function useLocalEnvironment(): void
    {
        $this->app['env'] = 'local';
        config(['app.debug' => true]);
    }

    /**
     * @param  array<string, mixed>  $user
     */
    private function signedInitData(string $botToken, array $user): string
    {
        $fields = [
            'auth_date' => (string) time(),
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
