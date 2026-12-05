<?php
// Bäddsoffan, Utflyktsmål och högtiderna på Upplev (Mattias 2026-12-05), på sv/en/de:
//  1. Bäddsoffan (/baddsoffa, bara via QR-koden icj1 i stugorna): två stora avsnitt med anvisningarna (fälla ut, fälla ihop) i
//     stället för en toppbild och ett galleri, en ingress, och sidan tas bort ur sidfoten (döljs för Google: DR_HIDDEN_PAGES).
//  2. Utflyktsmål i närheten: länktexten pages.aktiviteter.nearby (rad under korten på Upplev) och pages.over-dagen.do.nearby.
//  3. Högtiderna: Påsklov och Midsommar i listan "Under året" (pages.start.year.items, också på Upplev) visar nästa datum
//     ({pask}, {midsommar}).
// Går att köra flera gånger.
//
//   php tools/sista-sidorna-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/sista-sidorna-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$now = date('c');
$LANG = ['en' => 1, 'de' => 2];

$texter = [
  'pages.baddsoffa.lead' => ['Så fäller du ut bäddsoffan Sky till en våningssäng, och ihop den igen.', 'How to unfold the Sky sofa bed into a bunk bed, and fold it back again.', 'So klappen Sie das Schlafsofa Sky zum Etagenbett aus und wieder zusammen.'],
  'pages.baddsoffa.sections.@ut.title' => ['Fälla ut', 'Unfolding', 'Ausklappen'],
  'pages.baddsoffa.sections.@ut.imageAlt' => ['Anvisning i sex steg: dra handtagen utåt och uppåt tills det klickar, fäll upp skyddsräcket och lås det, lägg ryggkuddarna bakom madrassen', 'Instructions in six steps: pull the handles out and up until it clicks, raise the safety rail and lock it, put the back cushions behind the mattress', 'Anleitung in sechs Schritten: Griffe nach außen und oben ziehen, bis es klickt, Schutzgitter hochklappen und abschließen, Rückenkissen hinter die Matratze legen'],
  'pages.baddsoffa.sections.@ihop.title' => ['Fälla ihop', 'Folding back', 'Zusammenklappen'],
  'pages.baddsoffa.sections.@ihop.imageAlt' => ['Anvisning i sex steg: ta bort ryggkuddarna, lås upp och fäll ner räcket, för benlåset uppåt tills det släpper, dra handtagen utåt och nedåt', 'Instructions in six steps: remove the back cushions, unlock and lower the rail, push the leg lock up until it releases, pull the handles out and down', 'Anleitung in sechs Schritten: Rückenkissen entfernen, Gitter aufschließen und herunterklappen, Beinsperre nach oben schieben, bis sie löst, Griffe nach außen und unten ziehen'],
  'pages.aktiviteter.nearby.text' => ['Mer att göra i Karlskrona:', 'More to do in Karlskrona:', 'Mehr in Karlskrona:'],
  'pages.aktiviteter.nearby.label' => ['Utflyktsmål i närheten', 'Places to visit nearby', 'Ausflugsziele in der Nähe'],
  'pages.over-dagen.do.nearby' => ['Utflyktsmål i närheten', 'Places to visit nearby', 'Ausflugsziele in der Nähe'],
  'pages.start.year.items.0.tag' => ['{pask}', '{pask}', '{pask}'],
  'pages.start.year.items.1.tag' => ['{midsommar}', '{midsommar}', '{midsommar}'],
];

$filer = ['sv' => $read("$in/site.json")];
foreach ($LANG as $l => $_) if (is_file("$in/site.$l.json")) $filer[$l] = $read("$in/site.$l.json");
$store = [];
foreach ($LANG as $l => $_) $store[$l] = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
$sv0 = $filer['sv'];

