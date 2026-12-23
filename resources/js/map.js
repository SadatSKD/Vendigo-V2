/*
| Shared map. <x-map.preview> renders the container and this file does the work.
| - Google Maps JS loaded once, on demand, with MAPS_KEY.
| - Pins are the vending-machine icon with a status-coloured badge; hover shows an info card; click opens the simulator.
| - Live: Echo `machines` channel recolours pins; a 30 s poll is the safety net.
*/

const COLORS = {
    normal: '#3ddc97',
    needs_restocking: '#ffb347',
    out_of_stock: '#ff6b6b',
    offline: '#8a948f',
    suspended: '#8a948f',
    available: '#56b4ff',
    reserved: '#9090ff',
    retired: '#5f6863',
};

const LABELS = {
    normal: 'Normal',
    needs_restocking: 'Needs restocking',
    out_of_stock: 'Out of stock',
    offline: 'Offline',
    suspended: 'Suspended',
    available: 'Available to apply',
    reserved: 'Reserved',
};

export const DARK_STYLE = [
    { elementType: 'geometry', stylers: [{ color: '#111413' }] },
    { elementType: 'labels.text.fill', stylers: [{ color: '#8a948f' }] },
    { elementType: 'labels.text.stroke', stylers: [{ color: '#0a0b0a' }] },
    { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#242a27' }] },
    { featureType: 'road.highway', elementType: 'geometry', stylers: [{ color: '#2e3733' }] },
    { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#0f3d39' }] },
    { featureType: 'poi', stylers: [{ visibility: 'off' }] },
    { featureType: 'transit', stylers: [{ visibility: 'off' }] },
];

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/** A machine's pin colour: lifecycle first, then operational status for active machines. */
export function pinColor(m) {
    if (m.lifecycle === 'active') return COLORS[m.status ?? 'normal'] ?? COLORS.normal;
    return COLORS[m.lifecycle] ?? COLORS.offline;
}

export function statusLabel(m) {
    return m.lifecycle === 'active' ? LABELS[m.status ?? 'normal'] : LABELS[m.lifecycle] ?? m.lifecycle;
}

let mapsPromise;
export function loadGoogleMaps(key) {
    if (window.google?.maps) return Promise.resolve(window.google.maps);
    mapsPromise ??= new Promise((resolve, reject) => {
        window.__vendigoMapsReady = () => resolve(window.google.maps);
        const s = document.createElement('script');
        s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&callback=__vendigoMapsReady&loading=async`;
        s.async = true;
        s.onerror = () => reject(new Error('Google Maps failed to load'));
        document.head.appendChild(s);
    });
    return mapsPromise;
}

function hoverCard(m) {
    return `<div style='font-family:Figtree,system-ui,sans-serif;color:#111;max-width:230px'>
        <p style='margin:0;font-weight:800;font-size:14px'>${esc(m.name)}</p>
        <p style='margin:3px 0 0;font-size:12px;color:#555'>${esc(m.address)}</p>
    </div>`;
}

// The vending-machine icon, drawn once per status colour with a coloured status badge (canvas -> data URL).
const ICON_SIZE = 38;
const iconCache = new Map();
let iconImage = null;
let iconPromise;
export function loadIconImage(url) {
    iconPromise ??= new Promise((resolve) => {
        const img = new Image();
        img.onload = () => resolve((iconImage = img));
        img.onerror = () => resolve(null); // falls back to a plain dot
        img.src = url;
    });
    return iconPromise;
}

export function machineIcon(g, color) {
    const img = iconImage;
    if (!img) return { path: g.SymbolPath.CIRCLE, scale: 9, fillColor: color, fillOpacity: 1, strokeColor: '#0a0b0a', strokeWeight: 3 };
    if (!iconCache.has(color)) {
        const px = ICON_SIZE * 2; // 2x for sharp rendering on retina screens
        const c = document.createElement('canvas');
        c.width = c.height = px;
        const ctx = c.getContext('2d');
        ctx.drawImage(img, 0, 0, px, px);
        ctx.beginPath();
        ctx.arc(px - 18, px - 18, 16, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();
        ctx.lineWidth = 6;
        ctx.strokeStyle = '#0a0b0a';
        ctx.stroke();
        iconCache.set(color, c.toDataURL('image/png'));
    }

    return { url: iconCache.get(color), scaledSize: new g.Size(ICON_SIZE, ICON_SIZE), anchor: new g.Point(ICON_SIZE / 2, ICON_SIZE - 4) };
}

export function registerMap(Alpine) {
    Alpine.data('vendigoMap', (config) => ({
        state: 'loading', // loading | ready | nokey | error
        count: 0,
        map: null,
        markers: new Map(),
        machines: new Map(),
        info: null,
        full: false,

        async init() {
            if (!config.key) {
                this.state = 'nokey';
                return;
            }
            try {
                await loadIconImage(config.iconUrl);
                const maps = await loadGoogleMaps(config.key);
                this.map = new maps.Map(this.$refs.canvas, {
                    center: { lat: 23.78, lng: 90.4 },
                    zoom: 12,
                    styles: DARK_STYLE,
                    disableDefaultUI: true,
                    zoomControl: true,
                    gestureHandling: 'cooperative',
                    backgroundColor: '#111413',
                });
                this.info = new maps.InfoWindow({ disableAutoPan: true });
                await this.load();
                this.state = 'ready';
                this.listen();
                setInterval(() => this.load(), 30000); // safety net if the WebSocket is down
            } catch (e) {
                console.error(e);
                this.state = 'error';
            }
        },

        async load() {
            const res = await fetch(config.endpoint, { headers: { Accept: 'application/json' } });
            const { data } = await res.json();
            const seen = new Set();

            for (const m of data) {
                seen.add(m.code);
                this.machines.set(m.code, m);
                this.place(m);
            }
            for (const code of [...this.markers.keys()]) {
                if (!seen.has(code)) {
                    this.markers.get(code).setMap(null);
                    this.markers.delete(code);
                    this.machines.delete(code);
                }
            }
            this.count = this.markers.size;
            this.fit(data);
        },

        place(m) {
            const g = window.google.maps;
            let marker = this.markers.get(m.code);
            const icon = machineIcon(g, pinColor(m));

            if (!marker) {
                marker = new g.Marker({ map: this.map, position: { lat: m.lat, lng: m.lng }, icon, title: m.name });
marker.addListener("mouseover", () => {
                    this.info.setContent(hoverCard(this.machines.get(m.code)));
                    this.info.open({ map: this.map, anchor: marker });
                });
                marker.addListener("mouseout", () => this.info.close());
                                marker.addListener("click", () => (window.location.href = config.machineUrl.replace("__CODE__", encodeURIComponent(m.code))));
                this.markers.set(m.code, marker);
            } else {
                marker.setIcon(icon);
                marker.setPosition({ lat: m.lat, lng: m.lng });
            }
        },

        fit(data) {
            if (this.fitted || !data.length) return;
            this.fitted = true;
            const bounds = new window.google.maps.LatLngBounds();
            data.forEach((m) => bounds.extend({ lat: m.lat, lng: m.lng }));
            this.map.fitBounds(bounds, 60);
        },
        toggleFull() {
            this.full = !this.full;
            document.documentElement.classList.toggle('overflow-hidden', this.full);
            this.$nextTick(() => {
                const g = window.google.maps;
                const center = this.map.getCenter();
                g.event.trigger(this.map, 'resize');
                this.map.setCenter(center);
                if (this.full) { this.fitted = false; this.fit([...this.machines.values()]); }
                this.map.setOptions({ gestureHandling: this.full ? 'greedy' : 'cooperative' });
            });
        },

        listen() {
            window.Echo?.channel('machines').listen('.MachineUpdated', (e) => {
                const m = this.machines.get(e.code);
                if (!m) return this.load(); // a machine we have not seen yet
                // Nothing in the payload changed = an inventory edit (moved, renamed, retired...): fetch the fresh pins.
                if (e.lifecycle === 'retired' || (e.lifecycle === m.lifecycle && e.operational_status === m.status)) return this.load();
                m.lifecycle = e.lifecycle;
                m.status = e.operational_status;
                this.place(m);
            });
        },
    }));
}
