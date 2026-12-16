<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Enums\FaultStatus;
use App\Http\Controllers\Controller;
use App\Models\Fault;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M1-3 Fault reports (company side) · owner: Member 1 · Eeshan. Faults on this company's machines (tenant scope); each opens the fault page with assign / escalate / resolve / close. */
class CompanyFaultController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(FaultStatus::cases(), 'value'))]])['status'] ?? null;

        return view('modules.faults.company-faults-index', [
            'faults' => Fault::with(['machine:id,code,name', 'reporter:id,name', 'assignee:id,name'])
                ->when($status, fn ($q, $s) => $q->where('status', $s))
                ->orderByRaw("case status when 'escalated' then 0 when 'reported' then 1 when 'assigned' then 2 when 'resolved' then 3 else 4 end")->latest()->get(),
            'statusOptions' => FaultStatus::options(),
        ]);
    }
}
