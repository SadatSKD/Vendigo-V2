<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Enums\FaultSource;
use App\Enums\FaultType;
use App\Enums\MachineLifecycle;
use App\Enums\Role;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\User;
use App\Modules\Faults\Actions\FaultWorkflow;
use App\Modules\Faults\Http\Requests\ReportFaultRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * M1-3 Fault page and workflow actions for every signed-in role · owner: Member 1 · Eeshan.
 * Route binding applies the tenant scope, so another company's fault is a 404; FaultPolicy::view then
 * limits operators to their own faults. Who may do which step is decided by FaultWorkflow.
 */
class FaultController extends Controller
{
    public function __construct(private FaultWorkflow $workflow) {}

    /** "Report a fault" for signed-in users: pick one of the machines you can see. */
    public function create(Request $request): View
    {
        $machines = $this->reportableMachines($request->user())->orderBy('code')->get(['id', 'code', 'name']);

        return view('modules.faults.fault-create', [
            'machines' => $machines,
            'selected' => $request->query('machine'),
            'typeOptions' => FaultType::options(),
            'severityOptions' => Severity::options(),
            'back' => self::indexRoute($request->user()),
        ]);
    }

    public function store(ReportFaultRequest $request): RedirectResponse
    {
        $request->validate(['machine' => ['required', 'string']], ['machine.required' => 'Choose the machine with the problem.']);
        $machine = $this->reportableMachines($request->user())->where('code', $request->input('machine'))->first();

        if (! $machine) {
            return back()->withInput()->withErrors(['machine' => 'Choose one of the machines in the list.']);
        }

        $fault = $this->workflow->report($machine, $request->validated(), $request->user(), FaultSource::Web);

        return redirect()->route('faults.show', $fault)->with('success', $fault->escalated_at
            ? 'Fault reported. It is a hardware problem, so it went straight to Vendigo.'
            : 'Fault reported. The company running the machine has been told.');
    }

    public function show(Request $request, Fault $fault): View
    {
        $this->authorize('view', $fault);
        $fault->load(['machine:id,code,name,address,replenisher_id', 'replenisher:id,company_name,brand', 'reporter:id,name,role', 'assignee:id,name,user_code', 'closer:id,name']);
        $actions = $this->workflow->actionsFor($fault, $request->user());

        return view('modules.faults.fault-show', [
            'fault' => $fault,
            'actions' => $actions,
            'operators' => in_array('assign', $actions, true) ? $this->workflow->operatorsFor($fault) : collect(),
            'back' => self::indexRoute($request->user()),
        ]);
    }

    public function assign(Request $request, Fault $fault): RedirectResponse
    {
        $this->authorize('view', $fault);
        $data = $request->validate(['operator_id' => ['required', 'integer']], ['operator_id.required' => 'Choose an operator.']);
        $operator = User::find($data['operator_id']);

        if (! $operator) {
            return back()->withErrors(['operator_id' => 'Choose an active operator of the company that runs this machine.']);
        }

        $this->workflow->assign($fault, $operator, $request->user());

        return back()->with('success', "Assigned to {$operator->name}.");
    }

    public function escalate(Request $request, Fault $fault): RedirectResponse
    {
        $this->authorize('view', $fault);
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? null;
        $this->workflow->escalate($fault, $request->user(), $reason);

        return back()->with('success', 'Escalated to Vendigo. Their team has been told.');
    }

    public function resolve(Request $request, Fault $fault): RedirectResponse
    {
        $this->authorize('view', $fault);
        $notes = $request->validate(['resolution_notes' => ['required', 'string', 'min:5', 'max:1000']],
            ['resolution_notes.required' => 'Say what was done to fix it.', 'resolution_notes.min' => 'Add a few more words about the fix.'])['resolution_notes'];
        $this->workflow->resolve($fault, $notes, $request->user());

        return back()->with('success', 'Marked as resolved.');
    }

    public function close(Request $request, Fault $fault): RedirectResponse
    {
        $this->authorize('view', $fault);
        $this->workflow->close($fault, $request->user());

        return back()->with('success', 'Fault closed.');
    }

    /** Machines this user may report on: admin all, company its own, operator its assigned ones, public users the map. */
    private function reportableMachines(User $user): Builder
    {
        $inService = fn (Builder $q) => $q->where('lifecycle', '!=', MachineLifecycle::Retired->value);

        return match ($user->role) {
            Role::Admin => Machine::query()->tap($inService),
            Role::Replenisher => Machine::query()->tap($inService),               // tenant scope = own company
            Role::Operator => Machine::query()->tap($inService)->where('assigned_operator_id', $user->id),
            default => Machine::withoutTenancy()->visibleOnMap(),
        };
    }

    public static function indexRoute(User $user): string
    {
        return route(match ($user->role) {
            Role::Admin => 'admin.faults.index',
            Role::Replenisher => 'company.faults.index',
            Role::Operator => 'operator.faults.index',
            default => 'account.faults.index',
        });
    }
}
