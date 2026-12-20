<?php

namespace App\Modules\Company\Http\Controllers;

use App\Enums\ReplenisherStatus;
use App\Http\Controllers\Controller;
use App\Models\Replenisher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** M1-4 Companies and operators (admin side) · owner: Member 1 · Eeshan. The list is built; company detail and actions are still to build. */
class AdminCompanyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', array_column(ReplenisherStatus::cases(), 'value'))],
        ]);

        $revenue = DB::table('sales')->where('sold_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('replenisher_id, sum(total) revenue')->groupBy('replenisher_id')->pluck('revenue', 'replenisher_id');

        $companies = Replenisher::with('owner:id,name,email')
            ->withCount(['machines', 'operators'])
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('company_name', 'like', "%{$t}%")->orWhere('brand', 'like', "%{$t}%")))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('company_name')->get();

        return view('modules.company.admin-companies-index', ['companies' => $companies, 'revenue' => $revenue, 'statusOptions' => ReplenisherStatus::options()]);
    }
}
