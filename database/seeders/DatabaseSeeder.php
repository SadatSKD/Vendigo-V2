<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Skeleton step S10 adds the full demo world (see docs/SKELETON.md section 16). Demo machines come from database/data/demo_machines.json.
     * For now this creates the initial admin login.
     * DEV ONLY: change or remove this account before any real deployment.
     */
    public function run(): void
    {
        // role is intentionally not mass-assignable, so use forceFill for trusted seed data.
        User::firstOrNew(['email' => 'admin@vendigo.test'])
            ->forceFill([
                'name' => 'Vendigo Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => Role::Admin,
            ])
            ->save();

        $this->call(DemoMachinesSeeder::class);
        $this->call(DemoAdminDataSeeder::class);
        $this->call(DemoCatalogSeeder::class);
        $this->call(DemoRestockSeeder::class);
        $this->call(DemoNotificationsSeeder::class);
    }
}
