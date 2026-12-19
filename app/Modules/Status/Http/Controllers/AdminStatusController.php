<?php

namespace App\Modules\Status\Http\Controllers;

use App\Enums\OperationalStatus;
use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Machine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * M2-2 Machine status dashboard, for the admin (every company) and for a company (its own machines, through the tenant scope).
 * Status is derived from stock and last-report data by MachineStatusService; this page only reads it.
 * Filters: status tile, search by name / code / address, and (admin) company. The layout refreshes the page on MachineUpdated /
 * StockChanged / SaleRecorded / CatalogChanged, so it stays live without a reload.
 */
class AdminStatusController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Machine::class);
        $isAdmin = $request->user()->isAdmin();

        $data = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_column(OperationalStatus::cases(), 'value'))],
            'q' => ['nullable', 'string', 'max:80'],
            'company' => ['nullable', 'integer'],
        ]);
        $status = $data['status'] ?? null;
        $q = trim((string) ($data['q'] ?? ''));
        $company = $isAdmin ? ($data['company'] ?? null) : null;

        $scope = fn ($query) => $query->where('lifecycle', 'active')
            ->when($company, fn ($q2, $c) => $q2->where('distributor_id', $c))
            ->when($q !== '', fn ($q2) => $q2->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")->orWhere('address', 'like', "%{$q}%")));

        $counts = $scope(Machine::query())->selectRaw('operational_status s, count(*) c')->groupBy('operational_status')->pluck('c', 's');

        $machines = $scope(Machine::with('distributor:id,company_name,brand'))
            ->withSum('slots as stock_qty', 'current_qty')->withSum('slots as stock_capacity', 'capacity')
            ->when($status, fn ($query, $s) => $query->where('operational_status', $s))
            ->orderByRaw("field(operational_status, 'offline', 'out_of_stock', 'needs_restocking', 'normal')")->orderBy('code')
            ->get();

        return view('modules.status.admin-status-index', [
            'machines' => $machines, 'counts' => $counts, 'selected' => $status, 'q' => $q, 'company' => $company,
            'companies' => $isAdmin ? Distributor::orderBy('company_name')->get(['id', 'company_name', 'brand']) : collect(),
            'routeName' => $isAdmin ? 'admin.status.index' : 'company.status.index',
        ]);
    }
}
