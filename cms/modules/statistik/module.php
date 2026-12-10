<?php
// Modulen "statistik": besöksstatistik utan kakor, och spårlänkar (korta länkar som räknar klicken).
//
// Webbplatsen lägger in räknaren på sina sidor: <script defer src="/cms/stat.js"></script>. Den skickar sidans adress,
// varifrån besökaren kom och skärmbredden hit (cms/api.php?action=stat). Klick på element med data-stat="Boka" räknas
// som händelser. Inget sparas i besökarens webbläsare.
//
// Besökare räknas per dygn med en anonym kod: sha256 av dygnets slumpvärde + IP-adress + webbläsare. Slumpvärdet byts
// och raderas vid midnatt, så koden går inte att föra tillbaka till en person och samma person kan inte följas mellan
// dagar. Bara summor sparas: storage/statistik/<år-månad>.json, en post per dag:
//   v = sidvisningar, u = besökare, p = sidvisningar per sida, r = besökare per källa (värd, "" = direkt eller okänd),
//   d = besökare per enhet (mobil, surfplatta, dator), e = händelser per namn, l = klick per spårlänk.
// storage/statistik/dag.json har dagens slumpvärde och koder (bara för att räkna unika besökare) och skrivs över nästa dag.
//
// Spårlänkar: storage/statistik/lankar.json, [{ slug, target, name }]. https://webbplatsen/<slug> → cms/l.php?s=<slug>
// (en RewriteRule i webbplatsens .htaccess), som räknar klicket och skickar vidare. Namn med två bokstäver fångas ofta av
// webbplatsens språkregel (/du → index.php?lang=du); då lämnar modulen sprak dem till l.php (cms_lang()).

const STAT_DIR = STORAGE_DIR . '/statistik';
const STAT_LINKS = STAT_DIR . '/lankar.json';
const STAT_LINKS_MAX = 100;
const STAT_KEYS_MAX = 300;        // olika sidor/källor per dag, resten blir "(övriga)"
const STAT_VIEWS_PER_VISITOR = 500;
const STAT_BOTS = '/bot|crawl|spider|slurp|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|java\/|go-http|facebookexternalhit|embedly|whatsapp|telegram|discord|skype/i';

function stat_read(string $file, $default) {
  return is_file($file) ? (json_decode((string)file_get_contents($file), true) ?? $default) : $default;
}

