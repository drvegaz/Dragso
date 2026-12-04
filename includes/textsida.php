<?php
// Den gemensamma sidmallen (fas 4): sidorna som flyttats från gamla dragso.se och sidorna som skapas i CMS:et.
//   Sidfil:           <?php $sida = 'kajak'; require __DIR__ . '/includes/textsida.php';
//   Skapad i CMS:et:  includes/mall.php kontrollerar att sidan finns (data/sidor.json) och kommer hit.
// Innehållet i pages.<sida>: title, seoTitle (Google-titel), summary, eyebrow?, lead?, price? (boende), image/imageAlt,
// sections (avsnitt = block, ritas av includes/partials/block.php), gallery [{ image, imageAlt }], links [{ label, href }],
// template? (mallen). Avsnitten ändras i redigeringsläget (cms-core-modulen block); mallen bestämmer vilka sorter
// som finns (config.php → templates).
// Mallen (pages.<sida>.template, tools/mallar-in.php lade in den för de flyttade sidorna):
//   upplevelse   rubriken på toppbilden (om den är liggande och stor nog), annars som vanligt
//   boende       pris per natt och Boka under rubriken; lediga datum om sidan har en kategori i includes/lediga.php;
//                fler boenden
//   information  innehållsförteckning (tre avsnitt med rubrik eller fler)
//   (ingen)      som de flyttade sidorna såg ut före fas 4
// Alla med mall: rutan Frågor? sist, och sidokolumnen döljs i mobilen (Frågor? har samma uppgifter).
// Toppbilden: liggande foton (4:3–3:1, minst 760 px) över hela bredden, annars hel överst i texten (heroITexten tvingar
// det). Ett avsnitt med image visar bilden överst i avsnittet; klick öppnar bildvisaren (assets/js/bilder.js).
// Adressen kommer från includes/sidor.php (samma som i WordPress, t.ex. /aktiviteter/sommarprogram), annars /<sida>.
// I texten (body): tom rad = nytt stycke, rader som börjar med "• " = lista, rader med " | " mellan delarna = tabell.
declare(strict_types=1);
$sidor = require __DIR__ . '/sidor.php';
if (isset($sidor[$sida]) && !defined('CMS_PAGE')) define('CMS_PAGE', $sidor[$sida]['path']);
require_once __DIR__ . '/site.php';
$p = "pages.$sida";
$edit = isset($_GET['edit']);
$c = (array)dr_get($p);
$mall = (string)($c['template'] ?? '');
$sections = (array)($c['sections'] ?? []);
$gallery = array_filter((array)($c['gallery'] ?? []), fn($g) => ($g['image'] ?? '') !== '');
// Ett formulär bland avsnitten: inskicket tas emot innan sidan ritas (modulen formular).
if (in_array('formular', array_map(fn($x) => $x['type'] ?? 'text', $sections), true)) {
  require_once dirname(__DIR__) . '/cms/modules/formular/render.php';
  cms_forms_handle();
}
// Brödsmulan: föräldern i includes/sidor.php, annars gruppen i sidfoten där sidan står.
$parent = $sidor[$sida]['parent'] ?? '';
$grupp = null;
if ($parent === '') foreach ((array)dr_get('footer.groups') as $g => $gr) foreach ((array)($gr['items'] ?? []) as $it) if (($it['page'] ?? '') === $sida) $grupp ??= $g;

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
$heroText = $mall === 'upplevelse' && $heroWide;   // Upplevelse: rubriken på toppbilden
// En första rad som bara upprepar sidans rubrik visas inte (vanligt i de flyttade texterna). Syns i redigeringsläget.
$skipDup = function (string $body) use ($c): string {
  if (isset($_GET['edit'])) return $body;
  $parts = preg_split('/\n{2,}/', trim($body), 2);
  return mb_strtolower(trim($parts[0])) === mb_strtolower(trim((string)($c['title'] ?? ''))) ? (string)($parts[1] ?? '') : $body;
};
$photos = [];
if (($c['image'] ?? '') !== '') $photos[] = ['src' => '/' . ltrim($c['image'], '/'), 'alt' => (string)($c['imageAlt'] ?? '')];
$secIdx = [];
foreach ($sections as $i => $s) if (($s['image'] ?? '') !== '' && ($s['type'] ?? 'text') === 'text') {
  $secIdx[$i] = count($photos); $photos[] = ['src' => '/' . ltrim($s['image'], '/'), 'alt' => (string)($s['imageAlt'] ?? '')];
}
$idx = [];
foreach ($gallery as $i => $g) { $idx[$i] = count($photos); $photos[] = ['src' => '/' . ltrim($g['image'], '/'), 'alt' => (string)($g['imageAlt'] ?? '')]; }

