<?php

namespace App\Services;

use App\Enums\MachineLifecycle;
use App\Enums\NoticeStatus;
use App\Enums\OperationalStatus;
use App\Events\MachineUpdated;
use App\Models\Machine;
use App\Models\RestockNotice;

/**
 * Derives and stores machines.operational_status (REQUIREMENTS section 5). Nobody else writes that column.
 * Priority: offline > out_of_stock > needs_restocking > normal. Only `active` machines have a status.
 *
 * Owner: Member 2 (M2-2). Skeleton ships the simple full version below; keep refresh()'s signature.
 */
class MachineStatusService
{
    public function __construct(private SettingsService $settings, private NotificationService $notifications) {}

    /** Returns the new status, or null for machines that are not `active`. */
    public function refresh(Machine $machine): ?OperationalStatus
    {
        $new = $this->derive($machine);
        $previous = $machine->operational_status;

        if ($new === $previous) {
            return $new;
        }

        // Plain update on purpose: system code, no model events, no tenancy hooks.
        Machine::withoutTenancy()->whereKey($machine->id)->update(['operational_status' => $new?->value]);
        $machine->forceFill(['operational_status' => $new])->syncOriginal();

        MachineUpdated::dispatch($machine, $previous, $new);
        $this->notifyOwner($machine, $new);

        return $new;
    }

    public function derive(Machine $machine): ?OperationalStatus
    {
        if ($machine->lifecycle !== MachineLifecycle::Active) {
            return null;
        }

        if ($this->isOffline($machine)) {
            return OperationalStatus::Offline;
        }

        $slots = $machine->slots()->whereNotNull('product_id')->get();

        if ($slots->isNotEmpty() && $slots->every(fn ($s) => $s->current_qty === 0)) {
            return OperationalStatus::OutOfStock;
        }

        $low = $slots->contains(fn ($s) => $s->current_qty <= $this->settings->lowStockThreshold($s, $machine));
        $openNotice = RestockNotice::withoutTenancy()->where('machine_id', $machine->id)
            ->whereIn('status', [NoticeStatus::Open->value, NoticeStatus::Acknowledged->value])->exists();

        return ($low || $openNotice) ? OperationalStatus::NeedsRestocking : OperationalStatus::Normal;
    }

    private function isOffline(Machine $machine): bool
    {
        // A machine that has never reported is not "offline" yet (it was just activated).
        return $machine->last_reported_at !== null
            && $machine->last_reported_at->lt(now()->subHours($this->settings->offlineAfterHours($machine)));
    }

    private function notifyOwner(Machine $machine, ?OperationalStatus $status): void
    {
        if (! in_array($status, [OperationalStatus::Offline, OperationalStatus::OutOfStock, OperationalStatus::NeedsRestocking], true)) {
            return;
        }

        $owner = $machine->replenisher?->owner;

        if ($owner) {
            $this->notifications->send($owner, 'machine.'.$status->value, [
                'title' => "{$machine->code}: {$status->label()}",
                'body' => "{$machine->name} is now {$status->label()}.",
                'machine_id' => $machine->id,
            ]);
        }
    }
}
