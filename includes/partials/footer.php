<?php
// Sidfoten: kontakt, öppettider (modulen oppettider), utmärkelser, alla sidor i grupper (ombyggnaden) och våra andra campingar.
// Följ oss (runda ikoner under kontaktuppgifterna) och utmärkelser (egen kolumn), 2026-12-03, som på gamla dragso.se;
// allt på en rad så att sidfoten inte blir hög. Bilderna ligger hos oss (assets/img/utmarkelser) och
// ikonerna är egna SVG:er, så inget hämtas från Facebook, Instagram, Booking eller Hotels (se integritetssidan).
// Nytt års utmärkelse: lägg bilden i mappen och byt raden nedan.
$fotSprak = [
  'sv' => ['folj' => 'Följ oss', 'utm' => 'Utmärkelser', 'alla' => 'Alla sidor', 'ring' => 'Ring', 'mejla' => 'Mejla', 'cc' => "Campers' Choice 2022–2026 från Camping.se, a guest favorite", 'ho' => 'Hotels.com Loved by Guests 2025: Superb 9,0', 'bo' => 'Booking.com Traveller Review Awards 2025: 8,5'],
  'en' => ['folj' => 'Follow us', 'utm' => 'Awards', 'alla' => 'All pages', 'ring' => 'Call', 'mejla' => 'Email', 'cc' => "Campers' Choice 2022–2026 from Camping.se, a guest favourite", 'ho' => 'Hotels.com Loved by Guests 2025: Superb 9.0', 'bo' => 'Booking.com Traveller Review Awards 2025: 8.5'],
  'de' => ['folj' => 'Folgen Sie uns', 'utm' => 'Auszeichnungen', 'alla' => 'Alle Seiten', 'ring' => 'Anrufen', 'mejla' => 'E-Mail', 'cc' => "Campers' Choice 2022–2026 von Camping.se, ein Gästefavorit", 'ho' => 'Hotels.com Loved by Guests 2025: Hervorragend 9,0', 'bo' => 'Booking.com Traveller Review Awards 2025: 8,5'],
];
$F = $fotSprak[cms_lang()] ?? $fotSprak['en'];
$utmarkelser = [
  ['/assets/img/utmarkelser/campers-choice.png', 240, 239, $F['cc'], 'https://camping.se/sv/om/camperschoicevinnarna'],
  ['/assets/img/utmarkelser/hotels-2025.png', 250, 355, $F['ho'], ''],
  ['/assets/img/utmarkelser/booking-2025.png', 250, 250, $F['bo'], ''],
];
?>
<?php require __DIR__ . '/relaterat.php'; ?>
<footer class="site-foot">
  <div class="wrap">
    <div class="foot-top">
      <div class="foot-kontakt">
        <?= dr_text('contact.name', 'h2', ' class="foot-namn"') ?>
        <ul class="sociala" aria-label="<?= h($F['folj']) ?>">
          <li><a href="https://www.facebook.com/Dragsocamping/" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21h3.1z"/></svg><span>Facebook</span></a></li>
          <li><a href="https://www.instagram.com/dragsocamping/" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm6-7.9a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0zM21 8.1c-.1-1.5-.4-2.8-1.5-3.9S17.1 2.8 15.6 2.7C14.1 2.6 9.9 2.6 8.4 2.7 6.9 2.8 5.6 3.1 4.5 4.2S3.1 6.6 3 8.1c-.1 1.5-.1 5.7 0 7.2.1 1.5.4 2.8 1.5 3.9s2.4 1.4 3.9 1.5c1.5.1 5.7.1 7.2 0 1.5-.1 2.8-.4 3.9-1.5s1.4-2.4 1.5-3.9c.1-1.5.1-5.7 0-7.2zm-2 9.2a3 3 0 0 1-1.7 1.7c-1.2.5-4 .4-5.3.4s-4.1.1-5.3-.4A3 3 0 0 1 5 17.3c-.5-1.2-.4-4-.4-5.3s-.1-4.1.4-5.3A3 3 0 0 1 6.7 5c1.2-.5 4-.4 5.3-.4s4.1-.1 5.3.4A3 3 0 0 1 19 6.7c.5 1.2.4 4 .4 5.3s.1 4.1-.4 5.3z"/></svg><span>Instagram</span></a></li>
        </ul>
        <p class="muted"<?= dr_attr('contact.address', true) ?>><?= dr_t('contact.address', true) ?></p>
        <p class="foot-knappar">
          <a class="foot-knapp foot-ring" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><span class="sr"><?= h($F['ring']) ?> </span><span<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></span></a>
          <a class="foot-knapp" href="mailto:<?= dr_t('contact.email') ?>"><span class="sr"><?= h($F['mejla']) ?> </span><span<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></span></a>
        </p>
      </div>
      <?php // Öppet i dag i kortform (2026-12-08, kortare sidfot): en rad per grupp med "Visa i sidfoten", dagens tid som rutan
            // Öppet i dag på På plats (samma texter), och länken till alla öppettider på Kontakt. Tiderna ändras under Öppettider. ?>
      <div class="foot-tider" data-cms-module="oppettider">
        <?php $fH = dr_hours_now(); $fhp = $fH['path']; $fSite = dr_site(); $fSv = dr_site_sv(); ?>
        <?= dr_text('pages.pa-plats.hours.title', 'h2', ' class="foot-rubrik-liten"') ?>
        <ul class="muted foot-idag">
          <?php foreach (dr_hours_grupper($fhp) as $g => $group): $fStangd = oppet_stangd($group); $fTid = $fStangd ? '' : oppet_idag($fSite, $fSv, time(), (int)$g); ?>
          <li><?= dr_text("$fhp.$g.title") ?> <span class="num"><?= $fStangd ? dr_hours_stangt("$fhp.$g") : h($fTid !== '' ? $fTid : dr_hours_sprak()['nu_stangt']) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php if (in_array('kontakt', dr_pages(), true)): ?><a class="foot-mer" href="<?= h(dr_url('kontakt')) ?>"<?= dr_attr('pages.pa-plats.hours.label') ?>><?= dr_t('pages.pa-plats.hours.label') ?> →</a><?php endif; ?>
        <?php require __DIR__ . '/hours-exc.php'; ?>
      </div>
      <div class="foot-utm">
        <h2 class="foot-rubrik-liten"><?= h($F['utm']) ?></h2>
        <ul class="utmarkelser">
          <?php foreach ($utmarkelser as [$src, $w, $hgt, $alt, $href]): $img = '<img src="' . h(dr_asset($src)) . '" width="' . $w . '" height="' . $hgt . '" alt="' . h($alt) . '" loading="lazy">'; ?>
          <li><?= $href !== '' ? '<a href="' . h($href) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php // Alla sidor i grupper (footer.groups, tools/arkiv/ombyggnad-in.php). Rader utan label visar sidans titel; sidor som
          // inte finns hoppas över. I mobilen fälls grupperna ihop (site.js); utan skript är allt utfällt.
          // Kortare sidfot (2026-12-08): högst sju rader per grupp, en rad med "mer": true är länken till översikten (Alla
          // aktiviteter →). De två sista grupperna delar en kolumn när de tillsammans har högst sex rader. ?>
    <nav class="foot-grupper" aria-label="<?= h($F['alla']) ?>">
      <?php $fGrupper = array_values((array)dr_get('footer.groups')); $fN = count($fGrupper);
        $fIhop = $fN >= 2 && count((array)($fGrupper[$fN - 1]['items'] ?? [])) + count((array)($fGrupper[$fN - 2]['items'] ?? [])) <= 6; ?>
      <?php foreach ($fGrupper as $g => $grupp): ?>
      <?php if ($fIhop && $g === $fN - 2): ?><div class="foot-kolumn"><?php endif; ?>
      <section class="foot-grupp">
        <h2 class="foot-rubrik"><button type="button" aria-expanded="true" aria-controls="fg-<?= $g ?>"><span<?= dr_attr("footer.groups.$g.title") ?>><?= dr_t("footer.groups.$g.title") ?></span></button></h2>
        <ul id="fg-<?= $g ?>">
          <?php foreach ((array)($grupp['items'] ?? []) as $r => $it): $p = (string)($it['page'] ?? ''); if (!in_array($p, dr_pages(), true)) continue; ?>
          <li<?= !empty($it['mer']) ? ' class="foot-mer-rad"' : '' ?>><a href="<?= h(dr_url($p)) ?>"><?php if (isset($it['label'])): ?><span<?= dr_attr("footer.groups.$g.items.$r.label") ?>><?= dr_t("footer.groups.$g.items.$r.label") ?></span><?php else: ?><?= dr_t("pages.$p.title") ?><?php endif; ?><?= !empty($it['mer']) ? ' →' : '' ?></a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php if ($fIhop && $g === $fN - 1): ?></div><?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="bottom">
      <span>© <?= date('Y') ?> <?= dr_t('contact.name') ?> · <a href="<?= h(dr_url('integritet')) ?>"<?= dr_attr('ui.privacy') ?>><?= dr_t('ui.privacy') ?></a></span>
      <span class="foot-andra"><?= dr_text('ui.otherCampings') ?>:
        <?php foreach ((array)dr_get('footer.links') as $i => $l): ?>
        <a href="<?= h($l['href']) ?>" target="_blank" rel="noopener"<?= dr_attr("footer.links.$i.label") ?>><?= dr_t("footer.links.$i.label") ?></a>
        <?php endforeach; ?>
      </span>
    </div>
  </div>
</footer>
<?php require __DIR__ . '/mobilbar.php'; ?>
<script src="<?= h(dr_asset('/assets/js/site.js')) ?>" defer></script>
<?php if (in_array('sok', dr_pages(), true)): ?><script src="<?= h(dr_asset('/assets/js/sok.js')) ?>" defer></script><?php endif; ?>
<?php // Påskägg på högtidssidorna (snö, fyrverkerier, kycklingar, blommor; assets/js/hogtidsfest.js). Inte i redigeringsläget,
// där man skriver text.
$fest = ['jul-nyar' => 'jul', 'pasklov' => 'pask', 'midsommar' => 'midsommar'][(string)($sida ?? $current ?? '')] ?? null;
if ($fest && !isset($_GET['edit'])): ?>
<script src="<?= h(dr_asset('/assets/js/hogtidsfest.js')) ?>" data-fest="<?= h($fest) ?>" defer></script>
<?php endif; ?>
