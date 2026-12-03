<?php
// På plats (/pa-plats, ny i ombyggnaden, PLAN-ombyggnad.md fas 2; förslaget PaPlats/PaPlatsDator): sidan för gästen
// som redan är på ön. Hälsning med dagens datum, hitta din plats (skickar till områdeskartan med ?plats=), kartan,
// öppet i dag (alla grupper i modulen Öppettider), genvägar, båten till stan, uthyrning, in- och utcheckning, hjälp.
// Innehållet i pages.pa-plats (tools/ombyggnad-sidor-in.php). In- och utcheckningstiderna läses från Hitta hit
// (pages.hitta-hit.arrival), så att de bara står på ett ställe. "Händer i dag" väntar på sommarprogrammet i CMS:et.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.pa-plats';
$finns = fn(string $page) => in_array($page, dr_pages(), true);
$S = dr_hours_sprak();
$timme = (int)date('G');
$halsning = (['sv' => ['God morgon!', 'Hej!', 'God kväll!'], 'en' => ['Good morning!', 'Hello!', 'Good evening!'],
  'de' => ['Guten Morgen!', 'Hallo!', 'Guten Abend!']][cms_lang()] ?? ['Good morning!', 'Hello!', 'Good evening!'])[$timme < 10 ? 0 : ($timme < 18 ? 1 : 2)];
$dag = $S['dagar'][(int)date('w')] . ' ' . date('j') . (cms_lang() === 'de' ? '. ' : ' ') . $S['man'][(int)date('n') - 1];
if (cms_lang() === 'en') $dag = $S['dagar'][(int)date('w')] . ' ' . date('j') . ' ' . $S['man'][(int)date('n') - 1];

// Öppet i dag: alla grupper som gäller i dag (säsongen eller de ordinarie), med dagens tid eller "Stängt".
$H = dr_hours_now();
$site = dr_site(); $sv = dr_site_sv();

// Båten: tiderna visas bara under perioden (from–to, MM-DD).
$bat = (array)dr_get("$p.boat");
$batNu = isset($bat['from'], $bat['to']) && oppet_i_period((string)$bat['from'], (string)$bat['to'], date('Y-m-d'));

