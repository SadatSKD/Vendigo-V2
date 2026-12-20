{{-- M1-3 Faults · Member 1 · Eeshan. Read-only list built by the skeleton; add assign / escalate / resolve. --}}
<x-app-layout title="Faults" :crumbs="['Faults']">
    <x-ui.page-header eyebrow="M1-3" title="Faults" subtitle="Problems reported by users and visitors, across every company." />

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat-tile label="Reported" :value="$counts['reported'] ?? 0" icon="alert" tone="warn" />
        <x-ui.stat-tile label="Escalated" :value="$counts['escalated'] ?? 0" icon="alert" tone="bad" />
        <x-ui.stat-tile label="Assigned" :value="$counts['assigned'] ?? 0" icon="wrench" tone="info" />
        <x-ui.stat-tile label="Resolved / closed" :value="($counts['resolved'] ?? 0) + ($counts['closed'] ?? 0)" icon="activity" tone="ok" />
    </div>

    <x-ui.filter-bar>
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
        <x-ui.select name="severity" :options="$severityOptions" :selected="request('severity')" placeholder="Any severity" />
    </x-ui.filter-bar>

    @if ($faults->isEmpty())
        <x-ui.empty-state icon="alert" title="No faults match" message="Try different filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Fault</th><th>Severity</th><th>Status</th><th>Reported by</th><th>Assigned to</th><th>Reported</th></tr></x-slot:head>
            @foreach ($faults as $x)
                <tr>
                    <td data-label="Machine"><a href="{{ route('finder.show', $x->machine->code) }}" class="font-bold hover:text-brand">{{ $x->machine->name }}</a><p class="text-xs text-subtle">{{ $x->machine->code }} · {{ $x->replenisher?->brand ?: 'Vendigo pool' }}</p></td>
                    <td data-label="Fault" class="max-w-xs"><x-ui.badge :status="$x->type" /><p class="mt-1 text-sm text-muted">{{ $x->description }}</p></td>
                    <td data-label="Severity"><x-ui.badge :status="$x->severity" dot /></td>
                    <td data-label="Status"><x-ui.badge :status="$x->status" dot /></td>
                    <td data-label="Reported by">{{ $x->reporter?->name ?? $x->reporter_name ?? 'Guest' }}<p class="text-xs text-subtle">via {{ $x->source->label() }}</p></td>
                    <td data-label="Assigned to">{{ $x->assignee?->name ?? '—' }}</td>
                    <td data-label="Reported" class="text-sm text-muted">{{ $x->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $faults->links() }}</div>
    @endif
</x-app-layout>
