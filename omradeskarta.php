<?php
// Hitta på området (/omradeskarta, samma adress som på gamla sajten). Omgjord 2026-12-02 (Mattias): två sidor med samma
// karta, var och en med sina egna funktioner.
//   - Här: för gästen som är på plats. Ett sökfält (platsnummer → platsen markeras, ord → listan filtreras), filtren
//     Allt / Aktiviteter & bad / Service, listan, "Var är jag?" och zonerna på kartan. Inga datum eller priser.
//   - lediga-platser.php: för gästen som planerar (datum, lediga platser med pris, Boka).
// Upplägg: kartan till vänster, panelen till höger (sökfält, filter, lista, länk till lediga). På mobil: sökfält och
// filter, kartan, listan. Inga animationer (data-enkel); de finns bara på /karta-labb.
// Skript: boka-karta.js (zoom), hitta-plats.js (sökfältet, ?plats=612 och /plats/612), karta-lager.js (filter, rutan
// vid klick, Var är jag?, dra kartan). Punkterna i includes/karta-lager.php; de märkta 'kolla' visas inte här.
// Texterna i includes/karta-sprak.php ('hitta', 'plats', 'zoner'). Zontexten från CMS:et (pages.omradeskarta.sections)
// står under knappen Zoner på kartan. Gamla länkar med datum (?arrival=…) skickas till lediga-platser.
// Egen sidfil: tools/hamta-sidor.py skriver inte över den (EGNA_SIDOR).
declare(strict_types=1);
$sidor = require __DIR__ . '/includes/sidor.php';
if (!defined('CMS_PAGE')) define('CMS_PAGE', $sidor['omradeskarta']['path'] ?? 'omradeskarta');
require __DIR__ . '/includes/site.php';
if (isset($_GET['arrival'])) {
  $q = $_GET; unset($q['lager'], $q['plats']);
  header('Location: ' . dr_url('lediga-platser') . '?' . http_build_query($q), true, 302);
  exit;
}
$p = 'pages.omradeskarta';
$c = (array)dr_get($p);
$parent = $sidor['omradeskarta']['parent'] ?? 'camping';
$sprak = require __DIR__ . '/includes/karta-sprak.php';
$T = $sprak[cms_lang()] ?? $sprak['en'];
$H = $T['hitta'];
$t = fn(string $k): string => h($T[$k]);
require_once __DIR__ . '/includes/sok.php';
// Kartan, punkterna och platsnumren: dr_karta() (includes/karta-data.php), ändras i CMS:et (modulen karta).
require_once __DIR__ . '/includes/karta-data.php';
$K = dr_karta();
$lang = cms_lang();
$lt = $K['texter'];
$punkter = array_map(fn($pt) => array_diff_key($pt, ['anim' => 1, 'vatten' => 1]), $K['punkter']);
// Filtren: Allt + lagren utom Lediga platser (som är en egen sida).
$filter = ['alla' => $H['alla']];
foreach ($K['flikar'] as $k => $namn) if ($k !== 'lediga') $filter[$k] = $namn[$lang] ?? $namn['en'];
$lager = isset($filter[$_GET['lager'] ?? '']) ? $_GET['lager'] : 'alla';
$kartaJs = ['punkter' => $punkter, 'texter' => $lt, 'horn' => DR_SOK_KARTA];
// Hitta din plats: platsernas läge (från början bokningens lediga platser, maj 2027; ändras i CMS:et).
require_once __DIR__ . '/includes/lediga.php';
$zonPool = ['ELGRÖN' => 'gron', 'ELBLÅ' => 'bla', 'HUSBIL' => 'bla', 'ELLILA' => 'lila', 'HUSBILLI' => 'lila', 'LITENT' => 'orange'];
$pooler = [];
foreach ($zonPool as $id => $z) $pooler[$id] = ['typ' => 'plats', 'zon' => $z, 'namn' => $T['zoner'][$z]];
$pooler['LITENT']['typ'] = 'talt';
$pooler['STORTÄLT'] = ['typ' => 'talt', 'zon' => 'lila', 'namn' => $T['plats']['talt']];
foreach (DR_LEDIGA_POOLER as $sida => $pool) $pooler[$pool] = ['typ' => $pool === 'VHEM' ? 'rum' : 'stuga', 'zon' => 'falu', 'namn' => dr_t("pages.$sida.title"), 'href' => dr_url($sida)];
$platsJs = ['platser' => $K['platser'], 'pooler' => $pooler,
  'texter' => $T['plats'] + ['telefon' => (string)dr_get('contact.phone'), 'ingen' => $H['ingen']]];
