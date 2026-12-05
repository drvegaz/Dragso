<?php
// Gemensamt för Dragsös sidor. Innehållet ligger i data/site.json (redigeras med cms-core, ?edit) och
// översättningarna i data/site.<kod>.json (modulen sprak). Varje sida börjar med:
//   require __DIR__ . '/includes/site.php';
// och använder sedan dr_text(), dr_img() osv. Allt som skrivs ut ur innehållet går genom h().
declare(strict_types=1);

require_once __DIR__ . '/../cms/modules/sprak/lang.php';

// Bokningssystemet. Boka-knapparna går till sidan /boka (boka.php), som bäddar in det.
const DR_BOOKING_URL = 'https://boka.dragso.se/';

// Det gästen redan har valt följer med till bokningen (2026-12-04, Mattias): bokningen läser ?arrival, departure (Y-m-d),
// adults, children, poolid (kategori, t.ex. ÖRLOGSBY) och poolType (0 camping, 1 stugor, 3 rum, 4 övrigt), fyller i
// sökningen och söker direkt; med poolid visas bara den kategorin. Provat mot boka.dragso.se 2026-12-04.
// dr_boka_url() = sidan Boka med valet, dr_booking_src() = bokningens adress med valet från sidan Boka (bara giltiga värden).
function dr_boka_val(array $q): array {
  $ut = [];
  foreach (['arrival', 'departure'] as $k)
    if (isset($q[$k]) && is_string($q[$k]) && preg_match('/^\d{4}-\d\d-\d\d$/', $q[$k])) $ut[$k] = $q[$k];
  foreach (['adults' => [1, 9], 'children' => [0, 9], 'poolType' => [0, 4]] as $k => [$min, $max])
    if (isset($q[$k]) && is_scalar($q[$k]) && preg_match('/^\d$/', (string)$q[$k]) && (int)$q[$k] >= $min && (int)$q[$k] <= $max) $ut[$k] = (int)$q[$k];
  if (isset($q['poolid']) && is_string($q['poolid']) && preg_match('/^[\p{Lu}\d_-]{1,20}$/u', $q['poolid'])) $ut['poolid'] = $q['poolid'];
  return $ut;
}
function dr_boka_url(array $q = []): string {
  $v = dr_boka_val($q);
  return dr_url('boka') . ($v ? '?' . http_build_query($v) : '');
}
function dr_booking_src(): string {
  $v = dr_boka_val($_GET);
  return DR_BOOKING_URL . ($v ? '?' . http_build_query($v) : '');
}
const DR_LIVE_URL = 'https://www.dragso.se';

// Bara den riktiga sajten ska hamna hos sökmotorerna. Lokalt och på testservrar (site_url i config.php är något
// annat än www.dragso.se) säger varje sida noindex, både som rubrik här och som <meta> i dr_head().
function dr_is_live(): bool {
  return rtrim(config()['site_url'], '/') === DR_LIVE_URL;
}
if (!dr_is_live() && PHP_SAPI !== 'cli' && !headers_sent()) header('X-Robots-Tag: noindex, nofollow');

// Sidorna står på ett ställe: 'pages' i cms/site/config.php (filnamn => namn). Sidans namn = filnamnet utan .php,
// och index.php är startsidan (''). Länkar till sidor som inte finns där får "#".
function dr_pages(): array {
  return array_map(fn($f) => $f === 'index.php' ? '' : basename($f, '.php'), array_keys(config()['pages']));
}

function dr_site(): array {
  return cms_site();
}

// Värdet på en sökväg i innehållet, t.ex. "pages.start.hero.title" eller "nav.0.label".
function dr_get(string $path) {
  $v = dr_site();
  foreach (explode('.', $path) as $k) {
    if (!is_array($v) || !array_key_exists(ctype_digit($k) ? (int)$k : $k, $v)) return null;
    $v = $v[ctype_digit($k) ? (int)$k : $k];
  }
  return $v;
}

// Texten, säker för HTML. Flerradiga texter får <br>.
function dr_t(string $path, bool $multi = false): string {
  $s = h(dr_pask_text((string)(dr_get($path) ?? '')));
  return $multi ? nl2br($s, false) : $s;
}

// Namnet på en överordnad sida i sökvägen överst (Start / Camping / …): menyns korta namn om sidan finns i menyn,
// annars sidans rubrik. Rubriken kan vara lång ("Camping med havet runt hörnet"), menyns namn är det besökaren känner igen.
function dr_crumb_name(string $page): string {
  foreach ((array)dr_get('nav') as $i => $n) if (($n['page'] ?? '') === $page) return dr_t("nav.$i.label");
  // Annars sidfotens korta namn (t.ex. "Camping"), om sidan har ett där (footer.groups, ombyggnaden).
  foreach ((array)dr_get('footer.groups') as $g => $grp)
    foreach ((array)($grp['items'] ?? []) as $r => $it)
      if (($it['page'] ?? '') === $page && isset($it['label'])) return dr_t("footer.groups.$g.items.$r.label");
  return dr_t("pages.$page.title");
}

// data-cms-attribut, så att texten går att ändra i redigeringsläget.
function dr_attr(string $path, bool $multi = false): string {
  return ' data-cms="' . h($path) . '"' . ($multi ? ' data-cms-multiline' : '');
}

// Ett element med redigerbar text: dr_text('pages.start.hero.title', 'h1').
function dr_text(string $path, string $tag = 'span', string $attrs = '', bool $multi = false): string {
  return "<$tag$attrs" . dr_attr($path, $multi) . '>' . dr_t($path, $multi) . "</$tag>";
}

function dr_ui(string $key, string $tag = 'span', string $attrs = ''): string {
  return dr_text("ui.$key", $tag, $attrs);
}

// Mindre versioner av bilderna i assets/img (tools/bildstorlekar.py): assets/storlek/<sökväg>-<bredd>.webp.
const DR_IMG_WIDTHS = [480, 960, 1600];

