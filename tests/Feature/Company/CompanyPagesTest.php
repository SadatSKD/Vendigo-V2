<?php

use App\Models\Machine;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

function pran(): User
{
    return User::where('email', 'pran@vendigo.test')->firstOrFail();
}

$pages = [
    ['company.dashboard', 'Needs attention'], ['company.machines.index', 'University of Dhaka'], ['company.restock.index', 'Open notices'],
    ['company.faults.index', 'jammed'], ['company.products.index', 'Frooto'], ['company.operators.index', 'rahim4821'],
    ['company.sales.index', 'Frooto'], ['company.analytics.index', 'Top 10 machines'], ['company.replenishments.index', 'Units added'],
    ['company.renewals.index', 'Renewal fee'], ['company.payments.index', 'DEMO-TRX'], ['company.audit.index', 'product.created'],
    ['company.settings.edit', 'Low-stock threshold'], ['company.exports.index', 'sales'], ['company.profile.edit', 'PRAN'],
];

test('every company page shows demo data for a seeded company', function (string $route, string $expect) {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(pran())->get(route($route))->assertOk()->assertSee($expect)->assertDontSee('Not built yet');
})->with($pages);

test('company pages open for a brand-new company with no data', function (string $route) {
    $owner = User::factory()->distributor()->create();

    $this->actingAs($owner)->get(route($route))->assertOk();
})->with(array_map(fn ($p) => $p[0], $pages));

test('stock and slot pages show the machine and stay private to the owning company', function () {
    $this->seed(DatabaseSeeder::class);
    $mine = Machine::where('code', 'VND-0001')->first();
    $theirs = Machine::where('code', 'VND-0003')->first(); // Akij

    $this->actingAs(pran())->get(route('company.stock.index', $mine))->assertOk()->assertSee('A1');
    $this->actingAs(pran())->get(route('company.slots.index', $mine))->assertOk();
    $this->actingAs(pran())->get(route('company.stock.index', $theirs))->assertNotFound();
});

test('a company only sees its own rows', function () {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(pran())->get(route('company.machines.index'))->assertOk()->assertDontSee('VND-0003')->assertDontSee('VND-0004');
    $this->actingAs(pran())->get(route('company.operators.index'))->assertDontSee('shakil1946');
});

test('seeded pages carry the live-refresh markers and channel list', function () {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(pran())->get(route('company.machines.index'))->assertSee('data-live', false)->assertSee('vendigo-channels', false)->assertSee('distributor.', false);
    $this->actingAs(User::where('email', 'admin@vendigo.test')->first())->get(route('admin.dashboard'))->assertSee('&quot;admin&quot;', false);
});
