<?php

namespace Database\Seeders;

use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Enums\ReplenisherStatus;
use App\Enums\Role;
use App\Models\Machine;
use App\Models\Replenisher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Loads the demo machines from database/data/demo_machines.json (Dhaka schools, colleges and universities)
 * plus the two demo companies that hold them. Safe to run repeatedly: rows are matched by machine code / email.
 *
 * DEV ONLY: the demo company logins use the password "password".
 */
class DemoMachinesSeeder extends Seeder
{
    /** key used in the JSON "company" field => company details */
    private const COMPANIES = [
        'pran' => ['email' => 'pran@vendigo.test', 'owner' => 'PRAN Demo Owner', 'name' => 'PRAN Foods Ltd (demo)', 'brand' => 'PRAN'],
        'akij' => ['email' => 'akij@vendigo.test', 'owner' => 'Akij Demo Owner', 'name' => 'Akij Food & Beverage Ltd (demo)', 'brand' => 'Akij'],
    ];

    public function run(): void
    {
        $path = database_path('data/demo_machines.json');
        $rows = json_decode(file_get_contents($path), true)['machines'] ?? throw new RuntimeException("No machines in {$path}");

        $companies = collect(self::COMPANIES)->map(fn (array $c) => $this->company($c));

        foreach ($rows as $row) {
            $lifecycle = MachineLifecycle::from($row['lifecycle']);
            $status = $row['status'] ? OperationalStatus::from($row['status']) : null;

            Machine::withoutTenancy()->updateOrCreate(['code' => $row['code']], [
                'name' => $row['name'],
                'model' => $row['model'] ?? null,
                'address' => $row['address'],
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'contact_name' => 'Campus front desk',
                'contact_phone' => '0170000'.substr($row['code'], -4),
                'lifecycle' => $lifecycle,
                'operational_status' => $lifecycle === MachineLifecycle::Active ? $status : null,
                'replenisher_id' => $row['company'] ? $companies[$row['company']]->id : null,
                'last_reported_at' => $lifecycle === MachineLifecycle::Active
                    ? ($status === OperationalStatus::Offline ? now()->subHours(30) : now()->subMinutes(5))
                    : null,
            ]);
        }
    }

    private function company(array $c): Replenisher
    {
        $owner = User::firstOrNew(['email' => $c['email']])->forceFill([
            'name' => $c['owner'],
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => Role::Replenisher,
        ]);
        $owner->save();

        return Replenisher::firstOrCreate(['owner_user_id' => $owner->id], [
            'company_name' => $c['name'],
            'brand' => $c['brand'],
            'trade_license_no' => 'TL-DEMO-'.strtoupper($c['brand']),
            'tin' => str_pad((string) crc32($c['brand']), 12, '0', STR_PAD_LEFT),
            'address' => 'Dhaka, Bangladesh',
            'phone' => '01700000000',
            'email' => $c['email'],
            'status' => ReplenisherStatus::Approved,
        ]);
    }
}
