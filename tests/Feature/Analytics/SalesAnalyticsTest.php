<?php

use App\Models\Machine;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;

function analyticsCompany(string $code, array $sales): array
{
    $owner = User::factory()->replenisher()->create();
    $company = $owner->ownedReplenisher;
    $machine = Machine::factory()->active($company)->create(['code' => $code, 'name' => "Machine {$code}"]);
    $product = Product::factory()->create(['replenisher_id' => $company->id, 'name' => "Product {$code}"]);
    foreach ($sales as [$daysAgo, $qty, $price]) {
        Sale::withoutTenancy()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'replenisher_id' => $company->id, 'quantity' => $qty,
            'unit_price' => $price, 'total' => $qty * $price, 'source' => 'manual', 'sold_at' => now()->subDays($daysAgo)->setTime(12, 0)]);
    }

    return [$owner, $machine];
}

test('numbers match the data and the range changes the result', function () {
    [$owner] = analyticsCompany('VND-A1', [[1, 2, 100], [5, 1, 50], [40, 10, 10]]);

    $r7 = $this->actingAs($owner)->get(route('company.analytics.index', ['range' => 7]))->assertOk();
    $r7->assertViewHas('total', fn ($t) => (float) $t->revenue === 250.0 && (int) $t->units === 3);

    $this->get(route('company.analytics.index', ['range' => 90]))->assertViewHas('total', fn ($t) => (float) $t->revenue === 350.0);
});

test('a custom range is honoured and never reaches the future', function () {
    [$owner] = analyticsCompany('VND-A2', [[2, 1, 100]]);

    $this->actingAs($owner)->get(route('company.analytics.index', ['range' => 'custom', 'from' => now()->subDays(3)->toDateString(), 'to' => now()->addDays(30)->toDateString()]))
        ->assertOk()->assertViewHas('total', fn ($t) => (float) $t->revenue === 100.0)->assertViewHas('to', fn ($to) => $to->lte(now()->endOfDay()));
});

test('a company never sees another company\'s totals, admin sees all', function () {
    [$a] = analyticsCompany('VND-A3', [[1, 1, 100]]);
    analyticsCompany('VND-A4', [[1, 5, 100]]);

    $this->actingAs($a)->get(route('company.analytics.index'))->assertViewHas('total', fn ($t) => (float) $t->revenue === 100.0)
        ->assertDontSee('VND-A4');
    auth()->forgetGuards();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.analytics.index'))->assertViewHas('total', fn ($t) => (float) $t->revenue === 600.0)->assertSee('By company');
});

test('top lists are capped at 10 and ordered', function () {
    $owner = User::factory()->replenisher()->create();
    $company = $owner->ownedReplenisher;
    foreach (range(1, 12) as $i) {
        $m = Machine::factory()->active($company)->create(['code' => "VND-T{$i}"]);
        $p = Product::factory()->create(['replenisher_id' => $company->id]);
        Sale::withoutTenancy()->create(['machine_id' => $m->id, 'product_id' => $p->id, 'replenisher_id' => $company->id, 'quantity' => $i, 'unit_price' => 10, 'total' => $i * 10, 'source' => 'manual', 'sold_at' => now()->subHour()]);
    }

    $this->actingAs($owner)->get(route('company.analytics.index'))
        ->assertViewHas('topMachines', fn ($t) => $t->count() === 10 && $t->first()->code === 'VND-T12')
        ->assertViewHas('topProducts', fn ($t) => $t->count() === 10 && (int) $t->first()->units === 12);
});

test('the latest-sales ticker lists the newest sale', function () {
    [$owner] = analyticsCompany('VND-A5', [[3, 1, 10], [0, 2, 77]]);

    $this->actingAs($owner)->get(route('company.analytics.index'))->assertSee('Latest sales')->assertSee('৳154');
});


test('custom range requires both dates and refuses an invalid range', function () {
    [$owner] = analyticsCompany('VND-A6', [[1, 1, 100]]);
    $this->actingAs($owner)->getJson(route('company.analytics.index', ['range' => 'custom']))->assertUnprocessable();
    $this->getJson(route('company.analytics.index', ['range' => 'custom', 'from' => today()->toDateString(), 'to' => today()->subDay()->toDateString()]))->assertUnprocessable();
});
