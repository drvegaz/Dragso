# Överlämning till nästa session (2026-12-02)

Läs först `CLAUDE.md` här och den globala `C:\Users\mattiasb\.claude\CLAUDE.md`, särskilt reglerna om testsida och
skarpt. Skriv till Mattias på svenska.

## Läget

- Dragsö Camping byggs om på cms-core för att ersätta gamla WordPress hos one.com. Ägaren Andreas är kompis till Mattias
  och äger också Hotell På Hörnet (`C:\Web\På Hörnet`, skarpt sedan 2026-12-01).
- **Testsidan:** https://dragso.arcticweb.se, WinSCP-session `Strato`, mappen `/kunder/dragso`.
  - Gamla dragso.se får inte påverkas. Mot dragso.se och boka.dragso.se görs bara läsningar.
  - Ladda upp med riktade `put` i ett WinSCP-skript (`option batch abort` / `open Strato`), efter förhandsvisning med
    `powershell -NoProfile -File tools\deploy.ps1` (utan -Skarpt).
  - WinSCP.com ligger i `%LOCALAPPDATA%\Programs\WinSCP\WinSCP.com`.
- **Innehållet lever på testsidan:** `data/site*.json`, `cms/storage/` och `cms/site/config.php`. Ändra det så här:
  1. Hämta filen.
  2. Ändra med PHP (samma kodning som CMS:et).
  3. Hämta filen igen och kontrollera att den inte ändrats under tiden.
  4. Ladda upp.
  - Så gjordes det med `tools/sidor-in.php`, `tools/mer-in.php` och översättningsskripten.
- Allt är committat och pushat (`main`, senast 07029b2). cms-core 1.17.1 är också pushat.

## Gjort i den här sessionen (detaljer i CLAUDE.md under "Tillagt 2026-12-02")

- **Offerten** `/offert`:
  - 20 000 kr + moms.
  - Avsnitt om att byta CMS senare.
  - Granskning av tyskan tas separat (runt 5 000 kr).
- **51 sidor från gamla sajten** med samma adress. Alla 82 gamla sidor är klara i `/flyttlista.html`. 202 gamla adresser
  leder rätt (`python tools/omdirigeringar.py`).
- **"Mer om …"-avsnitt** längst ner på huvudsidorna, med gammal text som saknades.
- **Felanmälan:**
  - Ett formulär.
  - Servicehuset kommer från QR-koden.
  - Bara husets utrustning går att välja.
  - Texterna visas på mobilens språk (sv/en/de).
  - Mottagare info@ och andreas@. Testsidan skickar mejlen på riktigt.
- **Statistik** (modulen statistik), **JSON-LD** på startsidan och **bildstorlekar** (`python tools/bildstorlekar.py`).
- **Områdeskartan** som egen sida med lediga platser (`/omradeskarta`).
- **14 förslag på Google-titlar** (`includes/titlar.php`) som Andreas godkänner på `/flytt`.
- **Tyska:** hela sajten som AI-utkast, synlig på testsidan under /de/. **Ska döljas vid bytet** tills den är granskad.
- **Engelska:** komplett.
- **Session 2 (kväll):** jullänk i menyn nov–dec, menyn viker ihop sig när den inte får plats, dragsocamping.com → /en/
  (alla 60 gamla adresser), saknat typsnitt (IBM Plex Mono 500) tillagt. Svar till Andreas på jul, tid och dragsocamping.

## Väntar på Andreas (svaren kommer på /flytt, lagras i `cms/storage/flytt/svar.json` på testsidan)

- Ja till offerten.
- Google-titlarna. Lägg sedan in dem som `pages.<sida>.seoTitle` och `summary`, och gör tyska och engelska titlar till
  huvudsidorna.
- Genomgång av de flyttade sidorna: priser och datum för 2027, och motsägelser som Monark/Crescent.
- Utrustningen i servicehusen och vad Östra 3 är (`DR_FEL_UTRUSTNING` i `felanmalan.php`).
- Att felanmälans mejl kommer fram, eller SMTP-uppgifter.
- Inloggning hos one.com, var dragsocamping.com ligger, julerbjudandet (om något), och dag för bytet ("när testsidan är färdig").

Läs svaren så här: hämta `cms/storage/flytt/svar.json` från testsidan och svara i fältet `mattias` på frågan i
`includes/flytt-plan.php`.

## Nästa steg utan Andreas

1. Kartsökningens texter på engelska och tyska (`omradeskarta.php`, `assets/js/boka-karta.js` har svenska inskrivet).
2. Gallerier som går att ändra i redigeringsläget (cms-core steg 2, `C:\Web\cms-core\PLAN-bilder.md`). Synka sedan med
   `php C:\Web\cms-core\sync.php "C:\Web\Dragsö"`.
3. Mindre versioner av bilder som laddas upp i CMS:et (cms-core).

Commit och push bara när Mattias ber om det. Ladda aldrig upp skarpt utan hans uttryckliga ja för just den uppladdningen.
