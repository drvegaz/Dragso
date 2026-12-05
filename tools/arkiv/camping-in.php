<?php
// Camping efter Claude Design (Camping + CampingMobil, 2026-12-05): Färre sidor steg 3. Camping samlar Platsstorlekar och
// För- och eftersäsong (deras gamla adresser går till #platsstorlekar och #for-eftersasong, DR_SAMLAD i includes/site.php).
// Skriptet, på sv/en/de:
//  1. Sparar kopior av Platsstorlekar och För- och eftersäsong i tools/sparade-sidor/ (innehållet ligger också kvar).
//  2. Lägger texterna för den nya sidan i pages.camping: eyebrow, heading, intro, lediga, toc, zonesPart, sizes, season,
//     moreToggle. Zonerna (pages.camping.zones.list), tältplatserna (tent.name/short), faktan och "Mer om" finns redan.
//  3. Tar bort länken till Platsstorlekar i "Mer om camping" (den pekar nu på samma sida) och sidorna ur sidfoten.
// Görs en gång: finns pages.camping.sizes redan, görs bara steg 1 och 3 (--skriv-over skriver om texterna).
//
//   php tools/camping-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>] [--skriv-over]
declare(strict_types=1);
$args = array_values(array_filter(array_slice($argv, 1), fn($a) => !str_starts_with($a, '--')));
$skrivOver = in_array('--skriv-over', $argv, true);
[$in, $inI18n] = $args + [null, null];
$out = $args[2] ?? $in;
$outI18n = $args[3] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/camping-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>] [--skriv-over]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$T = fn(string $sv, string $en, string $de) => ['__t' => [$sv, $en, $de]];
$now = date('c');
$LANG = ['en' => 1, 'de' => 2];
$samlas = ['platsstorlekar', 'for-eftersasong'];

