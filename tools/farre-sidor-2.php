<?php
// Färre sidor, steg 2 (Andreas sa ja 2026-12-05; de gamla sidorna sparas så att det går att ångra), plus wifi och ett dubbelt
// avsnitt. Skriptet, på sv/en/de:
//  1. Sparar en kopia av varje sida som slås ihop i tools/sparade-sidor/<sida>.json (som steg 1). Innehållet ligger också kvar
//     i pages.<sida>; sidfilen blir en vidarebefordran (DR_SAMLAD i includes/site.php).
//  2. Flyttar avsnitten, med översättningarna (pages.<gammal>.sections.@<id>… → pages.<ny>…) och en rubrik där avsnittet saknar
//     en egen på den nya sidan. Den gamla sidans toppbild följer med som bild i det första avsnittet:
//     - Biljardgolf och Shuffleboard → Äventyrsminigolf (text och priser).
//     - Return of Grim → Skattjakt.
//     - Hållbarhet (sex avsnitt) och Fototävling → Om Dragsö.
//     - Försäljare → Kontakt, i rutan "Bra att veta" (pages.kontakt.more.sections, nycklar per index); länken till Försäljare
//       där tas bort.
//  3. Wifi (Mattias 2026-12-05): rutan pages.pa-plats.wifi på På plats, som genvägen Wifi hoppar till (#wifi), med
//     nätverksnamnet och hastigheten från sidan Internet och wifi; svaret på "Finns det internet?" får nätverksnamnet.
//  4. Tar bort det dubbla avsnittet "Information obokningsbara platser" (ab9cfece) på Obokningsbara platser (Mattias 2026-12-05;
//     samma text finns i avsnittet efter).
//  5. Tar bort de sammanslagna sidorna ur sidfoten (och flyttar sidfotsnycklarna med raderna).
// Går att köra flera gånger.
//
//   php tools/farre-sidor-2.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/farre-sidor-2.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$now = date('c');
$LANG = ['en' => 1, 'de' => 2];

