<?php
// Vägarna in till Uthyrning (2026-12-05, Claude Design): texterna på sv/en/de för
//  1. Upplev, rutan "Hyr i receptionen eller boka i förväg": rättad text om förbokning (bara hel dag; motorbåt och havskajak
//     senast dagen innan) och knappen "Se allt du kan hyra" (pages.aktiviteter.book.rent).
//  2. Startsidan, Över dagen: textlänken "Alla priser för uthyrning" (pages.start.day.rent) bredvid "Planera en dag".
//  3. Över dagen: samma textlänk efter "Alla aktiviteter" (pages.over-dagen.do.rent).
//  4. På plats: hyrrutan "Hyr kajak, SUP eller cykel" (pages.pa-plats.rent.title/text).
//  5. Inför ankomst (rutan på På plats): länken till Uthyrning heter "Motorbåt och havskajak: boka senast dagen innan".
//  6. Sidfoten: Uthyrning heter "Uthyrning och priser" (label på raden i gruppen Upplev).
// Översättningarna läggs in som godkända. Går att köra flera gånger.
//
//   php tools/uthyrning-lankar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/uthyrning-lankar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$sv = $read("$in/site.json");
// Index som beror på innehållet: länken till Uthyrning i Inför ankomst och raden i sidfoten.
$know = array_search('uthyrning', array_column((array)($sv['pages']['infor-ankomst']['know']['items'] ?? []), 'page'), true);
$fot = null;
foreach ((array)($sv['footer']['groups'] ?? []) as $g => $grp) {
  $r = array_search('uthyrning', array_column((array)($grp['items'] ?? []), 'page'), true);
  if ($r !== false) { $fot = [$g, $r]; break; }
}

$texter = [
  'pages.aktiviteter.book.text' => [
    'Hel dag på kajak, kanot, SUP, trampbåt och cykel kan förbokas. Några timmar hyr du i receptionen, i mån av plats. Motorbåt och havskajak bokas senast dagen innan. Friskvårdsbidraget fungerar via Epassi och Benefits.',
    'A full day of kayak, canoe, SUP, pedal boat and bike can be booked in advance. For a few hours, rent at reception, subject to availability. Motorboats and sea kayaks are booked no later than the day before. You can pay with your wellness allowance via Epassi and Benefits.',
    'Einen ganzen Tag mit Kajak, Kanu, SUP, Tretboot und Fahrrad können Sie vorab buchen. Für ein paar Stunden leihen Sie an der Rezeption, solange verfügbar. Motorboot und Seekajak spätestens am Vortag buchen. Das Gesundheitsbudget funktioniert über Epassi und Benefits.'],
  'pages.aktiviteter.book.rent' => ['Se allt du kan hyra', 'See everything you can rent', 'Alles zum Leihen ansehen'],
  'pages.start.day.rent' => ['Alla priser för uthyrning', 'All rental prices', 'Alle Verleihpreise'],
  'pages.over-dagen.do.rent' => ['Alla priser för uthyrning', 'All rental prices', 'Alle Verleihpreise'],
  'pages.pa-plats.rent.title' => ['Hyr kajak, SUP eller cykel', 'Rent a kayak, SUP or bike', 'Kajak, SUP oder Fahrrad leihen'],
  'pages.pa-plats.rent.text' => ['Kom till receptionen. Hel dag kan förbokas. Se alla priser.', 'Come to reception. A full day can be booked in advance. See all prices.', 'Kommen Sie zur Rezeption. Ein ganzer Tag ist vorab buchbar. Alle Preise ansehen.'],
];
if ($know !== false) $texter["pages.infor-ankomst.know.items.$know.label"] = ['Motorbåt och havskajak: boka senast dagen innan', 'Motorboat and sea kayak: book the day before', 'Motorboot und Seekajak: bis zum Vortag buchen'];
if ($fot) $texter["footer.groups.$fot[0].items.$fot[1].label"] = ['Uthyrning och priser', 'Rentals and prices', 'Verleih und Preise'];

$satt = function (array &$a, string $path, $v): void {
  $ref = &$a;
  foreach (explode('.', $path) as $k) { if (!isset($ref[$k]) || !is_array($ref[$k])) $ref[$k] ??= []; $ref = &$ref[$k]; }
  $ref = $v;
};
foreach ($texter as $path => [$s]) $satt($sv, $path, $s);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: " . count($texter) . " texter\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $k) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($texter as $path => $t) {
    $satt($site, $path, $t[$k]);
    $store[$path] = ['text' => $t[$k], 'source' => $t[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
