<?php
// Camping (2026-12-05, Claude Design Camping + CampingMobil): topp, fakta, "På sidan", zoner och priser, platsstorlekar
// (sök på platsnummer och ekipagets längd, hela tabellen hopfälld, assets/js/camping.js), för- och eftersäsong och "Mer om
// camping" som fälls ut. Samlar sidorna Platsstorlekar och För- och eftersäsong (Färre sidor steg 3; DR_SAMLAD i includes/site/adresser.php,
// kopior i tools/sparade-sidor/). Texterna: pages.camping (tools/arkiv/camping-in.php), måtten: modulen platsstorlekar.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require_once __DIR__ . '/includes/platsstorlekar.php';
$p = 'pages.camping';
$edit = isset($_GET['edit']);
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$tel = dr_tel((string)dr_get('contact.phone'));
$zoner = (array)dr_get("$p.zones.list");
$rod = array_filter($zoner, fn($z) => empty($z['bookable']));
$S = dr_storlek_texter();
$storlekar = dr_platsstorlekar_js();
$psVersion = (string)(dr_get('platsstorlekar.version') ?? '');
// Platsnummer som går att förboka online för säsong: "401–430" + "utom 409, 419, 429" → [från, till, [undantag]].
$intervall = [];
foreach ((array)dr_get("$p.season.ranges") as $r) {
  if (!preg_match('/(\d+)\D+(\d+)/u', (string)($r['range'] ?? ''), $m)) continue;
  preg_match_all('/\d+/', (string)($r['except'] ?? ''), $u);
  $intervall[] = [(int)$m[1], (int)$m[2], array_map('intval', $u[0])];
}
$jsData = ['lang' => cms_lang(), 'p' => $storlekar, 'online' => $intervall, 't' => $S, 'lediga' => dr_url('lediga-platser')];
$pil = '<span aria-hidden="true" class="camp-pil">→</span>';
$ankare = fn(string $id, string $path) => '<p class="eyebrow camp-ankare"><a href="#' . $id . '" aria-label="' . h(dr_t($path)) . '">#</a>' . dr_text($path) . '</p>';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="camp">
  <section class="wrap camp-topp">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?php if ($finns('boende')): ?><a href="<?= h(dr_url('boende')) ?>"><?= dr_crumb_name('boende') ?></a> / <?php endif; ?><?= dr_crumb_name('camping') ?></p>
    <div class="camp-topp-rad">
      <div>
        <?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.heading", 'h1') ?>
        <?= dr_text("$p.intro", 'p', ' class="lead"') ?>
        <p class="knapprad">
          <a class="btn btn-boka" href="<?= h(dr_boka_url(['poolType' => 0])) ?>" data-stat="Boka"<?= dr_attr("$p.help.label") ?>><?= dr_t("$p.help.label") ?></a>
          <?php if ($finns('lediga-platser')): ?><a class="btn btn-ljus" href="<?= h(dr_url('lediga-platser')) ?>"<?= dr_attr("$p.lediga") ?>><?= dr_t("$p.lediga") ?></a><?php endif; ?>
        </p>
      </div>
      <?= dr_img("$p.image", ' class="camp-bild" fetchpriority="high"', false, '(max-width: 900px) 100vw, 45vw') ?>
    </div>
  </section>

  <section class="camp-fakta">
    <div class="wrap">
      <?php foreach ((array)dr_get("$p.facts") as $i => $f): ?>
      <div><?= dr_text("$p.facts.$i.value", 'b') ?><?= dr_text("$p.facts.$i.label", 'span') ?></div>
      <?php endforeach; ?>
    </div>
  </section>

  <nav class="camp-toc" aria-label="<?= h(dr_t("$p.toc.label")) ?>">
    <div class="wrap">
      <?= dr_text("$p.toc.label", 'span', ' class="eyebrow"') ?>
      <a href="#zoner"<?= dr_attr("$p.toc.zones") ?>><?= dr_t("$p.toc.zones") ?></a>
      <?php if ($storlekar): ?><a href="#platsstorlekar"<?= dr_attr("$p.toc.sizes") ?>><?= dr_t("$p.toc.sizes") ?></a><?php endif; ?>
      <a href="#for-eftersasong"<?= dr_attr("$p.toc.season") ?>><?= dr_t("$p.toc.season") ?></a>
      <?php if (dr_get("$p.more.sections")): ?><a href="#mer"<?= dr_attr("$p.toc.more") ?>><?= dr_t("$p.toc.more") ?></a><?php endif; ?>
    </div>
  </nav>

  <section class="wrap camp-zoner" id="zoner" aria-labelledby="zoner-rubrik">
    <div class="camp-zoner-vanster">
      <?= $ankare('zoner', "$p.zonesPart.eyebrow") ?>
      <?= dr_text("$p.zonesPart.title", 'h2', ' id="zoner-rubrik"') ?>
      <p><?= dr_text("$p.zonesPart.text") ?> <?php if ($finns('priser-camping')): ?><a href="<?= h(dr_url('priser-camping')) ?>"<?= dr_attr("$p.zonesPart.priceLink") ?>><?= dr_t("$p.zonesPart.priceLink") ?></a><?php endif; ?></p>
      <?php if ($finns('omradeskarta')): ?>
      <a class="camp-kort camp-kort-bild" href="<?= h(dr_url('omradeskarta')) ?>">
        <?= dr_img("$p.zonesPart.mapImage", '', true, '(max-width: 900px) 100vw, 40vw') ?>
        <span class="camp-kort-text"><span><?= dr_text("$p.zonesPart.mapTitle", 'b') ?><?= dr_text("$p.zonesPart.mapText", 'span') ?></span><?= $pil ?></span>
      </a>
      <?php endif; ?>
      <?php if ($finns('lediga-platser')): ?>
      <a class="camp-kort" href="<?= h(dr_url('lediga-platser')) ?>"><span class="camp-kort-text"><span><?= dr_text("$p.zonesPart.ledigaTitle", 'b') ?><?= dr_text("$p.zonesPart.ledigaText", 'span') ?></span><?= $pil ?></span></a>
      <?php endif; ?>
    </div>
    <div class="camp-zoner-lista">
      <?php foreach ($rod as $i => $z): $z_ = "$p.zones.list.$i"; ?>
      <div class="camp-rod"><span class="camp-prick z-rod" aria-hidden="true"></span>
        <span><?= dr_text("$z_.name", 'b') ?> <?= dr_text("$p.zonesPart.redTag", 'span', ' class="camp-tagg"') ?><?= dr_text("$z_.text", 'span', ' class="camp-zontext"') ?></span></div>
      <?php endforeach; ?>
      <ul>
        <?php foreach ($zoner as $i => $z): if (empty($z['bookable'])) continue; $z_ = "$p.zones.list.$i";
          $farg = in_array($z['color'] ?? '', ['lila', 'bla', 'gron', 'orange'], true) ? $z['color'] : 'bla'; ?>
        <li><span class="camp-prick z-<?= h($farg) ?>" aria-hidden="true"></span>
          <span><?= dr_text("$z_.name", 'b') ?><?= dr_text("$z_.text", 'span', ' class="camp-zontext"') ?></span>
          <span class="camp-pris"><?= dr_zon_pris($z, $z_) ?></span></li>
        <?php endforeach; ?>
        <?php if (dr_get("$p.tent.name")): ?>
        <li><span class="camp-prick camp-talt" aria-hidden="true"></span>
          <span><?= dr_text("$p.tent.name", 'b') ?><?= dr_text("$p.tent.short", 'span', ' class="camp-zontext"') ?></span>
          <span class="camp-pris"><?= dr_zon_pris((array)dr_get("$p.tent"), "$p.tent") ?></span></li>
        <?php endif; ?>
      </ul>
      <div class="camp-hjalp">
        <span><?= dr_text("$p.zonesPart.helpTitle", 'b') ?><?= dr_text("$p.zonesPart.helpText", 'span') ?></span>
        <span class="knapprad"><a class="btn btn-boka" href="<?= h($tel) ?>"><?= dr_t('contact.phone') ?></a><a class="btn btn-ljus" href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></span>
      </div>
    </div>
  </section>

  <?php if ($storlekar): ?>
  <?php // Rubriker, text, måttbild och länktext ändras på sidan (Mattias 2026-12-06). Platserna (listan) och versionen kommer från
  // modulen Platsstorlekar (Mer → Platsstorlekar) och är märkta med data-cms-module. Länken går alltid till assets/pdf/Platsstorlekar.pdf. ?>
  <section class="camp-storlek" id="platsstorlekar" aria-labelledby="storlek-rubrik">
    <div class="wrap">
      <div class="camp-storlek-text">
        <?= $ankare('platsstorlekar', "$p.sizes.eyebrow") ?>
        <?= dr_text("$p.sizes.title", 'h2', ' id="storlek-rubrik"') ?>
        <?= dr_text("$p.sizes.text", 'p') ?>
        <div class="camp-mattbild" aria-hidden="true">
          <div><?= dr_text("$p.sizes.vagn", 'span') ?><?= dr_text("$p.sizes.bil", 'span') ?></div>
          <p><span>0</span><?= dr_text("$p.sizes.djup", 'span') ?><span>10 m</span></p>
        </div>
        <?= dr_text("$p.sizes.note", 'p', ' class="camp-not"') ?>
        <p class="camp-pdf"><a href="<?= h(dr_asset('/assets/pdf/Platsstorlekar.pdf')) ?>"<?= dr_attr("$p.sizes.pdf") ?>><?= dr_t("$p.sizes.pdf") ?></a><?php if ($psVersion !== ''): ?><span data-cms-module="platsstorlekar"><?= h(str_replace('{v}', $psVersion, $S['version'])) ?></span><?php endif; ?></p>
      </div>
      <div class="camp-sok" data-storlekar="<?= h(json_encode($jsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
        <?= dr_text("$p.sizes.searchTitle", 'h3') ?>
        <div class="camp-sok-falt">
          <label><?= h($S['platsNr']) ?><input type="text" name="plats" inputmode="text" autocomplete="off" placeholder="612"></label>
          <label><?= h($S['ekLangd']) ?><input type="text" name="langd" inputmode="decimal" autocomplete="off" placeholder="8"></label>
        </div>
        <div class="camp-svar" aria-live="polite"><p class="camp-tom"><?= h($S['skrivNr']) ?></p></div>
        <button type="button" class="camp-visa-alla" aria-expanded="false" aria-controls="camp-alla"><?= h(str_replace('{n}', (string)count($storlekar), $S['visaAlla'])) ?></button>
        <div class="camp-alla" id="camp-alla" data-cms-module="platsstorlekar" hidden>
          <div class="camp-serier" role="group" aria-label="<?= h($S['serieAria']) ?>"></div>
          <p class="camp-lista-not"></p>
          <div class="camp-lista"></div>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="camp-sasong" id="for-eftersasong" aria-labelledby="sasong-rubrik">
    <div class="wrap">
      <div>
        <?= $ankare('for-eftersasong', "$p.season.eyebrow") ?>
        <?= dr_text("$p.season.title", 'h2', ' id="sasong-rubrik"') ?>
        <?= dr_text("$p.season.text", 'p', ' class="camp-sasong-text"') ?>
        <div class="camp-sasong-kort">
          <?php foreach ((array)dr_get("$p.season.cards") as $i => $_): $c_ = "$p.season.cards.$i"; ?>
          <div><?= dr_text("$c_.label", 'span', ' class="eyebrow"') ?><?= dr_text("$c_.dates", 'b') ?><?= dr_text("$c_.price", 'span', ' class="camp-sasong-pris"') ?></div>
          <?php endforeach; ?>
        </div>
        <?= dr_text("$p.season.note", 'p', ' class="camp-not"') ?>
        <p class="camp-varning"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg>
          <span><?= dr_text("$p.season.warnTitle", 'b') ?> <?= dr_text("$p.season.warnText") ?></span></p>
      </div>
      <div>
        <?= dr_img("$p.season.image", ' class="camp-sasong-bild"', true, '(max-width: 900px) 100vw, 45vw') ?>
        <?= dr_text("$p.season.bookTitle", 'h3') ?>
        <?= dr_text("$p.season.bookText", 'p') ?>
        <ul class="camp-nummer">
          <?php foreach ((array)dr_get("$p.season.ranges") as $i => $r): $r_ = "$p.season.ranges.$i"; ?>
          <li><?= dr_text("$r_.range", 'b') ?><?php if (($r['except'] ?? '') !== '' || $edit): ?><?= dr_text("$r_.except", 'span') ?><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?= dr_text("$p.season.other", 'p') ?>
        <p class="knapprad">
          <a class="btn btn-boka" href="<?= h(dr_boka_url(['poolType' => 0])) ?>" data-stat="Boka"<?= dr_attr("$p.season.cta") ?>><?= dr_t("$p.season.cta") ?></a>
          <a class="btn btn-ljus" href="<?= h($tel) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
        </p>
      </div>
    </div>
  </section>

  <?php $fragorPath = "$p.faq"; require __DIR__ . '/includes/partials/fragor.php'; ?>

  <?php $mer = (array)dr_get("$p.more"); if (!empty($mer['sections'])): ?>
  <section class="camp-mer" id="mer">
    <details<?= $edit ? ' open' : '' ?>>
      <summary><?= dr_text("$p.toc.more", 'span', ' class="camp-mer-rubrik"') ?><span class="camp-mer-oppna" data-oppna="<?= h(dr_t("$p.moreToggle.open")) ?>" data-stang="<?= h(dr_t("$p.moreToggle.close")) ?>"><?= dr_t("$p.moreToggle.open") ?></span></summary>
      <div class="camp-mer-innehall prose">
        <?= dr_text("$p.lead", 'p') ?>
        <?= dr_text("$p.text", 'p') ?>
        <?php foreach ($mer['sections'] as $i => $s): $s_ = "$p.more.sections.$i"; ?>
        <?php if (($s['title'] ?? '') !== ''): ?><?= dr_text("$s_.title", 'h3') ?><?php endif; ?>
        <div<?= dr_attr("$s_.body", true) ?> data-cms-links><?= dr_fill(dr_body_html((string)($s['body'] ?? ''))) ?></div>
        <?php endforeach; ?>
        <?php if (!empty($mer['links'])): ?>
        <ul class="sida-lankar">
          <?php foreach ($mer['links'] as $i => $l): [$href, $ext] = dr_link_href((string)($l['href'] ?? '')); ?>
          <li><a href="<?= h($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?><?= dr_attr("$p.more.links.$i.label") ?>><?= dr_t("$p.more.links.$i.label") ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </details>
  </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/camping.js')) ?>" defer></script>
</body>
</html>
