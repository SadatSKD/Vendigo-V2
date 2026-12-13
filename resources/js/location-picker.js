/*
| <x-map.location-picker> (M1-1 · Member 1). Google Maps location picker for the machine form.
| - Click the map or drag the pin: writes the lat / lng inputs (7 decimals, what the database stores).
| - Address search and "use my location" move the pin; the address field is filled from the map
|   (Geocoding) unless the admin typed their own address.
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

            async search() {
                if (!this.query.trim() || !geocoder) return;
                this.searching = true;
                this.message = '';
                try {
                    const { results } = await geocoder.geocode({ address: this.query, region: 'bd' });
                    const hit = results[0];
                    this.place(hit.geometry.location.lat(), hit.geometry.location.lng());
                    map.setCenter(hit.geometry.location);
                    map.setZoom(17);
                    this.fillAddress(hit.formatted_address, true);
                    this.message = 'Found it. Drag the pin to the exact spot if needed.';
                } catch (e) {
                    this.message = this.geoError(e);
                } finally {
                    this.searching = false;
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
                if (code.includes('REQUEST_DENIED')) return 'Address search needs the Geocoding API on your Maps key. You can still click the map.';
                return 'Search is not available right now. Click the map to place the pin.';
            },
        };
    });
}
