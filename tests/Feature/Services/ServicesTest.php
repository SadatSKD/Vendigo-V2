<?php

use App\Enums\NoticeStatus;
use App\Enums\OperationalStatus;
use App\Enums\StockSource;
use App\Enums\TaskStatus;
use App\Events\MachineUpdated;
use App\Exceptions\StockOutOfRange;
use App\Integrations\Directions\DirectionsProvider;
use App\Integrations\Directions\FakeDirectionsProvider;
use App\Integrations\Payment\FakePaymentGateway;
use App\Integrations\Payment\PaymentGateway;
use App\Integrations\Sheets\FakeSheetsExporter;
use App\Integrations\Sheets\SheetsExporter;
use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Payment;
use App\Models\Replenishment;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\VendigoNotification;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\NotificationService;
use App\Services\OperatorIdGenerator;
use App\Services\ReceiptService;
use App\Services\ReplenishmentRecorder;
use App\Services\RestockSuggester;
use App\Services\SettingsService;
use App\Services\StockService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function liveMachine(?User $owner = null): Machine
{
    $owner ??= User::factory()->replenisher()->create();

    return Machine::factory()->active($owner->ownedReplenisher)->create(['last_reported_at' => now()]);
}

function slotFor(Machine $machine, int $qty, int $capacity = 10, ?int $threshold = null): MachineSlot
{
    return MachineSlot::factory()->create([
        'machine_id' => $machine->id, 'capacity' => $capacity, 'current_qty' => $qty, 'low_stock_threshold' => $threshold,
    ]);
}

// ---- SettingsService --------------------------------------------------------------

test('settings fall back company -> platform -> config default', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $settings = app(SettingsService::class);

    expect($settings->get('low_stock_threshold', $company->id))->toBe(3);

    $settings->set('low_stock_threshold', 5);
    expect($settings->get('low_stock_threshold', $company->id))->toBe(5);

    $settings->set('low_stock_threshold', 8, $company->id);
    expect($settings->get('low_stock_threshold', $company->id))->toBe(8)
        ->and($settings->get('low_stock_threshold'))->toBe(5);
});

test('set upserts instead of duplicating platform rows', function () {
    $settings = app(SettingsService::class);
    $settings->set('offline_after_hours', 4);
    $settings->set('offline_after_hours', 9);

    expect(Setting::whereNull('replenisher_id')->where('key', 'offline_after_hours')->count())->toBe(1)
        ->and($settings->get('offline_after_hours'))->toBe(9);
});

test('low stock threshold prefers slot, then machine, then settings', function () {
    $machine = liveMachine();
    $settings = app(SettingsService::class);
    $slot = slotFor($machine, 5);

    expect($settings->lowStockThreshold($slot, $machine))->toBe(3);

    $machine->forceFill(['low_stock_threshold' => 6])->save();
    expect($settings->lowStockThreshold($slot->fresh(), $machine->fresh()))->toBe(6);

    $slot->forceFill(['low_stock_threshold' => 1])->save();
    expect($settings->lowStockThreshold($slot->fresh(), $machine->fresh()))->toBe(1);
});

// ---- StockService -------------------------------------------------------------------

test('setQuantity changes stock, writes history and keeps the model in step', function () {
    $slot = slotFor(liveMachine(), 4);
    $by = User::factory()->create();

    $entry = app(StockService::class)->setQuantity($slot, 9, StockSource::Manual, $by);

    expect($slot->current_qty)->toBe(9)
        ->and($slot->fresh()->current_qty)->toBe(9)
        ->and($entry->qty_before)->toBe(4)->and($entry->qty_after)->toBe(9)
        ->and($entry->recorded_by)->toBe($by->id)->and($entry->source)->toBe(StockSource::Manual);
});

test('stock cannot go below zero or above capacity and nothing is written when it fails', function (int $qty) {
    $slot = slotFor(liveMachine(), 4, 10);

    expect(fn () => app(StockService::class)->setQuantity($slot, $qty, StockSource::Manual))->toThrow(StockOutOfRange::class);
    expect($slot->fresh()->current_qty)->toBe(4)->and($slot->stockEntries()->count())->toBe(0);
})->with([-1, 11, 100]);