// Bäddsoffan: avsnitten med bilderna (sökvägarna från toppbilden och galleriet), ingen toppbild eller galleri.
$b = $sv0['pages']['baddsoffa'] ?? [];
$bild1 = (string)($b['image'] ?? '') ?: 'assets/img/sidor/baddsoffa/01.jpg';
$bild2 = (string)($b['gallery'][0]['image'] ?? '') ?: 'assets/img/sidor/baddsoffa/02.jpg';
$harRedan = in_array('ut', array_column((array)($b['sections'] ?? []), 'id'), true);
foreach ($filer as $l => &$d) {
  $k = $l === 'sv' ? 0 : $LANG[$l];
  if (!$harRedan) {
    $d['pages']['baddsoffa']['sections'] = [
      ['id' => 'ut', 'title' => '', 'body' => '', 'image' => $bild1, 'imageAlt' => ''],
      ['id' => 'ihop', 'title' => '', 'body' => '', 'image' => $bild2, 'imageAlt' => ''],
    ];
    $d['pages']['baddsoffa']['image'] = '';
    $d['pages']['baddsoffa']['gallery'] = [];
  }
  foreach ($texter as $path => $t) {
    if (preg_match('/^pages\.baddsoffa\.sections\.@(\w+)\.(\w+)$/', $path, $m)) {
      foreach ($d['pages']['baddsoffa']['sections'] as $si => $s) if ($s['id'] === $m[1]) $d['pages']['baddsoffa']['sections'][$si][$m[2]] = $t[$k];
      continue;
    }
    $ref = &$d;
    foreach (explode('.', $path) as $p) { if (!isset($ref[$p]) || !is_array($ref[$p])) $ref[$p] ??= []; $ref = &$ref[$p]; }
    $ref = $t[$k];
    unset($ref);
  }
}
unset($d);
foreach ($LANG as $l => $k) {
  foreach (array_keys($store[$l]) as $nk) if (preg_match('/^pages\.baddsoffa\.(imageAlt|gallery\.|sections\.@a15fb300)/', $nk)) unset($store[$l][$nk]);
  foreach ($texter as $path => $t) $store[$l][$path] = ['text' => $t[$k], 'source' => $t[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
}

// Sidfoten utan Bäddsoffan (nycklarna för raderna efter flyttar med).
foreach ((array)($sv0['footer']['groups'] ?? []) as $g => $grp) {
  $gamla = array_column((array)($grp['items'] ?? []), 'page');
  if (!in_array('baddsoffa', $gamla, true)) continue;
  $nya = array_values(array_filter($gamla, fn($p) => $p !== 'baddsoffa'));
  foreach ($filer as $l => &$d) $d['footer']['groups'][$g]['items'] = array_values(array_filter((array)$d['footer']['groups'][$g]['items'], fn($it) => ($it['page'] ?? '') !== 'baddsoffa'));
  unset($d);
  foreach ($LANG as $l => $_) {
    $flyttade = [];
    foreach ($store[$l] as $nk => $v) if (preg_match("/^footer\\.groups\\.$g\\.items\\.(\\d+)\\.(.+)$/", $nk, $m)) {
      unset($store[$l][$nk]);
      $ny = array_search($gamla[(int)$m[1]] ?? '', $nya, true);
      if ($ny !== false) $flyttade["footer.groups.$g.items.$ny.$m[2]"] = $v;
    }
    $store[$l] = $flyttade + $store[$l];
  }
  echo "sidfoten: Bäddsoffan borttagen (grupp $g)\n";
}

if (!is_dir($out)) mkdir($out, 0775, true);
if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
file_put_contents("$out/site.json", $enc($filer['sv']));
file_put_contents("$out/site.js", $js($filer['sv']));
foreach ($LANG as $l => $_) {
  if (!isset($filer[$l])) continue;
  file_put_contents("$out/site.$l.json", $enc($filer[$l]));
  file_put_contents("$out/site.$l.js", $js($filer[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  file_put_contents("$outI18n/$l.json", $enc($store[$l]));
}
echo "klar\n";