// srcset för en bild i assets/img, om de mindre versionerna finns, och för bilder som laddats upp i CMS:et
// (cms_srcset, cms-core 1.18). Originalet är största steget. Tom sträng för andra bilder och i redigeringsläget
// (där byts src när man väljer en ny bild, och då får srcset inte stå kvar).
function dr_srcset(string $src): string {
  static $w = [];
  $src = ltrim($src, '/');
  if (str_starts_with($src, 'uploads/cms/')) return cms_srcset($src);
  if (!str_starts_with($src, 'assets/img/') || isset($_GET['edit'])) return '';
  $base = dirname(__DIR__);
  $stem = 'assets/storlek/' . preg_replace('/\.[a-z]+$/i', '', substr($src, strlen('assets/img/')));
  $set = [];
  foreach (DR_IMG_WIDTHS as $x) if (is_file("$base/$stem-$x.webp")) $set[] = "/$stem-$x.webp {$x}w";
  if (!$set) return '';
  $w[$src] ??= (int)(@getimagesize("$base/$src")[0] ?? 0);
  if ($w[$src] > 0) $set[] = '/' . $src . ' ' . $w[$src] . 'w';
  return implode(', ', $set);
}

// Bild med utbytbar källa och bildbeskrivning. $path = sökvägen till bilden; beskrivningen ligger i <sökväg>Alt.
// $sizes = hur bred bilden visas (för srcset), t.ex. "(max-width: 700px) 50vw, 320px" för en liten ruta.
function dr_img(string $path, string $attrs = '', bool $lazy = true, string $sizes = '100vw'): string {
  $src = (string)(dr_get($path) ?? '');
  $alt = (string)(dr_get($path . 'Alt') ?? '');
  $set = dr_srcset($src);
  return '<img src="/' . h(ltrim($src, '/')) . '"' . ($set !== '' ? ' srcset="' . h($set) . '" sizes="' . h($sizes) . '"' : '')
    . ' alt="' . h($alt) . '"' . ($lazy ? ' loading="lazy"' : '')
    . ' data-cms-img="' . h($path) . '" data-cms-alt="' . h($path . 'Alt') . '"' . $attrs . '>';
}

// Som dr_img(), men bilden (och beskrivningen) hämtas från $fromPath medan redigeringsläget byter bilden på $path.
// Används när ett fält saknar egen bild och en annan sidas bild visas i stället (korten på Boende, 2026-12-02).
function dr_img_from(string $path, string $fromPath, string $attrs = '', bool $lazy = true, string $sizes = '100vw'): string {
  $src = (string)(dr_get($fromPath) ?? '');
  $alt = (string)(dr_get($fromPath . 'Alt') ?? '');
  $set = dr_srcset($src);
  return '<img src="/' . h(ltrim($src, '/')) . '"' . ($set !== '' ? ' srcset="' . h($set) . '" sizes="' . h($sizes) . '"' : '')
    . ' alt="' . h($alt) . '"' . ($lazy ? ' loading="lazy"' : '')
    . ' data-cms-img="' . h($path) . '" data-cms-alt="' . h($path . 'Alt') . '"'
    // Reservbilden: visas igen i redigeringsläget om bytet ångras (fältet blir tomt), server-sync.js i cms-core 1.19.2.
    . ' data-cms-img-fallback="/' . h(ltrim($src, '/')) . '" data-cms-alt-fallback="' . h($alt) . '"' . $attrs . '>';
}

// Bilden högst upp på en sida: pages.<sida>.image, annars första bilden i galleriet (samma val som includes/cabin.php).
// $used = bilder som redan visas (dr_img_key): då väljs nästa bild ur galleriet, så att två kort inte får samma foto
// (Skärgårdsbyn 4 och 3 har samma första bild, i två olika mappar). Finns ingen annan blir det den första ändå.
function dr_page_image_path(string $page, array $used = []): ?string {
  if ($page === '') return null;
  $paths = [];
  if ((string)(dr_get("pages.$page.image") ?? '') !== '') $paths[] = "pages.$page.image";
  foreach ((array)(dr_get("pages.$page.gallery") ?? []) as $i => $g) if ((string)($g['image'] ?? '') !== '') $paths[] = "pages.$page.gallery.$i.image";
  foreach ($paths as $path) if (!in_array(dr_img_key((string)dr_get($path)), $used, true)) return $path;
  return $paths[0] ?? null;
}

// Vad en bild är, för att se om två bilder är samma: filens innehåll om filen finns här, annars adressen.
function dr_img_key(string $src): string {
  $f = __DIR__ . '/../' . ltrim($src, '/');
  return is_file($f) ? 'md5:' . md5_file($f) : $src;
}

// "från 700 kr" på sidans språk (ui.priceFrom med {pris}). Tusental som språket skriver dem: 2 000, 2,000, 2.000.
// $path = priset i innehållet (t.ex. "pages.orlogsbyn.price"): då blir siffran redigerbar i redigeringsläget.
// (Under redigeringen visas siffran utan mellanrum, t.ex. 2000; efter publicering som vanligt.)
// Pris från–till (zonerna och tältplatserna, Andreas 2026-12-05: inga "från"-priser, utan spannet för säsongen).
// Mallen ui.priceRange med {fran} och {till}; siffrorna går att ändra i redigeringsläget.
function dr_price_range(int $fran, int $till, string $pathFran, string $pathTill): string {
  $sep = ['en' => ',', 'de' => '.', 'da' => '.', 'nl' => '.', 'it' => '.', 'es' => '.'][cms_lang()] ?? "\u{00A0}";
  $num = fn(int $n, string $path) => '<span class="price-num"' . dr_attr($path) . '>' . h(number_format($n, 0, ',', $sep)) . '</span>';
  $delar = preg_split('/(\{fran\}|\{till\})/', (string)dr_get('ui.priceRange'), -1, PREG_SPLIT_DELIM_CAPTURE);
  return implode('', array_map(fn($d) => $d === '{fran}' ? $num($fran, $pathFran) : ($d === '{till}' ? $num($till, $pathTill) : h($d)), $delar));
}
// Priset för en zon eller tältplatserna: spannet om båda priserna finns (eller i redigeringsläget, så att de går att fylla i),
// annars "se pris i bokningen".
function dr_zon_pris(array $z, string $path): string {
  $fran = (int)($z['price'] ?? 0); $till = (int)($z['priceTo'] ?? 0);
  if (($fran > 0 && $till > 0) || isset($_GET['edit'])) return dr_price_range($fran, $till, "$path.price", "$path.priceTo");
  return dr_t('ui.priceInBooking');
}
// Priset på ett kort för en sida: 0 för stugorna och rummet (Andreas 2026-12-05: inga "från"-priser på stugorna; gästen ser
// priset för sina datum i kalendern och bokningen), annars pages.<sida>.price.
function dr_kortpris(string $page): int {
  require_once __DIR__ . '/lediga.php';
  return isset(DR_LEDIGA_POOLER[$page]) ? 0 : (int)(dr_get("pages.$page.price") ?? 0);
}

