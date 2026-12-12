<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * M2-4 Machine authority and renewals · owner: Member 2 · Mehbub. Runs daily at 00:05.
 * Skeleton stub: it is already on the schedule (routes/console.php) and only logs that it is not built yet.
 * Replace handle() with the real work. Keep the signature and the schedule entry unless you agree a change.
 */
class CheckAuthorityExpiry extends Command
{
    protected $signature = 'authority:check-expiry';

    protected $description = 'Suspend allocations that expired without a paid renewal';

    public function handle(): int
    {
        Log::info('authority:check-expiry: not implemented yet');
        $this->comment('authority:check-expiry is not built yet (owner in the class comment).');

        return self::SUCCESS;
    }
}
