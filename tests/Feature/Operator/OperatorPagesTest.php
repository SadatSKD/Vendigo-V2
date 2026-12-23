<?php

use App\Models\RestockTask;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

function operatorUser(string $code = 'rahim4821'): User
{
    return User::where('user_code', $code)->firstOrFail();
}

test('every operator page shows demo data for a seeded operator', function (string $route, string $expect) {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(operatorUser())->get(route($route))->assertOk()->assertSee($expect)->assertDontSee('Not built yet');
})->with([
    ['operator.dashboard', 'Restock tasks'], ['operator.tasks.index', 'University'], ['operator.faults.index', 'jammed'],
    ['operator.stock.index', 'A1'], ['operator.history.index', 'units'],
]);

test('operator pages open for an operator with nothing assigned', function (string $route) {
    $owner = User::factory()->distributor()->create();
    $op = User::factory()->operator($owner->ownedDistributor)->create();

    $this->actingAs($op)->get(route($route))->assertOk();
})->with(['operator.dashboard', 'operator.tasks.index', 'operator.faults.index', 'operator.stock.index', 'operator.history.index']);

test('an operator opens their own task and cannot open a colleague\'s', function () {
    $this->seed(DatabaseSeeder::class);
    $mine = RestockTask::withoutTenancy()->where('operator_id', operatorUser()->id)->first();
    $theirs = RestockTask::withoutTenancy()->where('operator_id', operatorUser('karim3057')->id)->first();

    $this->actingAs(operatorUser())->get(route('operator.tasks.show', $mine))->assertOk()->assertSee($mine->machine->name);
    $this->actingAs(operatorUser())->get(route('operator.tasks.show', $theirs))->assertForbidden();
});

test('the operator home lists every assigned machine worst first and each row opens that machine', function () {
    $company = \App\Models\Distributor::factory()->create();
    $operator = \App\Models\User::factory()->operator($company)->create();
    $ok = \App\Models\Machine::factory()->active($company)->create(['name' => 'Fine Kiosk', 'operational_status' => 'normal', 'assigned_operator_id' => $operator->id]);
    $empty = \App\Models\Machine::factory()->active($company)->create(['name' => 'Empty Kiosk', 'operational_status' => 'out_of_stock', 'assigned_operator_id' => $operator->id]);
    $task = \App\Models\RestockTask::factory()->create(['distributor_id' => $company->id, 'machine_id' => $empty->id, 'operator_id' => $operator->id, 'status' => 'pending']);

    $page = $this->actingAs($operator)->get(route('operator.dashboard'))->assertOk();

    $page->assertSeeInOrder(['Empty Kiosk', 'Fine Kiosk'])->assertSee('task open')
        ->assertSee(route('operator.tasks.show', $task), false)->assertSee(route('operator.stock.show', $ok), false);
});

test('a fault assigned to the operator is a link to that fault', function () {
    $company = \App\Models\Distributor::factory()->create();
    $operator = \App\Models\User::factory()->operator($company)->create();
    $machine = \App\Models\Machine::factory()->active($company)->create(['assigned_operator_id' => $operator->id]);
    $fault = \App\Models\Fault::factory()->create(['machine_id' => $machine->id, 'distributor_id' => $company->id, 'assigned_to' => $operator->id, 'status' => 'assigned']);

    $this->actingAs($operator)->get(route('operator.dashboard'))->assertOk()->assertSee(route('faults.show', $fault), false);
});
