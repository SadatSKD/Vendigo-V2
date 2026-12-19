<?php

use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\StockEntry;
use App\Models\User;

function refillSetup(): array
{
    $company = Distributor::factory()->create();
    $owner = User::factory()->distributor()->create(['distributor_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);
    $operator = User::factory()->operator($company)->create();
    $machine = Machine::factory()->active($company)->create(['operational_status' => 'out_of_stock', 'assigned_operator_id' => $operator->id]);
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    $slots = [
        MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 0]),
        MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A2', 'product_id' => $product->id, 'capacity' => 8, 'current_qty' => 3]),
        MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A3', 'product_id' => $product->id, 'capacity' => 6, 'current_qty' => 6]),
        MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'B1', 'product_id' => null, 'capacity' => 5, 'current_qty' => 0]),
    ];

    return [$owner, $operator, $machine, $slots];
}

test('the operator fills every slot that has a product to its capacity in one click, each change logged', function () {
    [, $operator, $machine, $slots] = refillSetup();

    $this->actingAs($operator)->post(route('operator.stock.refill', $machine))
        ->assertRedirect(route('operator.stock.show', $machine))->assertSessionHas('status');

    expect($slots[0]->fresh()->current_qty)->toBe(10)->and($slots[1]->fresh()->current_qty)->toBe(8)->and($slots[2]->fresh()->current_qty)->toBe(6)
        ->and($slots[3]->fresh()->current_qty)->toBe(0); // a slot with no product stays empty
    expect(StockEntry::where('machine_id', $machine->id)->count())->toBe(2); // the already-full slot is left alone
    expect($machine->fresh()->operational_status->value)->toBe('normal');
    $this->assertDatabaseHas('audit_logs', ['action' => 'stock.refill_all']);
});

test('refilling a full machine says so and changes nothing, and the admin can refill too', function () {
    [, $operator, $machine] = refillSetup();
    $this->actingAs($operator)->post(route('operator.stock.refill', $machine));

    $this->actingAs($operator)->post(route('operator.stock.refill', $machine))->assertSessionHas('status', 'Every slot with a product is already full.');
    expect(StockEntry::where('machine_id', $machine->id)->count())->toBe(2);

    $this->actingAs(User::factory()->admin()->create())->post(route('admin.stock.refill', $machine))->assertRedirect();
});

test('the company cannot refill or set stock, but sees a read-only page with the restock notice button', function () {
    [$owner, , $machine] = refillSetup();

    $this->actingAs($owner)->post('/company/machines/'.$machine->code.'/stock/refill-all')->assertNotFound();
    $this->actingAs($owner)->get(route('company.stock.show', $machine))->assertOk()
        ->assertSee('Send restock notice to operator')->assertDontSee('Refill all to capacity')->assertDontSee('Update stock');
});

test('an unassigned operator and another company are refused', function () {
    [, , $machine] = refillSetup();
    [, $otherOperator] = refillSetup();
    $unassigned = User::factory()->operator(Distributor::find($machine->distributor_id))->create();

    $this->actingAs($unassigned)->post(route('operator.stock.refill', $machine))->assertForbidden();
    $this->actingAs($otherOperator)->post(route('operator.stock.refill', $machine))->assertStatus(404);
    expect(StockEntry::where('machine_id', $machine->id)->count())->toBe(0);
});
