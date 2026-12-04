<?php
// Innehållet till genomgången för hand (fas 4), läses av tools/handgenomgang-in.php. $T(sv, en, de).
// Svenskan är sidans egen text, uppstädad: priser som tabell (pris), villkor under tabellen eller som fällbar text.
// "Vid frågor … kontakta receptionen" är borttaget, eftersom rutan Frågor? finns på alla sidor med mall.
// Nya avsnitt får id <gammalt id>-<bokstav>.
return fn(callable $T) => [

  // ---------- Omgång 1: aktiviteter och uthyrning ----------
  ['sida' => 'bastuflotte', 'ersatt' => 'a8639a8e', 'med' => [
    ['id' => 'a8639a8e-p', 'type' => 'pris', 'title' => $T('Pris för upp till 11 personer', 'Price for up to 11 people', 'Preis für bis zu 11 Personen'),
     'rows' => [
       [$T('3 timmar', '3 hours', '3 Stunden'), $T('2 800 kr', 'SEK 2,800', '2.800 SEK')],
       [$T('4 timmar', '4 hours', '4 Stunden'), $T('3 200 kr', 'SEK 3,200', '3.200 SEK')],
       [$T('Heldag 09:00–21:00', 'Full day 09:00–21:00', 'Ganzer Tag 09:00–21:00'), $T('6 000 kr', 'SEK 6,000', '6.000 SEK')],
     ],
     'note' => $T('Första tiden från kl. 13:00. Heldag: ved ingår, uppvärmning till ankomst ingår inte.',
       'The first time slot starts at 13:00. Full day: firewood is included, heating before arrival is not.',
       'Der erste Termin beginnt um 13:00 Uhr. Ganzer Tag: Holz ist inbegriffen, das Aufheizen vor der Ankunft nicht.')],
  ]],
  ['sida' => 'bastuflotte', 'ersatt' => 'aac3b5ee', 'med' => [
    ['id' => 'aac3b5ee-p', 'type' => 'pris', 'title' => $T('Mat och dryck till flotten', 'Food and drink for the raft', 'Essen und Getränke für das Floß'),
     'rows' => [
       [$T('Charkbricka', 'Charcuterie platter', 'Wurstplatte'), $T('159 kr/person', 'SEK 159/person', '159 SEK/Person')],
       [$T('Havsvikens ostbricka', 'Havsviken cheese platter', 'Havsvikens Käseplatte'), $T('159 kr/person', 'SEK 159/person', '159 SEK/Person')],
       [$T('Chark- och ostbricka', 'Charcuterie and cheese platter', 'Wurst- und Käseplatte'), $T('179 kr/person', 'SEK 179/person', '179 SEK/Person')],
     ],
     'note' => $T('När Restaurang Havsviken är öppen går det även att beställa pizza till bastuflotten.',
       'When Restaurang Havsviken is open, you can also order pizza to the sauna raft.',
       'Wenn das Restaurant Havsviken geöffnet hat, kann man auch Pizza auf das Saunafloß bestellen.')],
    ['id' => 'aac3b5ee-t', 'type' => 'text', 'title' => $T('Så bokar du', 'How to book', 'So buchen Sie'),
     'body' => $T('Bastuflotten går att boka online 1 maj–31 augusti. Andra datum skickar du en bokningsförfrågan, eller kontaktar oss.',
       'The sauna raft can be booked online from 1 May to 31 August. For other dates, send a booking request or contact us.',
       'Das Saunafloß kann vom 1. Mai bis 31. August online gebucht werden. Für andere Termine senden Sie eine Buchungsanfrage oder kontaktieren uns.')],
  ]],

  ['sida' => 'kajak', 'ersatt' => 'aefa583a', 'med' => [
    ['id' => 'aefa583a-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('Kajak singel, per timme', 'Single kayak, per hour', 'Einerkajak, pro Stunde'), $T('90 kr', 'SEK 90', '90 SEK')],
       [$T('Kajak singel, heldag', 'Single kayak, full day', 'Einerkajak, ganzer Tag'), $T('300 kr', 'SEK 300', '300 SEK')],
       [$T('Kajak duo, per timme', 'Double kayak, per hour', 'Zweierkajak, pro Stunde'), $T('130 kr', 'SEK 130', '130 SEK')],
       [$T('Kajak duo, heldag', 'Double kayak, full day', 'Zweierkajak, ganzer Tag'), $T('400 kr', 'SEK 400', '400 SEK')],
     ],
     'note' => $T('Heldag kan förhandsbokas.', 'A full day can be booked in advance.', 'Ein ganzer Tag kann vorab gebucht werden.')],
  ]],
  ['sida' => 'kajak', 'ersatt' => 'ae6b2932', 'med' => []],

  ['sida' => 'kanot', 'ersatt' => 'afbec87e', 'med' => [
    ['id' => 'afbec87e-t', 'type' => 'text', 'title' => $T('Paddla kanot i Karlskronas skärgård', 'Canoeing in the Karlskrona archipelago', 'Kanufahren im Schärengarten von Karlskrona'),
     'body' => $T("Välkommen att paddla kanot i Karlskrona skärgård hos oss på Dragsö Camping! Att paddla i Borgmästarefjärden är en fantastisk upplevelse.\n\nVi har fem kanoter av märket Linder för uthyrning. Rekommenderat antal är tre vuxna, eller två vuxna med två barn.\n\nKanoterna finns vid den stora badstranden vid entrén till campingen.",
       "Welcome to go canoeing in the Karlskrona archipelago with us at Dragsö Camping! Paddling in Borgmästarefjärden is a fantastic experience.\n\nWe have five Linder canoes for rent. We recommend three adults, or two adults with two children.\n\nThe canoes are at the large bathing beach by the campsite entrance.",
       "Willkommen zum Kanufahren im Schärengarten von Karlskrona bei uns auf Dragsö Camping! Im Borgmästarefjärden zu paddeln ist ein fantastisches Erlebnis.\n\nWir vermieten fünf Kanus der Marke Linder. Wir empfehlen drei Erwachsene oder zwei Erwachsene mit zwei Kindern.\n\nDie Kanus liegen am großen Badestrand beim Eingang zum Campingplatz.")],
    ['id' => 'afbec87e-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('Per timme', 'Per hour', 'Pro Stunde'), $T('90 kr', 'SEK 90', '90 SEK')],
       [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('300 kr', 'SEK 300', '300 SEK')],
     ],
     'note' => $T('Bara heldag kan förhandsbokas. Vill ni hyra några timmar kommer ni till receptionen när ni behöver kanoten, i mån av ledighet.',
       'Only a full day can be booked in advance. To rent by the hour, come to reception when you need the canoe, subject to availability.',
       'Nur ein ganzer Tag kann vorab gebucht werden. Stundenweise mieten Sie an der Rezeption, wenn Sie das Kanu brauchen, solange verfügbar.')],
  ]],

  ['sida' => 'sup', 'ersatt' => 'a45bac7e', 'med' => [
    ['id' => 'a45bac7e-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('Per timme', 'Per hour', 'Pro Stunde'), $T('125 kr', 'SEK 125', '125 SEK')],
       [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('350 kr', 'SEK 350', '350 SEK')],
     ],
     'note' => $T('Heldag kan förhandsbokas.', 'A full day can be booked in advance.', 'Ein ganzer Tag kann vorab gebucht werden.')],
  ]],

  ['sida' => 'trampbat', 'ersatt' => 'a9606d33', 'med' => [
    ['id' => 'a9606d33-t', 'type' => 'text', 'title' => $T('Trampbåt för hela familjen', 'Pedal boats for the whole family', 'Tretboote für die ganze Familie'),
     'body' => $T("Hyr en trampbåt hos oss i sommar, för familjen, paret eller vännerna.\n\nVi har fem trampbåtar: tre vid den stora badplatsen bredvid entrén till campingen och två på vår stora brygga i Borgmästarefjärden. En trampbåt rymmer högst fyra personer.",
       "Rent a pedal boat with us this summer, for the family, a couple or friends.\n\nWe have five pedal boats: three at the large bathing area next to the campsite entrance and two at our big jetty in Borgmästarefjärden. A pedal boat takes up to four people.",
       "Mieten Sie diesen Sommer ein Tretboot bei uns, für die Familie, zu zweit oder mit Freunden.\n\nWir haben fünf Tretboote: drei am großen Badeplatz neben dem Eingang zum Campingplatz und zwei an unserem großen Steg im Borgmästarefjärden. Ein Tretboot fasst höchstens vier Personen.")],
    ['id' => 'a9606d33-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('1 timme', '1 hour', '1 Stunde'), $T('350 kr', 'SEK 350', '350 SEK')],
       [$T('2 timmar', '2 hours', '2 Stunden'), $T('550 kr', 'SEK 550', '550 SEK')],
       [$T('4 timmar', '4 hours', '4 Stunden'), $T('680 kr', 'SEK 680', '680 SEK')],
       [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('800 kr', 'SEK 800', '800 SEK')],
     ],
     'note' => $T('Heldag kan förhandsbokas. Lån av sjökort och flytvästar ingår.',
       'A full day can be booked in advance. Nautical chart and life jackets are included.',
       'Ein ganzer Tag kann vorab gebucht werden. Seekarte und Schwimmwesten sind inbegriffen.')],
  ]],

  ['sida' => 'vattencykel', 'ersatt' => 'af1c8065', 'med' => [
    ['id' => 'af1c8065-t', 'type' => 'text', 'title' => $T('Singel eller duo', 'Single or double', 'Einer oder Zweier'),
     'body' => $T("Vattencyklarna är nya sedan 2024. Det finns två sorter: singel för en person och duo för två.\n\nBåda sorterna finns vid den stora badplatsen bredvid entrén till campingen och på vår stora brygga i Borgmästarefjärden.",
       "The water bikes are new since 2024. There are two kinds: single for one person and double for two.\n\nBoth kinds are at the large bathing area next to the campsite entrance and at our big jetty in Borgmästarefjärden.",
       "Die Wasserfahrräder sind seit 2024 neu. Es gibt zwei Arten: Einer für eine Person und Zweier für zwei.\n\nBeide Arten liegen am großen Badeplatz neben dem Eingang zum Campingplatz und an unserem großen Steg im Borgmästarefjärden.")],
    ['id' => 'af1c8065-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('Singel, per timme', 'Single, per hour', 'Einer, pro Stunde'), $T('150 kr', 'SEK 150', '150 SEK')],
       [$T('Duo, per timme', 'Double, per hour', 'Zweier, pro Stunde'), $T('250 kr', 'SEK 250', '250 SEK')],
     ],
     'note' => $T('Lån av flytvästar ingår.', 'Life jackets are included.', 'Schwimmwesten sind inbegriffen.')],
  ]],

  ['sida' => 'cykel', 'ersatt' => 'a898c596', 'med' => [
    ['id' => 'a898c596-t', 'type' => 'text', 'title' => $T('Cykla in till stan', 'Cycle into town', 'Mit dem Rad in die Stadt'),
     'body' => $T("Cykeln är det perfekta sättet att ta sig in till Karlskrona centrum. Det går en cykelväg hela vägen, och det är bara cirka 3 km till stadskärnan.\n\nVi har 20 cyklar för uthyrning, av märket Crescent med 3 växlar, korg fram och pakethållare bak.",
       "A bike is the perfect way to get into central Karlskrona. There is a cycle path all the way, and it is only about 3 km to the town centre.\n\nWe have 20 bikes for rent: Crescent bikes with 3 gears, a front basket and a rear rack.",
       "Mit dem Fahrrad kommt man am besten ins Zentrum von Karlskrona. Ein Radweg führt den ganzen Weg, und es sind nur etwa 3 km bis in die Innenstadt.\n\nWir vermieten 20 Fahrräder der Marke Crescent mit 3 Gängen, Korb vorne und Gepäckträger hinten.")],
    ['id' => 'a898c596-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('4 timmar', '4 hours', '4 Stunden'), $T('100 kr', 'SEK 100', '100 SEK')],
       [$T('Heldag', 'Full day', 'Ganzer Tag'), $T('150 kr', 'SEK 150', '150 SEK')],
     ],
     'note' => $T('Bara heldag kan förhandsbokas. Fyra timmar hyr ni i receptionen när ni behöver cykeln, i mån av ledighet.',
       'Only a full day can be booked in advance. Rent for four hours at reception when you need the bike, subject to availability.',
       'Nur ein ganzer Tag kann vorab gebucht werden. Vier Stunden mieten Sie an der Rezeption, wenn Sie das Rad brauchen, solange verfügbar.')],
  ]],

  ['sida' => 'motorbat', 'ersatt' => 'a2a2da1c', 'med' => [
    ['id' => 'a2a2da1c-t', 'type' => 'text', 'title' => $T('Master 500, den perfekta uthyrningsbåten', 'Master 500, the perfect rental boat', 'Master 500, das perfekte Mietboot'),
     'body' => $T("Hyr en båt i Karlskronas vackra skärgård: en exklusiv aluminiumbåt med upp till 50 hästkrafter.\n\nDet finns två sorters båtar:\n• Master 500 Pro med 50 hästkrafter och frontmonterad elmotor (Watersnake/Minn Kota)\n• Master 500 med 30–50 hästkrafter\n\nAlla båtar har Lowrance plotter (GPS) och spöhållare. Lån av inplastat sjökort, flytvästar och ankare ingår.",
       "Rent a boat in the beautiful Karlskrona archipelago: an exclusive aluminium boat with up to 50 horsepower.\n\nThere are two kinds of boats:\n• Master 500 Pro with 50 horsepower and a bow-mounted electric motor (Watersnake/Minn Kota)\n• Master 500 with 30–50 horsepower\n\nAll boats have a Lowrance plotter (GPS) and rod holders. A laminated nautical chart, life jackets and an anchor are included.",
       "Mieten Sie ein Boot im schönen Schärengarten von Karlskrona: ein exklusives Aluminiumboot mit bis zu 50 PS.\n\nEs gibt zwei Bootstypen:\n• Master 500 Pro mit 50 PS und Bug-Elektromotor (Watersnake/Minn Kota)\n• Master 500 mit 30–50 PS\n\nAlle Boote haben einen Lowrance-Plotter (GPS) und Rutenhalter. Laminierte Seekarte, Schwimmwesten und Anker sind inbegriffen.")],
    ['id' => 'a2a2da1c-p', 'type' => 'pris', 'title' => $T('Priser per dag', 'Prices per day', 'Preise pro Tag'),
     'rows' => [
       [$T('Master 500 Pro, 50 hk', 'Master 500 Pro, 50 hp', 'Master 500 Pro, 50 PS'), $T('2 230 kr', 'SEK 2,230', '2.230 SEK')],
       [$T('Master 500, 40–50 hk (bara incheckade gäster)', 'Master 500, 40–50 hp (checked-in guests only)', 'Master 500, 40–50 PS (nur eingecheckte Gäste)'), $T('1 630 kr', 'SEK 1,630', '1.630 SEK')],
       [$T('Master 500, 30 hk (bara incheckade gäster)', 'Master 500, 30 hp (checked-in guests only)', 'Master 500, 30 PS (nur eingecheckte Gäste)'), $T('1 390 kr', 'SEK 1,390', '1.390 SEK')],
     ],
     'note' => $T('Exklusive bensin: du betalar för det du förbrukar.', 'Fuel not included: you pay for what you use.', 'Ohne Benzin: Sie bezahlen, was Sie verbrauchen.')],
    ['id' => 'a2a2da1c-v', 'type' => 'fallbar', 'title' => $T('Villkor', 'Terms', 'Bedingungen'),
     'body' => $T("• Motorbåten bokas senast dagen innan.\n• Utlämning 08:15–10:00 och inlämning före 18:00 (sommarsäsongen).\n• En ifylld kreditkortsfullmakt krävs när du hyr, och görs när båten lämnas ut.\n• Båtarna är inte försäkrade. Uppstår skada på båten betalar du den enligt offert från marinan.",
       "• Book the motorboat no later than the day before.\n• Pick-up 08:15–10:00 and return before 18:00 (summer season).\n• A completed credit card authorisation is required when you rent, and is filled in when the boat is handed over.\n• The boats are not insured. If the boat is damaged, you pay for the repair according to a quote from the marina.",
       "• Das Motorboot wird spätestens am Vortag gebucht.\n• Ausgabe 08:15–10:00 und Rückgabe vor 18:00 (Sommersaison).\n• Eine ausgefüllte Kreditkartenvollmacht ist beim Mieten erforderlich und wird bei der Übergabe des Boots ausgefüllt.\n• Die Boote sind nicht versichert. Entsteht ein Schaden am Boot, zahlen Sie ihn nach Kostenvoranschlag der Marina.")],
    ['id' => 'a2a2da1c-k', 'type' => 'knappar', 'title' => $T('Älskar du att fiska?', 'Love fishing?', 'Angeln Sie gern?'),
     'links' => [['label' => $T('Sportfiske på Dragsö', 'Sport fishing at Dragsö', 'Sportangeln auf Dragsö'), 'href' => 'sportfiske']]],
  ]],

  ['sida' => 'aventyrsminigolf', 'ersatt' => 'aeb99be2', 'med' => [
    ['id' => 'aeb99be2-p', 'type' => 'pris', 'title' => $T('Pris', 'Price', 'Preis'),
     'rows' => [
       [$T('Vuxna och barn från 12 år', 'Adults and children from 12', 'Erwachsene und Kinder ab 12 Jahren'), $T('80 kr', 'SEK 80', '80 SEK')],
       [$T('Barn under 12 år', 'Children under 12', 'Kinder unter 12 Jahren'), $T('60 kr', 'SEK 60', '60 SEK')],
     ],
     'note' => $T("Grupper över 20 personer får paketpris. Är ni 15 eller fler, ring gärna och boka på 0455-153 54.\n\nPassa på att också prova biljardgolfen, kombinerad med minigolf.",
       "Groups of more than 20 get a package price. If you are 15 or more, please call and book on +46 455 153 54.\n\nWhy not also try billiard golf, combined with mini golf.",
       "Gruppen ab 20 Personen erhalten einen Paketpreis. Sind Sie 15 oder mehr, rufen Sie gern an und buchen unter +46 455 153 54.\n\nProbieren Sie auch Billardgolf, kombiniert mit Minigolf.")],
  ]],

  ['sida' => 'biljardgolf', 'ersatt' => 'afcb2f62', 'med' => [
    ['id' => 'afcb2f62-p', 'type' => 'pris', 'title' => $T('Pris', 'Price', 'Preis'),
     'rows' => [
       [$T('Vuxna och barn från 12 år', 'Adults and children from 12', 'Erwachsene und Kinder ab 12 Jahren'), $T('70 kr', 'SEK 70', '70 SEK')],
       [$T('Barn under 12 år', 'Children under 12', 'Kinder unter 12 Jahren'), $T('50 kr', 'SEK 50', '50 SEK')],
       [$T('Kombo med äventyrsminigolf, barn / vuxen', 'Combo with adventure mini golf, child / adult', 'Kombi mit Abenteuer-Minigolf, Kind / Erwachsener'), $T('100 kr / 130 kr', 'SEK 100 / 130', '100 / 130 SEK')],
     ],
     'note' => $T('Grupper över 20 personer får paketpris. Är ni 15 eller fler, ring gärna och boka på 0455-153 54.',
       'Groups of more than 20 get a package price. If you are 15 or more, please call and book on +46 455 153 54.',
       'Gruppen ab 20 Personen erhalten einen Paketpreis. Sind Sie 15 oder mehr, rufen Sie gern an und buchen unter +46 455 153 54.')],
  ]],

  ['sida' => 'shuffleboard', 'ersatt' => 'aaa6ded3', 'med' => [
    ['id' => 'aaa6ded3-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('Shuffleboard, 55 minuter (per bana)', 'Shuffleboard, 55 minutes (per court)', 'Shuffleboard, 55 Minuten (pro Bahn)'), $T('295 kr', 'SEK 295', '295 SEK')],
       [$T('Dart, 55 minuter', 'Darts, 55 minutes', 'Darts, 55 Minuten'), $T('100 kr', 'SEK 100', '100 SEK')],
       [$T('Beer pong, 55 minuter', 'Beer pong, 55 minutes', 'Beer Pong, 55 Minuten'), $T('100 kr', 'SEK 100', '100 SEK')],
     ],
     'note' => $T('Förbokas i hela timmar hos Restaurang Havsviken: 0733-777 670, info@havsviken.se.',
       'Book whole hours in advance with Restaurang Havsviken: +46 733 777 670, info@havsviken.se.',
       'Vorab in ganzen Stunden beim Restaurant Havsviken buchen: +46 733 777 670, info@havsviken.se.')],
  ]],
  ['sida' => 'shuffleboard', 'ersatt' => 'afbccfa6', 'med' => []],
  ['sida' => 'shuffleboard', 'ersatt' => 'aef9b23d', 'med' => []],
];
