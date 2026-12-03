# Ombyggnad efter besökarnas resor

**Beslut 2026-12-03 (Mattias):** sajten byggs om enligt förslaget, alltihop, inte bara delar.
Den här filen är planen och statusen. **Uppdatera den efter varje arbetspass** (bocka av, skriv i loggen
längst ner), så att arbetet kan fortsätta i en ny session eller från ett annat konto.

**Ny session?** Läs `CLAUDE.md` och den här filen. Fortsätt med första punkten som inte är avbockad i den
fas som pågår. Fråga Mattias om något under "Öppna frågor" står i vägen.

## Förslaget

- Artifact (Design-ytan, privat tills Mattias delar): https://claude.ai/artifact/1vHsvWCsqMKHPQDsgfwUx9
- Kopia av filerna i `design/forslag-besokare/` (`*.dc.html` + `canvas.json`). Bilderna där pekar på
  `/_blob/…` och syns bara i artifacten. Motsvarande bilder finns i `assets/img/`.

| Fil | Vad |
|---|---|
| `Kundresor.dc.html` | De sju besöksgrupperna, Google-klicken, menyn, principerna A–E |
| `Main` / `MainMobil` | Startsidan: fyra dörrar, fakta, boende, över dagen, "redan på ön", högtider, grupper, sidfot |
| `BoHosOss` / `BoHosOssMobil` | Samlingssida boende: sök, tre vägar, stugor med filter, campingzoner, husbil, bra att veta |
| `Upplev` / `UpplevMobil` | Samlingssida aktiviteter: tre stora, alla med kategorifilter, under året, boka |
| `Dagbesok` / `DagbesokMobil` | Över dagen (ny sida) |
| `PaPlats` / `PaPlatsDator` | På plats (ny sida, gästernas sida på ön) |
| `InforAnkomst` / `InforAnkomstDator` | Inför ankomst |
| `Fragor` / `FragorMobil` | Vanliga frågor, samlad sida med sök och ämnen |
| `MallBoende(Mobil)` | Mall 1: Boende (exempel Fiskebyn) |
| `MallUpplevelse(Mobil)` | Mall 2: Upplevelse (exempel Bastuflotte) |
| `MallInfo(Mobil)` | Mall 3: Information (exempel Bokningsregler) |

## Principer (gäller allt)

- Besökarna först: sju grupper (planerar, har bokat, på plats, dagbesök, husbil i kväll, grupper/företag,
  återkommande). Sidorna ordnas efter vad de vill göra, inte efter hur gamla sajten var byggd.
- Meny utan undermenyer: **Bo hos oss, Upplev, På plats, Hitta hit, Kontakt** + Boka + språk.
  Alla sidor finns i sidfoten, i grupper (Bo hos oss, Upplev, På plats, Före resan, Grupper, Om Dragsö),
  fällbara i mobilen.
- Färger och typsnitt som i dag (designsystemet "Dragsö Camping – designsystem"). Vit text på #028dea bara
  i ≥18,7 px fet; knappar #0277c4; tryckytor minst 44 px.
- Inget påhittat innehåll. Saknas något: `[hakparentes]` och en rad under "Väntar på Andreas".
- Andreas ska kunna skapa sidor själv: välja en av tre mallar, fylla i block, byta bilder, flytta och ta bort block.
- Behåll dagens adresser där det går (SEO). Nya namn i menyn byter inte adress: Bo hos oss = `/boende`,
  Upplev = `/aktiviteter` (om inget annat bestäms, se Öppna frågor).
- Ändringar i CMS-kärnan görs i `C:\Web\cms-core` och synkas in (`php C:\Web\cms-core\sync.php "C:/Web/Dragsö"`),
  med rad i `cms/site/hjalp.html` och `cms/site/nytt.json`.

## Det som finns och följer med

Innehållet (51 textsidor, 9 stugsidor, priser, bilder; sv/en/de), CMS:et med block, öppettider + säsonger +
grupper, högtider, formulär, statistik, platssökningen (`/plats/612`, `hitta-plats.js`), lediga datum
(`lediga.js`), lediga platser på kartan, områdeskartan i CMS:et (modulen `karta`), felanmälan, QR-länkarna,
omdirigeringarna (~200) och dragsocamping.com-omdirigeringen.

## Fas 0 – Förberedelser

- [x] Hur arbetet visas (Mattias 2026-12-03): i git-grenen `ombyggnad`. Testsidan visar `main` tills fas 1–2 är klara;
      då laddas grenen upp dit. Rättelser på nuvarande sajt görs i `main` och slås ihop in i grenen.
- [x] Adresser (Mattias 2026-12-04): Bo hos oss och Upplev behåller `/boende` och `/aktiviteter`. Nya sidor:
      `/pa-plats`, `/over-dagen`, `/vanliga-fragor` (`pa-plats` och `vanliga-fragor` står redan i menyn/sidfoten och visas när sidan finns).
