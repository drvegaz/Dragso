# Områdeskarta i 3D för dragso.se

En flik på högerkanten av startsidan. När man trycker på den åker kartan in från höger och tar hela skärmen. Kartan är en 3D-modell av Dragsö, byggd efter områdeskartan (strandlinjen följer områdeskartan 2026v1), med symboler för aktiviteter, bad och service.

## Filer

| Fil | Vad den gör |
| --- | --- |
| `karta3d.js` | Allt: fliken, panelen, listan, korten och 3D-scenen. Laddar själv `karta3d.css`. |
| `karta3d.css` | Utseendet. Allt har prefixet `.k3d-` så att det inte krockar med sajtens CSS. |
| `vendor/three.min.js` | three.js r147 (MIT-licens, se `vendor/three-LICENSE.txt`). Laddas först när kartan öppnas. |
| `vendor/OrbitControls.js` | Styrningen (flytta, vrida, zooma). Laddas samtidigt som three.js. |
| `karta3d-underlag.jpg` | Områdeskartan (2026v1) som underlag i redigeringsläget, cirka 0,7 MB. Hämtas bara när en redaktör slår på den. |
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

## Sök, direktlänkar och språk

- **Sök**: sökrutan överst i listan hittar platser, numrerade stugor och namngivna byggnader. Enter väljer första träffen. Platsen markeras med en pulserande ring.
- **Direktlänkar**: `/#karta=bastuflotte` öppnar kartan på en plats. Knappen "Kopiera länk" på platskortet ger rätt adress, och adressfältet följer med när man väljer något. Stugor med nummer nås som `#karta=stuga-12`. En egen länk kan peka på en plats: `<a href="#karta=stuga-12" data-oppna-karta="stuga-12">Stuga 12</a>`.
- **Snabbval**: knapparna Översikt, Stranden, Lekplatsen och Bryggan längst ner till vänster.
- **Norrpil** uppe till vänster. Norr är områdeskartans högerkant (+x i scenen), vilket är bekräftat mot en satellitbild.
- **Språk**: svenska (standard), engelska och tyska. Språket väljs av `lang` på `<html>`, eller med `sprak: 'en'` i inställningarna. Platsernas namn och texter är översatta i `TR` i `gen_pkg.py`. Text som redaktörer ändrat i verktyget visas som de skrev den. Den som söker kan alltid använda de svenska namnen.
- **Hjälptexten** ("Dra för att flytta …") visas första gången och kommer sedan ihåg att den setts (`localStorage`, nyckeln `k3d-hjalp-sedd`).
- **Minska rörelse** i besökarens system stänger av snöfall, löv, fjärilar och djurrörelser, och kameran hoppar direkt i stället för att flyga.
- **Batteri och prestanda**: kartan ritar inte när fliken är dold eller kartan ligger utanför bild, ritar ca 24 bilder per sekund i vila (full hastighet vid rörelse och i redigeringsläget), använder högst pixeltäthet 1,5 på pekskärmar och en mindre skuggkarta på svaga mobiler.

## Inställningar

Sätt dem före skriptet om du behöver dem:

```html
<script>window.DragsoKarta3D = { flik: false, bas: '/assets/karta3d/' };</script>
```

- `flik: false` döljer fliken. Använd då en egen knapp med `data-oppna-karta`.
- `bas` är mappen där filerna ligger. Behövs bara om skriptet läses in på ett ovanligt sätt.
- `sprak` är `'sv'`, `'en'` eller `'de'`. Utan den används `lang` på `<html>`.

## Redigeringsläge, utkast och publicering

Sajten styr redigeringsläget och lägena. Sätt inställningarna före skriptet:

```html
<script>
window.DragsoKarta3D = {
  redigera: true,                 // bara för inloggade redaktörer
  lagen:   { "minigolf": { "x": 54.77, "z": 128.28, "r": 0 } },   // publicerat
  tillagg: { … },                 // publicerat, se formatet nedan
  utkast:  { "lagen": { … }, "tillagg": { … }, "tid": "…" },        // bara för redaktörer, om ett opublicerat utkast finns
  sparaUrl: "/api/karta3d.php",
  csrf: "<token>"                 // bara när redigera är true
};
</script>
<script src="/assets/karta3d/karta3d.js" defer></script>
```

