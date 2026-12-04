<?php
// Flytten av dragso.se: framsteg och frågor till Andreas (bara testsidan; öppen sedan 2026-12-04, se flytt-access.php).
// Plan och frågor: includes/flytt-plan.php. Svar: api/flytt.php (cms/storage/flytt/). Siffror: includes/flytt-status.json.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/flytt-access.php';
if (dr_is_live()) { http_response_code(404); exit('Sidan finns inte.'); }
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
$user = flytt_user();
if (!$user) { http_response_code(403); ?><!doctype html><html lang="sv"><meta charset="utf-8"><meta name="robots" content="noindex"><title>Flytten av dragso.se</title><body style="font:17px/1.5 system-ui;padding:40px;max-width:560px;margin:auto"><h1>Länken saknas</h1><p>Den här sidan nås bara med den personliga länken. Fråga Mattias efter en ny om den inte fungerar.</p></body></html><?php exit; }
if (isset($_GET['k'])) { header('Location: /flytt'); exit; }   // kakan är satt; ta bort nyckeln ur adressen

$plan = require __DIR__ . '/includes/flytt-plan.php';
$st = json_decode((string)@file_get_contents(__DIR__ . '/includes/flytt-status.json'), true) ?: [];
$svar = is_file(FLYTT_DIR . '/svar.json') ? (json_decode((string)file_get_contents(FLYTT_DIR . '/svar.json'), true) ?: []) : [];
foreach ($plan['fragor'] as $q) if (empty($svar[$q['id']]) && !empty($q['svar'])) $svar[$q['id']] = $q['svar'];

