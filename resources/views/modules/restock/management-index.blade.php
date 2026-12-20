<x-app-layout title="Restock tasks" :crumbs="['Restock tasks']">
    <x-ui.page-header eyebrow="M2-2" title="Restock tasks" subtitle="Plan, assign and track replenishment work." />
    @if(session('status'))<div class="mb-4 rounded-xl border border-line p-3 text-brand">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-xl border border-line p-3 text-bad">{{ $errors->first() }}</div>@endif
    @if($area !== 'operator')
        <div class="mb-6 grid gap-4 lg:grid-cols-2">
            <x-ui.card title="Automatic task generation">
                <p class="mb-3 text-sm text-muted">Scan active machines for stock at or below threshold. Existing active items are skipped.</p>
                <form method="POST" action="{{ route($area.'.restock.generate') }}">@csrf
                    <button class="rounded-xl bg-brand px-4 py-2 font-bold text-brand-ink">GENERATE LOW-STOCK TASKS</button>
                </form>
            </x-ui.card>
            <x-ui.card title="Manual task generation">
                <form method="POST" action="{{ route($area.'.restock.store') }}" class="space-y-3">@csrf
                    <label class="block text-sm">Machine<select name="machine_code" required class="mt-1 w-full rounded-xl border border-line bg-surface p-2 text-fg">
                        <option value="">Choose machine</option>
                        @foreach($machines as $m)<option value="{{ $m->code }}">{{ $m->code }} · {{ $m->name }}</option>@endforeach
                    </select></label>
                    <button class="rounded-xl bg-brand px-4 py-2 font-bold text-brand-ink">CREATE TASK</button>
                </form>
            </x-ui.card>
        </div>
        <x-ui.card title="Open notices" class="mb-6">
            @forelse($notices as $n)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-sm">
                    <span>{{ $n->machine?->code }} · {{ $n->machine?->name }} — {{ $n->reason }}</span><x-ui.badge :status="$n->status" />
                </div>
            @empty <p class="text-muted">No open notices.</p> @endforelse
        </x-ui.card>
    @endif
    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <label class="text-xs text-muted">Machine<input name="q" value="{{ request('q') }}" placeholder="Code or name" class="mt-1 block rounded-xl border border-line bg-surface p-2 text-fg"></label>
        @if($area !== 'operator')<label class="text-xs text-muted">Relay Agent<input name="operator" value="{{ request('operator') }}" placeholder="Relay Agent name" class="mt-1 block rounded-xl border border-line bg-surface p-2 text-fg"></label>@endif
        <label class="text-xs text-muted">Status<select name="status" class="mt-1 block rounded-xl border border-line bg-surface p-2 text-fg"><option value="">All statuses</option>@foreach(['pending','assigned','in_progress','completed','cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach</select></label>
        <button class="rounded-xl bg-brand px-4 py-2 font-bold text-brand-ink">FILTER</button>
        <a class="rounded-xl border border-line px-3 py-2" href="{{ route($area === 'operator' ? 'operator.tasks.index' : $area.'.restock.index') }}">Clear</a>
    </form>
    @forelse($tasks as $t)
        <a class="mb-2 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4 hover:border-brand" href="{{ route($area === 'operator' ? 'operator.tasks.show' : $area.'.restock.show', $t) }}">
            <div><b>{{ $t->machine?->name ?? 'Unavailable machine' }}</b><p class="text-xs text-muted">#{{ $t->id }} · {{ $t->machine?->code }} · {{ $t->items_count }} slots · {{ $t->source->label() }}</p><p class="text-sm">{{ $t->operator?->name ?? 'Unassigned' }} · {{ $t->scheduled_for?->format('d M Y') ?? 'Unscheduled' }}</p></div>
            @if($t->status->value === 'pending' && $t->operator_id)<span class="text-brand font-bold">Assigned</span>@else<x-ui.badge :status="$t->status" dot />@endif
        </a>
    @empty <x-ui.empty-state icon="truck" title="No tasks" message="No restock tasks match your filters." /> @endforelse
    {{ $tasks->links() }}
</x-app-layout>
