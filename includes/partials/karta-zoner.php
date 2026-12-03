<?php
// Knappen Zoner nere till vänster på kartan (omradeskarta.php, lediga-platser.php). Fäller ut zonförklaringen och
// texten om zonerna från CMS:et (pages.omradeskarta.sections, går att ändra i redigeringsläget). Ingen JS (<details>).
// Kräver $T (includes/karta-sprak.php).
$zonText = (array)(dr_get('pages.omradeskarta.sections') ?? []);
?>
<details class="karta-zonknapp">
  <summary><span class="karta-zonprickar" aria-hidden="true"><span class="sok-dot z-gron"></span><span class="sok-dot z-bla"></span><span class="sok-dot z-lila"></span></span> <?= h($T['hitta']['zoner']) ?></summary>
  <div class="karta-zonruta">
    <ul class="karta-zoner" aria-label="<?= h($T['zonerAria']) ?>">
      <?php foreach ($T['zoner'] as $z => $namn): ?><li><span class="sok-dot z-<?= $z ?>" aria-hidden="true"></span><?= h($namn) ?></li><?php endforeach; ?>
    </ul>
    <?php foreach ($zonText as $i => $s): ?>
    <div class="prose karta-zontext"<?= dr_attr("pages.omradeskarta.sections.$i.body", true) ?> data-cms-links><?= dr_body_html((string)($s['body'] ?? '')) ?></div>
    <?php endforeach; ?>
  </div>
</details>
