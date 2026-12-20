<?php

use App\Enums\OperationalStatus;
use App\Enums\StockSource;
use App\Events\ApplicationUpdated;
use App\Events\FaultUpdated;
use App\Events\MachineUpdated;
use App\Events\RestockNoticeCreated;
use App\Events\SaleRecorded;
use App\Events\StockChanged;
use App\Events\TaskUpdated;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineApplication;
use App\Models\MachineSlot;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use App\Models\Sale;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;

function channelNames(object $event): array
{
    return array_map(fn (Channel $c) => $c->name, $event->broadcastOn());
}

function canJoin(?User $user, string $pattern, int|string $id = 0): bool
{
    $callback = Broadcast::getChannels()[$pattern] ?? throw new RuntimeException("Channel $pattern is not defined");

    return (bool) $callback($user, $id);
}

// ---- Events go to the right channels --------------------------------------------------

test('machine updates are public and carry public data only', function () {
    $machine = Machine::factory()->active()->create();
    $event = new MachineUpdated($machine, OperationalStatus::Normal, OperationalStatus::Offline);

    expect($event->broadcastOn()[0])->toBeInstanceOf(Channel::class)->not->toBeInstanceOf(PrivateChannel::class)
        ->and(channelNames($event))->toBe(['machines'])
        ->and($event->broadcastAs())->toBe('MachineUpdated')
        ->and($event->broadcastWith())->toBe([
            'machine_id' => $machine->id, 'code' => $machine->code, 'lifecycle' => 'active', 'operational_status' => 'offline',
        ]);
});

test('company events use the company channel, never a public one', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $operator = User::factory()->operator($company)->create();
    $machine = Machine::factory()->active($company)->create();

    $sale = Sale::factory()->create(['machine_slot_id' => MachineSlot::factory()->create(['machine_id' => $machine->id])->id]);
    $task = RestockTask::factory()->create(['machine_id' => $machine->id, 'operator_id' => $operator->id]);
    $fault = Fault::factory()->create(['machine_id' => $machine->id, 'assigned_to' => $operator->id]);
    $notice = RestockNotice::factory()->create(['machine_id' => $machine->id, 'replenisher_id' => $company->id]);

    expect(channelNames(new SaleRecorded($sale)))->toBe(['private-admin', "private-replenisher.{$company->id}"])
        ->and(channelNames(new TaskUpdated($task)))->toBe(["private-replenisher.{$company->id}", "private-operator.{$operator->id}"])
        ->and(channelNames(new FaultUpdated($fault)))->toBe(['private-admin', "private-replenisher.{$company->id}", "private-operator.{$operator->id}"])
        ->and(channelNames(new RestockNoticeCreated($notice)))->toBe(["private-replenisher.{$company->id}", "private-operator.{$operator->id}"]);
});

test('a notice with no assigned operator reaches every operator of the company', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $a = User::factory()->operator($company)->create();
    $b = User::factory()->operator($company)->create();
    User::factory()->operator()->create(); // another company
    $machine = Machine::factory()->active($company)->create(['assigned_operator_id' => null]);
    $notice = RestockNotice::factory()->create(['machine_id' => $machine->id, 'replenisher_id' => $company->id]);

    expect(channelNames(new RestockNoticeCreated($notice)))
        ->toEqualCanonicalizing(["private-replenisher.{$company->id}", "private-operator.{$a->id}", "private-operator.{$b->id}"]);
});

test('application updates go only to the applicant', function () {
    $application = MachineApplication::factory()->create();

    expect(channelNames(new ApplicationUpdated($application)))->toBe(["private-App.Models.User.{$application->applicant_user_id}"]);
});

test('changing stock broadcasts to the owning company', function () {
    Event::fake([StockChanged::class, MachineUpdated::class]);
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $machine = Machine::factory()->active($company)->create(['last_reported_at' => now()]);
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'capacity' => 10, 'current_qty' => 8]);

    app(StockService::class)->setQuantity($slot, 1, StockSource::Manual);

    Event::assertDispatched(StockChanged::class, fn ($e) => $e->replenisherId === $company->id && $e->qty === 1 && $e->slotCode === $slot->slot_code);
    Event::assertDispatched(MachineUpdated::class, fn ($e) => $e->current === OperationalStatus::NeedsRestocking);
});

test('a machine nobody holds broadcasts no company stock event', function () {
    Event::fake([StockChanged::class]);
    $slot = MachineSlot::factory()->create(['machine_id' => Machine::factory()->available()->create()->id, 'current_qty' => 3]);

    app(StockService::class)->setQuantity($slot, 4, StockSource::Manual);

    Event::assertNotDispatched(StockChanged::class);
});

// ---- Channel authorisation -------------------------------------------------------------

