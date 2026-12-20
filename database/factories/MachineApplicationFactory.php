<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Machine;
use App\Models\MachineApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MachineApplication> */
class MachineApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'applicant_user_id' => User::factory(),
            'machine_id' => Machine::factory(),
            'business_name' => fake()->company(),
            'business_type' => fake()->randomElement(['Retail shop', 'Distributor', 'Food & beverage', 'Convenience store']),
            'trade_license_no' => 'TL-'.fake()->numerify('######'),
            'address' => fake()->streetAddress().', Dhaka',
            'phone' => '01'.fake()->numerify('#########'),
            'message' => fake()->sentence(12),
            'status' => ApplicationStatus::Submitted,
        ];
    }

    public function moreInfoRequested(): static
    {
        return $this->state(fn () => [
            'status' => ApplicationStatus::MoreInfoRequested,
            'admin_note' => 'Please upload a clearer trade licence number.',
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => ApplicationStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => ApplicationStatus::Rejected,
            'admin_note' => 'Location not suitable.',
            'reviewed_at' => now(),
        ]);
    }
}
