<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The private numbers behind a machine: stock per slot and sales totals.
 * Only admins and the company that runs the machine may see them (canView). Everyone else gets the public details.
 */
class MachineSummary
{
    public function __construct(private SettingsService $settings) {}

    public function canView(?User $user, Machine $machine): bool
    {
        return $user !== null
            && ($user->role === Role::Admin || ($machine->replenisher_id && $user->companyId() === $machine->replenisher_id));
    }

    /** @return array{slots: list<array>, sales: array<string, array{units: int, revenue: float}>} */
    public function for(Machine $machine): array
    {
        $slots = $machine->slots()->with('product:id,name')->orderBy('slot_code')->get();

        $sales = fn (int $days) => DB::table('sales')->where('machine_id', $machine->id)
            ->where('sold_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->selectRaw('coalesce(sum(quantity),0) as units, coalesce(sum(total),0) as revenue')->first();

        $shape = fn (object $r) => ['units' => (int) $r->units, 'revenue' => (float) $r->revenue];

        return [
            'slots' => $slots->map(fn ($s) => [
                'slot' => $s->slot_code,
                'product' => $s->product?->name,
                'qty' => $s->current_qty,
                'capacity' => $s->capacity,
                'threshold' => $this->settings->lowStockThreshold($s, $machine),
            ])->all(),
            'sales' => ['today' => $shape($sales(1)), 'week' => $shape($sales(7)), 'month' => $shape($sales(30))],
        ];
    }
}
