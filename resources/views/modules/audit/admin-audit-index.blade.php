{{-- M4-3 Audit log · Member 4 · Sadman. Read-only list built by the skeleton; add the detail view, date range and export. --}}
<x-app-layout title="Audit log" :crumbs="['Audit log']">
    <x-ui.page-header eyebrow="M4-3" title="Audit log" subtitle="Who did what, across the whole platform." />

    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search action, e.g. fault" icon="search" />
        <x-ui.select name="area" :options="$areas" :selected="request('area')" placeholder="Any area" />
        <x-ui.select name="company" :options="$companyOptions" :selected="request('company')" placeholder="Any company" />
    </x-ui.filter-bar>

    @if ($logs->isEmpty())
        <x-ui.empty-state icon="scroll" title="No entries match" message="Try different filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>When</th><th>Who</th><th>Action</th><th>Company</th><th>Details</th></tr></x-slot:head>
            @foreach ($logs as $log)
                <tr>
                    <td data-label="When" class="whitespace-nowrap text-sm text-muted">{{ $log->created_at->format('d M, H:i') }}<p class="text-xs text-subtle">{{ $log->created_at->diffForHumans() }}</p></td>
                    <td data-label="Who"><b>{{ $log->user?->name ?? 'System' }}</b>@if ($log->user)<p class="text-xs text-subtle">{{ $log->user->role->label() }}</p>@endif</td>
                    <td data-label="Action"><code class="rounded bg-surface-2 px-2 py-1 text-xs text-brand">{{ $log->action }}</code></td>
                    <td data-label="Company">{{ $log->distributor?->brand ?: $log->distributor?->company_name ?: '—' }}</td>
                    <td data-label="Details" class="max-w-xs text-xs text-muted">@foreach ((array) $log->meta as $k => $v)<span class="mr-2 inline-block"><span class="text-subtle">{{ $k }}:</span> {{ is_scalar($v) ? $v : json_encode($v) }}</span>@endforeach</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</x-app-layout>
