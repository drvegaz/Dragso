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
- [x] "Händer i dag" (2026-12-04): sommarprogrammet i CMS:et (Mer → Sommarprogram, modulen program), överst på På plats
      och som schema på sidan Sommarprogram. Utanför säsongen visas rutan inte.

**Gjort på testsidan 2026-12-04** (grenen uppladdad, skripten körda på testsidans innehåll med de, config-raderna inlagda;
kopia av innehållet före ändringen låg i scratchpad). **Vid bytet till skarpa, samma sak:** kör `php tools/ombyggnad-in.php` och `php tools/ombyggnad-sidor-in.php` på
testsidans innehåll (data/ + cms/storage/i18n/, **med de**), och lägg in `pa-plats`, `over-dagen`, `vanliga-fragor` i
`pages`/`page_content` och `'infor-ankomst' => 1` i undantagen för `block_lists` i testsidans `cms/site/config.php`.
Samma sak på skarpa vid bytet. Innehållet till de nya delarna står i `tools/ombyggnad-sidor.php` (sv/en/de).

## Fas 3 – Mallar och block (cms-core)

- [x] Skapa sida i CMS:et (cms-core 1.27, modulen `sidor`, Mer → Sidor): mall, namn, adress, grupp i sidfoten. Sidan
      blir `pages.<adress>` + `site.json → sidor`; `data/sidor.json` (skrivs på servern, aldrig uppladdad/i git) gör att
      `config()` känner till den. Ritas av `includes/mall.php` (via `mall.php`, `.htaccess`, `router.php`; okänd adress →
      spårlänkarna/404). Mallarna i `config.php` → `templates` (blocks, start, fields).
- [x] Nya blocktyper: faktarad, snabbfakta, bockar, pris, galleri, fallbar, kort, fragor, formular, datum. Rader läggs
      till/flyttas/tas bort på sidan (`data-cms-rows`). Ritas av `includes/partials/block.php` (textsidorna och mallarna).
- [x] Varje mall bestämmer vilka block som får läggas till (servern och + Lägg till), och vilka den börjar med.
- [x] Automatiska delar i mallarna: lediga datum (Boende, om sidan har en kategori i `includes/lediga.php`), fler
      boenden, innehållsförteckning (Information, vid 3+ avsnitt med rubrik), Frågor?-rutan (alla mallar).
- [x] Vanliga frågor hämtar frågeblocken från alla sidor (ämne = `topic`, annars sista ämnet), med länk till sidan.
- [ ] **När Andreas svarat på fråga 12 på /flytt (id `fragelista`, svaren i `cms/storage/flytt/svar.json` på testsidan):**
      lägg in frågeavsnitt (sorten `fragor`) på de sidor frågorna hör till, med `topic` = ämnena på Vanliga frågor
      (`pages.vanliga-fragor.topics`), via `tools/handgenomgang.php` (`fore`/`ersatt`, sv/en/de) och kör det lokalt och på
      testsidan. Vanliga frågor samlar dem automatiskt; ta då bort exempelfrågor som blir dubbletter (pages.vanliga-fragor.items).
      Läget 2026-12-04: inte besvarad än.
- [ ] Välja ämne för en fråga i redigeringsläget (i dag ärver en ny fråga ämnet från raden ovanför; den första har inget).
- [x] Tester (`test/block/`, `test/sidor/`), README, version 1.27.0, hjalp.html/nytt.json på Dragsö. Redigeringsläget
      provat i Edge (+ Lägg till per mall, + Rad, ×). Synka till PIFAST/Trossö/På Hörnet när de behöver det.
- [ ] Pusha cms-core (commit 9e8a90d ligger lokalt).

## Fas 4 – Flytta sidorna till mallarna

Automatiskt där det går (avsnitt → textblock), för hand: faktarad, prisruta, snabbfakta, frågor.

