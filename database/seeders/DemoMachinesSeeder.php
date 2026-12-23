<?php

namespace Database\Seeders;

use App\Enums\DistributorStatus;
use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Enums\Role;
use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\User;
use App\Services\MachineStatusService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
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
                'distributor_id' => $row['company'] ? $companies[$row['company']]->id : null,
                'last_reported_at' => $lifecycle === MachineLifecycle::Active
                    ? ($status === OperationalStatus::Offline ? now()->subHours(30) : now()->subMinutes(5))
                    : null,
            ]);
        }

        $this->seedInventory($companies);
    }

    /** Products, slots, stock and 30 days of sales from demo_inventory.json. Safe to repeat. */
    private function seedInventory($companies): void
    {
        $inv = json_decode(file_get_contents(database_path('data/demo_inventory.json')), true);
        $status = app(MachineStatusService::class);

        $products = [];
        foreach ($inv['products'] as $key => $list) {
            foreach ($list as $i => $p) {
                $products[$key][$i] = Product::withoutTenancy()->updateOrCreate(
                    ['distributor_id' => $companies[$key]->id, 'sku' => $p['sku']],
                    ['name' => $p['name'], 'brand' => $p['brand'], 'category' => $p['category'], 'unit_price' => $p['price'], 'is_active' => true],
                );
            }
        }

        $companyKey = $companies->mapWithKeys(fn ($c, $k) => [$c->id => $k]);

        foreach ($inv['machines'] as $code => $spec) {
            $machine = Machine::withoutTenancy()->where('code', $code)->firstOrFail();
            $list = $products[$companyKey[$machine->distributor_id]];
            $slots = [];

            foreach ($inv['layout'] as $i => $cell) {
                $slot = MachineSlot::unguarded(fn () => MachineSlot::updateOrCreate(
                    ['machine_id' => $machine->id, 'slot_code' => $cell['slot']],
                    ['product_id' => $list[$cell['product']]->id, 'capacity' => $inv['capacity'], 'current_qty' => $spec['stock'][$i]],
                ));
                $slots[] = [$slot, $list[$cell['product']]];
            }

            $this->seedSales($machine, $slots, $spec['sales_per_day']);

            // Derive the status from the stock we just wrote (plain update: no events or notifications while seeding).
            $machine->unsetRelation('slots');
            Machine::withoutTenancy()->whereKey($machine->id)->update(['operational_status' => $status->derive($machine->fresh())?->value]);
        }
    }

    /** About $perDay sales for each of the last 30 days. Seeded by machine code, so every developer gets the same numbers. */
    private function seedSales(Machine $machine, array $slots, int $perDay): void
    {
        DB::table('sales')->where('machine_id', $machine->id)->delete();

        if ($perDay === 0) {
            return;
        }

        mt_srand(crc32($machine->code));
        $rows = [];

        for ($day = 29; $day >= 0; $day--) {
            $count = (int) round($perDay * (0.6 + mt_rand(0, 80) / 100));

            for ($n = 0; $n < $count; $n++) {
                [$slot, $product] = $slots[mt_rand(0, count($slots) - 1)];
                $qty = mt_rand(1, 100) <= 85 ? 1 : 2;
                $at = now()->subDays($day)->setTime(mt_rand(8, 20), mt_rand(0, 59), mt_rand(0, 59));

                if ($at->isFuture()) {
                    continue;
                }

                $rows[] = [
                    'machine_id' => $machine->id, 'machine_slot_id' => $slot->id, 'product_id' => $product->id,
                    'distributor_id' => $machine->distributor_id, 'quantity' => $qty,
                    'unit_price' => $product->unit_price, 'total' => $product->unit_price * $qty,
                    'source' => 'simulator', 'sold_at' => $at, 'created_at' => $at, 'updated_at' => $at,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sales')->insert($chunk);
        }

        mt_srand(); // back to a random seed
    }

    private function company(array $c): Distributor
    {
        $owner = User::firstOrNew(['email' => $c['email']])->forceFill([
            'name' => $c['owner'],
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'role' => Role::Distributor,
        ]);
        $owner->save();

        return Distributor::firstOrCreate(['owner_user_id' => $owner->id], [
            'company_name' => $c['name'],
            'brand' => $c['brand'],
            'trade_license_no' => 'TL-DEMO-'.strtoupper($c['brand']),
            'tin' => str_pad((string) crc32($c['brand']), 12, '0', STR_PAD_LEFT),
            'address' => 'Dhaka, Bangladesh',
            'phone' => '01700000000',
            'email' => $c['email'],
            'status' => DistributorStatus::Approved,
        ]);
    }
}
