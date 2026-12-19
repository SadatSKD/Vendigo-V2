<?php

namespace Database\Factories;

use App\Enums\NoticeStatus;
use App\Models\Machine;
use App\Models\RestockNotice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RestockNotice> */
class RestockNoticeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory()->active(),
            'distributor_id' => fn (array $a) => Machine::find($a['machine_id'])->distributor_id,
            'reason' => fake()->sentence(6),
            'status' => NoticeStatus::Open,
        ];
    }
}
