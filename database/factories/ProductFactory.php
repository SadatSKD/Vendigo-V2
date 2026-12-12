<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Replenisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        [$name, $category, $price] = fake()->randomElement([
            ['Mango Juice 250ml', 'Beverage', 25],
            ['Drinking Water 500ml', 'Beverage', 15],
            ['Potato Crackers', 'Snack', 20],
            ['Chocolate Bar', 'Confectionery', 40],
            ['Cream Biscuit', 'Snack', 30],
            ['Energy Drink 250ml', 'Beverage', 60],
            ['Instant Noodles Cup', 'Food', 45],
            ['Lemon Soda 250ml', 'Beverage', 30],
        ]);

        return [
            'replenisher_id' => Replenisher::factory(),
            'name' => $name,
            'brand' => fake()->company(),
            'category' => $category,
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'unit_price' => $price,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