- **redigera**: knappen **Redigera kartan** visas bara när värdet är `true`, och bara på dator (redigering är dold på mobil).
- **lagen** och **tillagg**: det publicerade läget som besökarna ser.
- **utkast**: skrivs bara ut för inloggade redaktörer. Finns det startar kartan från utkastet och listen visar "Du redigerar ett opublicerat utkast".
- **Spara utkast** skickar `POST <sparaUrl>` med `{ "lagen": {…}, "tillagg": {…}, "status": "utkast" }`. Besökarna ser ingen skillnad.
- **Publicera** skickar samma sak med `"status": "publicerad"`. Då blir det läget som besökarna ser, och utkastet tas bort.
- Rubriker: `Content-Type: application/json` och `X-CSRF-Token: <csrf>`. Servern svarar `{ "ok": true, "tid": "…" }`, eller `{ "error": "…" }` med status 400, 401 eller 403. Vid fel ligger ändringarna kvar på skärmen.
- **Tidigare versioner** (i menyn **Mer**) hämtar `GET <sparaUrl>?historik=1` → `{ "versioner": [{ "id": "…", "tid": "…", "status": "publicerad", "av": "Namn" }] }`, och en vald version med `GET <sparaUrl>?version=<id>` → `{ "lagen": {…}, "tillagg": {…} }`. Versionen läggs in som osparade ändringar som man sedan kan spara eller publicera.
- **Kraschskydd**: medan en redaktör redigerar sparas osparade ändringar löpande i webbläsarens `localStorage` (nyckel `dragso-karta3d-osparat`). Öppnas kartan igen visas en rad med **Återställ** eller **Släng**. Besökare påverkas inte, och nyckeln töms när man sparar.
- Försöker man stänga kartan eller lämna sidan med osparade ändringar kommer en varning.
- Utan `window.DragsoKarta3D`, till exempel i `demo.html`, fungerar kartan som vanligt utan redigeringsläge.

Gruppernas namn: `minigolf`, `lekplatsen`, `lekostra`, `fotboll`, `jacuzzi`, `torn`, `troll`, `bastuflotte`, `baten`, `uthyrning`, `lekplats2`, `beachlounge`

Träd, husvagnar och tält som hamnar under ett flyttat objekt göms automatiskt.

## Redigeringsverktygen

När en inloggad redaktör trycker på **Redigera kartan** fälls rubriken ihop till en smal list med status, **Spara utkast**, **Publicera** och **Klar**. Verktygen ligger i vänsterpanelen, som scrollar oberoende av kartan. Ett tips nere på kartan berättar vad nästa klick gör.

| Verktyg | Tangent | Så gör man |
| --- | --- | --- |
| **Välj** | V | Klicka på en byggnad, ett föremål, ett område, en linje eller en symbol. Dra för att flytta. Shift+klick lägger till i markeringen, Shift+dra på tom mark markerar allt i en ruta. Shift+dra på ett markerat objekt vrider det. |
| **Bygg** | B | Bibliotek med bilder: stugor i tre storlekar och tre färger, servicehus, bastu, grillkåta, sopstation, flaggstång, bänk, cykelställ, badbrygga, husbil, bil, husvagn, husvagn med förtält, roddbåt med mera. Objektet följer muspekaren, Shift+musrörelse vrider innan man placerar. Varje klick placerar ett objekt för hand, och efter placering är objektet markerat. |
| **Rad** | G | Ett tillägg till Bygg, inte en ersättning: välj objekt och avstånd, klicka start och slut, så placeras en jämn rad (till exempel stugrader eller husvagnsplatser). Varje sak kan vridas runt sin egen axel innan man placerar (R och Shift+R, eller knapparna under Vridning). Fordon står bredvid varandra från början, och avståndet anpassas efter vridningen. Förhandsvisning visar antalet. |
| **Område** | O | Parkering, strand, gräsyta, grusplan, husvagnsplatser, tältplatser. Klicka ut hörnen, avsluta med Enter, dubbelklick eller klick på första hörnet. Markerat område får hörnhandtag: dra ett hörn, klicka på en kant för att lägga till ett hörn, Shift- eller Alt-klicka ett hörn för att ta bort det. |
| **Linjer** | L | Brygga (med bredd och stolpar), grusväg, stig, asfaltväg, staket och häck. Hörnen redigeras som för områden. |
| **Träd** | – | Plantera gran eller lövträd, eller ta bort träd. Välj täthet och penselstorlek, klicka eller dra för att måla. Mellanslag + dra panorerar. |

