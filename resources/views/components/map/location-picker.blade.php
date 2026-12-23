{{--
    Google Maps location picker (M1-1 · Member 1 · Eeshan). JS: resources/js/location-picker.js
        <x-map.location-picker :lat="old('lat', $machine->lat)" :lng="old('lng', $machine->lng)" address-input="address" />
        <x-map.location-picker :lat="$machine->lat" :lng="$machine->lng" readonly />          just shows the pin
    Click the map or drag the pin -> writes the `lat` / `lng` inputs. Address search + "use my location" move the pin
    and fill the field whose id is `address-input` (unless the admin typed their own address).
    Without MAPS_KEY the coordinates can still be typed, so the form always works.
    Carries data-no-live: the live refresh never swaps a page region that holds this map (or a half-filled form).
--}}
@props(['lat' => null, 'lng' => null, 'readonly' => false, 'addressInput' => null, 'height' => '22rem'])
@php
    $hasPoint = is_numeric($lat) && is_numeric($lng);
@endphp
<div data-no-live {{ $attributes->class('space-y-3') }}
     x-data="locationPicker({
        key: @js(config('vendigo.maps_key')),
        iconUrl: @js(asset('images/vending-machine.png')),
        lat: @js($hasPoint ? round((float) $lat, 7) : null),
        lng: @js($hasPoint ? round((float) $lng, 7) : null),
        readonly: @js((bool) $readonly),
        addressInput: @js($addressInput),
     })">

    @unless ($readonly)
        <div class="flex flex-col gap-2 sm:flex-row">
            <div class="min-w-0 flex-1">
                <label for="location-search" class="sr-only">Search an address</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-subtle"><x-ui.icon name="search" :size="4" /></span>
                    <input id="location-search" type="search" x-model="query" x-on:keydown.enter.prevent="search()" :disabled="state !== 'ready'"
                           placeholder="Search an address, e.g. BRAC University, Merul Badda"
                           class="block w-full rounded-xl border border-line bg-surface-2 py-2.5 pl-10 pr-3.5 text-sm text-fg placeholder-subtle transition hover:border-line-strong focus:border-brand focus:ring-1 focus:ring-brand disabled:opacity-50">
                </div>
            </div>
            <div class="flex gap-2">
                <x-ui.button type="button" variant="secondary" icon="search" class="flex-1 sm:flex-none" x-on:click="search()" x-bind:disabled="state !== 'ready' || searching">
                    <span x-text="searching ? 'Searching…' : 'Find'">Find</span>
                </x-ui.button>
                <x-ui.button type="button" variant="ghost" icon="pin" class="flex-1 sm:flex-none" x-on:click="locate()" x-bind:disabled="state !== 'ready' || locating">
                    <span x-text="locating ? 'Locating…' : 'My location'">My location</span>
                </x-ui.button>
            </div>
        </div>
    @endunless

    <div class="relative overflow-hidden rounded-2xl border border-line bg-surface" style="height: {{ $height }}">
        <div x-ref="canvas" class="absolute inset-0" x-show="state === 'ready' || state === 'loading'"></div>

        <div x-show="state === 'loading'" class="absolute inset-0 grid place-items-center bg-surface text-sm text-muted">
            <span class="inline-flex items-center gap-2"><span class="size-2 animate-pulse-dot rounded-full bg-brand"></span> Loading map…</span>
        </div>

        <div x-show="state === 'nokey' || state === 'error'" x-cloak class="absolute inset-0 grid place-items-center p-6 text-center">
            <div>
                <x-ui.icon name="pin" :size="8" class="mx-auto text-subtle" />
                <p class="vnd-heading mt-3 text-lg" x-text="state === 'nokey' ? 'Map key missing' : 'The map could not load'"></p>
                <p class="mt-1 max-w-sm text-sm text-muted">
                    @if ($readonly)
                        Location: {{ $hasPoint ? round((float) $lat, 5).', '.round((float) $lng, 5) : 'not set' }}
                    @else
                        Type the latitude and longitude below, or set <code class="text-brand">MAPS_KEY</code> in <code>.env</code> to pick on the map.
                    @endif
                </p>
            </div>
        </div>

        @unless ($readonly)
            <p x-show="state === 'ready' && !lat" x-cloak class="pointer-events-none absolute inset-x-3 top-3 rounded-xl border border-line bg-canvas/90 px-3 py-2 text-center text-xs font-semibold text-muted backdrop-blur">
                Click the map where the machine stands. You can drag the pin afterwards.
            </p>
        @endunless
    </div>

    <p x-show="message" x-cloak x-text="message" class="text-xs text-muted" role="status"></p>

    @unless ($readonly)
        <div class="grid grid-cols-2 gap-3">
            <x-ui.field label="Latitude" name="lat" required>
                <x-ui.input name="lat" type="text" inputmode="decimal" :value="$hasPoint ? round((float) $lat, 7) : ''" x-model="lat" x-on:change="typed()" placeholder="23.7730000" autocomplete="off" />
            </x-ui.field>
            <x-ui.field label="Longitude" name="lng" required>
                <x-ui.input name="lng" type="text" inputmode="decimal" :value="$hasPoint ? round((float) $lng, 7) : ''" x-model="lng" x-on:change="typed()" placeholder="90.4248000" autocomplete="off" />
            </x-ui.field>
        </div>
    @endunless
</div>
