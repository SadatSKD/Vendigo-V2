<?php

use App\Enums\FaultType;
use App\Enums\ReplenisherStatus;
use App\Enums\Role;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\RestockTask;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Template for every member's tenancy test: build two companies, act as one, prove the other is invisible.
 */
beforeEach(function () {
    $this->ownerA = User::factory()->replenisher()->create();
    $this->ownerB = User::factory()->replenisher()->create();
    $this->a = $this->ownerA->ownedReplenisher;
    $this->b = $this->ownerB->ownedReplenisher;

    $this->machineA = Machine::factory()->active($this->a)->create();
    $this->machineB = Machine::factory()->active($this->b)->create();
    $this->productA = Product::factory()->create(['replenisher_id' => $this->a->id]);
    $this->productB = Product::factory()->create(['replenisher_id' => $this->b->id]);
});

// ---- Query scope ----------------------------------------------------------------

test('a replenisher only queries their own company data', function () {
    $this->actingAs($this->ownerA);

    expect(Machine::pluck('id')->all())->toBe([$this->machineA->id])
        ->and(Product::pluck('id')->all())->toBe([$this->productA->id])
        ->and(Machine::find($this->machineB->id))->toBeNull()
        ->and(Product::find($this->productB->id))->toBeNull();
});

test('an operator is scoped to their employer', function () {
    $operator = User::factory()->operator($this->a)->create();

    $this->actingAs($operator);

    expect(Machine::pluck('id')->all())->toBe([$this->machineA->id]);
});

test('admin, regular users and guests are not narrowed by the scope', function () {
    expect(Machine::count())->toBe(2);

    $this->actingAs(User::factory()->admin()->create());
    expect(Machine::count())->toBe(2);

    $this->actingAs(User::factory()->create());
    expect(Product::count())->toBe(2);
});

test('a company user with no company sees nothing', function () {
    $orphan = User::factory()->create();
    $orphan->forceFill(['role' => Role::Replenisher])->save();

    $this->actingAs($orphan);

    expect(Machine::count())->toBe(0)->and(Product::count())->toBe(0);
});

test('withoutTenancy and forCompany lift or retarget the scope on purpose', function () {
    $this->actingAs($this->ownerA);

    expect(Machine::withoutTenancy()->count())->toBe(2)
        ->and(Machine::forCompany($this->b)->pluck('id')->all())->toBe([$this->machineB->id]);
});

test('the public finder scopes stay public for company users', function () {
    $pool = Machine::factory()->available()->create();

    $this->actingAs($this->ownerA);

    expect(Machine::visibleOnMap()->count())->toBe(3)
        ->and(Machine::available()->pluck('id')->all())->toBe([$pool->id]);
});

test('sales, faults and tasks are scoped too', function () {
    $slotB = MachineSlot::factory()->create(['machine_id' => $this->machineB->id, 'product_id' => $this->productB->id]);
    $saleB = Sale::factory()->create(['machine_slot_id' => $slotB->id]);
    $faultB = Fault::factory()->create(['machine_id' => $this->machineB->id]);
    $taskB = RestockTask::factory()->create(['machine_id' => $this->machineB->id]);

    $this->actingAs($this->ownerA);

    expect(Sale::find($saleB->id))->toBeNull()
        ->and(Fault::find($faultB->id))->toBeNull()
        ->and(RestockTask::find($taskB->id))->toBeNull();
});

// ---- Writes -----------------------------------------------------------------------

test('creating a company row fills in the logged in company', function () {
    $this->actingAs($this->ownerA);

    $product = Product::create(['name' => 'Cola', 'sku' => 'COLA-1', 'unit_price' => 30]);

    expect($product->replenisher_id)->toBe($this->a->id);
});

test('a company user cannot write a row for another company', function () {
    $this->actingAs($this->ownerA);

    Product::create(['name' => 'Sneaky', 'sku' => 'S-1', 'unit_price' => 5, 'replenisher_id' => $this->b->id]);
})->throws(AuthorizationException::class);

test('a company user cannot move an existing row to another company', function () {
    $this->actingAs($this->ownerA);

    $product = Product::find($this->productA->id);
    $product->replenisher_id = $this->b->id;
    $product->save();
})->throws(AuthorizationException::class);

