<?php
// Kortare sidfot (förslag 1–3, Mattias 2026-12-08, skissen https://claude.ai/artifact/NnwUHhJiFZEfRLTfNRoaWv): grupperna i
// footer.groups får högst sju rader. Bo hos oss utan de enskilda stugorna och Obokningsbara platser, Upplev med de viktigaste
// och "Alla aktiviteter →" sist ("mer": true), På plats utan Städning. Övriga grupper som förut. Sidorna finns kvar på sajten.
// Ändrar footer.groups i site*.json/js och flyttar översättningarna (footer.groups.G.items.I.*) till de nya platserna, så att
// de engelska och tyska texterna följer med. Stoppar utan att ändra något om grupperna inte ser ut som väntat.
//   php tools/arkiv/sidfot-kortare.php <in> <ut>   (<in>: site*.json och en.json/de.json från testsidan)
declare(strict_types=1);
[$_, $in, $out] = $argv + [null, null, null];
if (!$in || !$out) exit("Användning: php tools/arkiv/sidfot-kortare.php <in> <ut>\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '@', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// Grupp => sidorna i den nya ordningen. Grupper som inte står här lämnas som de är.
const NY = [
  0 => ['boende', 'rum', 'camping', 'priser-camping', 'stallplatser', 'lediga-platser'],
  1 => ['over-dagen', 'aventyrsminigolf', 'bastuflotte', 'uthyrning', 'sportfiske', 'sommarprogram', 'aktiviteter'],
  2 => ['pa-plats', 'omradeskarta', 'restaurang-butik', 'ordningsregler', 'felanmalan', 'skargardstrafiken', 'vanliga-fragor'],
];
const MER = [1 => 'aktiviteter'];   // raden som blir "… →" (länken till översikten)
const VANTAT = [
  0 => ['boende', 'orlogsbyn', 'stugsviter', 'varldsarvsbyn', 'fiskebyn', 'skargardsbyn-4', 'skargardsbyn-3', 'strandstugan', 'dragsostugan', 'rum', 'camping', 'priser-camping', 'stallplatser', 'obokningsbara-platser', 'lediga-platser'],
  1 => ['aktiviteter', 'over-dagen', 'aventyrsminigolf', 'bastuflotte', 'motorbat', 'uthyrning', 'sportfiske', 'friskvard', 'skattjakt', 'sommarprogram', 'pasklov', 'midsommar', 'jul-nyar', 'utflyktsmal-i-narheten'],
  2 => ['pa-plats', 'omradeskarta', 'restaurang-butik', 'ordningsregler', 'stadning', 'felanmalan', 'skargardstrafiken', 'vanliga-fragor'],
];

// Gammalt index => nytt index per grupp, ur den svenska listan.
$sv = $read("$in/site.json");
$flytt = [];
foreach (VANTAT as $g => $sidor) {
  $har = array_map(fn($it) => (string)($it['page'] ?? ''), (array)($sv['footer']['groups'][$g]['items'] ?? []));
  if ($har !== $sidor) exit("Grupp $g ser inte ut som väntat, inget ändrat: " . implode(', ', $har) . "\n");
  foreach (NY[$g] as $nytt => $sida) $flytt[$g][array_search($sida, $har, true)] = $nytt;
}

foreach (['' => 'sv', '.en' => 'en', '.de' => 'de'] as $suf => $l) {
  $s = $read("$in/site$suf.json");
  foreach ($flytt as $g => $karta) {
    $gamla = $s['footer']['groups'][$g]['items'];
    $nya = [];
    foreach ($karta as $gi => $ni) $nya[$ni] = $gamla[$gi];
    ksort($nya);
    foreach ($nya as &$it) if (isset(MER[$g]) && ($it['page'] ?? '') === MER[$g]) $it['mer'] = true;
    unset($it);
    $s['footer']['groups'][$g]['items'] = array_values($nya);
  }
  file_put_contents("$out/site$suf.json", $enc($s));
  file_put_contents("$out/site$suf.js", $js($s, $l === 'sv' ? '' : 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
}

foreach (['en', 'de'] as $l) {
  $t = $read("$in/$l.json");
  $ut = [];
  $bort = 0;
  foreach ($t as $k => $v) {
    if (preg_match('/^footer\.groups\.(\d+)\.items\.(\d+)\.(.+)$/', $k, $m) && isset($flytt[(int)$m[1]])) {
      $ni = $flytt[(int)$m[1]][(int)$m[2]] ?? null;
      if ($ni === null) { $bort++; continue; }   // raden finns inte längre
      $ut["footer.groups.$m[1].items.$ni.$m[3]"] = $v;
      continue;
    }
    $ut[$k] = $v;
  }
  file_put_contents("$out/$l.json", $enc($ut));
  echo "$l.json: " . count($t) . " → " . count($ut) . " nycklar ($bort borttagna rader)\n";
}
echo "Klart\n";
