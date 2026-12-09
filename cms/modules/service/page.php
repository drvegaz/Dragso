<?php
// Modulen "service": CMS:ets sida (Mer → Serviceappen). Personalen och deras koder, länken till appen och en översikt.
// Körs via cms/page.php, som redan har kontrollerat inloggningen.
$s = service_settings();
$adress = (string)($s['adress'] ?? '') !== '' ? (string)$s['adress'] : 'app.php?m=service';
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="referrer" content="no-referrer">
<title>Serviceappen – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico?v=2" sizes="any">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff}
  header div{max-width:860px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:860px;margin:0 auto;padding:24px 16px 80px;display:grid;gap:16px}
  h1{font-size:24px;margin:0}
  h2{font-size:18px;margin:0 0 12px}
  .lead{color:#6B7280;margin:4px 0 0}
  .card{background:#fff;border:1px solid #E4E0D9;padding:16px 20px 20px}
  .card p{margin:0 0 8px}
  .add{display:flex;gap:8px;flex-wrap:wrap;align-items:end}
  .add div{flex:1;min-width:200px}
  label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text]{width:100%;height:40px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff}
  .btn{height:40px;padding:0 14px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px;white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:var(--accent);border-color:var(--accent);color:#fff}
  .btn.pri:hover:not(:disabled){background:var(--accent-dark)}
  .btn.del{color:#B91C1C}
  .btn.sm{height:34px;font-size:14px}
  .msg{margin:12px 0 0;font-size:14px}
  .msg.bad{color:#B91C1C}
  .kod{margin:12px 0 0;padding:12px 14px;background:#EFF6FF;border:1px solid #BFDBFE}
  .kod b{font:700 26px/1.2 ui-monospace,Consolas,monospace;letter-spacing:.12em;display:block;margin:4px 0}
  .list{display:grid;gap:8px;margin:12px 0 0}
  .row{border:1px solid #E4E0D9;padding:10px 14px;display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center}
  .row .who{flex:1;min-width:180px}
  .row .meta{color:#6B7280;font-size:13px}
  .tools{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
  select.roll{height:34px;border:1px solid #D1D5DB;border-radius:6px;font:inherit;font-size:14px;padding:0 8px;background:#fff}
  .empty{border:1px dashed #CFC9BF;padding:20px;text-align:center;color:#6B7280}
  .siffror{display:flex;gap:24px;flex-wrap:wrap}
  .siffror b{display:block;font-size:26px}
  .siffror span{color:#6B7280;font-size:13px}
  ol{margin:0;padding-left:20px}
  .kartval{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0 12px}
  .kartval button{border:1px solid #D1D5DB;background:#fff;border-radius:999px;padding:6px 12px;font:inherit;font-size:14px;cursor:pointer}
  .kartval button[aria-pressed=true]{background:var(--accent);border-color:var(--accent);color:#fff}
  .kartval .ungefar{border-style:dashed;color:#92400E}
  .karta{position:relative;cursor:crosshair;border:1px solid #E4E0D9;overflow:auto;max-height:70vh}
  .karta .yta{position:relative;width:200%}
  .karta img{display:block;width:100%;height:auto}
  .karta .p{position:absolute;transform:translate(-50%,-100%);background:#fff;border:2px solid #1F2937;border-radius:6px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;pointer-events:none}
  .karta .p.ungefar{border-style:dashed;color:#92400E}
  .karta .p.vald{background:var(--accent);border-color:var(--accent);color:#fff;z-index:2}
  .karta .p::after{content:'';position:absolute;left:50%;bottom:-6px;width:8px;height:8px;margin-left:-4px;background:inherit;border-radius:50%;border:2px solid #1F2937}
</style>
</head>
<body>
<header><div><strong>Serviceappen</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Serviceappen</h1>
    <p class="lead">Personalen tar hand om gästernas felanmälningar och ledningens uppdrag i mobilen: Mina uppgifter, ärenden
      med chatt (internt och till gästen), inköp och tidsmål.</p>
  </div>

  <section class="card">
    <h2>Appen</h2>
    <p>Öppna <a href="<?= h($adress) ?>" target="_blank" rel="noopener"><?= h($adress) ?></a> i mobilen och logga in med koden. Lägg den sedan
      på hemskärmen: i Safari med Dela → Lägg till på hemskärmen, i Chrome med menyn ⋮ → Lägg till på startskärmen.</p>
    <div class="siffror" id="siffror"></div>
  </section>

  <section class="card" id="kartkort" hidden>
    <h2>Var ligger platserna?</h2>
    <p>Appen visar varje fel på kartan. Välj en plats nedan och klicka sedan på kartan där den ligger. Streckade platser har bara
      ett ungefärligt läge än. Platser utan fast läge, som Stuga och Campingplats, lämnas tomma: där visas felet vid stugans
      eller platsens nummer om gästen har skrivit det.</p>
    <div class="kartval" id="kartval"></div>
    <p class="msg" id="kartmsg" role="status"></p>
    <div class="karta" id="karta"><div class="yta" id="kartyta"></div></div>
  </section>

  <section class="card">
    <h2>Personal</h2>
    <p>Varje person får en egen kod med 8 siffror. Koden visas bara när den skapas, så skriv ner den eller ge den direkt till personen.
      Ny kod eller Ta bort loggar ut personen från alla mobiler.</p>
    <p><b>Ledning</b> och <b>Admin</b> skriver uppdrag, ger ärenden till någon, sätter prioritet (1 = akut) och verifierar det som
      är klart. Har ingen av dem får alla göra allt. Övriga roller tar, gör och markerar ärenden som klara.</p>
    <form class="add" id="addForm">
      <div><label for="namn">Namn</label><input id="namn" type="text" maxlength="40" placeholder="t.ex. Kim" required></div>
      <div style="flex:0 1 180px;min-width:150px"><label for="nyroll">Roll</label><select id="nyroll" class="roll" style="height:40px;width:100%"></select></div>
      <button class="btn pri">Lägg till</button>
    </form>
    <div id="kod"></div>
    <p class="msg bad" id="msg" role="status"></p>
    <div class="list" id="list"></div>
  </section>
</main>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const datum = (iso) => iso ? new Date(iso).toLocaleString('sv-SE', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'aldrig';
const listEl = document.getElementById('list'), kodEl = document.getElementById('kod'), msg = document.getElementById('msg');
let roller = {};
const rollval = (vald) => Object.entries(roller).map(([k, n]) => `<option value="${esc(k)}"${k === vald ? ' selected' : ''}>${esc(n)}</option>`).join('');

async function api(action, body) {
  const r = await fetch('api.php?action=' + action, { method: body ? 'POST' : 'GET',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}
function visaKod(namn, kod) {
  kodEl.innerHTML = `<div class="kod">Koden till <strong>${esc(namn)}</strong>:<b>${esc(kod.slice(0, 4) + ' ' + kod.slice(4))}</b>Den visas bara nu.</div>`;
}
function render(list) {
  listEl.innerHTML = list.length ? list.map((p) => `<div class="row"><div class="who"><strong>${esc(p.namn)}</strong>
    <div class="meta">Senast inloggad: ${esc(datum(p.senast))}</div></div>
    <div class="tools"><select class="roll" data-id="${esc(p.id)}" aria-label="Roll för ${esc(p.namn)}">${rollval(p.roll)}</select>
    <button class="btn sm" data-a="code" data-id="${esc(p.id)}" data-n="${esc(p.namn)}">Ny kod</button>
    <button class="btn sm del" data-a="delete" data-id="${esc(p.id)}" data-n="${esc(p.namn)}">Ta bort</button></div></div>`).join('')
    : '<p class="empty">Ingen personal än. Lägg till den första ovan.</p>';
}
document.getElementById('addForm').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  msg.textContent = '';
  const namn = document.getElementById('namn').value.trim();
  try {
    const d = await api('serviceadmin_add', { namn, roll: document.getElementById('nyroll').value });
    visaKod(namn, d.kod);
    render(d.personal);
    document.getElementById('namn').value = '';
  } catch (e) { msg.textContent = e.message; }
});
listEl.addEventListener('change', async (ev) => {
  const s = ev.target.closest('select.roll');
  if (!s) return;
  msg.textContent = '';
  try { render((await api('serviceadmin_roll', { id: s.dataset.id, roll: s.value })).personal); } catch (e) { msg.textContent = e.message; }
});
listEl.addEventListener('click', async (ev) => {
  const b = ev.target.closest('button[data-a]');
  if (!b) return;
  msg.textContent = '';
  const n = b.dataset.n;
  if (b.dataset.a === 'delete' && !confirm(`Ta bort ${n}? ${n} loggas ut från appen.`)) return;
  if (b.dataset.a === 'code' && !confirm(`Ge ${n} en ny kod? Den gamla slutar gälla och ${n} loggas ut.`)) return;
  try {
    const d = await api('serviceadmin_' + b.dataset.a, { id: b.dataset.id });
    if (d.kod) visaKod(n, d.kod); else kodEl.innerHTML = '';
    render(d.personal);
  } catch (e) { msg.textContent = e.message; }
});
// Kartan: välj en plats, klicka på kartan.
let karta = null, vald = null;
const kartval = document.getElementById('kartval'), kartyta = document.getElementById('kartyta'), kartmsg = document.getElementById('kartmsg');
function ritaKarta() {
  if (!karta) return;
  document.getElementById('kartkort').hidden = false;
  kartval.innerHTML = karta.val.map((p) => {
    const l = karta.platser[p];
    return `<button type="button" data-p="${esc(p)}" aria-pressed="${p === vald}" class="${l && l.ungefar ? 'ungefar' : ''}">${esc(p)}${l ? (l.ungefar ? ' · ungefär' : ' ✓') : ''}</button>`;
  }).join('');
  kartyta.innerHTML = `<img src="${esc('..' + karta.bild)}" width="${karta.w}" height="${karta.h}" alt="Kartan">` +
    Object.entries(karta.platser).map(([p, l]) => `<span class="p${l.ungefar ? ' ungefar' : ''}${p === vald ? ' vald' : ''}" style="left:${l.x}%;top:${l.y}%">${esc(p.replace(/servicehuset /, '').replace(/ \(gamla\)/, ''))}</span>`).join('');
  kartmsg.textContent = vald ? `Klicka på kartan där ${vald} ligger.` + (karta.platser[vald] ? ' ' : '') : 'Välj en plats ovan.';
  if (vald && karta.platser[vald] && !karta.platser[vald].ungefar) kartmsg.innerHTML = esc(`Klicka på kartan där ${vald} ligger.`) + ' <button type="button" class="btn sm del" id="kartbort">Ta bort läget</button>';
}
kartval.addEventListener('click', (ev) => { const b = ev.target.closest('button[data-p]'); if (b) { vald = b.dataset.p; ritaKarta(); } });
kartmsg.addEventListener('click', async (ev) => {
  if (ev.target.id !== 'kartbort') return;
  try { karta = (await api('serviceadmin_karta', { plats: vald, bort: true })).karta; ritaKarta(); } catch (e) { kartmsg.textContent = e.message; }
});
kartyta.addEventListener('click', async (ev) => {
  if (!vald) { kartmsg.textContent = 'Välj först en plats ovan.'; return; }
  const r = kartyta.getBoundingClientRect();
  const x = (ev.clientX - r.left) / r.width * 100, y = (ev.clientY - r.top) / r.height * 100;
  try {
    karta = (await api('serviceadmin_karta', { plats: vald, x, y })).karta;
    ritaKarta();
    kartmsg.textContent = `${vald} är placerad. Välj nästa plats.`;
  } catch (e) { kartmsg.textContent = e.message; }
});

api('serviceadmin_list').then((d) => {
  roller = d.roller;
  document.getElementById('nyroll').innerHTML = rollval('vaktmastare');
  render(d.personal);
  karta = d.karta;
  ritaKarta();
  const s = d.statistik;
  document.getElementById('siffror').innerHTML = `<div><b>${s.ny + s.tilldelad + s.pagar}</b><span>öppna</span></div><div><b>${s.overMal}</b><span>över tidsmålet</span></div>
    <div><b>${s.inkop}</b><span>väntar på inköp</span></div><div><b>${s.klaraIdag}</b><span>klara i dag</span></div>`;
}).catch((e) => { listEl.innerHTML = `<p class="empty">${esc(e.message)}</p>`; });
</script>
</body>
</html>
