# Förslag: databas för serviceappen (steg 1 i HANDOVER-serviceappen.md)

Status: förslaget är godkänt med Mattias svar 2026-12-09 (se Beslut nedan). **Steg 2 är byggt 2026-12-09** i cms-core
(`core/modules/service/db.php`, `lager.php`, `migrera.php`, `test/service/db.php`). **Steg 3 (skärmarna) är byggt
2026-12-09** i cms-core 2.0: appen använder databasen och flyttar in JSON-filerna första gången. Testerna går igenom mot SQLite lokalt och
mot MariaDB 11.8 på Strato. Skrivet 2026-12-09 efter genomläsning av `core/modules/service/` i cms-core 1.37.

Statistiken räknas i `service_statistik` i `logik.php` ur ärendena från databasen. Sök bland klara ärenden finns inte
i 2.0 och kommer med en senare skärm.

## Beslut (Mattias 2026-12-09)

- Appen byggs utifrån Dragsö, men som modulen `service` i cms-core, så att fler campingar kan använda den. Campingens
  egna uppgifter ligger i `cms/site/`.
- **Utgå från en databas (MySQL/MariaDB).** De flesta webbhotell har en. Modulen kräver `service_db` och har ingen
  reserv med JSON-filer. Dragsö: one.com (skarpt, databasen `dragso_seservice` finns) och Strato (testsidan).
- SQLite behövs bara lokalt och i testerna. `pdo_sqlite` är påslaget i den lokala php.ini sedan 2026-12-09.
- Personalen och inloggningarna flyttar också till databasen.
- Statusarna följer den nya designen: Ny, Tilldelad, Pågår, Väntar på inköp, Klar och Verifierad. "Till ledningen"
  försvinner som status. Den nya designens "Beslut att fatta" byggs efter designen, i skärmstegen.

## Utgångsläge

- I dag ligger allt i JSON-filer i `cms/storage/service/`: `arenden.json` (`seq`, ärenden med inbäddad `trad`, `logg`,
  `anmalningar`, `foton`, och `aterkommande`), `personal.json`, `inloggad.json` och `karta.json`. Varje ändring läser och
  skriver hela filen under `flock`.
- `logik.php` är rena funktioner på ett ärende som array, och testerna i `test/service/test.php` täcker dem. Det är bra
  och ska behållas.
- Data som finns: testsidan har 4 provärenden och ingen personal i drift. one.com har inget, eftersom serviceappen inte
  körs där än.
- Databaser:
  - Strato: MariaDB 11.8 (PHP 8.5).
  - one.com: MariaDB 10.11 (**PHP 8.2**, så inga funktioner som kräver PHP 8.3 eller senare).
  - Ingen server har SQLite påslaget. Lokalt finns `php_pdo_sqlite.dll`, men den är avstängd i php.ini (rad 935). Det
    finns ingen lokal MariaDB.

## Inställningen

Inställningen heter `service_db` i `cms/site/config.php` och `config.server.php`, enligt överlämningen:

```php
'service_db' => ['driver' => 'mysql', 'host' => '…', 'namn' => '…', 'anvandare' => '…', 'losenord' => '…'],
'service_db' => ['driver' => 'sqlite', 'fil' => 'service/service.sqlite'],   // fil relativt cms/storage/ (standard)
```

Utan `service_db` säger appen och CMS:et att databasen inte är inställd, och modulen gör ingenting annat. `'db'` med
engelska nycklar, som lades in 2026-12-09, döps om till `service_db` i steg 2: i den lokala config.php, i testsidans
config.php och i config.server.php. `config.exempel.php` får samma nycklar utan lösenord. sqlite används bara lokalt och
i testerna.

## Databaslagret: `core/modules/service/db.php`

Alla PDO-anrop ligger här. Resten av modulen ser bara funktioner som returnerar och tar emot arrayer.

- `service_db(): PDO` ansluter en gång per anrop.
  - mysql: `utf8mb4`, `ERRMODE_EXCEPTION`, äkta prepared statements och `sql_mode` STRICT. Det här är huvudspåret och ska
    fungera på MariaDB 10.11 (one.com) och 11.8 (Strato).
  - sqlite: `foreign_keys=ON`, `journal_mode=WAL` och `busy_timeout`. Används lokalt och i testerna.
