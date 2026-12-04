<?php
// Grupper och företag (grupper.php, Andreas 2026-12-04): sidans texter i pages.grupper (sv/en/de, översättningarna som
// godkända) och sidfotens grupp "Grupper" med två länkar: Grupper och företag och Företagsboende (Konferens, Event,
// För föreningar och Seniorläger står nu på /grupper). Går att köra flera gånger: texterna skrivs över med de här.
//
//   php tools/grupper-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/grupper-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// sökväg (under pages.grupper) => [sv, en, de]
$texter = [
  'title' => ['Grupper och företag', 'Groups and companies', 'Gruppen und Firmen'],
  'seoTitle' => ['Grupper, konferens och föreningar - Dragsö Camping & Stugby i Karlskrona',
    'Groups, conferences and clubs - Dragsö Camping & Cabins in Karlskrona',
    'Gruppen, Konferenzen und Vereine - Dragsö Camping & Hütten in Karlskrona'],
  'summary' => ['Konferens och event för företag, cuper och läger för föreningar, seniorläger och paket för sällskap på Dragsö i Karlskrona skärgård.',
    'Conferences and events for companies, tournaments and camps for clubs, senior camps and packages for groups of friends on Dragsö in the Karlskrona archipelago.',
    'Konferenzen und Events für Firmen, Turniere und Trainingslager für Vereine, Seniorenfreizeiten und Pakete für Gruppen auf Dragsö in den Schären von Karlskrona.'],
  'lead' => ['Konferens, event, läger eller en helg med vännerna. Välj vad som passar er, så visar vi det som gäller just er.',
    'A conference, an event, a training camp or a weekend with friends. Choose what fits you, and we will show you what applies to you.',
    'Eine Konferenz, ein Event, ein Trainingslager oder ein Wochenende mit Freunden. Wählen Sie, was zu Ihnen passt, und wir zeigen Ihnen, was für Sie gilt.'],
  'imageAlt' => ['Konferens på Dragsö', 'Conference on Dragsö', 'Konferenz auf Dragsö'],
  'fraga' => ['Vad söker ni?', 'What are you looking for?', 'Was suchen Sie?'],
  'val.0.namn' => ['Företag', 'Company', 'Firma'],
  'val.0.text' => ['Konferens, event och friskvård', 'Conferences, events and wellness', 'Konferenzen, Events und Gesundheit'],
  'val.1.namn' => ['Förening eller lag', 'Club or team', 'Verein oder Team'],
  'val.1.text' => ['Cuper, läger och träningsresor', 'Tournaments, camps and training trips', 'Turniere, Trainingslager und Trainingsreisen'],
  'val.2.namn' => ['Seniorer', 'Seniors', 'Senioren'],
  'val.2.text' => ['Seniorläger i skärgården', 'Senior camp in the archipelago', 'Seniorenfreizeit in den Schären'],
  'val.3.namn' => ['Vänner och sällskap', 'Friends and groups', 'Freunde und Gruppen'],
  'val.3.text' => ['Boende med burgare och ölprovning', 'Accommodation with burgers and beer tasting', 'Unterkunft mit Burgern und Bierprobe'],
  'foretagsboende.text' => ['Ska någon bo här i tjänsten, en natt eller några veckor?', 'Does someone need to stay here for work, for a night or a few weeks?',
    'Muss jemand beruflich hier wohnen, für eine Nacht oder einige Wochen?'],
  'kontakt.title' => ['Berätta vad ni vill göra', 'Tell us what you would like to do', 'Erzählen Sie uns, was Sie vorhaben'],
  'kontakt.text' => ['Vi skräddarsyr boende, mat och aktiviteter efter er grupp. Skicka en förfrågan, ring eller mejla.',
    'We tailor accommodation, food and activities to your group. Send an enquiry, call or email us.',
    'Wir stellen Unterkunft, Essen und Aktivitäten für Ihre Gruppe zusammen. Senden Sie eine Anfrage, rufen Sie an oder schreiben Sie uns.'],
  'kontakt.label' => ['Skicka en förfrågan', 'Send an enquiry', 'Anfrage senden'],
];
$ids = ['foretag', 'forening', 'seniorer', 'sallskap'];
$bygg = function (int $k) use ($texter, $ids): array {
  $sida = ['template' => '', 'image' => 'assets/img/sidor/konferens/01.jpg', 'val' => []];
  foreach ($texter as $path => $t) {
    if (preg_match('/^val\.(\d)\.(\w+)$/', $path, $m)) { $sida['val'][(int)$m[1]]['id'] = $ids[(int)$m[1]]; $sida['val'][(int)$m[1]][$m[2]] = $t[$k]; continue; }
    $ref = &$sida;
    foreach (explode('.', $path) as $del) $ref = &$ref[$del];
    $ref = $t[$k];
    unset($ref);
  }
  unset($sida['template']);
  return $sida;
};
$sidfot = function (array $site): array {
  foreach ((array)($site['footer']['groups'] ?? []) as $g => $gr) {
    $sidor = array_column((array)($gr['items'] ?? []), 'page');
    if (in_array('konferens', $sidor, true) || in_array('grupper', $sidor, true)) {
      $site['footer']['groups'][$g]['items'] = [['page' => 'grupper'], ['page' => 'foretagsboende']];
      return [$site, $g];
    }
  }
  return [$site, null];
};

$sv = $read("$in/site.json");
$sv['pages']['grupper'] = $bygg(0);
[$sv, $g] = $sidfot($sv);
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: pages.grupper" . ($g !== null ? ", sidfotens grupp $g" : ', sidfotens grupp hittades inte') . "\n";

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $l => $k) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $site['pages']['grupper'] = $bygg($k);
  [$site] = $sidfot($site);
  foreach ($texter as $path => $t)
    $store["pages.grupper.$path"] = ['text' => $t[$k], 'source' => $t[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
