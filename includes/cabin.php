<?php
// Mall för en stugsida (Örlogsbyn, Stugsviter, Fiskebyn …). Sidfilen sätter $cabin till nyckeln i pages:
//   <?php $cabin = 'fiskebyn'; require __DIR__ . '/includes/cabin.php';
// Innehållet: title, summary, lead, image/imageAlt (valfri), price (0 = se bokningen), bookByPhone (valfri),
// themes { title, text, cabins: [{ number, name, text?, pets }] } (valfri), living, equipment, terms, facts.
// Bilder: gallery [{ image, imageAlt }], plan { image, imageAlt } och tours [{ title, scenes: [{ title, image }] }]
// (360-bilder, equirektangulära), hämtade från gamla dragso.se med tools/hamta-stugbilder.py.
// Ordningen på sidan: huvudbilden (med knappar för alla bilder och 360°), rubrik, "Så bor ni" med bilder inifrån,
// planlösning och 360°, stugornas namn/teman (med 360° per tema när det finns), utrustning, lediga datum och
// villkor. Bokningsrutan till höger. assets/js/bilder.js visar bilderna och 360-visningen (Pannellum i
// assets/lib/pannellum/, på vår server). Lediga datum: includes/lediga.php och assets/js/lediga.js.
declare(strict_types=1);
require __DIR__ . '/site.php';
require_once __DIR__ . '/lediga.php';
$p = "pages.$cabin";
$c = (array)dr_get($p);
$hasImage = ($c['image'] ?? '') !== '';
$gallery = array_filter((array)($c['gallery'] ?? []), fn($g) => ($g['image'] ?? '') !== '');
$plan = ($c['plan']['image'] ?? '') !== '' ? $c['plan'] : null;
$tours = array_values(array_filter((array)($c['tours'] ?? []), fn($t) => !empty($t['scenes'])));
$calendar = isset(DR_LEDIGA_POOLER[$cabin]) && empty($c['bookByPhone']);
// Alla bilder i ordning för bildvisaren: huvudbilden, galleriet, planlösningen sist. $idx: galleriets plats i listan.
$photos = []; $idx = [];
if ($hasImage) $photos[] = ['src' => '/' . ltrim($c['image'], '/'), 'alt' => (string)($c['imageAlt'] ?? '')];
// Utan egen huvudbild blir galleriets första bild huvudbild (och visas då inte bland bildrutorna).
$heroPath = $hasImage ? "$p.image" : ($gallery ? "$p.gallery." . array_key_first($gallery) . ".image" : null);
foreach ($gallery as $i => $g) { $idx[$i] = count($photos); $photos[] = ['src' => '/' . ltrim($g['image'], '/'), 'alt' => (string)($g['imageAlt'] ?? '')]; }
$planIdx = null;
if ($plan) { $planIdx = count($photos); $photos[] = ['src' => '/' . ltrim($plan['image'], '/'), 'alt' => (string)($plan['imageAlt'] ?? ''), 'plan' => true]; }
// Stugornas namn/teman som har en egen 360-visning (samma namn, t.ex. Stugsviternas teman och Korvetten i Örlogsbyn).
$tourByName = [];
foreach ($tours as $ti => $t) $tourByName[mb_strtolower(trim((string)($t['title'] ?? '')))] = $ti;
$tag360 = '<span class="tag360" aria-hidden="true">360°</span>';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main id="innehall">
  <?php if ($heroPath): ?>
  <div class="cabin-hero">
    <?= dr_img($heroPath, ' fetchpriority="high"', false) ?>
    <?php if (count($photos) > 1 || $tours): ?>
    <div class="hero-knappar">
      <?php if (count($photos) > 1): ?><button type="button" class="hero-knapp" data-bild="0"><?= dr_t('ui.photos') ?> (<?= count($photos) ?>)</button><?php endif; ?>
      <?php if ($tours): ?><button type="button" class="hero-knapp" data-360="0"><?= $tag360 ?><?= dr_t('ui.tour360') ?></button><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="wrap page-head" style="padding-bottom:0">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <a href="<?= h(cms_url('boende')) ?>"><?= dr_crumb_name('boende') ?></a> / <?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
  </div>
  <div class="wrap cabin">
    <div class="cabin-main">
      <section>
        <?= dr_text("$p.living.title", 'h2') ?>
        <div class="prose"><?= dr_text("$p.living.body", 'p', '', true) ?></div>
        <?php $rest = $hasImage ? $gallery : array_slice($gallery, 1, null, true);
        // data-cms-gallery: i redigeringsläget får galleriet knappen "Ändra bilderna" (image_lists i config.php).
        if ($rest || $plan || $tours || isset($_GET['edit'])): $shown = array_slice($rest, 0, 8 - ($plan ? 1 : 0) - ($tours ? 1 : 0), true); /* två hela rader à fyra */ $more = count($rest) - count($shown); ?>
        <div class="bild-rutor" data-cms-gallery="<?= h("$p.gallery") ?>">
          <?php foreach ($shown as $i => $g): $last = $more > 0 && $i === array_key_last($shown); ?>
          <button type="button" class="bild-ruta<?= $last ? ' fler' : '' ?>" data-bild="<?= $idx[$i] ?>"><?= dr_img("$p.gallery.$i.image", '', true, '(max-width: 700px) 50vw, 260px') ?><?php if ($last): ?><span class="ruta-text">+<?= $more ?></span><?php endif; ?></button>
          <?php endforeach; ?>
          <?php if ($plan): ?>
          <button type="button" class="bild-ruta plan" data-bild="<?= $planIdx ?>"><?= dr_img("$p.plan.image", '', true, '(max-width: 700px) 50vw, 260px') ?><span class="ruta-text"><?= dr_t('ui.floorPlan') ?></span></button>
          <?php endif; ?>
          <?php if ($tours): $first = $tours[0]['scenes'][0]; ?>
          <button type="button" class="bild-ruta v360" data-360="0"><?php $set360 = dr_srcset((string)$first['image']); ?><img src="/<?= h(ltrim((string)$first['image'], '/')) ?>"<?= $set360 !== '' ? ' srcset="' . h($set360) . '" sizes="(max-width: 700px) 50vw, 260px"' : '' ?> alt="" loading="lazy"><span class="ruta-text"><?= $tag360 ?><?= dr_t('ui.tour360') ?></span></button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </section>
      <?php if (!empty($c['themes'])): ?>
      <section>
        <?= dr_text("$p.themes.title", 'h2') ?>
        <?= dr_text("$p.themes.text", 'p', ' class="prose"') ?>
        <ul class="names<?= !empty($c['themes']['cabins'][0]['text']) ? ' wide' : '' ?>">
          <?php foreach ($c['themes']['cabins'] as $i => $t): $t_ = "$p.themes.cabins.$i"; $ti = $tourByName[mb_strtolower(trim((string)$t['name']))] ?? null; ?>
          <li><span class="num"><?= (int)$t['number'] ?></span><?= dr_text("$t_.name", 'b') ?><?php if (!empty($t['text'])): ?><?= dr_text("$t_.text", 'span', ' class="desc"') ?><?php endif; ?><?= $t['pets'] ? dr_ui('petsOk', 'span', ' class="pet"') : '' ?><?php if ($ti !== null): ?><button type="button" class="names-360" data-360="<?= $ti ?>"><?= $tag360 ?><?= dr_t('ui.tour360') ?></button><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
      <section>
        <?= dr_text("$p.equipment.title", 'h2') ?>
        <ul class="equip"><?php foreach ((array)dr_get("$p.equipment.list") as $i => $x): ?><li<?= dr_attr("$p.equipment.list.$i") ?>><?= dr_t("$p.equipment.list.$i") ?></li><?php endforeach; ?></ul>
      </section>
      <?php if ($calendar): ?>
      <?php // data-boka/-pool/-pooltype: valda nätter i kalendern blir en Boka-länk med datumen och stugan (2026-12-04). ?>
      <section class="lediga" id="lediga" data-lediga="<?= h($cabin) ?>" data-boka="<?= h(dr_url('boka')) ?>" data-pool="<?= h(DR_LEDIGA_POOLER[$cabin]) ?>" data-pooltype="<?= DR_LEDIGA_POOLER[$cabin] === 'VHEM' ? 3 : 1 ?>" hidden></section><?php /* fylls av assets/js/lediga.js */ ?>
      <?php endif; ?>
      <?php if (empty($c['bookByPhone'])): $kartSprak = require __DIR__ . '/karta-sprak.php'; $KS = $kartSprak[cms_lang()] ?? $kartSprak['en']; // Lediga platser (2026-12-02) ?>
      <a class="karta-vidare" href="<?= h(dr_url('lediga-platser')) ?>"><span aria-hidden="true">📅</span><span><small><?= h($KS['hitta']['ledigaRubrik']) ?></small><b><?= h($KS['cta']['lediga']) ?> <span class="pil" aria-hidden="true">→</span></b></span></a>
      <?php endif; ?>
      <section>
        <?= dr_text("$p.terms.title", 'h2') ?>
        <?= dr_text("$p.terms.text", 'p', ' class="prose"') ?>
        <?= dr_rows("$p.terms.rows") ?>
      </section>
    </div>
    <aside class="aside" aria-label="<?= dr_t('ui.book') ?> – <?= dr_t("$p.title") ?>">
      <?php // Inget "från"-pris (Andreas 2026-12-05): priset beror på datumen och syns i kalendern och bokningen. ?>
      <p class="price"><?= dr_t('ui.perNight') ?><b<?= dr_attr('ui.priceDates') ?>><?= dr_t('ui.priceDates') ?></b></p>
      <?= dr_rows("$p.facts.rows", 'quick') ?>
      <?php if (!empty($c['bookByPhone'])): ?>
      <a class="btn btn-boka" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('ui.bookByPhone') ?>><?= dr_t('ui.bookByPhone') ?></a>
      <?= dr_text('ui.bookByPhoneNote', 'small') ?>
      <?php else: ?>
      <?php // Stugan (kategorin) följer med till bokningen; datumen väljer gästen där.
        $bokaHref = isset(DR_LEDIGA_POOLER[$cabin]) ? dr_boka_url(['poolid' => DR_LEDIGA_POOLER[$cabin], 'poolType' => DR_LEDIGA_POOLER[$cabin] === 'VHEM' ? 3 : 1]) : dr_url('boka'); ?>
      <a class="btn btn-boka" href="<?= h($bokaHref) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
      <?php if ($calendar): ?><a class="aside-datum" href="#lediga"<?= dr_attr('ui.seeDates') ?>><?= dr_t('ui.seeDates') ?></a><?php endif; ?>
      <?php endif; ?>
      <small><?= dr_fill(dr_t("$p.facts.note")) ?></small>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<?php if ($calendar): ?><script src="<?= h(dr_asset('/assets/js/lediga.js')) ?>" defer></script><?php endif; ?>
<?php if (count($photos) > 1 || $tours): ?>
<script type="application/json" id="bild-data"><?= json_encode([
  'photos' => $photos,
  'tours' => array_map(fn($t) => ['title' => (string)($t['title'] ?? ''), 'scenes' => array_map(fn($s) => ['title' => (string)($s['title'] ?? ''), 'src' => '/' . ltrim((string)$s['image'], '/')], $t['scenes'])], $tours),
  'ui' => ['close' => dr_get('ui.close'), 'prev' => dr_get('ui.prevPhoto'), 'next' => dr_get('ui.nextPhoto'), 'tour' => dr_get('ui.tour360'), 'title' => dr_get("$p.title")],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= h(dr_asset('/assets/js/bilder.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
