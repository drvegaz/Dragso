<?php
// Betala faktura: gäster från andra länder betalar sin faktura hos Flywire (Andreas 2026-12-10). Ersätter /payment på
// gamla dragsocamping.com, där Flywires formulär var inbäddat med deras skript. Här är det bara en länk till Flywires egen
// betalsida, så att inget laddas från Flywire förrän gästen klickar (integritetssidan lovar att inget hämtas från andra).
// Länken (pages.betala.url) har Dragsös mottagarkod hos Flywire, samma som på gamla sidan.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
// Bara för utländska gäster (Andreas 2026-12-10): den svenska adressen /betala går till engelska (DR_UTAN_HUVUDSPRAK).
// Redigeringsläget (?edit) visar den svenska sidan, så att texterna kan ändras i CMS:et.
if (cms_lang() === cms_main_lang() && !isset($_GET['edit'])) { header('Location: ' . cms_url('betala', 'en'), true, 301); exit; }
$p = 'pages.betala';
$url = (string)dr_get("$p.url");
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
  <div class="wrap" style="padding-bottom:72px">
  <div class="prose" style="gap:28px">
    <?php if (str_starts_with($url, 'https://')): ?>
    <p><a class="btn btn-boka" href="<?= h($url) ?>" rel="noopener" data-stat="flywire"><?= dr_text("$p.cta", 'span') ?></a></p>
    <?php endif; ?>
    <?php foreach ((array)dr_get("$p.sections") as $i => $s): ?>
    <section class="prose">
      <?= dr_text("$p.sections.$i.title", 'h2') ?>
      <?= dr_text("$p.sections.$i.text", 'p', '', true) ?>
    </section>
    <?php endforeach; ?>
    <section class="prose">
      <?= dr_text('contact.name', 'h2') ?>
      <p><?= dr_text('contact.address', 'span', '', true) ?><br>
        <a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('contact.phone') ?></a> · <a href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></p>
    </section>
  </div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
