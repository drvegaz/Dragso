<?php
// Ombyggnaden (PLAN-ombyggnad.md), fas 0–1: ny meny och sidfotens sidgrupper i innehållet.
//  - nav: Bo hos oss (boende), Upplev (aktiviteter), På plats (pa-plats), Hitta hit, Kontakt. En sida som inte finns
//    än (pa-plats före fas 2) visas inte (header.php).
//  - footer.groups: alla sidor i sex grupper. Varje rad är {page} eller {page, label}; utan label visas sidans titel.
// Namnen på engelska och tyska blir godkända översättningar (AI-utkast) i cms/storage/i18n/<språk>.json och
// site.<språk>.json. En översättning som redan finns för samma svenska text rörs inte.
// Kan köras flera gånger: skriver bara över nav och footer.groups.
//
//   php tools/ombyggnad-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/ombyggnad-in.php data cms/storage/i18n
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/ombyggnad-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");

$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// [svenska, engelska, tyska]
$nav = [
  ['boende', ['Bo hos oss', 'Stay', 'Übernachten']],
  ['aktiviteter', ['Upplev', 'Things to do', 'Erleben']],
  ['pa-plats', ['På plats', 'On site', 'Vor Ort']],
  ['hitta-hit', ['Hitta hit', 'Getting here', 'Anreise']],
  ['kontakt', ['Kontakt', 'Contact', 'Kontakt']],
];
$L = fn($page, $sv = null, $en = null, $de = null) => [$page, $sv === null ? null : [$sv, $en, $de]];
$grupper = [
  [['Bo hos oss', 'Stay with us', 'Übernachten'], [
    $L('boende'), $L('orlogsbyn'), $L('stugsviter'), $L('varldsarvsbyn'), $L('fiskebyn'),
    $L('skargardsbyn-4', 'Skärgårdsbyn', 'Skärgårdsbyn', 'Skärgårdsbyn'), $L('strandstugan'), $L('dragsostugan'), $L('rum'),
    $L('baddsoffa'), $L('camping', 'Camping', 'Camping', 'Camping'), $L('priser-camping'), $L('platsstorlekar'),
    $L('stallplatser', 'Ställplatser', 'Motorhome pitches', 'Wohnmobilstellplätze'), $L('obokningsbara-platser'),
    $L('for-eftersasong'), $L('lediga-platser', 'Lediga platser', 'Available pitches', 'Freie Plätze'),
  ]],
  [['Upplev', 'Things to do', 'Erleben'], [
    $L('aktiviteter', 'Alla aktiviteter', 'All activities', 'Alle Aktivitäten'), $L('over-dagen'), $L('aventyrsminigolf'), $L('biljardgolf'),
    $L('shuffleboard'), $L('bastuflotte'), $L('kajak'), $L('kanot'), $L('sup'), $L('trampbat'), $L('vattencykel'),
    $L('motorbat'), $L('cykel'), $L('uthyrning'), $L('sportfiske'), $L('gaddsafari'), $L('friskvard'), $L('skattjakt'),
    $L('returnofgrim'), $L('sommarprogram'), $L('pasklov'), $L('midsommar'),
    $L('jul-nyar', 'Jul och nyår', 'Christmas and New Year', 'Weihnachten und Silvester'), $L('utflyktsmal-i-narheten'),
  ]],
  [['På plats', 'On site', 'Vor Ort'], [
    $L('pa-plats', 'Översikt', 'Overview', 'Übersicht'), $L('omradeskarta'), $L('restaurang-butik'),
    $L('internet-access-wifi'), $L('information'), $L('ordningsregler'), $L('stadning'), $L('stadlista'),
    $L('felanmalan', 'Felanmälan', 'Report a fault', 'Störung melden'), $L('skargardstrafiken'), $L('kosystem-hogsasong'),
    $L('vanliga-fragor', 'Vanliga frågor', 'FAQ', 'Häufige Fragen'),
  ]],
  [['Före resan', 'Before you travel', 'Vor der Reise'], [
    $L('hitta-hit'), $L('infor-ankomst'), $L('ankomst-pa-dragso'), $L('bokningsregler'), $L('avbokning'),
    $L('paket-erbjudanden'), $L('tillganlighet'),
  ]],
  [['Grupper', 'Groups', 'Gruppen'], [
    $L('konferens'), $L('event'), $L('foretagsboende'), $L('for-forening'), $L('seniorlager'),
  ]],
  [['Om Dragsö', 'About Dragsö', 'Über Dragsö'], [
    $L('om-dragso'), $L('hallbarhet'), $L('jobba-hos-oss'), $L('forsaljare'), $L('fototavling'), $L('kontakt'),
  ]],
];

// Innehållet på ett språk (0 = sv, 1 = en, 2 = de) och översättningarna [nyckel => [text, svensk källa]].
$bygg = function (int $i) use ($nav, $grupper): array {
  $n = []; $f = []; $tr = [];
  foreach ($nav as $k => [$page, $t]) { $n[] = ['label' => $t[$i], 'page' => $page]; $tr["nav.$k.label"] = [$t[$i], $t[0]]; }
  foreach ($grupper as $g => [$titel, $rader]) {
    $items = [];
    foreach ($rader as $r => [$page, $t]) {
      $item = ['page' => $page];
      if ($t !== null) { $item['label'] = $t[$i]; $tr["footer.groups.$g.items.$r.label"] = [$t[$i], $t[0]]; }
      $items[] = $item;
    }
    $f[] = ['title' => $titel[$i], 'items' => $items];
    $tr["footer.groups.$g.title"] = [$titel[$i], $titel[0]];
  }
  return [$n, $f, $tr];
};

$sv = $read("$in/site.json");
[$sv['nav'], $sv['footer']['groups']] = $bygg(0);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'sv: meny ' . count($sv['nav']) . ' länkar, sidfoten ' . count($sv['footer']['groups']) . " grupper\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $i) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  [$n, $f, $tr] = $bygg($i);
  $nya = 0;
  foreach ($tr as $key => [$text, $source]) {
    $old = $store[$key] ?? null;
    if ($old && ($old['source'] ?? null) === $source && ($old['text'] ?? '') !== '') continue;   // finns redan för samma text
    $store[$key] = ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    $nya++;
  }
  // site.<språk>.json får texterna ur översättningarna (en befintlig, kanske ändrad, översättning vinner).
  foreach ($n as $k => $x) $n[$k]['label'] = $store["nav.$k.label"]['text'];
  foreach ($f as $g => $grp) {
    $f[$g]['title'] = $store["footer.groups.$g.title"]['text'];
    foreach ($grp['items'] as $r => $it) if (isset($it['label'])) $f[$g]['items'][$r]['label'] = $store["footer.groups.$g.items.$r.label"]['text'];
  }
  $site['nav'] = $n;
  $site['footer']['groups'] = $f;
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: $nya nya eller ändrade översättningar\n";
}
