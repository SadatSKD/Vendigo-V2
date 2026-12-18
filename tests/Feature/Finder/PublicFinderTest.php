<?php

use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\Replenisher;
use App\Models\User;

function finderMachine(array $slot = []): Machine
{
    $company = Replenisher::factory()->create(['brand' => 'PRAN']);
    $machine = Machine::factory()->active($company)->create(['name' => 'BUET Cafeteria']);
    $product = Product::factory()->create(['replenisher_id' => $company->id, 'name' => 'Mango Drink', 'unit_price' => 25]);
    MachineSlot::factory()->create($slot + ['machine_id' => $machine->id, 'product_id' => $product->id, 'current_qty' => 7, 'capacity' => 10]);

    return $machine;
}

test('a guest can open the finder without logging in', function () {
    finderMachine();

    $this->get(route('finder.index'))->assertOk()->assertSee('Find a machine')->assertSee('Available to buy from')->assertDontSee('Not built yet');
});

test('the finder also opens for logged-in users of every role', function () {
    foreach ([User::factory()->admin(), User::factory()->replenisher(), User::factory()] as $user) {
        $this->actingAs($user->create())->get(route('finder.index'))->assertOk();
    }
});

test('the public data the finder uses has products and prices but no sales or exact stock', function () {
    finderMachine();

    $json = $this->getJson(route('api.public.machines'))->assertOk()->json('data.0');

    expect($json['brand'])->toBe('PRAN')->and($json['products'][0])->toMatchArray(['name' => 'Mango Drink', 'price' => 25.0, 'in_stock' => true]);
    $flat = json_encode($json);
    foreach (['current_qty', 'quantity', 'capacity', 'sales', 'revenue', 'api_token', 'replenisher_id'] as $secret) {
        expect($flat)->not->toContain($secret);
    }
});

test('a sold-out product is flagged but the count is never exposed', function () {
    finderMachine(['current_qty' => 0]);

    $product = $this->getJson(route('api.public.machines'))->json('data.0.products.0');

    expect($product['in_stock'])->toBeFalse()->and($product)->not->toHaveKey('quantity');
});

test('retired machines never appear on the finder', function () {
    $machine = finderMachine();
    $machine->forceFill(['lifecycle' => 'retired'])->save();

    expect($this->getJson(route('api.public.machines'))->json('data'))->toBeEmpty();
});