test('adjust adds and removes units and refuses to oversell', function () {
    $slot = slotFor(liveMachine(), 2);
    $stock = app(StockService::class);

    $stock->adjust($slot, -1, StockSource::Sale);
    expect($slot->fresh()->current_qty)->toBe(1);

    $stock->adjust($slot, 5, StockSource::Restock);
    expect($slot->fresh()->current_qty)->toBe(6);

    expect(fn () => $stock->adjust($slot, -7, StockSource::Sale))->toThrow(StockOutOfRange::class);
    expect($slot->fresh()->current_qty)->toBe(6);
});

test('changing stock refreshes the machine status', function () {
    $machine = liveMachine();
    $a = slotFor($machine, 8);
    $b = slotFor($machine, 8);
    $stock = app(StockService::class);

    $stock->setQuantity($a, 2, StockSource::Manual);
    expect($machine->fresh()->operational_status)->toBe(OperationalStatus::NeedsRestocking);

    $stock->setQuantity($a, 0, StockSource::Manual);
    $stock->setQuantity($b, 0, StockSource::Manual);
    expect($machine->fresh()->operational_status)->toBe(OperationalStatus::OutOfStock);

    $stock->setQuantity($a, 10, StockSource::Restock);
    $stock->setQuantity($b, 10, StockSource::Restock);
    expect($machine->fresh()->operational_status)->toBe(OperationalStatus::Normal);
});

// ---- MachineStatusService ------------------------------------------------------------

test('offline wins over everything, but a never reported machine is not offline', function () {
    $machine = liveMachine();
    slotFor($machine, 0);
    $status = app(MachineStatusService::class);

    $machine->forceFill(['last_reported_at' => now()->subHours(7)])->save();
    expect($status->derive($machine->fresh()))->toBe(OperationalStatus::Offline);

    $machine->forceFill(['last_reported_at' => null])->save();
    expect($status->derive($machine->fresh()))->toBe(OperationalStatus::OutOfStock);
});

test('an open restock notice means needs restocking even with full slots', function () {
    $machine = liveMachine();
    slotFor($machine, 10);
    $status = app(MachineStatusService::class);

    expect($status->derive($machine))->toBe(OperationalStatus::Normal);

    RestockNotice::factory()->create(['machine_id' => $machine->id, 'replenisher_id' => $machine->replenisher_id, 'status' => NoticeStatus::Open]);
    expect($status->derive($machine))->toBe(OperationalStatus::NeedsRestocking);
});

test('only active machines have an operational status', function () {
    $machine = Machine::factory()->suspended()->create();

    expect(app(MachineStatusService::class)->refresh($machine))->toBeNull();
});

test('a status change fires the event and tells the owner once', function () {
    Event::fake([MachineUpdated::class]);
    Notification::fake();

    $owner = User::factory()->replenisher()->create();
    $machine = liveMachine($owner);
    slotFor($machine, 1);
    $status = app(MachineStatusService::class);

    $status->refresh($machine);
    $status->refresh($machine); // unchanged: no second event

    Event::assertDispatchedTimes(MachineUpdated::class, 1);
    Notification::assertSentToTimes($owner, VendigoNotification::class, 1);
});

// ---- Suggester, recorder -------------------------------------------------------------

test('restock suggestions list low slots first, otherwise every non full slot', function () {
    $machine = liveMachine();
    $low = slotFor($machine, 1, 10);
    slotFor($machine, 9, 10);
    $suggester = app(RestockSuggester::class);

    $rows = $suggester->forMachine($machine);
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['slot']->is($low))->toBeTrue()
        ->and($rows[0]['suggested'])->toBe(9)->and($rows[0]['current'])->toBe(1);

    $low->forceFill(['current_qty' => 10])->save();
    expect($suggester->forMachine($machine))->toHaveCount(1); // the 9/10 slot
});

