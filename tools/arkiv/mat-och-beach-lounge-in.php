<?php
// Äta och dricka på Upplev, bild på Över dagen-kortet och en dold sommarannons i Aktuellt (Mattias 2026-12-07, efter
// förslaget om Beach Loungen). På sv, en och de, med översättningarna i i18n-lagret:
//   1. Upplev: ämnet "Äta och dricka" (id mat) och korten Beach Lounge, Restaurang Havsviken och Kiosk och butik. Korten
//      går till sitt avsnitt på Restaurang och butik (aktiviteter.php, $kortAnkare).
//      Samtidigt: ämnenas översättningar låg under topics.<nr>.title, men ämnena har id, så modulen sprak läser
//      topics.@<id>.title. Därför var filtren svenska på /en/ och /de/. De får nycklar med id.
//   2. Över dagen: kortet Restaurang och Beach Lounge (page restaurang-butik) får foodtruck-bilden.
//   3. Startsidan, Aktuellt: annonsen "Beach Loungen har öppnat", dold (cms-core 1.33). Andreas trycker Visa när loungen öppnar.
// Stoppar utan att ändra något om något redan finns (id mat, korten, ett avsnitt i Aktuellt) eller saknas.
//
//   php tools/arkiv/mat-och-beach-lounge-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/mat-och-beach-lounge-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$filer = ['sv' => 'site', 'en' => 'site.en', 'de' => 'site.de'];
$data = array_map(fn($f) => $read("$in/$f.json"), $filer);
$store = ['en' => $read("$inI18n/en.json"), 'de' => $read("$inI18n/de.json")];
$rot = dirname(__DIR__, 2);

$AMNE = ['sv' => 'Äta och dricka', 'en' => 'Food and drink', 'de' => 'Essen und Trinken'];
$KORT = [
  ['id' => 'beach-lounge', 'image' => 'assets/img/sidor/restaurang-butik/beach-lounge-2.jpg',
   'sv' => ['Beach Lounge', 'Sommar', 'Foodtruck, loungeplatser och sommarmusik vid stora badstranden.', 'Sittplatser under solsegel vid Beach Loungens foodtruck'],
   'en' => ['Beach Lounge', 'Summer', 'Food truck, lounge seating and summer music by the big beach.', 'Seating under sun sails by the Beach Lounge food truck'],
   'de' => ['Beach Lounge', 'Sommer', 'Foodtruck, Lounge-Plätze und Sommermusik am großen Badestrand.', 'Sitzplätze unter Sonnensegeln am Foodtruck der Beach Lounge']],
  ['id' => 'restaurang', 'image' => 'assets/img/sidor/ankomst-pa-dragso/03.jpg',
   'sv' => ['Restaurang Havsviken', '', 'Pizza, burgare, kött och fisk med havsutsikt och stor solterrass.', 'Restaurang Havsvikens röda hus vid badstranden'],
   'en' => ['Restaurant Havsviken', '', 'Pizza, burgers, meat and fish with a sea view and a big sun terrace.', 'Restaurant Havsviken’s red house by the beach'],
   'de' => ['Restaurant Havsviken', '', 'Pizza, Burger, Fleisch und Fisch mit Meerblick und großer Sonnenterrasse.', 'Das rote Haus des Restaurants Havsviken am Strand']],
  ['id' => 'kiosk', 'image' => 'assets/img/sidor/ankomst-pa-dragso/05.jpg',
   'sv' => ['Kiosk och butik', '', 'Nybakade frallor på morgonen, glass och det du behöver under vistelsen.', 'Kiosken med glass och blå markis'],
   'en' => ['Kiosk and shop', '', 'Fresh rolls in the morning, ice cream and what you need during your stay.', 'The kiosk with ice cream and a blue awning'],
   'de' => ['Kiosk und Laden', '', 'Frische Brötchen am Morgen, Eis und alles, was Sie während Ihres Aufenthalts brauchen.', 'Der Kiosk mit Eis und blauer Markise']],
];
$DAG_BILD = 'assets/img/sidor/restaurang-butik/beach-lounge.jpg';
$DAG_ALT = [
  'sv' => 'Beach Loungens foodtruck på stranden, med solsegel och havet i bakgrunden',
  'en' => 'The Beach Lounge food truck on the beach, with sun sails and the sea behind',
  'de' => 'Der Foodtruck der Beach Lounge am Strand, mit Sonnensegeln und dem Meer im Hintergrund',
];
$ANNONS_ID = 'beach-lounge';
$ANNONS = [
  'sv' => ['Beach Loungen har öppnat', "Foodtruck, loungeplatser och sommarmusik vid stora badstranden. Välkommen, också om du inte bor på Dragsö.\n\n[Läs mer om Beach Loungen](restaurang-butik)"],
  'en' => ['The Beach Lounge is open', "Food truck, lounge seating and summer music by the big beach. Everyone is welcome, also if you are not staying on Dragsö.\n\n[Read more about the Beach Lounge](restaurang-butik)"],
  'de' => ['Die Beach Lounge hat geöffnet', "Foodtruck, Lounge-Plätze und Sommermusik am großen Badestrand. Alle sind willkommen, auch wenn Sie nicht auf Dragsö wohnen.\n\n[Mehr über die Beach Lounge](restaurang-butik)"],
];

