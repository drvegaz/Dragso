<?php
// Öppettider (modulen oppettider), telefon och e-post i en ruta. Används på startsidan, Hitta hit och Kontakt.
// Visar tiderna som gäller i dag (säsongen eller de ordinarie, dr_hours_now()), veckans avvikelser och, under
// "Andra tider under året", övriga säsonger. $hoursUtanKontakt = true visar bara tiderna (Kontakt har telefon och e-post bredvid).
$hoursUtanKontakt ??= false;
$H = dr_hours_now();
$hoursTabell = function (string $path) {
  foreach ((array)dr_get($path) as $g => $group): ?>
  <?= dr_text("$path.$g.title", 'h3') ?>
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
  <?php if ($H['andra']): ?>
  <details class="hours-andra">
    <summary><?= h(dr_hours_sprak()['andra']) ?></summary>
    <?php foreach ($H['andra'] as $a): ?>
    <p class="hours-sasong"><?= $a['titel'] ? dr_text($a['titel'], 'b') . ' <span>' . h($a['period']) . '</span>' : '<b>' . h($a['period']) . '</b>' ?></p>
    <?php $hoursTabell($a['path']); ?>
    <?php endforeach; ?>
  </details>
  <?php endif; ?>
  </div>
  <?php if (!$hoursUtanKontakt): ?>
  <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a></p>
  <p><a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
  <?php endif; ?>
</div>
