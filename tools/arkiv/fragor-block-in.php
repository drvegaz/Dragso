<?php
// Frågeblock (PLAN-ombyggnad.md, Färre sidor C, 2026-12-05): korta svar står som frågor på sidan där de hör hemma, och
// Vanliga frågor samlar dem (vanliga-fragor.php läser avsnitt med type fragor och, på de egna sidorna, pages.<sida>.faq).
// Skriptet, på sv/en/de:
//  1. Sparar en kopia av pages.vanliga-fragor i tools/sparade-sidor/vanliga-fragor.json.
//  2. Flyttar frågor från pages.vanliga-fragor.items till ett frågeblock sist på textsidan (avsnittet "fq-<sida>") eller till
//     pages.<sida>.faq på de egna sidorna (Camping, På plats, Hitta hit, Bo hos oss), med översättningarna. Frågorna som blir
//     kvar numreras om, och deras nycklar flyttas med.
//  3. Lägger till tre nya: avbokning i korthet (Bokningsregler), städning (Städning) och ny text för "Får husvagnen plats?"
//     (Camping, pekar på sökningen där).
// Frågorna om platsen och skärgårdsbåten står kvar på Vanliga frågor (de har platssök och båttider inbyggda), liksom de som
// saknar sida.
// Görs en gång: finns avsnittet fq-bokningsregler redan, görs inget.
//
//   php tools/fragor-block-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/fragor-block-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$now = date('c');
$LANG = ['en' => 1, 'de' => 2];
$EGNA = ['camping', 'pa-plats', 'hitta-hit', 'boende'];
$rubrik = ['Vanliga frågor', 'Frequently asked questions', 'Häufige Fragen'];

// Frågans sida i pages.vanliga-fragor.items → var den ska stå. Sidor som slagits ihop har ny hemsida.
$hem = ['bokningsregler' => 'bokningsregler', 'bastuflotte' => 'bastuflotte', 'sportfiske' => 'sportfiske', 'motorbat' => 'motorbat',
  'restaurang-butik' => 'restaurang-butik', 'ordningsregler' => 'ordningsregler', 'obokningsbara-platser' => 'obokningsbara-platser',
  'platsstorlekar' => 'camping', 'internet-access-wifi' => 'pa-plats', 'infor-ankomst' => 'pa-plats', 'hitta-hit' => 'hitta-hit', 'boende' => 'boende'];
