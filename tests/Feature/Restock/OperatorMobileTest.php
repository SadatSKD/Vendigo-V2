<?php

use App\Enums\TaskStatus;
use App\Events\RestockNoticeCreated;
use App\Events\TaskUpdated;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Replenisher;
use App\Models\RestockTask;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function noticeSetup(bool $withOperator = true): array
{
    $company = Replenisher::factory()->create();
    $owner = User::factory()->replenisher()->create(['replenisher_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);
    $operator = User::factory()->operator()->create(['replenisher_id' => $company->id]);
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => $withOperator ? $operator->id : null]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => Product::factory()->create(['replenisher_id' => $company->id])->id, 'capacity' => 10, 'current_qty' => 1]);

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
    $other = User::factory()->replenisher()->create(['replenisher_id' => Replenisher::factory()->create()->id]);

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
    $stranger = User::factory()->operator()->create(['replenisher_id' => $machine->replenisher_id]);
    auth()->forgetGuards();

    $this->actingAs($stranger)->get(route('operator.tasks.show', $task))->assertForbidden();
    $this->post(route('operator.tasks.collect', [$task, $task->items->first()]))->assertForbidden();
});
