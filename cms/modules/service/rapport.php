<?php
// Modulen "service": rapporten för en genomförd rutin (2.1), som en sida att skriva ut eller spara som PDF i
// webbläsaren (Skriv ut → Spara som PDF). Visas för personalen (api.php?action=service_rapport) och i CMS:et
// (serviceadmin_rapport). $fil = adressen som filernas namn läggs till (foton och signatur).
declare(strict_types=1);

function service_rutin_rapport(int $korning, string $fil): never {
  $k = service_db_korning($korning);
  if (!$k) { http_response_code(404); exit('Rutinen finns inte.'); }
  $d = service_rutin_allt($k['rutin_id'], $k['datum']);
  $r = $d['rutin'];
  $svar = service_db_svar($k['id']);
  $f = service_rutin_forlopp($d['steg'], $svar);
  $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
  $tid = fn($iso) => $iso ? date('Y-m-d H:i', strtotime($iso)) : '';
  $bild = fn($f2, $alt, $klass = '') => $f2 ? '<img class="' . $klass . '" src="' . $e($fil . rawurlencode($f2)) . '" alt="' . $e($alt) . '">' : '';
  $status = ['pagar' => 'Inte signerad', 'klar' => 'Signerad', 'kontrollerad' => 'Signerad och kontrollerad'][$k['status']] ?? $k['status'];
  header('Content-Type: text/html; charset=utf-8');
  header('Cache-Control: private, no-store');
  header('X-Robots-Tag: noindex');
  ?><!DOCTYPE html>
<html lang="sv"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($r['namn'] . ' ' . $k['datum']) ?></title>
<style>
  body{font:14px/1.45 system-ui,-apple-system,'Segoe UI',sans-serif;color:#1C2320;max-width:820px;margin:0 auto;padding:24px}
  h1{font-size:22px;margin:0 0 4px} p{margin:0 0 6px}
  .meta{color:#5B635F}
  table{width:100%;border-collapse:collapse;margin:16px 0}
  th,td{text-align:left;vertical-align:top;border-bottom:1px solid #E2E0D8;padding:6px 8px}
  th{font-size:12px;color:#5B635F;font-weight:600}
  tr.rubrik td{font-weight:700;font-size:12px;letter-spacing:.4px;text-transform:uppercase;color:#5B635F;padding-top:14px}
  .avv{color:#9A330A;font-weight:600}
  .foto{width:120px;height:90px;object-fit:cover;border-radius:6px}
  .sig{height:80px;border-bottom:1px solid #1C2320}
  .rutor{display:flex;gap:32px;flex-wrap:wrap;margin-top:12px}
  .knapp{margin:0 0 16px;padding:8px 14px;font:inherit;font-weight:600;border:1px solid #1C2320;background:#fff;border-radius:8px;cursor:pointer}
  @media print{.knapp{display:none} body{padding:0}}
</style></head><body>
<button class="knapp" onclick="print()">Skriv ut eller spara som PDF</button>
<h1><?= $e($r['namn']) ?></h1>
<p class="meta"><?= $e(config()['site_name']) ?> · <?= $e($k['datum']) ?><?= $r['plats'] !== '' ? ' · ' . $e($r['plats']) : '' ?> · version <?= (int)($d['version']['nr'] ?? 0) ?></p>
<p><b><?= $e($status) ?></b> · <?= $f['klara'] ?> av <?= $f['totalt'] ?> steg<?= $f['avvikelser'] ? ' · <span class="avv">' . $f['avvikelser'] . ' avvikelse' . ($f['avvikelser'] > 1 ? 'r' : '') . '</span>' : '' ?></p>
<table><thead><tr><th>Steg</th><th>Svar</th><th>Av</th><th>Tid</th></tr></thead><tbody>
<?php foreach ($d['steg'] as $s):
  if ($s['typ'] === 'rubrik') { echo '<tr class="rubrik"><td colspan="4">' . $e($s['text']) . '</td></tr>'; continue; }
  $x = $svar[$s['id']] ?? null;
  $v = $x['varde'] ?? '';
  $ut = match (true) {
    $v === '' => $s['frivillig'] ?? false ? '–' : '<span class="avv">Inte gjort</span>',
    $s['typ'] === 'bock' => '✓ Gjort',
    $s['typ'] === 'janej' => $v === 'ja' ? 'Ja' : 'Nej',
    $s['typ'] === 'siffra' => $e($v . ($s['enhet'] ? ' ' . $s['enhet'] : '')) . (($s['min'] ?? null) !== null || ($s['max'] ?? null) !== null
      ? ' <span class="meta">(' . $e(($s['min'] ?? '…') . '–' . ($s['max'] ?? '…')) . ')</span>' : ''),
    $s['typ'] === 'foto' => $bild($v, $s['text'], 'foto'),
    default => nl2br($e($v)),
  };
  if ($x && $x['avvikelse']) $ut = '<span class="avv">' . $ut . ' · avvikelse</span>';
  if ($x && $x['arende_id']) $ut .= ' <span class="meta">(ärende #' . (int)$x['arende_id'] . ')</span>';
  ?><tr><td><?= $e($s['text']) ?></td><td><?= $ut ?></td><td><?= $e($x['av_namn'] ?? '') ?></td><td><?= $e($x ? $tid($x['tid']) : '') ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<div class="rutor">
  <?php if ($k['klar']): ?><div><p class="meta">Signerad av <?= $e($k['klar_namn']) ?>, <?= $e($tid($k['klar'])) ?></p><?= $bild($k['signatur'], 'Signatur', 'sig') ?></div><?php endif; ?>
  <?php if ($k['slutfoto']): ?><div><p class="meta">Foto när klart</p><?= $bild($k['slutfoto'], 'Foto när klart', 'foto') ?></div><?php endif; ?>
  <?php if ($k['kontroll']): ?><div><p class="meta">Kontrollerad av <?= $e($k['kontroll_namn']) ?>, <?= $e($tid($k['kontroll'])) ?></p><?= $k['kontroll_text'] !== '' ? '<p>' . nl2br($e($k['kontroll_text'])) . '</p>' : '' ?></div>
  <?php elseif ($r['kontroll'] && $k['status'] === 'klar'): ?><div><p class="meta">Väntar på kontrollsignering av ledningen.</p></div><?php endif; ?>
</div>
</body></html>
<?php
  exit;
}
