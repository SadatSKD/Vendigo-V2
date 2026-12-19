/*
| Machine details page: a map with the machine pin and a route from the visitor's location.
| Uses the Google Routes library (Route.computeRoutes) in the browser: the key must allow the Routes API. If directions are not
| available or location is denied, the page still shows the pin and a "Navigate in Google Maps" link.
*/
import { DARK_STYLE, loadGoogleMaps, loadIconImage, machineIcon, pinColor } from './map';

export function registerDirections(Alpine) {
    Alpine.data('machineRoute', (config) => ({
        state: 'loading', // loading | ready | nokey | error
        mode: config.mode ?? 'WALKING', // the operator page starts on DRIVING
        route: null,
        message: '',
        locating: false,
        full: false,
        map: null,
        origin: null,
        lines: [],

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
                this.state = 'ready';
            } catch (e) {
                console.error(e);
                this.state = 'error';
            }
        },

        toggleFull() {
            this.full = !this.full;
            document.documentElement.classList.toggle("overflow-hidden", this.full);
            this.$nextTick(() => {
                if (!this.map) return;
                const center = this.map.getCenter();
                window.google.maps.event.trigger(this.map, "resize");
                this.map.setCenter(center);
            });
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

        async plan() {
            if (this.state !== "ready" || !this.origin) return;

            try {
                const { Route } = await window.google.maps.importLibrary("routes");
                const { routes } = await Route.computeRoutes({
                    origin: this.origin,
                    destination: { lat: config.machine.lat, lng: config.machine.lng },
                    travelMode: this.mode,
                    fields: ["path", "legs", "localizedValues", "viewport"],
                });

                if (!routes.length) {
                    this.route = null;
                    this.message = "No route found for this travel mode. Try the other one.";
                    return;
                }

                const r = routes[0];
                this.lines.forEach((l) => l.setMap(null));
                this.lines = r.createPolylines({ polylineOptions: { strokeColor: "#b8f400", strokeWeight: 5, strokeOpacity: 0.9 } });
                this.lines.forEach((l) => l.setMap(this.map));
                if (r.viewport) this.map.fitBounds(r.viewport, 40);

                this.message = "";
                this.route = {
                    distance: r.localizedValues?.distance?.text ?? r.localizedValues?.distance ?? "",
                    duration: r.localizedValues?.duration?.text ?? r.localizedValues?.duration ?? "",
                    steps: (r.legs?.[0]?.steps ?? []).map((s) => ({
                        text: s.instructions ?? s.navigationInstruction?.instructions ?? "",
                        distance: s.localizedValues?.distance?.text ?? s.localizedValues?.distance ?? "",
                    })).filter((s) => s.text),
                };
            } catch (e) {
                console.warn("Routes failed. Enable the Routes API for this Maps key (see docs/project_setup.md).", e);
                this.route = null;
                this.message = "Directions are not available right now. Use \"Navigate in Google Maps\" instead.";
            }
        },
    }));
}
