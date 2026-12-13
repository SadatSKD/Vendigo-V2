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
    $owner = User::factory()->replenisher()->create();
    $op = User::factory()->operator($owner->ownedReplenisher)->create();

    $this->actingAs($op)->get(route($route))->assertOk();
})->with(['operator.dashboard', 'operator.tasks.index', 'operator.faults.index', 'operator.stock.index', 'operator.history.index']);

test('an operator opens their own task and cannot open a colleague\'s', function () {
    $this->seed(DatabaseSeeder::class);
    $mine = RestockTask::withoutTenancy()->where('operator_id', operatorUser()->id)->first();
    $theirs = RestockTask::withoutTenancy()->where('operator_id', operatorUser('karim3057')->id)->first();

    $this->actingAs(operatorUser())->get(route('operator.tasks.show', $mine))->assertOk()->assertSee($mine->machine->name);
    $this->actingAs(operatorUser())->get(route('operator.tasks.show', $theirs))->assertForbidden();
});
