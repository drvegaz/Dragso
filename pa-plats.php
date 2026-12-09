<?php
// På plats (/pa-plats, ny i ombyggnaden, PLAN-ombyggnad.md fas 2; förslaget PaPlats/PaPlatsDator): sidan för gästen
// som redan är på ön. Hälsning med dagens datum, hitta din plats (skickar till områdeskartan med ?plats=), kartan,
// öppet i dag (alla grupper i modulen Öppettider), genvägar, båten till stan, uthyrning, in- och utcheckning, hjälp.
// Innehållet i pages.pa-plats (tools/arkiv/ombyggnad-sidor-in.php). In- och utcheckningstiderna läses från modulen
// Öppettider (grupperna incheckning och utcheckning, dr_hours_in_ut_grupper()), så att de bara står på ett ställe. "Händer i dag" läser sommarprogrammet (modulen program, 2026-12-04).
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/karta3d.php'; dr_karta3d_cfg();   // 3D-kartan, fliken som på Upplev (Mattias 2026-12-09)
$p = 'pages.pa-plats';
$finns = fn(string $page) => in_array($page, dr_pages(), true);
$S = dr_hours_sprak();
$inUt = dr_hours_in_ut_grupper();
$inRad = ($g = dr_hours_grupp('incheckning')) ? "$g.rows.0" : null;   // incheckningstiden
$nuTid = new DateTimeImmutable('now', new DateTimeZone('Europe/Stockholm'));
// Förhandsvisa en annan tid, t.ex. en sommardag: ?nu=2027-07-05T14:17 (bara testsidan och lokalt, aldrig skarpt).
// Hälsningen, datumet, båtarna och Händer i dag följer den tiden, och en rad överst säger att det är en förhandsvisning
// (Andreas 2026-12-07 fick en gammal testlänk och trodde att båten gick om 5 minuter).
$batSkillnad = 0;
if (!dr_is_live() && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string)($_GET['nu'] ?? ''))) {
  $vald = new DateTimeImmutable((string)$_GET['nu'], new DateTimeZone('Europe/Stockholm'));
  $batSkillnad = $vald->getTimestamp() - $nuTid->getTimestamp();
  $nuTid = $vald;
}
$timme = (int)$nuTid->format('G');
$halsning = (['sv' => ['God morgon!', 'Hej!', 'God kväll!'], 'en' => ['Good morning!', 'Hello!', 'Good evening!'],
  'de' => ['Guten Morgen!', 'Hallo!', 'Guten Abend!']][cms_lang()] ?? ['Good morning!', 'Hello!', 'Good evening!'])[$timme < 10 ? 0 : ($timme < 18 ? 1 : 2)];
$dag = $S['dagar'][(int)$nuTid->format('w')] . ' ' . $nuTid->format('j') . (cms_lang() === 'de' ? '. ' : ' ') . $S['man'][(int)$nuTid->format('n') - 1];
$forhandRad = isset($vald) ? (['sv' => 'Förhandsvisning: så här ser sidan ut %s kl. %s.', 'en' => 'Preview: this is how the page looks on %s at %s.',
  'de' => 'Vorschau: So sieht die Seite am %s um %s aus.'][cms_lang()] ?? 'Preview: %s %s') : '';
$forhandTillbaka = ['sv' => 'Visa som nu', 'en' => 'Show as now', 'de' => 'Jetzt anzeigen'][cms_lang()] ?? 'Show as now';

// Öppet i dag: alla grupper som gäller i dag (säsongen eller de ordinarie), med dagens tid eller "Stängt".
$H = dr_hours_now();
$site = dr_site(); $sv = dr_site_sv();

// Båten: texterna i pages.pa-plats.boat, tiderna ur tidtabellerna (Mer → Tidtabeller, includes/batar.php).
$bat = (array)dr_get("$p.boat");
// Nästa båt (includes/batar.php, assets/js/batar.js): visas överst när en båt går i dag eller i morgon.
require_once __DIR__ . '/includes/batar.php';
$nastaBat = [bat_nasta(0, $nuTid), bat_nasta(1, $nuTid)];
$nuOrd = ['sv' => 'nu', 'en' => 'now', 'de' => 'jetzt'][cms_lang()] ?? 'now';

