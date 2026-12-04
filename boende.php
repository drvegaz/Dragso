<?php
// Bo hos oss (/boende), omgjord i ombyggnaden (PLAN-ombyggnad.md fas 2; förslaget BoHosOss/BoHosOssMobil):
// toppbild med sökruta (datum och gäster → Lediga platser), tre vägar, stugor med filter, camping med zonerna,
// ställplats för husbil, bra att veta. Innehållet i pages.boende (nya delar: tools/ombyggnad-sidor-in.php).
// Stugkorten är pages.boende.groups (som förut). Filtret (personer, dusch och WC, husdjur) läser stugsidornas
// faktarutor (pages.<stuga>.facts.rows: Bäddar, Dusch & WC, Husdjur), så att uppgifterna bara står på ett ställe.
// Zonerna läses från Camping (pages.camping.zones), husbilstexten från Ställplatser. Skript: assets/js/boende.js.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.boende';
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$sprak = require __DIR__ . '/includes/karta-sprak.php';
$K = $sprak[cms_lang()] ?? $sprak['en'];

// Fakta om en stuga ur dess faktaruta. Raderna känns igen på de svenska rubrikerna (samma ordning på alla språk).
$fakta = function (string $page): array {
  $ut = ['max' => 0, 'wc' => false, 'djur' => false, 'baddar' => null, 'storlek' => null, 'djurRad' => null];
  foreach ((array)(dr_site_sv()['pages'][$page]['facts']['rows'] ?? []) as $i => [$rubrik, $varde]) {
    $r = mb_strtolower((string)$rubrik); $path = "pages.$page.facts.rows.$i";
    if ($r === 'bäddar') { preg_match_all('/\d+/', (string)$varde, $m); $ut['max'] = array_sum(array_map('intval', $m[0])); $ut['baddar'] = $path; }
    elseif ($r === 'dusch & wc') $ut['wc'] = mb_strtolower(trim((string)$varde)) === 'ja';
    elseif ($r === 'husdjur') { $ut['djur'] = !preg_match('/^(nej|fråga|inga)/iu', trim((string)$varde)); $ut['djurRad'] = $path; }
    elseif ($r === 'storlek') $ut['storlek'] = $path;
  }
  return $ut;
};

