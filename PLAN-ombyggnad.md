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
- [x] Ny `nav` (sv/en/de) via `tools/arkiv/ombyggnad-in.php`: Bo hos oss, Upplev, På plats, Hitta hit, Kontakt. Områdeskartan
      flyttar från menyn till På plats, startsidan och sidfoten. En sida som inte finns visas inte i menyn.
- [x] Sidfotens grupper som data: `footer.groups` [{title, items: [{page, label?}]}] via `tools/arkiv/ombyggnad-in.php`.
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
kopia av innehållet före ändringen låg i scratchpad). **Vid bytet till skarpa, samma sak:** kör `php tools/arkiv/ombyggnad-in.php` och `php tools/arkiv/ombyggnad-sidor-in.php` på
testsidans innehåll (data/ + cms/storage/i18n/, **med de**), och lägg in `pa-plats`, `over-dagen`, `vanliga-fragor` i
`pages`/`page_content` och `'infor-ankomst' => 1` i undantagen för `block_lists` i testsidans `cms/site/config.php`.
Samma sak på skarpa vid bytet. Innehållet till de nya delarna står i `tools/arkiv/ombyggnad-sidor.php` (sv/en/de).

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
      (`pages.vanliga-fragor.topics`), via `tools/arkiv/handgenomgang.php` (`fore`/`ersatt`, sv/en/de) och kör det lokalt och på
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

- [x] Skript som flyttar textsidorna till mallarna: `php tools/arkiv/mallar-in.php <data> <i18n> [ut-data ut-i18n]` (2026-12-04,
      kört lokalt och på testsidan med en/de). 49 sidor fick `template` och fälten `lead` (+ `eyebrow` på Upplevelse).
      Avsnitten var redan textblock med id; tre gjordes om (bastuflotte Vad ingår? och städning → bockar, ankomst
      Utcheckning → pris) och översättningarna flyttades till de nya nycklarna. Kör det på skarpa vid bytet.
      Den gemensamma sidmallen är nu `includes/textsida.php` (mallarnas delar); `includes/mall.php` lämnar sidor skapade i
      CMS:et dit. Utan mall ser en sida ut som förut.
- [~] Stugsidorna: stannar på `includes/cabin.php`, som redan är Boende-mallen i praktiken (faktarad, utrustning,
      prisruta, galleri/360, lediga datum, fler stugor) med egna fält. Boende-mallen i textsida.php används av
      obokningsbara platser och nya sidor. Kvar om Andreas vill lägga till avsnitt på stugsidorna: en blocklista
      (`pages.<stuga>.sections` i block_lists) som cabin.php ritar sist.
- [x] Genomgången för hand (2026-12-04): `php tools/arkiv/handgenomgang-in.php <data> <i18n> [ut-data ut-i18n]` med innehållet i
      `tools/arkiv/handgenomgang.php` (sv/en/de, `ersatt` = byt avsnitt, `fore` = lägg in före). Kört lokalt och på testsidan.
      Pristabeller: bastuflotte (pris + mat), kajak, kanot, SUP, trampbåt, vattencykel, cykel, motorbåt (+ villkor som
      fällbar text), minigolf, biljardgolf, shuffleboard, påsklov (biljardgolf), konferens (paket + gruppstuga),
      företagsboende, föreningar, seniorläger, priser camping, för- och eftersäsong, obokningsbara platser (röd zon en
      gång i stället för två kopior, säsongsplatser 2026). "Det viktigaste" överst på bokningsregler. Snabbfakta på
      bastuflotte, minigolf, biljardgolf, motorbåt, kanot, kajak, SUP, trampbåt; faktarad + knappar på Om Dragsö.
      Står kvar som text: bokningsregler/avbokning (villkor), Skärgårdstrafiken (tidtabeller), skattjakt och påsklovets
      övriga aktiviteter (ett pris var). Frågeavsnitt väntar på Andreas lista. Kör skriptet på skarpa vid bytet.
