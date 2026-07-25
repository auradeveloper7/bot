<?php

namespace App\Console\Commands;

use App\Operations\BackupService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Timestamped DB + private file backup outside public/.
 */
class BackupCommand extends Command
{
    protected $signature = 'aura:backup
                            {--retention-days= : Override BACKUP_RETENTION_DAYS}';

    protected $description = 'Backup database and private storage files (outside public web root)';

    public function handle(BackupService $backups): int
    {
        $retention = $this->option('retention-days');
        $days = is_numeric($retention) ? (int) $retention : null;

        try {
            $result = $backups->run($days);
        } catch (Throwable $e) {
            $this->error('Backup FAILED: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup completed: '.$result['path']);
        foreach ($result['files'] as $file) {
            $this->line(' - '.basename($file));
        }

        return self::SUCCESS;
    }
}
