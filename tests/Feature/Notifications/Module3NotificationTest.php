<?php

use App\Enums\FaultType;
use App\Enums\OperationalStatus;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Product;
use App\Models\User;
use App\Notifications\Channels\SendGridChannel;
use App\Notifications\VendigoNotification;
use App\Services\MachineStatusService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function module3InboxEntry(User $user, string $title)
{
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => VendigoNotification::class,
        'data' => ['title' => $title, 'body' => 'Test inbox message', 'type' => 'machine.offline'],
    ]);
}

test('module 3 inbox is private and can mark messages read or unread', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $mine = module3InboxEntry($owner, 'My low stock alert');
    $foreign = module3InboxEntry($other, 'Private message for someone else');

    $this->actingAs($owner)->get(route('notifications.index', ['status' => 'unread']))
        ->assertOk()->assertSee('My low stock alert')->assertDontSee('Private message for someone else');
    $this->post(route('notifications.read', $foreign->id))->assertNotFound();
    $this->post(route('notifications.unread', $foreign->id))->assertNotFound();
    $this->post(route('notifications.read', $mine->id))->assertRedirect();
    expect($mine->refresh()->read_at)->not->toBeNull();
    $this->get(route('notifications.index', ['status' => 'unread']))->assertDontSee('My low stock alert');
    $this->get(route('notifications.index', ['status' => 'read']))->assertSee('My low stock alert');
    $this->post(route('notifications.unread', $mine->id))->assertRedirect();
    expect($mine->refresh()->read_at)->toBeNull();
    $this->post(route('notifications.read-all'))->assertRedirect();
    expect($owner->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

test('critical notifications request database, broadcast and email; other notifications stay in app', function () {
    config(['services.sendgrid.notification_driver' => 'sendgrid']);
    Notification::fake();
    $user = User::factory()->create();
    $service = app(NotificationService::class);

    foreach (['machine.needs_restocking', 'machine.out_of_stock', 'machine.offline', 'fault.assigned'] as $type) {
        $service->send($user, $type, ['title' => 'Alert', 'body' => 'Check machine']);
        Notification::assertSentTo($user, VendigoNotification::class, fn ($n, $channels) =>
            $n->type === $type && $n->email && in_array('database', $channels, true) &&
            in_array('broadcast', $channels, true) && in_array(SendGridChannel::class, $channels, true));
    }
    $service->send($user, 'fault.reported', ['title' => 'Report', 'body' => 'New report']);
    Notification::assertSentTo($user, VendigoNotification::class, fn ($n, $channels) =>
        $n->type === 'fault.reported' && ! $n->email && ! in_array(SendGridChannel::class, $channels, true));
});

test('low stock transition requests email once, not on every refresh', function () {
    Notification::fake();
    $owner = User::factory()->distributor()->create();
    $company = $owner->ownedDistributor;
    $machine = Machine::factory()->active($company)->create([
        'operational_status' => OperationalStatus::Normal, 'last_reported_at' => now(), 'low_stock_threshold' => 3,
    ]);
    MachineSlot::factory()->create([
        'machine_id' => $machine->id,
        'product_id' => Product::factory()->create(['distributor_id' => $company->id])->id,
        'current_qty' => 2, 'capacity' => 10, 'low_stock_threshold' => 3,
    ]);
    $status = app(MachineStatusService::class);
    $status->refresh($machine->refresh());
    $status->refresh($machine->refresh());

    Notification::assertSentTo($owner, VendigoNotification::class, fn ($n) => $n->type === 'machine.needs_restocking' && $n->email);
    expect(Notification::sent($owner, VendigoNotification::class)->filter(fn ($n) => $n->type === 'machine.needs_restocking')->count())->toBe(1);
});

test('offline command triggers owner email notification once per outage', function () {
    Notification::fake();
    $owner = User::factory()->distributor()->create();
    Machine::factory()->active($owner->ownedDistributor)->create([
        'last_reported_at' => now()->subDays(30), 'operational_status' => OperationalStatus::Normal,
    ]);

    $this->artisan('machines:detect-offline')->assertExitCode(0);
    $this->artisan('machines:detect-offline')->assertExitCode(0);

    Notification::assertSentTo($owner, VendigoNotification::class, fn ($n) => $n->type === 'machine.offline' && $n->email);
    expect(Notification::sent($owner, VendigoNotification::class)->filter(fn ($n) => $n->type === 'machine.offline')->count())->toBe(1);
});

test('assigning a minor fault sends the assigned operator an email notification', function () {
    Notification::fake();
    $owner = User::factory()->distributor()->create();
    $company = $owner->ownedDistributor;
    $operator = User::factory()->operator($company)->create();
    $machine = Machine::factory()->active($company)->create();
    $fault = Fault::factory()->ofType(FaultType::Jam)->reportedBy(User::factory()->create())->create(['machine_id' => $machine->id, 'distributor_id' => $company->id]);

    $this->actingAs($owner)->post(route('faults.assign', $fault), ['operator_id' => $operator->id])->assertSessionHasNoErrors();
    Notification::assertSentTo($operator, VendigoNotification::class, fn ($n) => $n->type === 'fault.assigned' && $n->email);
});

test('sendgrid channel posts correct bearer authenticated email request without real network use', function () {
    config(['services.sendgrid.key' => 'test-only-key', 'services.sendgrid.sandbox' => false,
        'mail.from.address' => 'verified@example.test', 'mail.from.name' => 'Vendigo']);
    Http::preventStrayRequests();
    Http::fake(['https://api.sendgrid.com/v3/mail/send' => Http::response('', 202)]);
    $user = User::factory()->create();

    app(SendGridChannel::class)->send($user, new VendigoNotification('machine.offline', ['title' => 'Machine offline', 'body' => 'Check VND-0001.'], true));

    Http::assertSent(fn ($request) => $request->url() === 'https://api.sendgrid.com/v3/mail/send' &&
        $request->hasHeader('Authorization', 'Bearer test-only-key') &&
        $request['personalizations'][0]['to'][0]['email'] === $user->email &&
        $request['from']['email'] === 'verified@example.test' &&
        $request['subject'] === 'Machine offline');
});
