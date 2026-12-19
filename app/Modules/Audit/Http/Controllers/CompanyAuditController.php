<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;

/** M4-3 Activity log (company side) · owner: Member 4 · Sadman. List built; filters and export are still to build. */
class CompanyAuditController extends Controller
{
    public function index(): View
    {
        return view('modules.audit.company-audit-index', [
            'logs' => AuditLog::with('user:id,name,role')->where('distributor_id', auth()->user()->companyId())->latest('created_at')->paginate(20),
        ]);
    }
}