- [x] Ny `nav` (sv/en/de) via `tools/ombyggnad-in.php`: Bo hos oss, Upplev, På plats, Hitta hit, Kontakt. Områdeskartan
      flyttar från menyn till På plats, startsidan och sidfoten. En sida som inte finns visas inte i menyn.
- [x] Sidfotens grupper som data: `footer.groups` [{title, items: [{page, label?}]}] via `tools/ombyggnad-in.php`.
      Utan label visas sidans titel. **Skriptet ska köras på testsidans innehåll** (data + cms/storage/i18n, med de) när
      grenen laddas upp, och på skarpa vid bytet. Andreas kan inte lägga till sidor i grupperna i CMS:et än (fas 3).

## Fas 1 – Ny design (grunden)

- [x] `assets/css/site.css`: typografi (h1 600 och -0,02em, eyebrow i länkfärg med 0,12em, siffror i `--data`) och
      komponenterna sist i filen, färdiga för mallarna i fas 2: `.btn-ljus`, `.snabbfakta`, `.faktarad`, `.prisruta`,
      `.viktigast` (Det viktigaste), `.rutor`/`.ruta` (Så bokar du), `.fallbar` (details/summary), `.kort-lista`/`.kort`.
      Chips minst 44 px höga. `.stat-row` och `.terms` som i förslaget.
- [x] Mörkt läge för alla nya komponenter (provat på en provsida, ljust och mörkt).
- [x] `header.php`: menyn från nav, sidor som inte finns hoppas över, avdelningen markeras (`dr_nav_avdelning()`:
      Fiskebyn → Bo hos oss, via sidfotens grupper). Utseendet var redan som i förslaget.
- [x] `footer.php`: adress, ring/mejla, följ oss, tiderna, utmärkelser, alla sidor i sex grupper (fällbara i mobilen,
      `site.js`; utan skript utfällda), ©, integritet, våra andra campingar.
- [x] Fast knapprad längst ner i mobilen (`includes/partials/mobilbar.php`, Ring + Boka) på sidorna i sidfotens två första
      grupper (Bo hos oss, Upplev). Under 700 px, inte i ?edit, sidan får luft under (`body:has(.mobilbar)`).
- [x] Färgförslagen borttagna; "Isblå" (= förslagets färger) är nu grunden i `:root` (`--block`, `--kort-i-block`).
- [x] Gå igenom befintliga sidor (textsida, cabin, kartsidor, kontakt, boka): inga fel, inget som sticker ut i sidled.
      Brödsmulorna läser sidfotens korta namn (`dr_crumb_name()`: Camping, inte Upplev). Kvar till fas 2–3:
      textsidornas förälder (t.ex. Bokningsregler under "Information") ska följa de nya grupperna.

## Fas 2 – Nya sidor och samlingssidor

- [ ] **Startsidan** (`index.php`): toppbild, fyra dörrar, fakta (receptionen i dag via `dr_hours_today()`), boendekort,
      över dagen, "redan på ön", högtider (`dr_hogtider_meny()`), grupper.
- [ ] **Bo hos oss** (`boende.php`): sökruta → bokningen, tre vägar, stugor med filter (personer, dusch i stugan, husdjur),
      campingzoner, husbil, bra att veta. Behöver strukturerade fält per stuga (max personer, dusch/WC, husdjur) i `pages.<stuga>`.
- [ ] **Upplev** (`aktiviteter.php`): tre stora, alla aktiviteter med kategori (vatten/land/fiske/barn), pris och kort text
      (nya fält per sida), under året, boka i receptionen.
- [ ] **Över dagen** (ny): för dagbesökare, båten och cykeln, aktiviteter med pris, planera en dag.
- [ ] **På plats** (ny): platssök, kartan, öppet i dag (alla grupper), genvägar (wifi, felanmälan, mat, program, regler,
      frågor), händer i dag, båttider, uthyrning, utcheckning. QR-koder och bokningsbekräftelsen ska leda hit.
- [ ] **Inför ankomst** (`infor-ankomst.php`): tider, tre steg med platssök i steg 3, sen ankomst, vägbeskrivning,
      bra att veta, "Ta med På plats i mobilen" (QR-kod).
- [ ] **Vanliga frågor** (ny): sök, snabbsvar (Var är min plats? När går båten?), ämnen, frågorna hämtas från blocken.
- [ ] Båttiderna: bestäm källan (Skärgårdstrafiken-sidans tabeller eller ett eget fält), så att samma tider visas på
      På plats, Vanliga frågor och Över dagen.
- [ ] "Händer i dag": bestäm källan (sommarprogrammet i CMS:et). Utanför säsongen visas rutan inte.

## Fas 3 – Mallar och block (cms-core)

- [ ] Skapa sida i CMS:et: välja mall (Boende, Upplevelse, Information), namn och adress. I dag kräver en ny sida en fil
      + config-rader; här behövs sidor som bara finns som data och ritas av en gemensam fil.
- [ ] Nya blocktyper (i dag finns text, bild, knappar, oppettider): faktarad, snabbfakta, lista med bockar,
      prisruta/tabell, bildgalleri, fällbar text, kort till andra sidor, formulär, vanliga frågor, datum (högtider).