// Mallarnas automatiska delar.
$T = [
  'sv' => ['fragor' => 'Frågor?', 'fragorText' => 'Ring receptionen eller skicka ett mejl, så hjälper vi dig.', 'innehall' => 'På den här sidan',
           'fler' => 'Fler boenden', 'perNatt' => 'per natt', 'lediga' => 'Lediga datum'],
  'en' => ['fragor' => 'Questions?', 'fragorText' => 'Call reception or send us an email and we will help you.', 'innehall' => 'On this page',
           'fler' => 'More places to stay', 'perNatt' => 'per night', 'lediga' => 'Available dates'],
  'de' => ['fragor' => 'Fragen?', 'fragorText' => 'Rufen Sie die Rezeption an oder schreiben Sie uns eine E-Mail, wir helfen gern.', 'innehall' => 'Auf dieser Seite',
           'fler' => 'Weitere Unterkünfte', 'perNatt' => 'pro Nacht', 'lediga' => 'Freie Termine'],
];
$T = $T[cms_lang()] ?? $T['en'];
$toc = [];
if ($mall === 'information') foreach ($sections as $i => $s) if (($s['title'] ?? '') !== '' && ($s['id'] ?? '') !== '') $toc[] = [$s['id'], "$p.sections.$i.title"];
// Skärgårdstrafiken: tidtabellerna (Mer → Tidtabeller) står efter avsnitten och kommer med i innehållsförteckningen.
if ($sida === 'skargardstrafiken' && $mall === 'information') foreach ((array)(dr_get('tidtabeller') ?? []) as $ti => $tt) if (is_array($tt) && ($tt['id'] ?? '') !== '') $toc[] = ['tt-' . $tt['id'], "tidtabeller.$ti.titel"];
require_once __DIR__ . '/lediga.php';
$kalender = $mall === 'boende' && isset(DR_LEDIGA_POOLER[$sida]);
$crumbs = function () use ($sida, $p, $parent, $grupp): string {
  $out = '<a href="' . h(cms_url('')) . '">' . dr_t('ui.home') . '</a> / ';
  if ($parent !== '' && dr_get("pages.$parent.title") !== null) $out .= '<a href="' . h(dr_url($parent)) . '">' . dr_crumb_name($parent) . '</a> / ';
  elseif ($grupp !== null) $out .= dr_t("footer.groups.$grupp.title") . ' / ';
  return $out . dr_t("$p.title");
};
$visaFalt = fn(string $k) => isset($c[$k]) && ((string)$c[$k] !== '' || $edit);
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main id="innehall"<?= $mall !== '' ? ' class="mallsida mall-' . h($mall) . '"' : '' ?>>
  <?php if ($heroText): ?>
  <section class="hero mall-topp">
    <?= dr_img("$p.image", ' class="hero-img" fetchpriority="high"', false) ?>
    <div class="wrap"><div class="hero-text">
      <p class="crumbs"><?= $crumbs() ?></p>
      <?php if ($visaFalt('eyebrow')): ?><?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?><?php endif; ?>
      <?= dr_text("$p.title", 'h1') ?>
      <?php if ($visaFalt('lead')): ?><?= dr_text("$p.lead", 'p') ?><?php endif; ?>
      <?php if (count($photos) > 1): ?><p><button type="button" class="hero-knapp" data-bild="0"><?= dr_t('ui.photos') ?> (<?= count($photos) ?>)</button></p><?php endif; ?>
    </div></div>
  </section>
  <?php else: ?>
  <?php if (($c['image'] ?? '') !== '' && $heroWide): ?>
  <div class="cabin-hero">
    <?= dr_img("$p.image", ' fetchpriority="high"', false) ?>
    <?php if (count($photos) > 1): ?><div class="hero-knappar"><button type="button" class="hero-knapp" data-bild="0"><?= dr_t('ui.photos') ?> (<?= count($photos) ?>)</button></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="wrap page-head mall-head" style="padding-bottom:0">
    <p class="crumbs"><?= $crumbs() ?></p>
    <?php if ($visaFalt('eyebrow')): ?><?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?><?php endif; ?>
    <?= dr_text("$p.title", 'h1') ?>
    <?php if ($visaFalt('lead')): ?><?= dr_text("$p.lead", 'p', ' class="lead"') ?><?php endif; ?>
    <?php if ($mall === 'boende' && isset($c['price']) && ((int)$c['price'] > 0 || $edit)): ?>
    <p class="mall-pris"><?= dr_price((int)$c['price'], "$p.price") ?> <span><?= h($T['perNatt']) ?></span></p>
    <p class="knapprad"><a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
      <?php if ($kalender): ?><a class="btn btn-ljus" href="#lediga"><?= h($T['lediga']) ?></a><?php endif; ?></p>
    <?php endif; ?>
    <?php // Områdeskartan framlyft på sidorna som gäller platser och ankomst (Andreas 2026-12-02).
    if (in_array($sida, ['infor-ankomst', 'ankomst-pa-dragso', 'priser-camping', 'platsstorlekar', 'obokningsbara-platser', 'kosystem-hogsasong', 'for-eftersasong'], true)): ?>
    <div style="margin-top:20px"><?php $ctaKompakt = true; require __DIR__ . '/partials/karta-cta.php'; ?></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="wrap sida">
    <div class="sida-main">
      <?php if (($c['image'] ?? '') !== '' && !$heroWide): ?>
      <button type="button" class="sida-bild sida-bild-topp" data-bild="0"><?= dr_img("$p.image", '', false, '(max-width: 920px) 100vw, 1000px') ?></button>
      <?php elseif ($edit && $mall !== '' && isset($c['image']) && (string)$c['image'] === ''): ?>
      <?= dr_img("$p.image", ' class="mall-bild"', false) ?>
      <?php endif; ?>
      <?php if (count($toc) >= 3 && !$edit): ?>
      <nav class="mall-toc" aria-label="<?= h($T['innehall']) ?>">
        <p class="eyebrow"><?= h($T['innehall']) ?></p>
        <ol><?php foreach ($toc as [$id, $path]): ?><li><a href="#a-<?= h((string)$id) ?>"><?= dr_t($path) ?></a></li><?php endforeach; ?></ol>
      </nav>
      <?php endif; ?>
      <div class="sida-avsnitt"<?= $edit ? ' data-cms-blocks="' . h("$p.sections") . '"' : '' ?>>
      <?php foreach ($sections as $i => $s): $s_ = "$p.sections.$i"; ?>
      <?php require __DIR__ . '/partials/block.php'; ?>
      <?php endforeach; ?>
      </div>
      <?php if ($sida === 'sommarprogram') require __DIR__ . '/partials/program.php'; // schemat från Mer → Sommarprogram ?>
      <?php if ($sida === 'skargardstrafiken') require __DIR__ . '/partials/tidtabeller.php'; // tabellerna från Mer → Tidtabeller ?>
      <?php if ($sida === 'platsstorlekar') require __DIR__ . '/partials/platsstorlekar.php'; // tabellen från Mer → Platsstorlekar ?>
      <?php if ($gallery ||($edit && ($mall === '' || isset($c['gallery'])))): // data-cms-gallery: knappen "Ändra bilderna" i redigeringsläget ?>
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
      <?php if ($kalender): ?><section class="lediga" id="lediga" data-lediga="<?= h($sida) ?>" hidden></section><?php endif; ?>
      <?php if ($mall === 'boende'):
        $fler = [];
        foreach ((array)dr_get('pages.boende.groups') as $gr) foreach ((array)($gr['items'] ?? []) as $it) { $pg = (string)($it['page'] ?? ''); if ($pg !== '' && $pg !== $sida && in_array($pg, dr_pages(), true)) $fler[] = $pg; }
        foreach (dr_pages() as $pg) if ($pg !== $sida && (dr_get("pages.$pg.template") ?? '') === 'boende') $fler[] = $pg;
        $fler = array_slice(array_values(array_unique($fler)), 0, 3);
        if ($fler): ?>
      <section class="avsnitt mall-fler">
        <h2><?= h($T['fler']) ?></h2>
        <div class="kort-lista">
          <?php $usedF = []; foreach ($fler as $pg): $bild = dr_page_image_path($pg, $usedF); if ($bild) $usedF[] = dr_img_key((string)dr_get($bild)); $pris = (int)(dr_get("pages.$pg.price") ?? 0); ?>
          <a class="kort" href="<?= h(dr_url($pg)) ?>">
            <?php if ($bild): ?><?= dr_img($bild, '', true, '(max-width: 700px) 100vw, 300px') ?><?php endif; ?>
            <span class="rad"><b><?= dr_crumb_name($pg) ?></b><?php if ($pris > 0): ?><span class="pris"><?= dr_price($pris, "pages.$pg.price") ?></span><?php endif; ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; endif; ?>
      <?php if ($mall !== ''): ?>
      <section class="mall-fragor" aria-labelledby="mall-fragor">
        <div><h2 id="mall-fragor"><?= h($T['fragor']) ?></h2><p><?= h($T['fragorText']) ?></p></div>
        <p class="knapprad"><a class="btn btn-boka" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
          <a class="btn btn-ljus" href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></p>
      </section>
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
<?php if ($kalender): ?><script src="<?= h(dr_asset('/assets/js/lediga.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
