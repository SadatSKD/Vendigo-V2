<?php

use App\Enums\DistributorStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Distributor;
use App\Models\User;

// ---- Login: email or operator ID, per tab ----------------------------------

test('a user logs in with email on the user tab and lands on the account home', function () {
    $user = User::factory()->create();

    $this->post('/login', ['login' => $user->email, 'password' => 'password', 'account' => 'user'])
        ->assertRedirect(route('account.dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('an admin logs in on the user tab and lands on the admin home', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', ['login' => $admin->email, 'password' => 'password', 'account' => 'user'])
        ->assertRedirect(route('admin.dashboard', absolute: false));
});

test('a distributor logs in on the distributor tab', function () {
    $owner = User::factory()->distributor()->create();

    $this->post('/login', ['login' => $owner->email, 'password' => 'password', 'account' => 'distributor'])
        ->assertRedirect(route('company.dashboard', absolute: false));
});

test('an operator logs in with their operator ID', function () {
    $operator = User::factory()->operator()->create();

    $this->post('/login', ['login' => $operator->user_code, 'password' => 'password', 'account' => 'operator'])
        ->assertRedirect(route('operator.dashboard', absolute: false));

    $this->assertAuthenticatedAs($operator);
});

test('operator ID is case insensitive and an operator can also use their email', function () {
    $operator = User::factory()->operator()->create();

    $this->post('/login', ['login' => strtoupper($operator->user_code), 'password' => 'password', 'account' => 'operator'])->assertRedirect();
    $this->assertAuthenticatedAs($operator);

    auth()->logout();
    $this->post('/login', ['login' => $operator->email, 'password' => 'password', 'account' => 'operator'])->assertRedirect();
    $this->assertAuthenticatedAs($operator);
});

test('the wrong tab for the account fails with the generic message', function () {
    $operator = User::factory()->operator()->create();

    $this->post('/login', ['login' => $operator->user_code, 'password' => 'password', 'account' => 'user'])
        ->assertSessionHasErrors(['login' => trans('auth.failed')]);

    $this->assertGuest();
});

test('a user_code login works on the matching tab for any role', function () {
    $user = User::factory()->create(['user_code' => 'maya1234']);

    $this->post('/login', ['login' => 'maya1234', 'password' => 'password', 'account' => 'user'])->assertRedirect();
    // user_code lookup is intentionally role agnostic here; the tab check keeps tabs honest.
    $this->assertAuthenticatedAs($user);
});

test('an invited operator with no password yet cannot log in', function () {
    $operator = User::factory()->invited()->create();

    $this->post('/login', ['login' => $operator->user_code ?? $operator->email, 'password' => 'anything', 'account' => 'operator'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('an inactive account is refused with a clear message after the right password', function () {
    $user = User::factory()->create();
    $user->forceFill(['status' => UserStatus::Inactive])->save();

    $this->post('/login', ['login' => $user->email, 'password' => 'password', 'account' => 'user'])
        ->assertSessionHasErrors('login');

    expect(session('errors')->first('login'))->toContain('deactivated');
    $this->assertGuest();
});

test('a user deactivated mid session is signed out on the next request', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->forceFill(['status' => UserStatus::Inactive])->save();

    $this->get('/account')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('login is rate limited after five failures', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['login' => $user->email, 'password' => 'nope']);
    }

    $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('login records the last login time', function () {
    $user = User::factory()->create();

    $this->post('/login', ['login' => $user->email, 'password' => 'password']);

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

// ---- Role gates ---------------------------------------------------------------

test('guests are sent to login from every role area', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/admin', '/company', '/operator', '/account', '/profile']);

test('each role can open its own home', function (string $state, string $url) {
    $user = $state === 'user' ? User::factory()->create() : User::factory()->{$state}()->create();

    $this->actingAs($user)->get($url)->assertOk();
})->with([
    ['admin', '/admin'],
    ['distributor', '/company'],
    ['operator', '/operator'],
    ['user', '/account'],
]);

test('a role cannot open another role area', function (string $state, string $url) {
    $user = $state === 'user' ? User::factory()->create() : User::factory()->{$state}()->create();

    $this->actingAs($user)->get($url)->assertForbidden();
})->with([
    ['operator', '/admin'],
    ['distributor', '/admin'],
    ['user', '/admin'],
    ['user', '/company'],
    ['admin', '/operator'],
    ['distributor', '/operator'],
    ['operator', '/account'],
]);

test('/dashboard forwards to the role home', function () {
    $this->actingAs(User::factory()->operator()->create())->get('/dashboard')
        ->assertRedirect(route('operator.dashboard'));
});

// ---- Company approval -----------------------------------------------------------

test('a distributor with an unapproved company is held on the pending page', function (DistributorStatus $status) {
    $owner = User::factory()->distributor($status)->create();

    $this->actingAs($owner)->get('/company')->assertRedirect(route('company.pending'));
    $this->actingAs($owner)->get('/company/pending')->assertOk()->assertSee($owner->ownedDistributor->company_name);
})->with([DistributorStatus::Pending, DistributorStatus::Rejected, DistributorStatus::Suspended]);

test('a distributor with no company yet is held on the pending page', function () {
    $owner = User::factory()->create();
    $owner->forceFill(['role' => Role::Distributor])->save();

    $this->actingAs($owner)->get('/company')->assertRedirect(route('company.pending'));
    $this->actingAs($owner)->get('/company/pending')->assertOk();
});

test('an operator of an unapproved company is blocked', function () {
    $company = Distributor::factory()->create(['status' => DistributorStatus::Pending]);
    $operator = User::factory()->operator($company)->create();

    $this->actingAs($operator)->get('/operator')->assertForbidden();
});

// ---- Registration -----------------------------------------------------------------

test('public registration always creates a plain user, even if a role is posted', function () {
    $this->post('/register', [
        'name' => 'Mallory',
        'email' => 'mallory@example.com',
        'phone' => '+880 1711-000000',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
        'distributor_id' => 1,
    ])->assertRedirect(route('account.dashboard', absolute: false));

    $user = User::where('email', 'mallory@example.com')->firstOrFail();
    expect($user->role)->toBe(Role::User)
        ->and($user->distributor_id)->toBeNull()
        ->and($user->phone)->toBe('+880 1711-000000');
});

test('profile phone can be updated and bad numbers are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => '01711000000'])
        ->assertSessionHasNoErrors();
    expect($user->fresh()->phone)->toBe('01711000000');

    $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => 'call me maybe'])
        ->assertSessionHasErrors('phone');
});
