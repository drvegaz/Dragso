<?php
// Uthyrning som en sida (2026-12-05, Claude Design-förslaget "Uthyrning" + "UthyrningMobil", rättat mot sajtens innehåll):
// topp med pris, snabbfakta, prislistan med filter och rader som fälls ut, tre steg, motorbåt och fiske, bastuflotten,
// vanliga frågor och kontakt. Innehållet läggs i pages.uthyrning (heading, lead, fakta, list, steps, boat, sauna, faq,
// contact) på sv/en/de; uthyrning.php ritar det. De gamla avsnitten (pages.uthyrning.sections) ligger kvar men visas inte.
// Raderna i listan har id (list.items.@kajak.name …), så att översättningarna följer med om de flyttas.
// Det som väntar på Andreas (frågorna uthyrning-* på /flytt) är inte med: tider, åldersgräns, återlämning, skador på
// annat än båtar, havskajakens priser utöver "från 350 kr". Fyll på i redigeringsläget när han har svarat.
// Sidfoten: kajak, kanot, SUP, trampbåt, vattencykel och cykel tas bort (de är samlade här, DR_SAMLAD i site.php).
// Görs en gång: finns pages.uthyrning.list redan, görs inget (använd --skriv-over för att skriva om allt).
//
//   php tools/uthyrning-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>] [--skriv-over]
declare(strict_types=1);
$args = array_values(array_filter(array_slice($argv, 1), fn($a) => !str_starts_with($a, '--')));
$skrivOver = in_array('--skriv-over', $argv, true);
[$in, $inI18n] = $args + [null, null];
$out = $args[2] ?? $in;
$outI18n = $args[3] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/uthyrning-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>] [--skriv-over]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$T = fn(string $sv, string $en, string $de) => ['__t' => [$sv, $en, $de]];

