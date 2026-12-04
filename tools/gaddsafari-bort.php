<?php
// Gäddsafarin finns inte längre (Andreas 2026-12-04): bort från Konferens, Event, För förening och Friskvård, och raden
// "Med övernattning och gäddsafari som aktivitet" i Konferens prisexempel. Gäddfisket med egen båt (Sportfiske, fiskepaketen)
// är kvar. sv, en och de; översättningarna läggs in som godkända. (Kortet, sidan, Över dagen och Bastuflotten:
// tools/aktiviteter-in.php.) Rör inget som redan är ändrat.
//
//   php tools/gaddsafari-bort.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/gaddsafari-bort.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$aktiviteter = [
  'sv' => 'Få ett välförtjänt avbrott från er konferens och kombinera er vistelse hos oss med aktiviteter som äventyrsminigolf, teambuilding, dryckesprovning och jacuzzi.',
  'en' => 'Take a well-earned break from your conference and combine your stay with activities such as adventure mini golf, team building, drinks tastings and a hot tub.',
  'de' => 'Gönnt euch eine verdiente Pause von der Konferenz und kombiniert euren Aufenthalt mit Aktivitäten wie Abenteuer-Minigolf, Teambuilding, Getränkeverkostung und Jacuzzi.',
];
// Hela texter som byts: sökväg (med @id) => [språk => ny text]; bara om den gamla texten nämner gäddsafarin.
$hela = [
  'pages.konferens.summary' => [
    'sv' => 'Dragsö i Karlskrona är den perfekta mötesplatsen för konferens för ert företag, med aktiviteter och måltider.',
    'en' => 'Dragsö in Karlskrona is the perfect venue for your company conference, with activities and meals.',
    'de' => 'Dragsö in Karlskrona ist der perfekte Ort für die Konferenz deiner Firma, mit Aktivitäten und gutem Essen.'],
  'pages.konferens.sections.@a3f4ac99.body' => $aktiviteter,
  'pages.event.sections.@adcdd204.body' => $aktiviteter,
  'pages.for-forening.sections.@a9dc5acc.body' => [
    'sv' => 'Vi erbjuder även aktiviteter hos oss på Dragsö, till exempel äventyrsminigolf och teambuilding.',
    'en' => 'We also offer activities here on Dragsö, such as adventure mini golf and team building.',
    'de' => 'Wir bieten bei uns auf Dragsö auch Aktivitäten an, zum Beispiel Abenteuer-Minigolf und Teambuilding.'],
];
// Delar av texter: sökväg => [språk => [sök, ersätt]].
$delar = [
  'pages.friskvard.sections.@a212a9f2.body' => ['sv' => ['såsom gäddsafari, konferens', 'såsom konferens'],
    'en' => ['such as a pike safari, a conference', 'such as a conference'], 'de' => ['wie Hechtsafari, Konferenz', 'wie Konferenz']],
];
const PRIS = 'pages.konferens.sections.@a1f6cc41-p.rows';   // raden med gäddsafarin tas bort
const NAMN = '/gädd|pike|hecht/i';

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

// Prisraden: index i den svenska tabellen (samma plats på alla språk).
$sv = $read("$in/site.json");
$rader = las($sv, PRIS);
$rad = null;
foreach ((array)$rader as $i => $r) if (preg_match(NAMN, (string)($r[0] ?? ''))) $rad = $i;

$andra = function (array $site, string $lang) use ($hela, $delar, $rad): array {
  foreach ($hela as $path => $per) {
    $v = las($site, $path);
    if (!is_string($v)) { echo "$lang: $path saknas\n"; continue; }
    if (!preg_match(NAMN, $v)) continue;
    skriv($site, nycklar($site, $path), $per[$lang]);
  }
  foreach ($delar as $path => $per) {
    [$sok, $ers] = $per[$lang];
    $v = las($site, $path);
    if (!is_string($v) || !str_contains($v, $sok)) { if (is_string($v) && preg_match(NAMN, $v)) echo "$lang: hittade inte \"$sok\" i $path\n"; continue; }
    skriv($site, nycklar($site, $path), str_replace($sok, $ers, $v));
  }
  if ($rad !== null && ($k = nycklar($site, PRIS)) !== null) {
    $r = las($site, PRIS);
    array_splice($r, $rad, 1);
    skriv($site, $k, $r);
  }
  return $site;
};

$nySv = $andra($sv, 'sv');
file_put_contents("$out/site.json", $enc($nySv));
file_put_contents("$out/site.js", $js($nySv));
echo 'sv: ' . ($rad === null ? 'ingen prisrad med gäddsafari' : 'prisrad ' . ($rad + 1) . ' borttagen') . "\n";

$tid = gmdate('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $lang) {
  if (!is_file("$in/site.$lang.json")) continue;
  $site = $andra($read("$in/site.$lang.json"), $lang);
  $store = is_file("$inI18n/$lang.json") ? $read("$inI18n/$lang.json") : [];
  $n = 0;
  foreach (array_merge(array_keys($hela), array_keys($delar)) as $path) {
    $svNu = las($nySv, $path);
    $txt = las($site, $path);
    if (!is_string($svNu) || !is_string($txt) || ($store[$path]['text'] ?? null) === $txt) continue;
    $store[$path] = ['text' => $txt, 'source' => $svNu, 'status' => 'approved', 'by' => 'mattias (Andreas önskemål)', 'at' => $tid];
    $n++;
  }
  // Prisraden: radens nycklar bort, de efter flyttas upp ett steg.
  if ($rad !== null) {
    $ny = [];
    foreach ($store as $k => $v) {
      if (preg_match('/^' . preg_quote(PRIS, '/') . '\.(\d+)\.(.+)$/', (string)$k, $m)) {
        if ((int)$m[1] === $rad) continue;
        if ((int)$m[1] > $rad) $k = PRIS . '.' . ((int)$m[1] - 1) . '.' . $m[2];
      }
      $ny[$k] = $v;
    }
    $store = $ny;
  }
  file_put_contents("$outI18n/$lang.json", $enc($store));
  file_put_contents("$out/site.$lang.json", $enc($site));
  file_put_contents("$out/site.$lang.js", $js($site, 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  echo "$lang: $n texter ändrade\n";
}
