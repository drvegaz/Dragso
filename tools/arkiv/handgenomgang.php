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

  // ---------- Omgång 2a: grupper och påsk ----------
  ['sida' => 'pasklov', 'ersatt' => 'ad2b2482', 'med' => [
    ['id' => 'ad2b2482-t', 'type' => 'text', 'title' => $T('Biljardgolf', 'Billiard golf', 'Billardgolf'),
     'body' => $T("Vårpremiär den 2 april! Premiären till ära har vi gjort biljardgolfbanan påskfin. Med påskpasset spelar du så mycket biljardgolf du vill 2–6 april. Påskpasset är personligt och visas i minigolfluckan före varje spel.\n\nMinigolfbanan öppnar om reparationsarbetet hunnit bli klart.",
       "Spring opening on 2 April! To celebrate, we have decorated the billiard golf course for Easter. With the Easter pass you can play as much billiard golf as you like from 2 to 6 April. The Easter pass is personal and is shown at the mini golf hatch before each game.\n\nThe mini golf course opens if the repair work has been finished.",
       "Frühjahrsstart am 2. April! Zur Feier haben wir die Billardgolfbahn österlich geschmückt. Mit dem Osterpass spielen Sie vom 2. bis 6. April so viel Billardgolf, wie Sie möchten. Der Osterpass ist persönlich und wird vor jedem Spiel an der Minigolfluke gezeigt.\n\nDie Minigolfbahn öffnet, wenn die Reparaturarbeiten fertig sind.")],
    ['id' => 'ad2b2482-p', 'type' => 'pris', 'title' => $T('Priser biljardgolf', 'Billiard golf prices', 'Preise Billardgolf'),
     'rows' => [
       [$T('Vuxna och barn från 12 år', 'Adults and children from 12', 'Erwachsene und Kinder ab 12 Jahren'), $T('60 kr', 'SEK 60', '60 SEK')],
       [$T('Barn under 12 år', 'Children under 12', 'Kinder unter 12 Jahren'), $T('40 kr', 'SEK 40', '40 SEK')],
       [$T('Påskpass, vuxna och barn från 12 år', 'Easter pass, adults and children from 12', 'Osterpass, Erwachsene und Kinder ab 12 Jahren'), $T('150 kr', 'SEK 150', '150 SEK')],
       [$T('Påskpass, barn under 12 år', 'Easter pass, children under 12', 'Osterpass, Kinder unter 12 Jahren'), $T('100 kr', 'SEK 100', '100 SEK')],
     ],
     'note' => ''],
  ]],

  ['sida' => 'konferens', 'ersatt' => 'a1f6cc41', 'med' => [
    ['id' => 'a1f6cc41-t', 'type' => 'text', 'title' => $T('Konferenslokal', 'Conference room', 'Konferenzraum'),
     'body' => $T("Vår konferenslokal är 35 kvadratmeter och har ljudsystem, 75-tums TV med HDMI- och VGA-ingång, whiteboard, blädderblock och wifi. Lokalen rymmer upp till 30 personer i biosittning eller 20 personer i ö-sittning.\n\nVår personal finns alltid till hands, och vi skräddarsyr ert konferenspaket med boende, mat och aktiviteter efter era önskemål. Kontakta oss, så kommer vi tillsammans fram till vilket upplägg som passar er grupp bäst.",
       "Our conference room is 35 square metres and has a sound system, a 75-inch TV with HDMI and VGA input, a whiteboard, a flip chart and wifi. It seats up to 30 people theatre-style or 20 people in groups.\n\nOur staff are always on hand, and we tailor your conference package with accommodation, food and activities to your wishes. Contact us and we will work out together what suits your group best.",
       "Unser Konferenzraum ist 35 Quadratmeter groß und hat eine Tonanlage, einen 75-Zoll-Fernseher mit HDMI- und VGA-Eingang, Whiteboard, Flipchart und WLAN. Er bietet Platz für bis zu 30 Personen in Kinobestuhlung oder 20 Personen an Gruppentischen.\n\nUnser Personal ist immer für Sie da, und wir stellen Ihr Konferenzpaket mit Unterkunft, Essen und Aktivitäten nach Ihren Wünschen zusammen. Kontaktieren Sie uns, dann finden wir gemeinsam heraus, was am besten zu Ihrer Gruppe passt.")],
    ['id' => 'a1f6cc41-p', 'type' => 'pris', 'title' => $T('Prisexempel för 12 personer', 'Example prices for 12 people', 'Preisbeispiele für 12 Personen'),
     'rows' => [
       [$T('Dagskonferens: lokal, fika för- och eftermiddag, lunch', 'Day conference: room, morning and afternoon coffee, lunch', 'Tageskonferenz: Raum, Kaffee am Vor- und Nachmittag, Mittagessen'), $T('7 480 kr', 'SEK 7,480', '7.480 SEK')],
       [$T('Med övernattning: lokal en dag, en natt, fika, lunch och trerätters middag med kaffe/te', 'With overnight stay: room for one day, one night, coffee breaks, lunch and a three-course dinner with coffee/tea', 'Mit Übernachtung: Raum für einen Tag, eine Nacht, Kaffeepausen, Mittagessen und Drei-Gänge-Menü mit Kaffee/Tee'), $T('Be om offert', 'Ask for a quote', 'Angebot anfragen')],
       [$T('Med övernattning och gäddsafari som aktivitet', 'With overnight stay and a pike safari as the activity', 'Mit Übernachtung und Hechtsafari als Aktivität'), $T('Be om offert', 'Ask for a quote', 'Angebot anfragen')],
     ],
     'note' => ''],
  ]],
  ['sida' => 'konferens', 'ersatt' => 'aac3ed4e', 'med' => [
    ['id' => 'aac3ed4e-t', 'type' => 'text', 'title' => $T('Grupprum i stuga', 'Group room in a cabin', 'Gruppenraum in einer Hütte'),
     'body' => $T('Vi erbjuder grupprum i våra populära Luxusstugor för upp till 4 personer. Stugorna har fullutrustat kök och toalett. Är det fint väder kan ni byta miljö till stugans terrass, som har sex sittplatser.',
       'We offer group rooms in our popular Luxus cabins for up to 4 people. The cabins have a fully equipped kitchen and a toilet. In fine weather you can move out onto the cabin terrace, which seats six.',
       'Wir bieten Gruppenräume in unseren beliebten Luxushütten für bis zu 4 Personen. Die Hütten haben eine voll ausgestattete Küche und eine Toilette. Bei schönem Wetter können Sie auf die Terrasse der Hütte mit sechs Sitzplätzen wechseln.')],
    ['id' => 'aac3ed4e-p', 'type' => 'pris', 'title' => $T('Priser', 'Prices', 'Preise'),
     'rows' => [
       [$T('Brons: bara gruppstugan', 'Bronze: group cabin only', 'Bronze: nur die Gruppenhütte'), $T('1 500 kr', 'SEK 1,500', '1.500 SEK')],
       [$T('Silver: gruppstuga och fika för- och eftermiddag (6 personer)', 'Silver: group cabin and morning and afternoon coffee (6 people)', 'Silber: Gruppenhütte und Kaffee am Vor- und Nachmittag (6 Personen)'), $T('2 220 kr', 'SEK 2,220', '2.220 SEK')],
       [$T('Guld: gruppstuga, fika och lunch (6 personer)', 'Gold: group cabin, coffee breaks and lunch (6 people)', 'Gold: Gruppenhütte, Kaffeepausen und Mittagessen (6 Personen)'), $T('2 850 kr', 'SEK 2,850', '2.850 SEK')],
     ],
     'note' => ''],
  ]],

  ['sida' => 'foretagsboende', 'ersatt' => 'a8b486f3', 'med' => [
    ['id' => 'a8b486f3-p', 'type' => 'pris', 'title' => $T('Extra som går att boka till', 'Extras you can book', 'Zubuchbare Extras'),
     'rows' => [
       [$T('Sänglinne', 'Bed linen', 'Bettwäsche'), $T('160 kr/set', 'SEK 160/set', '160 SEK/Set')],
       [$T('Slutstädning, beroende på stugtyp', 'Final cleaning, depending on the cabin', 'Endreinigung, je nach Hüttentyp'), $T('590/790/990 kr', 'SEK 590/790/990', '590/790/990 SEK')],
     ],
     'note' => ''],
  ]],

  ['sida' => 'for-forening', 'ersatt' => 'acfe43b1', 'med' => [
    ['id' => 'acfe43b1-p', 'type' => 'pris', 'title' => $T('Prisexempel', 'Example prices', 'Preisbeispiele'),
     'rows' => [
       [$T('60 personer i tio Luxusstugor (fyra bäddar och bäddsoffa)', '60 people in ten Luxus cabins (four beds and a sofa bed)', '60 Personen in zehn Luxushütten (vier Betten und Schlafsofa)'), $T('175 kr per person och natt', 'SEK 175 per person and night', '175 SEK pro Person und Nacht')],
       [$T('32 personer i fyr- och trebäddsstugor', '32 people in four- and three-bed cabins', '32 Personen in Vier- und Dreibetthütten'), $T('196 kr per person och natt', 'SEK 196 per person and night', '196 SEK pro Person und Nacht')],
     ],
     'note' => $T('Priset gäller per person och bara boende.', 'Prices are per person and for accommodation only.', 'Die Preise gelten pro Person und nur für die Unterkunft.')],
    ['id' => 'acfe43b1-t', 'type' => 'text', 'title' => $T('Vi skräddarsyr', 'Tailored for you', 'Maßgeschneidert'),
     'body' => $T('Vår personal finns alltid till hands, och vi skräddarsyr er cup eller ert läger med boende, mat och aktiviteter efter era önskemål. Kontakta oss, så kommer vi tillsammans fram till vilket upplägg som passar er grupp bäst.',
       'Our staff are always on hand, and we tailor your tournament or camp with accommodation, food and activities to your wishes. Contact us and we will work out together what suits your group best.',
       'Unser Personal ist immer für Sie da, und wir stellen Ihr Turnier oder Lager mit Unterkunft, Essen und Aktivitäten nach Ihren Wünschen zusammen. Kontaktieren Sie uns, dann finden wir gemeinsam heraus, was am besten zu Ihrer Gruppe passt.')],
  ]],

  ['sida' => 'seniorlager', 'ersatt' => 'a4b6e03e', 'med' => [
    ['id' => 'a4b6e03e-p', 'type' => 'pris', 'title' => $T('Kostnad', 'Cost', 'Kosten'),
     'rows' => [[$T('Per person', 'Per person', 'Pro Person'), $T('4 950 kr', 'SEK 4,950', '4.950 SEK')]],
     'note' => ''],
  ]],

  // ---------- Omgång 2b: camping och information ----------
  ['sida' => 'priser-camping', 'ersatt' => 'a2b700c4', 'med' => [
    ['id' => 'a2b700c4-p', 'type' => 'pris', 'title' => $T('Övrig information', 'Other information', 'Weitere Informationen'),
     'rows' => [
       [$T('Avbeställningsskydd, per enhet', 'Cancellation cover, per unit', 'Stornoschutz, pro Einheit'), $T('250 kr (200 kr online)', 'SEK 250 (SEK 200 online)', '250 SEK (200 SEK online)')],
       [$T('Bokningsavgift, per bokning', 'Booking fee, per booking', 'Buchungsgebühr, pro Buchung'), $T('80 kr (40 kr online)', 'SEK 80 (SEK 40 online)', '80 SEK (40 SEK online)')],
     ],
     'note' => $T('Avbeställningsskydd kan köpas till på alla bokningar. Vid förhandsbokning betalas hela beloppet senast 30 dagar före ankomst.',
       'Cancellation cover can be added to any booking. For advance bookings, the full amount is paid no later than 30 days before arrival.',
       'Stornoschutz kann zu jeder Buchung hinzugefügt werden. Bei Vorausbuchung wird der gesamte Betrag spätestens 30 Tage vor Ankunft bezahlt.')],
  ]],

  ['sida' => 'for-eftersasong', 'ersatt' => 'a1be0693', 'med' => [
    ['id' => 'a1be0693-t', 'type' => 'text', 'title' => $T('För- och eftersäsong', 'Early and late season', 'Vor- und Nachsaison'),
     'body' => $T("Vår och höst är underbara årstider, med allt naturen har att erbjuda och framför allt det fina fisket i Karlskrona skärgård. Dragsö Camping erbjuder för- och eftersäsongsplatser till konkurrenskraftiga priser.\n\nKiosk och restaurang har öppet större delen av både för- och eftersäsongen.",
       "Spring and autumn are wonderful seasons, with everything nature has to offer and above all the great fishing in the Karlskrona archipelago. Dragsö Camping offers early and late season pitches at competitive prices.\n\nThe kiosk and restaurant are open for most of both the early and the late season.",
       "Frühling und Herbst sind wunderbare Jahreszeiten, mit allem, was die Natur zu bieten hat, und vor allem dem guten Angeln im Schärengarten von Karlskrona. Dragsö Camping bietet Stellplätze für die Vor- und Nachsaison zu günstigen Preisen.\n\nKiosk und Restaurant haben den größten Teil der Vor- und Nachsaison geöffnet.")],
    ['id' => 'a1be0693-p', 'type' => 'pris', 'title' => $T('Priser 2027, grön och blå zon', 'Prices 2027, green and blue zone', 'Preise 2027, grüne und blaue Zone'),
     'rows' => [
       [$T('Försäsong 24/3–19/6 2027', 'Early season 24/3–19/6 2027', 'Vorsaison 24.3.–19.6.2027'), $T('8 000 kr', 'SEK 8,000', '8.000 SEK')],
       [$T('Eftersäsong 21/8–11/10 2027', 'Late season 21/8–11/10 2027', 'Nachsaison 21.8.–11.10.2027'), $T('6 000 kr', 'SEK 6,000', '6.000 SEK')],
       [$T('El (pris 2026)', 'Electricity (2026 price)', 'Strom (Preis 2026)'), $T('3,50 kr/kWh', 'SEK 3.50/kWh', '3,50 SEK/kWh')],
     ],
     'note' => $T('Säsongspriserna är exklusive el.', 'Season prices exclude electricity.', 'Die Saisonpreise verstehen sich ohne Strom.')],
    ['id' => 'a1be0693-r', 'type' => 'text', 'title' => $T('Förtältet', 'The awning', 'Das Vorzelt'),
     'body' => $T('Sedan 2022 får försäsongsgäster inte använda golv, presenningar, plast eller mattor i förtältet, så att ytorna håller hela campingsäsongen. Kontakta oss för mer information.',
       'Since 2022, early season guests may not use floors, tarpaulins, plastic or rugs in the awning, so that the ground stays intact all camping season. Contact us for more information.',
       'Seit 2022 dürfen Gäste der Vorsaison im Vorzelt keine Böden, Planen, Kunststoff oder Teppiche verwenden, damit die Flächen die ganze Campingsaison über intakt bleiben. Kontaktieren Sie uns für weitere Informationen.')],
  ]],

  ['sida' => 'obokningsbara-platser', 'ersatt' => 'ae8e2512', 'med' => [
    ['id' => 'ae8e2512-t', 'type' => 'text', 'title' => $T('Information om obokningsbara platser', 'About non-bookable pitches', 'Über nicht buchbare Stellplätze'),
     'body' => $T("För att alla ska få chansen att besöka oss, också utan förbokad plats, har vi obokningsbara platser. Du kan bara få en obokningsbar plats när du är på plats, och i mån av tillgång.\n\nPlatserna i röd zon är obokningsbara (med delvis undantag för midsommar). Där väljer du själv hur länge du vill stanna, och de går inte att förhandsboka.\n\nFörhandsbokar du till exempel tre nätter på en bokningsbar plats är du garanterad en viss plats de nätterna. Vill du sedan stanna längre än det gick att boka, säg det vid ankomst. Finns det lediga obokningsbara platser kan du byta direkt. Annars skriver vi upp dig på vår el-kölista, och dagen efter delar vi ut de platser som blivit lediga, i turordning.",
       "So that everyone gets the chance to visit us, also without a booked pitch, we have non-bookable pitches. You can only get a non-bookable pitch when you are here, subject to availability.\n\nThe pitches in the red zone are non-bookable (partly except at Midsummer). There you decide how long you stay, and they cannot be booked in advance.\n\nIf you book, say, three nights on a bookable pitch, you are guaranteed a specific pitch for those nights. If you then want to stay longer than you could book, tell us on arrival. If there are free non-bookable pitches you can move right away. Otherwise we put you on our electricity queue list, and the next day we hand out the pitches that have become free, in turn.",
       "Damit alle die Chance haben, uns zu besuchen, auch ohne gebuchten Stellplatz, haben wir nicht buchbare Stellplätze. Einen nicht buchbaren Platz bekommen Sie nur vor Ort und solange verfügbar.\n\nDie Plätze in der roten Zone sind nicht buchbar (teilweise mit Ausnahme von Mittsommer). Dort bestimmen Sie selbst, wie lange Sie bleiben, und sie können nicht im Voraus gebucht werden.\n\nBuchen Sie zum Beispiel drei Nächte auf einem buchbaren Platz, ist Ihnen für diese Nächte ein bestimmter Platz sicher. Möchten Sie danach länger bleiben, als buchbar war, sagen Sie es bei der Ankunft. Gibt es freie nicht buchbare Plätze, können Sie sofort wechseln. Sonst setzen wir Sie auf unsere Strom-Warteliste, und am nächsten Tag vergeben wir die frei gewordenen Plätze der Reihe nach.")],
    ['id' => 'ae8e2512-p', 'type' => 'pris', 'title' => $T('Priser röd zon', 'Prices red zone', 'Preise rote Zone'),
     'rows' => [
       [$T('Lågsäsong: 1/1–25/3, 29/3–5/5, 9/5–15/5, 5/9–22/10, 31/10–31/12', 'Low season: 1/1–25/3, 29/3–5/5, 9/5–15/5, 5/9–22/10, 31/10–31/12', 'Nebensaison: 1.1.–25.3., 29.3.–5.5., 9.5.–15.5., 5.9.–22.10., 31.10.–31.12.'), $T('270 kr', 'SEK 270', '270 SEK')],
       [$T('Mellansäsong: 25/3–29/3, 15/5–18/6, 22/8–5/9', 'Mid season: 25/3–29/3, 15/5–18/6, 22/8–5/9', 'Zwischensaison: 25.3.–29.3., 15.5.–18.6., 22.8.–5.9.'), $T('470 kr', 'SEK 470', '470 SEK')],
       [$T('Högsäsong: 5/5–9/5, 18/6–24/6, 27/6–2/7, 8/8–22/8, 22/10–31/10', 'High season: 5/5–9/5, 18/6–24/6, 27/6–2/7, 8/8–22/8, 22/10–31/10', 'Hauptsaison: 5.5.–9.5., 18.6.–24.6., 27.6.–2.7., 8.8.–22.8., 22.10.–31.10.'), $T('540 kr', 'SEK 540', '540 SEK')],
       [$T('Peaksäsong: 2/7–8/8', 'Peak season: 2/7–8/8', 'Spitzensaison: 2.7.–8.8.'), $T('640 kr', 'SEK 640', '640 SEK')],
       [$T('Midsommar 24/6–27/6, enstaka dygn', 'Midsummer 24/6–27/6, single night', 'Mittsommer 24.6.–27.6., einzelne Nacht'), $T('820 kr', 'SEK 820', '820 SEK')],
       [$T('Skärgårdsfesten 4/8–8/8, enstaka dygn', 'Archipelago festival 4/8–8/8, single night', 'Schärenfest 4.8.–8.8., einzelne Nacht'), $T('820 kr', 'SEK 820', '820 SEK')],
     ],
     'note' => $T('Priserna är per dygn, inklusive ström och moms.', 'Prices are per night, including electricity and VAT.', 'Die Preise gelten pro Nacht, inklusive Strom und MwSt.')],
  ]],
  ['sida' => 'obokningsbara-platser', 'ersatt' => 'af315904', 'med' => [
    ['id' => 'af315904-p', 'type' => 'pris', 'title' => $T('Säsongsplatser 2026, grön och blå zon', 'Season pitches 2026, green and blue zone', 'Saisonplätze 2026, grüne und blaue Zone'),
     'rows' => [
       [$T('Försäsong 1/4–13/6 2026', 'Early season 1/4–13/6 2026', 'Vorsaison 1.4.–13.6.2026'), $T('7 500 kr', 'SEK 7,500', '7.500 SEK')],
       [$T('Eftersäsong 22/8–12/10 2026', 'Late season 22/8–12/10 2026', 'Nachsaison 22.8.–12.10.2026'), $T('5 500 kr', 'SEK 5,500', '5.500 SEK')],
       [$T('El', 'Electricity', 'Strom'), $T('3,50 kr/kWh', 'SEK 3.50/kWh', '3,50 SEK/kWh')],
     ],
     'note' => $T('Säsongspriserna är exklusive el. Aktuella priser finns alltid i vår onlinebokning.',
       'Season prices exclude electricity. Current prices are always in our online booking.',
       'Die Saisonpreise verstehen sich ohne Strom. Aktuelle Preise finden Sie immer in unserer Online-Buchung.')],
  ]],

  ['sida' => 'bokningsregler', 'fore' => 'ae5cd89d', 'med' => [
    ['id' => 'viktigast', 'type' => 'pris', 'title' => $T('Det viktigaste', 'The most important', 'Das Wichtigste'),
     'rows' => [
       [$T('Incheckning', 'Check-in', 'Check-in'), $T('från 15:00', 'from 15:00', 'ab 15:00')],
       [$T('Utcheckning camping', 'Check-out, pitches', 'Check-out Stellplätze'), $T('13:00', '13:00', '13:00')],
       [$T('Utcheckning stuga, rum', 'Check-out, cabins and rooms', 'Check-out Hütten, Zimmer'), $T('12:00', '12:00', '12:00')],
       [$T('Bokningsavgift', 'Booking fee', 'Buchungsgebühr'), $T('40 / 80 kr', 'SEK 40 / 80', '40 / 80 SEK')],
       [$T('Avbeställningsskydd', 'Cancellation cover', 'Stornoschutz'), $T('200 / 250 kr', 'SEK 200 / 250', '200 / 250 SEK')],
       [$T('Slutbetalning', 'Final payment', 'Restzahlung'), $T('30 dagar före ankomst', '30 days before arrival', '30 Tage vor Ankunft')],
     ],
     'note' => $T('Det lägre priset gäller när du bokar online.', 'The lower price applies when you book online.', 'Der niedrigere Preis gilt bei Online-Buchung.')],
  ]],

  ['sida' => 'om-dragso', 'ersatt' => 'af56a24b', 'med' => [
    ['id' => 'af56a24b-f', 'type' => 'faktarad', 'title' => '',
     'rows' => [
       [$T('Till Karlskrona centrum', 'To central Karlskrona', 'Bis ins Zentrum von Karlskrona'), $T('3 km', '3 km', '3 km')],
       [$T('Rabatt när du bokar online', 'Discount when you book online', 'Rabatt bei Online-Buchung'), $T('upp till 90 kr', 'up to SEK 90', 'bis zu 90 SEK')],
     ]],
    ['id' => 'af56a24b-k', 'type' => 'knappar', 'title' => '',
     'links' => [['label' => $T('Boka online', 'Book online', 'Online buchen'), 'href' => 'boka'], ['label' => $T('Områdeskartan', 'Campsite map', 'Lageplan'), 'href' => 'omradeskarta']]],
  ]],

  // ---------- Omgång 3: snabbfakta överst på upplevelsesidorna (uppgifterna står på sidan) ----------
  ['sida' => 'bastuflotte', 'fore' => 'a03fce1b', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => $T('Upp till 11', 'Up to 11', 'Bis zu 11'), 'text' => $T('personer', 'people', 'Personen')],
      ['value' => $T('2 800 kr', 'SEK 2,800', '2.800 SEK'), 'text' => $T('för 3 timmar', 'for 3 hours', 'für 3 Stunden')],
      ['value' => $T('Året runt', 'All year', 'Ganzjährig'), 'text' => $T('bokningsbar', 'bookable', 'buchbar')],
      ['value' => $T('Vid bryggan', 'At the jetty', 'Am Steg'), 'text' => $T('parkering nära', 'parking nearby', 'Parkplatz in der Nähe')],
    ]],
  ]],
  ['sida' => 'aventyrsminigolf', 'fore' => 'a69b5a7b', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => '18', 'text' => $T('banor, Karlskronas världsarv i miniatyr', 'holes, Karlskrona’s World Heritage in miniature', 'Bahnen, Karlskronas Welterbe in Miniatur')],
      ['value' => $T('80 kr', 'SEK 80', '80 SEK'), 'text' => $T('vuxna och barn från 12 år', 'adults and children from 12', 'Erwachsene und Kinder ab 12')],
      ['value' => $T('60 kr', 'SEK 60', '60 SEK'), 'text' => $T('barn under 12 år', 'children under 12', 'Kinder unter 12')],
    ]],
  ]],
  ['sida' => 'biljardgolf', 'fore' => 'a159280b', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => '18', 'text' => $T('banor med olika svårighetsgrad', 'holes of varying difficulty', 'Bahnen mit verschiedenen Schwierigkeitsgraden')],
      ['value' => $T('70 kr', 'SEK 70', '70 SEK'), 'text' => $T('vuxna och barn från 12 år', 'adults and children from 12', 'Erwachsene und Kinder ab 12')],
      ['value' => $T('130 kr', 'SEK 130', '130 SEK'), 'text' => $T('kombo med minigolf, vuxen', 'combo with mini golf, adult', 'Kombi mit Minigolf, Erwachsene')],
    ]],
  ]],
  ['sida' => 'motorbat', 'fore' => 'a2a2da1c-t', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => $T('Upp till 50 hk', 'Up to 50 hp', 'Bis zu 50 PS'), 'text' => $T('aluminiumbåt med GPS', 'aluminium boat with GPS', 'Aluminiumboot mit GPS')],
      ['value' => $T('1 390 kr', 'SEK 1,390', '1.390 SEK'), 'text' => $T('per dag och uppåt', 'per day and up', 'pro Tag und mehr')],
      ['value' => $T('Dagen innan', 'The day before', 'Am Vortag'), 'text' => $T('boka senast', 'book no later than', 'spätestens buchen')],
    ]],
  ]],
  ['sida' => 'kanot', 'fore' => 'afbec87e-t', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => '5', 'text' => $T('kanoter av märket Linder', 'Linder canoes', 'Kanus der Marke Linder')],
      ['value' => $T('3 vuxna', '3 adults', '3 Erwachsene'), 'text' => $T('eller 2 vuxna och 2 barn per kanot', 'or 2 adults and 2 children per canoe', 'oder 2 Erwachsene und 2 Kinder pro Kanu')],
      ['value' => $T('90 kr', 'SEK 90', '90 SEK'), 'text' => $T('per timme', 'per hour', 'pro Stunde')],
    ]],
  ]],
  ['sida' => 'kajak', 'fore' => 'a4280a2b', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => $T('90 kr', 'SEK 90', '90 SEK'), 'text' => $T('per timme, singel', 'per hour, single', 'pro Stunde, Einer')],
      ['value' => $T('130 kr', 'SEK 130', '130 SEK'), 'text' => $T('per timme, duo', 'per hour, double', 'pro Stunde, Zweier')],
    ]],
  ]],
  ['sida' => 'sup', 'fore' => 'a8434652', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => $T('2 sorter', '2 kinds', '2 Arten'), 'text' => $T('fast och uppblåsbar', 'hard and inflatable', 'fest und aufblasbar')],
      ['value' => $T('125 kr', 'SEK 125', '125 SEK'), 'text' => $T('per timme', 'per hour', 'pro Stunde')],
    ]],
  ]],
  ['sida' => 'trampbat', 'fore' => 'a9606d33-t', 'med' => [
    ['id' => 'snabbfakta', 'type' => 'snabbfakta', 'title' => '', 'items' => [
      ['value' => '5', 'text' => $T('trampbåtar', 'pedal boats', 'Tretboote')],
      ['value' => $T('Högst 4', 'Up to 4', 'Bis zu 4'), 'text' => $T('personer per båt', 'people per boat', 'Personen pro Boot')],
      ['value' => $T('350 kr', 'SEK 350', '350 SEK'), 'text' => $T('första timmen', 'the first hour', 'die erste Stunde')],
    ]],
  ]],
];
