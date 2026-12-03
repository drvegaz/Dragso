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
      ['page' => 'aventyrsminigolf', 'name' => $T('Äventyrsminigolf', 'Adventure mini golf', 'Abenteuer-Minigolf'), 'note' => $T('18 hål', '18 holes', '18 Löcher'), 'value' => $T('80 kr', 'SEK 80', '80 SEK')],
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
];