// Stugkorten (alla grupper i en lista) och det som räknas fram ur dem.
$kort = [];
foreach ((array)dr_get("$p.groups") as $g => $group) foreach ((array)($group['items'] ?? []) as $i => $s) {
  if (($s['page'] ?? '') !== '' && !$finns((string)$s['page'])) continue;   // t.ex. Husbåten, såld 2026-12-02
  $kort[] = ['s' => $s, 'path' => "$p.groups.$g.items.$i", 'f' => $fakta((string)($s['page'] ?? ''))];
}
$priser = array_filter(array_map(fn($k) => (int)($k['s']['price'] ?? 0), $kort));
$fyll = fn(string $t) => strtr($t, ['{antal}' => (string)count($kort), '{pris}' => $priser ? number_format(min($priser), 0, ',', "\u{00A0}") : '']);
$zoner = (array)dr_get('pages.camping.zones.list');
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="bo">
  <section class="hero bo-topp">
    <?= dr_img("$p.image", ' class="hero-img" fetchpriority="high"', false) ?>
    <div class="wrap">
      <div class="hero-text">
      <p class="crumbs"><a href="<?= h(cms_url('')) ?>"<?= dr_attr('ui.home') ?>><?= dr_t('ui.home') ?></a> / <?= dr_crumb_name('boende') ?></p>
      <?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?>
      <?= dr_text("$p.intro", 'h1') ?>
      </div>
      <form class="bo-sok" action="<?= h(dr_url('lediga-platser')) ?>" method="get" aria-label="<?= h(dr_t("$p.search.title")) ?>">
        <label><?= h($K['ankomst']) ?><input type="date" name="arrival" required></label>
        <label><?= h($K['avresa']) ?><input type="date" name="departure" required></label>
        <label><?= h($K['vuxna']) ?><select name="adults"><?php for ($i = 1; $i <= 8; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
        <label><?= h($K['barn']) ?><select name="childs"><?php for ($i = 0; $i <= 8; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></label>
        <button class="btn btn-boka" type="submit"<?= dr_attr("$p.search.label") ?>><?= dr_t("$p.search.label") ?></button>
      </form>
    </div>
  </section>

  <section class="wrap bo-vagar" aria-label="<?= h(dr_t("$p.eyebrow")) ?>">
    <?php foreach ((array)dr_get("$p.ways") as $i => $v): $v_ = "$p.ways.$i"; ?>
    <a href="#<?= h((string)$v['anchor']) ?>">
      <?= dr_img("$v_.image", '', true, '(max-width: 700px) 100vw, 33vw') ?>
      <span><?= dr_text("$v_.name", 'b') ?><span<?= dr_attr("$v_.text") ?>><?= $fyll(dr_t("$v_.text")) ?></span></span>
    </a>
    <?php endforeach; ?>
  </section>

  <section class="band" id="stugor" aria-labelledby="stugor-rubrik">
    <div class="wrap">
      <div class="rubrik-rad">
        <div class="section-head">
          <?= dr_text("$p.cabins.eyebrow", 'p', ' class="eyebrow"') ?>
          <?= dr_text("$p.cabins.title", 'h2', ' id="stugor-rubrik"') ?>
        </div>
        <p class="bo-antal" aria-live="polite" data-mall="<?= h(dr_t("$p.cabins.note")) ?>" data-totalt="<?= count($kort) ?>" hidden></p>
      </div>
      <div class="bo-filter" hidden>
        <div class="chips" role="group" aria-labelledby="bo-pers">
          <span id="bo-pers"<?= dr_attr("$p.cabins.label") ?>><?= dr_t("$p.cabins.label") ?></span>
          <?php foreach ([[0, dr_t('ui.all')], [2, '1–2'], [4, '3–4'], [6, '5–6']] as [$v, $namn]): ?>
          <button type="button" class="chip" data-pers="<?= $v ?>" aria-pressed="<?= $v === 0 ? 'true' : 'false' ?>"><?= $namn ?></button>
          <?php endforeach; ?>
        </div>
        <div class="chips">
          <button type="button" class="chip" data-krav="wc" aria-pressed="false"<?= dr_attr("$p.cabins.list.0") ?>><?= dr_t("$p.cabins.list.0") ?></button>
          <button type="button" class="chip" data-krav="djur" aria-pressed="false"<?= dr_attr("$p.cabins.list.1") ?>><?= dr_t("$p.cabins.list.1") ?></button>
        </div>
      </div>
      <div class="kort-lista bo-stugor">
        <?php $used = []; foreach ($kort as ['s' => $s, 'path' => $s_, 'f' => $f]):
          $fran = ($s['image'] ?? '') === '' ? dr_page_image_path((string)($s['page'] ?? ''), $used) : null;
          $vald = ($s['image'] ?? '') !== '' ? (string)$s['image'] : ($fran ? (string)dr_get($fran) : '');
          if ($vald !== '') $used[] = dr_img_key($vald);
          $href = ($s['page'] ?? '') !== '' ? dr_url((string)$s['page']) : dr_url('boka'); ?>
        <a class="kort stuga" href="<?= h($href) ?>" data-max="<?= (int)$f['max'] ?>" data-wc="<?= $f['wc'] ? 1 : 0 ?>" data-djur="<?= $f['djur'] ? 1 : 0 ?>">
          <span class="stuga-bild">
            <?php if (($s['image'] ?? '') !== ''): ?><?= dr_img("$s_.image", '', true, '(max-width: 700px) 100vw, 400px') ?>
            <?php elseif ($fran): ?><?= dr_img_from("$s_.image", $fran, '', true, '(max-width: 700px) 100vw, 400px') ?><?php endif; ?>
            <?php if ($f['storlek']): ?><?= dr_text("{$f['storlek']}.1", 'span', ' class="storlek"') ?><?php endif; ?>
          </span>
          <span class="rad"><?= dr_text("$s_.name", 'b') ?><span class="pris"><?= (int)($s['price'] ?? 0) > 0 ? dr_price((int)$s['price'], "$s_.price") : dr_t('ui.priceInBooking') ?></span></span>
          <?= dr_text("$s_.text", 'span', ' class="stuga-text"') ?>
          <span class="stuga-fakta">
            <?php if ($f['baddar']): ?><span><?= dr_t("{$f['baddar']}.0") ?>: <?= dr_t("{$f['baddar']}.1") ?></span><?php endif; ?>
            <?php if ($f['wc']): ?><span<?= dr_attr("$p.cabins.tag") ?>><?= dr_t("$p.cabins.tag") ?></span><?php endif; ?>
            <?php if ($f['djur']): ?><span><?= dr_t("{$f['djurRad']}.0") ?>: <?= dr_t("{$f['djurRad']}.1") ?></span><?php endif; ?>
          </span>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="fragor-tomt bo-tomt" hidden>
        <?= dr_text("$p.cabins.text", 'p') ?>
        <button type="button" class="btn btn-ljus"<?= dr_attr("$p.cabins.sub") ?>><?= dr_t("$p.cabins.sub") ?></button>
      </div>
    </div>
  </section>

  <section class="band band-alt" id="camping" aria-labelledby="camping-rubrik">
    <div class="wrap bo-camping">
      <div>
        <?= dr_text("$p.campingPart.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.campingPart.title", 'h2', ' id="camping-rubrik"') ?>
        <?= dr_text("$p.campingPart.text", 'p', ' class="lead"') ?>
        <ul class="zonlista">
          <?php foreach ($zoner as $z => $zon): $z_ = "pages.camping.zones.list.$z"; ?>
          <li><span class="zonprick z-<?= h((string)($zon['color'] ?? '')) ?>" aria-hidden="true"></span>
            <span><?= dr_text("$z_.name", 'b') ?><?= dr_text("$z_.text", 'small') ?></span>
            <span class="pris"><?= empty($zon['bookable']) ? dr_t('ui.notBookable') : ((int)($zon['price'] ?? 0) > 0 ? dr_price((int)$zon['price'], "$z_.price") : dr_t('ui.priceInBooking')) ?></span></li>
          <?php endforeach; ?>
          <?php if (dr_get('pages.camping.tent.name')): // tältplatserna sist i listan (Andreas 2026-12-04) ?>
          <li><svg class="zonprick zon-talt" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1 .5 15h15L8 1Zm0 7.5L10.5 15h-5L8 8.5Z" fill="currentColor" fill-rule="evenodd"/></svg>
            <span><?= dr_text('pages.camping.tent.name', 'b') ?><?= dr_text('pages.camping.tent.short', 'small') ?></span>
            <span class="pris"><?= (int)dr_get('pages.camping.tent.price') > 0 ? dr_price((int)dr_get('pages.camping.tent.price'), 'pages.camping.tent.price') : dr_t('ui.priceInBooking') ?></span></li>
          <?php endif; ?>
        </ul>
        <?php if (dr_get("$p.campingPart.sizes.title")): // platsstorlekarna syns före bokningen (Andreas 2026-12-04) ?>
        <div class="bo-storlek">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8h18M3 8v8M21 8v8M3 16h18M7 8v3M11 8v4M15 8v3M19 8v4"/></svg>
          <div>
            <?= dr_text("$p.campingPart.sizes.title", 'b') ?>
            <?= dr_text("$p.campingPart.sizes.text", 'p') ?>
            <a href="<?= h(dr_url('platsstorlekar')) ?>"<?= dr_attr("$p.campingPart.sizes.label") ?>><?= dr_t("$p.campingPart.sizes.label") ?> →</a>
          </div>
        </div>
        <?php endif; ?>
        <p class="knapprad">
          <?php if ($finns('lediga-platser')): ?><a class="btn btn-boka" href="<?= h(dr_url('lediga-platser')) ?>"<?= dr_attr("$p.campingPart.label") ?>><?= dr_t("$p.campingPart.label") ?></a><?php endif; ?>
          <?php if ($finns('priser-camping')): ?><a class="btn btn-ljus" href="<?= h(dr_url('priser-camping')) ?>"<?= dr_attr("$p.campingPart.sub") ?>><?= dr_t("$p.campingPart.sub") ?></a><?php endif; ?>
        </p>
      </div>
      <div class="bo-camping-bild">
        <?= dr_img("$p.campingPart.image", '', true, '(max-width: 900px) 100vw, 45vw') ?>
      </div>
    </div>
  </section>

  <section class="band" id="husbil" aria-labelledby="husbil-rubrik">
    <div class="wrap bo-husbil">
      <?= dr_img('pages.stallplatser.image', '', true, '(max-width: 900px) 100vw, 45vw') ?>
      <div>
        <?= dr_text("$p.motorhome.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.motorhome.title", 'h2', ' id="husbil-rubrik"') ?>
        <?= dr_text('pages.stallplatser.lead', 'p', ' class="lead"') ?>
        <p class="knapprad">
          <?php if ($finns('lediga-platser')): ?><a class="btn btn-boka" href="<?= h(dr_url('lediga-platser') . '?ikvall') ?>"<?= dr_attr("$p.motorhome.label") ?>><?= dr_t("$p.motorhome.label") ?></a><?php endif; ?>
          <?php if ($finns('stallplatser')): ?><a class="btn btn-ljus" href="<?= h(dr_url('stallplatser')) ?>"<?= dr_attr("$p.motorhome.sub") ?>><?= dr_t("$p.motorhome.sub") ?></a><?php endif; ?>
        </p>
      </div>
    </div>
  </section>

  <section class="band band-alt" aria-labelledby="veta-rubrik">
    <div class="wrap">
      <?= dr_text("$p.know.title", 'h2', ' id="veta-rubrik" class="dag-h2"') ?>
      <div class="tider bo-veta">
        <?php foreach ((array)dr_get("$p.know.items") as $i => $k): ?>
        <div><?= dr_text("$p.know.items.$i.value", 'b') ?><?= dr_text("$p.know.items.$i.text") ?></div>
        <?php endforeach; ?>
      </div>
      <p class="bo-lankar"><?php $l = array_filter((array)dr_get("$p.know.pages"), $finns);
        echo implode(' · ', array_map(fn($pg) => '<a href="' . h(dr_url((string)$pg)) . '">' . dr_crumb_name((string)$pg) . '</a>', $l)); ?></p>
    </div>
  </section>
  <?php require __DIR__ . '/includes/partials/mer.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/datumval.js')) ?>" defer></script>
<script src="<?= h(dr_asset('/assets/js/boende.js')) ?>" defer></script>
</body>
</html>
