<?php

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

test('the admin machine list shows every machine with company, status and stock', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $live = Machine::factory()->active($company)->create(['name' => 'Gulshan Test Machine']);
    MachineSlot::factory()->create(['machine_id' => $live->id, 'capacity' => 10, 'current_qty' => 4]);
    $pool = Machine::factory()->available()->create(['name' => 'Pool Machine']);

    $this->get(route('admin.machines.index'))->assertOk()
        ->assertSee('Gulshan Test Machine')->assertSee($company->brand)->assertSee('4/10 units')
        ->assertSee('Pool Machine')->assertDontSee('Not built yet');
});

test('the list filters by search, lifecycle, status and company', function () {
    $a = User::factory()->replenisher()->create()->ownedReplenisher;
    $b = User::factory()->replenisher()->create()->ownedReplenisher;
    Machine::factory()->active($a)->create(['name' => 'Alpha Campus']);
    Machine::factory()->offline(30, $b)->create(['name' => 'Beta Campus']);
    Machine::factory()->available()->create(['name' => 'Gamma Pool']);

    $this->get(route('admin.machines.index', ['q' => 'alpha']))->assertSee('Alpha Campus')->assertDontSee('Beta Campus')->assertDontSee('Gamma Pool');
    $this->get(route('admin.machines.index', ['company' => $b->id]))->assertSee('Beta Campus')->assertDontSee('Alpha Campus');
    $this->get(route('admin.machines.index', ['status' => 'offline']))->assertSee('Beta Campus')->assertDontSee('Alpha Campus');
    $this->get(route('admin.machines.index', ['lifecycle' => 'available']))->assertSee('Gamma Pool')->assertDontSee('Beta Campus');
    $this->get(route('admin.machines.index', ['q' => 'nothing-matches-this']))->assertSee('No machines match');
});

test('bad filter values are rejected, not run', function () {
    $this->get(route('admin.machines.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
});

test('only admins can open the list', function () {
    auth()->logout();
    $this->actingAs(User::factory()->replenisher()->create())->get(route('admin.machines.index'))->assertForbidden();
});
