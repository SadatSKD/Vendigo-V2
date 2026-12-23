<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** M3-3 Sales (admin side) · owner: Member 3 · Sadat. Read-only list; CSV import and charts are still to build. */
class AdminSalesController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['company' => ['nullable', 'integer'], 'q' => ['nullable', 'string', 'max:100']]);

        $range = fn (int $days) => DB::table('sales')->where('sold_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->when($f['company'] ?? null, fn ($q, $c) => $q->where('distributor_id', $c))
            ->selectRaw('coalesce(sum(total),0) revenue, coalesce(sum(quantity),0) units')->first();

        $sales = Sale::withoutTenancy()->with(['machine:id,code,name', 'product:id,name', 'distributor:id,company_name,brand'])
            ->when($f['company'] ?? null, fn ($q, $c) => $q->where('distributor_id', $c))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->whereHas('machine', fn ($m) => $m->where('name', 'like', "%{$t}%")->orWhere('code', 'like', "%{$t}%")))
            ->latest('sold_at')->paginate(20)->withQueryString();

        return view('modules.sales.admin-sales-index', [
            'sales' => $sales, 'today' => $range(1), 'week' => $range(7), 'month' => $range(30),
            'companyOptions' => Distributor::orderBy('company_name')->pluck('company_name', 'id')->all(),
        ]);
    }
}