$punkter = array_merge(...array_column($plan['steg'], 'punkter'));
$klara = count(array_filter($punkter, fn($p) => $p[0] === 'klar'));
$besvarade = count(array_filter($plan['fragor'], fn($q) => !empty($q['klar']) || trim((string)($svar[$q['id']]['text'] ?? '')) !== '' || !empty($svar[$q['id']]['filer'])));
$pct = fn($a, $b) => $b ? (int)round($a / $b * 100) : 0;
$label = ['klar' => ['Klart', 'ok'], 'pagar' => ['Pågår', 'go'], 'nasta' => ['Nästa', 'next'], 'vantar' => ['Väntar på svar', 'wait'], 'bytet' => ['Vid bytet', 'later']];
$tid = fn($t) => $t ? (new DateTimeImmutable($t))->setTimezone(new DateTimeZone('Europe/Stockholm'))->format('j/n H:i') : '';
?><!doctype html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Flytten av dragso.se</title>
<link rel="stylesheet" href="/assets/fonts/fonts.css">
<style>
:root { --paper:#f4f8fb; --surface:#fff; --ink:#1f2a33; --muted:#5d6670; --line:#dde5ec; --blue:#028dea; --blue-d:#035a92; --blue-s:#e6f4fd;
  --ok:#2f7a47; --ok-s:#e3f1e7; --wait:#8a5a00; --wait-s:#fbefd5; --next:#035a92; --next-s:#e6f0f8; --later:#5d6670; --later-s:#edf0f3; }
* { box-sizing:border-box; } body { margin:0; background:var(--paper); color:var(--ink); font:400 17px/1.55 "Figtree",system-ui,sans-serif; }
header.top { background:var(--blue-d); color:#fff; }
header.top .in, main { max-width:980px; margin:0 auto; padding:0 20px; }
header.top .in { padding-top:36px; padding-bottom:40px; }
h1,h2,h3 { font-family:"Familjen Grotesk",system-ui,sans-serif; line-height:1.15; margin:0; }
h1 { font-size:clamp(2rem,5vw,2.8rem); } h2 { font-size:1.55rem; margin:52px 0 6px; } h3 { font-size:1.1rem; }
.top p { margin:10px 0 0; max-width:62ch; opacity:.92; }
.big { margin-top:26px; } .big .bar { height:14px; background:rgba(255,255,255,.22); border-radius:999px; overflow:hidden; }
.big .bar i { display:block; height:100%; background:#fff; border-radius:999px; }
.big p { display:flex; justify-content:space-between; font-weight:600; opacity:1; }
.tiles { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-top:-24px; }
.tile { background:var(--surface); border:1px solid var(--line); border-radius:12px; padding:16px; box-shadow:0 6px 20px rgba(3,90,146,.08); }
.tile b { display:block; font:600 1.7rem "Familjen Grotesk",sans-serif; } .tile > span { font-size:.88rem; color:var(--muted); }
.tile .bar { height:6px; background:var(--line); border-radius:999px; margin-top:10px; overflow:hidden; } .tile .bar i { display:block; height:100%; background:var(--blue); }
@media (max-width:760px) { .tiles { grid-template-columns:1fr 1fr; } }
.lead { color:var(--muted); margin:6px 0 0; max-width:65ch; }
.grp h3 { margin:28px 0 8px; font-size:.82rem; letter-spacing:.07em; text-transform:uppercase; color:var(--muted); }
.step { display:grid; grid-template-columns:130px minmax(0,1fr); gap:14px; align-items:start; background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:12px 16px; margin-top:6px; }
.step b { display:block; } .step small { color:var(--muted); font-size:.92rem; } .step a { color:var(--blue-d); font-weight:600; font-size:.92rem; }
.chip { justify-self:start; font-size:.8rem; font-weight:700; padding:3px 10px; border-radius:999px; white-space:nowrap; }
.chip.ok { background:var(--ok-s); color:var(--ok); } .chip.ok::before { content:"✓ "; }
.chip.go, .chip.next { background:var(--next-s); color:var(--next); } .chip.wait { background:var(--wait-s); color:var(--wait); } .chip.later { background:var(--later-s); color:var(--later); }
.step.ok { opacity:.85; }
@media (max-width:560px) { .step { grid-template-columns:1fr; gap:6px; } }
.q { background:var(--surface); border:1px solid var(--line); border-left:4px solid var(--wait); border-radius:10px; padding:16px 18px; margin-top:10px; }
.q.done { border-left-color:var(--ok); }
.q-head { display:flex; justify-content:space-between; gap:12px; align-items:baseline; }
.q p { margin:6px 0 10px; color:var(--muted); max-width:70ch; }
.q textarea { width:100%; min-height:84px; font:inherit; color:var(--ink); padding:10px 12px; border:1px solid var(--line); border-radius:8px; background:#fbfdff; resize:vertical; }
.q textarea:focus { outline:3px solid var(--blue-s); border-color:var(--blue); }
.q-foot { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin-top:8px; }
.btn { font:600 .95rem "Figtree",sans-serif; padding:9px 16px; border-radius:8px; border:0; background:var(--blue-d); color:#fff; cursor:pointer; }
.btn:disabled { opacity:.45; cursor:default; } .btn.ghost { background:none; color:var(--blue-d); border:1.5px solid var(--line); }
.saved { font-size:.88rem; color:var(--muted); } .saved.err { color:#a33224; }
.files { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; } .files a { display:block; } .files img { width:120px; height:90px; object-fit:cover; border-radius:6px; border:1px solid var(--line); }
.files .pdf { display:inline-flex; align-items:center; height:90px; padding:0 14px; border:1px solid var(--line); border-radius:6px; color:var(--blue-d); }
.reply { background:var(--blue-s); border-radius:8px; padding:12px 16px; margin-top:10px; }
.reply b { font-size:.85rem; color:var(--blue-d); } .reply p { margin:4px 0 0; color:var(--ink); }
.reply a { color:var(--blue-d); }
.t-stat { margin:4px 0 10px; font-size:.88rem; color:var(--muted); }
.serp-par { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
@media (max-width:760px) { .serp-par { grid-template-columns:1fr; } }
.serp { display:grid; gap:3px; padding:12px 14px; border:1px solid var(--line); border-radius:8px; background:#fff; font-family:Arial, sans-serif; }
.serp.nu { background:#fafbfc; opacity:.8; }
.serp-lab { font:700 .72rem "Figtree",sans-serif; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); margin-bottom:2px; }
.serp-url { font-size:.8rem; color:#4d5156; }
.serp-t { font-size:1.15rem; line-height:1.3; color:#1a0dab; }
.serp-d { font-size:.86rem; line-height:1.45; color:#4d5156; }
.t-why { font-size:.9rem; color:var(--ink); margin:10px 0; }
.q.titel h3 small { font:400 .85rem "Figtree",sans-serif; color:var(--muted); }
.del-rubrik { margin:32px 0 6px; font-size:1.25rem; }
details.besvarade { margin:28px 0 8px; border:1px solid var(--line); border-radius:12px; padding:4px 18px; background:#fff; }
details.besvarade > summary { cursor:pointer; font-weight:700; font-size:1.1rem; padding:14px 0; }
details.besvarade[open] > summary { border-bottom:1px solid var(--line); margin-bottom:12px; }
footer { max-width:980px; margin:56px auto 0; padding:20px 20px 60px; color:var(--muted); font-size:.88rem; border-top:1px solid var(--line); }
</style>
</head>
<body>
<header class="top"><div class="in">
  <h1>Flytten av dragso.se</h1>
  <p>Här ser du hur långt vi har kommit med nya sajten, och här finns frågorna vi behöver svar på. Skriv dina svar direkt på sidan, så ser vi dem.</p>
  <div class="big">
    <p><span><?= $klara ?> av <?= count($punkter) ?> steg klara</span><span><?= $pct($klara, count($punkter)) ?>&nbsp;%</span></p>
    <div class="bar"><i style="width:<?= $pct($klara, count($punkter)) ?>%"></i></div>
  </div>
</div></header>
<main>
  <div class="tiles">
    <div class="tile"><b><?= $klara ?>/<?= count($punkter) ?></b><span>steg klara</span><div class="bar"><i style="width:<?= $pct($klara, count($punkter)) ?>%"></i></div></div>
    <div class="tile"><b><?= (int)($st['bilderOk'] ?? 0) ?>/<?= (int)($st['bilder'] ?? 0) ?></b><span>bilder från gamla sajten finns</span><div class="bar"><i style="width:<?= $pct($st['bilderOk'] ?? 0, $st['bilder'] ?? 0) ?>%"></i></div></div>
    <div class="tile"><b><?= (int)($st['bygga'] ?? 0) ?></b><span>sidor kvar att flytta med egen adress</span><div class="bar"><i style="width:<?= $pct(($st['sidor'] ?? 0) - ($st['bygga'] ?? 0), $st['sidor'] ?? 0) ?>%"></i></div></div>
    <div class="tile"><b><span data-besvarade><?= $besvarade ?></span>/<?= count($plan['fragor']) ?></b><span>frågor besvarade</span><div class="bar"><i data-fbar style="width:<?= $pct($besvarade, count($plan['fragor'])) ?>%"></i></div></div>
  </div>

  <?php
  // Frågorna och titelförslagen: det som väntar på svar överst, det besvarade hopfällt under (Mattias 2026-12-04).
  // Numren står kvar, så att "fråga 12" i stegen stämmer. En fråga som besvaras flyttas först när sidan laddas om.
  $visaFraga = function (array $q, int $i) use ($svar, $tid): void {
    $s = $svar[$q['id']] ?? []; $done = !empty($q['klar']) || trim((string)($s['text'] ?? '')) !== '' || !empty($s['filer']); ?>
  <section class="q<?= $done ? ' done' : '' ?>" data-id="<?= h($q['id']) ?>">
    <div class="q-head"><h3><?= $i + 1 ?>. <?= h($q['rubrik']) ?></h3><span class="chip <?= $done ? 'ok' : 'wait' ?>"><?= $done ? 'Besvarad' : 'Väntar på svar' ?></span></div>
    <?php foreach (preg_split('/\n\s*\n/', $q['text']) as $para): ?><p><?= nl2br(h(trim($para)), false) ?></p><?php endforeach; ?>
    <textarea aria-label="Ditt svar: <?= h($q['rubrik']) ?>" placeholder="Ditt svar…"><?= h((string)($s['text'] ?? '')) ?></textarea>
    <div class="files"><?php foreach ((array)($s['filer'] ?? []) as $f): $u = '/api/flytt.php?fil=' . rawurlencode($f); ?>
      <?= str_ends_with($f, '.pdf') ? '<a class="pdf" href="' . h($u) . '" target="_blank">PDF</a>' : '<a href="' . h($u) . '" target="_blank"><img src="' . h($u) . '" alt="Uppladdad bild"></a>' ?>
    <?php endforeach; ?></div>
    <?php if (!empty($q['mattias'])): ?><div class="reply"><b>Mattias svarar</b><?php foreach (preg_split('/\n\s*\n/', $q['mattias']) as $para): ?><p><?= nl2br(h(trim($para)), false) ?></p><?php endforeach; ?></div><?php endif; ?>
    <div class="q-foot">
      <button type="button" class="btn" data-save disabled>Spara</button>
      <?php if (!empty($q['bild'])): ?><label class="btn ghost">Ladda upp bild<input type="file" accept="image/*,application/pdf" hidden data-file></label><?php endif; ?>
      <span class="saved"><?= !empty($s['tid']) ? 'Senast ändrat av ' . h((string)$s['av']) . ' ' . h($tid($s['tid'])) : '' ?></span>
    </div>
  </section>
  <?php };
  $visaTitel = function (array $t) use ($svar, $tid): void {
    $id = 'titel-' . $t['sida']; $s = $svar[$id] ?? []; $done = trim((string)($s['text'] ?? '')) !== '';
    $pg = (array)dr_get('pages.' . $t['sida']);
    $pt = (string)($pg['title'] ?? '');   // samma regel som dr_head(): egen Google-titel, annars "Sidans titel – Dragsö Camping & Stugby"
    $nuTitel = trim((string)($pg['seoTitle'] ?? '')) ?: (str_contains($pt, 'Dragsö') ? $pt : $pt . ' – ' . dr_get('contact.name'));
    $url = 'dragso.se' . ($t['adress'] === '/' ? '' : ' › ' . str_replace('/', ' › ', trim($t['adress'], '/'))); ?>
  <section class="q titel<?= $done ? ' done' : '' ?>" data-id="<?= h($id) ?>">
    <div class="q-head"><h3><?= h((string)($pg['title'] ?? $t['sida'])) ?> <small><?= h($t['adress']) ?></small></h3><span class="chip <?= $done ? 'ok' : 'wait' ?>"><?= $done ? 'Besvarad' : 'Väntar på svar' ?></span></div>
    <p class="t-stat"><?= number_format($t['visningar'], 0, ',', ' ') ?> visningar i Google · <?= h($t['ctr']) ?> klickar · plats <?= h($t['pos']) ?> i snitt</p>
    <div class="serp-par">
      <div class="serp"><span class="serp-lab">Förslag</span><span class="serp-url"><?= h($url) ?></span><span class="serp-t"><?= h($t['titel']) ?></span><span class="serp-d"><?= h($t['text']) ?></span></div>
      <div class="serp nu"><span class="serp-lab">I dag på nya sajten</span><span class="serp-url"><?= h($url) ?></span><span class="serp-t"><?= h($nuTitel) ?></span><span class="serp-d"><?= h(mb_strimwidth((string)($pg['summary'] ?? ''), 0, 160, '…')) ?></span></div>
    </div>
    <p class="t-why"><?= h($t['varfor']) ?></p>
    <textarea aria-label="Ditt svar: <?= h((string)($pg['title'] ?? '')) ?>" placeholder="Skriv OK om förslaget är bra, eller din egen titel och text."><?= h((string)($s['text'] ?? '')) ?></textarea>
    <div class="files"></div>
    <div class="q-foot">
      <button type="button" class="btn" data-save disabled>Spara</button>
      <button type="button" class="btn ghost" data-ok>Använd förslaget</button>
      <span class="saved"><?= !empty($s['tid']) ? 'Senast ändrat av ' . h((string)$s['av']) . ' ' . h($tid($s['tid'])) : '' ?></span>
    </div>
  </section>
  <?php };
  $avklarade = array_column(array_filter($plan['fragor'], fn($q) => !empty($q['klar'])), 'id');   // avklarade av Mattias svar
  $besvarad = fn(string $id) => in_array($id, $avklarade, true) || trim((string)($svar[$id]['text'] ?? '')) !== '' || !empty($svar[$id]['filer']);
  $titlar = require __DIR__ . '/includes/titlar.php';
  $oppnaF = array_filter($plan['fragor'], fn($q) => !$besvarad($q['id']));
  $oppnaT = array_filter($titlar, fn($t) => !$besvarad('titel-' . $t['sida']));
  $antalBesvarade = count($plan['fragor']) - count($oppnaF) + count($titlar) - count($oppnaT);
  ?>
  <h2 id="fragor">Väntar på ditt svar<?= ($oppnaF || $oppnaT) ? ' (' . (count($oppnaF) + count($oppnaT)) . ')' : '' ?></h2>
  <?php if ($oppnaF || $oppnaT): ?>
  <p class="lead">Skriv svaret i rutan och tryck på Spara. Du kan ändra svaret när du vill. Skriv inga lösenord här.</p>
  <?php foreach ($oppnaF as $i => $q) $visaFraga($q, $i); ?>
  <?php if ($oppnaT): ?>
  <h3 class="del-rubrik" id="titlar">Förslag på Google-titlar</h3>
  <p class="lead">Så här kan de stora sidorna se ut i Google. Förslagen bygger på vad folk söker på enligt Search Console. Tryck på <b>Använd förslaget</b> om det är bra, eller skriv din egen titel och text i rutan. Inget ändras på sajten förrän du har svarat. Efteråt ändrar du titlarna själv med knappen Google i redigeringsläget.</p>
  <?php foreach ($oppnaT as $t) $visaTitel($t); ?>
  <?php endif; ?>
  <?php else: ?>
  <p class="lead">Allt är besvarat. Tack! Vi hör av oss om det kommer nya frågor.</p>
  <?php endif; ?>

  <?php if ($antalBesvarade): ?>
  <details class="besvarade">
    <summary>Besvarade (<?= $antalBesvarade ?>)</summary>
    <?php foreach ($plan['fragor'] as $i => $q) if ($besvarad($q['id'])) $visaFraga($q, $i); ?>
    <?php foreach ($titlar as $t) if ($besvarad('titel-' . $t['sida'])) $visaTitel($t); ?>
  </details>
  <?php endif; ?>

  <h2>Var vi är</h2>
  <p class="lead">Hela planen för flytten. Sidorna och bilderna stäms av i <a href="/flyttlista.html">flyttlistan</a>, som uppdateras allteftersom vi flyttar.</p>
  <?php foreach ($plan['steg'] as $g): ?>
  <div class="grp"><h3><?= h($g['rubrik']) ?></h3>
    <?php foreach ($g['punkter'] as [$status, $rubrik, $text, $link]): [$lab, $cls] = $label[$status]; ?>
    <div class="step <?= $cls ?>"><span class="chip <?= $cls ?>"><?= $lab ?></span>
      <div><b><?= h($rubrik) ?></b><?php if ($text): ?><small><?= h($text) ?></small><?php endif; ?><?php if ($link): ?> <a href="<?= h($link) ?>">Visa →</a><?php endif; ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
</main>
<footer>Siffrorna om sidor och bilder uppdaterades <?= h((string)($st['skapad'] ?? '')) ?>. Dina svar sparas med namnet <?= h($user) ?>.</footer>
<script>
(() => {
  const qs = document.querySelectorAll('.q');
  const count = () => {   // rutan "frågor besvarade" räknar bara frågorna, inte titelförslagen
    const fr = [...qs].filter(q => !q.classList.contains('titel'));
    const n = fr.filter(q => q.classList.contains('done')).length;
    document.querySelector('[data-besvarade]').textContent = n;
    document.querySelector('[data-fbar]').style.width = Math.round(n / fr.length * 100) + '%';
  };
  const show = (q, s) => {
    const done = !!((s.text || '').trim() || (s.filer || []).length);
    q.classList.toggle('done', done);
    const chip = q.querySelector('.chip'); chip.className = 'chip ' + (done ? 'ok' : 'wait'); chip.textContent = done ? 'Besvarad' : 'Väntar på svar';
    const t = new Date(s.tid);
    q.querySelector('.saved').textContent = 'Sparat av ' + s.av + ' ' + t.toLocaleString('sv-SE', { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' });
    q.querySelector('.saved').classList.remove('err');
    q.querySelector('.files').innerHTML = (s.filer || []).map(f => { const u = '/api/flytt.php?fil=' + encodeURIComponent(f);
      return f.endsWith('.pdf') ? `<a class="pdf" href="${u}" target="_blank">PDF</a>` : `<a href="${u}" target="_blank"><img src="${u}" alt="Uppladdad bild"></a>`; }).join('');
    count();
  };
  const fail = (q, m) => { const el = q.querySelector('.saved'); el.textContent = m; el.classList.add('err'); };
  qs.forEach(q => {
    const ta = q.querySelector('textarea'), btn = q.querySelector('[data-save]'), file = q.querySelector('[data-file]');
    let saved = ta.value;
    ta.addEventListener('input', () => { btn.disabled = ta.value === saved; });
    btn.addEventListener('click', async () => {
      btn.disabled = true; btn.textContent = 'Sparar…';
      try {
        const r = await fetch('/api/flytt.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Flytt': '1' }, body: JSON.stringify({ id: q.dataset.id, text: ta.value }) });
        const d = await r.json(); if (!r.ok) throw new Error(d.fel || 'Det gick inte att spara.');
        saved = ta.value; show(q, d.svar);
      } catch (e) { fail(q, e.message); btn.disabled = false; }
      btn.textContent = 'Spara';
    });
    const ok = q.querySelector('[data-ok]');   // titelförslagen: "Använd förslaget" sparar OK direkt
    if (ok) ok.addEventListener('click', () => { ta.value = 'OK, använd förslaget.'; btn.disabled = false; btn.click(); });
    if (file) file.addEventListener('change', async () => {
      if (!file.files[0]) return;
      const fd = new FormData(); fd.append('id', q.dataset.id); fd.append('fil', file.files[0]);
      q.querySelector('.saved').textContent = 'Laddar upp…';
      try {
        const r = await fetch('/api/flytt.php', { method: 'POST', headers: { 'X-Flytt': '1' }, body: fd });
        const d = await r.json(); if (!r.ok) throw new Error(d.fel || 'Det gick inte att ladda upp.');
        show(q, d.svar);
      } catch (e) { fail(q, e.message); }
      file.value = '';
    });
  });
  addEventListener('beforeunload', (e) => { if ([...qs].some(q => !q.querySelector('[data-save]').disabled)) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
</body>
</html>