- **Det som skiljer sig samlas i `service_db_sql()`:** en liten tabell med
  - auto-id: `INTEGER PRIMARY KEY AUTOINCREMENT` i sqlite, `INT UNSIGNED AUTO_INCREMENT PRIMARY KEY` i mysql
  - texttyper: `TEXT` i sqlite, `VARCHAR(n)`/`TEXT` i mysql
  - tabellsvansen: `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci` i mysql
  - radlåset: `FOR UPDATE` i mysql, tomt i sqlite.

  I övrigt används bara SQL som fungerar i båda: inga `ON DUPLICATE KEY`/`ON CONFLICT`, inga datumfunktioner i SQL och
  inga JSON-funktioner.
- **Datum:** sparas som text `YYYY-MM-DD HH:MM:SS` i UTC och omvandlas på ett ställe: `service_db_tid()` in och
  `service_db_iso()` ut till `date('c')`, som appen redan använder. Då sorteras och jämförs tiderna rätt också över
  sommartidsbytet. Dagens ISO-strängar med `+02:00`/`+01:00` gör inte det.
- **Transaktioner:** `service_db_tx(callable)`.
  - sqlite: `BEGIN IMMEDIATE`, alltså en skrivare i taget, som dagens `flock`.
  - mysql: `START TRANSACTION`, plus `FOR UPDATE` på ärendets rad när ett ärende ändras.
- **Schemats version:** tabellen `service_meta` (`nyckel`, `varde`) håller `schema`. `service_db_schema()` kör de steg som
  saknas, från `CREATE TABLE IF NOT EXISTS` och framåt. Senare tabeller (rutiner, tillbud) läggs till som nya steg. Det
  körs automatiskt vid första anropet efter en uppdatering.
- **Tabellnamn med prefixet `service_`,** så att en camping kan dela databas med annat.

## Tabellerna

| Tabell | Kolumner | Kommentar |
| --- | --- | --- |
| `service_arenden` | `id`, `skapad`, `andrad`, `typ` (fel/uppdrag), `rubrik`, `plats`, `sak`, `problem`, `nummer`, `text`, `kalla` (gast/personal), `skapad_av`, `status` (ny/tilldelad/pagar/inkop/klar/verifierad), `prio`, `tilldelad`, `av`, `tagen`, `klar`, `verifierad`, `verifierad_av`, `kategori`, `regel_id`, `oppen_nyckel` | `oppen_nyckel` = `service_nyckel()` medan ett fel är öppet, annars NULL, med ett UNIKT index. Databasen hindrar då två öppna ärenden för samma fel (NULL får förekomma flera gånger i både mysql och sqlite). `andrad` driver listans polling. Index på (`status`, `prio`, `skapad`). |
| `service_anmalningar` | `id`, `arende_id`, `entry` (UNIKT), `tid`, `text`, `namn`, `telefon`, `epost`, `bilder` (JSON-text), `besked_skickat` | Gästernas anmälningar. Det unika `entry` ersätter dagens genomsökning av alla anmälningar när formuläret synkas. `besked_skickat` behövs för beskedet till gästen när felet är åtgärdat. |
| `service_meddelanden` | `id`, `arende_id`, `avsandare` (personal-id eller NULL), `avsandare_namn`, `typ` (intern/gast/system), `handelse`, `text`, `skapad` | En tidslinje: chatt och logg. `handelse` säger vad en systemrad är (tilldelad, status:klar, ledning, inkop, beslut, kopt …), så att appen kan visa den på rätt språk. `avsandare_namn` behålls när en person tas bort. Index (`arende_id`, `id`) för `efter=<id>`. |
| `service_bilagor` | `id`, `meddelande_id`, `fil` | Filnamn. Bilderna ligger kvar på disk i `cms/storage/service/foton/`. Foton vid Klar hänger på systemraden "Klar". |
| `service_last` | `personal_id`, `arende_id`, `last_till` (meddelande-id), PK (`personal_id`, `arende_id`) | Olästa = meddelanden med id > `last_till`. Listan hämtar antalet för alla ärenden med en enda fråga. |
| `service_aterkommande` | `id`, `rubrik`, `plats`, `text`, `prio`, `tilldelad`, `start`, `upprepa`, `k`, `skapad_av`, `skapad` | Samma som i dag. |
| `service_personal` | `id`, `namn`, `hash`, `roll`, `omraden` (JSON-text), `slutdatum`, `skapad`, `senast` | Se fråga 2. |
| `service_inloggad` | `id`, `personal_id`, `hash`, `utgar` | Mobilernas inloggningar. Bara nyckelns hash sparas, som i dag. |
| `service_meta` | `nyckel`, `varde` | Schemats version och om JSON har migrerats. |

