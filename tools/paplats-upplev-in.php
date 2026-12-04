<?php
// På plats (2026-12-04): genvägen Upplev (/aktiviteter) läggs sist bland genvägarna (pages.pa-plats.shortcuts), på
// sv/en/de, med översättningarna som godkända. Sist, så att de andra genvägarnas översättningsnycklar (….shortcuts.N.…)
// inte flyttas. Rör inget om en genväg redan går till aktiviteter.
//
//   php tools/paplats-upplev-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/paplats-upplev-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$text = [
  'sv' => ['name' => 'Upplev', 'text' => 'Kajak, bastuflotte, minigolf och mer'],
  'en' => ['name' => 'Things to do', 'text' => 'Kayaks, sauna raft, mini golf and more'],
  'de' => ['name' => 'Erleben', 'text' => 'Kajak, Saunafloß, Minigolf und mehr'],
];

$sv = $read("$in/site.json");
$lista = (array)($sv['pages']['pa-plats']['shortcuts'] ?? []);
foreach ($lista as $s) if (($s['page'] ?? '') === 'aktiviteter') exit("Genvägen till aktiviteter finns redan. Inget gjort.\n");
$i = count($lista);
$sv['pages']['pa-plats']['shortcuts'][$i] = ['page' => 'aktiviteter', 'icon' => 'upplev'] + $text['sv'];
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar (genväg $i)\n";
$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $site['pages']['pa-plats']['shortcuts'][$i] = ['page' => 'aktiviteter', 'icon' => 'upplev'] + $text[$l];
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach (['name', 'text'] as $f)
    $store["pages.pa-plats.shortcuts.$i.$f"] = ['text' => $text[$l][$f], 'source' => $text['sv'][$f], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
