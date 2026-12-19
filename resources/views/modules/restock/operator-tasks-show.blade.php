{{-- M3-2 Operator task page · phone-first. 1) tick items collected  2) enter what you loaded  3) complete. Navigate opens Google Maps. --}}
@php
    $open = in_array($task->status->value, ['pending', 'in_progress'], true);
    $allCollected = $task->items->isNotEmpty() && $task->items->every(fn ($i) => $i->collected_at);
    $m = $task->machine;
@endphp
<x-app-layout :title="$m->name" :crumbs="['My tasks' => route('operator.tasks.index'), $m->code]">
    <x-ui.page-header eyebrow="M3-2" :title="$m->name" :subtitle="$m->address">
        <x-ui.badge :status="$task->status" dot />
    </x-ui.page-header>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-bad/40 p-3 text-sm text-bad">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif

    @if ($open)
        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $m->lat }},{{ $m->lng }}&travelmode=driving" target="_blank" rel="noopener"
           class="mb-4 flex items-center justify-center gap-2 rounded-2xl bg-brand px-4 py-4 text-base font-black text-brand-ink shadow-glow">
            <x-ui.icon name="pin" :size="5" /> Navigate to {{ $m->code }}
        </a>

        {{-- Route preview from the Google Directions / Routes API: time, distance and turn-by-turn steps from where the operator stands --}}
        <div class="mb-5" x-data="machineRoute({
                key: @js(config('vendigo.maps_key')),
                mode: 'DRIVING',
                iconUrl: @js(asset('images/vending-machine.png')),
                machine: @js(['code' => $m->code, 'name' => $m->name, 'lat' => (float) $m->lat, 'lng' => (float) $m->lng, 'lifecycle' => $m->lifecycle->value, 'status' => $m->operational_status?->value]),
             })">
            <x-ui.card title="Route to this machine" subtitle="Time, distance and steps from where you are">
                <x-slot:actions>
                    <div class="inline-flex rounded-xl border border-line bg-canvas p-0.5 text-xs font-bold uppercase">
                        <button type="button" @click="setMode('DRIVING')" :class="mode === 'DRIVING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-lg px-3 py-1.5">Drive</button>
                        <button type="button" @click="setMode('WALKING')" :class="mode === 'WALKING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-lg px-3 py-1.5">Walk</button>
                    </div>
                </x-slot:actions>
                <div class="relative h-60 overflow-hidden rounded-xl border border-line bg-canvas">
                    <div x-ref="canvas" class="absolute inset-0"></div>
                    <p x-show="state === 'loading'" class="absolute inset-0 grid place-items-center text-sm text-muted">Loading map…</p>
                    <p x-show="state === 'nokey' || state === 'error'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center text-sm text-muted">The map could not load. Use the Navigate button above.</p>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-4">
                    <button type="button" x-show="!route" @click="locate()" class="rounded-xl bg-surface-2 px-4 py-3 text-sm font-extrabold" x-text="locating ? 'Finding you…' : 'Show route from my location'"></button>
                    <div x-show="route" x-cloak class="flex items-center gap-4">
                        <div><p class="vnd-heading text-2xl" x-text="route?.duration"></p><p class="text-[11px] uppercase tracking-wider text-muted">Travel time</p></div>
                        <div><p class="vnd-heading text-2xl" x-text="route?.distance"></p><p class="text-[11px] uppercase tracking-wider text-muted">Distance</p></div>
                    </div>
                    <p x-show="message" x-cloak class="w-full text-xs text-warn" x-text="message"></p>
                </div>
                <ol x-show="route && route.steps.length" x-cloak class="mt-3 max-h-48 space-y-1 overflow-y-auto text-sm">
                    <template x-for="(s, i) in route?.steps ?? []" :key="i"><li class="flex justify-between gap-3 border-b border-line py-1"><span x-html="s.text"></span><span class="shrink-0 text-muted" x-text="s.distance"></span></li></template>
                </ol>
            </x-ui.card>
        </div>
    @endif

    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-muted">
        {{ $open ? ($allCollected ? 'Step 2 · Enter what you loaded' : 'Step 1 · Collect these items') : 'Items' }}
    </p>

    @if ($open && $allCollected)
        <form method="POST" action="{{ route('operator.tasks.complete', $task) }}" class="space-y-3">@csrf
    @endif

    <div class="space-y-3">
        @foreach ($task->items as $i)
            @php($free = max(0, ($i->slot?->capacity ?? 0) - ($i->slot?->current_qty ?? 0)))
            <div class="rounded-2xl border {{ $i->collected_at && $open ? 'border-brand/50' : 'border-line' }} bg-surface p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="min-w-0"><b class="block leading-tight">{{ $i->slot?->slot_code }} · {{ $i->product?->name ?? 'Empty slot' }}</b>
                        <span class="text-xs text-subtle">Now {{ $i->slot?->current_qty }}/{{ $i->slot?->capacity }} · suggested <b class="text-fg">{{ $i->suggested_qty }}</b></span></span>
                    @if ($open && ! $allCollected)
                        <button form="collect-{{ $i->id }}" class="shrink-0 rounded-xl px-4 py-3 text-sm font-black {{ $i->collected_at ? 'bg-brand text-brand-ink' : 'border border-line text-fg' }}" aria-pressed="{{ $i->collected_at ? 'true' : 'false' }}">
                            {{ $i->collected_at ? '✓ Collected' : 'Collect' }}
                        </button>
                    @elseif (! $open)
                        <span class="shrink-0 text-right"><b class="text-lg">{{ $i->restocked_qty ?? '—' }}</b><span class="block text-xs text-muted">loaded</span></span>
                    @endif
                </div>
                @if ($open && $allCollected)
                    <label class="mt-3 block text-xs font-bold text-muted">Actually loaded (max {{ $free }})
                        <input type="number" inputmode="numeric" name="quantities[{{ $i->id }}]" min="0" max="{{ $free }}" required value="{{ old('quantities.'.$i->id, min($i->suggested_qty, $free)) }}"
                               class="mt-1 block w-full rounded-xl border border-line bg-canvas px-4 py-3 text-lg font-black text-fg focus:border-brand focus:outline-none">
                    </label>
                @endif
            </div>
        @endforeach
    </div>

    @if ($open && $allCollected)
            <button class="mt-4 w-full rounded-2xl bg-brand px-4 py-4 text-base font-black text-brand-ink">Done: update stock</button>
        </form>
    @elseif ($open)
        <p class="mt-4 text-center text-xs text-muted">{{ $task->items->filter->collected_at->count() }} of {{ $task->items->count() }} collected. Tick every item to continue.</p>
    @endif

    {{-- Hidden per-item forms (outside the main form so they never nest). --}}
    @if ($open && ! $allCollected)
        @foreach ($task->items as $i)
            <form id="collect-{{ $i->id }}" method="POST" action="{{ route('operator.tasks.collect', [$task, $i]) }}" class="hidden">@csrf</form>
        @endforeach
    @endif
</x-app-layout>
