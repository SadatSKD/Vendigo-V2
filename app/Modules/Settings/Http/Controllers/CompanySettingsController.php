<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Integrations\Sheets\GoogleSheetsExporter;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class CompanySettingsController extends Controller
{
    public function edit(SettingsService $s)
    {
        $company = auth()->user()->ownedDistributor;
        $rows = [];
        foreach (['low_stock_threshold' => ['Low-stock threshold', 'units'], 'offline_after_hours' => ['Offline after', 'hours']] as $k => $m) {
            $rows[] = ['key' => $k, 'label' => $m[0], 'unit' => $m[1], 'value' => $s->get($k, $company->id)];
        }$sheetUrl = Setting::where('distributor_id', $company->id)->where('key', 'google_sheet_url')->first()?->value;
        $serviceEmail = GoogleSheetsExporter::serviceAccountEmail();

        return view('modules.settings.company-settings-edit', compact('rows', 'company', 'sheetUrl', 'serviceEmail'));
    }

    public function update(Request $r, SettingsService $s, AuditLogger $audit)
    {
        $company = auth()->user()->ownedDistributor;
        $data = $r->validate(['company_name' => ['required', 'string', 'max:150'], 'brand' => ['nullable', 'string', 'max:100'], 'address' => ['nullable', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:255'], 'trade_license_no' => ['nullable', 'string', 'max:100'], 'tin' => ['nullable', 'string', 'max:100'], 'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:65535'], 'offline_after_hours' => ['required', 'integer', 'min:1', 'max:8760'], 'google_sheet_url' => ['nullable', 'string', 'max:255', 'regex:'.GoogleSheetsExporter::LINK_PATTERN]], ['google_sheet_url.regex' => 'Paste the full link of a Google Sheet (https://docs.google.com/spreadsheets/d/...).']);
        if (! empty($data['google_sheet_url'])) {
            preg_match(GoogleSheetsExporter::LINK_PATTERN, $data['google_sheet_url'], $m);
            $taken = Setting::where('key', 'google_sheet_url')->where(fn ($q) => $q->whereNull('distributor_id')->orWhere('distributor_id', '!=', $company->id))->get()->contains(fn ($row) => str_contains((string) $row->value, '/d/'.$m[1]));
            if ($taken) {
                return back()->withInput()->withErrors(['google_sheet_url' => 'That sheet is already linked to another account.']);
            }
        }if (array_key_exists('google_sheet_url', $data)) {
            $s->set('google_sheet_url', (string) $data['google_sheet_url'], $company->id);
        }$before = $company->only(['company_name', 'brand', 'address', 'phone', 'email', 'trade_license_no', 'tin']);
        $beforeSettings = ['low_stock_threshold' => $s->get('low_stock_threshold', $company->id), 'offline_after_hours' => $s->get('offline_after_hours', $company->id)];
        $company->update(collect($data)->only(['company_name', 'brand', 'address', 'phone', 'email', 'trade_license_no', 'tin'])->all());
        foreach (['low_stock_threshold', 'offline_after_hours'] as $k) {
            $s->set($k, $data[$k], $company->id);
        }$audit->log('settings.updated', $company, ['before' => $before, 'after' => $company->only(array_keys($before)), 'settings' => ['before' => $beforeSettings, 'after' => ['low_stock_threshold' => $data['low_stock_threshold'], 'offline_after_hours' => $data['offline_after_hours']]]]);

        return back()->with('status', 'Company settings saved.');
    }
}
