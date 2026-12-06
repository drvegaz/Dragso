<?php
// Integritetssidan: stycket om sökrutan (Mattias 2026-12-06: sökorden sparas och visas i CMS:et under Sökord,
// includes/sidsok.php). Läggs i avsnittet Cookies och statistik, före stycket om platsnumret, på sv/en/de, och
// översättningarna uppdateras. Stoppar utan att ändra något om texten inte ser ut som väntat (t.ex. redan inlagd).
//
//   php tools/arkiv/sokord-integritet-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/sokord-integritet-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$trad = ['sv' => $read("$in/site.json"), 'en' => $read("$in/site.en.json"), 'de' => $read("$in/site.de.json")];
$store = ['en' => $read("$inI18n/en.json"), 'de' => $read("$inI18n/de.json")];
$K = 'pages.integritet.sections.0.text';

$fore = ['sv' => "\n\nDitt platsnummer", 'en' => "\n\nYour pitch number", 'de' => "\n\nDeine Platznummer"];
$nytt = [
  'sv' => "\n\nSökrutan: det du skriver i sökrutan sparas, utan koppling till dig och utan IP-adress, så att vi ser vad besökarna letar efter och vad som saknas på webbplatsen. Sådant som ser ut som en e-postadress eller ett telefonnummer sparas inte.",
  'en' => "\n\nThe search box: what you type in the search box is saved, without any link to you and without your IP address, so that we can see what visitors look for and what is missing on the website. Anything that looks like an email address or a phone number is not saved.",
  'de' => "\n\nDas Suchfeld: Was du ins Suchfeld eingibst, wird ohne Bezug zu dir und ohne IP-Adresse gespeichert, damit wir sehen, wonach Besucher suchen und was auf der Website fehlt. Was wie eine E-Mail-Adresse oder Telefonnummer aussieht, wird nicht gespeichert.",
];
$gammalSv = $trad['sv']['pages']['integritet']['sections'][0]['text'];
foreach ($trad as $l => $s) {
  $t = $s['pages']['integritet']['sections'][0]['text'] ?? '';
  if (str_contains($t, trim($nytt[$l]))) exit("Stycket om sökrutan finns redan ($l), inget ändrat.\n");
  if (substr_count($t, $fore[$l]) !== 1) exit("Stycket om platsnumret hittades inte ($l), inget ändrat.\n");
}
foreach (['en', 'de'] as $l) if (($store[$l][$K]['source'] ?? null) !== $gammalSv) exit("Översättningen ($l) är inte aktuell, inget ändrat.\n");

foreach ($trad as $l => &$s) {
  $s['pages']['integritet']['sections'][0]['text'] = str_replace($fore[$l], $nytt[$l] . $fore[$l], $s['pages']['integritet']['sections'][0]['text']);
}
unset($s);
$tid = date('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $l)
  $store[$l][$K] = ['text' => $trad[$l]['pages']['integritet']['sections'][0]['text'], 'source' => $trad['sv']['pages']['integritet']['sections'][0]['text'],
    'status' => 'approved', 'by' => $l === 'de' ? 'mattias (AI-utkast)' : 'mattias', 'at' => $tid];

file_put_contents("$out/site.json", $enc($trad['sv']));
file_put_contents("$out/site.js", $js($trad['sv']));
foreach (['en', 'de'] as $l) {
  file_put_contents("$out/site.$l.json", $enc($trad[$l]));
  file_put_contents("$out/site.$l.js", $js($trad[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  file_put_contents("$outI18n/$l.json", $enc($store[$l]));
}
echo "Integritet: stycket om sökrutan inlagt på sv, en och de.\n";
