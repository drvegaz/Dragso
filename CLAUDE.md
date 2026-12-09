# Dragsö Camping – ny webbplats

Ny webbplats för Dragsö Camping & Stugby i Karlskrona (ägare: Andreas, kompis till Mattias). Den ersätter gamla WordPress
på https://www.dragso.se (one.com). Andreas sa ja till offerten 2026-12-02. Sajten byggs om efter besökarnas resor (beslut
2026-12-03).

**Läs först `PLAN-ombyggnad.md`:** där står status, vad som är kvar före bytet (Fas 6), öppna frågor och loggen. Uppdatera
den efter varje arbetspass. Den här filen beskriver hur sajten fungerar och reglerna; historiken står i planens logg och i git.

- Git: github.com/drvegaz/Dragso (privat, push via HTTPS, SSH-nyckel saknas). Arbetet görs i grenen `ombyggnad`.
  Commit och push bara när Mattias ber om det.
- Testsidan: https://dragso.arcticweb.se (WinSCP-session `Strato`, mappen `/kunder/dragso`; rör inga andra mappar där).
  Kräver inloggning och har noindex.
- Förslaget som ombyggnaden följer: https://claude.ai/artifact/1vHsvWCsqMKHPQDsgfwUx9 (kopia i `design/forslag-besokare/`).
  Tidigare underlag i `design/` och `analys.html` (förstudien 2026-11-11).

## Regler

- **Testsidan** får uppdateras utan att fråga. **Skarpt** (dragso.se) kräver Mattias ja för varje uppladdning.
- Mot gamla dragso.se och boka.dragso.se görs bara läsningar, få och försiktiga.
- **Innehållet lever på testsidan** (`data/site*.json`, `data/site*.js`, `cms/storage/`, `cms/site/config.php`). Skriv aldrig
  över det med lokala filer. Ändra innehåll så här: hämta filen, ändra med PHP (samma kodning som CMS:et), hämta igen och
  kontrollera att den inte ändrats under tiden, ladda upp. Lokala `data/` kan vara äldre än testsidans (särskilt en/de).
- **Bytet till skarpt:** testsidans innehåll flyttas, skript körs inte (Mattias 2026-12-05). Stegen står i planen, Fas 6.
  Engångsskripten som ändrade innehållet ligger i `tools/arkiv/` och körs inte igen.
- **Andreas svar** står i `cms/storage/flytt/svar.json` på testsidan; Mattias svar tillbaka i fältet `mattias` på frågan i
  `includes/flytt-plan.php`. Läs båda innan du säger vad som väntar på någon.
- Lösenord, SMTP och liknande hamnar aldrig i git eller i chatten. `cms/site/config.php` och `config.server.php` är lokala
  och utanför git; `config.exempel.php` har samma inställningar utan lösenord. Ändra inställningar i båda.
- **Inget externt:** typsnitten ligger i `assets/fonts/`, Pannellum i `assets/lib/`, ingen Google Fonts, statistik från andra
  eller inbäddningar. Integritetssidan lovar det. Lägg inte till något sådant utan att ändra den sidan.
- **Bokningens API** (paxess TurBo2an, boka.dragso.se) får användas: leverantören gav OK 2026-12-01 och Andreas bekräftade att
  det gäller Dragsö (2026-12-02). Svaren sparas på servern (`cms/storage/lediga/`, `cms/storage/sok/`) så att anropen blir få.
- Tyskan är ett AI-utkast som ingen som kan språket har granskat. Den doldes vid bytet men slogs på på dragso.se
  samma kväll (Mattias 2026-12-09). Dölj den i CMS:et (Mer → Språk) om Andreas eller granskningen säger nej.
- Gäddsafarin finns inte längre och husbåten är såld; lägg inte tillbaka dem.

## Köra och ladda upp

- Lokalt: `php -S localhost:8766 router.php` i mappen, CMS:et på `http://localhost:8766/cms/` (inloggningen står bara i den
  lokala config.php). `router.php` gör samma sak som `.htaccess` utom omdirigeringarna (de görs bara av Apache).
- Kräver PHP 8.1+; lokalt och Strato kör PHP 8.5.
- Ladda upp koden: `powershell -File tools\deploy.ps1 -Mal strato` (förhandsvisning), med `-Skarpt` på riktigt. Bara nya och
  ändrade filer, inget tas bort. Laddar aldrig upp `data/`, `uploads/`, `cms/storage/`, `cms/site/config.php`, `tools/`,
  `design/`, `*.md`. Målet `onecom` (webroten `/customers/3/f/9/dragso.se/httpd.www`, sessionen `dragso.se@ssh.dragso.se`,
  SFTP utan skal) laddar aldrig upp testsidans filer (flytt, karta-labb, offert). Bytet: `-Mal onecom -Bytet` (Fas 6 steg 5).
