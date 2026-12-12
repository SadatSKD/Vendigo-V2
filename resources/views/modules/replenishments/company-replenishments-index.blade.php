{{-- M4-2 Restock history · Member 4 · Sadman. List built by the skeleton; add the per-visit detail page, filters and export. --}}
<x-app-layout title="Restock history" :crumbs="['Restock history']">
    <x-ui.page-header eyebrow="M4-2" title="Restock history" subtitle="Every visit an operator has made to refill a machine." />

    @if ($visits->isEmpty())
        <x-ui.empty-state icon="history" title="No visits yet" message="Completed restock visits are listed here." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>When</th><th>Machine</th><th>Operator</th><th class="text-right">Slots refilled</th><th class="text-right">Units added</th></tr></x-slot:head>
            @foreach ($visits as $v)
                <tr>
                    <td data-label="When" class="text-sm text-muted">{{ $v->performed_at->format('d M Y, H:i') }}<p class="text-xs text-subtle">{{ $v->performed_at->diffForHumans() }}</p></td>
                    <td data-label="Machine"><b>{{ $v->machine->name }}</b><p class="text-xs text-subtle">{{ $v->machine->code }}</p></td>
                    <td data-label="Operator">{{ $v->operator?->name ?? '—' }}</td>
                    <td data-label="Slots refilled" class="text-right">{{ $v->items_count }}</td>
                    <td data-label="Units added" class="text-right font-bold">{{ $v->units_added }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="mt-4">{{ $visits->links() }}</div>
    @endif
</x-app-layout>
