<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/** M4-4 Settings and data export · owner: Member 4 · Sadman. Read-only view of the effective values; the edit form is still to build. */
class AdminSettingsController extends Controller
{
    /** key => [label, unit, what it does] */
    private const KEYS = [
        'low_stock_threshold' => ['Low-stock threshold', 'units per slot', 'A slot at or below this level makes the machine "needs restocking".'],
        'offline_after_hours' => ['Offline after', 'hours', 'A machine that has not reported for this long is marked offline.'],
        'application_fee' => ['Application fee', 'BDT', 'Charged when a company is allocated a machine.'],
        'renewal_fee' => ['Renewal fee', 'BDT', 'Charged to renew a machine authority.'],
        'authority_months' => ['Authority length', 'months', 'How long an allocation lasts before it needs renewing.'],
    ];

    public function edit(): View
    {
        $platform = Setting::whereNull('distributor_id')->pluck('value', 'key');
        $overrides = Setting::with('distributor:id,company_name,brand')->whereNotNull('distributor_id')->get()->groupBy('key');

        $rows = collect(self::KEYS)->map(fn ($meta, $key) => [
            'key' => $key, 'label' => $meta[0], 'unit' => $meta[1], 'help' => $meta[2],
            'value' => $platform[$key] ?? config("vendigo.defaults.$key"), 'default' => config("vendigo.defaults.$key"),
            'overrides' => $overrides[$key] ?? collect(),
        ])->values();

        return view('modules.settings.admin-settings-edit', ['rows' => $rows]);
    }
}
