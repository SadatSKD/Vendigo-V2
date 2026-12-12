<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;

/** M4-1 Product catalog and slot setup · owner: Member 4 · Sadman. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanySlotController extends Controller
{
    public function index(Machine $machine): View
    {
        $this->authorize('view', $machine); // tenancy: another company's machine is a 404 (scope) or 403 (policy)

        return view('modules.catalog.company-slots-index');
    }
}