// Händer i dag (includes/handelser.php, assets/js/handelser.js): sommarprogrammet från CMS:et (Mer → Sommarprogram).
// Visas när något händer i dag eller i morgon. Förhandsvisa en sommardag med ?nu=, t.ex. ?nu=2026-07-17T15:40.
require_once __DIR__ . '/includes/handelser.php';
$hProg = handelser_program();
$hT = handelser_texter();
$hIdag = handelser_dag($hProg, $nuTid->format('Y-m-d'), $hT);
$hImorgon = handelser_dag($hProg, $nuTid->modify('+1 day')->format('Y-m-d'), $hT);
$hNu = (int)$nuTid->format('G') * 60 + (int)$nuTid->format('i');
$hKvar = array_filter($hIdag, fn($h) => $h['start'] !== null && $h['slutMin'] > $hNu);
$batNu = bat_idag($nuTid->format('Y-m-d'));

// Sparat platsnummer: texterna i den lilla rutan som ersätter sökningen (assets/js/min-plats.js).
$PT = ['sv' => ['din' => 'Din plats', 'visa' => 'Visa på kartan', 'byt' => 'Byt plats'],
  'en' => ['din' => 'Your pitch', 'visa' => 'Show on the map', 'byt' => 'Change'],
  'de' => ['din' => 'Ihr Platz', 'visa' => 'Auf der Karte zeigen', 'byt' => 'Ändern']][cms_lang()] ?? ['din' => 'Your pitch', 'visa' => 'Show on the map', 'byt' => 'Change'];

// Platsens storlek i rutan (modulen platsstorlekar, Mattias 2026-12-04): NR => "10,2 × 8,0 m (djup × bredd)".
require_once __DIR__ . '/includes/platsstorlekar.php';
$ST = dr_storlek_texter();
$platsMatt = [];
foreach (dr_platsstorlekar() as $nr => $x)
  $platsMatt[$nr] = [($x['bredd'] !== '' ? strtr($ST['storlek'], ['{d}' => $x['djup'], '{b}' => $x['bredd']]) . ' (' . $ST['djupBredd'] . ')'
    : strtr($ST['storlekD'], ['{d}' => $x['djup']])), $x['s'] ? 1 : 0, $x['o'] ? 1 : 0];

