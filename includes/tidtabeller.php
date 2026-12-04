<?php
// Tidtabellerna för skärgårdsbåtarna (2026-12-04): Andreas egna tabeller, gjorda ur Blekingetrafikens, i CMS:et under
// Mer → Tidtabeller (cms/site/modules/tidtabeller/). Visas på sidan Skärgårdstrafiken (includes/partials/tidtabeller.php),
// och "Nästa båt" på På plats räknas fram ur dem (includes/batar.php). site.json → tidtabeller, en lista:
//   id, titel, from, to (Y-m-d, perioden då tabellen gäller), intro, hallplats (rubriken över hållplatserna), text
//   turer   [{ id, namn, dagar: 'alla' | 'mf' (måndag–fredag) | 'helg' (lördag–söndag) }]
//   rader   [{ id, stopp, tider: [en ruta per tur] }]   rutan är fri text: "09.30", "09.30 (KTD)", "–"
//   priser  [{ id, celler: [...] }]                     första raden är rubriken (Biljettyp | Vuxen | …)
// Märkningen i rutorna styr Nästa båt: (KTK) eller (TK) = båten går från Dragsö till stan vid den tiden,
// (KTD) eller (TD) = båten går från stan till Dragsö. Rutor utan märkning är bara tabell.
declare(strict_types=1);

const TT_MARK_TILL_STAN = ['KTK', 'TK'];
const TT_MARK_TILL_DRAGSO = ['KTD', 'TD'];

function tt_lista(): array {
  return array_values(array_filter((array)(dr_get('tidtabeller') ?? []), 'is_array'));
}

// Gäller tabellen datumet (Y-m-d)?
function tt_galler(array $t, string $datum): bool {
  return ($t['from'] ?? '') !== '' && $datum >= $t['from'] && $datum <= ($t['to'] ?? '');
}

// Går turen veckodagen (1 = måndag … 7 = söndag)?
function tt_tur_gar(array $tur, int $veckodag): bool {
  return match ($tur['dagar'] ?? 'alla') { 'mf' => $veckodag <= 5, 'helg' => $veckodag >= 6, default => true };
}

// Tiden och märkningen i en ruta: [minuter efter midnatt, 0 (till stan) | 1 (till Dragsö)] eller null.
function tt_ruta(string $ruta): ?array {
  if (!preg_match('/(\d{1,2})[.:](\d{2})\s*\(\s*([A-Z]{2,3})\s*\)/', $ruta, $m)) return null;
  $rad = in_array($m[3], TT_MARK_TILL_STAN, true) ? 0 : (in_array($m[3], TT_MARK_TILL_DRAGSO, true) ? 1 : null);
  return $rad === null ? null : [(int)$m[1] * 60 + (int)$m[2], $rad];
}

// Avgångarna ett datum: [[minuter till stan], [minuter till Dragsö]], sorterade och unika.
function tt_avgangar(array $tabeller, string $datum): array {
  $ut = [[], []];
  $vd = (int)date('N', strtotime($datum));
  foreach ($tabeller as $t) {
    if (!tt_galler($t, $datum)) continue;
    foreach ((array)($t['turer'] ?? []) as $k => $tur) {
      if (!tt_tur_gar((array)$tur, $vd)) continue;
      foreach ((array)($t['rader'] ?? []) as $r) {
        $x = tt_ruta((string)($r['tider'][$k] ?? ''));
        if ($x) $ut[$x[1]][] = $x[0];
      }
    }
  }
  foreach ($ut as &$l) { $l = array_values(array_unique($l)); sort($l); }
  return $ut;
}

// "22 juni–16 augusti 2026" på sidans språk.
function tt_period(array $t): string {
  if (($t['from'] ?? '') === '' || ($t['to'] ?? '') === '') return '';
  $man = dr_hours_sprak()['man'];
  $de = cms_lang() === 'de';
  [$f, $s] = [strtotime($t['from']), strtotime($t['to'])];
  $dag = fn(int $d) => date('j', $d) . ($de ? '. ' : ' ') . $man[(int)date('n', $d) - 1];
  $forsta = date('Y', $f) === date('Y', $s) ? $dag($f) : $dag($f) . ' ' . date('Y', $f);
  if (date('Y-m', $f) === date('Y-m', $s)) $forsta = date('j', $f) . ($de ? '.' : '');
  return $forsta . '–' . $dag($s) . ' ' . date('Y', $s);
}
