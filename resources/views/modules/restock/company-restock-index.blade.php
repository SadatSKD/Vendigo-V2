{{-- M3-2 Restock · Member 3 · Sadat. Lists built by the skeleton; add "create task", assignment and the operator flow. --}}
<x-app-layout title="Restock" :crumbs="['Restock']">
    <x-ui.page-header eyebrow="M3-2" title="Restock" subtitle="Low-stock notices and the tasks your Relay Agents work through." />

    <h2 class="vnd-heading mb-3 text-xl">Open notices <span class="text-muted">({{ $notices->count() }})</span></h2>
    @if ($notices->isEmpty())
        <x-ui.empty-state icon="truck" title="No open notices" message="A notice is raised when a machine runs low." class="mb-8" />
    @else
        <x-ui.table class="mb-8">
            <x-slot:head><tr><th>Machine</th><th>Reason</th><th>Status</th><th>Raised</th></tr></x-slot:head>
            @foreach ($notices as $n)
                <tr>
                    <td data-label="Machine"><b>{{ $n->machine->name }}</b><p class="text-xs text-subtle">{{ $n->machine->code }}</p></td>
                    <td data-label="Reason" class="text-sm text-muted">{{ $n->reason }}</td>
                    <td data-label="Status"><x-ui.badge :status="$n->status" dot /></td>
                    <td data-label="Raised" class="text-sm text-muted">{{ $n->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    <h2 class="vnd-heading mb-3 text-xl">Tasks</h2>
    @if ($tasks->isEmpty())
        <x-ui.empty-state icon="truck" title="No tasks yet" message="Tasks created from notices appear here." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Relay Agent</th><th>Source</th><th class="text-right">Slots</th><th>Scheduled</th><th>Status</th></tr></x-slot:head>
            @foreach ($tasks as $t)
                <tr>
                    <td data-label="Machine"><b>{{ $t->machine->name }}</b><p class="text-xs text-subtle">{{ $t->machine->code }}</p></td>
                    <td data-label="Relay Agent">{{ $t->operator?->name ?? 'Unassigned' }}</td>
                    <td data-label="Source"><x-ui.badge :status="$t->source" /></td>
                    <td data-label="Slots" class="text-right">{{ $t->items_count }}</td>
                    <td data-label="Scheduled" class="text-sm text-muted">{{ $t->scheduled_for?->format('d M Y') }}</td>
                    <td data-label="Status"><x-ui.badge :status="$t->status" dot /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
