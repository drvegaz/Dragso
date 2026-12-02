<?php
// PROTOTYP (2026-12-02): egen sökning med områdeskartan, för att visa Andreas hur det skulle kunna bli.
// Inte i sidlistan (config.php), menyn eller sitemap. Data: /api/sok.php (includes/sok.php), skript: assets/js/boka-karta.js.
// Boka öppnar dagens bokning – valet går inte att skicka med dit än.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.boka';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary"); ?>
<meta name="robots" content="noindex">
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="sok">
  <div class="wrap page-head" style="padding-bottom:12px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / Hitta boende</p>
    <h1>Hitta boende</h1>
    <p class="lead">Välj datum och antal gäster. Kartan visar vilka platser och stugor som är lediga, och vad vistelsen kostar.</p>
    <p class="sok-proto"><b>Prototyp.</b> Sökningen och kartan använder bokningens riktiga data. Boka öppnar dagens bokning, där du väljer datum igen – valet kan inte skickas med dit än.</p>
  </div>

  <div class="wrap">
    <form class="sok-form" novalidate>
      <label>Ankomst<input type="date" name="arrival" required></label>
      <label>Avresa<input type="date" name="departure" required></label>
      <label>Vuxna<select name="adults"><?php for ($i = 1; $i <= 8; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
      <label>Barn<select name="childs"><?php for ($i = 0; $i <= 8; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></label>
      <button class="btn btn-boka" type="submit">Sök</button>
    </form>
    <div class="sok-typer" role="group" aria-label="Visa">
      <button type="button" data-typ="" aria-pressed="true">Allt</button>
      <button type="button" data-typ="camping" aria-pressed="false">Camping</button>
      <button type="button" data-typ="stuga" aria-pressed="false">Stugor</button>
      <button type="button" data-typ="rum" aria-pressed="false">Rum</button>
    </div>
  </div>

  <div class="wrap sok-yta">
    <div class="sok-karta-ram">
      <div class="sok-zoom">
        <button type="button" data-zoom="1" aria-label="Zooma in">+</button>
        <button type="button" data-zoom="-1" aria-label="Zooma ut">−</button>
      </div>
      <div class="sok-karta" tabindex="0" aria-label="Områdeskarta med lediga platser">
        <div class="sok-bild">
          <img src="/assets/img/omradeskarta.jpg" width="2400" height="1694" alt="Områdeskarta över Dragsö Camping">
          <div class="sok-prickar"></div>
        </div>
      </div>
      <div class="sok-kort" hidden></div>
    </div>
    <div class="sok-lista" aria-live="polite"><p class="sok-msg">Välj datum och tryck på Sök.</p></div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="/assets/js/boka-karta.js" defer></script>
</body>
</html>
