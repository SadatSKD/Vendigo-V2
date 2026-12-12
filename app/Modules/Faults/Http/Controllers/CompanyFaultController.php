<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Enums\FaultStatus;
use App\Http\Controllers\Controller;
use App\Models\Fault;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M1-3 Fault reports (company side) · owner: Member 1 · Eeshan. List built; assigning, escalating and resolving are still to build. */
class CompanyFaultController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(FaultStatus::cases(), 'value'))]])['status'] ?? null;

        return view('modules.faults.company-faults-index', [
            'faults' => Fault::with(['machine:id,code,name', 'reporter:id,name', 'assignee:id,name'])
                ->when($status, fn ($q, $s) => $q->where('status', $s))
                ->orderByRaw("field(status, 'escalated', 'reported', 'assigned', 'resolved', 'closed')")->latest()->get(),
            'statusOptions' => FaultStatus::options(),
        ]);
    }
}
