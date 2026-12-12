{{-- M4-2 History (operator) · Member 4 · Sadman. List built by the skeleton; add the per-visit detail. --}}
<x-app-layout title="History" :crumbs="['History']">
    <x-ui.page-header eyebrow="M4-2" title="History" subtitle="Machines you have refilled." />

    @if ($visits->isEmpty())
        <x-ui.empty-state icon="history" title="No visits yet" message="Visits you complete are listed here." />
    @else
        <div class="space-y-3">
            @foreach ($visits as $v)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4">
                    <span class="min-w-0"><b class="block truncate">{{ $v->machine->name }}</b><span class="text-xs text-subtle">{{ $v->machine->code }} · {{ $v->performed_at->format('d M Y, H:i') }}</span></span>
                    <span class="shrink-0 text-right"><b class="text-lg">{{ $v->units_added }}</b><span class="block text-xs text-muted">units · {{ $v->items_count }} slots</span></span>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $visits->links() }}</div>
    @endif
</x-app-layout>