| Mall | Sidor |
|---|---|
| Boende | 9 stugsidor (`includes/cabin.php`), ställplatser, obokningsbara platser |
| Upplevelse | minigolf, biljardgolf, bastuflotte, motorbåt, kanot, kajak, SUP, trampbåt, vattencykel, cykel, shuffleboard, gäddsafari, sportfiske, friskvård, skattjakt, Return of Grim, uthyrning, sommarprogram, midsommar, påsklov, jul och nyår, Halloweek, restaurang och butik, konferens, event, företagsboende, föreningar, seniorläger, paket och erbjudanden |
| Information | bokningsregler, avbokning, ordningsregler, städning, städlista, wifi, tillgänglighet, integritet, information, platsstorlekar, priser camping, för- och eftersäsong, ankomst på Dragsö, Skärgårdstrafiken, utflyktsmål, om Dragsö, hållbarhet, jobba hos oss, försäljare, fototävling, offert |
| Egna sidor (ingen mall) | start, Bo hos oss, Upplev, camping, Över dagen, På plats, Inför ankomst, Vanliga frågor, områdeskartan, lediga platser, boka, kontakt, felanmälan, hitta hit |

- [x] Skript som flyttar textsidorna till mallarna: `php tools/mallar-in.php <data> <i18n> [ut-data ut-i18n]` (2026-12-04,
      kört lokalt och på testsidan med en/de). 49 sidor fick `template` och fälten `lead` (+ `eyebrow` på Upplevelse).
      Avsnitten var redan textblock med id; tre gjordes om (bastuflotte Vad ingår? och städning → bockar, ankomst
      Utcheckning → pris) och översättningarna flyttades till de nya nycklarna. Kör det på skarpa vid bytet.
      Den gemensamma sidmallen är nu `includes/textsida.php` (mallarnas delar); `includes/mall.php` lämnar sidor skapade i
      CMS:et dit. Utan mall ser en sida ut som förut.
- [~] Stugsidorna: stannar på `includes/cabin.php`, som redan är Boende-mallen i praktiken (faktarad, utrustning,
      prisruta, galleri/360, lediga datum, fler stugor) med egna fält. Boende-mallen i textsida.php används av
      obokningsbara platser och nya sidor. Kvar om Andreas vill lägga till avsnitt på stugsidorna: en blocklista
      (`pages.<stuga>.sections` i block_lists) som cabin.php ritar sist.
- [x] Genomgången för hand (2026-12-04): `php tools/handgenomgang-in.php <data> <i18n> [ut-data ut-i18n]` med innehållet i
      `tools/handgenomgang.php` (sv/en/de, `ersatt` = byt avsnitt, `fore` = lägg in före). Kört lokalt och på testsidan.
      Pristabeller: bastuflotte (pris + mat), kajak, kanot, SUP, trampbåt, vattencykel, cykel, motorbåt (+ villkor som
      fällbar text), minigolf, biljardgolf, shuffleboard, påsklov (biljardgolf), konferens (paket + gruppstuga),
      företagsboende, föreningar, seniorläger, priser camping, för- och eftersäsong, obokningsbara platser (röd zon en
      gång i stället för två kopior, säsongsplatser 2026). "Det viktigaste" överst på bokningsregler. Snabbfakta på
      bastuflotte, minigolf, biljardgolf, motorbåt, kanot, kajak, SUP, trampbåt; faktarad + knappar på Om Dragsö.
      Står kvar som text: bokningsregler/avbokning (villkor), Skärgårdstrafiken (tidtabeller), skattjakt och påsklovets
      övriga aktiviteter (ett pris var). Frågeavsnitt väntar på Andreas lista. Kör skriptet på skarpa vid bytet.
- [x] Ställplatser: mallsida (Boende) med sex avsnitt och länkar (`php tools/stallplatser-in.php <data> <i18n> [ut…]`,
      lokalt och testsidan; `stallplatser` tillagd i block_lists i båda config och testsidans). Kör på skarpa vid bytet.

## Fas 5 – Översättning och kontroll

- [x] Engelska och tyska: `python tools/oversattning-kolla.py <data> [--lista]` på testsidans innehåll. Allt som är kvar på
      svenska är namn (stugteman, Havsviken, utflyktsmål) utom Andreas egna tillägg: kartpunkterna Lekplats, Fotbollsplan,
      Reception (översätts i CMS:et). Öppettidsgruppen Utcheckning på testsidan är Mattias test, inte innehåll. Mina texter är AI-utkast (godkända som "mattias (AI-utkast)") och bör läsas av någon som kan språken.
      Tyskan döljs vid bytet tills Andreas sagt ja.
