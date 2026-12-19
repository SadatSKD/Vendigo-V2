<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M3-3 Sales · owner: Member 3 · Sadat. Read-only list built; the CSV import is still to build. */
class CompanySalesController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['machine' => ['nullable', 'integer']]);
        $range = fn (int $days) => Sale::where('sold_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->when($f['machine'] ?? null, fn ($q, $m) => $q->where('machine_id', $m))
            ->selectRaw('coalesce(sum(total),0) revenue, coalesce(sum(quantity),0) units')->first();

        return view('modules.sales.company-sales-index', [
            'sales' => Sale::with(['machine:id,code,name', 'product:id,name'])->when($f['machine'] ?? null, fn ($q, $m) => $q->where('machine_id', $m))->latest('sold_at')->paginate(20)->withQueryString(),
            'today' => $range(1), 'week' => $range(7), 'month' => $range(30),
            'machineOptions' => Machine::where('distributor_id', auth()->user()->companyId())->orderBy('code')->pluck('name', 'id')->all(),
        ]);
    }
}
