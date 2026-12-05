<?php
// Länkar och navigering, prio 3 och 4 (Claudes ingångsanalys + Claude Designs genomgång, Mattias 2026-12-05). sv, en, de;
// översättningarna läggs in som godkända.
//   Sidfoten: Skärgårdsbyn 4 och 3 bäddar var för sig; Före resan får Inför ankomst (→ På plats) och Avbokning.
//   Småfel: döda "här"-länkar på Påsklov och Om Dragsö, gamla avbokningsformuläret på Bokningsregler, affarsverken.se på
//   Tillgänglighet, Midsommars rubrik (Lövmarknaden) och beskrivning, stavfelet Skårgårdstrafiken, Havsviken via https,
//   Captain Grim på svenska på Skattjakt, "Från sidan" på Vanliga frågor.
// En översättning vars källa var den gamla svenska texten får den nya som källa (texten står kvar om den inte ändras här).
// Kan köras flera gånger.
//
//   php tools/lankar-prio34-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/lankar-prio34-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

const FB = 'https://fb.me/e/2A5s5q2Va';   // samma som Påsklovs länk "Evenemanget på Facebook"
const ALC = 'https://www.havsviken.se/a-la-carte-lagsasong-2/';
const LUNCH = 'https://www.havsviken.se/lunch/';

// Delar av texter: sida => [[sv => [sök, ersätt], en => …, de => …], …]. Söks i hela pages.<sida>.
$delar = [
  'pasklov' => [
    ['sv' => ['Visa gärna ditt intresse för vårt evenemang här för att', 'Visa gärna ditt intresse för [evenemanget på Facebook](' . FB . ') för att'],
     'en' => ['Show your interest in our event here to get', 'Show your interest in [the event on Facebook](' . FB . ') to get'],
     'de' => ['Zeig gern hier dein Interesse an unserer Veranstaltung,', 'Zeig gern dein Interesse an [der Veranstaltung auf Facebook](' . FB . '),']],
    ['sv' => ['För att få notiser följ gärna vårt Facebook evenemang här.', 'För att få notiser, följ gärna [evenemanget på Facebook](' . FB . ').'],
     'en' => ['To get notifications, follow our Facebook event here.', 'To get notifications, follow [the event on Facebook](' . FB . ').'],
     'de' => ['folge gern hier unserer Facebook-Veranstaltung.', 'folge gern [der Veranstaltung auf Facebook](' . FB . ').']],
    ['sv' => ["• Á la carte meny Klicka Här!\n• Lunch meny Klicka Här!", '• [À la carte-meny](' . ALC . ")\n• [Lunchmeny](" . LUNCH . ')'],
     'en' => ["• À la carte menu: click here!\n• Lunch menu: click here!", '• [À la carte menu](' . ALC . ")\n• [Lunch menu](" . LUNCH . ')'],
     'de' => ["• À-la-carte-Karte: hier klicken!\n• Mittagskarte: hier klicken!", '• [À-la-carte-Karte](' . ALC . ")\n• [Mittagskarte](" . LUNCH . ')']],
  ],
  'om-dragso' => [
    ['sv' => ['Läs mer om våra obokningsbara platser här.', 'Läs mer om våra [obokningsbara platser](obokningsbara-platser).'],
     'en' => ['Read more about our non-bookable pitches here.', 'Read more about our [non-bookable pitches](obokningsbara-platser).'],
     'de' => ['Mehr über unsere nicht buchbaren Plätze liest du hier.', 'Mehr über unsere [nicht buchbaren Plätze](obokningsbara-platser).']],
  ],
  'bokningsregler' => [   // formuläret fanns på gamla sajten; hur avbokningen ska gå till är en fråga till Andreas (/flytt)
    ['sv' => ['Avbokning sker skriftligt via formuläret https://www.dragso.se/avbokning/', 'Avbokning sker skriftligt till receptionen, se [Kontakt](kontakt).'],
     'en' => ['Cancellations are made in writing using the form at https://www.dragso.se/avbokning/', 'Cancellations are made in writing to reception, see [Contact](kontakt).'],
     'de' => ['Stornierungen erfolgen schriftlich über das Formular https://www.dragso.se/avbokning/', 'Stornierungen erfolgen schriftlich an die Rezeption, siehe [Kontakt](kontakt).']],
  ],
  'tillganlighet' => [
    ['sv' => ['Vill ni åka ut med affärsverkens båtar? Följ denna länken för att se tider: https://www.affarsverken.se/skargardstrafiken/', 'Vill ni åka ut med skärgårdsbåtarna? Tiderna finns på sidan [Skärgårdstrafiken](skargardstrafiken).'],
     'en' => ['Want to take an Affärsverken archipelago boat? Follow this link for timetables: https://www.affarsverken.se/skargardstrafiken/', 'Want to take an archipelago boat? The timetables are on our [archipelago boats](skargardstrafiken) page.'],
     'de' => ['Möchtet ihr mit den Schiffen von Affärsverken in die Schären fahren? Hier findet ihr die Fahrpläne: https://www.affarsverken.se/skargardstrafiken/', 'Möchtet ihr mit den Schärenbooten fahren? Die Fahrpläne findet ihr auf der Seite [Schärenboote](skargardstrafiken).']],
  ],
];
foreach (['konferens', 'event', 'for-forening'] as $s) $delar[$s][] = ['sv' => ['http://havsviken.se', 'https://havsviken.se'], 'en' => ['http://havsviken.se', 'https://havsviken.se'], 'de' => ['http://havsviken.se', 'https://havsviken.se']];

