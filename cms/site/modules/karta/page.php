<?php
// Modulen "karta": områdeskartan med punkter och platsnummer (site.json → karta). Sparas och publiceras direkt.
// Körs via cms/page.php, som redan har kontrollerat inloggningen. Dra en punkt för att flytta den; "+ Ny" och ett
// klick på kartan lägger till. Läget sparas i procent av bilden, så det följer med i alla storlekar.
$sidor = karta_sidor();
$sidNamn = [];
foreach ($sidor as $s) $sidNamn[$s] = (string)(load_site()['site']['pages'][$s]['title'] ?? $s);
// Platsnumren i platsstorlekarna (modulen platsstorlekar): de som inte finns på kartan listas under Platsnummer, så att de
// går att placera med två klick (Mattias 2026-12-04: 106 platser finns aldrig i bokningen på nätet och saknade läge).
$storlekNr = [];
foreach ((array)(load_site()['site']['platsstorlekar']['platser'] ?? []) as $ps) if (isset($ps['nr'])) $storlekNr[] = (string)$ps['nr'];
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Områdeskartan – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico" sizes="48x48">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff;position:sticky;top:0;z-index:20}
  header div{max-width:1400px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:1400px;margin:0 auto;padding:20px 16px 120px;display:grid;gap:14px}
  h1{font-size:24px;margin:0}
  h2{font-size:17px;margin:0 0 10px}
  .lead{color:#6B7280;margin:4px 0 0;max-width:80ch}
  .bar{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center}
  .tabs{display:flex;gap:4px;background:#E7E3DC;padding:4px;border-radius:8px}
  .tabs button{height:34px;padding:0 14px;border:0;border-radius:6px;background:none;font:inherit;font-weight:600;cursor:pointer;color:#374151}
  .tabs button[aria-pressed=true]{background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.12);color:#111827}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px;display:inline-flex;align-items:center;gap:6px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.on{background:#FEF3C7;border-color:#F59E0B}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  .zoom{display:flex;gap:4px;margin-left:auto}
  .yta{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}
  @media (max-width:900px){.yta{grid-template-columns:1fr}}
  .ram{position:relative;overflow:auto;max-height:78vh;background:#fff;border:1px solid #E4E0D9;border-radius:8px;touch-action:pan-x pan-y}
  .ram.laga{cursor:crosshair}
  .bild{position:relative;width:100%;user-select:none}
  .bild img{display:block;width:100%;height:auto;pointer-events:none}
  .m{position:absolute;transform:translate(-50%,-50%);cursor:grab;touch-action:none;border:0;padding:0;font:inherit}
  .m.drar{cursor:grabbing;z-index:5}
  .pt{width:34px;height:34px;border-radius:50%;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.35);font-size:19px;line-height:34px;text-align:center;border:2px solid #fff}
  .pt.vald{border-color:#2563EB;box-shadow:0 0 0 3px rgba(37,99,235,.45)}
  .pl{min-width:22px;height:18px;padding:0 3px;border-radius:9px;background:#1F2937;color:#fff;font-size:10.5px;font-weight:700;line-height:18px;text-align:center;opacity:.9}
  .pl.vald{background:#2563EB;opacity:1;outline:2px solid #fff;z-index:4}
  .bild.platslage .pt{opacity:.35;pointer-events:none}
  .bild.liten .pl{min-width:9px;width:9px;height:9px;padding:0;font-size:0;border:1.5px solid #fff}   /* utzoomat: prickar, numret syns vid hovring och inzoomat */
  .bild.liten .pl.vald{width:14px;height:14px}
  .bild.punktlage .pl{display:none}
  .panel{background:#fff;border:1px solid #E4E0D9;border-radius:8px;padding:16px;display:grid;gap:12px;position:sticky;top:58px}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],select,textarea{width:100%;height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;border-radius:4px}
  textarea{height:auto;min-height:90px;padding:8px 10px;resize:vertical}
  .ikoner{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}
  .ikoner button{width:34px;height:34px;border:1px solid #E5E7EB;background:#fff;border-radius:6px;font-size:18px;cursor:pointer}
  .check{display:flex;gap:8px;align-items:center;font-weight:500;margin:0}
  .check input{width:18px;height:18px}
  .rad{display:flex;gap:12px;flex-wrap:wrap}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .varning{background:#FEF3C7;border:1px solid #F59E0B;padding:10px 12px;border-radius:6px;font-size:14px}
  .tom{color:#6B7280}
  .lista{max-height:260px;overflow:auto;border:1px solid #E5E7EB;border-radius:6px}
  .lista button{display:flex;gap:8px;width:100%;text-align:left;border:0;border-bottom:1px solid #F3F4F6;background:#fff;padding:7px 10px;font:inherit;cursor:pointer}
  .lista button:hover{background:#F9FAFB}
  .saknas{display:flex;flex-wrap:wrap;gap:4px;max-height:220px;overflow:auto}
  .saknas button{min-width:46px;height:32px;border:1px solid #E5E7EB;border-radius:6px;background:#fff;font:600 13px/1 inherit;cursor:pointer}
  .saknas button:hover{background:#FEF3C7;border-color:#F59E0B}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08);z-index:10}
  .save div{max-width:1400px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
</style>
</head>
<body>
<header><div><strong>Områdeskartan</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Områdeskartan</h1>
    <p class="lead">Kartan på sidorna <em>Hitta på området</em> och <em>Lediga platser</em>. Dra en punkt eller ett platsnummer för att flytta det, klicka för att ändra texten. <strong>+ Ny</strong> och sedan ett klick på kartan lägger till. Ändringarna syns på webbplatsen när du sparar.</p>
  </div>
  <div class="bar">
    <div class="tabs" role="group" aria-label="Vad vill du ändra?">
      <button type="button" data-lage="punkt" aria-pressed="true">Aktiviteter och service</button>
      <button type="button" data-lage="plats" aria-pressed="false">Platsnummer</button>
    </div>
    <button class="btn" type="button" id="ny">+ Ny punkt</button>
    <label class="btn" style="margin:0">Byt kartbild<input type="file" id="bildfil" accept="image/jpeg,image/png,image/webp" hidden></label>
    <div class="zoom"><button class="btn" type="button" data-z="-1" aria-label="Zooma ut">−</button><button class="btn" type="button" data-z="1" aria-label="Zooma in">+</button></div>
  </div>
  <div id="bildvarning" class="varning" hidden></div>
  <div class="yta">
    <div class="ram" id="ram"><div class="bild punktlage" id="bild"><img id="img" alt="Områdeskartan"><div id="markorer"></div></div></div>
    <aside class="panel" id="panel"><p class="tom">Hämtar kartan…</p></aside>
  </div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const SIDOR = <?= json_encode($sidNamn, JSON_UNESCAPED_UNICODE) ?>;
const STORLEK_NR = <?= json_encode($storlekNr, JSON_UNESCAPED_UNICODE) ?>;
const IKONER = ['🏖️', '🪨', '🏊', '🧖', '♨️', '🛶', '⛳', '🛝', '🎾', '⚽', '🏐', '🎣', '🍽️', '☕', '🍦', '🛒', '🚿', '🚻', '🧺', '🍳', '♻️', '🔌', '🚐', '🅿️', 'ℹ️', '🛎️', '🐕', '⛺', '🔥', '🌲'];
const ANIM = { '': 'Ingen', bad: 'Bad (vågor)', bastu: 'Bastu', bubblor: 'Bubblor', golf: 'Golf', troll: 'Troll' };
const VATTEN = { vanster: 'Till vänster', hoger: 'Till höger', upp: 'Uppåt' };
const LAGER = { aktiviteter: 'Aktiviteter & bad', service: 'Service' };
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (id) => document.getElementById(id);
const ram = $('ram'), bild = $('bild'), img = $('img'), markorer = $('markorer'), panel = $('panel'), msg = $('msg');
let k = null, saved = '', base = '', orig = { bild: '', w: 0, h: 0 }, lage = 'punkt', vald = null, laggTill = false, zoom = 1;
let placera = null;   // platsnumret som ska placeras med nästa klick (listan Saknas på kartan)
const saknas = () => { const har = new Set(k.platser.map(p => p.nr.toUpperCase())); return STORLEK_NR.filter(n => !har.has(n.toUpperCase())); };

async function api(action, body, form) {
  const r = await fetch('api.php?action=' + action, { method: body || form ? 'POST' : 'GET',
    headers: form ? { 'X-CSRF-Token': csrf } : { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' },
    body: form || (body ? JSON.stringify(body) : undefined) });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}
const dirty = () => k && JSON.stringify(k) !== saved;
function setMsg(t, cls = '') { msg.textContent = t; msg.className = 'msg ' + cls; }
function updateBar() {
  $('save').disabled = $('undo').disabled = !dirty();
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
}
const rund = (v) => Math.round(v * 100) / 100;

// ---- Kartan ----
function ritaMarkorer() {
  bild.className = 'bild ' + (lage === 'punkt' ? 'punktlage' : 'platslage') + (zoom < 2 ? ' liten' : '');
  markorer.innerHTML = k.punkter.map((p, i) => `<button type="button" class="m pt${lage === 'punkt' && vald === i ? ' vald' : ''}" data-t="punkt" data-i="${i}" style="left:${p.x}%;top:${p.y}%" title="${esc(p.namn)}">${esc(p.ikon)}</button>`).join('')
    + k.platser.map((p, i) => `<button type="button" class="m pl${lage === 'plats' && vald === i ? ' vald' : ''}" data-t="plats" data-i="${i}" style="left:${p.x}%;top:${p.y}%" title="Plats ${esc(p.nr)}">${esc(p.nr)}</button>`).join('');
}
function procent(e) {
  const r = bild.getBoundingClientRect();
  return { x: rund(Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100))), y: rund(Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100))) };
}
// Dra: flyttar punkten; ett klick utan rörelse väljer den.
let drag = null;
markorer.addEventListener('pointerdown', (e) => {
  const m = e.target.closest('.m');
  if (!m || (m.dataset.t === 'punkt') !== (lage === 'punkt')) return;
  e.preventDefault();
  m.setPointerCapture(e.pointerId);
  drag = { m, i: +m.dataset.i, x0: e.clientX, y0: e.clientY, flyttad: false };
});
markorer.addEventListener('pointermove', (e) => {
  if (!drag) return;
  if (!drag.flyttad && Math.hypot(e.clientX - drag.x0, e.clientY - drag.y0) < 4) return;
  drag.flyttad = true;
  drag.m.classList.add('drar');
  const { x, y } = procent(e);
  const obj = (lage === 'punkt' ? k.punkter : k.platser)[drag.i];
  obj.x = x; obj.y = y;
  drag.m.style.left = x + '%'; drag.m.style.top = y + '%';
});
markorer.addEventListener('pointerup', () => {
  if (!drag) return;
  const { i, flyttad } = drag;
  drag.m.classList.remove('drar');
  drag = null;
  valj(i);
  if (flyttad) updateBar();
});
// Lägg till: klick på kartan.
bild.addEventListener('click', (e) => {
  if (!laggTill || e.target.closest('.m')) return;
  const { x, y } = procent(e);
  if (lage === 'punkt') {
    k.punkter.push({ id: 'p' + Date.now().toString(36), x, y, lager: ['aktiviteter'], ikon: '📍', anim: null, vatten: null, sida: null, namn: '', text: '' });
    valj(k.punkter.length - 1);
    panel.querySelector('[data-k=namn]')?.focus();
  } else {
    const nr = placera || String(Math.max(0, ...k.platser.map(p => parseInt(p.nr, 10) || 0)) + 1);
    k.platser.push({ nr, x, y, pool: '' });
    const fran = placera; placera = null;
    if (fran) { valj(null); setMsg('Plats ' + fran + ' är placerad. Spara när du är klar.', 'warn'); }
    else { valj(k.platser.length - 1); panel.querySelector('[data-k=nr]')?.select(); }
  }
  satLaggTill(false);
  updateBar();
});
function satLaggTill(on) {
  laggTill = on;
  ram.classList.toggle('laga', on);
  $('ny').classList.toggle('on', on);
  if (!on) placera = null;
  $('ny').textContent = on ? (placera ? 'Klicka på kartan där plats ' + placera + ' ligger …' : 'Klicka på kartan där den ska ligga …') : (lage === 'punkt' ? '+ Ny punkt' : '+ Ny plats');
}
$('ny').onclick = () => satLaggTill(!laggTill);
document.querySelectorAll('[data-lage]').forEach(b => b.onclick = () => {
  lage = b.dataset.lage;
  document.querySelectorAll('[data-lage]').forEach(x => x.setAttribute('aria-pressed', String(x === b)));
  vald = null;
  satLaggTill(false);
  if (lage === 'plats' && zoom < 2) satZoom(2);
  ritaMarkorer(); ritaPanel();
});
// Zoom: kartan blir bredare än rutan och går att skrolla. Platsnumren syns som text från 2×.
function satZoom(z) {
  zoom = Math.min(4, Math.max(1, z));
  bild.style.width = (zoom * 100) + '%';
  ritaMarkorer();
}
document.querySelectorAll('[data-z]').forEach(b => b.onclick = () => satZoom(zoom + (+b.dataset.z) * 0.5));

// ---- Panelen ----
function valj(i) { vald = i; ritaMarkorer(); ritaPanel(); }
function ritaPanel() {
  if (lage === 'punkt') {
    const p = k.punkter[vald];
    if (!p) {
      panel.innerHTML = `<h2>Aktiviteter och service (${k.punkter.length})</h2><p class="hint">Klicka på en punkt på kartan eller i listan för att ändra den.</p>
        <div class="lista">${k.punkter.map((x, i) => `<button type="button" data-valj="${i}"><span>${esc(x.ikon)}</span>${esc(x.namn || '(utan namn)')}</button>`).join('')}</div>`;
      return;
    }
    panel.innerHTML = `<h2>${esc(p.ikon)} ${esc(p.namn || 'Ny punkt')}</h2>
      <div><label for="f-namn">Namn</label><input type="text" id="f-namn" data-k="namn" maxlength="80" value="${esc(p.namn)}"></div>
      <div><label for="f-text">Text</label><textarea id="f-text" data-k="text" maxlength="400">${esc(p.text)}</textarea></div>
      <div><label for="f-ikon">Ikon</label><input type="text" id="f-ikon" data-k="ikon" maxlength="16" value="${esc(p.ikon)}" style="width:80px;font-size:20px"><div class="ikoner">${IKONER.map(x => `<button type="button" data-ikon="${x}">${x}</button>`).join('')}</div></div>
      <div><label>Syns under</label><div class="rad">${Object.entries(LAGER).map(([v, n]) => `<label class="check"><input type="checkbox" data-lager="${v}" ${p.lager.includes(v) ? 'checked' : ''}> ${n}</label>`).join('')}</div></div>
      <div><label for="f-sida">Läs mer-länk</label><select id="f-sida" data-k="sida"><option value="">Ingen</option>${Object.entries(SIDOR).map(([v, n]) => `<option value="${esc(v)}" ${p.sida === v ? 'selected' : ''}>${esc(n)}</option>`).join('')}</select></div>
      <div><label for="f-anim">Animation när man klickar</label><select id="f-anim" data-k="anim">${Object.entries(ANIM).map(([v, n]) => `<option value="${v}" ${(p.anim || '') === v ? 'selected' : ''}>${n}</option>`).join('')}</select></div>
      ${p.anim === 'bad' ? `<div><label for="f-vatten">Vattnet ligger</label><select id="f-vatten" data-k="vatten"><option value="">–</option>${Object.entries(VATTEN).map(([v, n]) => `<option value="${v}" ${p.vatten === v ? 'selected' : ''}>${n}</option>`).join('')}</select></div>` : ''}
      <p class="hint">Engelska och tyska översätts under <a href="page.php?m=sprak">Språk</a>. Tills dess visas den svenska texten.</p>
      <div class="rad"><button class="btn" type="button" data-valj="">Klar</button><button class="btn del" type="button" id="tabort">Ta bort punkten</button></div>`;
  } else {
    const p = k.platser[vald];
    if (!p) {
      panel.innerHTML = `<h2>Platsnummer (${k.platser.length})</h2><p class="hint">Gästerna söker på numret under <em>Hitta din plats</em>. Klicka på ett nummer på kartan eller sök här.</p>
        <div><label for="sok">Sök platsnummer</label><input type="text" id="sok" placeholder="T.ex. 612"></div>`;
      const s = saknas();
      if (s.length) panel.innerHTML += `<div><h2 style="margin-top:8px">Saknas på kartan (${s.length})</h2>
        <p class="hint">Platserna har en storlek men inget läge. Klicka på ett nummer och sedan på kartan där platsen ligger. Platser utan kategori syns i <em>Hitta din plats</em> men inte på <em>Lediga platser</em>.</p>
        <div class="saknas">${s.map(n => `<button type="button" data-placera="${esc(n)}">${esc(n)}</button>`).join('')}</div></div>`;
      return;
    }
    const pooler = [...new Set(k.platser.map(x => x.pool).filter(Boolean))].sort();
    panel.innerHTML = `<h2>Plats ${esc(p.nr)}</h2>
      <div><label for="f-nr">Platsnummer</label><input type="text" id="f-nr" data-k="nr" maxlength="6" value="${esc(p.nr)}"></div>
      <div><label for="f-pool">Kategori i bokningen</label><select id="f-pool" data-k="pool"><option value="">Okänd</option>${pooler.map(v => `<option ${p.pool === v ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select>
        <p class="hint" style="margin-top:4px">Avgör zonfärgen när gästen hittar platsen.</p></div>
      <div class="rad"><button class="btn" type="button" data-valj="">Klar</button><button class="btn del" type="button" id="tabort">Ta bort platsen</button></div>`;
  }
}
panel.addEventListener('input', (e) => {
  const t = e.target;
  if (t.id === 'sok') {
    const i = k.platser.findIndex(p => p.nr.toUpperCase() === t.value.trim().toUpperCase());
    if (i >= 0) { if (zoom < 2) satZoom(2); valj(i); visa(k.platser[i]); }
    return;
  }
  const obj = (lage === 'punkt' ? k.punkter : k.platser)[vald];
  if (!obj) return;
  if (t.dataset.lager) {
    obj.lager = Object.keys(LAGER).filter(v => panel.querySelector(`[data-lager="${v}"]`).checked);
  } else if (t.dataset.k) {
    const v = t.value;
    obj[t.dataset.k] = ['sida', 'anim', 'vatten'].includes(t.dataset.k) ? (v || null) : v;
    if (t.dataset.k === 'anim') { if (v !== 'bad') obj.vatten = null; ritaPanel(); }
  }
  ritaMarkorer();
  updateBar();
});
panel.addEventListener('click', (e) => {
  const b = e.target.closest('button');
  if (!b) return;
  if (b.dataset.placera) { placera = b.dataset.placera; if (zoom < 2) satZoom(2); satLaggTill(true); return; }
  if (b.dataset.ikon) { k.punkter[vald].ikon = b.dataset.ikon; ritaPanel(); ritaMarkorer(); updateBar(); }
  else if ('valj' in b.dataset) { b.dataset.valj === '' ? valj(null) : (valj(+b.dataset.valj), visa(k.punkter[+b.dataset.valj])); }
  else if (b.id === 'tabort') {
    const lista = lage === 'punkt' ? k.punkter : k.platser;
    const namn = lage === 'punkt' ? (lista[vald].namn || 'punkten') : 'plats ' + lista[vald].nr;
    if (!confirm('Ta bort ' + namn + '?')) return;
    lista.splice(vald, 1);
    valj(null);
    updateBar();
  }
});
// Skrollar kartan så att punkten syns (inzoomad).
function visa(p) {
  ram.scrollTo({ left: p.x / 100 * bild.offsetWidth - ram.clientWidth / 2, top: p.y / 100 * bild.offsetHeight - ram.clientHeight / 2, behavior: 'smooth' });
}

// ---- Kartbilden ----
$('bildfil').onchange = async (e) => {
  const f = e.target.files[0];
  e.target.value = '';
  if (!f) return;
  setMsg('Laddar upp kartbilden…');
  try {
    const fd = new FormData();
    fd.append('bild', f);
    const d = await api('karta_bild', null, fd);
    k.bild = d.bild;
    img.src = '../' + d.bild;
    visaBildvarning(d);
    updateBar();
  } catch (x) { setMsg(x.message, 'bad'); }
};
function visaBildvarning(d) {
  const v = $('bildvarning');
  if (k.bild === orig.bild) { v.hidden = true; return; }
  const andrad = orig.w && Math.abs(d.w / d.h - orig.w / orig.h) > 0.01;
  v.hidden = false;
  v.innerHTML = '<strong>Ny kartbild.</strong> Punkterna och platsnumren ligger kvar på samma ställe i procent av bilden. Kontrollera att de hamnar rätt innan du sparar.'
    + (andrad ? ' <strong>Bilden har andra proportioner än den förra</strong>, så de flesta punkterna behöver troligen flyttas.' : '')
    + ' De lediga platserna på <em>Lediga platser</em> placeras efter bokningens karta, så byt bara till en bild med samma utsnitt som den.';
}

// ---- Spara ----
function problem() {
  for (const [i, p] of k.punkter.entries()) {
    const n = p.namn.trim() || 'Punkt ' + (i + 1);
    if (!p.namn.trim()) return 'Punkt ' + (i + 1) + ' saknar namn.';
    if (!p.text.trim()) return n + ' saknar text.';
    if (!p.ikon.trim()) return n + ' saknar ikon.';
    if (!p.lager.length) return n + ': välj minst en flik.';
  }
  const sedda = new Set();
  for (const p of k.platser) {
    if (!/^[A-Za-z0-9]{1,6}$/.test(p.nr)) return 'Platsnumret "' + p.nr + '" går inte (bara bokstäver och siffror, högst 6).';
    if (sedda.has(p.nr.toUpperCase())) return 'Plats ' + p.nr + ' finns två gånger.';
    sedda.add(p.nr.toUpperCase());
  }
  return null;
}
$('save').onclick = async () => {
  k.punkter.forEach(p => { p.namn = p.namn.trim(); p.text = p.text.replace(/\s+/g, ' ').trim(); p.ikon = p.ikon.trim(); });
  k.platser.forEach(p => { p.nr = p.nr.trim(); });
  const p = problem();
  if (p) { setMsg(p, 'bad'); return; }
  $('save').disabled = true;
  setMsg('Sparar…');
  try {
    load(await api('karta_save', { karta: k, base }));
    setMsg('Sparat och publicerat.', 'good');
  } catch (x) { setMsg(x.message, 'bad'); $('save').disabled = false; }
};
$('undo').onclick = () => {
  if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return;
  k = JSON.parse(saved);
  img.src = '../' + k.bild;
  $('bildvarning').hidden = true;
  vald = null; ritaMarkorer(); ritaPanel(); updateBar();
};
function load(d) {
  k = d.karta;
  saved = JSON.stringify(k);
  base = d.base;
  orig = { bild: k.bild, w: d.w, h: d.h };
  img.src = '../' + k.bild;
  $('bildvarning').hidden = true;
  vald = null;
  ritaMarkorer(); ritaPanel(); updateBar();
}
addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('karta').then(load).catch(x => { panel.innerHTML = `<p class="tom">${esc(x.message)}</p>`; });
</script>
</body>
</html>
