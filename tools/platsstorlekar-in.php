<?php
// Platsstorlekarna från Andreas PDF (assets/pdf/Platsstorlekar.pdf, VERSION 2025-06-21) till site.json → platsstorlekar
// (modulen platsstorlekar, 2026-12-04). Texten ur PDF:en ligger i tools/platsstorlekar.txt (pypdf). Rader som
// "757* 11,5 7,3" och "303* 10,1 5,2-3,4**" blir { nr, djup, bredd, sakerhet, oregelbunden }. Skriver över en befintlig
// lista bara med --ersatt (Andreas kan ha ändrat i CMS:et).
//
//   php tools/platsstorlekar-in.php <data-mapp> [<ut-data>] [--ersatt]
declare(strict_types=1);
$args = array_values(array_filter(array_slice($argv, 1), fn($a) => $a !== '--ersatt'));
$ersatt = in_array('--ersatt', $argv, true);
[$in, $out] = $args + [null, null];
$out ??= $in;
if (!$in) exit("Användning: php tools/platsstorlekar-in.php <data-mapp> [<ut-data>] [--ersatt]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;

$text = file_get_contents(__DIR__ . '/platsstorlekar.txt');
preg_match('/VERSION\s+(\S+)/', $text, $v);
$platser = []; $sett = [];
foreach (preg_split('/\R/', $text) as $rad) {
  if (!preg_match('/^\s*([A-Za-z]?\d+[A-Za-z]?)\s*(\*?)\s+(\d+(?:,\d+)?)(?:\s+([0-9,\/\- ]*?)\s*(\*\*)?)?\s*$/', $rad, $m)) continue;
  $nr = strtoupper($m[1]);
  if (isset($sett[$nr])) continue;
  $sett[$nr] = true;
  $platser[] = ['nr' => $nr, 'djup' => $m[3], 'bredd' => trim($m[4] ?? ''), 'sakerhet' => $m[2] === '*', 'oregelbunden' => !empty($m[5])];
}
$ps = ['version' => $v[1] ?? '', 'platser' => $platser];

foreach (['site.json' => '', 'site.en.json' => 'en', 'site.de.json' => 'de'] as $fil => $l) {
  if (!is_file("$in/$fil")) { echo ($l ?: 'sv') . ": finns inte, hoppar över\n"; continue; }
  $site = json_decode(file_get_contents("$in/$fil"), true, 512, JSON_THROW_ON_ERROR);
  if (isset($site['platsstorlekar']) && !$ersatt) { echo ($l ?: 'sv') . ": har redan platsstorlekar (" . count($site['platsstorlekar']['platser'] ?? []) . " platser), oförändrad\n"; continue; }
  $site['platsstorlekar'] = $ps;
  if (!is_dir($out)) mkdir($out, 0775, true);
  file_put_contents("$out/$fil", $enc($site));
  file_put_contents("$out/" . preg_replace('/\.json$/', '.js', $fil), $js($site, $l ? 'window.SITE_LANG = ' . json_encode($l) . ";\n" : ''));
  echo ($l ?: 'sv') . ": " . count($platser) . " platser (version {$ps['version']})\n";
}
