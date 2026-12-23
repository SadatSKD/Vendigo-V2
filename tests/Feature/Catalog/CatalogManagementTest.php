<?php

use App\Events\CatalogChanged;
use App\Events\MachineUpdated;
use App\Models\Distributor;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function catalogCompany(): array
{
    $company = Distributor::factory()->create();
    $owner = User::factory()->distributor()->create(['distributor_id' => $company->id]);
    $company->update(['owner_user_id' => $owner->id]);
    $machine = Machine::factory()->active($company)->create();

    return [$owner, $company, $machine];
}

test('a company creates a product and it lands in its own catalog', function () {
    [$owner, $company] = catalogCompany();
    Event::fake([CatalogChanged::class]);

    $this->actingAs($owner)->post(route('company.products.store'), ['name' => 'Mango Drink', 'category' => 'Drink', 'sku' => 'MD-1', 'unit_price' => '25.50'])
        ->assertRedirect(route('company.products.index'));

    $p = Product::withoutTenancy()->firstWhere('sku', 'MD-1');
    expect($p->distributor_id)->toBe($company->id)->and((string) $p->unit_price)->toBe('25.50')->and($p->is_active)->toBeTrue();
    Event::assertDispatched(CatalogChanged::class, fn ($e) => $e->distributorId === $company->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'product.created', 'distributor_id' => $company->id]);
});

test('product name and price are required and a duplicate SKU is rejected inside one company only', function () {
    [$owner, $company] = catalogCompany();
    Product::factory()->create(['distributor_id' => $company->id, 'sku' => 'DUP']);
    $other = Distributor::factory()->create();
    Product::factory()->create(['distributor_id' => $other->id, 'sku' => 'ZED']); // created before logging in as the owner

    $this->actingAs($owner)->post(route('company.products.store'), ['name' => '', 'unit_price' => '-1'])
        ->assertSessionHasErrorsIn('product_new', ['name', 'unit_price']);
    $this->actingAs($owner)->post(route('company.products.store'), ['name' => 'Again', 'sku' => 'DUP', 'unit_price' => 10])
        ->assertSessionHasErrorsIn('product_new', ['sku']);

    // the same SKU in another company is fine
    $this->actingAs($owner)->post(route('company.products.store'), ['name' => 'Zed too', 'sku' => 'ZED', 'unit_price' => 10])->assertSessionHasNoErrors();
});

test('changing a price updates the product, the public machine API and tells the public channel at once', function () {
    [$owner, $company, $machine] = catalogCompany();
    $product = Product::factory()->create(['distributor_id' => $company->id, 'unit_price' => 20]);
    MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'current_qty' => 5]);
    Event::fake([MachineUpdated::class, CatalogChanged::class]);

    $this->actingAs($owner)->patch(route('company.products.update', $product), ['name' => $product->name, 'unit_price' => '35', 'is_active' => 1])->assertRedirect();

    expect((string) $product->fresh()->unit_price)->toBe('35.00');
    Event::assertDispatched(MachineUpdated::class, fn ($e) => $e->machine->id === $machine->id);
    Event::assertDispatched(CatalogChanged::class);
    $this->getJson(route('api.public.machines'))->assertJsonPath('data.0.products.0.price', 35);
});

test('hiding a product that still has stock needs a confirmation, and a hidden product cannot be bought', function () {
    [$owner, $company, $machine] = catalogCompany();
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'product_id' => $product->id, 'capacity' => 10, 'current_qty' => 4]);
    $payload = ['name' => $product->name, 'unit_price' => (string) $product->unit_price, 'is_active' => 0];

    $this->actingAs($owner)->patch(route('company.products.update', $product), $payload)
        ->assertSessionHasErrorsIn('product_'.$product->id, ['is_active']);
    expect($product->fresh()->is_active)->toBeTrue();

    $this->actingAs($owner)->patch(route('company.products.update', $product), $payload + ['confirm_hide' => 1])->assertSessionHasNoErrors();
    expect($product->fresh()->is_active)->toBeFalse();

    auth()->logout();
    $this->postJson(route('api.v1.purchase', $machine->code), ['slot_code' => $slot->slot_code], ['X-Simulator-Key' => config('vendigo.simulator.key')])
        ->assertStatus(404);
});

