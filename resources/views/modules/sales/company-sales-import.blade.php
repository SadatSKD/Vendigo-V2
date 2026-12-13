{{-- M3-3 Sales data entry · manual entry + CSV import (template, row validation, error report). Shared by company and admin. --}}
<x-app-layout title="Add sales" :crumbs="['Sales' => route($prefix.'.sales.index'), 'Add sales']">
    <x-ui.page-header eyebrow="M3-3" title="Add sales" subtitle="Record sales by hand or import a CSV. Stock is not changed: this is for sales that already happened." />

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-bad/40 p-3 text-sm text-bad">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Manual entry" subtitle="One sale at a time.">
            <form method="POST" action="{{ route($prefix.'.sales.manual') }}" class="grid gap-3 sm:grid-cols-2">@csrf
                <label class="text-sm font-semibold sm:col-span-2">Machine
                    <select name="machine_code" required class="mt-1 block w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-fg">
                        <option value="">Choose machine</option>
                        @foreach ($machines as $m)<option value="{{ $m->code }}" @selected(old('machine_code') === $m->code)>{{ $m->code }} · {{ $m->name }}</option>@endforeach
                    </select></label>
                <label class="text-sm font-semibold sm:col-span-2">Product
                    <input name="product" list="products" required value="{{ old('product') }}" placeholder="Start typing a product name" class="mt-1 block w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-fg">
                    <datalist id="products">@foreach ($products->unique('name') as $p)<option value="{{ $p->name }}">৳{{ $p->unit_price }}</option>@endforeach</datalist></label>
                <label class="text-sm font-semibold">Quantity<input type="number" name="quantity" min="1" max="1000" required value="{{ old('quantity', 1) }}" class="mt-1 block w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-fg"></label>
                <label class="text-sm font-semibold">Unit price (৳)<input type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price') }}" placeholder="Catalog price" class="mt-1 block w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-fg"></label>
                <label class="text-sm font-semibold sm:col-span-2">Sold at<input type="datetime-local" name="sold_at" required max="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('sold_at', now()->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-fg"></label>
                <div class="sm:col-span-2"><x-ui.button type="submit">Record sale</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card title="CSV import" subtitle="Up to 5,000 rows. Invalid rows are skipped and listed in an error report.">
            <p class="mb-3 text-sm text-muted">Columns: <code class="text-brand">machine_code, product, quantity, unit_price, sold_at</code>. Leave <code>unit_price</code> empty to use the catalog price.</p>
            <a href="{{ route($prefix.'.sales.template') }}" class="mb-4 inline-block text-sm font-bold text-brand underline">Download the template</a>
            <form method="POST" action="{{ route($prefix.'.sales.upload') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                <input type="file" name="file" accept=".csv,text/csv" required class="block w-full rounded-xl border border-line bg-surface p-2 text-sm text-fg file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:font-bold file:text-brand-ink">
                <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="all_or_nothing" value="1" class="rounded"> All or nothing: import nothing if any row is bad</label>
                <x-ui.button type="submit" icon="upload">Import</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    @if ($batches->isNotEmpty())
        <h2 class="mb-2 mt-8 text-xs font-bold uppercase tracking-wide text-muted">Recent imports</h2>
        <x-ui.table>
            <x-slot:head><tr><th>When</th><th>File</th><th class="text-right">Rows</th><th class="text-right">Imported</th><th class="text-right">Failed</th><th></th></tr></x-slot:head>
            @foreach ($batches as $b)
                <tr>
                    <td data-label="When" class="text-sm text-muted">{{ $b->created_at->format('d M, H:i') }}</td>
                    <td data-label="File">{{ $b->filename }}</td>
                    <td data-label="Rows" class="text-right">{{ $b->rows_total }}</td>
                    <td data-label="Imported" class="text-right font-bold text-ok">{{ $b->rows_ok }}</td>
                    <td data-label="Failed" class="text-right font-bold {{ $b->rows_failed ? 'text-bad' : '' }}">{{ $b->rows_failed }}</td>
                    <td data-label="" class="text-right">@if ($b->rows_failed)<a href="{{ route($prefix.'.sales.errors', $b) }}" class="text-sm font-bold text-brand hover:underline">Error report</a>@endif</td>
                </tr>
                @if ($b->rows_failed && $loop->first && session('batch') === $b->id)
                    <tr><td colspan="6" class="bg-bad/5 text-sm"><ul class="list-disc space-y-0.5 pl-5">@foreach (array_slice($b->errors ?? [], 0, 10) as $e)<li>@if ($e['row']) <b>Row {{ $e['row'] }}:</b> @endif{{ $e['message'] }}</li>@endforeach</ul></td></tr>
                @endif
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
