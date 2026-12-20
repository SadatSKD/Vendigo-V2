<x-app-layout :title="'Restock task #'.$task->id" :crumbs="['Restock tasks']">
    @php($prefix = $area === 'operator' ? 'operator.tasks' : $area.'.restock')
    @php($pending = $task->status->value === 'pending')
    @php($working = $task->status->value === 'in_progress')
    <x-ui.page-header eyebrow="M2-2" :title="$task->machine?->name ?? 'Restock task'" :subtitle="'Task #'.$task->id.' · '.$task->machine?->code">
        <a class="rounded-xl border border-line px-3 py-2" href="{{ route($prefix.'.index') }}">All tasks</a>
        @if($pending && $task->operator_id)<span class="font-bold text-brand">Assigned</span>@else<x-ui.badge :status="$task->status" dot />@endif
    </x-ui.page-header>
    @if(session('status'))<div class="mb-4 rounded-xl border border-line p-3 text-brand">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-xl border border-line p-3 text-bad">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <x-ui.card title="Task information" class="mb-5">
        <p class="text-sm text-muted">Relay Agent: {{ $task->operator?->name ?? 'Unassigned' }} · Scheduled: {{ $task->scheduled_for?->format('d M Y') ?? 'Not scheduled' }} · Source: {{ $task->source->label() }}</p>
        @if($area !== 'operator' && $pending)
            <form method="POST" action="{{ route($prefix.'.assign', $task) }}" class="mt-3 flex flex-wrap items-end gap-3">@csrf
                <label class="text-sm">Relay Agent<select name="operator_id" required class="mt-1 block rounded-xl border border-line bg-surface p-2 text-fg"><option value="">Choose Relay Agent</option>@foreach($operators as $o)<option value="{{ $o->id }}" @selected(old('operator_id', $task->operator_id) == $o->id)>{{ $o->name }}</option>@endforeach</select></label>
                <label class="text-sm">Scheduled date<input type="date" name="scheduled_for" required value="{{ old('scheduled_for', $task->scheduled_for?->format('Y-m-d') ?? today()->toDateString()) }}" class="mt-1 block rounded-xl border border-line bg-surface p-2 text-fg"></label>
                <button class="rounded-xl bg-brand px-4 py-2 font-bold text-brand-ink">{{ $task->operator_id ? 'REASSIGN' : 'ASSIGN TASK' }}</button>
            </form>
        @endif
        @if($pending && $task->operator_id)
            <form method="POST" action="{{ route($prefix.'.start', $task) }}" class="mt-4">@csrf<button class="rounded-xl bg-brand px-4 py-2 font-bold text-brand-ink">START RESTOCKING</button></form>
        @endif
    </x-ui.card>
    @php($editing = $area !== 'operator' && $pending)
    <x-ui.card title="What to load (restock items)" class="mb-5">
        @if($editing || $working)<form method="POST" action="{{ route($prefix.($editing ? '.edit' : '.complete'), $task) }}">@csrf @endif
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($task->items as $i)
                @php($free = max(0, ($i->slot?->capacity ?? 0) - ($i->slot?->current_qty ?? 0)))
                <div class="rounded-xl border border-line p-3">
                    <b>{{ $i->slot?->slot_code }} · {{ $i->product?->name ?? 'Unavailable product' }}</b>
                    <p class="text-sm text-muted">Current stock: {{ $i->slot?->current_qty ?? '—' }}/{{ $i->slot?->capacity ?? '—' }} · Free capacity: {{ $free }}</p>
                    <p class="mb-2 text-sm">Suggested: {{ $i->suggested_qty }} @if($i->restocked_qty !== null) · Actual: {{ $i->restocked_qty }} @endif</p>
                    @if($editing || $working)
                        <label class="text-sm">{{ $editing ? 'Suggested quantity' : 'Actual quantity added' }}
                            <input class="mt-1 block w-full rounded-xl border border-line bg-surface p-2 text-fg" type="number" name="quantities[{{ $i->id }}]" min="{{ $editing ? 1 : 0 }}" max="{{ $free }}" required value="{{ old('quantities.'.$i->id, min($i->suggested_qty, $free)) }}">
                        </label>
                    @endif
                </div>
            @endforeach
        </div>
        @if($editing || $working)<button class="mt-4 rounded-xl bg-brand px-4 py-2 font-bold text-brand-ink">{{ $editing ? 'SAVE QUANTITIES' : 'COMPLETE TASK & UPDATE STOCK' }}</button></form>@endif
        @if($task->items->isEmpty())<p class="text-muted">No items on this task.</p>@endif
    </x-ui.card>
    @if($area !== 'operator' && ($pending || $working))
        <form method="POST" action="{{ route($prefix.'.cancel', $task) }}" onsubmit="return confirm('Cancel this restock task?')">@csrf<button class="rounded-xl border border-line px-4 py-2 font-bold text-bad">CANCEL TASK</button></form>
    @endif
</x-app-layout>