`karta.json` ligger kvar som fil, eftersom det är en inställning och inte data. Rutiner och tillbud får egna tabeller i
sina steg.

**Namn blir id:n.** I dag sparas personalens namn i `av`, `till`, `vem` och `skapadAv`. I databasen sparas personalens
id, så att ett byte av namn inte bryter något. Systemrader och meddelanden sparar dessutom namnet som det var då.

## Logiken

`logik.php` förblir rena funktioner på ett ärende. En ändring returnerar ärendet **och** de nya händelserna, i stället för
att lägga dem i `logg`/`trad`. Ett exempel:

```php
[$arende, $nya] = service_andra($arende, 'klar', $me, $nu, $text);
```

Databaslagret sparar ärendets fält och lägger till `$nya` som meddelanden i samma transaktion. Ett nytt fel letar efter
ett öppet ärende med samma `oppen_nyckel`. Krockar två gäster samtidigt avvisar det unika indexet den ena, som då läggs
som anmälan på det första ärendet. Statistik och sök blir SQL-frågor med samma resultat som dagens funktioner.

## Migreringen från JSON

- `service_migrera_json()` körs en gång, när databasen är tom och `arenden.json` finns. Den körs i en enda transaktion och
  markerar sig som klar i `service_meta`.
- Ärendena behåller sina id:n.
- `logg` blir systemrader, `trad` blir interna meddelanden, `foton` blir bilagor och `anmalningar` blir egna rader.
  Personalens namn matchas mot `personal.json`, som också flyttar in, med koderna och inloggningarna. Namn som inte matchar
  sparas bara som namn.
- Statusarna:
  - `ny` blir Ny, men Tilldelad om ärendet har `till`.
  - `pagar` och `inkop` blir Pågår och Väntar på inköp.
  - `klar` blir Klar.
  - `ledning` blir Ny, med en systemrad om att ärendet väntade på ledningen. Frågan finns kvar i tidslinjen.
- JSON-filerna döps om till `*.migrerad` och tas inte bort. De är reserven.
- Den körs automatiskt vid första anropet, och dessutom från CMS:et (Mer → Serviceappen), som visar hur många ärenden som
  flyttades.

**Vid bytet (Fas 6)** ligger testsidans ärenden i Stratos databas och inte i en fil. De behöver alltså flyttas med en
export och import (`service_export()` → JSON i samma form som migreringen läser). Annars börjar one.com med en tom
databas. Det ska in i planen.

## Tester

- `test/service/test.php` fortsätter att testa logiken, utan databas.
- Den nya `test/service/db.php` kör databaslagret och migreringen mot SQLite i en temporär fil, och mot MariaDB om
  `SERVICE_TEST_DB` pekar på en databas: ett nytt fel, sammanslagning, krock på `oppen_nyckel`, statusbyten,
  meddelanden med `efter`, olästa, datum över sommartidsbytet och migrering av en exempelfil i dagens form.

MariaDB kan inte nås härifrån, eftersom både Stratos och one.coms databaser bara svarar inifrån webbhotellet. Därför
körs databastesterna mot MariaDB på testsidan med ett tillfälligt skript, som tas bort direkt efteråt, och lokalt mot
SQLite.

## Inställningen är gjord (2026-12-09)

`service_db` med svenska nycklar (Mattias ja):
- testsidans config.php har Stratos MariaDB
- `config.server.php` har one.com
- den lokala config.php har sqlite
- `config.exempel.php` har tomma värden.
