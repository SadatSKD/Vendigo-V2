{{-- M1-3 Faults (operator) · Member 1 · Eeshan. List built by the skeleton; add Resolve and Escalate. --}}
<x-app-layout title="Faults" :crumbs="['Faults']">
    <x-ui.page-header eyebrow="M1-3" title="Faults" subtitle="Problems assigned to you." />

    @if ($faults->isEmpty())
        <x-ui.empty-state icon="alert" title="No faults assigned" message="Faults your company assigns to you appear here." />
    @else
        <div class="space-y-3">
            @foreach ($faults as $f)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-3"><span><b>{{ $f->machine->name }}</b><span class="block text-xs text-subtle">{{ $f->machine->code }} · {{ $f->created_at->diffForHumans() }}</span></span><x-ui.badge :status="$f->status" dot /></div>
                    <p class="mt-2 text-sm text-muted">{{ $f->description }}</p>
                    <div class="mt-3 flex gap-2"><x-ui.badge :status="$f->type" /><x-ui.badge :status="$f->severity" dot /></div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
