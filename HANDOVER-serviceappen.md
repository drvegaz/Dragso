# Överlämning: serviceappen, nästa version (modulen `service` i cms-core)

## Bakgrund
Vi ska bygga nästa version av serviceappen för campingpersonal. Planering och design är gjorda i en separat chatt.
- Specen (Claude Docs): https://claude.ai/artifact/M2UY5VowfeZUPtVYp74amr
- Designförslag (Claude Design): https://claude.ai/artifact/GLB2d3hxK5c5Y511gsbcNU
- **Designen lokalt:** `design/serviceappen/` med fem skärmar som vanlig HTML. Öppna `index.html` för en översikt.

Länkarna kräver inloggning. Det viktigaste står nedan.

Läs `CLAUDE.md` och `PLAN-ombyggnad.md` först. Reglerna där gäller, särskilt:
- Ändra modulen i `C:\Web\cms-core` och synka med `php C:\Web\cms-core\sync.php "C:/Web/Dragsö"`. Ändra aldrig i `cms/` direkt (utom `cms/site/`).
- Varje uppdatering får en rad i `cms/site/hjalp.html` och `cms/site/nytt.json`.
- Commit och push bara när Mattias ber om det.
- Inget externt: inga Google Fonts, inga CDN:er. Typsnitt ligger i `assets/fonts/`. Designfilerna i `design/serviceappen/` laddar Inter och Space Grotesk från Google Fonts, men bara som förhandsvisning: de laddas aldrig upp och ska inte kopieras in i appen så.
- Lösenord hamnar aldrig i git eller i chatten.

## Utgångsläge (finns redan, behålls)
- `felanmalan.php`: QR-koderna (`dragso.se/FV2` → `?plats=v2`) fyller i servicehuset och visar bara utrustningen och felen som finns där. Formuläret och QR-koderna ändras inte.
- `cms/site/service.json`: utrustning per servicehus, fel per sak, lägen på kartan, fältmappning till formuläret, appens färg (`farg`).
- `cms/modules/service/` (1.35/1.36): `logik.php` (ärende, sammanslagning med `service_nyckel`, `service_andra`, statistik, läge på kartan), `functions.php`, `module.php` (`form_submitted`, `public_api` med `service_*`, `api` med `serviceadmin_*`), `app.php`, `app.js`, `page.php`.
- Inloggning med personlig 8-siffrig kod (cookie). Ärenden sparas i dag som JSON i `cms/storage/service/`.

Logiken och datan behålls. **Gränssnittet görs om helt** enligt den nya designen. Mattias är inte nöjd med dagens app, så utgå inte från dess utseende.

## Beslut
1. Bygg som nästa version av modulen `service` i cms-core. Den ska gå att slå på och av och säljas till andra campingar, så campingens egna uppgifter ligger i `cms/site/`.
2. **Databas:** byt från JSON-filer till databas via PDO. Ärendena flyttar med.
   - Skarpt: MariaDB på one.com. Testsidan: MariaDB på Strato. Varje miljö har sin egen databas.
   - Modulen utgår från MySQL/MariaDB (de flesta webbhotell har det, Mattias 2026-12-09) och har ingen reserv med JSON. SQLite bara lokalt och i tester. Se `FORSLAG-service-databas.md`. Inställningen `service_db` = `['driver' => 'mysql', 'host', 'namn', 'anvandare', 'losenord']` eller `['driver' => 'sqlite']`.
   - Använd SQL som fungerar i båda och samla det som skiljer sig (auto-id, datum) på ett ställe.
   - Uppgifterna läggs i `cms/site/config.php` och `config.server.php` (utanför git). `config.exempel.php` får samma nycklar utan lösenord.
   - Skriv en migrering som läser befintliga ärenden från JSON en gång.
