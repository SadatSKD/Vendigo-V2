{{-- M1-3 My fault reports · Member 1 · Eeshan. The faults this user reported, with their progress. --}}
<x-app-layout title="My fault reports" :crumbs="['My fault reports']">
    <x-ui.page-header eyebrow="M1-3" title="My fault reports" subtitle="Problems you reported and how far they have got.">
        <x-ui.button :href="route('faults.create')" icon="plus">Report a fault</x-ui.button>
    </x-ui.page-header>

    @if ($faults->isEmpty())
        <x-ui.empty-state icon="alert" title="No reports yet" message="Spotted a broken machine? Report it here or scan the QR code on the machine." />
    @else
        <div class="space-y-3">
            @foreach ($faults as $f)
                <a href="{{ route('faults.show', $f) }}" class="block rounded-2xl border border-line bg-surface p-4 transition hover:border-brand/60">
                    <div class="flex items-start justify-between gap-3"><span><b>{{ $f->machine->name }}</b><span class="block text-xs text-subtle">#{{ $f->id }} · {{ $f->machine->code }} · {{ $f->created_at->diffForHumans() }}</span></span><x-ui.badge :status="$f->status" dot /></div>
                    <p class="mt-2 text-sm text-muted">{{ \Illuminate\Support\Str::limit($f->description, 140) }}</p>
                    @if ($f->resolution_notes)<p class="mt-2 text-sm"><b class="text-ok">Fixed:</b> {{ \Illuminate\Support\Str::limit($f->resolution_notes, 140) }}</p>@endif
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $faults->links() }}</div>
    @endif
</x-app-layout>
