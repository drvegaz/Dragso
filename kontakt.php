<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.kontakt';
// Förfrågan (modulen formular) visas på alla språk, översatt under Mer → Språk (cms-core 2.8). Felanmälan har sin egen
// sida med egna översättningar (felanmalan.php), så rutan som länkar dit visas bara på svenska.
require __DIR__ . '/cms/modules/formular/render.php';
cms_forms_handle();
$withFel = cms_lang() === cms_main_lang();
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

  <div class="wrap kontakt-yta">
    <aside class="kontakt-ruta">
      <?= dr_text('ui.reception', 'h2') ?>
      <dl class="ways">
        <div><dt><?= dr_t('ui.call') ?></dt><dd class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a></dd></div>
        <div><dt><?= dr_t('ui.emailLabel') ?></dt><dd><a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></dd></div>
        <div><dt><?= dr_t('ui.addressLabel') ?></dt><dd<?= dr_attr('contact.address', true) ?>><?= dr_t('contact.address', true) ?></dd></div>
      </dl>
      <?php $hoursUtanKontakt = true; $hoursVilka = 'alla'; require __DIR__ . '/includes/partials/hours.php'; ?>
      <?= dr_text("$p.note", 'p', ' class="aside-note"') ?>
    </aside>

    <div class="form-wrap" id="forfragan">
      <?php if (($form = form_get('bokningsforfragan')) && $form['page'] === 'kontakt.php'): ?>
      <?php cms_forms_lang($form); $form = form_localize($form); ?>
      <h2><?= h($form['title']) ?></h2>
      <?php if ($form['intro'] !== ''): ?><p class="lead"><?= nl2br(h($form['intro'])) ?></p><?php endif; ?>
      <?= cms_form_html('bokningsforfragan', ['button_class' => 'btn btn-boka']) ?>
      <?php else: ?>
      <?= dr_text("$p.form.title", 'h2') ?>
      <p class="lead"><?= dr_t("$p.form.text") ?> <a href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></p>
      <?php endif; ?>
      <?php // Betala bokningen hos Flywire, bara på engelska och tyska (Andreas 2026-12-10, sidan betala, DR_UTAN_HUVUDSPRAK).
      $betala = ['en' => 'Pay your booking', 'de' => 'Buchung bezahlen'][cms_lang()] ?? '';
      if ($betala !== '' && in_array('betala', dr_pages(), true)): ?>
      <p class="kontakt-betala"><a class="btn btn-boka" href="<?= h(cms_url('betala')) ?>"><?= h($betala) ?> →</a></p>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($withFel && ($fel = form_get('felanmalan')) && $fel['page'] === 'kontakt.php'): ?>
  <div class="band band-alt" id="felanmalan">
    <div class="wrap form-wrap">
      <h2><?= h($fel['title']) ?></h2>
      <?php if ($fel['intro'] !== ''): ?><p class="lead"><?= nl2br(h($fel['intro'])) ?> <a class="num" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('contact.phone') ?></a></p><?php endif; ?>
      <?= cms_form_html('felanmalan', ['button_class' => 'btn btn-boka', 'cms_path' => '/cms/']) ?>
    </div>
  </div>
  <?php elseif ($withFel && $fel && $fel['active'] && $fel['page'] === 'felanmalan.php'): ?>
  <div class="band band-alt" id="felanmalan">
    <div class="wrap form-wrap">
      <h2><?= h($fel['title']) ?></h2>
      <?php if ($fel['intro'] !== ''): ?><p class="lead"><?= nl2br(h($fel['intro'])) ?></p><?php endif; ?>
      <p><a class="btn btn-boka" href="<?= h(cms_url('felanmalan')) ?>"><?= h($fel['title']) ?> →</a></p>
    </div>
  </div>
  <?php endif; ?>

  <div class="band">
    <div class="wrap two">
      <div class="prose">
        <?= dr_text("$p.restaurant.title", 'h2') ?>
        <?= dr_text("$p.restaurant.text", 'p') ?>
        <p class="num"><a href="<?= h(dr_tel((string)dr_get("$p.restaurant.phone"))) ?>"<?= dr_attr("$p.restaurant.phone") ?>><?= dr_t("$p.restaurant.phone") ?></a></p>
        <p><a href="https://havsviken.se" target="_blank" rel="noopener"<?= dr_attr("$p.restaurant.label") ?>><?= dr_t("$p.restaurant.label") ?></a> ↗</p>
      </div>
      <div class="prose">
        <?= dr_text("$p.shop.title", 'h2') ?>
        <?= dr_text("$p.shop.text", 'p') ?>
      </div>
    </div>
  </div>
  <?php require __DIR__ . '/includes/partials/mer.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