$ikoner = [
  'wifi' => '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5.5 12.5a10 10 0 0 1 13 0"/><path d="M9 16a5 5 0 0 1 6 0"/><path d="M12 19.5h.01"/>',
  'verktyg' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.5-.5-.5-2.5z"/>',
  'mat' => '<path d="M3 11h18"/><path d="M5 11a7 7 0 0 1 14 0"/><path d="M4 15h16l-1.5 4h-13z"/>',
  'kalender' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
  'regler' => '<path d="M6 3h9l3 3v15H6z"/><path d="M9 10h6M9 14h6M9 18h4"/>',
  'fraga' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><path d="M12 17h.01"/>',
];
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="paplats">
  <section class="paplats-topp">
    <div class="wrap">
      <div>
        <p class="eyebrow"><?= h($dag) ?></p>
        <h1><?= h($halsning) ?><br><?= dr_text("$p.welcome") ?></h1>
      </div>
      <form class="paplats-sok" action="<?= h(dr_url('omradeskarta')) ?>" method="get">
        <?= dr_text("$p.find.title", 'label', ' for="plats"') ?>
        <div><input id="plats" name="plats" type="text" inputmode="numeric" autocomplete="off" placeholder="612" required>
          <button class="btn btn-vit" type="submit"<?= dr_attr("$p.find.label") ?>><?= dr_t("$p.find.label") ?></button></div>
        <?= dr_text("$p.find.note", 'p') ?>
      </form>
    </div>
  </section>

  <div class="wrap paplats-innehall">
    <div class="paplats-rad">
      <a class="paplats-karta" href="<?= h(dr_url('omradeskarta')) ?>">
        <?= dr_img("$p.map.image", '', false, '(max-width: 900px) 100vw, 60vw') ?>
        <span class="paplats-karta-text">
          <span><?= dr_text("$p.map.title", 'b') ?><?= dr_text("$p.map.text") ?></span>
          <?= dr_text("$p.map.label", 'span', ' class="btn btn-vit"') ?>
        </span>
      </a>
      <section class="oppet-idag" aria-labelledby="oppet-rubrik" data-cms-module="oppettider">
        <?= dr_text("$p.hours.title", 'h2', ' id="oppet-rubrik"') ?>
        <?php foreach ($H['groups'] as $g => $grupp): if (!is_array($grupp)) continue;
          $stangd = oppet_stangd($grupp); $tid = $stangd ? '' : oppet_idag($site, $sv, time(), (int)$g); ?>
        <div class="<?= $stangd || $tid === '' ? 'stangd' : 'oppen' ?>"><span><span class="prick" aria-hidden="true"></span><?= dr_text("{$H['path']}.$g.title") ?></span>
          <?= $stangd ? '<span class="stangt">' . dr_hours_stangt("{$H['path']}.$g") . '</span>' : '<b>' . h($tid) . '</b>' ?></div>
        <?php endforeach; ?>
        <?php if ($finns('kontakt')): ?><a href="<?= h(dr_url('kontakt')) ?>"<?= dr_attr("$p.hours.label") ?>><?= dr_t("$p.hours.label") ?></a><?php endif; ?>
      </section>
    </div>

    <nav class="genvagar" aria-label="<?= h(dr_t("$p.title")) ?>">
      <?php foreach ((array)dr_get("$p.shortcuts") as $i => $s): if (!$finns((string)$s['page'])) continue; $s_ = "$p.shortcuts.$i"; ?>
      <a href="<?= h(dr_url((string)$s['page'])) ?>">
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
          <?php foreach ((array)($bat['rows'] ?? []) as $r => $row): ?>
          <div><?= dr_text("$p.boat.rows.$r.0", 'dt') ?><dd<?= dr_attr("$p.boat.rows.$r.1") ?>><?php foreach (preg_split('/\s+/', trim(dr_t("$p.boat.rows.$r.1"))) as $tid): ?><span><?= $tid ?></span><?php endforeach; ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <?= dr_text("$p.boat.text", 'p') ?>
        <?php else: ?>
        <?= dr_text("$p.boat.offText", 'p') ?>
        <?php endif; ?>
        <?php if ($finns((string)($bat['page'] ?? ''))): ?><a href="<?= h(dr_url((string)$bat['page'])) ?>"<?= dr_attr("$p.boat.label") ?>><?= dr_t("$p.boat.label") ?></a><?php endif; ?>
      </section>
      <?php $rent = (string)dr_get("$p.rent.page"); if ($finns($rent)): ?>
      <a class="hyr-ruta" href="<?= h(dr_url($rent)) ?>">
        <?= dr_img("$p.rent.image", '', true, '(max-width: 900px) 100vw, 50vw') ?>
        <span><?= dr_text("$p.rent.title", 'b') ?><?= dr_text("$p.rent.text") ?></span>
      </a>
      <?php endif; ?>
    </div>

    <div class="paplats-rad paplats-rad-3">
      <section class="utcheckning" aria-labelledby="ut-rubrik">
        <?= dr_text("$p.checkout.title", 'h2', ' id="ut-rubrik"') ?>
        <div class="tider">
          <?php foreach ((array)dr_get('pages.hitta-hit.arrival.rows') as $r => $row): ?>
          <div><?= dr_text("pages.hitta-hit.arrival.rows.$r.1", 'b') ?><?= dr_text("pages.hitta-hit.arrival.rows.$r.0") ?></div>
          <?php endforeach; ?>
        </div>
        <?php if (dr_get('pages.hitta-hit.arrival.list.3') !== null): ?><?= dr_text('pages.hitta-hit.arrival.list.3', 'p') ?><?php endif; ?>
      </section>
      <section class="hjalp-ruta">
        <p><?= dr_text("$p.help.title", 'b') ?><?= dr_text("$p.help.text") ?></p>
        <a class="btn btn-boka" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
      </section>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
