<?php
// Flyttar högtiderna in i innehållet en gång (modulen hogtider, cms-core 1.22, 2026-12-03): Jul & nyår och Halloweek
// (som stod som DR_JUL och DR_HALLOWEEK i includes/site.php) och Påsklov. Namnen på engelska och tyska blir godkända
// översättningar (cms/storage/i18n/<språk>.json) och hamnar i site.<språk>.json. Rör inget om "hogtider" redan finns.
//
//   php tools/hogtider-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/hogtider-in.php data cms/storage/i18n
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/hogtider-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");

$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$sv = $read("$in/site.json");
if (isset($sv['hogtider'])) exit("Högtiderna finns redan i innehållet. Inget gjort.\n");

$h = fn($id, $namn, $ikon, $sida, $url, $typ, $from, $to, $fore, $efter) =>
  ['id' => $id, 'namn' => $namn, 'ikon' => $ikon, 'sida' => $sida, 'url' => $url, 'typ' => $typ, 'from' => $from, 'to' => $to, 'fore' => $fore, 'efter' => $efter, 'aktiv' => true];
$lista = [
  $h('jul', 'Jul & nyår', '🎄', 'jul-nyar', '', 'datum', '11-01', '12-31', 0, 0),
  $h('halloweek', 'Halloweek', '🎃', '', 'https://halloweek.se/', 'datum', '09-01', '11-07', 0, 0),
  $h('pask', 'Påsklov', '🐣', 'pasklov', '', 'pask', '', '', 14, 1),
];
// Namnen på de andra språken: jul som DR_JUL hade dem, Halloweek är ett namn, påsklov = sidans titel om den finns.
$namn = ['en' => ['jul' => 'Christmas & New Year', 'halloweek' => 'Halloweek', 'pask' => 'Easter'],
  'de' => ['jul' => 'Weihnachten & Silvester', 'halloweek' => 'Halloweek', 'pask' => 'Ostern']];

$sv['hogtider'] = $lista;
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'Innehållet: ' . count($lista) . " högtider\n";

$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $tr = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $sidtitel = trim((string)($site['pages']['pasklov']['title'] ?? ''));
  if ($sidtitel !== '' && $sidtitel !== ($sv['pages']['pasklov']['title'] ?? '')) $namn[$l]['pask'] = $sidtitel;
  $ll = $lista;
  foreach ($ll as $i => $x) {
    $text = $namn[$l][$x['id']];
    $tr["hogtider.@{$x['id']}.namn"] = ['text' => $text, 'source' => $x['namn'], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    $ll[$i]['namn'] = $text;
  }
  $site['hogtider'] = $ll;
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($tr));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: " . implode(', ', array_column($ll, 'namn')) . "\n";
}
