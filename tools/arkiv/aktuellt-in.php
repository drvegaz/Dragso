<?php
// Aktuellt på startsidan (Andreas 2026-12-07): en tom lista pages.start.aktuellt på sv, en och de, så att redigeringsläget
// visar + Lägg till där (modulen block kräver att listan finns). Ändrar inget annat. Stoppar utan att ändra något om
// listan redan finns eller om pages.start saknas.
//
//   php tools/arkiv/aktuellt-in.php <data-mapp> [<ut-data>]
declare(strict_types=1);
[$_, $in] = $argv + [null, null];
$out = $argv[2] ?? $in;
if (!$in) exit("Användning: php tools/arkiv/aktuellt-in.php <data-mapp> [<ut-data>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$filer = ['sv' => 'site', 'en' => 'site.en', 'de' => 'site.de'];
$data = [];
foreach ($filer as $l => $f) {
  $data[$l] = $read("$in/$f.json");
  if (!isset($data[$l]['pages']['start']) || !is_array($data[$l]['pages']['start'])) exit("pages.start saknas ($l), inget ändrat.\n");
  if (array_key_exists('aktuellt', $data[$l]['pages']['start'])) exit("pages.start.aktuellt finns redan ($l), inget ändrat.\n");
}
foreach ($filer as $l => $f) {
  $data[$l]['pages']['start']['aktuellt'] = [];
  file_put_contents("$out/$f.json", $enc($data[$l]));
  file_put_contents("$out/$f.js", $js($data[$l], $l === 'sv' ? '' : 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
}
echo "Aktuellt: tom lista inlagd på sv, en och de.\n";
