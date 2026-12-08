<?php
// Utflykterna på Hitta hit får id och knappar till sina webbplatser (modulen utflykter, Mattias 2026-12-08).
// pages.hitta-hit.around.list: varje kort får id (efter namnet) och links [{label, href}]. Översättningarnas nycklar
// byts från …around.list.<index>. till …around.list.@<id>., så att de följer kortet när det flyttas, och knapptexten
// får engelsk och tysk översättning. Samma id och knappar läggs i site.<språk>.json.
//
//   php tools/arkiv/utflykter-in.php <in> <ut>
// <in>: site.json och de språkfiler som finns (site.en.json, site.de.json, en.json, de.json). Skriver de ändrade till <ut>.
// Kort som redan har id rörs inte.
declare(strict_types=1);
[$_, $in, $out] = $argv + [null, null, null];
if (!$in || !$out) exit("Användning: php tools/arkiv/utflykter-in.php <in> <ut>\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$ADR = [
  'karlskrona' => 'https://www.visitkarlskrona.se/sv',
  'ark56' => 'https://ark56.se/',
  'hittaut' => 'https://hittaut.nu/karlskrona',
  'wamoparken' => 'https://www.karlskrona.se/kultur-fritid-och-turism/natur-och-friluftsliv/wamoparken/',
];
$KNAPP = ['sv' => 'Till webbplatsen', 'en' => 'Visit the website', 'de' => 'Zur Website'];
$slug = fn(string $s) => trim(preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower($s), ['å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e', 'ü' => 'u'])), '-') ?: 'utflykt';

$sv = $read("$in/site.json");
$ids = [];   // index => id
foreach ($sv['pages']['hitta-hit']['around']['list'] ?? [] as $i => $x) {
  if (isset($x['id'])) continue;
  $id = $slug((string)$x['name']);
  while (in_array($id, $ids, true)) $id .= '-2';
  $ids[$i] = $id;
}
$medId = function (array $site, string $lang) use ($ids, $ADR, $KNAPP): array {
  foreach ($ids as $i => $id) {
    $x = $site['pages']['hitta-hit']['around']['list'][$i] ?? null;
    if (!is_array($x)) continue;
    $links = isset($ADR[$id]) ? [['label' => $KNAPP[$lang], 'href' => $ADR[$id]]] : [];
    $site['pages']['hitta-hit']['around']['list'][$i] = ['id' => $id, 'name' => $x['name'], 'text' => $x['text'], 'links' => $links];
  }
  return $site;
};

file_put_contents("$out/site.json", $enc($medId($sv, 'sv')));
file_put_contents("$out/site.js", $js($medId($sv, 'sv')));
echo count($ids) . ' kort fick id: ' . implode(', ', $ids) . "\n";
foreach (['en', 'de'] as $l) {
  if (is_file("$in/site.$l.json")) {
    $s = $medId($read("$in/site.$l.json"), $l);
    file_put_contents("$out/site.$l.json", $enc($s));
    file_put_contents("$out/site.$l.js", $js($s, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  }
  if (!is_file("$in/$l.json")) continue;
  $t = $read("$in/$l.json");
  $ny = [];
  $n = 0;
  foreach ($t as $k => $v) {
    if (preg_match('/^pages\.hitta-hit\.around\.list\.(\d+)\.(.*)$/', (string)$k, $m) && isset($ids[(int)$m[1]])) {
      $k = 'pages.hitta-hit.around.list.@' . $ids[(int)$m[1]] . '.' . $m[2];
      $n++;
    }
    $ny[$k] = $v;
  }
  foreach ($ids as $id) if (isset($ADR[$id]))
    $ny["pages.hitta-hit.around.list.@$id.links.0.label"] = ['text' => $KNAPP[$l], 'source' => $KNAPP['sv'], 'status' => 'approved', 'by' => 'test', 'at' => date('c')];
  file_put_contents("$out/$l.json", $enc($ny));
  echo "$l.json: $n nycklar bytta, " . count($ids) . " knapptexter\n";
}
