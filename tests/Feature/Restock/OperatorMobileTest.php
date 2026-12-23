<?php

use App\Enums\TaskStatus;
use App\Events\RestockNoticeCreated;
use App\Events\TaskUpdated;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Distributor;
use App\Models\RestockTask;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function noticeSetup(bool $withOperator = true): array
{
    $company = Distributor::factory()->create();
    $owner = User::factory()->distributor()->create(['distributor_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);
    $operator = User::factory()->operator()->create(['distributor_id' => $company->id]);
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => $withOperator ? $operator->id : null]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => Product::factory()->create(['distributor_id' => $company->id])->id, 'capacity' => 10, 'current_qty' => 1]);

    return [$owner, $operator, $machine, $slot];
}

test('pressing Restock notice creates a task, hands it to the machine operator and broadcasts live', function () {
    Event::fake([RestockNoticeCreated::class, TaskUpdated::class]);
    [$owner, $operator, $machine] = noticeSetup();

    $this->actingAs($owner)->post(route('company.restock.notice', $machine))->assertRedirect();

    $task = RestockTask::firstOrFail();
    expect($task->operator_id)->toBe($operator->id)->and($task->items)->toHaveCount(1)->and($task->items->first()->suggested_qty)->toBe(9);
    Event::assertDispatched(RestockNoticeCreated::class);
    Event::assertDispatched(TaskUpdated::class);
    expect($operator->notifications()->count())->toBe(1);
});

test('with no operator assigned the task waits and the owner is told', function () {
    [$owner, , $machine] = noticeSetup(false);

    $this->actingAs($owner)->post(route('company.restock.notice', $machine));

    expect(RestockTask::firstOrFail()->operator_id)->toBeNull()->and($owner->notifications()->where('type', 'like', '%')->get()->pluck('data.title')->contains('Restock task needs an operator'))->toBeTrue();
});

test('another company cannot press the notice button on this machine', function () {
    [, , $machine] = noticeSetup();
    $other = User::factory()->distributor()->create(['distributor_id' => Distributor::factory()->create()->id]);

    $this->actingAs($other)->post(route('company.restock.notice', $machine))->assertNotFound();
});

test('operator collects every item, completes with actual quantities and the machine is restocked', function () {
    [$owner, $operator, $machine, $slot] = noticeSetup();
    $this->actingAs($owner)->post(route('company.restock.notice', $machine));
    $task = RestockTask::firstOrFail();
    auth()->forgetGuards();

    $this->actingAs($operator)->get(route('operator.tasks.show', $task))->assertOk()->assertSee('Navigate');
    $this->post(route('operator.tasks.collect', [$task, $task->items->first()]))->assertRedirect();
    expect($task->refresh()->status)->toBe(TaskStatus::InProgress);

    $this->get(route('operator.tasks.show', $task))->assertSee('Actually loaded');
    $this->post(route('operator.tasks.complete', $task), ['quantities' => [$task->items->first()->id => 9]])->assertRedirect();

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)->and($slot->refresh()->current_qty)->toBe(10)->and($task->replenishment()->count())->toBe(1);
    expect($owner->notifications()->count())->toBeGreaterThan(0);
});

test('an operator cannot open or collect another operator\'s task', function () {
    [$owner, , $machine] = noticeSetup();
    $this->actingAs($owner)->post(route('company.restock.notice', $machine));
    $task = RestockTask::firstOrFail();
    $stranger = User::factory()->operator()->create(['distributor_id' => $machine->distributor_id]);
    auth()->forgetGuards();

    $this->actingAs($stranger)->get(route('operator.tasks.show', $task))->assertForbidden();
    $this->post(route('operator.tasks.collect', [$task, $task->items->first()]))->assertForbidden();
});

test('one Collect all button marks every item collected and starts the task', function () {
    [$owner, $operator, $machine] = noticeSetup();
    \App\Models\MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A2', 'product_id' => $machine->slots()->first()->product_id, 'capacity' => 10, 'current_qty' => 2]);
    $this->actingAs($owner)->post(route('company.restock.notice', $machine))->assertRedirect();
    $task = RestockTask::firstOrFail();
    expect($task->items)->toHaveCount(2)->and($task->status)->toBe(TaskStatus::Pending);

    $this->actingAs($operator)->get(route('operator.tasks.show', $task))->assertSee('Collect all (2 items)');
    $this->actingAs($operator)->post(route('operator.tasks.collect_all', $task))->assertRedirect();

    $task->refresh();
    expect($task->status)->toBe(TaskStatus::InProgress)->and($task->items->every(fn ($i) => $i->collected_at !== null))->toBeTrue();
    $this->actingAs($operator)->get(route('operator.tasks.show', $task))->assertDontSee('Collect all')->assertSee('Done: update stock');
});

test('only the assigned operator can use Collect all', function () {
    [$owner, , $machine] = noticeSetup();
    $this->actingAs($owner)->post(route('company.restock.notice', $machine));
    $task = RestockTask::firstOrFail();
    $other = User::factory()->operator(Distributor::find($machine->distributor_id))->create();

    $this->actingAs($other)->post(route('operator.tasks.collect_all', $task))->assertForbidden();
    expect($task->items()->whereNotNull('collected_at')->count())->toBe(0);
});
