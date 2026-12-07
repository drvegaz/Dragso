<?php
// Över dagen (/over-dagen, ny i ombyggnaden, PLAN-ombyggnad.md fas 2; förslaget Dagbesok/DagbesokMobil): för den som
// kommer till ön utan att bo här. Toppen med tre bilder, så tar du dig hit, aktiviteter med pris, förslag på en dag.
// Innehållet i pages.over-dagen (tools/arkiv/ombyggnad-sidor-in.php). Priserna är desamma som på Aktiviteter.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.over-dagen';
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="dag">
  <section class="dag-topp">
    <div class="wrap">
      <div class="dag-topp-text">
        <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
        <?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.intro", 'h1') ?>
        <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
        <p class="knapprad">
          <a class="btn btn-boka" href="#gora"<?= dr_attr("$p.label") ?>><?= dr_t("$p.label") ?></a>
          <a class="btn btn-ljus" href="#hit"<?= dr_attr("$p.sub") ?>><?= dr_t("$p.sub") ?></a>
        </p>
      </div>
      <div class="dag-bilder">
        <?php foreach ((array)dr_get("$p.images") as $i => $b): ?>
        <?= dr_img("$p.images.$i.image", '', $i > 0, $i === 0 ? '(max-width: 900px) 100vw, 40vw' : '(max-width: 900px) 50vw, 20vw') ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="band band-alt" id="hit" aria-labelledby="hit-rubrik">
    <div class="wrap">
      <?= dr_text("$p.travel.title", 'h2', ' id="hit-rubrik"') ?>
      <div class="resvagar">
        <?php foreach ((array)dr_get("$p.travel.items") as $i => $r): $r_ = "$p.travel.items.$i"; ?>
        <div class="resvag">
          <p class="resvag-rubrik"><?= dr_text("$r_.name", 'b') ?><?= isset($r['value']) ? dr_text("$r_.value", 'span') : '' ?></p>
          <?= dr_text("$r_.text", 'p') ?>
          <?php if ($finns((string)($r['page'] ?? ''))): ?><a href="<?= h(dr_url((string)$r['page'])) ?>"<?= dr_page_attr("$r_.page") ?><?= dr_attr("$r_.label") ?>><?= dr_t("$r_.label") ?></a><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="band" id="gora" aria-labelledby="gora-rubrik">
    <div class="wrap">
      <?= dr_text("$p.do.title", 'h2', ' id="gora-rubrik" class="dag-h2"') ?>
      <div class="kort-lista">
        <?php foreach ((array)dr_get("$p.do.items") as $i => $a): $a_ = "$p.do.items.$i"; $page = (string)($a['page'] ?? '');
          $bild = !empty($a['image']) ? "$a_.image" : dr_page_image_path($page); ?>
        <a class="kort" href="<?= h($finns($page) ? dr_url($page) : '#') ?>"<?= dr_page_attr("$a_.page") ?>>
          <?= $bild === null ? '' : ($bild === "$a_.image" ? dr_img($bild, '', true, '(max-width: 700px) 100vw, 400px') : dr_img_from("$a_.image", $bild, '', true, '(max-width: 700px) 100vw, 400px')) ?>
          <span class="rad"><?= dr_text("$a_.name", 'b') ?><?= isset($a['value']) ? dr_text("$a_.value", 'span', ' class="pris"') : '' ?></span>
          <?= dr_text("$a_.text") ?>
        </a>
        <?php endforeach; ?>
      </div>
      <p class="start-fler"><?= dr_text("$p.do.note") ?> <?php if ($finns('aktiviteter')): ?><a href="<?= h(dr_url('aktiviteter')) ?>"<?= dr_attr("$p.do.label") ?>><?= dr_t("$p.do.label") ?></a><?php endif; ?>
        <?php if ($finns('uthyrning') && dr_get("$p.do.rent")): ?> · <a href="<?= h(dr_url('uthyrning')) ?>"<?= dr_attr("$p.do.rent") ?>><?= dr_t("$p.do.rent") ?></a><?php endif; ?>
        <?php if ($finns('utflyktsmal-i-narheten') && dr_get("$p.do.nearby")): ?> · <a href="<?= h(dr_url('utflyktsmal-i-narheten')) ?>"<?= dr_attr("$p.do.nearby") ?>><?= dr_t("$p.do.nearby") ?></a><?php endif; ?></p>
    </div>
  </section>

  <section class="band band-alt" aria-labelledby="endag-rubrik">
    <div class="wrap en-dag">
      <div class="section-head">
        <?= dr_text("$p.day.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.day.title", 'h2', ' id="endag-rubrik"') ?>
      </div>
      <ol class="tidslinje">
        <?php foreach ((array)dr_get("$p.day.items") as $i => $d): $d_ = "$p.day.items.$i"; ?>
        <li><?= dr_text("$d_.tag", 'span', ' class="tid"') ?><?= dr_text("$d_.name", 'b') ?><?= dr_text("$d_.text") ?></li>
        <?php endforeach; ?>
      </ol>
      <p class="knapprad">
        <?php if ($finns((string)dr_get("$p.day.page"))): ?><a class="btn btn-boka" href="<?= h(dr_url((string)dr_get("$p.day.page"))) ?>"<?= dr_page_attr("$p.day.page") ?><?= dr_attr("$p.day.label") ?>><?= dr_t("$p.day.label") ?></a><?php endif; ?>
        <span><?= dr_text("$p.day.note") ?> <?php if ($finns('lediga-platser')): ?><a href="<?= h(dr_url('lediga-platser') . '?ikvall') ?>"<?= dr_attr("$p.day.sub") ?>><?= dr_t("$p.day.sub") ?></a><?php endif; ?></span>
      </p>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