function dr_price(int $price, string $path = ''): string {
  $sep = ['en' => ',', 'de' => '.', 'da' => '.', 'nl' => '.', 'it' => '.', 'es' => '.'][cms_lang()] ?? "\u{00A0}";
  $num = number_format($price, 0, ',', $sep);
  $tpl = (string)dr_get('ui.priceFrom');
  if ($path === '') return h(str_replace('{pris}', $num, $tpl));
  [$before, $after] = array_pad(explode('{pris}', $tpl, 2), 2, '');
  return h($before) . '<span class="price-num"' . dr_attr($path) . '>' . h($num) . '</span>' . h($after);
}

// Sidorna som flyttats från gamla sajten med samma adress: namn → ['path' => 'aktiviteter/sommarprogram', 'parent' => …].
function dr_sidor(): array {
  static $s = null;
  return $s ??= (is_file(__DIR__ . '/sidor.php') ? require __DIR__ . '/sidor.php' : []);
}

// Grupper och företag (grupper.php, Andreas 2026-12-04): en sida där besökaren först väljer vad gruppen är, och sedan bara
// ser det som gäller den. Innehållet ligger kvar i sidorna nedan (pages.<sida>, med översättningar och avsnitt); deras
// gamla adresser skickas till /grupper#<sida> (includes/samlad.php), och dr_url() leder dit.
const DR_GRUPPER = [
  'foretag' => ['konferens', 'event', 'friskvard'],
  'forening' => ['for-forening'],
  'seniorer' => ['seniorlager'],
  'sallskap' => ['paket-erbjudanden'],
];
function dr_samlad(string $page): ?string {
  foreach (DR_GRUPPER as $sidor) if (in_array($page, $sidor, true)) return 'grupper';
  return null;
}
// Andra sidor som samlats på en annan sida, med ankare (Andreas 2026-12-04: bara På plats, Inför ankomst tas bort).
// Innehållet ligger kvar i pages.<sida> och visas där; den gamla adressen skickas vidare (includes/samlad.php).
// Uthyrningen (2026-12-05): kajak, kanot, SUP, trampbåt, vattencykel och cykel är rader på /aktiviteter/uthyrning.
const DR_SAMLAD = ['infor-ankomst' => ['pa-plats', 'ankomst'],
  'kajak' => ['uthyrning', 'kajak'], 'kanot' => ['uthyrning', 'kanot'], 'sup' => ['uthyrning', 'sup'],
  'trampbat' => ['uthyrning', 'trampbat'], 'vattencykel' => ['uthyrning', 'vattencykel'], 'cykel' => ['uthyrning', 'cykel'],
  // Färre sidor steg 1 (Andreas 2026-12-05), dubbletter. Kopior i tools/sparade-sidor/, tools/arkiv/farre-sidor-1.php flyttade det som
  // saknades. Ankaret a-<id> är avsnittets id på målsidan; tomt = sidans topp.
  'information' => ['pa-plats', ''], 'ankomst-pa-dragso' => ['pa-plats', ''], 'stadlista' => ['stadning', ''],
  'kosystem-hogsasong' => ['obokningsbara-platser', 'a-a4623880'], 'avbokning' => ['bokningsregler', 'a-ab8605f0'],
  // Steg 2 (2026-12-05, tools/arkiv/farre-sidor-2.php) och wifi.
  'biljardgolf' => ['aventyrsminigolf', 'a-a159280b'], 'shuffleboard' => ['aventyrsminigolf', 'a-a8002f9f'],
  'returnofgrim' => ['skattjakt', 'a-a12f5eb2'], 'hallbarhet' => ['om-dragso', 'a-a28bbe71'], 'fototavling' => ['om-dragso', 'a-adaf7006'],
  'forsaljare' => ['kontakt', 'mer-1'], 'internet-access-wifi' => ['pa-plats', 'wifi'],
  // Steg 3 (2026-12-05, tools/arkiv/camping-in.php): Camping efter Claude Design.
  'platsstorlekar' => ['camping', 'platsstorlekar'], 'for-eftersasong' => ['camping', 'for-eftersasong']];

// Adress till en sida på samma språk. Sidor som inte är byggda än får "#". Flyttade sidor får sin gamla adress.
// Sidor som samlats på Grupper och företag får /grupper#<sida>.
function dr_url(string $page): string {
  if (($samlad = dr_samlad($page)) && in_array($samlad, dr_pages(), true)) return dr_url($samlad) . '#' . $page;
  if (isset(DR_SAMLAD[$page]) && in_array(DR_SAMLAD[$page][0], dr_pages(), true)) return dr_url(DR_SAMLAD[$page][0]) . (DR_SAMLAD[$page][1] !== '' ? '#' . DR_SAMLAD[$page][1] : '');
  return in_array($page, dr_pages(), true) ? cms_url(dr_sidor()[$page]['path'] ?? $page) : '#';
}

// Menylänken som en sida hör till: den första sidan i sidfotens grupp där sidan står (Fiskebyn → boende,
// Bastuflotte → aktiviteter). Tom sträng om sidan inte står i någon grupp. Används för markeringen i menyn.
function dr_nav_avdelning(string $page): string {
  $page = dr_sidnamn($page);
  if ($page === '') return '';
  // En sida som själv står i menyn är sin egen avdelning (Över dagen står i sidfotens grupp Upplev, men har egen menylänk).
  if (in_array($page, array_column((array)dr_get('nav'), 'page'), true)) return $page;
  foreach ((array)dr_get('footer.groups') as $g) {
    $sidor = array_column((array)($g['items'] ?? []), 'page');
    if (in_array($page, $sidor, true)) return (string)($sidor[0] ?? '');
  }
  return '';
}

// Sidans namn från cms_page(), som för sidor med adress i två led ger adressen ('aktiviteter/aventyrsminigolf').
function dr_sidnamn(string $s): string {
  if ($s === '' || in_array($s, dr_pages(), true)) return $s;
  foreach (dr_sidor() as $namn => $info) if (($info['path'] ?? '') === $s) return (string)$namn;
  return $s;
}

