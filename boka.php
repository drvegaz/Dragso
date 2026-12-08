<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.boka';
// Med ett val i adressen (från Lediga platser eller en stugsida, dr_boka_url()) är sidan kompakt: ingen ingress eller
// kartruta, och sidan rullar direkt till bokningen så att sökresultatet syns (Mattias 2026-12-04).
// Utan val (Boka i menyn) är sidan en landningssida med sökrutan (includes/boka-sok.php: boendetyp, datum, gäster) och
// ingen inbäddad bokning; bokningen visas när man har sökt (Mattias 2026-12-08, som På Hörnet). ?alla = hela bokningen.
$val = dr_boka_val(dr_boka_boende($_GET));
$direkt = isset($val['arrival']) || isset($val['poolid']) || isset($val['poolType']) || isset($_GET['alla']);
$DT = ['sv' => ['val' => 'Bokningen visar ditt val. Ändra datum eller gäster i sökrutan i bokningen.', 'tillbaka' => '← Tillbaka till lediga platser',
    'alla' => 'Se hela bokningen'],
  'en' => ['val' => 'The booking shows your selection. Change dates or guests in the booking’s search box.', 'tillbaka' => '← Back to available pitches',
    'alla' => 'See the whole booking'],
  'de' => ['val' => 'Die Buchung zeigt deine Auswahl. Ändere Daten oder Gäste im Suchfeld der Buchung.', 'tillbaka' => '← Zurück zu freien Plätzen',
    'alla' => 'Ganze Buchung ansehen']];
$DT = $DT[cms_lang()] ?? $DT['en'];
$tillbaka = isset($val['arrival'], $val['departure']) && in_array('lediga-platser', dr_pages(), true)
  ? dr_url('lediga-platser') . '?' . http_build_query(['arrival' => $val['arrival'], 'departure' => $val['departure'], 'adults' => $val['adults'] ?? 2, 'childs' => $val['children'] ?? 0])
  : null;
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <?php if ($direkt): ?>
  <div class="wrap boka-direkt">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1', ' class="sr"') ?>
    <p class="boka-val"><?= $val ? h($DT['val']) : '' ?><?php if ($tillbaka): ?> <a href="<?= h($tillbaka) ?>"><?= h($DT['tillbaka']) ?></a><?php endif; ?></p>
  </div>
  <?php else: ?>
  <div class="wrap page-head" style="padding-bottom:20px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
  </div>
  <div class="wrap boka-landning">
    <?php require __DIR__ . '/includes/boka-sok.php'; ?>
    <p class="boka-alla"><a href="<?= h(dr_url('boka')) ?>?alla" data-stat="Boka alla"><?= h($DT['alla']) ?> →</a></p>
    <?php $ctaKompakt = true; require __DIR__ . '/includes/partials/karta-cta.php'; ?>
  </div>
  <?php endif; ?>
  <?php if ($direkt): ?>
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
      // Med ett val: bokningen fyller fönstret direkt (sökresultatet syns utan att rulla).
      <?php if ($direkt): ?>if (!location.hash) scrollTo(0, frame.getBoundingClientRect().top + scrollY - (head ? head.offsetHeight : 0) - 8);<?php endif; ?>
      addEventListener('blur', () => setTimeout(() => {
        if (document.activeElement !== frame) return;
        const top = frame.getBoundingClientRect().top - (head ? head.offsetHeight : 0) - 8;
        if (Math.abs(top) > 4) frame.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      }));
    })();
    </script>
    <p class="booking-alt"><?= dr_t("$p.fallback.text") ?> <a href="<?= h(dr_booking_src()) ?>" target="_blank" rel="noopener"<?= dr_attr("$p.fallback.label") ?>><?= dr_t("$p.fallback.label") ?></a> ↗</p>
  </div>
  <?php endif; ?>
  <div class="wrap prose" style="padding-block:24px 72px">
    <?= dr_text("$p.help.title", 'h2') ?>
    <?= dr_text("$p.help.text", 'p') ?>
    <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a> · <a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
