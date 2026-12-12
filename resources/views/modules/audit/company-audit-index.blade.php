{{-- M4-3 Activity log (company) · Member 4 · Sadman. List built by the skeleton; add filters and export. --}}
<x-app-layout title="Activity log" :crumbs="['Activity log']">
    <x-ui.page-header eyebrow="M4-3" title="Activity log" subtitle="What happened in your company account." />

    @if ($logs->isEmpty())
        <x-ui.empty-state icon="scroll" title="Nothing logged yet" message="Actions on your machines and account are recorded here." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th></tr></x-slot:head>
            @foreach ($logs as $log)
                <tr>
                    <td data-label="When" class="whitespace-nowrap text-sm text-muted">{{ $log->created_at->format('d M, H:i') }}<p class="text-xs text-subtle">{{ $log->created_at->diffForHumans() }}</p></td>
                    <td data-label="Who"><b>{{ $log->user?->name ?? 'System' }}</b></td>
                    <td data-label="Action"><code class="rounded bg-surface-2 px-2 py-1 text-xs text-brand">{{ $log->action }}</code></td>
                    <td data-label="Details" class="max-w-xs text-xs text-muted">@foreach ((array) $log->meta as $k => $v)<span class="mr-2 inline-block"><span class="text-subtle">{{ $k }}:</span> {{ is_scalar($v) ? $v : json_encode($v) }}</span>@endforeach</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</x-app-layout>