- [x] Ställplatser: mallsida (Boende) med sex avsnitt och länkar (`php tools/arkiv/stallplatser-in.php <data> <i18n> [ut…]`,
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

### Bytet: testsidans innehåll flyttas, skripten körs inte (beslut Mattias 2026-12-05)

Testsidan har redan allt innehåll med översättningar (sv/en/de) och Andreas egna ändringar. Därför **flyttas testsidans innehåll**
till one.com i stället för att skripten körs om på gamla innehållet. Alla rader i den här planen och i CLAUDE.md som säger
"kör … på skarpa vid bytet" gäller inte längre; skripten finns kvar som historik och om något behöver göras om.

1. **Före:** be Andreas att inte ändra på testsidan under bytet. Kör `python tools/flyttlista.py` en sista gång mot gamla sajten.
2. **Hämta från testsidan** (WinSCP, sessionen Strato, `/kunder/dragso`) till en mapp utanför git:
   - `data/` (site*.json, site*.js, languages.*, sidor.json)
   - `cms/storage/`: `i18n/`, `bilder.json`, `nytt.json`, `history/` (CMS:ets versioner) och `users.json` (följer med som den är:
     kontona mattias och andreas, samma lösenord som på testsidan)
     och `karta3d.json` + `karta3d-historik.json` (3D-kartan följer med, inte längre ett test, Mattias 2026-12-08)
   - `uploads/` (bilder Andreas laddat upp i CMS:et)
   - **Inte:** `cms/storage/flytt/`, `sok/`, `lediga/` (cache), `statistik/` (testsidans besök), `formular/` (testinskick),
     `thumbs/`, `login-attempts.json`, `formular-nyckel.txt`, låsfiler.
3. **Ändra i kopian:** tyskan dold (`published: false` för de i `cms/storage/i18n/languages.json` och `data/languages.*`).
4. **config.php för skarpa** (`cms/site/config.server.php`, utanför git): samma inställningar som testsidans config.php (sidorna,
   modulerna program, tidtabeller, aktiviteter, platsstorlekar, grupper.php, block_lists, image_lists), men `site_url`
   `https://www.dragso.se` (då försvinner noindex och testsidans funktioner av sig själva, `dr_is_live()`), riktig SMTP och
   **utan `mail_redirect`**.
5. **Kod och innehåll till one.com:** `powershell -File tools\deploy.ps1 -Mal onecom -Bytet` (förhandsvisning), sedan med
   `-Skarpt` efter Mattias ja. Klart 2026-12-08: skriptet gör punkt 2–4 själv (hämtar testsidan till `C:\Web\Dragsö-bytet\<tid>\`,
   döljer tyskan i kopian) och laddar upp koden, kopian och `config.server.php` som `cms/site/config.php`. Vägrar om
   `data/site.json` redan finns på one.com (utom `-SkrivOver`). Provkört 2026-12-08 fram till inloggningen på one.com:
   sessionen `dragso.se@ssh.dragso.se` nekades först; Mattias rättade lösenordet samma kväll. Hela förhandsvisningen kördes
   då utan fel: kod och innehåll är nya filer på one.com, bara `.htaccess`, `index.php` och `robots.txt` skrivs över (WordPress).
   Testsidans filer kom inte med.
   config.server.php gjord om från testsidans config 2026-12-08 (site_url www.dragso.se, SMTP send.one.com:587 med
   noreply@dragso.se; **lösenordet fylls i av Mattias**, i filen före uppladdningen eller på servern efteråt).
   Kolla PHP-versionen hos one.com (8.1+ krävs; Mattias väljer senaste).
6. **Inte med till skarpa:** `karta-labb.php`, `flytt.php`, `api/flytt.php`, `includes/flytt-*`, `offert.php`, `flyttlista.html`:
   undantagna i deploy.ps1 för onecom (2026-12-08), och svarar 404 när site_url är www.dragso.se. (teman.css/teman.js redan borta.)
   **Search Console (2026-12-09):** Mattias har bara behörighet från en annan ägare, och den ägarens verifiering kan sitta i
   WordPress. Därför ligger `googleed06f624d30181b0.html` (Mattias egen HTML-fil) i rotmappen och följer med i steg 5. Direkt
   efter uppladdningen, **före steg 7**: Mattias trycker Verifiera i Search Console (Inställningar → Verifiering av äganderätt).
   Filen får aldrig tas bort. Andra `google*.html` i one.coms webrot sparas också vid rensningen.
7. **Gamla WordPress:** Mattias har egen backup (2026-12-09), så allt WordPress på one.com rensas (`wp-admin/`, `wp-includes/`,
   `wp-content/` med uppladdningarna, ca 4 GB, `wp-*.php`, `xmlrpc.php`, `readme.html`, `license.txt`), efter steg 5 så att sajten
   aldrig står tom. Spara `.well-known/` och `google*.html`. Nya sajten länkar inte till `/wp-content/`; PDF-reglerna i .htaccess
   fungerar utan filerna. Lista webroten först (bara mappnamn). Backup finns också i `C:\Web\Dragsö-backup\2026-12-04\`.
   `tools/flyttlista.py` behöver inte köras före: den läser sparade sidor i `tools/.flytt-cache/` (2026-12-02) utan `--fresh`.
8. **Efter:** `python tools/omdirigeringar.py --bas https://www.dragso.se` (202 gamla adresser), `python tools/dragsocamping.py
   --bas https://www.dragsocamping.com` när domänen pekar om, logga in i CMS:et och publicera en gång, prova formulären (mejl
   till info@ och andreas@), skicka in sitemap.xml i Search Console och adressbyte för dragsocamping.com.
   **Löst 2026-12-09:** one.coms Backup & Restore ingår i Andreas paket (kontrollpanelen, Filer & säkerhet): automatiska kopior
   av webbutrymmet och databaserna, upp till två veckor, återställs per datum. Egen kopia bara om det behövs senare (förslaget:
   databasexport i cms-core + `tools/backup.ps1` med schemalagd körning).
9. **Säkerhetskopia** av `data/`, `cms/storage/` och `uploads/` på one.com regelbundet (där finns Andreas ändringar efter bytet).
   När serviceappen ligger i databasen ska också databasen `dragso_seservice` säkerhetskopieras (export i one.coms kontrollpanel).
10. **Serviceappens databas** (när nästa version är byggd, se avsnittet Serviceappen):
    - Ärendena, personalen och inloggningarna ligger i en databas och inte längre i `cms/storage/service/`. De följer alltså
      inte med när filerna flyttas.
    - **Beslut Mattias 2026-12-09:** one.com börjar tomt; testsidans ärenden, personal och exempelrutin flyttas inte.
      Testsidans databas får ligga kvar tills bytet och töms då. Andreas lägger in personalen och rutinerna i CMS:et.
    - Fotona i `cms/storage/service/foton/` flyttas som filer.
    - one.coms databasuppgifter finns redan i `config.server.php` (2026-12-09). Nyckeln döps om till `service_db` när modulen
      byggs.
    - Anslutningen från one.com provad 2026-12-09: MariaDB 10.11.20, och one.com kör PHP 8.2.36.

## Kvar före bytet (läget 2026-12-05)

Andreas svar: `cms/storage/flytt/svar.json` på testsidan. Mattias svar tillbaka: fältet `mattias` i `includes/flytt-plan.php`.
Läs båda innan listan ändras. /flytt visar samma läge (2026-12-05 kväll: 34 av 38 frågor besvarade).

**Väntar på Andreas (läget 2026-12-05 kväll; alla 14 frågor från i dag besvarade, Mattias svar inlagda):**
- `ok-forslaget`: vilka fler undersidor han vill ha fixade (han nämnde Restaurang och butik, nu gjord med Beach Loungen).
  Bild på Beach Loungen saknas (terrassens bild tills vidare).
- `zonpriser`: han fyller i från–till per zon själv. Utcheckningens "från 13:00" i Öppettider ändrar han själv.
- `uthyrning-tillbaka`: ska motorbåten (före 18:00) också följa receptionen? Frågan står i Mattias svar.
- Öppettider för restaurangen och kiosken saknas i modulen (bara receptionen och in-/utcheckning).
- Tyskan: ja till att granska och visa den (offerten). Dold vid bytet tills dess.
- Utan fråga på /flytt: påskprogrammet 2027 ("förmodligen samma") och årets Facebook-evenemang, julerbjudandet.

**Mattias:**
- (`qr-langa` klar 2026-12-05: Andreas lista var de 23 korta adresserna. Alla provade, ett steg; HG och sb pekar direkt på
  Skattjakt#Grim och Äventyrsminigolf#shuffleboard i .htaccess.)
- SMTP för one.com: `send.one.com`, port 587 med STARTTLS (465 med SSL/TLS går också), inlagt i config.exempel.php
  2026-12-06. Kvar: vilken brevlåda som skickar (user och mail_from, samma adress) och dess lösenord, som Mattias själv lägger
  in i config.php på servern. Andreas konto (andreas) följer med i users.json från testsidan.
- dragsocamping.com: Andreas pekar om domänen i one.com:s kontrollpanel när bytet är gjort (Mattias 2026-12-05).

**Förberedelser (Claude, när Mattias säger till):**
- (Klart 2026-12-08: Fas 6 steg 4–6, config.server.php och deploy.ps1 -Bytet; färgen; Dragsöstugans Google-titel.)
- **Bytesdagen 2026-12-09:** kör `tools/flyttlista.py` först (Mattias: i morgon; siffrorna på /flytt är från 2026-12-02).
- (Klart 2026-12-09: Felanmälans beskrivning kortad till 107 tecken, introt på sidan oförändrat.)

**Vid och efter bytet:** Fas 6 steg 7–9 (WordPress utom räckhåll, omdirigeringar, dragsocamping.com, formulären, Search Console,
säkerhetskopia).

**Kan vänta till efter bytet:** 106 platsnummer utan läge på kartan (placeras i CMS:et), egna "Läs också"
i CMS:et, Andreas lista med vanliga frågor (fråga 12 är avbockad men listan kan komma).

## Öppna frågor (Mattias)

Läget 2026-12-05 kväll (sparat på Mattias begäran):
- Allt är committat och pushat (grenen ombyggnad, senast 8e0ef15; cms-core 1.28.0, 5731d40). `tools/omdirigeringar.json`
  lämnas alltid utanför (havskajak-raden ändrad för hand 2026-12-05).
- Testsidan är uppdaterad med allt (kod och innehåll).
- Gjort 2026-12-05 kväll: Kom ihåg mig och Dragsös utseende på CMS-inloggningen (cms-core 1.28), startsidans överrad i tre
  rader, Hitta hit (in-/utcheckning från Öppettider, mindre luft), stugkorten i sidled i mobilen, fasta Boka-raden dold med vald
  plats, Andreas svar på /flytt inlagda, Restaurang och butik med Beach Loungen, QR-koden /hyr (`design/qr/`, skicka till
  Andreas; skanna innan tryck), 3D-kartan version 4 med fliken på Upplev.
- 3D-kartan: version 5 provad lokalt (besökare, utkast, publicera, historik). Prototypens fem lägen ligger på testsidan.
- Modulen för uthyrningen är byggd (2026-12-07). QR-koderna efter sammanslagningarna.
- Obesvarat från tidigare: ändringar på stugkortens bilder. ("Utcheckning från": Andreas ändrar själv i Öppettider.)
- 106 platser saknar läge på kartan (aldrig bokningsbara på nätet, inte heller vid midsommar 2027). Placeras för hand i CMS:et
  (Mer → Områdeskartan → Platsnummer → Saknas på kartan). Fråga Andreas när/om de går att boka.
- (Ersatt 2026-12-05: testsidans innehåll flyttas, se Fas 6.) Vid bytet till skarpt (utöver tidigare listor): config 'platsstorlekar' och 'grupper.php'; skripten zoner-in, platsstorlekar-in,
  grupper-in → grupper-texter-in, platser-in, andreas-svar-in, uthyrning-in, uthyrning-lankar-in, farre-sidor-1, farre-sidor-2,
  camping-in, fragor-block-in, sista-sidorna-in (i den ordningen).

(2026-12-04: segno ja; den stora kartrutan kommer inte tillbaka på startsidan, smala raden räcker.)

## Färre sidor (förslag 2026-12-04, Andreas ja 2026-12-05, gjort utom QR-koderna)

Från 72 sidor till cirka 46, så att gästen hittar lättare och Andreas har färre sidor att hålla aktuella (×3 språk, egna
Google-titlar). Frågorna till Andreas ligger på /flytt: farre-sidor (OK på förslaget) och qr-langa (skyltar/papper med långa
adresser) är obesvarade (QR-koderna fixas efteråt, Mattias 2026-12-05). Andreas sa ja 2026-12-05, med kravet att de gamla
sidorna sparas så att det går att ångra: innehållet ligger kvar i pages.<sida>, kopia i `tools/sparade-sidor/<sida>.json`, sidfilen blir
`includes/samlad.php` via DR_SAMLAD. Gjort: Grupper och företag (2026-12-04), Inför ankomst samlad på På plats (2026-12-05), Uthyrning
(2026-12-05), steg 1 = A (2026-12-05, `tools/arkiv/farre-sidor-1.php`), steg 2 = B och wifi (`tools/arkiv/farre-sidor-2.php`), steg 3 = Camping efter
Claude Design (`tools/arkiv/camping-in.php`). C (frågeblock) gjort 2026-12-05 (`tools/arkiv/fragor-block-in.php`). Kvar: QR-koderna (qr-langa).
Andreas 2026-12-04: Priser camping står kvar som egen sida (många klick, han har sökmotoroptimerat den), utan länk från huvudsidan.
Uthyrningen (2026-12-05): en sida enligt Claude Design-förslaget (kajak, kanot, SUP, trampbåt, vattencykel, cykel; motorbåt och
bastuflotte med i listan men kvar som egna sidor). Väntar på Andreas svar på /flytt (uthyrning-*, havskajak, fiskepaket-extra).

Underlag: `tools/flyttlista.json` (klick från Search Console på gamla sajten): startsidan ~58 800; Boka, Områdeskartan, Stugor och
rum, Priser camping, Äventyrsminigolf, Aktiviteter och Bastuflotte > 1 300; ~35 sidor < 100.

**A. Dubbletter (först, ingen text skrivs om)**
- information → pa-plats (bara kopior av karta, kösystem, obokningsbara, wifi)
- kosystem-hogsasong + obokningsbara-platser → obokningsbara-platser ("Röda platser och kö"; samma tre avsnitt på båda)
- stadlista → stadning ("Utcheckning och städning")
- avbokning → bokningsregler#avbokning
- ankomst-pa-dragso → pa-plats (QR `ankomst` pekas om)
- internet-access-wifi → pa-plats + en fråga

**B. Samlingssidor med ankare**
- camping ← platsstorlekar, for-eftersasong (priser-camping står kvar, Andreas 2026-12-04) (2 800 klick på priser-camping: rubriken Priser högt upp och egen
  beskrivning; eller låt den stå kvar, fråga priser-camping)
- uthyrning ("Hyr båt och cykel") ← kajak, kanot, sup, trampbat, vattencykel, cykel (motorbat kvar: 844 klick, egna regler)
- aventyrsminigolf ("Äventyrsminigolf och spel") ← biljardgolf, shuffleboard (QR `sb` → #shuffleboard)
- skattjakt ← returnofgrim (QR `HG` → #grim)
- konferens ("Grupper och företag") ← event, friskvard, for-forening, seniorlager, paket-erbjudanden (en eller två sidor: fråga grupper)
- om-dragso ← hallbarhet, fototavling; kontakt ← forsaljare

**C. Korta svar blir frågeblock** (type fragor) på sidan där de hör hemma; vanliga-fragor.php samlar dem: wifi, avbokning i korthet,
röda platser, platsstorlek, utcheckning/städning.

**D. Kvar:** stugsidorna (kalender/kategori), camping, stallplatser, pa-plats, omradeskarta, lediga-platser, vanliga-fragor,
restaurang-butik, skargardstrafiken, ordningsregler, hitta-hit, infor-ankomst, bokningsregler, tillganlighet, aktiviteter, over-dagen,
bastuflotte, motorbat, sportfiske, utflyktsmal-i-narheten, högtiderna, sommarprogram, foretagsboende, jobba-hos-oss, integritet.
Bara QR, inte i sidfoten: felanmalan, baddsoffa (`icj1`).

**Gör så här (per flytt):** ett skript som flyttar avsnitten med id och flyttar översättningsnycklarna för en/de
(pages.<gammal>.sections.@id… → pages.<ny>.sections.@id…, som paplats-upplev-forst.php), tar bort sidan ur config (båda
filerna), sidfoten och `includes/sidor.php`, och lägger 301 med ankare i .htaccess (+ router.php om det behövs). QR-koderna är 302 och
pekas om. Efteråt: `tools/flyttlista.py --fran-json` (KEEP/QR/ERSATT), `tools/omdirigeringar.py`, sitemap. Sidfoten städas
(~80 → ~45 länkar; `gaddsafari` ligger fortfarande kvar i footer.groups, syns inte men ska bort).

## Serviceappen för felanmälan (beslut Mattias 2026-12-08)

En webbapp för servicepersonalen ovanpå felanmälan (`/felanmalan`, QR-koderna). Skiss som Mattias godkände:
https://claude.ai/artifact/7uL1NGRrMXMotFS6LErVbJ. Byggd 2026-12-08 som modulen **service** i cms-core 1.35 (Mattias: en
modul som kan slås på och av, eftersom konceptet ska säljas till andra campingar). På testsidan; följer med vid bytet.
Städningen ingår inte (vi får inte veta utcheckningar från paxess; fråga leverantören först om det blir aktuellt).

Karta (cms-core 1.36): en liten karta på varje fel och fliken Karta med alla öppna fel. Lägen: servicehusets läge, annars
stugans/platsens nummer (områdeskartans platser). Servicehusen har ungefärliga lägen i `cms/site/service.json` tills Andreas
placerat dem i CMS:et (Mer → Serviceappen, sparas i `cms/storage/service/karta.json`).

**Nästa version (beslut Mattias 2026-12-09):** överlämningen `HANDOVER-serviceappen.md`, spec och design i
`design/serviceappen/`, och databasförslaget `FORSLAG-service-databas.md`.
- Byggs utifrån Dragsö men som modulen `service` i cms-core, så att fler campingar kan använda den.
- Modulen utgår från en databas (MySQL/MariaDB; de flesta webbhotell har en) och har ingen reserv med JSON-filer.
  Databaserna: one.com `dragso_seservice` (skarpt) och Strato (testsidan). SQLite används bara lokalt och i testerna.
- Personalen och inloggningarna flyttar också till databasen.
- Statusarna följer den nya designen (Ny, Tilldelad, Pågår, Väntar på inköp, Klar, Verifierad). "Till ledningen" som
  status försvinner.
- Ordningen:
  1. Förslaget (klart 2026-12-09).
  2. Databaslagret, migreringen från JSON och testerna.
  3. Skärmarna, en i taget: först Mina uppgifter och Ärende med chatt (byggda i cms-core 2.0, 2026-12-09, på testsidan),
     sedan Rutiner med checklista (cms-core 2.1, 2026-12-09, på testsidan).
  4. Kvar till senare versioner: Karta, Chatt-listan, Tillbud, sök bland klara, att lägga upp återkommande
     uppdrag i appen (de körs ändå), och att meddelanden Till gästen faktiskt skickas.

**Kvar:** Andreas placerar de tio servicehusen, "Du är här" med GPS (kartbilden måste kalibreras mot tre punkter; Mattias:
senare), notiser i mobilen när appen är stängd (Web Push, nu bara när appen är öppen: ruta, vibration, siffra på ikonen),
besked till gästen när felet är åtgärdat, engelska för säsongspersonal (om Andreas vill), att Andreas lägger till personalen.

**Arbetsgång som i Trello (Andreas 2026-12-08, tavlan "Dragsö VaktM").** Andreas är nog nöjd med Trello och vill kanske inte
byta; Mattias bygger det ändå för andra campingar (konceptet säljs vidare), så valen nedan blir inställningar i modulen, inte
frågor till Andreas. Dragsö: I dag: Att göra (27), Ledning/reception/avdömning (20),
Inköp (1), Arkiv (816). Ledningen skriver uppdrag, vaktmästarna signerar (/VN) när de är klara, ärenden som kräver beslut
skickas tillbaka till ledningen, inköp samlas i en lista. Korten har kommentarer, foton och röd etikett för brådskande.
Det som saknas i serviceappen: uppdrag med fri text och fri plats (stuga 27, Stugsviterna, lastaren) utöver
servicehus/sak/problem; lägena Till ledningen (med fråga, ledningen beslutar: tillbaka till Att göra eller stäng) och
Inköp; kommentarer och foton i en tråd per ärende; brådskande; roller (ledning skapar uppdrag och beslutar, vaktmästare
utför); vyn som listor Att göra / Ledning / Inköp / Klara (Arkiv) med sök. Byggs efter bytet.

- Adress `/service`, läggs på hemskärmen (ingen App Store). Egen inloggning för personalen med kod på 8 siffror, inte
  CMS-konton (där får alla göra allt).
- Felen = inskicken i `cms/storage/formular/felanmalan/`. Lägen: Ny → Jag tar den (namn på felet) → Klar (kommentar, foto).
  Öppna igen, Släpp.
- Listan per servicehus med flikarna Nya, Pågår och Klara. Notis i mobilen när ett fel kommer in (Web Push).
- Samma öppna fel (hus + sak + problem) slås ihop: anmälan läggs till och gästen ser "Vi vet om det och jobbar på det".
- Personalen lägger in egna fel (samma val som `DR_FEL_UTRUSTNING` och `DR_FEL_PROBLEM` i `felanmalan.php`).
- Översikt för Andreas: öppna och klara, vanligaste felen per hus, tid från anmälan till klart.
- Gästen kan få besked när felet är klart om gästen lämnat mejl/telefon (kräver text på integritetssidan).
- Frågor till Andreas innan bygget: 1) vad är dåligt med städappen, 2) hur många i personalen och egna mobiler eller
  jobbtelefon, 3) mejl kvar till info@/andreas@ eller bara appen, 4) engelska för säsongspersonal, 5) besked till gästen.

## Idéer till senare

- **Drömplatsen är upptagen** (Mattias 2026-12-04, bara en tanke; tas upp senare). Gästen hittar en viss plats på kartan
  (Lediga platser) men den är inte ledig de datumen. Bokningen ger lediga platser per datumintervall (getAvailablePools) och lediga
  per zon och dag (loadPoolCalendar), men ingen känd kalender per plats. Tre nivåer:
  1. Visa upptagna platser som grå prickar (lägena finns i includes/platser.json). Klick: "Plats 612 är upptagen de här
     datumen", lediga platser i närheten i samma zon (från koordinaterna) och zonens kalender (som stugsidorna). Inga extra anrop.
     Rekommenderad start.
  2. Knappen "Hitta datum för den här platsen": samma antal nätter några gånger framåt/bakåt (t.ex. ±5 dagar eller samma
     veckodagar fyra veckor), 6–10 anrop per tryck, sparade 10 min. Lista med datum där platsen är ledig → Lediga platser med
     datumen och platsen markerad. Andreas bör nämna det för paxess.
  3. Kalender per plats: undersök först om bokningens egna skript har ett anrop per plats (bookByMap, objectNumberMandatory) –
     bara läsning. Annars nattlig körning natt för natt för säsongen (~150–180 anrop), kräver tydligt OK från paxess.
  Att tänka på: bokningen kan inte förvälja en plats via adressen (bara zonen); bevakning ("meddela mig när den blir ledig")
  kräver e-post, lagring och integritetstext – vänta. Fråga Andreas om gästerna oftare vill ha en viss plats eller en viss zon.

## Logg

- 2026-12-03: Förslaget gjort (Design-artifact, 22 ytor: sidor, mallar, mobil och dator). Beslut: bygga om allt.
  Högtiderna använder Upplevelse-mallen med ett datumblock. Vanliga frågor: både block på sidorna och en samlad sida.
  Inför ankomst steg 3 har platssök (samma som `/plats/612`). Plan skriven, förslaget kopierat till `design/forslag-besokare/`.
- 2026-12-04: Fas 0 klar. Fas 1 påbörjad i grenen `ombyggnad`: ny meny och sidfot (`tools/arkiv/ombyggnad-in.php` kört lokalt),
  färgerna från förslaget i grunden, färgväljaren borttagen. Provat lokalt med Edge (Playwright `channel='msedge'`):
  dator, mobil, engelska, mörkt läge, inga fel i konsolen. Nästa: typografi och komponenter (fas 1, punkt 1–2).
- 2026-12-04: Fas 1 klar (grenen `ombyggnad`): typografi, komponenterna för mallarna, mörkt läge, mobilens Ring/Boka-list,
  brödsmulorna rättade. Provat lokalt med Edge: fiskebyn, camping, bastuflotte, bokningsregler, kontakt, områdeskartan,
  boka, ställplatser (dator och mobil, ljust och mörkt). Nästa: fas 2 (startsidan först).
- 2026-12-04: Fas 2 klar (grenen `ombyggnad`) utom "Händer i dag": startsidan, Bo hos oss, Upplev, Över dagen, På plats,
  Inför ankomst, Vanliga frågor. Innehållet via `tools/arkiv/ombyggnad-sidor-in.php` (lokalt sv/en). Provat lokalt med Edge:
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
- 2026-12-04: cms-core 1.27.0 pushad. Fas 4 påbörjad: 49 textsidor har mall (tools/arkiv/mallar-in.php, lokalt och testsidan,
  översättningarna flyttade för de tre omgjorda avsnitten), textsida.php är den gemensamma sidmallen. Alla 51 sidor
  svarar på sv/en/de på testsidan. Kvar: handgenomgången (priser, snabbfakta, frågor) och ev. block på stugsidorna.