// Frågor utan sida som hör hemma någonstans (efter frågetexten).
$utanSida = ['Har ni säsongsplatser?' => 'camping'];
// Nya frågor: [hemsida, ämne, [sv, en, de] fråga, [sv, en, de] svar].
$nya = [
  ['bokningsregler', 'boka', ['Kan jag avboka?', 'Can I cancel?', 'Kann ich stornieren?'],
    ['Ja. Med avbeställningsskydd (200 kr när du bokar online, annars 250 kr) får du tillbaka pengarna vid sjukdom eller olycksfall fram till dagen före ankomst, mot läkarintyg och med avdrag för skyddet och en expeditionsavgift. Avbokar du senast 15 dagar före ankomst behövs inget läkarintyg, men 490 kr dras av (580 kr om du inte bokade online). Utan avbeställningsskydd blir det ingen återbetalning.',
      'Yes. With cancellation protection (SEK 200 when you book online, otherwise SEK 250) you get your money back in case of illness or accident up to the day before arrival, against a doctor’s certificate and minus the protection and an administration fee. If you cancel at least 15 days before arrival, no certificate is needed, but SEK 490 is deducted (SEK 580 if you did not book online). Without cancellation protection there is no refund.',
      'Ja. Mit Stornoschutz (200 SEK bei Online-Buchung, sonst 250 SEK) erhalten Sie Ihr Geld bei Krankheit oder Unfall bis zum Tag vor der Ankunft zurück, gegen ärztliches Attest und abzüglich Schutz und Bearbeitungsgebühr. Stornieren Sie spätestens 15 Tage vor der Ankunft, ist kein Attest nötig, aber 490 SEK werden abgezogen (580 SEK, wenn Sie nicht online gebucht haben). Ohne Stornoschutz gibt es keine Erstattung.']],
  ['stadning', 'boende', ['När ska stugan vara städad?', 'When must the cabin be cleaned?', 'Wann muss die Hütte geputzt sein?'],
    ['Senast 12:00 på avresedagen, städad och klar för besiktning. Har du köpt slutstädning checkar du ut senast 10:00. Besiktning eller slutstädning beställer du i receptionen senast dagen före avresa.',
      'By 12:00 on the day you leave, cleaned and ready for inspection. If you have bought final cleaning, check out by 10:00. Book the inspection or final cleaning at reception no later than the day before you leave.',
      'Bis 12:00 Uhr am Abreisetag, geputzt und bereit zur Abnahme. Haben Sie die Endreinigung gebucht, checken Sie bis 10:00 Uhr aus. Abnahme oder Endreinigung bestellen Sie spätestens am Tag vor der Abreise an der Rezeption.']],
];
// Ny text för en fråga som flyttas (frågetexten på svenska → [sv, en, de] svar).
$nyttSvar = ['Får husvagnen plats?' => [
  'Platserna varierar i storlek. Under Får ditt ekipage plats? på sidan Camping söker du på platsnumret och skriver ekipagets längd, så ser du om det räcker. Orange zon är för mindre husvagnar och husbilar.',
  'Pitches vary in size. Under Will your unit fit? on the Camping page, search for the pitch number and enter the length of your unit to see if it fits. The orange zone is for smaller caravans and motorhomes.',
  'Die Plätze sind unterschiedlich groß. Unter Passt Ihr Gespann? auf der Seite Camping suchen Sie die Platznummer und geben die Länge Ihres Gespanns ein, dann sehen Sie, ob es passt. Die orange Zone ist für kleinere Wohnwagen und Wohnmobile.']];

