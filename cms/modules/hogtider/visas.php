<?php
// Modulen "hogtider" för webbplatsen: vilka högtider (jul, påsk, Halloween …) som gäller en viss dag. Rena funktioner
// som läser innehållet och inte skriver ut något; webbplatsen bestämmer själv hur menyn och sidan ser ut.
//   require_once __DIR__ . '/../cms/modules/hogtider/visas.php';
//
// site.json → hogtider: [{ id, namn, ikon, sida, url, typ, from, to, fore, efter, aktiv }]
//   namn   texten i menyn (översätts)              ikon  en emoji före namnet, eller ''
//   sida   sidans namn (filnamnet utan .php) eller '' url   en extern adress i stället för en sida, eller ''
//   typ    'datum': from–to ('MM-DD', samma datum varje år, from > to går över nyår)
//          'pask':  fore dagar före påskdagen till efter dagar efter den (påsken flyttar varje år)
//   aktiv  false = visas aldrig i menyn
// Under perioden visas högtiden i menyn. Utanför den finns sidan kvar (för Google och gamla länkar) men syns inte i
// menyn, och webbplatsen kan visa när den är tillbaka (hogtid_nasta).

// Påskdagen ett år (gregoriansk kalender, "anonymous Gregorian algorithm"), som 'Y-m-d'.
function hogtid_paskdag(int $y): string {
  $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4;
  $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3); $h = (19 * $a + $b - $d - $g + 15) % 30;
  $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
  $month = intdiv($h + $l - 7 * $m + 114, 31); $day = (($h + $l - 7 * $m + 114) % 31) + 1;
  return sprintf('%04d-%02d-%02d', $y, $month, $day);
}

// Perioden som börjar år $y: ['Y-m-d', 'Y-m-d'] (båda dagarna med).
function hogtid_period(array $h, int $y): array {
  if (($h['typ'] ?? '') === 'pask') {
    $p = new DateTimeImmutable(hogtid_paskdag($y));
    return [$p->modify('-' . (int)$h['fore'] . ' days')->format('Y-m-d'), $p->modify('+' . (int)$h['efter'] . ' days')->format('Y-m-d')];
  }
  return ["$y-{$h['from']}", ($h['from'] <= $h['to'] ? $y : $y + 1) . "-{$h['to']}"];
}

// Gäller högtiden datumet (Y-m-d)? Inaktiva högtider gäller aldrig.
function hogtid_galler(array $h, string $date): bool {
  if (empty($h['aktiv'])) return false;
  $y = (int)substr($date, 0, 4);
  foreach ([$y - 1, $y] as $year) {
    [$from, $to] = hogtid_period($h, $year);
    if ($date >= $from && $date <= $to) return true;
  }
  return false;
}

// Nästa gång högtiden börjar efter datumet: ['Y-m-d', 'Y-m-d'] eller null (inaktiv).
function hogtid_nasta(array $h, string $date): ?array {
  if (empty($h['aktiv'])) return null;
  $y = (int)substr($date, 0, 4);
  foreach ([$y, $y + 1, $y + 2] as $year) {
    $p = hogtid_period($h, $year);
    if ($p[0] > $date) return $p;
  }
  return null;
}

// Högtiderna som gäller datumet, i listans ordning (för menyn).
function hogtider_nu(array $site, string $date): array {
  return array_values(array_filter((array)($site['hogtider'] ?? []), fn($h) => is_array($h) && hogtid_galler($h, $date)));
}

// Högtiden som sidan hör till, eller null: ['index' => i, 'hogtid' => […]].
function hogtid_for_sida(array $site, string $page): ?array {
  foreach (array_values((array)($site['hogtider'] ?? [])) as $i => $h) {
    if (is_array($h) && ($h['sida'] ?? '') !== '' && $h['sida'] === $page) return ['index' => $i, 'hogtid' => $h];
  }
  return null;
}
