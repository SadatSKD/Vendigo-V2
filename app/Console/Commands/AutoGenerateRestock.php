<?php

namespace App\Console\Commands;

use App\Modules\Restock\Services\TaskGenerator;
use Illuminate\Console\Command;

class AutoGenerateRestock extends Command
{
    protected $signature = 'restock:auto-generate';

    protected $description = 'Create restock notices and tasks for machines that newly need restocking';

    public function handle(TaskGenerator $generator): int
    {
        $this->info('Created '.$generator->scan().' new restock task(s).');

        return self::SUCCESS;
    }
}
