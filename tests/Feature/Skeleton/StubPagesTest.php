<?php

use App\Models\Machine;
use App\Models\RestockTask;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Skeleton smoke tests. Every page in the route map must open for the role it is meant for,
 * stay closed to everyone else, and every sidebar link must point at a real route.
 * Keep these green while you replace stubs with real pages.
 */
function actorFor(string $area): ?User
{
    return match ($area) {
        'admin' => User::factory()->admin()->create(),
        'company' => User::factory()->replenisher()->create(),
        'operator' => User::factory()->operator()->create(),
        'account', 'auth' => User::factory()->create(),
        default => null, // public
    };
}

test('every stub page opens for its own role', function (string $route, string $area) {
    $actor = actorFor($area);
    $request = $actor ? $this->actingAs($actor) : $this;

    $request->get(route($route))->assertOk()->assertSee('Not built yet');
})->with([
    ['admin.machines.index', 'admin'],
    ['admin.machines.create', 'admin'],
    ['company.machines.index', 'company'],
    ['operator.stock.index', 'operator'],
    ['admin.faults.index', 'admin'],
    ['company.faults.index', 'company'],
    ['operator.faults.index', 'operator'],
    ['account.faults.index', 'account'],
    ['admin.companies.index', 'admin'],
    ['company.operators.index', 'company'],
    ['company.profile.edit', 'company'],
    ['register.replenisher', 'public'],
    ['admin.approvals.index', 'admin'],
    ['admin.payments.index', 'admin'],
    ['company.payments.index', 'company'],
    ['account.applications.index', 'account'],
    ['account.applications.create', 'account'],
    ['admin.status.index', 'admin'],
    ['notifications.index', 'auth'],
    ['admin.allocations.index', 'admin'],
    ['company.renewals.index', 'company'],
    ['finder.index', 'public'],
    ['company.restock.index', 'company'],
    ['operator.tasks.index', 'operator'],
    ['admin.sales.index', 'admin'],
    ['company.sales.index', 'company'],
    ['company.sales.import', 'company'],
    ['admin.analytics.index', 'admin'],
    ['company.analytics.index', 'company'],
    ['admin.catalog.index', 'admin'],
    ['company.products.index', 'company'],
    ['company.replenishments.index', 'company'],
    ['operator.history.index', 'operator'],
    ['admin.audit.index', 'admin'],
    ['company.audit.index', 'company'],
    ['admin.settings.edit', 'admin'],
    ['admin.exports.index', 'admin'],
    ['company.settings.edit', 'company'],
    ['company.exports.index', 'company'],
]);

test('every role area keeps guests out', function (string $route, string $area) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(array_values(array_filter([
    ['admin.machines.index', 'admin'],
    ['admin.machines.create', 'admin'],
    ['company.machines.index', 'company'],
    ['operator.stock.index', 'operator'],
    ['admin.faults.index', 'admin'],
    ['company.faults.index', 'company'],
    ['operator.faults.index', 'operator'],
    ['account.faults.index', 'account'],
    ['admin.companies.index', 'admin'],
    ['company.operators.index', 'company'],
    ['company.profile.edit', 'company'],
    ['register.replenisher', 'public'],
    ['admin.approvals.index', 'admin'],
    ['admin.payments.index', 'admin'],
    ['company.payments.index', 'company'],
    ['account.applications.index', 'account'],
    ['account.applications.create', 'account'],
    ['admin.status.index', 'admin'],
    ['notifications.index', 'auth'],
    ['admin.allocations.index', 'admin'],
    ['company.renewals.index', 'company'],
    ['finder.index', 'public'],
    ['company.restock.index', 'company'],
    ['operator.tasks.index', 'operator'],
    ['admin.sales.index', 'admin'],
    ['company.sales.index', 'company'],
    ['company.sales.import', 'company'],
    ['admin.analytics.index', 'admin'],
    ['company.analytics.index', 'company'],
    ['admin.catalog.index', 'admin'],
    ['company.products.index', 'company'],
    ['company.replenishments.index', 'company'],
    ['operator.history.index', 'operator'],
    ['admin.audit.index', 'admin'],
    ['company.audit.index', 'company'],
    ['admin.settings.edit', 'admin'],
    ['admin.exports.index', 'admin'],
    ['company.settings.edit', 'company'],
    ['company.exports.index', 'company'],
], fn ($r) => in_array($r[1], ['admin', 'company', 'operator', 'account', 'auth']))));

test('a role cannot open another roles pages', function (string $route, string $area, string $wrongArea) {
    $this->actingAs(actorFor($wrongArea))->get(route($route))->assertForbidden();
})->with([
    ['admin.machines.index', 'admin', 'company'],
    ['admin.machines.index', 'admin', 'operator'],
    ['admin.settings.edit', 'admin', 'account'],
    ['company.products.index', 'company', 'operator'],
    ['company.sales.index', 'company', 'account'],
    ['company.sales.index', 'company', 'admin'],
    ['operator.tasks.index', 'operator', 'company'],
    ['operator.tasks.index', 'operator', 'account'],
    ['account.applications.index', 'account', 'operator'],
    ['account.applications.index', 'account', 'admin'],
]);

test('payment callbacks answer without a login or a csrf token', function () {
    $this->post(route('pay.ipn'))->assertOk();
    $this->post(route('pay.success'))->assertOk();
    $this->get(route('pay.fail'))->assertOk();
});

test('public pages with a machine code or token open for guests', function () {
    $machine = Machine::factory()->active()->create();
    $this->get(route('finder.show', $machine->code))->assertOk()->assertSee($machine->name);
    $this->get(route('faults.report', 'VND-0001'))->assertOk();
    $this->get(route('operator.setup', 'sometoken'))->assertOk();
    $this->get(route('finder.index'))->assertOk();
});

test('company machine pages are tenant safe', function (string $route) {
    $owner = User::factory()->replenisher()->create();
    $other = User::factory()->replenisher()->create();
    $mine = Machine::factory()->active($owner->ownedReplenisher)->create();
    $theirs = Machine::factory()->active($other->ownedReplenisher)->create();

    $this->actingAs($owner)->get(route($route, $mine))->assertOk();
    $this->actingAs($owner)->get(route($route, $theirs))->assertNotFound();
})->with(['company.stock.index', 'company.slots.index']);

test('operators only open their own tasks', function () {
    $operator = User::factory()->operator()->create();
    $colleague = User::factory()->operator($operator->replenisher)->create();
    $machine = Machine::factory()->active($operator->replenisher)->create();
    $mine = RestockTask::factory()->create(['machine_id' => $machine->id, 'operator_id' => $operator->id]);
    $theirs = RestockTask::factory()->create(['machine_id' => $machine->id, 'operator_id' => $colleague->id]);

    $this->actingAs($operator)->get(route('operator.tasks.show', $mine))->assertOk();
    $this->actingAs($operator)->get(route('operator.tasks.show', $theirs))->assertForbidden();
});

test('every sidebar link points at a real route', function () {
    $missing = [];
    foreach (config('navigation') as $group => $sections) {
        $items = $group === 'common' ? $sections : collect($sections)->flatMap(fn ($s) => $s['items'])->all();
        foreach ($items as $item) {
            if (! Route::has($item['route'])) {
                $missing[] = "$group: {$item['route']}";
            }
        }
    }

    expect($missing)->toBe([]);
});
