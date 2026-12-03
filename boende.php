<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.boende';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head med-sida">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"<?= dr_attr('ui.home') ?>><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
    <div class="page-head-text">
    <?= dr_text("$p.title", 'h1') ?>
    <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
    <div class="chips" role="group" aria-label="<?= dr_t("$p.title") ?>" data-filter-chips hidden>
      <button class="chip" type="button" data-filter="all" aria-pressed="true"><?= dr_t('ui.all') ?></button>
      <?php foreach ((array)dr_get("$p.groups") as $g => $group): ?>
      <button class="chip" type="button" data-filter="g<?= $g ?>" aria-pressed="false"<?= dr_attr("$p.groups.$g.label") ?>><?= dr_t("$p.groups.$g.label") ?></button>
      <?php endforeach; ?>
    </div>
    </div>
    <?php // Rutan bredvid ingressen (2026-12-03): lägsta pris, Boka och telefon, så att ytan till höger används på stora skärmar.
    $lagst = 0;
    foreach ((array)dr_get("$p.groups") as $group) foreach ((array)($group['items'] ?? []) as $s)
      if ((int)($s['price'] ?? 0) > 0 && (!$lagst || (int)$s['price'] < $lagst)) $lagst = (int)$s['price'];
    $tel = (string)dr_get('contact.phone'); ?>
    <aside class="aside page-head-aside" aria-label="<?= dr_t('ui.book') ?>">
      <?php if ($lagst): ?><p class="price"><?= dr_t('ui.perNight') ?><b><?= dr_price($lagst) ?></b></p><?php endif; ?>
      <a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.bookCabin') ?>><?= dr_t('ui.bookCabin') ?></a>
      <?php if ($tel !== ''): ?><a class="aside-datum" href="<?= h(dr_tel($tel)) ?>"><?= dr_t('ui.call') ?> <?= h($tel) ?></a><?php endif; ?>
    </aside>
  </div>
  <div class="wrap" style="padding-bottom:72px">
    <?php foreach ((array)dr_get("$p.groups") as $g => $group): $g_ = "$p.groups.$g"; ?>
    <div class="group" data-group="g<?= $g ?>">
      <div class="group-head"><?= dr_text("$g_.title", 'h2') ?><?= dr_text("$g_.sub", 'p') ?></div>
      <div class="stays">
        <?php foreach ($group['items'] as $i => $s): $s_ = "$g_.items.$i";
          // Kort vars sida inte finns längre visas inte (t.ex. Husbåten, såld 2026-12-02), utan att innehållet behöver ändras.
          if (($s['page'] ?? '') !== '' && !in_array($s['page'], dr_pages(), true)) continue; ?>
        <article class="stay">
          <?php // Utan egen bild på kortet: stugsidans bild (dr_page_image_path), som går att byta här i redigeringsläget.
          $used ??= [];
          $fran = ($s['image'] ?? '') === '' ? dr_page_image_path((string)($s['page'] ?? ''), $used) : null;
          $vald = ($s['image'] ?? '') !== '' ? (string)$s['image'] : ($fran ? (string)dr_get($fran) : '');
          if ($vald !== '') $used[] = dr_img_key($vald); ?>
          <?php if (($s['image'] ?? '') !== ''): ?>
          <div class="pic"><?= dr_img("$s_.image", '', true, '(max-width: 700px) 100vw, 420px') ?></div>
          <?php elseif ($fran): ?>
          <div class="pic"><?= dr_img_from("$s_.image", $fran, '', true, '(max-width: 700px) 100vw, 420px') ?></div>
          <?php else: ?>
          <div class="pic none"><?= dr_ui('noImage') ?></div>
          <?php endif; ?>
          <div class="body">
            <?= dr_text("$s_.name", 'h3') ?>
            <ul class="specs"><?php foreach ($s['list'] as $n => $x): ?><li<?= dr_attr("$s_.list.$n") ?>><?= dr_t("$s_.list.$n") ?></li><?php endforeach; ?></ul>
            <?= dr_text("$s_.text", 'p') ?>
            <div class="foot">
              <span class="from"><?= $s['price'] ? '<b>' . dr_price((int)$s['price'], "$s_.price") . '</b>' : dr_t('ui.priceInBooking') ?></span>
              <?php if ($s['page'] !== ''): ?><a href="<?= h(dr_url($s['page'])) ?>"<?= dr_attr('ui.readMore') ?>><?= dr_t('ui.readMore') ?></a>
              <?php else: ?><a href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a><?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php require __DIR__ . '/includes/partials/mer.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
