<?php
// Startsidans överrad i tre rader, som Andreas vill ha den (Mattias 2026-12-05): ★★★★ / Dragsö Camping & Stugby / Karlskrona.
// Stjärnorna står i mallen (index.php); texten får "Dragsö" först och radbrytning i stället för " · ". sv, en, de;
// översättningarna läggs in som godkända med den nya svenska texten som källa. Kan köras flera gånger.
//
//   php tools/arkiv/hero-eyebrow-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/hero-eyebrow-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

const NYCKEL = 'pages.start.hero.eyebrow';
$ny = [
  'sv' => "Dragsö Camping & Stugby\nKarlskrona",
  'en' => "Dragsö Camping & Cabins\nKarlskrona",
  'de' => "Dragsö Camping & Hüttendorf\nKarlskrona",
];

$sv = $read("$in/site.json");
$sv['pages']['start']['hero']['eyebrow'] = $ny['sv'];
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv klar\n";

$tid = date('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $lang) {
  if (!is_file("$in/site.$lang.json")) continue;
  $site = $read("$in/site.$lang.json");
  $site['pages']['start']['hero']['eyebrow'] = $ny[$lang];
  $store = is_file("$inI18n/$lang.json") ? $read("$inI18n/$lang.json") : [];
  $by = $lang === 'de' ? 'mattias (AI-utkast)' : 'mattias';
  $store[NYCKEL] = ['text' => $ny[$lang], 'source' => $ny['sv'], 'status' => 'approved', 'by' => $by, 'at' => $tid];
  file_put_contents("$out/site.$lang.json", $enc($site));
  file_put_contents("$out/site.$lang.js", $js($site, 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  file_put_contents("$outI18n/$lang.json", $enc($store));
  echo "$lang klar\n";
}
