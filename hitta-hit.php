<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.hitta-hit';
// Vidare härifrån (Claude Design 2026-12-05: sidan var en återvändsgränd). Sidans titel från innehållet, raden under här.
$vidare = [
  'sv' => ['rubrik' => 'Vidare härifrån', 'over-dagen' => 'Kommer du för en dag? Allt du hinner med.', 'skargardstrafiken' => 'Båten från stan och tidtabellerna.',
    'utflyktsmal-i-narheten' => 'Mer att se i Karlskrona och skärgården.', 'omradeskarta' => 'Var platserna, stugorna och servicehusen ligger.',
    'tillganlighet' => 'Anpassade stugor, servicehus och bad.', 'pa-plats' => 'När du är framme: tider, wifi och båten.'],
  'en' => ['rubrik' => 'Where next', 'over-dagen' => 'Coming for the day? Everything you can do.', 'skargardstrafiken' => 'The boat from town and the timetables.',
    'utflyktsmal-i-narheten' => 'More to see in Karlskrona and the archipelago.', 'omradeskarta' => 'Where the pitches, cabins and service buildings are.',
    'tillganlighet' => 'Accessible cabins, service buildings and beach.', 'pa-plats' => 'Once you are here: hours, wifi and the boat.'],
  'de' => ['rubrik' => 'Weiter von hier', 'over-dagen' => 'Nur für einen Tag? Alles, was du schaffst.', 'skargardstrafiken' => 'Das Boot aus der Stadt und die Fahrpläne.',
    'utflyktsmal-i-narheten' => 'Mehr zu sehen in Karlskrona und den Schären.', 'omradeskarta' => 'Wo Plätze, Hütten und Servicehäuser liegen.',
    'tillganlighet' => 'Barrierefreie Hütten, Servicehäuser und Badestelle.', 'pa-plats' => 'Wenn du da bist: Zeiten, WLAN und das Boot.'],
];
$VH = $vidare[cms_lang()] ?? $vidare['en'];
$map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Dragsö Camping, ' . str_replace("\n", ', ', (string)dr_get('contact.address')));
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
  </div>

  <div class="wrap find" style="padding-bottom:56px">
    <div class="prose">
      <?= dr_text("$p.ways.title", 'h2') ?>
      <dl class="ways">
        <div><dt><?= dr_t('ui.addressLabel') ?></dt><dd><?= dr_text('contact.address', 'span', '', true) ?><br><a href="<?= h($map) ?>" target="_blank" rel="noopener"><?= dr_t('ui.openMap') ?> ↗</a></dd></div>
        <?php foreach ((array)dr_get("$p.ways.rows") as $i => $r): ?>
        <div><?= dr_text("$p.ways.rows.$i.0", 'dt') ?><?= dr_text("$p.ways.rows.$i.1", 'dd') ?></div>
        <?php endforeach; ?>
      </dl>
    </div>
    <?php $hoursVilka = 'receptionen'; require __DIR__ . '/includes/partials/hours.php'; /* in- och utcheckning står i Inför ankomst */ ?>
  </div>

  <div class="band band-alt">
    <div class="wrap split">
      <div class="prose">
        <?= dr_text("$p.arrival.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.arrival.title", 'h2') ?>
        <?= dr_hours_in_ut() /* tiderna från modulen Öppettider, inte från texten */ ?>
        <?= dr_list("$p.arrival.list") ?>
      </div>
      <?= dr_img("$p.arrival.image") ?>
    </div>
  </div>

  <div class="band">
    <div class="wrap">
      <div class="section-head">
        <?= dr_text("$p.around.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.around.title", 'h2') ?>
      </div>
      <?php /* Korten läggs till, tas bort, flyttas och får knappar i modulen utflykter (cms/site/modules/utflykter). */ ?>
      <div class="rent utflykter">
        <?php foreach ((array)dr_get("$p.around.list") as $i => $x): ?>
        <div class="rent-item"><?= dr_text("$p.around.list.$i.name", 'h3') ?><?= dr_text("$p.around.list.$i.text", 'p') ?>
          <?php if (!empty($x['links'])): ?><div class="utflykt-lankar">
            <?php foreach ($x['links'] as $j => $l): $href = (string)($l['href'] ?? ''); $ut = (bool)preg_match('#^https?://#', $href);
              if (preg_match('/^([\w-]+)\.php$/', $href, $m)) $href = dr_url($m[1]); ?>
            <a class="btn btn-ljus" href="<?= h($href) ?>"<?= $ut ? ' target="_blank" rel="noopener"' : '' ?>><span<?= dr_attr("$p.around.list.$i.links.$j.label") ?>><?= dr_t("$p.around.list.$i.links.$j.label") ?></span><?= $ut ? ' <span aria-hidden="true">↗</span>' : '' ?></a>
            <?php endforeach; ?>
          </div><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if (isset($_GET['edit'])): ?>
        <p class="upplev-cms" data-cms-module="utflykter" data-cms-module-text="Utflykter läggs till, tas bort och flyttas under Utflykter i CMS:et (menyn Mer). Där ändrar du också knapparna och deras adresser. Namn, text och knapptext ändrar du direkt här på sidan."><span class="btn btn-ljus">+ Lägg till, ta bort eller flytta utflykter</span></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <section class="band hitta-vidare" aria-labelledby="vidare-rubrik">
    <div class="wrap">
      <h2 id="vidare-rubrik"><?= h($VH['rubrik']) ?></h2>
      <nav class="genvagar" aria-labelledby="vidare-rubrik">
        <?php foreach (['over-dagen', 'skargardstrafiken', 'utflyktsmal-i-narheten', 'omradeskarta', 'tillganlighet', 'pa-plats'] as $vs): if (!in_array($vs, dr_pages(), true)) continue; ?>
        <a href="<?= h(dr_url($vs)) ?>"><b><?= dr_t("pages.$vs.title") ?></b><span><?= h($VH[$vs]) ?></span></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </section>
  <?php $fragorPath = "$p.faq"; require __DIR__ . '/includes/partials/fragor.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
