<?php

namespace Database\Factories;

use App\Enums\ReplenisherStatus;
use App\Models\Replenisher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Replenisher> */
class ReplenisherFactory extends Factory
{
    public function definition(): array
    {
        $company = fake()->company();

        return [
            // The owner is a replenisher-role user; avoids recursion with UserFactory::replenisher().
            'owner_user_id' => User::factory()->state(['role' => 'replenisher']),
            'company_name' => $company,
            'brand' => $company,
            'trade_license_no' => 'TL-'.fake()->numerify('######'),
            'tin' => fake()->numerify('############'),
            'address' => fake()->streetAddress().', Dhaka',
            'phone' => '01'.fake()->numerify('#########'),
            'email' => fake()->unique()->companyEmail(),
            'status' => ReplenisherStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ReplenisherStatus::Pending]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => ReplenisherStatus::Suspended]);
    }
}
