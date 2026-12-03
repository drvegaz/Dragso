<?php
// Avvikande öppettider den här veckan (dr_hours_exc), under de ordinarie tiderna i hours.php och i sidfoten.
// $excTag är rubrikens element (h3 i rutan, h3 i sidfoten).
$excTag ??= 'h3';
$exc = dr_hours_exc();
if ($exc['vecka']): ?>
<div class="hours-exc">
  <<?= $excTag ?>><?= h($exc['rubrik']) ?></<?= $excTag ?>>
  <?php foreach ($exc['vecka'] as $x): ?>
  <p class="hours-exc-titel"<?= dr_attr($x['titel']) ?>><?= dr_t($x['titel']) ?></p>
  <ul>
    <?php foreach ($x['dagar'] as $d): ?>
    <li><?= h($d['dag']) ?> <span class="num"<?= dr_attr($d['tid']) ?>><?= dr_t($d['tid']) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
</div>
<?php endif;
