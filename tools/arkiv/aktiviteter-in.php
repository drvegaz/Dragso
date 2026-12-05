<?php
// Aktiviteterna i CMS:et (2026-12-04, modulen aktiviteter): korten på Upplev får id (sidans namn), så att översättningarna
// följer kortet när det flyttas eller tas bort (nyckeln …items.@<id>.name i stället för …items.<index>.name).
// Samtidigt (Andreas 2026-12-04): Gäddsafari bort (kortet, "gäddsafari" i Över dagens lista och i Bastuflottens text),
// "Ubbes och Smillas skattmysterium" som eget kort till sidan Skattjakt, och Skattjaktens kort bara om Kapten Grim.
// sv, en och de; översättningarna läggs in som godkända. Rör inget om korten redan har id.
//
//   php tools/aktiviteter-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/aktiviteter-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$sv = $read("$in/site.json");
$A = 'pages.aktiviteter';
foreach (['top', 'all'] as $l) foreach ($sv['pages']['aktiviteter'][$l]['items'] as $x)
  if (isset($x['id'])) exit("Korten har redan id – inget gjort.\n");

// Det nya kortet och de ändrade texterna, per språk.
const UBBE = [
  'sv' => ['name' => 'Ubbes och Smillas skattmysterium', 'value' => 'gratis för gäster',
    'text' => 'Hitta de försvunna bilderna runt om på ön och lös mysteriet. För barn 3–7 år, andra betalar 20 kr.',
    'imageAlt' => 'Karta över Dragsö med Ubbe och Smilla'],
  'en' => ['name' => 'Ubbe and Smilla’s treasure mystery', 'value' => 'free for guests',
    'text' => 'Find the missing pictures hidden around the island and solve the mystery. For children aged 3–7, others pay SEK 20.',
    'imageAlt' => 'Map of Dragsö with Ubbe and Smilla'],
  'de' => ['name' => 'Ubbes und Smillas Schatzmysterium', 'value' => 'gratis für Gäste',
    'text' => 'Findet die verschwundenen Bilder auf der Insel und löst das Rätsel. Für Kinder von 3–7 Jahren, andere zahlen 20 SEK.',
    'imageAlt' => 'Karte von Dragsö mit Ubbe und Smilla'],
];
const SKATT_TEXT = [
  'sv' => 'Jakten på Kapten Grims skatt, för barn från 5 år. Andra betalar 20 kr.',
  'en' => 'The hunt for Captain Grim’s treasure, for children from age 5. Others pay SEK 20.',
  'de' => 'Die Suche nach Kapitän Grims Schatz, für Kinder ab 5 Jahren. Andere zahlen 20 SEK.',
];
// Texter där gäddsafarin nämns: [sökväg i innehållet, [språk => [sök, ersätt]]].
const BYT = [
  ['pages.over-dagen.do.note', ['sv' => [', gäddsafari', ''], 'en' => [', pike safaris', ''], 'de' => [', Hechtsafari', '']]],
  ['pages.bastuflotte.sections.@a03fce1b.body', ['sv' => ['såsom gäddsafari, konferens', 'såsom konferens'],
    'en' => ['such as pike safari, a conference', 'such as a conference'], 'de' => ['wie Hechtsafari, Konferenz', 'wie Konferenz']]],
];

// Kortens id: sidans namn (unikt i listan).
$ids = [];
foreach (['top', 'all'] as $l) {
  $sett = [];
  foreach ($sv['pages']['aktiviteter'][$l]['items'] as $i => $x) {
    $id = $x['page'];
    for ($n = 2; isset($sett[$id]); $n++) $id = $x['page'] . "-$n";
    $sett[$id] = true;
    $ids[$l][$i] = $id;
  }
}
$gadd = array_search('gaddsafari', array_column($sv['pages']['aktiviteter']['all']['items'], 'page'), true);
$skatt = array_search('skattjakt', array_column($sv['pages']['aktiviteter']['all']['items'], 'page'), true);
if ($skatt === false) exit("Skattjaktens kort saknas – inget gjort.\n");

