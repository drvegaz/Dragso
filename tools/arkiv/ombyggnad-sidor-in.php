<?php
// Ombyggnaden (PLAN-ombyggnad.md), fas 2: innehållet till de nya delarna av sidorna (startsidan, På plats, …).
// Lägger bara till fält som inte finns: det Andreas redan har ändrat rörs inte, och skriptet kan köras flera gånger.
// Texterna står på tre språk; engelska och tyska blir godkända översättningar (AI-utkast) i cms/storage/i18n/<språk>.json
// och site.<språk>.json. En översättning som redan finns för samma svenska text rörs inte.
//
//   php tools/ombyggnad-sidor-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/ombyggnad-sidor-in.php data cms/storage/i18n
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/ombyggnad-sidor-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");

$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// En text på tre språk: [svenska, engelska, tyska].
$T = fn(string $sv, string $en, string $de) => ['@t' => [$sv, $en, $de]];

// ---------- Innehållet: sökväg => värde (läggs bara in om sökvägen saknas) ----------
$nytt = require __DIR__ . '/ombyggnad-sidor.php';

// Värdet på ett språk (0 = sv, 1 = en, 2 = de), och översättningarna [nyckel => [text, svensk källa]].
$pa = function ($v, int $i, string $key, array &$tr) use (&$pa) {
  if (is_array($v) && isset($v['@t'])) { $tr[$key] = [$v['@t'][$i], $v['@t'][0]]; return $v['@t'][$i]; }
  if (!is_array($v)) return $v;
  $o = [];
  foreach ($v as $k => $x) $o[$k] = $pa($x, $i, "$key.$k", $tr);
  return $o;
};
$har = function (array $d, string $path): bool {
  foreach (explode('.', $path) as $k) { if (!is_array($d) || !array_key_exists($k, $d)) return false; $d = $d[$k]; }
  return true;
};
$satt = function (array &$d, string $path, $v): void {
  $ref = &$d;
  foreach (explode('.', $path) as $k) { if (!isset($ref[$k]) || !is_array($ref[$k])) $ref[$k] ??= []; $ref = &$ref[$k]; }
  $ref = $v;
};

$sv = $read("$in/site.json");
$lagda = [];
foreach ($nytt($T) as $path => $v) {
  if ($har($sv, $path)) continue;
  $tr = [];
  $satt($sv, $path, $pa($v, 0, $path, $tr));
  $lagda[] = $path;
}
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'sv: ' . count($lagda) . ' nya delar' . ($lagda ? ': ' . implode(', ', $lagda) : '') . "\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $i) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $nya = 0;
  foreach ($nytt($T) as $path => $v) {
    if (!in_array($path, $lagda, true) && $har($site, $path)) continue;
    $tr = [];
    $varde = $pa($v, $i, $path, $tr);
    foreach ($tr as $key => [$text, $source]) {
      $old = $store[$key] ?? null;
      if ($old && ($old['source'] ?? null) === $source && ($old['text'] ?? '') !== '') continue;
      $store[$key] = ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
      $nya++;
    }
    // Språkfilen får texterna ur översättningarna (en befintlig, kanske ändrad, översättning vinner).
    $byt = function ($x, string $key) use (&$byt, $store) {
      if (!is_array($x)) return isset($store[$key]) && is_string($x) ? $store[$key]['text'] : $x;
      foreach ($x as $k => $y) $x[$k] = $byt($y, "$key.$k");
      return $x;
    };
    $satt($site, $path, $byt($varde, $path));
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: $nya nya eller ändrade översättningar\n";
}
