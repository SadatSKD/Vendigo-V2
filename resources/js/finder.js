/*
| Public machine finder (M3-1): map + searchable list + detail panel with directions.
| Data: GET /api/public/machines (public columns only: no sales, no stock numbers, just "in stock" yes/no).
| Reuses the shared pin icon and map helpers from map.js. Directions use the Routes library like the machine page.
*/
import { DARK_STYLE, loadGoogleMaps, loadIconImage, machineIcon, pinColor, statusLabel } from './map';

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/** "Available to buy from": in service with something in it. */
export const canBuy = (m) => m.lifecycle === 'active' && ['normal', 'needs_restocking', null, undefined].includes(m.status);

function hoverCard(m) {
    const thumb = (p) => (p.image ? `<img src='${esc(p.image)}' alt='' style='width:24px;height:24px;border-radius:6px;object-fit:contain;background:#171b19;vertical-align:middle;margin-right:6px'>` : '');
    const products = (m.products ?? []).slice(0, 4).map((p) => `<li style='display:flex;justify-content:space-between;gap:10px;align-items:center'><span>${thumb(p)}${esc(p.name)}</span><b>৳${Number(p.price).toLocaleString()}${p.in_stock ? '' : " <span style='color:#c33;font-weight:600'>sold out</span>"}</b></li>`).join('');
    const more = (m.products ?? []).length > 4 ? `<li style='color:#777'>+${m.products.length - 4} more</li>` : '';

    return `<div style='font-family:Figtree,system-ui,sans-serif;color:#111;max-width:260px'>
        <p style='margin:0;font-weight:800;font-size:14px'>${esc(m.name)}</p>
        <p style='margin:3px 0 0;font-size:12px;color:#555'>${esc(m.address)}</p>
        <p style='margin:4px 0 0;font-size:12px'><b>${esc(m.brand ?? 'Vendigo')}</b> · ${canBuy(m) ? "<span style='color:#168a4f;font-weight:700'>Open</span>" : `<span style='color:#b3402a;font-weight:700'>${esc(statusLabel(m))}</span>`}</p>
        ${products ? `<ul style='margin:6px 0 0;padding:0;list-style:none;font-size:12px;display:grid;gap:2px'>${products}${more}</ul>` : ''}
    </div>`;
}

