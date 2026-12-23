<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\Product;
use App\Models\SalesImportBatch;
use App\Modules\Sales\Services\SalesImporter;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** M3-3 Sales data entry (manual and CSV) · owner: Member 3 · Sadat. Company and admin share this controller. */
class CompanySalesImportController extends Controller
{
    private function companyId(): ?int
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || ($user->isDistributor() && $user->ownedDistributor?->isApproved()), 403);

        return $user->isAdmin() ? null : $user->companyId();
    }

    private function prefix(): string
    {
        return auth()->user()->isAdmin() ? 'admin' : 'company';
    }

    public function create(): View
    {
        $company = $this->companyId();
        $machines = Machine::withoutTenancy()->whereNotNull('distributor_id')->when($company, fn ($q) => $q->where('distributor_id', $company))->orderBy('code')->get(['id', 'code', 'name', 'distributor_id']);

        return view('modules.sales.company-sales-import', [
            'prefix' => $this->prefix(),
            'machines' => $machines,
            'products' => Product::withoutTenancy()->where('is_active', true)->whereIn('distributor_id', $machines->pluck('distributor_id')->unique())->orderBy('name')->get(['id', 'name', 'unit_price']),
            'batches' => SalesImportBatch::withoutTenancy()->when($company, fn ($q) => $q->where('distributor_id', $company))->latest()->limit(8)->get(),
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->companyId();

        return response()->streamDownload(fn () => print SalesImporter::template(), 'vendigo-sales-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function upload(Request $request, SalesImporter $importer, AuditLogger $audit): RedirectResponse
    {
        $company = $this->companyId();
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $batch = $importer->import($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalName(), $request->user(), $company, $request->boolean('all_or_nothing'));

        $audit->log('sales.imported', $batch, ['rows_total' => $batch->rows_total, 'rows_ok' => $batch->rows_ok, 'rows_failed' => $batch->rows_failed]);

        $msg = "Imported {$batch->rows_ok} of {$batch->rows_total} rows".($batch->rows_failed ? " · {$batch->rows_failed} failed (see the error report)" : '').'.';

        return redirect()->route($this->prefix().'.sales.import')->with($batch->rows_failed ? 'warning' : 'success', $msg)->with('batch', $batch->id);
    }

    public function store(Request $request, SalesImporter $importer, AuditLogger $audit): RedirectResponse
    {
        $company = $this->companyId();
        $in = $request->validate(['machine_code' => ['required', 'string'], 'product' => ['required', 'string'], 'quantity' => ['required'], 'unit_price' => ['nullable'], 'sold_at' => ['required']]);

        [$sale, $error] = $importer->manual($in, $company);

        if ($sale) {
            $audit->log('sale.recorded', $sale, ['quantity' => $sale->quantity, 'total' => $sale->total]);
        }

        return $sale
            ? back()->with('success', 'Sale recorded.')
            : back()->withInput()->withErrors(['sale' => $error]);
    }

    public function errors(SalesImportBatch $batch): StreamedResponse
    {
        $company = $this->companyId();
        abort_if($company && $batch->distributor_id !== $company, 404);

        return response()->streamDownload(function () use ($batch) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['row', 'error']);
            foreach ($batch->errors ?? [] as $e) {
                fputcsv($out, [$e['row'], $e['message']]);
            }
            fclose($out);
        }, "import-{$batch->id}-errors.csv", ['Content-Type' => 'text/csv']);
    }
}
