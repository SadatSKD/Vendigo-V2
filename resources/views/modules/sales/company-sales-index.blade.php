{{-- M3-3 Sales · Member 3 · Sadat. Read-only list built by the skeleton; add the CSV import link and per-machine drill-down. --}}
<x-app-layout title="Sales" :crumbs="['Sales']">
    <x-ui.page-header eyebrow="M3-3" title="Sales" subtitle="Everything your machines have sold.">
        <x-ui.button :href="route('company.sales.import')" variant="secondary" icon="upload">Add sales / import CSV</x-ui.button>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ([['Today', $today], ['Last 7 days', $week], ['Last 30 days', $month]] as [$label, $r])
            <x-ui.stat-tile :label="$label" :value="'৳'.number_format($r->revenue)" :hint="number_format($r->units).' units'" icon="receipt" tone="ok" />
        @endforeach
    </div>

    <x-ui.filter-bar>
        <x-ui.select name="machine" :options="$machineOptions" :selected="request('machine')" placeholder="Any machine" />
    </x-ui.filter-bar>

    @if ($sales->isEmpty())
        <x-ui.empty-state icon="receipt" title="No sales yet" message="Sales appear as soon as a machine reports one." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>When</th><th>Machine</th><th>Product</th><th class="text-right">Qty</th><th class="text-right">Total</th></tr></x-slot:head>
            @foreach ($sales as $s)
                <tr>
                    <td data-label="When" class="text-sm text-muted">{{ $s->sold_at->format('d M, H:i') }}</td>
                    <td data-label="Machine"><b>{{ $s->machine?->name }}</b><p class="text-xs text-subtle">{{ $s->machine?->code }}</p></td>
                    <td data-label="Product">{{ $s->product?->name ?? '—' }}</td>
                    <td data-label="Qty" class="text-right">{{ $s->quantity }}</td>
                    <td data-label="Total" class="text-right font-bold">৳{{ number_format($s->total) }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $sales->links() }}</div>
    @endif
</x-app-layout>
