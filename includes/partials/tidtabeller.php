<?php
// Tidtabellerna på sidan Skärgårdstrafiken (includes/textsida.php), ur Mer → Tidtabeller (includes/tidtabeller.php).
// En tabell per avsnitt: rubrik, perioden, introt, tiderna (hållplatserna i Dragsö i fetstil, som förut), priserna och
// texten under. Märkningen (KTK) m.fl. visas lite mindre. Ändras inte på sidan utan i CMS:et (data-cms-module).
require_once dirname(__DIR__) . '/tidtabeller.php';
$ttMark = fn(string $ruta) => preg_replace('/\(\s*([A-Za-z]{1,4})\s*\)/', '<small>($1)</small>', h($ruta));
foreach (tt_lista() as $ti => $t): $t_ = "tidtabeller.$ti"; $turer = (array)($t['turer'] ?? []); $priser = (array)($t['priser'] ?? []); ?>
<section class="avsnitt tidtabell" id="a-tt-<?= h((string)$t['id']) ?>" data-cms-module="tidtabeller">
  <?= dr_text("$t_.titel", 'h2') ?>
  <?php if (($p_ = tt_period($t)) !== ''): ?><p class="tidtabell-period"><?= h($p_) ?></p><?php endif; ?>
  <?php if (($t['intro'] ?? '') !== ''): ?><?= dr_text("$t_.intro", 'p', ' class="tidtabell-intro"') ?><?php endif; ?>
  <?php if ($turer && !empty($t['rader'])): ?>
  <div class="tabell"><table>
    <thead><tr><th scope="col"><?= dr_t("$t_.hallplats") ?></th><?php foreach ($turer as $k => $tur): ?><th scope="col"><?= dr_t("$t_.turer.$k.namn") ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ((array)$t['rader'] as $ri => $r): $stopp = dr_t("$t_.rader.$ri.stopp");
      $dragso = str_starts_with((string)($r['stopp'] ?? ''), 'Dragsö') && array_filter((array)($r['tider'] ?? []), fn($x) => preg_match('/\d[.:]\d\d/', (string)$x)); ?>
      <tr<?= $dragso ? ' class="fran-dragso"' : '' ?>><td><?= $stopp ?></td><?php foreach ($turer as $k => $_): ?><td><?= $ttMark((string)($r['tider'][$k] ?? '')) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?php if (count($priser) >= 2): ?>
  <div class="tabell tidtabell-priser"><table>
    <thead><tr><?php foreach ((array)$priser[0]['celler'] as $c => $_): ?><th scope="col"><?= dr_t("$t_.priser.0.celler.$c") ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach (array_slice($priser, 1, null, true) as $pi => $rad): ?>
      <tr><?php foreach ((array)$rad['celler'] as $c => $_): ?><td><?= dr_t("$t_.priser.$pi.celler.$c") ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <?php if (($t['text'] ?? '') !== ''): ?><div class="prose"><?= dr_body_html((string)dr_get("$t_.text")) ?></div><?php endif; ?>
</section>
<?php endforeach; ?>