test('recording a replenishment raises stock, completes the task and closes the notice', function () {
    $owner = User::factory()->replenisher()->create();
    $company = $owner->ownedReplenisher;
    $operator = User::factory()->operator($company)->create();
    $machine = liveMachine($owner);
    $slot = slotFor($machine, 2, 10);
    $notice = RestockNotice::factory()->create(['machine_id' => $machine->id, 'replenisher_id' => $company->id]);
    $task = RestockTask::factory()->create([
        'machine_id' => $machine->id, 'replenisher_id' => $company->id, 'operator_id' => $operator->id, 'notice_id' => $notice->id,
    ]);
    $task->items()->create(['machine_slot_id' => $slot->id, 'product_id' => $slot->product_id, 'suggested_qty' => 8]);

    $replenishment = app(ReplenishmentRecorder::class)->record($task, [['slot_id' => $slot->id, 'qty_added' => 8]], $operator);

    expect($slot->fresh()->current_qty)->toBe(10)
        ->and($replenishment->replenisher_id)->toBe($company->id)
        ->and($replenishment->items)->toHaveCount(1)
        ->and($replenishment->items[0]->qty_before)->toBe(2)->and($replenishment->items[0]->qty_after)->toBe(10)
        ->and($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($notice->fresh()->status)->toBe(NoticeStatus::Closed)
        ->and($task->items()->first()->restocked_qty)->toBe(8)
        ->and(AuditLog::where('action', 'restock.completed')->count())->toBe(1);
});

test('a failed replenishment rolls everything back', function () {
    $owner = User::factory()->replenisher()->create();
    $operator = User::factory()->operator($owner->ownedReplenisher)->create();
    $machine = liveMachine($owner);
    $slot = slotFor($machine, 8, 10);
    $task = RestockTask::factory()->create(['machine_id' => $machine->id, 'replenisher_id' => $owner->ownedReplenisher->id, 'operator_id' => $operator->id]);

    expect(fn () => app(ReplenishmentRecorder::class)->record($task, [['slot_id' => $slot->id, 'qty_added' => 5]], $operator))
        ->toThrow(StockOutOfRange::class);

    expect($slot->fresh()->current_qty)->toBe(8)
        ->and($task->fresh()->status)->toBe(TaskStatus::Pending)
        ->and(Replenishment::withoutTenancy()->count())->toBe(0);
});

// ---- Receipts, ids, audit, notifications -----------------------------------------------

test('receipts are numbered per day, sequential and idempotent', function () {
    $receipts = app(ReceiptService::class);
    $a = Payment::factory()->create(['paid_at' => now()]);
    $b = Payment::factory()->create(['paid_at' => now()]);

    $first = $receipts->issue($a);
    $second = $receipts->issue($b);

    expect($first)->toBe('RCT-'.now()->format('Ymd').'-0001')
        ->and($second)->toBe('RCT-'.now()->format('Ymd').'-0002')
        ->and($receipts->issue($a))->toBe($first);
});

test('operator ids are firstname plus four digits and unique', function () {
    $gen = app(OperatorIdGenerator::class);

    expect($gen->generate('Rahim Uddin'))->toMatch('/^rahim\d{4}$/')
        ->and($gen->generate('  Ánna-Marie Lee'))->toMatch('/^[a-z]+\d{4}$/')
        ->and($gen->generate('1234'))->toMatch('/^operator\d{4}$/');

    // Each code is saved before the next is generated, as real invitations are (generate() does not reserve a code).
    $codes = collect(range(1, 30))->map(function () use ($gen) {
        $code = $gen->generate('Sam');
        User::factory()->create(['user_code' => $code]);

        return $code;
    });
    expect($codes->unique()->count())->toBe(30);
});

test('audit log records who, which company and what', function () {
    $owner = User::factory()->replenisher()->create();
    $machine = liveMachine($owner);
    $this->actingAs($owner);

    $log = app(AuditLogger::class)->log('machine.updated', $machine, ['before' => 'a', 'after' => 'b']);

    expect($log->user_id)->toBe($owner->id)
        ->and($log->replenisher_id)->toBe($owner->ownedReplenisher->id)
        ->and($log->action)->toBe('machine.updated')
        ->and($log->subject_id)->toBe($machine->id)
        ->and($log->meta)->toBe(['before' => 'a', 'after' => 'b']);
});

test('audit log works without a user and cannot be edited', function () {
    $log = app(AuditLogger::class)->log('system.tick');

    expect($log->user_id)->toBeNull();
    expect(fn () => $log->update(['action' => 'x']))->toThrow(LogicException::class);
});

test('notifications go to every recipient once and honour the email flag', function () {
    Notification::fake();
    $a = User::factory()->create();
    $b = User::factory()->create();
    $service = app(NotificationService::class);

    $service->send([$a, $b, $a], 'test.thing', ['title' => 'T', 'body' => 'B']);
    $service->send($b, 'test.mail', ['title' => 'T', 'body' => 'B'], email: true);

    Notification::assertSentToTimes($a, VendigoNotification::class, 1);
    Notification::assertSentToTimes($b, VendigoNotification::class, 2);
    Notification::assertSentTo($b, VendigoNotification::class, fn ($n, $channels) => $n->type === 'test.mail' && in_array('mail', $channels));
});

test('a notification is stored for the in app inbox', function () {
    $user = User::factory()->create();

    app(NotificationService::class)->send($user, 'machine.offline', ['title' => 'Offline', 'body' => 'x']);

    expect($user->notifications()->count())->toBe(1)
        ->and($user->notifications()->first()->data['type'])->toBe('machine.offline');
});

// ---- Adapters -----------------------------------------------------------------------------

test('the fake drivers are bound by default', function () {
    expect(app(PaymentGateway::class))->toBeInstanceOf(FakePaymentGateway::class)
        ->and(app(DirectionsProvider::class))->toBeInstanceOf(FakeDirectionsProvider::class)
        ->and(app(SheetsExporter::class))->toBeInstanceOf(FakeSheetsExporter::class);
});

test('the real drivers are selected by config and are clearly unfinished', function () {
    config(['vendigo.drivers.payment' => 'sslcommerz']);

    expect(fn () => app(PaymentGateway::class)->initiate(Payment::factory()->make()))->toThrow(LogicException::class);
});

test('the fake gateway sends customers to a working pretend payment page', function () {
    $payment = Payment::factory()->create();
    $url = app(PaymentGateway::class)->initiate($payment);

    expect($url)->toBe(route('pay.fake.show', $payment->tran_id));
    $this->get($url)->assertOk()->assertSee($payment->tran_id)->assertSee('Test mode');

    $ok = app(PaymentGateway::class)->validate(['tran_id' => $payment->tran_id, 'status' => 'VALID']);
    $bad = app(PaymentGateway::class)->validate(['tran_id' => $payment->tran_id, 'status' => 'FAILED']);
    expect($ok->success)->toBeTrue()->and($bad->success)->toBeFalse();
});

test('the pretend payment page disappears when the real driver is on', function () {
    $payment = Payment::factory()->create();
    config(['vendigo.drivers.payment' => 'sslcommerz']);

    $this->get(route('pay.fake.show', $payment->tran_id))->assertNotFound();
});

test('fake directions give a straight line, an eta and a navigation link', function () {
    $dir = app(DirectionsProvider::class);
    $plan = $dir->route(['lat' => 23.78, 'lng' => 90.40], ['lat' => 23.80, 'lng' => 90.42]);

    expect($plan->distanceMeters)->toBeBetween(2500, 3500)
        ->and($plan->durationSeconds)->toBeGreaterThan(0)
        ->and($plan->polyline)->not->toBe('')
        ->and($dir->deepLink(['lat' => 23.8, 'lng' => 90.4]))->toContain('destination=23.8,90.4');
});

test('fake sheets export writes a csv and returns its url', function () {
    Storage::fake('public');

    $url = app(SheetsExporter::class)->export('Machines report', [['code', 'name'], ['VND-0001', 'Gulshan, Metro']]);

    $files = Storage::disk('public')->allFiles('exports');
    expect($files)->toHaveCount(1)->and($url)->toContain('exports/machines-report-');
    expect(Storage::disk('public')->get($files[0]))->toContain("code,name\n")->toContain('"Gulshan, Metro"');
});
