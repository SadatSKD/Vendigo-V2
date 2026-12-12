<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * M3-2 Restock tasks · owner: Member 3 · Sadat. Runs every 15 minutes.
 * Skeleton stub: it is already on the schedule (routes/console.php) and only logs that it is not built yet.
 * Replace handle() with the real work. Keep the signature and the schedule entry unless you agree a change.
 */
class AutoGenerateRestock extends Command
{
    protected $signature = 'restock:auto-generate';

    protected $description = 'Create restock notices and tasks for machines that newly need restocking';

    public function handle(): int
    {
        Log::info('restock:auto-generate: not implemented yet');
        $this->comment('restock:auto-generate is not built yet (owner in the class comment).');

        return self::SUCCESS;
    }
}
