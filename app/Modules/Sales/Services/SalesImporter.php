<?php

namespace App\Modules\Sales\Services;

use App\Enums\SaleSource;
use App\Events\SaleRecorded;
use App\Models\Machine;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesImportBatch;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * M3-3: turns CSV rows or a manual form into `sales`, row by row validated.
 * Columns: machine_code, product, quantity, unit_price (optional → catalog price), sold_at.
 * A company only reaches its own machines; an admin (companyId null) reaches every leased machine.
 * Historic data: stock is NOT changed (only live purchases move stock).
 */
class SalesImporter
{
    public const HEADERS = ['machine_code', 'product', 'quantity', 'unit_price', 'sold_at'];

    public const MAX_ROWS = 5000;

    public static function template(): string
    {
        return implode(',', self::HEADERS)."\nVND-0001,Frooto Mango Drink 250ml,3,25,".now()->subDay()->format('Y-m-d H:i')."\n";
    }

    /**
     * Validate one row. Returns [data|null, error|null].
     *
     * @return array{0: ?array, 1: ?string}
     */
    public function validateRow(array $row, ?int $companyId): array
    {
        $code = trim((string) ($row['machine_code'] ?? ''));
        $name = trim((string) ($row['product'] ?? ''));
        $qty = trim((string) ($row['quantity'] ?? ''));
        $price = trim((string) ($row['unit_price'] ?? ''));
        $when = trim((string) ($row['sold_at'] ?? ''));

        $machine = $code === '' ? null : Machine::withoutTenancy()->where('code', $code)->whereNotNull('distributor_id')
            ->when($companyId, fn ($q) => $q->where('distributor_id', $companyId))->first();
        if (! $machine) {
            return [null, $code === '' ? 'machine_code is empty' : "Unknown machine \"{$code}\" (or not one of your machines)"];
        }

        $product = $name === '' ? null : Product::withoutTenancy()->where('distributor_id', $machine->distributor_id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if (! $product) {
            return [null, $name === '' ? 'product is empty' : "Unknown product \"{$name}\""];
        }

        if (! ctype_digit($qty) || (int) $qty < 1 || (int) $qty > 1000) {
            return [null, "quantity must be a whole number from 1 to 1000 (got \"{$qty}\")"];
        }

        if ($price === '') {
            $price = (string) $product->unit_price;
        } elseif (! is_numeric($price) || (float) $price < 0 || (float) $price > 1000000) {
            return [null, "unit_price must be a positive number (got \"{$price}\")"];
        }

        try {
            $at = Carbon::parse($when);
        } catch (\Throwable) {
            return [null, "sold_at is not a valid date (got \"{$when}\")"];
        }
        if ($when === '') {
            return [null, 'sold_at is empty'];
        }
        if ($at->isFuture()) {
            return [null, 'sold_at is in the future'];
        }

        $slotId = $machine->slots()->where('product_id', $product->id)->value('id');

        return [[
            'machine_id' => $machine->id, 'machine_slot_id' => $slotId, 'product_id' => $product->id, 'distributor_id' => $machine->distributor_id,
            'quantity' => (int) $qty, 'unit_price' => round((float) $price, 2), 'total' => round((float) $price * (int) $qty, 2), 'sold_at' => $at,
        ], null];
    }

    /**
     * Import an uploaded CSV. $allOrNothing: any bad row means nothing is saved.
     * The batch row records the counts and the row-level errors for the downloadable report.
     */
    public function import(string $path, string $filename, User $user, ?int $companyId, bool $allOrNothing = false): SalesImportBatch
    {
        $handle = fopen($path, 'r');
        $header = $handle ? fgetcsv($handle) : false;
        $header = $header ? array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header) : [];

        $errors = [];
        $valid = [];
        $total = 0;

        if (array_diff(self::HEADERS, $header) !== [] && array_diff(['machine_code', 'product', 'quantity', 'sold_at'], $header) !== []) {
            $errors[] = ['row' => 1, 'message' => 'Header must be: '.implode(',', self::HEADERS)];
        } else {
            $line = 1;
            while (($cells = fgetcsv($handle)) !== false) {
                $line++;
                if ($cells === [null] || implode('', $cells) === '') {
                    continue; // blank line
                }
                if (++$total > self::MAX_ROWS) {
                    $errors[] = ['row' => $line, 'message' => 'Too many rows: the limit is '.self::MAX_ROWS.' per file'];
                    break;
                }
                [$data, $error] = $this->validateRow(array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), '')), $companyId);
                $data ? $valid[] = $data : $errors[] = ['row' => $line, 'message' => $error];
            }
        }
        $handle && fclose($handle);

        $save = ! ($allOrNothing && $errors !== []);
        $owner = $companyId ?? ($valid[0]['distributor_id'] ?? null);

        return DB::transaction(function () use ($valid, $errors, $total, $save, $filename, $user, $owner) {
            $batch = SalesImportBatch::withoutTenancy()->create([
                'distributor_id' => $owner ?? $user->companyId() ?? Machine::withoutTenancy()->whereNotNull('distributor_id')->value('distributor_id'),
                'uploaded_by' => $user->id, 'filename' => $filename,
                'rows_total' => $total, 'rows_ok' => $save ? count($valid) : 0, 'rows_failed' => count($errors) + ($save ? 0 : count($valid)),
                'errors' => $save ? $errors : array_merge($errors, [['row' => 0, 'message' => 'All-or-nothing was on: no rows were imported']]),
            ]);
            if ($save) {
                foreach (array_chunk($valid, 500) as $chunk) {
                    $now = now();
                    Sale::withoutTenancy()->insert(array_map(fn ($r) => $r + ['source' => SaleSource::Csv->value, 'import_batch_id' => $batch->id, 'created_at' => $now, 'updated_at' => $now], $chunk));
                }
            }

            return $batch;
        });
    }

    /** One manual entry. Throws nothing: returns [Sale|null, error|null]. */
    public function manual(array $input, ?int $companyId): array
    {
        [$data, $error] = $this->validateRow($input, $companyId);
        if (! $data) {
            return [null, $error];
        }
        $sale = Sale::withoutTenancy()->create($data + ['source' => SaleSource::Manual->value]);
        event(new SaleRecorded($sale));

        return [$sale, null];
    }
}
