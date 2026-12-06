<?php
// Modulen "sok": sidan Sök och ersätt (1.31). Körs via cms/page.php (inloggningen är kontrollerad). ?q= fyller i sökningen.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sök och ersätt – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico?v=2" sizes="any">
<link rel="icon" href="../favicon.svg?v=2" type="image/svg+xml">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff}
  header div{max-width:1040px;margin:0 auto;padding:12px 20px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:1040px;margin:0 auto;padding:24px 20px 40px;display:flex;flex-direction:column;gap:16px}
  h1{font-size:26px;margin:0} h2{font-size:18px;margin:0}
  .lead{color:#4B5563;margin:4px 0 0}
  .card{background:#fff;border:1px solid #E4E0D9;padding:18px 20px;display:flex;flex-direction:column;gap:12px}
  label{font-weight:600;font-size:14px}
  .row{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
  input[type=text],select{height:42px;padding:0 12px;border:1px solid #CFC9BF;font:inherit;background:#fff;color:inherit}
  #q{flex:1 1 360px;height:46px;font-size:17px}
  input[type=text]:focus,select:focus{outline:2px solid var(--accent);outline-offset:1px}
  .chip{height:34px;padding:0 12px;border:1px solid #D1D5DB;background:#fff;border-radius:999px;font:inherit;font-size:14px;font-weight:600;cursor:pointer;color:#1F2937}
  .chip[aria-pressed=true]{background:#1F2937;border-color:#1F2937;color:#fff}
  .hint{margin:0;font-size:14px;color:#4B5563}
  .sum{display:flex;flex-wrap:wrap;gap:4px 16px;align-items:baseline}
  .sum span{color:#4B5563;font-size:14px}
  .group{background:#fff;border:1px solid #E4E0D9}
  .ghead{display:flex;flex-wrap:wrap;gap:4px 12px;align-items:baseline;padding:12px 18px;border-bottom:1px solid #F0EDE8}
  .ghead b{font-size:16px}
  .ghead .grow{flex:1}
  .ghead a{font-size:14px;font-weight:600;color:#1D4ED8}
  .same{margin:0;padding:10px 18px 0;font-size:14px;color:#4B5563}
  .hit{display:grid;grid-template-columns:28px minmax(0,1fr);gap:4px 10px;padding:12px 18px}
  .hit + .hit{border-top:1px solid #F7F5F2}
  .hit input{width:20px;height:20px;margin:2px 0 0;accent-color:var(--accent)}
  .where{display:flex;flex-wrap:wrap;gap:6px 10px;align-items:center;font-size:13px;font-weight:600;color:#4B5563}
  .badge{font-size:12px;font-weight:700;padding:2px 8px;border-radius:999px;background:#FEF3C7;color:#78350F}
  .badge.mod{background:#E0E7FF;color:#312E81}
  .txt{overflow-wrap:anywhere}
  mark{background:#FDE68A;color:#1F2937;padding:0 2px;border-radius:3px}
  ins{background:#DCFCE7;color:#14532D;text-decoration:none;padding:0 2px;border-radius:3px;font-weight:600}
  del{background:#FEE2E2;color:#7F1D1D;padding:0 2px;border-radius:3px}
  .done{background:#DCFCE7;border:1px solid #86EFAC;padding:14px 18px;display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center}
  .done span{flex:1 1 360px}
  .err{background:#FEE2E2;border:1px solid #FCA5A5;color:#7F1D1D;padding:12px 16px}
  .btn{height:40px;padding:0 16px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-weight:600;cursor:pointer;border-radius:6px;text-decoration:none;display:inline-flex;align-items:center}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:disabled{opacity:.45;cursor:default}
  .btn.ok{background:#16A34A;border-color:#16A34A;color:#fff}
  .empty{background:#fff;border:1px dashed #CFC9BF;padding:24px;text-align:center;color:#4B5563;margin:0}
  .note{border:1px dashed #CFC9BF;padding:14px 18px;font-size:14px;color:#374151;margin:0;white-space:pre-line}
  .bar{position:sticky;bottom:0;background:#fff;border-top:1px solid #E4E0D9;box-shadow:0 -6px 20px rgba(0,0,0,.08)}
  .bar div{max-width:1040px;margin:0 auto;padding:12px 20px;display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px}
  .bar .grow{flex:1}
  .check{display:flex;gap:8px;align-items:center;font-size:14px;font-weight:400}
  .check input{width:18px;height:18px;accent-color:var(--accent)}
  [hidden]{display:none!important}
  @media (max-width:600px){.hit{padding:12px}.ghead{padding:12px}}
</style>
</head>
<body>
<header><div><strong>Sök och ersätt</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Sök och ersätt</h1>
    <p class="lead">Hitta en text på alla sidor, i menyn, knapparna och modulerna. Ändringar sparas som utkast och syns för besökarna när du publicerar.</p>
  </div>
  <section class="card" aria-label="Sökning">
    <label for="q">Sök efter</label>
    <div class="row">
      <input id="q" type="text" maxlength="200" autocomplete="off" placeholder="Ett ord, ett pris, ett telefonnummer …">
      <select id="lang" aria-label="Språk"><option value="">Svenska</option></select>
    </div>
    <div class="row">
      <button type="button" class="chip" id="smart" aria-pressed="true">Smart: hitta också andra skrivsätt</button>
      <button type="button" class="chip" id="word" aria-pressed="false">Bara hela ord</button>
      <button type="button" class="chip" id="case" aria-pressed="false">Skilj på stora och små bokstäver</button>
    </div>
    <p class="hint" id="smartHint" hidden></p>
  </section>
  <div id="msg"></div>
  <div class="sum"><h2 id="summary">Skriv något att söka efter</h2><span id="checkedSum"></span><button type="button" class="chip" id="hiddenBtn" hidden></button></div>
  <div id="results" style="display:flex;flex-direction:column;gap:12px"></div>
  <?php if (($note = (string)(config()['search_note'] ?? '')) !== ''): ?><p class="note" id="note" hidden><?= h($note) ?></p><?php endif; ?>
</main>
<div class="bar" id="bar"><div>
  <label for="repl">Ersätt med</label>
  <input id="repl" type="text" maxlength="200" autocomplete="off" placeholder="Den nya texten" style="flex:0 1 240px">
  <label class="check" id="langBox" hidden><input type="checkbox" id="alsoLang" checked> <span id="langText">Ändra siffran på de andra språken också</span></label>
  <span class="grow"></span>
  <button type="button" class="btn pri" id="go" disabled>Ersätt</button>
</div></div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const EDIT = <?= json_encode(edit_url()) ?>;
const $ = (id) => document.getElementById(id);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const opt = { smart: true, word: false, case: false };
let data = { hits: [] }, all = { hits: [] }, checked = new Map(), languages = [], timer = 0, seq = 0, lastUndo = null, showHidden = false;

async function api(action, body, query = '') {
  const r = await fetch('api.php?action=' + action + query, { method: body ? 'POST' : 'GET', cache: 'no-store',
    headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
  const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
  if (r.status === 401) { location.href = 'index.php'; throw new Error(d.error); }
  if (!r.ok) throw new Error(d.error || 'Något gick fel.');
  return d;
}
// Språkens namn på svenska (languages.json har språkets eget namn, t.ex. English).
const SV_NAMN = { en: 'engelska', de: 'tyska', fi: 'finska', da: 'danska', no: 'norska', nb: 'norska', fr: 'franska', es: 'spanska', it: 'italienska', nl: 'nederländska', pl: 'polska' };
const namn = (l) => SV_NAMN[l.code] || l.name;
const Namn = (l) => { const n = namn(l); return n.charAt(0).toUpperCase() + n.slice(1); };
const isNum = (s) => /^\d{1,7}\s*(kr|:-|sek)?$/i.test(s.trim());

async function search(keepChecked) {
  const q = $('q').value.trim(), my = ++seq;
  history.replaceState(null, '', q ? '?m=sok&q=' + encodeURIComponent(q) : '?m=sok');
  if (!q) { data = { hits: [] }; render(); return; }
  const query = `&q=${encodeURIComponent(q)}&lang=${$('lang').value}&smart=${+opt.smart}&word=${+opt.word}&case=${+opt.case}&repl=${encodeURIComponent($('repl').value)}`;
  try {
    const d = await api('sok', null, query);
    if (my !== seq) return;
    all = d;
    // Texter som inte syns på någon sida (gamla fält) visas bara på begäran och kryssas aldrig i från början.
    data = { ...d, hits: showHidden ? d.hits : d.hits.filter(h => h.visible) };
    if (!languages.length && d.languages) { languages = d.languages; $('lang').innerHTML = '<option value="">Svenska</option>' + languages.map(l => `<option value="${esc(l.code)}">${esc(Namn(l))}</option>`).join(''); }
    if (!keepChecked) { checked = new Map(); for (const h of d.hits) if (h.replaceable) checked.set(h.path, !h.other && h.visible); }
    render();
  } catch (e) { $('msg').innerHTML = `<p class="err">${esc(e.message)}</p>`; }
}
const later = (keep) => { clearTimeout(timer); timer = setTimeout(() => search(keep), 250); };

// Grupper: sidor i ordning, och samma rad på minst tre sidor (t.ex. villkoren på stugsidorna) som en grupp.
function groups() {
  const same = new Map();
  for (const h of data.hits) if (h.rel && h.replaceable) { const k = h.rel + '\u0000' + h.text; same.set(k, [...(same.get(k) || []), h]); }
  const out = [], byPage = new Map(), used = new Set();
  for (const [, hs] of same) if (new Set(hs.map(h => h.page)).size >= 3) {
    hs.forEach(h => used.add(h));
    out.push({ title: `Samma text på ${hs.length} sidor`, same: hs.map(h => h.pageTitle).join(', '), hits: [{ ...hs[0], paths: hs.map(h => h.path) }], url: hs[0].url, first: hs[0] });
  }
  for (const h of data.hits) {
    if (used.has(h)) continue;
    if (!byPage.has(h.page)) { const g = { title: h.pageTitle, url: h.url, hits: [], first: h, module: h.module }; byPage.set(h.page, g); out.push(g); }
    byPage.get(h.page).hits.push({ ...h, paths: [h.path] });
  }
  return out;
}

function render() {
  const q = $('q').value.trim(), repl = $('repl').value.trim(), lang = $('lang').value;
  $('smartHint').hidden = !(opt.smart && q && (isNum(q) || /^\+?\d[\d\s-]{5,}\d$/.test(q)));
  if (!$('smartHint').hidden) $('smartHint').innerHTML = isNum(q)
    ? `Smart sökning hittar <b>${esc(q.match(/\d+/)[0])} kr</b>, <b>${esc(q.match(/\d+/)[0])}:-</b> och <b>${esc(q.match(/\d+/)[0])} SEK</b>. Skrivsättet på varje ställe behålls när du ersätter.`
    : 'Smart sökning hittar numret med och utan mellanslag och bindestreck.';
  if ($('note')) $('note').hidden = !q;
  const gs = groups();
  const nChecked = data.hits.filter(h => checked.get(h.path)).length;
  const pages = new Set(data.hits.map(h => h.page)).size;
  const nHidden = all.hidden || 0;
  $('summary').textContent = !q ? 'Skriv något att söka efter' : data.hits.length ? `${data.hits.length} träffar på ${pages} ${pages === 1 ? 'sida' : 'sidor'}${data.more ? ' (de första visas)' : ''}` : `Inga träffar för "${q}"`;
  $('hiddenBtn').hidden = !q || !nHidden;
  $('hiddenBtn').textContent = showHidden ? 'Dölj texter som inte syns på någon sida' : `Visa också ${nHidden} ${nHidden === 1 ? 'text' : 'texter'} som inte syns på någon sida`;
  $('checkedSum').textContent = lang ? 'Översättningar ändras under Språk' : data.hits.some(h => h.replaceable) ? `${nChecked} markerade för att ersättas` : '';
  $('results').innerHTML = gs.map((g, gi) => `<article class="group">
    <div class="ghead"><b>${esc(g.title)}</b><span class="grow"></span>
      ${g.module ? `<a href="${esc(g.url)}">Ändras under ${esc(g.title)} →</a>` : lang ? `<a href="${esc(g.url)}">Öppna under Språk →</a>` : `<a href="#" data-open="${gi}">Öppna på sidan →</a>`}</div>
    ${g.same ? `<p class="same">Står på: ${esc(g.same)}. En ruta ändrar alla.</p>` : ''}
    ${g.hits.map(h => {
      const on = h.replaceable && checked.get(h.path), showNew = on && repl && h.new !== null;
      return `<div class="hit">
        ${h.replaceable ? `<input type="checkbox" data-paths="${esc(h.paths.join('|'))}" ${on ? 'checked' : ''} aria-label="Ersätt: ${esc(h.where)}">` : '<span></span>'}
        <div><div class="where">${esc(h.where)}${h.count > 1 ? ` · ${h.count} ställen` : ''}
          ${h.other && h.replaceable ? `<span class="badge" title="De flesta träffarna handlar om ${esc(h.topic || '')}">Annat sammanhang, inte markerad</span>` : ''}
          ${h.module ? '<span class="badge mod">Ändras i modulen</span>' : ''}
          ${!h.visible ? '<span class="badge" style="background:#F3F4F6;color:#374151">Syns inte på någon sida</span>' : ''}</div>
        <div class="txt">${esc(h.pre)}${showNew ? `<del>${esc(h.match)}</del> <ins>${esc(h.new)}</ins>` : `<mark>${esc(h.match)}</mark>`}${esc(h.post)}</div></div>
      </div>`;
    }).join('')}
  </article>`).join('') || (q ? '<p class="empty">Inga träffar. Prova ett kortare ord, eller slå på Smart.</p>' : '');
  const n = data.hits.filter(h => checked.get(h.path)).length;
  $('go').textContent = `Ersätt ${n} markerade`;
  $('go').disabled = !!lang || !n || !repl;
  $('bar').hidden = !!lang || !data.hits.some(h => h.replaceable);
  $('langBox').hidden = !(languages.length && isNum(q) && isNum(repl || '0'));
  $('langText').textContent = `Ändra siffran på ${languages.map(namn).join(' och ')} också`;
  window._groups = gs;
}

// Öppna på sidan: listan med träffar följer med till redigeringsläget (Träff 2 av 14, ‹ ›).
$('results').addEventListener('click', (e) => {
  const a = e.target.closest('[data-open]');
  if (!a) return;
  e.preventDefault();
  const list = data.hits.filter(h => !h.module && h.visible).map(h => ({ path: h.path, url: h.url, page: h.page, title: h.pageTitle }));
  const first = window._groups[+a.dataset.open].first;
  sessionStorage.setItem('cms-sok', JSON.stringify({ q: $('q').value.trim(), list, back: location.href }));
  location.href = first.url + '&focus=' + encodeURIComponent(first.path);
});
$('results').addEventListener('change', (e) => {
  const c = e.target.closest('input[data-paths]');
  if (!c) return;
  for (const p of c.dataset.paths.split('|')) checked.set(p, c.checked);
  render();
});
for (const k of ['smart', 'word', 'case']) $(k).onclick = () => { opt[k] = !opt[k]; $(k).setAttribute('aria-pressed', opt[k]); search(false); };
$('q').addEventListener('input', () => { $('msg').innerHTML = ''; later(false); });
$('repl').addEventListener('input', () => { render(); later(true); });
$('lang').onchange = () => search(false);
$('hiddenBtn').onclick = () => { showHidden = !showHidden; search(true); };
$('go').onclick = async () => {
  const paths = data.hits.filter(h => checked.get(h.path)).map(h => h.path);
  if (!confirm(`Ersätta "${$('q').value.trim()}" med "${$('repl').value.trim()}" i ${paths.length} texter? Det sparas som utkast och kan ångras.`)) return;
  $('go').disabled = true;
  try {
    const r = await api('sok_ersatt', { q: $('q').value, repl: $('repl').value, paths, alsoLang: $('alsoLang').checked && !$('langBox').hidden, ...opt });
    lastUndo = r.undo;
    $('msg').innerHTML = `<div class="done" role="status"><span><b>${r.count} ${r.count === 1 ? 'text' : 'texter'} ändrade på ${r.pages} ${r.pages === 1 ? 'sida' : 'sidor'}.</b> Sparat som utkast: det syns för besökarna när du publicerar i redigeringsläget.${r.translations ? ' Siffran ändras på de andra språken när du publicerar.' : languages.length ? ' Översättningarna står under Språk → Ändrade.' : ''}</span>
      <button type="button" class="btn" id="undo">Ångra</button><a class="btn ok" href="${esc(EDIT)}">Visa och publicera</a></div>`;
    $('undo').onclick = async () => {
      try { await api('sok_angra', { undo: lastUndo }); $('msg').innerHTML = '<div class="done" role="status"><span>Ersättningen är ångrad.</span></div>'; search(false); }
      catch (e) { alert(e.message); }
    };
    search(false);
  } catch (e) { $('msg').innerHTML = `<p class="err">${esc(e.message)}</p>`; render(); }
};

$('q').value = new URLSearchParams(location.search).get('q') || '';
$('q').focus();
search(false);
</script>
</body>
</html>
