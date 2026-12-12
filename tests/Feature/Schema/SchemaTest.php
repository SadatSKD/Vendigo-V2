<?php

use App\Enums\FaultCategory;
use App\Enums\FaultType;
use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineAllocation;
use App\Models\MachineApplication;
use App\Models\MachineSlot;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Replenisher;
use App\Models\Replenishment;
use App\Models\ReplenishmentItem;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use App\Models\RestockTaskItem;
use App\Models\Sale;
use App\Models\SalesImportBatch;
use App\Models\StockEntry;
use App\Models\User;
use Illuminate\Database\QueryException;

it('can create every model through its factory', function (string $model) {
    expect($model::factory()->create())->toBeInstanceOf($model);
})->with([
    User::class, Replenisher::class, Machine::class, MachineApplication::class, MachineAllocation::class,
    Payment::class, Product::class, MachineSlot::class, StockEntry::class, Sale::class, SalesImportBatch::class,
    RestockNotice::class, RestockTask::class, RestockTaskItem::class, Replenishment::class,
    ReplenishmentItem::class, Fault::class, AuditLog::class,
]);

it('defaults new users to the plain user role and does not let role be mass assigned', function () {
    $user = User::create(['name' => 'Rima', 'email' => 'rima@example.test', 'password' => 'secret-pass', 'role' => 'admin']);

    expect($user->fresh()->role)->toBe(Role::User);
});

it('builds each role through user factory states', function () {
    expect(User::factory()->admin()->create()->isAdmin())->toBeTrue();

    $owner = User::factory()->replenisher()->create();
    expect($owner->isReplenisher())->toBeTrue()
        ->and($owner->ownedReplenisher)->not->toBeNull()
        ->and($owner->companyId())->toBe($owner->ownedReplenisher->id);

    $company = Replenisher::factory()->create();
    $operator = User::factory()->operator($company)->create();
    expect($operator->isOperator())->toBeTrue()
        ->and($operator->companyId())->toBe($company->id)
        ->and($operator->user_code)->toMatch('/^[a-z]+\d{4}$/')
        ->and($company->operators)->toHaveCount(1);
});

it('allows an invited operator to have no password yet', function () {
    $operator = User::factory()->operator()->invited()->create();

    expect($operator->fresh()->password)->toBeNull()
        ->and($operator->invite_expires_at)->not->toBeNull();
});

it('keeps slot products inside the machine owner company', function () {
    $company = Replenisher::factory()->create();
    $machine = Machine::factory()->active($company)->create();
    $slot = MachineSlot::factory()->for($machine)->create();

    expect($slot->product->replenisher_id)->toBe($company->id)
        ->and($machine->slots)->toHaveCount(1);
});

it('walks the relation graph from a machine', function () {
    $company = Replenisher::factory()->create();
    $machine = Machine::factory()->active($company)->create();
    $slot = MachineSlot::factory()->for($machine)->create();
    $sale = Sale::factory()->create(['machine_slot_id' => $slot->id]);
    $fault = Fault::factory()->create(['machine_id' => $machine->id]);
    $notice = RestockNotice::factory()->create(['machine_id' => $machine->id]);

    $machine->refresh();
    expect($machine->replenisher->is($company))->toBeTrue()
        ->and($machine->sales->pluck('id'))->toContain($sale->id)
        ->and($machine->faults->pluck('id'))->toContain($fault->id)
        ->and($machine->restockNotices->pluck('id'))->toContain($notice->id)
        ->and($sale->total)->toBe(number_format($sale->quantity * (float) $sale->unit_price, 2, '.', ''));
});

it('walks application -> allocation -> payment', function () {
    $application = MachineApplication::factory()->approved()->create();
    $allocation = MachineAllocation::factory()->pendingPayment()->create([
        'machine_id' => $application->machine_id,
        'application_id' => $application->id,
    ]);
    $payment = Payment::factory()->paid()->create([
        'payer_user_id' => $application->applicant_user_id,
        'payable_type' => $application->getMorphClass(),
        'payable_id' => $application->id,
    ]);

    expect($application->allocation->is($allocation))->toBeTrue()
        ->and($application->payments->first()->is($payment))->toBeTrue()
        ->and($payment->payable->is($application))->toBeTrue()
        ->and($payment->isPaid())->toBeTrue();
});

it('allows only one application per applicant per machine', function () {
    $application = MachineApplication::factory()->create();

    MachineApplication::factory()->create([
        'applicant_user_id' => $application->applicant_user_id,
        'machine_id' => $application->machine_id,
    ]);
})->throws(QueryException::class);

it('rejects a duplicate slot code on the same machine', function () {
    $machine = Machine::factory()->create();
    MachineSlot::factory()->for($machine)->create(['slot_code' => 'A1']);
    MachineSlot::factory()->for($machine)->create(['slot_code' => 'A1']);
})->throws(QueryException::class);

it('casts lifecycle and operational status to enums and defaults new machines to available', function () {
    $machine = Machine::create(['code' => 'VND-7777', 'name' => 'Test machine'])->fresh();

    expect($machine->lifecycle)->toBe(MachineLifecycle::Available)
        ->and($machine->operational_status)->toBeNull();

    $machine->operational_status = OperationalStatus::Offline;
    $machine->save();
    expect($machine->fresh()->operational_status->label())->toBe('Offline');
});

it('finds machines by code in route binding and hides the token hash', function () {
    $machine = Machine::factory()->create(['api_token_hash' => 'secret-hash']);

    expect($machine->getRouteKeyName())->toBe('code')
        ->and($machine->toArray())->not->toHaveKey('api_token_hash');
});

it('maps fault types to a default category', function () {
    expect(FaultType::Jam->category())->toBe(FaultCategory::Minor)
        ->and(FaultType::PaymentTerminal->category())->toBe(FaultCategory::Hardware)
        ->and(FaultType::Motor->category())->toBe(FaultCategory::Hardware);

    $fault = Fault::factory()->ofType(FaultType::Motor)->create();
    expect($fault->category)->toBe(FaultCategory::Hardware);
});

it('keeps the audit log append-only', function () {
    $log = AuditLog::factory()->create();

    expect(fn () => $log->update(['action' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

it('stores machine scope data without leaking the soft-deleted machine', function () {
    $machine = Machine::factory()->create();
    $machine->delete();

    expect(Machine::find($machine->id))->toBeNull()
        ->and(Machine::withTrashed()->find($machine->id))->not->toBeNull();
});

it('exposes label, colour and options on every enum', function () {
    foreach (glob(app_path('Enums/*.php')) as $file) {
        $class = 'App\\Enums\\'.basename($file, '.php');
        foreach ($class::cases() as $case) {
            expect($case->label())->toBeString()->not->toBeEmpty()
                ->and($case->color())->toBeString()->not->toBeEmpty();
        }
        expect($class::options())->toHaveCount(count($class::cases()));
    }
});
