<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.boka';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head" style="padding-bottom:20px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
  </div>
  <div class="wrap"><?php $ctaKompakt = true; require __DIR__ . '/includes/partials/karta-cta.php'; ?></div>
  <div class="wrap booking">
    <!-- Bokningssystemet (paxess TurBo2an), inbäddat som på gamla /boka-online/. Datum, gäster och stuga/kategori från
         Lediga platser och stugsidorna följer med (dr_booking_src()). -->
    <iframe class="booking-frame" src="<?= h(dr_booking_src()) ?>" title="<?= dr_t("$p.frame.label") ?>" loading="eager"></iframe>
    <script>
    // Sidhuvudets höjd till CSS:en, och när man börjar använda bokningen rullar sidan så att ramen fyller fönstret.
    // Klick inne i ramen syns inte här, men fönstret tappar fokus till ramen (blur).
    (() => {
      const frame = document.currentScript.previousElementSibling, head = document.querySelector('.site-head');
      const setHead = () => document.documentElement.style.setProperty('--head', (head ? head.offsetHeight : 0) + 'px');
      setHead(); addEventListener('resize', setHead);
      addEventListener('blur', () => setTimeout(() => {
        if (document.activeElement !== frame) return;
        const top = frame.getBoundingClientRect().top - (head ? head.offsetHeight : 0) - 8;
        if (Math.abs(top) > 4) frame.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      }));
    })();
    </script>
    <p class="booking-alt"><?= dr_t("$p.fallback.text") ?> <a href="<?= h(dr_booking_src()) ?>" target="_blank" rel="noopener"<?= dr_attr("$p.fallback.label") ?>><?= dr_t("$p.fallback.label") ?></a> ↗</p>
  </div>
  <div class="wrap prose" style="padding-block:24px 72px">
    <?= dr_text("$p.help.title", 'h2') ?>
    <?= dr_text("$p.help.text", 'p') ?>
    <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a> · <a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
