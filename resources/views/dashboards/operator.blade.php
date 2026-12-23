<x-app-layout title="Today" :crumbs="['Today']">
    <x-ui.page-header eyebrow="Operator" :title="'Hello, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :subtitle="auth()->user()->distributor?->company_name" />

    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <x-ui.stat-tile label="Open tasks" :value="$tasks->count()" icon="truck" tone="warn" />
        <x-ui.stat-tile label="My machines" :value="$machines->count()" icon="machine" />
        <x-ui.stat-tile label="Open faults" :value="$faults->count()" icon="wrench" tone="bad" />
    </div>

    <x-ui.card class="mt-6" title="Restock tasks" subtitle="Tap a task to see what to load" :flush="true">
        @forelse ($tasks as $t)
            <a href="{{ route('operator.tasks.show', $t) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-4 hover:bg-surface-2">
                <span class="min-w-0"><b class="block truncate">{{ $t->machine->name }}</b><span class="text-xs text-subtle">{{ $t->machine->code }} · {{ $t->items_count }} slots · {{ $t->scheduled_for?->isToday() ? 'today' : $t->scheduled_for?->format('d M') }}</span></span>
                <x-ui.badge :status="$t->status" dot />
            </a>
        @empty
            <p class="border-t border-line px-5 py-6 text-sm text-muted">No tasks right now. When your company sends a restock notice, it shows up here.</p>
        @endforelse
    </x-ui.card>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="My machines" subtitle="Worst first. Tap a machine to open it" :flush="true">
            @forelse ($machines as $m)
                @php($openTask = $m->restockTasks->first())
                <a href="{{ $openTask ? route('operator.tasks.show', $openTask) : route('operator.stock.show', $m) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm hover:bg-surface-2">
                    <span class="min-w-0">
                        <b class="block truncate">{{ $m->name }}</b>
                        <span class="text-xs text-subtle">{{ $m->code }}@if ($m->stock_capacity) · {{ $m->stock_qty }}/{{ $m->stock_capacity }} units @endif @if ($openTask) · <b class="text-warn">task open</b> @endif</span>
                    </span>
                    <x-ui.badge :status="$m->operational_status" dot />
                </a>
            @empty
                <p class="border-t border-line px-5 py-6 text-sm text-muted">No machines assigned yet.</p>
            @endforelse
        </x-ui.card>
        <x-ui.card title="Faults assigned to me" :flush="true">
            @forelse ($faults as $f)
                <a href="{{ route('faults.show', $f) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm hover:bg-surface-2"><span class="min-w-0"><b class="block truncate">{{ $f->machine->name }}</b><span class="text-xs text-subtle">{{ $f->type->label() }} · {{ $f->created_at->diffForHumans() }}</span></span><x-ui.badge :status="$f->severity" dot /></a>
            @empty
                <p class="border-t border-line px-5 py-6 text-sm text-muted">No open faults.</p>
            @endforelse
        </x-ui.card>
    </div>
</x-app-layout>
