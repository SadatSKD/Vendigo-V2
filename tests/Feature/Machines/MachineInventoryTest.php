<?php

use App\Enums\AllocationStatus;
use App\Enums\MachineLifecycle;
use App\Events\MachineUpdated;
use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\MachineAllocation;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/** M1-1 Machine inventory and location (admin) · Member 1 · Eeshan */
function m1Admin(): User
{
    return User::factory()->admin()->create();
}

function m1MachineForm(array $overrides = []): array
{
    return array_merge([
        'name' => 'BRAC University - Merul Badda Campus',
        'model' => 'VM-350',
        'address' => 'Kha 224, Progati Sarani, Merul Badda, Dhaka 1212',
        'contact_name' => 'Rafiq Hasan',
        'contact_phone' => '01711000000',
        'lat' => '23.7730123',
        'lng' => '90.4248456',
    ], $overrides);
}

test('the add-machine page shows the map picker instead of the stub', function () {
    $this->actingAs(m1Admin())->get(route('admin.machines.create'))->assertOk()
        ->assertDontSee('Not built yet')->assertSee('locationPicker', false)->assertSee('name="lat"', false)->assertSee('name="lng"', false);
});

test('an admin adds a machine: next code, the pin is saved at the clicked coordinates, token shown once', function () {
    Event::fake([MachineUpdated::class]);
    Machine::factory()->create(['code' => 'VND-0041']);
    Machine::factory()->retired()->create(['code' => 'VND-0042'])->delete(); // codes are never reused

    $response = $this->actingAs(m1Admin())->post(route('admin.machines.store'), m1MachineForm());

    $machine = Machine::where('code', 'VND-0043')->firstOrFail();
    $response->assertRedirect(route('admin.machines.show', $machine))->assertSessionHas('machine_token');

    expect($machine->lat)->toBe(23.7730123)->and($machine->lng)->toBe(90.4248456)
        ->and($machine->lifecycle)->toBe(MachineLifecycle::Available)
        ->and($machine->replenisher_id)->toBeNull()
        ->and($machine->api_token_hash)->toBe(hash('sha256', session('machine_token')));
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.created', 'subject_id' => $machine->id]);
    Event::assertDispatched(MachineUpdated::class, fn ($e) => $e->machine->is($machine));

    // Shown once: the next page view no longer has it.
    $this->get(route('admin.machines.show', $machine))->assertOk()->assertDontSee(session('machine_token'));
});

test('the location is required and must be real coordinates', function () {
    $admin = m1Admin();

    $this->actingAs($admin)->post(route('admin.machines.store'), m1MachineForm(['lat' => '', 'lng' => '']))
        ->assertSessionHasErrors(['lat' => 'Pick the machine\'s location on the map (or type the latitude).', 'lng']);
    $this->actingAs($admin)->post(route('admin.machines.store'), m1MachineForm(['lat' => '123', 'lng' => 'east']))->assertSessionHasErrors(['lat', 'lng']);
    $this->actingAs($admin)->post(route('admin.machines.store'), m1MachineForm(['name' => '', 'address' => '']))->assertSessionHasErrors(['name', 'address']);

    expect(Machine::count())->toBe(0);
});

test('an admin edits a machine and moves its pin; the change is audited with before and after', function () {
    Event::fake([MachineUpdated::class]);
    $machine = Machine::factory()->create(['name' => 'Old name', 'lat' => 23.7, 'lng' => 90.4]);

    $this->actingAs(m1Admin())->put(route('admin.machines.update', $machine), m1MachineForm(['name' => 'New name', 'lat' => '23.8123456', 'lng' => '90.3654321']))
        ->assertRedirect(route('admin.machines.show', $machine));

    expect($machine->refresh())->name->toBe('New name')->lat->toBe(23.8123456)->lng->toBe(90.3654321);
    $log = AuditLog::where('action', 'machine.updated')->firstOrFail();
    expect($log->meta['before']['name'])->toBe('Old name')->and($log->meta['after']['name'])->toBe('New name');
    Event::assertDispatched(MachineUpdated::class);
});

