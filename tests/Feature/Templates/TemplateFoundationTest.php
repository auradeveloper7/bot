<?php

namespace Tests\Feature\Templates;

use App\Enums\StoreMembershipStatus;
use App\Enums\TemplateStatus;
use App\Models\StoreMembership;
use App\Models\StoreTemplateAssignment;
use App\Models\Template;
use App\Models\User;
use App\Templates\TemplateAdminService;
use App\Templates\TemplateAssignmentService;
use App\Templates\TemplateConfiguration;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TemplateFoundationTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private TemplateAdminService $admin;

    private TemplateAssignmentService $assignments;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->admin = app(TemplateAdminService::class);
        $this->assignments = app(TemplateAssignmentService::class);
    }

    public function test_demo_templates_are_seeded_published_and_schema_valid(): void
    {
        $classic = Template::query()->where('slug', 'aura-classic')->first();
        $bazaar = Template::query()->where('slug', 'aura-bazaar')->first();

        $this->assertNotNull($classic);
        $this->assertNotNull($bazaar);
        $this->assertSame(TemplateStatus::Published, $classic->status);
        $this->assertSame(TemplateStatus::Published, $bazaar->status);

        $config = $classic->appearanceConfiguration();
        $this->assertSame(1, $config->schemaVersion);
        $this->assertSame('classic', $config->layout);
        $this->assertArrayNotHasKey('html', $classic->configuration);
        $this->assertArrayNotHasKey('capabilities', $classic->toRendererProps());
    }

    public function test_configuration_rejects_disallowed_keys_and_html(): void
    {
        $this->expectException(ValidationException::class);
        TemplateConfiguration::validateAndNormalize([
            'schema_version' => 1,
            'layout' => 'classic',
            'theme' => [
                'primary_color' => '#000000',
                'secondary_color' => '#111111',
                'background_color' => '#FFFFFF',
                'text_color' => '#000000',
                'font_family' => 'sans',
                'border_radius' => 'md',
            ],
            'header' => ['show_logo' => true, 'show_store_name' => true, 'style' => 'simple'],
            'product_grid' => ['columns' => 3, 'show_price' => true, 'card_style' => 'flat'],
            'script' => 'alert(1)',
        ]);
    }

    public function test_platform_admin_can_create_update_publish(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $template = $this->admin->create($platform, [
            'name' => 'Night Market',
            'slug' => 'night-market',
            'description' => 'Draft only',
            'configuration' => $this->validConfig('compact'),
            'status' => TemplateStatus::Draft->value,
            'is_free' => true,
            'price' => 0,
            'currency' => 'IRR',
            'sort_order' => 9,
        ]);

        $template = $this->admin->update($platform, $template, [
            'name' => 'Night Market Updated',
        ]);
        $this->assertSame('Night Market Updated', $template->name);
        $this->assertSame(TemplateStatus::Draft, $template->status);

        try {
            $this->admin->publish($platform, $template);
            $this->fail('Expected ValidationException for slug outside catalog');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slug', $e->errors());
        }

        Template::query()->where('slug', 'aura-classic')->update(['slug' => 'aura-classic-old']);
        $template = $this->admin->update($platform, $template, ['slug' => 'aura-classic']);
        $published = $this->admin->publish($platform, $template);
        $this->assertSame(TemplateStatus::Published, $published->status);

        $hidden = $this->admin->hide($platform, $published);
        $this->assertSame(TemplateStatus::Hidden, $hidden->status);
    }

    public function test_owner_can_select_one_active_template_and_replace(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Template Shop');
        $classic = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $bazaar = Template::query()->where('slug', 'aura-bazaar')->firstOrFail();

        $first = $this->assignments->assignForActor($owner, $classic);
        $this->assertSame($store->id, $first->store_id);
        $this->assertSame($classic->id, $first->template_id);
        $this->assertDatabaseCount('store_template_assignments', 1);

        $second = $this->assignments->assignForActor($owner, $bazaar);
        $this->assertSame($first->id, $second->id);
        $this->assertSame($bazaar->id, $second->template_id);
        $this->assertDatabaseCount('store_template_assignments', 1);
    }

    public function test_store_admin_can_view_but_not_select(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Admin View');
        $admin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $admin->id,
            'status' => StoreMembershipStatus::Active,
        ]);

        $classic = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $this->assignments->assignForActor($owner, $classic);

        $catalog = $this->assignments->catalogForActor($admin);
        $this->assertCount(2, $catalog);

        $current = $this->assignments->currentForActor($admin);
        $this->assertNotNull($current);
        $this->assertSame($classic->id, $current->template_id);

        $this->expectException(AuthorizationException::class);
        $this->assignments->assignForActor($admin, Template::query()->where('slug', 'aura-bazaar')->firstOrFail());
    }

    public function test_customer_denied_catalog_and_assign(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Cust');
        $customer = User::factory()->customer()->create();

        $this->expectException(AuthorizationException::class);
        $this->assignments->catalogForActor($customer);
    }

    public function test_unpublished_template_cannot_be_assigned(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Draft Block');
        $platform = User::factory()->platformAdmin()->create();

        $draft = $this->admin->create($platform, [
            'name' => 'Hidden Draft',
            'slug' => 'hidden-draft-x',
            'configuration' => $this->validConfig('classic'),
            'status' => TemplateStatus::Draft->value,
        ]);

        $this->expectException(ValidationException::class);
        $this->assignments->assignForActor($owner, $draft);
    }

    public function test_tenant_isolation_on_assignment(): void
    {
        $ownerA = User::factory()->storeOwner()->create();
        $ownerB = User::factory()->storeOwner()->create();
        $storeA = $this->stores->createForOwner($ownerA, 'A');
        $storeB = $this->stores->createForOwner($ownerB, 'B');
        $classic = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $bazaar = Template::query()->where('slug', 'aura-bazaar')->firstOrFail();

        $this->assignments->assignForActor($ownerA, $classic);
        $this->assignments->assignForActor($ownerB, $bazaar);

        $this->assertSame(
            $classic->id,
            StoreTemplateAssignment::query()->where('store_id', $storeA->id)->value('template_id'),
        );
        $this->assertSame(
            $bazaar->id,
            StoreTemplateAssignment::query()->where('store_id', $storeB->id)->value('template_id'),
        );
        $this->assertDatabaseCount('store_template_assignments', 2);
    }

    public function test_http_catalog_and_assign_for_owner(): void
    {
        $owner = User::factory()->storeOwner()->create(['email_verified_at' => now()]);
        $this->stores->createForOwner($owner, 'HTTP Shop');
        $classic = Template::query()->where('slug', 'aura-classic')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('store.templates.catalog'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Templates/Catalog')
                ->has('templates', 2)
                ->where('canSelect', true));

        $this->actingAs($owner)
            ->post(route('store.templates.assign'), ['template_id' => $classic->id])
            ->assertRedirect(route('store.templates.current'));

        $this->assertDatabaseHas('store_template_assignments', [
            'template_id' => $classic->id,
        ]);
    }

    public function test_customer_http_forbidden(): void
    {
        $customer = User::factory()->customer()->create(['email_verified_at' => now()]);

        $this->actingAs($customer)
            ->get(route('store.templates.catalog'))
            ->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function validConfig(string $layout = 'classic'): array
    {
        return [
            'schema_version' => 1,
            'layout' => $layout,
            'theme' => [
                'primary_color' => '#0F766E',
                'secondary_color' => '#115E59',
                'background_color' => '#F8FAFC',
                'text_color' => '#0F172A',
                'font_family' => 'sans',
                'border_radius' => 'md',
            ],
            'header' => [
                'show_logo' => true,
                'show_store_name' => true,
                'style' => 'simple',
            ],
            'product_grid' => [
                'columns' => 3,
                'show_price' => true,
                'card_style' => 'outlined',
            ],
        ];
    }
}
