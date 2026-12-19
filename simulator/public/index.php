<?php
require __DIR__.'/../src/bootstrap.php';
$code = preg_match('/^[A-Z0-9-]{3,20}$/', $_GET['machine'] ?? '') ? $_GET['machine'] : '';
$vendigo = rtrim(sim_config('VENDIGO_URL', 'http://localhost:8000'), '/');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vendigo machine simulator</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { theme: { extend: { colors: { brand: '#b8f400' } } } }</script>
<style>
  body { background: radial-gradient(ellipse at top, #16181a, #090a0a 70%); }
  @keyframes drop { 0% { transform: translateY(-160px); opacity: 0 } 15% { opacity: 1 } 70% { transform: translateY(0) } 85% { transform: translateY(-14px) } 100% { transform: translateY(0) } }
  .dropping { animation: drop 1.1s cubic-bezier(.5, 0, .75, 1) both; }
  @keyframes spin { to { transform: rotate(360deg) } }
  .spin { animation: spin .8s linear infinite; }
  .glass { background: linear-gradient(160deg, rgba(120,150,170,.18), rgba(30,40,50,.35)); }
</style>
</head>
<body class="min-h-screen text-zinc-100 antialiased">
<div class="mx-auto max-w-3xl px-4 py-6">
  <header class="mb-6 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-lg font-black tracking-tight"><span class="grid size-8 place-items-center rounded-lg bg-brand text-black">V</span> Vendigo <span class="text-sm font-semibold text-zinc-500">machine simulator</span></a>
    <a href="<?= htmlspecialchars($vendigo) ?>" class="text-sm text-zinc-400 hover:text-brand">Open Vendigo ↗</a>
  </header>
  <div id="app"></div>
</div>

<script>
const CODE = <?= json_encode($code) ?>;
const VENDIGO = <?= json_encode($vendigo) ?>;
const app = document.getElementById('app');
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const taka = (n) => '৳' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 0 });
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const ERRORS = { out_of_stock: 'Sorry, that item just sold out.', machine_unavailable: 'This machine is out of service right now.', slot_not_found: 'That slot is not available.', vendigo_unreachable: 'The machine cannot reach Vendigo. Is the main app running?', invalid_key: 'The simulator key does not match the one in Vendigo\'s .env.', unauthenticated: 'The simulator key is missing.', machine_not_found: 'Vendigo does not know this machine.' };
const errText = (e) => ERRORS[e?.error?.code] ?? e?.error?.message ?? 'Something went wrong. Please try again.';

async function api(action, params = {}, post = false) {
  const qs = new URLSearchParams({ action, ...(post ? {} : params) });
  const res = await fetch('proxy.php?' + qs, post ? { method: 'POST', body: new URLSearchParams(params) } : {});
  let body = {};
  try { body = await res.json(); } catch { body = { error: { code: 'bad_response' } }; }
  if (res.status === 429) body = { error: { code: 'rate_limited', message: 'Too many requests. Wait a moment.' } };
  return { status: res.status, body };
}

/* ---------- Picker ---------- */
async function picker() {
  app.innerHTML = '<p class="py-20 text-center text-zinc-500">Loading machines…</p>';
  const { status, body } = await api('machines');
  if (status !== 200) return app.innerHTML = `<div class="rounded-2xl border border-red-500/30 bg-red-500/10 p-6 text-red-200">${esc(errText(body))}</div>`;
  const machines = body.data.filter((m) => m.lifecycle === 'active');
  app.innerHTML = `
    <h1 class="text-3xl font-black tracking-tight">Pick a machine to stand in front of</h1>
    <p class="mt-1 text-zinc-400">Every purchase here is a real sale in Vendigo: the map pin, stock and sales update live.</p>
    <input id="q" type="search" placeholder="Search by name or code" class="mt-5 w-full rounded-xl border border-zinc-700 bg-zinc-900 px-4 py-3 outline-none focus:border-brand">
    <div id="list" class="mt-4 grid gap-3 sm:grid-cols-2"></div>`;
  const render = (term = '') => {
    const rows = machines.filter((m) => (m.name + m.code + m.address).toLowerCase().includes(term.toLowerCase()));
    document.getElementById('list').innerHTML = rows.map((m) => `
      <a href="?machine=${esc(m.code)}" class="rounded-2xl border border-zinc-800 bg-zinc-900/60 p-4 transition hover:border-brand/60">
        <div class="flex items-start justify-between gap-2"><b>${esc(m.name)}</b><span class="text-xs text-zinc-500">${esc(m.code)}</span></div>
        <p class="mt-1 line-clamp-2 text-sm text-zinc-400">${esc(m.address)}</p>
        <p class="mt-2 text-xs text-zinc-500">${esc(m.brand ?? '')} · ${m.status ? esc(m.status.replace(/_/g, ' ')) : ''}</p>
      </a>`).join('') || '<p class="text-zinc-500">No machine matches.</p>';
  };
  render();
  document.getElementById('q').addEventListener('input', (e) => render(e.target.value));
}

