<?php
// Nästa båt mellan Dragsö och Karlskrona centrum (På plats, 2026-12-04). Tiderna räknas fram ur tidtabellerna
// (Mer → Tidtabeller, includes/tidtabeller.php): rutor märkta (KTK)/(TK) = från Dragsö till stan (rad 0),
// (KTD)/(TD) = från stan till Dragsö (rad 1), bara de turer som går den veckodagen och de tabeller som gäller datumet.
// assets/js/batar.js håller rutan aktuell i webbläsaren med dagarna som bat_dagar() ger.
declare(strict_types=1);
require_once __DIR__ . '/tidtabeller.php';

// Avgångarna (minuter efter midnatt, sorterade) i riktningen $rad (0 eller 1) ett visst datum, eller [] om inga båtar går.
function bat_avgangar(int $rad, string $datum): array {
  static $cache = [];
  return ($cache[$datum] ??= tt_avgangar(tt_lista(), $datum))[$rad];
}

function bat_hhmm(int $m): string {
  return sprintf('%02d.%02d', intdiv($m, 60), $m % 60);
}

// Nästa båt i riktningen: ['tid' => 'HH.MM', 'min' => minuter kvar, 'imorgon' => bool] eller null (inga båtar i dag eller i morgon).
function bat_nasta(int $rad, DateTimeImmutable $nu): ?array {
  $nuMin = (int)$nu->format('G') * 60 + (int)$nu->format('i');
  foreach (bat_avgangar($rad, $nu->format('Y-m-d')) as $m) if ($m >= $nuMin) return ['tid' => bat_hhmm($m), 'min' => $m - $nuMin, 'imorgon' => false];
  $imorgon = bat_avgangar($rad, $nu->modify('+1 day')->format('Y-m-d'));
  return $imorgon ? ['tid' => bat_hhmm($imorgon[0]), 'min' => null, 'imorgon' => true] : null;
}

// Avgångarna några dagar framåt för skriptet: { "Y-m-d": [[till stan], [till Dragsö]] }.
function bat_dagar(DateTimeImmutable $nu, int $antal = 3): array {
  $ut = [];
  for ($i = 0; $i < $antal; $i++) { $d = $nu->modify("+$i day")->format('Y-m-d'); $ut[$d] = [bat_avgangar(0, $d), bat_avgangar(1, $d)]; }
  return $ut;
}

// Går det båtar i dag (för båtrutan på På plats och Vanliga frågor)?
function bat_idag(string $datum): bool {
  return bat_avgangar(0, $datum) || bat_avgangar(1, $datum);
}
