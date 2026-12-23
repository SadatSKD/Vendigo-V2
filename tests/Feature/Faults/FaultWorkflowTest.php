<?php

use App\Enums\FaultStatus;
use App\Enums\FaultType;
use App\Enums\UserStatus;
use App\Events\FaultUpdated;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\User;
use App\Modules\Faults\Actions\FaultWorkflow;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

/** M1-3 Fault handling workflow: Reported -> Assigned -> Resolved -> Closed, plus Escalate · Member 1 · Eeshan */
beforeEach(function () {
    $this->owner = User::factory()->distributor()->create();
    $this->company = $this->owner->ownedDistributor;
    $this->operator = User::factory()->operator($this->company)->create(['name' => 'Rahim Uddin']);
    $this->admin = User::factory()->admin()->create();
    $this->machine = Machine::factory()->active($this->company)->create(['code' => 'VND-0800']);
    $this->reporter = User::factory()->create();
    $this->fault = Fault::factory()->ofType(FaultType::Jam)->reportedBy($this->reporter)->create([
        'machine_id' => $this->machine->id, 'distributor_id' => $this->company->id, 'description' => 'A2 coil is jammed solid.',
    ]);
});

function m1Notes(User $user, string $type): int
{
    return $user->notifications()->where('data->type', $type)->count();
}

test('the full happy path: company assigns, operator resolves with notes, company closes', function () {
    Event::fake([FaultUpdated::class]);

    $this->actingAs($this->owner)->get(route('faults.show', $this->fault))->assertOk()->assertSee('Assign an operator')->assertSee('Rahim Uddin');
    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $this->operator->id])->assertSessionHasNoErrors();
    expect($this->fault->refresh())->status->toBe(FaultStatus::Assigned)->assigned_to->toBe($this->operator->id)
        ->and(m1Notes($this->operator, 'fault.assigned'))->toBe(1);

    $this->actingAs($this->operator)->get(route('operator.faults.index'))->assertSee('A2 coil is jammed solid.');
    $this->actingAs($this->operator)->get(route('faults.show', $this->fault))->assertOk()->assertSee('Mark as resolved')->assertDontSee('Close fault');
    $this->actingAs($this->operator)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Removed a bent can, test vend OK.'])->assertSessionHasNoErrors();
    expect($this->fault->refresh())->status->toBe(FaultStatus::Resolved)->resolution_notes->toBe('Removed a bent can, test vend OK.')->resolved_at->not->toBeNull()
        ->and(m1Notes($this->owner, 'fault.resolved'))->toBe(1)
        ->and(m1Notes($this->reporter, 'fault.update'))->toBe(1);

    $this->actingAs($this->owner)->post(route('faults.close', $this->fault))->assertSessionHasNoErrors();
    expect($this->fault->refresh())->status->toBe(FaultStatus::Closed)->closed_by->toBe($this->owner->id)->closed_at->not->toBeNull()
        ->and(m1Notes($this->reporter, 'fault.update'))->toBe(2);

    foreach (['fault.assigned', 'fault.resolved', 'fault.closed'] as $action) {
        $this->assertDatabaseHas('audit_logs', ['action' => $action, 'subject_id' => $this->fault->id]);
    }
    Event::assertDispatchedTimes(FaultUpdated::class, 3);
});

test('invalid transitions are refused: close before resolve, resolve twice, assign after closing', function () {
    $this->actingAs($this->owner)->post(route('faults.close', $this->fault))->assertSessionHasErrors('status');
    expect($this->fault->refresh()->status)->toBe(FaultStatus::Reported);

    $this->actingAs($this->owner)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Fixed it myself.'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Fixed it again.'])->assertSessionHasErrors('status');
    $this->actingAs($this->owner)->post(route('faults.close', $this->fault));
    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $this->operator->id])->assertSessionHasErrors('status');

    expect($this->fault->refresh())->status->toBe(FaultStatus::Closed)->assigned_to->toBeNull();
});

test('resolving needs notes', function () {
    $this->actingAs($this->owner)->post(route('faults.resolve', $this->fault), ['resolution_notes' => ''])->assertSessionHasErrors('resolution_notes');

    expect($this->fault->refresh()->status)->toBe(FaultStatus::Reported);
});

test('only an active operator of the same company can be assigned, and only to minor faults', function () {
    $outsider = User::factory()->operator()->create();
    $inactive = User::factory()->operator($this->company)->create(['status' => UserStatus::Inactive]);
    $hardware = Fault::factory()->ofType(FaultType::Power)->escalated()->create(['machine_id' => $this->machine->id, 'distributor_id' => $this->company->id]);

    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $outsider->id])->assertSessionHasErrors('operator_id');
    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $inactive->id])->assertSessionHasErrors('operator_id');
    $this->actingAs($this->owner)->post(route('faults.assign', $hardware), ['operator_id' => $this->operator->id])->assertSessionHasErrors('status');

    expect($this->fault->refresh()->assigned_to)->toBeNull()->and($hardware->refresh()->assigned_to)->toBeNull();
});

