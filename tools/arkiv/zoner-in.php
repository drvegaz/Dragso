<?php
// Bo hos oss, campingdelen (Andreas 2026-12-04). Skriptet gör fyra saker i innehållet, på sv/en/de:
//  1. Röd zon först i pages.camping.zones.list (Bo hos oss och Camping). Översättningsnycklarna (…list.<n>.*) flyttas med.
//  2. Raden Tältplatser sist i zonlistan på Bo hos oss: pages.camping.tent.name/short/price (rutan med tältet tas bort i
//     boende.php; Camping visar fortfarande pages.camping.tent som förut).
//  3. Rutan "Får ditt ekipage plats?" (pages.boende.campingPart.sizes) med länk till sidan Platsstorlekar (tabellen ur
//     modulen platsstorlekar) och om längdvalet på Lediga platser.
//  4. Knappen under zonerna heter "Priser för camping" (sidan har inga platsstorlekar), och Priser camping får länken till
//     PDF:en.
// 2026-12-04 kväll: texten om bilen (2 m på tvären, Andreas). Översättningarna läggs in som godkända. Går att köra flera gånger: det som redan är gjort hoppas över.
//
//   php tools/zoner-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/zoner-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$pdf = 'assets/pdf/Platsstorlekar.pdf';
// sökväg => [sv, en, de]
$texter = [
  'pages.camping.tent.name' => ['Tältplatser', 'Tent pitches', 'Zeltplätze'],
  'pages.camping.tent.short' => ['Små och stora tältplatser. Du väljer tältplats i bokningen.',
    'Small and large tent pitches. You choose your pitch when booking.',
    'Kleine und große Zeltplätze. Den Platz wählen Sie bei der Buchung.'],
  'pages.boende.campingPart.sub' => ['Priser för camping', 'Camping prices', 'Campingpreise'],
  'pages.boende.campingPart.sizes.title' => ['Får ditt ekipage plats?', 'Will your unit fit?', 'Passt Ihr Gespann?'],
  'pages.boende.campingPart.sizes.text' => [
    'Platserna är olika stora. Kolla hur djup och bred platsen är innan du bokar. Djupet ska räcka för husvagnen eller husbilen med drag, plus 2 m för bilen, som står på tvären: en husvagn på 8 m och en bil behöver en plats på minst 10 m. Välj längden när du söker lediga platser, så ser du bara platserna som räcker. Orange zon är för mindre ekipage.',
    'Pitches vary in size. Check how deep and wide the pitch is before you book. The depth must fit your caravan or motorhome including the drawbar, plus 2 m for the car, which parks crosswise: an 8 m caravan and a car need a pitch of at least 10 m. Choose the length when you search for available pitches, and you will only see the pitches that fit. The orange zone is for smaller units.',
    'Die Plätze sind unterschiedlich groß. Prüfen Sie vor der Buchung, wie tief und breit der Platz ist. Die Tiefe muss für Wohnwagen oder Wohnmobil mit Deichsel reichen, plus 2 m für das Auto, das quer steht: ein 8 m langer Wohnwagen und ein Auto brauchen einen Platz von mindestens 10 m. Wählen Sie bei der Suche nach freien Plätzen die Länge, dann sehen Sie nur die Plätze, die passen. Die orange Zone ist für kleinere Gespanne.'],
  'pages.boende.campingPart.sizes.label' => ['Se storleken på varje plats', 'See the size of each pitch', 'Größe jedes Platzes ansehen'],
];
$lankText = ['Platsstorlekar (PDF)', 'Pitch sizes (PDF)', 'Platzgrößen (PDF)'];

$satt = function (array &$a, string $path, $v): void {
  $ref = &$a;
  foreach (explode('.', $path) as $k) { if (!isset($ref[$k]) || !is_array($ref[$k])) $ref[$k] ??= []; $ref = &$ref[$k]; }
  $ref = $v;
};

$sv = $read("$in/site.json");
$lista = (array)($sv['pages']['camping']['zones']['list'] ?? []);
$colors = array_column($lista, 'color');
$rod = array_search('rod', $colors, true);
if ($rod === false) exit("Röd zon finns inte i pages.camping.zones.list. Inget gjort.\n");
// Ny ordning: röd först, sedan de andra i samma ordning. $flytt[gammalt index] = nytt index.
$ordning = array_merge([$rod], array_values(array_diff(array_keys($lista), [$rod])));
$flytt = array_flip($ordning);
$omordna = fn(array $l) => array_map(fn($i) => $l[$i], $ordning);
if ($rod !== 0) { $sv['pages']['camping']['zones']['list'] = $omordna($lista); echo "sv: röd zon flyttad från plats $rod till 0\n"; }
else echo "sv: röd zon står redan först\n";
foreach ($texter as $path => [$s]) $satt($sv, $path, $s);
$sv['pages']['camping']['tent']['price'] ??= 230;
$links = (array)($sv['pages']['priser-camping']['links'] ?? []);
$harLank = in_array($pdf, array_column($links, 'href'), true);
if (!$harLank) { $links[] = ['label' => $lankText[0], 'href' => $pdf]; $sv['pages']['priser-camping']['links'] = $links; }
$lankNr = array_search($pdf, array_column($sv['pages']['priser-camping']['links'], 'href'), true);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $k) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  if ($rod !== 0) {
    $ll = (array)($site['pages']['camping']['zones']['list'] ?? []);
    if (count($ll) !== count($lista)) exit("$l: har " . count($ll) . " zoner, svenska " . count($lista) . ". Inget mer gjort.\n");
    $site['pages']['camping']['zones']['list'] = $omordna($ll);
    $nytt = [];
    foreach ($store as $key => $v) {
      if (preg_match('/^pages\.camping\.zones\.list\.(\d+)\.(.+)$/', $key, $m)) { unset($store[$key]); $nytt["pages.camping.zones.list." . $flytt[(int)$m[1]] . ".$m[2]"] = $v; }
    }
    $store += $nytt;
  }
  foreach ($texter as $path => $t) {
    $satt($site, $path, $t[$k]);
    $store[$path] = ['text' => $t[$k], 'source' => $t[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  $site['pages']['camping']['tent']['price'] ??= 230;
  $sl = (array)($site['pages']['priser-camping']['links'] ?? []);
  if (!in_array($pdf, array_column($sl, 'href'), true)) { $sl[] = ['label' => $lankText[$k], 'href' => $pdf]; $site['pages']['priser-camping']['links'] = $sl; }
  $store["pages.priser-camping.links.$lankNr.label"] = ['text' => $lankText[$k], 'source' => $lankText[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
