<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Machine;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Private details behind a map pin: stock per slot and sales totals.
 * Admins see every machine; a company (owner or operator) sees only its own; everyone else gets 403
 * and the map falls back to the public card.
 */
class MapMachineController extends Controller
{
    public function show(string $code): JsonResponse
    {
        $machine = Machine::withoutTenancy()->where('code', $code)->firstOrFail();
        $user = request()->user();

        abort_unless(
            $user->role === Role::Admin || ($machine->replenisher_id && $user->companyId() === $machine->replenisher_id),
            403,
        );

        $slots = $machine->slots()->with('product:id,name')->orderBy('slot_code')->get();
        $threshold = app(SettingsService::class);

        $sales = fn (int $days) => DB::table('sales')->where('machine_id', $machine->id)
            ->where('sold_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->selectRaw('coalesce(sum(quantity),0) as units, coalesce(sum(total),0) as revenue')->first();

        return response()->json(['data' => [
            'code' => $machine->code,
            'last_reported_at' => $machine->last_reported_at?->diffForHumans(),
            'slots' => $slots->map(fn ($s) => [
                'slot' => $s->slot_code,
                'product' => $s->product?->name,
                'qty' => $s->current_qty,
                'capacity' => $s->capacity,
                'low' => $s->current_qty <= $threshold->lowStockThreshold($s, $machine),
            ])->values(),
            'sales' => [
                'today' => $this->shape($sales(1)),
                'week' => $this->shape($sales(7)),
                'month' => $this->shape($sales(30)),
            ],
        ]]);
    }

    private function shape(object $row): array
    {
        return ['units' => (int) $row->units, 'revenue' => (float) $row->revenue];
    }
}
