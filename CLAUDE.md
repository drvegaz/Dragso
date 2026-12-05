# Dragsö Camping – ny webbplats (förstudie)

Mattias funderar på att bygga om webbplatsen för Dragsö Camping & Stugby i Karlskrona (en kompis äger campingen).
Inget är bestämt eller byggt än. `analys.html` är analysen som skickas till ägaren (skriven för en icke-teknisk läsare).
Analysen gjordes 2026-11-11 utifrån det som syns publikt.

## Nuläge

- **Webbplats:** https://www.dragso.se – WordPress hos one.com (PHP 8.2, `usercontent.one`), tema "Ronneby" (DFD),
  WPBakery, Slider Revolution, WP Rocket, Complianz (cookies), SureForms, Google Site Kit. Cirka 88 sidor
  (`/wp-json/wp/v2/pages` är öppet). Startsidan: 33 css + 30 js, men snabb (TTFB < 0,1 s) tack vare WP Rocket.
- **Engelska:** separat domän dragsocamping.com. Systersajter som länkas: havsviken.se, ronnebyhavscamping.se, halloweek.se.
- **Bokning:** https://boka.dragso.se – **TurBo2an från paxess** ("Turbo online" i titeln), egen server
  (IIS/ASP.NET), frontend jQuery + Vue + Bootstrap Material + Google Maps. Visas på dragso.se/boka-online/ som iframe;
  övriga bokningsknappar länkar direkt dit.

## Bokningens API (odokumenterat, publikt – används av bokningssidan själv)

- `GET /api/pool/loadPools` → `{status, pools:[…]}`: 17 kategorier med `poolId, title, subtitle, image, description,
  price, flexPrice, flexPriceInfo, discountKr, discountPercent, newPrice, beds, extraBeds, campingTomtBredd,
  campingTomtLangd, poolCategory, bookingPossible, bookByMap, objectNumberMandatory, nonBookableReason1/2,
  caravanEnabled, extraPools` m.fl.
- `/api/pool/poolAvailable`, `/api/pool/loadPoolCalendar` – tillgänglighet/kalender.
- `/api/map/getMap`, `/api/map/getAvailablePools` – områdeskarta och lediga platser (platsval på karta).
- Sökformuläret: `poolType` (0 camping, 1 stugor, 3 rum, 4 övrigt), `arrival`, `departure`, `adults`, `childs`,
  `discountCode`. Sidan läser URL-parametrar (UrlSearchParams-polyfill) – **otestat** om en djuplänk med förvald
  kategori/datum fungerar.
- En testkategori "Kanot test" (poolId KONF, 1 200 kr) syns publikt – nämnt för ägaren.

**Använd inte API:t i en ny sajt utan att ägaren har fått OK från paxess.** Gör bara läsande anrop, få och
försiktigt; det är kundens leverantörs system.

## Rekommendation (i analysen)

1. Ny webbplats + bokningen som i dag (länk/iframe) – rekommenderat.
2. Som 1 + aktuella priser per stug-/platssida och "Boka"-knapp med rätt kategori – kräver paxess OK.
3. Byta bokningssystem – ägarens affärsbeslut, inte del av webbprojektet.

Öppna frågor till ägaren: avtalet med paxess (dokumentation/widget?), engelska sajten och systersajterna,
vilka av de 88 sidorna som behövs, vem som uppdaterar i dag.

## Designförslag

