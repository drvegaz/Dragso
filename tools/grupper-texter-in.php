<?php
// Grupper och företag, texterna (Mattias 2026-12-04): sidorna som samlats på /grupper (Konferens, Event, Friskvård, För
// föreningar, Seniorläger, Paket) började med rader som upprepade rubriken eller lät som reklam ("Konferera i Karlskrona
// skärgård.", "Vi anordnar event för företag!"). Skriptet ger varje sida en ingress (lead) och faktapiller (fakta, som i
// skissen MallUpplevelse) och skriver om inledningen och några avsnitt. Sakuppgifterna är desamma som förut. Konferens får
// konferenslokalen som bild. sv/en/de; översättningarna som godkända. Avsnitten hittas på id (nycklarna …sections.@<id>.body).
// Går att köra flera gånger.
//
//   php tools/grupper-texter-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/grupper-texter-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// sida => ['lead' => [sv, en, de], 'fakta' => [[sv, en, de], …], 'avsnitt' => [id => ['body' => [sv, en, de], 'title' => …]]]
$T = [
  'konferens' => [
    'image' => 'assets/img/sidor/konferens/04.jpg',
    'lead' => ['En mindre konferensanläggning vid havet, med boende, mat och aktiviteter på samma ö.',
      'A small conference venue by the sea, with accommodation, food and activities on the same island.',
      'Ein kleines Tagungshaus am Meer, mit Unterkunft, Essen und Aktivitäten auf derselben Insel.'],
    'fakta' => [['Lokal för upp till 30 personer', 'Room for up to 30 people', 'Raum für bis zu 30 Personen'],
      ['Grupprum i stuga', 'Group room in a cabin', 'Gruppenraum in einer Hütte'],
      ['Dagskonferens för 12 från 7 480 kr', 'Day conference for 12 from SEK 7,480', 'Tageskonferenz für 12 ab 7 480 SEK'],
      ['Fri parkering', 'Free parking', 'Kostenlose Parkplätze']],
    'avsnitt' => ['a8137f44' => ['body' => [
      "Dragsö ligger i Karlskrona skärgård, några minuter från stan. Hos oss får ni det en mindre anläggning är bra på: vi anpassar upplägget efter era behov och håller hög kvalitet till ett bra pris.\n\nBoendet finns i många storlekar, från enkla rum till stugsviter med allt ni behöver, och ni parkerar gratis precis intill.",
      "Dragsö lies in the Karlskrona archipelago, a few minutes from town. You get what a small venue does best: we adapt the arrangements to your needs and keep the quality high at a good price.\n\nAccommodation comes in many sizes, from simple rooms to cabin suites with everything you need, and you park for free right next to it.",
      "Dragsö liegt in den Schären von Karlskrona, wenige Minuten von der Stadt entfernt. Sie bekommen, was ein kleines Haus am besten kann: Wir passen den Ablauf an Ihre Wünsche an und bieten hohe Qualität zu einem guten Preis.\n\nUnterkünfte gibt es in vielen Größen, vom einfachen Zimmer bis zur Hüttensuite mit allem, was Sie brauchen, und Sie parken kostenlos direkt daneben."]]],
  ],
  'event' => [
    'lead' => ['Företagsevent för upp till 200 personer: eventyta vid stranden, mat från Restaurang Havsviken och boende på ön.',
      'Company events for up to 200 people: an event area by the beach, food from Restaurang Havsviken and accommodation on the island.',
      'Firmenevents für bis zu 200 Personen: Eventfläche am Strand, Essen vom Restaurang Havsviken und Unterkunft auf der Insel.'],
    'fakta' => [['Upp till 200 personer', 'Up to 200 people', 'Bis zu 200 Personen'],
      ['Eventyta på 4 000 m²', 'Event area of 4,000 m²', 'Eventfläche von 4 000 m²'],
      ['Catering från Havsviken', 'Catering from Havsviken', 'Catering vom Havsviken'],
      ['224 bäddar', '224 beds', '224 Betten']],
    'avsnitt' => ['ac555c7e' => ['body' => [
      "Eventytan är inhägnad, 4 000 kvadratmeter stor och rymmer grupper på upp till 200 personer. Där får större eventtält plats, och det finns gott om eluttag för utställningar, belysning, musik och catering. Toaletterna ligger nära, och ytan vetter mot badstranden.\n\nMat: Restaurang Havsviken serverar upp till 80 personer inomhus, eller cirka 140 med uteserveringen i västerläge. Större grupper äter i serveringstält på eventytan. Havsviken sköter cateringen och har fullständiga rättigheter.\n\nAktiviteter: vi är vana att ordna aktiviteter utomhus, till exempel fiske, äventyrsgolf, biljardgolf, paddling, skattjakt, teambuilding, tipspromenad och mordgåta. Vill ni ha musik ordnar vi musikquiz, trubadur eller DJ.\n\nBoende: stugorna har 100 bäddar i dubbelrum, och på hela anläggningen finns 224 bäddar.\n\nVi skräddarsyr ert event med boende, mat och aktiviteter efter era önskemål. Hör av er till info@dragso.se eller 0455-153 54, så kommer vi fram till ett upplägg tillsammans.",
      "The event area is fenced, 4,000 square metres and takes groups of up to 200 people. There is room for large event tents and plenty of power points for exhibitions, lighting, music and catering. The toilets are close by, and the area faces the beach.\n\nFood: Restaurang Havsviken seats up to 80 people indoors, or about 140 with the west-facing terrace. Larger groups eat in a marquee on the event area. Havsviken handles the catering and is fully licensed.\n\nActivities: we are used to arranging outdoor activities, such as fishing, adventure golf, billiard golf, paddling, treasure hunts, team building, quiz walks and murder mysteries. If you want music, we can arrange a music quiz, a troubadour or a DJ.\n\nAccommodation: the cabins have 100 beds in double rooms, and there are 224 beds on the whole site.\n\nWe tailor your event with accommodation, food and activities to your wishes. Contact us at info@dragso.se or +46 455 153 54 and we will work out the arrangements together.",
      "Die Eventfläche ist eingezäunt, 4 000 Quadratmeter groß und bietet Platz für Gruppen von bis zu 200 Personen. Dort passen große Eventzelte hin, und es gibt viele Steckdosen für Ausstellungen, Beleuchtung, Musik und Catering. Die Toiletten sind in der Nähe, und die Fläche liegt zum Badestrand hin.\n\nEssen: Das Restaurang Havsviken bewirtet bis zu 80 Personen drinnen oder etwa 140 mit der Terrasse nach Westen. Größere Gruppen essen im Zelt auf der Eventfläche. Havsviken übernimmt das Catering und hat eine volle Schanklizenz.\n\nAktivitäten: Wir organisieren gern Aktivitäten im Freien, zum Beispiel Angeln, Abenteuergolf, Billardgolf, Paddeln, Schatzsuche, Teambuilding, Quizwanderung und Krimidinner. Für Musik sorgen wir mit Musikquiz, Liedermacher oder DJ.\n\nUnterkunft: Die Hütten haben 100 Betten in Doppelzimmern, auf der ganzen Anlage gibt es 224 Betten.\n\nWir stellen Ihr Event mit Unterkunft, Essen und Aktivitäten nach Ihren Wünschen zusammen. Schreiben Sie an info@dragso.se oder rufen Sie +46 455 153 54 an, dann planen wir es gemeinsam."]]],
  ],
  'friskvard' => [
    'lead' => ['Använd friskvårdsbidraget till bastu, fiske, paddling, minigolf eller cykel på Dragsö.',
      'Use your wellness allowance for the sauna, fishing, paddling, mini golf or cycling on Dragsö.',
      'Nutzen Sie Ihren Gesundheitszuschuss für Sauna, Angeln, Paddeln, Minigolf oder Radfahren auf Dragsö.'],
    'fakta' => [['Epassi och Benefits', 'Epassi and Benefits', 'Epassi und Benefits'],
      ['Bastuflotte året runt', 'Sauna raft all year', 'Saunafloß das ganze Jahr'],
      ['Fiske, paddling och cykel', 'Fishing, paddling and bikes', 'Angeln, Paddeln und Fahrräder']],
    'avsnitt' => [
      'a492ef7a' => ['body' => ['Ni betalar med friskvårdsbidraget via apparna Epassi och Benefits. Här är aktiviteterna som går att boka.',
        'You pay with your wellness allowance through the Epassi and Benefits apps. These are the activities you can book.',
        'Sie bezahlen mit dem Gesundheitszuschuss über die Apps Epassi und Benefits. Diese Aktivitäten können Sie buchen.']],
      'a212a9f2' => ['body' => [
        "Bokningsbar året runt.\n\nHyr bastuflotten med badtunna för familjen, vännerna eller företaget och njut av vedeldad bastu och havsbris. Flotten ligger vid en brygga på Dragsö med parkering nära. Kombinera bastun med boende, konferens eller middag i restaurangen.",
        "Bookable all year round.\n\nRent the sauna raft with hot tub for your family, friends or company and enjoy a wood-fired sauna and the sea breeze. The raft is moored at a jetty on Dragsö with parking nearby. Combine the sauna with accommodation, a conference or dinner in the restaurant.",
        "Das ganze Jahr buchbar.\n\nMieten Sie das Saunafloß mit Badebottich für Familie, Freunde oder Firma und genießen Sie die holzbeheizte Sauna und die Meeresbrise. Das Floß liegt an einem Steg auf Dragsö, Parkplätze sind in der Nähe. Kombinieren Sie die Sauna mit Unterkunft, Konferenz oder Abendessen im Restaurant."]],
      // Delarna om fiske, paddling, minigolf och cykel (Mattias 2026-12-04 kväll). Cykeln: de gamla raderna sa både fem och
      // tre växlar, så antalet växlar står inte med.
      'a314efa9' => ['body' => [
        "Karlskrona kallas gäddans huvudstad, och fiskevattnen börjar vid bryggan. Hyr en av våra motorbåtar, upp till 50 hästkrafter, och ge er ut en dag i skärgården. Båten betalar ni med friskvårdsbidraget.",
        "Karlskrona is known as the pike capital, and the fishing waters start at the jetty. Hire one of our motorboats, up to 50 horsepower, and spend a day out in the archipelago. You pay for the boat with your wellness allowance.",
        "Karlskrona gilt als Hauptstadt des Hechts, und die Angelgewässer beginnen am Steg. Mieten Sie eines unserer Motorboote mit bis zu 50 PS und verbringen Sie einen Tag in den Schären. Das Boot bezahlen Sie mit dem Gesundheitszuschuss."]],
      'a4decbdb' => ['body' => [
        "Paddla kanot eller kajak direkt från Dragsö. Borgmästarefjärden ligger skyddad bakom ön och passar både nybörjare och vana paddlare, och vill ni längre ut väntar resten av Karlskronas skärgård.",
        "Paddle a canoe or kayak straight from Dragsö. Borgmästarefjärden bay lies sheltered behind the island and suits beginners and experienced paddlers alike, and if you want to go further, the rest of the Karlskrona archipelago is waiting.",
        "Paddeln Sie mit Kanu oder Kajak direkt von Dragsö aus. Die Bucht Borgmästarefjärden liegt geschützt hinter der Insel und eignet sich für Anfänger wie für Geübte, und wer weiter hinaus will, hat die ganzen Schären von Karlskrona vor sich."]],
      'aaf6d729' => ['body' => [
        "Äventyrsminigolfen har 18 hål och är byggd som en miniatyr av Karlskronas världsarv. Ni spelar förbi Kungsholms fort, Repslagarbanan och Grevagården, och träfiguren Rosenbom och Karl XI håller koll på banan.",
        "The adventure mini golf course has 18 holes and is built as a miniature of Karlskrona's World Heritage Site. You play past Kungsholm Fortress, Repslagarbanan (the ropewalk) and Grevagården, while the wooden figure Rosenbom and King Charles XI keep an eye on the course.",
        "Die Abenteuerminigolfanlage hat 18 Bahnen und ist als Miniatur von Karlskronas Welterbe gebaut. Sie spielen vorbei an der Festung Kungsholm, der Repslagarbanan (Reeperbahn) und dem Grevagården, und die Holzfigur Rosenbom und König Karl XI. behalten die Bahn im Blick."]],
      'a789d098' => ['body' => [
        "Cykeln är det enklaste sättet att ta sig in till stan. En cykelväg går hela vägen från Dragsö till centrum, ungefär 3 km.

Vi hyr ut 20 cyklar från Monark, med pakethållare och korg fram.",
        "A bike is the easiest way into town. A cycle path runs all the way from Dragsö to the centre, about 3 km.

We have 20 Monark bikes for hire, with a rear rack and a front basket.",
        "Mit dem Fahrrad kommen Sie am einfachsten in die Stadt. Ein Radweg führt von Dragsö bis ins Zentrum, etwa 3 km.

Wir vermieten 20 Fahrräder von Monark, mit Gepäckträger und Korb vorne."]],
    ],
  ],
  'for-forening' => [
    'lead' => ['Lägg er cup eller ert träningsläger i Karlskrona och bo tillsammans på Dragsö.',
      'Hold your tournament or training camp in Karlskrona and stay together on Dragsö.',
      'Veranstalten Sie Ihr Turnier oder Trainingslager in Karlskrona und wohnen Sie zusammen auf Dragsö.'],
    'fakta' => [['Från 175 kr per person och natt', 'From SEK 175 per person per night', 'Ab 175 SEK pro Person und Nacht'],
      ['Stugor för hela laget', 'Cabins for the whole team', 'Hütten für das ganze Team'],
      ['Mat och aktiviteter', 'Food and activities', 'Essen und Aktivitäten']],
    'avsnitt' => ['a9f88f9e' => ['body' => [
      "Karlskrona har det mesta en cup eller ett läger behöver: simhallar, idrottshallar, gymnastiksalar, idrottsplatser, fotbollsplaner och ishallar. Kommunen hyr ut dem, se länken Idrott och motion i Karlskrona längre ned.\n\nPå Dragsö bor laget tillsammans i stugor, och vi ordnar mat och aktiviteter om ni vill.",
      "Karlskrona has most of what a tournament or camp needs: swimming pools, sports halls, gyms, sports grounds, football pitches and ice rinks. The municipality rents them out, see the link Sports and exercise in Karlskrona further down.\n\nOn Dragsö the team stays together in cabins, and we arrange food and activities if you like.",
      "Karlskrona hat das meiste, was ein Turnier oder Trainingslager braucht: Schwimmhallen, Sporthallen, Turnhallen, Sportplätze, Fußballplätze und Eishallen. Die Gemeinde vermietet sie, siehe den Link Sport und Bewegung in Karlskrona weiter unten.\n\nAuf Dragsö wohnt das Team zusammen in Hütten, und auf Wunsch organisieren wir Essen und Aktivitäten."]]],
  ],
  'seniorlager' => [
    'lead' => ['Fyra dagar i skärgården med boende i stuga, måltider, båttur och sällskap.',
      'Four days in the archipelago with cabin accommodation, meals, a boat trip and good company.',
      'Vier Tage in den Schären mit Hüttenunterkunft, Mahlzeiten, Bootsfahrt und Gesellschaft.'],
    'fakta' => [['4 950 kr per person', 'SEK 4,950 per person', '4 950 SEK pro Person'],
      ['Söndag–onsdag', 'Sunday–Wednesday', 'Sonntag–Mittwoch'],
      ['Maj–juni och augusti–september', 'May–June and August–September', 'Mai–Juni und August–September']],
    'avsnitt' => [
      'ad23d67f' => ['body' => ['Följ med på seniorläger i Karlskrona skärgård: tävling på äventyrsgolfen, guidad båttur, mordgåta, vinprovning och middagar i restaurangen.',
        'Join our senior camp in the Karlskrona archipelago: an adventure golf competition, a guided boat trip, a murder mystery, wine tasting and dinners in the restaurant.',
        'Kommen Sie mit zur Seniorenfreizeit in den Schären von Karlskrona: Turnier auf dem Abenteuergolfplatz, geführte Bootsfahrt, Krimirätsel, Weinprobe und Abendessen im Restaurant.']],
      'a8ced367' => ['body' => ['Lägret är för dig som klarar dig själv, kan gå i lätt kuperad terräng och i trappor.',
        'The camp is for you if you manage on your own and can walk on slightly hilly ground and climb stairs.',
        'Die Freizeit ist für Sie, wenn Sie selbstständig sind, auf leicht hügeligem Gelände gehen und Treppen steigen können.']],
      'a19e68b7' => ['body' => ['Ni bor i stugor med dusch, toalett och eget kök, två, tre eller fyra i varje stuga. Alla stugor är rökfria.',
        'You stay in cabins with a shower, toilet and kitchen, two, three or four to a cabin. All cabins are non-smoking.',
        'Sie wohnen in Hütten mit Dusche, WC und eigener Küche, zu zweit, dritt oder viert. Alle Hütten sind Nichtraucherhütten.']],
      'a7c35390' => ['body' => ['4 maj–11 juni och 17 augusti–17 september.', '4 May–11 June and 17 August–17 September.', '4. Mai–11. Juni und 17. August–17. September.']],
    ],
  ],
  'paket-erbjudanden' => [
    'lead' => ['Bo hos oss och avsluta dagen med burgare och ölprovning på Biobaren i stan.',
      'Stay with us and round off the day with burgers and beer tasting at Biobaren in town.',
      'Wohnen Sie bei uns und lassen Sie den Tag mit Burgern und Bierprobe in der Biobaren in der Stadt ausklingen.'],
    'fakta' => [['2–5 personer eller fler', '2–5 people or more', '2–5 Personen oder mehr'],
      ['Biobaren i Karlskrona', 'Biobaren in Karlskrona', 'Biobaren in Karlskrona']],
    'avsnitt' => [
      'a192230a' => ['body' => [
        "För sällskap på 2–5 personer.\n\nKombinera boendet hos oss med en provning på Biobaren i Karlskrona: tre mini-burgare, favoriter från menyn, och tre utvalda öl i provstorlek från gästkranarna, till exempel humlig IPA eller suröl beroende på vad som finns just då.\n\nPassar som en lugn kväll, en dejt eller en start på kvällen.",
        "For groups of 2–5 people.\n\nCombine your stay with a tasting at Biobaren in Karlskrona: three mini burgers, favourites from the menu, and three selected beers in tasting size from the guest taps, such as a hoppy IPA or a sour beer depending on what is on tap.\n\nPerfect for a relaxed evening, a date or the start of a night out.",
        "Für Gruppen von 2–5 Personen.\n\nKombinieren Sie Ihren Aufenthalt mit einer Probe in der Biobaren in Karlskrona: drei Mini-Burger, Favoriten von der Karte, und drei ausgewählte Biere in Probiergröße vom Gastzapfhahn, zum Beispiel ein hopfiges IPA oder ein Sauerbier, je nachdem, was gerade gezapft wird.\n\nIdeal für einen ruhigen Abend, ein Date oder als Start in den Abend."]],
      'af546fb1' => ['body' => [
        "För sex personer eller fler.\n\nProva sex öl i olika stilar, klassiska, moderna och trendiga, och få en genomgång av hur öl bryggs. Middag ingår.",
        "For six people or more.\n\nTaste six beers in different styles, classic, modern and trendy, with an introduction to how beer is brewed. Dinner is included.",
        "Für sechs Personen oder mehr.\n\nProbieren Sie sechs Biere in verschiedenen Stilen, klassisch, modern und trendig, mit einer Einführung ins Bierbrauen. Abendessen inklusive."]],
    ],
  ],
];

$now = date('c');
$svSchema = [];
$entry = fn(string $text, string $sv) => ['text' => $text, 'source' => $sv, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
foreach (['' => 0, 'en' => 1, 'de' => 2] as $l => $k) {
  $fil = $l === '' ? 'site.json' : "site.$l.json";
  if (!is_file("$in/$fil")) { echo ($l ?: 'sv') . ": finns inte, hoppar över\n"; continue; }
  $site = $read("$in/$fil");
  $store = $l !== '' && is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : null;
  $saknas = [];
  foreach ($T as $sida => $t) {
    if (!isset($site['pages'][$sida])) { $saknas[] = $sida; continue; }
    $pg = &$site['pages'][$sida];
    if (isset($t['image'])) $pg['image'] = $t['image'];
    $pg['lead'] = $t['lead'][$k];
    $pg['fakta'] = array_map(fn($f) => $f[$k], $t['fakta']);
    if ($store !== null) {
      $store["pages.$sida.lead"] = $entry($t['lead'][$k], $t['lead'][0]);
      foreach (array_keys($store) as $key) if (str_starts_with($key, "pages.$sida.fakta.")) unset($store[$key]);
      foreach ($t['fakta'] as $i => $f) $store["pages.$sida.fakta.$i"] = $entry($f[$k], $f[0]);
    }
    foreach ($t['avsnitt'] as $id => $falt) {
      $hittad = false;
      foreach ($pg['sections'] as &$sec) {
        if (($sec['id'] ?? '') !== $id) continue;
        $hittad = true;
        foreach ($falt as $f => $txt) {
          $sec[$f] = $txt[$k];
          if ($store !== null) $store["pages.$sida.sections.@$id.$f"] = $entry($txt[$k], $txt[0]);
        }
      }
      unset($sec);
      if (!$hittad) $saknas[] = "$sida/$id";
    }
    unset($pg);
  }
  // Seniorlägrets schema: söndagen blir ett eget avsnitt som de andra dagarna (rubriken var "Aktiviteter och schema" med
  // "Söndag" som första rad), och tisdagen får punkter som de andra dagarna. Texterna på alla språk ändras på samma sätt.
  foreach ($site['pages']['seniorlager']['sections'] ?? [] as $si => $sec) {
    $id = $sec['id'] ?? '';
    $body = (string)($sec['body'] ?? '');
    if ($id === 'a0270a1d') {
      $ny = preg_match('/^[^
•]+
\s*
/u', $body) ? preg_replace('/^[^
•]+
\s*
/u', '', $body, 1) : $body;
      $titel = ['Söndag', 'Sunday', 'Sonntag'][$k];
    } elseif ($id === 'af43cad7') {
      $ny = implode("
", array_map(fn($r) => trim($r) === '' || str_starts_with(ltrim($r), '•') ? $r : '• ' . trim($r), explode("
", $body)));
      $titel = null;
    } else continue;
    $site['pages']['seniorlager']['sections'][$si]['body'] = $ny;
    if ($titel !== null) $site['pages']['seniorlager']['sections'][$si]['title'] = $titel;
    if ($k === 0) $svSchema[$id] = ['body' => $ny, 'title' => $titel, 'fore' => $body];
    // Bara en riktig översättning sparas (saknas den står den svenska texten i site.<språk>.json).
    elseif ($store !== null && isset($svSchema[$id]) && $body !== $svSchema[$id]['fore'] && $body !== $svSchema[$id]['body']) {
      $store["pages.seniorlager.sections.@$id.body"] = $entry($ny, $svSchema[$id]['body']);
      if ($titel !== null) $store["pages.seniorlager.sections.@$id.title"] = $entry($titel, $svSchema[$id]['title']);
    }
  }
  if (!is_dir($out)) mkdir($out, 0775, true);
  file_put_contents("$out/$fil", $enc($site));
  file_put_contents("$out/" . preg_replace('/\.json$/', '.js', $fil), $js($site, $l ? 'window.SITE_LANG = ' . json_encode($l) . ";\n" : ''));
  if ($store !== null) { if (!is_dir($outI18n)) mkdir($outI18n, 0775, true); file_put_contents("$outI18n/$l.json", $enc($store)); }
  echo ($l ?: 'sv') . ': klar' . ($saknas ? ' (saknas: ' . implode(', ', $saknas) . ')' : '') . "\n";
}
