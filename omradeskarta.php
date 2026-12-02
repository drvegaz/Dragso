<?php
// Områdeskartan (2026-12-02): samma adress som på gamla sajten (/omradeskarta), nu med kartan direkt på sidan.
// Kartan går att zooma och dra i. Med datum och antal gäster visar den vilka platser och stugor som är lediga, med pris
// (bokningens egna anrop, includes/sok.php och /api/sok.php, skript assets/js/boka-karta.js). Boka går till sidan
// Boka, där gästen väljer datum igen – valet kan inte skickas med till bokningen än (väntar på paxess API).
// Texten överst, länkarna och Google-titeln ligger i pages.omradeskarta (samma fält som de andra flyttade sidorna).
// Egen sidfil: tools/hamta-sidor.py skriver inte över den (EGNA_SIDOR).
// Lager (PROTOTYP 2026-12-02): flikarna Aktiviteter, Bad, Service och Lediga platser. Punkterna och texterna ligger i
// includes/karta-lager.php, skriptet i assets/js/karta-lager.js (inzoomad ruta med animation, "Var är jag?").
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
// Lagren: punkter med text på sidans språk, för listan (här) och den inzoomade rutan (skriptet).
require_once __DIR__ . '/includes/sok.php';
$L = require __DIR__ . '/includes/karta-lager.php';
$lang = cms_lang();
$lt = $L['texter'][$lang] ?? $L['texter']['en'];
$punkter = [];
foreach ($L['punkter'] as $pt) {
  [$namn, $text] = $pt[$lang] ?? $pt['en'];
  $punkter[] = ['id' => $pt['id'], 'x' => $pt['x'], 'y' => $pt['y'], 'lager' => $pt['lager'], 'ikon' => $pt['ikon'], 'anim' => $pt['anim'], 'vatten' => $pt['vatten'] ?? null,
    'namn' => $namn, 'text' => $text, 'href' => $pt['sida'] ? dr_url($pt['sida']) : null];
}
$lager = !DR_KARTA_LAGER || isset($_GET['arrival']) ? 'lediga' : (in_array($_GET['lager'] ?? '', array_keys($L['flikar']), true) ? $_GET['lager'] : 'aktiviteter');
$kartaJs = ['punkter' => $punkter, 'texter' => $lt, 'horn' => DR_SOK_KARTA];
// Hitta din plats (Andreas 2026-12-02: nio av tio som ringer frågar var kartan och platsen finns). Platsernas läge på
// kartan i includes/platser.json (från bokningens lediga platser, maj 2027; tältplatserna heter T1–T29 som på kartan).
// /omradeskarta?plats=612 och /plats/612 (.htaccess) visar platsen direkt.
$zonPool = ['ELGRÖN' => 'gron', 'ELBLÅ' => 'bla', 'HUSBIL' => 'bla', 'ELLILA' => 'lila', 'HUSBILLI' => 'lila', 'LITENT' => 'orange'];
$pooler = [];
foreach ($zonPool as $id => $z) $pooler[$id] = ['typ' => 'plats', 'zon' => $z, 'namn' => $T['zoner'][$z]];
$pooler['LITENT']['typ'] = 'talt';
$pooler['STORTÄLT'] = ['typ' => 'talt', 'zon' => 'lila', 'namn' => $T['plats']['talt']];
foreach (DR_LEDIGA_POOLER as $sida => $pool) $pooler[$pool] = ['typ' => $pool === 'VHEM' ? 'rum' : 'stuga', 'zon' => 'falu', 'namn' => dr_t("pages.$sida.title"), 'href' => dr_url($sida)];
$telefon = (string)dr_get('contact.phone');
$platsJs = ['platser' => json_decode((string)file_get_contents(__DIR__ . '/includes/platser.json'), true), 'pooler' => $pooler,
  'texter' => $T['plats'] + ['telefon' => $telefon]];
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="sok karta-sida" data-lager="<?= h($lager) ?>" <?php if (DR_KARTA_LAGER): ?>data-karta="<?= h(json_encode($kartaJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"<?php endif; ?> data-autosok="0" data-boka="<?= h(dr_url('boka')) ?>" data-texter="<?= h(json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <div class="wrap page-head" style="padding-bottom:12px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> /
      <?php if ($parent !== '' && dr_get("pages.$parent.title") !== null): ?><a href="<?= h(dr_url($parent)) ?>"><?= dr_t("pages.$parent.title") ?></a> / <?php endif; ?><?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?php foreach ((array)($c['sections'] ?? []) as $i => $s): ?>
    <div class="prose karta-text"<?= dr_attr("$p.sections.$i.body", true) ?>><?= dr_body_html((string)($s['body'] ?? '')) ?></div>
    <?php endforeach; ?>
  </div>

  <div class="wrap">
    <form class="hitta-plats" data-plats="<?= h(json_encode($platsJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" novalidate>
      <div class="hitta-text">
        <h2><span aria-hidden="true">📍</span> <?= h($T['plats']['rubrik']) ?></h2>
        <p><?= h($T['plats']['hjalp']) ?></p>
      </div>
      <label class="hitta-falt"><span class="visually-hidden"><?= h($T['plats']['falt']) ?></span>
        <input type="text" name="plats" inputmode="text" autocomplete="off" autocapitalize="characters" placeholder="<?= h($T['plats']['falt']) ?>" maxlength="6"></label>
      <button class="btn btn-boka" type="submit"><?= h($T['plats']['knapp']) ?></button>
      <p class="hitta-svar" role="status" aria-live="polite"></p>
    </form>
  </div>

 <?php if (DR_KARTA_LAGER): ?>
  <div class="wrap">
    <div class="karta-flikar" role="tablist" aria-label="<?= h($lt['flikarAria']) ?>">
      <?php foreach ($L['flikar'] as $k => $namn): ?>
      <button type="button" role="tab" data-lager="<?= h($k) ?>" aria-selected="<?= $k === $lager ? 'true' : 'false' ?>"><?= h($namn[$lang] ?? $namn['en']) ?></button>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="wrap karta-lediga-del">
    <ul class="karta-zoner" aria-label="<?= $t('zonerAria') ?>">
      <?php foreach ($T['zoner'] as $z => $namn): ?><li><span class="sok-dot z-<?= $z ?>" aria-hidden="true"></span><?= h($namn) ?></li><?php endforeach; ?>
    </ul>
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
      <?php if (DR_KARTA_LAGER): ?><button type="button" class="karta-gps" aria-pressed="false"><span aria-hidden="true">📍</span> <?= h($lt['varArJag']) ?></button><?php endif; ?>
      <div class="sok-zoom">
        <button type="button" data-zoom="1" aria-label="<?= $t('zoomIn') ?>">+</button>
        <button type="button" data-zoom="-1" aria-label="<?= $t('zoomUt') ?>">−</button>
      </div>
      <div class="sok-karta" tabindex="0" aria-label="<?= $t('kartaAria') ?>">
        <div class="sok-bild">
          <img src="/assets/img/omradeskarta.jpg" width="2400" height="1694" alt="<?= $t('kartaAlt') ?>" fetchpriority="high">
          <div class="sok-prickar"></div>
          <div class="plats-markor" hidden><span class="plats-markor-text"></span></div>
          <?php if (DR_KARTA_LAGER): ?>
          <div class="karta-punkter">
            <?php foreach ($punkter as $i => $pt): ?>
            <button type="button" class="karta-punkt" data-punkt="<?= h($pt['id']) ?>" data-lager="<?= h(implode(' ', $pt['lager'])) ?>" style="left:<?= $pt['x'] ?>%;top:<?= $pt['y'] ?>%;--d:-<?= ($i * 7 % 20) / 10 ?>s" aria-label="<?= h($pt['namn']) ?>"><span aria-hidden="true"><?= $pt['ikon'] ?></span></button>
            <?php endforeach; ?>
            <span class="karta-har" hidden><span class="karta-har-text"><?= h($lt['duArHar']) ?></span></span>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="sok-kort" hidden></div>
      <div class="karta-kort" hidden></div>
      <p class="karta-gps-msg" role="status" hidden></p>
    </div>
    <div class="karta-panel">
      <div class="sok-lista" aria-live="polite">
        <p class="sok-msg"><?= $t('start') ?></p>
      </div>
      <?php if (DR_KARTA_LAGER) foreach (array_keys($L['flikar']) as $k): if ($k === 'lediga') continue; ?>
      <ul class="karta-lista" data-lager="<?= h($k) ?>" aria-label="<?= h($lt['listaAria']) ?>">
        <?php foreach ($punkter as $pt): if (!in_array($k, $pt['lager'], true)) continue; ?>
        <li><button type="button" class="karta-rad" data-punkt="<?= h($pt['id']) ?>"><span class="karta-ikon" aria-hidden="true"><?= $pt['ikon'] ?></span><span><b><?= h($pt['namn']) ?></b><small><?= h($pt['text']) ?></small></span></button></li>
        <?php endforeach; ?>
      </ul>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if (DR_KARTA_LAGER) require __DIR__ . '/includes/partials/karta-anim.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/boka-karta.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/hitta-plats.js')) ?>" defer></script>
<?php if (DR_KARTA_LAGER): ?><script src="<?= h(dr_asset('/assets/js/karta-lager.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
