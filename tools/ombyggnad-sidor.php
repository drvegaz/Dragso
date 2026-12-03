<?php
// Innehållet till ombyggnadens nya delar (fas 2), läses av tools/ombyggnad-sidor-in.php.
// Sökväg => värde. $T(sv, en, de) = text på tre språk. Priser och fakta är hämtade från sidorna på sajten
// (t.ex. båten 32 kr från Skärgårdstrafiken); det som saknas står inte med (se "Väntar på Andreas" i planen).
return fn(callable $T) => [

  // ---------- Startsidan ----------
  'pages.start.doors' => [
    'title' => $T('Vad vill du göra?', 'What would you like to do?', 'Was möchten Sie tun?'),
    'items' => [
      ['eyebrow' => $T('Planerar du?', 'Planning a trip?', 'Planen Sie?'),
       'name' => $T('Bo hos oss', 'Stay with us', 'Übernachten'),
       'text' => $T('Stugor, camping och ställplatser. Se priser och lediga datum.', 'Cabins, camping and motorhome pitches. See prices and available dates.', 'Hütten, Camping und Wohnmobilstellplätze. Preise und freie Termine.'),
       'label' => $T('Välj boende →', 'Choose where to stay →', 'Unterkunft wählen →'),
       'page' => 'boende', 'image' => 'assets/img/orlogsbyn.jpg', 'imageAlt' => ''],
      ['eyebrow' => $T('Är du här nu?', 'Already here?', 'Schon hier?'),
       'name' => $T('På plats', 'On site', 'Vor Ort'),
       'text' => $T('Karta, din plats, öppettider, restaurangen och wifi.', 'Map, your pitch, opening hours, the restaurant and wifi.', 'Karte, Ihr Platz, Öffnungszeiten, Restaurant und WLAN.'),
       'label' => $T('Till gästsidan →', 'Go to the guest page →', 'Zur Gästeseite →'),
       'page' => 'pa-plats', 'image' => 'assets/img/brygga.jpg', 'imageAlt' => ''],
      ['eyebrow' => $T('Bara över dagen?', 'Just for the day?', 'Nur für einen Tag?'),
       'name' => $T('Upplev Dragsö', 'Explore Dragsö', 'Dragsö erleben'),
       'text' => $T('Minigolf, bastuflotte, kajak och båt. Ingen övernattning behövs.', 'Mini golf, sauna raft, kayaks and boats. No overnight stay needed.', 'Minigolf, Saunafloß, Kajak und Boot. Keine Übernachtung nötig.'),
       'label' => $T('Se vad du kan göra →', 'See what you can do →', 'Was Sie tun können →'),
       'page' => 'over-dagen', 'image' => 'assets/img/kajaker.jpg', 'imageAlt' => ''],
      ['eyebrow' => $T('Husbil i kväll?', 'Motorhome tonight?', 'Heute Abend mit dem Wohnmobil?'),
       'name' => $T('Lediga platser nu', 'Available pitches now', 'Freie Plätze jetzt'),
       'text' => $T('Se vilka platser som är lediga i natt, på kartan, och boka direkt.', 'See which pitches are free tonight on the map, and book right away.', 'Sehen Sie auf der Karte, welche Plätze heute Nacht frei sind, und buchen Sie direkt.'),
       'label' => $T('Visa lediga i kväll →', 'Show tonight’s free pitches →', 'Heute freie Plätze →'),
       'page' => 'lediga-platser', 'image' => 'assets/img/stallplats.jpg', 'imageAlt' => ''],
    ],
  ],

  'pages.start.stays' => [
    'eyebrow' => $T('För dig som planerar', 'Planning your stay', 'Für Ihre Planung'),
    'title' => $T('Var vill du sova?', 'Where would you like to sleep?', 'Wo möchten Sie schlafen?'),
    'label' => $T('Se lediga datum', 'See available dates', 'Freie Termine ansehen'),
    'page' => 'lediga-platser',
    // Utan name visas sidans korta namn, utan bild sidans bild, med price på sidan "från … kr" (annars value).
    'cards' => [
      ['page' => 'orlogsbyn', 'text' => $T('44 m², 4 + 2 bäddar, dusch och kök', '44 m², 4 + 2 beds, shower and kitchen', '44 m², 4 + 2 Betten, Dusche und Küche')],
      ['page' => 'stugsviter', 'text' => $T('36 m², egna teman, golvvärme', '36 m², each with its own theme, underfloor heating', '36 m², eigene Themen, Fußbodenheizung')],
      ['page' => 'camping', 'value' => $T('290 platser', '290 pitches', '290 Plätze'), 'text' => $T('Fem zoner, de flesta nära havet', 'Five zones, most of them close to the sea', 'Fünf Zonen, die meisten nah am Meer')],
      ['page' => 'stallplatser', 'text' => $T('Servicehus och tömningsstation', 'Service building and waste disposal point', 'Servicegebäude und Entsorgungsstation')],
    ],
    'more' => [
      'text' => $T('Fler stugor: Världsarvsbyn, Fiskebyn, Skärgårdsbyn, Strandstugan, Dragsöstugan och vandrarhemsrum.',
        'More cabins: Världsarvsbyn, Fiskebyn, Skärgårdsbyn, Strandstugan, Dragsöstugan and hostel rooms.',
        'Weitere Hütten: Världsarvsbyn, Fiskebyn, Skärgårdsbyn, Strandstugan, Dragsöstugan und Herbergszimmer.'),
      'label' => $T('Se allt boende', 'See all accommodation', 'Alle Unterkünfte ansehen'),
    ],
  ],

  'pages.start.day' => [
    'eyebrow' => $T('Över dagen, för alla', 'For the day, for everyone', 'Für einen Tag, für alle'),
    'title' => $T('Du behöver inte bo här för att vara här.', 'You don’t have to stay here to be here.', 'Sie müssen nicht hier übernachten, um hier zu sein.'),
    'text' => $T('Ta båten eller cykeln ut till ön, spela 18 hål världsarv i miniatyr, hyr en kajak eller avsluta dagen på bastuflotten.',
      'Take the boat or your bike out to the island, play 18 holes of World Heritage in miniature, rent a kayak or end the day on the sauna raft.',
      'Kommen Sie mit dem Boot oder dem Fahrrad auf die Insel, spielen Sie 18 Löcher Welterbe im Miniaturformat, mieten Sie ein Kajak oder beenden Sie den Tag auf dem Saunafloß.'),
    'image' => 'assets/img/badtunna.jpg',
    'imageAlt' => $T('Badtunnan på bastuflotten', 'The hot tub on the sauna raft', 'Der Badezuber auf dem Saunafloß'),
    'boat' => [
      'value' => $T('32 kr', 'SEK 32', '32 SEK'),
      'name' => $T('Skärgårdsbåten från stan', 'The archipelago boat from town', 'Das Schärenboot aus der Stadt'),
      'text' => $T('Hop-on Hop-off, sommartid', 'Hop-on hop-off, in summer', 'Hop-on-Hop-off, im Sommer'),
      'page' => 'skargardstrafiken',
    ],
    'rows' => [
      ['page' => 'aventyrsminigolf', 'name' => $T('Äventyrsminigolf', 'Adventure mini golf', 'Abenteuer-Minigolf'), 'note' => $T('18 hål', '18 holes', '18 Löcher'), 'value' => $T('70 kr', 'SEK 70', '70 SEK')],
      ['page' => 'biljardgolf', 'name' => $T('Biljardgolf', 'Billiard golf', 'Billardgolf'), 'note' => $T('kombo med minigolf 130 kr', 'combined with mini golf SEK 130', 'Kombi mit Minigolf 130 SEK'), 'value' => $T('70 kr', 'SEK 70', '70 SEK')],
      ['page' => 'bastuflotte', 'name' => $T('Bastuflotte', 'Sauna raft', 'Saunafloß'), 'note' => $T('3 timmar, upp till 11 pers', '3 hours, up to 11 people', '3 Stunden, bis zu 11 Personen'), 'value' => $T('2 800 kr', 'SEK 2,800', '2.800 SEK')],
      ['page' => 'kajak', 'name' => $T('Kajak', 'Kayak', 'Kajak'), 'note' => $T('singel, heldag', 'single, full day', 'Einer, ganzer Tag'), 'value' => $T('300 kr', 'SEK 300', '300 SEK')],
      ['page' => 'motorbat', 'name' => $T('Motorbåt', 'Motorboat', 'Motorboot'), 'note' => $T('heldag, upp till 50 hk', 'full day, up to 50 hp', 'ganzer Tag, bis 50 PS'), 'value' => $T('från 1 390 kr', 'from SEK 1,390', 'ab 1.390 SEK')],
    ],
    'label' => $T('Planera en dag på Dragsö', 'Plan a day on Dragsö', 'Einen Tag auf Dragsö planen'),
    'page' => 'over-dagen',
  ],

  'pages.start.onsite' => [
    'eyebrow' => $T('Redan på ön?', 'Already on the island?', 'Schon auf der Insel?'),
    'title' => $T('Allt du behöver under vistelsen, i mobilen.', 'Everything you need during your stay, on your phone.', 'Alles für Ihren Aufenthalt, auf dem Handy.'),
    'text' => $T('Var ligger plats 612? När öppnar restaurangen? Vad heter wifi-nätet? Svaren finns på en sida, utan att du behöver ringa.',
      'Where is pitch 612? When does the restaurant open? What is the wifi called? The answers are on one page, no need to call.',
      'Wo ist Platz 612? Wann öffnet das Restaurant? Wie heißt das WLAN? Die Antworten stehen auf einer Seite, ganz ohne Anruf.'),
    'list' => [
      $T('Hitta din plats med numret', 'Find your pitch by its number', 'Ihren Platz per Nummer finden'),
      $T('Öppet i dag, på en rad', 'Today’s opening hours at a glance', 'Heutige Öffnungszeiten auf einen Blick'),
      $T('Restaurang Havsviken och kiosken', 'Restaurant Havsviken and the kiosk', 'Restaurant Havsviken und der Kiosk'),
      $T('Wifi: Cloud Dragso FREE', 'Wifi: Cloud Dragso FREE', 'WLAN: Cloud Dragso FREE'),
      $T('Felanmälan med en bild', 'Report a fault with a photo', 'Störung mit Foto melden'),
      $T('Veckans sommarprogram', 'This week’s summer programme', 'Das Sommerprogramm der Woche'),
    ],
    'label' => $T('Öppna På plats', 'Open On site', 'Vor Ort öffnen'),
    'page' => 'pa-plats',
    'image' => 'assets/img/brygga.jpg',
    'imageAlt' => '',
  ],

  'pages.start.year' => [
    'eyebrow' => $T('Under året', 'Through the year', 'Im Laufe des Jahres'),
    'title' => $T('Ön har säsonger. Var med på dem.', 'The island has its seasons. Join in.', 'Die Insel hat ihre Jahreszeiten. Feiern Sie mit.'),
    'items' => [
      ['tag' => $T('Mars–april', 'March–April', 'März–April'), 'name' => $T('Påsklov', 'Easter holidays', 'Osterferien'), 'page' => 'pasklov'],
      ['tag' => $T('Juni', 'June', 'Juni'), 'name' => $T('Midsommar', 'Midsummer', 'Mittsommer'), 'page' => 'midsommar'],
      ['tag' => $T('Oktober', 'October', 'Oktober'), 'name' => $T('Halloweek', 'Halloweek', 'Halloweek'), 'href' => 'https://halloweek.se/'],
      ['tag' => $T('December', 'December', 'Dezember'), 'name' => $T('Jul & nyår', 'Christmas & New Year', 'Weihnachten & Silvester'), 'page' => 'jul-nyar'],
    ],
  ],

  'pages.start.groups' => [
    'title' => $T('Grupp, förening eller företag?', 'Group, club or company?', 'Gruppe, Verein oder Firma?'),
    'text' => $T('Konferens, event, företagsboende, seniorläger och föreningsresor. Vi sätter ihop ett paket.',
      'Conferences, events, staff accommodation, senior camps and club trips. We put together a package.',
      'Konferenzen, Events, Firmenunterkünfte, Seniorenlager und Vereinsreisen. Wir stellen ein Paket zusammen.'),
    'items' => [
      ['page' => 'konferens', 'label' => $T('Konferens', 'Conferences', 'Konferenzen')],
      ['page' => 'event', 'label' => $T('Event', 'Events', 'Events')],
      ['page' => 'foretagsboende', 'label' => $T('Företagsboende', 'Staff accommodation', 'Firmenunterkünfte')],
      ['page' => 'for-forening', 'label' => $T('Föreningar', 'Clubs', 'Vereine')],
      ['page' => 'seniorlager', 'label' => $T('Seniorläger', 'Senior camps', 'Seniorenlager')],
    ],
  ],

  // ---------- På plats (ny sida, pa-plats.php) ----------
  // Tiderna för in- och utcheckning läses från Hitta hit (pages.hitta-hit.arrival), öppettiderna från modulen.
  'pages.pa-plats' => [
    'title' => $T('På plats', 'On site', 'Vor Ort'),
    'seoTitle' => $T('På plats – karta, öppettider och wifi på Dragsö Camping', 'On site – map, opening hours and wifi at Dragsö Camping', 'Vor Ort – Karte, Öffnungszeiten und WLAN auf Dragsö Camping'),
    'summary' => $T('För dig som är på Dragsö: hitta din plats, öppettider i dag, wifi, felanmälan, båten till stan och utcheckning.',
      'For guests on Dragsö: find your pitch, today’s opening hours, wifi, fault reports, the boat to town and check-out.',
      'Für Gäste auf Dragsö: Platz finden, heutige Öffnungszeiten, WLAN, Störungsmeldung, Boot in die Stadt und Abreise.'),
    'welcome' => $T('Välkommen till Dragsö.', 'Welcome to Dragsö.', 'Willkommen auf Dragsö.'),
    'find' => [
      'title' => $T('Hitta din plats eller stuga', 'Find your pitch or cabin', 'Platz oder Hütte finden'),
      'label' => $T('Hitta', 'Find', 'Finden'),
      'note' => $T('Numret står i din bokningsbekräftelse.', 'The number is in your booking confirmation.', 'Die Nummer steht in Ihrer Buchungsbestätigung.'),
    ],
    'map' => [
      'title' => $T('Hitta på området', 'Find your way around', 'Auf dem Gelände'),
      'text' => $T('Servicehus, bad, aktiviteter och din plats', 'Service buildings, swimming, activities and your pitch', 'Sanitärgebäude, Baden, Aktivitäten und Ihr Platz'),
      'label' => $T('Öppna kartan', 'Open the map', 'Karte öffnen'),
      'image' => 'assets/img/omradeskarta.jpg',
      'imageAlt' => $T('Områdeskartan över Dragsö', 'Map of the Dragsö site', 'Lageplan von Dragsö'),
    ],
    'hours' => [
      'title' => $T('Öppet i dag', 'Open today', 'Heute geöffnet'),
      'label' => $T('Alla öppettider', 'All opening hours', 'Alle Öffnungszeiten'),
    ],
    'shortcuts' => [
      ['page' => 'internet-access-wifi', 'icon' => 'wifi', 'name' => $T('Wifi', 'Wifi', 'WLAN'), 'text' => $T('Cloud Dragso FREE', 'Cloud Dragso FREE', 'Cloud Dragso FREE')],
      ['page' => 'felanmalan', 'icon' => 'verktyg', 'name' => $T('Felanmälan', 'Report a fault', 'Störung melden'), 'text' => $T('Något trasigt? Skicka en bild', 'Something broken? Send a photo', 'Etwas kaputt? Schicken Sie ein Foto')],
      ['page' => 'restaurang-butik', 'icon' => 'mat', 'name' => $T('Mat och butik', 'Food and shop', 'Essen und Laden'), 'text' => $T('Restaurang Havsviken och kiosken', 'Restaurant Havsviken and the kiosk', 'Restaurant Havsviken und der Kiosk')],
      ['page' => 'sommarprogram', 'icon' => 'kalender', 'name' => $T('Sommarprogram', 'Summer programme', 'Sommerprogramm'), 'text' => $T('Veckans aktiviteter', 'This week’s activities', 'Aktivitäten der Woche')],
      ['page' => 'ordningsregler', 'icon' => 'regler', 'name' => $T('Regler', 'Rules', 'Regeln'), 'text' => $T('Ordningsregler och städning', 'Site rules and cleaning', 'Platzordnung und Reinigung')],
      ['page' => 'vanliga-fragor', 'icon' => 'fraga', 'name' => $T('Vanliga frågor', 'FAQ', 'Häufige Fragen'), 'text' => $T('Det andra gäster undrar', 'What other guests ask', 'Was andere Gäste fragen')],
    ],
    // Båttiderna (beslut 2026-12-04): ett eget fält här, sammanfattat från tidtabellerna på Skärgårdstrafiken.
    // Tiderna visas bara mellan from och to (MM-DD); resten av året texten offText. Rader: [namn, "tid tid tid"].
    'boat' => [
      'eyebrow' => $T('22/6–16/8 2026 · Hop-on Hop-off', '22/6–16/8 2026 · Hop-on hop-off', '22.6.–16.8.2026 · Hop-on-Hop-off'),
      'title' => $T('Båten till stan', 'The boat to town', 'Das Boot in die Stadt'),
      'from' => '06-22', 'to' => '08-16',
      'rows' => [
        [$T('Kort tur till stan', 'Short trip to town', 'Kurze Fahrt in die Stadt'), '11.00 11.40 13.05 14.40 15.50 17.00'],
        [$T('Rundtur', 'Round trip', 'Rundfahrt'), '09.40 11.20 12.40 14.05 15.00 16.10'],
      ],
      'text' => $T('Avgångar från Dragsö. 32 kr för vuxen till stan.', 'Departures from Dragsö. SEK 32 per adult to town.', 'Abfahrten ab Dragsö. 32 SEK pro Erwachsenem in die Stadt.'),
      'offText' => $T('Skärgårdsbåten går under sommaren. Tidtabellerna finns på sidan Skärgårdstrafiken.', 'The archipelago boat runs in summer. The timetables are on the Archipelago boats page.', 'Das Schärenboot fährt im Sommer. Die Fahrpläne finden Sie auf der Seite Schärenverkehr.'),
      'label' => $T('Alla tidtabeller', 'All timetables', 'Alle Fahrpläne'),
      'page' => 'skargardstrafiken',
    ],
    'rent' => [
      'title' => $T('Hyr kajak, SUP eller båt', 'Rent a kayak, SUP or boat', 'Kajak, SUP oder Boot mieten'),
      'text' => $T('Fråga i receptionen eller boka här', 'Ask at reception or book here', 'Fragen Sie an der Rezeption oder buchen Sie hier'),
      'page' => 'uthyrning', 'image' => 'assets/img/kajaker.jpg', 'imageAlt' => '',
    ],
    'checkout' => [
      'title' => $T('In- och utcheckning', 'Check-in and check-out', 'An- und Abreise'),
    ],
    'help' => [
      'title' => $T('Behöver du hjälp?', 'Need help?', 'Brauchen Sie Hilfe?'),
      'text' => $T('Receptionen svarar under öppettiderna.', 'Reception answers during opening hours.', 'Die Rezeption ist während der Öffnungszeiten erreichbar.'),
    ],
  ],

  // ---------- Över dagen (ny sida, over-dagen.php) ----------
  // Priserna från Aktiviteter (pages.aktiviteter: rent, golf, sauna), texterna från aktivitetssidorna.
  'pages.over-dagen' => [
    'title' => $T('Över dagen', 'Day visit', 'Tagesbesuch'),
    'seoTitle' => $T('Dagsutflykt till Dragsö i Karlskrona – minigolf, kajak och bastuflotte', 'Day trip to Dragsö in Karlskrona – mini golf, kayaks and sauna raft', 'Tagesausflug nach Dragsö in Karlskrona – Minigolf, Kajak und Saunafloß'),
    'summary' => $T('En dag på Dragsö utan att bo här: båten från stan, minigolf, kajak, motorbåt, bad och bastuflotte. Priser och förslag på en dag.',
      'A day on Dragsö without staying overnight: the boat from town, mini golf, kayaks, motorboats, swimming and the sauna raft. Prices and a suggested day.',
      'Ein Tag auf Dragsö ohne Übernachtung: Boot aus der Stadt, Minigolf, Kajak, Motorboot, Baden und Saunafloß. Preise und ein Tagesvorschlag.'),
    'eyebrow' => $T('Upplev Dragsö · öppet för alla', 'Explore Dragsö · open to everyone', 'Dragsö erleben · offen für alle'),
    'intro' => $T('En dag på ön, tio minuter från stan.', 'A day on the island, ten minutes from town.', 'Ein Tag auf der Insel, zehn Minuten von der Stadt.'),
    'lead' => $T('Du behöver inte bo här. Ta båten, cykeln eller bilen ut, och stanna så länge du vill.',
      'You don’t have to stay here. Come by boat, bike or car, and stay as long as you like.',
      'Sie müssen nicht hier übernachten. Kommen Sie mit Boot, Fahrrad oder Auto und bleiben Sie, so lange Sie möchten.'),
    'label' => $T('Se vad du kan göra', 'See what you can do', 'Was Sie tun können'),
    'sub' => $T('Så tar du dig hit', 'How to get here', 'So kommen Sie her'),
    'images' => [
      ['image' => 'assets/img/kajaker.jpg', 'imageAlt' => $T('Kajaker på väg ut på fjärden', 'Kayaks heading out on the bay', 'Kajaks auf dem Weg hinaus in die Bucht')],
      ['image' => 'assets/img/minigolf.jpg', 'imageAlt' => $T('Äventyrsminigolfen med Karlskronas byggnader i miniatyr', 'The adventure mini golf with Karlskrona’s buildings in miniature', 'Der Abenteuer-Minigolf mit Karlskronas Gebäuden im Miniaturformat')],
      ['image' => 'assets/img/badtunna.jpg', 'imageAlt' => $T('Badtunnan på bastuflotten', 'The hot tub on the sauna raft', 'Der Badezuber auf dem Saunafloß')],
    ],
    'travel' => [
      'title' => $T('Så tar du dig hit', 'How to get here', 'So kommen Sie her'),
      'items' => [
        ['name' => $T('Med båt', 'By boat', 'Mit dem Boot'), 'value' => $T('32 kr', 'SEK 32', '32 SEK'),
         'text' => $T('Skärgårdsbåten Hop-on Hop-off går från Karlskrona centrum till Dragsö på tio minuter. Sommartid, 22/6–16/8.',
           'The Hop-on hop-off archipelago boat takes ten minutes from Karlskrona centre to Dragsö. In summer, 22/6–16/8.',
           'Das Hop-on-Hop-off-Schärenboot fährt in zehn Minuten vom Zentrum Karlskronas nach Dragsö. Im Sommer, 22.6.–16.8.'),
         'label' => $T('Tidtabellerna', 'Timetables', 'Fahrpläne'), 'page' => 'skargardstrafiken'],
        ['name' => $T('Med cykel eller till fots', 'By bike or on foot', 'Mit dem Fahrrad oder zu Fuß'), 'value' => $T('2,8 km', '2.8 km', '2,8 km'),
         'text' => $T('En asfalterad gång- och cykelväg går hela vägen från stadskärnan, ungefär 20 minuters promenad.',
           'A paved footpath and cycle path runs all the way from the town centre, about a 20-minute walk.',
           'Ein asphaltierter Fuß- und Radweg führt den ganzen Weg vom Stadtzentrum, etwa 20 Minuten zu Fuß.')],
        ['name' => $T('Med bil', 'By car', 'Mit dem Auto'),
         'text' => $T('Dragsövägen 14, 371 37 Karlskrona.', 'Dragsövägen 14, 371 37 Karlskrona.', 'Dragsövägen 14, 371 37 Karlskrona.'),
         'label' => $T('Vägbeskrivning', 'Directions', 'Wegbeschreibung'), 'page' => 'hitta-hit'],
      ],
    ],
    'do' => [
      'title' => $T('Vad vill du göra?', 'What would you like to do?', 'Was möchten Sie tun?'),
      // Utan bild visas sidans bild.
      'items' => [
        ['page' => 'aventyrsminigolf', 'name' => $T('Äventyrsminigolf', 'Adventure mini golf', 'Abenteuer-Minigolf'), 'value' => $T('70 kr', 'SEK 70', '70 SEK'),
         'text' => $T('18 hål, Karlskronas världsarv i miniatyr. Barn under 12 år 50 kr.', '18 holes, Karlskrona’s World Heritage in miniature. Children under 12 SEK 50.', '18 Löcher, Karlskronas Welterbe im Miniaturformat. Kinder unter 12 Jahren 50 SEK.')],
        ['page' => 'bastuflotte', 'name' => $T('Bastuflotte', 'Sauna raft', 'Saunafloß'), 'value' => $T('2 800 kr', 'SEK 2,800', '2.800 SEK'),
         'text' => $T('Vedeldad bastu och badtunna på vattnet, 3 timmar för upp till 11 personer.', 'Wood-fired sauna and hot tub on the water, 3 hours for up to 11 people.', 'Holzbefeuerte Sauna und Badezuber auf dem Wasser, 3 Stunden für bis zu 11 Personen.')],
        ['page' => 'kajak', 'name' => $T('Kajak och kanot', 'Kayak and canoe', 'Kajak und Kanu'), 'value' => $T('90 kr/tim', 'SEK 90/hr', '90 SEK/Std.'),
         'text' => $T('Singel eller duo. Heldag 300 kr. Paddla i Borgmästarefjärden.', 'Single or double. Full day SEK 300. Paddle in Borgmästarefjärden.', 'Einer oder Zweier. Ganzer Tag 300 SEK. Paddeln im Borgmästarefjärden.'),
         'image' => 'assets/img/kajaker.jpg', 'imageAlt' => $T('Kajaker på fjärden', 'Kayaks on the bay', 'Kajaks in der Bucht')],
        ['page' => 'motorbat', 'name' => $T('Motorbåt', 'Motorboat', 'Motorboot'), 'value' => $T('från 1 390 kr', 'from SEK 1,390', 'ab 1.390 SEK'),
         'text' => $T('Aluminiumbåt upp till 50 hk, heldag. Bokas dagen innan.', 'Aluminium boat up to 50 hp, full day. Book the day before.', 'Aluminiumboot bis 50 PS, ganzer Tag. Am Vortag buchen.')],
        ['page' => 'omradeskarta', 'name' => $T('Bad och strand', 'Swimming and beach', 'Baden und Strand'), 'value' => $T('gratis', 'free', 'kostenlos'),
         'text' => $T('Tre badplatser. Killingaviken är den stora sandstranden.', 'Three swimming spots. Killingaviken is the big sandy beach.', 'Drei Badestellen. Killingaviken ist der große Sandstrand.'),
         'image' => 'assets/img/brygga.jpg', 'imageAlt' => $T('Brygga vid lugnt vatten', 'A jetty by calm water', 'Ein Steg am ruhigen Wasser')],
        ['page' => 'restaurang-butik', 'name' => $T('Restaurang Havsviken', 'Restaurant Havsviken', 'Restaurant Havsviken'),
         'text' => $T('Vid entrén, med utsikt över Killingaviken. Glass och fika i butiken.', 'By the entrance, overlooking Killingaviken. Ice cream and snacks in the shop.', 'Am Eingang, mit Blick auf Killingaviken. Eis und Snacks im Laden.')],
      ],
      'note' => $T('Mer att göra: biljardgolf 70 kr, SUP, trampbåt från 350 kr, vattencykel, cykel, sportfiske, gäddsafari, shuffleboard och skattjakt.',
        'More to do: billiard golf SEK 70, SUP, pedal boats from SEK 350, water bikes, bikes, fishing, pike safaris, shuffleboard and a treasure hunt.',
        'Mehr zu tun: Billardgolf 70 SEK, SUP, Tretboot ab 350 SEK, Wasserfahrrad, Fahrrad, Angeln, Hechtsafari, Shuffleboard und Schatzsuche.'),
      'label' => $T('Alla aktiviteter', 'All activities', 'Alle Aktivitäten'),
    ],
    'day' => [
      'eyebrow' => $T('Förslag på en dag', 'A suggested day', 'Ein Tagesvorschlag'),
      'title' => $T('Från förmiddagsbåten till bastun i solnedgången', 'From the morning boat to the sauna at sunset', 'Vom Vormittagsboot bis zur Sauna im Sonnenuntergang'),
      'items' => [
        ['tag' => '09:30', 'name' => $T('Båten från stan', 'The boat from town', 'Das Boot aus der Stadt'), 'text' => $T('Hop-on Hop-off från Karlskrona centrum.', 'Hop-on hop-off from Karlskrona centre.', 'Hop-on-Hop-off ab Karlskrona Zentrum.')],
        ['tag' => '10:00', 'name' => $T('Paddla', 'Paddle', 'Paddeln'), 'text' => $T('Kajak eller SUP runt ön.', 'Kayak or SUP around the island.', 'Kajak oder SUP rund um die Insel.')],
        ['tag' => '12:30', 'name' => $T('Lunch vid vattnet', 'Lunch by the water', 'Mittagessen am Wasser'), 'text' => $T('Restaurang Havsviken vid Killingaviken.', 'Restaurant Havsviken at Killingaviken.', 'Restaurant Havsviken an der Killingaviken.')],
        ['tag' => '14:00', 'name' => $T('Minigolf och bad', 'Mini golf and a swim', 'Minigolf und Baden'), 'text' => $T('18 hål världsarv, sedan stranden.', '18 holes of World Heritage, then the beach.', '18 Löcher Welterbe, dann an den Strand.')],
        ['tag' => '18:00', 'name' => $T('Bastuflotten', 'The sauna raft', 'Das Saunafloß'), 'text' => $T('Badtunna och havsdopp till kvällen.', 'Hot tub and a dip in the sea into the evening.', 'Badezuber und ein Bad im Meer bis in den Abend.')],
      ],
      'label' => $T('Boka bastuflotten', 'Book the sauna raft', 'Saunafloß buchen'), 'page' => 'bastuflotte',
      'note' => $T('Vill du stanna kvar?', 'Want to stay the night?', 'Möchten Sie bleiben?'),
      'sub' => $T('Se lediga platser och stugor i kväll', 'See available pitches and cabins tonight', 'Heute freie Plätze und Hütten'),
    ],
  ],

  // ---------- Inför ankomst (egen sidfil från ombyggnaden; förut textsida) ----------
  // Fakta från sidans gamla text (pages.infor-ankomst.sections, ligger kvar). Incheckningstiden från Hitta hit,
  // receptionens tid i dag från modulen Öppettider.
  'pages.infor-ankomst.eyebrow' => $T('Snart dags', 'Almost time', 'Bald ist es so weit'),
  'pages.infor-ankomst.intro' => $T('Inför er ankomst till Dragsö', 'Before you arrive at Dragsö', 'Vor Ihrer Ankunft auf Dragsö'),
  'pages.infor-ankomst.times' => [
    'note' => $T('Tidigare? Ring samma dag.', 'Earlier? Call on the day.', 'Früher? Rufen Sie am selben Tag an.'),
    'label' => $T('Receptionen i dag', 'Reception today', 'Rezeption heute'),
    'title' => $T('Kommer ni sent?', 'Arriving late?', 'Kommen Sie spät?'),
    'text' => $T('Säg till receptionen i förväg om ni kommer efter att den har stängt: efter 16:30 på lågsäsong och efter 22:00 på högsäsong.',
      'Let reception know in advance if you arrive after it has closed: after 16:30 in low season and after 22:00 in high season.',
      'Sagen Sie der Rezeption vorher Bescheid, wenn Sie nach Schließung ankommen: nach 16:30 in der Nebensaison und nach 22:00 in der Hauptsaison.'),
  ],
  'pages.infor-ankomst.steps' => [
    'title' => $T('När ni kommer fram', 'When you arrive', 'Bei Ihrer Ankunft'),
    'items' => [
      ['name' => $T('Parkera i incheckningsfickan', 'Park in the check-in bay', 'Parken Sie in der Check-in-Bucht'),
       'text' => $T('På högersidan. Kör inte fram till bommen, den är enda infarten.', 'On the right-hand side. Don’t drive up to the barrier, it is the only way in.', 'Auf der rechten Seite. Fahren Sie nicht bis zur Schranke vor, sie ist die einzige Einfahrt.')],
      ['name' => $T('Gå in i receptionen', 'Go into reception', 'Gehen Sie zur Rezeption'),
       'text' => $T('Har ni campingplats, ta med Camping Key Europe, Camping-ID eller legitimation.', 'If you have a pitch, bring your Camping Key Europe, Camping ID or other ID.', 'Mit Stellplatz: Bringen Sie Camping Key Europe, Camping-ID oder einen Ausweis mit.')],
      ['name' => $T('Hitta er plats på kartan', 'Find your pitch on the map', 'Finden Sie Ihren Platz auf der Karte'),
       'text' => $T('Skriv platsnumret från bokningsbekräftelsen, så visas platsen på områdeskartan.', 'Enter the pitch number from your booking confirmation and it is shown on the site map.', 'Geben Sie die Platznummer aus der Buchungsbestätigung ein, dann wird der Platz auf dem Lageplan angezeigt.')],
    ],
    'label' => $T('Platsnummer', 'Pitch number', 'Platznummer'),
    'sub' => $T('Visa på kartan', 'Show on the map', 'Auf der Karte zeigen'),
  ],
  'pages.infor-ankomst.route' => [
    'title' => $T('Vägbeskrivning', 'Directions', 'Wegbeschreibung'),
    'label' => $T('Hitta hit', 'Getting here', 'Anreise'),
    'image' => 'assets/img/hero-on.jpg',
    'imageAlt' => $T('Dragsö från ovan med Karlskrona i bakgrunden', 'Dragsö from above with Karlskrona in the background', 'Dragsö von oben mit Karlskrona im Hintergrund'),
  ],
  'pages.infor-ankomst.know' => [
    'title' => $T('Bra att veta innan', 'Good to know beforehand', 'Gut zu wissen'),
    // Utan label visas sidans namn.
    'items' => [
      ['page' => 'bokningsregler'], ['page' => 'avbokning'], ['page' => 'platsstorlekar'],
      ['page' => 'uthyrning', 'label' => $T('Boka bastuflotte eller båt i förväg', 'Book the sauna raft or a boat in advance', 'Saunafloß oder Boot vorab buchen')],
      ['page' => 'vanliga-fragor'],
    ],
  ],
  'pages.infor-ankomst.phone' => [
    'eyebrow' => $T('Väl framme?', 'Arrived?', 'Angekommen?'),
    'title' => $T('Ta med På plats i mobilen', 'Take On site with you on your phone', 'Vor Ort auf dem Handy'),
    'text' => $T('Karta, din plats, öppettider och wifi på en sida. Spara sidan på hemskärmen, så har du den när du kommer fram.',
      'Map, your pitch, opening hours and wifi on one page. Save it to your home screen so you have it when you arrive.',
      'Karte, Ihr Platz, Öffnungszeiten und WLAN auf einer Seite. Speichern Sie sie auf dem Startbildschirm, dann haben Sie sie bei der Ankunft.'),
    'label' => $T('Öppna På plats', 'Open On site', 'Vor Ort öffnen'),
  ],
];
