{{-- M2-2 Machine status · Member 2 · Mehbub. Read-only overview built by the skeleton; add live updates and detail panels. --}}
<x-app-layout title="Machine status" :crumbs="['Machine status']">
    <x-ui.page-header eyebrow="M2-2" title="Machine status" subtitle="How every active machine is doing right now. Worst first." />

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([['offline', 'Offline', 'alert', 'muted'], ['out_of_stock', 'Out of stock', 'package', 'bad'], ['needs_restocking', 'Needs restocking', 'truck', 'warn'], ['normal', 'Normal', 'activity', 'ok']] as [$key, $label, $icon, $tone])
            <a href="{{ route('admin.status.index', ['status' => $selected === $key ? null : $key]) }}" class="block rounded-2xl {{ $selected === $key ? 'ring-2 ring-brand' : '' }}">
                <x-ui.stat-tile :label="$label" :value="$counts[$key] ?? 0" :icon="$icon" :tone="$tone" />
            </a>
        @endforeach
    </div>

    @if ($machines->isEmpty())
        <x-ui.empty-state icon="activity" title="No machines in this state" message="Pick another tile or clear the filter." />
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
                    <td data-label="Last report" class="text-sm text-muted">{{ $m->last_reported_at?->diffForHumans() ?? '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
