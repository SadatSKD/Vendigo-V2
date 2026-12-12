<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M3-2 Restock tasks and operator mobile page · owner: Member 3 · Sadat. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyRestockController extends Controller
{
    public function index(): View
    {
        return view('modules.restock.company-restock-index');
    }
}
