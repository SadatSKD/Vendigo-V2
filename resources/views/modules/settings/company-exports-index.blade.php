{{-- M4-4 Data export (company) · Member 4 · Sadman. History built by the skeleton; add "new export" (CSV and Google Sheets via the SheetsExporter seam). --}}
<x-app-layout title="Data export" :crumbs="['Data export']">
    <x-ui.page-header eyebrow="M4-4" title="Data export" subtitle="Your past exports." />

    @if ($exports->isEmpty())
        <x-ui.empty-state icon="download" title="No exports yet" message="Exports you request appear here." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Requested</th><th>By</th><th>Dataset</th><th>Format</th><th>Status</th></tr></x-slot:head>
            @foreach ($exports as $e)
                <tr>
                    <td data-label="Requested" class="text-sm text-muted">{{ $e->created_at->format('d M Y') }}</td>
                    <td data-label="By">{{ $e->user?->name }}</td>
                    <td data-label="Dataset" class="capitalize">{{ $e->dataset }}</td>
                    <td data-label="Format"><x-ui.badge :status="$e->format" /></td>
                    <td data-label="Status"><x-ui.badge :status="$e->status" dot /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
