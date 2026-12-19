{{-- M3-1 Machine details. Public: location, route, products. Admin / owning company also get stock per slot and sales. --}}
<x-public-layout :title="$machine->name">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-brand">← Back</a>

    <x-ui.page-header :eyebrow="$machine->code" :title="$machine->name" :subtitle="$machine->address">
        @if ($machine->operational_status && $machine->lifecycle === \App\Enums\MachineLifecycle::Active)
            <x-ui.badge :status="$machine->operational_status" dot />
        @else
            <x-ui.badge :status="$machine->lifecycle" dot />
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Route to the machine --}}
        <div class="space-y-4 lg:col-span-2"
             x-data="machineRoute({
                key: @js(config('vendigo.maps_key')),
                iconUrl: @js(asset('images/vending-machine.png')),
                machine: @js(['code' => $machine->code, 'name' => $machine->name, 'lat' => (float) $machine->lat, 'lng' => (float) $machine->lng, 'lifecycle' => $machine->lifecycle->value, 'status' => $machine->operational_status?->value]),
             })">
            <x-ui.card title="Getting there" subtitle="Your route to this machine">
                <x-slot:actions>
                    <div class="inline-flex rounded-xl border border-line bg-canvas p-0.5 text-xs font-bold uppercase">
                        <button type="button" @click="setMode('WALKING')" :class="mode === 'WALKING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-lg px-3 py-1.5">Walk</button>
                        <button type="button" @click="setMode('DRIVING')" :class="mode === 'DRIVING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-lg px-3 py-1.5">Drive</button>
                    </div>
                </x-slot:actions>

                <div class="overflow-hidden border border-line bg-canvas"
                     :class="full ? 'fixed inset-0 z-[100] rounded-none' : 'relative h-80 rounded-xl sm:h-96'"
                     @keydown.escape.window="full && toggleFull()">
                    <button type="button" @click="toggleFull()" x-show="state === 'ready'" x-cloak
                            class="absolute right-3 top-3 z-10 inline-flex items-center gap-2 rounded-xl border border-line bg-canvas/90 px-3 py-2 text-xs font-bold uppercase tracking-wide text-fg backdrop-blur transition hover:border-brand hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                            :aria-label="full ? 'Exit full window' : 'Show map full window'">
                        <svg x-show="!full" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                        <svg x-show="full" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>
                        <span x-text="full ? 'Exit' : 'Full window'"></span>
                    </button>
                    <div x-ref="canvas" class="absolute inset-0"></div>

                    {{-- Controls inside the full-window map, so a route can be planned without leaving it --}}
                    <div x-show="full" x-cloak class="absolute bottom-4 left-4 z-10 flex max-w-[calc(100%-2rem)] flex-wrap items-center gap-3 rounded-2xl border border-line bg-canvas/90 p-3 backdrop-blur">
                        <div class="inline-flex rounded-xl border border-line bg-surface p-0.5 text-xs font-bold uppercase">
                            <button type="button" @click="setMode('WALKING')" :class="mode === 'WALKING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-lg px-3 py-1.5">Walk</button>
                            <button type="button" @click="setMode('DRIVING')" :class="mode === 'DRIVING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-lg px-3 py-1.5">Drive</button>
                        </div>
                        <template x-if="route"><p class="text-sm font-bold"><span x-text="route.duration"></span> <span class="text-muted">·</span> <span x-text="route.distance"></span></p></template>
                        <button type="button" x-show="!route" @click="locate()" class="rounded-xl bg-brand px-3 py-2 text-xs font-extrabold uppercase text-brand-ink" x-text="locating ? 'Finding you…' : 'Show route from my location'"></button>
                        <p x-show="message" class="w-full text-xs text-warn" x-text="message"></p>
                    </div>
                    <p x-show="state === 'loading'" class="absolute inset-0 grid place-items-center text-sm text-muted">Loading map…</p>
                    <p x-show="state === 'nokey' || state === 'error'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center text-sm text-muted">The map could not load. You can still open the machine in Google Maps below.</p>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <div x-show="route" x-cloak class="flex items-center gap-4">
                        <div><p class="vnd-heading text-2xl" x-text="route?.duration"></p><p class="text-[11px] uppercase tracking-wider text-muted">Travel time</p></div>
                        <div><p class="vnd-heading text-2xl" x-text="route?.distance"></p><p class="text-[11px] uppercase tracking-wider text-muted">Distance</p></div>
                    </div>
                    <div class="ml-auto flex flex-wrap gap-2">
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="locate()" x-show="!route" x-text="locating ? 'Finding you…' : 'Show route from my location'">Show route from my location</x-ui.button>
                        <x-ui.button size="sm" iconRight="chevron-right" target="_blank" rel="noopener"
                            href="https://www.google.com/maps/dir/?api=1&destination={{ $machine->lat }},{{ $machine->lng }}&travelmode=walking"
                            x-bind:href="'https://www.google.com/maps/dir/?api=1&destination={{ $machine->lat }},{{ $machine->lng }}&travelmode=' + mode.toLowerCase()">Navigate in Google Maps</x-ui.button>
                    </div>
                </div>

                <p x-show="message" x-cloak class="mt-3 text-sm text-warn" x-text="message"></p>

                <ol x-show="route && route.steps.length" x-cloak class="mt-4 max-h-56 space-y-1.5 overflow-auto border-t border-line pt-4 text-sm text-muted">
                    <template x-for="(step, i) in route?.steps" :key="i">
                        <li class="flex gap-3"><span class="w-5 shrink-0 text-right font-bold text-brand" x-text="i + 1"></span><span x-text="step.text"></span><span class="ml-auto shrink-0 text-subtle" x-text="step.distance"></span></li>
                    </template>
                </ol>
            </x-ui.card>
        </div>

        {{-- Details --}}
        <div class="space-y-6">
            <x-ui.card title="Machine">
                <dl class="space-y-3 text-sm">
                    <div><dt class="vnd-eyebrow text-muted">Location</dt><dd class="mt-0.5">{{ $machine->address }}</dd></div>
                    <div><dt class="vnd-eyebrow text-muted">Operated by</dt><dd class="mt-0.5 font-semibold">{{ $operator ?? 'Not yet operated, owned by Vendigo' }}</dd></div>
                    @if ($machine->model)<div><dt class="vnd-eyebrow text-muted">Model</dt><dd class="mt-0.5">{{ $machine->model }}</dd></div>@endif
                    @if ($machine->last_reported_at)<div><dt class="vnd-eyebrow text-muted">Last report</dt><dd class="mt-0.5">{{ $machine->last_reported_at->diffForHumans() }}</dd></div>@endif
                </dl>
            </x-ui.card>

            <x-ui.card title="What's inside" subtitle="Prices in taka">
                @forelse ($products as $p)
                    <div class="flex items-center justify-between gap-3 border-b border-line py-2 text-sm last:border-0">
                        <span class="flex min-w-0 items-center gap-3"><x-ui.product-image :src="$p['image'] ?? null" :alt="$p['name']" size="10" /><span class="{{ $p['in_stock'] ? '' : 'text-subtle line-through' }}">{{ $p['name'] }}</span></span>
                        <span class="flex items-center gap-2">
                            @unless ($p['in_stock'])<x-ui.badge color="red" label="Sold out" />@endunless
                            <b>৳{{ number_format($p['price'], 0) }}</b>
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-muted">No products listed yet.</p>
                @endforelse
            </x-ui.card>
        </div>
    </div>

    @if ($private)
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <x-ui.card title="Sales" subtitle="Units sold and revenue" class="lg:col-span-1">
                <div class="grid grid-cols-3 gap-3 text-center">
                    @foreach (['today' => 'Today', 'week' => '7 days', 'month' => '30 days'] as $key => $label)
                        <div class="rounded-xl border border-line bg-canvas p-3">
                            <p class="vnd-heading text-2xl">{{ number_format($private['sales'][$key]['units']) }}</p>
                            <p class="text-[11px] uppercase tracking-wider text-muted">{{ $label }}</p>
                            <p class="mt-1 text-xs text-brand">৳{{ number_format($private['sales'][$key]['revenue']) }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Stock by slot" subtitle="Visible to Vendigo and the company running this machine" class="lg:col-span-2">
                @if (auth()->user()?->isDistributor() && auth()->user()->can('manage', $machine))
                    <p class="mb-3 text-sm"><a href="{{ route('company.slots.index', $machine) }}" class="font-bold text-brand hover:underline">Set up slots →</a> · <a href="{{ route('company.stock.index', $machine) }}" class="font-bold text-brand hover:underline">Stock</a></p>
                @endif
                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    @foreach ($private['slots'] as $slot)
                        <div>
                            <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                                <span><b class="mr-2 text-muted">{{ $slot['slot'] }}</b>{{ $slot['product'] ?? 'Empty slot' }}</span>
                                <span class="font-bold {{ $slot['qty'] === 0 ? 'text-bad' : ($slot['qty'] <= $slot['threshold'] ? 'text-warn' : 'text-ok') }}">{{ $slot['qty'] }}/{{ $slot['capacity'] }}</span>
                            </div>
                            <x-ui.progress :value="$slot['qty']" :max="$slot['capacity']" :low="$slot['threshold']" />
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @endif
</x-public-layout>