**Markerat** visar det som är valt: vridning, höjd i steg, storlek och färg för stugor, typ för områden och linjer, nummerskylt (till exempel stugnummer), **Duplicera** och **Ta bort**. För byggnader och symboler kan man under **Symbol** byta namn, beskrivning och kategori, och lägga till nya symboler som sedan syns i listan på sajten.

Bilar, husbilar, husvagnar, husvagnar med förtält och tält finns i flera **modeller** och **färger**: bil (sedan, kombi, SUV), husbil (alkov, integrerad, campervan), husvagn (klassisk, liten, stor med två axlar) och tält (kupoltält, tunneltält, A-tält, familjetält). Man väljer modell och färg, eller Blandade färger, innan man placerar, både i Bygg och i Rad. Efteråt kan man markera en eller flera av samma slag och byta modell och färg under **Markerat**. Tält-, husvagns- och parkeringsytor blandar modellerna och färgerna automatiskt. I `tillagg.foremal` sparas valet som `m` (modell) och `f` (färg).

I **Markerat** finns också **Storlek** (− och +, eller tangenterna − och +, från 25 till 400 %) för stugor och föremål, och ett fält **Namn** där man kan döpa om det markerade, till exempel till "Servicehuset Södra". Namnet syns i verktyget. För symbolerna på kartan är det fortfarande symbolens namn under **Text och länk på kortet** som besökarna ser.

Även kartans fasta byggnader (minigolf, lekplatserna, fotbollsplanen med flera) kan höjas och sänkas i steg med **Höjd** i Markerat, eller Page Up och Page Down. Höjden sparas i `lagen` som `y` (till exempel `{ "x": 159, "z": 41, "r": 0, "y": 0.5 }`). Symbolerna följer marken och påverkas inte.

En av prototypens byggnader kan tas bort **för gott**: markera den och tryck på **Ta bort för gott …**. Man måste kryssa i att man förstår innan knappen går att trycka på. Byggnaden försvinner från kartan och från **Att placera**, och symbolerna som hör till den blir kvar där de stod, så att de kan flyttas till den nya byggnaden. **Återställ borttagna byggnader** under **Mer** tar tillbaka dem.

**Att placera** visas överst efter **Töm kartan**: alla fasta platser och byggnader med sina ikoner, var och en kan placeras en gång. **Lägg tillbaka allt** återställer dem.

**Ytor med innehåll**: Tältplatser och husvagnsplatser delas automatiskt in i platser, med gräsrutor för tält och grusplattor med elstolpe för husvagnar. Under **Typ av platser** i Markerat väljer man vad som står på dem. För tältplatser finns blandade tält, familjetält eller bara platser, och för husvagnsplatser blandat, husvagnar, husbilar eller bara platser. Gräsytor får gräs och några blommor, och häcken är rundad. Parkeringarna är vanliga ytor med rutor och bilar, så de kan ändras med hörnen, flyttas och tas bort. De tre parkeringar som fanns som byggnader läggs in som ytor första gången (`tillagg.pk`).

