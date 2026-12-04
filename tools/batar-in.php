<?php
// Båttiderna på På plats (pages.pa-plats.boat) för "Nästa båt" (2026-12-04): alla korta turer mellan Dragsö och
// Karlskrona centrum, utlästa ur Skärgårdstrafikens tidtabeller på sidan Skärgårdstrafiken (sommaren 2026):
//   KTK = kort tur Dragsö → centrum (tiden vid "Dragsö Ankomst rundtur"), KTD = kort tur centrum → Dragsö (avgång centrum).
//   Hop-on Hop-off, Aspö kastell och Nättraby. Nättrabys tur 4 går bara mån–fre (märkt *).
//   extra = Skärgårdsfesten 29/7–1/8: turer var halvtimme på kvällen (TK/TD).
// rows: [[rubrik, tider]], tiderna med mellanslag, * = bara måndag–fredag. Andreas byter tiderna varje år i CMS:et.
// next: texterna i rutan Nästa båt. Skriver över boat.rows och lägger till extra och next (sv/en/de, översättningarna som
// godkända AI-utkast). Rörs inte om boat.extra redan finns.
//
//   php tools/batar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/batar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$T = fn(string $sv, string $en, string $de) => ['@t' => [$sv, $en, $de]];
$tider = fn(string $t) => $T($t, $t, $t);

$tillStan = $T('Från Dragsö till stan', 'From Dragsö to town', 'Von Dragsö in die Stadt');
$tillDragso = $T('Från stan till Dragsö', 'From town to Dragsö', 'Von der Stadt nach Dragsö');
$nytt = [
  'rows' => [
    [$tillStan, $tider('10.30 11.00 11.35 11.40 12.35 13.05 13.15 14.40 15.30 15.45 15.50 17.00 17.15* 17.35')],
    [$tillDragso, $tider('08.40 09.30 10.20 10.45 11.10 12.00 12.30 13.40 13.55 14.30 14.50 15.45 16.00')],
  ],
  'text' => $T('Korta turen mellan Dragsö och Karlskrona centrum kostar 32 kr för vuxen. * = bara måndag–fredag.',
    'The short trip between Dragsö and central Karlskrona costs SEK 32 for adults. * = Monday–Friday only.',
    'Die kurze Fahrt zwischen Dragsö und dem Zentrum von Karlskrona kostet 32 SEK für Erwachsene. * = nur Montag–Freitag.'),
  'extra' => ['from' => '07-29', 'to' => '08-01',
    'title' => $T('Skärgårdsfesten: extra turer på kvällen', 'Archipelago festival: extra evening trips', 'Schärenfest: zusätzliche Abendfahrten'),
    'rows' => [
      [$tillStan, $tider('17.40 18.10 18.40 19.10 19.40 20.10 20.40 21.10 21.40')],
      [$tillDragso, $tider('18.00 18.30 19.00 19.30 20.00 20.30 21.00 21.30')],
    ]],
  'next' => [
    'title' => $T('Nästa båt', 'Next boat', 'Nächstes Boot'),
    'label' => $T('Till stan', 'To town', 'In die Stadt'),
    'sub' => $T('Till Dragsö', 'To Dragsö', 'Nach Dragsö'),
    'lead' => $T('från bryggan på Dragsö', 'from the jetty on Dragsö', 'vom Steg auf Dragsö'),
    'intro' => $T('från Karlskrona centrum', 'from central Karlskrona', 'vom Zentrum von Karlskrona'),
    'text' => $T('om {min} min', 'in {min} min', 'in {min} Min.'),
    'note' => $T('Inga fler båtar i dag. Första i morgon: {tid}.', 'No more boats today. First tomorrow: {tid}.', 'Heute keine Boote mehr. Erstes morgen: {tid}.'),
  ],
];
$pa = function ($v, int $i, string $key, array &$tr) use (&$pa) {
  if (is_array($v) && isset($v['@t'])) { $tr[$key] = [$v['@t'][$i], $v['@t'][0]]; return $v['@t'][$i]; }
  if (!is_array($v)) return $v;
  $o = [];
  foreach ($v as $k => $x) $o[$k] = $pa($x, $i, "$key.$k", $tr);
  return $o;
};
$sv = $read("$in/site.json");
if (isset($sv['pages']['pa-plats']['boat']['extra'])) exit("Båttiderna är redan inlagda.\n");
$tr = [];
foreach ($nytt as $k => $v) $sv['pages']['pa-plats']['boat'][$k] = $pa($v, 0, "pages.pa-plats.boat.$k", $tr);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: båttiderna inlagda\n";
$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $li) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach (array_keys($store) as $k) if (str_starts_with($k, 'pages.pa-plats.boat.rows.')) unset($store[$k]);
  $tr = [];
  foreach ($nytt as $k => $v) $site['pages']['pa-plats']['boat'][$k] = $pa($v, $li, "pages.pa-plats.boat.$k", $tr);
  foreach ($tr as $k => [$text, $source]) $store[$k] = ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: " . count($tr) . " texter\n";
}
