<?php
// Andreas svar på /flytt (2026-12-04, genomfört 2026-12-05). Skriptet ändrar innehållet på sv/en/de:
//  1. Minigolf 80 kr (barn under 12 år 60 kr) i stället för 70/50 kr: start, Upplev (korten och prisrutan), Över dagen.
//     Biljardgolf (70/50) och kombopriserna rörs inte.
//  2. Cykel: cyklarna är Monark (inte Crescent med 3 växlar).
//  3. Obokningsbara platser: "Säsongsplatser 2026" blir för- och eftersäsongsplatser 2027 (8 000 / 6 000 kr, el 3,50 kr/kWh),
//     samma som sidan För- och eftersäsong.
//  4. Bokningsreglerna: sen ankomst i högsäsong ska meddelas efter 22:00 (inte 20:00), och en mening om att höra av sig om man
//     kommer efter att receptionen har stängt.
//  5. Zonerna och tältplatserna får fältet priceTo (pris från–till, Andreas 2026-12-05). 0 tills Andreas har gett siffrorna;
//     utan båda priserna visas "se pris i bokningen".
//     ui.priceRange ("från {fran} till {till} kr") och ui.priceDates (stugornas "Pris per natt: beror på datumen").
//  6. Sidfoten: Inför ankomst (samlad på På plats) och Gäddsafari (borttagen) tas bort ur gruppernas listor.
// Översättningarna läggs in som godkända. Går att köra flera gånger: det som redan är gjort hoppas över.
//
//   php tools/andreas-svar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/andreas-svar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$now = date('c');

// Logisk sökväg (med @id för listor med id, som översättningsnycklarna) → sökväg med index i den givna datan, eller null.
$losa = function (array $d, string $logisk): ?array {
  $ref = $d; $ut = [];
  foreach (explode('.', $logisk) as $k) {
    if (str_starts_with($k, '@')) {
      if (!is_array($ref)) return null;
      $i = null;
      foreach ($ref as $n => $v) if (is_array($v) && ($v['id'] ?? null) === substr($k, 1)) { $i = $n; break; }
      if ($i === null) return null;
      $k = $i;
    }
    if (!is_array($ref) || !array_key_exists($k, $ref)) return null;
    $ref = $ref[$k]; $ut[] = $k;
  }
  return $ut;
};
$hamta = function (array $d, array $vag) { foreach ($vag as $k) $d = $d[$k]; return $d; };
$satt = function (array &$d, array $vag, $v): void { $ref = &$d; foreach ($vag as $k) $ref = &$ref[$k]; $ref = $v; };

// 1. Minigolf: 70 → 80 och 50 → 60 i just de här fälten (alla språk).
$minigolf = ['pages.start.day.rows.0.value', 'pages.aktiviteter.golf.rows.0.1', 'pages.aktiviteter.golf.rows.1.1',
  'pages.aktiviteter.top.items.@aventyrsminigolf.tag', 'pages.aktiviteter.all.items.@aventyrsminigolf.value',
  'pages.aktiviteter.all.items.@aventyrsminigolf.text', 'pages.over-dagen.do.items.0.value', 'pages.over-dagen.do.items.0.text'];
$golfPris = fn(string $s) => preg_replace(['/(?<!\d)(?<!\d[.,])70(?!\d|[.,]\d)/u', '/(?<!\d)(?<!\d[.,])50(?!\d|[.,]\d)/u'], ['80', '60'], $s);
// Ett svenskt "från N kr" (Andreas har skrivit så på Över dagen) översätts direkt, i stället för att räknas om.
$franPris = fn(string $sv, int $k) => preg_match('/^från (\d+) kr$/u', $sv, $m) ? [1 => "from SEK $m[1]", 2 => "ab $m[1] SEK"][$k] : null;
// Fälten med index i stället för id: kontrollera att de gäller minigolfen.
$arMinigolf = fn(array $d, string $l) => !str_contains($l, '.rows.0.value') && !str_contains($l, 'over-dagen.do.items.0')
  || (($hamta($d, array_slice($losa($d, $l) ?? [], 0, -1))['page'] ?? '') === 'aventyrsminigolf');

