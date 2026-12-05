<?php
// Vanliga frågor (2026-12-04): platssökningen och båttiderna ligger nu inne i svaren på "Var är min plats?" och
// "När går skärgårdsbåten till stan?" (vanliga-fragor.php), inte överst på sidan. Svaren säger därför inte längre
// "överst på den här sidan". Byter a på frågorna med page omradeskarta och skargardstrafiken i pages.vanliga-fragor.items,
// sv/en/de, med översättningarna som godkända. Rör inget om svaren redan är bytta.
//
//   php tools/fragor-svar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/fragor-svar-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$text = [
  'omradeskarta' => [
    'sv' => 'Skriv platsnumret här, så visas platsen på kartan. Numret står i din bokningsbekräftelse.',
    'en' => 'Enter your pitch number here and the pitch is shown on the map. The number is in your booking confirmation.',
    'de' => 'Geben Sie hier Ihre Platznummer ein, dann wird der Platz auf der Karte angezeigt. Die Nummer steht in Ihrer Buchungsbestätigung.',
  ],
  'skargardstrafiken' => [
    'sv' => 'Under sommaren går Hop-on Hop-off mellan Dragsö och Karlskrona centrum flera gånger om dagen.',
    'en' => 'In summer the Hop-on hop-off boat runs between Dragsö and Karlskrona centre several times a day.',
    'de' => 'Im Sommer fährt das Hop-on-Hop-off-Boot mehrmals täglich zwischen Dragsö und dem Zentrum von Karlskrona.',
  ],
];

$sv = $read("$in/site.json");
$index = [];
foreach ((array)($sv['pages']['vanliga-fragor']['items'] ?? []) as $i => $f)
  if (isset($text[$f['page'] ?? '']) && !isset($index[$f['page']])) $index[$f['page']] = $i;
if (count($index) !== count($text)) exit("Hittar inte båda frågorna. Inget gjort.\n");
if (!str_contains((string)$sv['pages']['vanliga-fragor']['items'][$index['omradeskarta']]['a'], 'överst')) exit("Svaren är redan bytta. Inget gjort.\n");
foreach ($index as $page => $i) $sv['pages']['vanliga-fragor']['items'][$i]['a'] = $text[$page]['sv'];
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar (frågorna " . implode(', ', $index) . ")\n";
$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($index as $page => $i) {
    $site['pages']['vanliga-fragor']['items'][$i]['a'] = $text[$page][$l];
    $store["pages.vanliga-fragor.items.$i.a"] = ['text' => $text[$page][$l], 'source' => $text[$page]['sv'], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
