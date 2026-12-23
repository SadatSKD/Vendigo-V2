<?php

namespace App\Modules\Machines\Actions;

use App\Enums\AllocationStatus;
use App\Enums\MachineLifecycle;
use App\Events\MachineUpdated;
use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineAllocation;
use App\Modules\Machines\Support\MachineCodeGenerator;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M1-1 Machine inventory, location and allocation · owner: Member 1 · Eeshan.
 *
 * Every change to a machine's inventory record goes through here so each one is audited and
 * broadcast the same way: lifecycle change -> MachineStatusService::refresh() -> MachineUpdated
 * (map pins and every open page refresh live) -> AuditLogger.
 */
class MachineInventory
{
    public function __construct(
        private MachineCodeGenerator $codes,
        private MachineStatusService $status,
        private AuditLogger $audit,
        private NotificationService $notifications,
        private SettingsService $settings,
    ) {}

    /** @return array{0: Machine, 1: string} the machine and its API token (plain text, shown once) */
    public function create(array $data): array
    {
        $machine = $this->insertWithFreshCode($data + ['lifecycle' => MachineLifecycle::Available]);
        $token = $machine->issueApiToken();

        $this->audit->log('machine.created', $machine, ['after' => $this->snapshot($machine)]);
        $this->broadcast($machine);

        return [$machine, $token];
    }

    public function update(Machine $machine, array $data): Machine
    {
        $before = $this->snapshot($machine);
        $machine->fill($data);

        if (! $machine->isDirty()) {
            return $machine;
        }

        $machine->save();
        $after = $this->snapshot($machine);
        $changed = array_keys(array_diff_assoc(array_map('strval', $after), array_map('strval', $before)));

        $this->audit->log('machine.updated', $machine, [
            'before' => array_intersect_key($before, array_flip($changed)),
            'after' => array_intersect_key($after, array_flip($changed)),
        ]);
        $this->broadcast($machine);

        return $machine;
    }

    /** Take a machine out of service for good. Only pool or suspended machines; an active one must stop first. */
    public function retire(Machine $machine): Machine
    {
        if (! in_array($machine->lifecycle, [MachineLifecycle::Available, MachineLifecycle::Suspended], true)) {
            throw ValidationException::withMessages(['machine' => "{$machine->code} is {$machine->lifecycle->label()}. Only machines in the pool or suspended can be retired."]);
        }

        $company = $machine->distributor_id;

        DB::transaction(function () use ($machine) {
            $this->endOpenAllocations($machine, AllocationStatus::Ended);
            $machine->forceFill(['lifecycle' => MachineLifecycle::Retired, 'distributor_id' => null, 'assigned_operator_id' => null])->save();
        });

        $this->audit->log('machine.retired', $machine, ['previous_company_id' => $company]);
        $this->broadcast($machine);

        return $machine;
    }

    /** Undo a retirement: the machine goes back to Vendigo's pool. */
    public function returnToPool(Machine $machine): Machine
    {
        if ($machine->lifecycle !== MachineLifecycle::Retired) {
            throw ValidationException::withMessages(['machine' => "{$machine->code} is not retired."]);
        }

        $machine->forceFill(['lifecycle' => MachineLifecycle::Available])->save();

        $this->audit->log('machine.returned_to_pool', $machine);
        $this->broadcast($machine);

        return $machine;
    }