- 2026-12-04: Fas 4 klar utom ställplatser: genomgången för hand i tre omgångar (35 avsnitt på 21 sidor, sv/en/de),
  lokalt och på testsidan; alla 51 sidor svarar på sv/en/de. Nya frågor till Andreas (cykelmärke, påsk 2027,
  föreningar, säsongspriser 2026/2027). Nästa: fas 5 (översättning och kontroll).
- 2026-12-04: Ställplatser fick mall. Fas 5 klar: översättningen kontrollerad (bara Andreas egna nya texter kvar),
  tillgänglighet och bredder kontrollerade och rättade, 202 gamla adresser går rätt, integritetssidan stämmer.
  Uppladdat till testsidan. Nästa: fas 6 (lansering) när Andreas har svarat på frågorna och godkänt.
- 2026-12-04: Frågorna till Andreas och det nya inlagt på /flytt (testsidan).
- 2026-12-04: Nästa båt överst på På plats (`includes/batar.php`, `assets/js/batar.js`, data via `tools/arkiv/batar-in.php`, kört
  lokalt och på testsidan): båtfältets rader är nu "Från Dragsö till stan" / "Från stan till Dragsö" (alla korta turer KTK/KTD
  ur Skärgårdstrafikens tre tabeller 2026, * = bara mån–fre) och `extra` för Skärgårdsfesten. Förhandsvisa med
  `?nu=2027-07-05T14:17` (inte skarpt). Andreas ombedd bekräfta tiderna och skicka 2027 (/flytt). Kör batar-in.php på skarpa
  vid bytet om testsidans innehåll inte flyttas över.
- 2026-12-04: FÖRSLAG "Händer i dag" på På plats (testsidan, `?nu=2026-07-17T15:40`): dagens händelser, Pågår nu, nästa med
  "om 20 min", det som varit hopfällt, filtret Alla / Barn och unga / Vuxna, i morgon när dagen är slut. Exempeldata i
  `includes/handelser.php` (veckohändelser + datumhändelser). Väntar på Mattias: utseendet och hur programmet ska in i CMS:et.
- 2026-12-04: Händer i dag klar (Mattias: överst, i CMS:et, behåll filtren, fråga inte Andreas om 2027). Modulen program
  (`cms/site/modules/program/`, site.json → program, typ vecka/datum), `includes/handelser.php`, schemat på Sommarprogram
  (`includes/partials/program.php`), hjälptexten. 2026 års exempel (38 händelser, en/de) med `tools/arkiv/program-in.php`, kört lokalt
  och på testsidan; modulen påslagen i testsidans config.php. Vid bytet: kör program-in.php (eller flytta testsidans innehåll)
  och lägg 'program' i den skarpa config.php.
- 2026-12-04: Sparat platsnummer på På plats (`assets/js/min-plats.js`, localStorage dr-plats, skickas aldrig till servern):
  efter första sökningen visas "Din plats 612 · Visa på kartan · Byt plats" i stället för den stora sökrutan, och toppen blir
  lägre. Okänt nummer glöms (hitta-plats.js). Integritetssidan ändrad (Mattias 2026-12-04): "Statistiken sparar inget i din webbläsare" och ett stycke om
  platsnumret, sv/en/de (`tools/arkiv/integritet-plats-in.php`, lokalt och testsidan). Ingår i Andreas OK på integritetssidan.
- 2026-12-04: Skärgårdstrafiken: tiderna från Dragsö i fetstil (Andreas), automatiskt i `dr_body_html()` för tabellrader som
  börjar med "Dragsö" och har klockslag. Uppladdat till testsidan.
- 2026-12-04: På plats: genvägen Upplev (/aktiviteter) sist bland genvägarna, sv/en/de (`tools/arkiv/paplats-upplev-in.php`, lokalt och
  testsidan; kör på skarpa vid bytet om testsidans innehåll inte flyttas över). Mobil: den sjunde rutan tar hela bredden.
- 2026-12-04: Vanliga frågor: rutorna "Var är min plats?" och båttiderna borta mellan sökningen och frågorna; platssökningen och
  tiderna ligger i stället i svaren på de två frågorna (nya svarstexter sv/en/de, `tools/arkiv/fragor-svar-in.php`, lokalt och testsidan).
- 2026-12-04: Upplev först bland genvägarna på På plats (Mattias), `tools/arkiv/paplats-upplev-forst.php` efter paplats-upplev-in.php
  (flyttar översättningsnycklarna med; lokalt och testsidan). Mobil: Upplev över hela bredden.
- 2026-12-04: Påsklov räknar fram datumen (Mattias, fråga 17): platshållarna {pask}, {pask±N}, {paskar} (`dr_pask_text()`), inlagda på
  sidan med `tools/arkiv/pasklov-datum-in.php` (sv/en/de på testsidan). Fråga 17 omskriven (bara programmet och tiderna kvar);
  frågorna Sommarprogrammet och Nästa båt borttagna från /flytt (Mattias). Övriga frågor fick nya nummer (22 → 21 osv.).
- 2026-12-04: Tidtabellerna i CMS:et (Mattias): modulen `tidtabeller` (Mer → Tidtabeller, `cms/site/modules/tidtabeller/`, site.json →
  tidtabeller: perioden, turer med dagar alla/mf/helg, hållplatser med tider, priser, text). Redigeras som ett kalkylblad (klistra in
  från Excel); (KTK)/(KTD) i rutorna styr Nästa båt (`includes/tidtabeller.php`, `includes/batar.php`), som nu räknas fram ur tabellerna
  för dagen. Skärgårdstrafiken visar dem (`includes/partials/tidtabeller.php`) i stället för de fyra textavsnitten. Flyttat med
  `tools/arkiv/tidtabeller-in.php` (sv/en/de, lokalt och testsidan; ersätter batar-in.php). Vid bytet: lägg 'tidtabeller' i den skarpa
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
  översättningarna följer med. `tools/arkiv/aktiviteter-in.php` (sv/en/de, lokalt och testsidan), modulen påslagen i testsidans config.php.
  Vid bytet: 'aktiviteter' i den skarpa config.php, gaddsafari-raderna bort där, kör aktiviteter-in.php.
- 2026-12-04: Gäddsafarin bort också från Konferens (texten, sammanfattningen och prisraden "Med övernattning och gäddsafari"),
  Event, För förening och Friskvård (Mattias), sv/en/de med `tools/arkiv/gaddsafari-bort.php` (lokalt och testsidan; kör på skarpa vid bytet).
  Gäddfisket med egen båt (Sportfiske, fiskepaketen, Friskvårds fisketext) är kvar.
- 2026-12-04: Bild på nya aktivitetskort (Andreas kunde inte): korten får tomma image/imageAlt (`tools/arkiv/aktiviteter-bildfalt.php`, lokalt och
  testsidan; modulen för nya kort), och ett kort utan bild visar i redigeringsläget "+ Klicka för att lägga till bild". Kör skriptet på skarpa vid bytet.
- 2026-12-04: Bokningen förväljs (Mattias hittade adressformatet): boka.dragso.se läser ?arrival, departure, adults, children, poolid,
  poolType och söker direkt (provat). Boka på Lediga platser skickar datum, gäster och kategori via /boka (`dr_boka_url()`, iframe-adressen
  `dr_booking_src()`), stugsidornas Boka skickar stugan. Gästen behöver inte fylla i allt igen. Uppladdat till testsidan.
- 2026-12-04: Lediga platser: Boka på varje ledigt boende i listan (Mattias såg ingen Boka-knapp; den fanns bara i rutan för en prick på
  kartan). Kortet visar fortfarande boendet på kartan vid klick. Uppladdat till testsidan.
- 2026-12-04: Boka med ett val (datum eller kategori i adressen) är kompakt: ingen ingress eller kartruta, en rad "Bokningen visar ditt val"
  med länk tillbaka till lediga platser, och sidan rullar direkt till bokningen så att resultatet med pris och Boka syns (Mattias).
- 2026-12-04: Lediga platser: tydligare att man väljer en viss plats på kartan (Mattias): lappen "Vill du ha en viss plats? Klicka på en
  prick på kartan." överst på kartan tills man klickat på en prick (sessionStorage dr-prick), "Välj bland N på kartan" i listan, och i
  mobilen rullar sidan till kartan när man väljer ett boende i listan. sv/en/de. Uppladdat till testsidan.
- 2026-12-04: Stugsidornas kalender (Mattias): lediga dagar är knappar. Klick = ankomstnatten, nästa klick = sista natten (också i en
  annan månad; fullbokat emellan ger ett felmeddelande). Under kalendern: datumen, antal nätter, ungefärligt pris (summan av nätterna),
  vuxna/barn, Boka (öppnar /boka med datumen, gästerna och stugan) och Välj om. Sidospaltens och mobillistens Boka följer valet.
  `assets/js/lediga.js` (sv/en/de), data-boka/-pool/-pooltype i `includes/cabin.php`. Uppladdat till testsidan.
- 2026-12-04: Lediga platser: Dagen före / Nästa dag var piller med text, lika filterchipsen (Mattias). Nu runda pilknappar ‹ › på var
  sin sida om datumen, samma som månadsbytet i stugornas kalender (namnet i aria-label/title); nätter och antal lediga på raden under.
- 2026-12-04: Lediga platser (dator): mjuk skugga under den fasta datumraden när listan har rullats (`.sok-lista.rullad`, boka-karta.js),
  så att det syns att korten går in under den.
- 2026-12-04: Lediga platser: lägre kort (Mattias). Pris över Boka i en högerkolumn, "Välj bland N på kartan" under namnet; hela kortet
  är klickbart (knappens ::after täcker kortet, Boka ligger ovanpå). Ca 95 px i stället för 140.
- 2026-12-04: Vanliga frågor: Andreas FAQ (21 frågor). 19 nya sist i pages.vanliga-fragor.items med ämne och sida, lätt språkgranskade,
  sv/en/de (`tools/arkiv/fragor-andreas-in.php`, lokalt och testsidan; görs på skarpa vid bytet). In-/utcheckning och lakan fanns redan med
  samma svar. Nu 30 frågor. Rättat efter Mattias: gäddan 40–75 cm och en per dag (inte 30–50), Brändaholm "en av Sveriges mest
  fotograferade platser", Swish-svaret nämner också sen ankomst (som Bokningsregler, länk dit); skriptet uppdaterar svar och
  sida om frågorna redan finns. Exempelfrågorna står kvar.
- 2026-12-04: Mobilens sidhuvud som i skissen (Mattias tyckte menyn var klumpig): logga, Boka och en ☰-ikon längst till höger (✕ när
  menyn är öppen, ordet Meny för skärmläsare). Språken står längst ner i mobilmenyn med hela namnen (`.langs-meny`), inte som tre
  rutor i sidhuvudet. Gäller ≤ 920 px; på bredare skärmar där menyn inte får plats (.smal) står språken kvar i sidhuvudet.
  På plats: In- och utcheckning som rader (vad till vänster, tid till höger) som Öppet i dag, i stället för stora siffror i två spalter.
- 2026-12-04: På plats som i skissen (Mattias): toppen i sidhuvudets blå (`--head-bg`; texten på det blå är stor/fet, datumet 18,7 px fet),
  sökningen ett vitt kort som i mobilen sticker ut nedanför det blå (gradient, inte vid sparad plats), uthyrningen ett lågt kort med
  liten bild i mobilen (datorn som förut). Filterchipsen på Bo hos oss, Vanliga frågor och Upplev bryter rad i mobilen i stället för
  att scrolla i sidled.
- 2026-12-04: Öppettiderna på en/de (testsidan): Andreas delade In- och utcheckning i Incheckning och Utcheckning; översättningarna var
  kvar från den gamla gruppen (14:00) eller saknades. `tools/arkiv/oppettider-sprak-in.php` översätter texter i hours vars översättning
  saknas eller är gjord från en annan svensk text, och bygger om hours i site.en/de.json. Kört på testsidan.
- 2026-12-04: På plats med sparad plats: samma vita kort som sökrutan (Din plats och Byt plats överst, numret och Visa på kartan under),
  som i mobilen sticker ut nedanför det blå.
- 2026-12-04: Bo hos oss, campingdelen (Andreas): röd zon först i zonlistan (också på Camping), raden Tältplatser (från 230 kr) sist
  i listan och tältrutan på bilden borta, rutan "Får ditt ekipage plats?" med länk till Platsstorlekar.pdf, knappen under zonerna
  heter "Priser för camping" och Priser camping har fått länken till PDF:en. `tools/arkiv/zoner-in.php` (sv/en/de, flyttar zonernas
  översättningsnycklar), kört lokalt och på testsidan. Görs på skarpa vid bytet. Väntar: sökning på ekipagets längd (förslag till Mattias).
- 2026-12-04: Platsstorlekar (Andreas: alla som bokar ska först se om ekipaget får plats): modulen `platsstorlekar` (Mer → Platsstorlekar,
  `cms/site/modules/platsstorlekar/`, site.json → platsstorlekar {version, platser [{nr, djup, bredd, sakerhet, oregelbunden}]},
  inklistring från Excel). 358 platser ur PDF:en (`tools/arkiv/platsstorlekar.txt` → `tools/arkiv/platsstorlekar-in.php`). Lediga platser: fältet
  Ekipagets längd (?langd=9) döljer platser med mindre djup och tältkategorierna, rutan för en prick visar storleken; Hitta din plats
  visar storleken; sidan Platsstorlekar har tabellen med sökruta. `includes/platsstorlekar.php` (texterna sv/en/de). Bo hos oss-rutan
  länkar till sidan. Lokalt och testsidan (också 'platsstorlekar' i testsidans config). Skarpt: config + kör skriptet vid bytet.
- 2026-12-04: Grupper och företag (Andreas: en sida, först väljer man vad man är): `grupper.php`, val Företag (Konferens, Event,
  Friskvård) / Förening eller lag / Seniorer / Vänner och sällskap (`DR_GRUPPER` i site.php, `assets/js/grupper.js`, #foretag).
  Innehållet ligger kvar i pages.<sida> och ritas där; de sex sidfilerna skickar till /grupper#<sida> (`includes/samlad.php`, 301;
  ?edit → grupper?edit), `dr_url()` leder dit, sitemap utan dem. Sidfotens grupp Grupper: Grupper och företag + Företagsboende.
  Texter `tools/arkiv/grupper-in.php` (sv/en/de), config 'grupper.php' (båda filerna och testsidans). Lokalt och testsidan; skarpt vid bytet.
  Första steget i "Färre sidor" (B, konferens-raden).