test('a retired machine disappears from the finder and the public map', function () {
    $machine = Machine::factory()->create(['code' => 'VND-0500', 'name' => 'Retire Me Kiosk']);
    $this->getJson(route('api.public.machines'))->assertJsonFragment(['code' => 'VND-0500']);

    $this->actingAs(m1Admin())->post(route('admin.machines.retire', $machine))->assertRedirect()->assertSessionHas('success');

    expect($machine->refresh()->lifecycle)->toBe(MachineLifecycle::Retired);
    auth()->logout();
    $this->getJson(route('api.public.machines'))->assertJsonMissing(['code' => 'VND-0500']);
    $this->get(route('finder.show', 'VND-0500'))->assertNotFound();
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.retired', 'subject_id' => $machine->id]);
});

test('an active machine cannot be retired; a suspended one can and its allocation ends', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;
    $active = Machine::factory()->active($company)->create();
    $suspended = Machine::factory()->suspended($company)->create();
    $allocation = MachineAllocation::factory()->create(['machine_id' => $suspended->id, 'replenisher_id' => $company->id, 'status' => AllocationStatus::Suspended]);
    $admin = m1Admin();

    $this->actingAs($admin)->post(route('admin.machines.retire', $active))->assertSessionHasErrors('machine');
    expect($active->refresh()->lifecycle)->toBe(MachineLifecycle::Active);

    $this->actingAs($admin)->post(route('admin.machines.retire', $suspended))->assertSessionHasNoErrors();
    expect($suspended->refresh())->lifecycle->toBe(MachineLifecycle::Retired)->replenisher_id->toBeNull()
        ->and($allocation->refresh()->status)->toBe(AllocationStatus::Ended);
});

test('a retired machine can be returned to the pool', function () {
    $machine = Machine::factory()->retired()->create();

    $this->actingAs(m1Admin())->post(route('admin.machines.restore', $machine))->assertSessionHasNoErrors();

    expect($machine->refresh()->lifecycle)->toBe(MachineLifecycle::Available);
});

test('regenerating the API token makes the old one stop working', function () {
    $machine = Machine::factory()->active()->create(['code' => 'VND-0600']);
    $old = $machine->issueApiToken();
    $this->postJson('/api/v1/machines/VND-0600/heartbeat', [], ['X-Machine-Token' => $old])->assertOk();

    $this->actingAs(m1Admin())->post(route('admin.machines.token', $machine))->assertSessionHas('machine_token');
    $new = session('machine_token');

    $this->postJson('/api/v1/machines/VND-0600/heartbeat', [], ['X-Machine-Token' => $old])->assertUnauthorized();
    $this->postJson('/api/v1/machines/VND-0600/heartbeat', [], ['X-Machine-Token' => $new])->assertOk();
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.token_regenerated', 'subject_id' => $machine->id]);
});

test('the machine page shows details, the map and the actions', function () {
    $machine = Machine::factory()->create(['name' => 'Detail Page Kiosk', 'contact_name' => 'Nusrat Jahan']);

    $this->actingAs(m1Admin())->get(route('admin.machines.show', $machine))->assertOk()
        ->assertSee('Detail Page Kiosk')->assertSee('Nusrat Jahan')->assertSee('Allocate machine')->assertSee('Create token')
        ->assertSee('data-no-live', false)->assertSee('data-live', false);
});

test('only admins add, edit, retire or allocate machines', function () {
    $machine = Machine::factory()->create();
    $company = User::factory()->replenisher()->create();
    $operator = User::factory()->operator($company->ownedReplenisher)->create();

    // Company users are stopped either by the role check (403) or, for URLs with a machine in them, by the
    // tenant scope first (404: a machine outside your company does not exist for you). Both refuse.
    $refused = fn ($response) => expect($response->status())->toBeIn([403, 404]);

    foreach ([$company, $operator] as $user) {
        $this->actingAs($user)->get(route('admin.machines.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.machines.store'), m1MachineForm())->assertForbidden();
        $refused($this->actingAs($user)->put(route('admin.machines.update', $machine), m1MachineForm()));
        $refused($this->actingAs($user)->post(route('admin.machines.retire', $machine)));
        $refused($this->actingAs($user)->post(route('admin.machines.allocate', $machine), ['replenisher_id' => $company->companyId()]));
        $refused($this->actingAs($user)->post(route('admin.machines.token', $machine)));
    }

    expect(Machine::withoutTenancy()->count())->toBe(1)->and(Machine::withoutTenancy()->find($machine->id)->lifecycle)->toBe(MachineLifecycle::Available);
});
