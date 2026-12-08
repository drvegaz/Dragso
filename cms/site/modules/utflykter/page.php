<?php
// Modulen "utflykter": korten under "Utflykter från Dragsö" på sidan Hitta hit. Sparas och publiceras direkt. Körs via
// cms/page.php, som redan har kontrollerat inloggningen.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Utflykter – <?= h(config()['site_name']) ?></title>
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
  .tools{display:flex;gap:4px;margin-left:auto}
  label,.lbl{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
  input[type=text],textarea{min-height:38px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff;width:100%}
  textarea{padding:8px 10px;resize:vertical;min-height:64px}
  .g{display:grid;gap:10px 12px}
  .hint{color:#6B7280;font-size:13px;margin:2px 0 0;font-weight:400}
  .lank{display:grid;grid-template-columns:1fr 2fr 36px;gap:6px;margin-bottom:6px}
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
  @media (max-width:640px){.lank{grid-template-columns:1fr 36px}.lank input:nth-child(2){grid-column:1}.tools{margin-left:0;width:100%}}
</style>
</head>
<body>
<header><div><strong>Utflykter</strong><a href="<?= h(edit_url('hitta-hit.php')) ?>">← Till sidan Hitta hit</a></div></header>
<main>
  <div>
    <h1>Utflykter</h1>
    <p class="lead">Korten under <em>Utflykter från Dragsö</em> på sidan <em>Hitta hit</em>. Här lägger du till, tar bort och flyttar utflykter och ger dem knappar till deras webbplatser. Namn, text och knapptext kan du också ändra direkt på sidan. Ändringarna syns på webbplatsen när du sparar. Nya texter översätts under <strong>Språk</strong>.</p>
  </div>
  <div id="lista" class="g"></div>
  <div class="bar"><button class="btn" type="button" id="ny">+ Utflykt</button></div>
</main>
<div class="save"><div>
  <span class="msg" id="msg" role="status"></span>
  <button class="btn" type="button" id="undo" disabled>Ångra ändringar</button>
  <button class="btn pri" type="button" id="save" disabled>Spara och publicera</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const MAX = 12, MAX_LANK = 3, KNAPP = 'Till webbplatsen';
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const $ = (id) => document.getElementById(id);
const msg = $('msg'), saveBtn = $('save'), undoBtn = $('undo'), lista = $('lista');
let L = [], saved = '', base = '', nyId = null;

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

function card(x, i) {
  const n = L.length;
  const lankar = x.links.map((l, j) => `<div class="lank"><input type="text" data-lank="${j}" data-f="label" maxlength="80" value="${esc(l.label)}" placeholder="${KNAPP}" aria-label="Knapptext (knapp ${j + 1})"><input type="text" data-lank="${j}" data-f="href" maxlength="500" value="${esc(l.href)}" placeholder="https://…" aria-label="Adress (knapp ${j + 1})"><button class="btn sm del" type="button" data-m="lank-del" data-j="${j}" title="Ta bort knappen">×</button></div>`).join('');
  return `<section class="card${x.id === nyId ? ' ny' : ''}" data-i="${i}">
    <div class="top"><span class="no">${esc(x.name || 'Ny utflykt')}</span>
      <div class="tools"><button class="btn sm" type="button" data-m="upp" title="Flytta upp"${i === 0 ? ' disabled' : ''}>↑</button>
        <button class="btn sm" type="button" data-m="ner" title="Flytta ner"${i === n - 1 ? ' disabled' : ''}>↓</button>
        <button class="btn sm del" type="button" data-m="del">Ta bort</button></div></div>
    <div><label for="n${i}">Namn</label><input id="n${i}" type="text" data-k="name" maxlength="80" value="${esc(x.name)}" placeholder="Till exempel Wämöparken"></div>
    <div><label for="t${i}">Text</label><textarea id="t${i}" data-k="text" maxlength="300" placeholder="En eller två meningar om utflykten">${esc(x.text)}</textarea></div>
    <div><span class="lbl">Knappar</span>${lankar || '<p class="hint">Inga knappar.</p>'}
      <button class="btn sm" type="button" data-m="lank-ny"${x.links.length >= MAX_LANK ? ' disabled' : ''}>+ Knapp</button>
      <p class="hint">Knapptext och adress, till exempel <em>Till webbplatsen</em> och https://ark56.se. Adresser utanför sajten öppnas i en ny flik.</p></div>
  </section>`;
}

function render() {
  lista.innerHTML = L.length ? L.map(card).join('') : '<p class="empty">Inga utflykter. Tryck <strong>+ Utflykt</strong>.</p>';
  updateBar();
}

lista.addEventListener('input', (e) => {
  const c = e.target.closest('[data-i]'); if (!c) return;
  const x = L[+c.dataset.i], t = e.target;
  if (t.dataset.lank !== undefined) x.links[+t.dataset.lank][t.dataset.f] = t.value;
  else if (t.dataset.k) x[t.dataset.k] = t.value;
  else return;
  if (t.dataset.k === 'name') c.querySelector('.no').textContent = x.name || 'Ny utflykt';
  updateBar();
});
lista.addEventListener('click', (e) => {
  const b = e.target.closest('button[data-m]'), c = e.target.closest('[data-i]'); if (!b || !c) return;
  const i = +c.dataset.i, x = L[i], m = b.dataset.m;
  if (m === 'lank-ny') { x.links.push({ label: KNAPP, href: '' }); render(); document.querySelector(`[data-i="${i}"] .lank:last-of-type input[data-f="href"]`)?.focus(); return; }
  if (m === 'lank-del') { x.links.splice(+b.dataset.j, 1); render(); return; }
  if (m === 'del') { if (!confirm('Ta bort "' + (x.name || 'utflykten') + '" från sidan Hitta hit?')) return; L.splice(i, 1); render(); return; }
  const j = m === 'upp' ? i - 1 : i + 1; [L[i], L[j]] = [L[j], L[i]];
  render();
  document.querySelector(`[data-i="${j}"] [data-m="${m}"]`)?.focus();
});

const slug = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 30) || 'utflykt';
function nyttId(namn) {
  let id = slug(namn), n = 2;
  while (L.some(x => x.id === id)) id = slug(namn) + '-' + n++;
  return id;
}
$('ny').onclick = () => {
  const x = { id: '', name: '', text: '', links: [{ label: KNAPP, href: '' }] };
  x.id = nyId = nyttId('ny-' + Date.now().toString(36));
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
    x.name = ren(x.name); x.text = ren(x.text);
    x.links = x.links.map(l => ({ label: ren(l.label) || KNAPP, href: ren(l.href) })).filter(l => l.href);
    // www.exempel.se utan https:// får https:// framför.
    x.links.forEach(l => { if (/^www\./i.test(l.href)) l.href = 'https://' + l.href; });
    // Nya kort får ett id efter namnet (översättningarna följer det).
    if (/^ny-/.test(x.id)) { const gammalt = x.id; x.id = ''; x.id = nyttId(x.name); if (nyId === gammalt) nyId = x.id; }
  });
}
function problem() {
  for (const x of L) {
    if (!x.name) return 'En utflykt saknar namn.';
    const fel = x.links.find(l => !/^(https?:\/\/\S+|mailto:\S+|tel:[\d+\- ]+|[\w-]+\.php)$/.test(l.href));
    if (fel) return x.name + ': adressen ' + fel.href + ' ser inte ut som en webbadress. Börja med https://.';
  }
  return null;
}

saveBtn.onclick = async () => {
  stada();
  const p = problem();
  if (p) { render(); setMsg(p, 'bad'); return; }
  saveBtn.disabled = true;
  setMsg('Sparar…');
  try { load(await api('utflykter_save', { items: L, base })); setMsg('Sparat och publicerat.', 'good'); }
  catch (x) { render(); setMsg(x.message, 'bad'); saveBtn.disabled = false; }
};

function load(d) {
  L = d.items;
  L.forEach(x => { x.links ||= []; });
  saved = state();
  base = d.base;
  render();
}

addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
api('utflykter').then(load).catch(x => { lista.innerHTML = `<p class="empty">${esc(x.message)}</p>`; });
</script>
</body>
</html>
