<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M3-3 Sales data entry (manual and CSV) · owner: Member 3 · Sadat. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanySalesImportController extends Controller
{
    public function create(): View
    {
        return view('modules.sales.company-sales-import');
    }
}