test('another company cannot edit this product and a guest or user cannot create one', function () {
    [$owner, $company] = catalogCompany();
    [$intruder] = catalogCompany();
    $product = Product::factory()->create(['distributor_id' => $company->id]);

    $this->actingAs($intruder)->patch(route('company.products.update', $product), ['name' => 'Hacked', 'unit_price' => 1, 'is_active' => 1])->assertNotFound();
    expect($product->fresh()->name)->not->toBe('Hacked');

    auth()->logout();
    $this->post(route('company.products.store'), ['name' => 'X', 'unit_price' => 1])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post(route('company.products.store'), ['name' => 'X', 'unit_price' => 1])->assertForbidden();
});

test('a slot is added with a product and capacity, and the machine is told', function () {
    [$owner, $company, $machine] = catalogCompany();
    $product = Product::factory()->create(['distributor_id' => $company->id]);
    Event::fake([MachineUpdated::class, CatalogChanged::class]);

    $this->actingAs($owner)->post(route('company.slots.store', $machine), ['slot_code' => ' a1 ', 'product_id' => $product->id, 'capacity' => 12, 'low_stock_threshold' => 3])
        ->assertRedirect();

    $slot = $machine->slots()->firstWhere('slot_code', 'A1');
    expect($slot->product_id)->toBe($product->id)->and($slot->capacity)->toBe(12)->and($slot->current_qty)->toBe(0);
    Event::assertDispatched(MachineUpdated::class);
    Event::assertDispatched(CatalogChanged::class, fn ($e) => $e->machineId === $machine->id);
});

test('a duplicate slot code, a bad code and another companys product are all rejected', function () {
    [$owner, $company, $machine] = catalogCompany();
    $mine = Product::factory()->create(['distributor_id' => $company->id]);
    $foreign = Product::factory()->create(['distributor_id' => Distributor::factory()->create()->id]);
    MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $mine->id]);

    $this->actingAs($owner)->post(route('company.slots.store', $machine), ['slot_code' => 'A1', 'capacity' => 5])->assertSessionHasErrorsIn('slot_new', ['slot_code']);
    $this->actingAs($owner)->post(route('company.slots.store', $machine), ['slot_code' => 'ZZZ99', 'capacity' => 5])->assertSessionHasErrorsIn('slot_new', ['slot_code']);
    $this->actingAs($owner)->post(route('company.slots.store', $machine), ['slot_code' => 'B1', 'capacity' => 5, 'product_id' => $foreign->id])->assertSessionHasErrorsIn('slot_new', ['product_id']);
    expect($machine->slots()->count())->toBe(1);
});

test('capacity cannot drop below the units inside and a stocked slot keeps its product', function () {
    [$owner, $company, $machine] = catalogCompany();
    $a = Product::factory()->create(['distributor_id' => $company->id]);
    $b = Product::factory()->create(['distributor_id' => $company->id]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $a->id, 'capacity' => 10, 'current_qty' => 6]);
    $url = route('company.slots.update', [$machine, $slot]);

    $this->actingAs($owner)->patch($url, ['product_id' => $a->id, 'capacity' => 5])->assertSessionHasErrorsIn('slot_'.$slot->id, ['capacity']);
    $this->actingAs($owner)->patch($url, ['product_id' => $b->id, 'capacity' => 10])->assertSessionHasErrorsIn('slot_'.$slot->id, ['product_id']);
    expect($slot->fresh()->product_id)->toBe($a->id)->and($slot->fresh()->capacity)->toBe(10);

    $this->actingAs($owner)->patch($url, ['product_id' => $a->id, 'capacity' => 8, 'low_stock_threshold' => 2])->assertSessionHasNoErrors();
    expect($slot->fresh()->capacity)->toBe(8)->and($slot->fresh()->current_qty)->toBe(6);
});

test('an empty slot can be given a different product, and slot edits never touch the quantity', function () {
    [$owner, $company, $machine] = catalogCompany();
    $a = Product::factory()->create(['distributor_id' => $company->id]);
    $b = Product::factory()->create(['distributor_id' => $company->id]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $a->id, 'capacity' => 10, 'current_qty' => 0]);

    $this->actingAs($owner)->patch(route('company.slots.update', [$machine, $slot]), ['product_id' => $b->id, 'capacity' => 10, 'current_qty' => 99])->assertSessionHasNoErrors();

    expect($slot->fresh()->product_id)->toBe($b->id)->and($slot->fresh()->current_qty)->toBe(0);
});