$samlas = ['biljardgolf', 'shuffleboard', 'returnofgrim', 'hallbarhet', 'fototavling', 'forsaljare', 'internet-access-wifi'];
// [från sida, avsnittets id, till sida, efter id (null = sist), rubrik [sv, en, de] eller null, ta med sidans toppbild]
$flytt = [
  ['biljardgolf', 'a159280b', 'aventyrsminigolf', null, ['Biljardgolf', 'Billiard golf', 'Billardgolf'], true],
  ['biljardgolf', 'afcb2f62-p', 'aventyrsminigolf', 'a159280b', ['Pris biljardgolf', 'Billiard golf prices', 'Preise Billardgolf'], false],
  ['shuffleboard', 'a8002f9f', 'aventyrsminigolf', 'afcb2f62-p', ['Shuffleboard, dart och beer pong', 'Shuffleboard, darts and beer pong', 'Shuffleboard, Darts und Beer Pong'], true],
  ['shuffleboard', 'aaa6ded3-p', 'aventyrsminigolf', 'a8002f9f', ['Priser shuffleboard, dart och beer pong', 'Prices: shuffleboard, darts and beer pong', 'Preise: Shuffleboard, Darts und Beer Pong'], false],
  ['returnofgrim', 'a12f5eb2', 'skattjakt', null, null, true],
  ['hallbarhet', 'a28bbe71', 'om-dragso', null, ['Hållbarhet och miljöpolicy', 'Sustainability and environmental policy', 'Nachhaltigkeit und Umweltpolitik'], true],
  ['hallbarhet', 'ad48bb10', 'om-dragso', 'a28bbe71', null, false],
  ['hallbarhet', 'a90615bb', 'om-dragso', 'ad48bb10', null, false],
  ['hallbarhet', 'a4a4049f', 'om-dragso', 'a90615bb', null, false],
  ['hallbarhet', 'a5540eb7', 'om-dragso', 'a4a4049f', null, false],
  ['hallbarhet', 'ab7bd082', 'om-dragso', 'a5540eb7', null, false],
  ['fototavling', 'adaf7006', 'om-dragso', null, ['Fototävling', 'Photo competition', 'Fotowettbewerb'], true],
];
$wifi = [
  'title' => ['Wifi', 'Wifi', 'WLAN'],
  'label' => ['Nätverk', 'Network', 'Netzwerk'],
  'network' => ['Cloud Dragso FREE', 'Cloud Dragso FREE', 'Cloud Dragso FREE'],
  'text' => ['Gratis och öppet, cirka 10/10 Mbit/s. Det täcker cirka 95 % av området, och hastigheten kan variera med platsen. Räcker det inte där du bor är du välkommen att sitta i matsalen i det centrala servicehuset.',
    'Free and open, about 10/10 Mbit/s. It covers about 95% of the site, and the speed can vary depending on where you are. If it does not reach you, you are welcome to sit in the dining room in the central service building.',
    'Kostenlos und offen, etwa 10/10 Mbit/s. Es deckt etwa 95 % des Geländes ab, die Geschwindigkeit kann je nach Platz schwanken. Reicht es bei Ihnen nicht, sind Sie im Speisesaal des zentralen Servicegebäudes willkommen.'],
];
$fragaInternet = ['Ja, gratis wifi på nästan hela området: anslut till Cloud Dragso FREE. Vi kan inte lova att det fungerar på just din plats. Räcker det inte där är du välkommen att sitta i matsalen i det centrala servicehuset.',
  'Yes, free wifi covers almost the whole site: connect to Cloud Dragso FREE. We can’t guarantee that it works at your particular pitch. If it doesn’t reach you, you are welcome to sit in the dining room in the central service building.',
  'Ja, kostenloses WLAN auf fast dem ganzen Gelände: Verbinden Sie sich mit Cloud Dragso FREE. Wir können nicht versprechen, dass es auf Ihrem Platz funktioniert. Reicht es dort nicht, sind Sie im Speisesaal des zentralen Servicegebäudes willkommen.'];

