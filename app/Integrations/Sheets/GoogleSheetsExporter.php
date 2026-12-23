<?php

namespace App\Integrations\Sheets;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Writes each export into a new tab of a spreadsheet the company owns and has shared with our service account.
 * The app never creates or owns Drive files (service accounts usually have no storage quota), and only needs
 * the Sheets API.
 */
class GoogleSheetsExporter implements SheetsExporter
{
    private const API = 'https://sheets.googleapis.com/v4/spreadsheets/';

    public const LINK_PATTERN = '#^https://docs\.google\.com/spreadsheets/d/([A-Za-z0-9_-]+)#';

    /** The address users must share their sheet with, or null when no key file is installed. */
    public static function serviceAccountEmail(): ?string
    {
        $path = self::keyPath();

        return is_file($path) ? (json_decode((string) file_get_contents($path), true)['client_email'] ?? null) : null;
    }

    public function export(string $title, array $rows, ?string $sheetUrl = null): string
    {
        if (! preg_match(self::LINK_PATTERN, (string) $sheetUrl, $m)) {
            throw new RuntimeException('Add your Google Sheet link in Settings first.');
        }

        $id = $m[1];
        $tab = str_replace(["'", '[', ']', '*', '?', '/', '\\', ':'], '.', $title);

        try {
            $http = Http::withToken($this->token())->acceptJson()->timeout(30);

            $sheetId = $http->post(self::API.$id.':batchUpdate', [
                'requests' => [['addSheet' => ['properties' => ['title' => $tab]]]],
            ])->throw()->json('replies.0.addSheet.properties.sheetId');

            // RAW: text such as a fault description starting with "=" must never run as a formula.
            $http->put(self::API.$id.'/values/'.rawurlencode("'{$tab}'!A1").'?valueInputOption=RAW', [
                'majorDimension' => 'ROWS',
                'values' => array_map(fn ($row) => array_map(fn ($v) => $this->cell($v), array_values($row)), $rows),
            ])->throw();
        } catch (RequestException $e) {
            throw new RuntimeException(match ($e->response->status()) {
                403 => 'Google refused access. Share the sheet with '.self::serviceAccountEmail().' as Editor, and check that the Google Sheets API is enabled.',
                404 => 'That Google Sheet was not found. Check the link in Settings.',
                default => 'Google Sheets returned error '.$e->response->status().'.',
            });
        }

        return "https://docs.google.com/spreadsheets/d/{$id}/edit#gid={$sheetId}";
    }

    private function cell(mixed $value): string|int|float|bool
    {
        if ($value === null) {
            return '';
        }

        return is_scalar($value) ? $value : (string) $value;
    }

    private static function keyPath(): string
    {
        $file = (string) config('vendigo.google_service_account_json');

        return str_starts_with($file, '/') ? $file : storage_path('app/'.ltrim(str_replace('storage/app/', '', $file), '/'));
    }

    private function token(): string
    {
        $path = self::keyPath();
        $account = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (empty($account['client_email']) || empty($account['private_key'])) {
            throw new RuntimeException('The Google service account key file is missing or invalid.');
        }

        $now = time();
        $encode = fn (string $v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode([
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        if (! openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the Google authorization request.');
        }

        $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $unsigned.'.'.$encode($signature),
        ])->json('access_token');

        return $token ?: throw new RuntimeException('Google did not accept the service account key.');
    }
}
