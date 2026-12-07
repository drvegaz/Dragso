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
// Receptionens nummer i väntan och vid fel (boka-karta.js: Försök igen eller ring).
$js['telefon'] = html_entity_decode(dr_t('contact.phone'), ENT_QUOTES); $js['tel'] = dr_tel((string)dr_get('contact.phone'));
// Längden (Andreas 2026-12-04: alla som bokar ska först se om ekipaget får plats): platser vars djup är mindre
// än längden visas inte. Längden är husvagnen/husbilen med drag; bilen står på tvären och tar 2 m till (Andreas
// 2026-12-04: 8 m husvagn + bil får plats först på en 10 m-plats), rutan "Bil på platsen" är ikryssad från början. Storlekarna från modulen platsstorlekar; saknas de syns inte fältet.
$S = dr_storlek_texter();
$storlekar = dr_platsstorlekar_js();
if ($storlekar) $js += ['storlekar' => $storlekar, 'st' => $S, 'storlekUrl' => dr_url('platsstorlekar'), 'storlekNamn' => html_entity_decode(strip_tags(dr_t('pages.platsstorlekar.title')), ENT_QUOTES)];
// Platserna och stugorna på kartan före sökningen (Andreas 2026-12-04: välj först, så syns platserna som räcker direkt,
// utan bokningen): [nr, x, y, färg, sort] ur områdeskartans platser. Sort: camping (husvagn och husbil), husbil (bara husbil:
// Blå zon Husbil/tält, Lila zon Husbilsplats), talt, stuga, rum. Platser utan kategori (går inte att boka på nätet) är inte med.
const DR_BARA_HUSBIL = ['HUSBIL', 'HUSBILLI'];
const DR_ZONFARG = ['ELGRÖN' => 'gron', 'ELLILA' => 'lila', 'HUSBILLI' => 'lila', 'ELBLÅ' => 'bla', 'HUSBIL' => 'bla', 'STORTÄLT' => 'orange', 'LITENT' => 'orange',
  'CS2' => 'falu', 'CS3' => 'falu', 'CS4' => 'falu', 'CS16' => 'falu', 'SS6' => 'falu', 'SS7' => 'falu', 'STUGSVIT' => 'falu', 'ÖRLOGSBY' => 'falu', 'VHEM' => 'hav'];
$sort = fn(string $pool): string => in_array($pool, DR_BARA_HUSBIL, true) ? 'husbil' : (in_array($pool, ['STORTÄLT', 'LITENT'], true) ? 'talt'
  : ($pool === 'VHEM' ? 'rum' : (DR_ZONFARG[$pool] === 'falu' ? 'stuga' : 'camping')));
$js['platser'] = [];
foreach ($K['platser'] as $nr => $pl)
  if (isset(DR_ZONFARG[$pl['pool'] ?? ''])) $js['platser'][] = [(string)$nr, $pl['x'], $pl['y'], DR_ZONFARG[$pl['pool']], $sort($pl['pool'])];
$js['baraHusbil'] = DR_BARA_HUSBIL;
// Hur vill du bo? (Mattias 2026-12-04): ?typ=husvagn|husbil|talt|stuga|rum (gamla ?ekipage= fungerar också).
$typer = ['' => $S['typAllt'], 'husvagn' => $S['husvagn'], 'husbil' => $S['husbil'], 'talt' => $S['talt'], 'stuga' => $S['stuga'], 'rum' => $S['rum']];
$typ = (string)($_GET['typ'] ?? $_GET['ekipage'] ?? '');
if (!isset($typer[$typ])) $typ = '';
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
    <form class="sok-form med-typ" novalidate data-dagpilar>
      <fieldset class="sok-typ">
        <legend><?= h($S['hurBo']) ?></legend>
        <?php // Valen som knappar. Längd och bil fälls ut till höger om husvagn/husbil (order sätts här och i boka-karta.js);
        // i mobilen ligger knapparna på en rad som sveps i sidled och längd och bil på en rad under. ?>
        <div class="sok-typ-val"><?php $i = 0; foreach ($typer as $v => $namn): ?><label style="order:<?= $i++ * 2 ?>"><input type="radio" name="typ" value="<?= h($v) ?>"<?= $typ === $v ? ' checked' : '' ?>><span><?= h($namn) ?></span></label><?php endforeach; ?></div>
        <?php if ($storlekar): $fordonOppen = in_array($typ, ['husvagn', 'husbil'], true); ?>
        <div class="sok-fordon<?= $fordonOppen ? ' oppen' : '' ?>" style="order:<?= array_search($typ, array_keys($typer), true) * 2 + 1 ?>"<?= $fordonOppen ? '' : ' inert' ?>>
          <div class="sok-fordon-inne">
            <label class="sok-langd"><span><?= h($S['langd']) ?></span><select name="langd">
              <option value=""><?= h($S['alla']) ?></option>
              <?php for ($i = 4; $i <= 13; $i++): ?><option value="<?= $i ?>"<?= $langd === $i ? ' selected' : '' ?>><?= h(str_replace('{n}', (string)$i, $S['m'])) ?></option><?php endfor; ?>
            </select></label>
            <label class="sok-bil"<?= $typ === 'husvagn' ? '' : ' hidden' ?>><input type="checkbox" role="switch" name="bil" value="1" aria-label="<?= h($S['bil']) ?>"<?= ($_GET['bil'] ?? '1') !== '0' ? ' checked' : '' ?>><span class="lang" aria-hidden="true"><?= h($S['bil']) ?></span><span class="kort" aria-hidden="true"><?= h($S['bilKort']) ?></span></label>
          </div>
        </div>
        <?php endif; ?>
      </fieldset>
      <label><?= $t('ankomst') ?><input type="date" name="arrival" required></label>
      <label><?= $t('avresa') ?><input type="date" name="departure" required></label>
      <label><?= $t('vuxna') ?><select name="adults"><?php for ($i = 1; $i <= 8; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
      <label><?= $t('barn') ?><select name="childs"><?php for ($i = 0; $i <= 8; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></label>
      <button class="btn btn-boka" type="submit"><?= $t('visa') ?></button>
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
      <div class="sok-lista" aria-live="polite">
        <p class="sok-msg"><?= $t('start') ?></p>
      </div>
      <?php // Fullt i kväll? (Claude Design 2026-12-05): husbilen på genomresa kan ta en obokningsbar plats. Bara med ?ikvall. ?>
      <?php if (isset($_GET['ikvall']) && in_array('obokningsbara-platser', dr_pages(), true)): ?>
      <a class="karta-vidare" href="<?= h(dr_url('obokningsbara-platser')) ?>"><span aria-hidden="true">🚐</span><span><small><?= h($V['fulltRubrik']) ?></small><b><?= h($V['fulltLank']) ?> →</b></span></a>
      <?php endif; ?>
      <a class="karta-vidare" href="<?= h(dr_url('omradeskarta')) ?>"><span aria-hidden="true">📍</span><span><small><?= h($V['hittaRubrik']) ?></small><b><?= h($V['hittaLank']) ?> →</b></span></a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/datumval.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/boka-karta.js')) ?>" defer></script>
</body>
</html>