- [x] Tillgänglighet: `python tools/tillganglighet.py` (egen kontroll i Playwright: lang, h1, rubrikordning, alt, namn,
      etiketter, tryckytor, kontrast; axe-core stoppades av behörigheten). Rättat: menyn 18,7 px fet, språkval och Meny
      med mörkare bakgrund, kartrutans Hitta och länk i `--data`, `--band-text` (#026fb8) där liten vit text ligger på
      blått (På plats, Kommer ni sent?, bannern), sidfotens länkar 24 px höga, fokus i datumfälten. Kvar i rapporten är
      text på bilder och skärmläsartext (falsklarm) och en telefonlänk i löptext (undantagen i WCAG).
- [x] Mobil 375/430 och dator 1440 på 21 sidtyper: inget sticker ut efter rättelser (På plats platssök, pristabellen
      bryter långa värden i mobilen), inga konsolfel.
- [x] `python tools/omdirigeringar.py --bas https://dragso.arcticweb.se`: 202 adresser, 0 fel (2026-12-04).
      `flyttlista.py` inte omkörd (hämtar hela gamla sajten igen); kör den före bytet.
- [x] Integritetssidan stämmer: inget nytt laddas från andra webbplatser (bara bokningens iframe på /boka, som redan
      står där; Google Maps är en länk).

## Fas 6 – Lansering

Som i `CLAUDE.md` under "Kvar innan publicering". Dessutom: QR-koderna på området pekar på På plats, och länken i
bokningsbekräftelsen (fråga paxess/Andreas om den kan ändras).

## Väntar på Andreas

Frågorna står på /flytt (2026-12-04, fråga 12–23, `includes/flytt-plan.php`), där Andreas svarar direkt; svaren i
`cms/storage/flytt/svar.json` på testsidan. Där finns också gruppen "Ombyggnaden efter besökarnas resor" med det nya.


- Listan med vanliga frågor (Mattias frågar 2026-12-04). Kända: var är min plats, när går skärgårdsbåten.
- Öppettider för restaurangen och kiosken/butiken (`[tid]` i förslaget), högsäsongens tider.
- Pris för orange zon och för ställplats (`[pris]`), pris för sportfiske. Ställplatskortet på startsidan visar inget pris.
- Minigolf: gamla dragso.se säger 70/50 kr på Aktiviteter men 80/60 kr på Äventyrsminigolf. Nya sajten använder 70/50 kr
  (start, Över dagen, Upplev); sidan /aventyrsminigolf säger fortfarande 80/60.
- Cykel: sidan säger cyklar av märket Crescent, sammanfattningen (och Upplev) säger Monark. Vilket stämmer?
- Påsklov: sidan gäller 2026 (2–6 april). Datum och program för 2027?
- Föreningar: en mening om konferenspaket (12 personer, konferenslokal, middag) stod bland boendepriserna; den togs
  bort i genomgången. Ska den stå någonstans?
- Obokningsbara platser visar säsongsplatser 2026 (7 500/5 500 kr), För- och eftersäsong 2027 (8 000/6 000 kr).
  Ta bort 2026 eller byta till 2027?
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
- 2026-12-04: Fas 3 klar (utom ämnesval för frågor): cms-core 1.27.0 med tio nya avsnittssorter, rader, mallar och
  modulen sidor; Dragsö ritar alla sorter (`partials/block.php`) och sidor skapade i CMS:et (`includes/mall.php`).
  Provat lokalt med tre provsidor (borttagna efteråt) och redigeringsläget i Edge. Uppladdat till testsidan
  (kod + config.php med mallarna och modulen sidor). Nästa: fas 4 (flytta sidorna till mallarna).
- 2026-12-04: cms-core 1.27.0 pushad. Fas 4 påbörjad: 49 textsidor har mall (tools/mallar-in.php, lokalt och testsidan,
  översättningarna flyttade för de tre omgjorda avsnitten), textsida.php är den gemensamma sidmallen. Alla 51 sidor
  svarar på sv/en/de på testsidan. Kvar: handgenomgången (priser, snabbfakta, frågor) och ev. block på stugsidorna.
- 2026-12-04: Fas 4 klar utom ställplatser: genomgången för hand i tre omgångar (35 avsnitt på 21 sidor, sv/en/de),
  lokalt och på testsidan; alla 51 sidor svarar på sv/en/de. Nya frågor till Andreas (cykelmärke, påsk 2027,
  föreningar, säsongspriser 2026/2027). Nästa: fas 5 (översättning och kontroll).
- 2026-12-04: Ställplatser fick mall. Fas 5 klar: översättningen kontrollerad (bara Andreas egna nya texter kvar),
  tillgänglighet och bredder kontrollerade och rättade, 202 gamla adresser går rätt, integritetssidan stämmer.
  Uppladdat till testsidan. Nästa: fas 6 (lansering) när Andreas har svarat på frågorna och godkänt.
- 2026-12-04: Frågorna till Andreas och det nya inlagt på /flytt (testsidan).
- 2026-12-04: Nästa båt överst på På plats (`includes/batar.php`, `assets/js/batar.js`, data via `tools/batar-in.php`, kört
  lokalt och på testsidan): båtfältets rader är nu "Från Dragsö till stan" / "Från stan till Dragsö" (alla korta turer KTK/KTD
  ur Skärgårdstrafikens tre tabeller 2026, * = bara mån–fre) och `extra` för Skärgårdsfesten. Förhandsvisa med
  `?nu=2027-07-05T14:17` (inte skarpt). Andreas ombedd bekräfta tiderna och skicka 2027 (/flytt). Kör batar-in.php på skarpa
  vid bytet om testsidans innehåll inte flyttas över.
- 2026-12-04: FÖRSLAG "Händer i dag" på På plats (testsidan, `?nu=2026-07-17T15:40`): dagens händelser, Pågår nu, nästa med
  "om 20 min", det som varit hopfällt, filtret Alla / Barn och unga / Vuxna, i morgon när dagen är slut. Exempeldata i
  `includes/handelser.php` (veckohändelser + datumhändelser). Väntar på Mattias: utseendet och hur programmet ska in i CMS:et.
- 2026-12-04: Händer i dag klar (Mattias: överst, i CMS:et, behåll filtren, fråga inte Andreas om 2027). Modulen program
  (`cms/site/modules/program/`, site.json → program, typ vecka/datum), `includes/handelser.php`, schemat på Sommarprogram
  (`includes/partials/program.php`), hjälptexten. 2026 års exempel (38 händelser, en/de) med `tools/program-in.php`, kört lokalt
  och på testsidan; modulen påslagen i testsidans config.php. Vid bytet: kör program-in.php (eller flytta testsidans innehåll)
  och lägg 'program' i den skarpa config.php.
- 2026-12-04: Sparat platsnummer på På plats (`assets/js/min-plats.js`, localStorage dr-plats, skickas aldrig till servern):
  efter första sökningen visas "Din plats 612 · Visa på kartan · Byt plats" i stället för den stora sökrutan, och toppen blir
  lägre. Okänt nummer glöms (hitta-plats.js). Integritetssidan ändrad (Mattias 2026-12-04): "Statistiken sparar inget i din webbläsare" och ett stycke om
  platsnumret, sv/en/de (`tools/integritet-plats-in.php`, lokalt och testsidan). Ingår i Andreas OK på integritetssidan.
- 2026-12-04: Skärgårdstrafiken: tiderna från Dragsö i fetstil (Andreas), automatiskt i `dr_body_html()` för tabellrader som
  börjar med "Dragsö" och har klockslag. Uppladdat till testsidan.
- 2026-12-04: På plats: genvägen Upplev (/aktiviteter) sist bland genvägarna, sv/en/de (`tools/paplats-upplev-in.php`, lokalt och
  testsidan; kör på skarpa vid bytet om testsidans innehåll inte flyttas över). Mobil: den sjunde rutan tar hela bredden.
- 2026-12-04: Vanliga frågor: rutorna "Var är min plats?" och båttiderna borta mellan sökningen och frågorna; platssökningen och
  tiderna ligger i stället i svaren på de två frågorna (nya svarstexter sv/en/de, `tools/fragor-svar-in.php`, lokalt och testsidan).
- 2026-12-04: Upplev först bland genvägarna på På plats (Mattias), `tools/paplats-upplev-forst.php` efter paplats-upplev-in.php
  (flyttar översättningsnycklarna med; lokalt och testsidan). Mobil: Upplev över hela bredden.
- 2026-12-04: Påsklov räknar fram datumen (Mattias, fråga 17): platshållarna {pask}, {pask±N}, {paskar} (`dr_pask_text()`), inlagda på
  sidan med `tools/pasklov-datum-in.php` (sv/en/de på testsidan). Fråga 17 omskriven (bara programmet och tiderna kvar);
  frågorna Sommarprogrammet och Nästa båt borttagna från /flytt (Mattias). Övriga frågor fick nya nummer (22 → 21 osv.).
- 2026-12-04: Tidtabellerna i CMS:et (Mattias): modulen `tidtabeller` (Mer → Tidtabeller, `cms/site/modules/tidtabeller/`, site.json →
  tidtabeller: perioden, turer med dagar alla/mf/helg, hållplatser med tider, priser, text). Redigeras som ett kalkylblad (klistra in
  från Excel); (KTK)/(KTD) i rutorna styr Nästa båt (`includes/tidtabeller.php`, `includes/batar.php`), som nu räknas fram ur tabellerna
  för dagen. Skärgårdstrafiken visar dem (`includes/partials/tidtabeller.php`) i stället för de fyra textavsnitten. Flyttat med
  `tools/tidtabeller-in.php` (sv/en/de, lokalt och testsidan; ersätter batar-in.php). Vid bytet: lägg 'tidtabeller' i den skarpa
  config.php och kör tidtabeller-in.php (om testsidans innehåll inte flyttas över).
- 2026-12-04: Lediga platser (Mattias): "i kväll"-länkarna (dörren på start, Boende, Över dagen) går till `/lediga-platser?ikvall`
  och söker i natt direkt. Knapparna Dagen före / Nästa dag, tydlig ruta när inget är ledigt och lapp på kartan,
  flera typer och kategorier kan väljas samtidigt (valen ligger kvar vid ny sökning). `boka-karta.js`, texter sv/en/de i
  `includes/karta-sprak.php`. Uppladdat till testsidan.
- 2026-12-04: I kväll (Andreas: minst två nätter, men under högsäsong öppnas en natt): söker en natt; är inget ledigt och
  bokningen kräver minst N nätter söks N nätter direkt med raden "En natt går inte att boka de här datumen, så här visas N nätter."
  Pilen Sök nästa dag i den röda rutan borttagen (Mattias). Uppladdat till testsidan.
- 2026-12-04: Upplev (Andreas): Gäddsafari borta helt (kortet, sidan, sidfoten, Över dagens lista, Bastuflottens text; gamla adresser →
  Sportfiske), "Ubbes och Smillas skattmysterium" som eget kort till Skattjakt, Skattjaktens kort bara om Kapten Grim. Andreas kunde
  inte lägga till/ta bort kort: modulen `aktiviteter` (Mer → Aktiviteter) med knapp på sidan i redigeringsläget; korten har id så att
  översättningarna följer med. `tools/aktiviteter-in.php` (sv/en/de, lokalt och testsidan), modulen påslagen i testsidans config.php.
  Vid bytet: 'aktiviteter' i den skarpa config.php, gaddsafari-raderna bort där, kör aktiviteter-in.php.
- 2026-12-04: Gäddsafarin bort också från Konferens (texten, sammanfattningen och prisraden "Med övernattning och gäddsafari"),
  Event, För förening och Friskvård (Mattias), sv/en/de med `tools/gaddsafari-bort.php` (lokalt och testsidan; kör på skarpa vid bytet).
  Gäddfisket med egen båt (Sportfiske, fiskepaketen, Friskvårds fisketext) är kvar.
- 2026-12-04: Bild på nya aktivitetskort (Andreas kunde inte): korten får tomma image/imageAlt (`tools/aktiviteter-bildfalt.php`, lokalt och
  testsidan; modulen för nya kort), och ett kort utan bild visar i redigeringsläget "+ Klicka för att lägga till bild". Kör skriptet på skarpa vid bytet.
- 2026-12-04: Bokningen förväljs (Mattias hittade adressformatet): boka.dragso.se läser ?arrival, departure, adults, children, poolid,
  poolType och söker direkt (provat). Boka på Lediga platser skickar datum, gäster och kategori via /boka (`dr_boka_url()`, iframe-adressen
  `dr_booking_src()`), stugsidornas Boka skickar stugan. Gästen behöver inte fylla i allt igen. Uppladdat till testsidan.
