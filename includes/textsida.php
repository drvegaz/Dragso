<?php
// Mall för sidorna som flyttats från gamla dragso.se (tools/hamta-sidor.py). Sidfilen sätter $sida:
//   <?php $sida = 'kajak'; require __DIR__ . '/includes/textsida.php';
// Innehållet i pages.<sida>: title, seoTitle (Google-titel, ändras med knappen Google i redigeringsläget), summary,
// image/imageAlt, sections [{ title, body, image?, imageAlt? }], gallery [{ image, imageAlt }], links [{ label, href }].
// Avsnitten är block (cms-core-modulen block, 2026-12-03): Andreas lägger till, flyttar och tar bort dem i redigeringsläget.
// type saknas eller text = rubrik och text, bild = bild med text, knappar = links [{ label, href }] som knappar,
// oppettider = tiderna från modulen Öppettider (partials/hours.php).
// Ett avsnitt med image (t.ex. en affisch, Skattjakt 2026-12-02) visar bilden överst i avsnittet; klick öppnar bildvisaren.
// Adressen kommer från includes/sidor.php (samma som i WordPress, t.ex. /aktiviteter/sommarprogram).
// I texten (body): tom rad = nytt stycke, rader som börjar med "• " = lista, rader med " | " mellan delarna = tabell.
declare(strict_types=1);
$sidor = require __DIR__ . '/sidor.php';
if (isset($sidor[$sida]) && !defined('CMS_PAGE')) define('CMS_PAGE', $sidor[$sida]['path']);
require __DIR__ . '/site.php';
$p = "pages.$sida";
$edit = isset($_GET['edit']);
$c = (array)dr_get($p);
$parent = $sidor[$sida]['parent'] ?? '';
$gallery = array_filter((array)($c['gallery'] ?? []), fn($g) => ($g['image'] ?? '') !== '');