/* ---------- Machine ---------- */
let machine = null;
const EMOJI = [[/biscuit|cookie|cake|wafer/i, '🍪'], [/choc|candy|toffee/i, '🍫'], [/chips|crisps|crackers|snack|chanachur|nuts/i, '🍟'], [/noodle/i, '🍜'], [/water/i, '💧'], [/\b(cola|coke|pepsi|soda|fizz|mojo|7up|sprite|drink|juice|frooto|energy|tea|coffee)\b/i, '🥤']];
const emoji = (name) => (EMOJI.find(([re]) => re.test(name)) ?? [0, '🛍️'])[1];

async function loadMachine() {
  const { status, body } = await api('machine', { code: CODE });
  if (status !== 200) return app.innerHTML = `<div class="rounded-2xl border border-red-500/30 bg-red-500/10 p-6 text-red-200">${esc(errText(body))}<p class="mt-3"><a class="underline" href="/">Choose another machine</a></p></div>`;
  machine = body.data;
  drawMachine();
}

const cart = new Map(); // slot_code -> quantity
const slotOf = (code) => machine.slots.find((s) => s.slot_code === code);
const cartLines = () => [...cart].map(([code, qty]) => ({ slot: slotOf(code), qty })).filter((l) => l.slot?.product);
const cartTotal = () => cartLines().reduce((t, l) => t + Number(l.slot.product.price) * l.qty, 0);
const cartCount = () => cartLines().reduce((t, l) => t + l.qty, 0);

function clampCart() {
  for (const [code, qty] of [...cart]) {
    const max = Math.min(10, slotOf(code)?.quantity ?? 0);
    if (max < 1) cart.delete(code); else if (qty > max) cart.set(code, max);
  }
}

function addToCart(code, delta) {
  const s = slotOf(code);
  if (!s?.product) return;
  const q = Math.max(0, Math.min(Math.min(10, s.quantity), (cart.get(code) || 0) + delta));
  q ? cart.set(code, q) : cart.delete(code);
  drawMachine();
}

