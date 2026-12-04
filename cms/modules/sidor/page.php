<?php
// Modulen "sidor": skapa en ny sida från en mall, och ta bort sidor som skapats här. Publiceras direkt.
// Körs via cms/page.php, som redan har kontrollerat inloggningen.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sidor – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico?v=2" sizes="any">
<link rel="icon" href="../favicon.svg?v=2" type="image/svg+xml">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff}
  header div{max-width:860px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:860px;margin:0 auto;padding:24px 16px 80px;display:grid;gap:16px}
  h1{font-size:24px;margin:0} h2{font-size:18px;margin:0}
  .lead{color:#6B7280;margin:4px 0 0}
  .card{background:#fff;border:1px solid #E4E0D9;padding:16px 20px 20px;display:grid;gap:12px}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],select{height:40px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .mallar{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px}
  .mall{border:1px solid #E4E0D9;background:#fff;padding:12px;text-align:left;cursor:pointer;font:inherit;border-radius:6px;display:grid;gap:2px}
  .mall span{color:#6B7280;font-size:13px}
  .mall[aria-pressed=true]{border-color:#2563EB;background:#EFF6FF;box-shadow:0 0 0 1px #2563EB}
  .adress{font-family:ui-monospace,monospace;font-size:14px;color:#374151}
  .hint{color:#6B7280;font-size:13px;margin:0}
  .err{color:#B91C1C;font-size:14px;margin:0;min-height:1em}
  .ok{color:#166534;font-size:14px;margin:0}
  .btn{height:38px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px;text-decoration:none;display:inline-flex;align-items:center}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn:disabled{opacity:.45;cursor:default}
  table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #E4E0D9}
  th,td{text-align:left;padding:10px 12px;border-bottom:1px solid #EEE9E2;vertical-align:middle}
  th{font-size:13px;color:#6B7280;font-weight:600}
  td.tools{text-align:right;white-space:nowrap}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:20px;text-align:center;color:#6B7280}
  @media (max-width:560px){.row2{grid-template-columns:1fr} td.tools{white-space:normal}}
</style>
</head>
<body>
<header><div><strong>Sidor</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Sidor</h1>
    <p class="lead">Skapa en ny sida från en mall. Sidan publiceras direkt men är tom tills du skriver i den: öppna den och fyll i texterna, bilderna och avsnitten i redigeringsläget.</p>
  </div>
  <section class="card" aria-labelledby="ny">
    <h2 id="ny">Ny sida</h2>
    <div><label>Mall</label><div class="mallar" id="mallar"></div></div>
    <div class="row2">
      <div><label for="titel">Sidans namn</label><input id="titel" type="text" maxlength="120" placeholder="T.ex. Fiskekajak"></div>
      <div id="grupp-ruta" hidden><label for="grupp">Visas i sidfoten under</label><select id="grupp"></select></div>
    </div>
    <div><label for="adress">Adress</label><input id="adress" type="text" maxlength="60" class="adress" placeholder="fiskekajak">
      <p class="hint">Sidan får adressen <span class="adress" id="visa-adress">/…</span>. Den går inte att ändra efteråt.</p></div>
    <p class="err" id="err" role="alert"></p>
    <div><button class="btn pri" type="button" id="skapa">Skapa sidan</button></div>
  </section>
  <section aria-labelledby="lista-rubrik">
    <h2 id="lista-rubrik" style="margin-bottom:8px">Sidor som skapats här</h2>
    <div id="lista"><p class="empty">Hämtar…</p></div>
    <p class="hint" style="margin-top:8px">Sidor som byggts av den som gjort webbplatsen syns inte här och kan inte tas bort här.</p>
  </section>
</main>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (id) => document.getElementById(id);
let data = null, mall = '', egenAdress = false, timer = 0;

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}
const adressAv = (t) => t.toLowerCase().replace(/[åä]/g, 'a').replace(/ö/g, 'o').replace(/é/g, 'e').replace(/ü/g, 'u')
  .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60).replace(/-+$/, '');

function render() {
  const m = Object.entries(data.mallar);
  if (!mall && m.length) mall = m[0][0];
  $('mallar').innerHTML = m.length ? m.map(([k, v]) => `<button type="button" class="mall" data-k="${esc(k)}" aria-pressed="${k === mall}"><b>${esc(v.name)}</b>${v.about ? `<span>${esc(v.about)}</span>` : ''}</button>`).join('')
    : '<p class="hint">Webbplatsen har inga mallar än.</p>';
  const g = Object.entries(data.grupper);
  $('grupp-ruta').hidden = !g.length;
  const cur = $('grupp').value;
  $('grupp').innerHTML = '<option value="">Inte i sidfoten</option>' + g.map(([i, t]) => `<option value="${esc(i)}">${esc(t)}</option>`).join('');
  if (cur) $('grupp').value = cur;
  $('lista').innerHTML = data.list.length ? `<table><thead><tr><th>Sida</th><th>Mall</th><th>I sidfoten</th><th></th></tr></thead><tbody>${data.list.map(x => `
    <tr><td><b>${esc(x.titel)}</b><br><span class="adress">/${esc(x.namn)}</span></td><td>${esc((data.mallar[x.mall] || {}).name || x.mall)}</td><td>${esc(x.grupp || '–')}</td>
    <td class="tools"><a class="btn" href="../${esc(x.namn)}.php?edit">Öppna</a> <button class="btn del" type="button" data-del="${esc(x.namn)}" data-t="${esc(x.titel)}">Ta bort</button></td></tr>`).join('')}</tbody></table>`
    : '<p class="empty">Inga sidor än.</p>';
}
async function kollaAdress() {
  const n = $('adress').value.trim();
  $('visa-adress').textContent = '/' + (n || '…');
  $('err').textContent = '';
  if (!n) return;
  const d = await api('sidor_adress', { titel: n }).catch(() => null);
  if (d && d.adress !== n) $('err').textContent = 'Adressen får bara ha små bokstäver a–z, siffror och bindestreck, t.ex. ' + (d.adress || 'min-sida') + '.';
  else if (d && d.fel) $('err').textContent = d.fel;
}
$('titel').addEventListener('input', () => {
  if (!egenAdress) $('adress').value = adressAv($('titel').value);
  clearTimeout(timer); timer = setTimeout(kollaAdress, 300);
});
$('adress').addEventListener('input', () => { egenAdress = $('adress').value !== ''; clearTimeout(timer); timer = setTimeout(kollaAdress, 300); });
$('mallar').addEventListener('click', (e) => { const b = e.target.closest('[data-k]'); if (b) { mall = b.dataset.k; render(); } });
$('skapa').addEventListener('click', async () => {
  const titel = $('titel').value.trim(), namn = $('adress').value.trim();
  if (!mall) return $('err').textContent = 'Välj en mall.';
  if (!titel) { $('err').textContent = 'Skriv sidans namn.'; return $('titel').focus(); }
  if (!namn) { $('err').textContent = 'Skriv en adress.'; return $('adress').focus(); }
  $('skapa').disabled = true;
  try {
    data = await api('sidor_skapa', { namn, titel, mall, grupp: $('grupp').value, base: data.base });
    location.href = '../' + namn + '.php?edit';
  } catch (e) { $('err').textContent = e.message; $('skapa').disabled = false; }
});
$('lista').addEventListener('click', async (e) => {
  const b = e.target.closest('[data-del]');
  if (!b) return;
  if (!confirm(`Ta bort sidan "${b.dataset.t}" (/${b.dataset.del})?\n\nSidan och dess texter försvinner från webbplatsen direkt. Länkar till den från andra sidor slutar fungera. Den går att få tillbaka från Historik.`)) return;
  try { data = await api('sidor_ta_bort', { namn: b.dataset.del, base: data.base }); render(); }
  catch (err) { alert(err.message); }
});
api('sidor').then(d => { data = d; render(); }).catch(e => { $('lista').innerHTML = `<p class="err">${esc(e.message)}</p>`; });
</script>
</body>
</html>
