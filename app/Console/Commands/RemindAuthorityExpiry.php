<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * M2-4 Machine authority and renewals · owner: Member 2 · Mehbub. Runs daily at 08:00.
 * Skeleton stub: it is already on the schedule (routes/console.php) and only logs that it is not built yet.
 * Replace handle() with the real work. Keep the signature and the schedule entry unless you agree a change.
 */
class RemindAuthorityExpiry extends Command
{
    protected $signature = 'authority:remind';

    protected $description = 'Send 30, 7 and 1 day reminders before an allocation expires';

    public function handle(): int
    {
        Log::info('authority:remind: not implemented yet');
        $this->comment('authority:remind is not built yet (owner in the class comment).');

        return self::SUCCESS;
    }
}
