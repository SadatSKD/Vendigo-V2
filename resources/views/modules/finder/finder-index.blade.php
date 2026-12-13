{{-- M3-1 Public machine finder · Member 3 · Sadat. Map + list + search/filters + detail panel with directions. Data: /api/public/machines (public columns only). --}}
<x-public-layout title="Find a machine">
    <x-ui.page-header eyebrow="Vendigo" title="Find a machine" subtitle="Search by place, product or brand. Tap a pin for what it sells and how to get there." />

    <div x-data="vendigoFinder({
            key: @js(config('vendigo.maps_key')),
            endpoint: @js(route('api.public.machines')),
            iconUrl: @js(asset('images/vending-machine.png')),
        })" class="grid gap-4 lg:grid-cols-[22rem_1fr]">

        {{-- Left: filters, detail, list --}}
        <div class="order-2 flex min-h-0 flex-col gap-3 lg:order-1 lg:h-[34rem]">
            <div class="grid gap-2">
                <x-ui.input name="q" type="search" icon="search" placeholder="Place, product or brand" x-model="q" x-on:input.debounce.300ms="applyFilters()" aria-label="Search machines" />
                <div class="grid grid-cols-2 gap-2">
                    <select x-model="availability" x-on:change="applyFilters()" aria-label="Availability" class="rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-fg focus:border-brand focus:outline-none">
                        <option value="all">All machines</option>
                        <option value="open">Available to buy from</option>
                        <option value="closed">Unavailable</option>
                    </select>
                    <select x-model="brand" x-on:change="applyFilters()" aria-label="Brand" class="rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-fg focus:border-brand focus:outline-none">
                        <option value="">Any brand</option>
                        <template x-for="b in brands" :key="b"><option :value="b" x-text="b"></option></template>
                    </select>
                </div>
            </div>

            {{-- Detail panel --}}
            <div x-ref="detail" x-show="current" x-cloak class="rounded-2xl border border-brand/40 bg-surface p-4">
                <template x-if="current">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0"><p class="font-black leading-tight" x-text="current.name"></p><p class="mt-0.5 text-xs text-muted" x-text="current.address"></p></div>
                            <button type="button" x-on:click="close()" class="shrink-0 rounded-lg p-1 text-muted hover:text-fg" aria-label="Close details">✕</button>
                        </div>
                        <p class="mt-2 flex items-center gap-2 text-xs"><span class="size-2 rounded-full" :style="`background:${color(current)}`"></span><b x-text="label(current)"></b><span class="text-subtle" x-text="'· ' + (current.brand ?? 'Vendigo')"></span></p>

                        <ul class="mt-3 space-y-1 text-sm" x-show="current.products.length">
                            <template x-for="p in current.products" :key="p.name">
                                <li class="flex items-center justify-between gap-2"><span class="flex min-w-0 items-center gap-2"><img x-show="p.image" :src="p.image" alt="" loading="lazy" class="size-9 shrink-0 rounded-lg bg-surface-2 object-contain ring-1 ring-line"><span x-text="p.name" class="truncate"></span></span><span><b x-text="'৳' + Number(p.price).toLocaleString()"></b> <span x-show="!p.in_stock" class="text-xs font-semibold text-bad">sold out</span></span></li>
                            </template>
                        </ul>

                        {{-- Directions --}}
                        <div class="mt-4 border-t border-line pt-3">
                            <div class="mb-2 inline-flex rounded-lg border border-line p-0.5 text-xs font-bold">
                                <button type="button" x-on:click="setMode('WALKING')" :class="mode === 'WALKING' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-md px-3 py-1">Walk</button>
                                <button type="button" x-on:click="setMode('DRIVE')" :class="mode === 'DRIVE' ? 'bg-brand text-brand-ink' : 'text-muted'" class="rounded-md px-3 py-1">Drive</button>
                            </div>
                            <button type="button" x-on:click="useMyLocation()" :disabled="routing" class="w-full rounded-xl bg-brand px-4 py-2.5 text-sm font-black text-brand-ink hover:bg-brand-soft disabled:opacity-60" x-text="routing ? 'Finding route…' : 'Get directions from my location'"></button>
                            <form x-on:submit.prevent="fromTyped()" class="mt-2 flex gap-2">
                                <input x-model="origin" placeholder="…or type a starting place" class="min-w-0 flex-1 rounded-xl border border-line bg-canvas px-3 py-2 text-sm text-fg focus:border-brand focus:outline-none" aria-label="Starting place">
                                <button class="rounded-xl border border-line px-3 text-sm font-bold hover:border-brand hover:text-brand">Go</button>
                            </form>
                            <p x-show="route" x-cloak class="mt-2 rounded-lg bg-brand/10 px-3 py-2 text-sm font-bold text-brand"><span x-text="route?.distance"></span> · <span x-text="route?.duration"></span></p>
                            <p x-show="message" x-cloak class="mt-2 text-xs text-warn" x-text="message"></p>
                            <a :href="navigateUrl(current)" target="_blank" rel="noopener" class="mt-2 block text-center text-xs font-bold text-muted underline hover:text-brand">Navigate in Google Maps</a>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <a :href="@js($simulatorUrl).replace(/\/$/, '') + '/?machine=' + encodeURIComponent(current.code)" target="_blank" rel="noopener" class="rounded-xl border border-line px-3 py-2 text-center text-sm font-bold hover:border-brand hover:text-brand">Open demo machine</a>
                            <a :href="@js(route('finder.show', ['code' => '__CODE__'])).replace('__CODE__', encodeURIComponent(current.code))" class="rounded-xl border border-line px-3 py-2 text-center text-sm font-bold hover:border-brand hover:text-brand">Full details</a>
                        </div>
                    </div>
                </template>
            </div>

            {{-- List --}}
            <div class="min-h-0 flex-1 space-y-2 overflow-y-auto pr-1" x-show="!current" role="list">
                <p class="px-1 text-xs text-muted"><span x-text="results.length"></span> machines</p>
                <template x-for="m in results" :key="m.code">
                    <button type="button" x-on:click="select(m.code)" role="listitem" class="block w-full rounded-xl border border-line bg-surface p-3 text-left transition hover:border-brand/60">
                        <div class="flex items-start justify-between gap-2"><span class="flex min-w-0 items-center gap-2"><img x-show="m.logo" :src="m.logo" alt="" loading="lazy" class="size-7 shrink-0 rounded-lg object-cover"><b class="leading-tight" x-text="m.name"></b></span><span class="flex shrink-0 items-center gap-1 text-[11px] font-bold"><span class="size-2 rounded-full" :style="`background:${color(m)}`"></span><span x-text="label(m)"></span></span></div>
                        <p class="mt-1 line-clamp-1 text-xs text-muted" x-text="m.address"></p>
                        <p class="mt-1 line-clamp-1 text-[11px] text-subtle" x-text="(m.brand ?? 'Vendigo') + ' · ' + m.products.map(p => p.name).slice(0, 3).join(', ')"></p>
                    </button>
                </template>
                <x-ui.empty-state x-show="!results.length" icon="search" title="No machine matches" message="Try another word or clear the filters." />
            </div>
        </div>

        {{-- Right: map --}}
        <div class="relative order-1 h-[22rem] overflow-hidden rounded-2xl border border-line bg-surface lg:order-2 lg:h-[34rem]">
            <div x-ref="canvas" class="absolute inset-0" x-show="state === 'ready' || state === 'loading'"></div>
            <div x-show="state === 'loading'" class="absolute inset-0 grid place-items-center text-sm text-muted">Loading map…</div>
            <div x-show="state === 'nokey'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center"><div><x-ui.icon name="pin" :size="8" class="mx-auto text-subtle" /><p class="vnd-heading mt-3 text-lg">Map key missing</p><p class="mt-1 text-sm text-muted">Set <code class="text-brand">MAPS_KEY</code> in <code>.env</code>. The list still works.</p></div></div>
            <div x-show="state === 'error'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center"><div><x-ui.icon name="alert" :size="8" class="mx-auto text-warn" /><p class="vnd-heading mt-3 text-lg">The map could not load</p></div></div>
        </div>
    </div>
</x-public-layout>
