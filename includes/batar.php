<?php
// Nästa båt mellan Dragsö och Karlskrona centrum (På plats, 2026-12-04). Tiderna står i pages.pa-plats.boat:
//   from/to   perioden (MM-DD) då båtarna går
//   rows      [[rubrik, tider]]: rad 0 = från Dragsö till stan, rad 1 = från stan till Dragsö. Tiderna med mellanslag,
//             HH.MM eller HH:MM; * efter en tid = bara måndag–fredag (t.ex. 17.15*)
//   extra     { from, to, rows } – extra turer vissa dagar (Skärgårdsfesten), läggs till samma rader
// assets/js/batar.js räknar på samma sätt i webbläsaren och uppdaterar rutan medan sidan är öppen.
declare(strict_types=1);

// Gäller perioden MM-DD–MM-DD datumet (Y-m-d)? Perioden kan gå över nyår.
function bat_i_period(string $from, string $to, string $datum): bool {
  $md = substr($datum, 5);
  return $from <= $to ? ($md >= $from && $md <= $to) : ($md >= $from || $md <= $to);
}

// Avgångarna (minuter efter midnatt, sorterade) i riktningen $rad (0 eller 1) ett visst datum, eller [] om inga båtar går.
function bat_avgangar(array $bat, int $rad, string $datum): array {
  if (!isset($bat['from'], $bat['to']) || !bat_i_period((string)$bat['from'], (string)$bat['to'], $datum)) return [];
  $vardag = (int)date('N', strtotime($datum)) <= 5;
  $text = (string)($bat['rows'][$rad][1] ?? '');
  $ex = (array)($bat['extra'] ?? []);
  if (isset($ex['from'], $ex['to']) && bat_i_period((string)$ex['from'], (string)$ex['to'], $datum)) $text .= ' ' . (string)($ex['rows'][$rad][1] ?? '');
  $ut = [];
  foreach (preg_split('/\s+/', trim($text)) as $t) {
    if (!preg_match('/^(\d{1,2})[.:](\d{2})(\*?)$/', $t, $m)) continue;
    if ($m[3] === '*' && !$vardag) continue;
    $ut[] = (int)$m[1] * 60 + (int)$m[2];
  }
  sort($ut);
  return array_values(array_unique($ut));
}

// Nästa båt i riktningen: ['tid' => 'HH.MM', 'min' => minuter kvar, 'imorgon' => bool] eller null (inga båtar i dag eller i morgon).
function bat_nasta(array $bat, int $rad, DateTimeImmutable $nu): ?array {
  $idag = $nu->format('Y-m-d');
  $nuMin = (int)$nu->format('G') * 60 + (int)$nu->format('i');
  foreach (bat_avgangar($bat, $rad, $idag) as $m) if ($m >= $nuMin) return ['tid' => sprintf('%02d.%02d', intdiv($m, 60), $m % 60), 'min' => $m - $nuMin, 'imorgon' => false];
  $imorgon = bat_avgangar($bat, $rad, $nu->modify('+1 day')->format('Y-m-d'));
  return $imorgon ? ['tid' => sprintf('%02d.%02d', intdiv($imorgon[0], 60), $imorgon[0] % 60), 'min' => null, 'imorgon' => true] : null;
}
