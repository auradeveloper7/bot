<?php

namespace Tests\Feature\Platform;

use App\Enums\PlanStatus;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformPlanCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
    }

    public function test_platform_admin_can_open_create_page(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->get(route('platform.plans.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Plans/Form')
                ->where('plan', null)
                ->has('features')
                ->has('billing_periods'));
    }

    public function test_platform_admin_can_create_valid_plan(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->post(route('platform.plans.store'), [
                'name' => 'Starter Plan',
                'slug' => 'starter-plan',
                'description' => 'Basic access',
                'billing_period' => 'monthly',
                'price_minor' => 150000,
                'currency' => 'IRR',
                'trial_days' => 7,
                'sort_order' => 10,
                'feature_keys' => ['digital_delivery'],
                'rule_keys' => [],
            ])
            ->assertRedirect(route('platform.plans.index'));

        $plan = SubscriptionPlan::query()->where('slug', 'starter-plan')->firstOrFail();
        $this->assertSame('Starter Plan', $plan->name);
        $this->assertSame(PlanStatus::Draft, $plan->status);
        $this->assertSame(150000, $plan->price_minor);
        $this->assertSame(7, $plan->trial_days);
        $this->assertSame(['digital_delivery'], $plan->configuration['feature_keys'] ?? null);
    }

    public function test_create_rejects_invalid_payload(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->from(route('platform.plans.create'))
            ->post(route('platform.plans.store'), [
                'name' => '',
                'billing_period' => 'monthly',
                'price_minor' => -1,
                'currency' => 'IRR',
                'trial_days' => 0,
            ])
            ->assertRedirect(route('platform.plans.create'))
            ->assertSessionHasErrors(['name', 'price_minor']);
    }

    public function test_create_rejects_duplicate_slug(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        SubscriptionPlan::factory()->create([
            'slug' => 'taken-slug',
            'status' => PlanStatus::Draft,
        ]);

        $this->actingAs($platform)
            ->from(route('platform.plans.create'))
            ->post(route('platform.plans.store'), [
                'name' => 'Another',
                'slug' => 'taken-slug',
                'billing_period' => 'monthly',
                'price_minor' => 1000,
                'currency' => 'IRR',
                'trial_days' => 0,
                'feature_keys' => [],
                'rule_keys' => [],
            ])
            ->assertRedirect(route('platform.plans.create'))
            ->assertSessionHasErrors(['slug']);
    }

    public function test_platform_admin_can_open_edit_and_update_plan(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Old Name',
            'slug' => 'old-name',
            'status' => PlanStatus::Draft,
            'price_minor' => 1000,
        ]);

        $this->actingAs($platform)
            ->get(route('platform.plans.edit', $plan))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Plans/Form')
                ->where('plan.id', $plan->id)
                ->where('plan.slug', 'old-name'));

        $this->actingAs($platform)
            ->post(route('platform.plans.update', $plan), [
                'name' => 'New Name',
                'slug' => 'new-name',
                'description' => 'Updated',
                'billing_period' => 'yearly',
                'price_minor' => 2500,
                'currency' => 'IRR',
                'trial_days' => 3,
                'sort_order' => 2,
                'feature_keys' => [],
                'rule_keys' => [],
            ])
            ->assertRedirect(route('platform.plans.index'));

        $plan->refresh();
        $this->assertSame('New Name', $plan->name);
        $this->assertSame('new-name', $plan->slug);
        $this->assertSame(2500, $plan->price_minor);
        $this->assertSame(3, $plan->trial_days);
    }

    public function test_archived_plan_cannot_be_edited(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $plan = SubscriptionPlan::factory()->create([
            'status' => PlanStatus::Archived,
        ]);

        $this->actingAs($platform)
            ->from(route('platform.plans.index'))
            ->get(route('platform.plans.edit', $plan))
            ->assertRedirect(route('platform.plans.index'))
            ->assertSessionHasErrors(['status']);
    }

    public function test_owner_and_customer_cannot_access_plan_crud(): void
    {
        $owner = User::factory()->storeOwner()->create();
        app(StoreProvisioningService::class)->createForOwner($owner, 'Owner Plan Shop');
        $customer = User::factory()->customer()->create();
        $plan = SubscriptionPlan::factory()->create([
            'status' => PlanStatus::Draft,
        ]);

        foreach ([$owner, $customer] as $user) {
            $this->actingAs($user)
                ->get(route('platform.plans.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.plans.store'), [
                    'name' => 'Nope',
                    'billing_period' => 'monthly',
                    'price_minor' => 100,
                    'currency' => 'IRR',
                    'trial_days' => 0,
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('platform.plans.edit', $plan))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('platform.plans.update', $plan), [
                    'name' => 'Nope',
                    'billing_period' => 'monthly',
                    'price_minor' => 100,
                    'currency' => 'IRR',
                    'trial_days' => 0,
                ])
                ->assertForbidden();
        }
    }

    public function test_publish_hide_archive_still_work(): void
    {
        $platform = User::factory()->platformAdmin()->create();
        $plan = SubscriptionPlan::factory()->create([
            'status' => PlanStatus::Draft,
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => [],
                'rule_keys' => [],
            ],
        ]);

        $this->actingAs($platform)
            ->post(route('platform.plans.publish', $plan))
            ->assertRedirect(route('platform.plans.index'));
        $this->assertSame(PlanStatus::Published, $plan->fresh()->status);

        $this->actingAs($platform)
            ->post(route('platform.plans.hide', $plan))
            ->assertRedirect(route('platform.plans.index'));
        $this->assertSame(PlanStatus::Hidden, $plan->fresh()->status);

        $this->actingAs($platform)
            ->post(route('platform.plans.archive', $plan))
            ->assertRedirect(route('platform.plans.index'));
        $this->assertSame(PlanStatus::Archived, $plan->fresh()->status);
    }
}
