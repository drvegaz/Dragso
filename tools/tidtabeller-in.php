<?php
// Tidtabellerna in i CMS:et (2026-12-04): Andreas fyra tabeller på sidan Skärgårdstrafiken (textavsnitt med " | ")
// blir site.json → tidtabeller (modulen tidtabeller, includes/tidtabeller.php). Avsnitten tas bort från sidan, som i
// stället visar tabellerna från modulen. Engelska och tyska läses ur samma avsnitt i site.en/de.json, ruta för ruta,
// och läggs in som godkända översättningar. Båtrutan på På plats (pages.pa-plats.boat) behåller bara rubrikerna;
// tiderna räknas nu fram ur tabellerna, så from/to/extra och tiderna i rows tas bort, och "* = bara måndag–fredag" ur texten.
// Rör inget om tidtabeller redan finns.
//
//   php tools/tidtabeller-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/tidtabeller-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// Avsnitten på sidan → tabellerna. titel per språk; namnrad = första raden i texten är tabellens namn (tas bort).
const TABELLER = [
  'a5a42d69' => ['id' => 'hop-on-hop-off-2026', 'from' => '2026-06-22', 'to' => '2026-08-16', 'namnrad' => true,
    'titel' => ['sv' => 'Hop-on Hop-off', 'en' => 'Hop-on Hop-off', 'de' => 'Hop-on Hop-off']],
  'a07189a3' => ['id' => 'aspo-kastell-2026', 'from' => '2026-06-22', 'to' => '2026-08-16', 'namnrad' => false,
    'titel' => ['sv' => 'Dragsö – Aspö Kastell', 'en' => 'Dragsö – Aspö Kastell', 'de' => 'Dragsö – Aspö Kastell']],
  'a16f25c1' => ['id' => 'nattraby-2026', 'from' => '2026-06-22', 'to' => '2026-08-16', 'namnrad' => false,
    'titel' => ['sv' => 'Dragsö – Nättraby', 'en' => 'Dragsö – Nättraby', 'de' => 'Dragsö – Nättraby']],
  'a1e2be81' => ['id' => 'skargardsfesten-2026', 'from' => '2026-07-29', 'to' => '2026-08-01', 'namnrad' => true,
    'titel' => ['sv' => 'Skärgårdsfesten', 'en' => 'Skärgårdsfesten (archipelago festival)', 'de' => 'Skärgårdsfesten']],
];

// Ett avsnitts text → [intro, hallplats, turnamn[], rader [[stopp, tider[]]], priser [celler[]], text].
function tolka(string $body, bool $namnrad): array {
  $rader = explode("\n", str_replace("\r", '', $body));
  $forst = null;
  foreach ($rader as $i => $l) if (str_contains($l, ' | ')) { $forst = $i; break; }
  if ($forst === null) throw new RuntimeException('ingen tabell');
  $fore = array_values(array_filter(array_map('trim', array_slice($rader, 0, $forst)), fn($l) => $l !== ''));
  if ($namnrad) array_shift($fore);
  $sista = $forst;
  while ($sista + 1 < count($rader) && str_contains($rader[$sista + 1], ' | ')) $sista++;
  // Priserna kan stå direkt under tiderna eller efter en tom rad (Nättraby).
  $nasta = $sista + 1;
  while ($nasta < count($rader) && trim($rader[$nasta]) === '') $nasta++;
  if ($nasta > $sista + 1 && $nasta < count($rader) && str_contains($rader[$nasta], ' | ')) {
    array_splice($rader, $sista + 1, $nasta - $sista - 1);
    while ($sista + 1 < count($rader) && str_contains($rader[$sista + 1], ' | ')) $sista++;
  }
  $tabell = array_map(fn($l) => array_map('trim', explode(' | ', $l)), array_slice($rader, $forst, $sista - $forst + 1));
  $bredd = count($tabell[0]);
  $tider = []; $priser = [];
  foreach (array_slice($tabell, 1) as $i => $celler) {
    if (!$priser && count($celler) === $bredd) $tider[] = $celler; else $priser[] = $celler;
  }
  return [
    'intro' => implode(' ', $fore),
    'hallplats' => $tabell[0][0],
    'turer' => array_slice($tabell[0], 1),
    'rader' => array_map(fn($c) => [$c[0], array_slice($c, 1)], $tider),
    'priser' => $priser,
    'text' => lanka(trim(implode("\n", array_slice($rader, $sista + 1)))),
  ];
}

