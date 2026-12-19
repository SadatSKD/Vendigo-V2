{{-- M1-3 Faults (admin) · Member 1 · Eeshan. Every fault; escalated (hardware) faults first = Vendigo's queue. Rows open the fault page. --}}
<x-app-layout title="Faults" :crumbs="['Faults']">
    <x-ui.page-header eyebrow="M1-3" title="Faults" subtitle="Escalated and hardware faults are Vendigo's queue; minor ones are handled by the companies.">
        <x-ui.button :href="route('admin.faults.qr')" variant="secondary" icon="qr" target="_blank">QR sheet</x-ui.button>
        <x-ui.button :href="route('faults.create')" icon="plus">Report a fault</x-ui.button>
    </x-ui.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <a href="{{ route('admin.faults.index', ['status' => 'escalated']) }}"><x-ui.stat-tile label="Vendigo queue" :value="$counts['escalated'] ?? 0" icon="shield" tone="bad" hint="Escalated / hardware" /></a>
        <x-ui.stat-tile label="Reported" :value="$counts['reported'] ?? 0" icon="alert" tone="warn" />
        <x-ui.stat-tile label="Assigned" :value="$counts['assigned'] ?? 0" icon="wrench" tone="info" />
        <x-ui.stat-tile label="Resolved / closed" :value="($counts['resolved'] ?? 0) + ($counts['closed'] ?? 0)" icon="activity" tone="ok" />
    </div>

    <x-ui.filter-bar>
        <x-ui.select name="status" :options="$statusOptions" :selected="request('status')" placeholder="Any status" />
        <x-ui.select name="severity" :options="$severityOptions" :selected="request('severity')" placeholder="Any severity" />
        <x-ui.select name="category" :options="['minor' => 'Minor', 'hardware' => 'Hardware']" :selected="request('category')" placeholder="Any kind" />
    </x-ui.filter-bar>

    @if ($faults->isEmpty())
        <x-ui.empty-state icon="alert" title="No faults match" message="Try different filters." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Machine</th><th>Fault</th><th>Severity</th><th>Status</th><th>Reported by</th><th>Assigned to</th><th>Reported</th></tr></x-slot:head>
            @foreach ($faults as $x)
                <tr>
                    <td data-label="Machine"><a href="{{ route('faults.show', $x) }}" class="font-bold hover:text-brand">{{ $x->machine->name }}</a><p class="text-xs text-subtle">#{{ $x->id }} · {{ $x->machine->code }} · {{ $x->distributor?->brand ?: 'Vendigo pool' }}</p></td>
                    <td data-label="Fault" class="max-w-xs"><div class="flex flex-wrap gap-1"><x-ui.badge :status="$x->type" />@if ($x->category->value === 'hardware')<x-ui.badge :status="$x->category" />@endif</div><p class="mt-1 text-sm text-muted">{{ \Illuminate\Support\Str::limit($x->description, 90) }}</p></td>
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
