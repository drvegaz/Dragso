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
      ['klar', 'Text från de gamla huvudsidorna in i de nya', 'Det som saknades från gamla startsidan, Boende, Aktiviteter, Ställplatser, Camping och Kontakt ligger i ett nytt avsnitt längst ner på varje sida ("Mer om Dragsö", "Bra att veta om stugorna" …), med bilder. Stryk det du inte vill ha i redigeringsläget. Alla 81 gamla sidor finns nu på nya sajten.', '/'],
      ['vantar', 'Du går igenom de flyttade sidorna', 'Texterna är flyttade automatiskt. Läs igenom dem i redigeringsläget och rätta det som ska ändras, till exempel priser och datum för 2027. Google-titeln ändrar du med knappen Google.', '/aktiviteter/sommarprogram'],
      ['klar', 'Omdirigeringar för alla gamla adresser och PDF:er', '202 gamla adresser testade (sidor, Google, PDF:er, QR-koder, 360-visningar): alla leder rätt, högst ett steg. Gamla sommarprogram, kartor och platsstorlekar leder till senaste versionen.', '/flyttlista.html'],
      ['klar', 'QR-kodernas korta adresser finns kvar exakt som i dag', 'Alla 22 klara och testade: dragso.se/FV2, /ankomst, /review och de andra. Ingen kod behöver tryckas om. (/1 används inte och är borttagen.)', '/flyttlista.html'],
      ['klar', 'Felanmälan: ett formulär i stället för 14', 'Servicehuset fylls i automatiskt från QR-koden, och gästen kan bifoga ett foto. Prova: dragso.arcticweb.se/FV2. Skickas till info@dragso.se och andreas@dragso.se.', '/felanmalan?plats=v2'],
      ['klar', 'Halloweek i menyn under hösten', 'Länken till halloweek.se syns sist i menyn från 1 september till och med 7 november. dragso.se/halloweek skickar vidare dit som i dag.', '/?halloweek'],
      ['klar', 'Besöksstatistik utan cookies', 'Samma som på pahornet.se: besökare, sidor, varifrån de kommer, mobil eller dator och klick på Boka. Du hittar den i CMS:et. Ingen cookie-ruta behövs.', ''],
      ['klar', 'Områdeskartan: Hitta på området och Lediga platser', 'Två sidor med samma karta. Hitta på området (samma adress som i dag, /omradeskarta) är för gästen på plats: sök på platsnummer eller ord som dusch, och se servicehus, bad och aktiviteter på kartan. Lediga platser är för den som planerar: datum och gäster, lediga platser och stugor med pris. Boka går till bokningen, där man väljer datum igen tills paxess API finns.', '/omradeskarta'],
      ['klar', 'Bilderna i rätt storlek för mobil och dator', 'Varje bild finns i flera storlekar, och mobilen hämtar den minsta som räcker. Mindre filer och snabbare sidor.', ''],
      ['klar', 'Fakta om campingen till Google', 'Adress, telefon och öppettider på startsidan i ett format som Google läser direkt. Uppgifterna hämtas från sajtens text, så de stämmer när du ändrar dem.', ''],
      ['vantar', 'Tysk version', 'Hela sajten är översatt till tyska som utkast (1 374 texter) och syns här på testsidan under /de/. Den behöver läsas igenom av någon med tyska som modersmål innan den visas på dragso.se (se offerten).', '/de/'],
      ['klar', 'Nya Google-titlar för de stora sidorna', 'Alla 14 godkända titlar och beskrivningar är inlagda på svenska, engelska och tyska (2 december). Du ändrar dem själv med knappen Google i redigeringsläget.', '/flytt#titlar'],
      ['klar', 'Gallerier som du kan ändra själv', 'Knappen "Ändra bilderna" i redigeringsläget: lägg till flera bilder på en gång, ta bort, flytta och skriv bildbeskrivningar, på stugsidorna och de flyttade sidorna.', '/orlogsbyn'],
    ]],
    ['rubrik' => 'Ombyggnaden efter besökarnas resor', 'punkter' => [
      ['klar', 'Ny meny och sidfot', 'Menyn har fem delar: Bo hos oss, Upplev, På plats, Hitta hit och Kontakt. Alla sidor finns i sidfoten, i sex grupper. I mobilen finns Ring och Boka alltid längst ner på boende- och aktivitetssidorna.', '/'],
      ['klar', 'Ny startsida med fyra dörrar', 'Planerar du, är du här nu, bara över dagen eller husbil i kväll? Varje besökare hittar sin väg direkt.', '/'],
      ['klar', 'Bo hos oss: hitta stugan som passar', 'Sök lediga datum direkt, och filtrera stugorna på antal personer, dusch och toalett i stugan och husdjur. Uppgifterna hämtas från stugsidornas faktarutor.', '/boende'],
      ['klar', 'Upplev: alla aktiviteter på en sida', '16 aktiviteter med pris, och knappar för På vattnet, På land, Fiske och För barnen.', '/aktiviteter'],
      ['klar', 'Ny sida: Över dagen', 'För dig som inte bor här: båten och cykeln ut till ön, vad det kostar och förslag på en dag.', '/over-dagen'],
      ['klar', 'Ny sida: På plats', 'För gästen som är här: hitta din plats, kartan, öppet i dag, wifi, båttider, uthyrning och utcheckning. QR-koderna och bokningsbekräftelsen kan leda hit.', '/pa-plats'],
      ['klar', 'Inför ankomst och Vanliga frågor', 'Tider, tre steg till din plats och vägbeskrivning, med en QR-kod till På plats. Vanliga frågor har sökning och samlar frågorna från alla sidor.', '/infor-ankomst'],
      ['klar', 'Skapa nya sidor själv', 'Under Mer → Sidor i redigeringsläget skapar du en ny sida från en mall (Upplevelse, Boende eller Information). Du väljer namn, adress och var den ska stå i sidfoten.', ''],
      ['klar', 'Fler sorters avsnitt', 'Under + Lägg till finns nu priser, snabbfakta, lista med bockar, bildgalleri, fällbar text, kort till andra sidor, vanliga frågor, formulär och datum. Rader lägger du till med + Rad.', '/bastuflotte'],
      ['klar', 'Sidorna har fått sin mall', '50 sidor visar priser som tabeller, snabbfakta överst (till exempel bastuflotten och kajak) och en ruta med Frågor? längst ner. Bokningsregler har Det viktigaste överst och en innehållsförteckning.', '/information/bokningsregler'],
      ['klar', 'Kontroll av läsbarhet och mobil', 'Kontrast, tangentbord och storlek på knappar är kontrollerade och rättade, och alla sidor fungerar från liten mobil till stor skärm.', ''],
      ['vantar', 'Du går igenom de nya sidorna', 'Titta på startsidan, Bo hos oss, Upplev, Över dagen, På plats, Inför ankomst och Vanliga frågor, och svara på frågorna nedan (från fråga 12).', '/'],
    ]],
    ['rubrik' => 'Bytet', 'punkter' => [
      ['vantar', 'Inloggning hos one.com', 'Behövs för att förbereda bytet (fråga 6).', ''],
      ['bytet', 'Inställningar på servern: användare, e-post och formulär', '', ''],
      ['bytet', 'Bytet: nya sajten ut på dragso.se', 'Gamla WordPress sparas som reserv, men utom räckhåll från webben (det är säkerhetsrisken). Bilderna i /wp-content/uploads ligger kvar som vanliga filer, så att gamla bildlänkar fungerar.', ''],
      ['bytet', 'Kontroll efter bytet', 'Omdirigeringar, formulär, Search Console och sitemap.', ''],
    ]],
  ],
  // Frågorna. 'svar' = förifyllt svar (t.ex. när Andreas har svarat på annat sätt). 'klar' => true = avklarad av Mattias
  // svar, räknas som besvarad och fälls ihop. Ändra aldrig 'id'.
  'fragor' => [
    ['id' => 'qr', 'rubrik' => 'QR-koder och tryckt material', 'text' => 'Vilka adresser används i dina QR-koder, skyltar, välkomstbrev och bokningsbekräftelser? Skriv dem här, eller ladda upp en bild på koderna så läser vi av dem. De sidorna behåller exakt samma adress och innehåll.', 'bild' => true,
      'svar' => ['text' => "Kortadresserna i QR-koderna: HG, TF, FC1, FC2, FO1–FO4, FV1–FV4, FTT, FT, DU, so, icj1, review, ankomst, sb, ba, 1 och c (dragso.se/<kod>). Många finns i servicehusen och leder till felanmälan, som skickar mejl till receptionen. De långa formuläradresserna (/form/felanmalan-…) används inte, bara de korta.", 'av' => 'Mattias (från Andreas)', 'tid' => '2026-12-02T15:10:00+01:00']],
    ['id' => 'qr2', 'klar' => true, 'rubrik' => 'Stämmer FO1–FO4?', 'text' => 'Du skrev F01–F04 (med nolla). De adresserna finns inte, men FO1–FO4 (med bokstaven O, för Östra) leder till felanmälan för Östra servicehusen. Är det de som sitter i QR-koderna? Och finns det fler koder, till exempel i välkomstbrev eller i stugorna (icj1 leder till sidan om bäddsoffan)? En sak till: dragso.se/1 leder till en skärmbild från WordPress-administrationen (360-tillägget). Används den i någon QR-kod, eller kan den tas bort?', 'mattias' => 'Tack! FO1–FO4 fungerar och är testade. dragso.se/1 är borttagen (ger "sidan finns inte"). dragso.se/ankomst leder till välkomstsidan som i dag.'],
    ['id' => 'halloweek', 'klar' => true, 'rubrik' => 'Halloweek', 'text' => 'I dag skickas dragso.se/halloweek vidare till halloweek.se. Ska det vara så, eller ska sidan finnas kvar på dragso.se också?', 'mattias' => 'Fixat. Halloweek syns sist i menyn från 1 september till och med 7 november och länkar till halloweek.se. Resten av året är länken borta. dragso.se/halloweek skickar vidare till halloweek.se som i dag. Så här ser det ut: dragso.arcticweb.se/?halloweek'],
    ['id' => 'analytics', 'rubrik' => 'Google Analytics', 'text' => 'Dagens sajt har Google Analytics. Den nya har egen besöksstatistik utan cookies, och då behövs ingen cookie-ruta. Räcker den, eller vill du ha kvar Analytics? (Då behövs cookie-rutan igen.)', 'mattias' => 'Nya sajten får samma besöksstatistik som pahornet.se. Den visar besökare och sidvisningar per dag, månad eller år, vilka sidor som besöks mest, varifrån besökarna kom (Google, Facebook, andra sajter eller direkt), om de använder mobil, surfplatta eller dator, och hur många som klickar på Boka. Klick på QR-koderna kan också räknas, om vi vill. Den visar vilket språk sidan läses på (svenska, engelska, tyska), men inte vilket land besökaren är i.

Land: för besök från Googles sökträffar ser du land, sökord och sidor i Search Console, som du redan har.

Google-annonser: klick från en annons räknas som "Google" men skiljs inte från vanliga sökträffar. Ger vi annonsen en egen kortadress, till exempel dragso.se/annons, räknas varje klick för sig. I Google Ads ser du dessutom klick, kostnad och land.

Vill du ha mer än så, till exempel land för varje besökare eller kopplingen till annonserna direkt i statistiken, behövs Google Analytics, och då kommer cookie-rutan tillbaka. Mitt förslag: börja med vår statistik och Search Console. Analytics går att lägga till senare om du saknar något.'],
    ['id' => 'formular', 'klar' => true, 'rubrik' => 'Formulären', 'text' => 'Till vilka e-postadresser ska bokningsförfrågan och felanmälan skickas?', 'mattias' => 'Inlagt: förfrågan och felanmälan skickas till info@dragso.se och andreas@dragso.se.'],
    ['id' => 'paxess', 'klar' => true, 'rubrik' => 'Lediga datum på stugorna', 'text' => 'paxess gav OK för På Hörnet. Gäller det Dragsö också?', 'mattias' => 'Toppen, då är lediga datum klara för Dragsö också.'],
    ['id' => 'onecom', 'rubrik' => 'Inloggning hos one.com', 'text' => 'Vi behöver FTP-uppgifterna till dragso.se för att förbereda bytet. Skriv inte lösenordet här – skicka det på ett säkert sätt, eller lägg till Mattias som användare hos one.com. Skriv gärna här hur du gör.'],
    ['id' => 'dragsocamping', 'rubrik' => 'dragsocamping.com', 'text' => 'Förslaget är att dragsocamping.com skickar besökarna till den engelska delen av nya sajten (dragso.se/en/). Låter det bra?', 'mattias' => 'Ja, den engelska versionen syns på Google på engelska. Varje engelsk sida har en egen adress (till exempel dragso.se/en/camping), och sidorna talar om för Google vilken sida som är den svenska, engelska och tyska versionen av samma innehåll. Då visar Google den engelska sidan för den som söker på engelska.

Alla sidor på dragsocamping.com är kopplade till samma sida på engelska, till exempel dragsocamping.com/luxus-cabin → dragso.se/en/varldsarvsbyn. Då fungerar gamla länkar och bokmärken, och Google flyttar över placeringarna till de nya sidorna. Vid bytet pekar vi dragsocamping.com till nya sajten. Behåll gärna domänen i några år. Var ligger dragsocamping.com i dag, också hos one.com?'],
    ['id' => 'jul', 'rubrik' => 'Julerbjudande', 'text' => 'Har du ett erbjudande för i år som ska med på sidan om jul och nyår?', 'mattias' => 'Fixat. "Jul & nyår" syns i menyn i röd färg med en julgran från 1 november till och med 31 december och leder till nya jul- och nyårssidan. Den syns redan nu på testsidan. dragso.se/jul-nyar fungerar som förut. Har du ett erbjudande för i år, skriv det här så lägger jag in det på sidan.'],
    ['id' => 'tid', 'klar' => true, 'rubrik' => 'När vill du göra bytet?', 'text' => 'Gärna under lågsäsongen, så att Google hinner vänja sig vid nya sajten före sommaren.', 'mattias' => 'Bra. När du har gått igenom testsidan och svarat på frågorna här bestämmer vi en dag. En vardag mitt i veckan är bäst, så hinner vi rätta det som dyker upp innan helgen.'],
    ['id' => 'utrustning', 'rubrik' => 'Felanmälan: vad finns i varje servicehus?', 'text' => 'Felanmälan visar nu bara det som finns i servicehuset gästen står vid (från dina gamla formulär): Östra 1 toalett, dusch, handfat, bastu · Östra 2 toalett, dusch, tvättmaskin, torktumlare, diskrum, kök · Östra 4 toalett, urinoar · Centrala FC1 toalett, dusch · Centrala FC2 kök, diskmaskin, ugn · Västra 1 toalett, dusch · Västra 2 toalett, dusch, tvättmaskin, torktumlare · Västra 3 toalett, tvättmaskin, torktumlare · Västra 4 kök, diskmaskin, ugn, latrin. "Annat" går alltid att välja. Stämmer det? Och vad finns i Östra 3? (Det gamla formuläret frågade om vatten och munstycke, är det latrintömningen?) Prova: dragso.arcticweb.se/FO1'],
    ['id' => 'fragelista', 'rubrik' => 'Vanliga frågor', 'text' => 'Vilka frågor får ni oftast i receptionen och i telefon? Skriv dem här, gärna med svaret. Sidan Vanliga frågor har elva exempelfrågor med svar hämtade från sajten tills din lista kommer. Vi vet redan om: var är min plats och när går skärgårdsbåten.'],
    ['id' => 'tider-mat', 'rubrik' => 'Öppettider för restaurangen och butiken', 'text' => 'Vilka tider har restaurangen och kiosken/butiken, och vilka tider gäller receptionen under högsäsong? Du kan också lägga in dem själv under Öppettider i redigeringsläget (upp till åtta grupper).'],
    ['id' => 'priser-saknas', 'rubrik' => 'Priser som saknas', 'text' => 'Vad kostar en plats i orange zon, en ställplats för husbil och sportfisket? Nu står det "se pris i bokningen" eller inget pris alls.'],
    ['id' => 'minigolf', 'rubrik' => 'Minigolf: 70 eller 80 kr?', 'text' => 'Gamla dragso.se säger två olika priser: 70 kr (barn 50 kr) på Aktiviteter och 80 kr (barn 60 kr) på sidan Äventyrsminigolf. Vilket stämmer?'],
    ['id' => 'cykel', 'rubrik' => 'Cyklarna: Crescent eller Monark?', 'text' => 'Sidan Cykel säger att cyklarna är av märket Crescent, men sammanfattningen och Upplev säger Monark. Vilket stämmer?'],
    ['id' => 'pask', 'rubrik' => 'Påsklov 2027', 'text' => 'Sidan Påsklov gäller 2026 (2–6 april). Vilka datum och vilket program blir det 2027? Du kan också ändra direkt på sidan.'],
    ['id' => 'forening', 'rubrik' => 'Föreningar: en mening som kommit fel', 'text' => 'På sidan Föreningar stod en mening om konferenspaket (12 personer, konferenslokal, middag) bland boendepriserna. Den verkar ha hamnat där av misstag, så den är borttagen. Ska den stå någonstans?'],
    ['id' => 'sasong', 'rubrik' => 'Säsongsplatser: 2026 eller 2027?', 'text' => 'Obokningsbara platser visar säsongsplatser för 2026 (7 500 och 5 500 kr), och För- och eftersäsong visar 2027 (8 000 och 6 000 kr). Ska 2026 bort, eller bytas mot 2027?'],
    ['id' => 'sen-ankomst', 'rubrik' => 'Sen ankomst i högsäsong: 20:00 eller 22:00?', 'text' => 'Bokningsreglerna säger att ankomst efter 20:00 ska meddelas, gamla Info inför ankomst säger 22:00. Inför ankomst använder 22:00 nu. Vilket gäller?'],
    ['id' => 'sommarprogram', 'rubrik' => 'Sommarprogrammet', 'text' => 'På plats kan visa vad som händer i dag, om sommarprogrammet läggs in i CMS:et. Hur gör du programmet i dag (PDF, lista, Facebook)? Då ser vi hur det enklast kan läggas in.'],
    ['id' => 'bekraftelse', 'rubrik' => 'Länken i bokningsbekräftelsen', 'text' => 'Kan länken i bokningsbekräftelsen från bokningen gå till På plats (dragso.se/pa-plats) eller Inför ankomst? Det kanske behöver ändras hos paxess.'],
    ['id' => 'ok-forslaget', 'rubrik' => 'Ser de nya sidorna bra ut?', 'text' => 'Gå gärna igenom startsidan, Bo hos oss, Upplev, Över dagen, På plats, Inför ankomst och Vanliga frågor, i mobilen och på datorn. Skriv vad du vill ändra, eller OK om det är bra.'],
    ['id' => 'farg', 'rubrik' => 'Färg', 'text' => 'Vilken av färgvarianterna vill du ha?', 'svar' => ['text' => 'Dragsöblå, men med blå sidfot också.', 'av' => 'Mattias (från Andreas)', 'tid' => '2026-12-02T14:40:00+01:00']],
  ],
];
