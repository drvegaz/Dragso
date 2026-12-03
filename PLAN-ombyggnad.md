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

- [x] **Startsidan** (`index.php`): toppbild, fyra dörrar (`pages.start.doors`), fakta, kartraden, boendekort (sidans
      bild och pris), över dagen (båtlapp + prislista), "redan på ön" med mobilbild (hälsning efter tid, receptionen i dag),
      under året (`pages.start.year`), grupper, "Mer om …".
- [x] **Bo hos oss** (`boende.php`): sökruta (datum, gäster) → Lediga platser, tre vägar, stugor med filter
      (`assets/js/boende.js`), zonerna från `pages.camping.zones`, tältrutan, husbil (`pages.stallplatser`), bra att veta.
      Filtret läser stugsidornas faktarutor (Bäddar summerat = max personer, Dusch & WC = Ja, Husdjur inte Nej/Fråga),
      så att inga nya fält behövdes. Märket visar faktaradens text ("Husdjur: Stuga 32–35"), eftersom husdjur bara
      tillåts i vissa stugor.
- [x] **Upplev** (`aktiviteter.php`): tre stora, alla 16 aktiviteter med filter (`assets/js/upplev.js`, `?amne=fiske`)
      och pris, under året (läser `pages.start.year`), hyr i receptionen. Priserna i `pages.aktiviteter.all.items`
      är hämtade från aktiviteternas egna sidor. De gamla avsnitten (summer, rent, sauna, golf, terrace, more) ligger
      kvar i innehållet men visas inte; samma uppgifter står på aktiviteternas sidor.
      Priser står nu på flera ställen (start, Över dagen, Upplev, sidorna). Fas 3: en källa per aktivitet (prisfält i Upplevelse-mallen).
- [x] **Över dagen** (`over-dagen.php`, ny): toppbild, resvägar (båt, cykel, bil), aktiviteter med pris, förslag på en dag,
      bastuflotten, lediga platser.
- [x] **På plats** (`pa-plats.php`, ny): platssök, kartan, öppet i dag (alla grupper, `oppet_idag`), genvägar, båttider,
      uthyrning, in- och utcheckning, hjälp. "Händer i dag" väntar (se nedan).
- [x] **Inför ankomst** (`infor-ankomst.php`, egen sidfil, undantagen från `block_lists`; gamla `sections` ligger kvar i
      innehållet): tider, sen ankomst, tre steg med platssök i steg 3, vägbeskrivning, bra att veta, "Ta med På plats i
      mobilen" (knappar, och QR-kod på dator: `assets/img/qr/pa-plats-<live|test>-<språk>.svg` från
      `python tools/qr-pa-plats.py` (segno); sidan väljer live/test med `dr_is_live()`).
- [x] **Vanliga frågor** (`vanliga-fragor.php`, ny, `assets/js/fragor.js`): sök, snabbsvar (plats, båten), ämnen, 11
      exempelfrågor med svar från sidorna. I fas 3 hämtas frågorna från blocken.
- [x] Båttiderna (beslut 2026-12-04): eget fält `pages.pa-plats.boat` (from/to, rader, text, offText, page). Visas på
      På plats och Vanliga frågor; utanför perioden visas offText.
- [ ] "Händer i dag": byggs när sommarprogrammet finns i CMS:et. Utanför säsongen visas rutan inte.

**Gjort på testsidan 2026-12-04** (grenen uppladdad, skripten körda på testsidans innehåll med de, config-raderna inlagda;
kopia av innehållet före ändringen låg i scratchpad). **Vid bytet till skarpa, samma sak:** kör `php tools/ombyggnad-in.php` och `php tools/ombyggnad-sidor-in.php` på
testsidans innehåll (data/ + cms/storage/i18n/, **med de**), och lägg in `pa-plats`, `over-dagen`, `vanliga-fragor` i
`pages`/`page_content` och `'infor-ankomst' => 1` i undantagen för `block_lists` i testsidans `cms/site/config.php`.
Samma sak på skarpa vid bytet. Innehållet till de nya delarna står i `tools/ombyggnad-sidor.php` (sv/en/de).

## Fas 3 – Mallar och block (cms-core)

