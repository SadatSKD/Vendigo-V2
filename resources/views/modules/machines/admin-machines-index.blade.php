
{{-- M1-1 Machine inventory · Member 1 · Eeshan. List with filters; each machine opens its page (edit, allocate, token, retire). --}}
<x-app-layout title="Machines" :crumbs="['Machines']">
    <x-ui.page-header eyebrow="M1-1" title="Machines" subtitle="Every machine Vendigo owns, who operates it, and how it is doing.">

        <form method="POST" action="{{ route('admin.machines.offline-check') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="refresh">
                Run offline check
            </x-ui.button>
        </form>

        <x-ui.button :href="route('admin.machines.create')" icon="plus">
            Add machine
        </x-ui.button>

        <x-ui.button :href="route('admin.stock.index')" variant="secondary">
            Stock management
        </x-ui.button>

    </x-ui.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat-tile label="Machines" :value="$totals['all']" icon="machine" />
        <x-ui.stat-tile label="Active" :value="$totals['active']" icon="activity" />
        <x-ui.stat-tile label="In Vendigo pool" :value="$totals['pool']" icon="pin" tone="info" />
        <x-ui.stat-tile label="Need attention" :value="$totals['attention']" icon="alert" tone="warn" :hint="$totals['offline'].' offline'" />
    </div>

    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search code, name or address" icon="search" />
        <x-ui.select name="lifecycle" :options="$lifecycleOptions" :selected="request('lifecycle')" placeholder="Any lifecycle" />
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
        <x-ui.select name="company" :options="$companyOptions" :selected="request('company')" placeholder="Any company" />
    </x-ui.filter-bar>

    @if ($machines->isEmpty())
        <x-ui.empty-state icon="machine" title="No machines match" message="Try a different search or clear the filters." />
    @else
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th>Machine</th>
                    <th>Location</th>
                    <th>Operated by</th>
                    <th>Lifecycle</th>
                    <th>Status</th>
                    <th>Stock</th>
                    <th>Last report</th>
                </tr>
            </x-slot:head>

            @foreach ($machines as $m)
                @php($fill = $m->stock_capacity ? round($m->stock_qty / $m->stock_capacity * 100) : null)

                <tr>
                    <td data-label="Machine">
                        <a href="{{ route('admin.machines.show', $m) }}" class="font-bold hover:text-brand">{{ $m->name }}</a>
                        <p class="text-xs text-subtle">{{ $m->code }}@if ($m->model) · {{ $m->model }}@endif</p>
                    </td>

                    <td data-label="Location" class="max-w-xs text-sm text-muted">{{ $m->address }}</td>

                    <td data-label="Operated by">
                        {{ $m->distributor?->brand ?: $m->distributor?->company_name ?: '—' }}
                    </td>

                    <td data-label="Lifecycle">
                        <x-ui.badge :status="$m->lifecycle" />
                    </td>

                    <td data-label="Status">
                        @if ($m->operational_status)
                            <x-ui.badge :status="$m->operational_status" dot />
                        @else
                            <span class="text-subtle">—</span>
                        @endif
                    </td>

                    <td data-label="Stock" class="min-w-32">
                        @if ($fill !== null)
                            <div class="mb-1 text-xs text-muted">
                                {{ $m->stock_qty }}/{{ $m->stock_capacity }} units
                            </div>
                            <x-ui.progress :value="$m->stock_qty" :max="$m->stock_capacity" :low="round($m->stock_capacity * 0.3)" />
                        @else
                            <span class="text-subtle">—</span>
                        @endif
                    </td>

                    <td data-label="Last report" class="text-sm text-muted">
                        {{ $m->last_reported_at?->diffForHumans() ?? '—' }}
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4">
            {{ $machines->links() }}
        </div>
    @endif
</x-app-layout>