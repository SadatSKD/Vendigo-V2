<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * What to load into a machine on the next visit.
 * Default: slots at/below threshold; if none are low, every slot that is not full. Suggested = capacity - current.
 * Owner: Member 3 (M3-2). Keep the shape of the returned rows.
 */
class RestockSuggester
{
    public function __construct(private SettingsService $settings) {}

    /** @return Collection<int, array{slot: MachineSlot, product: ?Product, current: int, capacity: int, suggested: int}> */
    public function forMachine(Machine $machine, bool $all = false): Collection
    {
        $slots = $machine->slots()->with('product')->whereNotNull('product_id')->get();

        // $all: a manual notice lists every slot that is not full and lets the operator decide what to load first.
        $low = $all ? collect() : $slots->filter(fn ($s) => $s->current_qty <= $this->settings->lowStockThreshold($s, $machine));

        return ($low->isNotEmpty() ? $low : $slots->filter(fn ($s) => $s->current_qty < $s->capacity))
            ->map(fn ($s) => [
                'slot' => $s,
                'product' => $s->product,
                'current' => $s->current_qty,
                'capacity' => $s->capacity,
                'suggested' => max(0, $s->capacity - $s->current_qty),
            ])
            ->filter(fn ($row) => $row['suggested'] > 0)
            ->values();
    }
}
