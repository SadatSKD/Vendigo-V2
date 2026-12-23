<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Export;

class AdminExportController extends Controller
{
    public function index()
    {
        return view('modules.settings.admin-exports-index', ['exports' => Export::withoutTenancy()->with(['user:id,name', 'distributor:id,company_name,brand'])->latest()->get()]);
    }
}
