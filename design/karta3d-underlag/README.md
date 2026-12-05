# Underlag till områdeskartan i 3D (Dragsö)

Gjort 2026-12-05 av Andreas filer (`OneDrive\Dokument\Webfiler\Karta Dragsö 3d\`). Till Claude Design, för att bygga om
3D-kartans terräng från verkliga uppgifter i stället för bilder.

| Fil | Vad |
|---|---|
| `hojd.png` | Höjdraster, 577 × 779, gråskala. 0 = vatten, 1 = strandkanten, 255 = högsta punkten. Hus och vägar är borttagna. |
| `lager.json` | Kustlinje, vägar (major/minor), stigar, hus och parker som linjer och ytor, i meter. Plus koordinaterna för `hojd.png`. |
| `oversikt.png` | Höjderna med lagren ovanpå, för att se hur det hänger ihop. |

**Koordinater:** enhet ≈ meter, x österut, y söderut (norr uppåt), origo i övre vänstra hörnet av CADMapper-utsnittet.
Pixel (kolumn, rad) i `hojd.png` motsvarar `x = origo_m[0] + (kolumn + 0.5) * cell_m`, `y = origo_m[1] + (rad + 0.5) * cell_m`
(värdena står i `lager.json` → `hojd`; cellen är 1,285 m).

**Bra att veta**
- Höjderna kommer från Andreas 3D-modell (`Ingenious Jaiks-Albar.stl`, Tinkercad 2023, gjord för 3D-utskrift). De är utjämnade
  och överdrivna, så skalan är relativ. 255 ≈ 20–25 m är en uppskattning: välj det som ser rätt ut.
- Bryggorna ligger kvar som smala strängar land i höjdrastret.
- Campingen är öns norra halva (berget i mitten, vägen runt, Östra-udden i nordost, bryggan i sydost). Den södra halvan är
  villaområdet och Privat. Den tecknade områdeskartan (`assets/img/omradeskarta.jpg`) är vriden: norr är snett uppåt vänster.
- OpenStreetMap har bara 174 byggnader och inga campingplatser. Stugor, husvagnar och tält får placeras som förut.
- Kartdata © OpenStreetMap contributors (ODbL). Raden ska synas i kartan (liten text i ett hörn räcker).
- Gjort med skripten i `skript/` (kör i ordning i en tom mapp: u1_raster.py raster.json, u2_passa.py, u3_paket.py <utmapp>) (passningen mellan STL och SVG gjordes med husen: 143 av 174 träffar).

## Prompt till Claude Design

Bifoga `hojd.png`, `lager.json` och `oversikt.png`.

> Bygg om terrängen i områdeskartan i 3D (karta3d.js) från de verkliga uppgifterna i bifogade filer, i stället för bilderna.
> Behåll stilen (färger, träd, ikoner, panelen, listan, korten) och allt som redan fungerar mot sajten: inställningarna
> `window.DragsoKarta3D = { redigera, lagen, sparaUrl, csrf }`, flyttläget, Spara till servern, fliken "Områdeskarta 3D".
>
> 1. Terrängen: `hojd.png` är ett höjdraster (0 = vatten, 1 = strand, 255 = högst). Koordinaterna står i `lager.json` → `hojd`
>    (meter, x österut, y söderut). Höjden är relativ och överdriven; välj en höjdskala som ser naturlig ut (ungefär 20–25 m
>    för 255). Lägg in höjderna i skriptet i ett kompakt format (inga externa anrop, ingen extra fil att hämta om det går att
>    undvika; annars en fil bredvid skriptet i samma mapp).
> 2. Kust, vägar, stigar, hus och parker ur `lager.json` → `lager` (samma koordinater). Använd kustlinjen ihop med höjdrastret
>    för stranden, vägarna och stigarna som ljusa band på marken, husen som enkla byggnader.
> 3. Visa bara campingen: öns norra halva (se `oversikt.png`). Den södra halvan (villaområdet) kan tonas ned eller skäras bort.
>    Kameran från början: ungefär samma vy som den tecknade områdeskartan, där Östra-udden är till höger.
> 4. Ikonerna och grupperna (minigolf, lekplatser, bastuflotten, båten …) ska ligga på rätt plats i de nya koordinaterna.
>    Lägg dem så nära rätt som du kan; de finjusteras sedan i flyttläget på sajten. Lägen från förra modellen gäller inte.
> 5. Skriv "Kartdata © OpenStreetMap contributors" med liten text i ett hörn av kartan.
>
> Inga externa anrop, som förut.

**Efter det nya skriptet:** lägena i `cms/storage/karta3d.json` gäller den gamla modellen. Töm filen (`{"lagen": {}}`) på
testsidan och placera om objekten i flyttläget.

`lagen-kartdata.json`: lägena som placerades med den här versionen (kartdatan) på testsidan, sparade 2026-12-05 när
version 4 (prototypen med färre träd) tog över. De gäller bara kartdataversionen (commit a10b29a).
