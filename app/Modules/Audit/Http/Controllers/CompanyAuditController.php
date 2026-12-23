<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CompanyAuditController extends Controller
{
    public function index(Request $r)
    {
        $f = $r->validate(['q' => ['nullable', 'string', 'max:100'], 'user' => ['nullable', 'string', 'max:100'], 'action' => ['nullable', 'string', 'max:60'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'], 'subject' => ['nullable', 'string', 'max:100']]);
        $logs = AuditLog::with('user:id,name,role')->where('distributor_id', auth()->user()->companyId())->when($f['q'] ?? null, fn ($q, $v) => $q->where('action', 'like', "%$v%"))->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', $v))->when($f['user'] ?? null, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%$v%")))->when($f['subject'] ?? null, fn ($q, $v) => $q->where(fn ($s) => $s->where('subject_type', 'like', "%$v%")->orWhere('subject_id', $v)->orWhere('meta', 'like', "%$v%")))->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))->latest('created_at')->paginate(25)->withQueryString();

        return view('modules.audit.company-audit-index', compact('logs'));
    }
}
