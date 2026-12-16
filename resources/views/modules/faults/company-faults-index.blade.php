{{-- M1-3 Faults (company) · Member 1 · Eeshan. Faults on this company's machines; open one to assign, resolve, close or escalate. --}}
<x-app-layout title="Faults" :crumbs="['Faults']">
    <x-ui.page-header eyebrow="M1-3" title="Faults" subtitle="Problems reported on your machines. Hardware faults are handled by Vendigo.">
        <x-ui.button :href="route('company.faults.qr')" variant="secondary" icon="qr" target="_blank">QR sheet</x-ui.button>
        <x-ui.button :href="route('faults.create')" icon="plus">Report a fault</x-ui.button>
    </x-ui.page-header>

    <x-ui.filter-bar>
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
    </x-ui.filter-bar>

    @if ($faults->isEmpty())
        <x-ui.empty-state icon="alert" title="No faults" message="Nothing reported on your machines." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Fault</th><th>Severity</th><th>Status</th><th>Reported by</th><th>Assigned to</th><th>Reported</th></tr></x-slot:head>
            @foreach ($faults as $x)
                <tr>
                    <td data-label="Machine"><a href="{{ route('faults.show', $x) }}" class="font-bold hover:text-brand">{{ $x->machine->name }}</a><p class="text-xs text-subtle">#{{ $x->id }} · {{ $x->machine->code }}</p></td>
                    <td data-label="Fault" class="max-w-xs"><x-ui.badge :status="$x->type" /><p class="mt-1 text-sm text-muted">{{ \Illuminate\Support\Str::limit($x->description, 90) }}</p></td>
                    <td data-label="Severity"><x-ui.badge :status="$x->severity" dot /></td>
                    <td data-label="Status"><x-ui.badge :status="$x->status" dot /></td>
                    <td data-label="Reported by">{{ $x->reporter?->name ?? $x->reporter_name ?? 'Guest' }}<p class="text-xs text-subtle">via {{ $x->source->label() }}</p></td>
                    <td data-label="Assigned to">
                        @if ($x->assignee){{ $x->assignee->name }}
                        @elseif ($x->status->value === 'reported' && $x->category->value === 'minor')<a href="{{ route('faults.show', $x) }}" class="font-bold text-brand hover:underline">Assign</a>
                        @else — @endif
                    </td>
                    <td data-label="Reported" class="text-sm text-muted">{{ $x->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
