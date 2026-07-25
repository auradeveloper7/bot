<?php

namespace App\Console\Commands;

use App\Operations\ProductionReadinessChecker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Repeatable production deploy steps: check → storage → migrate --force → caches.
 * Does not bootstrap platform data (use aura:bootstrap-production) or touch external Telegram APIs.
 */
class DeployCommand extends Command
{
    protected $signature = 'aura:deploy
                            {--dry-run : Print planned steps without mutating the system}
                            {--skip-check : Skip production readiness check}
                            {--skip-migrate : Skip php artisan migrate --force}
                            {--allow-non-production : Allow deploy helpers outside production}';

    protected $description = 'Run Aura production deploy steps (check, migrate --force, config/route/view cache)';

    public function handle(ProductionReadinessChecker $checker): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $allowNonProduction = (bool) $this->option('allow-non-production');

        if (! $this->option('skip-check')) {
            $this->info('Step: production check');
            if ($dryRun) {
                $this->comment('DRY-RUN: would run aura:production-check');
            } else {
                $params = [];
                if ($allowNonProduction) {
                    $params['--allow-non-production'] = true;
                }
                $exit = Artisan::call('aura:production-check', $params, $this->output);

                if ($exit !== self::SUCCESS) {
                    $this->error('Deploy aborted: production check failed.');

                    return self::FAILURE;
                }
            }
        } else {
            $this->comment('Step: production check skipped.');
        }

        $this->info('Step: ensure storage directories');
        if ($dryRun) {
            $this->comment('DRY-RUN: would ensure storage/{app,framework,logs,backups} directories');
        } else {
            foreach ($checker->requiredStoragePaths() as $path) {
                if (! is_dir($path)) {
                    mkdir($path, 0775, true);
                }
            }
            $this->line('Storage directories ready.');
        }

        $this->info('Step: storage:link (public logos)');
        if ($dryRun) {
            $this->comment('DRY-RUN: would run php artisan storage:link');
        } else {
            if (! file_exists(public_path('storage'))) {
                Artisan::call('storage:link', [], $this->output);
            } else {
                $this->line('public/storage already linked.');
            }
        }

        if (! $this->option('skip-migrate')) {
            $this->info('Step: migrate --force');
            if ($dryRun) {
                $this->comment('DRY-RUN: would run php artisan migrate --force');
            } else {
                try {
                    $exit = Artisan::call('migrate', ['--force' => true], $this->output);
                    if ($exit !== self::SUCCESS) {
                        $this->error('Deploy aborted: migrate --force failed. Restore from backup before retrying.');

                        return self::FAILURE;
                    }
                } catch (Throwable $e) {
                    report($e);
                    $this->error('Deploy aborted: migrate failed — '.$e->getMessage());

                    return self::FAILURE;
                }
            }
        } else {
            $this->comment('Step: migrate skipped.');
        }

        foreach (['config:cache', 'route:cache', 'view:cache'] as $cacheCommand) {
            $this->info("Step: {$cacheCommand}");
            if ($dryRun) {
                $this->comment("DRY-RUN: would run php artisan {$cacheCommand}");
            } else {
                $exit = Artisan::call($cacheCommand, [], $this->output);
                if ($exit !== self::SUCCESS) {
                    $this->error("Deploy aborted: {$cacheCommand} failed.");

                    return self::FAILURE;
                }
            }
        }

        $this->newLine();
        $this->info($dryRun ? 'DRY-RUN complete — no changes applied.' : 'Deploy steps completed.');
        $this->line('Next (manual / process managers):');
        $this->line('  1) php artisan aura:bootstrap-production …   # Phase A1 baseline data');
        $this->line('  2) queue worker: php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=90');
        $this->line('  3) scheduler:    php artisan schedule:work');
        $this->line('  4) Confirm GET /health then Telegram bot reconnect for webhook sync (HTTPS APP_URL required).');

        return self::SUCCESS;
    }
}
