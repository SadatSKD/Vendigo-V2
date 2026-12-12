<?php

namespace Database\Factories;

use App\Models\MachineSlot;
use App\Models\Replenishment;
use App\Models\ReplenishmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReplenishmentItem> */
class ReplenishmentItemFactory extends Factory
{
    public function definition(): array
    {
        $before = fake()->numberBetween(0, 3);
        $added = fake()->numberBetween(4, 8);

        return [
            'replenishment_id' => Replenishment::factory(),
            'machine_slot_id' => fn (array $a) => MachineSlot::factory()->create([
                'machine_id' => Replenishment::find($a['replenishment_id'])->machine_id,
            ])->id,
            'product_id' => fn (array $a) => MachineSlot::find($a['machine_slot_id'])->product_id,
            'qty_before' => $before,
            'qty_added' => $added,
            'qty_after' => $before + $added,
        ];
    }
}
