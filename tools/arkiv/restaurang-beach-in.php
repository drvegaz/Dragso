<?php
// Restaurang och butik med Beach Loungen tydligare (Andreas på /flytt 2026-12-05: "Beach Loungen hittar jag ingen information
// om", Mattias: ja till förslaget). Sidan får rubrikrad och ingress, Beach Loungen och kiosken får bild (terrassen, butiken),
// galleriet tas bort (samma bild som kiosken), Beach Loungens text och menyknapparna översätts. Över dagen: kortet heter
// Restaurang och Beach Lounge. Menyerna länkar som förut till havsviken.se. Kan köras flera gånger.
//
//   php tools/arkiv/restaurang-beach-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/restaurang-beach-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$R = 'pages.restaurang-butik';
$beachSv = "Dröm dig bort till Medelhavet utan att lämna Karlskrona.";   // finns Beach Loungens text kvar på samma plats?

// Översatta texter: sökväg => [sv, en, de] (null = svenskan står kvar)
$T = [
  "$R.eyebrow" => ['Mat och fika', 'Food and coffee', 'Essen und Kaffee'],
  "$R.lead" => [
    'Restaurang Havsviken, Beach Loungen med foodtruck och kiosken med butik ligger vid Killingaviken, Dragsös stora badstrand.',
    'Restaurant Havsviken, the Beach Lounge with its food truck and the kiosk and shop are by Killingaviken, Dragsö\'s large sandy beach.',
    'Das Restaurant Havsviken, die Beach Lounge mit Foodtruck und der Kiosk mit Laden liegen an der Killingaviken, dem großen Badestrand von Dragsö.'],
  "$R.sections.2.title" => [null, 'Havsviken Beach Lounge – holiday feeling close to home', 'Havsviken Beach Lounge – Urlaubsgefühl vor der Haustür'],
  "$R.sections.2.body" => [null,
    "Dream yourself away to the Mediterranean without leaving Karlskrona. At Havsviken Beach Lounge you will find a relaxed atmosphere, comfortable lounge seating, summer music and a wonderful view of the sea.\n\nEnjoy tasty burgers, fresh salads and good snacks from our food truck. Sit down in the sun, spend time with friends and let the holiday feeling take over.\n\nHere an international beach club feeling meets the charm of the Swedish archipelago. From lazy summer days to magical sunsets – a place where you will want to stay a little longer.\n\nSun, sea and summer days – welcome to Havsviken Beach Lounge!",
    "Träum dich ans Mittelmeer, ohne Karlskrona zu verlassen. In der Havsviken Beach Lounge erwarten dich eine entspannte Atmosphäre, bequeme Loungeplätze, Sommermusik und ein herrlicher Blick aufs Meer.\n\nGenieß leckere Burger, frische Salate und gute Snacks aus unserem Foodtruck. Setz dich in die Sonne, triff Freunde und lass das Urlaubsgefühl übernehmen.\n\nHier trifft internationales Beach-Club-Feeling auf den Charme der schwedischen Schären. Von faulen Sommertagen bis zu magischen Sonnenuntergängen – ein Ort, an dem du gern etwas länger bleibst.\n\nSonne, Meer und Sommertage – willkommen in der Havsviken Beach Lounge!"],
  "$R.sections.2.imageAlt" => ['Terrassen vid Beach Loungen, med shuffleboard och utsikt över vattnet', 'The terrace by the Beach Lounge, with shuffleboard and a view of the water', 'Die Terrasse an der Beach Lounge mit Shuffleboard und Blick aufs Wasser'],
  "$R.sections.4.imageAlt" => ['Kiosken och butiken med glass och fika', 'The kiosk and shop with ice cream and snacks', 'Kiosk und Laden mit Eis und Snacks'],
  "$R.sections.1.links.0.label" => [null, 'Menu Restaurant Havsviken', 'Speisekarte Restaurant Havsviken'],
  "$R.sections.3.links.0.label" => [null, 'Menu Beach Lounge', 'Speisekarte Beach Lounge'],
  'pages.over-dagen.do.items.5.name' => ['Restaurang och Beach Lounge', 'Restaurant and Beach Lounge', 'Restaurant und Beach Lounge'],
  'pages.over-dagen.do.items.5.text' => [
    'Vid entrén och Killingaviken: Restaurang Havsviken och Beach Loungen med foodtruck. Glass och fika i butiken.',
    'By the entrance and Killingaviken: Restaurant Havsviken and the Beach Lounge with its food truck. Ice cream and snacks in the shop.',
    'Am Eingang und an der Killingaviken: Restaurant Havsviken und die Beach Lounge mit Foodtruck. Eis und Snacks im Laden.'],
];
// Samma på alla språk, utan översättning: bilderna
$B = [
  "$R.sections.2.image" => 'assets/img/shuffleboard.jpg',
  "$R.sections.4.image" => 'assets/img/sidor/ankomst-pa-dragso/05.jpg',
];

