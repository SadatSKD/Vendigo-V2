<?php

use App\Enums\ReplenisherStatus;
use App\Enums\Role;
use App\Models\Replenisher;
use App\Models\User;
use App\Notifications\OperatorInvited;
use App\Notifications\VendigoNotification;
use App\Services\OperatorInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function companyForm(array $over = []): array
{
    return array_merge([
        'account_type' => 'replenisher',
        'name' => 'Rafiq Owner', 'email' => 'owner@pran.test', 'phone' => '01711111111',
        'password' => 'password-123', 'password_confirmation' => 'password-123',
        'company_name' => 'PRAN Foods Ltd', 'brand' => 'PRAN', 'trade_license_no' => 'TL-1234', 'tin' => '123456789012',
        'company_address' => 'Gulshan, Dhaka', 'company_phone' => '01822222222',
    ], $over);
}

test('the sign-up page offers a user and a replenisher option', function () {
    $this->get('/register')->assertOk()->assertSeeInOrder(['User', 'Replenisher'])->assertSee('Company details')->assertDontSee('Operator</button>', false);
});

test('a user signs up and lands on the user dashboard', function () {
    $this->post('/register', ['account_type' => 'user', 'name' => 'Nadia', 'email' => 'nadia@example.test', 'password' => 'password-123', 'password_confirmation' => 'password-123'])
        ->assertRedirect(route('account.dashboard'));

    expect(User::firstWhere('email', 'nadia@example.test')->role)->toBe(Role::User)
        ->and(Replenisher::count())->toBe(0);
});

test('a replenisher signup creates a pending company and waits for admin approval', function () {
    $admin = User::factory()->admin()->create();
    Notification::fake();

    $this->post('/register', companyForm())->assertRedirect(route('company.dashboard'));

    $owner = User::firstWhere('email', 'owner@pran.test');
    expect($owner->role)->toBe(Role::Replenisher)
        ->and($owner->ownedReplenisher->status)->toBe(ReplenisherStatus::Pending)
        ->and($owner->ownedReplenisher->company_name)->toBe('PRAN Foods Ltd');

    Notification::assertSentTo($admin, VendigoNotification::class);

    // Still pending: the company dashboard shows the waiting page, and operational pages are closed.
    $this->get('/company')->assertRedirect(route('company.pending'));
    $this->get(route('company.pending'))->assertOk()->assertSee('approval', false);
});

test('company details are required for a replenisher but not for a user', function () {
    $this->post('/register', companyForm(['company_name' => '', 'tin' => '', 'trade_license_no' => '']))
        ->assertSessionHasErrors(['company_name', 'tin', 'trade_license_no']);

    expect(User::count())->toBe(0);
});

test('nobody can sign up as admin or operator by tampering with the form', function () {
    $this->post('/register', ['account_type' => 'admin', 'role' => 'admin', 'name' => 'X', 'email' => 'x@example.test', 'password' => 'password-123', 'password_confirmation' => 'password-123'])
        ->assertSessionHasErrors('account_type');
    $this->post('/register', ['account_type' => 'user', 'role' => 'admin', 'name' => 'Y', 'email' => 'y@example.test', 'password' => 'password-123', 'password_confirmation' => 'password-123']);

    expect(User::firstWhere('email', 'y@example.test')->role)->toBe(Role::User)
        ->and(User::where('role', 'admin')->count())->toBe(0);
});

test('a company invites an operator who sets a password and logs in with the ID', function () {
    Notification::fake();
    $company = User::factory()->replenisher()->create()->ownedReplenisher;

    $operator = app(OperatorInvitation::class)->invite($company, 'Rahim Uddin', 'Rahim@Example.test', '01700000001');

    expect($operator->role)->toBe(Role::Operator)
        ->and($operator->replenisher_id)->toBe($company->id)
        ->and($operator->user_code)->toMatch('/^rahim\d{4}$/')
        ->and($operator->email)->toBe('rahim@example.test');

    Notification::assertSentTo($operator, OperatorInvited::class, function ($n) use ($operator) {
        $mail = $n->toMail($operator);
        $this->token = collect(explode('/', parse_url($mail->actionUrl, PHP_URL_PATH)))->last();

        return str_contains(implode(' ', $mail->introLines), $operator->user_code);
    });

    // The invited operator cannot log in with the placeholder password, then sets their own.
    $this->post('/login', ['account' => 'operator', 'login' => $operator->user_code, 'password' => 'whatever'])->assertSessionHasErrors();

    $this->post('/reset-password', ['token' => $this->token, 'email' => $operator->email, 'password' => 'my-new-pass-1', 'password_confirmation' => 'my-new-pass-1'])
        ->assertRedirect(route('login'));
    expect(Hash::check('my-new-pass-1', $operator->fresh()->password))->toBeTrue();

    $this->post('/login', ['account' => 'operator', 'login' => $operator->user_code, 'password' => 'my-new-pass-1'])
        ->assertRedirect(route('operator.dashboard'));
});
