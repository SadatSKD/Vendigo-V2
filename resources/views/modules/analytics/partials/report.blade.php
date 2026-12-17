{{-- Shared analytics report. Needs: days, span, total, topMachines, topProducts, byCompany, latest, from, to, range, routeName. --}}
@php
    $max = max(1, $days->max('revenue'));
    $n = max(1, $days->count() - 1);
    $points = $days->values()->map(fn ($d, $i) => round($i / $n * 100, 2).','.round(100 - ($d['revenue'] / $max * 92) - 4, 2))->implode(' ');
@endphp

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-xl border border-line p-3 text-bad">{{ $errors->first() }}</div>
@endif
<form method="GET" class="mb-6 flex flex-wrap items-end gap-2" x-data="{ custom: {{ $range === 'custom' ? 'true' : 'false' }} }" data-no-live>
    <div class="inline-flex rounded-xl border border-line p-0.5 text-sm font-bold">
        @foreach (['7' => '7 days', '30' => '30 days', '90' => '90 days'] as $v => $label)
            <a href="{{ route($routeName, ['range' => $v]) }}" class="rounded-lg px-3 py-1.5 {{ $range === (string) $v ? 'bg-brand text-brand-ink' : 'text-muted hover:text-fg' }}">{{ $label }}</a>
        @endforeach
        <button type="button" x-on:click="custom = !custom" class="rounded-lg px-3 py-1.5 {{ $range === 'custom' ? 'bg-brand text-brand-ink' : 'text-muted hover:text-fg' }}">Custom</button>
    </div>
    <div x-show="custom" x-cloak class="flex flex-wrap items-end gap-2">
        <input type="hidden" name="range" value="custom">
        <label class="text-xs font-semibold text-muted">From<input type="date" name="from" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 block rounded-xl border border-line bg-surface px-3 py-2 text-sm text-fg"></label>
        <label class="text-xs font-semibold text-muted">To<input type="date" name="to" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 block rounded-xl border border-line bg-surface px-3 py-2 text-sm text-fg"></label>
        <x-ui.button type="submit" size="sm">Apply</x-ui.button>
    </div>
    <p class="ml-auto text-xs text-muted">{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}</p>
</form>

<section data-live>
<div class="mb-6 grid gap-4 sm:grid-cols-4">
    <x-ui.stat-tile label="Revenue" :value="'৳'.number_format($total->revenue)" icon="receipt" tone="ok" />
    <x-ui.stat-tile label="Units sold" :value="number_format($total->units)" icon="package" tone="ok" />
    <x-ui.stat-tile label="Sales" :value="number_format($total->sales)" icon="receipt" tone="info" />
    <x-ui.stat-tile label="Average per day" :value="'৳'.number_format($total->revenue / $span)" icon="chart" tone="info" />
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <x-ui.card title="Revenue over time" subtitle="Taka per day" class="lg:col-span-2">
        <div class="relative h-56" role="img" aria-label="Revenue per day, {{ $from->format('d M') }} to {{ $to->format('d M') }}">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="h-full w-full overflow-visible">
                @foreach ([25, 50, 75] as $g)<line x1="0" x2="100" y1="{{ $g }}" y2="{{ $g }}" stroke="currentColor" class="text-line" stroke-width="0.3" vector-effect="non-scaling-stroke" />@endforeach
                @if ($days->count() > 1)
                    <polygon points="0,100 {{ $points }} 100,100" class="fill-brand/10" />
                    <polyline points="{{ $points }}" fill="none" class="stroke-brand" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                @else
                    <circle cx="50" cy="{{ 96 - ($days->first()['revenue'] / $max * 92) }}" r="2" class="fill-brand" />
                @endif
            </svg>
            <span class="absolute left-0 top-0 text-[11px] text-muted">৳{{ number_format($max) }}</span>
        </div>
        <div class="mt-2 flex justify-between text-[11px] text-muted"><span>{{ $days->first()['date']->format('d M') }}</span><span>{{ $days->last()['date']->format('d M') }}</span></div>
    </x-ui.card>

    <x-ui.card title="Latest sales" subtitle="All dates" :flush="true">
        @forelse ($latest as $s)
            <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-2.5 text-sm">
                <span class="min-w-0"><b class="block truncate">{{ $s->product ?? 'Item' }} × {{ $s->quantity }}</b><span class="text-xs text-subtle">{{ $s->code }} · {{ $s->sold_at->diffForHumans(short: true) }}</span></span>
                <b class="shrink-0">৳{{ number_format($s->total) }}</b>
            </div>
        @empty
            <p class="border-t border-line px-5 py-6 text-sm text-muted">No sales yet.</p>
        @endforelse
    </x-ui.card>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <x-ui.card title="Top 10 machines" subtitle="By revenue" :flush="true">
        @forelse ($topMachines as $i => $m)
            <div class="flex items-center gap-3 border-t border-line px-5 py-3 text-sm"><span class="w-5 text-xs font-black text-subtle">{{ $i + 1 }}</span><span class="min-w-0 flex-1"><b class="block truncate">{{ $m->name }}</b><span class="text-xs text-subtle">{{ $m->code }} · {{ number_format($m->units) }} units</span></span><b>৳{{ number_format($m->revenue) }}</b></div>
        @empty
            <p class="border-t border-line px-5 py-6 text-sm text-muted">No sales in this range.</p>
        @endforelse
    </x-ui.card>
    <x-ui.card title="Top 10 products" subtitle="By units sold" :flush="true">
        @forelse ($topProducts as $i => $p)
            <div class="flex items-center gap-3 border-t border-line px-5 py-3 text-sm"><span class="w-5 text-xs font-black text-subtle">{{ $i + 1 }}</span><span class="min-w-0 flex-1 truncate font-bold">{{ $p->name }}</span><span class="shrink-0"><b>{{ number_format($p->units) }}</b> <span class="text-xs text-subtle">units · ৳{{ number_format($p->revenue) }}</span></span></div>
        @empty
            <p class="border-t border-line px-5 py-6 text-sm text-muted">No sales in this range.</p>
        @endforelse
    </x-ui.card>
</div>

@if ($byCompany->isNotEmpty())
    <x-ui.card title="By company" subtitle="Revenue in this range" :flush="true" class="mt-6">
        @foreach ($byCompany as $c)
            <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm"><b>{{ $c->company_name }}</b><span><b>৳{{ number_format($c->revenue) }}</b> <span class="text-xs text-subtle">{{ number_format($c->units) }} units</span></span></div>
        @endforeach
    </x-ui.card>
@endif

</section>