$texter = [
  'eyebrow' => $T('Camping', 'Camping', 'Camping'),
  'heading' => $T('Husvagnen vid havet, tre kilometer från stan.', 'Your caravan by the sea, three kilometres from town.', 'Der Wohnwagen am Meer, drei Kilometer von der Stadt.'),
  'intro' => $T('Campingen går som ett U runt ön, på små fält, och de flesta platserna ligger nära havet. El ingår på alla husvagns- och husbilsplatser.',
    'The campsite runs like a U around the island, on small fields, and most pitches are close to the sea. Electricity is included on all caravan and motorhome pitches.',
    'Der Campingplatz zieht sich wie ein U um die Insel, auf kleinen Feldern, und die meisten Plätze liegen nah am Meer. Strom ist auf allen Wohnwagen- und Wohnmobilplätzen inklusive.'),
  'lediga' => $T('Lediga platser', 'Available pitches', 'Freie Plätze'),
  'toc' => [
    'label' => $T('På sidan', 'On this page', 'Auf dieser Seite'),
    'zones' => $T('Zoner och priser', 'Zones and prices', 'Zonen und Preise'),
    'sizes' => $T('Får ekipaget plats?', 'Will your unit fit?', 'Passt Ihr Gespann?'),
    'season' => $T('För- och eftersäsong', 'Early and late season', 'Vor- und Nachsaison'),
    'more' => $T('Mer om camping', 'More about camping', 'Mehr über Camping'),
  ],
  'zonesPart' => [
    'eyebrow' => $T('Zoner och priser', 'Zones and prices', 'Zonen und Preise'),
    'title' => $T('Välj zon efter läge. Zonen styr priset.', 'Choose a zone by location. The zone sets the price.', 'Wählen Sie die Zone nach Lage. Die Zone bestimmt den Preis.'),
    'text' => $T('Du väljer din egen plats på kartan när du bokar. Priset gäller per natt och varierar med säsongen.', 'You choose your own pitch on the map when you book. The price is per night and varies with the season.', 'Sie wählen Ihren Platz bei der Buchung auf der Karte. Der Preis gilt pro Nacht und variiert mit der Saison.'),
    'priceLink' => $T('Alla priser för camping', 'All camping prices', 'Alle Campingpreise'),
    'mapTitle' => $T('Hitta på området', 'Find your way around', 'Auf dem Gelände'),
    'mapText' => $T('Områdeskartan med alla zoner och platsnummer', 'The site map with all zones and pitch numbers', 'Die Geländekarte mit allen Zonen und Platznummern'),
    'mapImage' => 'assets/img/hero-on.jpg',
    'mapImageAlt' => $T('Dragsö från ovan med Karlskrona i bakgrunden', 'Dragsö from above with Karlskrona in the background', 'Dragsö von oben mit Karlskrona im Hintergrund'),
    'ledigaTitle' => $T('Lediga platser', 'Available pitches', 'Freie Plätze'),
    'ledigaText' => $T('Välj husvagn eller husbil och längd, se vad som är ledigt', 'Choose caravan or motorhome and length, and see what is available', 'Wählen Sie Wohnwagen oder Wohnmobil und Länge und sehen Sie, was frei ist'),
    'redTag' => $T('Går inte att förboka', 'Cannot be booked in advance', 'Nicht vorab buchbar'),
    'helpTitle' => $T('Svårt att välja? Ring oss.', 'Hard to choose? Call us.', 'Schwer zu entscheiden? Rufen Sie uns an.'),
    'helpText' => $T('Vi hjälper dig hitta en plats som passar ekipaget och sällskapet.', 'We will help you find a pitch that suits your unit and your group.', 'Wir helfen Ihnen, einen Platz zu finden, der zu Gespann und Gruppe passt.'),
  ],
  'sizes' => [
    'eyebrow' => $T('Platsstorlekar', 'Pitch sizes', 'Platzgrößen'),
    'title' => $T('Får ditt ekipage plats?', 'Will your unit fit?', 'Passt Ihr Gespann?'),
    'text' => $T('Platserna är olika stora, och det är du som gäst som ansvarar för att platsen räcker. Djupet ska räcka för husvagnen eller husbilen med drag, plus 2 m för bilen som står på tvären.',
      'Pitches vary in size, and as a guest you are responsible for making sure the pitch is big enough. The depth must fit your caravan or motorhome including the drawbar, plus 2 m for the car, which parks crosswise.',
      'Die Plätze sind unterschiedlich groß, und Sie als Gast sind dafür verantwortlich, dass der Platz ausreicht. Die Tiefe muss für Wohnwagen oder Wohnmobil mit Deichsel reichen, plus 2 m für das Auto, das quer steht.'),
    'vagn' => $T('Husvagn med drag 8 m', 'Caravan incl. drawbar 8 m', 'Wohnwagen mit Deichsel 8 m'),
    'bil' => $T('Bil 2 m', 'Car 2 m', 'Auto 2 m'),
    'djup' => $T('platsens djup minst 10 m', 'pitch depth at least 10 m', 'Platztiefe mindestens 10 m'),
    'note' => $T('Får ekipaget inte plats erbjuder vi en annan plats om det finns, och du betalar mellanskillnaden. Orange zon är för mindre ekipage.',
      'If your unit does not fit, we offer another pitch if one is available, and you pay the difference. The orange zone is for smaller units.',
      'Passt Ihr Gespann nicht, bieten wir einen anderen Platz an, falls verfügbar, und Sie zahlen die Differenz. Die orange Zone ist für kleinere Gespanne.'),
    'pdf' => $T('Ladda ner platsstorlekar (PDF)', 'Download pitch sizes (PDF)', 'Platzgrößen herunterladen (PDF)'),
    'searchTitle' => $T('Sök på platsnummer', 'Search by pitch number', 'Nach Platznummer suchen'),
  ],
  'season' => [
    'eyebrow' => $T('För- och eftersäsong', 'Early and late season', 'Vor- und Nachsaison'),
    'title' => $T('Vår och höst på samma plats', 'Spring and autumn on the same pitch', 'Frühling und Herbst auf demselben Platz'),
    'text' => $T('Ställ husvagnen på Dragsö hela våren eller hösten. Det är lugnare på ön, och fisket i skärgården är som bäst.',
      'Keep your caravan on Dragsö all spring or autumn. The island is quieter, and the fishing in the archipelago is at its best.',
      'Stellen Sie Ihren Wohnwagen den ganzen Frühling oder Herbst auf Dragsö ab. Auf der Insel ist es ruhiger, und das Angeln in den Schären ist am besten.'),
    'cards' => [
      ['label' => $T('Försäsong 2027', 'Early season 2027', 'Vorsaison 2027'), 'dates' => $T('24/3–19/6', '24/3–19/6', '24.3.–19.6.'), 'price' => $T('8 000 kr', 'SEK 8,000', '8.000 SEK')],
      ['label' => $T('Eftersäsong 2027', 'Late season 2027', 'Nachsaison 2027'), 'dates' => $T('21/8–11/10', '21/8–11/10', '21.8.–11.10.'), 'price' => $T('6 000 kr', 'SEK 6,000', '6.000 SEK')],
    ],
    'note' => $T('Gäller grön och blå zon. El tillkommer med 3,50 kr/kWh (pris 2026).', 'Applies to the green and blue zones. Electricity is extra at SEK 3.50/kWh (2026 price).', 'Gilt für die grüne und blaue Zone. Strom kostet zusätzlich 3,50 SEK/kWh (Preis 2026).'),
    'warnTitle' => $T('Förtältet på försäsongen.', 'The awning in early season.', 'Das Vorzelt in der Vorsaison.'),
    'warnText' => $T('Sedan 2022 får du inte ha golv, presenningar, plast eller mattor i förtältet under försäsongen.', 'Since 2022, floors, tarpaulins, plastic or mats are not allowed in the awning during the early season.', 'Seit 2022 sind Böden, Planen, Plastik oder Teppiche im Vorzelt während der Vorsaison nicht erlaubt.'),
    'image' => 'assets/img/sidor/for-eftersasong/01.jpg',
    'imageAlt' => $T('Husvagn med förtält bland gröna träd', 'Caravan with awning among green trees', 'Wohnwagen mit Vorzelt zwischen grünen Bäumen'),
    'bookTitle' => $T('Så bokar du', 'How to book', 'So buchen Sie'),
    'bookText' => $T('De här platserna kan du förboka online:', 'You can book these pitches online:', 'Diese Plätze können Sie online buchen:'),
    'ranges' => [
      ['range' => '101–153', 'except' => $T('', '', '')],
      ['range' => '301–341', 'except' => $T('', '', '')],
      ['range' => '401–430', 'except' => $T('utom 409, 419, 429', 'except 409, 419, 429', 'außer 409, 419, 429')],
      ['range' => '501–544', 'except' => $T('utom 505, 528', 'except 505, 528', 'außer 505, 528')],
    ],
    'other' => $T('Övriga platser för för- och eftersäsong bokar du genom att kontakta receptionen.', 'Other pitches for early and late season are booked by contacting reception.', 'Andere Plätze für Vor- und Nachsaison buchen Sie über die Rezeption.'),
    'cta' => $T('Boka säsongsplats online', 'Book a season pitch online', 'Saisonplatz online buchen'),
  ],
  'moreToggle' => ['open' => $T('Läs mer om campingen', 'Read more about the campsite', 'Mehr über den Campingplatz'), 'close' => $T('Fäll ihop', 'Collapse', 'Einklappen')],
];

