<?php
// Modulen "oppettider": ordinarie öppettider, säsonger och avvikande öppettider (site.json → hours, hoursSeasons,
// hoursExceptions).
// Sparas och publiceras direkt. Körs via cms/page.php, som redan har kontrollerat inloggningen.
// hours_extras = false i config (2.6): inga säsonger och inga val per grupp, för webbplatser som inte ritar dem.
$extras = (bool)config()['hours_extras'];
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Öppettider – <?= h(config()['site_name']) ?></title>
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
  h2{font-size:19px;margin:16px 0 0}
  .lead{color:#6B7280;margin:4px 0 0}
  .card{background:#fff;border:1px solid #E4E0D9;padding:16px 20px 20px}
  .card.off .preview{opacity:.45}
  .groups{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px}
  .top{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin:0 0 12px}
  .top .no{font-weight:700}
  .tools{display:flex;gap:4px;margin-left:auto}
  .check{display:flex;gap:8px;align-items:center;font-weight:600;cursor:pointer}
  .check input{width:18px;height:18px;accent-color:#2563EB}
  .gopts{display:grid;gap:6px;margin:0 0 12px}
  .gopts .check{font-weight:500;font-size:14px}
  .card.closed .rows{opacity:.5}
  .badge{font-size:12px;font-weight:600;padding:2px 8px;border-radius:999px}
  .st-on{background:#DCFCE7;color:#166534}.st-wait{background:#FEF3C7;color:#92400E}.st-off{background:#F3F4F6;color:#6B7280}.st-week{background:#DBEAFE;color:#1E40AF}
  .preview{background:#F5F3EF;color:#404040;border:1px solid #E4E0D9;padding:10px 16px;font-weight:500;line-height:1.4;margin:8px 0 0}
  .preview a{color:var(--accent);font-weight:700}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],input[type=date],input[type=datetime-local],textarea{width:100%;height:40px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff}
  textarea{height:auto;min-height:60px;padding:8px 10px;resize:vertical}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;margin:12px 0 0}
  .rows{display:grid;gap:6px;margin:0 0 8px}
  .r{display:grid;grid-template-columns:1fr 1fr 38px;gap:6px;align-items:center}
  .r.head{font-size:13px;color:#6B7280;font-weight:600}
  .r .x{width:38px;padding:0;color:#B91C1C}
  .hint{color:#6B7280;font-size:13px;margin:8px 0 0}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  .btn.sm{height:32px;font-size:14px}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:24px;text-align:center;color:#6B7280}
  .bannerbox{margin:14px 0 0;padding:12px 14px;background:#FAFAF9;border:1px solid #F3F4F6}
  .season{display:grid;gap:12px}
  .season .groups{grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}
  .season .groups .card{background:#FAFAF9}
  .period{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:end}
  .period select{height:40px;padding:0 8px;border:1px solid #CFC9BF;font:inherit;background:#fff}
  .period .dash{padding-bottom:8px}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08)}
  .save div{max-width:860px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
  @media (max-width:560px){.grid{grid-template-columns:1fr}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Öppettider</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Öppettider</h1>
<?php if ($extras): ?>
    <p class="lead">Ordinarie öppettider, säsonger och avvikelser, till exempel helgdagar och lov. Ändringarna syns på webbplatsen så fort du sparar.</p>
  </div>
  <h2>Ordinarie öppettider</h2>
  <p class="lead" style="margin:0">Gäller när ingen säsong gäller. Varje grupp är en kolumn, till exempel Receptionen, Restaurangen eller Bastuflotten. Stängt just nu: gruppen visar en text (t.ex. Öppnar igen i maj) i stället för tiderna, som ligger kvar tills du öppnar igen.</p>
<?php else: ?>
    <p class="lead">Ordinarie öppettider och avvikelser, till exempel helgdagar och lov. Ändringarna syns på webbplatsen så fort du sparar.</p>
  </div>
  <h2>Ordinarie öppettider</h2>
  <p class="lead" style="margin:0">Varje grupp är en kolumn med en rubrik och sina tider.</p>
<?php endif ?>
  <div class="groups" id="groups" data-s="-1"><p class="empty">Hämtar…</p></div>
  <div><button class="btn" type="button" id="addGroup">+ Ny grupp</button></div>

<?php if ($extras): ?>
  <h2>Säsonger</h2>
  <p class="lead" style="margin:0">Under en säsong visas dess tider i stället för de ordinarie. Datumen gäller varje år, och en säsong kan gå över nyår. Gäller flera säsonger samma dag används den som står först.</p>
  <div id="seasons"><p class="empty">Hämtar…</p></div>
  <div><button class="btn" type="button" id="addSeason">+ Ny säsong</button></div>
<?php else: ?>
  <div id="seasons" hidden></div><button id="addSeason" type="button" hidden></button>
<?php endif ?>

  <h2>Avvikande öppettider</h2>
  <p class="lead" style="margin:0">Avvikelserna visas vid öppettiderna den vecka (måndag–söndag) som dagarna infaller, så länge de är publicerade. Kryssa i <em>Visa som banner</em> för att också visa dem överst på alla sidor.</p>
  <div id="list"><p class="empty">Hämtar…</p></div>
  <div><button class="btn" type="button" id="add">+ Ny avvikelse</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const EXTRAS = <?= json_encode($extras) ?>;
const MAX = 20, GROUPS_MAX = 8, ROWS_MAX = 10, DAYS_MAX = 21, SEASONS_MAX = 8;
const MONTHS = ['januari', 'februari', 'mars', 'april', 'maj', 'juni', 'juli', 'augusti', 'september', 'oktober', 'november', 'december'];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pad = (n) => String(n).padStart(2, '0');
const toLocal = (iso) => { if (!iso) return ''; const d = new Date(iso); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`; };
const fromLocal = (v) => v ? new Date(v).toISOString() : '';
const groupsEl = document.getElementById('groups'), listEl = document.getElementById('list'), msg = document.getElementById('msg');
const saveBtn = document.getElementById('save'), undoBtn = document.getElementById('undo'), addBtn = document.getElementById('add'), addGroupBtn = document.getElementById('addGroup');
const seasonsEl = document.getElementById('seasons'), addSeasonBtn = document.getElementById('addSeason');
let hours = [], list = [], seasons = [], saved = '', base = '';

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}

// Samma regler som webbplatsen: tomt slut = dagen efter sista avvikande dagen.
const lastDay = (x) => x.days.map(d => d.date).filter(Boolean).sort().pop();
const endOf = (x) => x.end ? Date.parse(x.end) : (lastDay(x) ? new Date(lastDay(x) + 'T00:00:00').getTime() + 86400000 : Infinity);
// Samma format som webbplatsen: "fre 30 okt".
const shortDate = (iso) => { const d = new Date(iso + 'T12:00:00'); return ['sön', 'mån', 'tis', 'ons', 'tor', 'fre', 'lör'][d.getDay()] + ' ' + d.getDate() + ' ' + ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'][d.getMonth()]; };
const defaultBanner = (x) => (x.title || 'Avvikande öppettider') + ': ' + x.days.filter(d => d.date).map(d => shortDate(d.date) + ' ' + d.time).join(', ');
function status(x) {
  const now = Date.now();
  if (!x.enabled) return ['Inaktiv', 'off'];
  if (x.start && Date.parse(x.start) > now) return ['Schemalagd', 'wait'];
  if (endOf(x) <= now) return ['Utgången', 'off'];
  return ['Publicerad', 'on'];
}
// Visas den i sidfoten den här veckan?
function thisWeek(x) {
  const d = new Date(); d.setHours(0, 0, 0, 0); d.setDate(d.getDate() - (d.getDay() + 6) % 7);
  const from = d.getTime(), to = from + 7 * 86400000;
  return x.days.some(day => { const t = new Date(day.date + 'T12:00:00').getTime(); return t >= from && t < to; });
}

// Säsongerna: samma regler som webbplatsen (tider.php). from/to = 'MM-DD', from > to går över nyår.
const md = (d) => `${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const inPeriod = (s, m) => s.from <= s.to ? (m >= s.from && m <= s.to) : (m >= s.from || m <= s.to);
const periodText = (s) => { const f = s.from.split('-'), t = s.to.split('-'); return `${+f[1]} ${MONTHS[+f[0] - 1]}–${+t[1]} ${MONTHS[+t[0] - 1]}`; };
const currentSeason = () => seasons.findIndex(s => inPeriod(s, md(new Date())));

const state = () => JSON.stringify({ hours, list, seasons });
const dirty = () => state() !== saved;
function setMsg(text, cls = '') { msg.textContent = text; msg.className = 'msg ' + cls; }
function updateBar() {
  saveBtn.disabled = undoBtn.disabled = !dirty();
  addBtn.disabled = list.length >= MAX;
  addGroupBtn.disabled = hours.length >= GROUPS_MAX;
  addSeasonBtn.disabled = seasons.length >= SEASONS_MAX;
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
}

// Grupperna i de ordinarie tiderna (s = -1) och i en säsong (s = säsongens index) ritas och ändras på samma sätt.
const groupsOf = (s) => s < 0 ? hours : seasons[s].groups;
// Gruppens fasta namn (1.26): key, eller rubriken som namn. Samma regel som oppet_nyckel() i tider.php. Samma namn i de
// ordinarie tiderna och i säsongerna = samma grupp: valen nedan (sidfot, stängt) gäller den överallt.
const hoursKey = (t) => (t || '').toLowerCase().replace(/[åä]/g, 'a').replace(/ö/g, 'o').replace(/é/g, 'e').replace(/ü/g, 'u')
  .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 30).replace(/-+$/, '') || 'grupp';
const keyOf = (g) => g.key || hoursKey(g.title);
const allGroups = () => [hours, ...seasons.map(x => x.groups)];
// Ge grupperna i en lista ett namn var (samma rubrik två gånger i samma lista får -2).
function giveKeys(gs) {
  const used = new Set(gs.filter(g => g.key).map(g => g.key));
  for (const g of gs) if (!g.key) { let k = hoursKey(g.title), n = 2; while (used.has(k)) k = hoursKey(g.title).slice(0, 27) + '-' + n++; g.key = k; used.add(k); }
}
function groupsHtml(gs, s) {
  return gs.map((g, i) => `<section class="card${g.stangt ? ' closed' : ''}" data-g="${i}">
    <label for="gt${s}_${i}">Rubrik</label>
    <input id="gt${s}_${i}" type="text" data-k="title" maxlength="80" value="${esc(g.title)}" placeholder="Receptionen" style="margin:0 0 12px">
    ${EXTRAS ? `<div class="gopts">
      <label class="check"><input type="checkbox" data-k="sidfot" ${g.sidfot === false ? '' : 'checked'}> Visa i sidfoten och på startsidan</label>
      <label class="check"><input type="checkbox" data-k="stangt" ${g.stangt ? 'checked' : ''}> Stängt just nu</label>
      ${g.stangt ? `<input type="text" data-k="stangtText" maxlength="120" value="${esc(g.stangtText || '')}" placeholder="Öppnar igen i maj" aria-label="Text när det är stängt (kan vara tom)">` : ''}
    </div>` : ''}
    <div class="rows">
      <div class="r head"><span>Dag eller vad</span><span>Tid</span><span></span></div>
      ${g.rows.map((r, n) => `<div class="r" data-r="${n}">
        <input type="text" data-c="0" maxlength="40" value="${esc(r[0])}" aria-label="Dag eller vad, rad ${n + 1}" placeholder="Måndag eller Incheckning">
        <input type="text" data-c="1" maxlength="60" value="${esc(r[1])}" aria-label="Tid, rad ${n + 1}" placeholder="08:30–16:00">
        <button class="btn x" type="button" data-m="delrow" aria-label="Ta bort rad ${n + 1}" ${g.rows.length < 2 ? 'disabled' : ''}>✕</button></div>`).join('')}
    </div>
    <div class="top" style="margin:0">
      <button class="btn sm" type="button" data-m="addrow" ${g.rows.length >= ROWS_MAX ? 'disabled' : ''}>+ Rad</button>
      <div class="tools"><button class="btn sm del" type="button" data-m="delgroup" ${gs.length < 2 ? 'disabled' : ''}>Ta bort gruppen</button></div>
    </div>
  </section>`).join('');
}
function renderGroups() { groupsEl.innerHTML = groupsHtml(hours, -1); }

function renderSeasons() {
  const now = currentSeason();
  const opts = (n, sel, names) => Array.from({ length: n }, (_, k) => `<option value="${pad(k + 1)}"${pad(k + 1) === sel ? ' selected' : ''}>${names ? names[k] : k + 1}</option>`).join('');
  seasonsEl.innerHTML = seasons.length ? seasons.map((x, i) => {
    const [fm, fd] = x.from.split('-'), [tm, td] = x.to.split('-');
    const badge = i === now ? '<span class="badge st-on">Gäller nu</span>' : `<span class="badge st-off">${esc(periodText(x))}</span>`;
    return `<section class="card season" data-i="${i}" style="margin-bottom:16px">
      <div class="top" style="margin:0">
        <span class="no">Säsong ${i + 1}</span>${badge}
        <div class="tools">
          <button class="btn" type="button" data-m="up" aria-label="Flytta upp" ${i === 0 ? 'disabled' : ''}>↑</button>
          <button class="btn" type="button" data-m="down" aria-label="Flytta ner" ${i === seasons.length - 1 ? 'disabled' : ''}>↓</button>
          <button class="btn del" type="button" data-m="del">Ta bort</button>
        </div>
      </div>
      <div><label for="sn${i}">Namn</label><input id="sn${i}" type="text" data-k="title" maxlength="80" value="${esc(x.title)}" placeholder="Till exempel Högsäsong"></div>
      <div class="period">
        <div><label for="sfd${i}">Från</label><select id="sfd${i}" data-p="from" data-part="d" aria-label="Från dag">${opts(31, fd)}</select>
          <select data-p="from" data-part="m" aria-label="Från månad">${opts(12, fm, MONTHS)}</select></div>
        <span class="dash">–</span>
        <div><label for="std${i}">Till och med</label><select id="std${i}" data-p="to" data-part="d" aria-label="Till dag">${opts(31, td)}</select>
          <select data-p="to" data-part="m" aria-label="Till månad">${opts(12, tm, MONTHS)}</select></div>
      </div>
      <div class="groups" data-s="${i}">${groupsHtml(x.groups, i)}</div>
      <div><button class="btn sm" type="button" data-m="addgroup" ${x.groups.length >= GROUPS_MAX ? 'disabled' : ''}>+ Ny grupp</button></div>
    </section>`;
  }).join('') : '<p class="empty">Inga säsonger. De ordinarie tiderna gäller hela året. Tryck <strong>+ Ny säsong</strong> för att lägga till, till exempel högsäsong.</p>';
}

function renderList() {
  listEl.innerHTML = list.length ? list.map((x, i) => {
    const [st, cls] = status(x);
    const week = cls === 'on' && thisWeek(x);
    return `<section class="card${cls === 'on' ? '' : ' off'}" data-i="${i}" style="margin-bottom:16px">
      <div class="top">
        <span class="no">Avvikelse ${i + 1}</span>
        <label class="check"><input type="checkbox" data-k="enabled" ${x.enabled ? 'checked' : ''}> Aktiv</label>
        <span class="badge st-${cls}">${st}</span><span class="badge st-week" ${week ? '' : 'hidden'}>Visas vid öppettiderna nu</span>
        <div class="tools">
          <button class="btn" type="button" data-m="up" aria-label="Flytta upp" ${i === 0 ? 'disabled' : ''}>↑</button>
          <button class="btn" type="button" data-m="down" aria-label="Flytta ner" ${i === list.length - 1 ? 'disabled' : ''}>↓</button>
          <button class="btn del" type="button" data-m="del">Ta bort</button>
        </div>
      </div>
      <label for="t${i}">Rubrik</label>
      <input id="t${i}" type="text" data-k="title" maxlength="80" value="${esc(x.title)}" placeholder="Till exempel Allhelgonahelgen" style="margin:0 0 12px">
      <div class="rows">
        <div class="r head"><span>Datum</span><span>Tid eller Stängt</span><span></span></div>
        ${x.days.map((d, n) => `<div class="r" data-d="${n}">
          <input type="date" data-c="date" value="${esc(d.date)}" aria-label="Datum, dag ${n + 1}">
          <input type="text" data-c="time" maxlength="60" value="${esc(d.time)}" aria-label="Tid, dag ${n + 1}" placeholder="Stängt eller 08:30–12:00">
          <button class="btn x" type="button" data-m="delday" aria-label="Ta bort dag ${n + 1}" ${x.days.length < 2 ? 'disabled' : ''}>✕</button></div>`).join('')}
      </div>
      <button class="btn sm" type="button" data-m="addday" ${x.days.length >= DAYS_MAX ? 'disabled' : ''}>+ Dag</button>
      <div class="grid">
        <div><label for="s${i}">Publiceras</label><input id="s${i}" type="datetime-local" data-k="start" value="${toLocal(x.start)}"></div>
        <div><label for="e${i}">Avpubliceras</label><input id="e${i}" type="datetime-local" data-k="end" value="${toLocal(x.end)}"></div>
      </div>
      <p class="hint">Tom publicering = direkt. Tom avpublicering = när sista dagen är slut.</p>
      <div class="bannerbox">
        <label class="check"><input type="checkbox" data-k="banner" ${x.banner ? 'checked' : ''}> Visa som banner överst på sidan</label>
        ${x.banner ? `<label for="b${i}" style="margin-top:10px">Bannertext (valfri)</label>
          <textarea id="b${i}" data-k="bannerText" maxlength="300" rows="2" placeholder="${esc(defaultBanner(x))}">${esc(x.bannerText)}</textarea>
          <div class="preview" aria-hidden="true">${esc(x.bannerText || defaultBanner(x))} <a>Se öppettider →</a></div>
          <p class="hint">Bannern visas så länge avvikelsen är publicerad. Lämnas texten tom används rubriken och dagarna.</p>` : ''}
      </div>
    </section>`;
  }).join('') : '<p class="empty">Inga avvikande öppettider. Tryck <strong>+ Ny avvikelse</strong> för att lägga till.</p>';
}

function render() { renderGroups(); renderSeasons(); renderList(); updateBar(); }

// Fälten uppdaterar datan direkt. Bara när något påverkar status eller förhandsvisning ritas kortet om (vid change),
// så att markören inte hoppar medan man skriver.
// Fält och knappar i en grupp (ordinarie eller i en säsong). Svar: true om händelsen hörde till en grupp.
function groupInput(e) {
  const card = e.target.closest('[data-g]');
  if (!card) return false;
  const g = groupsOf(+card.closest('[data-s]').dataset.s)[+card.dataset.g];
  const k = e.target.dataset.k;
  if (k === 'title') g.title = e.target.value;
  else if (k === 'sidfot' || k === 'stangt' || k === 'stangtText') {
    // Samma grupp (samma namn) i de ordinarie tiderna och i alla säsonger får samma val.
    const key = keyOf(g), v = k === 'stangtText' ? e.target.value : e.target.checked;
    for (const gs of allGroups()) for (const x of gs) if (x === g || keyOf(x) === key) x[k] = v;
    if (k !== 'stangtText') {
      const sel = `[data-s="${card.closest('[data-s]').dataset.s}"] [data-g="${card.dataset.g}"] [data-k=stangtText]`;
      render();
      if (k === 'stangt' && v) document.querySelector(sel)?.focus();
      return true;
    }
  }
  else if (e.target.dataset.c) g.rows[+e.target.closest('[data-r]').dataset.r][+e.target.dataset.c] = e.target.value;
  updateBar();
  return true;
}
function groupClick(e) {
  const b = e.target.closest('button[data-m]'), card = e.target.closest('[data-g]');
  if (!b || !card) return false;
  const gs = groupsOf(+card.closest('[data-s]').dataset.s), i = +card.dataset.g, m = b.dataset.m;
  if (m === 'addrow') gs[i].rows.push(['', '']);
  if (m === 'delrow') gs[i].rows.splice(+b.closest('[data-r]').dataset.r, 1);
  if (m === 'delgroup') { if (!confirm('Ta bort gruppen "' + gs[i].title + '"?')) return true; gs.splice(i, 1); }
  render();
  return true;
}
groupsEl.addEventListener('input', groupInput);
groupsEl.addEventListener('click', groupClick);

seasonsEl.addEventListener('input', (e) => {
  if (groupInput(e)) return;
  const card = e.target.closest('.season');
  if (!card) return;
  const x = seasons[+card.dataset.i];
  if (e.target.dataset.k === 'title') x.title = e.target.value;
  if (e.target.dataset.p) {
    const [m, d] = x[e.target.dataset.p].split('-');
    x[e.target.dataset.p] = e.target.dataset.part === 'm' ? `${e.target.value}-${d}` : `${m}-${e.target.value}`;
    renderSeasons();
  }
  updateBar();
});
seasonsEl.addEventListener('click', (e) => {
  if (groupClick(e)) return;
  const b = e.target.closest('button[data-m]'), card = e.target.closest('.season');
  if (!b || !card) return;
  const i = +card.dataset.i, m = b.dataset.m;
  if (m === 'del') { if (!confirm('Ta bort säsongen "' + (seasons[i].title || 'Säsong ' + (i + 1)) + '"?')) return; seasons.splice(i, 1); }
  else if (m === 'addgroup') seasons[i].groups.push({ title: '', rows: [['', '']] });
  else if (m === 'up' || m === 'down') { const j = m === 'up' ? i - 1 : i + 1; [seasons[i], seasons[j]] = [seasons[j], seasons[i]]; }
  render();
});
// En ny säsong börjar med en kopia av de ordinarie grupperna, så att bara tiderna behöver ändras.
addSeasonBtn.onclick = () => {
  seasons.push({ id: 's' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6), title: '', from: '06-01', to: '08-31',
    groups: JSON.parse(JSON.stringify(hours.length ? hours : [{ title: '', rows: [['', '']] }])) });
  render();
  seasonsEl.querySelector('.season:last-child input[type=text]').focus();
};
addGroupBtn.onclick = () => { hours.push({ title: '', rows: [['', '']] }); render(); groupsEl.querySelector('.card:last-child input').focus(); };

listEl.addEventListener('input', (e) => {
  const card = e.target.closest('[data-i]');
  if (!card) return;
  const x = list[+card.dataset.i], k = e.target.dataset.k, c = e.target.dataset.c;
  if (c) x.days[+e.target.closest('[data-d]').dataset.d][c] = e.target.value;
  else if (k === 'enabled' || k === 'banner') x[k] = e.target.checked;
  else if (k === 'start' || k === 'end') x[k] = fromLocal(e.target.value);
  else if (k) x[k] = e.target.value;
  if (e.target.type === 'checkbox') renderList();
  else refreshCard(card, x);
  updateBar();
});
// Status och bannerförhandsvisning utan att rita om fälten.
function refreshCard(card, x) {
  const [st, cls] = status(x);
  const badge = card.querySelector('.badge');
  badge.textContent = st;
  badge.className = 'badge st-' + cls;
  card.classList.toggle('off', cls !== 'on');
  const week = card.querySelector('.st-week');
  if (week) week.hidden = !(cls === 'on' && thisWeek(x));
  const pv = card.querySelector('.preview'), ta = card.querySelector('textarea');
  if (pv) pv.firstChild.textContent = (x.bannerText || defaultBanner(x)) + ' ';
  if (ta) ta.placeholder = defaultBanner(x);
}

listEl.addEventListener('click', (e) => {
  const b = e.target.closest('button[data-m]');
  if (!b) return;
  const i = +b.closest('[data-i]').dataset.i, m = b.dataset.m, x = list[i];
  if (m === 'del') { if (!confirm('Ta bort avvikelse ' + (i + 1) + '?')) return; list.splice(i, 1); }
  else if (m === 'addday') {
    // Nästa dag efter den sista, som förslag.
    const last = lastDay(x);
    let next = '';
    if (last) { const d = new Date(last + 'T12:00:00'); d.setDate(d.getDate() + 1); next = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; }
    x.days.push({ date: next, time: x.days[x.days.length - 1]?.time || '' });
  }
  else if (m === 'delday') x.days.splice(+b.closest('[data-d]').dataset.d, 1);
  else { const j = m === 'up' ? i - 1 : i + 1; [list[i], list[j]] = [list[j], list[i]]; }
  render();
});

addBtn.onclick = () => {
  list.push({ id: 'h' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6), title: '', days: [{ date: '', time: 'Stängt' }],
    enabled: true, start: '', end: '', banner: false, bannerText: '' });
  render();
  listEl.querySelector('.card:last-child input[type=text]').focus();
};

undoBtn.onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  ({ hours, list, seasons } = JSON.parse(saved));
  render();
};

function problem() {
  for (const [i, g] of hours.entries()) {
    const name = 'Ordinarie öppettider, grupp ' + (i + 1);
    if (!g.title) return name + ' saknar rubrik.';
    if (g.rows.some(r => !r[0] || !r[1])) return name + ' har en rad utan dag eller tid.';
  }
  for (const [i, x] of seasons.entries()) {
    const name = 'Säsong ' + (i + 1);
    if (!x.title) return name + ' saknar namn.';
    for (const [n, g] of x.groups.entries()) {
      if (!g.title) return name + ', grupp ' + (n + 1) + ' saknar rubrik.';
      if (g.rows.some(r => !r[0] || !r[1])) return name + ', grupp ' + (n + 1) + ' har en rad utan dag eller tid.';
    }
    for (const p of ['from', 'to']) {
      const [m, d] = x[p].split('-').map(Number);
      if (d > new Date(2024, m, 0).getDate()) return name + ': ' + d + ' ' + MONTHS[m - 1] + ' finns inte.';
    }
  }
  for (const [i, x] of list.entries()) {
    const name = 'Avvikelse ' + (i + 1);
    if (!x.title) return name + ' saknar rubrik.';
    if (x.days.some(d => !d.date)) return name + ' har en dag utan datum.';
    if (x.days.some(d => !d.time)) return name + ' har en dag utan tid (skriv t.ex. Stängt).';
    if (new Set(x.days.map(d => d.date)).size !== x.days.length) return name + ' har samma datum två gånger.';
    if (x.start && x.end && Date.parse(x.end) <= Date.parse(x.start)) return name + ': avpubliceringen måste vara efter publiceringen.';
  }
  return null;
}

saveBtn.onclick = async () => {
  const clean = (s) => s.replace(/\s+/g, ' ').trim();
  const cleanGroups = (gs) => {
    for (const g of gs) if (!g.key && clean(g.title)) g.title = clean(g.title);
    giveKeys(gs);
    return gs.map(g => ({ title: clean(g.title), rows: g.rows.map(r => [clean(r[0]), clean(r[1])]), key: g.key,
      ...(g.sidfot === false ? { sidfot: false } : {}), ...(g.stangt ? { stangt: true, stangtText: clean(g.stangtText || '') } : {}) }));
  };
  hours = cleanGroups(hours);
  seasons = seasons.map(x => ({ id: x.id, title: clean(x.title), from: x.from, to: x.to, groups: cleanGroups(x.groups) }));
  list = list.map(x => ({ ...x, title: clean(x.title), bannerText: clean(x.bannerText),
    days: x.days.map(d => ({ date: d.date, time: clean(d.time) })).sort((a, b) => a.date < b.date ? -1 : 1) }));
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try {
    load(await api('hours_save', { hours, exceptions: list, seasons, base }));
    setMsg('Sparat och publicerat.', 'good');
  } catch (x) { setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  hours = d.hours;
  list = d.exceptions;
  seasons = d.seasons || [];
  // Grupper från före 1.26 får sitt namn ur rubriken (sparas vid nästa Spara).
  for (const gs of allGroups()) giveKeys(gs);
  saved = state();
  base = d.base;
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
// Status (Schemalagd → Publicerad) uppdateras varje minut.
setInterval(() => { if (!listEl.contains(document.activeElement)) renderList(); }, 60000);

api('hours').then(load).catch(x => { groupsEl.innerHTML = seasonsEl.innerHTML = listEl.innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