// "Här kan du läsa mer om skärgårdsbåtarna." stod utan länk; nu länk till Blekingetrafiken (samma som sidans länk).
function lanka(string $text): string {
  $url = 'https://www.blekingetrafiken.se/om-oss/var-trafik/#skargardstrafik';
  foreach (['Här kan du läsa mer om skärgårdsbåtarna.', 'Read more about the archipelago boats here.', 'Hier erfährst du mehr über die Schärenboote.'] as $s)
    $text = str_replace($s, '[' . rtrim($s, '.') . "]($url).", $text);
  return $text;
}

$sv = $read("$in/site.json");
if (isset($sv['tidtabeller'])) exit("tidtabeller finns redan. Inget gjort.\n");
$sidor = ['sv' => $sv];
foreach (['en', 'de'] as $l) if (is_file("$in/site.$l.json")) $sidor[$l] = $read("$in/site.$l.json");

// Varje språks tabeller, i samma ordning.
$tolkat = [];
foreach ($sidor as $l => $site) {
  foreach ((array)($site['pages']['skargardstrafiken']['sections'] ?? []) as $sec) {
    $id = $sec['id'] ?? '';
    if (!isset(TABELLER[$id])) continue;
    $tolkat[$l][$id] = tolka((string)($sec['body'] ?? ''), TABELLER[$id]['namnrad']);
  }
}
if (count($tolkat['sv'] ?? []) !== count(TABELLER)) exit("Hittar inte alla fyra tabellerna på svenska. Inget gjort.\n");

// Den svenska strukturen.
$lista = [];
foreach (TABELLER as $sid => $T) {
  $x = $tolkat['sv'][$sid];
  $turer = [];
  foreach ($x['turer'] as $k => $namn)
    $turer[] = ['id' => 't' . ($k + 1), 'namn' => $namn, 'dagar' => preg_match('/Mån\s*[-–]\s*Fre/iu', $namn) ? 'mf' : 'alla'];
  $lista[] = [
    'id' => $T['id'], 'titel' => $T['titel']['sv'], 'from' => $T['from'], 'to' => $T['to'],
    'intro' => $x['intro'], 'hallplats' => $x['hallplats'], 'turer' => $turer,
    'rader' => array_map(fn($r, $i) => ['id' => 'r' . ($i + 1), 'stopp' => $r[0], 'tider' => array_pad(array_slice($r[1], 0, count($turer)), count($turer), '')], $x['rader'], array_keys($x['rader'])),
    'priser' => array_map(fn($c, $i) => ['id' => 'q' . $i, 'celler' => $c], $x['priser'], array_keys($x['priser'])),
    'text' => $x['text'],
  ];
}
require_once __DIR__ . '/../cms/site/modules/tidtabeller/module.php';
validate_tidtabeller($lista);