- 2026-12-04: Grupper och företag, utseende och texter (Mattias: den lilla bilden bredvid rubriken var inte bra). Varje del som skissen
  MallUpplevelse: rubrik, ingress (pages.<sida>.lead) och faktapiller (pages.<sida>.fakta) till vänster, stor bild till höger, och en
  rad med upp till fyra bilder ur galleriet (utan toppbilden och loggor); alla bilder i bildvisaren. Avsnitt som är exakta kopior i
  samma del visas en gång (Aktiviteter på Konferens och Event). `tools/arkiv/grupper-texter-in.php` (sv/en/de): nya inledningar för
  Konferens, Event, Friskvård, Föreningar, Seniorläger och Paket, Konferens får lokalen som bild, seniorlägrets schema dag för dag.
  Lokalt och testsidan; skarpt vid bytet (efter grupper-in.php).
- 2026-12-04 kväll: Friskvårdens delar om fiske, paddling, minigolf och cykel omskrivna (sv/en/de, i grupper-texter-in.php; cykelns
  växlar struken, de gamla raderna sa både fem och tre). Längdvalet på Lediga platser: "Husvagn/husbil med drag" + rutan "Bil på
  platsen (+2 m)", ikryssad från början (Andreas: bilen står på tvären, 8 m husvagn + bil = 10 m-plats; ?bil=0 utan bil). Texten på
  Bo hos oss säger samma sak (zoner-in.php, körd igen). På plats visar storleken på den sparade platsen. Lokalt och testsidan.
- 2026-12-04 kväll: Datumväljare med från och till i ett fält (`assets/js/datumval.js`) i alla sökformulär (Bo hos oss, Lediga
  platser, karta-labb); utan skript syns de två datumfälten. Lediga platser börjar utan datum (utom ?ikvall/?arrival) och visar
  campingplatserna på kartan direkt, och de som räcker när längden väljs, utan anrop till bokningen (T.platser ur områdeskartan,
  zonfärg per kategori i DR_ZONFARG). Datum + Visa lediga ger sedan de lediga som förut.
- 2026-12-04 kväll: Platser som saknades på kartan. Kartans platsnummer kom från bokningens lediga platser vid en sökning (maj
  2027), så bokade platser saknades. `tools/arkiv/platser-in.php` lade till 22–24 platser med läge ur bokningen (`tools/arkiv/platser-bokningen.json`:
  sparade sökningar + getAvailablePools för två datum, 14 anrop); lokalt och testsidan (322 platser). 106 platser i storlekstabellen
  finns aldrig i bokningen på nätet (röd zon, säsongsplatser m.fl.) och måste placeras för hand i CMS:et (Mer → Områdeskarta, + Ny).
  Skarpt: kör skriptet vid bytet.
- 2026-12-04 kväll: Midsommar 2027 kontrollerad (7 anrop): inga nya platser, bokningen har 279 campingplatser med läge. CMS:ets
  kartmodul listar "Saknas på kartan" (platsstorlekarnas nummer utan läge): klick på numret och på kartan placerar platsen
  (utan kategori: med i Hitta din plats, inte på Lediga platser). Lediga platser: Ekipage (husvagn/husbil, ?ekipage=) och Längd
  först, sedan Datum; husvagn döljer husbilsplatserna (DR_BARA_HUSBIL: HUSBIL, HUSBILLI), tältplatserna döljs när ett ekipage
  eller en längd är vald, och "Går inte" säger varför (Bara för husbil / Bara för tält / för liten). Husbil: rutan Bil på
  platsen döljs och räknas inte (Mattias).
- 2026-12-04 kväll (nytt konto): Lediga platser omgjord efter förslaget. "Hur vill du bo?" (Allt, Husvagn, Husbil, Tält, Stuga,
  Rum; radioknappar `typ`, ?typ=, gamla ?ekipage= fungerar) ersätter Ekipage och typknapparna: husvagn = camping utan
  husbilsplatser och tält, med längd och bil; husbil = camping utan tält, längd utan bil; tält, stuga, rum = bara de. Det som inte
  passar valet döljs (inte under Går inte). Raden med längd syns bara för husvagn/husbil och räknar fram djupet. Dagspilarna sitter
  i datumfältet (`data-dagpilar`, datumval.js skickar 'datumval-flytta'); listan har bara "3 av 5 lediga · 7 nätter". Kartan före
  sökningen visar också stugor och rum (T.platser sort). karta-labb har kvar typknapparna och pilarna ovanför listan.
- 2026-12-04 kväll: Lediga platser lägre och stillare: längd och bil fälls ut till höger om Husvagn/Husbil (samma rad, formuläret
  hoppar inte på datorn), bilrutan är en strömbrytare, raden om hur djup platsen måste vara står i listan med länk till
  Platsstorlekar. Mobilen: knapparna på en rad som sveps i sidled, längd/bil på en rad (+74 px i stället för +174), efter
  sökningen fälls formuläret ihop till datumfältet och "Husvagn · 8 m + bil · 2 vuxna [Ändra]". Blinkande prickar provades och togs bort (störande). Byte husvagn↔husbil: en kopia fälls ihop vid den gamla knappen medan lådan fälls ut vid den nya.
- 2026-12-05: Andreas svar på /flytt genomförda (`tools/arkiv/andreas-svar-in.php`, lokalt och testsidan): minigolf 80/60 kr, Monark,
  för- och eftersäsongsplatser 2027 på Obokningsbara platser, sen ankomst 22:00 + hör av er efter stängning, sidfoten utan Inför
  ankomst och Gäddsafari. Inga "från"-priser på stugorna (dr_kortpris, stugsidan "beror på datumen"); zonerna och tältplatserna
  visar från–till (price + priceTo, dr_zon_pris) när båda finns, annars "se pris i bokningen" (frågan zonpriser till Andreas).
  Inför ankomst är en hopfälld ruta överst på På plats (#ankomst öppnar den); /infor-ankomst → /pa-plats#ankomst (301),
  /ankomst → /pa-plats (302). Felanmälan: Östra 3 har Dusch och Familjedusch, "Munstycket är trasigt". Svar till Andreas om
  statistiken och engelskan i Google på /flytt. Lösenordet till one.com som Andreas skrev på /flytt är borttaget ur svar.json.
  Skarpt vid bytet: kör andreas-svar-in.php.
- 2026-12-05: Uthyrning byggd efter Claude Design (Uthyrning + UthyrningMobil): egen sidfil `uthyrning.php`, innehållet i
  pages.uthyrning (`tools/arkiv/uthyrning-in.php`, sv/en/de, lokalt och testsidan), `assets/js/uthyrning.js` (filter, en rad öppen,
  #kajak öppnar raden). Kajak, kanot, SUP, trampbåt, vattencykel och cykel är samlade där (DR_SAMLAD, 301 till #<id>, borta ur
  sidfoten); motorbåt och bastuflotte står i listan och har kvar egna sidor. Rättat mot innehållet: ingen gäddsafari,
  30 och 40–50 hk bara för gäster (inte Pro), bastuflotten 3 tim/4 tim/heldag, havskajak bara "från 350 kr". Det som väntar
  på Andreas är inte med; "Förboka"-knapparna ringer receptionen tills han har svarat. Raderna går att ändra i
  redigeringsläget men inte lägga till eller ta bort (en modul som Aktiviteter behövs för det). Skarpt vid bytet: kör skriptet.
- 2026-12-05: Vägarna in till Uthyrning (Claude Design): Upplev (motorbåtskortet → #motorbat, rutan längst ner rättad om förbokning
  och knappen "Se allt du kan hyra"), startsidans Över dagen och sidan Över dagen ("Alla priser för uthyrning"), På plats
  (hyrrutan "Hyr kajak, SUP eller cykel"), Inför ankomst-rutan ("Motorbåt och havskajak: boka senast dagen innan"), sidfoten
  ("Uthyrning och priser"). `tools/arkiv/uthyrning-lankar-in.php` (sv/en/de, lokalt och testsidan). Kortadressen /hyr (302) för en
  QR-kod vid badstranden och bokningsbekräftelsen; frågan hyr-qr till Andreas. Skarpt vid bytet: kör skriptet.
- 2026-12-05: Färre sidor steg 1 (`tools/arkiv/farre-sidor-1.php`, lokalt och testsidan): Information och Ankomst på Dragsö → På plats,
  Städlista → Städning, Kösystem på högsäsong → Obokningsbara platser#a-a4623880 (avsnitten Kösystem och Kösystem högsäsong
  flyttade), Avbokning → Bokningsregler#a-ab8605f0 (avsnittet flyttat). Kopior i tools/sparade-sidor/, borta ur sidfoten.
  Sidfotsnyckeln för "Jul och nyår" (fel rad efter tidigare borttagningar) lagad. Internet och wifi väntar: genvägen Wifi på
  På plats och frågan om internet leder dit, så texten behöver ett nytt hem först. Skarpt vid bytet: kör skriptet.
