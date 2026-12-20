<?php

namespace App\Console\Commands;

use App\Modules\Machines\Actions\OfflineDetector;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Offline detection · built by Member 1 · Eeshan (assignment Module 2; repo plan listed it under M2-2 · Mehbub).
 * Runs every minute (routes/console.php). The work is in App\Modules\Machines\Actions\OfflineDetector.
 *
 *   php artisan machines:detect-offline
 *   php artisan machines:detect-offline --now="2026-12-15 10:00"   time travel for demos and tests
 */
class DetectOfflineMachines extends Command
{
    protected $signature = 'machines:detect-offline {--now= : Pretend the current time is this (demo / testing)}';

    protected $description = 'Mark machines offline when they stop reporting, and notify once';

    public function handle(OfflineDetector $detector): int
    {
        if ($now = $this->option('now')) {
            Carbon::setTestNow(Carbon::parse($now));
        }

        try {
            ['offline' => $offline, 'recovered' => $recovered] = $detector->run();
        } finally {
            if ($now) {
                Carbon::setTestNow();
            }
        }

        $this->info("{$offline->count()} machine(s) went offline, {$recovered->count()} came back online.");
        $offline->each(fn ($m) => $this->line("  offline  {$m->code}  last report {$m->last_reported_at->diffForHumans()}"));
        $recovered->each(fn ($m) => $this->line("  online   {$m->code}"));

        return self::SUCCESS;
    }
}
