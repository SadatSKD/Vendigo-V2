<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Integrations\Sheets\GoogleSheetsExporter;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class AdminSettingsController extends Controller
{
    private const KEYS = ['application_fee' => ['Application fee', 'BDT'], 'renewal_fee' => ['Renewal fee', 'BDT'], 'authority_period_days' => ['Authority period', 'days'], 'low_stock_threshold' => ['Low-stock threshold', 'units'], 'offline_after_hours' => ['Default offline after', 'hours']];

    public function edit(SettingsService $s)
    {
        $rows = [];
        foreach (self::KEYS as $k => $m) {
            $rows[] = ['key' => $k, 'label' => $m[0], 'unit' => $m[1], 'value' => $s->get($k, null, $k === 'authority_period_days' ? 365 : config("vendigo.defaults.$k"))];
        }$sheetUrl = Setting::whereNull('distributor_id')->where('key', 'google_sheet_url')->first()?->value;
        $serviceEmail = GoogleSheetsExporter::serviceAccountEmail();

        return view('modules.settings.admin-settings-edit', compact('rows', 'sheetUrl', 'serviceEmail'));
    }

    public function update(Request $r, SettingsService $s, AuditLogger $audit)
    {
        $data = $r->validate(['application_fee' => ['required', 'numeric', 'min:0', 'max:99999999'], 'renewal_fee' => ['required', 'numeric', 'min:0', 'max:99999999'], 'authority_period_days' => ['required', 'integer', 'min:1', 'max:3650'], 'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:65535'], 'offline_after_hours' => ['required', 'integer', 'min:1', 'max:8760'], 'google_sheet_url' => ['nullable', 'string', 'max:255', 'regex:'.GoogleSheetsExporter::LINK_PATTERN]], ['google_sheet_url.regex' => 'Paste the full link of a Google Sheet (https://docs.google.com/spreadsheets/d/...).']);
        if (array_key_exists('google_sheet_url', $data)) {
            $data['google_sheet_url'] = (string) $data['google_sheet_url'];
        }$before = [];
        foreach ($data as $k => $v) {
            $before[$k] = $s->get($k);
            $s->set($k, $v);
        } $audit->log('settings.updated', null, ['before' => $before, 'after' => $data, 'scope' => 'platform']);

        return back()->with('status', 'Platform settings saved.');
    }
}
