<?php
// QR-kodernas och trycksakernas korta länkar blir spårlänkar i CMS:et (cms-core 2.5.1, 2026-12-10), så att klicken räknas
// under Mer → Statistik. Förut låg de som 302-regler i .htaccess (från Pretty Links i gamla WordPress). Lägger till de
// länkar som saknas i lankar.json och behåller de som finns (Andreas egna, och de han redan ändrat). Kontrolleras med
// modulens egen stat_validate_links(), med webbplatsens sidor och språk.
//
//   php tools/sparlankar-in.php <lankar.json in> <lankar.json ut>
declare(strict_types=1);
[$_, $in, $out] = $argv + [null, null, null];
if (!$in || !$out) exit("Användning: php tools/sparlankar-in.php <lankar.json in> <lankar.json ut>\n");
chdir(dirname(__DIR__));
require 'cms/lib.php';
modules();

$nya = [
  ['fo1', '/felanmalan?plats=o1', 'Felanmälan Östra servicehuset nr 1 (gamla)'],
  ['fo2', '/felanmalan?plats=o2', 'Felanmälan Östra servicehuset nr 2'],
  ['fo3', '/felanmalan?plats=o3', 'Felanmälan Östra servicehuset nr 3'],
  ['fo4', '/felanmalan?plats=o4', 'Felanmälan Östra servicehuset nr 4'],
  ['fc1', '/felanmalan?plats=c1', 'Felanmälan Centrala servicehuset FC1'],
  ['fc2', '/felanmalan?plats=c2', 'Felanmälan Centrala servicehuset FC2'],
  ['fv1', '/felanmalan?plats=v1', 'Felanmälan Västra servicehuset nr 1'],
  ['fv2', '/felanmalan?plats=v2', 'Felanmälan Västra servicehuset nr 2'],
  ['fv3', '/felanmalan?plats=v3', 'Felanmälan Västra servicehuset nr 3'],
  ['fv4', '/felanmalan?plats=v4', 'Felanmälan Västra servicehuset nr 4'],
  ['du', '/felanmalan?vad=dusch', 'Felanmälan dusch'],
  ['ft', '/felanmalan?vad=tvatt', 'Felanmälan tvättmaskin'],
  ['ftt', '/felanmalan?vad=tork', 'Felanmälan torktumlare'],
  ['tf', '/felanmalan', 'Felanmälan allmän'],
  ['ankomst', '/pa-plats', 'Ankomst korthållare'],
  ['so', '/aktiviteter/sommarprogram', 'Sommarprogram broschyr'],
  ['hyr', '/aktiviteter/uthyrning', 'Uthyrning (badstranden, bokningsbekräftelsen)'],
  ['uh', '/aktiviteter/uthyrning', 'Uthyrning sommarprogram 2025'],
  ['sb', '/aktiviteter/aventyrsminigolf#a-a8002f9f', 'Shuffleboard sommarprogram'],
  ['ba', '/bastuflotte', 'Banderoll Bastuflotte'],
  ['hg', '/skattjakt#a-a12f5eb2', 'Return of Grim'],
  ['icj1', '/baddsoffa', 'Örlogsbyn välkomst bäddsoffa'],
  ['review', 'https://g.page/r/CQUEzT-Km2yUEBM/review', 'Review-kort'],
  ['c', '/bastuflotte?utm_source=Broschyr2025&utm_medium=Bastuflotte&utm_campaign=Broschyr_2025&utm_id=Broschyr_Bastuflotte', 'Bastuflotte broschyr 2025'],
];

$lista = is_file($in) ? (json_decode((string)file_get_contents($in), true) ?? []) : [];
$finns = array_column($lista, 'slug');
$lagt = 0;
foreach ($nya as [$slug, $target, $name]) {
  if (in_array($slug, $finns, true)) { echo "finns redan: /$slug (rörs inte)\n"; continue; }
  $lista[] = ['slug' => $slug, 'target' => $target, 'name' => $name];
  $lagt++;
}
$lista = stat_validate_links($lista);   // kastar fel om något namn inte går
file_put_contents($out, json_encode($lista, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "$lagt nya, " . count($lista) . " spårlänkar totalt\n";
