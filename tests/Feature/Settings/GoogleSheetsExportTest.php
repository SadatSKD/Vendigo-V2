<?php

use App\Integrations\Sheets\GoogleSheetsExporter;
use App\Integrations\Sheets\SheetsExporter;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;

const SHEET = 'https://docs.google.com/spreadsheets/d/company-sheet-123/edit';

/** A throwaway service account key, so no real credentials are ever needed. */
function fakeGoogleKey(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);
    $path = tempnam(sys_get_temp_dir(), 'sa');
    file_put_contents($path, json_encode(['client_email' => 'robot@vendigo.test', 'private_key' => $pem]));
    config(['vendigo.google_service_account_json' => $path, 'vendigo.drivers.sheets' => 'google']);
}

function fakeGoogle(int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-token']),
        'sheets.googleapis.com/*' => Http::response(['replies' => [['addSheet' => ['properties' => ['sheetId' => 77]]]]], $status),
    ]);
}

test('an export adds a new tab to the linked sheet and writes plain values', function () {
    fakeGoogleKey();
    fakeGoogle();

    $url = app(SheetsExporter::class)->export('Vendigo faults 2026-12-24 10.00.00', [['Description'], ['=HYPERLINK("x")'], [null]], SHEET);

    expect($url)->toBe('https://docs.google.com/spreadsheets/d/company-sheet-123/edit#gid=77');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'company-sheet-123:batchUpdate') && $r->hasHeader('Authorization', 'Bearer test-token'));
    Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_contains($r->url(), 'valueInputOption=RAW') && $r['values'][1][0] === '=HYPERLINK("x")' && $r['values'][2][0] === '');
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'googleapis.com/drive'));
});

test('a sheet that was not shared gives a message saying who to share it with', function () {
    fakeGoogleKey();
    fakeGoogle(403);

    app(SheetsExporter::class)->export('t', [['a']], SHEET);
})->throws(RuntimeException::class, 'robot@vendigo.test');

test('a distributor saves their own sheet link and exports go only there', function () {
    fakeGoogleKey();
    fakeGoogle();
    $owner = User::factory()->distributor()->create();
    $company = $owner->ownedDistributor;
    $form = ['company_name' => $company->company_name, 'low_stock_threshold' => 3, 'offline_after_hours' => 6];

    $this->actingAs($owner)->get(route('company.settings.edit'))->assertOk()->assertSee('robot@vendigo.test');
    $this->put(route('company.settings.update'), $form + ['google_sheet_url' => 'https://example.com/x'])->assertSessionHasErrors('google_sheet_url');
    $this->put(route('company.settings.update'), $form + ['google_sheet_url' => SHEET])->assertSessionHasNoErrors();
    $this->post(route('company.exports.create'), ['dataset' => 'machines', 'format' => 'sheets'])->assertSessionHasNoErrors();

    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'company-sheet-123:batchUpdate'));
});

test('a company without a link never falls back to another sheet', function () {
    fakeGoogleKey();
    fakeGoogle();
    (new Setting(['distributor_id' => null, 'key' => 'google_sheet_url']))->forceFill(['value' => SHEET])->save();
    $owner = User::factory()->distributor()->create();

    $this->actingAs($owner)->post(route('company.exports.create'), ['dataset' => 'sales', 'format' => 'sheets'])->assertSessionHasErrors('export');

    Http::assertNothingSent();
});

test('a sheet already linked to one account cannot be linked by another company', function () {
    $first = User::factory()->distributor()->create();
    $second = User::factory()->distributor()->create();
    $form = fn ($u) => ['company_name' => $u->ownedDistributor->company_name, 'low_stock_threshold' => 3, 'offline_after_hours' => 6, 'google_sheet_url' => SHEET];

    $this->actingAs($first)->put(route('company.settings.update'), $form($first))->assertSessionHasNoErrors();
    $this->actingAs($second)->put(route('company.settings.update'), $form($second))->assertSessionHasErrors('google_sheet_url');
});
