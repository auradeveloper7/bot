<?php

namespace Tests\Feature\Platform;

use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Enums\TemplateStatus;
use App\Models\Feature;
use App\Models\PlatformCardToCardSetting;
use App\Models\RuleDefinition;
use App\Models\SubscriptionPlan;
use App\Models\Template;
use App\Models\User;
use App\Platform\ProductionBootstrapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BootstrapProductionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_run_creates_essential_baseline(): void
    {
        $this->artisan('aura:bootstrap-production', [
            '--admin-email' => 'ops@aura.example.com',
            '--admin-password' => 'SecureBootstrap!99',
            '--admin-name' => 'Ops Admin',
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Platform Admin created')
            ->expectsOutputToContain('Subscription plan [starter]')
            ->expectsOutputToContain('WARNING: Aura platform card-to-card is NOT configured')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'ops@aura.example.com')->first();
        $this->assertNotNull($admin);
        $this->assertSame(Role::PlatformAdmin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);

        $this->assertGreaterThan(0, RuleDefinition::query()->count());
        $this->assertTrue(Feature::query()->where('key', 'digital_delivery')->exists());
        $this->assertTrue(
            Template::query()
                ->where('slug', ProductionBootstrapService::DEFAULT_TEMPLATE_SLUG)
                ->where('status', TemplateStatus::Published)
                ->exists(),
        );

        $plan = SubscriptionPlan::query()->where('slug', 'starter')->first();
        $this->assertNotNull($plan);
        $this->assertSame(PlanStatus::Published, $plan->status);
        $this->assertNull(PlatformCardToCardSetting::current());
    }

    public function test_second_run_is_idempotent_and_does_not_duplicate(): void
    {
        $args = [
            '--admin-email' => 'ops@aura.example.com',
            '--admin-password' => 'SecureBootstrap!99',
            '--no-interaction' => true,
        ];

        $this->artisan('aura:bootstrap-production', $args)->assertSuccessful();
        $this->artisan('aura:bootstrap-production', $args)
            ->expectsOutputToContain('Platform Admin already present')
            ->expectsOutputToContain('already exists; not duplicated')
            ->assertSuccessful();

        $this->assertSame(1, User::query()->where('email', 'ops@aura.example.com')->count());
        $this->assertSame(1, SubscriptionPlan::query()->where('slug', 'starter')->count());
        $this->assertSame(
            1,
            Template::query()->where('slug', ProductionBootstrapService::DEFAULT_TEMPLATE_SLUG)->count(),
        );
    }

    public function test_existing_admin_is_managed_without_password_reset_by_default(): void
    {
        $admin = User::factory()->platformAdmin()->create([
            'email' => 'ops@aura.example.com',
            'password' => 'OriginalPassword!99',
            'name' => 'Old Name',
        ]);
        $originalHash = $admin->password;

        $this->artisan('aura:bootstrap-production', [
            '--admin-email' => 'ops@aura.example.com',
            '--admin-name' => 'Ops Admin',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $fresh = $admin->fresh();
        $this->assertSame('Ops Admin', $fresh->name);
        $this->assertSame($originalHash, $fresh->password);
        $this->assertSame(Role::PlatformAdmin, $fresh->role);
    }

    public function test_reset_admin_password_flag_updates_password(): void
    {
        $admin = User::factory()->platformAdmin()->create([
            'email' => 'ops@aura.example.com',
            'password' => 'OriginalPassword!99',
        ]);
        $originalHash = $admin->password;

        $this->artisan('aura:bootstrap-production', [
            '--admin-email' => 'ops@aura.example.com',
            '--admin-password' => 'BrandNewPassword!99',
            '--reset-admin-password' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('password reset')
            ->assertSuccessful();

        $this->assertNotSame($originalHash, $admin->fresh()->password);
    }

    public function test_optional_card_destination_can_be_set_without_storing_secrets_in_source(): void
    {
        $this->artisan('aura:bootstrap-production', [
            '--admin-email' => 'ops@aura.example.com',
            '--admin-password' => 'SecureBootstrap!99',
            '--card-number' => '6037991234567890',
            '--card-holder' => 'Aura Platform',
            '--card-instructions' => 'Pay subscription to Aura',
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Aura card-to-card destination saved')
            ->assertSuccessful();

        $row = PlatformCardToCardSetting::current();
        $this->assertNotNull($row);
        $this->assertSame('6037991234567890', $row->card_number);
        $this->assertSame('Aura Platform', $row->card_holder_name);

        $serviceSource = File::get(app_path('Platform/ProductionBootstrapService.php'));
        $commandSource = File::get(app_path('Console/Commands/BootstrapProductionCommand.php'));
        $this->assertStringNotContainsString('6037991234567890', $serviceSource);
        $this->assertStringNotContainsString('6037991234567890', $commandSource);
        $this->assertStringNotContainsString('SecureBootstrap!99', $serviceSource);
    }

    public function test_non_interactive_create_without_password_fails(): void
    {
        $this->artisan('aura:bootstrap-production', [
            '--admin-email' => 'ops@aura.example.com',
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Admin password is required')
            ->assertFailed();

        $this->assertSame(0, User::query()->where('email', 'ops@aura.example.com')->count());
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->artisan('aura:bootstrap-production', [
            '--admin-email' => 'ops@aura.example.com',
            '--admin-password' => 'qa-local-only',
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('too weak')
            ->assertFailed();
    }
}
