<?php
// Andreas svar på /flytt 2026-12-05 (Mattias: "ja på allt"). sv, en, de; översättningarna läggs in som godkända.
//   boende-villkor: villkoren bara i rutan "Bra att veta innan du bokar" (30 % inom 14 dagar, resten 30 dagar före,
//     90 kr billigare online); duscharna ingår (inte 5 kr).
//   sasongsplatser-svar: hela säsongen bara i Vanliga frågor (cirka 10 års kö); knappen gäller för- och eftersäsong.
//   fiskepaket-extra: extra person i stuga 750 kr/helg, 1 500 kr/vecka.
//   uthyrning-tider/-tillbaka/-alder/-skada: steg, frågor.
// Kan köras flera gånger.
//
//   php tools/arkiv/andreas-svar-1205-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/andreas-svar-1205-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// Hela texter: sökväg => [sv, en, de]
$T = [
  'pages.boende.know.items.1.text' => [
    'Bokningsavgift när du bokar online (80 kr på telefon eller mejl).',
    'Booking fee when you book online (SEK 80 by phone or email).',
    'Buchungsgebühr bei Online-Buchung (80 SEK per Telefon oder E-Mail).'],
  'pages.boende.know.items.2.text' => [
    'Avbeställningsskydd online, per enhet (250 kr annars). Online sparar du 90 kr.',
    'Cancellation cover online, per unit (SEK 250 otherwise). Booking online saves you SEK 90.',
    'Stornoschutz online, pro Einheit (sonst 250 SEK). Online sparst du 90 SEK.'],
  'pages.boende.know.items.3.value' => ['30 %', '30%', '30 %'],
  'pages.boende.know.items.3.text' => [
    'betalar du inom 14 dagar, resten senast 30 dagar före ankomst. Bokar du senare betalar du allt direkt.',
    'is paid within 14 days, the rest no later than 30 days before arrival. If you book later, you pay everything at once.',
    'zahlst du innerhalb von 14 Tagen, den Rest spätestens 30 Tage vor der Ankunft. Buchst du später, zahlst du alles sofort.'],
  'pages.camping.season.cta' => ['Boka för- eller eftersäsong online', 'Book spring or autumn season online', 'Vor- oder Nachsaison online buchen'],
  'pages.camping.faq.items.1.a' => [
    'Platser för hela säsongen har en kö på cirka tio år, så de bokas inte här. För- och eftersäsongsplatser kan du boka, se För- och eftersäsong här på sidan.',
    'Pitches for the whole season have a waiting list of about ten years, so they are not booked here. Spring and autumn season pitches can be booked, see Spring and autumn season on this page.',
    'Für Plätze für die ganze Saison gibt es eine Warteliste von etwa zehn Jahren, deshalb werden sie hier nicht gebucht. Plätze für die Vor- und Nachsaison kannst du buchen, siehe Vor- und Nachsaison auf dieser Seite.'],
  'pages.uthyrning.boat.points.1.text' => [
    'Med fler blir båten för tung för att plana, och det tar för lång tid att komma ut. Fiskepaketen är för tre personer. En extra person i stugan kostar 750 kr per helg eller 1 500 kr per vecka och meddelas senast vid ankomst.',
    'With more people the boat gets too heavy to plane, and it takes too long to get out. The fishing packages are for three people. An extra person in the cabin costs SEK 750 per weekend or SEK 1,500 per week and must be notified on arrival at the latest.',
    'Mit mehr Personen wird das Boot zu schwer zum Gleiten, und die Fahrt dauert zu lange. Die Angelpakete gelten für drei Personen. Eine weitere Person in der Hütte kostet 750 SEK pro Wochenende oder 1 500 SEK pro Woche und muss spätestens bei der Ankunft gemeldet werden.'],
  'pages.uthyrning.steps.items.1.text' => [
    'Du hyr, betalar och hämtar under receptionens öppettider. Kajaker, kanoter, SUP:ar och trampbåtar ligger vid stora badstranden vid entrén. Hyr du motorbåt fyller du i en kreditkortsfullmakt.',
    'You rent, pay and pick up during reception opening hours. Kayaks, canoes, SUPs and pedal boats are at the large beach by the entrance. If you rent a motorboat, you fill in a credit card authorisation.',
    'Mieten, bezahlen und abholen können Sie während der Öffnungszeiten der Rezeption. Kajaks, Kanus, SUPs und Tretboote liegen am großen Badestrand beim Eingang. Wer ein Motorboot mietet, füllt eine Kreditkartenvollmacht aus.'],
  'pages.uthyrning.steps.items.2.text' => [
    'Lämna allt där du hämtade det. I högsäsong senast en timme innan receptionen stänger; andra tider får du veta när du hyr. Motorbåten lämnas före 18:00 på sommaren.',
    'Leave everything where you picked it up. In high season no later than one hour before reception closes; you will be told other times when you rent. The motorboat is returned before 18:00 in summer.',
    'Bringen Sie alles dorthin zurück, wo Sie es abgeholt haben. In der Hauptsaison spätestens eine Stunde, bevor die Rezeption schließt; andere Zeiten erfahren Sie beim Mieten. Das Motorboot wird im Sommer vor 18:00 Uhr zurückgegeben.'],
  'pages.uthyrning.faq.items.4.a' => [
    'Båtarna är inte försäkrade. Skada på båt eller motor betalar du själv, enligt offert från marinan, och därför fyller alla som hyr motorbåt i en kreditkortsfullmakt. Går kajak, kanot, SUP, trampbåt, vattencykel eller cykel sönder genom vårdslöshet får du betala för det.',
    'The boats are not insured. You pay for damage to the boat or engine yourself, according to a quote from the marina, which is why everyone who rents a motorboat fills in a credit card authorisation. If a kayak, canoe, SUP, pedal boat, water bike or bicycle is damaged through carelessness, you pay for it.',
    'Die Boote sind nicht versichert. Schäden an Boot oder Motor zahlen Sie selbst, nach Kostenvoranschlag der Marina; deshalb füllt jeder, der ein Motorboot mietet, eine Kreditkartenvollmacht aus. Wird ein Kajak, Kanu, SUP, Tretboot, Wasserfahrrad oder Fahrrad durch Fahrlässigkeit beschädigt, zahlen Sie dafür.'],
];
// Delar av texter: sökväg => [[sv sök, sv ersätt], [en …], [de …]]. En rad bort = ersätt med ''.
$D = [
  'pages.boende.more.sections.1.body' => [
    [["\n• Bokningsavgift 80 kr per bokning (40 kr när du bokar online).\n• Avbeställningsskydd 250 kr per enhet (200 kr när du bokar online).\n• Vid förhandsbokning betalas hela beloppet senast 30 dagar före ankomst.", ''],
     ['Duscharna i servicehusen har kortsystem: 5 kr för 3 minuter varmvatten.', 'Duscharna i servicehusen ingår.']],
    [["\n• Booking fee SEK 80 per booking (SEK 40 when you book online).\n• Cancellation protection SEK 250 per unit (SEK 200 when you book online).\n• For advance bookings, the full amount is paid no later than 30 days before arrival.", ''],
     ['The showers in the service buildings use a card system: SEK 5 for 3 minutes of hot water.', 'The showers in the service buildings are included.']],
    [["\n• Buchungsgebühr 80 SEK pro Buchung (40 SEK, wenn du online buchst).\n• Stornoschutz 250 SEK pro Einheit (200 SEK, wenn du online buchst).\n• Bei Vorabbuchung zahlst du den gesamten Betrag spätestens 30 Tage vor der Ankunft.", ''],
     ['Die Duschen in den Servicehäusern funktionieren mit Karte: 5 SEK für 3 Minuten Warmwasser.', 'Die Duschen in den Servicehäusern sind inklusive.']],
  ],
  'pages.bokningsregler.sections.11.body' => [
    [['vid extra personer tillkommer en kostnad och detta måste meddelas senast vid ankomst.', 'extra person i stuga tillkommer med 750 kr per helg eller 1 500 kr per vecka och måste meddelas senast vid ankomst.']],
    [['extra people cost extra and must be notified on arrival at the latest.', 'an extra person in the cabin costs SEK 750 per weekend or SEK 1,500 per week and must be notified on arrival at the latest.']],
    [['für weitere Personen fallen zusätzliche Kosten an, und sie müssen spätestens bei der Ankunft angemeldet werden.', 'eine weitere Person in der Hütte kostet 750 SEK pro Wochenende oder 1 500 SEK pro Woche und muss spätestens bei der Ankunft angemeldet werden.']],
  ],
];
// Ny fråga sist i Uthyrnings frågor: [q, a] per språk
$nyFraga = ['pages.uthyrning.faq.items', [
  ['Finns det en åldersgräns?', 'Den som hyr i receptionen måste vara 18 år. För barnen som paddlar eller trampar finns ingen åldersgräns.'],
  ['Is there an age limit?', 'The person renting at reception must be 18. There is no age limit for children paddling or pedalling.'],
  ['Gibt es eine Altersgrenze?', 'Wer an der Rezeption mietet, muss 18 Jahre alt sein. Für Kinder, die paddeln oder treten, gibt es keine Altersgrenze.'],
]];

