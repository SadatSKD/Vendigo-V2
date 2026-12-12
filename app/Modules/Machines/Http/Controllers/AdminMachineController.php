<?php

namespace App\Modules\Machines\Http\Controllers;

use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\Replenisher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M1-1 Machine inventory, location and allocation · owner: Member 1 · Eeshan. The list is built; create/edit/allocate are still stubs. */
class AdminMachineController extends Controller
{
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
            ->with('replenisher:id,company_name,brand')
            ->withSum('slots as stock_qty', 'current_qty')
            ->withSum('slots as stock_capacity', 'capacity')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")->orWhere('address', 'like', "%{$term}%")))
            ->when($filters['lifecycle'] ?? null, fn ($q, $v) => $q->where('lifecycle', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('operational_status', $v))
            ->when($filters['company'] ?? null, fn ($q, $v) => $q->where('replenisher_id', $v))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        $byLifecycle = Machine::query()->selectRaw('lifecycle, count(*) c')->groupBy('lifecycle')->pluck('c', 'lifecycle');
        $needAttention = Machine::query()->whereIn('operational_status', ['offline', 'out_of_stock', 'needs_restocking'])->count();

        return view('modules.machines.admin-machines-index', [
            'machines' => $machines,
            'lifecycleOptions' => MachineLifecycle::options(),
            'statusOptions' => OperationalStatus::options(),
            'companyOptions' => Replenisher::orderBy('company_name')->pluck('company_name', 'id')->all(),
            'totals' => [
                'all' => $byLifecycle->sum(),
                'active' => $byLifecycle['active'] ?? 0,
                'pool' => $byLifecycle['available'] ?? 0,
                'attention' => $needAttention,
            ],
        ]);
    }

    public function create(): View
    {
        return view('modules.machines.admin-machines-create');
    }
}