$filer = ['sv' => $read("$in/site.json")];
foreach ($LANG as $l => $_) if (is_file("$in/site.$l.json")) $filer[$l] = $read("$in/site.$l.json");
$store = [];
foreach ($LANG as $l => $_) $store[$l] = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
foreach ((array)($filer['sv']['pages']['bokningsregler']['sections'] ?? []) as $s) if (($s['id'] ?? '') === 'fq-bokningsregler') exit("Frågeblocken finns redan. Inget gjort.\n");
$sattT = function (string $l, string $nyckel, string $text, string $kalla) use (&$store, $now): void {
  $store[$l][$nyckel] = ['text' => $text, 'source' => $kalla, 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
};

// 1. Kopian.
$mapp = __DIR__ . '/sparade-sidor';
if (!is_dir($mapp)) mkdir($mapp, 0775, true);
if (!is_file("$mapp/vanliga-fragor.json")) {
  $kopia = ['sparad' => $now, 'om' => 'pages.vanliga-fragor innan frågorna flyttades till frågeblock (tools/fragor-block-in.php).', 'sidor' => [], 'oversattningar' => []];
  foreach ($filer as $l => $d) $kopia['sidor'][$l] = $d['pages']['vanliga-fragor'] ?? null;
  foreach ($store as $l => $s) $kopia['oversattningar'][$l] = array_filter($s, fn($k) => str_starts_with($k, 'pages.vanliga-fragor.'), ARRAY_FILTER_USE_KEY);
  file_put_contents("$mapp/vanliga-fragor.json", $enc($kopia) . "\n");
  echo "kopia sparad: tools/sparade-sidor/vanliga-fragor.json\n";
}

// 2. Vilka frågor som flyttas och vart.
$items = (array)$filer['sv']['pages']['vanliga-fragor']['items'];
$mal = [];      // index → hemsida
foreach ($items as $i => $f) {
  $h = $hem[$f['page'] ?? ''] ?? ($utanSida[$f['q'] ?? ''] ?? null);
  if ($h !== null) $mal[$i] = $h;
}
$kvar = array_values(array_diff(array_keys($items), array_keys($mal)));
// Hemsidornas nya frågor i ordning: [sidan => [[källindex eller null, ämne, sv-fråga, sv-svar, [en, de] eller null], …]].
$per = [];
foreach ($mal as $i => $h) $per[$h][] = ['i' => $i];
foreach ($nya as $n) $per[$n[0]][] = ['ny' => $n];

foreach ($per as $sida => $lista) {
  $arEgen = in_array($sida, $EGNA, true);
  $bas = $arEgen ? "pages.$sida.faq.items" : "pages.$sida.sections.@fq-$sida.items";
  foreach ($filer as $l => &$d) {
    $k = $l === 'sv' ? 0 : $LANG[$l];
    $ut = [];
    foreach ($lista as $m => $x) {
      if (isset($x['ny'])) { $ut[] = ['q' => $x['ny'][2][$k], 'a' => $x['ny'][3][$k], 'topic' => $x['ny'][1]]; continue; }
      $f = $d['pages']['vanliga-fragor']['items'][$x['i']] ?? $items[$x['i']];
      $svQ = (string)$items[$x['i']]['q'];
      $ut[] = ['q' => (string)$f['q'], 'a' => isset($nyttSvar[$svQ]) ? $nyttSvar[$svQ][$k] : (string)$f['a'], 'topic' => (string)($items[$x['i']]['topic'] ?? '')];
    }
    if ($arEgen) $d['pages'][$sida]['faq'] = ['title' => $rubrik[$k], 'items' => $ut];
    else $d['pages'][$sida]['sections'][] = ['id' => "fq-$sida", 'type' => 'fragor', 'title' => $rubrik[$k], 'items' => $ut];
  }
  unset($d);
  foreach ($LANG as $l => $k) {
    $sattT($l, $arEgen ? "pages.$sida.faq.title" : "pages.$sida.sections.@fq-$sida.title", $rubrik[$k], $rubrik[0]);
    foreach ($lista as $m => $x) {
      if (isset($x['ny'])) { $sattT($l, "$bas.$m.q", $x['ny'][2][$k], $x['ny'][2][0]); $sattT($l, "$bas.$m.a", $x['ny'][3][$k], $x['ny'][3][0]); continue; }
      $svQ = (string)$items[$x['i']]['q'];
      foreach (['q', 'a'] as $f) if (isset($store[$l]["pages.vanliga-fragor.items.{$x['i']}.$f"])) $store[$l]["$bas.$m.$f"] = $store[$l]["pages.vanliga-fragor.items.{$x['i']}.$f"];
      if (isset($nyttSvar[$svQ])) $sattT($l, "$bas.$m.a", $nyttSvar[$svQ][$k], $nyttSvar[$svQ][0]);
    }
  }
  echo "$sida: " . count($lista) . " frågor" . ($arEgen ? ' (faq)' : ' (frågeblock)') . "\n";
}

// Frågorna som blir kvar, omnumrerade (med nycklarna).
foreach ($filer as $l => &$d) $d['pages']['vanliga-fragor']['items'] = array_values(array_map(fn($i) => $d['pages']['vanliga-fragor']['items'][$i], $kvar));
unset($d);
$ny = array_flip($kvar);
foreach ($LANG as $l => $_) {
  $flyttade = [];
  foreach ($store[$l] as $nk => $v) if (preg_match('/^pages\.vanliga-fragor\.items\.(\d+)\.(.+)$/', $nk, $m)) {
    unset($store[$l][$nk]);
    if (isset($ny[(int)$m[1]])) $flyttade['pages.vanliga-fragor.items.' . $ny[(int)$m[1]] . ".$m[2]"] = $v;
  }
  $store[$l] += $flyttade;
}
echo "vanliga-fragor: " . count($kvar) . " frågor kvar i egen lista (" . count($mal) . " flyttade)\n";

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
