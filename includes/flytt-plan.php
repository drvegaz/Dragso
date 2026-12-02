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
      ['klar', 'Färg: Dragsöblå med blå sidfot', 'Inlagt som sajtens färger, också i mörkt läge.', '/'],
    ]],
    ['rubrik' => 'Nya sajten', 'punkter' => [
      ['klar', 'Lediga datum och priser på varje stugsida', 'Samma data som bokningen, tolv månader framåt.', '/orlogsbyn#lediga'],
      ['klar', 'Boka-sidan med bokningen inbäddad', 'Alla Boka-knappar går dit i stället för att öppna en ny flik.', '/boka'],
      ['klar', 'Stugornas bilder, planlösningar och 360°', '82 bilder, 7 planlösningar och 38 rum i 360° på tio stugsidor.', '/stugsviter'],
      ['klar', 'Välj bland bilderna på webbplatsen i redigeringsläget', 'Bildbibliotek med sökning, och bildbeskrivningen följer med bilden.', ''],
      ['klar', 'Flytta in sidorna som behålls med egen adress', '51 sidor flyttade med samma adress som i dag: de 27 med mest besök, sidorna som QR-koderna leder till, och sidor med eget innehåll som Konferens, Event, Företagsboende, Friskvård, Tillgänglighet och Avbokning. Med text, bilder, tabeller, PDF:er och Google-titlar.', '/flyttlista.html'],
      ['klar', 'Text från de gamla huvudsidorna in i de nya', 'Det som saknades från gamla startsidan, Boende, Aktiviteter, Ställplatser, Camping och Kontakt ligger i ett nytt avsnitt längst ner på varje sida ("Mer om Dragsö", "Bra att veta om stugorna" …), med bilder. Stryk det du inte vill ha i redigeringsläget. Alla 82 gamla sidor finns nu på nya sajten.', '/'],
      ['vantar', 'Du går igenom de flyttade sidorna', 'Texterna är flyttade automatiskt. Läs igenom dem i redigeringsläget och rätta det som ska ändras, till exempel priser och datum för 2027. Google-titeln ändrar du med knappen Google.', '/aktiviteter/sommarprogram'],
      ['klar', 'Omdirigeringar för alla gamla adresser och PDF:er', '202 gamla adresser testade (sidor, Google, PDF:er, QR-koder, 360-visningar): alla leder rätt, högst ett steg. Gamla sommarprogram, kartor och platsstorlekar leder till senaste versionen.', '/flyttlista.html'],
      ['klar', 'QR-kodernas korta adresser finns kvar exakt som i dag', 'Alla 22 klara och testade: dragso.se/FV2, /ankomst, /review och de andra. Ingen kod behöver tryckas om. (/1 används inte och är borttagen.)', '/flyttlista.html'],
      ['klar', 'Felanmälan: ett formulär i stället för 14', 'Servicehuset fylls i automatiskt från QR-koden, och gästen kan bifoga ett foto. Prova: dragso.arcticweb.se/FV2. Skickas till info@dragso.se och andreas@dragso.se.', '/felanmalan?plats=v2'],
      ['klar', 'Halloweek i menyn under hösten', 'Länken till halloweek.se syns sist i menyn från 1 september till och med 7 november. dragso.se/halloweek skickar vidare dit som i dag.', '/?halloweek'],
      ['nasta', 'Besöksstatistik utan cookies', 'Samma som på pahornet.se: besökare, sidor, varifrån de kommer, mobil eller dator och klick på Boka.', ''],
      ['klar', 'Områdeskartan som egen sida', 'Samma adress som i dag (/omradeskarta). Kartan går att zooma, och med datum visar den lediga platser och stugor med pris. Boka går till bokningen, där man väljer datum igen tills paxess API finns.', '/omradeskarta'],
      ['nasta', 'Bilderna i rätt storlek för mobil och dator', 'Mindre filer och snabbare sidor.', ''],
      ['nasta', 'Fakta om campingen till Google', 'Adress, telefon och öppettider i ett format som Google läser direkt.', ''],
      ['vantar', 'Tysk version', 'Hela sajten är översatt till tyska som utkast (1 374 texter) och syns här på testsidan under /de/. Den behöver läsas igenom av någon med tyska som modersmål innan den visas på dragso.se (se offerten).', '/de/'],
      ['pagar', 'Nya Google-titlar för de stora sidorna', 'Dina 13 godkända titlar och beskrivningar är inlagda på svenska, engelska och tyska (2 december). Kvar: startsidan, som du inte har svarat på än.', '/flytt#titlar'],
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
    ['id' => 'qr2', 'rubrik' => 'Stämmer FO1–FO4?', 'text' => 'Du skrev F01–F04 (med nolla). De adresserna finns inte, men FO1–FO4 (med bokstaven O, för Östra) leder till felanmälan för Östra servicehusen. Är det de som sitter i QR-koderna? Och finns det fler koder, till exempel i välkomstbrev eller i stugorna (icj1 leder till sidan om bäddsoffan)? En sak till: dragso.se/1 leder till en skärmbild från WordPress-administrationen (360-tillägget). Används den i någon QR-kod, eller kan den tas bort?', 'mattias' => 'Tack! FO1–FO4 fungerar och är testade. dragso.se/1 är borttagen (ger "sidan finns inte"). dragso.se/ankomst leder till välkomstsidan som i dag.'],
    ['id' => 'halloweek', 'rubrik' => 'Halloweek', 'text' => 'I dag skickas dragso.se/halloweek vidare till halloweek.se. Ska det vara så, eller ska sidan finnas kvar på dragso.se också?', 'mattias' => 'Fixat. Halloweek syns sist i menyn från 1 september till och med 7 november och länkar till halloweek.se. Resten av året är länken borta. dragso.se/halloweek skickar vidare till halloweek.se som i dag. Så här ser det ut: dragso.arcticweb.se/?halloweek'],
    ['id' => 'analytics', 'rubrik' => 'Google Analytics', 'text' => 'Dagens sajt har Google Analytics. Den nya har egen besöksstatistik utan cookies, och då behövs ingen cookie-ruta. Räcker den, eller vill du ha kvar Analytics? (Då behövs cookie-rutan igen.)', 'mattias' => 'Nya sajten får samma besöksstatistik som pahornet.se. Den visar besökare och sidvisningar per dag, månad eller år, vilka sidor som besöks mest, varifrån besökarna kom (Google, Facebook, andra sajter eller direkt), om de använder mobil, surfplatta eller dator, och hur många som klickar på Boka. Klick på QR-koderna kan också räknas, om vi vill. Den visar vilket språk sidan läses på (svenska, engelska, tyska), men inte vilket land besökaren är i.

Land: för besök från Googles sökträffar ser du land, sökord och sidor i Search Console, som du redan har.

Google-annonser: klick från en annons räknas som "Google" men skiljs inte från vanliga sökträffar. Ger vi annonsen en egen kortadress, till exempel dragso.se/annons, räknas varje klick för sig. I Google Ads ser du dessutom klick, kostnad och land.

Vill du ha mer än så, till exempel land för varje besökare eller kopplingen till annonserna direkt i statistiken, behövs Google Analytics, och då kommer cookie-rutan tillbaka. Mitt förslag: börja med vår statistik och Search Console. Analytics går att lägga till senare om du saknar något.'],
    ['id' => 'formular', 'rubrik' => 'Formulären', 'text' => 'Till vilka e-postadresser ska bokningsförfrågan och felanmälan skickas?', 'mattias' => 'Inlagt: förfrågan och felanmälan skickas till info@dragso.se och andreas@dragso.se.'],
    ['id' => 'paxess', 'rubrik' => 'Lediga datum på stugorna', 'text' => 'paxess gav OK för På Hörnet. Gäller det Dragsö också?', 'mattias' => 'Toppen, då är lediga datum klara för Dragsö också.'],
    ['id' => 'onecom', 'rubrik' => 'Inloggning hos one.com', 'text' => 'Vi behöver FTP-uppgifterna till dragso.se för att förbereda bytet. Skriv inte lösenordet här – skicka det på ett säkert sätt, eller lägg till Mattias som användare hos one.com. Skriv gärna här hur du gör.'],
    ['id' => 'dragsocamping', 'rubrik' => 'dragsocamping.com', 'text' => 'Förslaget är att dragsocamping.com skickar besökarna till den engelska delen av nya sajten (dragso.se/en/). Låter det bra?', 'mattias' => 'Ja, den engelska versionen syns på Google på engelska. Varje engelsk sida har en egen adress (till exempel dragso.se/en/camping), och sidorna talar om för Google vilken sida som är den svenska, engelska och tyska versionen av samma innehåll. Då visar Google den engelska sidan för den som söker på engelska.

Alla sidor på dragsocamping.com är kopplade till samma sida på engelska, till exempel dragsocamping.com/luxus-cabin → dragso.se/en/varldsarvsbyn. Då fungerar gamla länkar och bokmärken, och Google flyttar över placeringarna till de nya sidorna. Vid bytet pekar vi dragsocamping.com till nya sajten. Behåll gärna domänen i några år. Var ligger dragsocamping.com i dag, också hos one.com?'],
    ['id' => 'jul', 'rubrik' => 'Julerbjudande', 'text' => 'Har du ett erbjudande för i år som ska med på sidan om jul och nyår?', 'mattias' => 'Fixat. "Jul & nyår" syns i menyn i röd färg med en julgran från 1 november till och med 31 december och leder till nya jul- och nyårssidan. Den syns redan nu på testsidan. dragso.se/jul-nyar fungerar som förut. Har du ett erbjudande för i år, skriv det här så lägger jag in det på sidan.'],
    ['id' => 'tid', 'rubrik' => 'När vill du göra bytet?', 'text' => 'Gärna under lågsäsongen, så att Google hinner vänja sig vid nya sajten före sommaren.', 'mattias' => 'Bra. När du har gått igenom testsidan och svarat på frågorna här bestämmer vi en dag. En vardag mitt i veckan är bäst, så hinner vi rätta det som dyker upp innan helgen.'],
    ['id' => 'utrustning', 'rubrik' => 'Felanmälan: vad finns i varje servicehus?', 'text' => 'Felanmälan visar nu bara det som finns i servicehuset gästen står vid (från dina gamla formulär): Östra 1 toalett, dusch, handfat, bastu · Östra 2 toalett, dusch, tvättmaskin, torktumlare, diskrum, kök · Östra 4 toalett, urinoar · Centrala FC1 toalett, dusch · Centrala FC2 kök, diskmaskin, ugn · Västra 1 toalett, dusch · Västra 2 toalett, dusch, tvättmaskin, torktumlare · Västra 3 toalett, tvättmaskin, torktumlare · Västra 4 kök, diskmaskin, ugn, latrin. "Annat" går alltid att välja. Stämmer det? Och vad finns i Östra 3? (Det gamla formuläret frågade om vatten och munstycke, är det latrintömningen?) Prova: dragso.arcticweb.se/FO1'],
    ['id' => 'kartlager', 'rubrik' => 'Områdeskartan med lager (prototyp)', 'text' => 'Prova områdeskartan: flikarna Aktiviteter, Bad och Service visar punkter på kartan. Klicka eller tryck på en punkt så zoomar kartan in med en liten animation. "Var är jag?" visar var du står när du är på Dragsö. Stämmer det här? 1) Finns det en strand längst bort på Östra (vid tältplatserna)? 2) Var badar man från klipporna, och stämmer norra sidan? 3) Jacuzzin vid Östra: är den öppen för alla gäster? 4) Lekplatsen bredvid minigolfen: stämmer det? 5) Bryggan i söder: är det båtplatser för gäster? 6) Vad är gungan/linbanan vid stranden, och vad är Beach Lounge? 7) Var ligger receptionen? Saknas något du vill ha med, till exempel grillplatser, sopstationer eller hundbad? Prova: dragso.arcticweb.se/omradeskarta'],
    ['id' => 'farg', 'rubrik' => 'Färg', 'text' => 'Vilken av färgvarianterna vill du ha?', 'svar' => ['text' => 'Dragsöblå, men med blå sidfot också.', 'av' => 'Mattias (från Andreas)', 'tid' => '2026-12-02T14:40:00+01:00']],
  ],
];
