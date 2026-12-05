<?php
// Färre sidor, steg 1: dubbletterna (PLAN-ombyggnad.md "Färre sidor" A; Andreas sa ja 2026-12-05, med kravet att de gamla
// sidorna sparas så att det går att ångra). Skriptet:
//  1. Sparar en kopia av varje sida som slås ihop (sv, en, de och översättningarna) i tools/sparade-sidor/<sida>.json.
//     Innehållet ligger dessutom kvar i pages.<sida>; det är bara sidfilen som blir en vidarebefordran (DR_SAMLAD i site.php).
//  2. Flyttar det som saknas på målsidan, med översättningarna (nyckeln pages.<gammal>.sections.@<id>… → pages.<ny>…):
//     - Kösystem på högsäsong: avsnitten "Kösystem" (a4623880) och "Kösystem högsäsong" (abafda18) till Obokningsbara platser,
//       efter informationstexten. Avsnittet "Obokningsbara platser" (a3cd6756) är samma text som finns där och flyttas inte.
//     - Avbokning: avsnittet "Avbokningsregler" (ab8605f0) till Bokningsregler, efter "Vid bokning".
//     Städlista (samma text som Städning), Information och Ankomst på Dragsö (kopior av det som finns på På plats och andra
//     sidor) flyttar inget.
//  3. Tar bort sidorna ur sidfoten.
// Ångra: ta bort raden i DR_SAMLAD, återställ sidfilen ur git och lägg tillbaka raden i sidfoten (kopian har den).
// Går att köra flera gånger: avsnitt som redan finns på målsidan hoppas över, och kopian skrivs bara om den inte finns.
//
//   php tools/farre-sidor-1.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/farre-sidor-1.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$samlas = ['information', 'ankomst-pa-dragso', 'kosystem-hogsasong', 'stadlista', 'avbokning'];
// [från sida, avsnittets id, till sida, efter avsnittet med id (eller null = sist)]
$flytt = [
  ['kosystem-hogsasong', 'a4623880', 'obokningsbara-platser', 'ae8e2512-t'],
  ['kosystem-hogsasong', 'abafda18', 'obokningsbara-platser', 'a4623880'],
  ['avbokning', 'ab8605f0', 'bokningsregler', 'ae1c2c17'],
];

$filer = ['sv' => $read("$in/site.json")];
foreach (['en', 'de'] as $l) if (is_file("$in/site.$l.json")) $filer[$l] = $read("$in/site.$l.json");
$store = [];
foreach (['en', 'de'] as $l) $store[$l] = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];

// 1. Kopian.
$mapp = __DIR__ . '/sparade-sidor';
if (!is_dir($mapp)) mkdir($mapp, 0775, true);
foreach ($samlas as $sida) {
  $fil = "$mapp/$sida.json";
  if (is_file($fil)) { echo "kopia finns redan: $sida\n"; continue; }
  $kopia = ['sparad' => date('c'), 'om' => "Sidan $sida innan den slogs ihop (tools/farre-sidor-1.php).", 'sidor' => [], 'oversattningar' => [], 'sidfot' => []];
  foreach ($filer as $l => $d) {
    $kopia['sidor'][$l] = $d['pages'][$sida] ?? null;
    foreach ((array)($d['footer']['groups'] ?? []) as $g => $grp)
      foreach ((array)($grp['items'] ?? []) as $r => $it) if (($it['page'] ?? '') === $sida) $kopia['sidfot'][$l] = ['grupp' => $g, 'rad' => $r, 'post' => $it];
  }
  foreach ($store as $l => $s) $kopia['oversattningar'][$l] = array_filter($s, fn($k) => str_starts_with($k, "pages.$sida."), ARRAY_FILTER_USE_KEY);
  file_put_contents($fil, $enc($kopia) . "\n");
  echo "kopia sparad: tools/sparade-sidor/$sida.json\n";
}

