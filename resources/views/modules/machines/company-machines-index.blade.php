{{-- M1-1 My machines · Member 1 · Eeshan. Only this company's machines (tenant scope + explicit filter). Reserved machines show their lifecycle until paid. --}}
<x-app-layout title="My machines" :crumbs="['My machines']">
    <x-ui.page-header eyebrow="M1-1" title="My machines" subtitle="Machines Vendigo has leased to your company." />

    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search name or code" icon="search" />
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
    </x-ui.filter-bar>

    @if ($machines->isEmpty())
        <x-ui.empty-state icon="machine" title="No machines match" message="Machines appear here once Vendigo allocates them to you." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Location</th><th>Status</th><th>Stock</th><th>Relay Agent</th><th></th></tr></x-slot:head>
            @foreach ($machines as $m)
                <tr>
                    <td data-label="Machine"><a href="{{ route('finder.show', $m->code) }}" class="font-bold hover:text-brand">{{ $m->name }}</a><p class="text-xs text-subtle">{{ $m->code }} · {{ $m->model }}</p></td>
                    <td data-label="Location" class="max-w-xs text-sm text-muted">{{ $m->address }}</td>
                    <td data-label="Status">@if ($m->operational_status)<x-ui.badge :status="$m->operational_status" dot />@else<x-ui.badge :status="$m->lifecycle" />@endif</td>
                    <td data-label="Stock" class="min-w-32">
                        @if ($m->stock_capacity)
                            <div class="mb-1 text-xs text-muted">{{ $m->stock_qty }}/{{ $m->stock_capacity }} units</div>
                            <x-ui.progress :value="$m->stock_qty" :max="$m->stock_capacity" :low="round($m->stock_capacity * 0.3)" />
                        @else — @endif
                    </td>
                    <td data-label="Relay Agent">{{ $m->assignedOperator?->name ?? '—' }}</td>
                    <td data-label="" class="whitespace-nowrap text-right text-sm"><a href="{{ route('company.stock.index', $m) }}" class="font-bold text-brand hover:underline">Stock</a> · <a href="{{ route('company.slots.index', $m) }}" class="font-bold text-brand hover:underline">Slots</a>
                        @if ($m->lifecycle->value === 'active')<form method="POST" action="{{ route('company.restock.notice', $m) }}" class="mt-2 inline-block" onsubmit="return confirm('Send a restock notice for {{ $m->code }}?')">@csrf<button class="rounded-lg border border-warn/50 px-2.5 py-1 text-xs font-black text-warn hover:bg-warn/10">Restock notice</button></form>@endif</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
