<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Distributor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M4-3 Audit log (admin side) · owner: Member 4 · Sadman. Read-only list; detail view and export are still to build. */
class AdminAuditController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:60'], 'company' => ['nullable', 'integer'], 'area' => ['nullable', 'string', 'max:30']]);

        $logs = AuditLog::with(['user:id,name,role', 'distributor:id,company_name,brand'])
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where('action', 'like', "%{$t}%"))
            ->when($f['area'] ?? null, fn ($q, $a) => $q->where('action', 'like', "{$a}.%"))
            ->when($f['company'] ?? null, fn ($q, $c) => $q->where('distributor_id', $c))
            ->latest('created_at')->paginate(20)->withQueryString();

        $areas = AuditLog::query()->selectRaw("distinct substring_index(action, '.', 1) area")->orderBy('area')->pluck('area', 'area')->all();

        return view('modules.audit.admin-audit-index', [
            'logs' => $logs, 'areas' => $areas,
            'companyOptions' => Distributor::orderBy('company_name')->pluck('company_name', 'id')->all(),
        ]);
    }
}
