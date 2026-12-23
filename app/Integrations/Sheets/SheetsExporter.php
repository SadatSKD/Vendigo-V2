<?php

namespace App\Integrations\Sheets;

/** Spreadsheet export seam. Owner of the real driver (Google Sheets): Member 4. */
interface SheetsExporter
{
    /**
     * @param  list<list<scalar|null>>  $rows  first row = headers
     * @param  ?string  $sheetUrl  the company's own spreadsheet link (real driver only)
     * @return string URL where the sheet (or file) can be opened
     */
    public function export(string $title, array $rows, ?string $sheetUrl = null): string;
}