// 2. Avsnitten.
$hittaIdx = fn(array $sections, string $id) => array_search($id, array_map(fn($s) => is_array($s) ? ($s['id'] ?? null) : null, $sections), true);
foreach ($flytt as [$fran, $id, $till, $efter]) {
  foreach ($filer as $l => &$d) {
    $src = (array)($d['pages'][$fran]['sections'] ?? []);
    $dst = (array)($d['pages'][$till]['sections'] ?? []);
    $i = $hittaIdx($src, $id);
    if ($i === false) { echo "$l: $fran har inte avsnittet $id, hoppar över\n"; continue; }
    if ($hittaIdx($dst, $id) !== false) { echo "$l: $till har redan avsnittet $id\n"; continue; }
    $pos = $efter !== null ? $hittaIdx($dst, $efter) : false;
    $pos = $pos === false ? count($dst) : $pos + 1;
    array_splice($dst, $pos, 0, [$src[$i]]);
    $d['pages'][$till]['sections'] = $dst;
    echo "$l: $fran/$id → $till (plats $pos)\n";
  }
  unset($d);
  foreach ($store as $l => &$s) {
    $n = 0;
    foreach ($s as $k => $v) {
      if (!str_starts_with($k, "pages.$fran.sections.@$id.")) continue;
      $ny = "pages.$till.sections.@$id." . substr($k, strlen("pages.$fran.sections.@$id."));
      if (!isset($s[$ny])) { $s[$ny] = $v; $n++; }
    }
    echo "$l: $n översättningar kopierade för $id\n";
  }
  unset($s);
}

// 3. Sidfoten.
foreach ($filer as $l => &$d) {
  foreach ((array)($d['footer']['groups'] ?? []) as $g => $grp) {
    $fore = count((array)($grp['items'] ?? []));
    $d['footer']['groups'][$g]['items'] = array_values(array_filter((array)($grp['items'] ?? []), fn($it) => !in_array($it['page'] ?? '', $samlas, true)));
    if (($bort = $fore - count($d['footer']['groups'][$g]['items'])) > 0) echo "$l: sidfoten, grupp $g: $bort borttagna\n";
  }
}
unset($d);
// Sidfotsrader med label har översättningar per index (footer.groups.G.items.R.label); de här fem har ingen label, men raderna
// efter dem i samma grupp flyttar upp. Flytta deras nycklar så att de följer med.
foreach ($store as $l => &$s) {
  $sv = $read("$in/site.json");
  foreach ((array)($sv['footer']['groups'] ?? []) as $g => $grp) {
    $gamla = array_column((array)($grp['items'] ?? []), 'page');
    $nya = array_values(array_filter($gamla, fn($p) => !in_array($p, $samlas, true)));
    if ($gamla === $nya) continue;
    $flyttade = [];
    foreach ($s as $k => $v) if (preg_match("/^footer\\.groups\\.$g\\.items\\.(\\d+)\\.(.+)$/", $k, $m)) {
      $ny = array_search($gamla[(int)$m[1]] ?? '', $nya, true);
      unset($s[$k]);
      if ($ny !== false) $flyttade["footer.groups.$g.items.$ny.$m[2]"] = $v;
    }
    $s = $flyttade + $s;
  }
}
unset($s);

// Laga sidfotsnycklar som redan pekar på fel rad (tidigare skript tog bort rader utan att flytta nycklarna, t.ex.
// "Jul och nyår" som låg kvar på rad 22): nyckeln flyttas till raden i samma grupp som har samma svenska label.
foreach ($store as $l => &$s) {
  foreach ($s as $k => $v) {
    if (!preg_match('/^footer\.groups\.(\d+)\.items\.(\d+)\.label$/', $k, $m)) continue;
    $items = (array)($filer['sv']['footer']['groups'][(int)$m[1]]['items'] ?? []);
    if (($items[(int)$m[2]]['label'] ?? null) === ($v['source'] ?? null)) continue;
    $ratt = array_search($v['source'] ?? null, array_map(fn($it) => $it['label'] ?? null, $items), true);
    unset($s[$k]);
    if ($ratt !== false && !isset($s["footer.groups.$m[1].items.$ratt.label"])) { $s["footer.groups.$m[1].items.$ratt.label"] = $v; echo "$l: $k → rad $ratt
"; }
    else echo "$l: $k borttagen (ingen rad med samma text)
";
  }
}
unset($s);

if (!is_dir($out)) mkdir($out, 0775, true);
if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
file_put_contents("$out/site.json", $enc($filer['sv']));
file_put_contents("$out/site.js", $js($filer['sv']));
foreach (['en', 'de'] as $l) {
  if (!isset($filer[$l])) continue;
  file_put_contents("$out/site.$l.json", $enc($filer[$l]));
  file_put_contents("$out/site.$l.js", $js($filer[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  file_put_contents("$outI18n/$l.json", $enc($store[$l]));
}
echo "klar\n";
