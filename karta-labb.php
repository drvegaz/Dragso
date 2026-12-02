<?php
// LABB (2026-12-02): områdeskartan över hela skärmen, för att prova hur den känns. Inte i menyn, sitemap eller Google
// (DR_HIDDEN_PAGES). Samma innehåll och skript som omradeskarta.php (karta-lager.js, boka-karta.js), men kartan fyller
// ytan under sidhuvudet och flikarna, listan och sökningen ligger i en panel till höger ovanpå kartan, som kan fällas
// ihop. Kartan dras med musen. data-paanim: animationerna ligger direkt på kartan och klick visar en enkel ruta. Blir det bra flyttas upplägget till omradeskarta.php och den här sidan tas bort.
declare(strict_types=1);
if (!defined('CMS_PAGE')) define('CMS_PAGE', 'karta-labb');
require __DIR__ . '/includes/site.php';
$p = 'pages.omradeskarta';
$sprak = require __DIR__ . '/includes/karta-sprak.php';
$T = $sprak[cms_lang()] ?? $sprak['en'];
$t = fn(string $k): string => h($T[$k]);
require_once __DIR__ . '/includes/lediga.php';
require_once __DIR__ . '/includes/sok.php';
$js = $T['js'] + ['termer' => $T['termer'], 'sidor' => []];
foreach (DR_LEDIGA_POOLER as $sida => $pool) $js['sidor'][$sida] = dr_url($sida);
$L = require __DIR__ . '/includes/karta-lager.php';
$lang = cms_lang();
$lt = $L['texter'][$lang] ?? $L['texter']['en'];
$punkter = [];
foreach ($L['punkter'] as $pt) {
  [$namn, $text] = $pt[$lang] ?? $pt['en'];
  $punkter[] = ['id' => $pt['id'], 'x' => $pt['x'], 'y' => $pt['y'], 'lager' => $pt['lager'], 'ikon' => $pt['ikon'], 'anim' => $pt['anim'], 'vatten' => $pt['vatten'] ?? null,
    'namn' => $namn, 'text' => $text, 'href' => $pt['sida'] ? dr_url($pt['sida']) : null];
}
$lager = isset($_GET['arrival']) ? 'lediga' : (in_array($_GET['lager'] ?? '', array_keys($L['flikar']), true) ? $_GET['lager'] : 'aktiviteter');
$kartaJs = ['punkter' => $punkter, 'texter' => $lt, 'horn' => DR_SOK_KARTA];
$panelText = ['sv' => ['Dölj listan', 'Visa listan'], 'en' => ['Hide list', 'Show list'], 'de' => ['Liste ausblenden', 'Liste zeigen']][$lang] ?? ['Hide list', 'Show list'];
?><!doctype html>
<html lang="<?= h($lang) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body class="labb-body">
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="sok karta-sida karta-labb" data-paanim="1" data-lager="<?= h($lager) ?>" data-karta="<?= h(json_encode($kartaJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" data-autosok="0" data-boka="<?= h(dr_url('boka')) ?>" data-texter="<?= h(json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <h1 class="visually-hidden"><?= dr_t("$p.title") ?></h1>
  <div class="labb-yta sok-karta-ram">
    <div class="sok-karta" tabindex="0" aria-label="<?= $t('kartaAria') ?>">
      <div class="sok-bild">
        <img src="/assets/img/omradeskarta.jpg" width="2400" height="1694" alt="<?= $t('kartaAlt') ?>" fetchpriority="high" draggable="false">
        <?php require __DIR__ . '/includes/partials/karta-liv.php'; ?>
        <div class="sok-prickar"></div>
        <div class="karta-punkter">
          <?php foreach ($punkter as $i => $pt): ?>
          <button type="button" class="karta-punkt" data-punkt="<?= h($pt['id']) ?>" data-lager="<?= h(implode(' ', $pt['lager'])) ?>" style="left:<?= $pt['x'] ?>%;top:<?= $pt['y'] ?>%;--d:-<?= ($i * 7 % 20) / 10 ?>s" aria-label="<?= h($pt['namn']) ?>"><span aria-hidden="true"><?= $pt['ikon'] ?></span></button>
          <?php endforeach; ?>
          <span class="karta-har" hidden><span class="karta-har-text"><?= h($lt['duArHar']) ?></span></span>
        </div>
      </div>
    </div>

    <div class="labb-verktyg">
      <button type="button" class="karta-gps" aria-pressed="false"><span aria-hidden="true">📍</span> <?= h($lt['varArJag']) ?></button>
      <div class="sok-zoom">
        <button type="button" data-zoom="1" aria-label="<?= $t('zoomIn') ?>">+</button>
        <button type="button" data-zoom="-1" aria-label="<?= $t('zoomUt') ?>">−</button>
      </div>
    </div>
    <p class="karta-gps-msg" role="status" hidden></p>
    <div class="sok-kort" hidden></div>
    <div class="karta-kort" hidden></div>

    <aside class="labb-panel" id="labb-panel">
      <div class="karta-flikar" role="tablist" aria-label="<?= h($lt['flikarAria']) ?>">
        <?php foreach ($L['flikar'] as $k => $namn): ?>
        <button type="button" role="tab" data-lager="<?= h($k) ?>" aria-selected="<?= $k === $lager ? 'true' : 'false' ?>"><?= h($namn[$lang] ?? $namn['en']) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="labb-panel-innehall">
        <div class="karta-lediga-del">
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
          <ul class="karta-zoner" aria-label="<?= $t('zonerAria') ?>">
            <?php foreach ($T['zoner'] as $z => $namn): ?><li><span class="sok-dot z-<?= $z ?>" aria-hidden="true"></span><?= h($namn) ?></li><?php endforeach; ?>
          </ul>
        </div>
        <div class="karta-panel">
          <div class="sok-lista" aria-live="polite">
            <p class="sok-msg"><?= $t('start') ?></p>
          </div>
          <?php foreach (array_keys($L['flikar']) as $k): if ($k === 'lediga') continue; ?>
          <ul class="karta-lista" data-lager="<?= h($k) ?>" aria-label="<?= h($lt['listaAria']) ?>">
            <?php foreach ($punkter as $pt): if (!in_array($k, $pt['lager'], true)) continue; ?>
            <li><button type="button" class="karta-rad" data-punkt="<?= h($pt['id']) ?>"><span class="karta-ikon" aria-hidden="true"><?= $pt['ikon'] ?></span><span><b><?= h($pt['namn']) ?></b><small><?= h($pt['text']) ?></small></span></button></li>
            <?php endforeach; ?>
          </ul>
          <?php endforeach; ?>
        </div>
      </div>
    </aside>
    <button type="button" class="labb-panel-knapp" aria-controls="labb-panel" aria-expanded="true" data-dolj="<?= h($panelText[0]) ?>" data-visa="<?= h($panelText[1]) ?>"><?= h($panelText[0]) ?></button>
  </div>
  <?php require __DIR__ . '/includes/partials/karta-anim.php'; ?>
</main>
<script src="<?= h(dr_asset('/assets/js/boka-karta.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/karta-lager.js')) ?>" defer></script>
<script>
// Labbet: fäll ihop panelen till höger.
(() => {
  const main = document.querySelector('.karta-labb'), b = document.querySelector('.labb-panel-knapp');
  if (!main || !b) return;
  const set = (open) => { main.classList.toggle('panel-dold', !open); b.setAttribute('aria-expanded', String(open)); b.textContent = open ? b.dataset.dolj : b.dataset.visa; };
  if (matchMedia('(max-width: 860px)').matches) set(false);
  // Kartan fyller skärmen under sidhuvudet (och banderoller ovanför, om det finns några).
  const head = () => { const h = document.querySelector('.site-head'); main.style.setProperty('--labb-head', (h ? h.getBoundingClientRect().bottom : 0) + 'px'); };
  head(); addEventListener('resize', head);
  b.addEventListener('click', () => set(main.classList.contains('panel-dold')));
})();
</script>
</body>
</html>
