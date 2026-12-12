{{--
    Live map of every Vendigo machine.
        <x-map.preview height="28rem" />                 public view
        <x-map.preview :show-status="true" />            owners / admin: also show the status text in the hover card
    Pins: the vending-machine icon with a status badge: green normal, amber needs restocking, red out of stock, grey offline/suspended, blue available.
    Data: GET /api/public/machines. Live: Echo `machines` channel. Click: opens the simulator.
--}}
@props(['height' => '26rem', 'showStatus' => false, 'legend' => true])
<div {{ $attributes->class('overflow-hidden border border-line bg-surface') }}
     :class="full ? 'fixed inset-0 z-[100] rounded-none' : 'relative rounded-2xl'"
     :style="full ? { height: '100dvh' } : { height: '{{ $height }}' }"
     @keydown.escape.window="full && toggleFull()"
     x-data="vendigoMap({
        key: @js(config('vendigo.maps_key')),
        endpoint: @js(route('api.public.machines')),
        simulatorUrl: @js(rtrim(config('vendigo.simulator.url'), '/')),
        iconUrl: @js(asset('images/vending-machine.png')),
        summaryUrl: @js(auth()->check() ? route('map.machine', ['code' => '__CODE__']) : null),
        showStatus: @js((bool) $showStatus),
     })">
    <button type="button" @click="toggleFull()" x-show="state === 'ready'" x-cloak
            class="absolute right-3 top-3 z-10 inline-flex items-center gap-2 rounded-xl border border-line bg-canvas/90 px-3 py-2 text-xs font-bold uppercase tracking-wide text-fg backdrop-blur transition hover:border-brand hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand"
            :aria-label="full ? 'Exit full window' : 'Show map full window'">
        <svg x-show="!full" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
        <svg x-show="full" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>
        <span x-text="full ? 'Exit' : 'Full window'"></span>
    </button>

    <div x-ref="canvas" class="absolute inset-0" x-show="state === 'ready' || state === 'loading'"></div>

    <div x-show="state === 'loading'" class="absolute inset-0 grid place-items-center bg-surface text-sm text-muted">
        <span class="inline-flex items-center gap-2"><span class="size-2 animate-pulse-dot rounded-full bg-brand"></span> Loading map…</span>
    </div>

    <div x-show="state === 'nokey'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center">
        <div>
            <x-ui.icon name="pin" :size="8" class="mx-auto text-subtle" />
            <p class="vnd-heading mt-3 text-lg">Map key missing</p>
            <p class="mt-1 max-w-sm text-sm text-muted">Set <code class="text-brand">MAPS_KEY</code> in your <code>.env</code> and reload. See project_setup.md.</p>
        </div>
    </div>

    <div x-show="state === 'error'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center">
        <div>
            <x-ui.icon name="alert" :size="8" class="mx-auto text-warn" />
            <p class="vnd-heading mt-3 text-lg">The map could not load</p>
            <p class="mt-1 max-w-sm text-sm text-muted">Check your internet connection and that the key allows <code>localhost:8000</code>.</p>
        </div>
    </div>

    @if ($legend)
        <div x-show="state === 'ready'" x-cloak class="pointer-events-none absolute bottom-3 left-3 flex flex-wrap gap-x-3 gap-y-1 rounded-xl border border-line bg-canvas/90 px-3 py-2 text-[11px] font-semibold text-muted backdrop-blur">
            @foreach (['#3ddc97' => 'Normal', '#ffb347' => 'Low stock', '#ff6b6b' => 'Empty', '#8a948f' => 'Offline', '#56b4ff' => 'Available'] as $color => $label)
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full" style="background: {{ $color }}"></span>{{ $label }}</span>
            @endforeach
            <span class="text-subtle" x-text="count + ' machines'"></span>
        </div>
    @endif
</div>