function drawMachine(flashSlots = []) {
  const out = machine.lifecycle !== 'active';
  clampCart();
  const lines = cartLines();
  app.innerHTML = `
    <div class="mx-auto max-w-xl rounded-[2rem] border-2 border-zinc-700 bg-gradient-to-b from-zinc-800 to-zinc-900 p-4 shadow-2xl shadow-black/60">
      <div class="mb-3 flex items-center justify-between rounded-xl bg-black px-4 py-3">
        <div class="min-w-0"><p class="truncate font-black tracking-tight text-brand">${esc(machine.name)}</p><p class="truncate text-xs text-zinc-500">${esc(machine.code)} · ${esc(machine.address)}</p></div>
        <span class="ml-3 shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase ${out ? 'bg-red-500/20 text-red-300' : 'bg-brand/15 text-brand'}">${out ? 'Out of service' : 'Ready'}</span>
      </div>
      <div class="glass rounded-2xl border border-zinc-600/60 p-3">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
          ${machine.slots.map((s) => slotCard(s, out, flashSlots.includes(s.slot_code))).join('')}
        </div>
      </div>
      <div class="mt-3 rounded-xl bg-black/70 px-4 py-3">
        ${lines.length ? `
          <div class="mb-2 flex items-center justify-between"><span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Your cart · ${cartCount()} ${cartCount() === 1 ? 'item' : 'items'}</span><button id="clear" class="text-xs text-zinc-500 hover:text-zinc-300">Clear</button></div>
          <div class="space-y-1.5">${lines.map((l) => `<div class="flex items-center gap-2 text-sm"><span class="min-w-0 flex-1 truncate">${esc(l.slot.product.name)}</span><button data-dec="${esc(l.slot.slot_code)}" class="size-7 rounded-lg bg-zinc-800 font-black hover:bg-zinc-700" aria-label="Remove one">−</button><b class="w-5 text-center">${l.qty}</b><button data-inc="${esc(l.slot.slot_code)}" class="size-7 rounded-lg bg-zinc-800 font-black hover:bg-zinc-700" aria-label="Add one">+</button><span class="w-14 text-right font-bold">${taka(Number(l.slot.product.price) * l.qty)}</span></div>`).join('')}</div>
          <button id="checkout" ${out ? 'disabled' : ''} class="mt-3 w-full rounded-xl bg-brand px-4 py-3 font-black text-black hover:brightness-95 disabled:opacity-40">Pay ${taka(cartTotal())}</button>`
        : `<div class="flex items-center justify-between"><span class="text-xs font-bold uppercase tracking-widest text-zinc-500">Tap items to add them to your cart</span><span class="text-xs text-zinc-600">Cash · Card · bKash</span></div>`}
      </div>
      <div id="tray" class="mt-3 grid h-20 place-items-center rounded-xl border border-zinc-700 bg-black/80 text-4xl">${flashSlots.length ? flashSlots.map((c) => '<span class="dropping mx-1">' + emoji(slotOf(c)?.product?.name ?? '') + '</span>').join('') : '<span class="text-sm text-zinc-700">Pick-up tray</span>'}</div>
    </div>
    <p class="mt-4 text-center text-sm text-zinc-500"><a class="underline hover:text-brand" href="/">Change machine</a></p>`;
  app.querySelectorAll('[data-slot]').forEach((b) => b.addEventListener('click', () => addToCart(b.dataset.slot, 1)));
  app.querySelectorAll('[data-inc]').forEach((b) => b.addEventListener('click', () => addToCart(b.dataset.inc, 1)));
  app.querySelectorAll('[data-dec]').forEach((b) => b.addEventListener('click', () => addToCart(b.dataset.dec, -1)));
  document.getElementById('clear')?.addEventListener('click', () => { cart.clear(); drawMachine(); });
  document.getElementById('checkout')?.addEventListener('click', pay);
}

function slotCard(s, out, flash) {
  if (!s.product) return `<div class="rounded-xl border border-dashed border-zinc-700 p-3 text-center text-zinc-600"><p class="text-xs font-bold">${esc(s.slot_code)}</p><p class="mt-3 text-xs">Empty</p></div>`;
  const sold = s.quantity < 1;
  const low = !sold && s.quantity <= 3;
  const inCart = cart.get(s.slot_code) || 0;
  return `<button data-slot="${esc(s.slot_code)}" ${sold || out ? 'disabled' : ''} class="group relative rounded-xl border p-3 text-center transition ${sold || out ? 'border-zinc-800 bg-zinc-900/40 opacity-50' : inCart ? 'border-brand bg-zinc-800' : 'border-zinc-600 bg-zinc-900/70 hover:border-brand hover:bg-zinc-800'}">
    ${inCart ? `<span class="absolute right-2 top-2 grid size-6 place-items-center rounded-full bg-brand text-xs font-black text-black">${inCart}</span>` : ''}
    <p class="text-left text-[11px] font-bold text-zinc-500">${esc(s.slot_code)}</p>
    ${s.product.image
      ? `<img src="${esc(s.product.image)}" alt="" class="mx-auto size-14 rounded-lg object-contain transition group-hover:scale-110" onerror="this.outerHTML='<p class=&quot;text-3xl&quot;>${emoji(s.product.name)}</p>'">`
      : `<p class="text-3xl transition group-hover:scale-110">${emoji(s.product.name)}</p>`}
    <p class="mt-1 line-clamp-2 min-h-[2.2rem] text-xs font-semibold leading-tight">${esc(s.product.name)}</p>
    <p class="mt-1 font-black text-brand">${taka(s.product.price)}</p>
    <p class="text-[11px] ${sold ? 'font-bold text-red-400' : low ? 'text-amber-400' : 'text-zinc-500'}">${sold ? 'Sold out' : (low ? 'Only ' + s.quantity + ' left' : s.quantity + ' left')}</p>
  </button>`;
}

