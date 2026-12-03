<?php
// Modulen "hogtider": högtider som visas i menyn under en period varje år (site.json → hogtider).
// Sparas och publiceras direkt. Körs via cms/page.php, som redan har kontrollerat inloggningen.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Högtider – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico?v=2" sizes="any">
<link rel="icon" href="../favicon.svg?v=2" type="image/svg+xml">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff}
  header div{max-width:860px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:860px;margin:0 auto;padding:24px 16px 120px;display:grid;gap:16px}
  h1{font-size:24px;margin:0}
  .lead{color:#6B7280;margin:4px 0 0}
  .card{background:#fff;border:1px solid #E4E0D9;padding:16px 20px 20px;display:grid;gap:12px}
  .card.off{opacity:.75}
  .top{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .top .no{font-weight:700;font-size:17px}
  .tools{display:flex;gap:4px;margin-left:auto}
  .check{display:flex;gap:8px;align-items:center;font-weight:600;cursor:pointer}
  .check input{width:18px;height:18px;accent-color:#2563EB}
  .badge{font-size:12px;font-weight:600;padding:2px 8px;border-radius:999px}
  .st-on{background:#DCFCE7;color:#166534}.st-wait{background:#FEF3C7;color:#92400E}.st-off{background:#F3F4F6;color:#6B7280}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],input[type=url],input[type=number],select{height:40px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff}
  input[type=text],input[type=url]{width:100%}
  input[type=number]{width:80px}
  .row{display:grid;grid-template-columns:2fr 90px;gap:12px}
  .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .period{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:end}
  .period .dash{padding-bottom:8px}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .ikoner{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}
  .ikoner button{width:34px;height:34px;border:1px solid #E4E0D9;background:#fff;border-radius:6px;font-size:18px;cursor:pointer;padding:0}
  .ikoner button[aria-pressed=true]{border-color:#2563EB;background:#DBEAFE}
  .preview{display:inline-flex;gap:6px;align-items:center;background:#1F2937;color:#fff;padding:6px 12px;border-radius:6px;font-weight:700}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:24px;text-align:center;color:#6B7280}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08)}
  .save div{max-width:860px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
  @media (max-width:560px){.row,.row2{grid-template-columns:1fr}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Högtider</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Högtider</h1>
    <p class="lead">Högtider som jul, påsk och Halloween visas i menyn under sin period, samma tid varje år. Utanför perioden finns sidan kvar, så att Google och gamla länkar hittar den, men den syns inte i menyn, och överst står när den är tillbaka. Ändringarna syns på webbplatsen så fort du sparar.</p>
  </div>
  <div id="list"><p class="empty">Hämtar…</p></div>
  <div><button class="btn" type="button" id="add">+ Ny högtid</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const MAX = 12;
const MONTHS = ['januari', 'februari', 'mars', 'april', 'maj', 'juni', 'juli', 'augusti', 'september', 'oktober', 'november', 'december'];
const IKONER = ['', '🎄', '🎅', '🎆', '🐣', '🐰', '🎃', '👻', '🌸', '☀️', '🌼', '🎉', '⭐', '❄️', '🍂', '🦀'];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pad = (n) => String(n).padStart(2, '0');
const listEl = document.getElementById('list'), msg = document.getElementById('msg');
const saveBtn = document.getElementById('save'), undoBtn = document.getElementById('undo'), addBtn = document.getElementById('add');
let list = [], sidor = {}, saved = '', base = '';

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}

// Samma regler som webbplatsen (visas.php).
function paskdag(y) {
  const a = y % 19, b = Math.floor(y / 100), c = y % 100, d = Math.floor(b / 4), e = b % 4, f = Math.floor((b + 8) / 25),
    g = Math.floor((b - f + 1) / 3), h = (19 * a + b - d - g + 15) % 30, i = Math.floor(c / 4), k = c % 4,
    l = (32 + 2 * e + 2 * i - h - k) % 7, m = Math.floor((a + 11 * h + 22 * l) / 451);
  return new Date(y, Math.floor((h + l - 7 * m + 114) / 31) - 1, ((h + l - 7 * m + 114) % 31) + 1);
}
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
function period(x, y) {
  if (x.typ === 'pask') { const p = paskdag(y), f = new Date(p), t = new Date(p); f.setDate(f.getDate() - x.fore); t.setDate(t.getDate() + x.efter); return [iso(f), iso(t)]; }
  return [`${y}-${x.from}`, `${x.from <= x.to ? y : y + 1}-${x.to}`];
}
const today = () => iso(new Date());
const galler = (x) => { const d = today(), y = +d.slice(0, 4); return [y - 1, y].some(yr => { const [f, t] = period(x, yr); return d >= f && d <= t; }); };
const nasta = (x) => { const d = today(), y = +d.slice(0, 4); for (const yr of [y, y + 1, y + 2]) { const p = period(x, yr); if (p[0] > d) return p; } return null; };
const datumText = (s) => { const [y, m, d] = s.split('-'); return `${+d} ${MONTHS[+m - 1]} ${y}`; };
function status(x) {
  if (!x.aktiv) return ['Visas inte', 'off'];
  if (galler(x)) return ['Visas i menyn nu', 'on'];
  const n = nasta(x);
  return [n ? 'Visas ' + datumText(n[0]) + '–' + datumText(n[1]) : 'Visas inte', 'wait'];
}

const state = () => JSON.stringify(list);
const dirty = () => state() !== saved;
function setMsg(text, cls = '') { msg.textContent = text; msg.className = 'msg ' + cls; }
function updateBar() {
  saveBtn.disabled = undoBtn.disabled = !dirty();
  addBtn.disabled = list.length >= MAX;
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
}

function render() {
  const opts = (n, sel, names) => Array.from({ length: n }, (_, k) => `<option value="${pad(k + 1)}"${pad(k + 1) === sel ? ' selected' : ''}>${names ? names[k] : k + 1}</option>`).join('');
  listEl.innerHTML = list.length ? list.map((x, i) => {
    const [st, cls] = status(x);
    const [fm, fd] = (x.from || '11-01').split('-'), [tm, td] = (x.to || '12-31').split('-');
    const pask = paskdag(new Date().getFullYear() + (new Date() > paskdag(new Date().getFullYear()) ? 1 : 0));
    return `<section class="card${x.aktiv ? '' : ' off'}" data-i="${i}">
      <div class="top">
        <span class="no">${esc(x.ikon)} ${esc(x.namn || 'Ny högtid')}</span>
        <span class="badge st-${cls}">${esc(st)}</span>
        <div class="tools">
          <button class="btn" type="button" data-m="up" aria-label="Flytta upp" ${i === 0 ? 'disabled' : ''}>↑</button>
          <button class="btn" type="button" data-m="down" aria-label="Flytta ner" ${i === list.length - 1 ? 'disabled' : ''}>↓</button>
          <button class="btn del" type="button" data-m="del">Ta bort</button>
        </div>
      </div>
      <label class="check"><input type="checkbox" data-k="aktiv" ${x.aktiv ? 'checked' : ''}> Visa i menyn under perioden</label>
      <div>
        <label for="n${i}">Namn i menyn</label>
        <input id="n${i}" type="text" data-k="namn" maxlength="40" value="${esc(x.namn)}" placeholder="Till exempel Jul & nyår">
        <div class="ikoner" role="group" aria-label="Ikon före namnet">${IKONER.map(k => `<button type="button" data-ikon="${k}" aria-pressed="${k === x.ikon}" title="${k ? 'Ikon ' + k : 'Ingen ikon'}">${k || '–'}</button>`).join('')}</div>
      </div>
      <div class="row2">
        <div><label for="v${i}">Länken går till</label>
          <select id="v${i}" data-k="vart"><option value="sida"${x.url ? '' : ' selected'}>En sida på webbplatsen</option><option value="url"${x.url ? ' selected' : ''}>En annan webbplats</option></select></div>
        <div>${x.url !== '' || x.vart === 'url'
          ? `<label for="u${i}">Adress</label><input id="u${i}" type="url" data-k="url" maxlength="300" value="${esc(x.url)}" placeholder="https://">`
          : `<label for="s${i}">Sida</label><select id="s${i}" data-k="sida"><option value="">Välj sida…</option>${Object.entries(sidor).map(([k, v]) => `<option value="${esc(k)}"${k === x.sida ? ' selected' : ''}>${esc(v)}</option>`).join('')}</select>`}</div>
      </div>
      <div>
        <label for="t${i}">Period</label>
        <select id="t${i}" data-k="typ"><option value="datum"${x.typ === 'datum' ? ' selected' : ''}>Samma datum varje år</option><option value="pask"${x.typ === 'pask' ? ' selected' : ''}>Kring påsk (flyttar varje år)</option></select>
      </div>
      ${x.typ === 'pask'
        ? `<div class="period"><div><label for="pf${i}">Dagar före påskdagen</label><input id="pf${i}" type="number" min="0" max="60" data-k="fore" value="${x.fore}"></div>
            <div><label for="pe${i}">Dagar efter</label><input id="pe${i}" type="number" min="0" max="60" data-k="efter" value="${x.efter}"></div></div>
          <p class="hint">Påskdagen är ${datumText(iso(pask))}. 1 dag efter = annandag påsk.</p>`
        : `<div class="period">
            <div><label for="fd${i}">Från</label><select id="fd${i}" data-p="from" data-part="d" aria-label="Från dag">${opts(31, fd)}</select>
              <select data-p="from" data-part="m" aria-label="Från månad">${opts(12, fm, MONTHS)}</select></div>
            <span class="dash">–</span>
            <div><label for="td${i}">Till och med</label><select id="td${i}" data-p="to" data-part="d" aria-label="Till dag">${opts(31, td)}</select>
              <select data-p="to" data-part="m" aria-label="Till månad">${opts(12, tm, MONTHS)}</select></div>
          </div>`}
    </section>`;
  }).join('') : '<p class="empty">Inga högtider. Tryck <strong>+ Ny högtid</strong> för att lägga till, till exempel jul.</p>';
  updateBar();
}

listEl.addEventListener('change', (e) => {
  const card = e.target.closest('[data-i]');
  if (!card) return;
  const x = list[+card.dataset.i], k = e.target.dataset.k;
  if (k === 'aktiv') x.aktiv = e.target.checked;
  else if (k === 'vart') { x.vart = e.target.value; if (x.vart === 'url') x.sida = ''; else x.url = ''; }
  else if (k === 'fore' || k === 'efter') x[k] = Math.max(0, Math.min(60, parseInt(e.target.value, 10) || 0));
  else if (k === 'typ') { x.typ = e.target.value; if (x.typ === 'datum' && !x.from) { x.from = '11-01'; x.to = '12-31'; } }
  else if (k === 'sida') x.sida = e.target.value;
  else if (e.target.dataset.p) {
    const [m, d] = (x[e.target.dataset.p] || '01-01').split('-');
    x[e.target.dataset.p] = e.target.dataset.part === 'm' ? `${e.target.value}-${d}` : `${m}-${e.target.value}`;
  }
  render();
});
listEl.addEventListener('input', (e) => {
  const card = e.target.closest('[data-i]');
  if (!card) return;
  const x = list[+card.dataset.i], k = e.target.dataset.k;
  if (k === 'namn' || k === 'url') { x[k] = e.target.value; card.querySelector('.no').textContent = `${x.ikon} ${x.namn || 'Ny högtid'}`; updateBar(); }
});
listEl.addEventListener('click', (e) => {
  const card = e.target.closest('[data-i]');
  if (!card) return;
  const i = +card.dataset.i;
  const ik = e.target.closest('[data-ikon]');
  if (ik) { list[i].ikon = ik.dataset.ikon; render(); return; }
  const b = e.target.closest('button[data-m]');
  if (!b) return;
  if (b.dataset.m === 'del') { if (!confirm('Ta bort "' + (list[i].namn || 'högtiden') + '"? Sidan finns kvar.')) return; list.splice(i, 1); }
  else { const j = b.dataset.m === 'up' ? i - 1 : i + 1; [list[i], list[j]] = [list[j], list[i]]; }
  render();
});

addBtn.onclick = () => {
  list.push({ id: 'h' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5), namn: '', ikon: '', sida: '', url: '',
    typ: 'datum', from: '11-01', to: '12-31', fore: 14, efter: 1, aktiv: true });
  render();
  listEl.querySelector('.card:last-child input[type=text]').focus();
};

undoBtn.onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  list = JSON.parse(saved);
  render();
};

function problem() {
  for (const [i, x] of list.entries()) {
    const name = x.namn || 'Högtid ' + (i + 1);
    if (!x.namn.trim()) return 'Högtid ' + (i + 1) + ' saknar namn.';
    if (x.vart === 'url' || x.url) { if (!/^https:\/\/\S+$/.test(x.url)) return name + ': adressen ska börja med https://'; }
    else if (!x.sida) return name + ': välj vilken sida länken går till.';
    if (x.typ === 'datum') for (const p of ['from', 'to']) {
      const [m, d] = x[p].split('-').map(Number);
      if (d > new Date(2024, m, 0).getDate()) return name + ': ' + d + ' ' + MONTHS[m - 1] + ' finns inte.';
    }
  }
  return null;
}

saveBtn.onclick = async () => {
  list = list.map(x => ({ id: x.id, namn: x.namn.replace(/\s+/g, ' ').trim(), ikon: x.ikon, sida: x.vart === 'url' ? '' : x.sida,
    url: x.vart === 'url' || x.url ? x.url.trim() : '', typ: x.typ, from: x.typ === 'datum' ? x.from : '', to: x.typ === 'datum' ? x.to : '',
    fore: x.fore, efter: x.efter, aktiv: x.aktiv }));
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try {
    load(await api('hogtider_save', { list, base }));
    setMsg('Sparat och publicerat.', 'good');
  } catch (x) { setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  list = d.list;
  sidor = d.sidor;
  saved = state();
  base = d.base;
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('hogtider').then(load).catch(x => { listEl.innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
