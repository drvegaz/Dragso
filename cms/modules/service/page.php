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
  /* Rutiner (2.1) */
  .rad{display:flex;gap:8px 12px;flex-wrap:wrap;align-items:end;margin:0 0 12px}
  .rad>div{flex:1;min-width:160px}
  .rad>div.smal{flex:0 1 120px;min-width:100px}
  select.f,input.f{width:100%;height:40px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff}
  textarea.f{width:100%;min-height:70px;padding:8px 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;resize:vertical}
  .chk{display:inline-flex;gap:6px;align-items:center;font-weight:400;font-size:14px;margin:0 14px 0 0;cursor:pointer}
  .dagar{display:flex;gap:4px;flex-wrap:wrap}
  .dagar label{display:inline-flex;align-items:center;gap:4px;border:1px solid #D1D5DB;border-radius:999px;padding:4px 10px;font-weight:400;font-size:14px;cursor:pointer;margin:0}
  .redigera{border:2px solid var(--accent);padding:16px;margin:12px 0 0;background:#FCFBF9}
  .redigera h3{margin:0 0 12px;font-size:16px}
  .stegen{display:grid;gap:8px;margin:8px 0 12px}
  .stegr{border:1px solid #E4E0D9;background:#fff;padding:10px 12px;display:grid;gap:8px}
  .stegr.rubrik{background:#F5F3EF}
  .stegr .topp{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
  .stegr .topp .nr{font-weight:700;color:#6B7280;min-width:22px}
  .stegr .topp select{flex:0 0 120px;height:36px;border:1px solid #CFC9BF;font:inherit;font-size:14px;background:#fff}
  .stegr .topp input[type=text]{flex:1;min-width:180px;height:36px}
  .stegr details summary{cursor:pointer;font-size:14px;color:#374151}
  .stegr .instr{display:grid;gap:8px;margin:8px 0 0}
  .stegr .media{display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:14px}
  .stegr .media img,.stegr .media video{height:80px;max-width:160px;object-fit:cover;border:1px solid #E4E0D9}
  .stegr .grans{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:14px}
  .stegr .grans input:not([type=checkbox]){width:90px;height:34px;padding:0 8px;border:1px solid #CFC9BF;font:inherit}
  .lagg{display:flex;gap:6px;flex-wrap:wrap;align-items:center;font-size:14px}
  .bricka{display:inline-block;font-size:12px;font-weight:600;border-radius:999px;padding:1px 8px;background:#F3F4F6;color:#374151}
  .bricka.rod{background:#FEE2E2;color:#991B1B}
  .bricka.gron{background:#DCFCE7;color:#166534}
  .qr{font:13px ui-monospace,Consolas,monospace;word-break:break-all;color:#374151}
</style>
</head>
<body>
<header><div><strong>Serviceappen</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Serviceappen</h1>
    <p class="lead">Personalen tar hand om gästernas felanmälningar och ledningens uppdrag i mobilen: Mina uppgifter, ärenden
      med chatt (internt och till gästen, som får besked med e-post), inköp, tidsmål och rutiner med checklistor.</p>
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

  <section class="card" id="rutinkort">
    <h2>Rutiner</h2>
    <p>Checklistor som personalen går igenom i appen, t.ex. städning av servicehusen eller öppning av receptionen. Varje steg kan
      ha en instruktion med bild eller video. Nej på en ja/nej-fråga eller en siffra utanför gränserna blir en avvikelse som kan bli
      ett ärende. Personen signerar när allt är gjort, och ledningen kan kontrollsignera. Ändrar du stegen sparas en ny version;
      det som redan är gjort behåller den version som gällde.</p>
    <div class="list" id="rutinlista"></div>
    <p style="margin:12px 0 0"><button type="button" class="btn pri" id="nyrutin">Ny rutin</button></p>
    <div id="redigera"></div>
    <p class="msg bad" id="rutinmsg" role="status"></p>
  </section>

  <section class="card" id="korningkort" hidden>
    <h2>Genomförda rutiner</h2>
    <p>De senaste 60 dagarna. Rapporten går att skriva ut eller spara som PDF.</p>
    <div class="list" id="korninglista"></div>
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

// Rutinerna.
const VECKODAGAR = ['mån', 'tis', 'ons', 'tor', 'fre', 'lör', 'sön'];
const appAdress = new URL(<?= json_encode($adress) ?>, location.href).href.replace(/#.*$/, '');
const rutinlista = document.getElementById('rutinlista'), redEl = document.getElementById('redigera'), rutinmsg = document.getElementById('rutinmsg');
let R = null, red = null;
const filUrl = (f) => 'api.php?action=serviceadmin_rutinfil&f=' + encodeURIComponent(f);
const nyttSteg = (typ) => ({ id: '', typ, text: '', frivillig: false, hjalp: {}, min: null, max: null, enhet: '' });
function schema(r) {
  let t = r.upprepa === 'vecka' ? r.dagar.split(',').map((d) => VECKODAGAR[d - 1]).join(', ')
    : r.upprepa === 'manad' ? `den ${r.manadsdag} varje månad` : (R.upprepa[r.upprepa] || '');
  if (r.upprepa !== 'behov' && r.senast) t += ` · klar ${r.senast}`;
  if (r.fran) t += ` · ${r.fran} – ${r.till}`;
  const vem = r.person ? (R.personal.find((p) => p.id === r.person) || {}).namn : r.roll ? R.roller[r.roll] : '';
  return t + (vem ? ` · ${vem}` : '');
}
function ritaRutiner() {
  rutinlista.innerHTML = R.rutiner.length ? R.rutiner.map((r) => {
    const steg = r.steg.filter((s) => s.typ !== 'rubrik').length;
    const miss = r.missade.length ? `<span class="bricka rod" title="${esc(r.missade.join(', '))}">${r.missade.length} ${r.missade.length === 1 ? 'dag' : 'dagar'} inte gjord</span>` : '';
    return `<div class="row"><div class="who"><strong>${esc(r.namn)}</strong> ${r.aktiv ? '' : '<span class="bricka">avstängd</span>'} ${miss}
      <div class="meta">${esc(schema(r))}${r.plats ? ' · ' + esc(r.plats) : ''} · ${steg} steg · version ${r.versionNr}</div>
      <div class="qr">${esc(appAdress + '#/rutin/' + r.id)}</div></div>
      <div class="tools"><button class="btn sm" data-r="red" data-id="${r.id}">Ändra</button>
      <button class="btn sm" data-r="kopiera" data-id="${r.id}">Kopiera länken</button></div></div>`;
  }).join('') : '<p class="empty">Inga rutiner än.</p>';
  const k = R.korningar;
  document.getElementById('korningkort').hidden = !k.length;
  document.getElementById('korninglista').innerHTML = k.map((x) => {
    const st = { pagar: ['pågår', ''], klar: ['klar', 'gron'], kontrollerad: ['kontrollerad', 'gron'] }[x.status] || [x.status, ''];
    const avv = x.avvikelser ? ` <span class="bricka rod">${x.avvikelser} ${x.avvikelser === 1 ? 'avvikelse' : 'avvikelser'}</span>` : '';
    const vem = x.klar_namn ? `signerad av ${x.klar_namn} ${datum(x.klar)}` : `påbörjad ${datum(x.startad)}`;
    return `<div class="row"><div class="who"><strong>${esc(x.namn)}</strong> <span class="bricka ${st[1]}">${esc(st[0])}</span>${avv}
      <div class="meta">${esc(x.datum)} · ${esc(vem)}${x.kontroll_namn ? ' · kontrollerad av ' + esc(x.kontroll_namn) : ''}${x.totalt ? ` · ${x.klara} av ${x.totalt} steg` : ''}</div></div>
      <div class="tools"><a class="btn sm" href="api.php?action=serviceadmin_rapport&korning=${x.id}" target="_blank" rel="noopener">Rapport (PDF)</a></div></div>`;
  }).join('');
}
function ritaRed() {
  if (!red) { redEl.innerHTML = ''; return; }
  const v = (k) => esc(red[k] ?? '');
  const opt = (o, val) => Object.entries(o).map(([k, n]) => `<option value="${esc(k)}"${k === val ? ' selected' : ''}>${esc(n)}</option>`).join('');
  const dagar = String(red.dagar || '').split(',');
  redEl.innerHTML = `<div class="redigera"><h3>${red.id ? 'Ändra rutinen' : 'Ny rutin'}</h3>
    <div class="rad"><div><label for="r-namn">Namn</label><input class="f" id="r-namn" data-f="namn" maxlength="120" value="${v('namn')}" placeholder="t.ex. Städning servicehus 1"></div>
      <div><label for="r-plats">Plats</label><input class="f" id="r-plats" data-f="plats" maxlength="200" value="${v('plats')}" list="r-platser" placeholder="t.ex. Servicehus 1"></div></div>
    <datalist id="r-platser">${R.platser.map((p) => `<option value="${esc(p)}">`).join('')}</datalist>
    <div class="rad"><div><label for="r-upprepa">Hur ofta</label><select class="f" id="r-upprepa" data-f="upprepa">${opt(R.upprepa, red.upprepa)}</select></div>
      ${red.upprepa === 'vecka' ? `<div style="flex:2"><label>Veckodagar</label><div class="dagar">${VECKODAGAR.map((d, i) => `<label><input type="checkbox" data-dag="${i + 1}"${dagar.includes(String(i + 1)) ? ' checked' : ''}>${d}</label>`).join('')}</div></div>` : ''}
      ${red.upprepa === 'manad' ? `<div class="smal"><label for="r-md">Dag i månaden</label><input class="f" id="r-md" data-f="manadsdag" type="number" min="1" max="31" value="${v('manadsdag')}"></div>` : ''}
      ${red.upprepa !== 'behov' ? `<div class="smal"><label for="r-start">Börjar</label><input class="f" id="r-start" data-f="start" type="time" value="${v('start')}"></div>
      <div class="smal"><label for="r-senast">Klar senast</label><input class="f" id="r-senast" data-f="senast" type="time" value="${v('senast')}"></div>` : ''}</div>
    <div class="rad"><div class="smal"><label for="r-fran">Säsong från</label><input class="f" id="r-fran" data-f="fran" maxlength="5" placeholder="05-01" value="${v('fran')}"></div>
      <div class="smal"><label for="r-till">Säsong till</label><input class="f" id="r-till" data-f="till" maxlength="5" placeholder="09-30" value="${v('till')}"></div>
      <div><label for="r-roll">Görs av roll</label><select class="f" id="r-roll" data-f="roll"><option value="">Alla</option>${opt(R.roller, red.roll)}</select></div>
      <div><label for="r-person">eller person</label><select class="f" id="r-person" data-f="person"><option value="">Ingen särskild</option>${opt(Object.fromEntries(R.personal.map((p) => [p.id, p.namn])), red.person)}</select></div></div>
    <p><label class="chk"><input type="checkbox" data-f="slutfoto"${red.slutfoto ? ' checked' : ''}>Foto när den är klar</label>
      <label class="chk"><input type="checkbox" data-f="kontroll"${red.kontroll ? ' checked' : ''}>Ledningen kontrollsignerar</label>
      <label class="chk"><input type="checkbox" data-f="aktiv"${red.aktiv ? ' checked' : ''}>Aktiv</label></p>
    <h3 style="margin-top:16px">Steg</h3>
    <div class="stegen" id="stegen">${red.steg.map(stegRad).join('')}</div>
    <div class="lagg">Lägg till: ${Object.entries(R.stegtyper).map(([k, n]) => `<button type="button" class="btn sm" data-ny="${k}">${esc(n)}</button>`).join('')}</div>
    <p style="margin:16px 0 0;display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn pri" data-r="spara">Spara</button>
      <button type="button" class="btn" data-r="stang">Avbryt</button>
      ${red.id ? '<button type="button" class="btn del" data-r="bort" style="margin-left:auto">Ta bort rutinen</button>' : ''}</p></div>`;
}
function stegRad(s, i) {
  const n = red.steg.length;
  const verktyg = `<button type="button" class="btn sm" data-s="upp" data-i="${i}"${i ? '' : ' disabled'} aria-label="Flytta upp">↑</button>
    <button type="button" class="btn sm" data-s="ned" data-i="${i}"${i < n - 1 ? '' : ' disabled'} aria-label="Flytta ned">↓</button>
    <button type="button" class="btn sm del" data-s="bort" data-i="${i}" aria-label="Ta bort steget">✕</button>`;
  const typ = `<select data-i="${i}" data-k="typ" aria-label="Typ">${Object.entries(R.stegtyper).map(([k, t]) => `<option value="${k}"${k === s.typ ? ' selected' : ''}>${esc(t)}</option>`).join('')}</select>`;
  const text = `<input type="text" data-i="${i}" data-k="text" maxlength="200" value="${esc(s.text)}" placeholder="${s.typ === 'rubrik' ? 'Rubrik, t.ex. Damtoaletter' : 'Vad ska göras?'}" aria-label="Text">`;
  if (s.typ === 'rubrik') return `<div class="stegr rubrik"><div class="topp"><span class="nr">§</span>${typ}${text}${verktyg}</div></div>`;
  const h = s.hjalp || {};
  const nr = red.steg.slice(0, i + 1).filter((x) => x.typ !== 'rubrik').length;
  return `<div class="stegr"><div class="topp"><span class="nr">${nr}</span>${typ}${text}${verktyg}</div>
    <div class="grans"><label class="chk"><input type="checkbox" data-i="${i}" data-k="frivillig"${s.frivillig ? ' checked' : ''}>Frivilligt</label>
      ${s.typ === 'siffra' ? `Lägst <input data-i="${i}" data-k="min" inputmode="decimal" value="${esc(s.min ?? '')}" aria-label="Lägsta värde">
      Högst <input data-i="${i}" data-k="max" inputmode="decimal" value="${esc(s.max ?? '')}" aria-label="Högsta värde">
      Enhet <input data-i="${i}" data-k="enhet" maxlength="12" value="${esc(s.enhet ?? '')}" placeholder="°C" aria-label="Enhet">` : ''}</div>
    <details${h.text || h.bild || h.video ? ' open' : ''}><summary>Instruktion${h.text || h.bild || h.video ? '' : ' (ingen)'}</summary><div class="instr">
      <textarea class="f" data-i="${i}" data-k="hjalp.text" maxlength="2000" placeholder="Hur steget görs, vad man ska tänka på" aria-label="Instruktion">${esc(h.text || '')}</textarea>
      <div class="media">${h.bild ? `<img src="${esc(filUrl(h.bild))}" alt=""><button type="button" class="btn sm del" data-s="utan" data-vad="bild" data-i="${i}">Ta bort bilden</button>`
        : `<label class="btn sm">Lägg till bild<input type="file" accept="image/*" hidden data-fil="bild" data-i="${i}"></label>`}
        ${h.video ? `<video src="${esc(filUrl(h.video))}" muted playsinline preload="metadata"></video><button type="button" class="btn sm del" data-s="utan" data-vad="video" data-i="${i}">Ta bort videon</button>`
        : `<label class="btn sm">Lägg till video<input type="file" accept="video/mp4,video/webm,video/quicktime" hidden data-fil="video" data-i="${i}"></label>`}</div></div></details></div>`;
}
function oppnaRed(r) {
  red = r ? JSON.parse(JSON.stringify(r)) : { id: 0, namn: '', plats: '', upprepa: 'dag', dagar: '', manadsdag: 1, start: '', senast: '', fran: '', till: '',
    roll: '', person: '', kontroll: false, slutfoto: false, aktiv: true, steg: [nyttSteg('bock')] };
  red.steg.forEach((s) => { if (s.typ !== 'rubrik') s.hjalp = s.hjalp || {}; });
  rutinmsg.textContent = '';
  ritaRed();
  redEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
function satt(i, k, v) {
  const s = red.steg[i];
  if (k === 'hjalp.text') s.hjalp.text = v; else s[k] = v;
}
rutinlista.addEventListener('click', (ev) => {
  const b = ev.target.closest('button[data-r]');
  if (!b) return;
  const r = R.rutiner.find((x) => x.id === Number(b.dataset.id));
  if (b.dataset.r === 'red') oppnaRed(r);
  if (b.dataset.r === 'kopiera') navigator.clipboard.writeText(appAdress + '#/rutin/' + r.id).then(() => { b.textContent = 'Kopierad'; setTimeout(() => { b.textContent = 'Kopiera länken'; }, 1500); });
});
document.getElementById('nyrutin').addEventListener('click', () => oppnaRed(null));
redEl.addEventListener('input', (ev) => {
  const t = ev.target;
  if (t.dataset.f && t.type !== 'checkbox' && t.tagName !== 'SELECT') red[t.dataset.f] = t.value;
  else if (t.dataset.k && t.type !== 'checkbox' && t.tagName !== 'SELECT') satt(Number(t.dataset.i), t.dataset.k, t.value);
});
redEl.addEventListener('change', async (ev) => {
  const t = ev.target;
  if (t.dataset.f) { red[t.dataset.f] = t.type === 'checkbox' ? t.checked : t.value; if (t.dataset.f === 'upprepa') ritaRed(); return; }
  if (t.dataset.dag) { red.dagar = [...redEl.querySelectorAll('[data-dag]:checked')].map((x) => x.dataset.dag).join(','); return; }
  if (t.dataset.k === 'frivillig') { satt(Number(t.dataset.i), 'frivillig', t.checked); return; }
  if (t.dataset.k === 'typ') {
    const s = red.steg[Number(t.dataset.i)];
    s.typ = t.value;
    if (s.typ !== 'rubrik') s.hjalp = s.hjalp || {};
    ritaRed();
    return;
  }
  if (t.dataset.fil && t.files[0]) {
    const i = Number(t.dataset.i), vad = t.dataset.fil;
    const fd = new FormData();
    fd.append('fil', t.files[0]);
    rutinmsg.textContent = vad === 'video' ? 'Laddar upp videon …' : 'Laddar upp bilden …';
    try {
      const r = await fetch('api.php?action=serviceadmin_rutin_fil', { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body: fd });
      const d = await r.json().catch(() => ({}));
      if (!r.ok) throw new Error(d.error || 'Filen gick inte att ladda upp.');
      red.steg[i].hjalp[vad] = d.fil;
      rutinmsg.textContent = '';
      ritaRed();
    } catch (e) { rutinmsg.textContent = e.message; }
  }
});
redEl.addEventListener('click', async (ev) => {
  const b = ev.target.closest('button');
  if (!b) return;
  if (b.dataset.ny) { red.steg.push(nyttSteg(b.dataset.ny)); ritaRed(); const f = redEl.querySelectorAll('.stegr input[type=text]'); f[f.length - 1]?.focus(); return; }
  if (b.dataset.s) {
    const i = Number(b.dataset.i), st = red.steg;
    if (b.dataset.s === 'upp' && i > 0) [st[i - 1], st[i]] = [st[i], st[i - 1]];
    if (b.dataset.s === 'ned' && i < st.length - 1) [st[i + 1], st[i]] = [st[i], st[i + 1]];
    if (b.dataset.s === 'bort') { if ((st[i].text || '').trim() && !confirm(`Ta bort steget "${st[i].text}"?`)) return; st.splice(i, 1); }
    if (b.dataset.s === 'utan') delete st[i].hjalp[b.dataset.vad];
    ritaRed();
    return;
  }
  if (b.dataset.r === 'stang') { red = null; ritaRed(); rutinmsg.textContent = ''; return; }
  if (b.dataset.r === 'bort') {
    if (!confirm(`Ta bort rutinen "${red.namn}"? Det som redan är gjort finns kvar i rapporterna.`)) return;
    try { R = await api('serviceadmin_rutin_bort', { id: red.id }); red = null; ritaRed(); ritaRutiner(); } catch (e) { rutinmsg.textContent = e.message; }
    return;
  }
  if (b.dataset.r === 'spara') {
    rutinmsg.textContent = '';
    const body = { ...red, dagar: String(red.dagar || '').split(',').filter(Boolean).map(Number) };
    b.disabled = true;
    try {
      R = await api('serviceadmin_rutin_spara', body);
      const r = R.rutiner.find((x) => x.id === R.id);
      ritaRutiner();
      red = null;
      ritaRed();
      rutinmsg.innerHTML = `<span style="color:#166534">Sparad${r ? ` (version ${r.versionNr})` : ''}.</span>`;
    } catch (e) { rutinmsg.textContent = e.message; b.disabled = false; }
  }
});
api('serviceadmin_rutiner').then((d) => { R = d; ritaRutiner(); }).catch((e) => { rutinlista.innerHTML = `<p class="empty">${esc(e.message)}</p>`; });

api('serviceadmin_list').then((d) => {
  roller = d.roller;
  document.getElementById('nyroll').innerHTML = rollval('vaktmastare');
  render(d.personal);
  karta = d.karta;
  ritaKarta();
  const s = d.statistik;
  document.getElementById('siffror').innerHTML = `<div><b>${s.ny + s.tilldelad + s.pagar}</b><span>öppna</span></div><div><b>${s.overMal}</b><span>över tidsmålet</span></div>
    <div><b>${s.inkop}</b><span>väntar på inköp</span></div><div><b>${s.klaraIdag}</b><span>klara i dag</span></div>
    ${s.rutinerIdag ? `<div><b>${s.rutinerKlara} av ${s.rutinerIdag}</b><span>rutiner klara i dag</span></div>` : ''}`;
}).catch((e) => { listEl.innerHTML = `<p class="empty">${esc(e.message)}</p>`; });
</script>
</body>
</html>
