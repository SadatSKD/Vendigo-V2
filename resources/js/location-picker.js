/*
| <x-map.location-picker> (M1-1 · Member 1). Google Maps location picker for the machine form.
| - Click the map or drag the pin: writes the lat / lng inputs (7 decimals, what the database stores).
| - Address search (Place class first, so it works with Google's free demo key; classic Geocoder as
|   fallback) and "use my location" move the pin. Clicking the map fills the address only when the key
|   has the Geocoding API (not included in the demo key); otherwise the admin types it.
| - readonly mode just shows the pin (machine page).
| Works without a key: the lat / lng inputs stay editable and the form still saves.
*/
import { DARK_STYLE, loadGoogleMaps, loadIconImage, machineIcon } from './map';

const DHAKA = { lat: 23.7806, lng: 90.4074 };
const PIN = '#b8f400';
const fixed = (n) => Math.round(Number(n) * 1e7) / 1e7;

export function registerLocationPicker(Alpine) {
    Alpine.data('locationPicker', (config) => {
        // Google objects live outside Alpine's reactive state (proxies break them).
        let map = null;
        let marker = null;
        let geocoder = null;

        return {
            state: 'loading', // loading | ready | nokey | error
            lat: config.lat ?? '',
            lng: config.lng ?? '',
            query: '',
            searching: false,
            message: '',
            locating: false,
            typedAddress: false,

            async init() {
                const address = this.addressField();
                // An address that is already there (edit page) or typed by the admin is never overwritten by the map.
                this.typedAddress = !!address?.value;
                address?.addEventListener('input', () => (this.typedAddress = address.value.trim() !== ''));

                if (!config.key) {
                    this.state = 'nokey';
                    return;
                }
                try {
                    await loadIconImage(config.iconUrl);
                    const maps = await loadGoogleMaps(config.key);
                    const has = this.hasPoint();
                    const start = has ? { lat: Number(this.lat), lng: Number(this.lng) } : DHAKA;

                    map = new maps.Map(this.$refs.canvas, {
                        center: start,
                        zoom: has ? 16 : 12,
                        styles: DARK_STYLE,
                        disableDefaultUI: true,
                        zoomControl: true,
                        clickableIcons: false,
                        gestureHandling: config.readonly ? 'cooperative' : 'greedy',
                        backgroundColor: '#111413',
                    });
                    marker = new maps.Marker({
                        map: has ? map : null,
                        position: start,
                        icon: machineIcon(maps, PIN),
                        draggable: !config.readonly,
                        title: config.readonly ? '' : 'Drag to the exact spot',
                    });
                    geocoder = new maps.Geocoder();

                    if (!config.readonly) {
                        map.addListener('click', (e) => this.place(e.latLng.lat(), e.latLng.lng(), true));
                        marker.addListener('dragend', (e) => this.place(e.latLng.lat(), e.latLng.lng(), true));
                    }
                    this.state = 'ready';
                } catch (e) {
                    console.error(e);
                    this.state = 'error';
                }
            },

            hasPoint() {
                return this.lat !== '' && this.lng !== '' && !isNaN(Number(this.lat)) && !isNaN(Number(this.lng));
            },

            addressField() {
                return config.addressInput ? document.getElementById(config.addressInput) : null;
            },

            /** Move the pin and write the inputs. lookup = fill the address from the new point. */
            place(lat, lng, lookup = false) {
                this.lat = fixed(lat);
                this.lng = fixed(lng);
                this.message = '';
                if (marker) {
                    const pos = { lat: this.lat, lng: this.lng };
                    marker.setPosition(pos);
                    marker.setMap(map);
                }
                if (lookup) this.reverse();
            },

            /** Typed coordinates: move the pin to them. */
            typed() {
                if (!this.hasPoint() || !map) return;
                const pos = { lat: Number(this.lat), lng: Number(this.lng) };
                marker.setPosition(pos);
                marker.setMap(map);
                map.panTo(pos);
            },

            /**
             * Address search. Tries the Place class first (Places API (New): included in Google's free
             * "demo key"), then the classic Geocoder (needs the Geocoding API on a billed key).
             */
            async search() {
                if (!this.query.trim() || !map) return;
                this.searching = true;
                this.message = '';
                try {
                    const hit = await this.findPlace(this.query.trim());
                    if (!hit) {
                        this.message = 'No place found. Try a fuller address, or click the map.';
                        return;
                    }
                    this.place(hit.lat, hit.lng);
                    map.setCenter({ lat: hit.lat, lng: hit.lng });
                    map.setZoom(17);
                    if (hit.address) this.fillAddress(hit.address, true);
                    this.message = 'Found it. Drag the pin to the exact spot if needed.';
                } catch (e) {
                    console.warn('Address search failed', e);
                    this.message = this.geoError(e);
                } finally {
                    this.searching = false;
                }
            },

            /** @returns {Promise<{lat:number,lng:number,address:string}|null>} null = nothing found */
            async findPlace(text) {
                let placesError = null;
                try {
                    const { Place } = await google.maps.importLibrary('places');
                    const { places } = await Place.searchByText({
                        textQuery: text,
                        fields: ['displayName', 'formattedAddress', 'location'],
                        locationBias: map.getCenter(),
                        region: 'bd',
                        maxResultCount: 1,
                    });
                    const p = places?.[0];
                    if (!p?.location) return null;
                    return { lat: p.location.lat(), lng: p.location.lng(), address: p.formattedAddress || p.displayName || '' };
                } catch (e) {
                    placesError = e; // Places not allowed on this key: try the classic Geocoder below
                }
                try {
                    const { results } = await geocoder.geocode({ address: text, region: 'bd' });
                    const r = results?.[0];
                    if (!r) return null;
                    return { lat: r.geometry.location.lat(), lng: r.geometry.location.lng(), address: r.formatted_address };
                } catch (e) {
                    if (String(e?.code ?? e?.message ?? '').includes('ZERO_RESULTS')) return null;
                    throw placesError ?? e;
                }
            },

            async reverse() {
                if (!geocoder || this.typedAddress) return;
                try {
                    const { results } = await geocoder.geocode({ location: { lat: this.lat, lng: this.lng } });
                    if (results[0]) this.fillAddress(results[0].formatted_address, false);
                } catch {
                    // No Geocoding API on the key: the pin is still saved, the admin types the address.
                }
            },

            fillAddress(text, force) {
                const field = this.addressField();
                if (!field || (this.typedAddress && !force)) return;
                field.value = text;
                if (force) this.typedAddress = false;
                field.dispatchEvent(new Event('change'));
            },

            locate() {
                if (!navigator.geolocation) {
                    this.message = 'This browser cannot share its location.';
                    return;
                }
                this.locating = true;
                navigator.geolocation.getCurrentPosition(
                    (p) => {
                        this.locating = false;
                        this.place(p.coords.latitude, p.coords.longitude, true);
                        map?.setCenter({ lat: this.lat, lng: this.lng });
                        map?.setZoom(17);
                    },
                    () => {
                        this.locating = false;
                        this.message = 'Location permission was denied. Click the map instead.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },

            geoError(e) {
                const code = String(e?.code ?? e?.message ?? '');
                if (code.includes('ZERO_RESULTS')) return 'No place found. Try a fuller address, or click the map.';
                if (code.includes('REQUEST_DENIED') || code.includes('PERMISSION') || code.includes('not authorized') || code.includes('ApiNotActivated'))
                    return 'Address search is not enabled for this Maps key (it needs Places API (New) or the Geocoding API). You can still click the map.';
                return 'Search is not available right now. Click the map to place the pin.';
            },
        };
    });
}
