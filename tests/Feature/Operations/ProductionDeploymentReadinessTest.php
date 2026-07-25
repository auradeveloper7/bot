<?php

namespace Tests\Feature\Operations;

use App\Operations\BackupService;
use App\Operations\ProductionReadinessChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class ProductionDeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_checker_rejects_non_https_app_url(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'http://example.com',
            'app.key' => 'base64:'.str_repeat('A', 32),
            'queue.default' => 'redis',
            'session.driver' => 'redis',
            'cache.default' => 'redis',
        ]);

        $result = app(ProductionReadinessChecker::class)->check(dryRun: true, requireProductionEnv: true);

        $this->assertFalse($result['ok']);
        $this->assertTrue(collect($result['failures'])->contains(
            fn (string $f): bool => str_contains($f, 'HTTPS'),
        ));
    }

    public function test_checker_rejects_app_debug_true_in_production(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => true,
            'app.url' => 'https://shop.example.com',
            'app.key' => 'base64:'.str_repeat('B', 32),
            'queue.default' => 'redis',
            'session.driver' => 'redis',
            'cache.default' => 'redis',
        ]);

        $result = app(ProductionReadinessChecker::class)->check(dryRun: true, requireProductionEnv: true);

        $this->assertFalse($result['ok']);
        $this->assertTrue(collect($result['failures'])->contains(
            fn (string $f): bool => str_contains($f, 'APP_DEBUG'),
        ));
    }

    public function test_checker_reports_redis_failure_when_required(): void
    {
        config([
            'app.env' => 'testing',
            'app.debug' => false,
            'app.url' => 'https://shop.example.com',
            'app.key' => 'base64:'.str_repeat('C', 32),
            'queue.default' => 'redis',
            'session.driver' => 'redis',
            'cache.default' => 'redis',
            'database.redis.default.host' => '127.0.0.1',
            'database.redis.default.port' => 6399,
            'database.redis.default.password' => 'super-secret-redis-password',
        ]);

        Redis::shouldReceive('connection')->andThrow(new \RuntimeException('connection refused'));

        $result = app(ProductionReadinessChecker::class)->check(dryRun: false, requireProductionEnv: false);

        $this->assertFalse($result['ok']);
        $this->assertTrue(collect($result['failures'])->contains(
            fn (string $f): bool => str_contains(strtolower($f), 'redis'),
        ));
        $this->assertFalse(collect($result['failures'])->contains(
            fn (string $f): bool => str_contains($f, 'super-secret-redis-password'),
        ));
    }

    public function test_production_check_command_dry_run_passes_with_allow_non_production(): void
    {
        config([
            'app.debug' => false,
            'app.url' => 'https://shop.example.com',
            'app.key' => config('app.key') ?: 'base64:'.str_repeat('D', 32),
        ]);

        $this->artisan('aura:production-check', [
            '--dry-run' => true,
            '--allow-non-production' => true,
        ])
            ->expectsOutputToContain('PASSED')
            ->assertSuccessful();
    }

    public function test_deploy_dry_run_does_not_fail_and_prints_steps(): void
    {
        config([
            'app.debug' => false,
            'app.url' => 'https://shop.example.com',
            'app.key' => config('app.key') ?: 'base64:'.str_repeat('E', 32),
        ]);

        $this->artisan('aura:deploy', [
            '--dry-run' => true,
            '--allow-non-production' => true,
            '--skip-check' => true,
        ])
            ->expectsOutputToContain('DRY-RUN')
            ->expectsOutputToContain('migrate --force')
            ->assertSuccessful();
    }

    public function test_health_endpoint_includes_checks_without_secrets(): void
    {
        config([
            'database.redis.default.password' => 'redis-health-secret',
        ]);

        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'service',
                'checks' => ['app', 'database', 'redis'],
            ])
            ->assertJsonPath('service', 'aura')
            ->assertJsonPath('checks.app', 'ok')
            ->assertJsonPath('checks.database', 'ok');

        $body = $response->getContent();
        $this->assertIsString($body);
        $this->assertStringNotContainsString('redis-health-secret', $body);
        $this->assertStringNotContainsString('DB_PASSWORD', $body);
        $this->assertStringNotContainsString('"password"', $body);
        $this->assertStringNotContainsString((string) config('app.key'), $body);
    }

    public function test_backup_writes_outside_public_and_includes_private_files(): void
    {
        $private = storage_path('app/private');
        if (! is_dir($private)) {
            mkdir($private, 0775, true);
        }
        $marker = $private.DIRECTORY_SEPARATOR.'receipt-marker.txt';
        File::put($marker, 'private-receipt');

        $backupRoot = storage_path('framework/testing-backups-'.uniqid());
        $previous = env('BACKUP_PATH');
        putenv('BACKUP_PATH='.$backupRoot);
        $_ENV['BACKUP_PATH'] = $backupRoot;

        try {
            $checker = app(ProductionReadinessChecker::class);
            $result = app(BackupService::class)->run(retentionDays: 7);

            $this->assertDirectoryExists($result['path']);
            $this->assertFalse($checker->isInsidePublicPath($result['path']));
            $this->assertStringStartsNotWith(
                str_replace('\\', '/', public_path()),
                str_replace('\\', '/', $result['path']),
            );
            $this->assertFileExists($result['path'].DIRECTORY_SEPARATOR.'private_files.zip');
            $this->assertFileExists($result['path'].DIRECTORY_SEPARATOR.'database.txt');
        } finally {
            if ($previous === null) {
                putenv('BACKUP_PATH');
                unset($_ENV['BACKUP_PATH']);
            } else {
                putenv('BACKUP_PATH='.$previous);
                $_ENV['BACKUP_PATH'] = $previous;
            }
            File::deleteDirectory($backupRoot);
            @unlink($marker);
        }
    }

    public function test_backup_command_fails_when_path_is_public(): void
    {
        $publicBackup = public_path('illegal-backups-'.uniqid());
        mkdir($publicBackup, 0775, true);

        $previous = env('BACKUP_PATH');
        putenv('BACKUP_PATH='.$publicBackup);
        $_ENV['BACKUP_PATH'] = $publicBackup;

        try {
            $this->artisan('aura:backup')
                ->expectsOutputToContain('Backup FAILED')
                ->assertFailed();
        } finally {
            if ($previous === null) {
                putenv('BACKUP_PATH');
                unset($_ENV['BACKUP_PATH']);
            } else {
                putenv('BACKUP_PATH='.$previous);
                $_ENV['BACKUP_PATH'] = $previous;
            }
            File::deleteDirectory($publicBackup);
        }
    }

    public function test_aura_backup_is_scheduled(): void
    {
        $events = collect(app()->make(\Illuminate\Console\Scheduling\Schedule::class)->events());
        $match = $events->first(
            fn ($event) => str_contains($event->command ?? '', 'aura:backup')
                || str_contains($event->description ?? '', 'aura:backup'),
        );

        $this->assertNotNull($match, 'aura:backup must be registered on the scheduler');
    }
}