**Tema**: Vår, Sommar, Höst, Vinter eller Automatiskt. Våren ger blommande lövträd i rosa och vitt, ljust grönt gräs och fladdrande fjärilar. Datum för våren (standard 15/3–31/5, fälten `sf` och `st`) ställs in under Automatiskt. Utanför vår, höst och vinter visas sommar. Hösten ger lövträd i orange, rött och gult, gulnat gräs, varmare ljus och fallande löv (granarna förblir gröna). Med **Halloween** ikryssat (höst eller automatiskt) blir det fladdermöss, och första gången läggs pumpor, pumpor med halm och svävande spöken ut som vanliga föremål (fler finns i **Bygg → Halloween**). Pumporna och julljusen lyser starkare ju mörkare det är. Fönstren i stugor och byggnader tänds när det mörknar, de flesta med varmt sken och några svagare eller släckta. Datum för höst (standard 15/9–30/11) och Halloween (25/10–2/11) ställs in under Automatiskt. **Påsk** är en kryssruta under Vår (eller Automatiskt). Med den ikryssad första gången läggs påskris med fjädrar, stora påskägg och påskharar ut som vanliga föremål (fler finns i **Bygg → Påsk**). I automatiskt läge visas påsken under påskveckan, från palmsöndagen till annandag påsk, och påskdagen räknas ut för varje år. Man kan också välja egna datum. Fälten heter `pa`, `pd` (`"pask"` eller `"egna"`), `pf` och `pt`. **Mörker** gäller alla teman. **Manuellt** ställer man in mörkret med ett reglage (`mk`, 0–100). **Efter solen** följer solens höjd vid Dragsö: helt ljust när solen står minst 4° över horisonten och mörkast (`mx`, standard 85 %) när den är 10° under. Besökarna får mörkret efter sin egen klocka, och kartan uppdaterar det medan den är öppen. I redigeringsläget kan man förhandsvisa ett klockslag (sparas inte). `tillagg.tema` får fälten `hf`, `ht`, `hw`, `wf`, `wt`, `mk`, `ml` (`"manuell"` eller `"sol"`) och `mx`. Vintern lägger snö på mark, tak och träd, ger isigt vatten, vintrigt ljus och snöfall. Med **Juldekorationer** ikryssat kommer ljusslingor på stugorna och byggnaderna som placerats ut. Första gången läggs också julgranar (vid receptionen, entrén, restaurangen och Centrala) och snögubbar (vid lekplatserna och minigolfen) ut som vanliga föremål. De kan flyttas, vridas, skalas och tas bort, och fler finns under **Bygg → Jul**. Julgranar och snögubbar syns bara när juldekorationerna är på (`tillagg.julp` visar att de lagts ut). Med Automatiskt väljer man datum för vintern och för juldekorationerna. Datumen gäller varje år och avgörs av besökarens datum när kartan öppnas. Sparas som `tillagg.tema`, till exempel `{ "lage": "auto", "jul": true, "vf": "12-1", "vt": "2-28", "jf": "12-1", "jt": "1-6" }`. Med "minska rörelse" påslaget faller ingen snö och ljusen blinkar inte.

**Underlag**: den ritade områdeskartan som genomskinligt lager med reglage för transparens. **Justera läge** flyttar, skalar och vrider underlaget så att det passar marken. Justeringen sparas.

Längst ner: **Ångra**, **Gör om**, **Ovanifrån** och **Visa original**. Menyn **Mer** har **Spara bild**, **Kopiera data**, **Tidigare versioner**, **Visa/Dölj nummer**, **Återställ alla symboler**, **Återställ byggnadernas lägen**, **Kortkommandon** och **Töm kartan**.

### Egna modeller

Grundkartans vägar och stigar är inlästa från områdeskartan och läggs första gången in som vanliga linjer (asfaltväg och stig, märkta `"g": 1`, `tillagg.vg`). De ser ut precis som linjer man ritar själv och kan markeras, ändras med hörnen, förlängas eller tas bort. **Töm kartan** låter dem vara kvar. Med **Lås vägar** (längst ner i panelen och i Linjer) går vägar och stigar inte att markera med Välj, rutmarkering eller Ctrl+A, så man inte tar tag i dem av misstag. I Linjer kan de fortfarande ändras. Låset sparas som `tillagg.las`. När man ritar en väg eller stig fäster punkterna mot närmaste befintliga väg, så att luckor går att täppa till.

Grundkartan har inga av prototypens servicebyggnader längre (receptionen, restaurangen, servicehusen, tömningsplatserna, laddplatsen och bryggan). Deras symboler står kvar där de stod. Byggnaderna för bad och aktiviteter är utbytta mot de egna modellerna på samma plats och med samma symbol: minigolf, lekplatsen (lekplats med torn), lekplatsen vid Östra stranden (lekplats i trä), jacuzzin (bubbelpool), trollet, fotbollsplanen, utsiktstornet, bastuflotten och skärgårdsbåten. Kajakuthyrningen och lekplatsen vid Sandstranden har fått nya byggnader (kajakställ och lekplats i trä), och vid stranden finns Beach lounge: sandyta med repstaket, silvrig husvagn där de säljer öl och glass, kylboxar, solsegel, picknickbord och lastpallssoffor med kuddar. Gruppnamnen i `lagen` är `uthyrning`, `lekplats2` och `beachlounge`.

