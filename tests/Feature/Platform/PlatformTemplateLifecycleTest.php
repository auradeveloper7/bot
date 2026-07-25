<?php

namespace Tests\Feature\Platform;

use App\Enums\StoreMembershipStatus;
use App\Enums\TemplateStatus;
use App\Models\StoreMembership;
use App\Models\Template;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformTemplateLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoTemplateSeeder::class);
    }

    public function test_platform_admin_can_archive_template(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $template = Template::query()->where('slug', 'aura-bazaar')->firstOrFail();

        $this->actingAs($platform)
            ->post(route('platform.templates.archive', $template))
            ->assertRedirect(route('platform.templates.index'))
            ->assertSessionHas('status');

        $this->assertSame(TemplateStatus::Archived, $template->fresh()->status);
    }

    public function test_archived_template_rejects_publish_hide_and_archive(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $template->status = TemplateStatus::Archived;
        $template->save();

        $this->actingAs($platform)
            ->from(route('platform.templates.index'))
            ->post(route('platform.templates.publish', $template))
            ->assertRedirect(route('platform.templates.index'))
            ->assertSessionHasErrors(['status']);

        $this->actingAs($platform)
            ->from(route('platform.templates.index'))
            ->post(route('platform.templates.hide', $template))
            ->assertRedirect(route('platform.templates.index'))
            ->assertSessionHasErrors(['status']);

        $this->actingAs($platform)
            ->from(route('platform.templates.index'))
            ->post(route('platform.templates.archive', $template))
            ->assertRedirect(route('platform.templates.index'))
            ->assertSessionHasErrors(['status']);

        $this->assertSame(TemplateStatus::Archived, $template->fresh()->status);
    }

    public function test_publish_and_hide_still_work(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();
        $template->status = TemplateStatus::Draft;
        $template->save();

        $this->actingAs($platform)
            ->post(route('platform.templates.publish', $template))
            ->assertRedirect(route('platform.templates.index'));
        $this->assertSame(TemplateStatus::Published, $template->fresh()->status);

        $this->actingAs($platform)
            ->post(route('platform.templates.hide', $template))
            ->assertRedirect(route('platform.templates.index'));
        $this->assertSame(TemplateStatus::Hidden, $template->fresh()->status);

        $this->actingAs($platform)
            ->post(route('platform.templates.publish', $template))
            ->assertRedirect(route('platform.templates.index'));
        $this->assertSame(TemplateStatus::Published, $template->fresh()->status);
    }

    public function test_owner_store_admin_and_customer_cannot_archive(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = app(StoreProvisioningService::class)->createForOwner($owner, 'Tpl Archive Shop');
        $storeAdmin = User::factory()->storeAdmin()->create();
        StoreMembership::query()->create([
            'store_id' => $store->id,
            'user_id' => $storeAdmin->id,
            'status' => StoreMembershipStatus::Active,
        ]);
        $customer = User::factory()->customer()->create();
        $template = Template::query()->where('slug', 'aura-classic')->firstOrFail();

        foreach ([$owner, $storeAdmin, $customer] as $user) {
            $this->actingAs($user)
                ->post(route('platform.templates.archive', $template))
                ->assertForbidden();
        }

        $this->assertSame(TemplateStatus::Published, $template->fresh()->status);
    }

    public function test_archive_route_is_registered(): void
    {
        $this->assertTrue(
            collect(app('router')->getRoutes())->contains(
                fn ($route) => $route->getName() === 'platform.templates.archive',
            ),
        );
    }
}
