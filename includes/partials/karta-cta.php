<?php
// Områdeskartan framlyft (Andreas 2026-12-02: nästan alla som ringer frågar var kartan och platsen finns). Stor ruta med
// en bild av kartan, knapp dit och en ruta för platsnummer som går direkt till platsen (/omradeskarta?plats=612).
// $ctaKompakt = true ger en smal rad (t.ex. ovanför bokningen). Texter i includes/karta-sprak.php ('cta', 'plats').
$sprakCta = require __DIR__ . '/../karta-sprak.php';
$C = ($sprakCta[cms_lang()] ?? $sprakCta['en'])['cta'];
$kartUrl = dr_url('omradeskarta');
$ctaKompakt ??= false;
// Länken till Lediga platser (lediga-platser.php, 2026-12-02) under rutan. $ctaLediga = false tar bort den.
$ctaLediga ??= true;
$ledigaUrl = dr_url('lediga-platser');
// Streckikoner som i sidhuvudet och 3D-kartan (Mattias 2026-12-06: emojierna följde inte designen).
$ikonKarta = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/></svg>';
$ikonKalender = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
?>
<?php if ($ctaKompakt): ?>
<div class="karta-cta kompakt">
  <span class="karta-cta-ikon"><?= $ikonKarta ?></span>
  <a class="karta-cta-lank" href="<?= h($kartUrl) ?>"><?= h($C['kort']) ?> <b><?= h($C['knapp']) ?> →</b></a>
  <form class="karta-cta-form" action="<?= h($kartUrl) ?>" method="get">
    <label><span class="visually-hidden"><?= h($C['falt']) ?></span><input name="plats" placeholder="<?= h($C['falt']) ?>" maxlength="6" autocomplete="off" autocapitalize="characters"></label>
    <button type="submit"><?= h($C['hitta']) ?></button>
  </form>
  <?php if ($ctaLediga): ?><a class="karta-cta-lediga" href="<?= h($ledigaUrl) ?>"><?= $ikonKalender ?><?= h($C['lediga']) ?> →</a><?php endif; ?>
</div>
<?php else: ?>
<section class="karta-cta">
  <a class="karta-cta-bild" href="<?= h($kartUrl) ?>" tabindex="-1" aria-hidden="true">
    <img src="/assets/storlek/omradeskarta-960.webp" srcset="/assets/storlek/omradeskarta-480.webp 480w, /assets/storlek/omradeskarta-960.webp 960w" sizes="(max-width: 760px) 100vw, 420px" alt="" loading="lazy" width="960" height="678">
    <span class="karta-cta-pin">📍</span>
  </a>
  <div class="karta-cta-text">
    <h2><?= h($C['rubrik']) ?></h2>
    <p><?= h($C['text']) ?></p>
    <div class="karta-cta-rad">
      <a class="btn btn-boka" href="<?= h($kartUrl) ?>"><?= h($C['knapp']) ?></a>
      <form class="karta-cta-form" action="<?= h($kartUrl) ?>" method="get">
        <label><span class="visually-hidden"><?= h($C['falt']) ?></span><input name="plats" placeholder="<?= h($C['falt']) ?>" maxlength="6" autocomplete="off" autocapitalize="characters"></label>
        <button type="submit"><?= h($C['hitta']) ?></button>
      </form>
    </div>
    <?php if ($ctaLediga): ?><a class="karta-cta-lediga" href="<?= h($ledigaUrl) ?>"><?= $ikonKalender ?><?= h($C['lediga']) ?> →</a><?php endif; ?>
  </div>
</section>
<?php endif; ?>