- 2026-12-05: Färre sidor steg 2 (`tools/arkiv/farre-sidor-2.php`, lokalt och testsidan): Biljardgolf och Shuffleboard → Äventyrsminigolf,
  Return of Grim → Skattjakt, Hållbarhet och Fototävling → Om Dragsö, Försäljare → Kontakt (Bra att veta, #mer-1), Internet och wifi
  → wifi-rutan på På plats (#wifi, pages.pa-plats.wifi; svaret på "Finns det internet?" har nätverksnamnet). Det dubbla avsnittet
  ab9cfece på Obokningsbara platser borttaget. Avsnitt med ankare får scroll-margin (rubriken hamnar under menyn).
- 2026-12-05: Färre sidor steg 3: Camping ombyggd efter Claude Design (`camping.php`, `assets/js/camping.js`, `tools/arkiv/camping-in.php`,
  sv/en/de): topp, fakta, På sidan, zoner med pris från–till, platsstorlekar (sök på platsnummer och ekipagets längd, hela tabellen
  per hundraserie, ?plats=/?langd= fyller i), för- och eftersäsong (förbokningsbara nummer, förtältsregeln), Mer om camping som fälls
  ut. Platsstorlekar och För- och eftersäsong → #platsstorlekar och #for-eftersasong. Kopior av alla sammanslagna sidor i
  tools/sparade-sidor/. Skarpt vid bytet: kör farre-sidor-1, farre-sidor-2 och camping-in.
- 2026-12-05: Frågeblock (Färre sidor C, `tools/arkiv/fragor-block-in.php`, lokalt och testsidan): 21 frågor flyttade från Vanliga frågors
  egen lista till sin sida, frågeblock (avsnitt fq-<sida>) på Bokningsregler, Bastuflotte, Sportfiske, Motorbåt, Restaurang och
  butik, Ordningsregler, Obokningsbara platser och Städning, och pages.<sida>.faq (`includes/partials/fragor.php`) på Camping,
  På plats, Hitta hit och Bo hos oss. Nya: "Kan jag avboka?" och "När ska stugan vara städad?"; "Får husvagnen plats?" pekar på
  sökningen på Camping. Vanliga frågor samlar allt (också Uthyrnings frågor); kvar i egen lista: 9 (platsen, båten, utan sida).
  Kopia av sidan före i tools/sparade-sidor/vanliga-fragor.json. Skarpt vid bytet: kör skriptet.
- 2026-12-05: `tools/arkiv/sista-sidorna-in.php` (lokalt och testsidan): Bäddsoffan bara via QR (icj1): borta ur sidfoten, dold för Google
  (DR_HIDDEN_PAGES), två stora avsnitt Fälla ut / Fälla ihop. Utflyktsmål i närheten kvar (cirka 109 klick/år), länkad från Upplev
  (pages.aktiviteter.nearby) och Över dagen; frågan utflyktsmal till Andreas. Midsommar visar nästa datum ({midsommar}, dr_midsommar_text). Upplev: högtiderna som kompakt rad direkt under de
  tre stora korten (etiketten Nu när en högtid pågår, Mer → Högtider), Påsklov visar nästa påsk ({pask}, också på startsidan).
  Skarpt vid bytet: kör skriptet.

- 2026-12-05: Länkar och navigering, prio 1 av den sammanslagna listan (Claudes ingångsanalys + Claude Designs genomgång; kvar: prio 2–4,
  t.ex. Över dagen i menyn, blocket Relaterat, Vanliga frågor/Om Dragsö/Tillgänglighet med fler ingångar, brödsmulorna, småfel i texter).
  Gjort: kartrutan borta från startsidan; Hitta hit har "Vidare härifrån" (genvägsrutor till Över dagen, Skärgårdstrafiken, Utflyktsmål,
  Områdeskartan, Tillgänglighet, På plats; texter i hitta-hit.php sv/en/de); Lediga platser med ?ikvall länkar till Obokningsbara platser
  ("Fullt i kväll?", karta-sprak.php); "Läs alla fiske- och båtregler" på Uthyrning → bokningsregler#a-a3e19ba8; kommat i
  https://www,pahornet.se rättat i testsidans data (sv/en/de) och lokalt. Skarpt: rättelsen följer med om testsidans innehåll flyttas,
  annars samma sed på data/site*.
- 2026-12-05: Länkar och navigering, prio 2 (lokalt och testsidan). `tools/arkiv/lankar-prio2-in.php` (sv/en/de, godkända översättningar):
  Över dagen i menyn efter Upplev (menyns nycklar nav.N byggda om, den gamla överblivna nav.5 borta), startsidans dörr "En dag på ön",
  Bo hos oss: Mer om-länkarna till Bokningsregler/Avbokning borta (står i Bra att veta), Priser camping: PDF-länken → camping#platsstorlekar
  + För- och eftersäsong. **Läs också** längst ned på sidorna: `includes/relaterat.php` (DR_RELATERAT: sida → länkar, texter sv/en/de,
  sidor i menyn heter som i menyn) och `includes/partials/relaterat.php` (från footer.php), med länk tillbaka till avdelningen
  (dr_nav_avdelning). Ger stugsidorna, upplevelsesidorna (Över dagen + Så tar du dig hit), Sportfiske (fiskereglerna), sidorna under
  På plats, Kontakt/Boka/startsidan (Vanliga frågor, Om Dragsö), Boende/Vanliga frågor (Tillgänglighet) och Över dagen/Påsklov
  (Skattjakt) nya ingångar. Skarpt vid bytet: kör skriptet. Kvar: prio 3 (brödsmulor, sidfot) och 4 (småfel i texter).
- 2026-12-05: Länkar och navigering, prio 3 och 4 (lokalt och testsidan). **Brödsmulorna följer sidfoten**: `dr_crumbs()` /
  `dr_crumb_parent()` i site.php (sidor i menyn ingen förälder; förälder i sidor.php om den står i samma sidfotsgrupp, annars gruppens
  första sida; DR_CRUMB_FORALDER: Bokningsregler → Bo hos oss). Används av textsida.php, jul-nyar.php och omradeskarta.php.
  `dr_sidnamn()` gör adress i två led → sidans namn (också för dr_nav_avdelning, så menyns markering fungerar på t.ex. Minigolf).
  Grupper: Företagsboende direkt under rubriken Företag. `tools/arkiv/lankar-prio34-in.php` (sv/en/de): sidfoten Skärgårdsbyn 4/3 bäddar
  var för sig, Före resan + Inför ankomst och Avbokning; Påsklov inline-länkar (Facebook-evenemanget, Havsvikens menyer), Om Dragsö
  → obokningsbara platser, Bokningsregler utan gamla avbokningsformuläret, Tillgänglighet → Skärgårdstrafiken, Midsommar
  (Lövmarknaden, stavfel), Skärgårdstrafiken (seoTitle), Havsviken https, Kapten Grims återkomst på svenska, Vanliga frågor
  "Läs mer på sidan". Frågor till Andreas: boende-villkor, avbokning-hur. Skarpt vid bytet: kör skriptet.
- 2026-12-05: Städning av kodbasen. `site.css`: 31 klasser som ingen sida använder borta (105 regler, ca 9 kB), och en
  klammer för mycket efter `@media (min-width: 961px)` som gjorde att webbläsarna hoppade över `.sida-avsnitt-bild` (ramen runt
  bilderna i avsnitten på Skattjakt, Minigolf, Om Dragsö är tillbaka). Jämfört med skärmbilder av 25 sidor (dator, mobil).
  Engångsskripten (`*-in.php` m.fl., 43 filer) flyttade till `tools/arkiv/` (README där); kodkommentarerna pekar dit.
  CLAUDE.md omskriven till hur sajten fungerar i dag; den gamla versionen med historiken finns i git (commit 85595c1).
  `NASTA-SESSION.md` (överlämningen 2026-12-02) borttagen, ersatt av planen och CLAUDE.md.
- Historik före ombyggnaden (från gamla CLAUDE.md): förstudie och analys 2026-11-11, designförslag (artifact
  7HZ6WSghh4ZHsHBLKB1ZBS), sajten påbörjad 2026-11-12 på cms-core. 2026-12-02: 51 sidor flyttade från gamla sajten,
  omdirigeringarna, engelska och tyska (AI), lediga datum på stugsidorna, Boka med förval, statistik, JSON-LD,
  bildstorlekar, felanmälan, QR-koder, /flytt, flyttlistan, dragsocamping.com, husbåten såld, offerten godkänd.
- 2026-12-05: `includes/site.php` uppdelad efter ansvar (697 → 194 rader): delarna i `includes/site/` (adresser, bilder, priser,
  oppettider, text, hogtider), som site.php laddar. Samma 53 funktioner och 9 konstanter; HTML:en för 36 sidor lokalt är
  identisk före och efter (utom formulärens tidsstämpel). Uppladdad till testsidan.
- 2026-12-05: Områdeskartan i 3D (test, Claude Design, `assets/karta3d/`) på startsidan, fliken "Områdeskarta 3D". Byggs om
  när Andreas 3D-fil kommer. Sajtens del står kvar vid bytet av modell: `includes/karta3d.php` ger skriptet
  `window.DragsoKarta3D = {redigera, lagen, sparaUrl, csrf}` (redigera bara för inloggade i CMS:et, ingen kaka för besökare),
  `api/karta3d.php` sparar lägena i `cms/storage/karta3d.json` (inloggning + CSRF, förra versionen i karta3d.forra.json).
  Väntar på ett nytt skript från Claude Design som läser inställningarna och sparar till servern (prompten i chatten).
  Lägena gäller den här modellen; en ny modell = placera om en gång. På plats: Öppet i dag visar läget med prick och text.
- 2026-12-05: Startsidans överrad i tre rader som Andreas vill: ★★★★ / Dragsö Camping & Stugby / Karlskrona (en: Camping &
  Cabins, de: Camping & Hüttendorf). Stjärnorna på egen rad i mallen, texten flerradig (`tools/arkiv/hero-eyebrow-in.php`,
  testsidan). Inloggningen i CMS:et har Dragsös utseende och Kom ihåg mig (cms-core 1.28, `cms/site/login.css`).
- 2026-12-05: Hitta hit: in- och utcheckningen stod två gånger. Rutan visar bara receptionen; Inför ankomst och På plats läser
  tiderna ur modulen Öppettider (grupperna incheckning och utcheckning, `dr_hours_in_ut()`).
  Mindre luft mellan Utflykter, Vidare härifrån och Vanliga frågor. Texten pages.hitta-hit.arrival.rows borttagen (sv/en/de
  och översättningarna, `tools/arkiv/hitta-hit-tider-bort.php`), ingen reserv längre.
- 2026-12-05: Boende: stugkorten rullar i sidled i mobilen som Var vill du sova? på startsidan (Andreas). Lediga platser: den
  fasta raden Ring/Boka döljs i mobilen när en plats är vald (kortet har en egen Boka med datum och plats).
  3D-kartan: den förra versionen och dess lägen sparade i `design/karta3d-gammal/`; den nya ligger kvar på testsidan.
- 2026-12-05: Andreas svar på /flytt inlagda (`tools/arkiv/andreas-svar-1205-in.php`, sv/en/de, testsidan): villkoren bara i rutan
  på Bo hos oss (30 % inom 14 dagar, 90 kr billigare online), duscharna ingår, säsongsplatser bara i Vanliga frågor (cirka tio
  års kö), extra person i fiskepaket 750 kr/helg och 1 500 kr/vecka, Uthyrning: tider, återlämning, 18 år, skador. Förboka-
  knappen mejlar (ämnet ifyllt) med Ring under. /havskajak → /uthyrning#havskajak. QR-koden till /hyr: `tools/qr-hyr.py` →
  `design/qr/`. Mattias svar i flytt-plan.php. Restaurang och butik (`tools/arkiv/restaurang-beach-in.php`): rubrikrad och
  ingress, Beach Loungen (terrassens bild tills Andreas skickar en) och kiosken med bild, Beach Loungen översatt, galleriet bort;
  Över dagen-kortet "Restaurang och Beach Lounge". Menyerna länkar till havsviken.se. /havskajak → /aktiviteter/uthyrning#havskajak.
- 2026-12-05: 3D-kartan version 4 från Claude Design (prototypen med färre träd) i `assets/karta3d/`. Fliken ligger nu på Upplev
  (aktiviteter.php), inte på startsidan. Testsidans lägen från kartdataversionen sparade i `design/karta3d-underlag/lagen-kartdata.json`;
  prototypens fem lägen (`design/karta3d-gammal/karta3d.json`) tillbaka i `cms/storage/karta3d.json`.
- 2026-12-06: 3D-kartan version 5 (strandlinjen efter områdeskartan 2026v1, redigeringsverktyg: bygg, rad, område, linjer, träd,
  symboler, underlag). api/karta3d.php: utkast och publicera, historik (50, `cms/storage/karta3d-historik.json`), GET ?historik
  och ?version; tillagg tvättas (< > bort, kat aktivitet/service, url bara / eller https), eftersom kortet skriver namnet som
  HTML. Vid bytet: flytta också karta3d-historik.json om den finns.
- 2026-12-06: 3D-kartans flik i mobilen (Mattias): rullar med sidan upp och glider vid sidhuvudet in i en rund kartknapp
  före Boka (`.k3d-menyknapp`, scrollstyrt i karta3d.js), tillbaka när man rullar ner. Stilmallen får skriptets versionsnummer.
- 2026-12-06: cms-core 1.29 (Andreas önskemål): Fetstil i texterna (knappen F Fetstil / Ctrl+B, sparas som **text**,
  `dr_link_text()` ritar <strong>) och avsnitt bredvid varandra (`bredvid: true`, + på avsnittets högerkant, ⇤ Bredvid / ↓ Under,
  högst 3; `dr_rad_fore()`/`dr_rad_efter()` i textsida.php och grupper.php, `.avsnitt-rad`). Config `text_bold` och `block_side`
  i båda config-filerna och i testsidans config.php (config.server.php är nu en kopia av den).
- 2026-12-06: 3D-kartan version 8 (storlek och namn på objekt, ta bort byggnad för gott, Grundkarta: prototypen / ritad ö
  tom / höjddata tom, objekt från Andreas modell i `assets/karta3d/objekt/` + index.json). Mobilfliken lagd på igen som patch.
  api/karta3d.php oförändrad (sparar de nya fälten). Testsidans `cms/storage/karta3d.json` tömd ({}) på Mattias begäran,
  han bygger upp kartan från grunden; historiken ligger kvar.
- 2026-12-06: 3D-kartan version 9: 14 objekt från modellen (index.json med namn och storlek, objektfilerna hämtas först när de
  används eller när en redaktör öppnar Bygg). Mobilfliken lagd på igen (patch från b5fac9c).
- 2026-12-06: Alla 24 objekt från Andreas modell i `assets/karta3d/objekt/` (bl.a. servicehusen, stugorna, tälten, trollet).
- 2026-12-06: 3D-kartan version 11: alla objekt ritade i koden (stugorna, receptionen, kiosken, servicehusen m.m. direkt
  under Bygg), `assets/karta3d/objekt/` borttagen lokalt och på testsidan. Grundkarta finns inte längre i README. Mobilfliken lagd på igen.
- 2026-12-06: 3D-kartan version 13: prototypens servicebyggnader borta (symbolerna kvar), bad- och aktivitetsbyggnaderna
  utbytta mot de egna modellerna, rörliga objekt (rök, gungor, flagga …). Nya grupper i lagen: bastuflotte, uthyrning, lekplats2,
  pvastra, ptalt (api/karta3d.php tar alla namn). Mobilfliken lagd på igen.
- 2026-12-06: Upplev: mindre luft under Under året och före Hyr i receptionen (`.upplev-alla-band`, `.upplev-boka-band`).
  Camping → Platsstorlekar och På plats → Öppet i dag: rubriker, text, måttbild och länktext går att ändra på sidan;
  data-cms-module bara på det modulen äger (listan över platser, versionen, öppettidernas grupper, dagens tid).
- 2026-12-06: Kartrutan (karta-cta.php, smala raden på Boka och textsidorna): streckikoner i stället för emojier, kartikonen i
  rund blå bricka, tunn ram, Hitta som knapp, Lediga platser under texten.
- 2026-12-06: cms-core 1.29.1: Alt+klick på en länk till en sida utan filändelse (/boende) öppnar den i redigeringsläget (?edit).
- 2026-12-06: Påskägg på högtidssidorna (`assets/js/hogtidsfest.js`, laddas av footer.php): skriv "snö"/"pang" på Jul & nyår,
  "pip" på Påsklov, "sommar" på Midsommar, eller tryck fem gånger på rubriken. Canvas, inget externt, inte i redigeringsläget.
- 2026-12-06: Menyn: på en högtidssida som står i menyn (Jul & nyår) markeras bara den, inte avdelningen Upplev.
- 2026-12-06: Avbokningsformuläret tillbaka (fanns på gamla /avbokning, SureForms; föll bort när Avbokning slogs ihop med
  Bokningsregler). cms-core 1.30: per formulär `mail_details` (false = mejlet säger bara att något kommit in) och `keep_days`,
  fälttyperna `file` (PDF eller foto) och `consent` (kryssruta), "Klar – radera", rensning vid inskick, filer `no-store`.
  Formuläret `avbokning` i formular-start.json (60 dagar, mejlar inte uppgifterna, samtycke krävs). Innehållet på testsidan
  med `tools/arkiv/avbokning-in.php`: avsnittet Avboka din bokning efter Avbokningsregler, två texter, Integritet → När du
  avbokar (översättningarna för avsnitt 3–4 flyttade ett steg). Vid bytet: formulären följer med koden (ingen formular.json).
- 2026-12-06: 3D-kartan version 14: kartans fasta byggnader kan höjas och sänkas (Höjd, Page Up/Down), sparas som `y` i
  `lagen`; api/karta3d.php sparar y (saknas eller 0 = marken). Skärgårdsbåten är en egen modell (grupp `baten`). Mobilfliken lagd på igen.
- 2026-12-06: cms-core 1.31: Sök och ersätt (modulen `sok`, skissen https://claude.ai/artifact/X7YFcDZdcHcjmUR95yErdr). Knappen Sök
  och Ctrl+K i redigeringsläget, sidan Mer → Sök och ersätt, navigatorn Träff i av n (?focus= + sessionStorage). Smart sökning
  (belopp i alla skrivsätt, telefonnummer), samma rad på flera sidor som en grupp, "annat sammanhang", text som inte syns
  (sidkartan från sprak) dold. Ersätt → utkastet, Ångra; siffror i en/de när svenskan publiceras (after_save). Dragsö:
  `search_skip` (sammanslagna och borttagna sidor), `search_note`, `search_edit` i modulen aktiviteter.
- 2026-12-06: 3D-kartan version 16: Beach lounge vid stranden (grupp `beachlounge`), tält- och husvagnsytor delas in i platser
  (`omr[].v` = typ av platser), parkeringarna är ytor (`tillagg.pk`). Servern oförändrad. Mobilfliken lagd på igen.
- 2026-12-06: Sök på sajten (skissen https://claude.ai/artifact/77DWqSp3jbaA2cvctTed8s): sökknappen i sidhuvudet på alla sidor
  och språk (`assets/js/sok.js`, rutan; utan JS länk till `/sok`), `api/sidsok.php`, `sok.php`, `includes/sidsok.php` (index per
  språk i `cms/storage/sidsok/`, sidkartan från CMS:et, synonymer och snabbsvar i `includes/sok-sprak.php`). Sökorden i
  CMS:et under Mer → Sökord (`cms/site/modules/sokord`). Integritet: stycket om sökrutan (`tools/arkiv/sokord-integritet-in.php`).
  Klasserna heter `sidsok-*` (Lediga platser använder redan `sok-*`). Vid bytet: `cms/storage/sidsok/` följer inte med (byggs om).
- 2026-12-06: Områdeskartan utan de vita rutorna Trampbåtar och Havskajak (vattnet ifyllt, `tools/arkiv/karta-utan-rutor.py`,
  originalet i git). Kartbilden får ?v= (filens tid) i `dr_karta()`, så att en ny bild syns direkt. Byter Andreas kartbild i
  CMS:et (modulen karta) gäller samma sak för hans bild.
- 2026-12-07: Andreas: sidan känns seg, men snabb i inkognito. Servern svarar lika fort med och utan kakor (0,15–0,5 s).
  Hittat och åtgärdat: (1) redigeringsläget laddade bilderna i full storlek (srcset avstängt med ?edit), ca 5 MB per sida
  i stället för 1; nu samma bildstorlekar som för besökarna (`dr_srcset()`, cms-core 1.32.1 `cms_srcset()`). (2) Äldre fel i
  cms-core server-sync.js: i redigeringsläget fick bilderna relativ src (assets/img/…), så på sidor med två led
  (/information/…) syntes de inte alls; nu räknas de från roten och samma bild rörs inte (1.32.1). (3) `.htaccess`:
  komprimering av CSS/JS/JSON/SVG (site.css 225 → 48 kB) och cache: /assets/ med ?v= ett år, bilder/typsnitt/PDF en vecka.
  Trolig orsak: i vanliga fönstret är han inloggad och klickar runt i redigeringsläget (?edit följer med länkarna).
  Efteråt mätt på testsidan, med och utan CMS-kakorna (session + Kom ihåg mig): svar 50–480 ms, sidan klar på
  0,2–0,8 s, inga långa skript. Kom ihåg mig läses bara på Upplev (3D-kartan) och kostar där cirka 0,3 s. Påskäggen
  (`hogtidsfest.js`) lyssnar bara på tangenter och ritar inget förrän ordet skrivs. Är det fortfarande segt: pröva
  utan tillägg i webbläsaren (inkognito stänger av dem) och töm cachen.
- 2026-12-07: Mörkt läge på Uthyrning och Camping (Mattias skärmbild: öppen rad på Uthyrning blev vit med ljus text):
  fasta ljusa färger i site.css bytta mot variabler (--ink-2, --line-2, --rad-oppen, --ok-bg …) med egna värden i mörkt
  läge. Ljust läge har exakt samma färger som förut (kontrollerat).
- 2026-12-07: Beach Loungen (Mattias: "gör allt du föreslår"): (1) Upplev har filtret Äta och dricka (ämne mat) med korten
  Beach Lounge (värde "Sommar", Andreas ändrar), Restaurang Havsviken och Kiosk och butik; korten går till sitt avsnitt på
  Restaurang och butik (`$kortAnkare` i aktiviteter.php). (2) Över dagen: kortet Restaurang och Beach Lounge har foodtruck-
  bilden. (3) cms-core 1.33 Dölj/Visa på avsnitt (config `block_hide`, fältet `dold`; `dr_avsnitt()` tar bort dem för
  besökarna på textsidor, Grupper, Aktuellt, Vanliga frågor och i sökningen). Aktuellt har en dold annons "Beach Loungen
  har öppnat" som Andreas visar när loungen öppnar. Samtidigt rättat: filtren på Upplev var svenska på /en/ och /de/
  (översättningarna låg under topics.<nr>, modulen läser topics.@<id>). Innehållet på testsidan med
  `tools/arkiv/mat-och-beach-lounge-in.php`, `block_hide` i testsidans config.php. Vid bytet följer allt med innehållet.
- 2026-12-07: /flytt: alla frågor markerade klara (Mattias), med korta svar där svar saknades (qr, onecom, grupper,
  tider-mat, pask, forening, farg). Inga nya svar från Andreas sedan 2026-12-05.
- 2026-12-07: Restaurang och butik: Beach Loungen har en riktig bild (foodtrucken på stranden, bilder från Andreas:
  `assets/img/sidor/restaurang-butik/beach-lounge.jpg`; `beach-lounge-2.jpg` med sittplatserna bara i bildbiblioteket),
  bildtexten på sv/en/de (`tools/arkiv/beach-lounge-bild-in.php`, innehåll + översättningar på testsidan).
- 2026-12-07: På plats med ?nu= (bara testsidan): gul rad överst "Förhandsvisning: så här ser sidan ut fredag 17 juli kl. 15.40"
  med Visa som nu, och hälsningen och datumet följer den tiden (förut bara båtarna och Händer i dag). Andreas hade en gammal
  testlänk med ?nu=2026-07-17T15:40 och trodde att båten gick om 5 minuter. Utan ?nu= visas ingen båtruta i december.
- 2026-12-07: Aktuellt på startsidan (Andreas svar på frågorna om de fasta sidorna: vill kunna lägga upp en nyhet eller
  annons som bild eller bild med text, inte ta bort något, det fasta får vara fast). `pages.start.aktuellt` = avsnitt
  (block_lists, båda config-filerna och testsidans config.php), efter dörrarna i index.php; tom = syns inte, i
  redigeringsläget hjälptext + Lägg till. Kort på datorn med bilden till vänster (CSS `.start-aktuellt`). Den tomma listan
  lades in på testsidan med `tools/arkiv/aktuellt-in.php` (sv/en/de, json + js). Följer med vid bytet (innehållet flyttas).
  Fler sidor med Aktuellt om Andreas vill (samma mönster: lista i data, rad i block_lists, partial på sidan).
- 2026-12-07: Länkmål går att byta (Andreas: lappen på startsidans bild ändrad till Äventyrsminigolf men länken gick
  fortfarande till Skärgårdstrafiken). cms-core 1.32: `page_keys` i config (Dragsö: `['page']`, också i testsidans
  config.php) och `data-cms-page` på länken (`dr_page_attr()` i includes/site.php) ger knappen 🔗 Sidnamn i redigeringsläget;
  servern godkänner bara sidor i `pages`. Märkt: startsidan (dörrar, kort, lapp, prisrader, knappar, Året, grupper), Upplev,
  Över dagen, På plats, Boende (stugkorten), Uthyrning. Inte märkt: menyn, sidfoten, Vanliga frågor (page = grupp).
  KVAR: länkarna i "Läs också"-listorna (`pages.*.links`, ca 130) – texten går att ändra men inte adressen. De sparas som
  sidnamn/`assets/…`, som cms-cores länklistor (valid_href) inte godkänner; kräver att formatet byts eller valid_href vidgas.
- 2026-12-07: GJORT (punkten nedan): väntan på Lediga platser i `boka-karta.js` (`vanta()`/`sluta()`), CSS under `.sok-snurra`
  … `.sok-langsam` i site.css, texterna vantaKarta, vanta4, langre, ring, forsok (sv/en/de) och telefonnumret (`telefon`, `tel`
  i lediga-platser.php). Försök igen + receptionens nummer visas också vid fel. Knappen spärras med aria-disabled (inte disabled,
  så att fokus stannar) och släpps efter 12 s. `dr_sidsok()` bytt. Provat lokalt med konstgjord fördröjning (dator, mobil
  mörkt, fel) och skarpt anrop på testsidan.
- 2026-12-06 kväll, NÄSTA (Mattias tar vid här 2026-12-07): tydligare väntan på Lediga platser (förslag 1, beslutat). En ny
  sökning mot paxess tar ca 3 s (vinter; gräns 8 s), samma sökning inom 10 min 2 ms. Bygg i `assets/js/boka-karta.js` + site.css
  (`sok-*`-klasserna är Lediga platser): knappen Visa lediga → "Söker…" med snurra och spärrad; ljus slöja på kartan med
  "Söker lediga platser…" och löpande stapel, gamla prickar kvar men bleka; pulserande platshållarkort i listan; inget visas de
  första ~0,5 s (cache); efter 4 s "Bokningssystemet tar lite tid på sig, det brukar ta 5–10 sekunder", efter 12 s "Det tar
  längre tid än vanligt" + Försök igen + receptionens nummer. Texterna på sv/en/de i `includes/karta-sprak.php` ('soker' finns).
  Inte stugsidornas kalender (går fort nog). Förslag 2 (förhämtning) och 3 (strömning) väntar.
  Samtidigt: byt namn på `dr_sok()` i `includes/sidsok.php` till `dr_sidsok()` (krockar med `dr_sok()` i `includes/sok.php`;
  laddas aldrig på samma sida i dag). Anropen: sok.php, api/sidsok.php.
- 2026-12-07: Modulen uthyrning (Mattias: "bygg det"): Mer → Uthyrning, `cms/site/modules/uthyrning/` (som Aktiviteter).
  Rader i pages.uthyrning.list.items läggs till, tas bort och flyttas; kategori (filtren utom alla), bokaTyp (ja/maste/nej),
  sida (eller ingen), personer, priser kort/heldag ("–" = saknas), Boka-texten, och under "Priser och mer": om, punkter (en per
  rad), prisrader, knapptext, sidtext. Listan registrerad som fri lista (`validate_uthyrning`, generösa längder: dagens innehåll
  klarar den). Knappen "+ Lägg till, ta bort eller flytta saker att hyra" under listan i redigeringsläget. Hjälpen (#uthyrning),
  Nytt (1.33.1). 'uthyrning' lagd i modules i båda config-filerna lokalt och i testsidans config.php (hämtad, ändrad, kontrollerad).
  Provat lokalt: flytta, ny rad, prisrad, spara, raden syns på sidan; lokala data återställda.
  Bilderna gick inte att byta (raderna saknade image/imageAlt): fälten tillagda i testsidans site.json/site.js (hämtad,
  kontrollerad, uppladdad). Rad utan bild och sida (havskajak) visar i redigeringsläget ikonen som bild (data-cms-img).
- 2026-12-07: 3D-kartan version 18 (vägar och stigar inlästa från områdeskartan, stugraden 17–39 följer vägen; Rad kan vrida
  varje sak; bilar, husbilar, husvagnar och tält i flera modeller och färger, sparas som m/f i tillagg.foremal). Mobilfliken och
  stilmallens versionsnummer lagda på igen (diff mot v16 som patch). api/karta3d.php oförändrad (tvättar m/f som vanlig text).
- 2026-12-07: 3D-kartan version 19 (bara karta3d.js och README): grundkartans vägar och stigar läggs första gången in som vanliga
  linjer (`"g": 1`, `tillagg.vg`) som går att ändra och ta bort; Lås vägar (`tillagg.las`); nya vägar fäster mot befintliga.
  Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-07: 3D-kartan version 20 (bara karta3d.js och README): Tema Sommar/Vinter/Automatiskt (snö, isigt vatten, snöfall) och
  Juldekorationer, datum per år, sparas som `tillagg.tema` (api/karta3d.php tvättar som vanligt). Mobilfliken lagd på igen.
  Provat på testsidan, dator och mobil (utan sparat tema = sommar).
- 2026-12-07: 3D-kartan version 21 (bara karta3d.js och README): julgranar och snögubbar läggs första gången ut som vanliga
  föremål (flytta, vrida, skala, ta bort; fler under Bygg → Jul; `tillagg.julp`), syns bara med juldekorationerna på.
  Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-07: 3D-kartan version 22 (bara karta3d.js och README): tema Höst (färgade lövträd, fallande löv), Halloween
  (fladdermöss; pumpor och spöken som föremål, Bygg → Halloween), reglaget Mörker; nya fält i `tillagg.tema` (hf, ht, hw, wf,
  wt, mk). Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-07: 3D-kartan version 23 (bara karta3d.js och README): Mörker för alla teman, Manuellt (`mk`) eller Efter solen vid
  Dragsö (`ml: "sol"`, mörkast `mx`, standard 85 %), efter besökarens klocka; förhandsvisa klockslag i redigeringsläget.
  Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-07: 3D-kartan version 24 (bara karta3d.js och README): fönstren i stugor och byggnader tänds när det mörknar.
  Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-07: 3D-kartan version 25 (bara karta3d.js och README): Påsk (fjärilar; påskris, påskägg och påskharar som föremål,
  Bygg → Påsk), automatiskt under påskveckan (palmsöndag–annandag påsk, räknas ut per år) eller egna datum; fälten pa, pd, pf,
  pt i `tillagg.tema`. Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-07: 3D-kartan version 26 (bara karta3d.js och README): tema Vår (blommande lövträd, ljust gräs, fjärilar; datum sf/st,
  standard 15/3–31/5), Påsk är en kryssruta under Vår. Mobilfliken lagd på igen. Provat på testsidan, dator och mobil.
- 2026-12-08: 3D-kartan version 27 (karta3d.js, karta3d.css, README; diff mot v26 som patch, mobilfliken och versionsnumret
  kvar): sök i listan, direktlänkar `#karta=<plats>` och Kopiera länk, snabbval (Översikt, Stranden, Lekplatsen, Bryggan),
  norrpil, svenska/engelska/tyska efter `<html lang>`, engångshjälp, solen och skuggorna följer klockan (Tema > Sol och
  skuggor, `sl`), levande mark och vatten, Karlskrona-ön borta, sparar batteri (ritar inte när fliken är dold). Lokalt tillägg:
  kortens länkar får /en/ eller /de/ framför på de språken; menyknappens etikett följer språket. Källkoden från Claude Design
  finns i `OneDrive…/Webfiler/dragso-karta-kallkod` (HANDOVER.md). Provat på testsidan, dator, mobil och /en/.
  Sök på "stuga 12" ger inga träffar: bara tillagda stugor med nummer (`n`) söks, och ingen av de 14 har nummer.
- 2026-12-08: 3D-kartan version 29 (bara karta3d.js och README, diff mot v27 som patch; de lokala tilläggen kvar): badtunnans
  vatten flimrar inte längre och har lite ånga; snöfall och löv faller i grafikkortet (färre på mobil); julbelysningen ritas
  med fem anrop i stället för ett per lampa; Tema > Sol och skuggor har "Visa datum" för att förhandsvisa andra dagar (sparas
  inte); soluppgång och solnedgång räknas noggrannare. Provat på testsidan, dator, mobil och /en/, inga konsolfel.
- 2026-12-08: 3D-kartan: områdeskartans platsnummer går att söka på (Mattias: lokalt, kortet till Lediga platser, siffror på
  marken senare). `dr_karta3d_platser()` i includes/karta3d.php skickar platserna från modulen karta (322 st, läget × 2,296 /
  1,621 = scenens meter, samma bild som underlaget) och platstyperna; `dr_karta_pooler()` flyttad till includes/karta-data.php
  (används också av omradeskarta.php). Lokalt tillägg i karta3d.js ("platsnummer från områdeskartan"): "612", "stuga 12",
  "T4", "41a", "fiskebyn" hittar platsen, exakt nummer först; kameran flyger dit, ringen pulserar och kortet visar zon, namn,
  Visa lediga datum (`/lediga-platser?typ=stuga|rum|talt|husbil`) och Kopiera länk (`#karta=plats-612`). Provat lokalt och på
  testsidan, dator, mobil och /en/; ringen hamnar på rätt stuga (12, 20, 33).
- 2026-12-08: 3D-kartan: knappen Platsnummer bland snabbvalen (Mattias: på knapptryck, bara av/på). Lokalt tillägg i
  karta3d.js: `komp.platsnummer()` ritar platserna (färgad ring per zon, falurött för stugor, numret i vitt) på en canvas i
  webbläsaren, bara rutan runt platserna (4096 px, 3072 på pekskärm), lagd över marken ovanpå husen men under symbolerna och
  ringen. Ingen bildfil: följer modulen karta. Valet sparas i webbläsaren (`k3d-platsnummer`). Zonfärgerna (`farg`) skickas
  från includes/karta3d.php. Provat lokalt och på testsidan, dator och mobil. Träden kan skymma enstaka nummer.
- 2026-12-08: 3D-kartan: platsnumren tänds av sig själva när man söker fram en plats eller öppnar en direktlänk till en
  (Mattias), och ligger kvar tills man trycker på Platsnummer. Sparas inte; det sparade valet ändras bara med knappen.
- 2026-12-08: 3D-kartan: Platsnummer är en switch (role=switch, aria-checked) och av snabbvalen ligger bara Översikt kvar
  över kartan (Stranden, Lekplatsen, Bryggan tas bort av det lokala tillägget i karta3d.js) (Mattias). Provat på testsidan.
- 2026-12-08: Modulen utflykter (Mattias: knappar till utflyktsmålens webbplatser, redigerbart): Mer → Utflykter,
  `cms/site/modules/utflykter/` (som Uthyrning). Korten i pages.hitta-hit.around.list = {id, name, text, links[{label, href}]},
  fri lista (`validate_utflykter`, högst 12 kort och 3 knappar). hitta-hit.php ritar knapparna (utanför = ny flik, ↗) och
  modulknappen i redigeringsläget. Testsidans innehåll: id och knappar (Visit Karlskrona, ark56.se, hittaut.nu/karlskrona,
  Wämöparken på karlskrona.se), översättningsnycklarna till @id och knapptexten på en/de (`tools/arkiv/utflykter-in.php`,
  hämtat, kontrollerat oförändrat, uppladdat). 'utflykter' i modules i båda config-filerna lokalt och i testsidans config.php.
  Hjälpen (#utflykter), Nytt (1.33.2). Provat lokalt (nytt kort, flytta, spara, fel adress stoppas, en/de följer id) och på
  testsidan (sv/en, dator och mobil, mörkt läge); lokala data återställda.
- 2026-12-08: Andreas fick "Kunde inte spara: Fältet pages.camping.zones.list.1.priceTo får inte ändras" (cirka 12:27).
  Orsak: sidorna gjorde 45 fält klickbara vars nyckel saknades i editable_keys (zonernas och tältens pris "till", Camping:s
  rubriker och texter, toc, säsong, Uthyrning:s filter och kolumner, grupper:s fakta, På plats welcome/wifi m.fl.). Tillagda i
  båda config-filerna och i testsidans config.php. Två innehållsfel gjorde att inget alls gick att spara på sidorna: frågeavsnittet
  på Obokningsbara platser hade id "fq-obokningsbara-platser" (block godtar högst 20 tecken, nu "fq-obokningsbara", översättningarna
  följer med) och Friskvård "Hyra cykel" hade 
 från importen (`tools/arkiv/rattelser-1208.php`, hämtat, kontrollerat,
  uppladdat). Ny kontroll `tools/cms-falt-kolla.php` (alla data-cms-fält på alla sidor mot validate_change, och de fria listorna):
  0 fel mot testsidans innehåll. cms-core 1.34: felmeddelandet pekar ut fältet med röd ram, säger vilken text och rad det gäller,
  att ändringarna finns kvar och att man ska höra av sig till contact_person; står kvar tills det stängs, med "Teknisk uppgift".
  Hjälpen och Nytt (1.34). Andreas ändringar på Camping finns troligen kvar i hans webbläsare: öppna Camping i redigeringsläget
  och tryck Publicera.
- 2026-12-08: Boka i menyn öppnar inte längre bokningens söksida direkt. Sidan Boka är utan val en landningssida (som På
  Hörnet) med en sökruta: Boendetyp (alla, camping: alla/lila/blå/grön zon/tältplats, stugor: alla eller en stugkategori,
  rum), datum i ett fält, vuxna och barn. Sökningen öppnar den inbäddade bokningen med valet (`?boende=` → poolType/poolid,
  provat mot boka.dragso.se: alla stugor och Blå zon). `?alla` ger hela bokningen. Uppladdat till testsidan.
  Mattias: husbilsplatserna (Lila, Blå) och små tältplatser (Orange) fick egna rader; ingressen nämner boendet
  (`tools/arkiv/boka-ingress.php`, sv/en/de, på testsidan).
- 2026-12-08: Sök på sajten: en fråga i träffarna länkar till just den frågan på sin sida, som öppnas och rullas fram (Mattias).
  Frågorna (`details.fraga`) har id av frågans text (`dr_fraga_id()` i `includes/site/text.php`, samma i sökindexet), och
  site.js öppnar en details som adressens # pekar på; är man redan på sidan stängs sökrutan. Kontrollerat: alla 28 frågor i
  testsidans träffar (sv/en) hittar sitt id. Uppladdat till testsidan.
- 2026-12-08: 3D-kartan version 30 (bara karta3d.js, diff mot v29 som patch; de lokala tilläggen kvar): Kärleksträdet (kedjor,
  två klot av ringar och hänglås, efter foto) står i stället för Utsiktstornet, lite inåt land från klippkanten, och finns i
  Bygg → Lek och aktiviteter. Inget utsiktstorn var utplacerat i det sparade innehållet. Provat på testsidan, dator och
  mobil, inga konsolfel; sök "kärlek" hittar det, "utsikt"/"torn" ger inga träffar.
- 2026-12-08: Inför bytet (Mattias: driftsättning 2026-12-09). config.server.php gjord om från testsidans config (den var från
  2026-12-06: modules, editable_keys, block_lists skilde, page_keys och block_hide saknades, site_url var testsidans):
  site_url https://www.dragso.se, SMTP send.one.com:587, noreply@dragso.se, lösenordet tomt. deploy.ps1: `-Bytet` (Fas 6
  steg 5), onecom-målet ifyllt (sessionen dragso.se@ssh.dragso.se, nekas just nu), testfilerna undantagna för onecom, `*.orig`
  undantaget. Spärr: flytt.php/api/flytt.php (i flytt-access.php) och karta-labb.php svarar 404 på skarpa (provat lokalt med
  site_url www: 404 för flytt, api/flytt.php, karta-labb, offert; ingen noindex). Google-titeln: sajtens namn läggs till utom
  när "Dragsö" står som eget ord (Dragsöstugan fick namnet). 3D-kartan är inte längre ett test (Mattias), kommentarerna ändrade.
  Kontrollerat: alla PHP-filer utan syntaxfel, inget som kräver nyare PHP än 8.1, omdirigeringarna mot testsidan 206 adresser
  0 fel, inga nya svar på /flytt sedan 2026-12-05.
- 2026-12-08: cms-core 1.34.1: Banners visar inte längre alla sidfiler under varje banner (Mattias: för mycket text); sidorna
  finns i listan under fältet Länk. Testsidan.
- 2026-12-08: Serviceappen för felanmälan beslutad (Mattias), skiss gjord som Design-artifact. Byggs efter bytet; se avsnittet
  Serviceappen. Frågorna till Andreas står där.
- 2026-12-08: Serviceappen byggd som modulen service i cms-core 1.35 (beslut Mattias: av/på-modul, konceptet ska säljas
  vidare). Kroken form_submitted/form_note i formulärmodulen, `cms/app.php` för öppna modulsidor, `cms/site/service.json`
  (utrustningen flyttad dit från felanmalan.php), `/service` i .htaccess och router.php. Provat lokalt med Chrome (två
  gästanmälningar slås ihop, ta, klar, lägg till, översikt, ljust och mörkt) och på testsidan (inloggningen, manifestet,
  felanmälans val per servicehus; inga testanmälningar där). Testsidans config.php: 'service' i modules (hämtad, ändrad med
  PHP, kontrollerad, uppladdad).
- 2026-12-08: Serviceappen fick karta (cms-core 1.36): liten karta på felet, fliken Karta med prickar (fel på samma ställe
  blir en prick med antal), zoom; lägen från servicehuset eller stugans/platsens nummer. CMS:et: välj plats, klicka på kartan.
  Servicehusen ungefär utplacerade runt kartans tre servicehuspunkter (Mattias: Andreas placerar dem sen). Provat lokalt.
- 2026-12-08: Serviceappens karta som en kartapp (cms-core 1.36.1, Mattias: nyp förstorade hela sidan): dra, nyp, dubbeltryck,
  scrollhjul, +/−; transform i stället för scroll, prickarna behåller sin storlek. Provat lokalt med pekskärm i Chrome.
- 2026-12-08: Nya färger och kortare sidfot (Andreas och Mattias ogillade menyns blå; skissen
  https://claude.ai/artifact/NnwUHhJiFZEfRLTfNRoaWv, förslag A + sidfot 1–3). Menyn #035a92 i båda lägena med normal vikt,
  sidfoten #06243b, faktarutorna följer menyn (`--fakta-bg`), theme-color. Sidfoten: kontakt med sociala ikoner, kompakt
  "Öppet i dag" med länk till alla öppettider, utmärkelserna 112 px (64 i mobil), högst sju länkar per grupp: Bo hos oss utan
  de enskilda stugorna och Obokningsbara platser, Upplev med "Alla aktiviteter →" sist (`mer: true`), På plats utan Städning
  (sidorna finns kvar). Innehållet ändrat med `tools/arkiv/sidfot-kortare.php` (översättningarna flyttade), kontrollerat och
  uppladdat. Sidfoten 1006 → 673 px på dator, 1248 → 959 px i mobil. Testsidan; följer med i bytet om inget ändras.
- 2026-12-08: Serviceappens arbetsgång som i Trello, cms-core 1.37 (Mattias: byggs för andra campingar även om Andreas
  behåller Trello; Andreas svar: gästanmälningar till både reception och vaktmästare, ledningen = Andreas och David, namnet
  ska synas på kortet, återkommande uppdrag, prioritet 1–5). Listorna Att göra / Till ledningen / Inköp / Klara med sök,
  uppdrag med egna ord, prioritet, Ge till, tråd med kommentarer och foton, återkommande uppdrag, roller i CMS:et,
  inställningen `arbetsgang` i service.json. 75 tester; provat i en kopia (inte Dragsö) som vaktmästare och ledning.
  **Inte synkat till Dragsö**: synkas efter bytet (Mattias), med raderna i hjalp.html och nytt.json. Listorna Ledning och
  Inköp ska vara på på Dragsö (Mattias, standardinställningen). cms-core 1.37 pushad (7ceef38).
- 2026-12-09: Databaser för serviceappens nästa version.
  - Strato har inte SQLite (bara mysql och pgsql), så Mattias skapade en MariaDB där.
  - Uppgifterna ligger som `'db'` i testsidans config.php. Anslutningen provad från servern: MariaDB 11.8.10.
  - one.com: databasen `dragso_seservice` provad från servern: MariaDB 10.11.20. one.com kör **PHP 8.2.36**, men lokalt och
    Strato kör 8.5, så inga funktioner som kräver 8.3 eller senare.
  - Uppgifterna ligger i `config.server.php`. `config.exempel.php` har fått raden utan värden.
  - Provskripten låg några sekunder på respektive server och togs bort.
  - Databasförslaget skrivet (`FORSLAG-service-databas.md`) och beslutat: databas krävs, personalen flyttar in, den nya
    designens statusar.
  - `pdo_sqlite` påslaget i den lokala php.ini.
  - Fas 6 fick steg 10 (serviceappens databas vid bytet).
- 2026-12-09: Serviceappen steg 2: databaslagret i cms-core.
  - Nya filer: `core/modules/service/db.php`, `lager.php` och `migrera.php`, och testerna i `test/service/db.php` (88 st).
  - Testerna går igenom mot SQLite lokalt och mot MariaDB 11.8 på Strato. På Strato kördes ett tillfälligt test som läste
    serverns egen config, använde prefixet svctest_ och togs bort efteråt.
  - Inte inkopplat i appen än: den kör JSON tills steg 3. Inte synkat till Dragsö och ingen ny version av cms-core.
  - `'db'` döpt om till `service_db`:
    - testsidans config.php (hämtad, ändrad med PHP, kontrollerad, uppladdad)
    - `config.server.php` (one.com)
    - den lokala config.php (sqlite, eftersom one.com inte nås härifrån)
    - `config.exempel.php`.
- 2026-12-09: Serviceappen steg 3: skärmarna Mina uppgifter och Ärende med chatt, cms-core 2.0, synkat och på testsidan
  samma dag (Mattias: ja; Karta och Översikt får saknas en tid).
  - Appen läser och skriver nu databasen. Filerna från före 2.0 flyttas in automatiskt första gången.
  - Nya statusar och steg i `logik.php` (ta, ta över, släpp, ge till, prioritet, inköp, köpt, klar med foto, verifiera,
    öppna igen), roller (Servicepersonal, Vaktmästare, Reception, Ledning, Admin) och tidsmål per prioritet.
  - `app.js`/`app.php` omskrivna efter designen i `design/serviceappen/`: Mina uppgifter med akuta kort och olästa,
    ärendet med tidslinje, interna meddelanden och Till gästen, @namn, foto och bottenblad. Nytt ärende (fel eller uppdrag).
  - CMS-sidan: roll per person, roll när någon läggs till, statistik (öppna, över tidsmålet, inköp, klara i dag).
  - Provat i en kopia av sajten lokalt (SQLite): API:et, rollerna och Playwright i mobil ljust/mörkt och dator.
    Testerna: 75 i `test/service/test.php` och 90 i `test/service/db.php`, alla gröna.
  - Borta ur appen tills vidare: Karta, Översikt, sök bland klara, att lägga upp återkommande uppdrag.
  - Testsidan: koden uppladdad. Vid första anropet flyttades testsidans 4 ärenden, 2 personer och inloggningarna in i
    Strato-databasen; filerna heter nu `*.migrerad`. Kopia av filerna före flytten: scratchpad
    `testsida-service-fore-2.0` (tillfällig). `service.json` fick `typsnitt` (Figtree och Familjen Grotesk).
- 2026-12-09: Serviceappen, skärm 3 Rutiner (cms-core 2.1). Rutiner byggs i CMS:et under Mer → Serviceappen: schema
  (dag, veckodagar, dag i månaden, vid behov), säsong, roll/person, foto när klar, kontrollsignering och steg (rubrik, bock,
  ja/nej, siffra med gränser, foto, fritext) med instruktion (text, bild, video). Ändrade steg = ny version. Appen: fliken
  Rutiner, Dagens rutiner under Ärenden, checklistan med förlopp, avvikelse → Skapa ärende, signatur med fingret, ledningens
  kontrollsignering och rapport som PDF (utskrift). CMS-sidan visar missade dagar, genomförda rutiner och länken för QR-kod.
  Rättat på vägen: aviseringen låg över signaturytan, och man aviserades om ärenden man själv skapat. Tester gröna (alla tre
  sviterna); provat i kopian med Playwright (admin bygger, Kim gör, Andreas kontrollsignerar, mobil ljust och mörkt). Uppladdat
  till testsidan; schemats steg 2 byggdes i Strato-databasen utan fel. Frivilliga steg räknas i förloppet bara när de är ifyllda (Mattias). Exempelrutinen "Städning servicehus" (Centrala
  servicehuset FC1, varje dag, klar 10:00, kontrollsignering, 12 steg under Dam, Herr, Duschar, Till sist) inlagd på
  testsidan med ett engångsskript som tog bort sig självt. Committat och pushat (cms-core adfe8b6).
- 2026-12-09: Serviceappen, skärm 4 Gästens felanmälan (bara Dragsö, ingen ny cms-core). `felanmalan.php` har stora rutor
  med ikoner i stället för rullistorna Vad gäller det? (servicehusets utrustning) och Vad har hänt? (visas när man valt);
  rullistorna finns kvar dolda och skickas in som förut. "Du står vid" i en blå ruta, "+ Lägg till foto" med förhandsbild,
  stor Skicka och "Akut? Ring receptionen". Texterna på engelska och tyska i `includes/felanmalan-sprak.php`. Formulärets
  innehåll på testsidan är inte ändrat. Besked till gästen när det är fixat (designens fält) är inte byggt: väntar på beslut.
  Uppladdat till testsidan, inte committat.
- 2026-12-09: Besked till gästen med e-post (cms-core 2.2, beslut Mattias). Gäster som lämnar e-post i felanmälan (nytt fält
  E-post i `cms/site/formular-start.json`; testsidan har ingen sparad formular.json) får mejl när personalen skriver Till
  gästen (foto som bilaga) och när ärendet blir klart (en gång per anmälan). Texter på svenska och engelska i `besked`
  (standard i cms-core); Dragsö har `svara_till: info@dragso.se`. Integritetssidan fick avsnittet "När du anmäler ett fel"
  (sv, en, de; tyskan AI-utkast) via ett engångsskript på testsidan med CMS:ets lås och sparfunktioner. Provat i kopian med
  en lokal e-postfångare (inga riktiga mejl): gäst → meddelande → klart → inget nytt besked vid klart igen. Uppladdat till
  testsidan, inte committat. Namn och telefon ligger kvar som egna fält (Mattias).
- 2026-12-09: Serviceappen, skärm 5 Planering (cms-core 2.3). `#/planering` för Ledning och Admin, som landar där på en
  dator (≥ 1000 px); i mobilen via knappen bredvid klockan. Nyckeltal, tavla per status eller per person, sökning, Beslut
  att fatta (över tidsmålet → Tilldela/Öppna, klart → Verifiera, rutiner → Kontrollsignera) och dagens rutiner. Inte byggt
  ur designen: vyn Vecka, Tillbud, Karta och objekt, attest av inköp (finns inte än). Provat i kopian (dator ljust och mörkt,
  mobil, Kim utan Planering). Uppladdat till testsidan, inte committat. Alla fem skärmarna i designen är nu byggda.
- 2026-12-09: Serviceappen, delarna som hoppades över i designen (cms-core 2.4). Tillbud (`#/tillbud`: personalen
  rapporterar vad, var, när, hur allvarligt, om någon skadades och foto; ledningen utreder och skriver vad som är gjort;
  ett ärende med typ tillbud, utanför ärendelistan och statistiken). Karta (`#/karta`: öppna ärenden som nålar på
  områdeskartan, servicehusen som prickar, namn inzoomat; på datorn "Karta och objekt"). Chatt (`#/chatt`: ärendena med
  senaste meddelandena, olästa). Inköp med belopp och attestgräns (`arbetsgang.attestgrans`, Dragsö 1 000 kr som förslag):
  över gränsen godkänner eller avslår ledningen, i ärendet eller direkt i Planering. Planering: vyn Vecka och besluten
  Inköp och Tillbud. Schemasteg 3 (sex kolumner i arenden) kört på testsidans MariaDB med ett engångsskript (borttaget).
  Provat i kopian (prova_24 m.fl.). Inte byggt: "Från bokningen" (städ efter utcheckning) och attestgräns per person.
- 2026-12-09: cms-core 2.4.1: mejl till andreas@dragso.se om varje nytt tillbud (`arbetsgang.tillbud_epost`), med fälten,
  fotot och länk till tillbudet. Provat i kopian (e-postfångaren), uppladdat till testsidan (där går mejlen till Mattias).
  Rättat ett test i cms-core som använde ett fast klockslag i dag. Attestgränsen 1 000 kr bekräftad av Mattias.
- 2026-12-09: Bytet skjuts till i kväll eller senare (Mattias). Serviceappens databas: one.com börjar tomt, testsidans töms
  vid bytet (Fas 6 steg 10). Fråga till paxess om utcheckningar (för städning "Från bokningen") skriven åt Andreas.
- 2026-12-09: cms-core 2.4.2 (Mattias): Planering med linje mellan nyckeltalen och tavlan och bakgrund på kolumnerna; dra ett
  kort till Tilldelad och släpp på ett namn (Ny = vem som helst; i vyn Personal på personens kolumn). Mus: dra; pekskärm: håll
  kvar 0,35 s. Provat i kopian med mus (prova_drag), inte på riktig pekskärm. Testsidan.
- 2026-12-09: cms-core 2.4.3 (Mattias): Ångra i rutan efter en dragning i Planering (nytt steg angra, bara ledningen, ger
  tillbaka status, vem och när; försvinner när man lämnar tavlan). Släpp på Väntar på inköp öppnar ärendet med Begär inköp;
  Pågår är fortfarande stängd. PHP-testerna och prova_drag i kopian gick igenom. Testsidan.
- 2026-12-09 kväll: Bytet förberett. one.coms webrot listad: vanlig WordPress plus `google6c9ba413e5bc49e7.html` (den andra
  ägarens verifiering i Search Console, sparas vid rensningen). Mattias egen verifieringsfil `googleed06f624d30181b0.html` ligger
  i rotmappen. Förhandsvisningen `deploy.ps1 -Mal onecom -Bytet` utan fel: bara `.htaccess`, `index.php` och `robots.txt` skrivs
  över, tyskan dold i kopian (sv, en). Testsidan har inga utkast (`utkast.json` saknas) och inga placerade servicehus
  (`service/karta.json` saknas). users.json: mattias, andreas, tilde. one.com uppgraderat till PHP 8.5 (Mattias), samma som lokalt
  och Strato. Väntar på Mattias ja till `-Skarpt`.
- 2026-12-09 kväll: **Bytet gjort** (Mattias ja): `deploy.ps1 -Mal onecom -Bytet -Skarpt -Ja`, kopian i
  `C:\Web\Dragsö-bytet\2026-12-09_2028\`. www.dragso.se visar nya sajten utan noindex, sv + en (de → 302 till svenska),
  sitemap.xml 92 adresser, robots.txt rätt, data/ och cms/storage/ ger 403, /flytt 404, /service svarar, båda google*.html 200.
  `omdirigeringar.py --bas https://www.dragso.se`: 206 adresser, 0 fel. Kvar: Mattias Verifiera i Search Console, publicera en
  gång i CMS:et, formulären, sedan rensa WordPress (steg 7) och sitemap i Search Console.
- 2026-12-09 kväll: **Tyskan påslagen på dragso.se** (Mattias, före verifieringen i Search Console, trots att texten är ett
  AI-utkast som inte granskats). `published: true` för de i `cms/storage/i18n/languages.json` och de i `data/languages.*`,
  hämtade, ändrade med PHP, kontrollerade oförändrade, uppladdade. `site.de.*` från testsidan låg redan på servern.
- 2026-12-09 kväll: Mattias verifierad ägare i Search Console (HTML-fil). WordPress rensat ur webroten (lösa filer borttagna,
  mapparna wp-admin/wp-includes/wp-content/.tmb borttagna samma kväll; flytt till httpd.private gick inte, annat filsystem).
  Kontot mattias på dragso.se fick e-post mattias.lama@gmail.com i users.json; Glömt lösenord fungerade, så SMTP från one.com
  fungerar. Kvar: publicera en gång, formulären, /service, sitemap i Search Console, WordPress-databasen (fråga 5).
- 2026-12-09 kväll: Felanmälan med foto gav vit sida på dragso.se: odefinierad `$err` i formulärmodulen (bara bildfält) och
  one.com visar PHP-varningar, så omdirigeringen till Tack stoppades. Rättat i cms-core 2.4.4 (synkat, hjalp.html/nytt.json)
  och `.user.ini` (display_errors Off, log_errors On). Uppladdat till testsidan och dragso.se (Mattias ja). Committat och pushat.
  WordPress-databasen `dragso_se` borttagen av Mattias i one.coms kontrollpanel samma kväll (`dragso_seservice` kvar).
  Sitemap inskickad i Search Console (live-testet godkänt).
- 2026-12-09 kväll: 3D-kartans flik också på På plats (Mattias): `pa-plats.php` laddar `includes/karta3d.php` som Upplev.
  Provat lokalt i Edge (dator/mobil, ljust/mörkt, inga konsolfel). Uppladdat till testsidan och dragso.se.
- 2026-12-09 kväll: cms-core 2.4.5 (länkknapparna i rak rad) och 2.4.6: texten i en länk med 🔗-knapp sparade knappens text
  med (startsidans Företagsboende blev "🔗 Företagsboende🔗 Företagsboende"). Rättat i editorn (knappen lyfts ut under
  redigeringen), provat i en kopia med Playwright (gamla editorn återskapade felet, nya sparar rätt). Bara den texten var
  drabbad (alla 138 sidor i sitemap genomsökta); rättad i data/site.json och site.js på dragso.se (hämtad, ändrad med PHP,
  kontrollerad oförändrad). Uppladdat till testsidan och dragso.se. Säkerhetskopior: one.coms Backup & Restore (Fas 6 steg 8).
- 2026-12-09 kväll: **cms-core 2.5.0: översättningarna i redigeringsläget** (Mattias förslag, skissen
  https://claude.ai/artifact/C88JDDKnjigToX12pEY8Bw godkänd). Ändras en översatt text på svenska kommer en ruta med
  engelska och tyska när man lämnar fältet (*Ändra på alla språk* / *Senare*). Bara siffror ändrade (pris, tid, år) byts
  direkt på alla språk med en notis (*Visa språken* / *Bara svenska*); Ångra tar dem också. Redigering direkt på
  `/en/…?edit` och `/de/…?edit` (*Den här sidan på* i sidväljaren), streckad ram = inte översatt. Översättningarna ligger i
  utkastet och sparas vid Publicera. Provat i en kopia med Playwright (dator och mobil): sifferbyte, rutan, Publicera
  (en.json/de.json och site.en.json rätt, källtexten = den publicerade), Ångra, /en/ med bildklick och Publicera.
  Ångra tar också översättningarna från rutan, och rutan stängs om den svenska ändringen ångras. Uppladdat till testsidan
  och dragso.se (Mattias ja). Ändrade översättningar visar den gamla texten tills de uppdateras (Mattias: behåll).
- 2026-12-10: Andreas har vidarebefordrat dragsocamping.com till dragso.se/en (one.com, upp till 90 min). Skyddsnät om
  sökvägen följer med: `/en/<gammalt namn>` (t.ex. /en/naval-cabins) → rätt sida via dragsocamping.php (regel i .htaccess
  och router.php, listan flyttad till `includes/dragsocamping-karta.php`). På testsidan och dragso.se (Mattias ja).
  Mattias ber Andreas peka domänen på dragso.se-webbplatsen i stället, så att dragsocamping.php tar hand om alla adresser.
- 2026-12-10: dragsocamping.com: Andreas ändrade från ram till vanlig vidarebefordran (308 till https://www.dragso.se/en, utan
  sökvägen). Mattias: räcker så. **Betala faktura** (`betala.php`, /en/betala): ersätter dragsocamping.com/payment, där
  Flywires formulär var inbäddat. Nu en knapp till Flywires egen betalsida (`payment.flywire.com/pay/payment?destination=…`,
  koden från gamla sidan, provad: visar "Dragsö Camping & Stugby receives kr"), inget externt laddas. Checkout v2 (Andreas
  länk) kräver API-session och skript, inte använt. Innehållet `pages.betala` (sv/en/de, AI-utkast) med `tools/betala-in.php`;
  sidan i `pages`/`page_content` i config. /payment → betala i `includes/dragsocamping-karta.php`. På testsidan och dragso.se (Mattias ja). one.com:s PHP skriver kartans decimaltal med 17 siffror, lokalt kortare: samma värden.
- 2026-12-10: Andreas: Betala bara för utländska gäster (länken skickas i fakturan), inte på svenska. `DR_UTAN_HUVUDSPRAK`
  (includes/site.php): /betala → 301 /en/betala (utom ?edit), ingen sv i sitemap/hreflang (`dr_hreflang()`)/sökningen.
  Knapp på kontaktsidan bara en/de: Pay your booking / Buchung bezahlen → /en|de/betala. På testsidan och dragso.se (Mattias ja).
- 2026-12-10: Språkbugg: på /en/betala ledde SV tillbaka till engelska; nu svenska startsidan (header.php). Skarpt (Mattias ja).
  /uh → Uthyrning (tolkades som språk). Skarpt (Mattias ja). Gamla Pretty Links (45 st, backupen) jämförda: 24 fungerar via
  .htaccess utan räkning, 19 ger 404 (broschyr a–l 2025, s, Freedomtravel, frisk, NH m.fl.): frågat Andreas vilka som ska leva.
  **cms-core 2.5.1:** spårlänkar 1–40 tecken (språkkoderna spärrade), stora/små bokstäver lika, två bokstäver lämnas från
  språkregeln till l.php (cms_lang), require_once i l.php; test/statistik/lankar.php. De 24 kortlänkarna flyttade från .htaccess
  till spårlänkar (`tools/sparlankar-in.php`, behåller Andreas egna: test, pay, bezahlen, scr); F01–F04 → /fo1–4.
  mall.php-regeln {0,59} + NC. På testsidan, klicken räknas. Skarpt samma dag (Mattias ja): lankar.json först (24 nya + Andreas 4 = 28, hash kollad), sedan koden; alla länkar provade på dragso.se. /d → www.dragsosportfishing.se (Andreas, spårlänk på dragso.se, 29 totalt); övriga döda gamla länkar får vara enligt Andreas.
- 2026-12-12: Andreas: ikonen syns inte i Google. Kontrollerat: favicon.ico (16/32/48), ikon.svg, apple-touch och manifest
  finns, svarar 200 för Googlebot, robots.txt stänger bara /cms/; Google hämtar ikonen separat, tar dagar–veckor.
  Andreas: kontaktformuläret saknades på engelska/tyska (var medvetet: formulären gick inte att översätta).
  **cms-core 2.8.0: formulären på alla språk.** Modulen formular lämnar sina texter till Språk via ny krok
  `translate_fields` i sprak (nycklar `formular.@<form>.…`, `formular.ui.*`, grupper "Formulär: …", publiceras inte i
  site.<kod>.json utan läses ur i18n/<kod>.json). Listvalens värden, inskicket och mejlet på svenska; mejlet säger språket.
  `form_main_language_only` i config (Dragsö: felanmalan, som översätter sig själv i webbläsaren). kontakt.php visar
  förfrågan på alla språk (felanmälningsrutan bara sv). Avbokningen (block på Bokningsregler) blir också översatt.
  Översättningar en/de (AI-utkast, 63 per språk) med `tools/formular-oversattning-in.php`. Test: cms-core
  test/formular/sprak.php. På testsidan (i18n hash kollad, config.php +3 rader). Skarpt samma dag (Mattias ja): skriptet
  mot dragso.se:s egna en/de.json (ingen formular.json där, 63 nya per språk, hash kollad före uppladdning), raden i dragso.se:s
  config.php, sedan koden (16 filer). Provat: /kontakt, /en/kontakt, /de/kontakt, avbokningen på /en, felanmälan, /cms/.
