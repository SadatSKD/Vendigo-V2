<?php

use App\Enums\OperationalStatus;
use App\Enums\UserStatus;
use App\Events\MachineUpdated;
use App\Models\Machine;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Event;

/** Offline detection (assignment Module 2) · Member 1 · Eeshan */
beforeEach(function () {
    $this->owner = User::factory()->distributor()->create();
    $this->company = $this->owner->ownedDistributor;
    app(SettingsService::class)->set('offline_after_hours', 24); // platform N
});

function m1Notified(User $user, string $type = 'machine.offline'): int
{
    return $user->notifications()->where('data->type', $type)->count();
}

test('a machine silent for more than N hours goes offline once: owner and operators notified, map told', function () {
    Event::fake([MachineUpdated::class]);
    $operator = User::factory()->operator($this->company)->create();
    $machine = Machine::factory()->active($this->company)->create(['last_reported_at' => now()->subHours(25)]);

    $this->artisan('machines:detect-offline')->assertSuccessful()->expectsOutputToContain('1 machine(s) went offline');
    $this->artisan('machines:detect-offline')->assertSuccessful()->expectsOutputToContain('0 machine(s) went offline');

    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Offline)
        ->and(m1Notified($this->owner))->toBe(1)      // not repeated every minute
        ->and(m1Notified($operator))->toBe(1);
    Event::assertDispatchedTimes(MachineUpdated::class, 1);
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.offline', 'subject_id' => $machine->id]);
});

test('a machine that reported recently, or never reported yet, stays as it is', function () {
    $recent = Machine::factory()->active($this->company)->create(['last_reported_at' => now()->subHours(23)]);
    $fresh = Machine::factory()->active($this->company)->create(['last_reported_at' => null]);

    $this->artisan('machines:detect-offline');

    expect($recent->refresh()->operational_status)->toBe(OperationalStatus::Normal)
        ->and($fresh->refresh()->operational_status)->toBe(OperationalStatus::Normal)
        ->and(m1Notified($this->owner))->toBe(0);
});

test('only selling machines are checked (reserved, suspended and pool machines are ignored)', function () {
    $reserved = Machine::factory()->reserved($this->company)->create(['last_reported_at' => now()->subDays(5)]);
    $suspended = Machine::factory()->suspended($this->company)->create(['last_reported_at' => now()->subDays(5)]);

    $this->artisan('machines:detect-offline')->expectsOutputToContain('0 machine(s) went offline');

    expect($reserved->refresh()->operational_status)->toBeNull()->and($suspended->refresh()->operational_status)->toBeNull();
});

test('N comes from the company setting first, then the platform setting', function () {
    app(SettingsService::class)->set('offline_after_hours', 2, $this->company->id); // this company: 2 hours
    $other = User::factory()->distributor()->create()->ownedDistributor;
    $ours = Machine::factory()->active($this->company)->create(['last_reported_at' => now()->subHours(3)]);
    $theirs = Machine::factory()->active($other)->create(['last_reported_at' => now()->subHours(3)]);

    $this->artisan('machines:detect-offline');

    expect($ours->refresh()->operational_status)->toBe(OperationalStatus::Offline)
        ->and($theirs->refresh()->operational_status)->toBe(OperationalStatus::Normal); // platform N = 24
});

test('the assigned operator is told; without one, every active operator of the company is', function () {
    $assigned = User::factory()->operator($this->company)->create();
    $colleague = User::factory()->operator($this->company)->create();
    $inactive = User::factory()->operator($this->company)->create(['status' => UserStatus::Inactive]);
    Machine::factory()->active($this->company)->create(['assigned_operator_id' => $assigned->id, 'last_reported_at' => now()->subDays(2)]);

    $this->artisan('machines:detect-offline');
    expect(m1Notified($assigned))->toBe(1)->and(m1Notified($colleague))->toBe(0);

    Machine::factory()->active($this->company)->create(['assigned_operator_id' => null, 'last_reported_at' => now()->subDays(2)]);
    $this->artisan('machines:detect-offline');
    expect(m1Notified($assigned))->toBe(2)->and(m1Notified($colleague))->toBe(1)->and(m1Notified($inactive))->toBe(0);
});

test('an offline machine that reports again comes back online', function () {
    $machine = Machine::factory()->active($this->company)->create(['code' => 'VND-0900', 'last_reported_at' => now()->subHours(30)]);
    $this->artisan('machines:detect-offline');
    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Offline);

    // A sale or stock report only touches last_reported_at; the next check (within a minute) restores it.
    $machine->forceFill(['last_reported_at' => now()])->save();
    $this->artisan('machines:detect-offline')->expectsOutputToContain('1 came back online');

    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Normal);
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.back_online', 'subject_id' => $machine->id]);

    // The heartbeat endpoint brings it back immediately too.
    $machine->forceFill(['last_reported_at' => now()->subHours(30)])->save();
    $this->artisan('machines:detect-offline');
    $this->postJson('/api/v1/machines/VND-0900/heartbeat', [], ['X-Machine-Token' => $machine->issueApiToken()])->assertOk();
    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Normal);
});

test('--now lets a demo time-travel without editing the database', function () {
    $machine = Machine::factory()->active($this->company)->create(['last_reported_at' => now()->subHours(1)]);

    $this->artisan('machines:detect-offline', ['--now' => now()->addDays(2)->toDateTimeString()])->expectsOutputToContain('1 machine(s) went offline');

    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Offline);
});

test('an admin can run the check from the Machines page; nobody else can', function () {
    $machine = Machine::factory()->active($this->company)->create(['code' => 'VND-0901', 'last_reported_at' => now()->subDays(3)]);

    $this->actingAs($this->owner)->post(route('admin.machines.offline-check'))->assertForbidden();
    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Normal);

    $this->actingAs(User::factory()->admin()->create())->post(route('admin.machines.offline-check'))
        ->assertRedirect()->assertSessionHas('success', '1 went offline (VND-0901).');
    expect($machine->refresh()->operational_status)->toBe(OperationalStatus::Offline);
});

test('offline machines show as Offline on the admin list, the status page and My machines', function () {
    Machine::factory()->active($this->company)->create(['name' => 'Silent Kiosk', 'last_reported_at' => now()->subDays(2)]);
    $this->artisan('machines:detect-offline');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.machines.index', ['status' => 'offline']))->assertOk()->assertSee('Silent Kiosk')->assertSee('1 offline');
    $this->actingAs($admin)->get(route('admin.status.index', ['status' => 'offline']))->assertOk()->assertSee('Silent Kiosk');
    $this->actingAs($this->owner)->get(route('company.machines.index', ['status' => 'offline']))->assertOk()->assertSee('Silent Kiosk')->assertSee('Offline');
});
