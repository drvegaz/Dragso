# Områdeskarta i 3D för dragso.se

En flik på högerkanten av startsidan. När man trycker på den åker kartan in från höger och tar hela skärmen. Kartan är en 3D-modell av Dragsö med symboler för aktiviteter, bad och service.

## Filer

| Fil | Vad den gör |
| --- | --- |
| `karta3d.js` | Allt: fliken, panelen, listan, korten och 3D-scenen. Laddar själv `karta3d.css`. |
| `karta3d.css` | Utseendet. Allt har prefixet `.k3d-` så att det inte krockar med sajtens CSS. |
| `vendor/three.min.js` | three.js r147 (MIT-licens, se `vendor/three-LICENSE.txt`). Laddas först när kartan öppnas. |
| `vendor/OrbitControls.js` | Styrningen (flytta, vrida, zooma). Laddas samtidigt som three.js. |
| `demo.html` | Testsida. Öppna via en lokal webbserver, inte som fil. |

Inga externa anrop. Allt ligger på sajtens egen server, i linje med integritetssidan.

## Så lägger du in den

1. Kopiera mappen `karta3d` till `assets/karta3d/` i sajten.
2. Lägg till den här raden på startsidan, före `</body>`:

   ```html
   <script src="/assets/karta3d/karta3d.js" defer></script>
   ```

Det är allt. Fliken visas på högerkanten och kartan öppnas när man trycker på den.

## Fler sätt att öppna kartan

- En egen länk eller knapp: lägg till attributet `data-oppna-karta`, till exempel `<a href="#karta" data-oppna-karta>Områdeskartan</a>`.
- En adress: `/#karta` öppnar kartan direkt. Webbläsarens bakåtknapp stänger den.
- Från JavaScript: `DragsoKarta3D.oppna()` och `DragsoKarta3D.stang()`.

## Inställningar

Sätt dem före skriptet om du behöver dem:

```html
<script>window.DragsoKarta3D = { flik: false, bas: '/assets/karta3d/' };</script>
```

- `flik: false` döljer fliken. Använd då en egen knapp med `data-oppna-karta`.
- `bas` är mappen där filerna ligger. Behövs bara om skriptet läses in på ett ovanligt sätt.

## Bra att veta

- **Prestanda:** three.js (cirka 600 kB) laddas först när någon öppnar kartan, inte när startsidan laddas. Ritningen pausas när kartan stängs.
- **Tillgänglighet:** panelen är en dialog. Fokus hålls inne i den, Esc stänger kortet och sedan kartan, och fokus går tillbaka till fliken. Listan visar alla platser för den som inte kan använda 3D-vyn.
- **Minskade rörelser:** den som har valt det i telefonen eller datorn får stillastående bild och ingen glidande panel.
- **Utan WebGL:** visas ett meddelande, och listan fungerar ändå.
- **Länkar i korten** går till sajtens sidor: `/kontakt`, `/information/restaurang-butik`, `/aktiviteter/uthyrning`, `/bastuflotte`, `/aktiviteter/aventyrsminigolf`, `/skattjakt` och `/skargardstrafiken`. Kontrollera att adresserna stämmer.
- **Content Security Policy:** har sajten en CSP behöver den tillåta skript från den egna domänen (`script-src 'self'`). Inget annat.
- **Texter** som ännu är platshållare står inom [hakparenteser], till exempel för lekplatserna. Sök efter `[` i `karta3d.js`.

## Prompt till Claude Code

Klistra in det här i Claude Code i sajtens repo, med mappen `karta3d` uppackad bredvid:

> Lägg in områdeskartan i 3D på startsidan. Kopiera mappen `karta3d` till `assets/karta3d/` (inklusive `vendor/`). Lägg till `<script src="/assets/karta3d/karta3d.js" defer></script>` före `</body>` i mallen för startsidan, och bara där. Ändra inget i filerna i `karta3d/`. Kontrollera att länkarna i korten (sök efter `"url"` i `karta3d.js`) pekar på sidor som finns på sajten, och säg till om någon saknas. Om sajten har en Content Security Policy, kontrollera att den tillåter skript från den egna domänen. Testa sedan på startsidan: fliken ska synas på högerkanten, kartan ska öppnas helskärm, och Esc eller krysset ska stänga den.