$nycklar = [];
$bygg = function ($v, string $nyckel, int $k) use (&$bygg, &$nycklar) {
  if (is_array($v) && isset($v['__t'])) { $nycklar[$nyckel] = $v['__t']; return $v['__t'][$k]; }
  if (!is_array($v)) return $v;
  $ut = [];
  foreach ($v as $n => $x) $ut[$n] = $bygg($x, "$nyckel.$n", $k);
  return $ut;
};

$filer = ['sv' => $read("$in/site.json")];
foreach ($LANG as $l => $_) if (is_file("$in/site.$l.json")) $filer[$l] = $read("$in/site.$l.json");
$store = [];
foreach ($LANG as $l => $_) $store[$l] = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
$sv0 = $filer['sv'];

// 1. Kopiorna.
$mapp = __DIR__ . '/sparade-sidor';
if (!is_dir($mapp)) mkdir($mapp, 0775, true);
foreach ($samlas as $sida) {
  $fil = "$mapp/$sida.json";
  if (is_file($fil)) { echo "kopia finns redan: $sida\n"; continue; }
  $kopia = ['sparad' => $now, 'om' => "Sidan $sida innan den slogs ihop med Camping (tools/camping-in.php).", 'sidor' => [], 'oversattningar' => [], 'sidfot' => []];
  foreach ($filer as $l => $d) {
    $kopia['sidor'][$l] = $d['pages'][$sida] ?? null;
    foreach ((array)($d['footer']['groups'] ?? []) as $g => $grp)
      foreach ((array)($grp['items'] ?? []) as $r => $it) if (($it['page'] ?? '') === $sida) $kopia['sidfot'][$l] = ['grupp' => $g, 'rad' => $r, 'post' => $it];
  }
  foreach ($store as $l => $s) $kopia['oversattningar'][$l] = array_filter($s, fn($k) => str_starts_with($k, "pages.$sida."), ARRAY_FILTER_USE_KEY);
  file_put_contents($fil, $enc($kopia) . "\n");
  echo "kopia sparad: tools/sparade-sidor/$sida.json\n";
}

