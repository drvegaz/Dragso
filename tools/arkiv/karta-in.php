<?php
// Flyttar områdeskartan in i innehållet en gång (modulen karta, 2026-12-03): bilden, punkterna från
// includes/karta-lager.php och platsnumren från includes/platser.json läggs i site.json under "karta", och
// punkternas engelska och tyska texter blir godkända översättningar (cms/storage/i18n/<språk>.json) och hamnar i
// site.<språk>.json. Rör inget om "karta" redan finns.
//
//   php tools/karta-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/karta-in.php data cms/storage/i18n
// Utan ut-mappar skrivs filerna på plats.
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/karta-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");

$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$sv = $read("$in/site.json");
if (isset($sv['karta'])) exit("Kartan finns redan i innehållet. Inget gjort.\n");

$L = require __DIR__ . '/../includes/karta-lager.php';
$karta = ['bild' => 'assets/img/omradeskarta.jpg', 'punkter' => [], 'platser' => []];
$texter = [];   // språk => [index => [namn, text]]
foreach ($L['punkter'] as $i => $pt) {
  if (!empty($pt['kolla'])) continue;
  [$namn, $text] = $pt['sv'];
  $karta['punkter'][] = ['id' => $pt['id'], 'x' => $pt['x'], 'y' => $pt['y'], 'lager' => $pt['lager'], 'ikon' => $pt['ikon'],
    'anim' => $pt['anim'] ?? null, 'vatten' => $pt['vatten'] ?? null, 'sida' => $pt['sida'] ?? null, 'namn' => $namn, 'text' => $text];
  $n = count($karta['punkter']) - 1;
  foreach (['en', 'de'] as $l) if (isset($pt[$l])) $texter[$l][$n] = $pt[$l];
}
foreach ($read(__DIR__ . '/../includes/platser.json') as $nr => $x)
  $karta['platser'][] = ['nr' => (string)$nr, 'x' => $x['x'], 'y' => $x['y'], 'pool' => (string)($x['pool'] ?? '')];

$sv['karta'] = $karta;
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'Innehållet: ' . count($karta['punkter']) . ' punkter, ' . count($karta['platser']) . " platser\n";

$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$inI18n/$l.json") && !is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $tr = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $lk = $karta;
  foreach ($karta['punkter'] as $n => $pt) {
    [$namn, $text] = $texter[$l][$n] ?? $texter['en'][$n] ?? [$pt['namn'], $pt['text']];
    $tr["karta.punkter.@{$pt['id']}.namn"] = ['text' => $namn, 'source' => $pt['namn'], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    $tr["karta.punkter.@{$pt['id']}.text"] = ['text' => $text, 'source' => $pt['text'], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    $lk['punkter'][$n]['namn'] = $namn;
    $lk['punkter'][$n]['text'] = $text;
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($tr));
  if (is_file("$in/site.$l.json")) {
    $site = $read("$in/site.$l.json");
    $site['karta'] = $lk;
    file_put_contents("$out/site.$l.json", $enc($site));
    file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  }
  echo "$l: " . (count($karta['punkter']) * 2) . " översättningar\n";
}
