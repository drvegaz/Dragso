<?php
// Modulen "aktiviteter": korten på sidan Upplev. Sparas och publiceras direkt. Körs via cms/page.php, som redan har
// kontrollerat inloggningen. Två listor: de stora överst och alla aktiviteter (med ämne för filtret).
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Aktiviteter – <?= h(config()['site_name']) ?></title>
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
  .card{background:#fff;border:1px solid #E4E0D9;padding:14px 18px 16px;display:grid;grid-template-columns:96px minmax(0,1fr);gap:10px 16px}
  .card.ny{border-color:#2563EB;box-shadow:0 0 0 1px #2563EB}
  .bild{width:96px;height:72px;background:#EEE9E1 center/cover no-repeat;display:grid;place-items:center;color:#6B7280;font-size:12px;text-align:center;line-height:1.2;padding:4px}
  .falt{display:grid;gap:10px}
  .top{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px}
  .top .no{font-weight:700;font-size:16px}
  .top .when{color:#6B7280;font-size:14px}
  .tools{display:flex;gap:4px;margin-left:auto}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],select{height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  .g{display:grid;gap:10px 12px}
  .g2{grid-template-columns:2fr 1fr}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .btn.sm{height:34px;min-width:36px;padding:0 10px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:20px;text-align:center;color:#6B7280;margin:0}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08)}
  .save div{max-width:960px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
  @media (max-width:640px){.card{grid-template-columns:1fr}.g2{grid-template-columns:1fr}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Aktiviteter</strong><a href="<?= h(edit_url('aktiviteter.php')) ?>">← Till sidan Upplev</a></div></header>
<main>
  <div>
    <h1>Aktiviteter</h1>
    <p class="lead">Korten på sidan <em>Upplev</em>. Här lägger du till, tar bort och flyttar kort, och väljer vilken sida varje kort leder till. Namn, pris och text kan du också ändra direkt på sidan, och där byter du bilden (utan egen bild visar kortet en bild från sidan det leder till). Ändringarna syns på webbplatsen när du sparar. Nya texter översätts under <strong>Språk</strong>.</p>
  </div>
  <h2>Stora överst</h2>
  <p class="hint" style="margin-top:-10px">De stora korten högst upp på sidan. Tre ser bäst ut.</p>
  <div id="top" class="g"></div>
  <div class="bar"><button class="btn" type="button" data-ny="top">+ Stort kort</button></div>
  <h2>Alla aktiviteter</h2>
  <p class="hint" style="margin-top:-10px">Listan med filtret (På vattnet, På land, Fiske, För barnen). Ämnet bestämmer under vilket filter kortet visas.</p>
  <div id="all" class="g"></div>
  <div class="bar"><button class="btn" type="button" data-ny="all">+ Aktivitet</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const MAX = { top: 6, all: 40 };
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (id) => document.getElementById(id);
const msg = $('msg'), saveBtn = $('save'), undoBtn = $('undo');
let L = { top: [], all: [] }, sidor = [], amnen = [], saved = '', base = '', nyId = null;

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}

const state = () => JSON.stringify(L);
const dirty = () => state() !== saved;
function setMsg(text, cls = '') { msg.textContent = text; msg.className = 'msg ' + cls; }
function updateBar() {
  saveBtn.disabled = undoBtn.disabled = !dirty();
  document.querySelectorAll('[data-ny]').forEach(b => b.disabled = L[b.dataset.ny].length >= MAX[b.dataset.ny]);
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
}
const sidnamn = (p) => (sidor.find(s => s[0] === p) || [, p ? p + ' (finns inte)' : 'ingen sida vald'])[1];

function card(lista, x, i) {
  const n = L[lista].length;
  const falt = (k, label, max, ph) => `<div><label for="${lista}${k}${i}">${label}</label><input id="${lista}${k}${i}" type="text" data-k="${k}" maxlength="${max}" value="${esc(x[k])}" placeholder="${esc(ph)}"></div>`;
  const bild = x.image ? `<div class="bild" style="background-image:url('../${esc(x.image)}')" role="img" aria-label="${esc(x.imageAlt || '')}"></div>`
    : '<div class="bild">Bild från sidan</div>';
  return `<section class="card${x.id === nyId ? ' ny' : ''}" data-l="${lista}" data-i="${i}">
    ${bild}
    <div class="falt">
      <div class="top"><span class="no">${esc(x.name || 'Ny aktivitet')}</span><span class="when">→ ${esc(sidnamn(x.page))}</span>
        <div class="tools"><button class="btn sm" type="button" data-m="upp" title="Flytta upp"${i === 0 ? ' disabled' : ''}>↑</button>
          <button class="btn sm" type="button" data-m="ner" title="Flytta ner"${i === n - 1 ? ' disabled' : ''}>↓</button>
          <button class="btn sm del" type="button" data-m="del">Ta bort</button></div></div>
      <div class="g g2">${falt('name', 'Namn', 80, 'Till exempel Kajak')}${lista === 'top' ? falt('tag', 'Liten rubrik ovanför', 80, 'Till exempel Året runt · upp till 11 pers') : falt('value', 'Pris (kort)', 40, 'Till exempel 90 kr/tim eller gratis för gäster')}</div>
      ${falt('text', 'Text', 300, 'En mening om aktiviteten')}
      <div class="g g2"><div><label for="${lista}p${i}">Leder till sidan</label><select id="${lista}p${i}" data-k="page"><option value="">Välj en sida…</option>${sidor.map(([v, l]) => `<option value="${esc(v)}"${v === x.page ? ' selected' : ''}>${esc(l)}</option>`).join('')}</select></div>
        ${lista === 'all' ? `<div><label for="${lista}t${i}">Ämne</label><select id="${lista}t${i}" data-k="topic">${amnen.map(([v, l]) => `<option value="${esc(v)}"${v === x.topic ? ' selected' : ''}>${esc(l)}</option>`).join('')}</select></div>` : '<div></div>'}</div>
    </div>
  </section>`;
}

function render() {
  for (const lista of ['top', 'all']) {
    $(lista).innerHTML = L[lista].length ? L[lista].map((x, i) => card(lista, x, i)).join('')
      : `<p class="empty">Inga kort. Tryck <strong>${lista === 'top' ? '+ Stort kort' : '+ Aktivitet'}</strong>.</p>`;
  }
  updateBar();
}

function bind(root) {
  root.addEventListener('input', (e) => {
    const c = e.target.closest('[data-i]'); if (!c) return;
    const x = L[c.dataset.l][+c.dataset.i], k = e.target.dataset.k;
    if (['name', 'tag', 'value', 'text'].includes(k)) { x[k] = e.target.value; if (k === 'name') c.querySelector('.no').textContent = x.name || 'Ny aktivitet'; updateBar(); }
  });
  root.addEventListener('change', (e) => {
    const c = e.target.closest('[data-i]'); if (!c) return;
    const x = L[c.dataset.l][+c.dataset.i], k = e.target.dataset.k;
    if (k === 'page' || k === 'topic') { x[k] = e.target.value; c.querySelector('.when').textContent = '→ ' + sidnamn(x.page); updateBar(); }
  });
  root.addEventListener('click', (e) => {
    const b = e.target.closest('button[data-m]'), c = e.target.closest('[data-i]'); if (!b || !c) return;
    const l = L[c.dataset.l], i = +c.dataset.i, x = l[i];
    if (b.dataset.m === 'del') { if (!confirm('Ta bort "' + (x.name || 'kortet') + '" från sidan Upplev?\n\nSidan det leder till finns kvar.')) return; l.splice(i, 1); }
    else { const j = b.dataset.m === 'upp' ? i - 1 : i + 1; [l[i], l[j]] = [l[j], l[i]]; }
    render();
    if (b.dataset.m !== 'del') document.querySelector(`[data-l="${c.dataset.l}"][data-i="${b.dataset.m === 'upp' ? i - 1 : i + 1}"] [data-m="${b.dataset.m}"]`)?.focus();
  });
}
bind($('top')); bind($('all'));

const slug = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 30) || 'aktivitet';
function nyttId(lista, namn) {
  let id = slug(namn), n = 2;
  while (L[lista].some(x => x.id === id)) id = slug(namn) + '-' + n++;
  return id;
}
document.querySelectorAll('[data-ny]').forEach(b => b.onclick = () => {
  const lista = b.dataset.ny;
  // image/imageAlt tomma: då går bilden att lägga till genom att klicka på kortet på sidan (redigeraren byter bara fält som finns).
  const x = lista === 'top' ? { id: '', page: '', tag: '', name: '', text: '', image: '', imageAlt: '' } : { id: '', page: '', topic: (amnen[0] || [''])[0], name: '', value: '', text: '', image: '', imageAlt: '' };
  x.id = nyId = nyttId(lista, 'ny-' + Date.now().toString(36));
  L[lista].push(x);
  render();
  $(lista).querySelector('.card:last-child input[type=text]').focus();
});

undoBtn.onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  L = JSON.parse(saved);
  render();
};

function problem() {
  for (const lista of ['top', 'all']) for (const x of L[lista]) {
    const n = x.name.trim() || 'Ett kort';
    if (!x.name.trim()) return 'Ett kort saknar namn.';
    if (!x.page) return n + ': välj vilken sida kortet leder till.';
  }
  return null;
}

saveBtn.onclick = async () => {
  for (const lista of ['top', 'all']) L[lista].forEach(x => {
    for (const k of ['name', 'tag', 'value', 'text']) if (k in x) x[k] = x[k].replace(/\s+/g, ' ').trim();
    // Nya kort får ett id efter namnet (översättningarna följer det).
    if (/^ny-/.test(x.id)) { const gammalt = x.id; x.id = ''; x.id = nyttId(lista, x.name); if (nyId === gammalt) nyId = x.id; }
  });
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try { load(await api('aktiviteter_save', { top: L.top, all: L.all, base })); setMsg('Sparat och publicerat.', 'good'); }
  catch (x) { render(); setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  L = { top: d.top, all: d.all };
  if (d.sidor) sidor = d.sidor;
  if (d.amnen) amnen = d.amnen;
  saved = state();
  base = d.base;
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('aktiviteter').then(load).catch(x => { $('all').innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