$ikoner = [
  'wifi' => '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5.5 12.5a10 10 0 0 1 13 0"/><path d="M9 16a5 5 0 0 1 6 0"/><path d="M12 19.5h.01"/>',
  'verktyg' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.5-.5-.5-2.5z"/>',
  'mat' => '<path d="M3 11h18"/><path d="M5 11a7 7 0 0 1 14 0"/><path d="M4 15h16l-1.5 4h-13z"/>',
  'kalender' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
  'regler' => '<path d="M6 3h9l3 3v15H6z"/><path d="M9 10h6M9 14h6M9 18h4"/>',
  'upplev' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
  'fraga' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><path d="M12 17h.01"/>',
];
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
<?php // Sparat platsnummer (bara i webbläsaren, localStorage dr-plats): före ritningen, så att den stora sökrutan inte hoppar bort. ?>
<script>try { const n = localStorage.getItem('dr-plats'); if (/^[A-Za-z0-9]{1,6}$/.test(n || '')) { document.documentElement.classList.add('har-plats'); document.documentElement.dataset.plats = n; } } catch (e) {}</script>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="paplats">
  <?php if ($forhandRad !== ''): // bara testsidan: ?nu= ?>
  <p class="forhand-rad" role="note"><?= h(sprintf($forhandRad, cms_lang() === 'sv' ? mb_strtolower($dag) : $dag, $nuTid->format('H.i'))) ?>
    <a href="<?= h(strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?')) ?>"><?= h($forhandTillbaka) ?></a></p>
  <?php endif; ?>
  <section class="paplats-topp">
    <div class="wrap">
      <div>
        <p class="eyebrow"><?= h($dag) ?></p>
        <h1><?= h($halsning) ?><br><?= dr_text("$p.welcome") ?></h1>
      </div>
      <div class="min-plats" aria-live="polite">
        <span><?= h($PT['din']) ?></span>
        <b data-plats-nr></b>
        <small class="min-plats-storlek" data-plats-storlek hidden></small>
        <a class="btn btn-vit" data-plats-lank href="<?= h(dr_url('omradeskarta')) ?>"><?= h($PT['visa']) ?></a>
        <button type="button" class="min-plats-byt" data-plats-byt><?= h($PT['byt']) ?></button>
      </div>
      <form class="paplats-sok" action="<?= h(dr_url('omradeskarta')) ?>" method="get" data-plats-form>
        <?= dr_text("$p.find.title", 'label', ' for="plats"') ?>
        <div><input id="plats" name="plats" type="text" inputmode="numeric" autocomplete="off" placeholder="612" required>
          <button class="btn btn-vit" type="submit"<?= dr_attr("$p.find.label") ?>><?= dr_t("$p.find.label") ?></button></div>
        <?= dr_text("$p.find.note", 'p') ?>
      </form>
    </div>
  </section>

  <?php // Inför ankomst (Andreas 2026-12-04: bara På plats; länken i bokningsbekräftelsen och /ankomst går hit). Texterna ligger kvar
  // i pages.infor-ankomst (med översättningarna); /infor-ankomst skickas hit (#ankomst öppnar rutan, assets/js/site.js).
  // Stängd visar rutan incheckningstiden och raden om sen ankomst, så att den inte tar plats för den som redan är här.
  $ia = 'pages.infor-ankomst';
  if (is_array(dr_get($ia))): ?>
  <section class="wrap paplats-ankomst" aria-label="<?= h(dr_t("$ia.title")) ?>">
    <details id="ankomst"<?= isset($_GET['edit']) ? ' open' : '' ?>>
      <summary>
        <span class="eyebrow"<?= dr_attr("$ia.title") ?>><?= dr_t("$ia.title") ?></span>
        <span class="ankomst-kort" data-cms-module="oppettider"><?php if ($inRad): ?><?= dr_text("$inRad.0", 'b') ?> <?= dr_text("$inRad.1") ?><?php endif; ?>
          <span class="ankomst-sent"><?= dr_text("$ia.times.title") ?></span></span>
        <svg class="ankomst-pil" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
      </summary>
      <div class="ankomst-fallt">
        <div class="ankomst-tider">
          <?php if ($inRad): ?><div data-cms-module="oppettider"><?= dr_text("$inRad.0", 'span', ' class="eyebrow"') ?><?= dr_text("$inRad.1", 'b') ?><?= dr_text("$ia.times.note") ?></div><?php endif; ?>
          <?php if (($idag = dr_hours_today()) !== ''): ?>
          <div><?= dr_text("$ia.times.label", 'span', ' class="eyebrow"') ?><b data-cms-module="oppettider"><?= h($idag) ?></b></div>
          <?php endif; ?>
          <div class="sent"><p><?= dr_text("$ia.times.title", 'b') ?><?= dr_text("$ia.times.text") ?></p></div>
        </div>
        <div class="ankomst-steg">
          <?= dr_text("$ia.steps.title", 'h2') ?>
          <ol>
            <?php $steg = (array)dr_get("$ia.steps.items"); foreach ($steg as $i => $s): $s_ = "$ia.steps.items.$i"; ?>
            <li><span class="nr" aria-hidden="true"><?= $i + 1 ?></span>
              <div><?= dr_text("$s_.name", 'b') ?><?= dr_text("$s_.text", 'p') ?>
              <?php if ($i === array_key_last($steg)): // sista steget: platssöket står överst på sidan ?>
              <a class="ankomst-till-sok" href="#plats"<?= dr_attr("$ia.steps.sub") ?>><?= dr_t("$ia.steps.sub") ?> ↑</a>
              <?php endif; ?></div>
            </li>
            <?php endforeach; ?>
          </ol>
        </div>
        <p class="ankomst-lankar">
          <a href="<?= h(dr_url('hitta-hit')) ?>"<?= dr_attr("$ia.route.title") ?>><?= dr_t("$ia.route.title") ?> →</a>
          <?php foreach ((array)dr_get("$ia.know.items") as $i => $k): $page = (string)($k['page'] ?? ''); if (!$finns($page) || $page === 'pa-plats') continue; ?>
          <a href="<?= h(dr_url($page)) ?>"<?= dr_page_attr("$ia.know.items.$i.page") ?>><?= isset($k['label']) ? dr_text("$ia.know.items.$i.label") : dr_crumb_name($page) ?> →</a>
          <?php endforeach; ?>
        </p>
      </div>
    </details>
  </section>
  <?php endif; ?>

  <?php if ($nastaBat[0] || $nastaBat[1] || isset($_GET['edit'])): ?>
  <section class="nasta-bat" aria-labelledby="nasta-bat-rubrik"<?= $nastaBat[0] || $nastaBat[1] ? '' : ' hidden' ?>
    data-batar="<?= h(json_encode(bat_dagar($nuTid))) ?>"
    data-texter="<?= h(json_encode(['text' => (string)dr_get("$p.boat.next.text"), 'note' => (string)dr_get("$p.boat.next.note"), 'nu' => $nuOrd, 'skillnad' => $batSkillnad], JSON_UNESCAPED_UNICODE)) ?>">
    <div class="wrap">
      <?= dr_text("$p.boat.next.title", 'h2', ' id="nasta-bat-rubrik"') ?>
      <div class="nasta-bat-rader">
        <?php foreach ([0 => ['label', 'lead'], 1 => ['sub', 'intro']] as $r => [$rubrik, $varifran]): $n = $nastaBat[$r]; ?>
        <div class="nasta-bat-rad<?= $n && !$n['imorgon'] && $n['min'] <= 15 ? ' snart' : '' ?>" data-rad="<?= $r ?>"<?= $n ? '' : ' hidden' ?>>
          <span class="bat-riktning"><?= dr_text("$p.boat.next.$rubrik", 'b') ?><?= dr_text("$p.boat.next.$varifran", 'small') ?></span>
          <span class="bat-tid"><?= $n ? h($n['tid']) : '–' ?></span>
          <span class="bat-om"><?= $n ? ($n['imorgon'] ? str_replace('{tid}', h($n['tid']), dr_t("$p.boat.next.note")) : ($n['min'] === 0 ? h($nuOrd) : str_replace('{min}', (string)$n['min'], dr_t("$p.boat.next.text")))) : '' ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($finns((string)($bat['page'] ?? ''))): ?><a class="nasta-bat-lank" href="<?= h(dr_url((string)$bat['page'])) ?>"<?= dr_page_attr("$p.boat.page") ?><?= dr_attr("$p.boat.label") ?>><?= dr_t("$p.boat.label") ?> →</a><?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <div class="wrap paplats-innehall">
    <?php if ($hIdag || $hImorgon): ?>
    <section class="hander-idag" aria-labelledby="hander-rubrik"
      data-handelser="<?= h(json_encode($hT + ['skillnad' => $batSkillnad, 'idag' => $nuTid->format('Y-m-d')], JSON_UNESCAPED_UNICODE)) ?>">
      <div class="h-huvud">
        <div>
          <p class="eyebrow"><?= h($S['dagar'][(int)$nuTid->format('w')] . ' ' . $nuTid->format('j') . ' ' . $S['man'][(int)$nuTid->format('n') - 1]) ?></p>
          <h2 id="hander-rubrik"><?= h($hT['rubrik']) ?></h2>
        </div>
        <?php if (count($hIdag) > 3): ?>
        <div class="h-filter chips" role="group" aria-label="<?= h($hT['rubrik']) ?>">
          <?php foreach (['alla', 'barn', 'vuxna'] as $f): ?><button type="button" class="chip" data-filter="<?= $f ?>" aria-pressed="<?= $f === 'alla' ? 'true' : 'false' ?>"><?= h($hT[$f]) ?></button><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <ol class="h-lista h-idag"><?php foreach ($hIdag as $h) echo handelser_rad($h, $hNu, $hT); ?></ol>
      <p class="h-tomt" hidden><?= h($hT['tomt']) ?></p>
      <p class="h-inget"<?= $hKvar ? ' hidden' : '' ?>><?= h($hT['inget']) ?></p>
      <?php if ($hImorgon): ?>
      <div class="h-imorgon"<?= $hKvar ? ' hidden' : '' ?>>
        <h3><?= h($hT['imorgon']) ?></h3>
        <ol class="h-lista"><?php foreach ($hImorgon as $h) echo handelser_rad($h, null, $hT); ?></ol>
      </div>
      <?php endif; ?>
      <div class="h-fot">
        <button type="button" class="h-visa-varit" hidden></button>
        <?php if ($finns('sommarprogram')): ?><a href="<?= h(dr_url('sommarprogram')) ?>"><?= h($hT['hela_prog']) ?> →</a><?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <div class="paplats-rad">
      <a class="paplats-karta" href="<?= h(dr_url('omradeskarta')) ?>">
        <?= dr_img("$p.map.image", '', false, '(max-width: 900px) 100vw, 60vw') ?>
        <span class="paplats-karta-text">
          <span><?= dr_text("$p.map.title", 'b') ?><?= dr_text("$p.map.text") ?></span>
          <?= dr_text("$p.map.label", 'span', ' class="btn btn-vit"') ?>
        </span>
      </a>
      <?php // Läget just nu (dr_oppet_lage): grön = öppet, gul = stänger snart, röd = stängt eller öppnar senare.
        // assets/js/oppet.js räknar om varje minut medan sidan är öppen (inte vid förhandsvisning med ?nu=).
        $hS = dr_hours_sprak(); ?>
      <section class="oppet-idag" aria-labelledby="oppet-rubrik"
        data-dag="<?= h($nuTid->format('Y-m-d')) ?>"<?= isset($vald) ? ' data-forhand' : '' ?>
        data-texter="<?= h(json_encode(['stangt' => $hS['nu_stangt'], 'snart' => $hS['snart'], 'oppnar' => $hS['oppnar'], 'snartMin' => DR_OPPET_SNART], JSON_UNESCAPED_UNICODE)) ?>">
        <?= dr_text("$p.hours.title", 'h2', ' id="oppet-rubrik"') ?>
        <?php foreach ($H['groups'] as $g => $grupp): if (!is_array($grupp)) continue;
          $stangd = oppet_stangd($grupp); $tid = $stangd ? '' : oppet_idag($site, $sv, $nuTid->getTimestamp(), (int)$g);
          $L = $stangd ? ['lage' => 'stangd', 'text' => '', 'spann' => []] : ($tid === '' ? ['lage' => 'stangd', 'text' => $hS['nu_stangt'], 'spann' => []] : dr_oppet_lage($tid, $nuTid->getTimestamp()));
          $spann = implode(',', array_map(fn($x) => "$x[0]-$x[1]", $L['spann'])); ?>
        <div class="lage-<?= h($L['lage']) ?>" data-cms-module="oppettider"<?= $spann !== '' ? ' data-spann="' . h($spann) . '" data-tid="' . h($tid) . '"' : '' ?>><span><span class="prick" aria-hidden="true"></span><?= dr_text("{$H['path']}.$g.title") ?></span>
          <?= $stangd ? '<span class="stangt">' . dr_hours_stangt("{$H['path']}.$g") . '</span>' : '<b>' . h($L['text']) . '</b>' ?></div>
        <?php endforeach; ?>
        <?php if ($finns('kontakt')): ?><a href="<?= h(dr_url('kontakt')) ?>"<?= dr_attr("$p.hours.label") ?>><?= dr_t("$p.hours.label") ?></a><?php endif; ?>
      </section>
    </div>

    <nav class="genvagar" aria-label="<?= h(dr_t("$p.title")) ?>">
      <?php foreach ((array)dr_get("$p.shortcuts") as $i => $s): if (!$finns((string)$s['page'])) continue; $s_ = "$p.shortcuts.$i"; ?>
      <a href="<?= h(dr_url((string)$s['page'])) ?>"<?= dr_page_attr("$s_.page") ?>>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $ikoner[$s['icon'] ?? ''] ?? $ikoner['fraga'] ?></svg>
        <?= dr_text("$s_.name", 'b') ?><?= dr_text("$s_.text") ?>
      </a>
      <?php endforeach; ?>
    </nav>

    <div class="paplats-rad paplats-rad-2">
      <section class="batrutan" aria-labelledby="bat-rubrik">
        <?= dr_text("$p.boat.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.boat.title", 'h2', ' id="bat-rubrik"') ?>
        <?php if ($batNu): ?>
        <dl>
          <?php foreach ([0, 1] as $r): ?>
          <div><?= dr_text("$p.boat.rows.$r.0", 'dt') ?><dd data-cms-module="tidtabeller"><?php foreach (bat_avgangar($r, $nuTid->format('Y-m-d')) as $m): ?><span><?= bat_hhmm($m) ?></span><?php endforeach; ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <?= dr_text("$p.boat.text", 'p') ?>
        <?php else: ?>
        <?= dr_text("$p.boat.offText", 'p') ?>
        <?php endif; ?>
        <?php if ($finns((string)($bat['page'] ?? ''))): ?><a href="<?= h(dr_url((string)$bat['page'])) ?>"<?= dr_page_attr("$p.boat.page") ?><?= dr_attr("$p.boat.label") ?>><?= dr_t("$p.boat.label") ?></a><?php endif; ?>
      </section>
      <?php $rent = (string)dr_get("$p.rent.page"); if ($finns($rent)): ?>
      <a class="hyr-ruta" href="<?= h(dr_url($rent)) ?>"<?= dr_page_attr("$p.rent.page") ?>>
        <?= dr_img("$p.rent.image", '', true, '(max-width: 900px) 100vw, 50vw') ?>
        <span><?= dr_text("$p.rent.title", 'b') ?><?= dr_text("$p.rent.text") ?></span>
      </a>
      <?php endif; ?>
    </div>

    <div class="paplats-rad paplats-rad-3">
      <section class="utcheckning" aria-labelledby="ut-rubrik">
        <?= dr_text("$p.checkout.title", 'h2', ' id="ut-rubrik"') ?>
        <div class="tider" data-cms-module="oppettider">
          <?php foreach ($inUt as $g => $rubrik): ?>
          <?= $rubrik ? dr_text("$g.title", 'span', ' class="eyebrow tider-grupp"') : '' ?>
          <?php foreach ((array)dr_get("$g.rows") as $r => $row): ?>
          <div><?= dr_text("$g.rows.$r.1", 'b') ?><?= dr_text("$g.rows.$r.0") ?></div>
          <?php endforeach; endforeach; ?>
        </div>
        <?php if (dr_get('pages.hitta-hit.arrival.list.3') !== null): ?><?= dr_text('pages.hitta-hit.arrival.list.3', 'p') ?><?php endif; ?>
      </section>
      <?php if (dr_get("$p.wifi.network")): // wifi (Mattias 2026-12-05: förut sidan Internet och wifi; genvägen Wifi hoppar hit) ?>
      <section class="wifi-ruta" id="wifi" aria-labelledby="wifi-rubrik">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8.8a15 15 0 0 1 20 0M5 12.5a10 10 0 0 1 14 0M8.5 16.1a5 5 0 0 1 7 0M12 20h.01"/></svg>
        <?= dr_text("$p.wifi.title", 'h2', ' id="wifi-rubrik"') ?>
        <p class="wifi-namn"><?= dr_text("$p.wifi.label", 'span') ?><?= dr_text("$p.wifi.network", 'b') ?></p>
        <?= dr_text("$p.wifi.text", 'p') ?>
      </section>
      <?php endif; ?>
      <section class="hjalp-ruta">
        <p><?= dr_text("$p.help.title", 'b') ?><?= dr_text("$p.help.text") ?></p>
        <a class="btn btn-boka" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
      </section>
    </div>
  </div>
  <?php $fragorPath = "$p.faq"; require __DIR__ . '/includes/partials/fragor.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<?php if ($nastaBat[0] || $nastaBat[1]): ?><script src="<?= h(dr_asset('/assets/js/batar.js')) ?>" defer></script><?php endif; ?>
<?php if ($platsMatt): ?><script type="application/json" id="plats-storlekar"><?= json_encode(['matt' => $platsMatt, 's' => $ST['sakerhet'], 'o' => $ST['oregelbunden']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
<script src="<?= h(dr_asset('/assets/js/min-plats.js')) ?>" defer></script>
<?php if ($hIdag || $hImorgon): ?><script src="<?= h(dr_asset('/assets/js/handelser.js')) ?>" defer></script><?php endif; ?>
<script src="<?= h(dr_asset('/assets/js/oppet.js')) ?>" defer></script>
<?php /* Områdeskartan i 3D, fliken som på Upplev (Mattias 2026-12-09). */ ?>
<?= dr_karta3d_script() ?>
</body>
</html>
