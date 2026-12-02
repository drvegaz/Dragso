<?php
// Felanmälan (formuläret "felanmalan", modulen formular). Gästerna kommer hit via QR-koderna i servicehusen:
// dragso.se/FV2 → /felanmalan?plats=v2 (reglerna i .htaccess). Platsen och vad det gäller fylls i från adressen.
// Ersätter de 14 felanmälningsformulären i gamla WordPress (ett per servicehus, dusch, tvättmaskin osv).
// Syns inte i Google eller sitemap (DR_HIDDEN_PAGES). Formuläret finns bara på svenska.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/cms/modules/formular/render.php';

// Koderna i QR-länkarna → valen i formuläret.
const DR_FEL_PLATS = [
  'o1' => 'Östra servicehuset nr 1 (gamla)', 'o2' => 'Östra servicehuset nr 2', 'o3' => 'Östra servicehuset nr 3', 'o4' => 'Östra servicehuset nr 4',
  'c1' => 'Centrala servicehuset FC1', 'c2' => 'Centrala servicehuset FC2',
  'v1' => 'Västra servicehuset nr 1', 'v2' => 'Västra servicehuset nr 2', 'v3' => 'Västra servicehuset nr 3', 'v4' => 'Västra servicehuset nr 4',
];
const DR_FEL_VAD = ['dusch' => 'Dusch', 'tvatt' => 'Tvättmaskin', 'tork' => 'Torktumlare', 'toalett' => 'Toalett'];

$values = [];
if (isset(DR_FEL_PLATS[$_GET['plats'] ?? ''])) $values['plats'] = DR_FEL_PLATS[$_GET['plats']];
if (isset(DR_FEL_VAD[$_GET['vad'] ?? ''])) $values['vad'] = DR_FEL_VAD[$_GET['vad']];
$opt = ['button_class' => 'btn btn-boka', 'cms_path' => '/cms/', 'values' => $values];
cms_forms_handle($opt);
$form = form_get('felanmalan');
$title = $form['title'] ?? 'Felanmälan';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head('', '', $title, (string)($form['intro'] ?? '')); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head" style="padding-bottom:8px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <a href="<?= h(cms_url('kontakt')) ?>"><?= dr_t('pages.kontakt.title') ?></a> / <?= h($title) ?></p>
    <h1><?= h($title) ?></h1>
    <?php if ($form && $form['intro'] !== ''): ?><p class="lead"><?= nl2br(h($form['intro'])) ?> <a class="num" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('contact.phone') ?></a></p><?php endif; ?>
  </div>
  <div class="wrap form-wrap felanmalan" style="padding-bottom:72px">
    <?php if ($form && $form['active']): ?>
    <?= cms_form_html('felanmalan', $opt) ?>
    <?php else: ?>
    <p class="lead">Ring receptionen på <a class="num" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('contact.phone') ?></a> eller mejla <a href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a>.</p>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