// Föräldern i brödsmulan (Claude Design 2026-12-05: brödsmulorna ska följa sidfoten). Sidor i menyn har ingen. Annars
// sidans förälder i includes/sidor.php om den står i samma grupp i sidfoten (Priser camping → Camping), annars gruppens
// första sida (Restaurang och butik → På plats, Påsklov → Upplev). Sidor utan grupp: föräldern i sidor.php.
// DR_CRUMB_FORALDER går före allt: Bokningsregler står under Före resan i sidfoten, vars första sida är Hitta hit.
const DR_CRUMB_FORALDER = ['bokningsregler' => 'boende'];
function dr_crumb_parent(string $page): string {
  $page = dr_sidnamn($page);
  $finns = fn(string $p) => $p !== '' && $p !== $page && in_array($p, dr_pages(), true);
  if (isset(DR_CRUMB_FORALDER[$page])) return $finns(DR_CRUMB_FORALDER[$page]) ? DR_CRUMB_FORALDER[$page] : '';
  if (in_array($page, array_column((array)dr_get('nav'), 'page'), true)) return '';
  $parent = (string)(dr_sidor()[$page]['parent'] ?? '');
  foreach ((array)dr_get('footer.groups') as $g) {
    $sidor = array_column((array)($g['items'] ?? []), 'page');
    if (!in_array($page, $sidor, true)) continue;
    if (in_array($parent, $sidor, true) && $finns($parent)) return $parent;
    return $finns((string)($sidor[0] ?? '')) ? (string)$sidor[0] : '';
  }
  return $finns($parent) ? $parent : '';
}

// Brödsmulan som HTML: Start / förälder / sidan. $namn = sidans text (redan escapad, t.ex. dr_t("pages.x.title")).
function dr_crumbs(string $page, string $namn): string {
  $out = '<a href="' . h(cms_url('')) . '">' . dr_t('ui.home') . '</a> / ';
  if (($f = dr_crumb_parent($page)) !== '') $out .= '<a href="' . h(dr_url($f)) . '">' . dr_crumb_name($f) . '</a> / ';
  return $out . $namn;
}

function dr_tel(string $phone): string {
  return 'tel:+46' . ltrim((string)preg_replace('/\D+/', '', $phone), '0');
}

// Ersätter {telefon} i en text med telefonnumret.
function dr_fill(string $escaped): string {
  return str_replace('{telefon}', '<a href="' . h(dr_tel((string)dr_get('contact.phone'))) . '">' . dr_t('contact.phone') . '</a>', $escaped);
}

// Rader [[rubrik, värde], …] som definitionslista, t.ex. priser och tider.
function dr_rows(string $path, string $class = 'terms'): string {
  $out = '';
  foreach ((array)dr_get($path) as $i => $r) $out .= '<div>' . dr_text("$path.$i.0", 'dt') . dr_text("$path.$i.1", 'dd') . '</div>';
  return "<dl class=\"$class\">$out</dl>";
}

// Lista med texter ["…", "…"].
function dr_list(string $path, string $class = 'checks'): string {
  $out = '';
  foreach ((array)dr_get($path) as $i => $x) $out .= dr_text("$path.$i", 'li');
  return "<ul class=\"$class\">$out</ul>";
}

// Banners (modulen banners) som är aktiva nu.
function dr_notices(): array {
  $now = time();
  $out = [];
  foreach ((array)dr_get('notices') as $i => $n) {
    if (!is_array($n) || empty($n['enabled']) || trim((string)($n['text'] ?? '')) === '') continue;
    $s = ($n['start'] ?? '') !== '' ? strtotime($n['start']) : false;
    $e = ($n['end'] ?? '') !== '' ? strtotime($n['end']) : false;
    if (($s !== false && $s > $now) || ($e !== false && $e <= $now)) continue;
    $out[$i] = $n;
  }
  return $out;
}

// Öppettiderna (modulen oppettider, cms-core 1.21): ordinarie tider, säsonger och avvikelser. Reglerna för vad som
// gäller en dag ligger i cms/modules/oppettider/tider.php; här står bara texterna på sidans språk och utseendet.
require_once __DIR__ . '/../cms/modules/oppettider/tider.php';

