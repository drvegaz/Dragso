<?php
// Sommarprogrammet som schema på sidan Sommarprogram (includes/textsida.php): det som händer varje vecka, dag för dag,
// och händelserna med datum, månad för månad. Bara det som inte har varit; finns inget kvar visas ingenting (PDF-länken
// och texten står kvar). Data och regler: includes/handelser.php.
require_once dirname(__DIR__) . '/handelser.php';
$pT = handelser_texter();
$pS = dr_hours_sprak();
$pNu = handelser_nu()->format('Y-m-d');
$pAlla = array_map(fn($h) => handelser_med_tid($h, $pT), handelser_program());
$pTid = fn($a, $b) => [$a['start'] ?? 9999, $a['namn']] <=> [$b['start'] ?? 9999, $b['namn']];
$pKort = fn(string $d) => (int)substr($d, 8) . (cms_lang() === 'de' ? '. ' : ' ') . mb_substr($pS['man'][(int)substr($d, 5, 2) - 1], 0, 3);

$pVecka = array_values(array_filter($pAlla, fn($h) => $h['typ'] === 'vecka' && $h['to'] >= $pNu));
$pDatum = array_values(array_filter($pAlla, fn($h) => $h['typ'] === 'datum' && $h['datum'] >= $pNu));
usort($pDatum, fn($a, $b) => [$a['datum'], $a['start'] ?? 9999] <=> [$b['datum'], $b['start'] ?? 9999]);

// Den vanligaste perioden skrivs en gång under rubriken, andra perioder vid händelsen.
$pPerioder = array_count_values(array_map(fn($h) => $h['from'] . '|' . $h['to'], $pVecka));
arsort($pPerioder);
$pVanlig = (string)array_key_first($pPerioder);
$pPeriod = fn(string $from, string $to) => $pKort($from) . '–' . $pKort($to);
if ($pVecka || $pDatum): ?>
<section class="program" id="program">
  <?php if ($pVecka): [$vf, $vt] = explode('|', $pVanlig); ?>
  <div class="program-del">
    <h2><?= h($pT['vecka']) ?> <span><?= h($pPeriod($vf, $vt)) ?></span></h2>
    <div class="program-vecka">
      <?php foreach ([1, 2, 3, 4, 5, 6, 7] as $d): $dag = array_filter($pVecka, fn($h) => in_array($d, (array)$h['dagar'], true) && $h['tid'] !== '');
        usort($dag, $pTid); if (!$dag) continue; ?>
      <div class="program-dag">
        <h3><?= h(mb_convert_case($pS['dagar'][$d % 7], MB_CASE_TITLE)) ?></h3>
        <ol class="h-lista"><?php foreach ($dag as $h): ?>
          <li><span class="h-tid"><?= h($h['tidText']) ?></span><span class="h-text"><b><?= h((string)$h['namn']) ?></b><?= handelser_detaljer($h, $pT) ?>
            <?php if ($h['from'] . '|' . $h['to'] !== $pVanlig): ?><span class="h-meta"><?= h($pPeriod($h['from'], $h['to'])) ?></span><?php endif; ?></span></li>
        <?php endforeach; ?></ol>
      </div>
      <?php endforeach; ?>
    </div>
    <?php $hela = array_filter($pVecka, fn($h) => $h['tid'] === ''); if ($hela): ?>
    <ol class="h-lista program-hela"><?php foreach ($hela as $h): ?>
      <li><span class="h-tid"><?= h($pT['hela']) ?></span><span class="h-text"><b><?= h((string)$h['namn']) ?></b><?= handelser_detaljer($h, $pT) ?></span></li>
    <?php endforeach; ?></ol>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($pDatum): ?>
  <div class="program-del">
    <h2><?= h($pT['datum']) ?></h2>
    <?php foreach (array_unique(array_map(fn($h) => substr($h['datum'], 0, 7), $pDatum)) as $man): ?>
    <h3><?= h(mb_convert_case($pS['man'][(int)substr($man, 5) - 1], MB_CASE_TITLE)) ?></h3>
    <ol class="h-lista program-datum"><?php foreach ($pDatum as $h): if (!str_starts_with($h['datum'], $man)) continue; ?>
      <li><span class="h-tid"><span class="program-dagnamn"><?= h(mb_substr($pS['dagar'][(int)date('w', strtotime($h['datum']))], 0, 3)) ?> <?= h($pKort($h['datum'])) ?></span><?= h($h['tidText']) ?></span>
        <span class="h-text"><b><?= h((string)$h['namn']) ?></b><?= handelser_detaljer($h, $pT) ?></span></li>
    <?php endforeach; ?></ol>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>
