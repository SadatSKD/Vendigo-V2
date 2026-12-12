<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** M3-4 Sales analytics (company side) · owner: Member 3 · Sadat. First cut: 30-day revenue, top machines and products. */
class CompanyAnalyticsController extends Controller
{
    public function index(): View
    {
        $cid = auth()->user()->companyId();
        $base = fn () => DB::table('sales')->where('sales.replenisher_id', $cid)->where('sales.sold_at', '>=', now()->subDays(29)->startOfDay());

        $byDay = $base()->selectRaw('date(sales.sold_at) d, sum(sales.total) revenue')->groupBy('d')->pluck('revenue', 'd');
        $days = collect(range(29, 0))->map(fn ($i) => ['date' => Carbon::today()->subDays($i), 'revenue' => (float) ($byDay[Carbon::today()->subDays($i)->toDateString()] ?? 0)]);

        return view('modules.analytics.company-analytics-index', [
            'days' => $days,
            'total' => $base()->selectRaw('coalesce(sum(sales.total),0) revenue, coalesce(sum(sales.quantity),0) units')->first(),
            'topMachines' => $base()->join('machines', 'machines.id', '=', 'sales.machine_id')->selectRaw('machines.code, machines.name, sum(sales.total) revenue, sum(sales.quantity) units')
                ->groupBy('machines.id', 'machines.code', 'machines.name')->orderByDesc('revenue')->limit(6)->get(),
            'topProducts' => $base()->join('products', 'products.id', '=', 'sales.product_id')->selectRaw('products.name, sum(sales.total) revenue, sum(sales.quantity) units')
                ->groupBy('products.id', 'products.name')->orderByDesc('units')->limit(6)->get(),
        ]);
    }
}
