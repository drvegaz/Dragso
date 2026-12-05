<?php
// Korten på Upplev utan egen bild får tomma image/imageAlt (2026-12-04): redigeraren byter bara bildfält som finns, så
// utan dem gick det inte att lägga till en bild på kortet (Andreas). Modulen aktiviteter gör samma sak för nya kort.
//
//   php tools/aktiviteter-bildfalt.php <data-mapp> [<ut-data>]
declare(strict_types=1);
[$_, $in] = $argv + [null, null];
$out = $argv[2] ?? $in;
if (!$in) exit("Användning: php tools/aktiviteter-bildfalt.php <data-mapp> [<ut-data>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
foreach (['' => '', 'en' => '.en', 'de' => '.de'] as $lang => $suf) {
  $f = "$in/site$suf.json";
  if (!is_file($f)) continue;
  $site = json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
  $n = 0;
  foreach (['top', 'all'] as $l) foreach ($site['pages']['aktiviteter'][$l]['items'] ?? [] as $i => $a) {
    if (array_key_exists('image', $a) && array_key_exists('imageAlt', $a)) continue;
    $site['pages']['aktiviteter'][$l]['items'][$i] = $a + ['image' => '', 'imageAlt' => ''];
    $n++;
  }
  file_put_contents("$out/site$suf.json", $enc($site));
  file_put_contents("$out/site$suf.js", $js($site, $lang ? 'window.SITE_LANG = ' . json_encode($lang) . ";\n" : ''));
  echo ($lang ?: 'sv') . ": $n kort fick bildfält\n";
}
