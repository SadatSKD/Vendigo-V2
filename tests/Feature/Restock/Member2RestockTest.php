<?php

use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\RestockTask;
use App\Models\User;

function m2RestockFixture(int $qty = 3): array
{
    $company = Distributor::factory()->create();
    $operator = User::factory()->operator($company)->create();
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => $operator->id, 'low_stock_threshold' => 3]);
    $product = Product::factory()->create(['distributor_id' => $company->id, 'is_active' => true]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'slot_code' => 'A1', 'capacity' => 10, 'current_qty' => $qty, 'low_stock_threshold' => 3]);

    return [$company, $operator, $machine, $slot];
}

test('member2 automatically creates low stock task once at threshold', function () {
    [$company, $operator, $machine, $slot] = m2RestockFixture();
    $this->artisan('restock:auto-generate')->assertExitCode(0);
    $task = RestockTask::where('machine_id', $machine->id)->sole();
    expect($task->source->value)->toBe('auto')->and($task->items()->sole()->suggested_qty)->toBe(7);
    $this->artisan('restock:auto-generate')->assertExitCode(0);
    expect(RestockTask::where('machine_id', $machine->id)->count())->toBe(1);
});

test('member2 does not automatically generate for normal stock but can manually plan', function () {
    [$company, $operator, $machine, $slot] = m2RestockFixture(7);
    $this->artisan('restock:auto-generate')->assertExitCode(0);
    expect(RestockTask::where('machine_id', $machine->id)->count())->toBe(0);
    $this->actingAs($company->owner)->post(route('company.restock.store'), ['machine_code' => $machine->code])->assertRedirect();
    expect(RestockTask::where('machine_id', $machine->id)->sole()->items()->sole()->suggested_qty)->toBe(3);
});

test('member2 company edits assigns and operator completes with stock history', function () {
    [$company, $operator, $machine, $slot] = m2RestockFixture();
    $this->actingAs($company->owner)->post(route('company.restock.generate'))->assertRedirect();
    $task = RestockTask::where('machine_id', $machine->id)->sole();
    $item = $task->items()->sole();
    $this->get(route('company.restock.index'))->assertOk();
    $this->get(route('company.restock.show', $task))->assertOk();
    $this->post(route('company.restock.edit', $task), ['quantities' => [$item->id => 6]])->assertRedirect();
    expect($item->refresh()->suggested_qty)->toBe(6);
    $this->post(route('company.restock.assign', $task), ['operator_id' => $operator->id, 'scheduled_for' => today()->toDateString()])->assertRedirect();
    expect($task->refresh()->operator_id)->toBe($operator->id);
    $this->actingAs($operator)->get(route('operator.tasks.show', $task))->assertOk();
    $this->post(route('operator.tasks.start', $task))->assertRedirect();
    $this->postJson(route('operator.tasks.complete', $task), ['quantities' => [$item->id => 8]])->assertUnprocessable();
    expect($slot->refresh()->current_qty)->toBe(3);
    $this->post(route('operator.tasks.complete', $task), ['quantities' => [$item->id => 7]])->assertRedirect();
    expect($slot->refresh()->current_qty)->toBe(10)->and($task->refresh()->status->value)->toBe('completed');
    $this->assertDatabaseHas('stock_entries', ['machine_slot_id' => $slot->id, 'qty_before' => 3, 'qty_after' => 10, 'source' => 'restock', 'recorded_by' => $operator->id]);
    $this->assertDatabaseHas('replenishments', ['restock_task_id' => $task->id, 'operator_id' => $operator->id]);
    $this->postJson(route('operator.tasks.complete', $task), ['quantities' => [$item->id => 7]])->assertUnprocessable();
    expect($slot->refresh()->current_qty)->toBe(10);
});

test('member2 rejects cross company assignment and unauthorized task access', function () {
    [$company, $operator, $machine, $slot] = m2RestockFixture();
    $other = Distributor::factory()->create();
    $outsider = User::factory()->operator($other)->create();
    $sameCompanyUnassigned = User::factory()->operator($company)->create();
    $this->actingAs($company->owner)->post(route('company.restock.generate'))->assertRedirect();
    $task = RestockTask::where('machine_id', $machine->id)->sole();
    $this->postJson(route('company.restock.assign', $task), ['operator_id' => $outsider->id, 'scheduled_for' => today()->toDateString()])->assertUnprocessable();
    $this->actingAs($other->owner)->get(route('company.restock.show', $task))->assertNotFound();
    $this->actingAs($sameCompanyUnassigned)->get(route('operator.tasks.show', $task))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('admin.restock.index'))->assertForbidden();
});

test('member2 admin can view assign reassign and cancel a task', function () {
    [$company, $operator, $machine, $slot] = m2RestockFixture();
    $second = User::factory()->operator($company)->create();
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.restock.generate'))->assertRedirect();
    $task = RestockTask::where('machine_id', $machine->id)->sole();
    $this->get(route('admin.restock.index'))->assertOk();
    $this->post(route('admin.restock.assign', $task), ['operator_id' => $operator->id, 'scheduled_for' => today()->toDateString()])->assertRedirect();
    $this->post(route('admin.restock.assign', $task), ['operator_id' => $second->id, 'scheduled_for' => today()->toDateString()])->assertRedirect();
    expect($task->refresh()->operator_id)->toBe($second->id);
    $this->post(route('admin.restock.cancel', $task))->assertRedirect();
    expect($task->refresh()->status->value)->toBe('cancelled');
});
