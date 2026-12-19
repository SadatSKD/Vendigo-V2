<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\SalesAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M3-4 Sales analytics (company) · owner: Member 3 · Sadat. Top 10 machines/products, date range, trend line, live ticker. */
class CompanyAnalyticsController extends Controller
{
    public function index(Request $request, SalesAnalytics $analytics): View
    {
        [$from, $to, $range] = SalesAnalytics::range($request);

        $companyId = $request->user()->companyId();
        abort_if($companyId === null, 403);

        return view('modules.analytics.company-analytics-index', $analytics->report($companyId, $from, $to) + ['from' => $from, 'to' => $to, 'range' => $range, 'routeName' => 'company.analytics.index']);
    }
}