// Sökväg med @id → nycklarna (för BYT), och läsa/skriva där.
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

// Samma ändringar i varje språks innehåll.
$andra = function (array $site, string $lang) use ($ids, $gadd, $skatt): array {
  $a = &$site['pages']['aktiviteter'];
  foreach (['top', 'all'] as $l) foreach ($a[$l]['items'] as $i => $x) $a[$l]['items'][$i] = ['id' => $ids[$l][$i]] + $x;
  $a['all']['items'][$skatt]['text'] = SKATT_TEXT[$lang];
  $ny = ['id' => 'ubbe-och-smilla', 'page' => 'skattjakt', 'topic' => 'barn', 'name' => UBBE[$lang]['name'], 'value' => UBBE[$lang]['value'],
    'text' => UBBE[$lang]['text'], 'image' => 'assets/img/sidor/skattjakt/ubbe-och-smillas-skattmysterium.jpg', 'imageAlt' => UBBE[$lang]['imageAlt']];
  array_splice($a['all']['items'], $skatt + 1, 0, [$ny]);
  if ($gadd !== false) array_splice($a['all']['items'], $gadd + ($gadd > $skatt ? 1 : 0), 1);
  unset($a);
  foreach (BYT as [$path, $per]) {
    [$sok, $ers] = $per[$lang];
    $v = las($site, $path);
    if (!is_string($v) || !str_contains($v, $sok)) { echo "$lang: hittade inte \"$sok\" i $path\n"; continue; }
    skriv($site, nycklar($site, $path), str_replace($sok, $ers, $v));
  }
  return $site;
};

$nySv = $andra($sv, 'sv');
file_put_contents("$out/site.json", $enc($nySv));
file_put_contents("$out/site.js", $js($nySv));
echo "sv: " . count($nySv['pages']['aktiviteter']['all']['items']) . " kort i listan (var " . count($sv['pages']['aktiviteter']['all']['items']) . ")"
  . ($gadd === false ? ', Gäddsafari fanns inte' : ', Gäddsafari borttagen') . "\n";

$tid = gmdate('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $lang) {
  if (!is_file("$in/site.$lang.json")) continue;
  $site = $andra($read("$in/site.$lang.json"), $lang);
  $store = is_file("$inI18n/$lang.json") ? $read("$inI18n/$lang.json") : [];
  $ny = [];
  $n = 0;
  foreach ($store as $k => $v) {
    if (preg_match('/^pages\.aktiviteter\.(top|all)\.items\.(\d+)\.(.+)$/', (string)$k, $m)) {
      if ($m[1] === 'all' && (int)$m[2] === $gadd) continue;   // gäddsafarins texter
      $k = "$A.$m[1].items.@" . $ids[$m[1]][(int)$m[2]] . ".$m[3]";
      $n++;
    }
    $ny[$k] = $v;
  }
  $godk = fn(string $text, string $source) => ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => 'mattias (Andreas önskemål)', 'at' => $tid];
  $ny["$A.all.items.@skattjakt.text"] = $godk(SKATT_TEXT[$lang], SKATT_TEXT['sv']);
  foreach (UBBE['sv'] as $f => $svText) $ny["$A.all.items.@ubbe-och-smilla.$f"] = $godk(UBBE[$lang][$f], $svText);
  foreach (BYT as [$path, $per]) {
    $svNu = las($nySv, $path);
    $txt = las($site, $path);
    if (!is_string($svNu) || !is_string($txt)) continue;
    if (isset($ny[$path])) { $ny[$path]['text'] = $txt; $ny[$path]['source'] = $svNu; $ny[$path]['at'] = $tid; }
    else $ny[$path] = $godk($txt, $svNu);
  }
  file_put_contents("$outI18n/$lang.json", $enc($ny));
  file_put_contents("$out/site.$lang.json", $enc($site));
  file_put_contents("$out/site.$lang.js", $js($site, 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  echo "$lang: $n nycklar flyttade till id, " . count($ny) . " i översättningarna\n";
}
