<?php
// Modulen "tidtabeller": skärgårdsbåtarnas tidtabeller (site.json → tidtabeller). Sparas och publiceras direkt. Körs
// via cms/page.php, som redan har kontrollerat inloggningen. Varje tabell är ett rutnät som ett kalkylark: hållplatser
// nedåt, turer åt sidan. Klistra in från Excel i en ruta så fylls rutnätet därifrån. Rutorna märkta (KTK)/(TK) och
// (KTD)/(TD) blir Nästa båt på På plats (samma regler som includes/tidtabeller.php).
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Tidtabeller – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico" sizes="48x48">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff;position:sticky;top:0;z-index:20}
  header div{max-width:1200px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:1200px;margin:0 auto;padding:24px 16px 120px;display:grid;gap:16px}
  h1{font-size:24px;margin:0}
  h2{font-size:17px;margin:6px 0 0}
  .lead{color:#6B7280;margin:4px 0 0;max-width:860px}
  .bar{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center}
  .card{background:#fff;border:1px solid #E4E0D9;padding:14px 18px 18px;display:grid;gap:12px;min-width:0}
  .card.slut .when{color:#B45309}
  .top{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px}
  .top .no{font-weight:700;font-size:17px}
  .top .when{color:#6B7280;font-size:14px}
  .tools{display:flex;flex-wrap:wrap;gap:4px;margin-left:auto}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],input[type=date],select,textarea{height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  textarea{height:auto;min-height:110px;padding:8px 10px;resize:vertical}
  .g{display:grid;gap:10px 12px}
  .g3{grid-template-columns:2fr 1fr 1fr}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .btn.sm{height:30px;padding:0 9px;font-size:13px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:20px;text-align:center;color:#6B7280;margin:0}
  .rutnat{overflow-x:auto;border:1px solid #E4E0D9}
  .rutnat table{border-collapse:collapse;font-size:14px}
  .rutnat th,.rutnat td{border:1px solid #E4E0D9;padding:0;vertical-align:top;background:#fff}
  .rutnat thead th{background:#F3F4F6}
  .rutnat input,.rutnat select{border:0;height:32px;padding:0 6px;width:100%;min-width:0;background:transparent;font:inherit}
  .rutnat select{font-size:12px;color:#6B7280;height:26px;border-top:1px solid #E4E0D9}
  .rutnat .stopp{min-width:190px}
  .rutnat .tid{width:118px}
  .rutnat td.tid input{font-variant-numeric:tabular-nums}
  .rutnat input:focus,.rutnat select:focus{outline:2px solid #2563EB;outline-offset:-2px;background:#fff}
  .rutnat td.stan{background:#ECFDF5}.rutnat td.dragso{background:#EFF6FF}
  .rutnat tr.dragso-rad td.stopp input{font-weight:700}
  .rutnat .x{display:flex;gap:2px;padding:2px;justify-content:center;white-space:nowrap}
  .rutnat .x button{border:0;background:none;cursor:pointer;color:#6B7280;font-size:13px;padding:2px 5px;border-radius:4px}
  .rutnat .x button:hover{background:#F3F4F6;color:#1F2937}
  .rutnat .x button.del:hover{color:#B91C1C}
  .forklaring{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:13px;color:#4B5563}
  .forklaring span{display:inline-flex;gap:6px;align-items:center}
  .forklaring i{display:inline-block;width:14px;height:14px;border:1px solid #CFC9BF}
  .nasta{background:#fff;border:1px solid #E4E0D9;padding:14px 18px;display:grid;gap:8px}
  .nasta dl{margin:0;display:grid;gap:6px}
  .nasta dt{font-weight:700;font-size:14px}
  .nasta dd{margin:0;display:flex;flex-wrap:wrap;gap:4px}
  .nasta dd span{font-variant-numeric:tabular-nums;background:#F3F4F6;border-radius:4px;padding:2px 7px;font-size:14px}
  details.hjalp{background:#fff;border:1px solid #E4E0D9;padding:10px 18px}
  details.hjalp summary{font-weight:600;cursor:pointer}
  details.hjalp ul{margin:8px 0 4px;padding-left:20px}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08)}
  .save div{max-width:1200px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
  @media (max-width:640px){.g3{grid-template-columns:1fr 1fr}.g3>:first-child{grid-column:1/-1}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Tidtabeller</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Tidtabeller för skärgårdsbåtarna</h1>
    <p class="lead">Tabellerna visas på sidan Skärgårdstrafiken. <strong>Nästa båt</strong> på På plats och båttiderna där räknas fram ur dem: rutor märkta <b>(KTK)</b> eller <b>(TK)</b> är båtar från Dragsö till stan, <b>(KTD)</b> eller <b>(TD)</b> från stan till Dragsö. Ändringarna syns på webbplatsen när du sparar. Nya texter översätts under <strong>Språk</strong>.</p>
  </div>
  <details class="hjalp">
    <summary>Så här gör du</summary>
    <ul>
      <li><strong>Klistra in från Excel:</strong> markera rutorna i Excel (eller i Blekingetrafikens tabell), kopiera, klicka i rutan där det ska börja och klistra in. Rutnätet växer om det behövs.</li>
      <li><strong>Tab</strong> och <strong>Enter</strong> flyttar till nästa ruta, piltangenterna upp och ned flyttar mellan raderna.</li>
      <li>Skriv tiden som <b>10.30</b>. Lägg till <b>(KTK)</b> efter tiden i Dragsö-raden när båten går vidare till stan, och <b>(KTD)</b> efter tiden i stan när den går till Dragsö. Rutorna blir gröna och blå, och tiden kommer med i Nästa båt.</li>
      <li>Går en tur bara vissa dagar, välj det under turens namn (Alla dagar, Mån–fre eller Lör–sön).</li>
      <li>Nytt år: tryck <strong>Kopiera till nästa år</strong> på en tabell och ändra tiderna. Gamla tabeller kan tas bort när säsongen är slut.</li>
      <li>Hållplatser som börjar med <b>Dragsö</b> står i fetstil på webbplatsen.</li>
    </ul>
  </details>
  <section class="nasta" aria-labelledby="nasta-rubrik">
    <div class="bar"><strong id="nasta-rubrik">Nästa båt får de här tiderna:</strong><input type="date" id="dagval" style="width:auto"><span class="hint" id="dagnamn"></span></div>
    <div id="nasta"></div>
  </section>
  <div id="lista" class="g"></div>
  <div class="bar"><button class="btn" type="button" id="ny">+ Ny tidtabell</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const MAX = 12, MAX_TURER = 24, MAX_RADER = 60, MAX_PRIS = 15;
const DAGAR = { alla: 'Alla dagar', mf: 'Mån–fre', helg: 'Lör–sön' };
const MAN = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
const VECKODAG = ['söndag', 'måndag', 'tisdag', 'onsdag', 'torsdag', 'fredag', 'lördag'];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pad = (n) => String(n).padStart(2, '0');
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const idag = iso(new Date());
const $ = (id) => document.getElementById(id);
const msg = $('msg'), saveBtn = $('save'), undoBtn = $('undo');
let list = [], saved = '', base = '';
const nyttId = (p) => p + Date.now().toString(36).slice(-5) + Math.random().toString(36).slice(2, 6);

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}

// Samma regler som webbplatsen (includes/tidtabeller.php).
const STAN = ['KTK', 'TK'], DRAGSO = ['KTD', 'TD'];
function ruta(s) {
  const m = /(\d{1,2})[.:](\d{2})\s*\(\s*([A-Z]{2,3})\s*\)/.exec(s || '');
  if (!m) return null;
  const rad = STAN.includes(m[3]) ? 0 : DRAGSO.includes(m[3]) ? 1 : null;
  return rad === null ? null : [+m[1] * 60 + +m[2], rad];
}
const turGar = (tur, vd) => tur.dagar === 'mf' ? vd >= 1 && vd <= 5 : tur.dagar === 'helg' ? vd === 6 || vd === 0 : true;
function avgangar(datum) {
  const ut = [[], []], vd = new Date(datum + 'T12:00').getDay();
  for (const t of list) {
    if (!t.from || datum < t.from || datum > t.to) continue;
    t.turer.forEach((tur, k) => { if (turGar(tur, vd)) t.rader.forEach(r => { const x = ruta(r.tider[k]); if (x) ut[x[1]].push(x[0]); }); });
  }
  return ut.map(l => [...new Set(l)].sort((a, b) => a - b));
}
const hhmm = (m) => pad(Math.floor(m / 60)) + '.' + pad(m % 60);
function visaNasta() {
  const d = $('dagval').value;
  if (!d) { $('nasta').innerHTML = ''; return; }
  $('dagnamn').textContent = VECKODAG[new Date(d + 'T12:00').getDay()];
  const [stan, dragso] = avgangar(d);
  const rad = (namn, l) => `<div><dt>${namn}</dt><dd>${l.length ? l.map(m => `<span>${hhmm(m)}</span>`).join('') : '<span class="hint">Inga båtar</span>'}</dd></div>`;
  $('nasta').innerHTML = stan.length || dragso.length
    ? `<dl>${rad('Från Dragsö till stan', stan)}${rad('Från stan till Dragsö', dragso)}</dl>`
    : '<p class="hint">Inga båtar den dagen (ingen tidtabell gäller, eller inga rutor är märkta med KTK/KTD).</p>';
}
$('dagval').addEventListener('change', visaNasta);

const kort = (s) => { if (!s) return ''; const [y, m, d] = s.split('-'); return `${+d} ${MAN[+m - 1]} ${y}`; };
const slut = (t) => t.to && t.to < idag;
const markering = (s) => { const x = ruta(s); return x ? (x[1] === 0 ? 'stan' : 'dragso') : ''; };

function card(t, i) {
  const n = t.turer.length;
  return `<section class="card${slut(t) ? ' slut' : ''}" data-i="${i}">
    <div class="top"><span class="no">${esc(t.titel || 'Ny tidtabell')}</span><span class="when">${esc(kort(t.from))} – ${esc(kort(t.to))}${slut(t) ? ' · har varit (kopiera till nästa år, eller ta bort)' : ''}</span>
      <div class="tools">
        <button class="btn sm" type="button" data-m="upp" ${i === 0 ? 'disabled' : ''} title="Flytta upp">↑</button>
        <button class="btn sm" type="button" data-m="ner" ${i === list.length - 1 ? 'disabled' : ''} title="Flytta ned">↓</button>
        <button class="btn sm" type="button" data-m="nastaar" ${list.length >= MAX ? 'disabled' : ''}>Kopiera till nästa år</button>
        <button class="btn sm del" type="button" data-m="del">Ta bort</button></div></div>
    <div class="g g3">
      <div><label for="ti${i}">Rubrik</label><input id="ti${i}" type="text" data-k="titel" maxlength="80" value="${esc(t.titel)}" placeholder="Till exempel Hop-on Hop-off"></div>
      <div><label for="f${i}">Gäller från och med</label><input id="f${i}" type="date" data-k="from" value="${esc(t.from)}"></div>
      <div><label for="to${i}">Till och med</label><input id="to${i}" type="date" data-k="to" value="${esc(t.to)}"></div>
    </div>
    <div><label for="in${i}">Under rubriken (valfritt)</label><input id="in${i}" type="text" data-k="intro" maxlength="200" value="${esc(t.intro)}" placeholder="Till exempel (40 minuter)"></div>
    <div>
      <label>Tiderna</label>
      <div class="rutnat"><table>
        <thead><tr>
          <th class="stopp"><input type="text" data-k="hallplats" maxlength="40" value="${esc(t.hallplats)}" aria-label="Rubrik över hållplatserna" placeholder="Bryggstopp"></th>
          ${t.turer.map((tur, k) => `<th class="tid" data-k2="${k}">
            <input type="text" data-tur="${k}" maxlength="40" value="${esc(tur.namn)}" aria-label="Namn på tur ${k + 1}" placeholder="Tur ${k + 1}">
            <select data-turdagar="${k}" aria-label="Dagar för tur ${k + 1}">${Object.entries(DAGAR).map(([v, l]) => `<option value="${v}"${v === tur.dagar ? ' selected' : ''}>${l}</option>`).join('')}</select>
            <div class="x"><button type="button" data-tm="vanster" data-k="${k}" title="Flytta åt vänster" ${k === 0 ? 'disabled' : ''}>←</button><button type="button" data-tm="hoger" data-k="${k}" title="Flytta åt höger" ${k === n - 1 ? 'disabled' : ''}>→</button><button type="button" class="del" data-tm="del" data-k="${k}" title="Ta bort turen">✕</button></div>
          </th>`).join('')}
          <th></th>
        </tr></thead>
        <tbody>
          ${t.rader.map((r, ri) => `<tr class="${/^Dragsö/.test(r.stopp) ? 'dragso-rad' : ''}">
            <td class="stopp"><input type="text" data-stopp="${ri}" maxlength="60" value="${esc(r.stopp)}" aria-label="Hållplats ${ri + 1}" placeholder="Hållplats"></td>
            ${r.tider.map((x, k) => `<td class="tid ${markering(x)}"><input type="text" data-r="${ri}" data-c="${k}" maxlength="30" value="${esc(x)}" aria-label="${esc(r.stopp || 'Hållplats ' + (ri + 1))}, ${esc(t.turer[k].namn || 'tur ' + (k + 1))}"></td>`).join('')}
            <td><div class="x"><button type="button" data-rm="upp" data-r="${ri}" title="Flytta upp" ${ri === 0 ? 'disabled' : ''}>↑</button><button type="button" data-rm="ner" data-r="${ri}" title="Flytta ned" ${ri === t.rader.length - 1 ? 'disabled' : ''}>↓</button><button type="button" class="del" data-rm="del" data-r="${ri}" title="Ta bort hållplatsen">✕</button></div></td>
          </tr>`).join('')}
        </tbody>
      </table></div>
      <div class="bar" style="margin-top:8px">
        <button class="btn sm" type="button" data-m="nyrad" ${t.rader.length >= MAX_RADER ? 'disabled' : ''}>+ Hållplats</button>
        <button class="btn sm" type="button" data-m="nytur" ${n >= MAX_TURER ? 'disabled' : ''}>+ Tur</button>
        <span class="forklaring"><span><i style="background:#ECFDF5"></i>(KTK)/(TK): från Dragsö till stan</span><span><i style="background:#EFF6FF"></i>(KTD)/(TD): från stan till Dragsö</span></span>
      </div>
    </div>
    <div>
      <label>Priser (första raden är rubriken)</label>
      <div class="rutnat"><table><tbody>
        ${t.priser.map((p, pi) => `<tr>${p.celler.map((c, ci) => `<td class="${ci === 0 ? 'stopp' : 'tid'}"${ci === 0 ? ' style="min-width:420px"' : ''}><input type="text" data-p="${pi}" data-pc="${ci}" maxlength="160" value="${esc(c)}" aria-label="Pris rad ${pi + 1}, kolumn ${ci + 1}"${pi === 0 ? ' style="font-weight:600"' : ''}></td>`).join('')}
          <td><div class="x"><button type="button" class="del" data-pm="del" data-p="${pi}" title="Ta bort raden">✕</button></div></td></tr>`).join('')}
      </tbody></table></div>
      <div class="bar" style="margin-top:8px">
        <button class="btn sm" type="button" data-m="nypris" ${t.priser.length >= MAX_PRIS ? 'disabled' : ''}>+ Prisrad</button>
        <button class="btn sm" type="button" data-m="priskol" ${(t.priser[0]?.celler.length || 4) >= 6 ? 'disabled' : ''}>+ Kolumn</button>
        <button class="btn sm" type="button" data-m="priskolbort" ${(t.priser[0]?.celler.length || 4) <= 2 ? 'disabled' : ''}>− Kolumn</button>
      </div>
    </div>
    <div><label for="tx${i}">Text under tabellen (valfritt)</label><textarea id="tx${i}" data-k="text" maxlength="3000" placeholder="Till exempel vilken båt det är och var man kan läsa mer">${esc(t.text)}</textarea>
      <p class="hint">En rad per stycke. Länkar skrivs [text](https://…).</p></div>
  </section>`;
}

const state = () => JSON.stringify(list);
const dirty = () => state() !== saved;
function setMsg(text, cls = '') { msg.textContent = text; msg.className = 'msg ' + cls; }
function updateBar() {
  saveBtn.disabled = undoBtn.disabled = !dirty();
  $('ny').disabled = list.length >= MAX;
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
  visaNasta();
}
function render(fokus) {
  $('lista').innerHTML = list.length ? list.map(card).join('') : '<p class="empty">Inga tidtabeller än. Tryck <strong>+ Ny tidtabell</strong>.</p>';
  updateBar();
  if (fokus) { const el = document.querySelector(fokus); if (el) el.focus(); }
}
const sel = (i, r, c) => `.card[data-i="${i}"] input[data-r="${r}"][data-c="${c}"]`;

const lista = $('lista');
lista.addEventListener('input', (e) => {
  const c = e.target.closest('[data-i]'); if (!c) return;
  const t = list[+c.dataset.i], el = e.target, d = el.dataset;
  if (d.k) { t[d.k] = el.value; if (d.k === 'titel') c.querySelector('.no').textContent = t.titel || 'Ny tidtabell'; }
  else if (d.tur !== undefined) t.turer[+d.tur].namn = el.value;
  else if (d.stopp !== undefined) { t.rader[+d.stopp].stopp = el.value; el.closest('tr').classList.toggle('dragso-rad', /^Dragsö/.test(el.value)); }
  else if (d.r !== undefined) { t.rader[+d.r].tider[+d.c] = el.value; el.parentElement.className = 'tid ' + markering(el.value); }
  else if (d.p !== undefined) t.priser[+d.p].celler[+d.pc] = el.value;
  updateBar();
});
lista.addEventListener('change', (e) => {
  const c = e.target.closest('[data-i]'); if (!c) return;
  const t = list[+c.dataset.i], d = e.target.dataset;
  if (d.turdagar !== undefined) { t.turer[+d.turdagar].dagar = e.target.value; updateBar(); }
  if (d.k === 'from' || d.k === 'to') { t[d.k] = e.target.value; c.querySelector('.when').textContent = `${kort(t.from)} – ${kort(t.to)}`; updateBar(); }
});

// Tangenterna i rutnätet: Enter och pil ned = nästa rad, pil upp = raden ovanför (Tab går åt höger som vanligt).
lista.addEventListener('keydown', (e) => {
  const el = e.target, d = el.dataset, c = el.closest('[data-i]');
  if (!c || (d.r === undefined && d.stopp === undefined)) return;
  const steg = e.key === 'Enter' || e.key === 'ArrowDown' ? 1 : e.key === 'ArrowUp' ? -1 : 0;
  if (!steg) return;
  e.preventDefault();
  const r = +(d.r ?? d.stopp) + steg;
  const nasta = d.r !== undefined ? c.querySelector(`input[data-r="${r}"][data-c="${d.c}"]`) : c.querySelector(`input[data-stopp="${r}"]`);
  if (nasta) { nasta.focus(); nasta.select(); }
});

// Klistra in från Excel: tabbar mellan rutorna, radbrytning mellan raderna. Börjar i rutan man står i; hållplatskolumnen
// räknas som kolumn 0, så att en hel rad med namn och tider går att klistra in där.
lista.addEventListener('paste', (e) => {
  const el = e.target, d = el.dataset, c = el.closest('[data-i]');
  if (!c || (d.r === undefined && d.stopp === undefined)) return;
  const text = (e.clipboardData || window.clipboardData).getData('text');
  if (!/[\t\n]/.test(text.replace(/\r?\n$/, ''))) return;   // en enda ruta: vanlig inklistring
  e.preventDefault();
  const t = list[+c.dataset.i];
  const rader = text.replace(/\r/g, '').replace(/\n$/, '').split('\n').map(r => r.split('\t').map(x => x.trim()));
  const r0 = +(d.r ?? d.stopp), k0 = d.r !== undefined ? +d.c + 1 : 0;   // kolumn 0 = hållplatsen
  const bredd = Math.max(...rader.map(r => r.length));
  while (t.turer.length < Math.min(MAX_TURER, k0 + bredd - 1)) nyTur(t);
  while (t.rader.length < Math.min(MAX_RADER, r0 + rader.length)) nyRad(t);
  rader.forEach((rad, i) => {
    const r = t.rader[r0 + i]; if (!r) return;
    rad.forEach((v, j) => { const k = k0 + j; if (k === 0) r.stopp = v.slice(0, 60); else if (k - 1 < t.turer.length) r.tider[k - 1] = v.slice(0, 30); });
  });
  render();
  setMsg(`Inklistrat: ${rader.length} rader. Kontrollera och spara.`, 'warn');
});

function nyTur(t) { t.turer.push({ id: nyttId('t'), namn: 'Tur ' + (t.turer.length + 1), dagar: 'alla' }); t.rader.forEach(r => r.tider.push('')); }
function nyRad(t) { t.rader.push({ id: nyttId('r'), stopp: '', tider: t.turer.map(() => '') }); }
const flytta = (l, i, j) => { if (j < 0 || j >= l.length) return; const [x] = l.splice(i, 1); l.splice(j, 0, x); };
const plusAr = (s) => s ? (+s.slice(0, 4) + 1) + s.slice(4) : s;

lista.addEventListener('click', (e) => {
  const c = e.target.closest('[data-i]'); if (!c) return;
  const i = +c.dataset.i, t = list[i];
  const b = e.target.closest('button'); if (!b) return;
  const d = b.dataset;
  if (d.m === 'del') { if (!confirm('Ta bort tidtabellen "' + (t.titel || 'utan namn') + '"? Det syns på webbplatsen först när du sparar.')) return; list.splice(i, 1); render(); }
  else if (d.m === 'upp') { flytta(list, i, i - 1); render(); }
  else if (d.m === 'ner') { flytta(list, i, i + 1); render(); }
  else if (d.m === 'nastaar') {
    const k = JSON.parse(JSON.stringify(t));
    k.id = nyttId('tt'); k.from = plusAr(t.from); k.to = plusAr(t.to);
    k.titel = t.titel.replace(/\b(20\d\d)\b/g, (y) => String(+y + 1));
    k.turer.forEach(x => x.id = nyttId('t')); k.rader.forEach(x => x.id = nyttId('r')); k.priser.forEach(x => x.id = nyttId('q'));
    list.splice(i + 1, 0, k); render();
    setMsg('Kopian ligger under originalet, med perioden ett år senare. Ändra tiderna och spara.', 'warn');
  }
  else if (d.m === 'nyrad') { nyRad(t); render(`.card[data-i="${i}"] input[data-stopp="${t.rader.length - 1}"]`); }
  else if (d.m === 'nytur') { nyTur(t); render(`.card[data-i="${i}"] input[data-tur="${t.turer.length - 1}"]`); }
  else if (d.m === 'nypris') { t.priser.push({ id: nyttId('q'), celler: (t.priser[0]?.celler || ['', '', '', '']).map(() => '') }); render(); }
  else if (d.m === 'priskol') { t.priser.forEach(p => p.celler.push('')); render(); }
  else if (d.m === 'priskolbort') { if (t.priser.some(p => p.celler.at(-1)) && !confirm('Ta bort sista kolumnen bland priserna?')) return; t.priser.forEach(p => p.celler.pop()); render(); }
  else if (d.tm) {
    const k = +d.k;
    if (d.tm === 'del') { if (t.rader.some(r => r.tider[k]) && !confirm('Ta bort ' + (t.turer[k].namn || 'turen') + ' och dess tider?')) return; t.turer.splice(k, 1); t.rader.forEach(r => r.tider.splice(k, 1)); }
    else { const j = d.tm === 'vanster' ? k - 1 : k + 1; flytta(t.turer, k, j); t.rader.forEach(r => flytta(r.tider, k, j)); }
    render();
  }
  else if (d.rm) {
    const r = +d.r;
    if (d.rm === 'del') { if ((t.rader[r].stopp || t.rader[r].tider.some(Boolean)) && !confirm('Ta bort hållplatsen ' + (t.rader[r].stopp || '') + '?')) return; t.rader.splice(r, 1); }
    else flytta(t.rader, r, d.rm === 'upp' ? r - 1 : r + 1);
    render();
  }
  else if (d.pm === 'del') { t.priser.splice(+d.p, 1); render(); }
});

$('ny').onclick = () => {
  const y = new Date().getFullYear() + (new Date().getMonth() > 7 ? 1 : 0);
  const t = { id: nyttId('tt'), titel: '', from: `${y}-06-22`, to: `${y}-08-16`, intro: '', hallplats: 'Bryggstopp', turer: [], rader: [], priser: [], text: '' };
  nyTur(t); nyTur(t); nyRad(t); nyRad(t);
  t.rader[0].stopp = 'Karlskrona centrum'; t.rader[1].stopp = 'Dragsö';
  t.priser = [{ id: nyttId('q'), celler: ['Biljettyp', 'Vuxen', 'Barn', 'Barn under 7 år*'] }];
  list.push(t);
  render(`.card[data-i="${list.length - 1}"] input[data-k="titel"]`);
};

undoBtn.onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  list = JSON.parse(saved);
  render();
};

function problem() {
  for (const t of list) {
    const n = t.titel.trim() || 'En tidtabell';
    if (!t.titel.trim()) return 'En tidtabell saknar rubrik.';
    if (!t.from || !t.to) return n + ': fyll i perioden.';
    if (t.from > t.to) return n + ': perioden slutar innan den börjar.';
    if (!t.turer.length) return n + ': lägg till minst en tur.';
  }
  return null;
}

saveBtn.onclick = async () => {
  for (const t of list) {
    t.titel = t.titel.replace(/\s+/g, ' ').trim(); t.intro = t.intro.trim(); t.hallplats = t.hallplats.trim(); t.text = t.text.replace(/\r/g, '').trim();
    t.turer.forEach(x => x.namn = x.namn.trim());
    t.rader = t.rader.filter(r => r.stopp.trim() || r.tider.some(x => x.trim()));
    t.rader.forEach(r => { r.stopp = r.stopp.trim(); r.tider = r.tider.map(x => x.trim()); });
    t.priser = t.priser.filter(p => p.celler.some(x => x.trim()));
    t.priser.forEach(p => p.celler = p.celler.map(x => x.trim()));
    if (t.priser.length === 1) t.priser = [];   // bara rubriken: inga priser
  }
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try { load(await api('tidtabeller_save', { list, base })); setMsg('Sparat och publicerat.', 'good'); }
  catch (x) { render(); setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  list = d.list;
  saved = state();
  base = d.base;
  if (!$('dagval').value) {
    // I dag om en tabell gäller, annars första dagen i nästa period, annars en dag i den senaste (för att se hur det blev).
    const kommande = list.filter(t => t.to >= idag).map(t => t.from).sort()[0];
    const senaste = list.map(t => t.from).filter(Boolean).sort().at(-1);
    $('dagval').value = list.some(t => t.from <= idag && t.to >= idag) ? idag : kommande || senaste || idag;
  }
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('tidtabeller').then(load).catch(x => { $('lista').innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
