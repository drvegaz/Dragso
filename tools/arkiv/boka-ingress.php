<?php
// Ingressen på sidan Boka nämner boendetypen, nu när sidan har en sökruta med Boendetyp (Mattias 2026-12-08).
// Ändrar pages.boka.lead i site*.json/js och översättningarna (text och source, så att de inte räknas som ändrade).
//   php tools/arkiv/boka-ingress.php <in> <ut>
declare(strict_types=1);
[$_, $in, $out] = $argv + [null, null, null];
if (!$in || !$out) exit("Användning: php tools/arkiv/boka-ingress.php <in> <ut>\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
const GAMMAL = 'Välj datum och antal gäster, så ser du vad som är ledigt och vad det kostar. Du bokar direkt hos oss.';
const NY = [
  'sv' => 'Välj boende, datum och antal gäster, så ser du vad som är ledigt och vad det kostar. Du bokar direkt hos oss.',
  'en' => 'Choose the type of stay, your dates and number of guests to see what is available and what it costs. You book directly with us.',
  'de' => 'Wähle Unterkunft, Daten und Anzahl der Gäste, dann siehst du, was frei ist und was es kostet. Du buchst direkt bei uns.',
];
foreach (['' => 'sv', '.en' => 'en', '.de' => 'de'] as $suf => $l) {
  $s = $read("$in/site$suf.json");
  $s['pages']['boka']['lead'] = NY[$l];
  file_put_contents("$out/site$suf.json", $enc($s));
  file_put_contents("$out/site$suf.js", $js($s, $l === 'sv' ? '' : 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
}
foreach (['en', 'de'] as $l) {
  $t = $read("$in/$l.json");
  if (($t['pages.boka.lead']['source'] ?? '') !== GAMMAL) exit("$l.json: källtexten är inte den väntade, inget ändrat\n");
  $t['pages.boka.lead']['text'] = NY[$l];
  $t['pages.boka.lead']['source'] = NY['sv'];
  $t['pages.boka.lead']['at'] = date('c');
  file_put_contents("$out/$l.json", $enc($t));
}
echo "Klart\n";
