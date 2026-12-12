<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;

/** M4-4 Settings and data export · owner: Member 4 · Sadman. Read-only effective values built; the edit form is still to build. */
class CompanySettingsController extends Controller
{
    public function edit(SettingsService $settings): View
    {
        $cid = auth()->user()->companyId();
        $rows = collect([
            'low_stock_threshold' => ['Low-stock threshold', 'units per slot', 'Below this a slot counts as low and the machine needs restocking.'],
            'offline_after_hours' => ['Offline after', 'hours', 'A machine that has not reported for this long is marked offline.'],
        ])->map(fn ($m, $key) => ['label' => $m[0], 'unit' => $m[1], 'help' => $m[2], 'value' => $settings->get($key, $cid, config("vendigo.defaults.$key")), 'default' => config("vendigo.defaults.$key")])->values();

        return view('modules.settings.company-settings-edit', ['rows' => $rows]);
    }
}