// Platsens storlek i svaret (modulen platsstorlekar, 2026-12-04).
require_once __DIR__ . '/includes/platsstorlekar.php';
if ($sz = dr_platsstorlekar_js()) $platsJs += ['storlekar' => $sz, 'st' => dr_storlek_texter()];
?><!doctype html>
<html lang="<?= h($lang) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="sok karta-sida hitta-sida" data-enkel="1" data-lager="<?= h($lager) ?>" data-karta="<?= h(json_encode($kartaJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <div class="wrap page-head karta-huvud">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> /
      <?php if ($parent !== '' && dr_get("pages.$parent.title") !== null): ?><a href="<?= h(dr_url($parent)) ?>"><?= dr_crumb_name($parent) ?></a> / <?php endif; ?><?= h($H['h1']) ?></p>
    <h1><?= h($H['h1']) ?></h1>
    <p class="karta-ingress"><?= h($H['ingress']) ?></p>
  </div>

  <div class="wrap hitta-yta">
    <div class="hitta-panel"><div class="hitta-panel-inre">
    <div class="hitta-topp">
      <form class="hitta-plats hitta-sok" role="search" data-plats="<?= h(json_encode($platsJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" novalidate>
        <label><span class="visually-hidden"><?= h($H['falt']) ?></span>
          <input type="search" name="plats" autocomplete="off" placeholder="<?= h($H['falt']) ?>" aria-describedby="hitta-exempel" enterkeyhint="search"></label>
        <button class="btn btn-boka" type="submit"><?= h($H['sok']) ?></button>
        <p class="hitta-exempel" id="hitta-exempel"><?= h($H['exempel']) ?></p>
        <p class="hitta-svar" role="status" aria-live="polite"></p>
      </form>
      <div class="karta-flikar hitta-filter" role="tablist" aria-label="<?= h($H['filterAria']) ?>">
        <?php foreach ($filter as $k => $namn): ?>
        <button type="button" role="tab" data-lager="<?= h($k) ?>" aria-selected="<?= $k === $lager ? 'true' : 'false' ?>"><?= h($namn) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <ul class="karta-lista hitta-lista" aria-label="<?= h($lt['listaAria']) ?>">
      <?php foreach ($punkter as $pt): ?>
      <li data-lager="<?= h(implode(' ', $pt['lager'])) ?>" data-sok="<?= h(mb_strtolower($pt['namn'] . ' ' . $pt['text'])) ?>"><button type="button" class="karta-rad" data-punkt="<?= h($pt['id']) ?>"><span class="karta-ikon" aria-hidden="true"><?= $pt['ikon'] ?></span><span><b><?= h($pt['namn']) ?></b><small><?= h($pt['text']) ?></small></span></button></li>
      <?php endforeach; ?>
    </ul>

    <a class="karta-vidare" href="<?= h(dr_url('lediga-platser')) ?>"><span aria-hidden="true">📅</span><span><small><?= h($H['ledigaRubrik']) ?></small><b><?= h($H['ledigaLank']) ?> <span class="pil" aria-hidden="true">→</span></b></span></a>
    </div></div>

    <div class="sok-karta-ram hitta-karta">
      <button type="button" class="karta-gps" aria-pressed="false"><span aria-hidden="true">📍</span> <?= h($lt['varArJag']) ?></button>
      <div class="sok-zoom">
        <button type="button" data-zoom="1" aria-label="<?= $t('zoomIn') ?>">+</button>
        <button type="button" data-zoom="-1" aria-label="<?= $t('zoomUt') ?>">−</button>
      </div>
      <div class="sok-karta" tabindex="0" aria-label="<?= $t('kartaAria') ?>" data-tips="<?= h(json_encode(['tva' => $T['tipsTva'], 'ctrl' => $T['tipsCtrl'], 'cmd' => $T['tipsCmd']], JSON_UNESCAPED_UNICODE)) ?>">
        <div class="sok-bild">
          <img src="<?= h($K['bild']) ?>" width="<?= $K['w'] ?>" height="<?= $K['h'] ?>" alt="<?= $t('kartaAlt') ?>" fetchpriority="high">
          <div class="plats-markor" hidden><span class="plats-markor-text"></span></div>
          <div class="karta-punkter">
            <?php foreach ($punkter as $pt): ?>
            <button type="button" class="karta-punkt" data-punkt="<?= h($pt['id']) ?>" data-lager="<?= h(implode(' ', $pt['lager'])) ?>" style="left:<?= $pt['x'] ?>%;top:<?= $pt['y'] ?>%" aria-label="<?= h($pt['namn']) ?>"><span aria-hidden="true"><?= $pt['ikon'] ?></span></button>
            <?php endforeach; ?>
            <span class="karta-har" hidden><span class="karta-har-text"><?= h($lt['duArHar']) ?></span></span>
          </div>
        </div>
      </div>
      <?php require __DIR__ . '/includes/partials/karta-zoner.php'; ?>
      <div class="karta-kort" hidden></div>
      <p class="karta-gps-msg" role="status" hidden></p>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/boka-karta.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/hitta-plats.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/karta-lager.js')) ?>" defer></script>
</body>
</html>
