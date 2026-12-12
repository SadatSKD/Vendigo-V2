<?php

namespace App\Modules\Stock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Contracts\View\View;

/** M1-2 Stock entry (API and manual) · owner: Member 1 · Eeshan. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyStockController extends Controller
{
    public function index(Machine $machine): View
    {
        $this->authorize('view', $machine); // tenancy: another company's machine is a 404 (scope) or 403 (policy)

        return view('modules.stock.company-stock-index');
    }
}