// Översättningarna: samma struktur med språkets texter där de finns och har samma form.
$now = date('c');
$oversatt = function (string $l) use ($lista, $tolkat): array {
  $ut = []; $nycklar = [];
  foreach ($lista as $ti => $t) {
    $sid = array_keys(TABELLER)[$ti];
    $x = $tolkat[$l][$sid] ?? null;
    $nytt = $t;
    $satt = function (string $nyckel, string $sv, ?string $text) use (&$nycklar) {
      if ($text === null || $text === '' || $sv === '') return $sv;
      $nycklar[$nyckel] = [$text, $sv];
      return $text;
    };
    $k = "tidtabeller.@{$t['id']}";
    $nytt['titel'] = $satt("$k.titel", $t['titel'], TABELLER[$sid]['titel'][$l]);
    if ($x) {
      $nytt['intro'] = $satt("$k.intro", $t['intro'], $x['intro']);
      $nytt['hallplats'] = $satt("$k.hallplats", $t['hallplats'], $x['hallplats']);
      $nytt['text'] = $satt("$k.text", $t['text'], $x['text']);
      if (count($x['turer']) === count($t['turer'])) foreach ($t['turer'] as $j => $tur) $nytt['turer'][$j]['namn'] = $satt("$k.turer.@{$tur['id']}.namn", $tur['namn'], $x['turer'][$j]);
      else echo "$l: {$t['titel']}: turerna stämmer inte, svenska namn\n";
      if (count($x['rader']) === count($t['rader'])) foreach ($t['rader'] as $j => $r) $nytt['rader'][$j]['stopp'] = $satt("$k.rader.@{$r['id']}.stopp", $r['stopp'], $x['rader'][$j][0]);
      else echo "$l: {$t['titel']}: hållplatserna stämmer inte, svenska namn\n";
      if (count($x['priser']) === count($t['priser'])) foreach ($t['priser'] as $j => $p) foreach ($p['celler'] as $c => $cell)
        $nytt['priser'][$j]['celler'][$c] = $satt("$k.priser.@{$p['id']}.celler.$c", $cell, $x['priser'][$j][$c] ?? null);
      else echo "$l: {$t['titel']}: priserna stämmer inte, svenska\n";
    }
    $ut[] = $nytt;
  }
  return [$ut, $nycklar];
};

// Sidan utan tabellavsnitten, och båtrutan utan tider.
$stada = function (array $site, string $l): array {
  $site['pages']['skargardstrafiken']['sections'] = array_values(array_filter((array)$site['pages']['skargardstrafiken']['sections'],
    fn($s) => !isset(TABELLER[$s['id'] ?? ''])));
  $b = &$site['pages']['pa-plats']['boat'];
  unset($b['from'], $b['to'], $b['extra']);
  foreach ((array)($b['rows'] ?? []) as $r => $row) $b['rows'][$r] = [(string)($row[0] ?? '')];
  $b['text'] = trim((string)preg_replace('/\s*(\* = bara måndag–fredag\.|\* = Monday to Friday only\.|\* = nur Montag bis Freitag\.|\*[^.]*(måndag|Monday|Montag)[^.]*\.)\s*$/u', '', (string)($b['text'] ?? '')));
  return $site;
};

$sv['tidtabeller'] = $lista;
$sv = $stada($sv, 'sv');
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar (" . count($lista) . " tabeller, båttexten: " . $sv['pages']['pa-plats']['boat']['text'] . ")\n";
foreach (['en', 'de'] as $l) {
  if (!isset($sidor[$l])) { echo "$l: finns inte, hoppar över\n"; continue; }
  [$tt, $nycklar] = $oversatt($l);
  $site = $sidor[$l];
  $site['tidtabeller'] = $tt;
  $site = $stada($site, $l);
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($nycklar as $k => [$text, $kalla]) $store[$k] = ['text' => $text, 'source' => $kalla, 'status' => 'approved', 'by' => 'mattias (från sidan)', 'at' => $now];
  // Båtrutans tider finns inte längre som text.
  foreach (array_keys($store) as $k) if (preg_match('/^pages\.pa-plats\.boat\.(rows\.\d+\.1|extra\.)/', (string)$k)) unset($store[$k]);
  if (isset($store['pages.pa-plats.boat.text'])) { $store['pages.pa-plats.boat.text']['text'] = $site['pages']['pa-plats']['boat']['text']; $store['pages.pa-plats.boat.text']['source'] = $sv['pages']['pa-plats']['boat']['text']; }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar (" . count($nycklar) . " texter, båttexten: " . $site['pages']['pa-plats']['boat']['text'] . ")\n";
}
