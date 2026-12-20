<?php

namespace App\Modules\Status\Http\Controllers;

use App\Enums\OperationalStatus;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M2-2 Machine status monitoring · owner: Member 2 · Mehbub. Read-only overview; filters and live updates are still to build. */
class AdminStatusController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Machine::class);
        $status = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(OperationalStatus::cases(), 'value'))]])['status'] ?? null;

        $counts = Machine::where('lifecycle', 'active')->selectRaw('operational_status s, count(*) c')->groupBy('operational_status')->pluck('c', 's');

        $machines = Machine::with('replenisher:id,company_name,brand')
            ->withSum('slots as stock_qty', 'current_qty')->withSum('slots as stock_capacity', 'capacity')
            ->where('lifecycle', 'active')
            ->when($status, fn ($q, $s) => $q->where('operational_status', $s))
            ->orderByRaw("field(operational_status, 'offline', 'out_of_stock', 'needs_restocking', 'normal')")->orderBy('code')
            ->get();

        return view('modules.status.admin-status-index', ['machines' => $machines, 'counts' => $counts, 'selected' => $status]);
    }
}
