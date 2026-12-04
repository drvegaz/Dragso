<?php
// Ombyggnaden fas 4 (PLAN-ombyggnad.md): de flyttade textsidorna får sin mall (pages.<sida>.template) och fälten som
// mallen har (lead, och eyebrow på Upplevelse), och några avsnitt blir en annan sort:
//   bastuflotte "Vad ingår?" och stadning (slutstädningen) → bockar, ankomst-pa-dragso "Utcheckning" → pris (rader + note).
// Översättningarna följer med: finns pages.<sida>.sections.@<id>.body i cms/storage/i18n/<språk>.json delas den på samma
// sätt och sparas under de nya nycklarna (…@<id>.list.N, …@<id>.rows.N.0/1, …@<id>.note). Går den inte att dela likadant
// används den svenska texten, och avsnittet behöver översättas igen.
// Sidor som redan har en mall rörs inte, så skriptet kan köras flera gånger.
//
//   php tools/mallar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/mallar-in.php data cms/storage/i18n
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/mallar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");

const MALLAR = [
  'upplevelse' => ['aventyrsminigolf', 'biljardgolf', 'bastuflotte', 'motorbat', 'kanot', 'kajak', 'sup', 'trampbat', 'vattencykel',
    'cykel', 'shuffleboard', 'gaddsafari', 'sportfiske', 'friskvard', 'skattjakt', 'returnofgrim', 'uthyrning', 'sommarprogram',
    'midsommar', 'pasklov', 'restaurang-butik', 'konferens', 'event', 'foretagsboende', 'for-forening', 'seniorlager', 'paket-erbjudanden'],
  'information' => ['bokningsregler', 'avbokning', 'ordningsregler', 'stadning', 'stadlista', 'internet-access-wifi', 'tillganlighet',
    'information', 'platsstorlekar', 'priser-camping', 'for-eftersasong', 'ankomst-pa-dragso', 'skargardstrafiken',
    'utflyktsmal-i-narheten', 'om-dragso', 'hallbarhet', 'jobba-hos-oss', 'forsaljare', 'fototavling', 'kosystem-hogsasong', 'baddsoffa'],
  'boende' => ['obokningsbara-platser'],
];
const FALT = ['upplevelse' => ['eyebrow' => '', 'lead' => ''], 'information' => ['lead' => ''], 'boende' => ['lead' => '']];
// [sida, avsnittets id, ny sort]
const OMGORA = [['bastuflotte', 'a8eefe69', 'bockar'], ['stadning', 'a4930934', 'bockar'], ['ankomst-pa-dragso', 'a26a2fa4', 'pris']];

$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$sidfiler = require dirname(__DIR__) . '/includes/sidor.php';

// En text som avsnitt av sorten: ['list' => […]] eller ['rows' => [[a, b], …], 'note' => '…'], eller null.
$dela = function (string $body, string $typ): ?array {
  $rader = array_values(array_filter(array_map('trim', explode("\n", $body)), fn($l) => $l !== ''));
  if ($typ === 'bockar') {
    if (!$rader || array_filter($rader, fn($l) => !str_starts_with($l, '• '))) return null;
    return ['list' => array_map(fn($l) => trim(mb_substr($l, 2)), $rader)];
  }
  $delar = preg_split('/\n{2,}/', trim($body));
  $tabell = array_values(array_filter(array_map('trim', explode("\n", (string)array_shift($delar))), fn($l) => $l !== ''));
  if (!$tabell || array_filter($tabell, fn($l) => count(explode(' | ', $l)) !== 2)) return null;
  return ['rows' => array_map(fn($l) => array_map('trim', explode(' | ', $l)), $tabell), 'note' => trim(implode("\n\n", $delar))];
};

$sv = $read("$in/site.json");
$gjort = [];      // sida => mall
$omgjorda = [];   // [sida, index, id, typ, svenska delar]
foreach (MALLAR as $mall => $sidor) foreach ($sidor as $sida) {
  if (!isset($sv['pages'][$sida]) || !isset($sidfiler[$sida])) { echo "saknas: $sida\n"; continue; }
  if (isset($sv['pages'][$sida]['template'])) continue;
  $sv['pages'][$sida]['template'] = $mall;
  $sv['pages'][$sida] += FALT[$mall];
  $gjort[$sida] = $mall;
}
foreach (OMGORA as [$sida, $id, $typ]) {
  if (!isset($gjort[$sida])) continue;
  foreach ($sv['pages'][$sida]['sections'] ?? [] as $i => $b) {
    if (($b['id'] ?? '') !== $id || ($b['type'] ?? 'text') !== 'text') continue;
    $d = $dela((string)($b['body'] ?? ''), $typ);
    if (!$d) { echo "kunde inte göra om $sida/$id\n"; continue; }
    $sv['pages'][$sida]['sections'][$i] = ['id' => $id, 'type' => $typ, 'title' => (string)($b['title'] ?? '')] + $d;
    $omgjorda[] = [$sida, $i, $id, $typ, $d];
  }
}
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'sv: ' . count($gjort) . ' sidor fick mall, ' . count($omgjorda) . " avsnitt gjordes om\n";

$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($gjort as $sida => $mall) {
    if (!isset($site['pages'][$sida])) continue;
    $site['pages'][$sida]['template'] = $mall;
    $site['pages'][$sida] += FALT[$mall];
  }
  $flyttade = $svenska = 0;
  foreach ($omgjorda as [$sida, $i, $id, $typ, $d]) {
    $nyckel = "pages.$sida.sections.@$id.body";
    $text = (string)($store[$nyckel]['text'] ?? '');
    $t = $text !== '' ? $dela($text, $typ) : null;
    $passar = $t && (isset($d['list']) ? count($t['list']) === count($d['list']) : count($t['rows']) === count($d['rows']));
    $ny = $passar ? $t : $d;
    if ($passar) {
      $bas = "pages.$sida.sections.@$id";
      $st = $store[$nyckel];
      $ut = function (string $k, string $txt, string $src) use (&$store, $st, $now): void {   // inte fn(): den får bara en kopia av $store
        $store[$k] = ['text' => $txt, 'source' => $src, 'status' => $st['status'] ?? 'approved', 'by' => $st['by'] ?? 'mattias (AI-utkast)', 'at' => $now];
      };
      if (isset($d['list'])) foreach ($d['list'] as $j => $x) $ut("$bas.list.$j", $ny['list'][$j], $x);
      else {
        foreach ($d['rows'] as $j => $r) foreach ([0, 1] as $c) $ut("$bas.rows.$j.$c", $ny['rows'][$j][$c], $r[$c]);
        if ($d['note'] !== '') $ut("$bas.note", $ny['note'], $d['note']);
      }
      unset($store[$nyckel]);
      $flyttade++;
    } else $svenska++;
    if (isset($site['pages'][$sida]['sections'][$i])) {
      $b = $site['pages'][$sida]['sections'][$i];
      $site['pages'][$sida]['sections'][$i] = ['id' => $id, 'type' => $typ, 'title' => (string)($b['title'] ?? '')] + $ny;
    }
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: mallarna inlagda, $flyttade avsnitt med översättningen flyttad, $svenska med svensk text (översätt igen)\n";
}