$grimSv = "I hundratals år har Kapten Grims skatt legat gömd på Dragsö.\nMen ingen visste att skatten dolde en uråldrig hemlighet …\n\n"
  . "Det sägs att varje år, när höstdimman rullar in över Karlskrona och Halloweek kommer, vaknar den gamla förbannelsen.\n\n"
  . "Precis när mörkret faller ekar det djupa ljudet av ett skeppshorn över havet.\n\n"
  . "Ur dimman seglar Kapten Grims två svarta piratskepp fram, tysta som skuggor. Seglen fladdrar fast det är vindstilla, och Grims gamla piratbesättning vandrar längs relingen. I fören på det största skeppet står Kapten Grim själv.\n\n"
  . "Hans långa svarta skägg har blivit silvergrått av havsdimman, guldringarna glimmar i månskenet och ärret över ögat lyser svagt grönt. Ingen vet om han lever eller är ett spöke, men hans mörka skratt hörs över hela ön.\n\n"
  . "”Min skatt är fortfarande gömd …\nMen ingen ska ta den utan att först visa sitt mod!”\n\n"
  . "Under Halloweek sprider Kapten Grim ut nya hemliga tecken över Dragsö. Mystiska bokstäver, konstiga märken och gåtfulla ledtrådar dyker upp där ingen har sett dem förut.\n\n"
  . "Men natten är också full av faror …\n\n"
  . "Grims spökpirater patrullerar ön med fladdrande lyktor och letar efter den som vågar utmana deras kapten. Hör du sablarna skramla eller ser ett svagt grönt ljus bland träden måste du vara modig och fortsätta. Kapten Grim har lovat att den som hittar alla hemliga tecken före soluppgången får öppna den magiska skattkistan en gång till.\n\n"
  . "Men den som ger upp får vänta till nästa Halloweek på chansen att komma tillbaka. Så samla ditt mod, håll ögonen öppna och följ ledtrådarna genom dimman. Kanske är det ni som blir skattjägarna som bryter Kapten Grims förbannelse och hittar hans legendariska skatt.\n\n"
  . "Halloweek-äventyret börjar nu … om du vågar!";

