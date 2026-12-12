<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Export;
use Illuminate\Contracts\View\View;

/** M4-4 Settings and data export · owner: Member 4 · Sadman. History built; creating an export (CSV / Google Sheets) is still to build. */
class CompanyExportController extends Controller
{
    public function index(): View
    {
        return view('modules.settings.company-exports-index', ['exports' => Export::with('user:id,name')->latest()->get()]);
    }
}
