<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Integrations\Sheets\SheetsExporter;
use App\Models\Export;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ExportController extends Controller
{
    public function create(Request $r, SheetsExporter $sheets, AuditLogger $audit)
    {
        $data = $r->validate(['dataset' => ['required', 'in:machines,stock,sales,faults'], 'format' => ['required', 'in:csv,sheets']]);
        $user = $r->user();
        $cid = $user->isAdmin() ? null : $user->companyId();
        $export = Export::create(['user_id' => $user->id, 'distributor_id' => $cid, 'dataset' => $data['dataset'], 'format' => $data['format'], 'status' => 'pending']);
        try {
            $rows = $this->rows($data['dataset'], $cid);
            if ($data['format'] === 'csv') {
                $path = 'exports/'.$export->id.'-'.Str::slug($data['dataset']).'.csv';
                $h = fopen('php://temp', 'r+');
                foreach ($rows as $row) {
                    fputcsv($h, $row);
                }rewind($h);
                Storage::disk('local')->put($path, stream_get_contents($h));
                fclose($h);
                $export->update(['status' => 'completed', 'file_path' => $path]);
                $audit->log('export.created', $export, ['dataset' => $data['dataset'], 'format' => 'csv']);

                return redirect()->route($user->isAdmin() ? 'admin.exports.download' : 'company.exports.download', $export)->with('status', 'CSV export is ready.');
            }
            $sheet = Setting::where('distributor_id', $cid)->where('key', 'google_sheet_url')->first()?->value;
            $url = $sheets->export('Vendigo '.$data['dataset'].' '.now()->format('Y-m-d H.i.s'), $rows, $sheet);
            $export->update(['status' => 'completed', 'sheet_url' => $url]);
            $audit->log('export.created', $export, ['dataset' => $data['dataset'], 'format' => 'sheets', 'url' => $url]);

            return back()->with('status', 'Exported to Google Sheets: '.$url);
        } catch (Throwable $e) {
            $export->update(['status' => 'failed']);
            $audit->log('export.failed', $export, ['dataset' => $data['dataset'], 'format' => $data['format'], 'error' => Str::limit($e->getMessage(), 180)]);
            report($e);

            return back()->withErrors(['export' => 'Export failed: '.$e->getMessage()]);
        }
    }

    public function download(Export $export)
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || ($export->distributor_id !== null && $export->distributor_id === $user->companyId()), 404);
        abort_unless($export->status?->value === 'completed' && $export->file_path, 404);

        return Storage::disk('local')->download($export->file_path, $export->dataset.'-export.csv');
    }

    private function rows(string $dataset, ?int $cid): array
    {
        $all = $cid === null;

        return match ($dataset) {
            'machines' => array_merge([['Code', 'Name', 'Company ID', 'Address', 'Lifecycle', 'Status', 'Last report']], Machine::query()->when(! $all, fn ($q) => $q->where('distributor_id', $cid))->withTrashed()->get()->map(fn ($m) => [$m->code, $m->name, $m->distributor_id, $m->address, $m->lifecycle?->value, $m->operational_status?->value, $m->last_reported_at])->all()),
            'stock' => array_merge([['Machine', 'Slot', 'Product', 'SKU', 'Current quantity', 'Capacity', 'Low stock threshold']], MachineSlot::query()->whereHas('machine', fn ($q) => $q->when(! $all, fn ($x) => $x->where('distributor_id', $cid)))->with(['machine', 'product'])->get()->map(fn ($s) => [$s->machine?->code, $s->slot_code, $s->product?->name, $s->product?->sku, $s->current_qty, $s->capacity, $s->low_stock_threshold])->all()),
            'sales' => array_merge([['Date', 'Machine', 'Product', 'SKU', 'Quantity', 'Unit price', 'Total', 'Source']], Sale::query()->when(! $all, fn ($q) => $q->where('distributor_id', $cid))->with(['machine', 'product'])->latest('sold_at')->get()->map(fn ($s) => [$s->sold_at, $s->machine?->code, $s->product?->name, $s->product?->sku, $s->quantity, $s->unit_price, $s->total, $s->source?->value])->all()),
            'faults' => array_merge([['Reported', 'Machine', 'Type', 'Category', 'Severity', 'Status', 'Description']], Fault::query()->when(! $all, fn ($q) => $q->where('distributor_id', $cid))->with('machine')->latest()->get()->map(fn ($f) => [$f->created_at, $f->machine?->code, $f->type?->value, $f->category?->value, $f->severity?->value, $f->status?->value, $f->description])->all()),
        };
    }
}