- [ ] Varje mall bestämmer vilka block som får läggas till, och vilka den börjar med.
- [ ] Automatiska delar: lediga datum, fler stugor, innehållsförteckning, Frågor?-rutan.
- [ ] Vanliga frågor: varje fråga har ämne; den samlade sidan hämtar från alla sidor.
- [ ] Tester i cms-core (`test/block/`), README, version, hjalp.html/nytt.json på sajterna.

## Fas 4 – Flytta sidorna till mallarna

Automatiskt där det går (avsnitt → textblock), för hand: faktarad, prisruta, snabbfakta, frågor.

| Mall | Sidor |
|---|---|
| Boende | 9 stugsidor (`includes/cabin.php`), ställplatser, obokningsbara platser |
| Upplevelse | minigolf, biljardgolf, bastuflotte, motorbåt, kanot, kajak, SUP, trampbåt, vattencykel, cykel, shuffleboard, gäddsafari, sportfiske, friskvård, skattjakt, Return of Grim, uthyrning, sommarprogram, midsommar, påsklov, jul och nyår, Halloweek, restaurang och butik, konferens, event, företagsboende, föreningar, seniorläger, paket och erbjudanden |
| Information | bokningsregler, avbokning, ordningsregler, städning, städlista, wifi, tillgänglighet, integritet, information, platsstorlekar, priser camping, för- och eftersäsong, ankomst på Dragsö, Skärgårdstrafiken, utflyktsmål, om Dragsö, hållbarhet, jobba hos oss, försäljare, fototävling, offert |
| Egna sidor (ingen mall) | start, Bo hos oss, Upplev, camping, Över dagen, På plats, Inför ankomst, Vanliga frågor, områdeskartan, lediga platser, boka, kontakt, felanmälan, hitta hit |

- [ ] Skript som flyttar textsidorna till mallarna (behåll avsnittens id, så att en/de följer med).
- [ ] Stugsidorna till Boende-mallen.
- [ ] Gå igenom varje sida: faktarad, pris, frågor. Kryssa av i tabellen ovan när en sida är klar.

## Fas 5 – Översättning och kontroll

- [ ] Engelska och tyska för alla nya texter (AI-flödet, granska). Tyskan döljs vid bytet tills Andreas sagt ja.
- [ ] Tillgänglighet: kontrast, fokus, tangentbord, 44 px, rubrikordning, alt-texter.
- [ ] Mobil 375–430 px och dator 1280–1440 px på alla sidtyper.
- [ ] `python tools/flyttlista.py` och `python tools/omdirigeringar.py`: inga gamla adresser tappas.
- [ ] Integritetssidan stämmer fortfarande (inga externa tjänster tillkommer).

## Fas 6 – Lansering

Som i `CLAUDE.md` under "Kvar innan publicering". Dessutom: QR-koderna på området pekar på På plats, och länken i
bokningsbekräftelsen (fråga paxess/Andreas om den kan ändras).

## Väntar på Andreas

- Listan med vanliga frågor (Mattias frågar 2026-12-04). Kända: var är min plats, när går skärgårdsbåten.
- Öppettider för restaurangen och kiosken/butiken (`[tid]` i förslaget), högsäsongens tider.
- Pris för orange zon och för ställplats (`[pris]`), pris för sportfiske/gäddsafari.
- Sommarprogrammet: hur det läggs in (för "Händer i dag").
- Om länken i bokningsbekräftelsen kan gå till På plats.
- Ok på förslaget (artifacten ovan).

## Öppna frågor (Mattias)

(inga just nu)

## Logg

- 2026-12-03: Förslaget gjort (Design-artifact, 22 ytor: sidor, mallar, mobil och dator). Beslut: bygga om allt.
  Högtiderna använder Upplevelse-mallen med ett datumblock. Vanliga frågor: både block på sidorna och en samlad sida.
  Inför ankomst steg 3 har platssök (samma som `/plats/612`). Plan skriven, förslaget kopierat till `design/forslag-besokare/`.
- 2026-12-04: Fas 0 klar. Fas 1 påbörjad i grenen `ombyggnad`: ny meny och sidfot (`tools/ombyggnad-in.php` kört lokalt),
  färgerna från förslaget i grunden, färgväljaren borttagen. Provat lokalt med Edge (Playwright `channel='msedge'`):
  dator, mobil, engelska, mörkt läge, inga fel i konsolen. Nästa: typografi och komponenter (fas 1, punkt 1–2).
- 2026-12-04: Fas 1 klar (grenen `ombyggnad`): typografi, komponenterna för mallarna, mörkt läge, mobilens Ring/Boka-list,
  brödsmulorna rättade. Provat lokalt med Edge: fiskebyn, camping, bastuflotte, bokningsregler, kontakt, områdeskartan,
  boka, ställplatser (dator och mobil, ljust och mörkt). Nästa: fas 2 (startsidan först).
