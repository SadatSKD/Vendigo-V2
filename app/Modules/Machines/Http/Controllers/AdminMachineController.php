<?php

namespace App\Modules\Machines\Http\Controllers;

use App\Enums\DistributorStatus;
use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Machine;
use App\Modules\Machines\Actions\MachineInventory;
use App\Modules\Machines\Actions\OfflineDetector;
use App\Modules\Machines\Http\Requests\MachineRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * M1-1 Machine inventory, location and allocation · owner: Member 1 · Eeshan.
 * Admin: list (filters), add / edit with the Google Maps location picker, machine page with allocation,
 * API token (shown once) and retire / return to pool. All writes go through MachineInventory.
 * Offline detection can also be run on demand from the list (OfflineDetector).
 */
class AdminMachineController extends Controller
{
    public function __construct(private MachineInventory $inventory) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Machine::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'lifecycle' => ['nullable', 'in:'.implode(',', array_column(MachineLifecycle::cases(), 'value'))],
            'status' => ['nullable', 'in:'.implode(',', array_column(OperationalStatus::cases(), 'value'))],
            'company' => ['nullable', 'integer'],
        ]);

        $machines = Machine::query()
            ->with('distributor:id,company_name,brand')
            ->withSum('slots as stock_qty', 'current_qty')
            ->withSum('slots as stock_capacity', 'capacity')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")->orWhere('address', 'like', "%{$term}%")))
            ->when($filters['lifecycle'] ?? null, fn ($q, $v) => $q->where('lifecycle', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('operational_status', $v))
            ->when($filters['company'] ?? null, fn ($q, $v) => $q->where('distributor_id', $v))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        $byLifecycle = Machine::query()->selectRaw('lifecycle, count(*) c')->groupBy('lifecycle')->pluck('c', 'lifecycle');
        $needAttention = Machine::query()->whereIn('operational_status', ['offline', 'out_of_stock', 'needs_restocking'])->count();

        return view('modules.machines.admin-machines-index', [
            'machines' => $machines,
            'lifecycleOptions' => MachineLifecycle::options(),
            'statusOptions' => OperationalStatus::options(),
            'companyOptions' => Distributor::orderBy('company_name')->pluck('company_name', 'id')->all(),
            'totals' => [
                'all' => $byLifecycle->sum(),
                'active' => $byLifecycle['active'] ?? 0,
                'pool' => $byLifecycle['available'] ?? 0,
                'attention' => $needAttention,
                'offline' => Machine::query()->where('operational_status', 'offline')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Machine::class);

        return view('modules.machines.admin-machines-create', ['machine' => new Machine]);
    }

    public function store(MachineRequest $request): RedirectResponse
    {
        [$machine, $token] = $this->inventory->create($request->machineData());

        return redirect()->route('admin.machines.show', $machine)
            ->with('success', "{$machine->code} was added to the Vendigo pool.")
            ->with('machine_token', $token);
    }

    public function show(Machine $machine): View
    {
        $this->authorize('view', $machine);

        $machine->load(['distributor:id,company_name,brand,status', 'assignedOperator:id,name,user_code', 'currentAllocation'])
            ->loadSum('slots as stock_qty', 'current_qty')->loadSum('slots as stock_capacity', 'capacity')->loadCount('slots');

        return view('modules.machines.admin-machines-show', [
            'machine' => $machine,
            'allocations' => $machine->allocations()->withoutGlobalScopes()->with('distributor:id,company_name,brand')->latest()->limit(5)->get(),
            'companyOptions' => Distributor::where('status', DistributorStatus::Approved->value)->orderBy('company_name')->pluck('company_name', 'id')->all(),
            'token' => session('machine_token'),
        ]);
    }

    public function edit(Machine $machine): View
    {
        $this->authorize('update', $machine);

        return view('modules.machines.admin-machines-edit', ['machine' => $machine]);
    }

    public function update(MachineRequest $request, Machine $machine): RedirectResponse
    {
        $this->inventory->update($machine, $request->machineData());

        return redirect()->route('admin.machines.show', $machine)->with('success', "{$machine->code} was updated.");
    }

    public function retire(Machine $machine): RedirectResponse
    {
        $this->authorize('delete', $machine);
        $this->inventory->retire($machine);

        return back()->with('success', "{$machine->code} was retired. It no longer appears on the map.");
    }

    public function restore(Machine $machine): RedirectResponse
    {
        $this->authorize('update', $machine);
        $this->inventory->returnToPool($machine);

        return back()->with('success', "{$machine->code} is back in the Vendigo pool.");
    }

    public function allocate(Request $request, Machine $machine): RedirectResponse
    {
        $this->authorize('update', $machine);

        $data = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:distributors,id'],
            'fee_waived' => ['nullable', 'boolean'],
        ], ['distributor_id.required' => 'Choose the company that will run this machine.']);

        $company = Distributor::findOrFail($data['distributor_id']);
        $allocation = $this->inventory->allocate($machine, $company, (bool) ($data['fee_waived'] ?? false));

        return back()->with('success', $allocation->fee_waived
            ? "{$machine->code} is now active for {$company->company_name} (fee waived)."
            : "{$machine->code} is reserved for {$company->company_name} until the fee is paid.");
    }

    public function release(Machine $machine): RedirectResponse
    {
        $this->authorize('update', $machine);
        $this->inventory->release($machine);

        return back()->with('success', "{$machine->code} was released back to the pool.");
    }

    /** Offline detection on demand (the scheduler runs the same check every minute). */
    public function offlineCheck(OfflineDetector $detector): RedirectResponse
    {
        $this->authorize('create', Machine::class); // admins only
        ['offline' => $offline, 'recovered' => $recovered] = $detector->run();

        $message = $offline->isEmpty() && $recovered->isEmpty()
            ? 'Offline check done: no machine changed.'
            : trim(($offline->isNotEmpty() ? $offline->count().' went offline ('.$offline->pluck('code')->join(', ').'). ' : '')
                .($recovered->isNotEmpty() ? $recovered->count().' came back online ('.$recovered->pluck('code')->join(', ').').' : ''));

        return back()->with('success', $message);
    }

    public function regenerateToken(Machine $machine): RedirectResponse
    {
        $this->authorize('update', $machine);
        $token = $this->inventory->regenerateToken($machine);

        return back()->with('success', 'A new API token was created. The old one no longer works.')->with('machine_token', $token);
    }
}
