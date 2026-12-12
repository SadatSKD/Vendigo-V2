<?php

namespace App\Integrations\Sheets;

use LogicException;

/** TODO (Member 4, M4-4): real Google Sheets driver using the service account in config('vendigo.google_service_account_json'). */
class GoogleSheetsExporter implements SheetsExporter
{
    public function export(string $title, array $rows): string
    {
        throw new LogicException('GoogleSheetsExporter is not written yet (Member 4). Set SHEETS_DRIVER=fake.');
    }
}