// 2–4. Textbyten per språk: logisk sökväg => [[sv före, sv efter], [en före, en efter], [de före, de efter]].
$byten = [
  'pages.cykel.sections.@a898c596-t.body' => [
    ['av märket Crescent med 3 växlar, korg fram', 'av märket Monark, med korg fram'],
    ['Crescent bikes with 3 gears, a front basket', 'Monark bikes with a front basket'],
    ['der Marke Crescent mit 3 Gängen, Korb vorne', 'der Marke Monark mit Korb vorne']],
  'pages.bokningsregler.sections.@a275d8f9.body' => [
    ["Alla ankomster senare än 20:00 skall meddelas under hög och peaksäsong.", "Alla ankomster senare än 22:00 skall meddelas under hög och peaksäsong.\nKommer ni efter att receptionen har stängt? Hör av er i förväg, så berättar vi hur ni gör."],
    ["All arrivals later than 8 pm must be notified in high and peak season.", "All arrivals later than 10 pm must be notified in high and peak season.\nArriving after reception has closed? Get in touch in advance and we will tell you what to do."],
    ["Alle Ankünfte nach 20:00 Uhr müssen in der Haupt- und Hochsaison angemeldet werden.", "Alle Ankünfte nach 22:00 Uhr müssen in der Haupt- und Hochsaison angemeldet werden.\nKommt ihr nach Schließung der Rezeption an? Meldet euch vorher, dann erklären wir euch, wie es geht."]],
];
// 3. Försäsongsplatserna (avsnitt vars svenska rubrik börjar med "Säsongsplatser 2026"): hela fält per språk.
$forsasong = [
  'title' => ['För- och eftersäsongsplatser 2027, grön och blå zon', 'Early and late season pitches 2027, green and blue zone', 'Vor- und Nachsaisonplätze 2027, grüne und blaue Zone'],
  'rows.0.0' => ['Försäsong 24/3–19/6 2027', 'Early season 24/3–19/6 2027', 'Vorsaison 24.3.–19.6.2027'],
  'rows.0.1' => ['8 000 kr', 'SEK 8,000', '8.000 SEK'],
  'rows.1.0' => ['Eftersäsong 21/8–11/10 2027', 'Late season 21/8–11/10 2027', 'Nachsaison 21.8.–11.10.2027'],
  'rows.1.1' => ['6 000 kr', 'SEK 6,000', '6.000 SEK'],
];
$sidfotBort = ['infor-ankomst', 'gaddsafari'];
// 5. Texterna för priset: från–till (zonerna och tältplatserna) och stugornas "Pris per natt" utan från-pris.
$uiTexter = [
  'ui.priceRange' => ['från {fran} till {till} kr', 'from SEK {fran} to {till}', 'von {fran} bis {till} SEK'],
  'ui.priceDates' => ['beror på datumen', 'depends on your dates', 'je nach Datum'],
];

$sv = $read("$in/site.json");
// Avsnitten med försäsongsplatserna (logiska sökvägar), hittade i den svenska datan.
$forsAvsnitt = [];
foreach ((array)($sv['pages'] ?? []) as $sida => $pg)
  foreach ((array)($pg['sections'] ?? []) as $n => $s)
    if (is_array($s) && (str_starts_with((string)($s['title'] ?? ''), 'Säsongsplatser 2026') || ($s['title'] ?? '') === $forsasong['title'][0]))
      $forsAvsnitt[] = "pages.$sida.sections." . (isset($s['id']) ? '@' . $s['id'] : $n);
echo "försäsongsavsnitt: " . (implode(', ', $forsAvsnitt) ?: 'inga') . "\n";