test('an operator escalates a fault to Vendigo; only the admin then resolves and closes it', function () {
    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $this->operator->id]);

    $this->actingAs($this->operator)->post(route('faults.escalate', $this->fault), ['reason' => 'Motor smells burnt'])->assertSessionHasNoErrors();
    expect($this->fault->refresh())->status->toBe(FaultStatus::Escalated)->escalated_at->not->toBeNull()
        ->and(m1Notes($this->admin, 'fault.escalated'))->toBe(1);

    $this->actingAs($this->operator)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Tried again.'])->assertForbidden();
    $this->actingAs($this->owner)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Tried again.'])->assertForbidden();

    $this->actingAs($this->admin)->get(route('faults.show', $this->fault))->assertOk()->assertSee('Mark as resolved');
    $this->actingAs($this->admin)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Technician replaced the motor.'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('faults.close', $this->fault))->assertForbidden(); // Vendigo closes what it handled
    $this->actingAs($this->admin)->post(route('faults.close', $this->fault))->assertSessionHasNoErrors();

    expect($this->fault->refresh()->status)->toBe(FaultStatus::Closed)->and(m1Notes($this->owner, 'fault.resolved'))->toBe(1);
    $this->assertDatabaseHas('audit_logs', ['action' => 'fault.escalated', 'subject_id' => $this->fault->id]);
});

test('an operator cannot assign or close, and cannot touch a fault that is not theirs', function () {
    $colleague = User::factory()->operator($this->company)->create();
    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $this->operator->id]);

    $this->actingAs($this->operator)->post(route('faults.assign', $this->fault), ['operator_id' => $colleague->id])->assertForbidden();
    $this->actingAs($colleague)->get(route('faults.show', $this->fault))->assertForbidden();
    $this->actingAs($colleague)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Not mine but ok.'])->assertForbidden();

    $this->actingAs($this->operator)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Cleared it.']);
    $this->actingAs($this->operator)->post(route('faults.close', $this->fault))->assertForbidden();

    expect($this->fault->refresh())->status->toBe(FaultStatus::Resolved)->assigned_to->toBe($this->operator->id);
});

test("tenant isolation: another company cannot see or move this company's fault", function () {
    $other = User::factory()->distributor()->create();

    $this->actingAs($other)->get(route('company.faults.index'))->assertDontSee('A2 coil is jammed solid.');
    $this->actingAs($other)->get(route('faults.show', $this->fault))->assertNotFound();
    $this->actingAs($other)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Sneaky fix.'])->assertNotFound();
    $this->actingAs($other)->post(route('faults.close', $this->fault))->assertNotFound();

    expect($this->fault->refresh()->status)->toBe(FaultStatus::Reported);
});

test('a reporter can follow their own fault but cannot move it', function () {
    $this->actingAs($this->reporter)->get(route('faults.show', $this->fault))->assertOk()->assertSee('Waiting for the company');
    $this->actingAs($this->reporter)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'I fixed it.'])->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('faults.show', $this->fault))->assertForbidden();
});

test('two people acting on the same fault at once: the second, stale click is refused', function () {
    $stale = Fault::find($this->fault->id); // page opened by the company...
    $this->actingAs($this->admin)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Vendigo fixed it first.']); // ...meanwhile

    expect(fn () => app(FaultWorkflow::class)->assign($stale, $this->operator, $this->owner))
        ->toThrow(ValidationException::class);
    expect($this->fault->refresh())->status->toBe(FaultStatus::Resolved)->assigned_to->toBeNull();
});

test('after the operator resolves, the open company page offers Close without a reload (action buttons are live)', function () {
    $this->actingAs($this->owner)->post(route('faults.assign', $this->fault), ['operator_id' => $this->operator->id]);
    $this->actingAs($this->operator)->post(route('faults.resolve', $this->fault), ['resolution_notes' => 'Cleared the jam.']);

    $html = $this->actingAs($this->owner)->get(route('faults.show', $this->fault))->assertOk()->assertSee('Close fault')->getContent();
    // The buttons sit in their own [data-live] region (live.js re-renders it when they change), not in a data-no-live one.
    expect($html)->toMatch('/<div class="space-y-6 lg:col-span-2" data-live>.*?Close fault/s');
});
