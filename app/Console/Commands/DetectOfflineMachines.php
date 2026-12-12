<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * M2-2 Machine status monitoring · owner: Member 2 · Mehbub. Runs every minute.
 * Skeleton stub: it is already on the schedule (routes/console.php) and only logs that it is not built yet.
 * Replace handle() with the real work. Keep the signature and the schedule entry unless you agree a change.
 */
class DetectOfflineMachines extends Command
{
    protected $signature = 'machines:detect-offline';

    protected $description = 'Mark machines offline when they stop reporting, and notify once';

    public function handle(): int
    {
        Log::info('machines:detect-offline: not implemented yet');
        $this->comment('machines:detect-offline is not built yet (owner in the class comment).');

        return self::SUCCESS;
    }
}
