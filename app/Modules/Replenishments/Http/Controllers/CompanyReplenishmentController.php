<?php

namespace App\Modules\Replenishments\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M4-2 Replenishment history · owner: Member 4 · Sadman. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyReplenishmentController extends Controller
{
    public function index(): View
    {
        return view('modules.replenishments.company-replenishments-index');
    }
}