// Dag- och månadsnamn och de fasta rubrikerna på sidans språk.
function dr_hours_sprak(): array {
  $namn = [
    'sv' => ['avvikande' => 'Avvikande öppettider', 'andra' => 'Andra tider under året', 'resten' => 'Resten av året', 'stangt' => 'Stängt för tillfället',
      'dagar' => ['söndag', 'måndag', 'tisdag', 'onsdag', 'torsdag', 'fredag', 'lördag'],
      'man' => ['januari', 'februari', 'mars', 'april', 'maj', 'juni', 'juli', 'augusti', 'september', 'oktober', 'november', 'december']],
    'en' => ['avvikande' => 'Changed opening hours', 'andra' => 'Other times of the year', 'resten' => 'Rest of the year', 'stangt' => 'Temporarily closed',
      'dagar' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
      'man' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']],
    'de' => ['avvikande' => 'Geänderte Öffnungszeiten', 'andra' => 'Andere Zeiten im Jahr', 'resten' => 'Übriges Jahr', 'stangt' => 'Vorübergehend geschlossen',
      'dagar' => ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'],
      'man' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']],
  ];
  return $namn[cms_lang()] ?? $namn['en'];
}

// Innehållet på svenska: dagtexterna ("Måndag–fredag") läses där, eftersom de skrivs på svenska i CMS:et.
function dr_site_sv(): array {
  static $sv = null;
  if (cms_lang() === 'sv') return dr_site();
  return $sv ??= (json_decode((string)@file_get_contents(__DIR__ . '/../data/site.json'), true) ?: dr_site());
}

// "22 juni–16 augusti" (en säsongs period, MM-DD) på sidans språk.
function dr_period(string $from, string $to): string {
  $man = dr_hours_sprak()['man'];
  $f = fn(string $md) => (int)substr($md, 3, 2) . (cms_lang() === 'de' ? '. ' : ' ') . $man[(int)substr($md, 0, 2) - 1];
  return $f($from) . '–' . $f($to);
}

// Grupperna under sökvägen (hours eller hoursSeasons.<i>.groups) som ska visas: [index => grupp].
// $vilka: 'sidfot' = de som visas i sidfoten och på startsidan (valet i Öppettider), 'alla', eller en grupps namn
// (oppet_nyckel, t.ex. bastuflotten) för bara den.
function dr_hours_grupper(string $path, string $vilka = 'sidfot'): array {
  $ut = [];
  foreach ((array)dr_get($path) as $i => $g) {
    if (!is_array($g)) continue;
    if ($vilka === 'sidfot' ? oppet_i_sidfot($g) : ($vilka === 'alla' || oppet_nyckel($g) === $vilka)) $ut[$i] = $g;
  }
  return $ut;
}

// Texten för en stängd grupp: gruppens egen (t.ex. "Öppnar igen i maj") eller "Stängt för tillfället".
function dr_hours_stangt(string $gpath): string {
  return trim((string)dr_get("$gpath.stangtText")) !== '' ? dr_text("$gpath.stangtText") : h(dr_hours_sprak()['stangt']);
}

// Tiderna som gäller i dag: ['path' => 'hours' eller 'hoursSeasons.<i>.groups', 'groups', 'season' => index|null,
// 'titel' => sökväg till säsongens namn, 'period' => "22 juni–16 augusti"], och 'andra': övriga säsonger och de
// ordinarie tiderna (när en säsong gäller), för listan "Andra tider under året".
function dr_hours_now(): array {
  static $ut = null;
  if ($ut !== null) return $ut;
  $site = dr_site();
  $g = oppet_grupper($site, date('Y-m-d'));
  $seasons = array_values((array)($site['hoursSeasons'] ?? []));
  if ($g['season'] !== null) {
    $x = $seasons[$g['season']];
    $g += ['titel' => "hoursSeasons.{$g['season']}.title", 'period' => dr_period($x['from'], $x['to'])];
  }
  $andra = [];
  foreach ($seasons as $i => $x) {
    if ($i !== $g['season']) $andra[] = ['titel' => "hoursSeasons.$i.title", 'period' => dr_period($x['from'], $x['to']), 'path' => "hoursSeasons.$i.groups", 'from' => $x['from']];
  }
  // Ordnade efter när på året de börjar, räknat från i dag.
  $idag = date('m-d');
  usort($andra, fn($a, $b) => [$a['from'] < $idag, $a['from']] <=> [$b['from'] < $idag, $b['from']]);
  if ($g['season'] !== null && !empty($site['hours'])) $andra[] = ['titel' => null, 'period' => dr_hours_sprak()['resten'], 'path' => 'hours'];
  return $ut = $g + ['andra' => $andra];
}

// Avvikande öppettider (hoursExceptions): 'vecka' = publicerade avvikelser med de dagar som ligger i innevarande vecka
// (mån–sön), visas vid öppettiderna; 'banner' = publicerade avvikelser med banner satt, visas överst med bannerText
// eller "<titel>: <dag> <tid>, …". Publicerad = oppet_publicerad() i tider.php.
function dr_hours_exc(): array {
  static $ut = null;
  if ($ut !== null) return $ut;
  ['avvikande' => $rubrik, 'dagar' => $dagar, 'man' => $man] = dr_hours_sprak();
  $dag = function (string $iso, bool $kort) use ($dagar, $man): string {
    $t = strtotime($iso . ' 00:00:00');
    $d = $dagar[(int)date('w', $t)];
    return ($kort ? mb_strtolower(mb_substr($d, 0, 3)) : $d) . ' ' . date('j', $t) . ' ' . ($kort ? mb_substr($man[(int)date('n', $t) - 1], 0, 3) : $man[(int)date('n', $t) - 1]);
  };
  $now = time();
  $mandag = strtotime('monday this week 00:00:00');
  $sondag = $mandag + 7 * 86400;
  $vecka = [];
  $banner = [];
  foreach ((array)dr_get('hoursExceptions') as $i => $x) {
    if (!is_array($x) || !oppet_publicerad($x, $now)) continue;
    $rader = [];
    foreach ($x['days'] as $j => $d) {
      $t = strtotime($d['date'] . ' 00:00:00');
      if ($t >= $mandag && $t < $sondag) $rader[] = ['dag' => $dag($d['date'], false), 'tid' => "hoursExceptions.$i.days.$j.time"];
    }
    if ($rader) $vecka[] = ['titel' => "hoursExceptions.$i.title", 'dagar' => $rader];
    if (!empty($x['banner'])) {
      $text = trim((string)($x['bannerText'] ?? ''));
      $banner[] = $text !== '' ? ['path' => "hoursExceptions.$i.bannerText", 'text' => $text]
        : ['path' => null, 'text' => $x['title'] . ': ' . implode(', ', array_map(fn($d) => $dag($d['date'], true) . ' ' . $d['time'], $x['days']))];
    }
  }
  return $ut = ['rubrik' => $rubrik, 'vecka' => $vecka, 'banner' => $banner];
}

// Dagens tid för receptionen (den första gruppen), för faktarutan på startsidan (facts med "hours": true):
// avvikelsen för i dag, annars säsongens eller de ordinarie tidernas rad för veckodagen.
function dr_hours_today(): string {
  return oppet_idag(dr_site(), dr_site_sv(), time());
}

// Texten i ett avsnitt som HTML: stycken, listor och tabeller. Allt går genom h().
// E-postadresser och telefonnummer i löptext blir länkar (2026-12-02; i flyttade texter stod de som vanlig text).
// Tar emot redan säker (h()) text. Inte i redigeringsläget, där texten ändras som den står.
function dr_link_text(string $safe): string {
  // Länkar som redaktören har lagt in med knappen Länk i CMS:et (cms-core 1.24): [text](mål). Byts mot platshållare
  // medan e-post och telefon letas upp, så att adresserna inuti länkarna inte länkas en gång till.
  $links = [];
  $safe = preg_replace_callback('/\[([^\]
]+)\]\(([^)\s]+)\)/u', function ($m) use (&$links) {
    $href = dr_text_href(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if (!$href) return $m[1];   // okänt mål: bara texten
    $links[] = '<a href="' . h($href[0]) . '"' . ($href[1] ? ' target="_blank" rel="noopener"' : '') . '>' . $m[1] . '</a>';
    return "" . (count($links) - 1) . "";
  }, $safe);
  $back = fn(string $s) => preg_replace_callback('/(\d+)/', fn($m) => $links[(int)$m[1]], $s);
  if (isset($_GET['edit'])) return $back($safe);
  $safe = preg_replace('/(?<![\w.@\/-])([\w.+-]+@[\w-]+(?:\.[\w-]+)+)(?![\w@])/u', '<a href="mailto:$1">$1</a>', $safe);
  // Inte efter ett kolon eller en siffra (klockslag som 08:00-1700) och minst 8 siffror, annars är det inget nummer.
  return $back(preg_replace_callback('/(?<![\w+\/.:-])((?:\+46\s?|0)\d{1,3}(?:(?:\s?[-–]\s?|\s)?\d{2,3}){2,3})(?![\w:-])/u',
    fn($m) => strlen((string)preg_replace('/\D+/', '', $m[1])) < 8 ? $m[1]
      : '<a href="' . h(str_starts_with($m[1], '+') ? 'tel:+' . preg_replace('/\D+/', '', $m[1]) : dr_tel($m[1])) . '">' . $m[1] . '</a>', $safe));
}

