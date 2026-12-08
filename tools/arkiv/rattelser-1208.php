<?php
// Två fel i innehållet som gjorde att sidorna inte gick att spara alls (hittade 2026-12-08, när Andreas fick ett fel):
//  - Obokningsbara platser: frågeavsnittet hade id "fq-obokningsbara-platser" (24 tecken), men modulen block godtar högst
//    20 tecken. Nytt id "fq-obokningsbara"; översättningarnas nycklar (…sections.@<id>.) och oversatt-aldrig.json följer med.
//  - Friskvård: avsnittet Hyra cykel hade Windows-radbrytningar (\r\n, från importen), som kontrollen av text inte godtar.
//    Blir \n, också i översättningarnas källtext (source), så att översättningen inte räknas som ändrad.
//
//   php tools/arkiv/rattelser-1208.php <in> <ut>
// <in>: site.json och de språkfiler som finns (site.en.json, site.de.json, en.json, de.json, oversatt-aldrig.json).
declare(strict_types=1);
[$_, $in, $out] = $argv + [null, null, null];
if (!$in || !$out) exit("Användning: php tools/arkiv/rattelser-1208.php <in> <ut>\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

const GAMMALT = 'fq-obokningsbara-platser', NYTT = 'fq-obokningsbara';
$cr = function ($v) use (&$cr) {
  if (is_array($v)) return array_map($cr, $v);
  return is_string($v) ? str_replace(["\r\n", "\r"], "\n", $v) : $v;
};
$rattaSite = function (array $s) use ($cr): array {
  foreach ($s['pages']['obokningsbara-platser']['sections'] ?? [] as $i => $b)
    if (($b['id'] ?? '') === GAMMALT) $s['pages']['obokningsbara-platser']['sections'][$i]['id'] = NYTT;
  if (isset($s['pages']['friskvard']['sections'])) $s['pages']['friskvard']['sections'] = $cr($s['pages']['friskvard']['sections']);
  return $s;
};

$sv = $rattaSite($read("$in/site.json"));
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "site.json rättad\n";
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) continue;
  $s = $rattaSite($read("$in/site.$l.json"));
  file_put_contents("$out/site.$l.json", $enc($s));
  file_put_contents("$out/site.$l.js", $js($s, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
}
foreach (['en.json', 'de.json', 'oversatt-aldrig.json'] as $f) {
  if (!is_file("$in/$f")) continue;
  $t = $read("$in/$f");
  $ny = [];
  $n = 0;
  foreach ($t as $k => $v) {
    $k2 = str_replace('.@' . GAMMALT . '.', '.@' . NYTT . '.', (string)$k);
    if (str_starts_with($k2, 'pages.friskvard.sections.')) { $v2 = $cr($v); if ($v2 !== $v) $n++; $v = $v2; }
    if ($k2 !== $k) $n++;
    $ny[$k2] = $v;
  }
  file_put_contents("$out/$f", $enc(array_is_list($t) && $t === [] ? [] : $ny));
  echo "$f: $n ändrade\n";
}
