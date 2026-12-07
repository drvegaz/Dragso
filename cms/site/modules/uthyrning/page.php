<?php
// Modulen "uthyrning": listan på sidan Uthyrning. Sparas och publiceras direkt. Körs via cms/page.php, som redan har
// kontrollerat inloggningen.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Uthyrning – <?= h(config()['site_name']) ?></title>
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
  .lead{color:#6B7280;margin:4px 0 0}
  .bar{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center}
  .card{background:#fff;border:1px solid #E4E0D9;padding:14px 18px 16px;display:grid;gap:12px}
  .card.ny{border-color:#2563EB;box-shadow:0 0 0 1px #2563EB}
  .top{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px}
  .top .no{font-weight:700;font-size:16px}
  .top .when{color:#6B7280;font-size:14px}
  .tools{display:flex;gap:4px;margin-left:auto}
  label,.lbl{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],select,textarea{min-height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  textarea{padding:8px 10px;resize:vertical;min-height:76px}
  .g{display:grid;gap:10px 12px}
  .g2{grid-template-columns:2fr 1fr}
  .g3{grid-template-columns:repeat(3,minmax(0,1fr))}
  .hint{color:#6B7280;font-size:13px;margin:2px 0 0;font-weight:400}
  details{border-top:1px solid #EEE9E1;padding-top:10px}
  summary{cursor:pointer;font-weight:600;color:#2563EB}
  details[open] summary{margin-bottom:10px}
  .pris{display:grid;grid-template-columns:2fr 1fr 36px;gap:6px;margin-bottom:6px}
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
  @media (max-width:640px){.g2,.g3{grid-template-columns:1fr}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Uthyrning</strong><a href="<?= h(edit_url('uthyrning.php')) ?>">← Till sidan Uthyrning</a></div></header>
<main>
  <div>
    <h1>Uthyrning</h1>
    <p class="lead">Listan med allt som går att hyra på sidan <em>Uthyrning</em>. Här lägger du till, tar bort och flyttar saker, och väljer kategori, om det går att förboka och vilken sida raden leder till. Under <strong>Priser och mer</strong> ändrar du prisraderna och Bra att veta. Texterna kan du också ändra direkt på sidan, och där byter du bilden (utan egen bild visar raden en bild från sidan den leder till). Ändringarna syns på webbplatsen när du sparar. Nya texter översätts under <strong>Språk</strong>.</p>
  </div>
  <div id="lista" class="g"></div>
  <div class="bar"><button class="btn" type="button" id="ny">+ Sak att hyra</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const MAX = 30, MAX_PRIS = 12, MAX_PUNKT = 8;
const BOKA = [['ja', 'Kan förbokas'], ['maste', 'Måste förbokas'], ['nej', 'Kan inte förbokas (knappen ringer)']];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (id) => document.getElementById(id);
const msg = $('msg'), saveBtn = $('save'), undoBtn = $('undo'), lista = $('lista');
let L = [], sidor = [], kat = [], saved = '', base = '', nyId = null, oppna = new Set();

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
  $('ny').disabled = L.length >= MAX;
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
}
const sidnamn = (p) => p ? (sidor.find(s => s[0] === p) || [, p + ' (finns inte)'])[1] : 'ingen egen sida';
const opts = (lista, val) => lista.map(([v, l]) => `<option value="${esc(v)}"${v === val ? ' selected' : ''}>${esc(l)}</option>`).join('');

function card(x, i) {
  const n = L.length;
  const falt = (k, label, max, ph, hint = '') => `<div><label for="${k}${i}">${label}</label><input id="${k}${i}" type="text" data-k="${k}" maxlength="${max}" value="${esc(x[k])}" placeholder="${esc(ph)}">${hint ? `<p class="hint">${hint}</p>` : ''}</div>`;
  const priser = x.priser.map((p, j) => `<div class="pris"><input type="text" data-pris="${j}" data-del="0" maxlength="120" value="${esc(p[0])}" placeholder="Till exempel Singel, per timme" aria-label="Vad (prisrad ${j + 1})"><input type="text" data-pris="${j}" data-del="1" maxlength="80" value="${esc(p[1])}" placeholder="90 kr" aria-label="Pris (prisrad ${j + 1})"><button class="btn sm del" type="button" data-m="pris-del" data-j="${j}" title="Ta bort prisraden">×</button></div>`).join('');
  return `<section class="card${x.id === nyId ? ' ny' : ''}" data-i="${i}">
    <div class="top"><span class="no">${esc(x.name || 'Ny sak att hyra')}</span><span class="when">${esc((kat.find(k => k[0] === x.kat) || [, ''])[1])} · ${esc((BOKA.find(b => b[0] === x.bokaTyp) || [, ''])[1])} · → ${esc(sidnamn(x.page))}</span>
      <div class="tools"><button class="btn sm" type="button" data-m="upp" title="Flytta upp"${i === 0 ? ' disabled' : ''}>↑</button>
        <button class="btn sm" type="button" data-m="ner" title="Flytta ner"${i === n - 1 ? ' disabled' : ''}>↓</button>
        <button class="btn sm del" type="button" data-m="del">Ta bort</button></div></div>
    <div class="g g2">${falt('name', 'Namn', 80, 'Till exempel Kajak')}${falt('pers', 'Personer', 60, 'Till exempel 1–2')}</div>
    ${falt('text', 'Kort beskrivning', 300, 'Till exempel Sit on top, singel eller duo')}
    <div class="g g3">
      <div><label for="k${i}">Kategori (filter)</label><select id="k${i}" data-k="kat">${opts(kat, x.kat)}</select></div>
      <div><label for="b${i}">Förbokning</label><select id="b${i}" data-k="bokaTyp">${opts(BOKA, x.bokaTyp)}</select></div>
      <div><label for="p${i}">Leder till sidan</label><select id="p${i}" data-k="page"><option value="">Ingen egen sida</option>${opts(sidor, x.page)}</select></div>
    </div>
    <div class="g g3">${falt('kort', 'Pris, kort tid', 80, '90 kr/tim', 'Skriv – om det saknas.')}${falt('heldag', 'Pris, heldag', 80, '300 kr', 'Skriv – om det saknas.')}${falt('boka', 'Text i kolumnen Boka', 120, 'Heldag kan förbokas')}</div>
    <details${oppna.has(x.id) ? ' open' : ''} data-id="${esc(x.id)}"><summary>Priser och mer</summary>
      <div class="g">
        <div><label for="om${i}">Om (när raden är utfälld)</label><textarea id="om${i}" data-k="om" maxlength="2000">${esc(x.om)}</textarea></div>
        <div><label for="pu${i}">Bra att veta</label><textarea id="pu${i}" data-k="punkter" placeholder="En punkt per rad">${esc(x.punkter.join('\n'))}</textarea><p class="hint">En punkt per rad, högst ${MAX_PUNKT}.</p></div>
        <div><span class="lbl">Priser</span>${priser || '<p class="hint">Inga prisrader.</p>'}<button class="btn sm" type="button" data-m="pris-ny"${x.priser.length >= MAX_PRIS ? ' disabled' : ''}>+ Prisrad</button></div>
        <div class="g g2">${falt('knapp', 'Text på knappen', 80, x.bokaTyp === 'nej' ? 'Ring och fråga' : 'Förboka heldag', x.bokaTyp === 'nej' ? 'Knappen ringer receptionen.' : 'Knappen öppnar ett mejl med förbokningen i ämnet.')}${falt('sidtext', 'Länk till sidan (valfri)', 120, 'Till exempel Läs mer om motorbåten', 'Tom = ingen länk.')}</div>
      </div>
    </details>
  </section>`;
}

function render() {
  lista.innerHTML = L.length ? L.map(card).join('') : '<p class="empty">Inget att hyra. Tryck <strong>+ Sak att hyra</strong>.</p>';
  updateBar();
}
const rubrik = (c, x) => {
  c.querySelector('.no').textContent = x.name || 'Ny sak att hyra';
  c.querySelector('.when').textContent = `${(kat.find(k => k[0] === x.kat) || [, ''])[1]} · ${(BOKA.find(b => b[0] === x.bokaTyp) || [, ''])[1]} · → ${sidnamn(x.page)}`;
};

lista.addEventListener('input', (e) => {
  const c = e.target.closest('[data-i]'); if (!c) return;
  const x = L[+c.dataset.i], t = e.target, k = t.dataset.k;
  if (t.dataset.pris !== undefined) x.priser[+t.dataset.pris][+t.dataset.del] = t.value;
  else if (k === 'punkter') x.punkter = t.value.split('\n');
  else if (k && t.tagName !== 'SELECT') x[k] = t.value;
  else return;
  if (k === 'name') rubrik(c, x);
  updateBar();
});
lista.addEventListener('change', (e) => {
  const c = e.target.closest('[data-i]'); if (!c || e.target.tagName !== 'SELECT') return;
  const x = L[+c.dataset.i]; x[e.target.dataset.k] = e.target.value;
  if (e.target.dataset.k === 'bokaTyp') { render(); return; }
  rubrik(c, x); updateBar();
});
lista.addEventListener('toggle', (e) => {
  const d = e.target; if (d.tagName !== 'DETAILS') return;
  d.open ? oppna.add(d.dataset.id) : oppna.delete(d.dataset.id);
}, true);
lista.addEventListener('click', (e) => {
  const b = e.target.closest('button[data-m]'), c = e.target.closest('[data-i]'); if (!b || !c) return;
  const i = +c.dataset.i, x = L[i], m = b.dataset.m;
  if (m === 'pris-ny') { x.priser.push(['', '']); render(); document.querySelector(`[data-i="${i}"] .pris:last-of-type input`)?.focus(); return; }
  if (m === 'pris-del') { x.priser.splice(+b.dataset.j, 1); render(); return; }
  if (m === 'del') { if (!confirm('Ta bort "' + (x.name || 'raden') + '" från sidan Uthyrning?\n\nSidan den leder till finns kvar.')) return; L.splice(i, 1); render(); return; }
  const j = m === 'upp' ? i - 1 : i + 1; [L[i], L[j]] = [L[j], L[i]];
  render();
  document.querySelector(`[data-i="${j}"] [data-m="${m}"]`)?.focus();
});

const slug = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 30) || 'hyra';
function nyttId(namn) {
  let id = slug(namn), n = 2;
  while (L.some(x => x.id === id)) id = slug(namn) + '-' + n++;
  return id;
}
$('ny').onclick = () => {
  const x = { id: '', kat: (kat[0] || [''])[0], page: '', bokaTyp: 'ja', name: '', text: '', pers: '', kort: '–', heldag: '–',
    boka: 'Kan förbokas', om: '', punkter: [], priser: [['', '']], knapp: 'Förboka', image: '', imageAlt: '' };
  x.id = nyId = nyttId('ny-' + Date.now().toString(36));
  oppna.add(x.id);
  L.push(x);
  render();
  lista.querySelector('.card:last-child input[type=text]').focus();
};

undoBtn.onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  L = JSON.parse(saved);
  render();
};

function stada() {
  const ren = (s) => String(s ?? '').replace(/\s+/g, ' ').trim();
  L.forEach(x => {
    for (const k of ['name', 'text', 'pers', 'kort', 'heldag', 'boka', 'knapp', 'sidtext']) if (k in x) x[k] = ren(x[k]);
    x.om = String(x.om).trim();
    if (!x.kort) x.kort = '–';
    if (!x.heldag) x.heldag = '–';
    if ('sidtext' in x && !x.sidtext) delete x.sidtext;
    x.punkter = x.punkter.map(ren).filter(Boolean);
    x.priser = x.priser.map(p => [ren(p[0]), ren(p[1])]).filter(p => p[0] || p[1]);
    // Nya rader får ett id efter namnet (översättningarna följer det).
    if (/^ny-/.test(x.id)) { const gammalt = x.id; x.id = ''; x.id = nyttId(x.name); if (nyId === gammalt) nyId = x.id; if (oppna.delete(gammalt)) oppna.add(x.id); }
  });
}
function problem() {
  for (const x of L) {
    const n = x.name || 'En rad';
    if (!x.name) return 'En rad saknar namn.';
    if (x.punkter.length > MAX_PUNKT) return n + `: högst ${MAX_PUNKT} punkter under Bra att veta.`;
    if (x.priser.some(p => !p[0])) return n + ': en prisrad saknar text.';
  }
  return null;
}

saveBtn.onclick = async () => {
  stada();
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try { load(await api('uthyrning_save', { items: L, base })); setMsg('Sparat och publicerat.', 'good'); }
  catch (x) { render(); setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  L = d.items;
  L.forEach(x => { x.punkter ||= []; x.priser ||= []; });
  if (d.sidor) sidor = d.sidor;
  if (d.kat) kat = d.kat;
  saved = state();
  base = d.base;
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('uthyrning').then(load).catch(x => { lista.innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
