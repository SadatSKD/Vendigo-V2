<?php

namespace App\Integrations\Sheets;

use App\Integrations\IntegrationLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Writes a CSV to the public disk and returns its URL (run `php artisan storage:link` once). */
class FakeSheetsExporter implements SheetsExporter
{
    public function export(string $title, array $rows, ?string $shareWithEmail = null): string
    {
        $path = 'exports/'.Str::slug($title).'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(4)).'.csv';

        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        Storage::disk('public')->put($path, stream_get_contents($handle));
        fclose($handle);

        IntegrationLog::write('sheets.fake', 'export', ['title' => $title, 'rows' => count($rows), 'path' => $path]);

        return Storage::disk('public')->url($path);
    }
}
