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

const DARK_STYLE = [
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
function loadGoogleMaps(key) {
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

function infoCard(m, showStatus, withProducts = true) {
    const products = (withProducts ? (m.products ?? []) : []).slice(0, 6)
        .map((p) => `<li style='display:flex;justify-content:space-between;gap:12px'><span>${esc(p.name)}${p.in_stock ? '' : " <em style='opacity:.6'>(out)</em>"}</span><b>৳${Number(p.price).toFixed(0)}</b></li>`)
        .join('');
    const status = showStatus
        ? `<p style='margin:6px 0 0;font-weight:700;color:${pinColor(m)}'>● ${esc(statusLabel(m))}</p>`
        : '';

    return `<div style='font-family:Figtree,system-ui,sans-serif;color:#111;min-width:190px;max-width:240px'>
        <p style='margin:0;font-weight:800;font-size:14px'>${esc(m.name)}</p>
        <p style='margin:2px 0 0;font-size:12px;color:#555'>${esc(m.address)}</p>
        ${m.brand ? `<p style='margin:4px 0 0;font-size:12px'>Operated by <b>${esc(m.brand)}</b></p>` : ''}
        ${status}
        ${products ? `<ul style='margin:8px 0 0;padding:0;list-style:none;font-size:12px;display:grid;gap:3px'>${products}</ul>` : ''}
        <p style='margin:8px 0 0;font-size:11px;color:#777'>Click the pin for details</p>
    </div>`;
}

// The vending-machine icon, drawn once per status colour with a coloured status badge (canvas -> data URL).
const ICON_SIZE = 38;
const iconCache = new Map();
let iconImage = null;
let iconPromise;
function loadIconImage(url) {
    iconPromise ??= new Promise((resolve) => {
        const img = new Image();
        img.onload = () => resolve((iconImage = img));
        img.onerror = () => resolve(null); // falls back to a plain dot
        img.src = url;
    });
    return iconPromise;
}

function machineIcon(g, color) {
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

const taka = (n) => `৳${Math.round(n).toLocaleString('en-US')}`;

/** Pinned card (after a click): public info plus stock and sales when the viewer is allowed to see them. */
function detailCard(m, d, showStatus, simulatorUrl) {
    const base = infoCard(m, showStatus, !d).replace(/<p style='margin:8px 0 0;font-size:11px;color:#777'>.*?<\/p>/, '');
    let body = '';

    if (d) {
        const rows = d.slots.map((s) => {
            const pct = Math.round((s.qty / Math.max(1, s.capacity)) * 100);
            const color = s.qty === 0 ? '#ff6b6b' : s.low ? '#ffb347' : '#3ddc97';

            return `<div style='display:grid;grid-template-columns:28px 1fr 44px;gap:8px;align-items:center;font-size:12px'>
                <b>${esc(s.slot)}</b>
                <div><div style='white-space:nowrap;overflow:hidden;text-overflow:ellipsis'>${esc(s.product ?? '—')}</div>
                <div style='height:5px;border-radius:3px;background:#e6e6e6;margin-top:2px'><div style='height:5px;border-radius:3px;width:${pct}%;background:${color}'></div></div></div>
                <span style='text-align:right;color:${color};font-weight:700'>${s.qty}/${s.capacity}</span></div>`;
        }).join('');
        const stat = (label, v) => `<div style='flex:1;text-align:center'><div style='font-size:15px;font-weight:800'>${v.units}</div><div style='font-size:10px;color:#777'>${label}</div><div style='font-size:11px;color:#444'>${taka(v.revenue)}</div></div>`;

        body = `<p style='margin:10px 0 4px;font-size:11px;font-weight:800;text-transform:uppercase;color:#777'>Units sold</p>
            <div style='display:flex;gap:6px;border:1px solid #eee;border-radius:8px;padding:6px'>${stat('Today', d.sales.today)}${stat('7 days', d.sales.week)}${stat('30 days', d.sales.month)}</div>
            <p style='margin:10px 0 4px;font-size:11px;font-weight:800;text-transform:uppercase;color:#777'>Stock by slot</p>
            <div style='display:grid;gap:6px;max-height:150px;overflow:auto'>${rows}</div>
            ${d.last_reported_at ? `<p style='margin:8px 0 0;font-size:11px;color:#777'>Last report ${esc(d.last_reported_at)}</p>` : ''}`;
    } else {
        body = `<p style='margin:8px 0 0;font-size:11px;color:#777'>Stock and sales are visible to Vendigo and the company running this machine.</p>`;
    }

    return `<div style='width:270px;color:#222;overflow:hidden'>${base}${body}
        <a href='${esc(simulatorUrl)}/?machine=${encodeURIComponent(m.code)}' target='_blank' rel='noopener' style='display:inline-block;margin-top:10px;font-size:12px;font-weight:800;color:#3a5a00'>Open in simulator →</a></div>`;
}

export function registerMap(Alpine) {
    Alpine.data('vendigoMap', (config) => ({
        state: 'loading', // loading | ready | nokey | error
        count: 0,
        map: null,
        markers: new Map(),
        machines: new Map(),
        info: null,
        pinned: null,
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
                this.info.addListener("closeclick", () => (this.pinned = null));
                this.map.addListener("click", () => this.unpin());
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
                    if (this.pinned) return;
                    this.info.setContent(infoCard(this.machines.get(m.code), config.showStatus));
                    this.info.open({ map: this.map, anchor: marker });
                });
                marker.addListener("mouseout", () => { if (!this.pinned) this.info.close(); });
                marker.addListener("click", () => this.pin(m.code, marker));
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

        unpin() {
            this.pinned = null;
            this.info.setOptions({ disableAutoPan: true });
            this.info.close();
        },

        async pin(code, marker) {
            this.pinned = code;
            this.info.setOptions({ disableAutoPan: false });
            const m = this.machines.get(code);
            const open = (d) => {
                if (this.pinned !== code) return;
                this.info.setContent(detailCard(m, d, config.showStatus, config.simulatorUrl));
                this.info.open({ map: this.map, anchor: marker });
            };

            open(null);
            if (!config.summaryUrl) return;
            try {
                const res = await fetch(config.summaryUrl.replace("__CODE__", encodeURIComponent(code)), { headers: { Accept: "application/json" } });
                if (res.ok) open((await res.json()).data);
            } catch (e) {
                // keep the public card
            }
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
                m.lifecycle = e.lifecycle;
                m.status = e.operational_status;
                this.place(m);
            });
        },
    }));
}
