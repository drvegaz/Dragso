<?php
// Modulen "program": sommarprogrammet (site.json → program). Sparas och publiceras direkt. Körs via cms/page.php, som
// redan har kontrollerat inloggningen. Två listor: händelser som återkommer varje vecka och händelser ett visst datum.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sommarprogram – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico" sizes="48x48">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff;position:sticky;top:0;z-index:20}
  header div{max-width:960px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:960px;margin:0 auto;padding:24px 16px 120px;display:grid;gap:16px}
  h1{font-size:24px;margin:0}
  h2{font-size:19px;margin:12px 0 0}
  .lead{color:#6B7280;margin:4px 0 0}
  .bar{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center}
  .card{background:#fff;border:1px solid #E4E0D9;padding:14px 18px 16px;display:grid;gap:10px}
  .card.varit{opacity:.6}
  .top{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px}
  .top .no{font-weight:700;font-size:16px}
  .top .when{color:#6B7280;font-size:14px}
  .tools{display:flex;gap:4px;margin-left:auto}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],input[type=date],input[type=time],select{height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  .g{display:grid;gap:10px 12px}
  .g2{grid-template-columns:2fr 1fr}
  .g3{grid-template-columns:repeat(3,minmax(0,1fr))}
  .g4{grid-template-columns:repeat(4,minmax(0,1fr))}
  .dagar{display:flex;flex-wrap:wrap;gap:4px}
  .dagar button{height:36px;min-width:46px;padding:0 8px;border:1px solid #CFC9BF;background:#fff;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .dagar button[aria-pressed=true]{background:#2563EB;border-color:#2563EB;color:#fff}
  .check{display:flex;gap:8px;align-items:center;font-weight:500;margin:0;height:38px}
  .check input{width:18px;height:18px;accent-color:#2563EB}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:20px;text-align:center;color:#6B7280;margin:0}
  .dag{background:#fff;border:1px solid #E4E0D9;padding:14px 18px;display:grid;gap:8px}
  .dag ol{margin:0;padding:0;list-style:none;display:grid;gap:4px}
  .dag li{display:grid;grid-template-columns:110px 1fr;gap:12px}
  .dag li b{font-variant-numeric:tabular-nums}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08)}
  .save div{max-width:960px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
  @media (max-width:640px){.g2,.g3,.g4{grid-template-columns:1fr 1fr}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Sommarprogram</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Sommarprogram</h1>
    <p class="lead">Händelserna visas som <em>Händer i dag</em> på På plats (med det som pågår och det som händer härnäst överst) och som schema på sidan Sommarprogram. Lägg in det som händer varje vecka en gång, med veckodagar och period, och resten med datum. Ändringarna syns på webbplatsen när du sparar. Nya texter översätts under <strong>Språk</strong>.</p>
  </div>
  <section class="dag" aria-labelledby="dag-rubrik">
    <div class="bar"><strong id="dag-rubrik">Så här ser en dag ut:</strong><input type="date" id="dagval" style="width:auto"></div>
    <div id="dagen"></div>
  </section>
  <h2>Varje vecka</h2>
  <p class="hint" style="margin-top:-10px">Till exempel Kids Club måndag och fredag, vecka 26–32.</p>
  <div id="vecka" class="g"></div>
  <div class="bar"><button class="btn" type="button" data-ny="vecka">+ Händelse varje vecka</button></div>
  <h2>Enskilda datum</h2>
  <p class="hint" style="margin-top:-10px">Till exempel quiz, trubadurer, dans och barnteater. Händelserna sorteras efter datum när du sparar.</p>
  <div id="datum" class="g"></div>
  <div class="bar"><button class="btn" type="button" data-ny="datum">+ Händelse ett datum</button>
    <button class="btn del" type="button" id="rensa" style="margin-left:auto">Ta bort allt som redan har varit</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const MAX = 300;
const DAGAR = ['mån', 'tis', 'ons', 'tor', 'fre', 'lör', 'sön'];
const DAGNAMN = ['måndagar', 'tisdagar', 'onsdagar', 'torsdagar', 'fredagar', 'lördagar', 'söndagar'];
const MAN = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
const FOR = { alla: 'Alla', barn: 'Barn', unga: 'Unga (13–17)', vuxna: 'Vuxna' };
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pad = (n) => String(n).padStart(2, '0');
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const idag = iso(new Date());
const $ = (id) => document.getElementById(id);
const msg = $('msg'), saveBtn = $('save'), undoBtn = $('undo');
let list = [], saved = '', base = '';

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}

const kort = (s) => { if (!s) return ''; const [y, m, d] = s.split('-'); return `${+d} ${MAN[+m - 1]}`; };
const tider = (x) => x.tid ? x.tid.replace(':', '.') + (x.slut ? '–' + x.slut.replace(':', '.') : '') : 'hela dagen';
const nar = (x) => x.typ === 'vecka'
  ? (x.dagar.length ? x.dagar.map(d => DAGNAMN[d - 1]).join(', ') : 'ingen dag vald') + ' ' + kort(x.from) + '–' + kort(x.to) + ', ' + tider(x)
  : (x.datum ? kort(x.datum) + ' ' + x.datum.slice(0, 4) : 'inget datum') + ', ' + tider(x);
const harVarit = (x) => x.typ === 'vecka' ? (x.to && x.to < idag) : (x.datum && x.datum < idag);
const sortera = () => list.sort((a, b) => a.typ !== b.typ ? (a.typ === 'vecka' ? -1 : 1)
  : a.typ === 'vecka' ? (Math.min(...a.dagar, 8) - Math.min(...b.dagar, 8)) || (a.tid || '99').localeCompare(b.tid || '99')
  : (a.datum + (a.tid || '99')).localeCompare(b.datum + (b.tid || '99')));

const state = () => JSON.stringify(list);
const dirty = () => state() !== saved;
function setMsg(text, cls = '') { msg.textContent = text; msg.className = 'msg ' + cls; }
function updateBar() {
  saveBtn.disabled = undoBtn.disabled = !dirty();
  document.querySelectorAll('[data-ny]').forEach(b => b.disabled = list.length >= MAX);
  $('rensa').disabled = !list.some(harVarit);
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
  visaDag();
}

function card(x, i) {
  const fält = (k, label, max, ph) => `<div><label for="${k}${i}">${label}</label><input id="${k}${i}" type="text" data-k="${k}" maxlength="${max}" value="${esc(x[k])}" placeholder="${esc(ph)}"></div>`;
  return `<section class="card${harVarit(x) ? ' varit' : ''}" data-i="${i}">
    <div class="top"><span class="no">${esc(x.namn || 'Ny händelse')}</span><span class="when">${esc(nar(x))}${harVarit(x) ? ' · har varit' : ''}</span>
      <div class="tools"><button class="btn" type="button" data-m="kopia">Kopiera</button><button class="btn del" type="button" data-m="del">Ta bort</button></div></div>
    <div class="g g2">${fält('namn', 'Namn', 80, 'Till exempel Quizkväll')}${fält('plats', 'Plats', 60, 'Till exempel Dansbanan')}</div>
    ${x.typ === 'vecka'
      ? `<div><label>Veckodagar</label><div class="dagar" role="group" aria-label="Veckodagar">${DAGAR.map((d, j) => `<button type="button" data-dag="${j + 1}" aria-pressed="${x.dagar.includes(j + 1)}">${d}</button>`).join('')}</div></div>
        <div class="g g4"><div><label for="f${i}">Från och med</label><input id="f${i}" type="date" data-k="from" value="${esc(x.from)}"></div>
          <div><label for="t${i}">Till och med</label><input id="t${i}" type="date" data-k="to" value="${esc(x.to)}"></div>
          ${tidFalt(x, i)}</div>`
      : `<div class="g g4"><div><label for="d${i}">Datum</label><input id="d${i}" type="date" data-k="datum" value="${esc(x.datum)}"></div>${tidFalt(x, i)}<div></div></div>`}
    <label class="check"><input type="checkbox" data-k="hela" ${x.tid ? '' : 'checked'}> Hela dagen (ingen tid, till exempel en skattjakt man gör själv)</label>
    <div class="g g2">${fält('info', 'Mer om händelsen (valfritt)', 160, 'Till exempel Under 7 år, eller Ta med solstol!')}
      <div><label for="for${i}">Passar</label><select id="for${i}" data-k="for">${Object.entries(FOR).map(([k, v]) => `<option value="${k}"${k === x.for ? ' selected' : ''}>${v}</option>`).join('')}</select></div></div>
    <div class="g g2">${fält('anm', 'Anmälan (valfritt)', 80, 'Till exempel Föranmälan i receptionen')}${fält('pris', 'Pris (valfritt)', 30, 'Gratis eller 25 kr')}</div>
  </section>`;
}
const tidFalt = (x, i) => x.tid
  ? `<div><label for="s${i}">Börjar</label><input id="s${i}" type="time" data-k="tid" value="${esc(x.tid)}"></div>
     <div><label for="e${i}">Slutar (valfritt)</label><input id="e${i}" type="time" data-k="slut" value="${esc(x.slut)}"></div>`
  : '<div></div><div></div>';

function render() {
  for (const typ of ['vecka', 'datum']) {
    const el = $(typ), rader = list.map((x, i) => [x, i]).filter(([x]) => x.typ === typ);
    el.innerHTML = rader.length ? rader.map(([x, i]) => card(x, i)).join('')
      : `<p class="empty">Inga händelser än. Tryck <strong>${typ === 'vecka' ? '+ Händelse varje vecka' : '+ Händelse ett datum'}</strong>.</p>`;
  }
  updateBar();
}

// Samma regler som webbplatsen (includes/handelser.php).
function visaDag() {
  const d = $('dagval').value;
  if (!d) { $('dagen').innerHTML = ''; return; }
  const vd = ((new Date(d + 'T12:00').getDay() + 6) % 7) + 1;
  const h = list.filter(x => x.namn && (x.typ === 'vecka' ? x.dagar.includes(vd) && d >= x.from && d <= x.to : x.datum === d))
    .sort((a, b) => (a.tid || '99').localeCompare(b.tid || '99'));
  $('dagen').innerHTML = h.length ? `<ol>${h.map(x => `<li><b>${esc(tider(x))}</b><span>${esc(x.namn)}${x.plats ? ' · ' + esc(x.plats) : ''}</span></li>`).join('')}</ol>`
    : '<p class="hint">Inget på programmet den dagen.</p>';
}
$('dagval').addEventListener('change', visaDag);

function bind(root) {
  root.addEventListener('input', (e) => {
    const c = e.target.closest('[data-i]'); if (!c) return;
    const x = list[+c.dataset.i], k = e.target.dataset.k;
    if (['namn', 'plats', 'info', 'pris', 'anm'].includes(k)) { x[k] = e.target.value; c.querySelector('.no').textContent = x.namn || 'Ny händelse'; updateBar(); }
  });
  root.addEventListener('change', (e) => {
    const c = e.target.closest('[data-i]'); if (!c) return;
    const x = list[+c.dataset.i], k = e.target.dataset.k;
    if (k === 'hela') { if (e.target.checked) { x.tid = ''; x.slut = ''; } else x.tid = '10:00'; render(); }
    else if (['from', 'to', 'datum', 'tid', 'slut', 'for'].includes(k)) { x[k] = e.target.value; c.querySelector('.when').textContent = nar(x); updateBar(); }
  });
  root.addEventListener('click', (e) => {
    const c = e.target.closest('[data-i]'); if (!c) return;
    const i = +c.dataset.i, x = list[i];
    const dag = e.target.closest('[data-dag]');
    if (dag) { const n = +dag.dataset.dag; x.dagar = x.dagar.includes(n) ? x.dagar.filter(v => v !== n) : [...x.dagar, n].sort(); render(); return; }
    const b = e.target.closest('button[data-m]'); if (!b) return;
    if (b.dataset.m === 'del') { if (!confirm('Ta bort "' + (x.namn || 'händelsen') + '"?')) return; list.splice(i, 1); }
    else if (b.dataset.m === 'kopia') { list.splice(i + 1, 0, { ...x, id: nyttId(), dagar: [...x.dagar] }); }
    render();
  });
}
bind($('vecka')); bind($('datum'));

const nyttId = () => 'p' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
document.querySelectorAll('[data-ny]').forEach(b => b.onclick = () => {
  const y = new Date().getFullYear() + (new Date().getMonth() > 7 ? 1 : 0);
  list.push({ id: nyttId(), typ: b.dataset.ny, dagar: [], from: b.dataset.ny === 'vecka' ? `${y}-06-22` : '', to: b.dataset.ny === 'vecka' ? `${y}-08-09` : '',
    datum: b.dataset.ny === 'datum' ? `${y}-07-01` : '', tid: '10:00', slut: '', namn: '', plats: '', info: '', pris: '', anm: '', for: 'alla' });
  render();
  $(b.dataset.ny).querySelector('.card:last-child input[type=text]').focus();
});

$('rensa').onclick = () => {
  const n = list.filter(harVarit).length;
  if (!confirm(`Ta bort ${n} händelser som redan har varit? Det syns på webbplatsen först när du sparar.`)) return;
  list = list.filter(x => !harVarit(x));
  render();
};

undoBtn.onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  list = JSON.parse(saved);
  render();
};

function problem() {
  for (const x of list) {
    const n = x.namn.trim() || 'En händelse';
    if (!x.namn.trim()) return 'En händelse saknar namn.';
    if (x.typ === 'vecka' && !x.dagar.length) return n + ': välj minst en veckodag.';
    if (x.typ === 'vecka' && (!x.from || !x.to)) return n + ': fyll i perioden.';
    if (x.typ === 'vecka' && x.from > x.to) return n + ': perioden slutar innan den börjar.';
    if (x.typ === 'datum' && !x.datum) return n + ': fyll i datum.';
    if (x.slut && x.slut !== '00:00' && x.slut <= x.tid) return n + ': sluttiden är före starttiden.';
  }
  return null;
}

saveBtn.onclick = async () => {
  list = list.map(x => ({ id: x.id, typ: x.typ, dagar: x.typ === 'vecka' ? x.dagar : [], from: x.typ === 'vecka' ? x.from : '', to: x.typ === 'vecka' ? x.to : '',
    datum: x.typ === 'datum' ? x.datum : '', tid: x.tid, slut: x.tid ? x.slut : '',
    namn: x.namn.replace(/\s+/g, ' ').trim(), plats: x.plats.trim(), info: x.info.trim(), pris: x.pris.trim(), anm: x.anm.trim(), for: x.for }));
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  sortera();
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try { load(await api('program_save', { list, base })); setMsg('Sparat och publicerat.', 'good'); }
  catch (x) { render(); setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  list = d.list;
  saved = state();
  base = d.base;
  if (!$('dagval').value) {
    const forsta = list.map(x => x.typ === 'vecka' ? x.from : x.datum).filter(v => v >= idag).sort()[0];
    $('dagval').value = list.some(x => x.typ === 'vecka' ? x.from <= idag && x.to >= idag : x.datum === idag) || !forsta ? idag : forsta;
  }
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('program').then(load).catch(x => { $('vecka').innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
