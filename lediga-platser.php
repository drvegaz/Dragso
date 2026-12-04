<?php
// Lediga platser och stugor (/lediga-platser, 2026-12-02, Mattias): för gästen som planerar. Datum och gäster → vilka
// kategorier som är lediga med pris för vistelsen (eller varför inte, t.ex. Lör-Lör), och de lediga platserna som prickar
// på områdeskartan. Boka går till sidan Boka med datum, gäster och kategori ifyllda (dr_boka_url()).
// Bokningens egna anrop via includes/sok.php och /api/sok.php, skript assets/js/boka-karta.js (samma som förut på
// /omradeskarta). Kartan för den som redan är på plats är omradeskarta.php (Hitta på området).
// Länkas från Boka, Camping, stugsidorna och Hitta på området; inte i menyn. /boka-karta och /omradeskarta?arrival=…
// skickas hit. Titel och beskrivning: pages.lediga-platser i innehållet om de finns, annars includes/karta-sprak.php.
declare(strict_types=1);
if (!defined('CMS_PAGE')) define('CMS_PAGE', 'lediga-platser');
require __DIR__ . '/includes/site.php';
$p = 'pages.lediga-platser';
$sprak = require __DIR__ . '/includes/karta-sprak.php';
$T = $sprak[cms_lang()] ?? $sprak['en'];
$V = $T['lediga'];
$t = fn(string $k): string => h($T[$k]);
require_once __DIR__ . '/includes/lediga.php';
require_once __DIR__ . '/includes/karta-data.php';
require_once __DIR__ . '/includes/platsstorlekar.php';
$K = dr_karta();   // kartbilden (ändras i CMS:et, modulen karta)
$js = $T['js'] + ['termer' => $T['termer'], 'sidor' => []];
foreach (DR_LEDIGA_POOLER as $sida => $pool) $js['sidor'][$sida] = dr_url($sida);
// Ekipagets längd (Andreas 2026-12-04: alla som bokar ska först se om ekipaget får plats): platser vars djup är mindre
// än längden visas inte. Längden är husvagnen/husbilen med drag; bilen står på tvären och tar 2 m till (Andreas
// 2026-12-04: 8 m husvagn + bil får plats först på en 10 m-plats), rutan "Bil på platsen" är ikryssad från början. Storlekarna från modulen platsstorlekar; saknas de syns inte fältet.
$S = dr_storlek_texter();
$storlekar = dr_platsstorlekar_js();
if ($storlekar) $js += ['storlekar' => $storlekar, 'st' => $S];
// Campingplatserna på kartan före sökningen (Andreas 2026-12-04: välj längd först, så syns platserna som räcker direkt,
// utan bokningen): [nr, x, y, zonens färg, tält, bara husbil] ur områdeskartans platser. Stugor och rum är inte med.
// Husbilsplatserna (Blå zon Husbil/tält, Lila zon Husbilsplats): inte för husvagn.
const DR_BARA_HUSBIL = ['HUSBIL', 'HUSBILLI'];
const DR_ZONFARG = ['ELGRÖN' => 'gron', 'ELLILA' => 'lila', 'HUSBILLI' => 'lila', 'ELBLÅ' => 'bla', 'HUSBIL' => 'bla', 'STORTÄLT' => 'orange', 'LITENT' => 'orange'];
$js['platser'] = [];
foreach ($K['platser'] as $nr => $pl)
  if (isset(DR_ZONFARG[$pl['pool'] ?? ''])) $js['platser'][] = [(string)$nr, $pl['x'], $pl['y'], DR_ZONFARG[$pl['pool']], in_array($pl['pool'], ['STORTÄLT', 'LITENT'], true) ? 1 : 0,
    in_array($pl['pool'], DR_BARA_HUSBIL, true) ? 1 : 0];
