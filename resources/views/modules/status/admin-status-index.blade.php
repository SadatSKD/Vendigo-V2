{{-- M2-2 Machine status · live (the layout re-fetches this page on every machine / stock / sale event). Admin sees all, a company sees its own. --}}
<x-app-layout title="Machine status" :crumbs="['Machine status']">
    <x-ui.page-header eyebrow="M2-2" title="Machine status" subtitle="How every active machine is doing right now. Worst first." />

    @php($keep = array_filter(['q' => $q, 'company' => $company]))
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([['offline', 'Offline', 'alert', 'muted'], ['out_of_stock', 'Out of stock', 'package', 'bad'], ['needs_restocking', 'Needs restocking', 'truck', 'warn'], ['normal', 'Normal', 'activity', 'ok']] as [$key, $label, $icon, $tone])
            <a href="{{ route($routeName, $keep + ['status' => $selected === $key ? null : $key]) }}" class="block rounded-2xl {{ $selected === $key ? 'ring-2 ring-brand' : '' }}">
                <x-ui.stat-tile :label="$label" :value="$counts[$key] ?? 0" :icon="$icon" :tone="$tone" />
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route($routeName) }}" class="mb-4 flex flex-wrap items-end gap-3">
        @if ($selected)<input type="hidden" name="status" value="{{ $selected }}">@endif
        <label class="grow text-sm font-semibold sm:max-w-sm">Search<input type="search" name="q" value="{{ $q }}" placeholder="Name, code or address" class="mt-1 block w-full rounded-xl border border-line bg-surface-2 px-3.5 py-2.5 text-sm"></label>
        @if ($companies->isNotEmpty())
            <label class="text-sm font-semibold">Company
                <select name="company" class="mt-1 block rounded-xl border border-line bg-surface-2 px-3.5 py-2.5 text-sm">
                    <option value="">All companies</option>
                    @foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) $company === $c->id)>{{ $c->brand ?: $c->company_name }}</option>@endforeach
                </select>
            </label>
        @endif
        <x-ui.button type="submit">Filter</x-ui.button>
        @if ($selected || $q !== '' || $company)<a href="{{ route($routeName) }}" class="py-2.5 text-sm font-bold text-brand">Clear</a>@endif
    </form>

    @if ($machines->isEmpty())
        <x-ui.empty-state icon="activity" title="No machines match" message="Pick another tile or clear the filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Company</th><th>Status</th><th>Stock</th><th>Last report</th></tr></x-slot:head>
            @foreach ($machines as $m)
                <tr>
                    <td data-label="Machine"><a href="{{ route('finder.show', $m->code) }}" class="font-bold hover:text-brand">{{ $m->name }}</a><p class="text-xs text-subtle">{{ $m->code }}</p></td>
                    <td data-label="Company">{{ $m->distributor?->brand ?: $m->distributor?->company_name ?: '—' }}</td>
                    <td data-label="Status"><x-ui.badge :status="$m->operational_status" dot /></td>
                    <td data-label="Stock" class="min-w-32">
                        @if ($m->stock_capacity)
                            <div class="mb-1 text-xs text-muted">{{ $m->stock_qty }}/{{ $m->stock_capacity }} units</div>
                            <x-ui.progress :value="$m->stock_qty" :max="$m->stock_capacity" :low="round($m->stock_capacity * 0.3)" />
                        @else — @endif
                    </td>
                    <td data-label="Last report" class="text-sm text-muted">{{ $m->last_reported_at?->diffForHumans() ?? 'Never' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
