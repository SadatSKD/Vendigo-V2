<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Enums\FaultStatus;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Models\Fault;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M1-3 Fault reports (admin side) · owner: Member 1 · Eeshan. Read-only list; assign, escalate and resolve are still to build. */
class AdminFaultController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_column(FaultStatus::cases(), 'value'))],
            'severity' => ['nullable', 'in:'.implode(',', array_column(Severity::cases(), 'value'))],
        ]);

        $counts = Fault::withoutTenancy()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        $faults = Fault::withoutTenancy()->with(['machine:id,code,name', 'replenisher:id,company_name,brand', 'reporter:id,name', 'assignee:id,name'])
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['severity'] ?? null, fn ($q, $v) => $q->where('severity', $v))
            ->orderByRaw("field(status, 'escalated', 'reported', 'assigned', 'resolved', 'closed')")->latest()->paginate(15)->withQueryString();

        return view('modules.faults.admin-faults-index', [
            'faults' => $faults, 'counts' => $counts,
            'statusOptions' => FaultStatus::options(), 'severityOptions' => Severity::options(),
        ]);
    }
}
