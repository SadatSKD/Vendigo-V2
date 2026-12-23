<?php

use App\Enums\OperationalStatus;
use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\User;
use App\Notifications\VendigoNotification;
use Illuminate\Support\Facades\Notification;

function member2StockFixture(): array
{
    $company = Distributor::factory()->create();
    $operator = User::factory()->operator($company)->create();
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => $operator->id]);
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'slot_code' => 'A1', 'capacity' => 10, 'current_qty' => 5]);

    return [$company, $operator, $machine, $slot];
}
test('member2 admin can update stock and see history', function () {
    [$company, $operator, $machine, $slot] = member2StockFixture();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('admin.stock.update', $machine), ['slot_code' => 'A1', 'quantity' => 8])->assertRedirect();
    expect($slot->refresh()->current_qty)->toBe(8);
    $this->assertDatabaseHas('stock_entries', ['machine_slot_id' => $slot->id, 'qty_before' => 5, 'qty_after' => 8, 'recorded_by' => $admin->id, 'source' => 'manual']);
    $this->get(route('admin.stock.show', $machine))->assertOk()->assertSee('Stock history');
});
test('the assigned operator updates stock; the company cannot set quantities itself', function () {
    [$company, $operator, $machine, $slot] = member2StockFixture();
    // The company has no stock-write route: it sends a restock notice and its operator does the counting.
    $this->actingAs($company->owner)->post('/company/machines/'.$machine->code.'/stock', ['slot_code' => 'A1', 'quantity' => 7])->assertStatus(405);
    $this->actingAs($company->owner)->post('/company/machines/'.$machine->code.'/stock/refill-all')->assertStatus(404);
    expect($slot->refresh()->current_qty)->toBe(5);
    $this->actingAs($operator)->post(route('operator.stock.update', $machine), ['slot_code' => 'A1', 'quantity' => 9])->assertRedirect();
    expect($slot->refresh()->current_qty)->toBe(9);
});
test('member2 stock rejects invalid quantities', function () {
    [$company, $operator, $machine, $slot] = member2StockFixture();
    $this->actingAs($operator);
    foreach ([-1, 11, 1.5] as $qty) {
        $this->postJson(route('operator.stock.update', $machine), ['slot_code' => 'A1', 'quantity' => $qty])->assertUnprocessable();
    }
    expect($slot->refresh()->current_qty)->toBe(5);
});
test('member2 rejects other company and unassigned operator and public user', function () {
    [$company, $operator, $machine, $slot] = member2StockFixture();
    $other = Distributor::factory()->create();
    $unassigned = User::factory()->operator($company)->create();
    $this->actingAs($other->owner)->getJson(route('company.stock.show', $machine))->assertNotFound();
    $this->actingAs($unassigned)->postJson(route('operator.stock.update', $machine), ['slot_code' => 'A1', 'quantity' => 1])->assertForbidden();
    $this->actingAs(User::factory()->create())->postJson(route('admin.stock.update', $machine), ['slot_code' => 'A1', 'quantity' => 1])->assertForbidden();
    expect($slot->refresh()->current_qty)->toBe(5);
});
test('member2 machine report requires token and is atomic', function () {
    [$company, $operator, $machine, $slot] = member2StockFixture();
    $url = '/api/v1/machines/'.$machine->code.'/stock';
    $headers = ['X-Machine-Token' => $machine->issueApiToken()];
    $this->postJson($url, ['slots' => [['slot_code' => 'A1', 'quantity' => 8]]])->assertUnauthorized();
    $this->postJson($url, ['slots' => [['slot_code' => 'A1', 'quantity' => 8], ['slot_code' => 'BAD', 'quantity' => 1]]], $headers)->assertUnprocessable();
    expect($slot->refresh()->current_qty)->toBe(5);
    $this->postJson($url, ['slots' => [['slot_code' => 'A1', 'quantity' => 8]]], $headers)->assertOk()->assertJsonPath('data.slots.0.quantity', 8);
    expect($slot->refresh()->current_qty)->toBe(8);
    $this->assertDatabaseHas('stock_entries', ['machine_slot_id' => $slot->id, 'qty_after' => 8, 'source' => 'api']);
});

test('manual stock entry notifies the company owner when stock falls below threshold', function () {
    Notification::fake();
    [$company, $operator, $machine, $slot] = member2StockFixture();
    $machine->forceFill(['operational_status' => OperationalStatus::Normal, 'last_reported_at' => now(), 'low_stock_threshold' => 3])->save();
    $slot->forceFill(['low_stock_threshold' => 3])->save();
    $this->actingAs($operator)->post(route('operator.stock.update', $machine), ['slot_code' => 'A1', 'quantity' => 2])->assertSessionHasNoErrors()->assertRedirect();
    expect($slot->refresh()->current_qty)->toBe(2);
    Notification::assertSentTo($company->owner, VendigoNotification::class,
        fn ($n) => $n->type === 'machine.needs_restocking' && $n->email);
});
