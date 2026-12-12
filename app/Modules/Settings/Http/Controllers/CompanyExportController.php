<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M4-4 Settings and data export · owner: Member 4 · Sadman. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyExportController extends Controller
{
    public function index(): View
    {
        return view('modules.settings.company-exports-index');
    }
}
