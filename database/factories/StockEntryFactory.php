<?php

namespace Database\Factories;

use App\Enums\StockSource;
use App\Models\MachineSlot;
use App\Models\StockEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockEntry> */
class StockEntryFactory extends Factory
{
    public function definition(): array
    {
        $before = fake()->numberBetween(0, 10);

        return [
            'machine_slot_id' => MachineSlot::factory(),
            'machine_id' => fn (array $attrs) => MachineSlot::find($attrs['machine_slot_id'])->machine_id,
            'qty_before' => $before,
            'qty_after' => max(0, $before - fake()->numberBetween(0, 3)),
            'source' => StockSource::Sale,
            'recorded_at' => now()->subMinutes(fake()->numberBetween(1, 600)),
        ];
    }
}