// ---- Kontroller ----
foreach ([...array_column($KORT, 'image'), $DAG_BILD] as $b) if (!is_file("$rot/$b")) exit("$b saknas lokalt, inget ändrat.\n");
$dagIndex = [];
foreach ($data as $l => $d) {
  $all = $d['pages']['aktiviteter']['all'] ?? null;
  if (!is_array($all['topics'] ?? null) || !is_array($all['items'] ?? null)) exit("Upplev saknar all.topics/items ($l), inget ändrat.\n");
  if (in_array('mat', array_column($all['topics'], 'id'), true)) exit("Ämnet mat finns redan ($l), inget ändrat.\n");
  foreach ($KORT as $k) if (in_array($k['id'], array_column($all['items'], 'id'), true)) exit("Kortet {$k['id']} finns redan ($l), inget ändrat.\n");
  $i = null;
  foreach ((array)($d['pages']['over-dagen']['do']['items'] ?? []) as $n => $it) if (($it['page'] ?? '') === 'restaurang-butik') $i = $n;
  if ($i === null) exit("Över dagen saknar kortet för restaurang-butik ($l), inget ändrat.\n");
  if (($d['pages']['over-dagen']['do']['items'][$i]['image'] ?? '') !== '') exit("Över dagen-kortet har redan en bild ($l), inget ändrat.\n");
  $dagIndex[$l] = $i;
  if (!is_array($d['pages']['start']['aktuellt'] ?? null) || $d['pages']['start']['aktuellt']) exit("Aktuellt finns inte eller är inte tomt ($l), inget ändrat.\n");
}

// ---- Ändringarna ----
$tid = date('Y-m-d\TH:i:sP');
$sv = $data['sv'];
$post = fn(string $l, string $text, string $source) => ['text' => $text, 'source' => $source, 'status' => 'approved', 'by' => $l === 'de' ? 'mattias (AI-utkast)' : 'mattias', 'at' => $tid];
foreach (['en', 'de'] as $l) {
  // Ämnenas nycklar med id (se ovan): översättningen från den gamla nyckeln med nummer.
  foreach ($sv['pages']['aktiviteter']['all']['topics'] as $n => $t) {
    $gammal = $store[$l]["pages.aktiviteter.all.topics.$n.title"] ?? null;
    if (is_array($gammal) && ($gammal['source'] ?? '') === $t['title'] && !isset($store[$l]["pages.aktiviteter.all.topics.@{$t['id']}.title"])) {
      $store[$l]["pages.aktiviteter.all.topics.@{$t['id']}.title"] = $gammal;
      $data[$l]['pages']['aktiviteter']['all']['topics'][$n]['title'] = $gammal['text'];
    }
  }
}
foreach ($data as $l => &$d) {
  $d['pages']['aktiviteter']['all']['topics'][] = ['id' => 'mat', 'title' => $AMNE[$l]];
  foreach ($KORT as $k) {
    [$namn, $varde, $text, $alt] = $k[$l];
    $d['pages']['aktiviteter']['all']['items'][] = ['id' => $k['id'], 'page' => 'restaurang-butik', 'topic' => 'mat', 'name' => $namn,
      'value' => $varde, 'text' => $text, 'image' => $k['image'], 'imageAlt' => $alt];
  }
  $d['pages']['over-dagen']['do']['items'][$dagIndex[$l]]['image'] = $DAG_BILD;
  $d['pages']['over-dagen']['do']['items'][$dagIndex[$l]]['imageAlt'] = $DAG_ALT[$l];
  $d['pages']['start']['aktuellt'][] = ['id' => $ANNONS_ID, 'type' => 'bild', 'dold' => true, 'title' => $ANNONS[$l][0],
    'body' => $ANNONS[$l][1], 'image' => $DAG_BILD, 'imageAlt' => $DAG_ALT[$l]];
}
unset($d);
foreach (['en', 'de'] as $l) {
  $store[$l]['pages.aktiviteter.all.topics.@mat.title'] = $post($l, $AMNE[$l], $AMNE['sv']);
  foreach ($KORT as $k) {
    $p = "pages.aktiviteter.all.items.@{$k['id']}";
    foreach (['name', 'value', 'text', 'imageAlt'] as $f => $falt)
      if ($k['sv'][$f] !== '') $store[$l]["$p.$falt"] = $post($l, $k[$l][$f], $k['sv'][$f]);
  }
  $store[$l]["pages.over-dagen.do.items.{$dagIndex['sv']}.imageAlt"] = $post($l, $DAG_ALT[$l], $DAG_ALT['sv']);
  $p = "pages.start.aktuellt.@$ANNONS_ID";
  $store[$l]["$p.title"] = $post($l, $ANNONS[$l][0], $ANNONS['sv'][0]);
  $store[$l]["$p.body"] = $post($l, $ANNONS[$l][1], $ANNONS['sv'][1]);
  $store[$l]["$p.imageAlt"] = $post($l, $DAG_ALT[$l], $DAG_ALT['sv']);
}

foreach ($filer as $l => $f) {
  file_put_contents("$out/$f.json", $enc($data[$l]));
  file_put_contents("$out/$f.js", $js($data[$l], $l === 'sv' ? '' : 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
}
foreach (['en', 'de'] as $l) file_put_contents("$outI18n/$l.json", $enc($store[$l]));
echo "Äta och dricka på Upplev (3 kort), bild på Över dagen-kortet, dold annons i Aktuellt, ämnenas översättningar med id.\n";