/* ---------- Pay ---------- */
function modal(html) {
  document.getElementById('modal')?.remove();
  const el = document.createElement('div');
  el.id = 'modal';
  el.className = 'fixed inset-0 z-50 grid place-items-center bg-black/70 p-4 backdrop-blur-sm';
  el.innerHTML = `<div class="w-full max-w-sm rounded-2xl border border-zinc-700 bg-zinc-900 p-6 shadow-2xl">${html}</div>`;
  document.body.appendChild(el);
  return el;
}
const closeModal = () => document.getElementById('modal')?.remove();

const summary = () => cartLines().map((l) => `<div class="flex justify-between text-sm"><span class="truncate pr-2">${l.qty} × ${esc(l.slot.product.name)}</span><b>${taka(Number(l.slot.product.price) * l.qty)}</b></div>`).join('');

function pay() {
  modal(`
    <p class="text-xs font-bold uppercase tracking-widest text-zinc-500">Your order</p>
    <div class="mt-2 space-y-1">${summary()}</div>
    <p class="mt-3 border-t border-zinc-700 pt-3 text-3xl font-black text-brand">${taka(cartTotal())}</p>
    <p class="mt-5 text-sm text-zinc-400">Pay with</p>
    <div class="mt-2 grid grid-cols-3 gap-2">
      <button data-m="Cash" class="rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white hover:brightness-110">Cash</button>
      <button data-m="bKash" class="rounded-xl bg-[#e2136e] px-4 py-3 font-bold text-white hover:brightness-110">bKash</button>
      <button data-m="Card" class="rounded-xl bg-zinc-700 px-4 py-3 font-bold hover:bg-zinc-600">Card</button>
    </div>
    <button id="cancel" class="mt-4 w-full text-sm text-zinc-500 hover:text-zinc-300">Cancel</button>`);
  document.getElementById('cancel').onclick = closeModal;
  document.querySelectorAll('#modal [data-m]').forEach((b) => b.onclick = () => (b.dataset.m === 'Cash' ? cash() : process(b.dataset.m)));
}

/* Cash: insert notes until the total is covered, then the machine dispenses and returns change. */
function cash(inserted = 0) {
  const price = cartTotal();
  const enough = inserted >= price;
  modal(`
    <p class="text-xs font-bold uppercase tracking-widest text-zinc-500">Cash</p>
    <div class="mt-2 space-y-1">${summary()}</div>
    <div class="mt-3 flex items-end justify-between rounded-xl bg-black/60 px-4 py-3"><div><p class="text-xs text-zinc-500">Total</p><p class="text-xl font-black text-brand">${taka(price)}</p></div><div class="text-right"><p class="text-xs text-zinc-500">Inserted</p><p class="text-xl font-black ${enough ? 'text-emerald-400' : ''}">${taka(inserted)}</p></div></div>
    <p class="mt-4 text-sm text-zinc-400">Insert a note or coin</p>
    <div class="mt-2 grid grid-cols-4 gap-2">${[5, 10, 20, 50, 100, 200, 500, 1000].map((n) => `<button data-n="${n}" class="rounded-lg bg-zinc-800 px-2 py-2 text-sm font-bold hover:bg-zinc-700">${taka(n)}</button>`).join('')}</div>
    <button id="buy" ${enough ? '' : 'disabled'} class="mt-4 w-full rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white disabled:opacity-40">${enough ? 'Buy' + (inserted > price ? ' · change ' + taka(inserted - price) : '') : 'Insert ' + taka(price - inserted) + ' more'}</button>
    <button id="cancel" class="mt-3 w-full text-sm text-zinc-500 hover:text-zinc-300">${inserted ? 'Cancel and get ' + taka(inserted) + ' back' : 'Cancel'}</button>`);
  document.querySelectorAll('#modal [data-n]').forEach((b) => b.onclick = () => cash(inserted + Number(b.dataset.n)));
  document.getElementById('buy').onclick = () => process('Cash', Math.max(0, inserted - price));
  document.getElementById('cancel').onclick = closeModal;
}

