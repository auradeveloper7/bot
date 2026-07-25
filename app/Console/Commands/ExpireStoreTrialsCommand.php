<?php

namespace App\Console\Commands;

use App\Billing\StoreTrialService;
use Illuminate\Console\Command;

/**
 * Periodically expire active store trials past ends_at via StoreTrialService.
 */
class ExpireStoreTrialsCommand extends Command
{
    protected $signature = 'trials:expire';

    protected $description = 'Expire active store trials whose ends_at has passed';

    public function handle(StoreTrialService $trials): int
    {
        $count = $trials->syncAllExpired();
        $this->info("Expired {$count} store trial(s).");

        return self::SUCCESS;
    }
}
