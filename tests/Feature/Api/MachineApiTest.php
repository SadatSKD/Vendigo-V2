<?php

use App\Enums\OperationalStatus;
use App\Events\SaleRecorded;
use App\Events\StockChanged;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Distributor;
use App\Models\Sale;
use Illuminate\Support\Facades\Event;

function apiMachine(int $qty = 5, ?string $state = 'active'): array
{
    $company = Distributor::factory()->create();
    $machine = Machine::factory()->{$state}($company)->create(['code' => 'VND-8001']);
    $product = Product::factory()->create(['distributor_id' => $company->id, 'unit_price' => 25]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => $qty]);

    return [$machine, $slot, $product];
}

const SIM = ['X-Simulator-Key' => 'demo-simulator-key'];

beforeEach(fn () => config(['vendigo.simulator.key' => 'demo-simulator-key']));

test('a purchase records the sale, lowers stock and returns 201', function () {
    [$machine, $slot] = apiMachine(5);
    Event::fake([SaleRecorded::class, StockChanged::class]);

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], SIM)
        ->assertCreated()->assertJsonPath('data.remaining', 4)->assertJsonPath('data.total', '25.00');

    expect($slot->refresh()->current_qty)->toBe(4);
    $this->assertDatabaseHas('sales', ['machine_id' => $machine->id, 'quantity' => 1, 'source' => 'simulator']);
    $this->assertDatabaseHas('stock_entries', ['machine_slot_id' => $slot->id, 'qty_before' => 5, 'qty_after' => 4, 'source' => 'sale']);
    Event::assertDispatched(SaleRecorded::class);
    Event::assertDispatched(StockChanged::class);
});

test('buying the last item flips the machine to out of stock', function () {
    [$machine] = apiMachine(1);

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], SIM)->assertCreated()->assertJsonPath('data.remaining', 0);

    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::OutOfStock);
});

test('a sold-out slot gives 409', function () {
    apiMachine(0);

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], SIM)->assertStatus(409)->assertJsonPath('error.code', 'out_of_stock');
});

test('an unknown slot gives 404', function () {
    apiMachine();

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'Z9'], SIM)->assertNotFound()->assertJsonPath('error.code', 'slot_not_found');
});

test('a machine that is not in service gives 423', function () {
    apiMachine(5, 'suspended');

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], SIM)->assertStatus(423)->assertJsonPath('error.code', 'machine_unavailable');
});

test('an unknown machine gives 404 and a missing key 401', function () {
    apiMachine();

    $this->postJson('/api/v1/machines/VND-0000/purchase', ['slot_code' => 'A1'], SIM)->assertNotFound();
    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'])->assertUnauthorized();
    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], ['X-Simulator-Key' => 'wrong'])->assertUnauthorized();
});

test('the simulator key is refused in production', function () {
    apiMachine();
    app()->detectEnvironment(fn () => 'production');

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], SIM)->assertUnauthorized();
});

test('a real machine authenticates with its token, and a wrong token is refused', function () {
    [$machine, $slot] = apiMachine(3);
    $token = $machine->issueApiToken();

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], ['X-Machine-Token' => $token])->assertCreated();
    $this->assertDatabaseHas('sales', ['machine_id' => $machine->id, 'source' => 'machine']);
    $this->postJson('/api/v1/machines/VND-8001/purchase', ['slot_code' => 'A1'], ['X-Machine-Token' => 'nope'])->assertUnauthorized();
    expect($machine->refresh()->api_token_hash)->not->toBe($token);
});

test('show lists slots with product, price and quantity', function () {
    apiMachine(7);

    $this->getJson('/api/v1/machines/VND-8001', SIM)->assertOk()->assertJsonPath('data.code', 'VND-8001')
        ->assertJsonPath('data.slots.0.slot_code', 'A1')->assertJsonPath('data.slots.0.quantity', 7)->assertJsonPath('data.slots.0.product.price', '25.00');
});

test('heartbeat touches last_reported_at', function () {
    [$machine] = apiMachine();
    $machine->forceFill(['last_reported_at' => now()->subDay()])->save();

    $this->postJson('/api/v1/machines/VND-8001/heartbeat', [], SIM)->assertOk();

    expect($machine->refresh()->last_reported_at->isToday())->toBeTrue();
});

test('the stock report is token-only and validates an empty report', function () {
    [$machine] = apiMachine();

    $this->postJson('/api/v1/machines/VND-8001/stock', ['slots' => []], SIM)->assertUnauthorized();
    $this->postJson('/api/v1/machines/VND-8001/stock', ['slots' => []], ['X-Machine-Token' => $machine->issueApiToken()])->assertUnprocessable();
});

test('machines are limited to 60 requests a minute', function () {
    apiMachine();

    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/machines/VND-8001', SIM)->assertOk();
    }
    $this->getJson('/api/v1/machines/VND-8001', SIM)->assertStatus(429);
});

test('a cart buys several slots in one purchase', function () {
    [$machine, $a1, $product] = apiMachine(5);
    $b1 = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'B1', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 4]);

    $response = $this->postJson('/api/v1/machines/VND-8001/purchase', ['items' => [['slot_code' => 'A1', 'quantity' => 2], ['slot_code' => 'B1']]], SIM)->assertCreated();

    expect((float) $response->json('data.total'))->toBe(75.0)->and($response->json('data.items'))->toHaveCount(2);
    expect($a1->refresh()->current_qty)->toBe(3)->and($b1->refresh()->current_qty)->toBe(3)->and(Sale::withoutTenancy()->count())->toBe(2);
});

test('a cart with one sold-out slot changes nothing at all', function () {
    [$machine, $a1, $product] = apiMachine(5);
    $b1 = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'B1', 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 0]);

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['items' => [['slot_code' => 'A1'], ['slot_code' => 'B1']]], SIM)->assertStatus(409);

    expect($a1->refresh()->current_qty)->toBe(5)->and(Sale::withoutTenancy()->count())->toBe(0);
});

test('the same slot twice in a cart is refused', function () {
    apiMachine(5);

    $this->postJson('/api/v1/machines/VND-8001/purchase', ['items' => [['slot_code' => 'A1'], ['slot_code' => 'A1']]], SIM)->assertStatus(422);
});
