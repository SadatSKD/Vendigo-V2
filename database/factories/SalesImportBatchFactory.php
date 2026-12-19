<?php

namespace Database\Factories;

use App\Models\Distributor;
use App\Models\SalesImportBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SalesImportBatch> */
class SalesImportBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'distributor_id' => Distributor::factory(),
            'uploaded_by' => User::factory(),
            'filename' => 'sales-'.fake()->date('Y-m-d').'.csv',
            'rows_total' => 10,
            'rows_ok' => 8,
            'rows_failed' => 2,
            'errors' => [
                ['row' => 3, 'message' => 'Unknown machine code VND-9999'],
                ['row' => 7, 'message' => 'Quantity must be a positive number'],
            ],
        ];
    }
}
