{{-- M4-4 Exports · Member 4 · Sadman. History list built by the skeleton; add "new export" (CSV and Google Sheets via the SheetsExporter seam). --}}
<x-app-layout title="Exports" :crumbs="['Settings', 'Exports']">
    <x-ui.page-header eyebrow="M4-4" title="Exports" subtitle="Data exports requested by admins and companies." />

    @if ($exports->isEmpty())
        <x-ui.empty-state icon="download" title="No exports yet" message="Exports appear here once someone requests one." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Requested</th><th>By</th><th>Company</th><th>Dataset</th><th>Format</th><th>Status</th></tr></x-slot:head>
            @foreach ($exports as $e)
                <tr>
                    <td data-label="Requested" class="text-sm text-muted">{{ $e->created_at->format('d M Y') }}<p class="text-xs text-subtle">{{ $e->created_at->diffForHumans() }}</p></td>
                    <td data-label="By"><b>{{ $e->user?->name }}</b></td>
                    <td data-label="Company">{{ $e->replenisher?->brand ?: $e->replenisher?->company_name ?: 'Vendigo (all)' }}</td>
                    <td data-label="Dataset" class="capitalize">{{ $e->dataset }}</td>
                    <td data-label="Format"><x-ui.badge :status="$e->format" /></td>
                    <td data-label="Status"><x-ui.badge :status="$e->status" dot /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
