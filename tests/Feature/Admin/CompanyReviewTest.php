<?php

use App\Enums\ReplenisherStatus;
use App\Models\Replenisher;
use App\Models\User;

function pendingCompany(): Replenisher
{
    return User::factory()->replenisher(ReplenisherStatus::Pending)->create()->ownedReplenisher;
}

function review(Replenisher $company, string $action, array $data = [])
{
    return test()->actingAs(User::factory()->admin()->create())->post(route('admin.companies.review', [$company, $action]), $data);
}

test('approving a pending company lets it in, is audited and notifies the owner', function () {
    $company = pendingCompany();

    review($company, 'approve')->assertRedirect()->assertSessionHas('success');

    expect($company->refresh()->status)->toBe(ReplenisherStatus::Approved)->and($company->reviewed_at)->not->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['action' => 'company.approved', 'replenisher_id' => $company->id]);
    expect($company->owner->notifications()->count())->toBe(1);

    $this->actingAs($company->owner)->get(route('company.dashboard'))->assertOk();
});

test('rejecting needs a reason and keeps the company out', function () {
    $company = pendingCompany();

    review($company, 'reject')->assertSessionHasErrors('note');
    expect($company->refresh()->status)->toBe(ReplenisherStatus::Pending);

    review($company, 'reject', ['note' => 'Trade licence unreadable'])->assertSessionHasNoErrors();
    expect($company->refresh()->status)->toBe(ReplenisherStatus::Rejected)->and($company->review_note)->toBe('Trade licence unreadable');
    $this->actingAs($company->owner)->get(route('company.dashboard'))->assertRedirect(route('company.pending'));
});

test('an approved company can be suspended with a reason and reinstated', function () {
    $company = User::factory()->replenisher()->create()->ownedReplenisher;

    review($company, 'suspend')->assertSessionHasErrors('note');
    review($company, 'suspend', ['note' => 'Unpaid renewals']);
    expect($company->refresh()->status)->toBe(ReplenisherStatus::Suspended);

    review($company, 'approve');
    expect($company->refresh()->status)->toBe(ReplenisherStatus::Approved);
});

test('a decision that does not fit the current status is refused', function () {
    $approved = User::factory()->replenisher()->create()->ownedReplenisher;

    review($approved, 'reject', ['note' => 'x'])->assertSessionHasErrors('note');
    expect($approved->refresh()->status)->toBe(ReplenisherStatus::Approved);
});

test('only an admin can review a company', function () {
    $company = pendingCompany();

    $this->actingAs(User::factory()->replenisher()->create())->post(route('admin.companies.review', [$company, 'approve']))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('admin.companies.review', [$company, 'approve']))->assertForbidden();
    auth()->forgetGuards();
    $this->post(route('admin.companies.review', [$company, 'approve']))->assertRedirect(route('login'));
    expect($company->refresh()->status)->toBe(ReplenisherStatus::Pending);
});

test('the approvals page shows decision buttons for pending companies', function () {
    pendingCompany();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.approvals.index'))->assertOk()->assertSee('Approve')->assertSee('Reject');
});