// Ändra statistiken med ensamrätt (två besök samtidigt ska inte skriva över varandra). $fn(&$month, &$day, $date).
function stat_update(callable $fn): void {
  if (!is_dir(STAT_DIR)) mkdir(STAT_DIR, 0775, true);
  $fp = fopen(STAT_DIR . '/lock', 'c');
  if (!$fp || !flock($fp, LOCK_EX)) return;
  try {
    $date = date('Y-m-d');
    $file = STAT_DIR . '/' . substr($date, 0, 7) . '.json';
    $month = stat_read($file, []);
    $day = stat_read(STAT_DIR . '/dag.json', []);
    if (($day['date'] ?? '') !== $date) $day = ['date' => $date, 'salt' => bin2hex(random_bytes(16)), 'seen' => []];
    $month[$date] ??= ['v' => 0, 'u' => 0, 'p' => [], 'r' => [], 'd' => [], 'e' => [], 'l' => []];
    $fn($month[$date], $day);
    atomic_write($file, json_encode($month, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    atomic_write(STAT_DIR . '/dag.json', json_encode($day));
  } finally {
    flock($fp, LOCK_UN);
    fclose($fp);
  }
}

function stat_bump(array &$map, string $key, int $n = 1): void {
  if (!isset($map[$key]) && count($map) >= STAT_KEYS_MAX) $key = '(övriga)';
  $map[$key] = ($map[$key] ?? 0) + $n;
}

function stat_visitor(array $day): string {
  return substr(hash('sha256', $day['salt'] . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
}

function stat_is_bot(): bool {
  $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
  return $ua === '' || preg_match(STAT_BOTS, $ua) === 1;
}

// Källan: värden i referrer, utan www. Egna sidor och tomt = "" (direkt eller okänd).
function stat_source(string $ref): string {
  $host = strtolower((string)parse_url($ref, PHP_URL_HOST));
  $own = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
  $strip = fn($h) => preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $h);
  if ($host === '' || $strip($host) === $strip(preg_replace('/:\d+$/', '', $own))) return '';
  return mb_substr($strip($host), 0, 80);
}

function stat_device(int $w): string {
  return $w <= 0 ? 'okänd' : ($w < 700 ? 'mobil' : ($w < 1100 ? 'surfplatta' : 'dator'));
}

function stat_hit(array $in): void {
  if (stat_is_bot()) return;
  $path = (string)($in['p'] ?? '');
  if (!preg_match('~^/[^\s<>"]{0,200}$~u', $path)) return;
  $type = $in['t'] ?? '';
  stat_update(function (array &$d, array &$day) use ($in, $path, $type) {
    $id = stat_visitor($day);
    $n = $day['seen'][$id] ?? 0;
    if ($n >= STAT_VIEWS_PER_VISITOR) return;
    if ($type === 'event') {
      $name = trim((string)($in['e'] ?? ''));
      if ($name !== '' && mb_strlen($name) <= 40 && !preg_match('/[\x00-\x1F\x7F<>]/', $name)) stat_bump($d['e'], $name);
      return;
    }
    if ($type !== 'view') return;
    $day['seen'][$id] = $n + 1;
    $d['v']++;
    stat_bump($d['p'], $path);
    if ($n === 0) {
      $d['u']++;
      stat_bump($d['r'], stat_source((string)($in['r'] ?? '')));
      stat_bump($d['d'], stat_device((int)($in['w'] ?? 0)));
    }
  });
}

// ---- Spårlänkar ----

function stat_links(): array {
  $l = stat_read(STAT_LINKS, []);
  return is_array($l) ? $l : [];
}

function stat_find_link(string $slug): ?array {
  foreach (stat_links() as $l) if (($l['slug'] ?? '') === $slug) return $l;
  return null;
}

function stat_link_click(string $slug): void {
  if (stat_is_bot()) return;
  stat_update(function (array &$d) use ($slug) { stat_bump($d['l'], $slug); });
}

// Namn på spårlänkar: 1–40 tecken, små bokstäver a–z, siffror och bindestreck (2.5.1: också korta som /c och /du, som
// QR-koder och trycksaker ofta har). Adressen tas emot oavsett stora och små bokstäver (/FO1 = /fo1).
const STAT_SLUG_RE = '/^[a-z0-9][a-z0-9-]{0,39}$/';

// Språkkoderna som webbplatsen har eller kan visa (huvudspråket, de som visas och de som översätts): de går inte att
// använda som spårlänk, eftersom /en är engelska startsidan.
function stat_lang_codes(): array {
  $codes = [(string)(config()['language'] ?? '')];
  foreach ([ROOT . '/data/languages.json', STORAGE_DIR . '/i18n/languages.json'] as $f)
    foreach ((is_file($f) ? json_decode((string)file_get_contents($f), true) : null) ?: [] as $l) $codes[] = (string)($l['code'] ?? '');
  return array_values(array_filter(array_unique($codes)));
}

// Namn som inte går att använda för en länk: sidor, filer och mappar i webbplatsens rot och språkkoderna.
// Sidorna i site.json räknas också, eftersom en webbplats kan visa dem på egna adresser (/priser).
function stat_slug_taken(string $slug): bool {
  if (in_array($slug, stat_lang_codes(), true)) return true;
  if (file_exists(ROOT . "/$slug") || is_file(ROOT . "/$slug.php") || is_file(ROOT . "/$slug.html")) return true;
  foreach (array_keys(config()['pages']) as $f) if (preg_replace('/\.(php|html?)$/', '', $f) === $slug) return true;
  if (isset((load_site()['site']['pages'] ?? [])[$slug])) return true;
  return in_array($slug, ['cms', 'data', 'uploads', 'assets', 'includes', 'index', 'sitemap', 'robots'], true);
}

function stat_validate_links($list): array {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med länkar');
  if (count($list) > STAT_LINKS_MAX) throw new InvalidArgumentException('Max ' . STAT_LINKS_MAX . ' länkar');
  $out = [];
  $seen = [];
  foreach ($list as $i => $l) {
    $where = 'länk ' . ($i + 1);
    if (!is_array($l)) throw new InvalidArgumentException("Felaktig $where");
    $slug = strtolower(trim((string)($l['slug'] ?? '')));
    $target = trim((string)($l['target'] ?? ''));
    $name = trim((string)($l['name'] ?? ''));
    if (!preg_match(STAT_SLUG_RE, $slug))
      throw new InvalidArgumentException("Adressen i $where får bara ha bokstäver a–z, siffror och bindestreck (1–40 tecken).");
    if (isset($seen[$slug])) throw new InvalidArgumentException("Adressen /$slug finns två gånger.");
    if (stat_slug_taken($slug)) throw new InvalidArgumentException("Adressen /$slug används redan av webbplatsen. Välj en annan.");
    $seen[$slug] = true;
    if (!preg_match('~^(https?://[^\s"<>]{3,500}|/[^\s"<>]{0,500})$~u', $target))
      throw new InvalidArgumentException("Vart $where går ska vara en webbadress (https://…) eller en sida här (/rum).");
    if (mb_strlen($name) > 80 || preg_match('/[\x00-\x1F\x7F]/', $name)) throw new InvalidArgumentException("Ogiltigt namn i $where");
    $out[] = ['slug' => $slug, 'target' => $target, 'name' => $name];
  }
  return $out;
}

// ---- Rapporten ----

function stat_days(string $from, string $to): array {
  $out = [];
  $months = [];
  for ($d = new DateTimeImmutable($from); $d->format('Y-m-d') <= $to; $d = $d->modify('+1 day')) {
    $key = $d->format('Y-m-d');
    $m = substr($key, 0, 7);
    $months[$m] ??= stat_read(STAT_DIR . "/$m.json", []);
    $out[$key] = $months[$m][$key] ?? null;
  }
  return $out;
}

function stat_sum(array $days): array {
  $s = ['v' => 0, 'u' => 0, 'p' => [], 'r' => [], 'd' => [], 'e' => [], 'l' => []];
  foreach ($days as $d) {
    if (!$d) continue;
    $s['v'] += $d['v'] ?? 0;
    $s['u'] += $d['u'] ?? 0;
    foreach (['p', 'r', 'd', 'e', 'l'] as $k) foreach (($d[$k] ?? []) as $name => $n) $s[$k][$name] = ($s[$k][$name] ?? 0) + $n;
  }
  foreach (['p', 'r', 'd', 'e', 'l'] as $k) arsort($s[$k]);
  return $s;
}

// Sidans namn för en adress: /rum → "Rummen" (pages i config.php), /#/priser och /priser → titeln i site.json
// (pages.priser.title).
function stat_titles(array $paths): array {
  $pages = config()['pages'];
  $site = load_site()['site'];
  $out = [];
  foreach ($paths as $p) {
    $path = (string)$p;
    if (preg_match('~#/([\w-]+)~', $path, $m)) { $out[$path] = (string)($site['pages'][$m[1]]['title'] ?? ''); continue; }
    // Sidor på andra språk (/en/rum) får språket efter namnet: "Rummen · EN".
    $lang = preg_match('~^/([a-z]{2})(/|$)~', $path, $lm) ? ' · ' . strtoupper($lm[1]) : '';
    $base = trim((string)preg_replace('~^/[a-z]{2}(/|$)~', '/', $path), '/');
    $file = $base === '' ? (isset($pages['index.php']) ? 'index.php' : 'index.html') : (str_contains($base, '.') ? $base : "$base.php");
    $name = (string)($pages[$file] ?? ($base === '' ? 'Startsida' : ''));
    // En sida i site.json med egen adress (/priser i stället för /#/priser) får sin titel därifrån.
    if ($name === '' && preg_match('~^[\w-]+$~', $base)) $name = (string)($site['pages'][$base]['title'] ?? '');
    $out[$path] = $name === '' ? '' : $name . $lang;
  }
  return $out;
}

// Första dagen med statistik, så att jämförelsen med perioden innan bara visas när det fanns statistik hela den perioden.
function stat_first_day(): ?string {
  $files = glob(STAT_DIR . '/[0-9][0-9][0-9][0-9]-[0-9][0-9].json') ?: [];
  if (!$files) return null;
  sort($files);
  $days = array_keys(stat_read($files[0], []));
  sort($days);
  return $days[0] ?? null;
}

// År för år: en stapel per år sedan statistiken började. Siffrorna och listorna gäller i år hittills, jämfört med
// samma period i fjol (1 januari till samma datum), så att ett påbörjat år jämförs rättvist.
function stat_report_years(DateTimeImmutable $today): array {
  $first = stat_first_day() ?? $today->format('Y-m-d');
  $jan1 = $today->modify('first day of january this year');
  $prevFrom = $jan1->modify('-1 year');
  $prevTo = $today->modify('-1 year');
  $series = [];
  for ($y = (int)substr($first, 0, 4); $y <= (int)$today->format('Y'); $y++) {
    $to = $y === (int)$today->format('Y') ? $today->format('Y-m-d') : "$y-12-31";
    $s = stat_sum(stat_days(max($first, "$y-01-01"), $to));
    $series[] = ['date' => (string)$y, 'u' => $s['u'], 'v' => $s['v']];
  }
  $sum = stat_sum(stat_days($jan1->format('Y-m-d'), $today->format('Y-m-d')));
  $prev = stat_sum(stat_days($prevFrom->format('Y-m-d'), $prevTo->format('Y-m-d')));
  return [
    'range' => 'ar', 'from' => $jan1->format('Y-m-d'), 'to' => $today->format('Y-m-d'), 'byMonth' => false, 'byYear' => true,
    'sum' => $sum, 'prev' => ['u' => $prev['u'], 'v' => $prev['v'], 'hasData' => $first <= $prevFrom->format('Y-m-d'), 'label' => 'mot samma period i fjol'],
    'series' => $series, 'titles' => stat_titles(array_keys($sum['p'])),
    'links' => stat_links(), 'siteUrl' => rtrim(config()['site_url'], '/'),
  ];
}

function stat_report(string $range): array {
  $today = new DateTimeImmutable('today');
  if ($range === 'ar') return stat_report_years($today);
  $n = ['7' => 7, '30' => 30, '365' => 365][$range] ?? 30;
  // 12 månader = denna och de 11 hela månaderna innan, så att varje stapel är en hel månad.
  $from = $n === 365 ? $today->modify('first day of -11 months') : $today->modify('-' . ($n - 1) . ' days');
  $prevTo = $from->modify('-1 day');
  $prevFrom = $n === 365 ? $from->modify('-12 months') : $prevTo->modify('-' . ($n - 1) . ' days');
  $days = stat_days($from->format('Y-m-d'), $today->format('Y-m-d'));
  $prev = stat_sum(stat_days($prevFrom->format('Y-m-d'), $prevTo->format('Y-m-d')));
  $sum = stat_sum($days);
  // Ett år visas per månad, kortare perioder per dag.
  $series = [];
  foreach ($days as $date => $d) {
    $key = $n > 60 ? substr($date, 0, 7) : $date;
    $series[$key] ??= ['date' => $key, 'u' => 0, 'v' => 0];
    $series[$key]['u'] += $d['u'] ?? 0;
    $series[$key]['v'] += $d['v'] ?? 0;
  }
  return [
    'range' => (string)$n, 'from' => $from->format('Y-m-d'), 'to' => $today->format('Y-m-d'), 'byMonth' => $n > 60,
    'sum' => $sum, 'prev' => ['u' => $prev['u'], 'v' => $prev['v'], 'hasData' => ($first = stat_first_day()) !== null && $first <= $prevFrom->format('Y-m-d')],
    'series' => array_values($series), 'titles' => stat_titles(array_keys($sum['p'])),
    'links' => stat_links(), 'siteUrl' => rtrim(config()['site_url'], '/'),
  ];
}

return [
  'title' => 'Statistik',
  'page' => __DIR__ . '/page.php',
  'public_api' => function (string $action): void {
    if ($action !== 'stat') return;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Fel metod'], 405);
    $in = json_decode((string)file_get_contents('php://input', false, null, 0, 2000), true);
    if (is_array($in)) stat_hit($in);
    http_response_code(204);
    exit;
  },
  'api' => function (string $action): void {
    if ($action === 'stat_report') json_out(stat_report((string)($_GET['range'] ?? '30')));
    if ($action === 'stat_links_save') {
      require_write();
      try { $links = stat_validate_links(json_in()['links'] ?? null); }
      catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 400); }
      if (!is_dir(STAT_DIR)) mkdir(STAT_DIR, 0775, true);
      atomic_write(STAT_LINKS, json_encode($links, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
      json_out(['ok' => true, 'links' => $links]);
    }
  },
];
