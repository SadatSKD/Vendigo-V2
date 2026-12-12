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

function drawMachine(flashSlot = null) {
  const out = machine.lifecycle !== 'active';
  app.innerHTML = `
    <div class="mx-auto max-w-xl rounded-[2rem] border-2 border-zinc-700 bg-gradient-to-b from-zinc-800 to-zinc-900 p-4 shadow-2xl shadow-black/60">
      <div class="mb-3 flex items-center justify-between rounded-xl bg-black px-4 py-3">
        <div class="min-w-0"><p class="truncate font-black tracking-tight text-brand">${esc(machine.name)}</p><p class="truncate text-xs text-zinc-500">${esc(machine.code)} · ${esc(machine.address)}</p></div>
        <span class="ml-3 shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase ${out ? 'bg-red-500/20 text-red-300' : 'bg-brand/15 text-brand'}">${out ? 'Out of service' : 'Ready'}</span>
      </div>
      <div class="glass rounded-2xl border border-zinc-600/60 p-3">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
          ${machine.slots.map((s) => slotCard(s, out, s.slot_code === flashSlot)).join('')}
        </div>
      </div>
      <div class="mt-3 flex items-center justify-between rounded-xl bg-black/70 px-4 py-3"><span class="text-xs font-bold uppercase tracking-widest text-zinc-500">Tap an item to buy</span><span class="text-xs text-zinc-600">Card · bKash</span></div>
      <div id="tray" class="mt-3 grid h-20 place-items-center rounded-xl border border-zinc-700 bg-black/80 text-4xl">${flashSlot ? '<span class="dropping">' + emoji(machine.slots.find((s) => s.slot_code === flashSlot)?.product?.name ?? '') + '</span>' : '<span class="text-sm text-zinc-700">Pick-up tray</span>'}</div>
    </div>
    <p class="mt-4 text-center text-sm text-zinc-500"><a class="underline hover:text-brand" href="/">Change machine</a></p>`;
  app.querySelectorAll('[data-slot]').forEach((b) => b.addEventListener('click', () => pay(machine.slots.find((s) => s.slot_code === b.dataset.slot))));
}

function slotCard(s, out, flash) {
  if (!s.product) return `<div class="rounded-xl border border-dashed border-zinc-700 p-3 text-center text-zinc-600"><p class="text-xs font-bold">${esc(s.slot_code)}</p><p class="mt-3 text-xs">Empty</p></div>`;
  const sold = s.quantity < 1;
  const low = !sold && s.quantity <= 3;
  return `<button data-slot="${esc(s.slot_code)}" ${sold || out ? 'disabled' : ''} class="group rounded-xl border p-3 text-center transition ${sold || out ? 'border-zinc-800 bg-zinc-900/40 opacity-50' : 'border-zinc-600 bg-zinc-900/70 hover:border-brand hover:bg-zinc-800'}">
    <p class="text-left text-[11px] font-bold text-zinc-500">${esc(s.slot_code)}</p>
    <p class="text-3xl transition group-hover:scale-110">${emoji(s.product.name)}</p>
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

function pay(slot) {
  modal(`
    <p class="text-xs font-bold uppercase tracking-widest text-zinc-500">${esc(slot.slot_code)}</p>
    <h2 class="mt-1 text-xl font-black">${esc(slot.product.name)}</h2>
    <p class="mt-1 text-3xl font-black text-brand">${taka(slot.product.price)}</p>
    <p class="mt-5 text-sm text-zinc-400">Pay with</p>
    <div class="mt-2 grid grid-cols-2 gap-2">
      <button data-m="bKash" class="rounded-xl bg-[#e2136e] px-4 py-3 font-bold text-white hover:brightness-110">bKash</button>
      <button data-m="Card" class="rounded-xl bg-zinc-700 px-4 py-3 font-bold hover:bg-zinc-600">Card</button>
    </div>
    <button id="cancel" class="mt-4 w-full text-sm text-zinc-500 hover:text-zinc-300">Cancel</button>`);
  document.getElementById('cancel').onclick = closeModal;
  document.querySelectorAll('#modal [data-m]').forEach((b) => b.onclick = () => process(slot, b.dataset.m));
}

async function process(slot, method) {
  modal(`<div class="py-6 text-center"><div class="spin mx-auto size-10 rounded-full border-4 border-zinc-700 border-t-brand"></div><p class="mt-4 font-bold">Processing ${esc(method)} payment…</p><p class="text-sm text-zinc-500">Demo payment, no real money moves.</p></div>`);
  const [res] = await Promise.all([api('buy', { code: CODE, slot_code: slot.slot_code }, true), wait(2000)]);

  if (res.status !== 201) {
    modal(`<div class="text-center"><p class="text-4xl">⚠️</p><h2 class="mt-2 text-lg font-black">Payment not completed</h2><p class="mt-2 text-sm text-zinc-300">${esc(errText(res.body))}</p><p class="mt-1 text-xs text-zinc-500">You were not charged.</p><button id="ok" class="mt-5 w-full rounded-xl bg-zinc-700 px-4 py-3 font-bold hover:bg-zinc-600">OK</button></div>`);
    document.getElementById('ok').onclick = async () => { closeModal(); await refresh(); };
    return;
  }

  const sale = res.body.data;
  closeModal();
  const s = machine.slots.find((x) => x.slot_code === slot.slot_code);
  s.quantity = sale.remaining;
  drawMachine(slot.slot_code);
  await wait(1300);
  modal(`<div class="text-center"><p class="text-4xl">✅</p><h2 class="mt-2 text-xl font-black">Thank you!</h2><p class="mt-1 text-sm text-zinc-400">Take your ${esc(slot.product.name)} from the tray.</p>
    <div class="mt-4 rounded-xl border border-dashed border-zinc-600 p-3 text-left text-sm"><div class="flex justify-between"><span class="text-zinc-500">Receipt</span><b>#${esc(sale.sale_id)}</b></div><div class="flex justify-between"><span class="text-zinc-500">Paid (${esc(method)})</span><b>${taka(sale.total)}</b></div><div class="flex justify-between"><span class="text-zinc-500">Left in slot</span><b>${esc(sale.remaining)}</b></div></div>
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
