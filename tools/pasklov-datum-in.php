<?php
// Påsklov (2026-12-04, Mattias: "kan vi inte räkna fram datumen?"): datumen för påsken 2026 i sidans text byts mot
// platshållarna {pask}, {pask-3} … {pask+6} och {paskar} (dr_pask_text() i includes/site.php), så att sidan visar
// årets påsk utan att skrivas om. sv/en/de, översättningarna som godkända. Byter bara det som står exakt som 2026;
// skriver ut det som inte hittades. Rör inget om sidan redan har platshållare.
//
//   php tools/pasklov-datum-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/pasklov-datum-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// [avsnittets id, fält] => [språk => [gammalt => nytt, …]]
$byt = [
  'abb3059e|title' => ['sv' => ['2 - 6 April 2026||2 - 6 April' => '{pask}'], 'en' => ['2–6 April' => '{pask}'], 'de' => ['2.–6. April' => '{pask}']],
  'a6289176|title' => ['sv' => ['Program för påsken 2026||Program för påsken' => 'Program för påsken {paskar}'], 'en' => ['Easter programme' => 'Easter programme {paskar}'], 'de' => ['Osterprogramm' => 'Osterprogramm {paskar}']],
  'ad2b2482-t|body' => [
    'sv' => ['Vårpremiär den 2 april!' => 'Vårpremiär {pask-3}!', 'spelar du så mycket biljardgolf du vill 2–6 april.' => 'spelar du så mycket biljardgolf du vill under påsken, {pask}.'],
    'en' => ['Spring opening on 2 April!' => 'Spring opening on {pask-3}!', 'as much billiard golf as you like from 2 to 6 April.' => 'as much billiard golf as you like over Easter, {pask}.'],
    'de' => ['Frühjahrsstart am 2. April!' => 'Frühjahrsstart am {pask-3}!', 'spielen Sie vom 2. bis 6. April so viel Billardgolf, wie Sie möchten.' => 'spielen Sie über Ostern ({pask}) so viel Billardgolf, wie Sie möchten.'],
  ],
  'a455985c|body' => [
    'sv' => ["2 -6 April 2026\n||2 -6 April\n" => "{pask}\n", "\n2 April\n" => "\n{pask-3}\n"],
    'en' => ["2–6 April\n" => "{pask}\n", "\n2 April\n" => "\n{pask-3}\n"],
    'de' => ["2.–6. April\n" => "{pask}\n", "\n2. April\n" => "\n{pask-3}\n"],
  ],
  'a475af3e|title' => ['sv' => ['3-5 April' => '{pask-2}–{pask+0}'], 'en' => ['3-5 April' => '{pask-2}–{pask+0}'], 'de' => ['3.–5. April' => '{pask-2}–{pask+0}']],
  'a3a0d466|title' => ['sv' => ['6 April' => '{pask+1}'], 'en' => ['6 April' => '{pask+1}'], 'de' => ['6. April' => '{pask+1}']],
  'a8cb2f48|body' => ['sv' => ['2-6 April 2026||2-6 April' => '{pask}'], 'en' => ['2–6 April' => '{pask}'], 'de' => ['2.–6. April' => '{pask}']],
  'ae0d5c9c|body' => [
    'sv' => ['2/4 Skärtorsdag 11:00-17:00' => 'Skärtorsdag {pask-3}: 11:00–17:00', '3/4 Långfredag 08:00-17:00' => 'Långfredag {pask-2}: 08:00–17:00',
      '4/4 Påskafton 08:00-17:00' => 'Påskafton {pask-1}: 08:00–17:00', '5/4 Påskdagen 08:00-1700' => 'Påskdagen {pask+0}: 08:00–17:00',
      '6/4 Annandag påsk 08:00-15:00' => 'Annandag påsk {pask+1}: 08:00–15:00', '7/4 – 11/4 11:00-15:00' => '{pask+2}–{pask+6}: 11:00–15:00'],
    'en' => ['2/4 Maundy Thursday 11:00–17:00' => 'Maundy Thursday {pask-3}: 11:00–17:00', '3/4 Good Friday 08:00–17:00' => 'Good Friday {pask-2}: 08:00–17:00',
      '4/4 Easter Saturday 08:00–17:00' => 'Easter Saturday {pask-1}: 08:00–17:00', '5/4 Easter Sunday 08:00–1700' => 'Easter Sunday {pask+0}: 08:00–17:00',
      '6/4 Easter Monday 08:00–15:00' => 'Easter Monday {pask+1}: 08:00–15:00', '7/4 – 11/4 11:00–15:00' => '{pask+2}–{pask+6}: 11:00–15:00'],
    'de' => ['2.4. Gründonnerstag 11:00–17:00' => 'Gründonnerstag, {pask-3}: 11:00–17:00', '3.4. Karfreitag 08:00–17:00' => 'Karfreitag, {pask-2}: 08:00–17:00',
      '4.4. Karsamstag 08:00–17:00' => 'Karsamstag, {pask-1}: 08:00–17:00', '5.4. Ostersonntag 08:00–1700' => 'Ostersonntag, {pask+0}: 08:00–17:00',
      '6.4. Ostermontag 08:00–15:00' => 'Ostermontag, {pask+1}: 08:00–15:00', '7.4. – 11.4. 11:00–15:00' => '{pask+2}–{pask+6}: 11:00–15:00'],
  ],
];

$sv = $read("$in/site.json");
if (str_contains(json_encode($sv['pages']['pasklov'] ?? null, JSON_UNESCAPED_UNICODE), '{pask')) exit("Påsklov har redan platshållare. Inget gjort.\n");
$sidor = ['sv' => $sv];
foreach (['en', 'de'] as $l) if (is_file("$in/site.$l.json")) $sidor[$l] = $read("$in/site.$l.json");
$nytt = [];     // språk => "id|fält" => ny text
foreach ($sidor as $l => &$site) {
  foreach ($site['pages']['pasklov']['sections'] as &$sec) {
    foreach (['title', 'body'] as $falt) {
      $k = ($sec['id'] ?? '') . "|$falt";
      if (!isset($byt[$k][$l])) continue;
      $text = (string)($sec[$falt] ?? '');
      foreach ($byt[$k][$l] as $gammalt => $ny) {
        // Varianter (med och utan år, testsidan hade tagit bort året på några ställen) skiljs med ||; den första som finns byts.
        $hittad = null;
        foreach (explode('||', $gammalt) as $g) if (str_contains($text, $g)) { $hittad = $g; break; }
        if ($hittad === null) { echo "$l: hittar inte \"" . str_replace("\n", '\n', $gammalt) . "\" i $k\n"; continue; }
        $text = str_replace($hittad, $ny, $text);
      }
      if ($text === (string)($sec[$falt] ?? '')) continue;
      $sec[$falt] = $text;
      $nytt[$l][$k] = $text;
    }
  }
  unset($sec);
}
unset($site);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sidor['sv']));
file_put_contents("$out/site.js", $js($sidor['sv']));
echo "sv: klar\n";
$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!isset($sidor[$l])) { echo "$l: finns inte, hoppar över\n"; continue; }
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($nytt[$l] ?? [] as $k => $text) {
    [$id, $falt] = explode('|', $k);
    $store["pages.pasklov.sections.@$id.$falt"] = ['text' => $text, 'source' => $nytt['sv'][$k] ?? '', 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($sidor[$l]));
  file_put_contents("$out/site.$l.js", $js($sidor[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
