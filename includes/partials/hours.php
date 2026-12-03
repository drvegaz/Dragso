<?php
// Öppettider (modulen oppettider), telefon och e-post i en ruta. Används på startsidan, Hitta hit och Kontakt.
// Visar tiderna som gäller i dag (säsongen eller de ordinarie, dr_hours_now()), veckans avvikelser och, under
// "Andra tider under året", övriga säsonger. $hoursUtanKontakt = true visar bara tiderna (Kontakt har telefon och e-post bredvid).
// $hoursVilka: 'sidfot' (grupperna som visas i sidfoten och på startsidan), 'alla' eller en grupps namn (dr_hours_grupper).
// En grupp som är stängd just nu visar texten om det i stället för tiderna (under "Andra tider" visas tiderna).
$hoursUtanKontakt ??= false;
$hoursVilka ??= 'sidfot';
$hoursUtanGruppnamn ??= false;   // en enda grupp under avsnittets egen rubrik: gruppens rubrik behövs inte
$H = dr_hours_now();
$hoursTabell = function (string $path, bool $nu = true) use ($hoursVilka, $hoursUtanGruppnamn) {
  foreach (dr_hours_grupper($path, $hoursVilka) as $g => $group): ?>
  <?= $hoursUtanGruppnamn ? '' : dr_text("$path.$g.title", 'h3') ?>
  <?php if ($nu && oppet_stangd($group)): ?>
  <p class="hours-stangt"><?= dr_hours_stangt("$path.$g") ?></p>
  <?php continue; endif; ?>
  <table>
    <?php foreach ($group['rows'] as $r => $row): ?>
    <tr><td<?= dr_attr("$path.$g.rows.$r.0") ?>><?= dr_t("$path.$g.rows.$r.0") ?></td><td<?= dr_attr("$path.$g.rows.$r.1") ?>><?= dr_t("$path.$g.rows.$r.1") ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php endforeach;
};
?>
<div class="hours">
  <div class="hours-tider" data-cms-module="oppettider"><?php // tiderna ändras under Öppettider i CMS:et, inte här (cms-core 1.23) ?>
  <?php if (isset($H['titel'])): ?>
  <p class="hours-sasong"><?= dr_text($H['titel'], 'b') ?> <span><?= h($H['period']) ?></span></p>
  <?php endif; ?>
  <?php $hoursTabell($H['path']); ?>
  <?php require __DIR__ . '/hours-exc.php'; ?>
  <?php if (array_filter($H['andra'], fn($a) => dr_hours_grupper($a['path'], $hoursVilka))): ?>
  <details class="hours-andra">
    <summary><?= h(dr_hours_sprak()['andra']) ?></summary>
    <?php foreach ($H['andra'] as $a): if (!dr_hours_grupper($a['path'], $hoursVilka)) continue; ?>
    <p class="hours-sasong"><?= $a['titel'] ? dr_text($a['titel'], 'b') . ' <span>' . h($a['period']) . '</span>' : '<b>' . h($a['period']) . '</b>' ?></p>
    <?php $hoursTabell($a['path'], false); ?>
    <?php endforeach; ?>
  </details>
  <?php endif; ?>
  </div>
  <?php if (!$hoursUtanKontakt): ?>
  <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a></p>
  <p><a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
  <?php endif; ?>
</div>
<?php unset($hoursVilka, $hoursUtanGruppnamn); ?>