- Kontrollera i webbläsare med Python Playwright (`channel='chrome'` eller `'msedge'`), dator och mobil, ljust och mörkt.
- Backup av gamla dragso.se (filer + databas, 2026-12-04): `C:\Web\Dragsö-backup\2026-12-04\` (utanför git, innehåller
  wp-config.php med lösenord).

## cms-core

- Grunden är **cms-core** (`C:\Web\cms-core`, github.com/drvegaz/cms-core), samma som PIFAST, Trossö och På Hörnet.
- Synka med `php C:\Web\cms-core\sync.php "C:/Web/Dragsö"`. Ändra aldrig i `cms/` direkt (utom `cms/site/`).
- Varje uppdatering får en rad under "Nytt i CMS:et" i `cms/site/hjalp.html` och i `cms/site/nytt.json`.
- Moduler (config `modules`): banners, oppettider (grupper, säsonger, avvikelser), sprak, formular, anvandare, statistik,
  hogtider, block, sidor, service, och Dragsös egna i `cms/site/modules/`: karta, program, tidtabeller, platsstorlekar, aktiviteter, uthyrning, utflykter.
- **Campingkonceptet säljs vidare** till andra campingar (Mattias 2026-12-08): nya campingfunktioner byggs som moduler i
  cms-core som slås på och av, med webbplatsens egna uppgifter i `cms/site/`, inte som Dragsö-kod.
- Viktiga funktioner i kärnan: Spara utan att publicera (`cms/storage/utkast.json`), block för textsidornas avsnitt
  (`block_lists`; dolda avsnitt `dold: true` med `block_hide`, sajten hoppar över dem med `dr_avsnitt()`), gallerier (`image_lists`, `data-cms-gallery`), länkar i text (`data-cms-links`, sparas som
  `[text](sidnamn|https://…|mailto:|tel:)`), adresser i två led (`CMS_PAGE`).

## Hur sajten är byggd

PHP-sidor som ritas på servern, en fil per sida, egna adresser per sida och språk (`/`, `/boende`, `/en/boende`, `/de/…`).

### Innehåll och texter

- `data/site.json` = allt svenskt innehåll, också knapptexter (`ui`, med platshållare som `{pris}`, `{telefon}`). Sökvägarna
  används som `data-cms`. Översättningar i `cms/storage/i18n/{en,de}.json` (nycklar som `pages.x.sections.@<id>.body`;
  listor med id använder `@<id>`, så att översättningen följer med när något flyttas). Kopior i `tools/oversattning-*.json`.
- `includes/site.php` (varje sida börjar med den): kärnan, `dr_get()`, `dr_t()`, `dr_text()`, `dr_is_live()` (noindex tills
  site_url är https://www.dragso.se), `dr_head()`, `dr_jsonld()`, `DR_HIDDEN_PAGES`. Den laddar delarna i `includes/site/`:
  - `adresser.php`: bokningens adress (`dr_boka_url()`), `dr_url()`, `DR_SAMLAD`, `DR_GRUPPER`, menyns avdelning
    (`dr_nav_avdelning()`), brödsmulorna (`dr_crumbs()`), `dr_link_href()`.
  - `bilder.php`: `dr_img()` (srcset; alt i `<bild>Alt`), `DR_IMG_WIDTHS`. `priser.php`: `dr_price()`, `dr_kortpris()`, spannen.
  - `oppettider.php`: `dr_hours_*`. `hogtider.php`: högtiderna i menyn.
  - `text.php`: `dr_body_html()`, `dr_link_text()`, `dr_text_href()`, påskens datum (`{pask}`, `{pask±N}`, `{paskar}`), `{midsommar}`.
- Texter som inte ligger i CMS:et: `includes/karta-sprak.php` (kartsidorna), `includes/felanmalan-sprak.php`,
  `includes/relaterat.php` (Läs också), `includes/titlar.php` (Google-titlar; inlagda som `seoTitle`/`summary`).

### Sidorna

- **Alla sidor står på ett ställe:** `pages` och `page_content` i `cms/site/config.php` och `config.exempel.php`. `dr_url()`,
  sitemap och menyn läser därifrån. Ny sida: sidfilen + `pages.<namn>` i site.json + raderna i båda config-filerna.
  Sidor dolda för Google och sitemap: `DR_HIDDEN_PAGES`.
- **Menyn** (nav i site.json): Bo hos oss (`/boende`), Upplev (`/aktiviteter`), Över dagen, På plats, Hitta hit, Kontakt + Boka
  + språk. En sida som inte finns visas inte. Menyn byter till menyknappen när den inte får plats (`.smal`, `site.js`).
  Högtiderna (Jul & nyår, Halloweek, Påsklov) syns i menyn under sin period (modulen hogtider, `dr_hogtider_meny()`).
- **Sidfoten** har alla sidor i grupper. Längst ned på sidorna: **Läs också** (`DR_RELATERAT` i `includes/relaterat.php`)
  och brödsmulorna.
- **Stugsidor** (9): `includes/cabin.php` är mallen; sidfilen är tre rader (`$cabin = 'fiskebyn'; require …`). Bilder,
  planlösningar och 360-visningar i `assets/img/stugor/` och `assets/img/360/` (`tools/hamta-stugbilder.py`, fälten gallery,
  plan, tours). Lediga datum med pris per natt (`assets/js/lediga.js` → `/api/lediga.php`, sida → kategori i
  `includes/lediga.php`); valda nätter → Boka med datumen. Inga "från"-priser (`dr_kortpris()`).
- **Textsidor** (sidor från gamla sajten, samma adresser): `includes/textsida.php`, listan i `includes/sidor.php`.
  Avsnitt = block (Text, Bild med text, Knappar, Öppettider, Frågor, Tidtabeller); i text är tom rad = stycke, "• " = lista,
  " | " = tabell. Toppbild över hela bredden för liggande foton. Bilder i `assets/img/sidor/`, PDF:er i `assets/pdf/`.
  Importen från WordPress: `tools/hamta-sidor.py` + `tools/sidor-in.php`.
- **Egna sidor:** start, boende, aktiviteter (Upplev), over-dagen, pa-plats (med Inför ankomst hopfälld, Händer i dag,
  Nästa båt, sparat platsnummer), camping (samlar platsstorlekar och för-/eftersäsong), grupper (Konferens, Event,
  Friskvård, Föreningar, Seniorläger, Paket; `DR_GRUPPER`), uthyrning, vanliga-fragor (samlar frågeblocken från sidorna),
  boka, kontakt, hitta-hit, jul-nyar, omradeskarta, lediga-platser, felanmalan, integritet.
- **Sammanslagna sidor:** `DR_SAMLAD` i `includes/site/adresser.php` (sida → [målsida, ankare]). Sidfilen blir `includes/samlad.php` (301),
  innehållet ligger kvar i pages.<sida> och en kopia i `tools/sparade-sidor/`. Ångra = ta bort raden och återställ sidfilen.

### Bokning och kartor

- **Boka:** `boka.php` bäddar in bokningen (iframe). Alla Boka-knappar går dit via `dr_url('boka')`; `dr_boka_url()` /
  `dr_booking_src()` skickar med `arrival, departure, adults, children, poolid, poolType`. Utan val (Boka i menyn) är sidan en landningssida
  med sökrutan `includes/boka-sok.php` (Boendetyp, datum, gäster); `?boende=` blir poolType/poolid via `DR_BOKA_BOENDE` /
  `dr_boka_boende()`. `?alla` visar hela bokningen.
- **Lediga platser** (`/lediga-platser`, `boka-karta.js`, `/api/sok.php` → `includes/sok.php`): typ (husvagn, husbil, tält,
  stuga, rum), längd och bil på platsen, datum (`datumval.js`), prickar på kartan, lista med pris, Boka. `?ikvall` söker i
  natt. Ca 32 anrop per ny sökning, sparas 10 min. Koordinaterna följer bokningens karta (`DR_SOK_KARTA`), så en ny kartbild
  måste ha samma utsnitt.
- **Hitta på området** (`/omradeskarta`, för den som är på plats): sökfält (platsnummer eller ord), filter, lista, Zoner.
  `/plats/612` och `?plats=612` visar platsen. Kartan, punkterna och platsnumren ligger i site.json → `karta` (modulen karta,
  `dr_karta()`). Platser som saknas i bokningen placeras för hand (modulen visar dem under Saknas på kartan).
- `/karta-labb` (animationer, liv på ön) stannar på testsidan och följer inte med vid bytet (404 på skarpa).
- **3D-kartan** (`assets/karta3d/`, `includes/karta3d.php`, `api/karta3d.php`, fliken på Upplev) följer med vid bytet.

### Övrigt

- **Serviceappen** (modulen service i cms-core, 2.4): `/service` (`cms/app.php?m=service`). Personalen tar hand om
  felanmälningarna och uppdragen i mobilen, med chatt per ärende och rutiner med checklistor; samma öppna fel slås ihop och
  gästen får veta det. Gäster som lämnar e-post får mejl vid Till gästen och när det är klart (`besked`, svar till info@).
  Ledningen har Planering på datorn (tavla, vecka, beslut). Flikarna Karta, Chatt och Tillbud; inköp över attestgränsen
  (`arbetsgang.attestgrans` i service.json, 1 000 kr) godkänns av ledningen.
  Ärenden, chatt, personal och inloggningar ligger i databasen `service_db` (config.php; Strato på testsidan, one.com skarpt). Personalen och koderna i CMS:et under
  Mer → Serviceappen. Inställningarna i `cms/site/service.json` (utrustning per servicehus och problem per sak, som också
  `felanmalan.php` läser, och kartan: områdeskartans bild och platsnummer via `fran: karta`, servicehusens startlägen), foton och
  servicehusens lägen (`karta.json`) i `cms/storage/service/`.
- **Formulär** (modulen formular, `cms/site/formular-start.json`): Skicka en förfrågan och Felanmälan, mottagare info@ och
  andreas@. Felanmälan (`felanmalan.php`, dold för Google) fyller i plats/vad från QR-koderna (`?plats=v2`, `?vad=dusch`);
  utrustningen i `cms/site/service.json`. Formulären är bara på svenska.
- **Öppettider:** modulen oppettider med grupper (`dr_hours_grupper()`), säsonger (`dr_hours_now()`) och avvikelser
  (`dr_hours_exc()`, banner överst).
- **Sommarprogram** (modulen program): Händer i dag på På plats (`includes/handelser.php`) och schemat. `?nu=…` förhandsvisar.
- **Tidtabeller** (modulen tidtabeller): Skärgårdstrafiken och Nästa båt (`includes/tidtabeller.php`, `includes/batar.php`).
- **Sök på sajten:** sökknappen i sidhuvudet (`assets/js/sok.js`), `/sok` (`sok.php`), `api/sidsok.php` och `includes/sidsok.php`
  (index per språk ur det publicerade innehållet, sidkartan avgör vad som syns var). Texter, synonymer och snabbsvarens ord:
  `includes/sok-sprak.php`. Sökorden i CMS:et under Mer → Sökord. En fråga i träffarna länkar till `<sida>#fraga-…` (`dr_fraga_id()`), och site.js öppnar den. Klasserna heter `sidsok-*` (`sok-*` är Lediga platser).
- **Statistik:** modulen statistik (`stat.js` i `dr_head()`, `data-stat`), beskriven på integritetssidan.
- **Färger:** Dragsöblå i :root i `site.css` (också mörkt läge), blå meny (#028dea) med vit fet text ≥18,7 px. Färgförslagen
  på testsidan (`teman.css`/`teman.js`, `?tema=`) följer inte med vid bytet.
- **Bildstorlekar:** kör `python tools/bildstorlekar.py` efter nya bilder i `assets/img` och ladda upp `assets/storlek/`.

### Adresser och omdirigeringar (`.htaccess`)

- www + HTTPS, språk, sidor utan `.php`, `/sitemap.xml` → `sitemap.php`.
- Gamla WordPress-adresser (301), gamla PDF:er/kartor → senaste versionen i `assets/pdf` (302), temats demoinnehåll (410).
  Nytt sommarprogram eller ny karta: byt filen i `assets/pdf` och reglerna.
- QR-koder och kortlänkar (FV1–4, FO1–4, ankomst, HG, sb …): 302-regler före språkreglerna. Mål med `#` behöver flaggan NE.
- dragsocamping.com (gamla engelska sajten): `dragsocamping.php` ger varje gammal adress 301 till rätt sida under /en/ när
  domänen pekar hit (Andreas pekar om den hos one.com).
- Testa: `python tools/omdirigeringar.py [--bas …]` (ca 200 gamla adresser) och `python tools/dragsocamping.py`; kör båda mot
  skarpa sajten efter bytet. `omdirigeringar.py` skriver över `tools/omdirigeringar.json`, som har Mattias egna ändringar
  och inte ska committas.

### Testsidans verktyg (följer inte med vid bytet)

- `/flytt` (`flytt.php`, `api/flytt.php`, `includes/flytt-*`): framsteg och frågor till Andreas, som svarar direkt. Plan,
  status och frågor i `includes/flytt-plan.php` (statusar klar, pagar, nasta, vantar, bytet). Öppen utan länk
  (`FLYTT_OPPEN`); personliga länkar med `python tools/flytt-nyckel.py "Namn"`.
- `/flyttlista.html` från `python tools/flyttlista.py` (lokal server på 8766; `--fran-json` utan att hämta något):
  gamla sidor jämförda med nya.
- Kontroller: `python tools/tillganglighet.py`, `python tools/oversattning-kolla.py <data-mapp>`, och efter nya sidor eller
  fält `php tools/cms-falt-kolla.php [<testsidans site.json>]` (allt klickbart går att spara; nya nycklar i editable_keys).

## Gamla sajten

- WordPress hos one.com, tema Ronneby, cirka 88 sidor. Engelska på separata dragsocamping.com. Systersajter: havsviken.se,
  ronnebyhavscamping.se, halloweek.se.
- Vid bytet: behåll `/wp-content/uploads` som statiska filer (skript avstängda) och flytta WordPress-koden utom räckhåll
  från webben (planen, Fas 6).