$rad = fn(array $a, array $b) => [$a, $b];
// Raderna i prislistan. kat: paddla, bat, land. bokaTyp: ja (kan förbokas), maste (måste bokas i förväg), nej (bara på plats).
// page: sidan bilden hämtas från och, med sidtext, länken "mer på egen sida".
$items = [
  ['id' => 'kajak', 'kat' => 'paddla', 'page' => 'kajak', 'bokaTyp' => 'ja',
    'name' => $T('Kajak', 'Kayak', 'Kajak'),
    'text' => $T('Sit on top, singel eller duo', 'Sit-on-top, single or tandem', 'Sit-on-top, Einer oder Zweier'),
    'pers' => $T('1–2', '1–2', '1–2'),
    'kort' => $T('90 kr/tim', 'SEK 90/hr', '90 SEK/Std.'),
    'heldag' => $T('300 kr', 'SEK 300', '300 SEK'),
    'boka' => $T('Heldag kan förbokas', 'Full day can be booked', 'Ganzer Tag buchbar'),
    'om' => $T('Sit on top-kajaker som är lätta att kliva i och ur, även för nybörjare. Singel eller duo. Kajakerna ligger vid den stora badstranden vid entrén.',
      'Sit-on-top kayaks that are easy to get in and out of, even for beginners. Single or tandem. The kayaks are at the large beach by the entrance.',
      'Sit-on-top-Kajaks, in die man leicht ein- und aussteigt, auch als Anfänger. Einer oder Zweier. Die Kajaks liegen am großen Badestrand beim Eingang.'),
    'punkter' => [
      $T('Heldag kan förbokas. Timhyra: kom till receptionen när du vill paddla, i mån av plats.', 'A full day can be booked in advance. By the hour: come to reception when you want to paddle, subject to availability.', 'Ein ganzer Tag kann vorab gebucht werden. Stundenweise: Kommen Sie zur Rezeption, wenn Sie paddeln möchten, solange verfügbar.'),
      $T('Flytväst och paddel ingår. Sjökort om du vill.', 'Life jacket and paddle included. Sea chart if you like.', 'Schwimmweste und Paddel inklusive. Seekarte auf Wunsch.')],
    'priser' => [
      [$T('Singel, per timme', 'Single, per hour', 'Einer, pro Stunde'), $T('90 kr', 'SEK 90', '90 SEK')],
      [$T('Singel, heldag', 'Single, full day', 'Einer, ganzer Tag'), $T('300 kr', 'SEK 300', '300 SEK')],
      [$T('Duo, per timme', 'Tandem, per hour', 'Zweier, pro Stunde'), $T('130 kr', 'SEK 130', '130 SEK')],
      [$T('Duo, heldag', 'Tandem, full day', 'Zweier, ganzer Tag'), $T('400 kr', 'SEK 400', '400 SEK')]],
    'knapp' => $T('Förboka heldag', 'Book a full day', 'Ganzen Tag buchen')],
  ['id' => 'havskajak', 'kat' => 'paddla', 'page' => '', 'bokaTyp' => 'maste',
    'name' => $T('Havskajak', 'Sea kayak', 'Seekajak'),
    'text' => $T('Singel, för längre turer', 'Single, for longer trips', 'Einer, für längere Touren'),
    'pers' => $T('1', '1', '1'),
    'kort' => $T('–', '–', '–'),
    'heldag' => $T('från 350 kr', 'from SEK 350', 'ab 350 SEK'),
    'boka' => $T('Senast dagen innan', 'Book the day before', 'Bis zum Vortag buchen'),
    'om' => $T('Havskajak för dig som vill paddla längre ut i skärgården.', 'A sea kayak for those who want to paddle further out into the archipelago.', 'Ein Seekajak für alle, die weiter hinaus in die Schären paddeln möchten.'),
    'punkter' => [
      $T('Bokas senast dagen innan.', 'Book no later than the day before.', 'Spätestens am Vortag buchen.'),
      $T('Flytväst och paddel ingår. Sjökort om du vill.', 'Life jacket and paddle included. Sea chart if you like.', 'Schwimmweste und Paddel inklusive. Seekarte auf Wunsch.')],
    'priser' => [[$T('Heldag', 'Full day', 'Ganzer Tag'), $T('från 350 kr', 'from SEK 350', 'ab 350 SEK')]],
    'knapp' => $T('Boka havskajak', 'Book a sea kayak', 'Seekajak buchen')],
  ['id' => 'kanot', 'kat' => 'paddla', 'page' => 'kanot', 'bokaTyp' => 'ja',
    'name' => $T('Kanot', 'Canoe', 'Kanu'),
    'text' => $T('Linder-kanot', 'Linder canoe', 'Linder-Kanu'),
    'pers' => $T('3 vuxna, eller 2 vuxna och 2 barn', '3 adults, or 2 adults and 2 children', '3 Erwachsene oder 2 Erwachsene und 2 Kinder'),
    'kort' => $T('90 kr/tim', 'SEK 90/hr', '90 SEK/Std.'),
    'heldag' => $T('300 kr', 'SEK 300', '300 SEK'),
    'boka' => $T('Heldag kan förbokas', 'Full day can be booked', 'Ganzer Tag buchbar'),
    'om' => $T('Fem Linder-kanoter för en lugn tur längs stränderna. Kanoterna ligger vid den stora badstranden vid entrén.', 'Five Linder canoes for a calm trip along the shores. The canoes are at the large beach by the entrance.', 'Fünf Linder-Kanus für eine ruhige Tour entlang der Ufer. Die Kanus liegen am großen Badestrand beim Eingang.'),
    'punkter' => [
      $T('Heldag kan förbokas. Timhyra: kom till receptionen, i mån av plats.', 'A full day can be booked in advance. By the hour: come to reception, subject to availability.', 'Ein ganzer Tag kann vorab gebucht werden. Stundenweise: an der Rezeption, solange verfügbar.'),
      $T('Flytvästar och paddlar ingår. Sjökort om du vill.', 'Life jackets and paddles included. Sea chart if you like.', 'Schwimmwesten und Paddel inklusive. Seekarte auf Wunsch.')],
    'priser' => [
      [$T('Per timme', 'Per hour', 'Pro Stunde'), $T('90 kr', 'SEK 90', '90 SEK')],
      [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('300 kr', 'SEK 300', '300 SEK')]],
    'knapp' => $T('Förboka heldag', 'Book a full day', 'Ganzen Tag buchen')],
  ['id' => 'sup', 'kat' => 'paddla', 'page' => 'sup', 'bokaTyp' => 'ja',
    'name' => $T('SUP', 'SUP', 'SUP'),
    'text' => $T('Fast eller uppblåsbar bräda', 'Hard or inflatable board', 'Festes oder aufblasbares Board'),
    'pers' => $T('1', '1', '1'),
    'kort' => $T('125 kr/tim', 'SEK 125/hr', '125 SEK/Std.'),
    'heldag' => $T('350 kr', 'SEK 350', '350 SEK'),
    'boka' => $T('Heldag kan förbokas', 'Full day can be booked', 'Ganzer Tag buchbar'),
    'om' => $T('Stå upp och paddla från badstranden. Välj fast eller uppblåsbar bräda. Brädorna ligger vid den stora badstranden vid entrén.', 'Stand up and paddle from the beach. Choose a hard or an inflatable board. The boards are at the large beach by the entrance.', 'Im Stehen vom Badestrand aus paddeln. Wählen Sie ein festes oder ein aufblasbares Board. Die Boards liegen am großen Badestrand beim Eingang.'),
    'punkter' => [
      $T('Heldag kan förbokas. Timhyra: kom till receptionen, i mån av plats.', 'A full day can be booked in advance. By the hour: come to reception, subject to availability.', 'Ein ganzer Tag kann vorab gebucht werden. Stundenweise: an der Rezeption, solange verfügbar.'),
      $T('Flytväst och SUP-paddel ingår.', 'Life jacket and SUP paddle included.', 'Schwimmweste und SUP-Paddel inklusive.')],
    'priser' => [
      [$T('Per timme', 'Per hour', 'Pro Stunde'), $T('125 kr', 'SEK 125', '125 SEK')],
      [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('350 kr', 'SEK 350', '350 SEK')]],
    'knapp' => $T('Förboka heldag', 'Book a full day', 'Ganzen Tag buchen')],
  ['id' => 'trampbat', 'kat' => 'bat', 'page' => 'trampbat', 'bokaTyp' => 'ja',
    'name' => $T('Trampbåt', 'Pedal boat', 'Tretboot'),
    'text' => $T('För familjen, lugnt tempo', 'For the family, at an easy pace', 'Für die Familie, in ruhigem Tempo'),
    'pers' => $T('högst 4', 'up to 4', 'höchstens 4'),
    'kort' => $T('350 kr/tim', 'SEK 350/hr', '350 SEK/Std.'),
    'heldag' => $T('800 kr', 'SEK 800', '800 SEK'),
    'boka' => $T('Heldag kan förbokas', 'Full day can be booked', 'Ganzer Tag buchbar'),
    'om' => $T('Trampbåt för upp till fyra personer. Tre båtar ligger vid den stora badplatsen vid entrén och två på stora bryggan i Borgmästarefjärden.', 'Pedal boat for up to four people. Three boats are at the large beach by the entrance and two at the big jetty in Borgmästarefjärden.', 'Tretboot für bis zu vier Personen. Drei Boote liegen am großen Badeplatz beim Eingang und zwei am großen Steg im Borgmästarefjärden.'),
    'punkter' => [
      $T('Heldag kan förbokas. Kortare tid: kom till receptionen.', 'A full day can be booked in advance. Shorter times: come to reception.', 'Ein ganzer Tag kann vorab gebucht werden. Kürzer: an der Rezeption.'),
      $T('Flytvästar och sjökort ingår.', 'Life jackets and sea chart included.', 'Schwimmwesten und Seekarte inklusive.')],
    'priser' => [
      [$T('1 timme', '1 hour', '1 Stunde'), $T('350 kr', 'SEK 350', '350 SEK')],
      [$T('2 timmar', '2 hours', '2 Stunden'), $T('550 kr', 'SEK 550', '550 SEK')],
      [$T('4 timmar', '4 hours', '4 Stunden'), $T('680 kr', 'SEK 680', '680 SEK')],
      [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('800 kr', 'SEK 800', '800 SEK')]],
    'knapp' => $T('Förboka heldag', 'Book a full day', 'Ganzen Tag buchen')],
  ['id' => 'vattencykel', 'kat' => 'bat', 'page' => 'vattencykel', 'bokaTyp' => 'nej',
    'name' => $T('Vattencykel', 'Water bike', 'Wasserfahrrad'),
    'text' => $T('Singel eller duo', 'Single or double', 'Einer oder Zweier'),
    'pers' => $T('1–2', '1–2', '1–2'),
    'kort' => $T('150 kr/tim', 'SEK 150/hr', '150 SEK/Std.'),
    'heldag' => $T('–', '–', '–'),
    'boka' => $T('Fråga i receptionen', 'Ask at reception', 'An der Rezeption fragen'),
    'om' => $T('Vattencykel för en eller två, nya sedan 2024. Finns vid den stora badplatsen vid entrén och på stora bryggan i Borgmästarefjärden.', 'Water bikes for one or two, new since 2024. At the large beach by the entrance and at the big jetty in Borgmästarefjärden.', 'Wasserfahrräder für eine oder zwei Personen, neu seit 2024. Am großen Badeplatz beim Eingang und am großen Steg im Borgmästarefjärden.'),
    'punkter' => [
      $T('Hyrs per timme. Fråga i receptionen.', 'Rented by the hour. Ask at reception.', 'Stundenweise. Fragen Sie an der Rezeption.'),
      $T('Flytvästar ingår.', 'Life jackets included.', 'Schwimmwesten inklusive.')],
    'priser' => [
      [$T('Singel, per timme', 'Single, per hour', 'Einer, pro Stunde'), $T('150 kr', 'SEK 150', '150 SEK')],
      [$T('Duo, per timme', 'Double, per hour', 'Zweier, pro Stunde'), $T('250 kr', 'SEK 250', '250 SEK')]],
    'knapp' => $T('Ring receptionen', 'Call reception', 'Rezeption anrufen')],
  ['id' => 'motorbat', 'kat' => 'bat', 'page' => 'motorbat', 'bokaTyp' => 'maste',
    'name' => $T('Motorbåt', 'Motorboat', 'Motorboot'),
    'text' => $T('Master 500, 30–50 hk', 'Master 500, 30–50 hp', 'Master 500, 30–50 PS'),
    'pers' => $T('3 rekommenderas', '3 recommended', '3 empfohlen'),
    'kort' => $T('–', '–', '–'),
    'heldag' => $T('1 390–2 230 kr', 'SEK 1,390–2,230', '1.390–2.230 SEK'),
    'boka' => $T('Senast dagen innan', 'Book the day before', 'Bis zum Vortag buchen'),
    'om' => $T('Egen båt i skärgården för dagen, också för sportfiske. Utlämning 08:15–10:00 och inlämning före 18:00 på sommaren.', 'Your own boat in the archipelago for the day, also for sport fishing. Pick-up 08:15–10:00 and return before 18:00 in summer.', 'Ein eigenes Boot in den Schären für einen Tag, auch zum Angeln. Ausgabe 08:15–10:00 und Rückgabe vor 18:00 Uhr im Sommer.'),
    'punkter' => [
      $T('Bokas senast dagen innan.', 'Book no later than the day before.', 'Spätestens am Vortag buchen.'),
      $T('Master 500 på 30 och 40–50 hk hyrs bara ut till incheckade gäster.', 'The Master 500 with 30 and 40–50 hp is only rented to checked-in guests.', 'Die Master 500 mit 30 und 40–50 PS wird nur an eingecheckte Gäste vermietet.'),
      $T('Bensinen ingår inte: du betalar för det du gör av med.', 'Fuel is not included: you pay for what you use.', 'Benzin ist nicht inklusive: Sie zahlen, was Sie verbrauchen.'),
      $T('Sjökort, flytvästar och ankare ingår.', 'Sea chart, life jackets and anchor included.', 'Seekarte, Schwimmwesten und Anker inklusive.'),
      $T('Båtarna är inte försäkrade. Du fyller i en kreditkortsfullmakt när båten lämnas ut.', 'The boats are not insured. You fill in a credit card authorisation when you pick up the boat.', 'Die Boote sind nicht versichert. Bei der Übergabe füllen Sie eine Kreditkartenvollmacht aus.')],
    'priser' => [
      [$T('Master 500 Pro, 50 hk', 'Master 500 Pro, 50 hp', 'Master 500 Pro, 50 PS'), $T('2 230 kr', 'SEK 2,230', '2.230 SEK')],
      [$T('Master 500, 40–50 hk, bara gäster', 'Master 500, 40–50 hp, guests only', 'Master 500, 40–50 PS, nur Gäste'), $T('1 630 kr', 'SEK 1,630', '1.630 SEK')],
      [$T('Master 500, 30 hk, bara gäster', 'Master 500, 30 hp, guests only', 'Master 500, 30 PS, nur Gäste'), $T('1 390 kr', 'SEK 1,390', '1.390 SEK')]],
    'knapp' => $T('Boka motorbåt', 'Book a motorboat', 'Motorboot buchen'),
    'sidtext' => $T('Mer om motorbåtarna', 'More about the motorboats', 'Mehr über die Motorboote')],
  ['id' => 'bastuflotte', 'kat' => 'bat', 'page' => 'bastuflotte', 'bokaTyp' => 'ja',
    'name' => $T('Bastuflotte', 'Sauna raft', 'Saunafloß'),
    'text' => $T('Bastu och badtunna på vattnet', 'Sauna and hot tub on the water', 'Sauna und Badezuber auf dem Wasser'),
    'pers' => $T('upp till 11', 'up to 11', 'bis zu 11'),
    'kort' => $T('2 800 kr / 3 tim', 'SEK 2,800 / 3 hrs', '2.800 SEK / 3 Std.'),
    'heldag' => $T('6 000 kr', 'SEK 6,000', '6.000 SEK'),
    'boka' => $T('Förbokas', 'Book in advance', 'Vorab buchen'),
    'om' => $T('Vedeldad bastu och badtunna ute på vattnet, året runt. Hela flotten är er.', 'Wood-fired sauna and hot tub out on the water, all year round. The whole raft is yours.', 'Holzbeheizte Sauna und Badezuber draußen auf dem Wasser, das ganze Jahr. Das ganze Floß gehört Ihnen.'),
    'punkter' => [
      $T('För sällskap upp till 11 personer.', 'For groups of up to 11 people.', 'Für Gruppen bis zu 11 Personen.'),
      $T('Bokningsbar året runt. 1 maj–31 augusti bokar du på nätet.', 'Bookable all year. From 1 May to 31 August you book online.', 'Das ganze Jahr buchbar. Vom 1. Mai bis 31. August online.')],
    'priser' => [
      [$T('3 timmar', '3 hours', '3 Stunden'), $T('2 800 kr', 'SEK 2,800', '2.800 SEK')],
      [$T('4 timmar', '4 hours', '4 Stunden'), $T('3 200 kr', 'SEK 3,200', '3.200 SEK')],
      [$T('Heldag 09:00–21:00', 'Full day 09:00–21:00', 'Ganzer Tag 09:00–21:00'), $T('6 000 kr', 'SEK 6,000', '6.000 SEK')]],
    'knapp' => $T('Boka bastuflotten', 'Book the sauna raft', 'Saunafloß buchen'),
    'sidtext' => $T('Bilder och mer på egen sida', 'Photos and more on its own page', 'Bilder und mehr auf eigener Seite')],
  ['id' => 'cykel', 'kat' => 'land', 'page' => 'cykel', 'bokaTyp' => 'ja',
    'name' => $T('Cykel', 'Bike', 'Fahrrad'),
    'text' => $T('Monark med korg och pakethållare', 'Monark with basket and rack', 'Monark mit Korb und Gepäckträger'),
    'pers' => $T('1', '1', '1'),
    'kort' => $T('100 kr / 4 tim', 'SEK 100 / 4 hrs', '100 SEK / 4 Std.'),
    'heldag' => $T('150 kr', 'SEK 150', '150 SEK'),
    'boka' => $T('Heldag kan förbokas', 'Full day can be booked', 'Ganzer Tag buchbar'),
    'om' => $T('Monark-cyklar med korg fram och pakethållare, för en tur runt ön eller in till Karlskrona. Det går en cykelväg hela vägen, cirka 3 km till centrum.', 'Monark bikes with a front basket and rack, for a ride around the island or into Karlskrona. There is a cycle path all the way, about 3 km to the centre.', 'Monark-Fahrräder mit Korb vorne und Gepäckträger, für eine Runde um die Insel oder nach Karlskrona. Ein Radweg führt den ganzen Weg, etwa 3 km bis ins Zentrum.'),
    'punkter' => [
      $T('Heldag kan förbokas. 4 timmar: kom till receptionen, i mån av plats.', 'A full day can be booked in advance. 4 hours: come to reception, subject to availability.', 'Ein ganzer Tag kann vorab gebucht werden. 4 Stunden: an der Rezeption, solange verfügbar.')],
    'priser' => [
      [$T('4 timmar', '4 hours', '4 Stunden'), $T('100 kr', 'SEK 100', '100 SEK')],
      [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('150 kr', 'SEK 150', '150 SEK')]],
    'knapp' => $T('Förboka heldag', 'Book a full day', 'Ganzen Tag buchen')],
];

