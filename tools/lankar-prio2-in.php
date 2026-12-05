<?php
// Länkar och navigering, prio 2 (Claudes ingångsanalys + Claude Designs genomgång, Mattias 2026-12-05). sv, en och de;
// översättningarna läggs in som godkända.
//   1. Över dagen i menyn efter Upplev (nav). Menyns översättningsnycklar byggs om från träden (nav.N.label).
//   2. Startsidans dörr till Över dagen heter "En dag på ön" i stället för "Upplev Dragsö" (menyns Upplev går till Aktiviteter).
//   3. Bo hos oss: "Mer om"-avsnittets länkar till Bokningsregler och Avbokning bort, de står redan under "Bra att veta innan
//      du bokar" (know.pages). Städning och Företagsboende är kvar.
//   4. Priser camping: PDF-länken blir en länk till sökningen på Camping (#platsstorlekar), och För- och eftersäsong läggs till.
// Rör inget som redan är ändrat (kan köras flera gånger).
//
//   php tools/lankar-prio2-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/lankar-prio2-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

const NAV = ['sv' => 'Över dagen', 'en' => 'Day visit', 'de' => 'Tagesbesuch'];
const DORR = ['sv' => 'En dag på ön', 'en' => 'A day on the island', 'de' => 'Ein Tag auf der Insel'];
const STORLEK = ['sv' => 'Platsstorlekar: hitta en plats som räcker', 'en' => 'Pitch sizes: find a pitch that fits', 'de' => 'Platzgrößen: einen passenden Platz finden'];
const SASONG = ['sv' => 'För- och eftersäsong', 'en' => 'Early and late season', 'de' => 'Vor- und Nachsaison'];

$andra = function (array $s, string $lang): array {
  // 1. Menyn
  $nav = (array)($s['nav'] ?? []);
  if (!in_array('over-dagen', array_column($nav, 'page'), true)) {
    $efter = array_search('aktiviteter', array_column($nav, 'page'), true);
    array_splice($nav, $efter === false ? count($nav) : $efter + 1, 0, [['label' => NAV[$lang], 'page' => 'over-dagen']]);
    $s['nav'] = $nav;
  }
  // 2. Dörren till Över dagen
  foreach ((array)($s['pages']['start']['doors']['items'] ?? []) as $i => $d)
    if (($d['page'] ?? '') === 'over-dagen') $s['pages']['start']['doors']['items'][$i]['name'] = DORR[$lang];
  // 3. Bo hos oss
  $know = (array)($s['pages']['boende']['know']['pages'] ?? []);
  if (isset($s['pages']['boende']['more']['links']))
    $s['pages']['boende']['more']['links'] = array_values(array_filter($s['pages']['boende']['more']['links'],
      fn($l) => !in_array($l['href'] ?? '', $know, true)));
  // 4. Priser camping
  $links = (array)($s['pages']['priser-camping']['links'] ?? []);
  foreach ($links as $i => $l)
    if (($l['href'] ?? '') === 'assets/pdf/Platsstorlekar.pdf') $links[$i] = ['label' => STORLEK[$lang], 'href' => 'platsstorlekar'];
  if (!in_array('for-eftersasong', array_column($links, 'href'), true)) $links[] = ['label' => SASONG[$lang], 'href' => 'for-eftersasong'];
  $s['pages']['priser-camping']['links'] = $links;
  return $s;
};

$sv = $andra($read("$in/site.json"), 'sv');
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'sv: meny ' . implode(', ', array_column($sv['nav'], 'label')) . "\n";

// Översättningarna för listorna som ändrats byggs om från träden: gamla nycklar bort, nya in (godkända). En text som
// redan fanns med samma källa behåller sin historik (by/at).
$listor = ['nav' => 'label', 'pages.boende.more.links' => 'label', 'pages.priser-camping.links' => 'label'];
$hamta = function (array $s, string $path) { foreach (explode('.', $path) as $k) $s = $s[$k] ?? []; return $s; };
$tid = gmdate('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $lang) {
  if (!is_file("$in/site.$lang.json")) continue;
  $site = $andra($read("$in/site.$lang.json"), $lang);
  $store = is_file("$inI18n/$lang.json") ? $read("$inI18n/$lang.json") : [];
  $gammal = $store;
  foreach ($listor as $lista => $falt) {
    foreach (array_keys($store) as $k) if (str_starts_with($k, "$lista.")) unset($store[$k]);
    foreach ((array)$hamta($site, $lista) as $i => $rad) {
      $k = "$lista.$i.$falt";
      $text = (string)($rad[$falt] ?? '');
      $kalla = (string)($hamta($sv, $lista)[$i][$falt] ?? '');
      $fore = null;
      foreach ($gammal as $gk => $gv) if (str_starts_with($gk, "$lista.") && ($gv['source'] ?? null) === $kalla && ($gv['text'] ?? null) === $text) { $fore = $gv; break; }
      $store[$k] = $fore ?? ['text' => $text, 'source' => $kalla, 'status' => 'approved', 'by' => 'mattias (länkar prio 2)', 'at' => $tid];
    }
  }
  foreach ((array)($sv['pages']['start']['doors']['items'] ?? []) as $i => $d) {
    if (($d['page'] ?? '') !== 'over-dagen') continue;
    $k = "pages.start.doors.items.$i.name";
    if (($store[$k]['text'] ?? null) !== DORR[$lang]) $store[$k] = ['text' => DORR[$lang], 'source' => DORR['sv'], 'status' => 'approved', 'by' => 'mattias (länkar prio 2)', 'at' => $tid];
  }
  file_put_contents("$out/site.$lang.json", $enc($site));
  file_put_contents("$out/site.$lang.js", $js($site, 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  file_put_contents("$outI18n/$lang.json", $enc($store));
  echo "$lang: meny " . implode(', ', array_column($site['nav'], 'label')) . "\n";
}
