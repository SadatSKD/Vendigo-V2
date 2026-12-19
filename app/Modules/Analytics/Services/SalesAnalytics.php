<?php

namespace App\Modules\Analytics\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * M3-4: the numbers behind the analytics pages. One query set, scoped to a company (or every company for admin),
 * for a date range. Uses the query builder with an explicit replenisher filter, so a company can never see another's totals.
 */
class SalesAnalytics
{
    /** Resolve ?range=7|30|90 or ?from=&to= (max 366 days, never in the future). @return array{0: Carbon, 1: Carbon, 2: string} */
    public static function range(Request $request): array
    {
        $request->validate([
            'range' => ['nullable', 'in:7,30,90,custom'],
            'from' => ['required_if:range,custom', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['required_if:range,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $today = Carbon::today();

        if ($request->input('range') === 'custom' && $request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->input('from'))->startOfDay();
            $to = min(Carbon::parse($request->input('to'))->startOfDay(), $today);
            if ($from->diffInDays($to) > 365) {
                $from = $to->copy()->subDays(365);
            }

            return [$from, $to->copy()->endOfDay(), 'custom'];
        }

        $days = (int) ($request->input('range') ?: 30);

        return [$today->copy()->subDays($days - 1), $today->copy()->endOfDay(), (string) $days];
    }

    public function report(?int $companyId, Carbon $from, Carbon $to): array
    {
        $base = fn () => DB::table('sales')->when($companyId !== null, fn ($q) => $q->where('sales.replenisher_id', $companyId))
            ->whereBetween('sales.sold_at', [$from, $to]);

        $byDay = $base()->selectRaw('date(sales.sold_at) d, sum(sales.total) revenue')->groupBy('d')->pluck('revenue', 'd');
        $span = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $days = collect(range(0, $span - 1))->map(fn ($i) => ['date' => $from->copy()->startOfDay()->addDays($i), 'revenue' => (float) ($byDay[$from->copy()->startOfDay()->addDays($i)->toDateString()] ?? 0)]);

        $total = $base()->selectRaw('coalesce(sum(sales.total),0) revenue, coalesce(sum(sales.quantity),0) units, count(*) sales')->first();

        return [
            'days' => $days,
            'span' => $span,
            'total' => $total,
            'topMachines' => $base()->join('machines', 'machines.id', '=', 'sales.machine_id')->selectRaw('machines.code, machines.name, sum(sales.total) revenue, sum(sales.quantity) units')
                ->groupBy('machines.id', 'machines.code', 'machines.name')->orderByDesc('revenue')->orderBy('machines.id')->limit(10)->get(),
            'topProducts' => $base()->join('products', 'products.id', '=', 'sales.product_id')->selectRaw('products.name, sum(sales.total) revenue, sum(sales.quantity) units')
                ->groupBy('products.id', 'products.name')->orderByDesc('units')->orderBy('products.id')->limit(10)->get(),
            'byCompany' => $companyId !== null ? collect() : $base()->join('replenishers', 'replenishers.id', '=', 'sales.replenisher_id')
                ->selectRaw('replenishers.company_name, sum(sales.total) revenue, sum(sales.quantity) units')->groupBy('replenishers.id', 'replenishers.company_name')->orderByDesc('revenue')->get(),
            'latest' => $this->latest($companyId),
        ];
    }

    /** The live ticker: the newest sales regardless of the range. The page refreshes itself on every SaleRecorded event. */
    public function latest(?int $companyId, int $limit = 8): Collection
    {
        return DB::table('sales')->join('machines', 'machines.id', '=', 'sales.machine_id')->leftJoin('products', 'products.id', '=', 'sales.product_id')
            ->when($companyId !== null, fn ($q) => $q->where('sales.replenisher_id', $companyId))
            ->orderByDesc('sales.sold_at')->orderByDesc('sales.id')->limit($limit)
            ->get(['sales.sold_at', 'sales.quantity', 'sales.total', 'machines.name as machine', 'machines.code', 'products.name as product'])
            ->map(function ($r) {
                $r->sold_at = Carbon::parse($r->sold_at);

                return $r;
            });
    }
}
