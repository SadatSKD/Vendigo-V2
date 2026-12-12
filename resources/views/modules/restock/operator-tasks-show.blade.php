{{-- M3-2 Task detail · Member 3 · Sadat. Read-only checklist built by the skeleton; add Start, Collected, Done and the quantity entry. --}}
<x-app-layout :title="$task->machine->name" :crumbs="['My tasks' => route('operator.tasks.index'), $task->machine->code]">
    <x-ui.page-header eyebrow="M3-2" :title="$task->machine->name" :subtitle="$task->machine->address">
        <x-ui.badge :status="$task->status" dot />
    </x-ui.page-header>

    <x-ui.card title="What to load" :subtitle="'Scheduled '.$task->scheduled_for?->format('d M Y')" :flush="true">
        @forelse ($task->items as $i)
            <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-4">
                <span class="min-w-0"><b class="block">{{ $i->slot->slot_code }} · {{ $i->product?->name ?? 'Empty slot' }}</b><span class="text-xs text-subtle">@if ($i->done_at) done {{ $i->done_at->diffForHumans() }} @elseif ($i->collected_at) collected @else to collect @endif</span></span>
                <span class="shrink-0 text-right"><b class="text-lg">{{ $i->restocked_qty ?? $i->suggested_qty }}</b><span class="block text-xs text-muted">{{ $i->restocked_qty !== null ? 'loaded' : 'suggested' }}</span></span>
            </div>
        @empty
            <p class="border-t border-line px-5 py-6 text-sm text-muted">No slots on this task.</p>
        @endforelse
    </x-ui.card>
</x-app-layout>
