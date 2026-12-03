<?php
// Modulen "oppettider" för webbplatsen: vilka öppettider som gäller en viss dag. Rena funktioner som läser innehållet
// (site.json eller en översättning) och inte skriver ut något, så att varje webbplats ritar tiderna som den vill.
//   require_once __DIR__ . '/../cms/modules/oppettider/tider.php';
//
// Ordningen: en publicerad avvikelse för dagen går före säsongen, och säsongen går före de ordinarie tiderna.
//   hours           ordinarie tider, gäller när ingen säsong gäller ("resten av året")
//   hoursSeasons    [{ id, title, from: 'MM-DD', to: 'MM-DD', groups: [{ title, rows }] }] – återkommer varje år;
//                   from > to går över nyår. Täcker flera säsonger samma dag gäller den som står först.
//   hoursExceptions [{ id, title, days: [{ date, time }], enabled, start, end, banner, bannerText }]

// Ligger datumet (Y-m-d) i perioden from–to (MM-DD, båda dagarna med)?
function oppet_i_period(string $from, string $to, string $date): bool {
  $md = substr($date, 5, 5);
  return $from <= $to ? ($md >= $from && $md <= $to) : ($md >= $from || $md <= $to);
}

// Index för säsongen som gäller datumet, eller null.
function oppet_sasong_index(array $site, string $date): ?int {
  foreach (array_values((array)($site['hoursSeasons'] ?? [])) as $i => $s) {
    if (is_array($s) && isset($s['from'], $s['to']) && oppet_i_period((string)$s['from'], (string)$s['to'], $date)) return $i;
  }
  return null;
}

// Grupperna som gäller datumet och sökvägen till dem i innehållet ('hoursSeasons.1.groups' eller 'hours'), så att
// webbplatsen kan märka texterna för redigeringsläget. ['path' => …, 'groups' => […], 'season' => index|null]
function oppet_grupper(array $site, string $date): array {
  $i = oppet_sasong_index($site, $date);
  if ($i !== null) return ['path' => "hoursSeasons.$i.groups", 'groups' => $site['hoursSeasons'][$i]['groups'], 'season' => $i];
  return ['path' => 'hours', 'groups' => (array)($site['hours'] ?? []), 'season' => null];
}

// Är avvikelsen publicerad vid tidpunkten? Tom start = direkt, tomt slut = midnatt efter sista dagen.
function oppet_publicerad(array $x, int $now): bool {
  if (empty($x['enabled']) || empty($x['days'])) return false;
  if (($x['start'] ?? '') !== '' && strtotime((string)$x['start']) > $now) return false;
  if (($x['end'] ?? '') !== '') return strtotime((string)$x['end']) > $now;
  $dates = array_column($x['days'], 'date');
  sort($dates);
  return strtotime(end($dates) . ' 00:00:00') + 86400 > $now;
}

// Den publicerade avvikelsen för datumet: ['index' => i, 'day' => j, 'time' => tid] eller null.
function oppet_avvikelse(array $site, string $date, int $now): ?array {
  foreach (array_values((array)($site['hoursExceptions'] ?? [])) as $i => $x) {
    if (!is_array($x) || !oppet_publicerad($x, $now)) continue;
    foreach ($x['days'] as $j => $d) if (($d['date'] ?? '') === $date) return ['index' => $i, 'day' => $j, 'time' => (string)$d['time']];
  }
  return null;
}

// Raden i en grupp som gäller veckodagen (1 = måndag … 7 = söndag), utifrån dagtexten på svenska:
// "Måndag–fredag", "Lördag och söndag", "Alla dagar". Ingen träff = den första raden. Svar: radens index.
function oppet_rad_for_dag(array $rows, int $weekday): int {
  $dagar = ['måndag' => 1, 'tisdag' => 2, 'onsdag' => 3, 'torsdag' => 4, 'fredag' => 5, 'lördag' => 6, 'söndag' => 7];
  foreach (array_values($rows) as $r => $row) {
    $t = mb_strtolower((string)($row[0] ?? ''));
    if (preg_match('/alla dagar|dagligen/u', $t)) return $r;
    preg_match_all('/måndag|tisdag|onsdag|torsdag|fredag|lördag|söndag/u', $t, $m);
    $d = array_map(fn($x) => $dagar[$x], $m[0]);
    if (!$d) continue;
    $hit = count($d) === 2 && preg_match('/[–-]/u', $t)
      ? ($d[0] <= $d[1] ? ($weekday >= $d[0] && $weekday <= $d[1]) : ($weekday >= $d[0] || $weekday <= $d[1]))
      : in_array($weekday, $d, true);
    if ($hit) return $r;
  }
  return 0;
}

// Dagens tid i en grupp (normalt den första, t.ex. receptionen): avvikelsen om det finns en, annars raden för
// veckodagen. $sv = innehållet på svenska (dagnamnen läses där), $site = innehållet på sidans språk.
function oppet_idag(array $site, array $sv, int $now, int $group = 0): string {
  $date = date('Y-m-d', $now);
  if ($x = oppet_avvikelse($site, $date, $now)) return $x['time'];
  $g = oppet_grupper($site, $date);
  $rows = $g['groups'][$group]['rows'] ?? [];
  if (!$rows) return '';
  $svRows = oppet_grupper($sv, $date)['groups'][$group]['rows'] ?? $rows;
  if (count($svRows) !== count($rows)) $svRows = $rows;
  return (string)($rows[oppet_rad_for_dag($svRows, (int)date('N', $now))][1] ?? '');
}

// Gruppens fasta namn (1.26): key, eller rubriken som namn (gemener, å/ä → a, ö → o, annat → -). Samma regel i
// page.php och editor.js (hoursKey).
function oppet_nyckel(array $g): string {
  if (isset($g['key']) && is_string($g['key']) && $g['key'] !== '') return $g['key'];
  $t = strtr(mb_strtolower((string)($g['title'] ?? '')), ['å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e', 'ü' => 'u']);
  return substr(trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-'), 0, 30) ?: 'grupp';
}

// Visas gruppen i sidfoten och på startsidan? (sidfot saknas = ja)
function oppet_i_sidfot(array $g): bool { return ($g['sidfot'] ?? true) !== false; }

// Är gruppen stängd just nu (tiderna visas inte)?
function oppet_stangd(array $g): bool { return ($g['stangt'] ?? false) === true; }

// Index för gruppen med nyckeln, eller null.
function oppet_grupp_index(array $groups, string $key): ?int {
  foreach (array_values($groups) as $i => $g) if (is_array($g) && oppet_nyckel($g) === $key) return $i;
  return null;
}
