<?php

namespace Database\Factories;

use App\Enums\SaleSource;
use App\Models\MachineSlot;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sale> */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'machine_slot_id' => MachineSlot::factory(),
            'machine_id' => fn (array $a) => MachineSlot::find($a['machine_slot_id'])->machine_id,
            'product_id' => fn (array $a) => MachineSlot::find($a['machine_slot_id'])->product_id,
            'distributor_id' => fn (array $a) => MachineSlot::with('machine')->find($a['machine_slot_id'])->machine->distributor_id,
            'quantity' => 1,
            'unit_price' => fn (array $a) => MachineSlot::with('product')->find($a['machine_slot_id'])->product?->unit_price ?? 30,
            'total' => fn (array $a) => $a['quantity'] * $a['unit_price'],
            'source' => SaleSource::Simulator,
            'sold_at' => now()->subMinutes(fake()->numberBetween(1, 60 * 24 * 30)),
        ];
    }

    public function manual(): static
    {
        return $this->state(fn () => ['source' => SaleSource::Manual]);
    }
}
