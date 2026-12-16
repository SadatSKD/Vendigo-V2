<?php

use App\Enums\FaultCategory;
use App\Enums\FaultSource;
use App\Enums\FaultStatus;
use App\Events\FaultUpdated;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/** M1-3 Fault reporting (public QR page + signed-in form, routing minor / hardware) · Member 1 · Eeshan */
beforeEach(function () {
    $this->owner = User::factory()->replenisher()->create();
    $this->company = $this->owner->ownedReplenisher;
    $this->machine = Machine::factory()->active($this->company)->create(['code' => 'VND-0700', 'name' => 'Gulshan Mall Kiosk']);
    $this->admin = User::factory()->admin()->create();
});

function m1Report(array $overrides = []): array
{
    return array_merge(['type' => 'jam', 'severity' => 'medium', 'description' => 'Paid for A3 but the item is stuck behind the glass.'], $overrides);
}

function m1Told(User $user, string $type): int
{
    return $user->notifications()->where('data->type', $type)->count();
}

test('a guest scan opens the report page and creates a fault without logging in', function () {
    Event::fake([FaultUpdated::class]);

    $this->get('/report/VND-0700?src=qr')->assertOk()->assertSee('Gulshan Mall Kiosk')->assertSee('Send report')->assertDontSee('Not built yet');
    $this->post(route('faults.report.store', 'VND-0700'), m1Report(['source' => 'qr', 'reporter_name' => 'Tania', 'reporter_contact' => '01711111111']))
        ->assertRedirect(route('faults.report.done', 'VND-0700'));

    $fault = Fault::withoutTenancy()->sole();
    expect($fault)->reported_by->toBeNull()->reporter_name->toBe('Tania')->source->toBe(FaultSource::Qr)
        ->replenisher_id->toBe($this->company->id)->status->toBe(FaultStatus::Reported)->category->toBe(FaultCategory::Minor);
    $this->get(route('faults.report.done', 'VND-0700'))->assertOk()->assertSee('Thanks, we got it');
    $this->assertDatabaseHas('audit_logs', ['action' => 'fault.reported', 'subject_id' => $fault->id]);
    Event::assertDispatched(FaultUpdated::class);
});

test('a minor fault goes to the company queue and notifies the owner, not Vendigo', function () {
    $this->post(route('faults.report.store', 'VND-0700'), m1Report());

    expect(m1Told($this->owner, 'fault.reported'))->toBe(1)->and(m1Told($this->admin, 'fault.escalated'))->toBe(0);
    $this->actingAs($this->owner)->get(route('company.faults.index'))->assertSee('stuck behind the glass');
});

test('a hardware fault is escalated to the admin queue at once and never shows in an operator list', function () {
    $operator = User::factory()->operator($this->company)->create();
    $this->machine->forceFill(['assigned_operator_id' => $operator->id])->save();

    $this->post(route('faults.report.store', 'VND-0700'), m1Report(['type' => 'motor', 'description' => 'Grinding noise, coil does not turn at all.']));

    $fault = Fault::withoutTenancy()->sole();
    expect($fault)->status->toBe(FaultStatus::Escalated)->category->toBe(FaultCategory::Hardware)->escalated_at->not->toBeNull()
        ->and(m1Told($this->admin, 'fault.escalated'))->toBe(1);
    $this->actingAs($this->admin)->get(route('admin.faults.index', ['status' => 'escalated']))->assertSee('Grinding noise');
    $this->actingAs($operator)->get(route('operator.faults.index'))->assertDontSee('Grinding noise');
});

test('a fault on a pool machine (no company) goes to Vendigo even when minor', function () {
    Machine::factory()->available()->create(['code' => 'VND-0701']);

    $this->post(route('faults.report.store', 'VND-0701'), m1Report());

    expect(Fault::withoutTenancy()->sole())->status->toBe(FaultStatus::Escalated)->replenisher_id->toBeNull();
});

test('the report form is validated and a retired or unknown machine has no report page', function () {
    $this->post(route('faults.report.store', 'VND-0700'), ['type' => 'nonsense', 'severity' => 'huge', 'description' => 'short'])
        ->assertSessionHasErrors(['type', 'severity', 'description']);
    Machine::factory()->retired()->create(['code' => 'VND-0702']);

    $this->get('/report/VND-0702')->assertNotFound();
    $this->get('/report/VND-9999')->assertNotFound();
    expect(Fault::withoutTenancy()->count())->toBe(0);
});

test('guest reports are rate-limited and the bot honeypot saves nothing', function () {
    $this->post(route('faults.report.store', 'VND-0700'), m1Report(['website' => 'http://spam.example']))->assertRedirect();
    expect(Fault::withoutTenancy()->count())->toBe(0);

    foreach (range(1, 4) as $i) {
        $this->post(route('faults.report.store', 'VND-0700'), m1Report())->assertRedirect();
    }
    $this->post(route('faults.report.store', 'VND-0700'), m1Report())->assertStatus(429);
    expect(Fault::withoutTenancy()->count())->toBe(4);
});

test('a signed-in public user reports from the app, gets a receipt notification and sees it in My fault reports', function () {
    $user = User::factory()->create(); // role: user

    $this->actingAs($user)->get(route('faults.create', ['machine' => 'VND-0700']))->assertOk()->assertSee('VND-0700');
    $this->actingAs($user)->post(route('faults.store'), m1Report(['machine' => 'VND-0700']))->assertRedirect();

    $fault = Fault::withoutTenancy()->sole();
    expect($fault)->reported_by->toBe($user->id)->source->toBe(FaultSource::Web)->and(m1Told($user, 'fault.update'))->toBe(1);
    $this->actingAs($user)->get(route('account.faults.index'))->assertOk()->assertSee('Gulshan Mall Kiosk')->assertDontSee('Not built yet');
    $this->actingAs($user)->get(route('faults.show', $fault))->assertOk()->assertSee('stuck behind the glass');
});

test('a company can only report on its own machines; an operator only on assigned ones', function () {
    $other = User::factory()->replenisher()->create()->ownedReplenisher;
    Machine::factory()->active($other)->create(['code' => 'VND-0703']);
    $operator = User::factory()->operator($this->company)->create();

    $this->actingAs($this->owner)->post(route('faults.store'), m1Report(['machine' => 'VND-0703']))->assertSessionHasErrors('machine');
    $this->actingAs($operator)->post(route('faults.store'), m1Report(['machine' => 'VND-0700']))->assertSessionHasErrors('machine');

    $this->machine->forceFill(['assigned_operator_id' => $operator->id])->save();
    $this->actingAs($operator)->post(route('faults.store'), m1Report(['machine' => 'VND-0700']))->assertSessionHasNoErrors();
    expect(Fault::withoutTenancy()->count())->toBe(1);
});

test('the QR sheet links each machine to its report page; a company sees only its own machines', function () {
    $other = User::factory()->replenisher()->create()->ownedReplenisher;
    Machine::factory()->active($other)->create(['code' => 'VND-0704']);
    $qr = fn ($code) => route('faults.report', $code).'?src=qr';

    $this->actingAs($this->owner)->get(route('company.faults.qr'))->assertOk()
        ->assertSee($qr('VND-0700'), false)->assertSee('x-qr', false)->assertDontSee('VND-0704');
    $this->actingAs($this->admin)->get(route('admin.faults.qr'))->assertOk()->assertSee('VND-0700')->assertSee('VND-0704');
    $this->actingAs($this->admin)->get(route('admin.faults.qr', ['machine' => 'VND-0704']))->assertOk()->assertDontSee('VND-0700');
});
