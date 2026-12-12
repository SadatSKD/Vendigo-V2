<?php

namespace Database\Factories;

use App\Models\MachineSlot;
use App\Models\RestockTask;
use App\Models\RestockTaskItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RestockTaskItem> */
class RestockTaskItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restock_task_id' => RestockTask::factory(),
            // The slot must belong to the task's machine.
            'machine_slot_id' => fn (array $a) => MachineSlot::factory()->create([
                'machine_id' => RestockTask::find($a['restock_task_id'])->machine_id,
            ])->id,
            'product_id' => fn (array $a) => MachineSlot::find($a['machine_slot_id'])->product_id,
            'suggested_qty' => fn (array $a) => max(1, MachineSlot::find($a['machine_slot_id'])->capacity - MachineSlot::find($a['machine_slot_id'])->current_qty),
        ];
    }
}