// Målet för en länk i texten ([text](mål), cms-core 1.24) och för knapparna i ett knappavsnitt (modulen block, 1.25):
// [adress, ny flik] eller null om målet inte är en länk.
// En sida på sajten (restaurang-butik, #/restaurang-butik eller /) får adressen på sidans språk.
function dr_text_href(string $t): ?array {
  if (preg_match('#^https?://[^\s"<>]+$#', $t)) return [$t, true];
  if (preg_match('/^(mailto:[^\s"<>]+|tel:[\d+\-]+)$/', $t)) return [$t, false];
  if ($t === '/') return [cms_url(''), false];
  $page = preg_replace('#^\#/#', '', $t);
  if (preg_match('/^[a-z0-9-]+$/', $page) && in_array($page, dr_pages(), true)) return [dr_url($page), false];
  return null;
}

function dr_body_html(string $text): string {
  $text = dr_pask_text($text);
  $out = '';
  foreach (preg_split('/\n{2,}/', trim($text)) as $block) {
    $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn($l) => $l !== ''));
    if (!$lines) continue;
    // Tabellrader (" | ") i samma stycke som vanlig text: dela stycket, så att tabellen blir en tabell och texten
    // före och efter blir stycken (2026-12-03, t.ex. en mening direkt under pristabellen på Obokningsbara platser).
    $isRow = fn($l) => str_contains($l, ' | ');
    $rows = count(array_filter($lines, $isRow));
    if ($rows >= 2 && $rows < count($lines)) {
      $parts = []; $cur = []; $curRow = null;
      foreach ($lines as $l) {
        if ($curRow !== null && $isRow($l) !== $curRow) { $parts[] = implode("\n", $cur); $cur = []; }
        $cur[] = $l; $curRow = $isRow($l);
      }
      $parts[] = implode("\n", $cur);
      $out .= dr_body_html(implode("\n\n", $parts));
      continue;
    }
    if (count(array_filter($lines, fn($l) => str_starts_with($l, '• '))) === count($lines)) {
      $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . dr_link_text(h(substr($l, strlen('• ')))) . '</li>', $lines)) . '</ul>';
    } elseif (count($lines) >= 2 && count(array_filter($lines, fn($l) => str_contains($l, ' | '))) === count($lines)) {
      $out .= '<div class="tabell"><table>';
      foreach ($lines as $i => $l) {
        $tag = $i === 0 && count($lines) > 2 && !preg_match('/\d{1,2}[:.]\d{2}/', $l) ? 'th' : 'td';   // rubrikrad, men inte en rad med klockslag
        // Tidtabellerna (Skärgårdstrafiken): raderna där båten går från Dragsö i fetstil (Andreas 2026-12-04), på alla
        // språk och utan märkning, så att de följer med när tabellerna byts. Första rutan börjar med Dragsö och raden har klockslag.
        $franDragso = $tag === 'td' && str_starts_with($l, 'Dragsö') && preg_match('/\d{1,2}[:.]\d{2}/', $l);
        $out .= '<tr' . ($franDragso ? ' class="fran-dragso"' : '') . '>' . implode('', array_map(fn($cell) => "<$tag>" . dr_link_text(h(trim($cell))) . "</$tag>", explode(' | ', $l))) . '</tr>';
      }
      $out .= '</table></div>';
    } else {
      $out .= '<p>' . implode('<br>', array_map(fn($l) => dr_link_text(h($l)), $lines)) . '</p>';
    }
  }
  return $out;
}

// Länkar: 'boka' = boka-sidan, en sida på sajten, en fil (assets/…) eller en adress utanför.
function dr_link_href(string $href): array {
  if ($href === 'boka') return [dr_url('boka'), false];
  if (str_starts_with($href, 'http')) return [$href, true];
  if (str_starts_with($href, 'assets/')) return ['/' . $href, true];
  return [dr_url($href), false];
}

// Adress till en egen CSS-/JS-fil med filens ändringstid (?v=…), så att webbläsare och mobiler hämtar den nya
// versionen direkt efter en uppladdning i stället för att visa den gamla från cachen.
function dr_asset(string $path): string {
  $t = @filemtime(__DIR__ . '/..' . $path);
  return $path . ($t ? '?v=' . $t : '');
}

// Högtider i menyn (modulen hogtider, cms-core 1.22): jul, påsk, Halloweek … under sin period varje år. Andreas
// ställer in dem i CMS:et (Mer → Högtider); reglerna ligger i cms/modules/hogtider/visas.php. Saknas "hogtider" i
// innehållet (före flytten) gäller DR_HOGTIDER, som är det som stod här förut. ?hogtid=<id> visar en högtid i menyn
// när som helst, för att se hur det ser ut (?jul och ?halloweek som förut).
require_once __DIR__ . '/../cms/modules/hogtider/visas.php';
const DR_HOGTIDER = [
  ['id' => 'jul', 'namn' => 'Jul & nyår', 'ikon' => '🎄', 'sida' => 'jul-nyar', 'url' => '', 'typ' => 'datum', 'from' => '11-01', 'to' => '12-31', 'fore' => 0, 'efter' => 0, 'aktiv' => true],
  ['id' => 'halloweek', 'namn' => 'Halloweek', 'ikon' => '🎃', 'sida' => '', 'url' => 'https://halloweek.se/', 'typ' => 'datum', 'from' => '09-01', 'to' => '11-07', 'fore' => 0, 'efter' => 0, 'aktiv' => true],
];
function dr_hogtider_site(): array {
  $site = dr_site();
  return isset($site['hogtider']) ? $site : ['hogtider' => DR_HOGTIDER];
}

