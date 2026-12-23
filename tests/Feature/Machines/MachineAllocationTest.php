<?php

use App\Enums\AllocationStatus;
use App\Enums\DistributorStatus;
use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Models\Machine;
use App\Models\MachineAllocation;
use App\Models\User;

/** M1-1 Allocation (admin gives a pool machine to a company) and "My machines" tenancy · Member 1 · Eeshan */
beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->owner = User::factory()->distributor()->create();
    $this->company = $this->owner->ownedDistributor;
});

test('allocating without a waiver reserves the machine until the fee is paid', function () {
    $machine = Machine::factory()->available()->create();

    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $machine), ['distributor_id' => $this->company->id])
        ->assertRedirect()->assertSessionHasNoErrors();

    $allocation = MachineAllocation::withoutTenancy()->where('machine_id', $machine->id)->firstOrFail();
    expect($machine->refresh())->lifecycle->toBe(MachineLifecycle::Reserved)->distributor_id->toBe($this->company->id)->operational_status->toBeNull()
        ->and($allocation)->status->toBe(AllocationStatus::PendingPayment)->fee_waived->toBeFalse()->valid_until->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.allocated', 'subject_id' => $machine->id]);
    expect($this->owner->notifications()->where('data->type', 'machine.allocated')->exists())->toBeTrue();

    // BR-4: a reserved machine does not sell.
    $this->postJson("/api/v1/machines/{$machine->code}/purchase", ['slot_code' => 'A1'], ['X-Simulator-Key' => config('vendigo.simulator.key')])->assertStatus(423);
});

test('allocating with the fee waived makes the machine active at once for the authority period', function () {
    $machine = Machine::factory()->available()->create();

    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $machine), ['distributor_id' => $this->company->id, 'fee_waived' => '1']);

    $allocation = MachineAllocation::withoutTenancy()->where('machine_id', $machine->id)->firstOrFail();
    expect($machine->refresh())->lifecycle->toBe(MachineLifecycle::Active)->operational_status->toBe(OperationalStatus::Normal)
        ->and($allocation)->status->toBe(AllocationStatus::Active)->fee_waived->toBeTrue()
        ->and($allocation->valid_until->isSameDay(now()->addMonths(12)))->toBeTrue();
});

test('only approved companies and only pool machines can be allocated', function () {
    $pending = User::factory()->distributor(DistributorStatus::Pending)->create()->ownedDistributor;
    $pool = Machine::factory()->available()->create();
    $taken = Machine::factory()->active($this->company)->create();

    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $pool), ['distributor_id' => $pending->id])->assertSessionHasErrors('distributor_id');
    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $taken), ['distributor_id' => $this->company->id])->assertSessionHasErrors('distributor_id');
    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $pool), [])->assertSessionHasErrors('distributor_id');

    expect(MachineAllocation::withoutTenancy()->count())->toBe(0)->and($pool->refresh()->lifecycle)->toBe(MachineLifecycle::Available);
});

test('an unpaid manual allocation can be released back to the pool', function () {
    $machine = Machine::factory()->available()->create();
    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $machine), ['distributor_id' => $this->company->id]);

    $this->actingAs($this->admin)->post(route('admin.machines.release', $machine))->assertSessionHasNoErrors();

    expect($machine->refresh())->lifecycle->toBe(MachineLifecycle::Available)->distributor_id->toBeNull()
        ->and(MachineAllocation::withoutTenancy()->first()->status)->toBe(AllocationStatus::Ended);
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.allocation_released']);
});

test('an active machine cannot be released', function () {
    $machine = Machine::factory()->available()->create();
    $this->actingAs($this->admin)->post(route('admin.machines.allocate', $machine), ['distributor_id' => $this->company->id, 'fee_waived' => '1']);

    $this->actingAs($this->admin)->post(route('admin.machines.release', $machine))->assertSessionHasErrors('machine');

    expect($machine->refresh()->lifecycle)->toBe(MachineLifecycle::Active);
});

test("a distributor's My machines never lists another company's machine", function () {
    $other = User::factory()->distributor()->create()->ownedDistributor;
    Machine::factory()->active($this->company)->create(['name' => 'Ours Gulshan']);
    Machine::factory()->reserved($this->company)->create(['name' => 'Ours Reserved']);
    Machine::factory()->active($other)->create(['name' => 'Theirs Banani']);
    Machine::factory()->available()->create(['name' => 'Pool Mirpur']);

    $this->actingAs($this->owner)->get(route('company.machines.index'))->assertOk()
        ->assertSee('Ours Gulshan')->assertSee('Ours Reserved')->assertSee('Reserved')
        ->assertDontSee('Theirs Banani')->assertDontSee('Pool Mirpur');
});