function &ref(array &$a, string $path) { $r = &$a; foreach (explode('.', $path) as $k) { if (!is_array($r) || !array_key_exists($k, $r)) throw new RuntimeException("Saknas: $path"); $r = &$r[$k]; } return $r; }
// Översättningens nyckel: listelement med id skrivs @id (som CMS:et)
function nyckel(array $sv, string $path): string {
  $ut = []; $v = $sv;
  foreach (explode('.', $path) as $k) { $ut[] = (is_array($v) && array_is_list($v) && isset($v[$k]['id']) && is_string($v[$k]['id'])) ? '@' . $v[$k]['id'] : $k; $v = $v[$k] ?? null; }
  return implode('.', $ut);
}

$trad = ['sv' => $read("$in/site.json")];
foreach (['en', 'de'] as $l) $trad[$l] = $read("$in/site.$l.json");
$andrade = [];   // sökvägar vars text ändrats
$L = ['sv' => 0, 'en' => 1, 'de' => 2];
foreach ($L as $l => $i) {
  foreach ($T as $p => $txt) { $r = &ref($trad[$l], $p); $r = $txt[$i]; unset($r); $andrade[$p] = true; }
  foreach ($D as $p => $per) {
    $r = &ref($trad[$l], $p);
    foreach ($per[$i] as [$sok, $ers]) {
      if (str_contains($r, $sok)) $r = str_replace($sok, $ers, $r);
      elseif (!str_contains($r, $ers) || $ers === '') { if ($ers !== '' || str_contains($r, $sok)) fwrite(STDERR, "[$l] hittar inte i $p: " . mb_substr($sok, 0, 50) . "\n"); }
    }
    unset($r); $andrade[$p] = true;
  }
  [$lp, $fr] = $nyFraga;
  $lista = &ref($trad[$l], $lp);
  if (!in_array($fr[$i][0], array_column($lista, 'q'), true)) $lista[] = ['q' => $fr[$i][0], 'a' => $fr[$i][1]];
  $n = array_search($fr[$i][0], array_column($lista, 'q'), true);
  unset($lista);
  $andrade["$lp.$n.q"] = $andrade["$lp.$n.a"] = true;
}

$sv = $trad['sv'];
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
$tid = date('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $l) {
  file_put_contents("$out/site.$l.json", $enc($trad[$l]));
  file_put_contents("$out/site.$l.js", $js($trad[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  $store = $read("$inI18n/$l.json");
  foreach (array_keys($andrade) as $p) {
    $k = nyckel($sv, $p);
    if ($k !== $p) unset($store[$p]);   // gammal nyckel med index
    $store[$k] = ['text' => ref($trad[$l], $p), 'source' => ref($sv, $p), 'status' => 'approved', 'by' => $l === 'de' ? 'mattias (AI-utkast)' : 'mattias', 'at' => $tid];
  }
  file_put_contents("$outI18n/$l.json", $enc($store));
}
echo count($andrade), " texter ändrade i sv, en, de\n";
