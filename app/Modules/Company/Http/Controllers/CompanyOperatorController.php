<?php

namespace App\Modules\Company\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OperatorInvitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * M1-4 Company and operator management · owner: Member 1 · Eeshan.
 * Built: list, invite (name, email, phone → ID + set-password email), resend, deactivate/reactivate, assign machines.
 */
class CompanyOperatorController extends Controller
{
    public function index(): View
    {
        $cid = auth()->user()->companyId();

        return view('modules.company.company-operators-index', [
            'operators' => User::where('distributor_id', $cid)->where('role', 'operator')->orderBy('name')->get(),
            'machines' => Machine::where('distributor_id', $cid)->orderBy('code')->get(['id', 'code', 'name', 'assigned_operator_id']),
        ]);
    }

    public function store(Request $request, OperatorInvitation $invitation, AuditLogger $audit): RedirectResponse
    {
        $company = $this->company();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $operator = $invitation->invite($company, $data['name'], $data['email'], $data['phone'] ?? null);
        $audit->log('operator.invited', $operator, ['user_code' => $operator->user_code]);

        return back()->with('success', "{$operator->name} was added. Their ID is {$operator->user_code}; we emailed them a link to set a password.");
    }

    public function resend(User $operator, OperatorInvitation $invitation): RedirectResponse
    {
        $this->own($operator);
        $invitation->resend($operator);

        return back()->with('success', "A new invitation was sent to {$operator->email}.");
    }

    public function toggle(User $operator, AuditLogger $audit): RedirectResponse
    {
        $this->own($operator);
        $activate = ! $operator->isActive();

        $operator->forceFill(['status' => $activate ? UserStatus::Active : UserStatus::Inactive])->save();
        if (! $activate) {
            Machine::where('assigned_operator_id', $operator->id)->update(['assigned_operator_id' => null]); // nobody's machines stay with a locked-out operator
        }
        $audit->log($activate ? 'operator.reactivated' : 'operator.deactivated', $operator);

        return back()->with('success', $activate ? "{$operator->name} can sign in again." : "{$operator->name} was deactivated and their machines were unassigned.");
    }

    public function assign(Request $request, User $operator, AuditLogger $audit): RedirectResponse
    {
        $this->own($operator);
        abort_unless($operator->isActive(), 422, 'Reactivate this operator first.');

        $mine = Machine::where('distributor_id', $operator->distributor_id);
        $ids = $mine->pluck('id');
        $chosen = collect($request->validate(['machines' => ['nullable', 'array'], 'machines.*' => ['integer', Rule::in($ids)]])['machines'] ?? []);

        Machine::where('assigned_operator_id', $operator->id)->whereNotIn('id', $chosen)->update(['assigned_operator_id' => null]);
        Machine::whereIn('id', $chosen)->update(['assigned_operator_id' => $operator->id]);
        $audit->log('operator.machines_assigned', $operator, ['machines' => $chosen->count()]);

        return back()->with('success', "{$operator->name} now looks after {$chosen->count()} machine(s).");
    }

    private function company()
    {
        $company = auth()->user()->ownedDistributor;
        $this->authorize('manageOperators', $company);

        return $company;
    }

    /** The operator must belong to the signed-in company, otherwise it is as if they do not exist. */
    private function own(User $operator): void
    {
        $this->company();
        abort_unless($operator->isOperator() && $operator->distributor_id === auth()->user()->companyId(), 404);
    }
}