test('only the owning company can join its channel', function () {
    $ownerA = User::factory()->replenisher()->create();
    $ownerB = User::factory()->replenisher()->create();
    $operatorA = User::factory()->operator($ownerA->ownedReplenisher)->create();
    $id = $ownerA->ownedReplenisher->id;

    expect(canJoin($ownerA, 'replenisher.{id}', $id))->toBeTrue()
        ->and(canJoin($operatorA, 'replenisher.{id}', $id))->toBeTrue()
        ->and(canJoin($ownerB, 'replenisher.{id}', $id))->toBeFalse()
        ->and(canJoin(User::factory()->admin()->create(), 'replenisher.{id}', $id))->toBeFalse()
        ->and(canJoin(User::factory()->create(), 'replenisher.{id}', $id))->toBeFalse();
});

test('operator and personal channels belong to one person', function () {
    $operator = User::factory()->operator()->create();
    $colleague = User::factory()->operator($operator->replenisher)->create();
    $user = User::factory()->create();

    expect(canJoin($operator, 'operator.{id}', $operator->id))->toBeTrue()
        ->and(canJoin($colleague, 'operator.{id}', $operator->id))->toBeFalse()
        ->and(canJoin($user, 'App.Models.User.{id}', $user->id))->toBeTrue()
        ->and(canJoin($operator, 'App.Models.User.{id}', $user->id))->toBeFalse();
});

test('the admin channel is for admins only', function () {
    expect(canJoin(User::factory()->admin()->create(), 'admin'))->toBeTrue()
        ->and(canJoin(User::factory()->replenisher()->create(), 'admin'))->toBeFalse()
        ->and(canJoin(User::factory()->operator()->create(), 'admin'))->toBeFalse();
});

test('every private channel an event uses has an authorisation rule', function () {
    $channels = array_keys(Broadcast::getChannels()->all());

    expect($channels)->toContain('replenisher.{id}', 'operator.{id}', 'admin', 'App.Models.User.{id}');
});

// ---- Public machines API ---------------------------------------------------------------

test('the public machines api lists map machines with public columns only', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $live = Machine::factory()->active($company)->create();
    $retired = Machine::factory()->retired()->create();
    $pool = Machine::factory()->available()->create();
    $slot = MachineSlot::factory()->create(['machine_id' => $live->id, 'current_qty' => 4]);

    $json = $this->getJson('/api/public/machines')->assertOk()->json('data');

    expect(collect($json)->pluck('code')->all())->toContain($live->code, $pool->code)->not->toContain($retired->code);

    $row = collect($json)->firstWhere('code', $live->code);
    expect(array_keys($row))->toBe(['code', 'name', 'address', 'lat', 'lng', 'lifecycle', 'status', 'brand', 'logo', 'products'])
        ->and($row['products'][0])->toMatchArray(['name' => $slot->product->name, 'in_stock' => true]);
});

test('the public machines api never leaks tokens or company ids', function () {
    Machine::factory()->active()->create(['api_token_hash' => 'secret-hash']);

    $body = $this->get('/api/public/machines')->assertOk()->getContent();

    expect($body)->not->toContain('secret-hash')->not->toContain('api_token')->not->toContain('replenisher_id');
});

test('the map component renders on the dashboards', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertSee('vendigoMap', false)->assertSee('api\\/public\\/machines', false);
    $this->actingAs(User::factory()->create())->get('/account')->assertOk()->assertSee('vendigoMap', false);
});

test('the machine details page is public and shows stock and sales only to admins and the owning company', function () {
    $company = User::factory()->replenisher()->create();
    $machine = Machine::factory()->active($company->ownedReplenisher)->create();
    $slot = MachineSlot::factory()->create(['machine_id' => $machine->id, 'capacity' => 10, 'current_qty' => 2]);
    Sale::factory()->create(['machine_id' => $machine->id, 'machine_slot_id' => $slot->id, 'replenisher_id' => $company->ownedReplenisher->id, 'quantity' => 2, 'unit_price' => 25, 'total' => 50, 'sold_at' => now()]);
    $url = route('finder.show', $machine->code);

    // Everyone sees location, route map and products, but not stock or sales.
    $this->get($url)->assertOk()->assertSee($machine->name)->assertSee('Getting there')->assertSee($slot->product->name)->assertDontSee('Stock by slot');
    $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertDontSee('Stock by slot');
    $this->actingAs(User::factory()->replenisher()->create())->get($url)->assertOk()->assertDontSee('Stock by slot');

    // Admin and the owning company also see stock and sales.
    $this->actingAs($company)->get($url)->assertOk()->assertSee('Stock by slot')->assertSee('2/10')->assertSee('৳50');
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk()->assertSee('Stock by slot');

    $this->get(route('finder.show', 'NOPE-0000'))->assertNotFound();
});
