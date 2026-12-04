<?php
// Platsnummer som saknas på områdeskartan (Mattias 2026-12-04). Kartans platser kom från bokningens lediga platser vid en
// sökning (maj 2027), så de platser som var bokade då saknades. tools/platser-bokningen.json är alla campingplatser som
// bokningen har gett ett läge för (sparade sökningar + getAvailablePools för två datum, 2026-12-04): nr => [x, y, kategori].
// Skriptet lägger till de som inte redan finns i karta.platser (site.json och site.<språk>.json), i nummerordning sist.
// Platser som redan finns flyttas inte (de kan ha flyttats för hand i CMS:et). Går att köra flera gånger.
//
//   php tools/platser-in.php <data-mapp> [<ut-data>]
declare(strict_types=1);
$in = $argv[1] ?? null; $out = $argv[2] ?? $in;
if (!$in) exit("Användning: php tools/platser-in.php <data-mapp> [<ut-data>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$bok = $read(__DIR__ . '/platser-bokningen.json');
uksort($bok, 'strnatcmp');
if (!is_dir($out)) mkdir($out, 0775, true);
foreach (['' => null, 'en' => 'en', 'de' => 'de'] as $suf => $l) {
  $f = $l ? "site.$l.json" : 'site.json';
  if (!is_file("$in/$f")) { echo "$f: finns inte\n"; continue; }
  $site = $read("$in/$f");
  if (!isset($site['karta']['platser'])) { echo "$f: ingen karta, hoppar över\n"; continue; }
  $har = array_flip(array_map(fn($p) => strtoupper((string)$p['nr']), $site['karta']['platser']));
  $nya = 0;
  foreach ($bok as $nr => [$x, $y, $pool]) {
    if (isset($har[strtoupper((string)$nr)])) continue;
    $site['karta']['platser'][] = ['nr' => (string)$nr, 'x' => $x, 'y' => $y, 'pool' => $pool];
    $nya++;
  }
  file_put_contents("$out/$f", $enc($site));
  file_put_contents("$out/" . ($l ? "site.$l.js" : 'site.js'), $js($site, $l ? 'window.SITE_LANG = ' . json_encode($l) . ";\n" : ''));
  echo "$f: $nya nya, nu " . count($site['karta']['platser']) . "\n";
}