// Högtiderna i menyn just nu: [['id', 'namn', 'ikon', 'href', 'extern', 'sida']].
function dr_hogtider_meny(): array {
  $site = dr_hogtider_site();
  $visa = array_filter([$_GET['hogtid'] ?? null, isset($_GET['jul']) ? 'jul' : null, isset($_GET['halloweek']) ? 'halloweek' : null]);
  $nu = array_column(hogtider_nu($site, date('Y-m-d')), 'id');
  $ut = [];
  foreach (array_values($site['hogtider']) as $i => $h) {
    if (!is_array($h) || (!in_array($h['id'], $nu, true) && !in_array($h['id'], $visa, true))) continue;
    // Namnet ändras på sidan Högtider i CMS:et, inte i menyn (därför inget data-cms).
    $ut[] = ['id' => $h['id'], 'namn' => (string)$h['namn'],
      'ikon' => (string)$h['ikon'], 'href' => $h['url'] !== '' ? $h['url'] : dr_url($h['sida']), 'extern' => $h['url'] !== '', 'sida' => $h['sida']];
  }
  return $ut;
}

// Sidan hör till en högtid som inte gäller nu: texten "… Välkommen tillbaka 1 november!" på sidans språk, annars null.
function dr_hogtid_utanfor(string $page): ?string {
  $site = dr_hogtider_site();
  $x = hogtid_for_sida($site, $page);
  if (!$x || hogtid_galler($x['hogtid'], date('Y-m-d'))) return null;
  $n = hogtid_nasta($x['hogtid'], date('Y-m-d'));
  if (!$n) return null;
  $man = dr_hours_sprak()['man'];
  $t = strtotime($n[0]);
  $datum = date('j', $t) . (cms_lang() === 'de' ? '. ' : ' ') . $man[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
  $mall = ['sv' => '{namn} är slut för den här gången. Välkommen tillbaka {datum}!',
    'en' => "That's it for {namn} this time. Welcome back on {datum}!",
    'de' => "Das war's mit {namn} für dieses Mal. Willkommen zurück am {datum}!"];
  return strtr($mall[cms_lang()] ?? $mall['en'], ['{namn}' => (string)$x['hogtid']['namn'], '{datum}' => $datum]);
}

// Påskens datum i texten (2026-12-04), så att Påsklov inte behöver skrivas om varje år:
//   {pask}    skärtorsdag–annandag påsk med år: "25–29 mars 2027", "25–29 March 2027", "25.–29. März 2027"
//   {pask-3}  en dag räknat från påskdagen: {pask-3} skärtorsdag, {pask+0} påskdagen, {pask+1} annandagen ("25 mars")
//   {paskar}  året
// Gäller påsken i år till och med annandagen, sedan nästa års. Inte i redigeringsläget, där platshållarna står kvar.
// ?pask=2027 visar ett annat år (inte skarpt).
function dr_pask_text(string $s): string {
  if (str_contains($s, '{midsommar}') && !isset($_GET['edit'])) $s = str_replace('{midsommar}', dr_midsommar_text(), $s);
  if (!str_contains($s, '{pask') || isset($_GET['edit'])) return $s;
  $y = (int)date('Y');
  if (!dr_is_live() && preg_match('/^20\d\d$/', (string)($_GET['pask'] ?? ''))) $y = (int)$_GET['pask'];
  $pd = new DateTimeImmutable(hogtid_paskdag($y));
  if (!isset($_GET['pask']) && date('Y-m-d') > $pd->modify('+1 day')->format('Y-m-d')) $pd = new DateTimeImmutable(hogtid_paskdag($y + 1));
  $man = dr_hours_sprak()['man'];
  $de = cms_lang() === 'de';
  $dag = fn(DateTimeImmutable $d) => $d->format('j') . ($de ? '. ' : ' ') . $man[(int)$d->format('n') - 1];
  // Två dagar i samma månad ({pask-2}–{pask+0}) skrivs ihop: "26–28 mars", "26.–28. März".
  $s = preg_replace_callback('/\{pask([+-]\d{1,2})\}–\{pask([+-]\d{1,2})\}/', function ($m) use ($pd, $dag, $de) {
    [$f, $t] = [$pd->modify($m[1] . ' days'), $pd->modify($m[2] . ' days')];
    return $f->format('n') === $t->format('n') ? $f->format('j') . ($de ? '.' : '') . '–' . $dag($t) : $dag($f) . '–' . $dag($t);
  }, $s);
  return preg_replace_callback('/\{pask(?:([+-]\d{1,2})|(ar))?\}/', function ($m) use ($pd, $dag, $de) {
    if (($m[2] ?? '') === 'ar') return $pd->format('Y');
    if (($m[1] ?? '') !== '') return $dag($pd->modify($m[1] . ' days'));
    [$f, $t] = [$pd->modify('-3 days'), $pd->modify('+1 day')];
    return ($f->format('n') === $t->format('n') ? $f->format('j') . ($de ? '.' : '') : $dag($f)) . '–' . $dag($t) . ' ' . $t->format('Y');
  }, $s);
}

// {midsommar} (2026-12-05): midsommarafton–midsommardagen med år, "25–26 juni 2027" (afton = fredagen 19–25 juni).
// Efter midsommardagen visas nästa år. Används i listan "Under året" (startsidan och Upplev).
function dr_midsommar_text(): string {
  $afton = function (int $y): DateTimeImmutable {
    $d = new DateTimeImmutable("$y-06-19");
    return $d->modify('+' . ((5 - (int)$d->format('N') + 7) % 7) . ' days');
  };
  $y = (int)date('Y');
  $a = $afton($y);
  if (date('Y-m-d') > $a->modify('+1 day')->format('Y-m-d')) $a = $afton($y + 1);
  $dag = $a->modify('+1 day');
  $man = dr_hours_sprak()['man'];
  $de = cms_lang() === 'de';
  return $a->format('j') . ($de ? '.' : '') . '–' . $dag->format('j') . ($de ? '. ' : ' ') . $man[(int)$dag->format('n') - 1] . ' ' . $dag->format('Y');
}

// Sidor som inte ska synas i Google eller i sitemap (t.ex. felanmälan, som man når via QR-koder).
const DR_HIDDEN_PAGES = ['felanmalan', 'karta-labb', 'baddsoffa'];   // baddsoffa: bara via QR-koden icj1 i stugorna (2026-12-05)

// Fakta om campingen till Google (schema.org, JSON-LD) på startsidan: namn, adress, telefon, läge, stjärnor och
// receptionens öppettider. Allt utom läget och stjärnorna kommer från innehållet, så det följer med när Andreas
// ändrar telefonnummer eller öppettider. Öppettider som inte går att läsa (t.ex. "Stängt" eller fritext) hoppas över.
const DR_GEO = ['lat' => 56.17593, 'lng' => 15.56833];   // mitt på campingen (områdeskartans hörn)
function dr_jsonld(): string {
  $c = (array)dr_get('contact');
  $site = rtrim(config()['site_url'], '/');
  [$street, $city] = array_pad(array_map('trim', explode("\n", (string)($c['address'] ?? ''))), 2, '');
  $zip = preg_match('/^(\d{3}\s?\d{2})\s+(.+)$/u', $city, $m) ? $m[1] : '';
  $town = $m[2] ?? $city;
  $order = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
  $idx = array_flip(array_map('mb_strtolower', $order)) + array_flip(['måndag', 'tisdag', 'onsdag', 'torsdag', 'fredag', 'lördag', 'söndag'])
    + array_flip(['montag', 'dienstag', 'mittwoch', 'donnerstag', 'freitag', 'samstag', 'sonntag']);
  $hours = [];
  // Receptionen (den första gruppen) i de ordinarie tiderna och i varje säsong, som då får validFrom/validThrough för
  // nästa gång säsongen infaller (pågår den nu: den här gången).
  $listor = [[(array)(dr_get('hours.0.rows') ?? []), []]];
  foreach ((array)(dr_get('hoursSeasons') ?? []) as $x) {
    $y = (int)date('Y');
    $slut = fn(int $y) => ($x['from'] <= $x['to'] ? $y : $y + 1) . '-' . $x['to'];
    if ($slut($y) < date('Y-m-d')) $y++;
    if ($x['from'] > $x['to'] && date('m-d') <= $x['to']) $y--;   // över nyår och vi är i januari-delen
    $listor[] = [(array)($x['groups'][0]['rows'] ?? []), ['validFrom' => "$y-{$x['from']}", 'validThrough' => $slut($y)]];
  }
  foreach ($listor as [$rows, $valid]) foreach ($rows as $row) {
    [$d, $t] = [mb_strtolower(trim((string)($row[0] ?? ''))), trim((string)($row[1] ?? ''))];
    if (!preg_match('/^(\d{1,2})[:.](\d{2})\s*[–-]\s*(\d{1,2})[:.](\d{2})$/u', $t, $tm)) continue;
    if (preg_match('/^(alla dagar|dagligen|every day|daily|täglich)$/u', $d)) $d = 'måndag–söndag';
    $parts = preg_split('/\s*[–-]\s*/u', $d);
    $from = $idx[$parts[0]] ?? null; $to = $idx[$parts[1] ?? $parts[0]] ?? null;
    if ($from === null || $to === null || $to < $from) continue;
    $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_slice($order, $from, $to - $from + 1),
      'opens' => sprintf('%02d:%s', $tm[1], $tm[2]), 'closes' => sprintf('%02d:%s', $tm[3], $tm[4])] + $valid;
  }
  $data = array_filter([
    '@context' => 'https://schema.org', '@type' => 'Campground', '@id' => "$site/#camping",
    'name' => (string)($c['name'] ?? ''), 'url' => "$site/", 'image' => "$site/assets/img/hero-on.jpg",
    'telephone' => '+46' . ltrim((string)preg_replace('/\D+/', '', (string)($c['phone'] ?? '')), '0'), 'email' => (string)($c['email'] ?? ''),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $street, 'postalCode' => $zip, 'addressLocality' => $town, 'addressCountry' => 'SE'],
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => DR_GEO['lat'], 'longitude' => DR_GEO['lng']],
    'starRating' => ['@type' => 'Rating', 'ratingValue' => 4],
    'openingHoursSpecification' => $hours,
    'description' => (string)(dr_get('pages.start.summary') ?? ''),
  ], fn($v) => $v !== '' && $v !== []);
  return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n";
}

