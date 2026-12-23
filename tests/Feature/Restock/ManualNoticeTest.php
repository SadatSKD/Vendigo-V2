<?php

use App\Enums\TaskStatus;
use App\Events\RestockNoticeCreated;
use App\Events\TaskUpdated;
use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\RestockTask;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function manualNoticeSetup(): array
{
    $company = Distributor::factory()->create();
    $owner = User::factory()->distributor()->create(['distributor_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);
    $rahim = User::factory()->operator($company)->create(['name' => 'Rahim']);
    $karim = User::factory()->operator($company)->create(['name' => 'Karim']);
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => $rahim->id]);
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    // Nothing is "low" here (threshold is far below 6), so only a manual notice lists these slots.
    $a = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 6]);
    $b = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A2', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 8]);

    return [$owner, $rahim, $karim, $machine, [$a, $b]];
}

test('a manual notice goes out even when no slot is low: the operator sees every slot that is not full and decides', function () {
    Event::fake([RestockNoticeCreated::class, TaskUpdated::class]);
    [$owner, $rahim, , $machine] = manualNoticeSetup();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine))->assertRedirect()->assertSessionHas('success');

    $task = RestockTask::firstOrFail();
    expect($task->operator_id)->toBe($rahim->id)->and($task->items)->toHaveCount(2);
    Event::assertDispatched(RestockNoticeCreated::class);
    Event::assertDispatched(TaskUpdated::class);
});

test('the company can pick another of its operators, and the machine moves to them', function () {
    [$owner, , $karim, $machine] = manualNoticeSetup();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine), ['operator_id' => $karim->id])->assertSessionHas('success');

    expect($machine->fresh()->assigned_operator_id)->toBe($karim->id)->and(RestockTask::firstOrFail()->operator_id)->toBe($karim->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.operator_assigned']);
});

test('an operator from another company cannot be picked', function () {
    [$owner, , , $machine] = manualNoticeSetup();
    $stranger = User::factory()->operator(Distributor::factory()->create())->create();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine), ['operator_id' => $stranger->id])->assertSessionHasErrors('operator_id');
    expect(RestockTask::count())->toBe(0);
});

test('pressing the notice again while a task is open reminds the operator instead of refusing', function () {
    [$owner, $rahim, , $machine] = manualNoticeSetup();
    $this->actingAs($owner)->post(route('company.restock.notice', $machine));
    $before = $rahim->notifications()->count();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine))->assertSessionHas('success', 'A restock task is already open. Reminder sent to the operator.');

    expect(RestockTask::count())->toBe(1)->and($rahim->notifications()->count())->toBe($before + 1);
});

test('the stock page shows the operator picker to the company only', function () {
    [$owner, $rahim, $karim, $machine] = manualNoticeSetup();

    $this->actingAs($owner)->get(route('company.stock.show', $machine))->assertOk()->assertSee('Karim')->assertSee('Send restock notice');
    $this->actingAs($rahim)->get(route('operator.stock.show', $machine))->assertOk()->assertDontSee('Send restock notice')->assertSee('Refill all to capacity');
});

test('an operator sees which company they work for', function () {
    $company = Distributor::factory()->create(['brand' => 'PRAN']);
    $operator = User::factory()->operator($company)->create();

    $this->actingAs($operator)->get(route('operator.dashboard'))->assertOk()->assertSee('PRAN employee');
});

test('an open task nobody has started follows the machine to the newly chosen operator', function () {
    [$owner, $rahim, $karim, $machine] = manualNoticeSetup();
    $this->actingAs($owner)->post(route('company.restock.notice', $machine));
    expect(RestockTask::firstOrFail()->operator_id)->toBe($rahim->id);
    $karimNotices = $karim->notifications()->count();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine), ['operator_id' => $karim->id])->assertSessionHas('success');

    expect(RestockTask::count())->toBe(1)->and(RestockTask::firstOrFail()->operator_id)->toBe($karim->id)
        ->and($karim->notifications()->count())->toBe($karimNotices + 1);
    $this->actingAs($karim)->get(route('operator.tasks.index'))->assertOk()->assertSee($machine->code);
});

test('a task the previous operator already started is not taken away mid-visit', function () {
    [$owner, $rahim, $karim, $machine] = manualNoticeSetup();
    $this->actingAs($owner)->post(route('company.restock.notice', $machine));
    RestockTask::firstOrFail()->forceFill(['status' => TaskStatus::InProgress])->save();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine), ['operator_id' => $karim->id])->assertSessionHas('warning');

    expect($machine->fresh()->assigned_operator_id)->toBe($rahim->id)->and(RestockTask::firstOrFail()->operator_id)->toBe($rahim->id);
});
