<?php

namespace Tests\Feature\Billing;

use App\Billing\StoreTrialService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\TrialStatus;
use App\Models\StoreEntitlement;
use App\Models\User;
use App\Rules\RuleBindingService;
use App\Tenancy\StoreProvisioningService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireStoreTrialsCommandTest extends TestCase
{
    use RefreshDatabase;

    private StoreProvisioningService $stores;

    private StoreTrialService $trials;

    private RuleBindingService $bindings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
        $this->seed(DemoFeatureSeeder::class);
        $this->stores = app(StoreProvisioningService::class);
        $this->trials = app(StoreTrialService::class);
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_command_expires_due_trial_and_linked_entitlements(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $store = $this->stores->createForOwner($owner, 'Expire Cmd');
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('trial.duration_days', 1);

        $trial = $this->trials->start($owner);
        $this->assertSame(TrialStatus::Active, $trial->status);

        $trial->ends_at = now()->subMinute();
        $trial->save();

        $this->artisan('trials:expire')
            ->expectsOutputToContain('Expired 1')
            ->assertSuccessful();

        $this->assertSame(TrialStatus::Expired, $trial->fresh()->status);

        $ent = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', 'order_notes')
            ->firstOrFail();
        $this->assertSame(EntitlementType::Trial, $ent->type);
        $this->assertSame(EntitlementStatus::Expired, $ent->status);
        $this->assertSame((int) $trial->id, (int) ($ent->meta['trial_id'] ?? 0));
    }

    public function test_command_is_idempotent_on_second_run(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $this->stores->createForOwner($owner, 'Expire Idempotent');
        $this->bindings->bindPlatform('trial.capability_pack', ['order_notes']);
        $this->bindings->bindPlatform('trial.duration_days', 1);

        $trial = $this->trials->start($owner);
        $trial->ends_at = now()->subMinute();
        $trial->save();

        $this->artisan('trials:expire')
            ->expectsOutputToContain('Expired 1')
            ->assertSuccessful();

        $this->artisan('trials:expire')
            ->expectsOutputToContain('Expired 0')
            ->assertSuccessful();

        $this->assertSame(TrialStatus::Expired, $trial->fresh()->status);
        $this->assertSame(
            1,
            StoreEntitlement::query()
                ->where('meta->trial_id', $trial->id)
                ->where('status', EntitlementStatus::Expired)
                ->count(),
        );
    }

    public function test_trials_expire_is_scheduled(): void
    {
        $events = collect(app()->make(Schedule::class)->events());
        $match = $events->first(
            fn ($event) => str_contains($event->command ?? '', 'trials:expire')
                || str_contains($event->description ?? '', 'trials:expire'),
        );

        $this->assertNotNull($match, 'trials:expire must be registered on the scheduler');
    }
}