3. **Chatt:** tabeller `arenden`, `meddelanden` (arende_id, avsandare, typ = intern | gast | system, text, skapad), `bilagor` (meddelande_id, fil), `last` (personal_id, arende_id, last_till_meddelande_id). Systemrader (tilldelad, status) är meddelanden av typen system, så att logg och chatt blir en tidslinje. Bilder ligger kvar som filer på disk.
4. **Uppdatering med polling:** öppet ärende var 5:e sekund (`efter=<senaste id>`), listan var 30:e sekund (olästa), ingen polling när appen ligger i bakgrunden. Inga websockets eller SSE.
5. Web Push väntar till en senare version, eftersom det går via Google och Apple och skulle kräva ändringar på integritetssidan.

## Fas 1 (det här arbetet)
- Nytt gränssnitt för mobil och desktop på den befintliga datan.
- Statusar: Ny, Tilldelad, Pågår, Väntar på inköp, Klar, Verifierad, med tidsmål per kategori och eskalering.
- Roller: servicepersonal/städ, vaktmästare, reception, ledning, admin, och senare extern hantverkare via länk. Behörigheter per område och slutdatum för säsongsanställda.
- Chatt per ärende med växling mellan Intern och Till gästen, @-omnämnanden och foto.
- Besked till gästen när felet är åtgärdat, om gästen har lämnat kontaktuppgift.
- Rutiner: mallar som admin bygger, med versioner så att ett genomförande sparar den version som gällde. Stegtyper: bock, ja/nej (Nej föreslår ett ärende eller tillbud), siffra med gränsvärden, foto, fritext. Instruktion per steg med bild, text och video, dold tills man fäller ut den. Schema, koppling till objekt/QR, tilldelning, signatur och foto vid avslut, kontrollsignering, PDF-export.
- Tillbud: rapport på under en minut (typ, plats, foto, inblandade, skada, möjlighet att vara anonym), larm vid allvarliga händelser, utredning med signatur, åtgärder blir ärenden. Bara ledning och skyddsombud ser alla tillbud.

Senare: inköp med attest, objektregister med stugor, platser och maskiner, bokningskoppling, lager, offline.

## Design (sammanfattning, se `design/serviceappen/`)
| Fil | Skärm |
| --- | --- |
| `1-mina-uppgifter.html` | Mobil: akuta ärenden överst, sedan tilldelade ärenden och dagens rutiner med förlopp |
| `2-arende-chatt.html` | Mobil: status, plats, Markera klar, Begär inköp, chatt med Intern och Till gästen |
| `3-rutin-checklista.html` | Mobil: förloppsindikator, olika stegtyper, instruktion som fälls ut, Signera och slutför |
| `4-gast-qr.html` | Gäst: servicehuset ifyllt från QR, språkval, stora val, foto, kontakt för besked |
| `5-planering-desktop.html` | Desktop: nyckeltal, tavla per status, Beslut att fatta, dagens rutiner |

- Färger:
  - Bakgrund `#F4F3EE`, text `#1C2320`, dämpad text `#5B635F`, kantlinjer `#E2E0D8`.
  - Accent `#2F6B4F`, men ta den gärna från `service.json` → `farg` så att varje camping får sin färg.
  - Akut: `#C2410C` med bakgrund `#FFF4EE`. Väntar: `#8A5A00` på `#FBEFD5`. Klar: `#1F4A36` på `#E3EFE8`.
- Typsnitt: designen använde Inter och Space Grotesk. Lägg dem lokalt i `assets/fonts/` eller använd sajtens egna typsnitt.
- Tryckytor minst 44 px. Akut och över tidsmål visas alltid överst. Intern text och text till gästen har olika färg i chatten.
- Hakparenteser som `[BELOPP]` och `[CAMPINGENS LOGGA]` är platshållare. Exempeldatan i skärmarna är påhittad.

## Öppet
- Vilket bokningssystem kopplas först? (Paxess TurBo2an finns redan på sajten.)
- Vilka attestgränser ska gälla för inköp?

## Förslag på första steg
1. Läs modulen och skriv ett kort förslag på databasschemat och databaslagret (mysql och sqlite) innan något byggs.
2. Bygg databaslagret, migreringen från JSON och tester (jämför `test/service/test.php`).
3. Bygg sedan de nya skärmarna en i taget, med början i Mina uppgifter och Ärende med chatt.