// 2. Texterna.
if (!isset($sv0['pages']['camping']['sizes']) || $skrivOver) {
  foreach ($filer as $l => &$d) {
    $k = $l === 'sv' ? 0 : $LANG[$l];
    foreach ($texter as $f => $v) $d['pages']['camping'][$f] = $bygg($v, "pages.camping.$f", $k);
  }
  unset($d);
  foreach ($LANG as $l => $k) foreach ($nycklar as $nyckel => $t) {
    if ($t[0] === '' || ($t[$k] === $t[0] && preg_match('/^[\d–\/ .]*$/u', $t[0]))) continue;
    $store[$l][$nyckel] = ['text' => $t[$k], 'source' => $t[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  echo "texterna: " . count($nycklar) . "\n";
} else echo "texterna finns redan (--skriv-over skriver om dem)\n";

// 3a. Länken till Platsstorlekar i "Mer om camping" (nycklarna för länkarna efter flyttar upp).
$lankar = (array)($sv0['pages']['camping']['more']['links'] ?? []);
$bort = array_search('platsstorlekar', array_column($lankar, 'href'), true);
if ($bort !== false) {
  foreach ($filer as $l => &$d) { $ll = (array)($d['pages']['camping']['more']['links'] ?? []); array_splice($ll, $bort, 1); $d['pages']['camping']['more']['links'] = $ll; }
  unset($d);
  foreach ($LANG as $l => $_) {
    $nya = [];
    foreach ($store[$l] as $nk => $v) if (preg_match('/^pages\.camping\.more\.links\.(\d+)\.(.+)$/', $nk, $m)) {
      unset($store[$l][$nk]);
      if ((int)$m[1] !== $bort) $nya['pages.camping.more.links.' . ((int)$m[1] > $bort ? (int)$m[1] - 1 : (int)$m[1]) . ".$m[2]"] = $v;
    }
    $store[$l] += $nya;
  }
  echo "camping: länken till Platsstorlekar i Mer om borttagen\n";
}
// 3b. Sidfoten.
foreach ((array)($sv0['footer']['groups'] ?? []) as $g => $grp) {
  $gamla = array_column((array)($grp['items'] ?? []), 'page');
  $nya = array_values(array_filter($gamla, fn($p) => !in_array($p, $samlas, true)));
  if ($gamla === $nya) continue;
  foreach ($filer as $l => &$d) $d['footer']['groups'][$g]['items'] = array_values(array_filter((array)($d['footer']['groups'][$g]['items'] ?? []), fn($it) => !in_array($it['page'] ?? '', $samlas, true)));
  unset($d);
  foreach ($LANG as $l => $_) {
    $flyttade = [];
    foreach ($store[$l] as $nk => $v) if (preg_match("/^footer\\.groups\\.$g\\.items\\.(\\d+)\\.(.+)$/", $nk, $m)) {
      unset($store[$l][$nk]);
      $ny = array_search($gamla[(int)$m[1]] ?? '', $nya, true);
      if ($ny !== false) $flyttade["footer.groups.$g.items.$ny.$m[2]"] = $v;
    }
    $store[$l] = $flyttade + $store[$l];
  }
  echo "sidfoten, grupp $g: " . (count($gamla) - count($nya)) . " borttagna\n";
}

if (!is_dir($out)) mkdir($out, 0775, true);
if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
file_put_contents("$out/site.json", $enc($filer['sv']));
file_put_contents("$out/site.js", $js($filer['sv']));
foreach ($LANG as $l => $_) {
  if (!isset($filer[$l])) continue;
  file_put_contents("$out/site.$l.json", $enc($filer[$l]));
  file_put_contents("$out/site.$l.js", $js($filer[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  file_put_contents("$outI18n/$l.json", $enc($store[$l]));
}
echo "klar\n";
