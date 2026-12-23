/*
| Real-time page refresh (SKELETON section 13).
| The server broadcasts an event whenever something changes (sale, stock, fault, task, application,
| machine status). Every signed-in page subscribes to the channels its user may join (listed in
| <meta name="vendigo-channels">). When an event arrives the page quietly re-fetches itself and swaps
| the regions marked [data-live] plus the bell counter, so tables, tiles and lists update without a
| reload. A region that contains [data-no-live] (the map, which updates itself) is left alone, and
| nothing is swapped while the user is typing in a field inside the region.
*/
const EVENTS = ['MachineUpdated', 'StockChanged', 'SaleRecorded', 'FaultUpdated', 'TaskUpdated', 'RestockNoticeCreated', 'ApplicationUpdated', 'CatalogChanged'];

function liveRegions(root) {
    const all = [...root.querySelectorAll('[data-live]')].filter((el) => !el.querySelector('[data-no-live]'));
    return all.filter((el) => !all.some((other) => other !== el && other.contains(el)));
}

let timer = null;
let busy = false;

async function refresh() {
    if (busy || document.hidden) return;
    const active = document.activeElement;
    const mine = liveRegions(document);
    if (active && /^(INPUT|SELECT|TEXTAREA)$/.test(active.tagName) && mine.some((el) => el.contains(active))) return;

    busy = true;
    try {
        const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
        if (!res.ok || res.redirected) return;
        const next = new DOMParser().parseFromString(await res.text(), 'text/html');
        const fresh = liveRegions(next);
        mine.forEach((el, i) => {
            if (fresh[i] && el.innerHTML !== fresh[i].innerHTML) {
                el.innerHTML = fresh[i].innerHTML;
                window.Alpine?.initTree(el);
            }
        });
        const bell = next.querySelector('[data-notification-count]');
        const here = document.querySelector('[data-notification-count]');
        if (bell && here) { here.textContent = bell.textContent; here.className = bell.className; }
        document.dispatchEvent(new CustomEvent('vendigo:live-refreshed'));
    } finally {
        busy = false;
    }
}

function schedule() {
    clearTimeout(timer);
    timer = setTimeout(refresh, 500);
}

export function startLive() {
    const meta = document.querySelector('meta[name="vendigo-channels"]');
    if (!meta || !window.Echo) return;

    const channels = JSON.parse(meta.content || '[]');
    channels.forEach((name) => {
        const channel = name === 'machines' ? window.Echo.channel(name) : window.Echo.private(name);
        EVENTS.forEach((event) => channel.listen(`.${event === 'MachineUpdated' ? event : `App\\Events\\${event}`}`, schedule));
        if (name.startsWith("App.Models.User.")) channel.notification(schedule);
    });

    const pill = document.querySelector('[data-live-pill]');
    const conn = window.Echo.connector?.pusher?.connection;
    if (pill && conn) {
        const set = (on) => pill.classList.toggle('hidden', !on);
        conn.bind('connected', () => set(true));
        conn.bind('disconnected', () => set(false));
        conn.bind('unavailable', () => set(false));
        set(conn.state === 'connected');
    }
    // Safety net if the socket drops: refresh when the tab becomes visible again.
    document.addEventListener('visibilitychange', () => { if (!document.hidden) schedule(); });
}