Beslut 2026-11-11: nivå 1 (ny sajt, bokningen orörd). `design/index.html` är förslaget: en fil med fyra vyer via hash
(#start, #boende, #orlogsbyn, #camping), bilder i `design/img/` hämtade från dragso.se. Publicerad som artifact
https://claude.ai/artifact/7HZ6WSghh4ZHsHBLKB1ZBS (privat tills Mattias delar den). Alla Boka-knappar → boka.dragso.se.

Förslag på upplägg efter besökarnas resor (2026-12-03, till Andreas; beslutat att bygga, se nedan): https://claude.ai/artifact/1vHsvWCsqMKHPQDsgfwUx9
(sju besöksgrupper, meny utan undermenyer, startsidan med fyra dörrar, nya sidorna Över dagen, På plats och Inför ankomst, sidfot med alla sidor).

Git: github.com/drvegaz/Dragso (privat, push via HTTPS – SSH-nyckel saknas). Testsidan är dragso.arcticweb.se
(Vercel och den statiska exporten togs bort 2026-12-02).

## Ombyggnad efter besökarnas resor (beslut 2026-12-03)

Mattias har bestämt att hela sajten byggs om enligt förslaget (https://claude.ai/artifact/1vHsvWCsqMKHPQDsgfwUx9,
kopia i `design/forslag-besokare/`). **Planen och statusen står i `PLAN-ombyggnad.md`. Läs den först och uppdatera den
efter varje arbetspass.** Testsidan visar grenen `ombyggnad` sedan 2026-12-04 (fas 1–2).

## Sajten (påbörjad 2026-11-12)

Beslut: PHP-sidor som ritas på servern (som PIFAST), för egna adresser per sida och språk (SEO). Byggs innan ägaren
svarat på designen. 18 sidor (adresser `/`, `/boende`, …, `/en/camping`): start, boende, camping, ställplatser,
aktiviteter, hitta hit, kontakt, jul och nyår, integritet, och nio stugsidor (Örlogsbyn, Stugsviter, Världsarvsbyn,
Fiskebyn, Skärgårdsbyn 4/3, Strandstugan, Dragsöstugan, Vandrarhemsrum). Husbåten är såld (2026-12-02): sidan borta,
/husbaten → /boende (301), och kort på Boende vars sida inte finns visas inte (boende.php). **Sidorna står på ett ställe:**
`pages` och `page_content` i `cms/site/config.php` (och `config.exempel.php`); `dr_url()`, sitemap och exporten läser
därifrån. Ny sida: lägg till filen + `pages.<namn>` i site.json + raderna i båda config-filerna.
- Stugsidor: `includes/cabin.php` är mallen; sidfilen är tre rader (`$cabin = 'fiskebyn'; require …`). `bookByPhone` i
  pages.<stuga> ger Ring-knappen i stället för Boka (användes av Husbåten, som är såld).

- `data/site.json`: allt innehåll, också knappar (`ui`, med platshållare `{pris}`, `{telefon}`). Sökvägarna används som
  `data-cms`. `includes/site.php`: `dr_text()`, `dr_img()` (bildbeskrivning i `<bild>Alt`), `dr_price()`, `dr_url()`.
- `includes/partials/header.php` / `footer.php`, `assets/css/site.css` (från designförslaget), `assets/js/site.js`.
- Språk: cms-core-modulen `sprak` (`lang.php`), `.htaccess` gör `/en/…`. Engelska är översatt (754 texter, via
  AI-flödet) men bara lokalt – `data/site.en.*` och `cms/storage/` ligger inte i git. Första uppladdningen tar med
  dem (`deploy.ps1 -ForstaGangen`).
- Lediga datum (2026-12-02, samma som På Hörnet): stugsidorna (`includes/cabin.php`) visar en kalender (`assets/js/lediga.js`) som hämtar `/api/lediga.php?stuga=<sida>&m=YYYY-MM`. Den läser bokningens `loadPoolCalendar` och sparar svaret en timme i `cms/storage/lediga/`. Sida → kategori i `includes/lediga.php` (ÖRLOGSBY, STUGSVIT, SS7, SS6, CS4, CS3, CS2, CS16, VHEM). Tolv månader, pris per natt, gult = sista lediga. Gästen kan välja nätter (klick på ankomst, klick på sista natten) och trycka Boka, som öppnar /boka med datumen och stugan (2026-12-04). Leverantören gav OK för På Hörnet 2026-12-01; Andreas bekräftade att det gäller Dragsö också (/flytt, frågan paxess, 2026-12-02).
- Boka (2026-12-02): `boka.php` bäddar in bokningen (iframe, som gamla /boka-online/ och På Hörnet), och alla Boka-knappar går dit via `dr_url('boka')` (ingen ny flik). `/boka-online` → `/boka` i .htaccess. Bokningen läser `?arrival, departure, adults, children, poolid, poolType` (provat 2026-12-04): `dr_boka_url()` / `dr_booking_src()` i site.php skickar vidare det gästen valt; Lediga platser (datum, gäster, kategori) och stugsidorna (stugan) använder det, med poolid visas bara den kategorin.
- PROTOTYP Hitta boende (2026-12-02, för Andreas): `/boka-karta` (`boka-karta.php`, `assets/js/boka-karta.js`, `/api/sok.php` → `includes/sok.php`). Datum och gäster → alla kategorier med pris för vistelsen eller orsak (t.ex. Lör-Lör), och lediga platser som prickar på områdeskartan (`assets/img/omradeskarta.jpg`, kopierad från bokningens getMap; koordinater från getAvailablePools). Ca 32 anrop per ny sökning (parallellt, ~7 s), sparas 10 min i `cms/storage/sok/`. Inte i config/meny/sitemap. Boka öppnar dagens bokning (valet kan inte skickas med). Ta bort eller bestäm innan skarpt.
- Färger (2026-12-02): Dragsöblå med blå sidfot (Andreas val) i :root i site.css, också mörkt läge. --falu är Boka-knappen (blå, namnet kvar), --rod felmeddelanden. Ljust läge skilde inte avsnitten åt (#f5f9fc mot vitt), så 2026-12-03 kom färgförslag för
  avsnitten tillbaka på testsidan (`assets/css/teman.css`, `assets/js/teman.js`, bara när !dr_is_live(), ?tema=isbla|gra|sand|djupbla|linjer|mork|nu):
  samma blå, olika bakgrund på .band-alt/.mer. När Mattias valt: flytta värdena till :root i site.css och ta bort filerna.
  Menyn är blå (#028dea, mörkt läge #035a92) som på gamla dragso.se (Andreas 2026-12-03): vit fet text (≥18,7 px, eftersom
  vitt på #028dea bara är 3,5:1), vit Boka-knapp med mörkblå text, alltid vita loggan. `assets/img/logo.png` är genomskinlig.
- Stugbilder (2026-12-02): `tools/hamta-stugbilder.py` hämtar bilder, planlösningar och 360-visningar (iPanorama, /wp-json/ipanorama/v1/item/<id>) från gamla stugsidorna till `assets/img/stugor/<stuga>/` och `assets/img/360/<stuga>/` och skriver `tools/stugbilder.json` (fälten gallery, plan, tours i pages.<stuga>). Mosaik + bildvisare + 360 i `includes/cabin.php` och `assets/js/bilder.js`; Pannellum 2.5.6 (MIT) ligger i `assets/lib/pannellum/` (inget externt). Kör om före bytet om Andreas lagt till bilder, och gå igenom allt material på gamla sajten (plan i `design/seo-analys.html`).
- Flyttlistan (2026-12-02): `python tools/flyttlista.py` (med lokal server på 8766) går igenom alla sidor på gamla dragso.se och jämför med nya sajten: vart adressen leder, andel text, bilder (bildavtryck), PDF:er, formulär, 360, Google-titlar och klick (Search Console-exporten). Skriver `design/flyttlista.html` (testsidan: /flyttlista.html) och `tools/flyttlista.json`. KEEP och QR i skriptet = sidor med egen adress; uppdatera QR när Andreas skickar listan. BORTTAGNA = sidor som tagits bort med avsikt (husbaten). `--fran-json` bygger om listan och /flytt-siffrorna från
  den sparade json-filen utan att hämta något (cachen `tools/.flytt-cache` är tom: en full körning hämtar hela gamla sajten igen).
- Flytten (2026-12-02): `/flytt` (`flytt.php`, bara testsidan) visar framsteg och frågorna till Andreas, som han svarar på direkt (`api/flytt.php`, svar och uppladdade bilder i `cms/storage/flytt/` på servern). Plan, status och frågor i `includes/flytt-plan.php` – ändra status där när något blir klart. Siffror från `tools/flyttlista.py` (`includes/flytt-status.json`). Öppen utan länk sedan 2026-12-04 (`FLYTT_OPPEN` i `includes/flytt-access.php`; svar utan länk sparas som Andreas). Personliga länkar fungerar fortfarande: `python tools/flytt-nyckel.py "Namn"`, ladda sedan upp `cms/storage/flytt/nycklar.json`. Det obesvarade står överst, det besvarade (också `'klar' => true` i flytt-plan.php) är hopfällt.
- QR-koder och felanmälan (2026-12-02): Andreas kortlänkar (FV1–4, FO1–4, FC1–2, DU, FT, FTT, TF, ankomst, so, sb, ba, HG, icj1, review, c) är 302-regler i .htaccess, före språkreglerna (flera koder har två bokstäver). Felanmälan är ett formulär (felanmalan i formular-start.json) på `felanmalan.php`, som fyller i plats/vad från ?plats=v2 / ?vad=dusch; ersätter 14 SureForms-formulär. Sidan är dold för Google och sitemap (DR_HIDDEN_PAGES). Mottagare saknas tills Andreas svarat. /1 (skärmbild från WP) flyttas inte.
- Omgjord import (2026-12-02 kväll): `hamta-sidor.py` tar nu med temats rubrikmoduler, fetstil (lista/underrubrik),
  bakgrundsbilder i CSS, knappar som länkknappar (`new_href`), hoppar över mobilkopior (vc_hidden-lg) och dubbletter.
  `--bara a,b` gör bara de sidorna. Länkar i texten och bildrutor (dfd-info-banner) blir länkknappar; vaga länktexter
  ("här", "Läs mer") får text efter adressen/sidan (`ETIKETT_ADRESS`, `ETIKETT_SIDA`, `SIDTITEL`); mobilkopior
  (vc_hidden-lg, dfd_vc_hidden-lg) hoppas över men deras bilder behålls. Alla 49 textsidor är omgjorda på testsidan med engelska och tyska (gamla översättningar
  återanvända rad för rad där de passade, resten nyöversatt). Google-titlar/beskrivningar behölls från servern.
  Mallen: toppbild över hela bredden för liggande foton (4:3–3:1, minst 760 px), annars visas den hel i texten (också med `heroITexten: true`, Bäddsoffa); toppbilderna valda för hand 2026-12-03 (importen tog första bilden), upprepad rubrik döljs, e-post/telefon blir länkar (`dr_link_text`).
- Flyttade sidor (2026-12-02): 30 sidor från gamla dragso.se med samma adress (`tools/hamta-sidor.py` → sidfiler `<namn>.php`, `includes/sidor.php`, .htaccess-blocket "# Sidor från gamla sajten", `tools/sidor-import.json`; innehållet läggs in med `php tools/sidor-in.php <in> <ut> [ersätt,sidor]`). Mall `includes/textsida.php`: sections [{title, body, image?, imageAlt?}] (avsnitt med bild = ruta med bilden under
  rubriken, t.ex. affischerna på Skattjakt; bakgrundsbilder i WordPress följde inte med importen) där tom rad = stycke, "• " = lista, " | " = tabell; gallery, links, seoTitle (knappen Google). Adresser i två led (aktiviteter/sommarprogram) via CMS_PAGE (cms-core 1.17.1) och omskrivning i .htaccess/router.php; korta /sommarprogram 301 till den långa. Handgjorda sidor i `tools/sidor-manuellt.json` (ankomst). Bilder i `assets/img/sidor/`, PDF:er i `assets/pdf/`.
- Omdirigeringar (2026-12-02): blocket "# Övriga gamla adresser från WordPress" i .htaccess (360-visningar, gamla PDF:er/kartor → senaste versionen i assets/pdf med 302, namnbyten, gamla sitemaps, temats demoinnehåll 410). `python tools/omdirigeringar.py [--bas …]` testar 202 gamla adresser (sidor, Search Console, PDF:er, QR, WordPress); kör det mot skarpa sajten efter bytet. Vid bytet: behåll /wp-content/uploads som statiska filer (skript avstängda), flytta gamla WordPress-koden utom räckhåll från webben. Nytt sommarprogram/karta: byt filen i assets/pdf och reglerna.
- Typsnitten ligger i `assets/fonts/` (latin + latin-ext), inte Google Fonts – integritetssidan säger att inget hämtas
  från andra företag. Lägg inte tillbaka externa typsnitt, statistik eller inbäddningar utan att ändra den sidan.
- `.htaccess`: www + HTTPS, 16 regler som skickar dagens 88 WordPress-adresser vidare (301), `/sitemap.xml` →
  `sitemap.php`, språk och sidor utan `.php`. `router.php` gör inte omdirigeringarna (bara Apache).
- Formulär: modulen `formular`, `cms/site/formular-start.json` = "Skicka en förfrågan" och "Felanmälan" (med bild)
  på kontakt.php, med mottagarna info@dragso.se och andreas@dragso.se
  (Andreas svar på /flytt 2026-12-02). Bara på svenska – formulärens texter kan inte översättas än
  (steg 5 i PLAN-sprak.md); den engelska kontaktsidan hänvisar till e-post.
- Tyska är tillagd lokalt men dold och oöversatt (5 instruktionsdelar à ca 22 000 tecken).
- `tools/deploy.ps1 [-Mal strato|onecom] [-Skarpt] [-ForstaGangen]` (WinSCP; sparade webbplatser "strato" (Remote /kunder/dragso = https://dragso.arcticweb.se) och
  "dragso", fyll i Remote per mål) – inte provkörd. -ForstaGangen laddar också upp data/site.json, cms/storage/i18n/
  och `cms/site/config.server.php` (görs lokalt från config.exempel.php, tillfälligt lösenord + must_change, ej i git)
  som config.php. Testserver: **Strato** (2026-11-12: mappar /drvegaz, /labb, /arcticweb, /kunder/{dragso,trosso,pifast}, /privat; domänerna kopplade, https bara på huvuddomänerna än). Kräver PHP 8.1+; Strato kör PHP 8.5 (samma som lokalt).
- Sökmotorer: sidorna säger noindex (rubrik + meta) så länge site_url inte är https://www.dragso.se (`dr_is_live()`).
- cms-core 1.18.0 synkat in i `cms/` (i git, som PIFAST; bildbiblioteket 2026-12-02, nyheter i `cms/site/nytt.json`). `cms/site/config.php` är lokal och utanför git;
  `cms/site/config.exempel.php` har samma inställningar utan lösenord. `cms/site/ordlista-start.json` = startordlistan.
- **Köra lokalt:** `php -S localhost:8766 router.php` i mappen, CMS på `http://localhost:8766/cms/` (test / testlosen123,
  bara i den lokala config.php). `router.php` gör samma sak som `.htaccess` för PHP:s inbyggda server.
- **Tillagt 2026-12-02:**
  - **Statistik:** modulen statistik är på (`stat.js` i `dr_head()`, `data-stat="Boka"` på Boka-knapparna, spårlänkar sist
    i `.htaccess` och i `router.php`). Integritetssidan beskriver det, också på engelska.
  - **JSON-LD:** `dr_jsonld()` (schema.org Campground) på startsidan, med adress/telefon/öppettider från innehållet.
  - **Bildstorlekar:** kör `python tools/bildstorlekar.py` efter nya bilder i `assets/img`. `dr_img()` skriver srcset
    (inte i ?edit). Ladda upp `assets/storlek/`.
  - **"Mer om …":** `includes/partials/mer.php` visar `pages.<sida>.more` på huvudsidorna (gammal text som saknades).
    Innehållet ligger i `tools/mer.json` och läggs in med `tools/mer-in.php`, bara på svenska.
  - **Felanmälan:** visar bara utrustningen i servicehuset (`DR_FEL_UTRUSTNING` i `felanmalan.php`, från de gamla
    formulären). Texterna visas på mobilens språk (sv/en/de, `includes/felanmalan-sprak.php`), men det som skickas in
    är på svenska. Mottagare: info@ och andreas@. Testsidan skickar mejlen på riktigt (ingen `mail_redirect`).
  - **Sidor från gamla sajten:** 51 st, varav omgång 2 i `SIDOR` i `hamta-sidor.py`. `ERSATT` i `flyttlista.py`
    listar de sidor som ersatts med avsikt.
  - **Områdeskartan** (`omradeskarta.php`, egen sidfil, `EGNA_SIDOR` i `hamta-sidor.py`): kartan med zoom och lediga
    platser via `/api/sok.php`. `/boka-karta` skickas dit.
  - **Google-titlar:** 14 förslag i `includes/titlar.php`, som Andreas godkänner på /flytt. Därefter läggs de in som
    `pages.<sida>.seoTitle` och `summary`. Alla sidor läser seoTitle.
  - **Områdeskartan i CMS:et** (2026-12-03): modulen `karta` (`cms/site/modules/karta/`, egen för Dragsö) under *Mer*. Kartbild,
    punkter (aktiviteter/service: läge, namn, text, ikon, flikar, Läs mer, animation) och platsnummer ligger i site.json → `karta`
    och ändras genom att dra och klicka på kartan. Sidorna läser via `dr_karta()` (`includes/karta-data.php`); utan `karta` i
    innehållet används `includes/karta-lager.php` och `includes/platser.json` som förut. `tools/karta-in.php` flyttade in dem
    (gjort lokalt och på testsidan, med en/de som godkända översättningar, nyckel `karta.punkter.@<id>.namn`). Görs på den
    skarpa sajten vid bytet. Lediga platser placerar prickarna efter bokningens karta (DR_SOK_KARTA), så en ny kartbild måste ha samma utsnitt. Platsnummer som
    saknades (bokade vid importen) lades till med `tools/platser-in.php` (2026-12-04, 322 platser); 106 platser i platsstorlekarna
    finns aldrig i bokningen på nätet (inte heller vid midsommar) och placeras för hand: kartmodulen listar dem under
    Platsnummer → Saknas på kartan. Lediga platser börjar med "Hur vill du bo?" (?typ=husvagn|husbil|talt|stuga|rum): husvagn döljer
    DR_BARA_HUSBIL och tält, längd och bil fälls ut till höger om den valda knappen (.sok-fordon, order; mobilen: knapparna sveps i sidled, längd/bil på en rad under), hur djup platsen måste vara står i listan (kravRad), byte husvagn↔husbil fäller ihop en kopia (.spoke) medan lådan fälls ut, mobilen fäller ihop formuläret efter sökningen (.ihop, Ändra), dagspilarna sitter i datumfältet (data-dagpilar).
  - **Tyska:** ett AI-utkast (1 374 texter) ligger i `cms/storage/i18n/de.json` på testsidan, med en kopia i
    `tools/oversattning-de.json`. Språket visas på testsidan. **Vid bytet ska tyskan vara dold** (published: false i
    `cms/storage/i18n/languages.json`) tills Andreas har sagt ja och texten är granskad.
  - **Engelska** för de flyttade sidorna och "Mer om …" (468 texter, AI) inlagd 2026-12-02. Kopia i
    `tools/oversattning-en.json`. Hela sajten finns nu på engelska.
  - **Andreas sa ja till offerten** (20 000 kr + moms) 2026-12-02.
  - **Google-titlarna** (alla 14, godkända på /flytt) ligger som `seoTitle`/`summary` på testsidan, med engelska och tyska
    versioner (godkända översättningar).
  - **Kartsökningen på tre språk:** texterna i `includes/karta-sprak.php` (sidan + skriptet via `data-texter`). Bokningens
    kategorinamn och orsaker är svenska från paxess och översätts med listan `termer` (hela ord). API:t ger `kod` vid fel.
  - **Gallerier i CMS:et (cms-core 1.18.0):** `'image_lists' => ['pages.*.gallery']` (båda config-filerna och testsidans). Stugsidorna
    och textsidorna märker galleriet med `data-cms-gallery` (också tomt i ?edit). Knappen "Ändra bilderna": flytta, ta bort,
    beskrivningar, ladda upp flera. Uppladdade bilder får 480/960/1600 px i `uploads/cms/storlek/`; `dr_srcset()` använder
    `cms_srcset()` för dem. Ändringen syns på sidan efter publicering.
  - **Områdeskartan framlyft** (Andreas 2026-12-02: nio av tio som ringer frågar var kartan och platsen finns): i huvudmenyn
    efter Camping (nav i site.json, en/de), stor ruta på start och Camping, smal rad på Boka och sidorna om platser/ankomst
    (`includes/partials/karta-cta.php`). **Hitta din plats** överst på /omradeskarta (`assets/js/hitta-plats.js`): nummer →
    zoom och markering. Lägen i `includes/platser.json` (298 st, från bokningens lediga platser maj 2027; tältplatser T1–T29,
    röd zon saknas). `/plats/612` (.htaccess, 302) och `?plats=612` visar platsen direkt.
  - **Två kartsidor** (Mattias 2026-12-02; den gamla sidan hade sökning, flikar och formulär på för många ställen):
    **Hitta på området** = `/omradeskarta` (för den som är på plats): kartan till vänster, panelen till höger med ett sökfält
    (nummer → platsen markeras, ord som "dusch" → listan och ikonerna filtreras; `hitta-plats.js`), filtren Allt /
    Aktiviteter & bad / Service (`karta-lager.js`, `data-enkel`: enkel ruta, inga animationer), listan och länken till lediga.
    Panelen är lika hög som kartan på dator (`.hitta-panel` absolut inuti rutnätet); mobil: sök och filter, karta, lista
    (`display: contents`). **Lediga platser** = `/lediga-platser` (`lediga-platser.php`, för den som planerar): datum,
    karta med prickar, lista med pris, Boka (`boka-karta.js`). Inte i menyn; länkas från Boka/Camping/start (karta-cta),
    stugsidorna (`cabin.php`) och Hitta på området. `/boka-karta` och `/omradeskarta?arrival=…` skickas dit.
    `?ikvall` = sök i natt direkt (länkarna "i kväll" på start, Boende, Över dagen, 2026-12-04). En natt först (högsäsong öppnar för
    en natt, Andreas); är inget ledigt och bokningen säger "minst N nätter" söks N nätter direkt, med en rad om det. Dagen före / Nästa dag flyttar
    vistelsen, inget ledigt = röd ruta och en lapp på kartan, typerna och kategorierna kan väljas flera samtidigt.
    Rubriker och knapptexter i `includes/karta-sprak.php` ('hitta', 'lediga'), inte i CMS:et (titeln för lediga läses från
    pages.lediga-platser om den finns). Knappen **Zoner** på kartan (`includes/partials/karta-zoner.php`) visar
    zonförklaringen och texten pages.omradeskarta.sections. Punkter med `kolla` visas inte. Animationerna och livet på ön
    finns bara på /karta-labb (stannar på testsidan, Mattias arbetar med det). Testsidans config.php har lediga-platser.
  - **Områdeskartan med lager (PROTOTYP):** flikarna Aktiviteter, Bad, Service och Lediga platser (`data-lager` på `<main>`,
    `?lager=service`). 22 punkter med text på sv/en/de i `includes/karta-lager.php` (x/y i procent på kartbilden; flytta
    dem om kartan byts). Klick eller tryck: inzoomat utsnitt av kartan och en CSS/SVG-animation (mallarna `anim-*` i
    `omradeskarta.php`). "Var är jag?" använder GPS och `DR_SOK_KARTA`. Skript `assets/js/karta-lager.js`. Punkter med
    `kolla` döljs; alla bekräftade av Mattias 2026-12-03, inga kvar.
  - **LABB `/karta-labb`** (`karta-labb.php`, dold för Google/sitemap via DR_HIDDEN_PAGES, inte i menyn): områdeskartan över hela
    skärmen, panel till höger (flikar, lista, sökning) som kan fällas ihop, dra kartan med musen. Samma skript som
    omradeskarta.php (`boka-karta.js` täcker ytan när `<main>` har `karta-labb`). Animationsmallarna i
    `includes/partials/karta-anim.php`. Blir det bra: flytta upplägget till omradeskarta.php och ta bort labbet.
    Labbet har också animationerna direkt på kartan (`data-paanim`, enkel ruta vid klick) och liv på ön
    (`includes/partials/karta-liv.php`, SVG i kartbildens koordinater 2400 × 1694): skärgårdsbåten åker genom sundet in mot
    stan och tillbaka (originalbåten i bilden täcks av en vattenfärgad fläck), segelbåt, motorbåt, flaggor, måsar, glitter,
    molnskugga.
  - **Säsonger** (cms-core 1.21, 2026-12-03): `hoursSeasons` i modulen oppettider (datum MM-DD varje år, egna grupper).
    Reglerna i `cms/modules/oppettider/tider.php`; `dr_hours_now()` väljer säsongen eller `hours` för rutan och sidfoten,
    "Andra tider under året" visar resten, JSON-LD får validFrom/validThrough. Högsäsongens tider väntar på Andreas.
  - **Öppettider** (2026-12-03): allt från modulen oppettider. `hours` i sidfoten, `includes/partials/hours.php` och JSON-LD;
    avvikelser (`hoursExceptions`) via `dr_hours_exc()` i `includes/site.php`: veckans dagar under tiderna
    (`includes/partials/hours-exc.php`, rutan och sidfoten) och banner överst (header.php). Faktarutan på startsidan med
    `"hours": true` visar dagens tid (`dr_hours_today()`). Info inför ankomst har fortfarande tiderna i texten.
  - **Högtider** (cms-core 1.22, 2026-12-03): modulen hogtider (Mer → Högtider) styr Jul & nyår, Halloweek och Påsklov i
    menyn (datum varje år eller kring påsk). `dr_hogtider_meny()` och `dr_hogtid_utanfor()` i `includes/site.php`; utanför
    perioden står sidan kvar med "Välkommen tillbaka …" överst. ?hogtid=<id> (och ?jul, ?halloweek) visar den. Innehållet
    flyttades in med `tools/hogtider-in.php` (lokalt och testsidan; görs på skarpa vid bytet). Påsk: 14 dagar före–annandagen.
    Menyn byter till menyknappen när länkarna inte får plats (`.smal`, `assets/js/site.js`), t.ex. på engelska/tyska.
  - **Länkar i texten** (cms-core 1.24, 2026-12-03): textfält med `data-cms-links` (avsnittens body i textsida.php, mer.php,
    karta-zoner.php) har knappen Länk i CMS:et. Sparas som `[text](sidnamn|https://…|mailto:|tel:)`; `dr_link_text()` ritar dem
    (`dr_text_href()`, sidan på rätt språk, okänt mål = bara text). Mat och butik på Ankomst länkar till restaurang-butik.
  - **Spara och block** (cms-core 1.25, 2026-12-03): Spara i CMS:et sparar utan att publicera (`cms/storage/utkast.json`,
    gemensamt; redigeringsläget ritar utkastet via `cms_site()`). Modulen `block` är på för textsidornas avsnitt
    (`block_lists` i config, räknas fram ur `includes/sidor.php` utom omradeskarta): + Lägg till (Text, Bild med text,
    Knappar, Öppettider), flytta, ta bort. `includes/textsida.php` ritar efter `type`. Avsnitten har id (`tools/avsnitt-id.php`,
    gjort lokalt och på testsidan; ids räknas fram ur sida + plats) så att en/de följer med när de flyttas.
  - **Öppettider per grupp** (cms-core 1.26, 2026-12-03): upp till 8 grupper (t.ex. restaurang, food truck, bastuflotten).
    Per grupp `key` (fast namn), "Visa i sidfoten och på startsidan" (`sidfot`) och "Stängt just nu" (`stangt`, `stangtText`).
    `dr_hours_grupper($path, 'sidfot'|'alla'|<key>)` i site.php; sidfoten och startsidan visar `sidfot`, Kontakt alla, och
    Öppettider-avsnittet på textsidorna `grupp` (tomt = alla; knappen 🕒 Vilka tider?). Andreas lägger till grupperna själv. Hitta hit visar bara sidfotsgrupperna (bestämt 2026-12-03). 1.25–1.26 är inte synkat till På Hörnet än.
  - **Sommarprogrammet** (2026-12-04): modulen `program` (Mer → Sommarprogram, `cms/site/modules/program/`, site.json → program:
    händelser `typ` vecka (dagar 1–7, from/to) eller datum, tid/slut HH:MM, namn/plats/info/pris/anm översätts, `for` alla/barn/unga/vuxna).
    Visas som **Händer i dag** överst på På plats (`includes/handelser.php`, `assets/js/handelser.js`: pågår nu, nästa "om 20 min",
    filtret Alla/Barn och unga/Vuxna, i morgon när dagen är slut) och som schema på Sommarprogram (`includes/partials/program.php`,
    bara det som inte varit). `?nu=2026-07-17T15:40` förhandsvisar (inte skarpt). 2026 års program inlagt som exempel
    (`tools/program-in.php`, lokalt och testsidan). Skarpt: lägg 'program' i config.php och kör skriptet vid bytet.
  - **Sparat platsnummer** (2026-12-04): På plats sparar numret från Hitta din plats i localStorage (`dr-plats`, `assets/js/min-plats.js`)
    och visar sedan en liten rad i stället för sökrutan. Integritetssidan nämner det (Cookies och statistik, `tools/integritet-plats-in.php`,
    sv/en/de, lokalt och på testsidan). Görs på skarpa vid bytet om testsidans innehåll inte flyttas över.
  - **Upplev på På plats** (2026-12-04): genvägen Upplev → /aktiviteter först bland genvägarna (Mattias; ikonen `upplev`, en kompass),
    sv/en/de via `tools/paplats-upplev-in.php` och sedan `tools/paplats-upplev-forst.php` (flyttar översättningsnycklarna med) (lokalt och testsidan; görs på skarpa vid bytet). Udda antal genvägar: den första tar hela bredden i mobilen.
  - **Vanliga frågor** (2026-12-04): platssökningen och båttiderna ligger inne i svaren på frågorna vars sida är omradeskarta och
    skargardstrafiken (vanliga-fragor.php), inte som två rutor mellan sökningen och frågorna. Svarstexterna sv/en/de via
    `tools/fragor-svar-in.php` (lokalt och testsidan; görs på skarpa vid bytet).
  - **Andreas FAQ** (2026-12-04): 19 frågor sist i pages.vanliga-fragor.items (sv/en/de), `tools/fragor-andreas-in.php`
    (lokalt och testsidan; görs på skarpa vid bytet). Frågorna läggs sist så att översättningsnycklarna (index) inte flyttas.
  - **Påskens datum** (2026-12-04): `dr_pask_text()` i site.php (via `dr_t()` och `dr_body_html()`, inte i ?edit) byter `{pask}`
    (skärtorsdag–annandag med år), `{pask±N}` (dag från påskdagen; två i rad med – skrivs ihop) och `{paskar}`. Påsken i år t.o.m.
    annandagen, sedan nästa år; `?pask=2026` förhandsvisar (inte skarpt). Påsklov använder dem (`tools/pasklov-datum-in.php`, sv/en/de,
    testsidan; lokalt bara sv – lokala en saknade texterna). Görs på skarpa vid bytet. Hjälptexten nämner koderna.
  - **Aktiviteter i CMS:et** (2026-12-04, Andreas kunde inte lägga till/ta bort): modulen `aktiviteter` (Mer → Aktiviteter,
    `cms/site/modules/aktiviteter/`) styr listorna pages.aktiviteter.top.items och all.items (lägga till, ta bort, flytta, sida, ämne).
    Korten har id (sidans namn), så översättningarna är `…items.@<id>.name`. Texter och bild ändras fortfarande på sidan; i ?edit
    visar knappen "+ Lägg till, ta bort eller flytta aktiviteter" (data-cms-module) vägen. `tools/aktiviteter-in.php` gav id,
    tog bort Gäddsafari och lade till Ubbes och Smillas skattmysterium (→ skattjakt), sv/en/de, lokalt och testsidan.
    **Gäddsafarin finns inte längre** (Andreas 2026-12-04): sidan gaddsafari.php och raderna i config borta, /aktiviteter/gaddsafari
    och /gaddsafari → /aktiviteter/sportfiske (301, efter blocket "# /Sidor från gamla sajten"), BORTTAGNA i flyttlista.py.
    Bilderna i assets/img/sidor/gaddsafari ligger kvar (Sportfiske använder 02.jpg). Skarpt: lägg 'aktiviteter' i config.php,
    ta bort gaddsafari-raderna där och kör aktiviteter-in.php vid bytet. `tools/gaddsafari-bort.php` tog bort gäddsafarin från Konferens
    (också prisraden), Event, För förening och Friskvård (sv/en/de); gäddfisket med egen båt (Sportfiske, fiskepaketen) är kvar.
    Kör det också på skarpa vid bytet.
    Korten har alltid image/imageAlt (tomma utan egen bild; `tools/aktiviteter-bildfalt.php`, modulen gör det för nya), annars går
    bilden inte att lägga till på sidan (editor.js byter bara fält som finns). Utan bild alls visar ?edit rutan "+ Klicka för att lägga till bild".
  - **Tidtabeller i CMS:et** (2026-12-04): modulen `tidtabeller` (Mer → Tidtabeller, `cms/site/modules/tidtabeller/`, site.json →
    tidtabeller: id, titel, from/to, intro, hallplats, turer [{namn, dagar alla|mf|helg}], rader [{stopp, tider[]}], priser [{celler[]}], text).
    Kalkylbladsredigering med inklistring från Excel. Skärgårdstrafiken ritar dem (`includes/partials/tidtabeller.php`, via textsida.php).
    **Nästa båt** (På plats, Vanliga frågor) räknas fram ur dem: (KTK)/(TK) = till stan, (KTD)/(TD) = till Dragsö (`includes/tidtabeller.php`,
    `includes/batar.php`). pages.pa-plats.boat har bara rubrikerna kvar. Flyttat med `tools/tidtabeller-in.php` (lokalt och testsidan).
    Skarpt: lägg 'tidtabeller' i config.php och kör skriptet vid bytet.
  - **Zonlistan på Bo hos oss** (Andreas 2026-12-04): röd zon först, Tältplatser sist (pages.camping.tent.name/short/price),
    rutan "Får ditt ekipage plats?" (pages.boende.campingPart.sizes, länk till PDF:en i pages.platsstorlekar.links.0), knappen
    "Priser för camping". `tools/zoner-in.php` (lokalt och testsidan; görs på skarpa vid bytet).
  - **Platsstorlekar** (2026-12-04): modulen `platsstorlekar` (Mer → Platsstorlekar; site.json → platsstorlekar), läses via
    `includes/platsstorlekar.php`. Lediga platser filtrerar på husvagnens/husbilens längd (?langd=) + 2 m för bilen på tvären
    (rutan Bil på platsen, ?bil=0 utan; Andreas), Hitta din plats, sparade platsen på På plats och sidan Platsstorlekar
    visar storleken. Före sökningen visar Lediga platser campingplatserna som räcker direkt (utan bokningen). Datumen väljs i
    ett fält med kalender (`assets/js/datumval.js`, alla sökformulär). Data ur PDF:en med `tools/platsstorlekar-in.php` (lokalt och testsidan; skarpt: config + skriptet vid bytet).
  - **Färre sidor** (Andreas ja 2026-12-05, med kravet att det går att ångra): sammanslagna sidor står i `DR_SAMLAD` i
    `includes/site.php` (sida → [målsida, ankare]); sidfilen blir `includes/samlad.php` (301), innehållet ligger kvar i pages.<sida>
    och en kopia i `tools/sparade-sidor/<sida>.json`. Ångra = ta bort raden och återställ sidfilen. Skripten `tools/farre-sidor-1.php`,
    `farre-sidor-2.php`, `camping-in.php`. Camping (`camping.php`, `assets/js/camping.js`) samlar Platsstorlekar och För- och eftersäsong.
    Frågeblock (2026-12-05): frågor står på sin sida (avsnitt type fragor, eller pages.<sida>.faq via `includes/partials/fragor.php`
    på de egna sidorna), och Vanliga frågor samlar dem (`tools/fragor-block-in.php`).
  - **Uthyrning** (2026-12-05, Claude Design): `uthyrning.php` (egen sidfil, EGNA_SIDOR), pages.uthyrning från
    `tools/uthyrning-in.php`, `assets/js/uthyrning.js`. Kajak, kanot, SUP, trampbåt, vattencykel och cykel är rader där
    (DR_SAMLAD → /aktiviteter/uthyrning#<id>); motorbåt och bastuflotte har kvar egna sidor. "Förboka" ringer receptionen
    tills Andreas har bestämt (frågan uthyrning-boka på /flytt).
  - **Priser och Inför ankomst** (Andreas 2026-12-04/05): inga "från"-priser på stugorna och rummet (`dr_kortpris()` i site.php,
    stugsidan "Pris per natt: beror på datumen", ui.priceDates). Zonerna och tältplatserna visar från–till (`price` + `priceTo`,
    `dr_zon_pris()`, ui.priceRange) när båda finns, annars "se pris i bokningen". Inför ankomst är samlad på På plats (`DR_SAMLAD`
    i site.php, hopfälld ruta #ankomst med texterna i pages.infor-ankomst); /ankomst går till /pa-plats. `tools/andreas-svar-in.php`
    (lokalt och testsidan; skarpt vid bytet).
  - **Grupper och företag** (2026-12-04): `grupper.php` samlar Konferens, Event, Friskvård, För föreningar, Seniorläger och Paket
    (`DR_GRUPPER` i site.php). Innehållet ligger kvar i pages.<sida>; sidfilerna är omdirigeringar (`includes/samlad.php`) och
    `dr_url()` ger /grupper#<sida>. Texter `tools/grupper-in.php`; 'grupper.php' i config (båda filerna). Skarpt vid bytet.
  - **Tidtabellerna** (Andreas 2026-12-04): tabellrader vars första ruta börjar med "Dragsö" och som har klockslag får
    `tr.fran-dragso` (fetstil, ljusblå) i `dr_body_html()`. Automatiskt på alla språk, ingen märkning i texten.
  - **dragsocamping.com** (egen engelsk WordPress, 54 sidor) ska bort (Andreas 2026-12-02). `dragsocamping.php` ger varje
    gammal adress en 301 till rätt sida under /en/, när domänen pekar på nya sajten (`.htaccess`, `router.php`). Testa med
    `python tools/dragsocamping.py` (lokalt med Host-rubrik, eller `--bas https://www.dragsocamping.com` efter bytet).
- **Andreas svar står i `cms/storage/flytt/svar.json` på testsidan** (hämta med WinSCP, sessionen Strato). Mattias svar tillbaka står i fältet
  `mattias` på frågan i `includes/flytt-plan.php`. Läs båda innan du säger vad som väntar på Andreas eller Mattias; listorna här
  och i planen hänger inte alltid med.
- **Bytet till skarpt: testsidans innehåll flyttas, skripten körs inte** (Mattias 2026-12-05). Rader här som säger "görs/kör … på
  skarpa vid bytet" gäller inte längre. Stegen står i `PLAN-ombyggnad.md` under Fas 6.
- Kvar innan publicering: ägarens OK på design och texter (särskilt integritetssidan och priserna), årets
  julerbjudande (2024 års kod JUL2024 togs inte med), WinSCP-inloggning och `$remote`, riktig config på servern
  (användare, SMTP), test av omdirigeringarna på Apache, dragsocamping.com (väntar på ägaren, troligen → /en/).

## Om vi bygger

- Grund: **cms-core** (`C:\Web\cms-core`, github.com/drvegaz/cms-core), samma som PIFAST (`C:\Web\pifast-static`,
  PHP-sidor som ritas på servern) och Trossö (`C:\Web\Trosso\Trossö Trafikskola ombyggnad - CMS`, statisk sajt med
  `window.SITE`). Moduler: banners, oppettider, sprak; formular (bokningsförfrågan, felanmälan) och anvandare passar senare.
  Flera språk: modulen `sprak`, plan i `C:\Web\cms-core\PLAN-sprak.md`, AI-testet i `C:\Web\cms-core\test\sprak\`.
  Dragsö: engelska först på /en/; "Camping & Stugby" översätts (blev "Camping & Cabins").
- Synka kärnan med `php C:\Web\cms-core\sync.php "<webbplatsens mapp>"`, ändra aldrig i `cms/` direkt (utom `cms/site/`).
- Varje cms-core-uppdatering på en sajt får en rad under "Nytt i CMS:et" i sajtens `cms/site/hjalp.html`.
- Uppladdning görs med WinSCP och ett `tools/deploy.ps1` som i pifast/Trossö: förhandsvisning först, aldrig
  `cms/storage/`, `cms/site/config.php`, levande data eller uppladdade bilder. Fråga alltid innan något laddas upp.
  dragso.se hos one.com: WinSCP-sessionen `dragso.se@ssh.dragso.se` (SFTP, sparad 2026-12-04; inget skal, så `call`/mysqldump går inte).
  Webbroten är hemkatalogen `/customers/3/f/9/dragso.se/httpd.www` (WordPress), bredvid `httpd.private`, `backups` (2016) och `tmp`.
  Backup av filerna 2026-12-04: `C:\Web\Dragsö-backup\2026-12-04\` (49 529 filer, 4,1 GB + gamla backups 0,8 GB; utanför git,
  innehåller wp-config.php med lösenord). Databasen (phpMyAdmin-export, 137 MB, 150 tabeller, hel) ligger i samma mapp:
  `dragso_se_mysql_service_one_com.sql`.
- Lösenord, SMTP och liknande hamnar aldrig i git eller i chatten.