export function registerFinder(Alpine) {
    Alpine.data('vendigoFinder', (config) => ({
        state: 'loading', // loading | ready | nokey | error
        machines: [],
        q: '',
        availability: 'all', // all | open | closed
        brand: '',
        selected: null,
        map: null,
        markers: new Map(),
        info: null,
        mode: 'WALKING',
        origin: '',
        route: null,
        routing: false,
        message: '',
        lines: [],

        get brands() {
            return [...new Set(this.machines.map((m) => m.brand).filter(Boolean))].sort();
        },

        get results() {
            const t = this.q.trim().toLowerCase();

            return this.machines.filter((m) => {
                if (this.availability === 'open' && !canBuy(m)) return false;
                if (this.availability === 'closed' && canBuy(m)) return false;
                if (this.brand && m.brand !== this.brand) return false;
                if (!t) return true;
                return [m.name, m.address, m.brand, ...(m.products ?? []).map((p) => p.name)].some((v) => String(v ?? '').toLowerCase().includes(t));
            });
        },

        get current() {
            return this.machines.find((m) => m.code === this.selected) ?? null;
        },

        label: (m) => (canBuy(m) ? 'Open' : statusLabel(m)),
        color: (m) => pinColor(m),

        async init() {
            this.$watch('results', () => this.syncMarkers());
            if (!config.key) {
                this.state = 'nokey';
                await this.load();
                return;
            }
            try {
                await loadIconImage(config.iconUrl);
                const maps = await loadGoogleMaps(config.key);
                this.map = new maps.Map(this.$refs.canvas, { center: { lat: 23.78, lng: 90.4 }, zoom: 12, styles: DARK_STYLE, disableDefaultUI: true, zoomControl: true, gestureHandling: 'greedy', backgroundColor: '#111413' });
                this.info = new maps.InfoWindow({ disableAutoPan: true });
                await this.load();
                this.state = 'ready';
                this.syncMarkers(true);
                this.listen();
                setInterval(() => this.load(), 30000);
            } catch (e) {
                console.error(e);
                this.state = 'error';
            }
        },

        async load() {
            const res = await fetch(config.endpoint, { headers: { Accept: 'application/json' } });
            this.machines = (await res.json()).data;
            if (this.map) this.syncMarkers();
        },

        syncMarkers(fit = false) {
            if (!this.map) return;
            const g = window.google.maps;
            const visible = new Set(this.results.map((m) => m.code));

            for (const m of this.machines) {
                let marker = this.markers.get(m.code);
                const icon = machineIcon(g, pinColor(m));
                if (!marker) {
                    marker = new g.Marker({ position: { lat: m.lat, lng: m.lng }, icon, title: m.name });
                    marker.addListener('mouseover', () => {
                        this.info.setContent(hoverCard(this.machines.find((x) => x.code === m.code)));
                        this.info.open({ map: this.map, anchor: marker });
                    });
                    marker.addListener('mouseout', () => this.info.close());
                    marker.addListener('click', () => this.select(m.code, false));
                    this.markers.set(m.code, marker);
                } else {
                    marker.setIcon(icon);
                }
                marker.setMap(visible.has(m.code) ? this.map : null);
            }

            if (fit && this.results.length) this.fitTo(this.results);
        },

        fitTo(list) {
            const b = new window.google.maps.LatLngBounds();
            list.forEach((m) => b.extend({ lat: m.lat, lng: m.lng }));
            this.map.fitBounds(b, 60);
        },

        applyFilters() {
            this.$nextTick(() => { if (this.map && this.results.length) this.fitTo(this.results); });
        },

        select(code, pan = true) {
            this.selected = code;
            this.clearRoute();
            const m = this.current;
            if (m && this.map && pan) {
                this.map.panTo({ lat: m.lat, lng: m.lng });
                this.map.setZoom(Math.max(this.map.getZoom(), 15));
            }
            this.$nextTick(() => this.$refs.detail?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
        },

        close() {
            this.selected = null;
            this.clearRoute();
        },

        clearRoute() {
            this.lines.forEach((l) => l.setMap(null));
            this.lines = [];
            this.route = null;
            this.message = '';
        },

        useMyLocation() {
            if (!navigator.geolocation) return (this.message = 'Your browser cannot share your location. Type a starting place instead.');
            this.routing = true;
            navigator.geolocation.getCurrentPosition(
                (p) => this.plan({ lat: p.coords.latitude, lng: p.coords.longitude }),
                () => { this.routing = false; this.message = 'We could not get your location. Allow it, or type a starting place.'; },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },

        fromTyped() {
            if (this.origin.trim()) { this.routing = true; this.plan(`${this.origin.trim()}, Dhaka, Bangladesh`); }
        },

        setMode(mode) {
            this.mode = mode;
            if (this.lastOrigin) this.plan(this.lastOrigin);
        },

        async plan(origin) {
            const m = this.current;
            if (!m || !this.map) { this.routing = false; return; }
            this.lastOrigin = origin;
            try {
                const { Route } = await window.google.maps.importLibrary('routes');
                const { routes } = await Route.computeRoutes({ origin, destination: { lat: m.lat, lng: m.lng }, travelMode: this.mode, fields: ['path', 'legs', 'localizedValues', 'viewport'] });
                this.clearRoute();
                if (!routes.length) { this.message = 'No route found for this travel mode. Try the other one.'; return; }
                const r = routes[0];
                this.lines = r.createPolylines({ polylineOptions: { strokeColor: '#b8f400', strokeWeight: 5, strokeOpacity: 0.9 } });
                this.lines.forEach((l) => l.setMap(this.map));
                if (r.viewport) this.map.fitBounds(r.viewport, 50);
                this.route = {
                    distance: r.localizedValues?.distance?.text ?? r.localizedValues?.distance ?? '',
                    duration: r.localizedValues?.duration?.text ?? r.localizedValues?.duration ?? '',
                };
            } catch (e) {
                console.warn('Routes failed. Enable the Routes API for this Maps key.', e);
                this.message = 'Directions are not available right now. Use "Navigate in Google Maps" instead.';
            } finally {
                this.routing = false;
            }
        },

        navigateUrl(m) {
            return `https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}&travelmode=${this.mode === 'DRIVE' ? 'driving' : 'walking'}`;
        },

        listen() {
            // Debounced: a multi-item purchase sends one event per line, one refetch is enough.
            let t;
            window.Echo?.channel('machines').listen('.MachineUpdated', () => {
                clearTimeout(t);
                t = setTimeout(() => this.load(), 300);
            });
        },
    }));
}
