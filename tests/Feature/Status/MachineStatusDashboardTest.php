<?php

use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\RestockTask;
use App\Models\User;

function statusCompany(string $name): array
{
    $company = Distributor::factory()->create(['company_name' => $name, 'brand' => $name]);
    $owner = User::factory()->distributor()->create(['distributor_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);

    return [$owner, $company];
}

test('a company sees only its own machines on the status dashboard', function () {
    [$owner, $mine] = statusCompany('Alpha Co');
    [, $theirs] = statusCompany('Beta Co');
    Machine::factory()->active($mine)->create(['name' => 'Alpha Kiosk']);
    Machine::factory()->active($theirs)->create(['name' => 'Beta Kiosk']);

    $this->actingAs($owner)->get(route('company.status.index'))->assertOk()->assertSee('Alpha Kiosk')->assertDontSee('Beta Kiosk');
});

test('the dashboard filters by status tile and by search text', function () {
    [$owner, $company] = statusCompany('Alpha Co');
    Machine::factory()->offline(30, $company)->create(['name' => 'Silent Kiosk', 'code' => 'VND-8001']);
    Machine::factory()->active($company)->create(['name' => 'Busy Kiosk', 'code' => 'VND-8002', 'operational_status' => 'normal']);

    $this->actingAs($owner)->get(route('company.status.index', ['status' => 'offline']))->assertSee('Silent Kiosk')->assertDontSee('Busy Kiosk');
    $this->actingAs($owner)->get(route('company.status.index', ['q' => '8002']))->assertSee('Busy Kiosk')->assertDontSee('Silent Kiosk');
    $this->actingAs($owner)->get(route('company.status.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
});

test('the admin can narrow the dashboard to one company, a company cannot widen it', function () {
    $admin = User::factory()->admin()->create();
    [$owner, $a] = statusCompany('Alpha Co');
    [, $b] = statusCompany('Beta Co');
    Machine::factory()->active($a)->create(['name' => 'Alpha Kiosk']);
    Machine::factory()->active($b)->create(['name' => 'Beta Kiosk']);

    $this->actingAs($admin)->get(route('admin.status.index'))->assertSee('Alpha Kiosk')->assertSee('Beta Kiosk');
    $this->actingAs($admin)->get(route('admin.status.index', ['company' => $b->id]))->assertSee('Beta Kiosk')->assertDontSee('Alpha Kiosk');
    $this->actingAs($owner)->get(route('company.status.index', ['company' => $b->id]))->assertSee('Alpha Kiosk')->assertDontSee('Beta Kiosk');
});

test('a sale that empties a machine moves it to out of stock on the dashboard', function () {
    [$owner, $company] = statusCompany('Alpha Co');
    $machine = Machine::factory()->active($company)->create(['name' => 'Last Unit', 'operational_status' => 'normal']);
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'capacity' => 5, 'current_qty' => 1]);

    auth()->logout();
    $this->postJson(route('api.v1.purchase', $machine->code), ['slot_code' => $slot->slot_code], ['X-Simulator-Key' => config('vendigo.simulator.key')])->assertSuccessful();

    $this->actingAs($owner)->get(route('company.status.index', ['status' => 'out_of_stock']))->assertSee('Last Unit');
});

test('other roles cannot open the company dashboard', function () {
    $this->get(route('company.status.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('company.status.index'))->assertForbidden();
});

test('the operator task page shows the route preview with driving as the default', function () {
    [$owner, $company] = statusCompany('Alpha Co');
    $operator = User::factory()->operator()->create(['distributor_id' => $company->id]);
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => $operator->id, 'lat' => 23.78, 'lng' => 90.41]);
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 1]);

    $this->actingAs($owner)->post(route('company.restock.notice', $machine))->assertRedirect();
    $task = RestockTask::firstOrFail();

    $this->actingAs($operator)->get(route('operator.tasks.show', $task))->assertOk()
        ->assertSee('machineRoute', false)->assertSee("mode: 'DRIVING'", false)->assertSee('Route to this machine')->assertSee('Navigate to '.$machine->code);
});
