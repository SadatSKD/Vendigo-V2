<?php

use App\Enums\UserStatus;
use App\Models\Machine;
use App\Models\Replenisher;
use App\Models\User;
use App\Notifications\OperatorInvited;
use Illuminate\Support\Facades\Notification;

function owner(): User
{
    return User::factory()->replenisher()->create();
}

test('a company adds an operator: ID generated, linked to the company, invitation emailed', function () {
    Notification::fake();
    $owner = owner();

    $this->actingAs($owner)->post(route('company.operators.store'), ['name' => 'Rahim Uddin', 'email' => 'Rahim@Example.test', 'phone' => '01700000000'])
        ->assertRedirect()->assertSessionHas('success');

    $op = User::where('email', 'rahim@example.test')->firstOrFail();
    expect($op->isOperator())->toBeTrue()->and($op->replenisher_id)->toBe($owner->companyId())->and($op->user_code)->toMatch('/^rahim\d{4}$/');
    Notification::assertSentTo($op, OperatorInvited::class);
    $this->assertDatabaseHas('audit_logs', ['action' => 'operator.invited', 'replenisher_id' => $owner->companyId()]);
});

test('the form validates and refuses a duplicate email', function () {
    $owner = owner();
    User::factory()->create(['email' => 'taken@example.test']);

    $this->actingAs($owner)->post(route('company.operators.store'), ['name' => '', 'email' => 'nope'])->assertSessionHasErrors(['name', 'email']);
    $this->actingAs($owner)->post(route('company.operators.store'), ['name' => 'A B', 'email' => 'taken@example.test'])->assertSessionHasErrors('email');
});

test('only an approved company owner can add operators', function () {
    $this->actingAs(User::factory()->admin()->create())->post(route('company.operators.store'), ['name' => 'A B', 'email' => 'a@example.test'])->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('company.operators.store'), ['name' => 'A B', 'email' => 'a@example.test'])->assertForbidden();
});

test('resend sends a fresh invitation', function () {
    Notification::fake();
    $owner = owner();
    $op = User::factory()->operator($owner->ownedReplenisher)->create();

    $this->actingAs($owner)->post(route('company.operators.resend', $op))->assertRedirect();

    Notification::assertSentTo($op, OperatorInvited::class);
});

test('deactivating locks the operator out and frees their machines; reactivating restores access', function () {
    $owner = owner();
    $op = User::factory()->operator($owner->ownedReplenisher)->create();
    $machine = Machine::factory()->active($owner->ownedReplenisher)->create(['assigned_operator_id' => $op->id]);

    $this->actingAs($owner)->post(route('company.operators.toggle', $op));
    expect($op->refresh()->status)->toBe(UserStatus::Inactive)->and($machine->refresh()->assigned_operator_id)->toBeNull();
    $this->actingAs($op)->get(route('operator.dashboard'))->assertRedirect(route('login'));

    $this->actingAs($owner)->post(route('company.operators.toggle', $op));
    expect($op->refresh()->status)->toBe(UserStatus::Active);
});

test('machines can be assigned, but only the company\'s own', function () {
    $owner = owner();
    $op = User::factory()->operator($owner->ownedReplenisher)->create();
    $mine = Machine::factory()->active($owner->ownedReplenisher)->create();
    $other = Machine::factory()->active(Replenisher::factory()->create())->create();

    $this->actingAs($owner)->post(route('company.operators.assign', $op), ['machines' => [$mine->id]])->assertSessionHasNoErrors();
    expect($mine->refresh()->assigned_operator_id)->toBe($op->id);

    $this->actingAs($owner)->post(route('company.operators.assign', $op), ['machines' => [$other->id]])->assertSessionHasErrors('machines.0');
    expect($other->refresh()->assigned_operator_id)->toBeNull();

    $this->actingAs($owner)->post(route('company.operators.assign', $op), ['machines' => []]);
    expect($mine->refresh()->assigned_operator_id)->toBeNull();
});

test('another company\'s operator cannot be touched', function () {
    $owner = owner();
    $foreign = User::factory()->operator(Replenisher::factory()->create())->create();

    foreach (['resend', 'toggle', 'assign'] as $route) {
        $this->actingAs($owner)->post(route("company.operators.$route", $foreign))->assertNotFound();
    }
});

test('the operators page shows the add form and the actions', function () {
    $owner = owner();
    User::factory()->operator($owner->ownedReplenisher)->create();

    $this->actingAs($owner)->get(route('company.operators.index'))->assertOk()->assertSee('Add an operator')->assertSee('Resend invite')->assertSee('Deactivate');
});
