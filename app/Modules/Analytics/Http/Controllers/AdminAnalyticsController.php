<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\SalesAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** M3-4 Sales analytics (admin) · owner: Member 3 · Sadat. Top 10 machines/products, date range, trend line, live ticker. */
class AdminAnalyticsController extends Controller
{
    public function index(Request $request, SalesAnalytics $analytics): View
    {
        [$from, $to, $range] = SalesAnalytics::range($request);

        return view('modules.analytics.admin-analytics-index', $analytics->report(null, $from, $to) + ['from' => $from, 'to' => $to, 'range' => $range, 'routeName' => 'admin.analytics.index']);
    }
}
