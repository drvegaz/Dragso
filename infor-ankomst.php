<?php
// Inför ankomst (/infor-ankomst, samma adress som på gamla sajten). Egen sidfil från ombyggnaden (PLAN-ombyggnad.md
// fas 2; förslaget InforAnkomst/InforAnkomstDator), förut en textsida. tools/hamta-sidor.py skriver inte över den
// (EGNA_SIDOR), och avsnitten (pages.infor-ankomst.sections, den gamla texten) är inte block i CMS:et längre.
// Tider (incheckning från Hitta hit, receptionen i dag från modulen Öppettider), tre steg med platssök (skickar till
// områdeskartan med ?plats=), vägbeskrivning, bra att veta, På plats i mobilen (QR-kod på dator: tools/qr-pa-plats.py).
declare(strict_types=1);
$sidor = require __DIR__ . '/includes/sidor.php';
if (!defined('CMS_PAGE')) define('CMS_PAGE', $sidor['infor-ankomst']['path'] ?? 'infor-ankomst');
require __DIR__ . '/includes/site.php';
$p = 'pages.infor-ankomst';
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$parent = 'hitta-hit';
$idag = dr_hours_today();
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="ankomst">
  <section class="ankomst-topp">
    <?= dr_img("$p.image", ' class="ankomst-bild" fetchpriority="high"', false) ?>
    <div class="wrap">
      <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <a href="<?= h(dr_url($parent)) ?>"><?= dr_crumb_name($parent) ?></a> / <?= dr_t("$p.title") ?></p>
      <?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?>
      <?= dr_text("$p.intro", 'h1') ?>
    </div>
  </section>

  <div class="wrap ankomst-innehall">
    <section class="ankomst-tider" aria-label="<?= h(dr_t("$p.title")) ?>">
      <div><?= dr_text('pages.hitta-hit.arrival.rows.0.0', 'span', ' class="eyebrow"') ?><?= dr_text('pages.hitta-hit.arrival.rows.0.1', 'b') ?><?= dr_text("$p.times.note") ?></div>
      <?php if ($idag !== ''): ?>
      <div data-cms-module="oppettider"><?= dr_text("$p.times.label", 'span', ' class="eyebrow"') ?><b><?= h($idag) ?></b></div>
      <?php endif; ?>
      <div class="sent">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <p><?= dr_text("$p.times.title", 'b') ?><?= dr_text("$p.times.text") ?></p>
      </div>
    </section>

    <section class="ankomst-steg" aria-labelledby="steg-rubrik">
      <?= dr_text("$p.steps.title", 'h2', ' id="steg-rubrik"') ?>
      <ol>
        <?php $steg = (array)dr_get("$p.steps.items"); foreach ($steg as $i => $s): $s_ = "$p.steps.items.$i"; ?>
        <li><span class="nr" aria-hidden="true"><?= $i + 1 ?></span>
          <div><?= dr_text("$s_.name", 'b') ?><?= dr_text("$s_.text", 'p') ?>
          <?php if ($i === array_key_last($steg)): // sista steget: platssöket (samma som /plats/612) ?>
          <form class="steg-sok" action="<?= h(dr_url('omradeskarta')) ?>" method="get">
            <?= dr_text("$p.steps.label", 'label', ' for="plats3"') ?>
            <input id="plats3" name="plats" type="text" inputmode="numeric" autocomplete="off" placeholder="612" required>
            <button class="btn btn-boka" type="submit"<?= dr_attr("$p.steps.sub") ?>><?= dr_t("$p.steps.sub") ?></button>
          </form>
          <?php endif; ?></div>
        </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <div class="ankomst-rad">
      <a class="ankomst-vag" href="<?= h(dr_url('hitta-hit')) ?>">
        <?= dr_img("$p.route.image", '', true, '(max-width: 900px) 100vw, 50vw') ?>
        <span><span><?= dr_text("$p.route.title", 'b') ?><span<?= dr_attr('contact.address', true) ?>><?= dr_t('contact.address', true) ?></span></span>
          <?= dr_text("$p.route.label", 'span', ' class="btn btn-vit"') ?></span>
      </a>
      <section class="ankomst-veta" aria-labelledby="veta-rubrik">
        <?= dr_text("$p.know.title", 'h2', ' id="veta-rubrik"') ?>
        <?php foreach ((array)dr_get("$p.know.items") as $i => $k): $page = (string)($k['page'] ?? ''); if (!$finns($page)) continue; ?>
        <a href="<?= h(dr_url($page)) ?>"><?= isset($k['label']) ? dr_text("$p.know.items.$i.label") : '<span>' . dr_crumb_name($page) . '</span>' ?><span aria-hidden="true">→</span></a>
        <?php endforeach; ?>
      </section>
    </div>

    <section class="ankomst-mobil" aria-labelledby="mobil-rubrik">
      <div>
        <?= dr_text("$p.phone.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.phone.title", 'h2', ' id="mobil-rubrik"') ?>
        <?= dr_text("$p.phone.text", 'p') ?>
      </div>
      <?php $qr = '/assets/img/qr/pa-plats-' . (dr_is_live() ? 'live' : 'test') . '-' . cms_lang() . '.svg';
        if ($finns('pa-plats') && is_file(__DIR__ . $qr)): ?>
      <figure class="ankomst-qr">
        <img src="<?= h(dr_asset($qr)) ?>" width="132" height="132" alt="<?= h(dr_t("$p.phone.imageAlt")) ?>">
        <?= dr_text("$p.phone.note", 'figcaption') ?>
      </figure>
      <?php endif; ?>
      <p class="knapprad">
        <?php if ($finns('pa-plats')): ?><a class="btn btn-vit" href="<?= h(dr_url('pa-plats')) ?>"<?= dr_attr("$p.phone.label") ?>><?= dr_t("$p.phone.label") ?></a><?php endif; ?>
        <a class="btn btn-ram" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
      </p>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
