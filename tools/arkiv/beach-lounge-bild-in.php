<?php
// Restaurang och butik: Beach Loungen får en riktig bild (Mattias 2026-12-07, bilder från Andreas) i stället för terrassen
// (shuffleboard.jpg), på sv, en och de, med bildtexten översatt. Avsnittet har id bkvuftbr. Stoppar utan att ändra något
// om avsnittet inte har terrassbilden kvar (t.ex. redan bytt, eller Andreas har valt en annan bild).
// Bilderna: assets/img/sidor/restaurang-butik/beach-lounge.jpg (och beach-lounge-2.jpg, bara i bildbiblioteket).
//
//   php tools/arkiv/beach-lounge-bild-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/beach-lounge-bild-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$filer = ['sv' => 'site', 'en' => 'site.en', 'de' => 'site.de'];
$data = array_map(fn($f) => $read("$in/$f.json"), $filer);
$store = ['en' => $read("$inI18n/en.json"), 'de' => $read("$inI18n/de.json")];

$ID = 'bkvuftbr';
$K = "pages.restaurang-butik.sections.@$ID.imageAlt";
$GAMMAL = 'assets/img/shuffleboard.jpg';
$NY = 'assets/img/sidor/restaurang-butik/beach-lounge.jpg';
$alt = [
  'sv' => 'Beach Loungens foodtruck på stranden, med solsegel och havet i bakgrunden',
  'en' => 'The Beach Lounge food truck on the beach, with sun sails and the sea behind',
  'de' => 'Der Foodtruck der Beach Lounge am Strand, mit Sonnensegeln und dem Meer im Hintergrund',
];
$index = [];
foreach ($data as $l => $d) {
  $i = null;
  foreach ((array)($d['pages']['restaurang-butik']['sections'] ?? []) as $n => $s) if (($s['id'] ?? '') === $ID) $i = $n;
  if ($i === null) exit("Beach Lounge-avsnittet ($ID) hittades inte ($l), inget ändrat.\n");
  if (($d['pages']['restaurang-butik']['sections'][$i]['image'] ?? '') !== $GAMMAL) exit("Avsnittet har inte terrassbilden kvar ($l), inget ändrat.\n");
  $index[$l] = $i;
}
if (!is_file(dirname(__DIR__, 2) . "/$NY")) exit("$NY saknas lokalt, inget ändrat.\n");

$tid = date('Y-m-d\TH:i:sP');
foreach ($data as $l => &$d) {
  $d['pages']['restaurang-butik']['sections'][$index[$l]]['image'] = $NY;
  $d['pages']['restaurang-butik']['sections'][$index[$l]]['imageAlt'] = $alt[$l];
}
unset($d);
foreach (['en', 'de'] as $l)
  $store[$l][$K] = ['text' => $alt[$l], 'source' => $alt['sv'], 'status' => 'approved', 'by' => $l === 'de' ? 'mattias (AI-utkast)' : 'mattias', 'at' => $tid];

foreach ($filer as $l => $f) {
  file_put_contents("$out/$f.json", $enc($data[$l]));
  file_put_contents("$out/$f.js", $js($data[$l], $l === 'sv' ? '' : 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
}
foreach (['en', 'de'] as $l) file_put_contents("$outI18n/$l.json", $enc($store[$l]));
echo "Beach Loungen: ny bild och bildtext på sv, en och de.\n";
