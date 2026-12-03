<?php
// Fast list längst ned i mobilen med Ring och Boka (ombyggnaden, fas 1), på sidorna i sidfotens grupper Bo hos oss
// och Upplev (de två första i footer.groups). Syns bara under 700 px (site.css .mobilbar), inte i redigeringsläget.
// Behöver $F (sidfotens texter på sidans språk, footer.php) och $current.
if (isset($_GET['edit'])) return;
$mbGrupper = array_slice((array)dr_get('footer.groups'), 0, 2);
$mbSidor = array_merge(...array_map(fn($g) => array_column((array)($g['items'] ?? []), 'page'), $mbGrupper ?: [[]]));
if (!in_array((string)($current ?? ''), $mbSidor, true)) return;
?>
<div class="mobilbar">
  <a class="btn btn-ljus" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= h($F['ring']) ?></a>
  <a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"><?= dr_t('ui.book') ?></a>
</div>
