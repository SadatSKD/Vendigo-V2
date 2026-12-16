{{-- M1-3 Faults (operator, phone first) · Member 1 · Eeshan. Faults assigned to me; open one to resolve or escalate. --}}
<x-app-layout title="Faults" :crumbs="['Faults']">
    <x-ui.page-header eyebrow="M1-3" title="Faults" subtitle="Problems assigned to you.">
        <x-ui.button :href="route('faults.create')" variant="secondary" icon="plus">Report a fault</x-ui.button>
    </x-ui.page-header>

    @if ($faults->isEmpty())
        <x-ui.empty-state icon="alert" title="No faults assigned" message="Faults your company assigns to you appear here." />
    @else
        <div class="space-y-3">
            @foreach ($faults as $f)
                <a href="{{ route('faults.show', $f) }}" class="block rounded-2xl border border-line bg-surface p-4 transition hover:border-brand/60">
                    <div class="flex items-start justify-between gap-3"><span><b>{{ $f->machine->name }}</b><span class="block text-xs text-subtle">#{{ $f->id }} · {{ $f->machine->code }} · {{ $f->created_at->diffForHumans() }}</span></span><x-ui.badge :status="$f->status" dot /></div>
                    <p class="mt-2 text-sm text-muted">{{ $f->description }}</p>
                    <div class="mt-3 flex items-center gap-2"><x-ui.badge :status="$f->type" /><x-ui.badge :status="$f->severity" dot />
                        @if ($f->status->value === 'assigned')<span class="ml-auto text-xs font-bold text-brand">Open to resolve →</span>@endif</div>
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>