    /**
     * Admin allocates a pool machine to a company outside the application flow (M1-1).
     * Normal: allocation pending payment, machine `reserved` (BR-4, it does not sell yet).
     * Fee waived (demo shortcut): allocation active for the authority period, machine `active` at once.
     */
    public function allocate(Machine $machine, Distributor $company, bool $feeWaived): MachineAllocation
    {
        if (! $company->isApproved()) {
            throw ValidationException::withMessages(['distributor_id' => 'Only approved companies can be given a machine.']);
        }

        $allocation = DB::transaction(function () use ($machine, $company, $feeWaived) {
            $locked = Machine::withoutTenancy()->whereKey($machine->id)->lockForUpdate()->firstOrFail();

            if ($locked->lifecycle !== MachineLifecycle::Available || $locked->distributor_id !== null) {
                throw ValidationException::withMessages(['distributor_id' => "{$machine->code} is no longer in the pool."]);
            }

            $allocation = MachineAllocation::create([
                'machine_id' => $machine->id,
                'distributor_id' => $company->id,
                'status' => $feeWaived ? AllocationStatus::Active : AllocationStatus::PendingPayment,
                'fee_waived' => $feeWaived,
                'starts_at' => $feeWaived ? now() : null,
                'valid_until' => $feeWaived ? $this->authorityEnd($company) : null,
            ]);

            $machine->forceFill([
                'distributor_id' => $company->id,
                'lifecycle' => $feeWaived ? MachineLifecycle::Active : MachineLifecycle::Reserved,
            ])->save();

            return $allocation;
        });

        $this->audit->log('machine.allocated', $machine, [
            'company_id' => $company->id, 'company' => $company->company_name,
            'allocation_id' => $allocation->id, 'fee_waived' => $feeWaived,
        ]);
        $this->broadcast($machine);

        if ($owner = $company->owner) {
            $this->notifications->send($owner, 'machine.allocated', [
                'title' => "{$machine->code} was allocated to you",
                'body' => $feeWaived
                    ? "{$machine->name} is yours to run until {$allocation->valid_until->format('d M Y')}."
                    : "{$machine->name} is reserved for you. It starts selling once the fee is paid.",
                'url' => route('company.machines.index'),
                'machine_id' => $machine->id,
            ], email: true);
        }

        return $allocation;
    }

    /** Cancel a manual allocation that was never paid: the machine goes back to the pool. */
    public function release(Machine $machine): Machine
    {
        $allocation = $machine->currentAllocation;

        if ($machine->lifecycle !== MachineLifecycle::Reserved || ! $allocation
            || $allocation->status !== AllocationStatus::PendingPayment || $allocation->application_id !== null) {
            throw ValidationException::withMessages(['machine' => 'Only a reserved machine with an unpaid manual allocation can be released. Application allocations are handled on the Approvals page.']);
        }

        $company = $machine->distributor_id;

        DB::transaction(function () use ($machine, $allocation) {
            $allocation->forceFill(['status' => AllocationStatus::Ended])->save();
            $machine->forceFill(['lifecycle' => MachineLifecycle::Available, 'distributor_id' => null, 'assigned_operator_id' => null])->save();
        });

        $this->audit->log('machine.allocation_released', $machine, ['company_id' => $company, 'allocation_id' => $allocation->id]);
        $this->broadcast($machine);

        return $machine;
    }

    /** New API token; the old one stops working immediately. Plain text is returned once and never stored. */
    public function regenerateToken(Machine $machine): string
    {
        $token = $machine->issueApiToken();
        $this->audit->log('machine.token_regenerated', $machine);

        return $token;
    }

    // ---- internals ---------------------------------------------------

    /** Retry on the rare race where two admins save at the same moment and get the same code. */
    private function insertWithFreshCode(array $data): Machine
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return Machine::create($data + ['code' => $this->codes->next()]);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }

    private function endOpenAllocations(Machine $machine, AllocationStatus $to): void
    {
        MachineAllocation::withoutTenancy()->where('machine_id', $machine->id)
            ->whereIn('status', [AllocationStatus::PendingPayment->value, AllocationStatus::Active->value, AllocationStatus::Suspended->value])
            ->update(['status' => $to->value]);
    }

    /** Lifecycle may have changed: let the status service recompute, then tell every map and open page. */
    private function broadcast(Machine $machine): void
    {
        $machine->refresh();
        $previous = $machine->operational_status;
        $current = $this->status->refresh($machine);

        // refresh() only broadcasts when the status itself changed; inventory edits (location, lifecycle)
        // must reach the maps and lists too.
        if ($current === $previous) {
            MachineUpdated::dispatch($machine, $previous, $current);
        }
    }

    private function authorityEnd(Distributor $company): Carbon
    {
        $days = $this->settings->get('authority_period_days', $company->id);

        // An admin-set number of days wins; otherwise the standard calendar months (12).
        return $days !== null
            ? now()->addDays(max(1, (int) $days))
            : now()->addMonths((int) $this->settings->get('authority_months', $company->id, 12));
    }

    private function snapshot(Machine $machine): array
    {
        return collect($machine->only(['name', 'model', 'address', 'lat', 'lng', 'contact_name', 'contact_phone']))
            ->map(fn ($v) => $v === null ? '' : (is_float($v) ? round($v, 7) : $v))
            ->all();
    }
}
