<?php

use App\Models\Machine;
use Database\Seeders\DemoMachinesSeeder;

test('the demo machines json is well formed and inside Dhaka', function () {
    $rows = json_decode(file_get_contents(database_path('data/demo_machines.json')), true)['machines'];

    expect($rows)->toHaveCount(29)
        ->and(collect($rows)->pluck('code')->unique())->toHaveCount(29);

    foreach ($rows as $row) {
        expect($row['lat'])->toBeBetween(23.65, 23.95)
            ->and($row['lng'])->toBeBetween(90.2, 90.5);
    }
});

test('seeding the demo machines is repeatable and puts them on the public map', function () {
    $this->seed(DemoMachinesSeeder::class);
    $this->seed(DemoMachinesSeeder::class);

    expect(Machine::withoutTenancy()->count())->toBe(29);

    $this->getJson('/api/public/machines')->assertOk()->assertJsonCount(29, 'data');
});
