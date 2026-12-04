<?php
// Tabellen på sidan Platsstorlekar (includes/textsida.php), ur Mer → Platsstorlekar (includes/platsstorlekar.php,
// 2026-12-04). Sökrutan filtrerar raderna på platsnumret (assets/js/platsstorlekar.js). Ändras i CMS:et (data-cms-module).
require_once dirname(__DIR__) . '/platsstorlekar.php';
$psLista = dr_platsstorlekar();
if ($psLista):
  $S = dr_storlek_texter();
  $psVersion = (string)(dr_get('platsstorlekar.version') ?? '');
  $harS = (bool)array_filter($psLista, fn($x) => $x['s']);
  $harO = (bool)array_filter($psLista, fn($x) => $x['o']);
?>
<section class="avsnitt platsstorlekar" id="a-storlekar" data-cms-module="platsstorlekar">
  <h2><?= h($S['rubrik']) ?></h2>
  <p class="ps-not"><?= h($S['langdHjalp']) ?><?= $psVersion !== '' ? ' · ' . h(str_replace('{v}', $psVersion, $S['version'])) : '' ?></p>
  <p><a class="btn btn-boka" href="<?= h(dr_url('lediga-platser')) ?>"><?= h($S['ledigaLank']) ?></a></p>
  <label class="ps-sok"><?= h($S['sok']) ?><input type="search" inputmode="numeric" autocomplete="off" placeholder="612"></label>
  <p class="ps-ingen" role="status" hidden><?= h($S['ingen']) ?></p>
  <div class="tabell ps-tabell"><table>
    <thead><tr><th scope="col"><?= h($S['plats']) ?></th><th scope="col"><?= h($S['djup']) ?></th><th scope="col"><?= h($S['bredd']) ?></th></tr></thead>
    <tbody>
    <?php foreach ($psLista as $nr => $x): ?>
      <tr data-nr="<?= h((string)$nr) ?>"><th scope="row"><?= h((string)$nr) ?><?= $x['s'] ? '*' : '' ?></th><td><?= h($x['djup']) ?></td><td><?= h($x['bredd']) ?><?= $x['o'] ? '**' : '' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($harS): ?><p class="ps-not">* <?= h($S['sakerhet']) ?></p><?php endif; ?>
  <?php if ($harO): ?><p class="ps-not">** <?= h($S['oregelbunden']) ?></p><?php endif; ?>
</section>
<script src="<?= h(dr_asset('/assets/js/platsstorlekar.js')) ?>" defer></script>
<?php endif; ?>