Alla objekt i **Bygg** är ritade direkt i koden, i samma stil som Andreas modell: stugorna (tre storlekar plus stuga fyrbädd, stuga vid infarten, stor stuga vid infarten och stuga Rovfåglarna), receptionen, kiosken, servicehusen, Bodils hus, lekplatserna, minigolfen, dansbanan, bubbelpoolen, trollen, tälten, fordonen, kanoten, parasollet och flaggstången. Flera av dem rör sig: bastun, grillkåtan och grillplatsen ryker, gungorna och ringarna gungar, väderkvarnen på minigolfen snurrar, flaggan vajar, bubbelpoolen bubblar, trollen andas och roddbåten och kanoten guppar när de ligger i vattnet. Med inställningen "minska rörelse" i operativsystemet står allt still. Inga separata modellfiler behövs. Föremål som sparats med de tidigare modellfilerna (`"t": "m:<id>"`) ritas automatiskt med motsvarande egen modell. Mappen `assets/karta3d/objekt/` används inte längre och kan tas bort.

### Kortkommandon

| Tangent | Gör |
| --- | --- |
| Ctrl+Z / Ctrl+Y | Ångra / gör om |
| Ctrl+C / Ctrl+V / Ctrl+D | Kopiera / klistra in vid muspekaren / duplicera |
| Ctrl+A | Markera alla tillagda objekt |
| Delete, Backspace | Ta bort markerat |
| Pilar (Shift = större steg) | Flytta markerat |
| R / Shift+R | Vrid markerat, eller objektet som ska placeras |
| + / − | Större / mindre |
| Page Up / Page Down | Höj / sänk markerat |
| Enter / Esc | Avsluta område eller linje / avbryt |
| V, B, G, O, L | Byt verktyg (Välj, Bygg, Rad, Område, Linjer) |
| T | Växla vy ovanifrån |
| Backspace under ritning | Ta bort senaste hörnet |
| Mellanslag + dra | Flytta kartan i trädläget |
| ? | Visa alla kortkommandon |

### Formatet på `tillagg`

```json
{
  "v": 2,
  "stugor":  [{ "s": "m", "f": "rod", "x": 100.2, "z": 112.0, "r": 0, "y": 0, "nr": "17" }],
  "foremal": [{ "t": "servicehus", "x": 134.0, "z": 100.0, "r": -0.52, "y": 0 }],
  "omr":     [{ "t": "parkering", "p": [[110, 120], [120, 120], [120, 127], [110, 127]] }],
  "linjer":  [{ "t": "brygga", "p": [[92, 140], [92, 152]], "b": 1.8 }, { "t": "staket", "p": [[80, 100], [90, 100]] }],
  "trad":    { "add": [[75.1, 115.3, "g", 1.1]], "del": [[90, 100, 3]] },
  "ikoner":  { "jacuzzi": [114.0, 130.5] },
  "lager":   ["bastuflotte", "g:torn"],
  "bas":     { "rensa": true },
  "poi":     { "andra": { "jacuzzi": { "namn": "Badtunna", "text": "…", "kat": "bad" } },
               "nya":   [{ "id": "n1", "namn": "Klippbadet norr", "kat": "bad", "x": 60, "z": 95 }] },
  "nrVisa":  true,
  "underlag": { "dx": 1, "dz": 0, "s": 1.01, "r": 0 },
  "gnamn":   { "reception": "Gamla receptionen" },
  "borttagna": ["reception"]
}
```

`lager` är platserna i **Att placera** (symbolens id, eller `g:` och gruppens namn). `bas.rensa` döljer grundkartans träd, stugrader och småsaker. Stugor och föremål kan ha `k` (storlek, 1 = 100 %) och `namn`. `omr[].v` är typ av platser för tält- och husvagnsytor. `gnamn` är egna namn på prototypens byggnader och `borttagna` är byggnader som tagits bort för gott. `poi.andra` ändrar befintliga symboler, `poi.nya` är nya symboler. Äldre `tillagg` med `"v": 1` läses som vanligt.

Nya och omdöpta symboler syns i listan på sajten. I Claude Design-prototypen är listan statisk.

### Ändring på servern

Prompt till Claude Code:

> Områdeskartan i 3D (`assets/karta3d/`) skickar `POST /api/karta3d.php` med `{ "lagen": {…}, "tillagg": {…}, "status": "utkast" | "publicerad" }` och rubriken `X-CSRF-Token`. Uppdatera endpointen och lagringen i `cms/storage/karta3d.json`:
> 1. Kräv inloggad redaktör och giltig CSRF-token, annars 401/403. Validera att `lagen` och `tillagg` är objekt och att kroppen är under 1 MB, annars 400.
> 2. `status: "utkast"`: spara som `utkast` (med `tid` och redaktörens namn) utan att röra det publicerade. `status: "publicerad"` (eller saknas): spara som publicerat och ta bort utkastet.
> 3. Spara varje POST även i en historik (behåll de senaste 50) med `id`, `tid`, `status`, `av`, `lagen`, `tillagg`.
> 4. `GET ?historik=1` (bara redaktör) svarar `{ "versioner": [{ "id", "tid", "status", "av" }] }`, nyast först. `GET ?version=<id>` svarar `{ "lagen", "tillagg" }`.
> 5. Svara `{ "ok": true, "tid": "…" }` eller `{ "error": "…" }`.
> 6. Sidan som skriver ut `window.DragsoKarta3D` ska skriva ut publicerade `lagen` och `tillagg` för alla. För inloggade redaktörer också `redigera: true`, `csrf`, `sparaUrl` och, om ett utkast finns, `utkast: { lagen, tillagg, tid }`.

## Bra att veta

- **Prestanda:** three.js (cirka 600 kB) laddas först när någon öppnar kartan, inte när startsidan laddas. Ritningen pausas när kartan stängs.
- **Tillgänglighet:** panelen är en dialog. Fokus hålls inne i den, Esc stänger kortet och sedan kartan, och fokus går tillbaka till fliken. Listan visar alla platser för den som inte kan använda 3D-vyn.
- **Minskade rörelser:** den som har valt det i telefonen eller datorn får stillastående bild och ingen glidande panel.
- **Sol och skuggor:** solen och skuggorna följer besökarens klocka, räknat för Dragsös läge. Solen går aldrig lägre än 10°, och på natten står den kvar där den gick ner. En redaktör kan välja "Fast" under Tema > Sol och skuggor, då står solen still som förut. Där finns också reglagen "Visa datum" och "Visa klockan" för att förhandsvisa andra årstider och tider. De sparas inte.
- **Levande mark, vatten och detaljer:** gräsets variation, vågor mot stranden, glitter i vattnet, stenar och grästuvor räknas fram i koden och lägger inte till några filer. På mobil blir det färre stenar och tuvor och inga molnskuggor.
- **Utan WebGL:** visas ett meddelande, och listan fungerar ändå.
- **Länkar i korten** går till sajtens sidor: `/kontakt`, `/information/restaurang-butik`, `/aktiviteter/uthyrning`, `/bastuflotte`, `/aktiviteter/aventyrsminigolf`, `/skattjakt` och `/skargardstrafiken`. Kontrollera att adresserna stämmer.
- **Content Security Policy:** har sajten en CSP behöver den tillåta skript från den egna domänen (`script-src 'self'`). Inget annat.
- **Texter** som ännu är platshållare står inom [hakparenteser], till exempel för lekplatserna. Sök efter `[` i `karta3d.js`.

## Prompt till Claude Code

Klistra in det här i Claude Code i sajtens repo, med mappen `karta3d` uppackad bredvid. (Har sajten redan kartan inlagd räcker det med att byta ut filerna och köra prompten under **Ändring på servern** ovan.)

> Lägg in områdeskartan i 3D på startsidan. Kopiera mappen `karta3d` till `assets/karta3d/` (inklusive `vendor/`). Lägg till `<script src="/assets/karta3d/karta3d.js" defer></script>` före `</body>` i mallen för startsidan, och bara där. Ändra inget i filerna i `karta3d/`. Kontrollera att länkarna i korten (sök efter `"url"` i `karta3d.js`) pekar på sidor som finns på sajten, och säg till om någon saknas. Om sajten har en Content Security Policy, kontrollera att den tillåter skript från den egna domänen. Testa sedan på startsidan: fliken ska synas på högerkanten, kartan ska öppnas helskärm, och Esc eller krysset ska stänga den.