// Husvagn eller husbil (Andreas 2026-12-04): husvagnar ska inte få husbilsplatserna (kategorierna i DR_BARA_HUSBIL).
$ekipage = in_array($_GET['ekipage'] ?? '', ['husvagn', 'husbil'], true) ? $_GET['ekipage'] : '';
$js['baraHusbil'] = DR_BARA_HUSBIL;
$langd = filter_var($_GET['langd'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 4, 'max_range' => 16]]);
$title = is_string(dr_get("$p.title")) && dr_get("$p.title") !== '' ? (string)dr_get("$p.title") : $V['h1'];
$summary = is_string(dr_get("$p.summary")) && dr_get("$p.summary") !== '' ? (string)dr_get("$p.summary") : $V['summary'];
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", $title, $summary, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="sok lediga-sida" data-autosok="0" data-boka="<?= h(dr_url('boka')) ?>" data-texter="<?= h(json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <div class="wrap page-head karta-huvud">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> /
      <a href="<?= h(dr_url('boka')) ?>"><?= dr_t('pages.boka.title') ?></a> / <?= h($title) ?></p>
    <h1><?= h($title) ?></h1>
    <p class="karta-ingress"><?= h($V['ingress']) ?></p>
  </div>

  <div class="wrap">
    <form class="sok-form" novalidate>
      <label class="sok-ekipage"><?= h($S['ekipage']) ?><select name="ekipage">
        <option value=""><?= h($S['ekAlla']) ?></option>
        <option value="husvagn"<?= $ekipage === 'husvagn' ? ' selected' : '' ?>><?= h($S['husvagn']) ?></option>
        <option value="husbil"<?= $ekipage === 'husbil' ? ' selected' : '' ?>><?= h($S['husbil']) ?></option>
      </select></label>
      <?php if ($storlekar): ?>
      <label class="sok-langd" title="<?= h($S['langdHjalp']) ?>"><?= h($S['langd']) ?><select name="langd" aria-describedby="langd-hjalp">
        <option value=""><?= h($S['alla']) ?></option>
        <?php for ($i = 4; $i <= 13; $i++): ?><option value="<?= $i ?>"<?= $langd === $i ? ' selected' : '' ?>><?= h(str_replace('{n}', (string)$i, $S['m'])) ?></option><?php endfor; ?>
      </select></label>
      <?php endif; ?>
      <label><?= $t('ankomst') ?><input type="date" name="arrival" required></label>
      <label><?= $t('avresa') ?><input type="date" name="departure" required></label>
      <label><?= $t('vuxna') ?><select name="adults"><?php for ($i = 1; $i <= 8; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
      <label><?= $t('barn') ?><select name="childs"><?php for ($i = 0; $i <= 8; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></label>
      <button class="btn btn-boka" type="submit"><?= $t('visa') ?></button>
      <?php if ($storlekar): ?><label class="sok-bil"<?= $ekipage === 'husbil' ? ' hidden' : '' ?>><input type="checkbox" name="bil" value="1"<?= ($_GET['bil'] ?? '1') !== '0' ? ' checked' : '' ?>> <?= h($S['bil']) ?></label><?php endif; ?>
      <?php if ($storlekar): ?><p class="sok-langd-hjalp" id="langd-hjalp"><?= h($S['langdHjalp']) ?> <a href="<?= h(dr_url('platsstorlekar')) ?>"><?= dr_t('pages.platsstorlekar.title') ?> →</a></p><?php endif; ?>
    </form>
  </div>

  <div class="wrap sok-yta lediga-yta">
    <div class="sok-karta-ram">
      <div class="sok-zoom">
        <button type="button" data-zoom="1" aria-label="<?= $t('zoomIn') ?>">+</button>
        <button type="button" data-zoom="-1" aria-label="<?= $t('zoomUt') ?>">−</button>
      </div>
      <div class="sok-karta" tabindex="0" aria-label="<?= $t('kartaAria') ?>" data-tips="<?= h(json_encode(['tva' => $T['tipsTva'], 'ctrl' => $T['tipsCtrl'], 'cmd' => $T['tipsCmd']], JSON_UNESCAPED_UNICODE)) ?>">
        <div class="sok-bild">
          <img src="<?= h($K['bild']) ?>" width="<?= $K['w'] ?>" height="<?= $K['h'] ?>" alt="<?= $t('kartaAlt') ?>" fetchpriority="high">
          <div class="sok-prickar"></div>
        </div>
      </div>
      <?php require __DIR__ . '/includes/partials/karta-zoner.php'; ?>
      <div class="sok-kort" hidden></div>
    </div>
    <div class="karta-panel">
      <div class="sok-typer" role="group" aria-label="<?= $t('typerAria') ?>" hidden>
        <button type="button" data-typ="" aria-pressed="true"><?= $t('allt') ?></button>
        <button type="button" data-typ="camping" aria-pressed="false"><?= $t('camping') ?></button>
        <button type="button" data-typ="stuga" aria-pressed="false"><?= $t('stugor') ?></button>
        <button type="button" data-typ="rum" aria-pressed="false"><?= $t('rum') ?></button>
      </div>
      <div class="sok-lista" aria-live="polite">
        <p class="sok-msg"><?= $t('start') ?></p>
      </div>
      <a class="karta-vidare" href="<?= h(dr_url('omradeskarta')) ?>"><span aria-hidden="true">📍</span><span><small><?= h($V['hittaRubrik']) ?></small><b><?= h($V['hittaLank']) ?> →</b></span></a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/datumval.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/boka-karta.js')) ?>" defer></script>
</body>
</html>