// Hela texter: sökväg (med @id) => [språk => text]. Saknas ett språk ändras bara svenskan (och källan för översättningen).
$hela = [
  'pages.midsommar.sections.@abfa4637.title' => ['sv' => 'Lövmarknaden i Karlskrona', 'en' => 'The Leaf Market in Karlskrona', 'de' => 'Der Laubmarkt in Karlskrona'],
  'pages.midsommar.summary' => ['sv' => 'Dragsö Camping är ett populärt besöksmål under midsommar. Vi anordnar traditionellt midsommarfirande med dans kring midsommarstången och aktiviteter. Välkomna!'],
  'pages.skargardstrafiken.seoTitle' => ['sv' => 'Skärgårdstrafiken - Dragsö Camping & Stugby i Karlskrona skärgård'],
  'pages.skattjakt.sections.@a12f5eb2.title' => ['sv' => 'Kapten Grims återkomst'],
  'pages.skattjakt.sections.@a12f5eb2.body' => ['sv' => $grimSv],
  'pages.vanliga-fragor.note' => ['sv' => 'Läs mer på sidan', 'en' => 'More on the page', 'de' => 'Mehr auf der Seite'],
];

const BYAR = ['sv' => ['Skärgårdsbyn 4 bäddar', 'Skärgårdsbyn 3 bäddar'], 'en' => ['Skärgårdsbyn 4 beds', 'Skärgårdsbyn 3 beds'], 'de' => ['Skärgårdsbyn 4 Betten', 'Skärgårdsbyn 3 Betten']];

function nycklar(array $site, string $path): ?array {
  $ut = [];
  foreach (explode('.', $path) as $seg) {
    if (str_starts_with($seg, '@')) {
      $hit = null;
      foreach ($site as $k => $v) if (is_array($v) && ($v['id'] ?? null) === substr($seg, 1)) { $hit = $k; break; }
      if ($hit === null) return null;
      $seg = $hit;
    }
    if (!is_array($site) || !array_key_exists($seg, $site)) return null;
    $site = $site[$seg];
    $ut[] = $seg;
  }
  return $ut;
}
function las(array $site, string $path) {
  $k = nycklar($site, $path);
  if ($k === null) return null;
  foreach ($k as $s) $site = $site[$s];
  return $site;
}
function skriv(array &$site, array $k, $v): void {
  $ref = &$site;
  foreach ($k as $s) $ref = &$ref[$s];
  $ref = $v;
}
function ersatt_i(&$x, string $sok, string $ers, int &$n): void {
  if (is_array($x)) { foreach ($x as &$v) ersatt_i($v, $sok, $ers, $n); unset($v); return; }
  if (is_string($x) && str_contains($x, $sok)) { $x = str_replace($sok, $ers, $x); $n++; }
}

$footerIdx = function (array $s, string $forsta): ?int {
  foreach ((array)($s['footer']['groups'] ?? []) as $g => $grp) if ((($grp['items'][0]['page'] ?? '')) === $forsta) return $g;
  return null;
};

