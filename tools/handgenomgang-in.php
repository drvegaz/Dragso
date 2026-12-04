<?php
// Ombyggnaden fas 4, genomgången för hand (PLAN-ombyggnad.md): avsnitt på de flyttade sidorna byts mot avsnitt av rätt
// sort (priser i löptext → pris, osv.). Innehållet står i tools/handgenomgang.php, på tre språk.
// Varje ändring: ['sida' => …, 'ersatt' => <avsnittets id>, 'med' => [nya avsnitt med egna id]]. 'med' => [] tar bort
// avsnittet. ['sida', 'fore' => <id>, 'med' => […]] lägger in avsnitt före det avsnittet. Ett avsnitt som redan är bytt (id:t finns inte längre) hoppas över, så skriptet kan köras flera gånger.
// Översättningarna: det gamla avsnittets nycklar (pages.<sida>.sections.@<id>.…) tas bort ur cms/storage/i18n/<språk>.json
// och de nya avsnittens texter läggs in som godkända (AI-utkast), som i ombyggnad-sidor-in.php.
//
//   php tools/handgenomgang-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/handgenomgang-in.php data cms/storage/i18n
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/handgenomgang-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");

$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$T = fn(string $sv, string $en, string $de) => ['@t' => [$sv, $en, $de]];
$andringar = (require __DIR__ . '/handgenomgang.php')($T);

// Värdet på ett språk (0 sv, 1 en, 2 de) och texterna [nyckel => [text, svensk källa]].
$pa = function ($v, int $i, string $key, array &$tr) use (&$pa) {
  if (is_array($v) && isset($v['@t'])) { $tr[$key] = [$v['@t'][$i], $v['@t'][0]]; return $v['@t'][$i]; }
  if (!is_array($v)) return $v;
  $o = [];
  foreach ($v as $k => $x) $o[$k] = $pa($x, $i, "$key.$k", $tr);
  return $o;
};
$index = function (array $site, string $sida, string $id): ?int {
  foreach ($site['pages'][$sida]['sections'] ?? [] as $i => $b) if (($b['id'] ?? '') === $id) return $i;
  return null;
};

$sv = $read("$in/site.json");
$gjorda = [];
foreach ($andringar as $a) {
  // 'fore' => id: de nya avsnitten läggs in före det avsnittet (redan gjort om det första nya id:t finns).
  if (isset($a['fore'])) {
    if ($index($sv, $a['sida'], $a['med'][0]['id']) !== null || ($i = $index($sv, $a['sida'], $a['fore'])) === null) continue;
    $a['ersatt'] = null;
  } elseif (($i = $index($sv, $a['sida'], $a['ersatt'])) === null) continue;
  $tr = [];
  $nya = array_map(fn($b) => $pa($b, 0, '', $tr), $a['med']);
  array_splice($sv['pages'][$a['sida']]['sections'], $i, $a['ersatt'] === null ? 0 : 1, $nya);
  $gjorda[] = $a;
}
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'sv: ' . count($gjorda) . " avsnitt bytta\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $li) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $bort = $lagda = 0;
  foreach ($gjorda as $a) {
    if ($a['ersatt'] !== null) {
      $pref = "pages.{$a['sida']}.sections.@{$a['ersatt']}.";
      foreach (array_keys($store) as $k) if (str_starts_with($k, $pref)) { unset($store[$k]); $bort++; }
    }
    $nya = [];
    foreach ($a['med'] as $b) {
      $tr = [];
      $nya[] = $pa($b, $li, "pages.{$a['sida']}.sections.@{$b['id']}", $tr);
      foreach ($tr as $k => [$text, $source]) {
        $store[$k] = ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
        $lagda++;
      }
    }
    $i = $index($site, $a['sida'], $a['ersatt'] ?? $a['fore']);
    if ($i !== null) array_splice($site['pages'][$a['sida']]['sections'], $i, $a['ersatt'] === null ? 0 : 1, $nya);
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: $bort gamla översättningar borttagna, $lagda nya\n";
}
