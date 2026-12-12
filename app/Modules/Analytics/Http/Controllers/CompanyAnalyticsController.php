<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M3-4 Sales analytics · owner: Member 3 · Sadat. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyAnalyticsController extends Controller
{
    public function index(): View
    {
        return view('modules.analytics.company-analytics-index');
    }
}