// Toppbilden över hela bredden för liggande foton (4:3 och bredare, t.ex. Uthyrning och Bastuflotte). En logga, affisch,
// ett stående foto eller en smal banderoll beskars annars till en remsa (t.ex. "Schysta villkor" på Jobba hos oss); den
// visas i stället hel överst i texten. Mattias 2026-12-03: sidorna är snyggare med toppbild.
$heroWide = false;
if (($c['image'] ?? '') !== '') {
  $sz = @getimagesize(dirname(__DIR__) . '/' . ltrim((string)$c['image'], '/'));
  // Under 760 px bred blir den för suddig över hela skärmen (t.ex. SUP, 323 px).
  $r = $sz ? $sz[0] / max(1, $sz[1]) : 2;
  $heroWide = !$sz || ($r >= 1.25 && $r <= 3 && $sz[0] >= 760);
  // heroITexten: bilden är ett blad eller en bild med text som inte får beskäras (t.ex. Bäddsoffa).
  if (!empty($c['heroITexten'])) $heroWide = false;
}
// En första rad som bara upprepar sidans rubrik visas inte (vanligt i de flyttade texterna). Syns i redigeringsläget.
$skipDup = function (string $body) use ($c): string {
  if (isset($_GET['edit'])) return $body;
  $parts = preg_split('/\n{2,}/', trim($body), 2);
  return mb_strtolower(trim($parts[0])) === mb_strtolower(trim((string)($c['title'] ?? ''))) ? (string)($parts[1] ?? '') : $body;
};
$photos = [];
if (($c['image'] ?? '') !== '') $photos[] = ['src' => '/' . ltrim($c['image'], '/'), 'alt' => (string)($c['imageAlt'] ?? '')];
$secIdx = [];
foreach ((array)($c['sections'] ?? []) as $i => $s) if (($s['image'] ?? '') !== '') {
  $secIdx[$i] = count($photos); $photos[] = ['src' => '/' . ltrim($s['image'], '/'), 'alt' => (string)($s['imageAlt'] ?? '')];
}
$idx = [];
foreach ($gallery as $i => $g) { $idx[$i] = count($photos); $photos[] = ['src' => '/' . ltrim($g['image'], '/'), 'alt' => (string)($g['imageAlt'] ?? '')]; }
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main id="innehall">
  <?php if (($c['image'] ?? '') !== '' && $heroWide): ?>
  <div class="cabin-hero">
    <?= dr_img("$p.image", ' fetchpriority="high"', false) ?>
    <?php if (count($photos) > 1): ?><div class="hero-knappar"><button type="button" class="hero-knapp" data-bild="0"><?= dr_t('ui.photos') ?> (<?= count($photos) ?>)</button></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="wrap page-head" style="padding-bottom:0">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> /
      <?php if ($parent !== '' && dr_get("pages.$parent.title") !== null): ?><a href="<?= h(dr_url($parent)) ?>"><?= dr_crumb_name($parent) ?></a> / <?php endif; ?><?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?php // Områdeskartan framlyft på sidorna som gäller platser och ankomst (Andreas 2026-12-02).
    if (in_array($sida, ['infor-ankomst', 'ankomst-pa-dragso', 'priser-camping', 'platsstorlekar', 'obokningsbara-platser', 'kosystem-hogsasong', 'for-eftersasong'], true)): ?>
    <div style="margin-top:20px"><?php $ctaKompakt = true; require __DIR__ . '/partials/karta-cta.php'; ?></div>
    <?php endif; ?>
  </div>
  <div class="wrap sida">
    <div class="sida-main">
      <?php if (($c['image'] ?? '') !== '' && !$heroWide): ?>
      <button type="button" class="sida-bild sida-bild-topp" data-bild="0"><?= dr_img("$p.image", '', false, '(max-width: 920px) 100vw, 1000px') ?></button>
      <?php endif; ?>
      <div class="sida-avsnitt"<?= $edit ? ' data-cms-blocks="' . h("$p.sections") . '"' : '' ?>>
      <?php foreach ((array)($c['sections'] ?? []) as $i => $s): $s_ = "$p.sections.$i"; $typ = $s['type'] ?? 'text'; ?>
      <section<?= isset($secIdx[$i]) ? ' class="sida-avsnitt-bild"' : '' ?><?= $edit ? " data-cms-block=\"$i\"" : '' ?>>
        <?php if (($s['title'] ?? '') !== ''): ?><?= dr_text("$s_.title", 'h2') ?><?php endif; ?>
        <?php if ($typ === 'knappar'): ?>
        <div class="knapp-rad"<?= $edit ? ' data-cms-buttons="' . h("$s_.links") . '"' : '' ?>>
          <?php foreach ((array)($s['links'] ?? []) as $j => $l): $mal = dr_text_href((string)($l['href'] ?? '')); if (!$mal && !$edit) continue; ?>
          <a class="btn <?= $j === 0 ? 'btn-boka' : 'btn-ghost' ?>" href="<?= h($mal[0] ?? '#') ?>"<?= !empty($mal[1]) ? ' target="_blank" rel="noopener"' : '' ?><?= $edit ? " data-cms-button=\"$j\"" : '' ?>><?= dr_t("$s_.links.$j.label") ?></a>
          <?php endforeach; ?>
        </div>
        <?php elseif ($typ === 'oppettider'): ?>
        <div class="avsnitt-tider"><?php $hoursUtanKontakt = true; $hoursVilka = ($s['grupp'] ?? '') !== '' ? $s['grupp'] : 'alla'; $hoursUtanGruppnamn = $hoursVilka !== 'alla' && ($s['title'] ?? '') !== ''; require __DIR__ . '/partials/hours.php'; ?></div>
        <?php else: ?>
        <?php if (isset($secIdx[$i])): ?>
        <button type="button" class="sida-bild" data-bild="<?= $secIdx[$i] ?>"><?= dr_img("$s_.image", '', true, '(max-width: 920px) 100vw, 1000px') ?></button>
        <?php endif; ?>
        <?php if (($s['body'] ?? '') !== '' || $edit): ?>
        <div class="prose"<?= dr_attr("$s_.body", true) ?> data-cms-links><?= dr_body_html($i === 0 ? $skipDup((string)($s['body'] ?? '')) : (string)($s['body'] ?? '')) ?></div>
        <?php endif; ?>
        <?php endif; ?>
      </section>
      <?php endforeach; ?>
      </div>
      <?php if ($gallery || isset($_GET['edit'])): // data-cms-gallery: knappen "Ändra bilderna" i redigeringsläget ?>
      <section>
        <div class="bild-rutor" data-cms-gallery="<?= h("$p.gallery") ?>">
          <?php foreach ($gallery as $i => $g): ?>
          <button type="button" class="bild-ruta" data-bild="<?= $idx[$i] ?>"><?= dr_img("$p.gallery.$i.image", '', true, '(max-width: 700px) 50vw, 260px') ?></button>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
      <?php if (!empty($c['links'])): ?>
      <ul class="sida-lankar">
        <?php foreach ($c['links'] as $i => $l): [$href, $ext] = dr_link_href((string)($l['href'] ?? '')); ?>
        <li><a href="<?= h($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?><?= dr_attr("$p.links.$i.label") ?>><?= dr_t("$p.links.$i.label") ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <aside class="aside sida-aside" aria-label="<?= dr_t('ui.reception') ?>">
      <?= dr_text('ui.reception', 'p', ' class="eyebrow"') ?>
      <?php if (!empty($visaOppettider)) { $hoursUtanKontakt = true; require __DIR__ . '/partials/hours.php'; } // sidfilen sätter $visaOppettider ?>
      <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a><br>
        <a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
      <a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<?php if (count($photos) > 1 || ($photos && !$heroWide)): ?>
<script type="application/json" id="bild-data"><?= json_encode([
  'photos' => $photos, 'tours' => [],
  'ui' => ['close' => dr_get('ui.close'), 'prev' => dr_get('ui.prevPhoto'), 'next' => dr_get('ui.nextPhoto'), 'tour' => dr_get('ui.tour360'), 'title' => dr_get("$p.title")],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= h(dr_asset('/assets/js/bilder.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