$andra = function (array $s, string $lang) use ($delar, $hela, $footerIdx): array {
  foreach ($delar as $sida => $lista) foreach ($lista as $d) {
    [$sok, $ers] = $d[$lang];
    $n = 0;
    if (isset($s['pages'][$sida])) ersatt_i($s['pages'][$sida], $sok, $ers, $n);
    $text = '';
    array_walk_recursive($s['pages'][$sida], function ($v) use (&$text) { if (is_string($v)) $text .= $v . "
"; });
    if (!$n && !str_contains($text, $ers)) echo "$lang: hittade inte \"" . mb_substr($sok, 0, 50) . "\" på $sida\n";
  }
  foreach ($hela as $path => $per) {
    if (!isset($per[$lang])) continue;
    $k = nycklar($s, $path);
    if ($k === null) { echo "$lang: $path saknas\n"; continue; }
    skriv($s, $k, $per[$lang]);
  }
  // Sidfoten: Bo hos oss
  if (($g = $footerIdx($s, 'boende')) !== null) {
    $items = $s['footer']['groups'][$g]['items'];
    $sidor = array_column($items, 'page');
    $i4 = array_search('skargardsbyn-4', $sidor, true);
    if ($i4 !== false) {
      $items[$i4]['label'] = BYAR[$lang][0];
      if (!in_array('skargardsbyn-3', $sidor, true)) array_splice($items, $i4 + 1, 0, [['page' => 'skargardsbyn-3', 'label' => BYAR[$lang][1]]]);
      else $items[array_search('skargardsbyn-3', $sidor, true)]['label'] = BYAR[$lang][1];
    }
    $s['footer']['groups'][$g]['items'] = $items;
  }
  // Sidfoten: Före resan (Hitta hit, Inför ankomst, Bokningsregler, Avbokning, …)
  if (($g = $footerIdx($s, 'hitta-hit')) !== null) {
    $items = $s['footer']['groups'][$g]['items'];
    if (!in_array('infor-ankomst', array_column($items, 'page'), true)) array_splice($items, 1, 0, [['page' => 'infor-ankomst']]);
    $ib = array_search('bokningsregler', array_column($items, 'page'), true);
    if (!in_array('avbokning', array_column($items, 'page'), true)) array_splice($items, $ib === false ? count($items) : $ib + 1, 0, [['page' => 'avbokning']]);
    $s['footer']['groups'][$g]['items'] = $items;
  }
  return $s;
};

$svFore = $read("$in/site.json");
$sv = $andra($svFore, 'sv');
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv klar\n";

$tid = gmdate('Y-m-d\TH:i:sP');
$av = 'mattias (länkar prio 3–4)';
foreach (['en', 'de'] as $lang) {
  if (!is_file("$in/site.$lang.json")) continue;
  $fore = $read("$in/site.$lang.json");
  $site = $andra($fore, $lang);
  $store = is_file("$inI18n/$lang.json") ? $read("$inI18n/$lang.json") : [];
  $gammal = $store;
  // 1. Sidfotens listor byggs om från träden (nycklarna flyttas när rader läggs till).
  foreach (['boende', 'hitta-hit'] as $forsta) {
    if (($g = $footerIdx($site, $forsta)) === null) continue;
    $lista = "footer.groups.$g.items";
    foreach (array_keys($store) as $k) if (str_starts_with($k, "$lista.")) unset($store[$k]);
    foreach ($site['footer']['groups'][$g]['items'] as $i => $rad) {
      if (!isset($rad['label'])) continue;
      $kalla = (string)($sv['footer']['groups'][$g]['items'][$i]['label'] ?? '');
      $fore = null;
      foreach ($gammal as $gk => $gv) if (str_starts_with($gk, "$lista.") && ($gv['source'] ?? null) === $kalla && ($gv['text'] ?? null) === $rad['label']) { $fore = $gv; break; }
      $store["$lista.$i.label"] = $fore ?? ['text' => $rad['label'], 'source' => $kalla, 'status' => 'approved', 'by' => $av, 'at' => $tid];
    }
  }
  // 2. Övriga nycklar: texten från det nya trädet där den ändrats här, källan = den nya svenska texten.
  foreach ($store as $k => $v) {
    if (str_starts_with($k, 'footer.groups.')) continue;
    $svGammal = las($svFore, $k);
    $svNy = las($sv, $k);
    $txtNy = las($site, $k);
    if (!is_string($svNy)) continue;
    $andrad = false;
    if (is_string($svGammal) && $svGammal !== $svNy && ($v['source'] ?? null) === $svGammal) { $store[$k]['source'] = $svNy; $andrad = true; }
    if (is_string($txtNy) && $txtNy !== ($v['text'] ?? null) && $txtNy !== $svNy) { $store[$k]['text'] = $txtNy; $andrad = true; }
    if ($andrad) { $store[$k]['status'] = 'approved'; $store[$k]['by'] = $av; $store[$k]['at'] = $tid; }
  }
  // 3. Hela texter som bara ändrats på svenska och saknar översättning: behåll språkets gamla text (Captain Grim).
  foreach ($hela as $path => $per) {
    $txt = las($site, $path);
    if (isset($store[$path]) || !is_string($txt)) continue;
    $store[$path] = ['text' => $txt, 'source' => (string)las($sv, $path), 'status' => 'approved', 'by' => $av, 'at' => $tid];
  }
  file_put_contents("$out/site.$lang.json", $enc($site));
  file_put_contents("$out/site.$lang.js", $js($site, 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  file_put_contents("$outI18n/$lang.json", $enc($store));
  echo "$lang klar\n";
}
