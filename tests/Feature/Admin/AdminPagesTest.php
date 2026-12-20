<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

$adminPages = [
    'admin.dashboard', 'admin.status.index', 'admin.machines.index', 'admin.approvals.index', 'admin.companies.index',
    'admin.payments.index', 'admin.faults.index', 'admin.sales.index', 'admin.analytics.index', 'admin.catalog.index',
    'admin.audit.index', 'admin.settings.edit', 'admin.exports.index', 'admin.allocations.index',
];

test('every admin page opens on an empty database', function (string $route) {
    $this->actingAs(User::factory()->admin()->create())->get(route($route))->assertOk()->assertDontSee('Not built yet');
})->with($adminPages);

test('every admin page shows data once the demo data is seeded', function (string $route, string $expect) {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(User::where('email', 'admin@vendigo.test')->first())->get(route($route))->assertOk()->assertSee($expect);
})->with([
    ['admin.dashboard', 'Needs attention'],
    ['admin.status.index', 'University of Dhaka'],
    ['admin.machines.index', 'BRAC University'],
    ['admin.approvals.index', 'Bengal Beverages Ltd'],
    ['admin.companies.index', 'PRAN Foods Ltd (demo)'],
    ['admin.payments.index', 'DEMO-TRX-001'],
    ['admin.faults.index', 'jammed'],
    ['admin.sales.index', 'Frooto Mango Drink'],
    ['admin.analytics.index', 'Top 10 machines'],
    ['admin.catalog.index', 'Energy Drink 250ml'],
    ['admin.audit.index', 'stock.restocked'],
    ['admin.settings.edit', 'Low-stock threshold'],
    ['admin.exports.index', 'sales'],
    ['admin.allocations.index', 'Renewal fee overdue'],
]);

test('seeding everything twice does not duplicate rows', function () {
    $this->seed(DatabaseSeeder::class);
    $before = collect(['users', 'replenishers', 'machines', 'restock_tasks', 'restock_task_items', 'replenishments', 'replenishment_items', 'restock_notices', 'stock_entries', 'machine_applications', 'machine_allocations', 'payments', 'faults', 'audit_logs', 'settings', 'exports', 'products', 'machine_slots', 'notifications'])
        ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);

    $this->seed(DatabaseSeeder::class);

    foreach ($before as $table => $count) {
        expect(DB::table($table)->count())->toBe($count, $table);
    }
});