// Gemensamt för alla språk: priceTo och sidfoten (strukturen, inga texter).
$struktur = function (array &$d, string $l) use ($sidfotBort): void {
  foreach ((array)($d['pages']['camping']['zones']['list'] ?? []) as $i => $z) if (is_array($z) && !array_key_exists('priceTo', $z)) $d['pages']['camping']['zones']['list'][$i]['priceTo'] = 0;
  if (isset($d['pages']['camping']['tent']) && !array_key_exists('priceTo', $d['pages']['camping']['tent'])) $d['pages']['camping']['tent']['priceTo'] = 0;
  foreach ((array)($d['footer']['groups'] ?? []) as $g => $grp) {
    $fore = count((array)($grp['items'] ?? []));
    $d['footer']['groups'][$g]['items'] = array_values(array_filter((array)($grp['items'] ?? []), fn($it) => !in_array($it['page'] ?? '', $sidfotBort, true)));
    if (count($d['footer']['groups'][$g]['items']) !== $fore) echo "$l: sidfoten, grupp $g: " . ($fore - count($d['footer']['groups'][$g]['items'])) . " borttagna\n";
  }
};
// Sidfotens översättningsnycklar per index (footer.groups.N.items.M.*) flyttas inte: grupperna har bara 'page' per rad.

$sv0 = $sv;
foreach ($minigolf as $l) {
  if (!($v = $losa($sv, $l)) || !$arMinigolf($sv, $l)) { echo "sv: $l finns inte (eller är inte minigolf), hoppar över\n"; continue; }
  $satt($sv, $v, $golfPris((string)$hamta($sv, $v)));
}
foreach ($byten as $l => $t) {
  if (!($v = $losa($sv, $l))) { echo "sv: $l finns inte, hoppar över\n"; continue; }
  $satt($sv, $v, str_replace($t[0][0], $t[0][1], (string)$hamta($sv, $v)));
}
foreach ($forsAvsnitt as $a) foreach ($forsasong as $f => $t) if ($v = $losa($sv, "$a.$f")) $satt($sv, $v, $t[0]);
foreach ($uiTexter as $l => $t) $sv['ui'][substr($l, 3)] = $t[0];
$struktur($sv, 'sv');
echo 'sv: ' . ($sv === $sv0 ? 'redan gjort' : 'ändrad') . "\n";
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));

foreach (['en' => 1, 'de' => 2] as $lang => $k) {
  if (!is_file("$in/site.$lang.json")) { echo "$lang: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$lang.json");
  $store = is_file("$inI18n/$lang.json") ? $read("$inI18n/$lang.json") : [];
  $n = 0;
  // Sätter en översättning: i språkfilen (sökväg med index) och i översättningarna (logisk nyckel).
  $lagg = function (string $l, string $text, string $kalla) use (&$site, &$store, $losa, $satt, $now, &$n, $lang): void {
    if ($v = $losa($site, $l)) $satt($site, $v, $text);
    if (($store[$l]['text'] ?? null) !== $text) { $store[$l] = ['text' => $text, 'source' => $kalla, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now]; $n++; }
  };
  foreach ($minigolf as $l) {
    if (!($sv_v = $losa($sv, $l)) || !$arMinigolf($sv, $l)) continue;
    $fore = $store[$l]['text'] ?? (($v = $losa($site, $l)) ? (string)$hamta($site, $v) : null);
    if ($fore === null) { echo "$lang: $l saknar översättning, hoppar över\n"; continue; }
    $svText = (string)$hamta($sv, $sv_v);
    $lagg($l, $franPris($svText, $k) ?? $golfPris($fore), $svText);
  }
  foreach ($byten as $l => $t) {
    if (!($sv_v = $losa($sv, $l))) continue;
    $fore = $store[$l]['text'] ?? null;
    if ($fore === null) { echo "$lang: $l saknar översättning, hoppar över\n"; continue; }
    if (!str_contains($fore, $t[$k][0]) && !str_contains($fore, $t[$k][1])) { echo "$lang: $l har inte den väntade texten, hoppar över\n"; continue; }
    $lagg($l, str_replace($t[$k][0], $t[$k][1], $fore), (string)$hamta($sv, $sv_v));
  }
  foreach ($forsAvsnitt as $a) foreach ($forsasong as $f => $t) $lagg("$a.$f", $t[$k], $t[0]);
  foreach ($uiTexter as $l => $t) { $site['ui'][substr($l, 3)] = $t[$k]; $lagg($l, $t[$k], $t[0]); }
  $site0 = $site;
  $struktur($site, $lang);
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$lang.json", $enc($store));
  file_put_contents("$out/site.$lang.json", $enc($site));
  file_put_contents("$out/site.$lang.js", $js($site, 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  echo "$lang: $n översättningar ändrade\n";
}
