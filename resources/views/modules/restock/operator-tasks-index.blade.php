{{-- M3-2 My tasks · phone-first. Open jobs first with a Navigate shortcut; live: a new task shows up here without a reload (data-live). --}}
<x-app-layout title="My tasks" :crumbs="['My tasks']">
    <x-ui.page-header eyebrow="M3-2" title="My tasks" subtitle="Restock jobs assigned to you." />

    @if ($open->isEmpty() && $done->isEmpty())
        <x-ui.empty-state icon="truck" title="No tasks" message="Tasks your company assigns to you appear here, live." />
    @endif

    @if ($open->isNotEmpty())
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-muted">To do · {{ $open->count() }}</h2>
        <div class="mb-6 space-y-3">
            @foreach ($open as $t)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <a href="{{ route('operator.tasks.show', $t) }}" class="flex items-start justify-between gap-3">
                        <span class="min-w-0"><b class="block text-base leading-tight">{{ $t->machine->name }}</b><span class="text-xs text-subtle">{{ $t->machine->code }} · {{ $t->items_count }} {{ Str::plural('slot', $t->items_count) }} · {{ $t->scheduled_for?->isToday() ? 'Today' : $t->scheduled_for?->format('d M') }}</span></span>
                        <x-ui.badge :status="$t->status" dot />
                    </a>
                    <p class="mt-1 line-clamp-1 text-xs text-muted">{{ $t->machine->address }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <a href="{{ route('operator.tasks.show', $t) }}" class="rounded-xl bg-brand px-3 py-3 text-center text-sm font-black text-brand-ink">Open</a>
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $t->machine->lat ?? '' }},{{ $t->machine->lng ?? '' }}&travelmode=driving" target="_blank" rel="noopener" class="rounded-xl border border-line px-3 py-3 text-center text-sm font-bold hover:border-brand hover:text-brand">Navigate</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($done->isNotEmpty())
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-muted">Recent</h2>
        <div class="space-y-2">
            @foreach ($done as $t)
                <a href="{{ route('operator.tasks.show', $t) }}" class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface/60 px-4 py-3 text-sm">
                    <span class="min-w-0 truncate"><b>{{ $t->machine->name }}</b> <span class="text-xs text-subtle">{{ $t->scheduled_for?->format('d M') }}</span></span>
                    <x-ui.badge :status="$t->status" dot />
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>
