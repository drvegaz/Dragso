<?php
// Fas 4: Ställplatser (/stallplatser) blir en mallsida (Boende) som ritas av includes/textsida.php.
// place, service och more ersätts av avsnitt (sections) och länkar (links); lead och image står kvar (Bo hos oss läser
// dem). Texterna är sidans egna; "Så hittar du rätt plats" fanns också i more och tas inte med två gånger.
// Översättningarna: de gamla nycklarna (pages.stallplatser.place/service/more.…) tas bort, de nya läggs in som godkända
// (AI-utkast). Sidan rörs inte om den redan har en mall, så skriptet kan köras flera gånger.
//
//   php tools/stallplatser-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/stallplatser-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$T = fn(string $sv, string $en, string $de) => ['@t' => [$sv, $en, $de]];

$nytt = [
  'eyebrow' => $T('Husbil', 'Motorhome', 'Wohnmobil'),
  'sections' => [
    ['id' => 'lummigt', 'type' => 'text', 'title' => $T('Lummigt eller vid vattnet', 'Leafy or by the water', 'Im Grünen oder am Wasser'),
     'body' => $T('Precis utanför Karlskrona, på ön Dragsö, finns våra ställplatser – både i lite lummigare miljö och direkt vid vattnet. På områdeskartan har husbilsplatserna en husbilssymbol med platsnumret i.',
       'Just outside Karlskrona, on the island of Dragsö, you will find our motorhome pitches – both in leafier surroundings and right by the water. On the campsite map, motorhome pitches have a motorhome symbol with the pitch number inside.',
       'Direkt vor Karlskrona, auf der Insel Dragsö, liegen unsere Wohnmobilstellplätze – teils im Grünen, teils direkt am Wasser. Auf dem Lageplan haben die Wohnmobilplätze ein Wohnmobilsymbol mit der Platznummer.')],
    ['id' => 'sa-sta', 'type' => 'text', 'title' => $T('Så ska husbilen stå', 'How to park your motorhome', 'So steht das Wohnmobil'),
     'body' => $T('Varje ställplats har en egen brandsäkerhetsplan för hur husbilen ska placeras. På områdeskartan pekar husbilssymbolen åt det håll fronten ska stå. Det står också på bomkortet du får vid incheckningen, och vi berättar när du checkar in.',
       'Each pitch has its own fire safety plan for how the motorhome must be placed. On the campsite map, the motorhome symbol points the way the front should face. It is also shown on the barrier card you get at check-in, and we tell you when you check in.',
       'Jeder Stellplatz hat einen eigenen Brandschutzplan, wie das Wohnmobil stehen muss. Auf dem Lageplan zeigt das Wohnmobilsymbol, in welche Richtung die Front zeigen soll. Es steht auch auf der Schrankenkarte, die Sie beim Check-in bekommen, und wir sagen es Ihnen beim Check-in.')],
    ['id' => 'rod-zon', 'type' => 'text', 'title' => $T('Röd zon', 'Red zone', 'Rote Zone'),
     'body' => $T('Platserna direkt vid vattnet ligger i röd zon. De går inte att förhandsboka utan delas ut vid ankomst i mån av plats. Vill du ha en plats i röd zon rekommenderar vi att du förhandsbokar en plats i en annan zon, särskilt på sommaren, och byter när det blir ledigt.',
       'The pitches right by the water are in the red zone. They cannot be booked in advance and are allocated on arrival, subject to availability. If you want a red zone pitch, we recommend booking a pitch in another zone, especially in summer, and moving when one becomes free.',
       'Die Plätze direkt am Wasser liegen in der roten Zone. Sie können nicht vorab gebucht werden, sondern werden bei der Ankunft vergeben, solange verfügbar. Möchten Sie einen Platz in der roten Zone, empfehlen wir, einen Platz in einer anderen Zone zu buchen, besonders im Sommer, und zu wechseln, sobald einer frei wird.')],
    ['id' => 'service', 'type' => 'bockar', 'title' => $T('Service på campingen', 'Services at the campsite', 'Service auf dem Campingplatz'),
     'list' => [$T('Servicehus med dusch och toalett', 'Service buildings with showers and toilets', 'Servicegebäude mit Duschen und Toiletten'),
       $T('Tvättstuga', 'Laundry room', 'Waschraum'), $T('Kök', 'Kitchen', 'Küche'), $T('Wifi', 'Wifi', 'WLAN'),
       $T('Tömning och påfyllning av vatten', 'Water emptying and filling', 'Wasser entleeren und auffüllen'),
       $T('Camperclean för toalettkassetter', 'Camperclean for toilet cassettes', 'Camperclean für Toilettenkassetten')]],
    ['id' => 'kostnad', 'type' => 'pris', 'title' => $T('Kostnad', 'Cost', 'Kosten'),
     'rows' => [[$T('Camperclean', 'Camperclean', 'Camperclean'), $T('20 kr', 'SEK 20', '20 SEK')]],
     'note' => $T('Tvättmaskin, torktumlare och Camperclean betalas vid utcheckningen. Camperclean tömmer, sköljer och fyller kassetten med rätt mängd vatten och ett mikrobiologiskt medel.',
       'Washing machine, tumble dryer and Camperclean are paid at check-out. Camperclean empties, rinses and refills the cassette with the right amount of water and a microbiological agent.',
       'Waschmaschine, Trockner und Camperclean werden beim Check-out bezahlt. Camperclean entleert, spült und füllt die Kassette mit der richtigen Menge Wasser und einem mikrobiologischen Mittel.')],
    ['id' => 'boka', 'type' => 'knappar', 'title' => '',
     'links' => [['label' => $T('Boka en plats', 'Book a pitch', 'Platz buchen'), 'href' => 'boka'], ['label' => $T('Lediga platser på kartan', 'Available pitches on the map', 'Freie Plätze auf der Karte'), 'href' => 'lediga-platser']]],
  ],
  'links' => [
    ['label' => $T('Områdeskarta', 'Campsite map', 'Lageplan'), 'href' => 'omradeskarta'],
    ['label' => $T('Obokningsbara platser', 'Non-bookable pitches', 'Nicht buchbare Plätze'), 'href' => 'obokningsbara-platser'],
    ['label' => $T('Platsstorlekar', 'Pitch sizes', 'Platzgrößen'), 'href' => 'platsstorlekar'],
  ],
];
// Värdet på ett språk och texterna [nyckel => [text, svensk källa]]; avsnitten nycklas med @id (modulen sprak).
$pa = function ($v, int $i, string $key, array &$tr) use (&$pa) {
  if (is_array($v) && isset($v['@t'])) { $tr[$key] = [$v['@t'][$i], $v['@t'][0]]; return $v['@t'][$i]; }
  if (!is_array($v)) return $v;
  $o = [];
  foreach ($v as $k => $x) $o[$k] = $pa($x, $i, preg_match('/\.sections$/', $key) && isset($x['id']) ? "$key.@{$x['id']}" : "$key.$k", $tr);
  return $o;
};
$bygg = function (array $page, int $i, array &$tr) use ($nytt, $pa): array {
  unset($page['place'], $page['service'], $page['more']);
  $page['template'] = 'boende';
  foreach ($nytt as $k => $v) $page[$k] = $pa($v, $i, "pages.stallplatser.$k", $tr);
  return $page;
};

$sv = $read("$in/site.json");
if (isset($sv['pages']['stallplatser']['template'])) exit("Ställplatser har redan en mall.\n");
$tr = [];
$sv['pages']['stallplatser'] = $bygg($sv['pages']['stallplatser'], 0, $tr);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: Ställplatser har mallen boende och " . count($nytt['sections']) . " avsnitt\n";
$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $li) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $bort = 0;
  foreach (array_keys($store) as $k) if (preg_match('/^pages\.stallplatser\.(place|service|more)\./', $k)) { unset($store[$k]); $bort++; }
  $tr = [];
  $site['pages']['stallplatser'] = $bygg($site['pages']['stallplatser'] ?? [], $li, $tr);
  foreach ($tr as $k => [$text, $source]) $store[$k] = ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: $bort gamla översättningar borttagna, " . count($tr) . " nya\n";
}
