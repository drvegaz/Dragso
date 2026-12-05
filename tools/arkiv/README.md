# Arkiv: engångsskript

Skript som har körts en gång för att ändra innehållet (data/site.json, översättningarna i cms/storage/i18n) lokalt och
på testsidan. De ligger kvar som dokumentation över vad som gjordes och hur. Kör dem inte igen.

- Vid bytet till skarpt flyttas testsidans innehåll, och skripten körs inte (Mattias 2026-12-05, PLAN-ombyggnad.md, Fas 6).
- Skripten räknar sökvägar från sin egen mapp (`__DIR__ . '/../…'`). Efter flytten hit pekar de en nivå fel.
- Kodkommentarer som säger "från tools/arkiv/x-in.php" talar om var innehållet kom ifrån.

Verktyg som fortfarande används ligger i `tools/` (deploy.ps1, bildstorlekar.py, flyttlista.py, omdirigeringar.py,
dragsocamping.py, hamta-stugbilder.py, hamta-sidor.py + sidor-in.php, flytt-nyckel.py, qr-pa-plats.py,
oversattning-kolla.py, tillganglighet.py).
