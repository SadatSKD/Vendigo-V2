<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** M3-4 Sales analytics (admin side) · owner: Member 3 · Sadat. First cut: 30-day revenue, top machines, products and companies. */
class AdminAnalyticsController extends Controller
{
    public function index(): View
    {
        $from = now()->subDays(29)->startOfDay();
        $base = fn () => DB::table('sales')->where('sold_at', '>=', $from);

        $byDay = $base()->selectRaw('date(sold_at) d, sum(total) revenue, sum(quantity) units')->groupBy('d')->pluck('revenue', 'd');
        $days = collect(range(29, 0))->map(fn ($i) => ['date' => Carbon::today()->subDays($i), 'revenue' => (float) ($byDay[Carbon::today()->subDays($i)->toDateString()] ?? 0)]);

        $topMachines = $base()->join('machines', 'machines.id', '=', 'sales.machine_id')
            ->selectRaw('machines.code, machines.name, sum(sales.total) revenue, sum(sales.quantity) units')->groupBy('machines.id', 'machines.code', 'machines.name')
            ->orderByDesc('revenue')->limit(6)->get();

        $topProducts = $base()->join('products', 'products.id', '=', 'sales.product_id')
            ->selectRaw('products.name, sum(sales.total) revenue, sum(sales.quantity) units')->groupBy('products.id', 'products.name')
            ->orderByDesc('units')->limit(6)->get();

        $byCompany = $base()->join('replenishers', 'replenishers.id', '=', 'sales.replenisher_id')
            ->selectRaw('replenishers.company_name, sum(sales.total) revenue, sum(sales.quantity) units')->groupBy('replenishers.id', 'replenishers.company_name')
            ->orderByDesc('revenue')->get();

        $total = $base()->selectRaw('coalesce(sum(total),0) revenue, coalesce(sum(quantity),0) units')->first();

        return view('modules.analytics.admin-analytics-index', compact('days', 'topMachines', 'topProducts', 'byCompany', 'total'));
    }
}