function &ref(array &$a, string $path, bool $skapa = false) {
  $r = &$a; $delar = explode('.', $path); $sista = array_pop($delar);
  foreach ($delar as $k) { if (!is_array($r) || !array_key_exists($k, $r)) throw new RuntimeException("Saknas: $path"); $r = &$r[$k]; }
  if (!array_key_exists($sista, $r)) { if (!$skapa) throw new RuntimeException("Saknas: $path"); $r[$sista] = null; }
  $r = &$r[$sista]; return $r;
}
function nyckel(array $sv, string $path): string {
  $ut = []; $v = $sv;
  foreach (explode('.', $path) as $k) { $ut[] = (is_array($v) && array_is_list($v) && isset($v[$k]['id']) && is_string($v[$k]['id'])) ? '@' . $v[$k]['id'] : $k; $v = $v[$k] ?? null; }
  return implode('.', $ut);
}

$trad = ['sv' => $read("$in/site.json"), 'en' => $read("$in/site.en.json"), 'de' => $read("$in/site.de.json")];
if (!str_starts_with((string)ref($trad['sv'], "$R.sections.2.body"), $beachSv)) exit("Beach Loungens avsnitt ligger inte på plats 2 längre, inget ändrat.\n");
if ((ref($trad['sv'], "$R.sections.4.title")) !== 'Kiosk & Butik') exit("Kioskens avsnitt ligger inte på plats 4 längre, inget ändrat.\n");
foreach (['sv' => 0, 'en' => 1, 'de' => 2] as $l => $i) {
  foreach ($T as $p => $txt) if ($txt[$i] !== null) { $r = &ref($trad[$l], $p, true); $r = $txt[$i]; unset($r); }
  foreach ($B as $p => $v) { $r = &ref($trad[$l], $p, true); $r = $v; unset($r); }
  $g = &ref($trad[$l], "$R.gallery"); $g = []; unset($g);
}
$sv = $trad['sv'];
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
$tid = date('Y-m-d\TH:i:sP');
foreach (['en', 'de'] as $l) {
  file_put_contents("$out/site.$l.json", $enc($trad[$l]));
  file_put_contents("$out/site.$l.js", $js($trad[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  $store = $read("$inI18n/$l.json");
  foreach (array_keys($store) as $k) if (str_starts_with($k, "$R.gallery.")) unset($store[$k]);   // galleriet finns inte längre
  foreach (array_keys($T) as $p) {
    $k = nyckel($sv, $p);
    if ($k !== $p) unset($store[$p]);
    $store[$k] = ['text' => ref($trad[$l], $p), 'source' => ref($sv, $p), 'status' => 'approved', 'by' => $l === 'de' ? 'mattias (AI-utkast)' : 'mattias', 'at' => $tid];
  }
  file_put_contents("$outI18n/$l.json", $enc($store));
}
echo count($T), " texter och ", count($B), " bilder, galleriet borttaget\n";
