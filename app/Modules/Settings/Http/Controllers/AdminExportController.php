<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Export;
use Illuminate\Contracts\View\View;

/** M4-4 Settings and data export · owner: Member 4 · Sadman. History list is built; creating an export (CSV / Google Sheets) is still to build. */
class AdminExportController extends Controller
{
    public function index(): View
    {
        return view('modules.settings.admin-exports-index', [
            'exports' => Export::withoutTenancy()->with(['user:id,name', 'replenisher:id,company_name,brand'])->latest()->get(),
        ]);
    }
}