$filer = ['sv' => $read("$in/site.json")];
foreach ($LANG as $l => $_) if (is_file("$in/site.$l.json")) $filer[$l] = $read("$in/site.$l.json");
$store = [];
foreach ($LANG as $l => $_) $store[$l] = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
$sv0 = $filer['sv'];
$sattT = function (string $l, string $nyckel, string $text, string $kalla) use (&$store, $now): void {
  if (($store[$l][$nyckel]['text'] ?? null) !== $text) $store[$l][$nyckel] = ['text' => $text, 'source' => $kalla, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
};

// 1. Kopian (före allt annat).
$mapp = __DIR__ . '/sparade-sidor';
if (!is_dir($mapp)) mkdir($mapp, 0775, true);
foreach ($samlas as $sida) {
  $fil = "$mapp/$sida.json";
  if (is_file($fil)) { echo "kopia finns redan: $sida\n"; continue; }
  $kopia = ['sparad' => $now, 'om' => "Sidan $sida innan den slogs ihop (tools/farre-sidor-2.php).", 'sidor' => [], 'oversattningar' => [], 'sidfot' => []];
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
$idx = fn(array $sections, string $id) => array_search($id, array_map(fn($s) => is_array($s) ? ($s['id'] ?? null) : null, $sections), true);
foreach ($flytt as [$fran, $id, $till, $efter, $rubrik, $bild]) {
  $gjort = false;
  foreach ($filer as $l => &$d) {
    $src = (array)($d['pages'][$fran]['sections'] ?? []);
    $dst = (array)($d['pages'][$till]['sections'] ?? []);
    $i = $idx($src, $id);
    if ($i === false) { echo "$l: $fran har inte $id\n"; continue; }
    if ($idx($dst, $id) !== false) continue;
    $sek = $src[$i];
    if ($rubrik) $sek['title'] = $rubrik[$l === 'sv' ? 0 : $LANG[$l]];
    if ($bild && ($d['pages'][$fran]['image'] ?? '') !== '' && empty($sek['image'])) {
      $sek['image'] = $d['pages'][$fran]['image'];
      $sek['imageAlt'] = (string)($d['pages'][$fran]['imageAlt'] ?? '');
    }
    $pos = $efter !== null ? $idx($dst, $efter) : false;
    $pos = $pos === false ? count($dst) : $pos + 1;
    array_splice($dst, $pos, 0, [$sek]);
    $d['pages'][$till]['sections'] = $dst;
    if ($l === 'sv') { echo "$fran/$id → $till (plats $pos)\n"; $gjort = true; }
  }
  unset($d);
  if (!$gjort) continue;
  $svSek = $filer['sv']['pages'][$till]['sections'][$idx($filer['sv']['pages'][$till]['sections'], $id)];
  foreach ($LANG as $l => $k) {
    foreach ($store[$l] as $nk => $v) {
      if (!str_starts_with($nk, "pages.$fran.sections.@$id.")) continue;
      $ny = "pages.$till.sections.@$id." . substr($nk, strlen("pages.$fran.sections.@$id."));
      $store[$l][$ny] ??= $v;
    }
    if ($rubrik) $sattT($l, "pages.$till.sections.@$id.title", $rubrik[$k], $rubrik[0]);
    if ($bild && isset($store[$l]["pages.$fran.imageAlt"]) && ($svSek['imageAlt'] ?? '') !== '')
      $sattT($l, "pages.$till.sections.@$id.imageAlt", $store[$l]["pages.$fran.imageAlt"]['text'], (string)$svSek['imageAlt']);
  }
}

// Försäljare → Kontakt, "Bra att veta" (more.sections har nycklar per index; nya avsnitt läggs sist, så inga nycklar flyttas).
$kontaktMer = (array)($filer['sv']['pages']['kontakt']['more']['sections'] ?? []);
$finnsRedan = in_array('Vill ni visa eller sälja en produkt till oss?', array_column($kontaktMer, 'title'), true);
if (!$finnsRedan) {
  $start = count($kontaktMer);
  foreach ((array)($filer['sv']['pages']['forsaljare']['sections'] ?? []) as $n => $sek) {
    $nr = $start + $n;
    foreach ($filer as $l => &$d) {
      $s = $d['pages']['forsaljare']['sections'][$n] ?? $sek;
      $d['pages']['kontakt']['more']['sections'][$nr] = ['title' => (string)($s['title'] ?? ''), 'body' => (string)($s['body'] ?? '')];
    }
    unset($d);
    foreach ($LANG as $l => $_) foreach (['title', 'body'] as $f)
      if (isset($store[$l]["pages.forsaljare.sections.@{$sek['id']}.$f"])) $store[$l]["pages.kontakt.more.sections.$nr.$f"] = $store[$l]["pages.forsaljare.sections.@{$sek['id']}.$f"];
    echo "forsaljare/{$sek['id']} → kontakt, Bra att veta (mer-$nr)\n";
  }
}
// Länken till Försäljare i "Bra att veta" tas bort; länkarna efter flyttar upp ett steg (nycklarna följer med).
$lankar = (array)($filer['sv']['pages']['kontakt']['more']['links'] ?? []);
$bort = array_search('forsaljare', array_column($lankar, 'href'), true);
if ($bort !== false) {
  foreach ($filer as $l => &$d) {
    $ll = (array)($d['pages']['kontakt']['more']['links'] ?? []);
    array_splice($ll, $bort, 1);
    $d['pages']['kontakt']['more']['links'] = $ll;
  }
  unset($d);
  foreach ($LANG as $l => $_) {
    $nya = [];
    foreach ($store[$l] as $nk => $v) if (preg_match('/^pages\.kontakt\.more\.links\.(\d+)\.(.+)$/', $nk, $m)) {
      unset($store[$l][$nk]);
      if ((int)$m[1] === $bort) continue;
      $nya['pages.kontakt.more.links.' . ((int)$m[1] > $bort ? (int)$m[1] - 1 : (int)$m[1]) . ".$m[2]"] = $v;
    }
    $store[$l] += $nya;
  }
  echo "kontakt: länken till Försäljare borttagen\n";
}

// 3. Wifi.
foreach ($filer as $l => &$d) {
  $k = $l === 'sv' ? 0 : $LANG[$l];
  foreach ($wifi as $f => $t) $d['pages']['pa-plats']['wifi'][$f] = $t[$k];
  $fi = array_search('internet-access-wifi', array_column((array)($d['pages']['vanliga-fragor']['items'] ?? []), 'page'), true);
  if ($fi !== false) $d['pages']['vanliga-fragor']['items'][$fi]['a'] = $fragaInternet[$k];
}
unset($d);
$fi = array_search('internet-access-wifi', array_column((array)($filer['sv']['pages']['vanliga-fragor']['items'] ?? []), 'page'), true);
foreach ($LANG as $l => $k) {
  foreach ($wifi as $f => $t) if ($t[$k] !== $t[0] || $f !== 'network') $sattT($l, "pages.pa-plats.wifi.$f", $t[$k], $t[0]);
  if ($fi !== false) $sattT($l, "pages.vanliga-fragor.items.$fi.a", $fragaInternet[$k], $fragaInternet[0]);
}

// 4. Det dubbla avsnittet på Obokningsbara platser.
foreach ($filer as $l => &$d) {
  $sek = (array)($d['pages']['obokningsbara-platser']['sections'] ?? []);
  $i = $idx($sek, 'ab9cfece');
  if ($i !== false) { array_splice($sek, $i, 1); $d['pages']['obokningsbara-platser']['sections'] = $sek; if ($l === 'sv') echo "obokningsbara-platser: ab9cfece borttaget\n"; }
}
unset($d);
foreach ($LANG as $l => $_) foreach (array_keys($store[$l]) as $nk) if (str_starts_with($nk, 'pages.obokningsbara-platser.sections.@ab9cfece.')) unset($store[$l][$nk]);

// 5. Sidfoten: raderna tas bort, och nycklarna för raderna efter flyttar med.
foreach ((array)($sv0['footer']['groups'] ?? []) as $g => $grp) {
  $gamla = array_column((array)($grp['items'] ?? []), 'page');
  $nya = array_values(array_filter($gamla, fn($p) => !in_array($p, $samlas, true)));
  if ($gamla === $nya) continue;
  foreach ($filer as $l => &$d) $d['footer']['groups'][$g]['items'] = array_values(array_filter((array)($d['footer']['groups'][$g]['items'] ?? []), fn($it) => !in_array($it['page'] ?? '', $samlas, true)));
  unset($d);
  foreach ($LANG as $l => $_) {
    $flyttade = [];
    foreach ($store[$l] as $nk => $v) if (preg_match("/^footer\\.groups\\.$g\\.items\\.(\\d+)\\.(.+)$/", $nk, $m)) {
      unset($store[$l][$nk]);
      $ny = array_search($gamla[(int)$m[1]] ?? '', $nya, true);
      if ($ny !== false) $flyttade["footer.groups.$g.items.$ny.$m[2]"] = $v;
    }
    $store[$l] = $flyttade + $store[$l];
  }
  echo "sidfoten, grupp $g: " . (count($gamla) - count($nya)) . " borttagna\n";
}

if (!is_dir($out)) mkdir($out, 0775, true);
if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
file_put_contents("$out/site.json", $enc($filer['sv']));
file_put_contents("$out/site.js", $js($filer['sv']));
foreach ($LANG as $l => $_) {
  if (!isset($filer[$l])) continue;
  file_put_contents("$out/site.$l.json", $enc($filer[$l]));
  file_put_contents("$out/site.$l.js", $js($filer[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  file_put_contents("$outI18n/$l.json", $enc($store[$l]));
}
echo "klar\n";
