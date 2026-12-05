<?php
// På plats (2026-12-04, Mattias): genvägen Upplev (aktiviteter) först, före Wifi. Flyttar den i pages.pa-plats.shortcuts
// på sv/en/de och flyttar översättningsnycklarna (pages.pa-plats.shortcuts.N.…) med, så att varje text följer sin genväg.
// Rör inget om Upplev redan är först. Kör efter tools/paplats-upplev-in.php.
//
//   php tools/paplats-upplev-forst.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/paplats-upplev-forst.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$sv = $read("$in/site.json");
$lista = array_values((array)($sv['pages']['pa-plats']['shortcuts'] ?? []));
$fran = null;
foreach ($lista as $i => $s) if (($s['page'] ?? '') === 'aktiviteter') { $fran = $i; break; }
if ($fran === null) exit("Ingen genväg till aktiviteter. Kör tools/paplats-upplev-in.php först. Inget gjort.\n");
if ($fran === 0) exit("Upplev är redan först. Inget gjort.\n");
// Ny ordning: gammalt index för varje ny plats.
$ordning = array_merge([$fran], array_values(array_diff(array_keys($lista), [$fran])));
$flytta = fn(array $l) => array_map(fn($gammal) => $l[$gammal], $ordning);

$sv['pages']['pa-plats']['shortcuts'] = $flytta($lista);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar\n";
$ny = array_flip($ordning);   // gammalt index → nytt
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $site['pages']['pa-plats']['shortcuts'] = $flytta(array_values((array)$site['pages']['pa-plats']['shortcuts']));
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $nyStore = [];
  foreach ($store as $k => $v) {
    if (preg_match('/^pages\.pa-plats\.shortcuts\.(\d+)\.(.+)$/', (string)$k, $m) && isset($ny[(int)$m[1]])) $k = 'pages.pa-plats.shortcuts.' . $ny[(int)$m[1]] . '.' . $m[2];
    $nyStore[$k] = $v;
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($nyStore));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