// <head> på alla sidor. $titlePath och $summaryPath pekar på sidans titel och beskrivning i innehållet. En sida
// utan egen text i innehållet (t.ex. felanmälan, där texten finns i formuläret) skickar med texterna direkt.
// $seoPath (t.ex. "pages.kajak.seoTitle"): egen Google-titel. Finns fältet blir titeln och beskrivningen redigerbara
// med knappen Google i redigeringsläget (cms-core 1.12).
function dr_head(string $titlePath, string $summaryPath, ?string $titleText = null, ?string $summaryText = null, ?string $seoPath = null): void {
  $title = $titleText ?? (string)dr_get($titlePath);
  $summary = $summaryText ?? (string)dr_get($summaryPath);
  $name = (string)dr_get('contact.name');
  $seo = $seoPath !== null && is_string(dr_get($seoPath)) ? trim((string)dr_get($seoPath)) : null;
  $full = $seo !== null && $seo !== '' ? $seo : (str_contains($title, 'Dragsö') ? $title : "$title – $name");
  $canonical = rtrim(config()['site_url'], '/') . cms_url();
  ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="<?= h(dr_asset('/assets/img/ikon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= h(dr_asset('/assets/img/ikon-180.png')) ?>">
<link rel="manifest" href="/assets/site.webmanifest">
<title<?= $seo !== null ? dr_attr($seoPath) : '' ?>><?= h($full) ?></title>
<?php if (!dr_is_live() || in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? ''), '.php'), DR_HIDDEN_PAGES, true)): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="description" content="<?= h($summary) ?>"<?= $seo !== null ? dr_attr($summaryPath) : '' ?>>
<link rel="canonical" href="<?= h($canonical) ?>">
<?= cms_hreflang() ?>
<meta property="og:title" content="<?= h($full) ?>">
<meta property="og:description" content="<?= h($summary) ?>">
<meta property="og:image" content="<?= h(rtrim(config()['site_url'], '/') . '/assets/img/hero-on.jpg') ?>">
<link rel="stylesheet" href="<?= h(dr_asset('/assets/fonts/fonts.css')) ?>">
<link rel="stylesheet" href="<?= h(dr_asset('/assets/css/site.css')) ?>">
<script defer src="/cms/stat.js"></script>
<?php if (basename((string)($_SERVER['SCRIPT_NAME'] ?? ''), '.php') === 'index') echo dr_jsonld(); ?>
<script>if (/[?&]edit\b/.test(location.search)) { for (const f of ['cms/server-sync.js', 'cms/editor.js']) { const s = document.createElement('script'); s.src = '/' + f; s.async = false; document.head.appendChild(s); } }</script>
<?php
}
