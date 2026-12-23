{{-- M3-3 Sales · Member 3 · Sadat. Read-only list built by the skeleton; add CSV import and per-machine drill-down. --}}
<x-app-layout title="Sales" :crumbs="['Sales']">
    <x-ui.page-header eyebrow="M3-3" title="Sales" subtitle="Every sale recorded by the machines, newest first.">
        <x-ui.button :href="route('admin.sales.import')" variant="secondary" icon="upload">Add sales / import CSV</x-ui.button>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ([['Today', $today], ['Last 7 days', $week], ['Last 30 days', $month]] as [$label, $r])
            <x-ui.stat-tile :label="$label" :value="'৳'.number_format($r->revenue)" :hint="number_format($r->units).' units'" icon="receipt" tone="ok" />
        @endforeach
    </div>

    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search machine name or code" icon="search" />
        <x-ui.select name="company" :options="$companyOptions" :selected="request('company')" placeholder="Any company" />
    </x-ui.filter-bar>

    @if ($sales->isEmpty())
        <x-ui.empty-state icon="receipt" title="No sales match" message="Try a different search." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>When</th><th>Machine</th><th>Product</th><th>Company</th><th class="text-right">Qty</th><th class="text-right">Total</th><th>Source</th></tr></x-slot:head>
            @foreach ($sales as $s)
                <tr>
                    <td data-label="When" class="text-sm text-muted">{{ $s->sold_at->format('d M, H:i') }}</td>
                    <td data-label="Machine"><b>{{ $s->machine?->name }}</b><p class="text-xs text-subtle">{{ $s->machine?->code }}</p></td>
                    <td data-label="Product">{{ $s->product?->name ?? '—' }}</td>
                    <td data-label="Company">{{ $s->distributor?->brand ?: $s->distributor?->company_name ?: '—' }}</td>
                    <td data-label="Qty" class="text-right">{{ $s->quantity }}</td>
                    <td data-label="Total" class="text-right font-bold">৳{{ number_format($s->total) }}</td>
                    <td data-label="Source" class="text-sm text-muted">{{ $s->source instanceof \BackedEnum ? $s->source->label() : $s->source }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $sales->links() }}</div>
    @endif
</x-app-layout>