test('another companys machine and a slot from a different machine are not editable', function () {
    [$owner, $company, $machine] = catalogCompany();
    [, , $foreignMachine] = catalogCompany();
    $other = Machine::factory()->active($company)->create();
    $slot = MachineSlot::factory()->create(['machine_id' => $other->id, 'slot_code' => 'A1']);

    $this->actingAs($owner)->post(route('company.slots.store', $foreignMachine), ['slot_code' => 'A1', 'capacity' => 5])->assertNotFound();
    $this->actingAs($owner)->patch(route('company.slots.update', [$machine, $slot]), ['capacity' => 5])->assertNotFound();
});

test('the products and slots pages show the edit forms', function () {
    [$owner, $company, $machine] = catalogCompany();
    $product = Product::factory()->create(['distributor_id' => $company->id, 'name' => 'Mango Drink']);
    MachineSlot::factory()->create(['machine_id' => $machine->id, 'slot_code' => 'A1', 'product_id' => $product->id]);

    $this->actingAs($owner)->get(route('company.products.index'))->assertOk()->assertSee('New product')->assertSee('Edit Mango Drink');
    $this->actingAs($owner)->get(route('company.slots.index', $machine))->assertOk()->assertSee('Add a slot')->assertSee('Edit slot');
});

test('a new product photo is uploaded to Cloudinary and stored as a cld id', function () {
    [$owner] = catalogCompany();
    config(['vendigo.cloudinary' => ['cloud_name' => 'democloud', 'api_key' => 'k', 'api_secret' => 's', 'folder' => 'vendigo/products']]);
    \Illuminate\Support\Facades\Http::fake(['api.cloudinary.com/*' => \Illuminate\Support\Facades\Http::response(['public_id' => 'vendigo/products/abc123'])]);

    $this->actingAs($owner)->post(route('company.products.store'), [
        'name' => 'Photo Cola', 'unit_price' => 20, 'image' => \Illuminate\Http\UploadedFile::fake()->image('cola.png'),
    ])->assertSessionHasNoErrors();

    $p = Product::withoutTenancy()->firstWhere('name', 'Photo Cola');
    expect($p->image_path)->toBe('cld:vendigo/products/abc123')->and($p->image_url)->toContain('res.cloudinary.com/democloud/');
    \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/v1_1/democloud/image/upload') && ! str_contains((string) $r->body(), '"s"') && $r->hasHeader('Content-Type'));
});

test('a failed or unconfigured upload gives a clear error and creates nothing, and non-images are refused', function () {
    [$owner] = catalogCompany();
    config(['vendigo.cloudinary' => ['cloud_name' => null, 'api_key' => null, 'api_secret' => null, 'folder' => 'x']]);

    $this->actingAs($owner)->post(route('company.products.store'), ['name' => 'No Photo Setup', 'unit_price' => 5, 'image' => \Illuminate\Http\UploadedFile::fake()->image('a.png')])
        ->assertSessionHasErrorsIn('product_new', ['image']);
    $this->actingAs($owner)->post(route('company.products.store'), ['name' => 'Not An Image', 'unit_price' => 5, 'image' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrorsIn('product_new', ['image']);

    expect(Product::withoutTenancy()->whereIn('name', ['No Photo Setup', 'Not An Image'])->count())->toBe(0);
});

test('editing a product without a file keeps its photo, and a new file replaces it', function () {
    [$owner, $company] = catalogCompany();
    $product = Product::factory()->create(['distributor_id' => $company->id, 'image_path' => 'cld:old/pic']);
    config(['vendigo.cloudinary' => ['cloud_name' => 'democloud', 'api_key' => 'k', 'api_secret' => 's', 'folder' => 'vendigo/products']]);
    \Illuminate\Support\Facades\Http::fake(['api.cloudinary.com/*' => \Illuminate\Support\Facades\Http::response(['public_id' => 'vendigo/products/new1'])]);
    $payload = ['name' => $product->name, 'unit_price' => '12', 'is_active' => 1];

    $this->actingAs($owner)->patch(route('company.products.update', $product), $payload)->assertSessionHasNoErrors();
    expect($product->fresh()->image_path)->toBe('cld:old/pic');

    $this->actingAs($owner)->patch(route('company.products.update', $product), $payload + ['image' => \Illuminate\Http\UploadedFile::fake()->image('n.jpg')])->assertSessionHasNoErrors();
    expect($product->fresh()->image_path)->toBe('cld:vendigo/products/new1');
});
