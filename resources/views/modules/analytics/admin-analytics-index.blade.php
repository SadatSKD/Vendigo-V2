{{-- M3-4 Analytics · Member 3 · Sadat. First cut from the skeleton: replace with date ranges, comparisons and exports. --}}
<x-app-layout title="Analytics" :crumbs="['Analytics']">
    <x-ui.page-header eyebrow="M3-4" title="Analytics" subtitle="The last 30 days across every machine." />

    @php($max = max(1, $days->max('revenue')))
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat-tile label="Revenue" :value="'৳'.number_format($total->revenue)" icon="receipt" tone="ok" />
        <x-ui.stat-tile label="Units sold" :value="number_format($total->units)" icon="package" tone="ok" />
        <x-ui.stat-tile label="Average per day" :value="'৳'.number_format($total->revenue / 30)" icon="chart" tone="info" />
    </div>

    <x-ui.card title="Revenue by day" subtitle="Taka, last 30 days. Hover a bar for the exact figure.">
        <div class="flex h-48 items-end gap-1" role="img" aria-label="Daily revenue for the last 30 days">
            @foreach ($days as $d)
                <div class="group relative flex h-full flex-1 items-end">
                    <div class="w-full rounded-t bg-brand/80 transition group-hover:bg-brand" style="height: {{ max(2, $d['revenue'] / $max * 100) }}%" title="{{ $d['date']->format('d M') }}: ৳{{ number_format($d['revenue']) }}"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex justify-between text-[11px] text-muted"><span>{{ $days->first()['date']->format('d M') }}</span><span>{{ $days->last()['date']->format('d M') }}</span></div>
    </x-ui.card>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Top machines" subtitle="By revenue" :flush="true">
            @foreach ($topMachines as $m)
                <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm"><span class="min-w-0"><b class="block truncate">{{ $m->name }}</b><span class="text-xs text-subtle">{{ $m->code }} · {{ number_format($m->units) }} units</span></span><b>৳{{ number_format($m->revenue) }}</b></div>
            @endforeach
        </x-ui.card>
        <x-ui.card title="Top products" subtitle="By units sold" :flush="true">
            @foreach ($topProducts as $p)
                <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm"><span class="min-w-0 truncate font-bold">{{ $p->name }}</span><span class="shrink-0 text-right"><b>{{ number_format($p->units) }}</b> <span class="text-xs text-subtle">units · ৳{{ number_format($p->revenue) }}</span></span></div>
            @endforeach
        </x-ui.card>
        <x-ui.card title="Companies" subtitle="By revenue" :flush="true">
            @foreach ($byCompany as $c)
                <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm"><span class="min-w-0"><b class="block truncate">{{ $c->company_name }}</b><span class="text-xs text-subtle">{{ number_format($c->units) }} units</span></span><b>৳{{ number_format($c->revenue) }}</b></div>
            @endforeach
        </x-ui.card>
    </div>
</x-app-layout>
