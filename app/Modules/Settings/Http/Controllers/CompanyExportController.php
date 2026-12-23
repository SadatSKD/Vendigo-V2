<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Export;

class CompanyExportController extends Controller
{
    public function index()
    {
        return view('modules.settings.company-exports-index', ['exports' => Export::with('user:id,name')->latest()->get()]);
    }
}
