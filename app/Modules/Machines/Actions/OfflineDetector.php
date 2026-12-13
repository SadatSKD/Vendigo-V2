<?php

namespace App\Modules\Machines\Actions;

use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Machine;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use Illuminate\Support\Collection;

/**
 * Offline detection (assignment Module 2 · Member 1 · Eeshan; repo feature M2-2 offline part).
 *
 * A selling (`active`) machine that has not reported for more than N hours is marked Offline.
 * N = the "Offline after" setting: company setting -> platform setting -> config default (SettingsService).
 *
 * - The status itself is written only by MachineStatusService::refresh() (team rule), which also broadcasts
 *   MachineUpdated (map pins and open pages update live) and notifies the company owner.
 * - Here we add the operators: the one assigned to the machine, or every active operator of the company.
 * - Once per outage: a machine already Offline is skipped, so nobody is notified again every minute.
 * - Recovery: an Offline machine whose last report is fresh again (sale, heartbeat, stock report) is put back.
 *
 * Run every minute by `machines:detect-offline` (routes/console.php); admins can also run it from the Machines page.
 */
class OfflineDetector
{
    public function __construct(
        private MachineStatusService $status,
        private SettingsService $settings,
        private NotificationService $notifications,
        private AuditLogger $audit,
    ) {}

    /** @return array{offline: Collection<int, Machine>, recovered: Collection<int, Machine>} */
    public function run(): array
    {
        $offline = collect();
        $recovered = collect();

        $machines = Machine::withoutTenancy()
            ->with('replenisher:id,company_name,owner_user_id')
            ->where('lifecycle', MachineLifecycle::Active->value)
            ->whereNotNull('last_reported_at') // never reported = just activated, not offline yet
            ->get();

        foreach ($machines as $machine) {
            $hours = $this->settings->offlineAfterHours($machine);
            $silent = $machine->last_reported_at->lt(now()->subHours($hours));
            $wasOffline = $machine->operational_status === OperationalStatus::Offline;

            if ($silent && ! $wasOffline) {
                if ($this->status->refresh($machine) === OperationalStatus::Offline) {
                    $this->notifyOperators($machine, $hours);
                    $this->audit->log('machine.offline', $machine, [
                        'last_reported_at' => $machine->last_reported_at->toIso8601String(),
                        'offline_after_hours' => $hours,
                    ]);
                    $offline->push($machine);
                }
            } elseif (! $silent && $wasOffline) {
                if ($this->status->refresh($machine) !== OperationalStatus::Offline) {
                    $this->audit->log('machine.back_online', $machine, ['status' => $machine->operational_status?->value]);
                    $recovered->push($machine);
                }
            }
        }

        return ['offline' => $offline, 'recovered' => $recovered];
    }

    /** The company owner is already told by MachineStatusService; operators are told here. */
    private function notifyOperators(Machine $machine, int $hours): void
    {
        if (! $machine->replenisher_id) {
            return;
        }

        $operators = $machine->assigned_operator_id
            ? User::whereKey($machine->assigned_operator_id)->where('status', UserStatus::Active->value)->get()
            : User::where('replenisher_id', $machine->replenisher_id)->where('role', Role::Operator->value)->where('status', UserStatus::Active->value)->get();

        $this->notifications->send($operators, 'machine.offline', [
            'title' => "{$machine->code} went offline",
            'body' => "{$machine->name} has not reported for more than {$hours} hour(s). Last report {$machine->last_reported_at->diffForHumans()}.",
            'url' => route('operator.dashboard'),
            'machine_id' => $machine->id,
        ]);
    }
}
