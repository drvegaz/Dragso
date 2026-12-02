<?php
// Flytten av dragso.se: handlingsplanen och frågorna till Andreas, för sidan flytt.php (bara testsidan).
// Ändra status här när något blir klart (klar, pagar, nasta, vantar, bytet). Svaren på frågorna sparas på servern
// i cms/storage/flytt/svar.json (api/flytt.php). Siffrorna om sidor och bilder kommer från tools/flyttlista.py
// (includes/flytt-status.json).
return [
  'steg' => [
    ['rubrik' => 'Förarbete', 'punkter' => [
      ['klar', 'Analys av besöken från Google (Search Console)', 'Vilka sidor och sökord som ger besök, och vad som ska vara kvar.', '/seo-analys.html'],
      ['klar', 'Flyttlista över alla sidor på dagens dragso.se', 'Varje sida, bild och PDF, och om den finns på nya sajten.', '/flyttlista.html'],
      ['klar', 'Färg: Dragsöblå med blå sidfot', 'Beslutat. Färgerna läggs in som standard när sajten är klar.', '/?tema=dragsobla'],
    ]],
    ['rubrik' => 'Nya sajten', 'punkter' => [
      ['klar', 'Lediga datum och priser på varje stugsida', 'Samma data som bokningen, tolv månader framåt.', '/orlogsbyn#lediga'],
      ['klar', 'Boka-sidan med bokningen inbäddad', 'Alla Boka-knappar går dit i stället för att öppna en ny flik.', '/boka'],
      ['klar', 'Stugornas bilder, planlösningar och 360°', '82 bilder, 7 planlösningar och 38 rum i 360° på tio stugsidor.', '/stugsviter'],
      ['klar', 'Välj bland bilderna på webbplatsen i redigeringsläget', 'Bildbibliotek med sökning, och bildbeskrivningen följer med bilden.', ''],
      ['klar', 'Flytta in sidorna som behålls med egen adress', '30 sidor flyttade med samma adress som i dag: de 27 med mest besök och sidorna som QR-koderna leder till. Med text, bilder, tabeller, PDF:er och Google-titlar.', '/flyttlista.html'],
      ['vantar', 'Du går igenom de flyttade sidorna', 'Texterna är flyttade automatiskt. Läs igenom dem i redigeringsläget och rätta det som ska ändras, till exempel priser och datum för 2027. Google-titeln ändrar du med knappen Google.', '/aktiviteter/sommarprogram'],
      ['klar', 'Omdirigeringar för alla gamla adresser och PDF:er', '202 gamla adresser testade (sidor, Google, PDF:er, QR-koder, 360-visningar): alla leder rätt, högst ett steg. Gamla sommarprogram, kartor och platsstorlekar leder till senaste versionen.', '/flyttlista.html'],
      ['klar', 'QR-kodernas korta adresser finns kvar exakt som i dag', '22 av 23 klara och testade: dragso.se/FV2, /ankomst, /review och de andra. Ingen kod behöver tryckas om. (/1 väntar på svar, fråga 2.)', '/flyttlista.html'],
      ['klar', 'Felanmälan: ett formulär i stället för 14', 'Servicehuset fylls i automatiskt från QR-koden, och gästen kan bifoga ett foto. Prova: dragso.arcticweb.se/FV2. E-postadressen till receptionen läggs in när vi har svar på fråga 5.', '/felanmalan?plats=v2'],
      ['nasta', 'Områdeskartan som egen sida', 'Kartan direkt på sidan, med lediga platser för valda datum.', '/boka-karta'],
      ['nasta', 'Bilderna i rätt storlek för mobil och dator', 'Mindre filer och snabbare sidor.', ''],
      ['nasta', 'Fakta om campingen till Google', 'Adress, telefon och öppettider i ett format som Google läser direkt.', ''],
      ['nasta', 'Tysk version', 'Översatt som utkast, visas först när du har sagt ja.', ''],
      ['nasta', 'Nya Google-titlar för de stora sidorna', 'Förslag som du godkänner.', ''],
      ['nasta', 'Gallerier som du kan ändra själv', 'Lägga till, ta bort och flytta bilder på stugsidorna i redigeringsläget.', ''],
    ]],
    ['rubrik' => 'Bytet', 'punkter' => [
      ['vantar', 'Inloggning hos one.com', 'Behövs för att förbereda bytet (fråga 6).', ''],
      ['bytet', 'Inställningar på servern: användare, e-post och formulär', '', ''],
      ['bytet', 'Bytet: nya sajten ut på dragso.se', 'Gamla WordPress sparas som reserv, men utom räckhåll från webben (det är säkerhetsrisken). Bilderna i /wp-content/uploads ligger kvar som vanliga filer, så att gamla bildlänkar fungerar.', ''],
      ['bytet', 'Kontroll efter bytet', 'Omdirigeringar, formulär, Search Console och sitemap.', ''],
    ]],
  ],
  // Frågorna. 'svar' = förifyllt svar (t.ex. när Andreas har svarat på annat sätt). Ändra aldrig 'id'.
  'fragor' => [
    ['id' => 'qr', 'rubrik' => 'QR-koder och tryckt material', 'text' => 'Vilka adresser används i dina QR-koder, skyltar, välkomstbrev och bokningsbekräftelser? Skriv dem här, eller ladda upp en bild på koderna så läser vi av dem. De sidorna behåller exakt samma adress och innehåll.', 'bild' => true,
      'svar' => ['text' => "Kortadresserna i QR-koderna: HG, TF, FC1, FC2, FO1–FO4, FV1–FV4, FTT, FT, DU, so, icj1, review, ankomst, sb, ba, 1 och c (dragso.se/<kod>). Många finns i servicehusen och leder till felanmälan, som skickar mejl till receptionen. De långa formuläradresserna (/form/felanmalan-…) används inte, bara de korta.", 'av' => 'Mattias (från Andreas)', 'tid' => '2026-12-02T15:10:00+01:00']],
    ['id' => 'qr2', 'rubrik' => 'Stämmer FO1–FO4?', 'text' => 'Du skrev F01–F04 (med nolla). De adresserna finns inte, men FO1–FO4 (med bokstaven O, för Östra) leder till felanmälan för Östra servicehusen. Är det de som sitter i QR-koderna? Och finns det fler koder, till exempel i välkomstbrev eller i stugorna (icj1 leder till sidan om bäddsoffan)? En sak till: dragso.se/1 leder till en skärmbild från WordPress-administrationen (360-tillägget). Används den i någon QR-kod, eller kan den tas bort?'],
    ['id' => 'halloweek', 'rubrik' => 'Halloweek', 'text' => 'I dag skickas dragso.se/halloweek vidare till halloweek.se. Ska det vara så, eller ska sidan finnas kvar på dragso.se också?'],
    ['id' => 'analytics', 'rubrik' => 'Google Analytics', 'text' => 'Dagens sajt har Google Analytics. Den nya har egen besöksstatistik utan cookies, och då behövs ingen cookie-ruta. Räcker den, eller vill du ha kvar Analytics? (Då behövs cookie-rutan igen.)'],
    ['id' => 'formular', 'rubrik' => 'Formulären', 'text' => 'Till vilka e-postadresser ska bokningsförfrågan och felanmälan skickas?'],
    ['id' => 'paxess', 'rubrik' => 'Lediga datum på stugorna', 'text' => 'paxess gav OK för På Hörnet. Gäller det Dragsö också?'],
    ['id' => 'onecom', 'rubrik' => 'Inloggning hos one.com', 'text' => 'Vi behöver FTP-uppgifterna till dragso.se för att förbereda bytet. Skriv inte lösenordet här – skicka det på ett säkert sätt, eller lägg till Mattias som användare hos one.com. Skriv gärna här hur du gör.'],
    ['id' => 'dragsocamping', 'rubrik' => 'dragsocamping.com', 'text' => 'Förslaget är att dragsocamping.com skickar besökarna till den engelska delen av nya sajten (dragso.se/en/). Låter det bra?'],
    ['id' => 'jul', 'rubrik' => 'Julerbjudande', 'text' => 'Har du ett erbjudande för i år som ska med på sidan om jul och nyår?'],
    ['id' => 'tid', 'rubrik' => 'När vill du göra bytet?', 'text' => 'Gärna under lågsäsongen, så att Google hinner vänja sig vid nya sajten före sommaren.'],
    ['id' => 'farg', 'rubrik' => 'Färg', 'text' => 'Vilken av färgvarianterna vill du ha?', 'svar' => ['text' => 'Dragsöblå, men med blå sidfot också.', 'av' => 'Mattias (från Andreas)', 'tid' => '2026-12-02T14:40:00+01:00']],
  ],
];
