/*
| Machine details page: a map with the machine pin and a route from the visitor's location.
| Uses Google's JS DirectionsService in the browser (the key must allow the Directions API). If directions are not
| available or location is denied, the page still shows the pin and a "Navigate in Google Maps" link.
*/
import { DARK_STYLE, loadGoogleMaps, loadIconImage, machineIcon, pinColor } from './map';

const plain = (html) => new DOMParser().parseFromString(html, 'text/html').body.textContent ?? '';

export function registerDirections(Alpine) {
    Alpine.data('machineRoute', (config) => ({
        state: 'loading', // loading | ready | nokey | error
        mode: 'WALKING',
        route: null,
        message: '',
        locating: false,
        map: null,
        origin: null,
        service: null,
        renderer: null,

        async init() {
            if (!config.key) {
                this.state = 'nokey';
                return;
            }
            try {
                const maps = await loadGoogleMaps(config.key);
                await loadIconImage(config.iconUrl);
                const pos = { lat: config.machine.lat, lng: config.machine.lng };

                this.map = new maps.Map(this.$refs.canvas, {
                    center: pos, zoom: 16, styles: DARK_STYLE, disableDefaultUI: true, zoomControl: true, backgroundColor: '#111413',
                });
                new maps.Marker({ map: this.map, position: pos, title: config.machine.name, icon: machineIcon(maps, pinColor(config.machine)) });
                this.service = new maps.DirectionsService();
                this.renderer = new maps.DirectionsRenderer({
                    map: this.map,
                    suppressMarkers: true,
                    polylineOptions: { strokeColor: '#b8f400', strokeWeight: 5, strokeOpacity: 0.9 },
                });
                this.state = 'ready';
            } catch (e) {
                console.error(e);
                this.state = 'error';
            }
        },

        locate() {
            if (!navigator.geolocation) {
                this.message = 'Your browser cannot share your location. Use "Navigate in Google Maps" instead.';
                return;
            }
            this.locating = true;
            this.message = '';
            navigator.geolocation.getCurrentPosition(
                (p) => {
                    this.locating = false;
                    this.origin = { lat: p.coords.latitude, lng: p.coords.longitude };
                    this.plan();
                },
                () => {
                    this.locating = false;
                    this.message = 'We could not get your location. Allow location access, or use "Navigate in Google Maps".';
                },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },

        setMode(mode) {
            this.mode = mode;
            if (this.origin) this.plan();
        },

        plan() {
            if (this.state !== 'ready' || !this.origin) return;
            const g = window.google.maps;

            this.service.route(
                {
                    origin: this.origin,
                    destination: { lat: config.machine.lat, lng: config.machine.lng },
                    travelMode: g.TravelMode[this.mode],
                },
                (result, status) => {
                    if (status !== 'OK') {
                        this.route = null;
                        if (status === "REQUEST_DENIED") console.warn("Directions API is not enabled for this Maps key. Enable it in Google Cloud (APIs & Services > Library > Directions API) and add it to the key restrictions. See project_setup.md.");
                        this.message = status === 'ZERO_RESULTS'
                            ? 'No route found for this travel mode. Try the other one.'
                            : 'Directions are not available right now. Use "Navigate in Google Maps" instead.';
                        return;
                    }
                    this.message = '';
                    this.renderer.setDirections(result);
                    const leg = result.routes[0].legs[0];
                    this.route = {
                        distance: leg.distance.text,
                        duration: leg.duration.text,
                        steps: leg.steps.map((s) => ({ text: plain(s.instructions), distance: s.distance?.text ?? '' })),
                    };
                },
            );
        },
    }));
}
