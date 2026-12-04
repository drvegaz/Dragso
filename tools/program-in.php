<?php
// Lägger in sommarprogrammet 2026 i innehållet en gång (modulen program, 2026-12-04), som exempel på hur det ser ut och
// som mall för 2027. Hämtat ur assets/pdf/Sommarprogram2026.pdf (tiderna ungefärliga, PDF:en är svårläst). Engelska och
// tyska blir godkända översättningar (AI-utkast) i cms/storage/i18n/<språk>.json och hamnar i site.<språk>.json.
// Rör inget om "program" redan finns.
//
//   php tools/program-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
// Lokalt: php tools/program-in.php data cms/storage/i18n
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/program-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$v = fn(array $dagar, string $from, string $to, string $tid, string $slut, string $namn, string $plats, string $for, string $info = '', string $pris = '', string $anm = '')
  => ['typ' => 'vecka', 'dagar' => $dagar, 'from' => $from, 'to' => $to, 'datum' => '', 'tid' => $tid, 'slut' => $slut,
      'namn' => $namn, 'plats' => $plats, 'info' => $info, 'pris' => $pris, 'anm' => $anm, 'for' => $for];
$d = fn(string $datum, string $tid, string $slut, string $namn, string $plats, string $for, string $info = '', string $pris = '', string $anm = '')
  => ['typ' => 'datum', 'dagar' => [], 'from' => '', 'to' => '', 'datum' => $datum, 'tid' => $tid, 'slut' => $slut,
      'namn' => $namn, 'plats' => $plats, 'info' => $info, 'pris' => $pris, 'anm' => $anm, 'for' => $for];
