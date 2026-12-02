<?php
// Områdeskartan (2026-12-02): samma adress som på gamla sajten (/omradeskarta), nu med kartan direkt på sidan.
// Kartan går att zooma och dra i. Med datum och antal gäster visar den vilka platser och stugor som är lediga, med pris
// (bokningens egna anrop, includes/sok.php och /api/sok.php, skript assets/js/boka-karta.js). Boka går till sidan
// Boka, där gästen väljer datum igen – valet kan inte skickas med till bokningen än (väntar på paxess API).
// Texten överst, länkarna och Google-titeln ligger i pages.omradeskarta (samma fält som de andra flyttade sidorna).
// Egen sidfil: tools/hamta-sidor.py skriver inte över den (EGNA_SIDOR).
declare(strict_types=1);
$sidor = require __DIR__ . '/includes/sidor.php';
if (!defined('CMS_PAGE')) define('CMS_PAGE', $sidor['omradeskarta']['path'] ?? 'omradeskarta');
require __DIR__ . '/includes/site.php';
$p = 'pages.omradeskarta';
$c = (array)dr_get($p);
$parent = $sidor['omradeskarta']['parent'] ?? 'camping';
// Texterna på sidans språk (includes/karta-sprak.php), också de som skriptet använder (data-texter).
$sprak = require __DIR__ . '/includes/karta-sprak.php';
$T = $sprak[cms_lang()] ?? $sprak['en'];
$t = fn(string $k): string => h($T[$k]);
require_once __DIR__ . '/includes/lediga.php';
$js = $T['js'] + ['termer' => $T['termer'], 'sidor' => []];
foreach (DR_LEDIGA_POOLER as $sida => $pool) $js['sidor'][$sida] = dr_url($sida);
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="sok karta-sida" data-autosok="0" data-boka="<?= h(dr_url('boka')) ?>" data-texter="<?= h(json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <div class="wrap page-head" style="padding-bottom:12px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> /
      <?php if ($parent !== '' && dr_get("pages.$parent.title") !== null): ?><a href="<?= h(dr_url($parent)) ?>"><?= dr_t("pages.$parent.title") ?></a> / <?php endif; ?><?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?php foreach ((array)($c['sections'] ?? []) as $i => $s): ?>
    <div class="prose karta-text"<?= dr_attr("$p.sections.$i.body", true) ?>><?= dr_body_html((string)($s['body'] ?? '')) ?></div>
    <?php endforeach; ?>
    <ul class="karta-zoner" aria-label="<?= $t('zonerAria') ?>">
      <?php foreach ($T['zoner'] as $z => $namn): ?><li><span class="sok-dot z-<?= $z ?>" aria-hidden="true"></span><?= h($namn) ?></li><?php endforeach; ?>
    </ul>
  </div>

  <div class="wrap">
    <h2 class="karta-rubrik"><?= $t('rubrik') ?></h2>
    <form class="sok-form" novalidate>
      <label><?= $t('ankomst') ?><input type="date" name="arrival" required></label>
      <label><?= $t('avresa') ?><input type="date" name="departure" required></label>
      <label><?= $t('vuxna') ?><select name="adults"><?php for ($i = 1; $i <= 8; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
      <label><?= $t('barn') ?><select name="childs"><?php for ($i = 0; $i <= 8; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></label>
      <button class="btn btn-boka" type="submit"><?= $t('visa') ?></button>
    </form>
    <div class="sok-typer" role="group" aria-label="<?= $t('typerAria') ?>" hidden>
      <button type="button" data-typ="" aria-pressed="true"><?= $t('allt') ?></button>
      <button type="button" data-typ="camping" aria-pressed="false"><?= $t('camping') ?></button>
      <button type="button" data-typ="stuga" aria-pressed="false"><?= $t('stugor') ?></button>
      <button type="button" data-typ="rum" aria-pressed="false"><?= $t('rum') ?></button>
    </div>
  </div>

  <div class="wrap sok-yta">
    <div class="sok-karta-ram">
      <div class="sok-zoom">
        <button type="button" data-zoom="1" aria-label="<?= $t('zoomIn') ?>">+</button>
        <button type="button" data-zoom="-1" aria-label="<?= $t('zoomUt') ?>">−</button>
      </div>
      <div class="sok-karta" tabindex="0" aria-label="<?= $t('kartaAria') ?>">
        <div class="sok-bild">
          <img src="/assets/img/omradeskarta.jpg" width="2400" height="1694" alt="<?= $t('kartaAlt') ?>" fetchpriority="high">
          <div class="sok-prickar"></div>
        </div>
      </div>
      <div class="sok-kort" hidden></div>
    </div>
    <div class="sok-lista" aria-live="polite">
      <p class="sok-msg"><?= $t('start') ?></p>
    </div>
  </div>
  <div class="wrap karta-lankar">
    <ul class="sida-lankar">
      <?php foreach ((array)($c['links'] ?? []) as $i => $l): [$href, $ext] = dr_link_href((string)($l['href'] ?? '')); ?>
      <li><a href="<?= h($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?><?= dr_attr("$p.links.$i.label") ?>><?= dr_t("$p.links.$i.label") ?></a></li>
      <?php endforeach; ?>
      <li><a href="<?= h(dr_url('obokningsbara-platser')) ?>"><?= dr_t('pages.obokningsbara-platser.title') ?></a></li>
      <li><a href="<?= h(dr_url('platsstorlekar')) ?>"><?= dr_t('pages.platsstorlekar.title') ?></a></li>
      <li><a href="<?= h(dr_url('kosystem-hogsasong')) ?>"><?= dr_t('pages.kosystem-hogsasong.title') ?></a></li>
    </ul>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/boka-karta.js')) ?>" defer></script>
</body>
</html>
