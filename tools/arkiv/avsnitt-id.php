<?php
// Ger avsnitten på textsidorna ett id (cms-core-modulen block, 2026-12-03), så att översättningarna följer avsnittet när
// Andreas flyttar det: nyckeln blir pages.<sida>.sections.@<id>.body i stället för …sections.<index>.body.
// Byter också nycklarna i översättningarna (en.json, de.json) och i oversatt-aldrig.json, och lägger samma id i
// site.<språk>.json. id:t räknas fram ur sidan och platsen, så det blir samma lokalt och på servern.
//
//   php tools/avsnitt-id.php <in> <ut>
// <in>: site.json, site.js och de språkfiler som finns (site.en.json, site.de.json, en.json, de.json, oversatt-aldrig.json).
// Skriver de ändrade filerna till <ut>. Avsnitt som redan har ett id rörs inte.
declare(strict_types=1);
[$_, $in, $out] = $argv + [null, null, null];
if (!$in || !$out) exit("Användning: php tools/avsnitt-id.php <in> <ut>\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$sidor = array_keys(array_diff_key(require __DIR__ . '/../includes/sidor.php', ['omradeskarta' => 1]));
$sv = $read("$in/site.json");
$byt = [];   // "pages.x.sections.3." => "pages.x.sections.@a1b2c3d."
$ids = [];   // sida => [index => id]
foreach ($sidor as $sida) {
  foreach ($sv['pages'][$sida]['sections'] ?? [] as $i => $s) {
    if (isset($s['id'])) continue;
    $id = 'a' . substr(sha1("$sida.$i"), 0, 7);
    $ids[$sida][$i] = $id;
    $byt["pages.$sida.sections.$i."] = "pages.$sida.sections.@$id.";
  }
}
$medId = function (array $site) use ($ids): array {
  foreach ($ids as $sida => $list) foreach ($list as $i => $id) {
    if (!isset($site['pages'][$sida]['sections'][$i]) || !is_array($site['pages'][$sida]['sections'][$i])) continue;
    $site['pages'][$sida]['sections'][$i] = ['id' => $id] + $site['pages'][$sida]['sections'][$i];
  }
  return $site;
};
$nyckel = function (string $k) use ($byt): string {
  if (!preg_match('/^(pages\.[\w-]+\.sections\.\d+\.)/', $k, $m)) return $k;
  return isset($byt[$m[1]]) ? $byt[$m[1]] . substr($k, strlen($m[1])) : $k;
};

file_put_contents("$out/site.json", $enc($medId($sv)));
file_put_contents("$out/site.js", $js($medId($sv)));
echo count($byt) . " avsnitt på " . count($ids) . " sidor fick id\n";
foreach (['en', 'de'] as $l) {
  if (is_file("$in/site.$l.json")) {
    $s = $medId($read("$in/site.$l.json"));
    file_put_contents("$out/site.$l.json", $enc($s));
    file_put_contents("$out/site.$l.js", $js($s, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  }
}
foreach (['en.json', 'de.json', 'oversatt-aldrig.json'] as $f) {
  if (!is_file("$in/$f")) continue;
  $t = $read("$in/$f");
  $ny = [];
  $n = 0;
  foreach ($t as $k => $v) { $k2 = $nyckel((string)$k); if ($k2 !== $k) $n++; $ny[$k2] = $v; }
  file_put_contents("$out/$f", $enc($ny));
  echo "$f: $n nycklar bytta\n";
}