$F = '2026-06-22'; $T = '2026-08-09';   // vecka 26–32
$program = [
  $v([1, 5], $F, $T, '09:00', '10:30', 'Kids Club', 'Dansbanan', 'barn', 'Under 7 år', 'Gratis', 'Armbandet från incheckningen'),
  $v([1, 5], $F, $T, '10:30', '12:00', 'Kids Club', 'Dansbanan', 'barn', '7 år och äldre', 'Gratis', 'Armbandet från incheckningen'),
  $v([1], $F, $T, '14:00', '15:00', 'Jakten på GlassMaja', 'Dansbanan', 'barn', '', '25 kr', 'Föranmälan i receptionen'),
  $v([2], $F, $T, '17:00', '18:00', 'Skattjakt', 'Dansbanan', 'barn', '', 'Gratis'),
  $v([2], '2026-07-07', '2026-08-11', '20:00', '21:00', 'Spökjakt', 'Dansbanan', 'barn', 'Under 12 år', '25 kr', 'Föranmälan, begränsat antal platser'),
  $v([3], $F, $T, '15:00', '16:00', 'After Beach', 'Dansbanan', 'barn', 'Kom upp från stranden och lek med oss', 'Gratis', 'Drop-in'),
  $v([4], $F, $T, '17:00', '18:00', 'Skogstrollens hemligheter', 'Dansbanan', 'barn', '', 'Gratis', 'Anmälan i receptionen senast 16.00'),
  $v([4], '2026-07-09', '2026-08-13', '20:00', '21:30', 'Spökrunda', 'Dansbanan', 'unga', 'Över 12 år', '25 kr', 'Föranmälan, begränsat antal platser'),
  $v([5], $F, $T, '16:00', '17:00', 'Trolldans', 'Dansbanan', 'barn', 'Lär dig trollets dans, 3–10 år', 'Gratis', 'Ingen anmälan'),
  $v([7], $F, $T, '13:00', '15:00', 'Dragsö Minigolf Open', 'Minigolfen', 'alla', 'Fina priser till vinnarna', '80 kr'),
  $v([7], $F, $T, '16:00', '18:00', 'Ungdomshäng', 'Dansbanan', 'unga', '13–17 år, tur till norra Dragsö med grillkorv', 'Gratis'),
  $v([1, 2, 3, 4, 5, 6, 7], $F, $T, '', '', 'Ubbe & Smillas skattmysterium', 'Hela ön, karta i receptionen', 'barn', 'Följ ledtrådarna själv', 'Gratis'),
  $d('2026-06-19', '11:00', '12:00', 'Vi klär midsommarstången', 'Ängen', 'alla'),
  $d('2026-06-19', '15:00', '16:30', 'Dans kring midsommarstången', 'Ängen', 'alla'),
  $d('2026-06-19', '20:00', '00:00', 'Olofsson & Wernersson med Angelica', 'Dansbanan', 'vuxna', 'Dans'),
  $d('2026-06-20', '18:30', '19:30', 'Tokerier med Clownen Max', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-06-20', '20:30', '23:00', 'Pubafton med Filip Mattisson', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-07-04', '20:30', '22:00', 'Quizkväll', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-07-08', '20:30', '23:00', '2Trubadurer', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-07-10', '20:00', '00:00', 'Olofsson & Wernersson med Angelica', 'Dansbanan', 'vuxna', 'Dans'),
  $d('2026-07-11', '10:00', '11:00', 'Galna Professorn', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-07-11', '20:30', '22:00', 'Quizkväll', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-07-15', '20:30', '23:00', 'Allsång med Anna & Hanz', 'Restaurangen', 'alla', '', '', 'Boka bord'),
  $d('2026-07-16', '11:00', '12:00', 'Tokerier med Clownen Max', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-07-17', '20:30', '22:00', 'Allsångsproffsen', 'Stora badplatsen', 'alla', 'Ta med solstol!', 'Gratis'),
  $d('2026-07-18', '15:30', '16:30', 'SommarStark', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-07-18', '20:30', '22:00', 'Quizkväll', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-07-20', '17:00', '19:00', 'Magi & Fantasi', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-07-22', '20:30', '23:00', '2Trubadurer', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-07-24', '11:00', '12:00', 'Tokerier med Clownen Max', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-07-24', '19:00', '21:00', 'Olofsson & Wernersson med Angelica', 'Dansbanan', 'vuxna', 'Dans'),
  $d('2026-07-25', '20:00', '21:30', 'Torsås blåsorkester', 'Dansbanan', 'alla', '', 'Gratis'),
  $d('2026-07-29', '20:30', '23:00', 'Allsång med Anna & Hanz', 'Restaurangen', 'alla', '', '', 'Boka bord'),
  $d('2026-08-01', '14:30', '16:30', 'Drakar & Dinosaurier', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-08-01', '20:30', '22:00', 'Quizkväll', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-08-03', '13:00', '14:00', 'Galna Professorn', 'Dansbanan', 'barn', 'Barnteater'),
  $d('2026-08-05', '20:30', '22:00', 'Quizkväll', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
  $d('2026-08-07', '20:30', '23:00', 'Pubafton med Filip Mattisson', 'Restaurangen', 'vuxna', '', '', 'Boka bord'),
];
foreach ($program as $i => &$h) $h = ['id' => sprintf('p26-%02d', $i + 1)] + $h;
unset($h);

// Översättningar (AI-utkast). Namn på artister och föreställningar står kvar som de är.
$tr = [
  'Jakten på GlassMaja' => ['The hunt for GlassMaja', 'Die Jagd nach GlassMaja'],
  'Skattjakt' => ['Treasure hunt', 'Schatzsuche'],
  'Spökjakt' => ['Ghost hunt', 'Geisterjagd'],
  'Skogstrollens hemligheter' => ['Secrets of the forest trolls', 'Die Geheimnisse der Waldtrolle'],
  'Spökrunda' => ['Ghost walk', 'Geisterrunde'],
  'Trolldans' => ['Troll dance', 'Trolltanz'],
  'Ungdomshäng' => ['Teen hangout', 'Jugendtreff'],
  'Ubbe & Smillas skattmysterium' => ['Ubbe & Smilla’s treasure mystery', 'Ubbes & Smillas Schatzrätsel'],
  'Vi klär midsommarstången' => ['Decorating the midsummer pole', 'Wir schmücken den Mittsommerbaum'],
  'Dans kring midsommarstången' => ['Dancing round the midsummer pole', 'Tanz um den Mittsommerbaum'],
  'Pubafton med Filip Mattisson' => ['Pub night with Filip Mattisson', 'Pubabend mit Filip Mattisson'],
  'Quizkväll' => ['Quiz night', 'Quizabend'],
  'Allsång med Anna & Hanz' => ['Sing-along with Anna & Hanz', 'Mitsingabend mit Anna & Hanz'],
  'Torsås blåsorkester' => ['Torsås brass band', 'Blasorchester Torsås'],
  'Dansbanan' => ['The dance floor', 'Die Tanzfläche'],
  'Minigolfen' => ['The mini golf course', 'Die Minigolfanlage'],
  'Hela ön, karta i receptionen' => ['All over the island, map at reception', 'Auf der ganzen Insel, Karte an der Rezeption'],
  'Ängen' => ['The meadow', 'Die Wiese'],
  'Restaurangen' => ['The restaurant', 'Das Restaurant'],
  'Stora badplatsen' => ['The main beach', 'Der große Badeplatz'],
  'Under 7 år' => ['Under 7', 'Unter 7 Jahren'],
  '7 år och äldre' => ['Age 7 and up', 'Ab 7 Jahren'],
  'Under 12 år' => ['Under 12', 'Unter 12 Jahren'],
  'Över 12 år' => ['Over 12', 'Über 12 Jahre'],
  'Kom upp från stranden och lek med oss' => ['Come up from the beach and play with us', 'Kommt vom Strand hoch und spielt mit uns'],
  'Lär dig trollets dans, 3–10 år' => ['Learn the troll’s dance, ages 3–10', 'Lerne den Tanz des Trolls, 3–10 Jahre'],
  'Fina priser till vinnarna' => ['Great prizes for the winners', 'Schöne Preise für die Gewinner'],
  '13–17 år, tur till norra Dragsö med grillkorv' => ['Ages 13–17, trip to northern Dragsö with grilled sausages', '13–17 Jahre, Ausflug in den Norden von Dragsö mit Grillwürstchen'],
  'Följ ledtrådarna själv' => ['Follow the clues on your own', 'Folge den Hinweisen auf eigene Faust'],
  'Dans' => ['Dancing', 'Tanz'],
  'Barnteater' => ['Children’s show', 'Kindertheater'],
  'Ta med solstol!' => ['Bring a deckchair!', 'Bring einen Liegestuhl mit!'],
  'Gratis' => ['Free', 'Kostenlos'],
  '25 kr' => ['SEK 25', '25 SEK'],
  '80 kr' => ['SEK 80', '80 SEK'],
  'Armbandet från incheckningen' => ['Wristband from check-in', 'Armband vom Check-in'],
  'Föranmälan i receptionen' => ['Sign up at reception', 'Anmeldung an der Rezeption'],
  'Föranmälan, begränsat antal platser' => ['Sign up in advance, limited places', 'Voranmeldung, begrenzte Plätze'],
  'Anmälan i receptionen senast 16.00' => ['Sign up at reception by 4 pm', 'Anmeldung an der Rezeption bis 16 Uhr'],
  'Ingen anmälan' => ['No sign-up needed', 'Keine Anmeldung'],
  'Drop-in' => ['Drop-in', 'Ohne Anmeldung'],
  'Boka bord' => ['Book a table', 'Tisch reservieren'],
];
$falt = ['namn', 'plats', 'info', 'pris', 'anm'];

$sv = $read("$in/site.json");
if (isset($sv['program'])) exit("Programmet finns redan i innehållet. Inget gjort.\n");
$sv['program'] = $program;
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo 'sv: ' . count($program) . " händelser\n";

$now = date('c');
foreach (['en' => 0, 'de' => 1] as $l => $li) {
  if (!is_file("$inI18n/$l.json") && !is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $lp = $program;
  $n = 0;
  foreach ($program as $i => $h) foreach ($falt as $f) {
    if ($h[$f] === '') continue;
    $text = $tr[$h[$f]][$li] ?? $h[$f];
    $store["program.@{$h['id']}.$f"] = ['text' => $text, 'source' => $h[$f], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    $lp[$i][$f] = $text;
    $n++;
  }
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  if (is_file("$in/site.$l.json")) {
    $site = $read("$in/site.$l.json");
    $site['program'] = $lp;
    file_put_contents("$out/site.$l.json", $enc($site));
    file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  }
  echo "$l: $n översättningar\n";
}
