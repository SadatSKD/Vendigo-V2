<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M4-3 Activity audit log · owner: Member 4 · Sadman. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyAuditController extends Controller
{
    public function index(): View
    {
        return view('modules.audit.company-audit-index');
    }
}
