<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\ReplenisherStatus;
use App\Models\AuditLog;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineApplication;
use App\Models\Replenisher;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Admin home: headline numbers, what needs attention, recent activity and the live map. */
class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        $weekSales = DB::table('sales')->where('sold_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('coalesce(sum(total),0) revenue, coalesce(sum(quantity),0) units')->first();

        return view('dashboards.admin', [
            'stats' => [
                'machines' => Machine::count(),
                'active' => Machine::where('lifecycle', 'active')->count(),
                'pending' => Replenisher::where('status', ReplenisherStatus::Pending->value)->count()
                    + MachineApplication::whereIn('status', [ApplicationStatus::Submitted->value])->count(),
                'companies' => Replenisher::where('status', ReplenisherStatus::Approved->value)->count(),
                'faults' => Fault::withoutTenancy()->whereNotIn('status', ['resolved', 'closed'])->count(),
                'revenue' => (float) $weekSales->revenue,
                'units' => (int) $weekSales->units,
            ],
            'attention' => Machine::with('replenisher:id,company_name,brand')
                ->whereIn('operational_status', ['offline', 'out_of_stock', 'needs_restocking'])->orderBy('code')->limit(6)->get(),
            'recent' => AuditLog::with(['user:id,name', 'replenisher:id,brand,company_name'])->latest('created_at')->limit(7)->get(),
        ]);
    }
}
