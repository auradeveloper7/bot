<?php

namespace App\Console\Commands;

use App\Operations\ProductionReadinessChecker;
use Illuminate\Console\Command;

/**
 * Validates production configuration (and optionally live DB/Redis probes).
 */
class ProductionCheckCommand extends Command
{
    protected $signature = 'aura:production-check
                            {--dry-run : Validate config only; skip live DB/Redis probes}
                            {--allow-non-production : Allow checks when APP_ENV is not production}
                            {--strict : Treat warnings as failures}';

    protected $description = 'Validate Aura production readiness (env, HTTPS, storage, DB/Redis)';

    public function handle(ProductionReadinessChecker $checker): int
    {
        $result = $checker->check(
            dryRun: (bool) $this->option('dry-run'),
            requireProductionEnv: ! (bool) $this->option('allow-non-production'),
        );

        foreach ($result['checks'] as $check) {
            $line = sprintf('[%s] %s — %s', strtoupper($check['status']), $check['name'], $check['message']);
            match ($check['status']) {
                'ok' => $this->info($line),
                'warn', 'skipped' => $this->comment($line),
                default => $this->error($line),
            };
        }

        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        foreach ($result['failures'] as $failure) {
            $this->error($failure);
        }

        $failed = ! $result['ok'] || ((bool) $this->option('strict') && $result['warnings'] !== []);

        if ($failed) {
            $this->newLine();
            $this->error('Production check FAILED.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Production check PASSED.');

        return self::SUCCESS;
    }
}
