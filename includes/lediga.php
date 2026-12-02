<?php
// Lediga datum per stugtyp, från bokningens egen kalender (boka.dragso.se, paxess TurBo2an).
// Det är inget officiellt API: samma anrop som bokningssidan gör när man väljer en stugtyp. Ett riktigt API är
// utlovat till mars 2027; byt då dr_lediga_hamta(). Samma lösning som på Hotell På Hörnet (leverantören OK 2026-12-01).
// Svaren sparas en timme i cms/storage/lediga/, så att leverantören får några få anrop i timmen oavsett antal
// besökare. Går anropet inte fram används sparat svar (högst ett dygn gammalt), annars visar kalendern "se bokningen".
declare(strict_types=1);

// Stugsidan (nyckeln i pages) → bokningens kategori. Husbåten bokas bara via telefon och har ingen kalender.
const DR_LEDIGA_POOLER = [
  'orlogsbyn' => 'ÖRLOGSBY', 'stugsviter' => 'STUGSVIT', 'varldsarvsbyn' => 'SS7', 'fiskebyn' => 'SS6',
  'skargardsbyn-4' => 'CS4', 'skargardsbyn-3' => 'CS3', 'strandstugan' => 'CS2', 'dragsostugan' => 'CS16', 'rum' => 'VHEM',
];
const DR_LEDIGA_MANADER = 12;           // så här långt fram (inklusive innevarande månad)
const DR_LEDIGA_URL = 'https://boka.dragso.se/api/pool/loadPoolCalendar';
const DR_LEDIGA_CACHE = __DIR__ . '/../cms/storage/lediga';

// Tillåtna månader som 'YYYY-MM', från innevarande.
function dr_lediga_manader(): array {
  $d = new DateTimeImmutable('first day of this month');
  $out = [];
  for ($i = 0; $i < DR_LEDIGA_MANADER; $i++) $out[] = $d->modify("+$i month")->format('Y-m');
  return $out;
}

// Bokningens svar för en kategori och månad: ['2027-07-01' => [antal lediga, pris per natt], …], eller null om det inte gick.
function dr_lediga_pool(string $pool, string $month): ?array {
  $file = DR_LEDIGA_CACHE . '/' . bin2hex($pool) . "-$month.json";   // ÖRLOGSBY har å, därför hex i filnamnet
  $age = is_file($file) ? time() - filemtime($file) : PHP_INT_MAX;
  if ($age < 3600) return json_decode((string)file_get_contents($file), true);
  $fresh = dr_lediga_hamta($pool, $month);
  if ($fresh !== null) {
    if (!is_dir(DR_LEDIGA_CACHE)) @mkdir(DR_LEDIGA_CACHE, 0775, true);
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, json_encode($fresh)) !== false) @rename($tmp, $file);
    return $fresh;
  }
  return $age < 86400 ? json_decode((string)file_get_contents($file), true) : null;
}

function dr_lediga_hamta(string $pool, string $month): ?array {
  $url = DR_LEDIGA_URL . '?' . http_build_query(['poolId' => $pool, 'startDate' => "$month-01"]);
  $ctx = stream_context_create(['http' => ['timeout' => 6, 'header' => "Accept: application/json\r\n", 'ignore_errors' => true]]);
  $raw = @file_get_contents($url, false, $ctx);
  $data = is_string($raw) ? json_decode($raw, true) : null;
  if (!is_array($data) || !is_array($data['calendarDays'] ?? null)) return null;
  $out = [];
  foreach ($data['calendarDays'] as $day) {
    $date = (string)($day['date'] ?? '');
    if (!str_starts_with($date, "$month-")) continue;   // utfyllnad som 0001-01-01
    $out[$date] = [max(0, (int)($day['count'] ?? 0)), max(0, (int)round((float)($day['price'] ?? 0)))];
  }
  return $out ?: null;
}

// Stugsidans månad: ['2027-07-01' => [antal lediga, pris per natt (0 = okänt)], …]. Passerade dagar tas bort. null = okänt.
function dr_lediga(string $cabin, string $month): ?array {
  $pool = DR_LEDIGA_POOLER[$cabin] ?? null;
  if (!$pool || !in_array($month, dr_lediga_manader(), true)) return null;
  $days = dr_lediga_pool($pool, $month);
  if ($days === null) return null;
  $today = date('Y-m-d');
  return array_filter($days, fn($date) => $date >= $today, ARRAY_FILTER_USE_KEY);
}
