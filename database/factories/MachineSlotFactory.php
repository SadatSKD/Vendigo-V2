<?php

namespace Database\Factories;

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Distributor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MachineSlot> */
class MachineSlotFactory extends Factory
{
    public function definition(): array
    {
        $capacity = fake()->randomElement([8, 10, 12]);

        return [
            'machine_id' => Machine::factory(),
            'slot_code' => fake()->randomElement(['A', 'B', 'C']).fake()->unique()->numberBetween(1, 99),
            // The product must belong to the same company as the machine.
            'product_id' => fn (array $attrs) => Product::factory()->create([
                'distributor_id' => Machine::find($attrs['machine_id'])->distributor_id ?? Distributor::factory()->create()->id,
            ])->id,
            'capacity' => $capacity,
            'current_qty' => fake()->numberBetween(0, $capacity),
        ];
    }

    public function full(): static
    {
        return $this->state(fn (array $attrs) => ['current_qty' => $attrs['capacity']]);
    }

    public function empty(): static
    {
        return $this->state(fn () => ['current_qty' => 0]);
    }

    public function withQty(int $qty): static
    {
        return $this->state(fn () => ['current_qty' => $qty]);
    }
}
