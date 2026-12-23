<?php

namespace Database\Factories;

use App\Enums\DistributorStatus;
use App\Models\Distributor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Distributor> */
class DistributorFactory extends Factory
{
    public function definition(): array
    {
        $company = fake()->company();

        return [
            // The owner is a distributor-role user; avoids recursion with UserFactory::distributor().
            'owner_user_id' => User::factory()->state(['role' => 'distributor']),
            'company_name' => $company,
            'brand' => $company,
            'trade_license_no' => 'TL-'.fake()->numerify('######'),
            'tin' => fake()->numerify('############'),
            'address' => fake()->streetAddress().', Dhaka',
            'phone' => '01'.fake()->numerify('#########'),
            'email' => fake()->unique()->companyEmail(),
            'status' => DistributorStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => DistributorStatus::Pending]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => DistributorStatus::Suspended]);
    }
}