**Läge 2026-12-04 (avbrutet mitt i, fortsätt här):**
- Klart i cms-core (commit "PÅGÅR 1.27/1.28", inte versionsnumrerat, inte synkat färdigt):
  - `core/modules/block/module.php`: tio nya sorter (faktarad, snabbfakta, bockar, pris, galleri, fallbar, kort, fragor,
    formular, datum), `block_allowed_types()` (mallens `blocks`), session `blockTypes`/`templates`. `validate_change`
    skickar sökvägen till validatorn. Tester i `test/block/test.php` (gröna).
  - `core/editor.js`: sorterna under + Lägg till (filtreras efter mall), rader med `data-cms-rows`/`data-cms-row`
    (+ Rad, ↑, ×), kort väljer sida, galleri inuti avsnitt. **Inte provat i webbläsaren än.**
  - `core/modules/formular/module.php`: session `forms`.
  - `core/lib.php`: `config_with_data_pages()` läser `data/sidor.json` (sidor skapade i CMS:et).
  - `core/modules/sidor/module.php`: skapa/ta bort sida (api sidor, sidor_adress, sidor_skapa, sidor_ta_bort).
    **Saknas: `page.php`** (modulsidan: lista, formulär namn/adress/mall/grupp, ta bort), README, VERSION, hjälp.
- Klart i Dragsö (ej committat före detta): `includes/partials/block.php` ritar alla sorter; `textsida.php` använder
  den (text identisk före/efter på 5 sidor), CSS sist i site.css ("fas 3: avsnitten").
- Kvar: page.php för sidor; `config.php` i Dragsö: 'templates' (boende, upplevelse, information med blocks + start),
  'sidor_grupper' => 'footer.groups', modulerna 'sidor'; `includes/mall.php` (ritar data-sidor efter mall) +
  .htaccess/router.php (adress utan fil → mall.php, 404 om okänd); automatiska delar (lediga datum, fler stugor,
  innehållsförteckning, Frågor?-rutan); Vanliga frågor samlar `fragor`-block från alla sidor; prova i webbläsaren;
  synka cms-core (`php C:\Web\cms-core\sync.php "C:\Web\Dragsö"`), version 1.27.0/1.28.0, hjalp.html.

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
- Pris för orange zon och för ställplats (`[pris]`), pris för sportfiske. Ställplatskortet på startsidan visar inget pris.
- Minigolf: gamla dragso.se säger 70/50 kr på Aktiviteter men 80/60 kr på Äventyrsminigolf. Nya sajten använder 70/50 kr
  (start, Över dagen, Upplev); sidan /aventyrsminigolf säger fortfarande 80/60.
- Sen ankomst i högsäsong: Bokningsregler säger 20:00, gamla Info inför ankomst 22:00. Inför ankomst använder 22:00,
  Vanliga frågor tar inte upp det.
- Sommarprogrammet: hur det läggs in (för "Händer i dag").
- Om länken i bokningsbekräftelsen kan gå till På plats.
- Ok på förslaget (artifacten ovan).

## Öppna frågor (Mattias)

(inga just nu. 2026-12-04: segno ja; den stora kartrutan kommer inte tillbaka på startsidan, smala raden räcker.)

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
- 2026-12-04: Fas 2 klar (grenen `ombyggnad`) utom "Händer i dag": startsidan, Bo hos oss, Upplev, Över dagen, På plats,
  Inför ankomst, Vanliga frågor. Innehållet via `tools/ombyggnad-sidor-in.php` (lokalt sv/en). Provat lokalt med Edge:
  dator och mobil, ljust och mörkt, /en/, filtren och sökningen; inga fel i konsolen, inget som sticker ut i sidled.
  Nästa: ladda upp grenen till testsidan (se fas 2), sedan fas 3 (mallar och block i cms-core).
- 2026-12-04: Grenen uppladdad till testsidan (dragso.arcticweb.se): koden med deploy.ps1, innehållet efter
  `ombyggnad-in.php` + `ombyggnad-sidor-in.php` (bara nya sökvägar och menyn ändrades), config.php med de nya sidorna.
  Rättat efter kontroll på testsidan: sidhuvudet med tre språk vid 375 px, långa priser på tyska, datumfälten på Bo hos oss.
  QR-koden på Inför ankomst. Nästa: fas 3.
