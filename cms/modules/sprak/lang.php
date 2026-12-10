<?php
// Språk på webbplatser som ritas med PHP (modulen sprak). Läs in den överst på varje sida:
//
//   require __DIR__ . '/cms/modules/sprak/lang.php';
//   $site = cms_site();             // innehållet på sidans språk: site.json eller data/site.<kod>.json
//   cms_lang()                      // språket i adressen ("en" för /en/camping), annars huvudspråket
//   cms_url('camping')              // "/camping" på huvudspråket, "/en/camping" på engelska; '' = startsidan
//   cms_url('camping', 'de')        // samma sida på ett annat språk
//   cms_hreflang()                  // <link rel="alternate" hreflang=…> för sidan på alla språk som visas
//   cms_languages()                 // [{ code, name, main?, url, current }] för en språkväljare
//   cms_edit_user()                 // den inloggade redaktören i redigeringsläget (?edit), annars null
//
// I redigeringsläget visar cms_site() utkastet (sparat men inte publicerat, 1.25) för den som är inloggad, så att
// sidan ritas som den kommer att se ut. Besökarna ser alltid det publicerade.
//
// Adresserna: webbplatsens .htaccess skickar /en/camping till camping.php?lang=en och /en/ till index.php?lang=en
// (se README). Sidans namn är filnamnet utan .php, och index.php är startsidan.
// Ett dolt eller okänt språk skickas vidare till samma sida på huvudspråket. Redigeringsläget (?edit) fungerar på alla
// språk som är tillagda (2.5): på ett översatt språk ändras översättningarna, och sidan ritas med de publicerade.
declare(strict_types=1);
require_once __DIR__ . '/../../lib.php';

function cms_main_lang(): string {
  return (string)config()['language'];
}

// Huvudspråket och de språk som visas på webbplatsen (data/languages.json, skrivs av modulen).
function cms_languages_all(): array {
  static $l = null;
  if ($l !== null) return $l;
  $f = ROOT . '/data/languages.json';
  $l = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
  if (!$l) $l = [['code' => cms_main_lang(), 'name' => cms_main_lang(), 'main' => true]];
  return $l;
}

// Sidan som körs: "camping" för camping.php, '' för index.php. En sida med en adress i flera led (t.ex. en gammal
// adress som ska behållas, /aktiviteter/sommarprogram) sätter define('CMS_PAGE', 'aktiviteter/sommarprogram') innan
// något skrivs ut; då bygger cms_url(), hreflang och språkväljaren på den adressen (1.17.1).
function cms_page(): string {
  if (defined('CMS_PAGE')) return (string)CMS_PAGE;
  $p = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''), '.php');
  return $p === 'index' ? '' : $p;
}

function cms_lang(): string {
  static $lang = null;
  if ($lang !== null) return $lang;
  $main = cms_main_lang();
  $want = is_string($_GET['lang'] ?? null) ? $_GET['lang'] : '';
  if ($want === '' || $want === $main) return $lang = $main;
  $known = in_array($want, array_column(cms_languages_all(), 'code'), true);
  // Redigeringsläget på ett översatt språk (2.5): också språk som inte visas än, för den som är inloggad.
  if (!$known && isset($_GET['edit']) && cms_edit_user() !== null)
    $known = in_array($want, array_column(json_decode((string)@file_get_contents(STORAGE_DIR . '/i18n/languages.json'), true) ?: [], 'code'), true);
  // /du, /sb: två bokstäver som inte är ett språk men en spårlänk (modulen statistik, 2.5.1) går till l.php.
  if (!$known && cms_page() === '' && isset(modules()['statistik']) && stat_find_link(strtolower($want)) !== null) {
    $_GET['s'] = $want;
    require __DIR__ . '/../../l.php';
    exit;
  }
  if (!$known) {
    $q = $_GET;
    unset($q['lang']);
    header('Location: ' . cms_url(cms_page(), $main) . ($q ? '?' . http_build_query($q) : ''), true, 302);
    exit;
  }
  return $lang = $want;
}

function cms_url(?string $page = null, ?string $lang = null): string {
  $page ??= cms_page();
  $lang ??= cms_lang();
  return ($lang === cms_main_lang() ? '' : '/' . $lang) . '/' . $page;
}

// Innehållet på sidans språk. Saknas språkfilen (t.ex. precis efter att språket dolts) används huvudspråket.
function cms_site(): array {
  static $s = null;
  if ($s !== null) return $s;
  $lang = cms_lang();
  $f = $lang === cms_main_lang() ? SITE_JSON : ROOT . "/data/site.$lang.json";
  if (!is_file($f)) $f = SITE_JSON;
  require_once __DIR__ . '/../../standard.php';
  $s = cms_with_defaults(json_decode((string)file_get_contents($f), true, 512, JSON_THROW_ON_ERROR));
  if ($lang === cms_main_lang() && cms_edit_user() !== null) {
    $s = draft_site($s);
    if (!headers_sent()) header('Cache-Control: no-store');
  }
  return $s;
}

// Redaktören som är inloggad, i redigeringsläget (?edit). Sessionen läses bara när adressen har ?edit och
// webbläsaren har CMS:ets kaka, så att besökare inte får någon. Läses när filen laddas (före sidans första utskrift).
function cms_edit_user(): ?string {
  static $u = false;
  if ($u !== false) return $u;
  $u = null;
  if (!isset($_GET['edit']) || !login_cookie_present() || headers_sent()) return $u;
  start_session();
  $u = current_user();
  session_write_close();
  return $u;
}

function cms_languages(): array {
  return array_map(fn($l) => $l + ['url' => cms_url(null, $l['code']), 'current' => $l['code'] === cms_lang()], cms_languages_all());
}

// Länkar till sidan på alla språk som visas, och x-default = huvudspråket. Tomt om det bara finns ett språk.
function cms_hreflang(): string {
  $all = cms_languages_all();
  if (count($all) < 2) return '';
  $base = rtrim(config()['site_url'], '/');
  $out = '';
  foreach ($all as $l) $out .= '<link rel="alternate" hreflang="' . h($l['code']) . '" href="' . h($base . cms_url(null, $l['code'])) . "\">\n";
  return $out . '<link rel="alternate" hreflang="x-default" href="' . h($base . cms_url(null, cms_main_lang())) . "\">\n";
}

if (isset($_GET['edit'])) cms_edit_user();
