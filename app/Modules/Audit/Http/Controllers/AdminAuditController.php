<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Distributor;
use Illuminate\Http\Request;

class AdminAuditController extends Controller
{
    public function index(Request $r)
    {
        $f = $r->validate(['q' => ['nullable', 'string', 'max:100'], 'user' => ['nullable', 'string', 'max:100'], 'action' => ['nullable', 'string', 'max:60'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'], 'subject' => ['nullable', 'string', 'max:100'], 'company' => ['nullable', 'integer']]);
        $logs = AuditLog::with(['user:id,name,role', 'distributor:id,company_name,brand'])->when($f['q'] ?? null, fn ($q, $v) => $q->where('action', 'like', "%$v%"))->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', $v))->when($f['user'] ?? null, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%$v%")))->when($f['subject'] ?? null, fn ($q, $v) => $q->where(fn ($s) => $s->where('subject_type', 'like', "%$v%")->orWhere('subject_id', $v)->orWhere('meta', 'like', "%$v%")))->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))->when($f['company'] ?? null, fn ($q, $v) => $q->where('distributor_id', $v))->latest('created_at')->paginate(25)->withQueryString();

        return view('modules.audit.admin-audit-index', ['logs' => $logs, 'areas' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action', 'action')->all(), 'companyOptions' => Distributor::orderBy('company_name')->pluck('company_name', 'id')->all()]);
    }
}
