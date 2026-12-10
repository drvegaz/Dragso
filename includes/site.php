<?php
// Gemensamt för Dragsös sidor. Innehållet ligger i data/site.json (redigeras med cms-core, ?edit) och
// översättningarna i data/site.<kod>.json (modulen sprak). Varje sida börjar med:
//   require __DIR__ . '/includes/site.php';
// och använder sedan dr_text(), dr_img() osv. Allt som skrivs ut ur innehållet går genom h().
declare(strict_types=1);

require_once __DIR__ . '/../cms/modules/sprak/lang.php';

// Delarna (2026-12-05 uppdelat efter ansvar; samma funktionsnamn som förut):
require_once __DIR__ . '/site/adresser.php';     // bokningen, dr_url, sammanslagna sidor, meny och brödsmulor
require_once __DIR__ . '/site/bilder.php';       // dr_img, srcset, sidans bild
require_once __DIR__ . '/site/priser.php';       // dr_price och spannen
require_once __DIR__ . '/site/oppettider.php';   // dr_hours_*
require_once __DIR__ . '/site/text.php';         // dr_body_html, länkar i text, påsk och midsommar
require_once __DIR__ . '/site/hogtider.php';     // högtiderna i menyn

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

// data-cms-attribut, så att texten går att ändra i redigeringsläget.
function dr_attr(string $path, bool $multi = false): string {
  return ' data-cms="' . h($path) . '"' . ($multi ? ' data-cms-multiline' : '');
}

// Länkmål som redaktören kan byta (cms-core 1.32, page_keys): data-cms-page på länken, knappen 🔗 i redigeringsläget.
// Tom sträng när fältet är tomt (t.ex. ett kort som går till Boka eller en extern adress).
function dr_page_attr(string $path): string {
  return is_string(dr_get($path)) && dr_get($path) !== '' ? ' data-cms-page="' . h($path) . '"' : '';
}

// Ett element med redigerbar text: dr_text('pages.start.hero.title', 'h1').
function dr_text(string $path, string $tag = 'span', string $attrs = '', bool $multi = false): string {
  return "<$tag$attrs" . dr_attr($path, $multi) . '>' . dr_t($path, $multi) . "</$tag>";
}

function dr_ui(string $key, string $tag = 'span', string $attrs = ''): string {
  return dr_text("ui.$key", $tag, $attrs);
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

// Adress till en egen CSS-/JS-fil med filens ändringstid (?v=…), så att webbläsare och mobiler hämtar den nya
// versionen direkt efter en uppladdning i stället för att visa den gamla från cachen.
function dr_asset(string $path): string {
  $t = @filemtime(__DIR__ . '/..' . $path);
  return $path . ($t ? '?v=' . $t : '');
}

// Sidor som inte ska synas i Google eller i sitemap (t.ex. felanmälan, som man når via QR-koder).
// Sidor som bara finns på de andra språken (Andreas 2026-12-10: Betala faktura är bara för utländska gäster). Den svenska
// adressen skickas till engelska (sidfilen), och sidan står inte på svenska i sitemap, hreflang eller sökningen.
const DR_UTAN_HUVUDSPRAK = ['betala'];
const DR_HIDDEN_PAGES = ['felanmalan', 'karta-labb', 'baddsoffa', 'sok'];   // sok: sökresultaten (Mattias 2026-12-06)   // baddsoffa: bara via QR-koden icj1 i stugorna (2026-12-05)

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
// cms_hreflang() utan huvudspråket för sidorna i DR_UTAN_HUVUDSPRAK (x-default blir engelska).
function dr_hreflang(): string {
  $out = cms_hreflang();
  if (!in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? ''), '.php'), DR_UTAN_HUVUDSPRAK, true)) return $out;
  $base = rtrim(config()['site_url'], '/');
  $out = preg_replace('#<link rel="alternate" hreflang="' . preg_quote(cms_main_lang(), '#') . '"[^>]*>\n#', '', $out);
  return preg_replace('#(hreflang="x-default" href=")[^"]*#', '$1' . h($base . cms_url(null, 'en')), $out);
}

function dr_head(string $titlePath, string $summaryPath, ?string $titleText = null, ?string $summaryText = null, ?string $seoPath = null): void {
  $title = $titleText ?? (string)dr_get($titlePath);
  $summary = $summaryText ?? (string)dr_get($summaryPath);
  $name = (string)dr_get('contact.name');
  $seo = $seoPath !== null && is_string(dr_get($seoPath)) ? trim((string)dr_get($seoPath)) : null;
  // Sajtens namn efter titeln, utom när titeln redan nämner Dragsö som eget ord ("Dragsöstugan" får namnet, 2026-12-08).
  $full = $seo !== null && $seo !== '' ? $seo : (preg_match('/(?<!\p{L})Dragsö(?!\p{L})/u', $title) ? $title : "$title – $name");
  $canonical = rtrim(config()['site_url'], '/') . cms_url();
  ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#035a92"><?php /* mobilens adressfält i menyns färg (2026-12-08) */ ?>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="<?= h(dr_asset('/assets/img/ikon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= h(dr_asset('/assets/img/ikon-180.png')) ?>">
<link rel="manifest" href="/assets/site.webmanifest">
<title<?= $seo !== null ? dr_attr($seoPath) : '' ?>><?= h($full) ?></title>
<?php if (!dr_is_live() || in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? ''), '.php'), DR_HIDDEN_PAGES, true)): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="description" content="<?= h($summary) ?>"<?= $seo !== null ? dr_attr($summaryPath) : '' ?>>
<link rel="canonical" href="<?= h($canonical) ?>">
<?= dr_hreflang() ?>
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
