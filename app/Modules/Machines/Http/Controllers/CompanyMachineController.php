<?php

namespace App\Modules\Machines\Http\Controllers;

use App\Enums\OperationalStatus;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M1-1 Machine inventory, location and allocation · owner: Member 1 · Eeshan. "My machines": a company sees only the machines allocated to it. Details are edited by Vendigo (admin). */
class CompanyMachineController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', array_column(OperationalStatus::cases(), 'value'))],
        ]);

        $machines = Machine::with('assignedOperator:id,name')->where('replenisher_id', auth()->user()->companyId())
            ->withSum('slots as stock_qty', 'current_qty')->withSum('slots as stock_capacity', 'capacity')
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('code', 'like', "%{$t}%")))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('operational_status', $s))
            ->orderBy('code')->get();

        return view('modules.machines.company-machines-index', ['machines' => $machines, 'statusOptions' => OperationalStatus::options()]);
    }
}