async function process(method, change = 0) {
  const lines = cartLines().map((l) => ({ code: l.slot.slot_code, qty: l.qty }));
  const params = { code: CODE };
  lines.forEach((l, i) => { params[`items[${i}][slot_code]`] = l.code; params[`items[${i}][quantity]`] = l.qty; });
  modal(`<div class="py-6 text-center"><div class="spin mx-auto size-10 rounded-full border-4 border-zinc-700 border-t-brand"></div><p class="mt-4 font-bold">${method === 'Cash' ? 'Counting your cash…' : 'Processing ' + esc(method) + ' payment…'}</p><p class="text-sm text-zinc-500">Demo payment, no real money moves.</p></div>`);
  const [res] = await Promise.all([api('buy', params, true), wait(2000)]);

  if (res.status !== 201) {
    modal(`<div class="text-center"><p class="text-4xl">⚠️</p><h2 class="mt-2 text-lg font-black">Payment not completed</h2><p class="mt-2 text-sm text-zinc-300">${esc(errText(res.body))}</p><p class="mt-1 text-xs text-zinc-500">You were not charged and nothing was dispensed.</p><button id="ok" class="mt-5 w-full rounded-xl bg-zinc-700 px-4 py-3 font-bold hover:bg-zinc-600">OK</button></div>`);
    document.getElementById('ok').onclick = async () => { closeModal(); await refresh(); };
    return;
  }

  const sale = res.body.data;
  closeModal();
  sale.items.forEach((i) => { const s = slotOf(i.slot_code); if (s) s.quantity = i.remaining; });
  cart.clear();
  drawMachine(sale.items.map((i) => i.slot_code));
  await wait(1300);
  modal(`<div class="text-center"><p class="text-4xl">✅</p><h2 class="mt-2 text-xl font-black">Thank you!</h2><p class="mt-1 text-sm text-zinc-400">Take your ${sale.items.length > 1 ? 'items' : esc(sale.items[0].product)} from the tray.</p>
    <div class="mt-4 space-y-1 rounded-xl border border-dashed border-zinc-600 p-3 text-left text-sm">
      ${sale.items.map((i) => `<div class="flex justify-between"><span class="truncate pr-2 text-zinc-300">${esc(i.quantity)} × ${esc(i.product)}</span><b>${taka(i.total)}</b></div>`).join('')}
      <div class="flex justify-between border-t border-zinc-700 pt-1"><span class="text-zinc-500">Paid (${esc(method)})</span><b>${taka(sale.total)}</b></div>
      ${change > 0 ? `<div class="flex justify-between"><span class="text-zinc-500">Change returned</span><b class="text-emerald-400">${taka(change)}</b></div>` : ''}
      <div class="flex justify-between"><span class="text-zinc-500">Receipt</span><b>#${sale.items.map((i) => esc(i.sale_id)).join(', #')}</b></div>
    </div>
    <button id="ok" class="mt-5 w-full rounded-xl bg-brand px-4 py-3 font-black text-black hover:brightness-95">Done</button></div>`);
  document.getElementById('ok').onclick = async () => { closeModal(); await refresh(); };
}

async function refresh() {
  const { status, body } = await api('machine', { code: CODE });
  if (status === 200) { machine = body.data; drawMachine(); }
}

CODE ? loadMachine().then(() => setInterval(() => { if (!document.getElementById('modal')) refresh(); }, 10000)) : picker();
</script>
</body>
</html>
