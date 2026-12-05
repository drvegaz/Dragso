<?php
// Öppettidernas grupper på engelska och tyska (2026-12-04). Andreas delade "In- och utcheckning" i "Incheckning" och
// "Utcheckning" på testsidan; översättningarna var kvar från den gamla gruppen (Check-in 14:00) eller saknades. Skriptet går
// igenom alla texter i hours (gruppnamn och rader): en text vars översättning saknas eller är gjord från en annan svensk text
// får översättningen ur $ord nedan (som godkänd). site.<språk>.json → hours byggs om med samma ordning som den svenska.
// Texter som inte finns i $ord och saknar giltig översättning skrivs ut och står kvar på svenska.
//
//   php tools/oppettider-sprak-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/oppettider-sprak-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$ord = [
  'Incheckning' => ['en' => 'Check-in', 'de' => 'Check-in'],
  'Utcheckning' => ['en' => 'Check-out', 'de' => 'Check-out'],
  'Campingplats' => ['en' => 'Camping pitch', 'de' => 'Stellplatz'],
  'Stugor & Rum' => ['en' => 'Cabins & rooms', 'de' => 'Hütten & Zimmer'],
  'Stugor med köpt städning' => ['en' => 'Cabins with paid final cleaning', 'de' => 'Hütten mit gebuchter Endreinigung'],
];
// "från 15:00" och liknande: tiden med ordet framför översatt.
$tid = fn(string $sv, string $l) => preg_match('/^från (\d\d:\d\d)$/u', $sv, $m) ? ($l === 'en' ? "from $m[1]" : "ab $m[1]")
  : (preg_match('/^senast (\d\d:\d\d)$/u', $sv, $m) ? ($l === 'en' ? "by $m[1]" : "bis $m[1]")
  : (preg_match('/^[\d:–\- ]+$/u', $sv) ? $sv : null));

$sv = $read("$in/site.json");
$hours = (array)($sv['hours'] ?? []);
$texter = [];   // nyckel => svensk text
foreach ($hours as $g => $grupp) {
  $texter["hours.$g.title"] = (string)($grupp['title'] ?? '');
  foreach ((array)($grupp['rows'] ?? []) as $r => $rad) foreach ([0, 1] as $c) $texter["hours.$g.rows.$r.$c"] = (string)($rad[$c] ?? '');
}
$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $nya = 0; $kvar = [];
  $ut = [];
  foreach ($texter as $key => $svText) {
    $e = $store[$key] ?? null;
    $giltig = is_array($e) && isset($e['text']) && ($e['status'] ?? '') === 'approved' && ($e['source'] ?? null) === $svText;
    if (!$giltig) {
      $text = $ord[$svText][$l] ?? $tid($svText, $l);
      if ($text === null) { $kvar[] = "$key ($svText)"; $ut[$key] = $svText; continue; }
      $store[$key] = ['text' => $text, 'source' => $svText, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
      $nya++;
    }
    $ut[$key] = $store[$key]['text'];
  }
  // Gamla nycklar för rader som inte finns längre (t.ex. hours.1.rows.1.* från In- och utcheckning).
  foreach (array_keys($store) as $key) if (preg_match('/^hours\.\d+\./', $key) && !isset($texter[$key])) { unset($store[$key]); }
  $lh = [];
  foreach ($hours as $g => $grupp) {
    $x = $grupp; $x['title'] = $ut["hours.$g.title"];
    foreach ((array)($grupp['rows'] ?? []) as $r => $rad) $x['rows'][$r] = [$ut["hours.$g.rows.$r.0"], $ut["hours.$g.rows.$r.1"]];
    $lh[] = $x;
  }
  $site['hours'] = $lh;
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  if (!is_dir($out)) mkdir($out, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: $nya texter översatta" . ($kvar ? '; kvar på svenska: ' . implode(', ', $kvar) : '') . "\n";
}
