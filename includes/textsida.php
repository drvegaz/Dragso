<?php
// Mall för sidorna som flyttats från gamla dragso.se (tools/hamta-sidor.py). Sidfilen sätter $sida:
//   <?php $sida = 'kajak'; require __DIR__ . '/includes/textsida.php';
// Innehållet i pages.<sida>: title, seoTitle (Google-titel, ändras med knappen Google i redigeringsläget), summary,
// image/imageAlt, sections [{ title, body }], gallery [{ image, imageAlt }], links [{ label, href }].
// Adressen kommer från includes/sidor.php (samma som i WordPress, t.ex. /aktiviteter/sommarprogram).
// I texten (body): tom rad = nytt stycke, rader som börjar med "• " = lista, rader med " | " mellan delarna = tabell.
declare(strict_types=1);
$sidor = require __DIR__ . '/sidor.php';
if (isset($sidor[$sida]) && !defined('CMS_PAGE')) define('CMS_PAGE', $sidor[$sida]['path']);
require __DIR__ . '/site.php';
$p = "pages.$sida";
$c = (array)dr_get($p);
$parent = $sidor[$sida]['parent'] ?? '';
$gallery = array_filter((array)($c['gallery'] ?? []), fn($g) => ($g['image'] ?? '') !== '');

// Texten i ett avsnitt som HTML: stycken, listor och tabeller. Allt går genom h().
function dr_body_html(string $text): string {
  $out = '';
  foreach (preg_split('/\n{2,}/', trim($text)) as $block) {
    $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn($l) => $l !== ''));
    if (!$lines) continue;
    if (count(array_filter($lines, fn($l) => str_starts_with($l, '• '))) === count($lines)) {
      $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . h(substr($l, strlen('• '))) . '</li>', $lines)) . '</ul>';
    } elseif (count($lines) >= 2 && count(array_filter($lines, fn($l) => str_contains($l, ' | '))) === count($lines)) {
      $out .= '<div class="tabell"><table>';
      foreach ($lines as $i => $l) {
        $tag = $i === 0 && count($lines) > 2 && !preg_match('/\d{1,2}[:.]\d{2}/', $l) ? 'th' : 'td';   // rubrikrad, men inte en rad med klockslag
        $out .= '<tr>' . implode('', array_map(fn($cell) => "<$tag>" . h(trim($cell)) . "</$tag>", explode(' | ', $l))) . '</tr>';
      }
      $out .= '</table></div>';
    } else {
      $out .= '<p>' . implode('<br>', array_map('h', $lines)) . '</p>';
    }
  }
  return $out;
}

// Länkar: 'boka' = boka-sidan, en sida på sajten, en fil (assets/…) eller en adress utanför.
function dr_link_href(string $href): array {
  if ($href === 'boka') return [dr_url('boka'), false];
  if (str_starts_with($href, 'http')) return [$href, true];
  if (str_starts_with($href, 'assets/')) return ['/' . $href, true];
  return [dr_url($href), false];
}

$photos = [];
if (($c['image'] ?? '') !== '') $photos[] = ['src' => '/' . ltrim($c['image'], '/'), 'alt' => (string)($c['imageAlt'] ?? '')];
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
  <?php if (($c['image'] ?? '') !== ''): ?>
  <div class="cabin-hero">
    <?= dr_img("$p.image", ' fetchpriority="high"', false) ?>
    <?php if (count($photos) > 1): ?><div class="hero-knappar"><button type="button" class="hero-knapp" data-bild="0"><?= dr_t('ui.photos') ?> (<?= count($photos) ?>)</button></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="wrap page-head" style="padding-bottom:0">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> /
      <?php if ($parent !== '' && dr_get("pages.$parent.title") !== null): ?><a href="<?= h(dr_url($parent)) ?>"><?= dr_t("pages.$parent.title") ?></a> / <?php endif; ?><?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
  </div>
  <div class="wrap sida">
    <div class="sida-main">
      <?php foreach ((array)($c['sections'] ?? []) as $i => $s): $s_ = "$p.sections.$i"; ?>
      <section>
        <?php if (($s['title'] ?? '') !== ''): ?><?= dr_text("$s_.title", 'h2') ?><?php endif; ?>
        <div class="prose"<?= dr_attr("$s_.body", true) ?>><?= dr_body_html((string)($s['body'] ?? '')) ?></div>
      </section>
      <?php endforeach; ?>
      <?php if ($gallery): ?>
      <section>
        <div class="bild-rutor">
          <?php foreach ($gallery as $i => $g): ?>
          <button type="button" class="bild-ruta" data-bild="<?= $idx[$i] ?>"><?= dr_img("$p.gallery.$i.image") ?></button>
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
      <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a><br>
        <a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
      <a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<?php if (count($photos) > 1): ?>
<script type="application/json" id="bild-data"><?= json_encode([
  'photos' => $photos, 'tours' => [],
  'ui' => ['close' => dr_get('ui.close'), 'prev' => dr_get('ui.prevPhoto'), 'next' => dr_get('ui.nextPhoto'), 'tour' => dr_get('ui.tour360'), 'title' => dr_get("$p.title")],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="/assets/js/bilder.js" defer></script>
<?php endif; ?>
</body>
</html>