test('fault company is never filled from the logged in user', function () {
    expect(Fault::autoFillsReplenisher())->toBeFalse()
        ->and(Machine::autoFillsReplenisher())->toBeFalse();
});

test('admin and system code can write for any company', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = Product::create(['name' => 'Water', 'sku' => 'W-1', 'unit_price' => 10, 'replenisher_id' => $this->b->id]);

    expect($product->replenisher_id)->toBe($this->b->id);
});

// ---- Policies -----------------------------------------------------------------------

test('machine policy: admin sees all, company sees own, nobody else sees any', function () {
    $admin = User::factory()->admin()->create();
    $plain = User::factory()->create();

    expect(Gate::forUser($admin)->allows('view', $this->machineB))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->allows('view', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('view', $this->machineB))->toBeTrue()
        ->and(Gate::forUser($plain)->denies('view', $this->machineA))->toBeTrue();
});

test('only admin edits a machine record; the company manages its stock', function () {
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows('update', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('update', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->allows('manage', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($this->ownerB)->denies('manage', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($admin)->denies('manage', $this->machineA))->toBeTrue();
});

test('a pending company cannot manage stock or create products yet', function () {
    $pending = User::factory()->replenisher(ReplenisherStatus::Pending)->create();
    $machine = Machine::factory()->reserved($pending->ownedReplenisher)->create();

    expect(Gate::forUser($pending)->denies('manage', $machine))->toBeTrue()
        ->and(Gate::forUser($pending)->denies('create', Product::class))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->allows('create', Product::class))->toBeTrue();
});

test('an operator sees only machines assigned to them', function () {
    $mine = User::factory()->operator($this->a)->create();
    $other = User::factory()->operator($this->a)->create();
    $this->machineA->forceFill(['assigned_operator_id' => $mine->id])->save();

    expect(Gate::forUser($mine)->allows('view', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($mine)->allows('restock', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($mine)->denies('manage', $this->machineA))->toBeTrue()
        ->and(Gate::forUser($other)->denies('view', $this->machineA))->toBeTrue();
});

test('product policy keeps companies out of each others catalogue', function () {
    expect(Gate::forUser($this->ownerA)->allows('update', $this->productA))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('update', $this->productB))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('view', $this->productB))->toBeTrue()
        ->and(Gate::forUser(User::factory()->admin()->create())->allows('view', $this->productB))->toBeTrue()
        ->and(Gate::forUser(User::factory()->admin()->create())->denies('update', $this->productB))->toBeTrue();
});

test('operators fix minor faults only; hardware faults escalate', function () {
    $operator = User::factory()->operator($this->a)->create();
    $this->machineA->forceFill(['assigned_operator_id' => $operator->id])->save();

    $minor = Fault::factory()->ofType(FaultType::Jam)->create(['machine_id' => $this->machineA->id]);
    $hardware = Fault::factory()->ofType(FaultType::Motor)->create(['machine_id' => $this->machineA->id]);

    expect($minor->category->value)->toBe('minor');
    expect(Gate::forUser($operator)->allows('update', $minor))->toBeTrue()
        ->and(Gate::forUser($operator)->denies('update', $hardware))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('escalate', $hardware))->toBeTrue()
        ->and(Gate::forUser($this->ownerB)->denies('view', $hardware))->toBeTrue();
});

test('a reporter can follow their own fault and nobody else can', function () {
    $reporter = User::factory()->create();
    $stranger = User::factory()->create();
    $fault = Fault::factory()->create(['machine_id' => $this->machineA->id, 'reported_by' => $reporter->id]);

    expect(Gate::forUser($reporter)->allows('view', $fault))->toBeTrue()
        ->and(Gate::forUser($stranger)->denies('view', $fault))->toBeTrue();
});

test('company policy: review is admin only, edits are own company only', function () {
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows('review', $this->a))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('review', $this->a))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->allows('update', $this->a))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('update', $this->b))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->allows('manageOperators', $this->a))->toBeTrue()
        ->and(Gate::forUser($this->ownerA)->denies('view', $this->b))->toBeTrue();
});
