{{-- M3-2 My tasks · Member 3 · Sadat. List built by the skeleton. --}}
<x-app-layout title="My tasks" :crumbs="['My tasks']">
    <x-ui.page-header eyebrow="M3-2" title="My tasks" subtitle="Restock jobs assigned to you." />

    @if ($tasks->isEmpty())
        <x-ui.empty-state icon="truck" title="No tasks" message="Tasks your company assigns to you appear here." />
    @else
        <div class="space-y-3">
            @foreach ($tasks as $t)
                <a href="{{ route('operator.tasks.show', $t) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4 transition hover:border-brand/50">
                    <span class="min-w-0"><b class="block truncate">{{ $t->machine->name }}</b><span class="text-xs text-subtle">{{ $t->machine->code }} · {{ $t->items_count }} slots · {{ $t->scheduled_for?->format('d M Y') }}</span></span>
                    <x-ui.badge :status="$t->status" dot />
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>
