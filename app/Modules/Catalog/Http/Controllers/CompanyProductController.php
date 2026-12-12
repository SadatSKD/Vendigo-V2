<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M4-1 Product catalog and slot setup · owner: Member 4 · Sadman. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyProductController extends Controller
{
    public function index(): View
    {
        return view('modules.catalog.company-products-index');
    }
}