$sida = [
  'eyebrow' => $T('Uthyrning', 'Rentals', 'Verleih'),
  'heading' => $T('Hyr det du behöver för dagen.', 'Rent what you need for the day.', 'Leihen Sie, was Sie für den Tag brauchen.'),
  'lead' => $T('Kajak, havskajak, kanot, SUP, trampbåt, motorbåt, cykel och bastuflotte. Allt hyrs i receptionen, både för dig som bor här och för dig som kommer över dagen.',
    'Kayak, sea kayak, canoe, SUP, pedal boat, motorboat, bike and sauna raft. Everything is rented at reception, whether you are staying here or visiting for the day.',
    'Kajak, Seekajak, Kanu, SUP, Tretboot, Motorboot, Fahrrad und Saunafloß. Alles wird an der Rezeption vermietet, für Gäste und für Tagesbesucher.'),
  'cta' => $T('Se alla priser', 'See all prices', 'Alle Preise ansehen'),
  'heroImage' => 'assets/img/sidor/uthyrning/kajaker-fjarden.jpg',
  'heroAlt' => $T('Kajaker på fjärden', 'Kayaks on the bay', 'Kajaks auf der Bucht'),
  'badge' => ['price' => $T('90 kr', 'SEK 90', '90 SEK'), 'name' => $T('Kajak eller kanot', 'Kayak or canoe', 'Kajak oder Kanu'),
    'note' => $T('per timme, heldag 300 kr', 'per hour, full day SEK 300', 'pro Stunde, ganzer Tag 300 SEK')],
  'fakta' => [
    ['label' => $T('Hyr i timmar', 'Rent by the hour', 'Stundenweise'), 'title' => $T('Kom till receptionen', 'Come to reception', 'An der Rezeption'), 'text' => $T('I mån av plats, ingen förbokning', 'Subject to availability, no advance booking', 'Solange verfügbar, ohne Vorbuchung')],
    ['label' => $T('Hyr hel dag', 'Rent a full day', 'Ganzer Tag'), 'title' => $T('Kan förbokas', 'Can be booked', 'Vorab buchbar'), 'text' => $T('Kajak, kanot, SUP, trampbåt och cykel', 'Kayak, canoe, SUP, pedal boat and bike', 'Kajak, Kanu, SUP, Tretboot und Fahrrad')],
    ['label' => $T('Motorbåt', 'Motorboat', 'Motorboot'), 'title' => $T('Boka senast dagen innan', 'Book the day before', 'Bis zum Vortag buchen'), 'text' => $T('Gäller även havskajak', 'Also for sea kayaks', 'Gilt auch für Seekajaks')],
    ['label' => $T('Friskvård', 'Wellness allowance', 'Gesundheitsbudget'), 'title' => $T('Betala med bidraget', 'Pay with your allowance', 'Mit dem Zuschuss bezahlen'), 'text' => $T('Via Epassi och Benefits', 'Via Epassi and Benefits', 'Über Epassi und Benefits')],
  ],
  'list' => [
    'title' => $T('Allt du kan hyra', 'Everything you can rent', 'Alles, was Sie leihen können'),
    'text' => $T('Tryck på en rad för att läsa mer och se alla priser.', 'Tap a row to read more and see all prices.', 'Tippen Sie auf eine Zeile, um mehr zu lesen und alle Preise zu sehen.'),
    'filters' => ['alla' => $T('Allt', 'All', 'Alle'), 'paddla' => $T('Paddla', 'Paddle', 'Paddeln'), 'bat' => $T('Båtar och flotte', 'Boats and raft', 'Boote und Floß'), 'land' => $T('Cykel', 'Bike', 'Fahrrad')],
    'cols' => [$T('Utrustning', 'Equipment', 'Ausrüstung'), $T('Personer', 'People', 'Personen'), $T('Kort tid', 'Short time', 'Kurz'), $T('Heldag', 'Full day', 'Ganzer Tag'), $T('Boka', 'Booking', 'Buchung')],
    'know' => $T('Bra att veta', 'Good to know', 'Gut zu wissen'),
    'note' => $T('Flytväst ingår i allt du hyr på vattnet.', 'A life jacket is included with everything you rent on the water.', 'Eine Schwimmweste ist bei allem inklusive, was Sie auf dem Wasser leihen.'),
    'items' => $items,
  ],
  'steps' => [
    'eyebrow' => $T('Så går det till', 'How it works', 'So geht es'),
    'title' => $T('Tre steg från receptionen till vattnet', 'Three steps from reception to the water', 'Drei Schritte von der Rezeption aufs Wasser'),
    'items' => [
      ['name' => $T('Boka eller kom förbi', 'Book or drop by', 'Buchen oder vorbeikommen'), 'text' => $T('Hel dag kan du förboka på telefon eller mejl. Vill du hyra några timmar kommer du till receptionen. Motorbåt och havskajak bokas senast dagen innan.', 'You can book a full day by phone or email. For a few hours, come to reception. Motorboats and sea kayaks are booked no later than the day before.', 'Einen ganzen Tag können Sie per Telefon oder E-Mail buchen. Für ein paar Stunden kommen Sie zur Rezeption. Motorboot und Seekajak spätestens am Vortag buchen.')],
      ['name' => $T('Hämta i receptionen', 'Collect at reception', 'An der Rezeption abholen'), 'text' => $T('Betala i receptionen. Kajaker, kanoter, SUP:ar och trampbåtar ligger vid stora badstranden vid entrén. Hyr du motorbåt fyller du i en kreditkortsfullmakt.', 'Pay at reception. Kayaks, canoes, SUPs and pedal boats are at the large beach by the entrance. If you rent a motorboat, you fill in a credit card authorisation.', 'Bezahlen Sie an der Rezeption. Kajaks, Kanus, SUPs und Tretboote liegen am großen Badestrand beim Eingang. Wer ein Motorboot mietet, füllt eine Kreditkartenvollmacht aus.')],
      ['name' => $T('Lämna tillbaka', 'Return', 'Zurückgeben'), 'text' => $T('Lämna allt där du hämtade det. Motorbåten lämnas före 18:00 på sommaren.', 'Leave everything where you picked it up. The motorboat is returned before 18:00 in summer.', 'Bringen Sie alles dorthin zurück, wo Sie es abgeholt haben. Das Motorboot wird im Sommer vor 18:00 Uhr zurückgegeben.')],
    ],
  ],
  'boat' => [
    'eyebrow' => $T('Motorbåt och fiske', 'Motorboat and fishing', 'Motorboot und Angeln'),
    'title' => $T('Egen båt i skärgården. Bra att veta innan du åker.', 'Your own boat in the archipelago. Good to know before you go.', 'Ein eigenes Boot in den Schären. Gut zu wissen, bevor Sie losfahren.'),
    'text' => $T('Master 500 och Master 500 Pro, 30 till 50 hk, 1 390–2 230 kr för dagen. Bensin tillkommer. Utlämning 08:15–10:00 och inlämning före 18:00 på sommaren.', 'Master 500 and Master 500 Pro, 30 to 50 hp, SEK 1,390–2,230 per day. Fuel is extra. Pick-up 08:15–10:00 and return before 18:00 in summer.', 'Master 500 und Master 500 Pro, 30 bis 50 PS, 1.390–2.230 SEK pro Tag. Benzin extra. Ausgabe 08:15–10:00 und Rückgabe vor 18:00 Uhr im Sommer.'),
    'image' => 'assets/img/sidor/gaddsafari/02.jpg',
    'imageAlt' => $T('Två fiskare med en stor gädda', 'Two anglers with a large pike', 'Zwei Angler mit einem großen Hecht'),
    'points' => [
      ['title' => $T('Båtarna är inte försäkrade.', 'The boats are not insured.', 'Die Boote sind nicht versichert.'), 'text' => $T('Skada på båten betalar du själv, enligt offert från marinan. Du fyller i en kreditkortsfullmakt när båten lämnas ut.', 'You pay for any damage to the boat yourself, according to a quote from the marina. You fill in a credit card authorisation when you pick up the boat.', 'Schäden am Boot zahlen Sie selbst, nach Kostenvoranschlag der Marina. Bei der Übergabe füllen Sie eine Kreditkartenvollmacht aus.')],
      ['title' => $T('Tre personer per båt.', 'Three people per boat.', 'Drei Personen pro Boot.'), 'text' => $T('Med fler blir båten för tung för att plana, och det tar för lång tid att komma ut. Fiskepaketen är för tre personer; en extra person kostar extra och meddelas senast vid ankomst.', 'With more people the boat gets too heavy to plane, and it takes too long to get out. The fishing packages are for three people; an extra person costs extra and must be notified on arrival at the latest.', 'Mit mehr Personen wird das Boot zu schwer zum Gleiten, und die Fahrt dauert zu lange. Die Angelpakete gelten für drei Personen; eine weitere Person kostet extra und muss spätestens bei der Ankunft gemeldet werden.')],
      ['title' => $T('Catch and release.', 'Catch and release.', 'Catch and Release.'), 'text' => $T('En gädda per person och båt får tas upp, mellan 40 och 75 cm. Rovfiske leder till att du avvisas från båten utan återbetalning.', 'One pike per person and boat may be kept, between 40 and 75 cm. Overfishing means you will be removed from the boat without a refund.', 'Ein Hecht pro Person und Boot darf mitgenommen werden, zwischen 40 und 75 cm. Raubfischerei führt dazu, dass Sie ohne Erstattung vom Boot verwiesen werden.')],
    ],
    'label' => $T('Läs alla fiske- och båtregler', 'Read all fishing and boat rules', 'Alle Angel- und Bootsregeln lesen'),
  ],
  'sauna' => [
    'meta' => $T('Året runt · upp till 11 pers · från 3 timmar', 'All year · up to 11 people · from 3 hours', 'Ganzjährig · bis zu 11 Pers. · ab 3 Stunden'),
    'title' => $T('Hyr hela bastuflotten', 'Rent the whole sauna raft', 'Das ganze Saunafloß mieten'),
    'text' => $T('Vedeldad bastu och badtunna ute på vattnet, för sällskap och firanden. Från 2 800 kr.', 'Wood-fired sauna and hot tub out on the water, for groups and celebrations. From SEK 2,800.', 'Holzbeheizte Sauna und Badezuber draußen auf dem Wasser, für Gruppen und Feiern. Ab 2.800 SEK.'),
    'label' => $T('Läs mer om bastuflotten', 'Read more about the sauna raft', 'Mehr über das Saunafloß'),
    'image' => 'assets/img/sidor/bastuflotte/01.jpg',
    'imageAlt' => $T('Bastuflotten med badtunna', 'The sauna raft with hot tub', 'Das Saunafloß mit Badezuber'),
  ],
  'faq' => [
    'eyebrow' => $T('Vanliga frågor', 'Frequently asked questions', 'Häufige Fragen'),
    'title' => $T('Om att hyra', 'About renting', 'Rund ums Leihen'),
    'label' => $T('Alla vanliga frågor', 'All frequently asked questions', 'Alle häufigen Fragen'),
    'items' => [
      ['q' => $T('Kan jag hyra utan att bo på Dragsö?', 'Can I rent without staying at Dragsö?', 'Kann ich leihen, ohne auf Dragsö zu wohnen?'), 'a' => $T('Ja, nästan allt. Motorbåtarna Master 500 på 30 och 40–50 hk hyrs bara ut till incheckade gäster. Skärgårdsbåten från stan kostar 32 kr på sommaren.', 'Yes, almost everything. The Master 500 motorboats with 30 and 40–50 hp are only rented to checked-in guests. The archipelago boat from town costs SEK 32 in summer.', 'Ja, fast alles. Die Motorboote Master 500 mit 30 und 40–50 PS werden nur an eingecheckte Gäste vermietet. Das Schärenboot aus der Stadt kostet im Sommer 32 SEK.')],
      ['q' => $T('Kan jag boka i förväg?', 'Can I book in advance?', 'Kann ich vorab buchen?'), 'a' => $T('Heldag på kajak, kanot, SUP, trampbåt och cykel kan förbokas. Vill du hyra några timmar kommer du till receptionen, i mån av plats. Motorbåt och havskajak bokas senast dagen innan.', 'A full day of kayak, canoe, SUP, pedal boat and bike can be booked in advance. For a few hours, come to reception, subject to availability. Motorboats and sea kayaks are booked no later than the day before.', 'Einen ganzen Tag mit Kajak, Kanu, SUP, Tretboot und Fahrrad können Sie vorab buchen. Für ein paar Stunden kommen Sie zur Rezeption, solange verfügbar. Motorboot und Seekajak spätestens am Vortag buchen.')],
      ['q' => $T('Ingår flytväst?', 'Is a life jacket included?', 'Ist eine Schwimmweste inklusive?'), 'a' => $T('Ja, i allt du hyr på vattnet. Sjökort ingår om du vill.', 'Yes, with everything you rent on the water. A sea chart is included if you like.', 'Ja, bei allem, was Sie auf dem Wasser leihen. Eine Seekarte gibt es auf Wunsch dazu.')],
      ['q' => $T('Kan jag betala med friskvårdsbidraget?', 'Can I pay with my wellness allowance?', 'Kann ich mit dem Gesundheitsbudget bezahlen?'), 'a' => $T('Ja, via Epassi och Benefits. Det gäller bland annat paddling, cykel och motorbåt.', 'Yes, via Epassi and Benefits. It applies to paddling, bikes and motorboats, among other things.', 'Ja, über Epassi und Benefits. Das gilt unter anderem für Paddeln, Fahrrad und Motorboot.')],
      ['q' => $T('Vad händer om något går sönder?', 'What if something breaks?', 'Was passiert, wenn etwas kaputtgeht?'), 'a' => $T('Båtarna är inte försäkrade. Skada på båt eller motor betalar du själv, enligt offert från marinan. Därför fyller alla som hyr motorbåt i en kreditkortsfullmakt.', 'The boats are not insured. You pay for damage to the boat or engine yourself, according to a quote from the marina. That is why everyone who rents a motorboat fills in a credit card authorisation.', 'Die Boote sind nicht versichert. Schäden an Boot oder Motor zahlen Sie selbst, nach Kostenvoranschlag der Marina. Deshalb füllt jeder, der ein Motorboot mietet, eine Kreditkartenvollmacht aus.')],
    ],
  ],
  'contact' => [
    'title' => $T('Vill du boka något i förväg?', 'Want to book something in advance?', 'Möchten Sie etwas vorab buchen?'),
    'text' => $T('Ring eller mejla receptionen, så lägger vi undan det till dig.', 'Call or email reception and we will set it aside for you.', 'Rufen Sie an oder schreiben Sie der Rezeption, dann legen wir es für Sie zurück.'),
  ],
];

