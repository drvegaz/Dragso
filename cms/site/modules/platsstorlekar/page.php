<?php
// Modulen "platsstorlekar": campingplatsernas djup och bredd (site.json → platsstorlekar). Sparas och publiceras direkt.
// Körs via cms/page.php, som redan har kontrollerat inloggningen. En tabell som ett kalkylark; hela listan kan klistras
// in från Excel (kolumnerna plats, djup, bredd, som i PDF:en: "757*" och "5,2-3,4**" förstås).
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Platsstorlekar – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico" sizes="48x48">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff;position:sticky;top:0;z-index:20}
  header div{max-width:1000px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:1000px;margin:0 auto;padding:24px 16px 120px;display:grid;gap:16px}
  h1{font-size:24px;margin:0}
  .lead{color:#6B7280;margin:4px 0 0;max-width:820px}
  .bar{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:end}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],input[type=search],textarea{height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  textarea{height:220px;padding:8px 10px;resize:vertical;font-family:ui-monospace,Consolas,monospace;font-size:13px}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px}
  .btn.sm{height:30px;padding:0 9px;font-size:13px}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn:disabled{opacity:.45;cursor:default}
  .card{background:#fff;border:1px solid #E4E0D9;padding:14px 18px 18px;display:grid;gap:12px}
  .rutnat{border:1px solid #E4E0D9;background:#fff}
  .rutnat table{border-collapse:collapse;font-size:14px;width:100%}
  .rutnat th,.rutnat td{border:1px solid #E4E0D9;padding:0;background:#fff}
  .rutnat thead th{background:#F3F4F6;padding:6px 8px;text-align:left;font-size:13px;position:sticky;top:46px;z-index:5}
  .rutnat input[type=text]{border:0;height:32px;padding:0 8px;background:transparent;font-variant-numeric:tabular-nums}
  .rutnat input:focus{outline:2px solid #2563EB;outline-offset:-2px}
  .rutnat td.c{text-align:center;width:70px}
  .rutnat td.x{width:40px;text-align:center}
  .rutnat td.x button{border:0;background:none;cursor:pointer;color:#6B7280;font-size:13px;padding:4px 8px;border-radius:4px}
  .rutnat td.x button:hover{background:#F3F4F6;color:#B91C1C}
  .rutnat tr.fel td{background:#FEF2F2}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:20px;text-align:center;color:#6B7280;margin:0}
  details.hjalp{background:#fff;border:1px solid #E4E0D9;padding:10px 18px}
  details.hjalp summary{font-weight:600;cursor:pointer}
  details.hjalp ul{margin:8px 0 4px;padding-left:20px}
  dialog{border:1px solid #E4E0D9;padding:18px;max-width:560px;width:calc(100% - 32px)}
  dialog::backdrop{background:rgba(0,0,0,.35)}
  .save{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08);z-index:30}
  .save div{max-width:1000px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
  .save .msg{flex:1;min-width:200px;font-size:14px;color:#6B7280}
  .save .msg.bad{color:#B91C1C}.save .msg.good{color:#166534}.save .msg.warn{color:#B45309;font-weight:600}
</style>
</head>
<body>
<header><div><strong>Platsstorlekar</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Platsstorlekar</h1>
    <p class="lead">Hur stor varje campingplats är. Gästen kan skriva ekipagets längd på <strong>Lediga platser</strong> och ser då bara platserna som räcker. Storleken visas också under <strong>Hitta din plats</strong> och i tabellen på sidan <strong>Platsstorlekar</strong>. Ändringarna syns på webbplatsen när du sparar.</p>
  </div>
  <details class="hjalp">
    <summary>Så här gör du</summary>
    <ul>
      <li><strong>Djup</strong> är den största längden på husvagnen eller husbilen med drag, och bilen, i meter. Skriv till exempel <b>10,2</b>. Lediga platser jämför gästens längd med djupet.</li>
      <li><strong>Bredd</strong> i meter, t.ex. <b>8,0</b>. Varierar bredden, skriv <b>5,2-3,4</b>.</li>
      <li><strong>*</strong> = måtten räknar med säkerhetsavstånd på upp till 4 m till grannen. <strong>**</strong> = platsen är inte rektangulär, bredden varierar. Gästen ser en förklaring.</li>
      <li><strong>Klistra in från Excel:</strong> tryck <em>Klistra in hela listan</em>, kopiera kolumnerna plats, djup och bredd i Excel och klistra in. Stjärnorna får stå kvar efter numret och bredden (757*, 5,2-3,4**). Listan ersätts helt.</li>
      <li>Saknas en plats här visas den som vanligt på Lediga platser, men utan storlek.</li>
    </ul>
  </details>
  <div class="card">
    <div class="bar">
      <div style="flex:0 0 220px"><label for="version">Version (som i PDF:en)</label><input type="text" id="version" maxlength="40" placeholder="t.ex. 2025-06-21"></div>
      <div style="flex:1 1 200px"><label for="sok">Sök platsnummer</label><input type="search" id="sok" placeholder="t.ex. 612"></div>
      <button class="btn" type="button" id="klistra">Klistra in hela listan</button>
      <button class="btn" type="button" id="ny">+ Ny plats</button>
    </div>
    <p class="hint" id="antal"></p>
    <div class="rutnat"><table>
      <thead><tr><th>Plats</th><th>Djup (m)</th><th>Bredd (m)</th><th title="Säkerhetsavstånd inräknat">*</th><th title="Inte rektangulär">**</th><th></th></tr></thead>
      <tbody id="rader"></tbody>
    </table></div>
  </div>
</main>
<dialog id="dlg">
  <form method="dialog" style="display:grid;gap:10px">
    <strong>Klistra in hela listan</strong>
    <p class="hint">En plats per rad: plats, djup och bredd (från Excel med tabbar, eller med mellanslag som i PDF:en). Rubrikrader hoppas över. Listan ersätts helt när du trycker Använd, och sparas först när du trycker Spara och publicera.</p>
    <textarea id="text" placeholder="101	12,0	7,2&#10;757*	11,5	7,3&#10;303*	10,1	5,2-3,4**"></textarea>
    <p class="hint" id="tolkat"></p>
    <div class="bar"><button class="btn pri" value="ok" id="anvand" disabled>Använd</button><button class="btn" value="avbryt">Avbryt</button></div>
  </form>
</dialog>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (id) => document.getElementById(id);
const msg = $('msg'), saveBtn = $('save'), undoBtn = $('undo'), tbody = $('rader');
let ps = { version: '', platser: [] }, saved = '', base = '';

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}

const RE_NR = /^[A-Za-z0-9]{1,6}$/, RE_DJUP = /^\d{1,2}(,\d{1,2})?$/, RE_BREDD = /^[0-9,\/\- ]{0,20}$/;
const fel = (p) => !RE_NR.test(p.nr) || !RE_DJUP.test(p.djup) || !RE_BREDD.test(p.bredd);
// Siffrorna som i PDF:en: punkt blir komma, "10" står kvar.
const tal = (s) => String(s ?? '').trim().replace(/\./g, ',').replace(/\s+/g, '');

function rad(p, i) {
  return `<tr data-i="${i}" class="${fel(p) ? 'fel' : ''}"${hidden(p) ? ' hidden' : ''}>
    <td><input type="text" data-k="nr" maxlength="6" value="${esc(p.nr)}" aria-label="Platsnummer"></td>
    <td><input type="text" data-k="djup" maxlength="5" value="${esc(p.djup)}" aria-label="Djup för plats ${esc(p.nr)}" inputmode="decimal"></td>
    <td><input type="text" data-k="bredd" maxlength="20" value="${esc(p.bredd)}" aria-label="Bredd för plats ${esc(p.nr)}"></td>
    <td class="c"><input type="checkbox" data-k="sakerhet"${p.sakerhet ? ' checked' : ''} aria-label="Säkerhetsavstånd inräknat, plats ${esc(p.nr)}"></td>
    <td class="c"><input type="checkbox" data-k="oregelbunden"${p.oregelbunden ? ' checked' : ''} aria-label="Inte rektangulär, plats ${esc(p.nr)}"></td>
    <td class="x"><button type="button" data-del title="Ta bort platsen">✕</button></td></tr>`;
}
const hidden = (p) => { const q = $('sok').value.trim().toUpperCase(); return q !== '' && !p.nr.toUpperCase().startsWith(q); };
const state = () => JSON.stringify(ps);
const dirty = () => state() !== saved;
function setMsg(text, cls = '') { msg.textContent = text; msg.className = 'msg ' + cls; }
function updateBar() {
  saveBtn.disabled = undoBtn.disabled = !dirty();
  if (dirty()) setMsg('Du har ändringar som inte är sparade.', 'warn');
  else if (msg.classList.contains('warn')) setMsg('');
  const n = ps.platser.length, f = ps.platser.filter(fel).length;
  $('antal').textContent = `${n} platser` + (f ? ` · ${f} med fel (röda)` : '');
}
function render(fokus) {
  $('version').value = ps.version;
  tbody.innerHTML = ps.platser.length ? ps.platser.map(rad).join('') : '<tr><td colspan="6"><p class="empty">Inga platser än. Tryck <strong>Klistra in hela listan</strong>.</p></td></tr>';
  updateBar();
  if (fokus) { const el = tbody.querySelector(fokus); if (el) el.focus(); }
}

tbody.addEventListener('input', (e) => {
  const tr = e.target.closest('tr[data-i]'); if (!tr) return;
  const p = ps.platser[+tr.dataset.i], k = e.target.dataset.k;
  p[k] = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
  tr.classList.toggle('fel', fel(p));
  updateBar();
});
tbody.addEventListener('change', (e) => {
  const tr = e.target.closest('tr[data-i]'); if (!tr || e.target.type === 'checkbox') return;
  const p = ps.platser[+tr.dataset.i], k = e.target.dataset.k;
  p[k] = k === 'nr' ? p.nr.trim().toUpperCase() : tal(p[k]);
  e.target.value = p[k];
  tr.classList.toggle('fel', fel(p));
  updateBar();
});
tbody.addEventListener('click', (e) => {
  if (!e.target.closest('[data-del]')) return;
  const i = +e.target.closest('tr').dataset.i;
  ps.platser.splice(i, 1); render();
});
// Enter och pil ned = samma ruta på nästa rad, pil upp = raden ovanför.
tbody.addEventListener('keydown', (e) => {
  const tr = e.target.closest('tr[data-i]'), k = e.target.dataset.k;
  if (!tr || e.target.type !== 'text') return;
  const steg = e.key === 'Enter' || e.key === 'ArrowDown' ? 1 : e.key === 'ArrowUp' ? -1 : 0;
  if (!steg) return;
  e.preventDefault();
  let x = tr; do x = steg > 0 ? x.nextElementSibling : x.previousElementSibling; while (x && x.hidden);
  x?.querySelector(`input[data-k="${k}"]`)?.focus();
});
$('version').addEventListener('input', (e) => { ps.version = e.target.value; updateBar(); });
$('sok').addEventListener('input', () => tbody.querySelectorAll('tr[data-i]').forEach(tr => { tr.hidden = hidden(ps.platser[+tr.dataset.i]); }));
$('ny').onclick = () => {
  $('sok').value = '';
  const max = Math.max(0, ...ps.platser.map(p => parseInt(p.nr, 10) || 0));
  ps.platser.push({ nr: String(max + 1), djup: '', bredd: '', sakerhet: false, oregelbunden: false });
  render(`tr[data-i="${ps.platser.length - 1}"] input[data-k="nr"]`);
};

// Inklistring: "757*  11,5  7,3", "303*\t10,1\t5,2-3,4**", "829 10 3,5/11,5". Rader som inte börjar med ett nummer hoppas över.
function tolka(text) {
  const ut = [], set = new Set();
  for (const r of text.replace(/\r/g, '').split('\n')) {
    const m = /^\s*([A-Za-z]?\d+[A-Za-z]?)\s*(\*?)\s*[\t ]+\s*(\d+(?:[.,]\d+)?)\s*(?:[\t ]+\s*([0-9.,\/\- ]*?)\s*(\*\*)?)?\s*$/.exec(r);
    if (!m) continue;
    const nr = m[1].toUpperCase();
    if (set.has(nr)) continue;
    set.add(nr);
    ut.push({ nr, djup: tal(m[3]), bredd: tal(m[4] || ''), sakerhet: m[2] === '*', oregelbunden: !!m[5] });
  }
  return ut;
}
const dlg = $('dlg'), text = $('text');
$('klistra').onclick = () => { text.value = ''; $('tolkat').textContent = ''; $('anvand').disabled = true; dlg.showModal(); text.focus(); };
text.addEventListener('input', () => {
  const l = tolka(text.value);
  $('tolkat').textContent = l.length ? `${l.length} platser hittade, från ${l[0].nr} till ${l.at(-1).nr}.` : 'Inga platser hittade än.';
  $('anvand').disabled = !l.length;
});
dlg.addEventListener('close', () => {
  if (dlg.returnValue !== 'ok') return;
  const l = tolka(text.value);
  if (!l.length) return;
  ps.platser = l; $('sok').value = ''; render();
  setMsg(`Inklistrat: ${l.length} platser. Kontrollera och spara.`, 'warn');
});

undoBtn.onclick = () => { if (!confirm('Ta bort alla ändringar sedan du senast sparade?')) return; ps = JSON.parse(saved); render(); };
saveBtn.onclick = async () => {
  ps.version = ps.version.trim();
  ps.platser = ps.platser.filter(p => p.nr.trim() || p.djup.trim() || p.bredd.trim());
  ps.platser.forEach(p => { p.nr = p.nr.trim().toUpperCase(); p.djup = tal(p.djup); p.bredd = tal(p.bredd); });
  const f = ps.platser.find(fel);
  if (f) { $('sok').value = ''; render(); setMsg(`Plats ${f.nr || '(utan nummer)'}: kontrollera numret, djupet (t.ex. 10,2) och bredden.`, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try { load(await api('platsstorlekar_save', { ps, base })); setMsg('Sparat och publicerat.', 'good'); }
  catch (x) { render(); setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};
function load(d) { ps = d.ps; saved = state(); base = d.base; render(); }
addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('platsstorlekar').then(load).catch(x => { tbody.innerHTML = `<tr><td colspan="6"><p class="empty">${esc(x.message)}</p></td></tr>`; });
</script>
</body>
</html>
