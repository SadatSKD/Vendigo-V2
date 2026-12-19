<?php

namespace App\Http\Controllers;

use App\Models\Fault;
use App\Models\Machine;
use App\Models\RestockTask;
use App\Models\Sale;
use Illuminate\View\View;

/** Company home: headline numbers, machines that need attention, today's restock work and the live map. */
class CompanyDashboardController extends Controller
{
    public function __invoke(): View
    {
        $cid = auth()->user()->companyId();
        $machines = Machine::where('distributor_id', $cid);
        $week = Sale::where('sold_at', '>=', now()->subDays(6)->startOfDay())->selectRaw('coalesce(sum(total),0) revenue, coalesce(sum(quantity),0) units')->first();
        $today = Sale::where('sold_at', '>=', now()->startOfDay())->selectRaw('coalesce(sum(total),0) revenue, coalesce(sum(quantity),0) units')->first();

        return view('dashboards.company', [
            'stats' => [
                'machines' => (clone $machines)->count(),
                'restock' => (clone $machines)->whereIn('operational_status', ['needs_restocking', 'out_of_stock'])->count(),
                'today' => (float) $today->revenue, 'todayUnits' => (int) $today->units,
                'week' => (float) $week->revenue, 'weekUnits' => (int) $week->units,
                'faults' => Fault::whereNotIn('status', ['resolved', 'closed'])->count(),
            ],
            'attention' => (clone $machines)->whereIn('operational_status', ['offline', 'out_of_stock', 'needs_restocking'])->orderBy('code')->limit(6)->get(),
            'tasks' => RestockTask::with(['machine:id,code,name', 'operator:id,name'])->whereIn('status', ['pending', 'in_progress'])->orderBy('scheduled_for')->limit(6)->get(),
        ]);
    }
}