// Plattar ut texterna: [logisk nyckel => [sv, en, de]] och bygger datan per språk (k = 0, 1, 2).
$texter = [];
$bygg = function ($v, string $nyckel, int $k) use (&$bygg, &$texter) {
  if (is_array($v) && isset($v['__t'])) { $texter[$nyckel] = $v['__t']; return $v['__t'][$k]; }
  if (!is_array($v)) return $v;
  $ut = [];
  foreach ($v as $n => $x) {
    $del = is_array($x) && isset($x['id']) ? '@' . $x['id'] : (string)$n;
    $ut[$n] = $bygg($x, "$nyckel.$del", $k);
  }
  return $ut;
};

// Sidfoten: de samlade sidorna tas bort ur gruppernas listor (Uthyrning står kvar). Raderna har bara 'page'.
$samlade = ['kajak', 'kanot', 'sup', 'trampbat', 'vattencykel', 'cykel'];
$sidfot = function (array &$d) use ($samlade): void {
  foreach ((array)($d['footer']['groups'] ?? []) as $g => $grp)
    $d['footer']['groups'][$g]['items'] = array_values(array_filter((array)($grp['items'] ?? []), fn($it) => !in_array($it['page'] ?? '', $samlade, true)));
};

$sv = $read("$in/site.json");
if (isset($sv['pages']['uthyrning']['list']) && !$skrivOver) exit("pages.uthyrning.list finns redan. Inget gjort (--skriv-over skriver om allt).\n");
foreach ($sida as $f => $v) $sv['pages']['uthyrning'][$f] = $bygg($v, "pages.uthyrning.$f", 0);
$sidfot($sv);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar (" . count($texter) . " texter)\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $k) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($sida as $f => $v) $site['pages']['uthyrning'][$f] = $bygg($v, "pages.uthyrning.$f", $k);
  $sidfot($site);
  foreach ($texter as $nyckel => $t) {
    if ($t[$k] === $t[0] && preg_match('/^[\d–\- ]*$/u', $t[0])) continue;   // bara siffror: ingen översättning behövs
    $store[$nyckel] = ['text' => $t[$k], 'source' => $t[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
