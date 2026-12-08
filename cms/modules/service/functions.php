<?php
// Modulen "service": lagring, personalens inloggning och hämtning av felanmälningar. Reglerna finns i logik.php.
//
//   cms/site/service.json            webbplatsens inställningar (formulär, fält, utrustning per plats, problem per sak)
//   cms/storage/service/arenden.json ärendena: { seq, arenden: [...] }
//   cms/storage/service/personal.json personalen: { <id>: { namn, hash, skapad, senast } }
//   cms/storage/service/inloggad.json inloggade mobiler: { <id>: { vem, hash, expires } } (bara nyckelns hash)
//   cms/storage/service/foton/       personalens foton (<ärende>-<n>.jpg)
//
// Personalen loggar in i appen med en kod på 8 siffror som CMS:et ger (Serviceappen under Mer). Mobilen förblir
// inloggad i SERVICE_LOGIN_DAYS dagar. En ny kod eller borttagen person loggar ut alla mobiler för den personen.
declare(strict_types=1);
require_once __DIR__ . '/logik.php';

const SERVICE_DIR = STORAGE_DIR . '/service';
const SERVICE_FILE = SERVICE_DIR . '/arenden.json';
const SERVICE_STAFF_FILE = SERVICE_DIR . '/personal.json';
const SERVICE_TOKENS_FILE = SERVICE_DIR . '/inloggad.json';
const SERVICE_PHOTO_DIR = SERVICE_DIR . '/foton';
const SERVICE_SETTINGS_FILE = SITE_DIR . '/service.json';
const SERVICE_MAP_FILE = SERVICE_DIR . '/karta.json';   // platsernas lägen som placerats i CMS:et: { plats: {x, y} }
const SERVICE_LOGIN_DAYS = 180;
const SERVICE_KEEP_DAYS = 400;     // klara ärenden sparas så här länge
const SERVICE_SYNC_DAYS = 30;      // inskick äldre än så hämtas inte (de är redan ärenden eller gamla)
const SERVICE_SHOW_DONE_DAYS = 3;  // klara ärenden syns i appen så här länge
const SERVICE_STAFF_MAX = 50;
const SERVICE_PHOTOS_MAX = 3;

const SERVICE_DEFAULTS = [
  'namn' => '',                 // appens namn, t.ex. "Dragsö Service" (tomt = webbplatsens namn + " Service")
  'formular' => 'felanmalan',   // formuläret som gästerna anmäler fel i
  'falt' => ['plats' => 'plats', 'sak' => 'vad', 'problem' => 'problem', 'nummer' => 'nummer', 'text' => 'beskrivning',
    'namn' => 'namn', 'telefon' => 'telefon'],
  'utrustning' => [],           // plats => [saker som finns där]; saknas platsen visas alla saker
  'problem' => [],              // sak => [vad som kan ha hänt]; saknas saken visas alla problem
  'kortnamn' => [],             // plats => kort namn i appens lista, t.ex. "Östra 3"
  'kand' => 'Vi vet redan om det här felet och jobbar på det.',   // till gästen när felet redan är anmält
  'adress' => '',               // appens adress, t.ex. /service (tomt = /cms/app.php?m=service)
  'farg' => '',                 // färgen i appens sidhuvud (vit text på den); tomt = config accent
  'ikoner' => [],               // hemskärmens ikoner: { "180": "/…png", "192": "/…png", "512": "/…png" }
  // Kartan (1.36): { bild: "assets/…jpg", fran: "karta", platser: { plats: {x, y} } }. bild = kartbilden från webbplatsens
  // rot. fran = (frivilligt) sökväg i data/site.json till { bild, platser: [{nr, x, y}] }, t.ex. webbplatsens egen
  // områdeskarta: dess bild och platsnummer används då. platser = ungefärliga startlägen (procent av bildens bredd och
  // höjd) tills någon placerat platsen i CMS:et (Mer → Serviceappen). null = ingen karta.
  'karta' => null,
];

function service_settings(): array {
  static $s = null;
  if ($s !== null) return $s;
  $f = is_file(SERVICE_SETTINGS_FILE) ? json_decode((string)file_get_contents(SERVICE_SETTINGS_FILE), true) : [];
  if (!is_array($f)) { error_log('[cms] cms/site/service.json är trasig.'); $f = []; }
  $s = array_merge(SERVICE_DEFAULTS, $f);
  $s['falt'] = array_merge(SERVICE_DEFAULTS['falt'], is_array($f['falt'] ?? null) ? $f['falt'] : []);
  if ($s['namn'] === '') $s['namn'] = config()['site_name'] . ' Service';
  return $s;
}

function service_formular_klar(): void {
  if (!function_exists('form_get')) throw new RuntimeException('Serviceappen kräver modulen formular.');
}

// ---- Ärendena ----

function service_load(): array {
  $d = is_file(SERVICE_FILE) ? json_decode((string)file_get_contents(SERVICE_FILE), true) : null;
  return is_array($d) ? $d + ['seq' => 0, 'arenden' => []] : ['seq' => 0, 'arenden' => []];
}

// Läser, låter $fn ändra (array &$d) och skriver tillbaka, med lås så att två mobiler inte skriver över varandra.
function service_update(callable $fn) {
  if (!is_dir(SERVICE_DIR)) mkdir(SERVICE_DIR, 0775, true);
  $fp = fopen(SERVICE_FILE . '.lock', 'c');
  flock($fp, LOCK_EX);
  try {
    $d = service_load();
    $r = $fn($d);
    atomic_write(SERVICE_FILE, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $r;
  } finally {
    flock($fp, LOCK_UN);
    fclose($fp);
  }
}

// Gör ärenden av nya inskick i formuläret och rensar gamla klara ärenden. Returnerar [inskick => [ärende, 'ny'|'kand']].
function service_sync(array &$d): array {
  service_formular_klar();
  $s = service_settings();
  $form = (string)$s['formular'];
  $out = [];
  if (preg_match(FORM_ID_PATTERN, $form)) {
    $sedda = [];
    foreach ($d['arenden'] as $a) foreach ($a['anmalningar'] ?? [] as $x) $sedda[$x['entry']] = true;
    $limit = date('Ymd', time() - SERVICE_SYNC_DAYS * 86400);
    $files = glob(FORMS_ENTRY_DIR . "/$form/*.json") ?: [];
    sort($files);
    foreach ($files as $f) {
      $id = basename($f, '.json');
      if (!preg_match(FORM_ENTRY_PATTERN, $id) || isset($sedda[$id]) || substr($id, 0, 8) < $limit) continue;
      $e = json_decode((string)file_get_contents($f), true);
      if (!is_array($e) || ($e['status'] ?? '') === 'skräp') continue;
      $in = service_fran_inskick($e, $s['falt']);
      [$d['arenden'], $aid, $hur] = service_lagg_till($d['arenden'], $in, $d['seq'] + 1, (string)($e['created'] ?? date('c')));
      if ($hur === 'ny') $d['seq']++;
      $out[$id] = [$aid, $hur];
    }
  }
  $grans = date('c', time() - SERVICE_KEEP_DAYS * 86400);
  $kvar = [];
  foreach ($d['arenden'] as $a) {
    if (($a['status'] ?? '') === 'klar' && (string)$a['klar'] < $grans) {
      foreach ($a['foton'] ?? [] as $foto) if (preg_match('/^\d+-\d+\.jpg$/', $foto)) @unlink(SERVICE_PHOTO_DIR . "/$foto");
      continue;
    }
    $kvar[] = $a;
  }
  $d['arenden'] = $kvar;
  return $out;
}

// Det appen visar: alla öppna ärenden och de som blev klara de senaste dagarna, nyast först.
function service_visa(array $d): array {
  $grans = date('c', time() - SERVICE_SHOW_DONE_DAYS * 86400);
  $list = array_values(array_filter($d['arenden'], fn($a) => $a['status'] !== 'klar' || (string)$a['klar'] >= $grans));
  usort($list, fn($a, $b) => strcmp((string)$b['skapad'], (string)$a['skapad']));
  return $list;
}

// Valen när personalen lägger till ett fel: formulärets egna val, och utrustningen och problemen från inställningarna.
function service_val(): array {
  $s = service_settings();
  $form = form_get((string)$s['formular']);
  $opts = function (string $k) use ($form, $s): array {
    foreach ($form['fields'] ?? [] as $x) if ($x['id'] === ($s['falt'][$k] ?? '') && $x['type'] === 'select') return array_values($x['options']);
    return [];
  };
  return ['platser' => $opts('plats') ?: array_keys($s['utrustning']), 'saker' => $opts('sak'), 'problem' => $opts('problem'),
    'utrustning' => (object)$s['utrustning'], 'problemPerSak' => (object)$s['problem'], 'kortnamn' => (object)$s['kortnamn']];
}

// Ett foto från personalen (krymps som formulärens bilder). Returnerar filnamnet.
function service_save_photo(int $arende, array $file, int $n): string {
  $data = form_image($file, $err);
  if ($data === null) throw new InvalidArgumentException($err ?: 'Fotot kunde inte sparas.');
  if (!is_dir(SERVICE_PHOTO_DIR)) mkdir(SERVICE_PHOTO_DIR, 0775, true);
  $name = "$arende-$n.jpg";
  file_put_contents(SERVICE_PHOTO_DIR . "/$name", $data);
  return $name;
}

// Sökvägen till en bild som appen får visa: personalens foto eller en bild som gästen skickade med felanmälan.
function service_photo_path(string $file): ?string {
  if (preg_match('/^\d+-\d+\.jpg$/', $file)) $p = SERVICE_PHOTO_DIR . "/$file";
  elseif (preg_match('/^\d{8}-\d{6}-[a-f0-9]{6}-\d{1,2}\.jpg$/', $file)) $p = FORMS_ENTRY_DIR . '/' . service_settings()['formular'] . "/$file";
  else return null;
  return is_file($p) ? $p : null;
}

// ---- Personalen ----

function service_staff(): array {
  $d = is_file(SERVICE_STAFF_FILE) ? json_decode((string)file_get_contents(SERVICE_STAFF_FILE), true) : [];
  return is_array($d) ? $d : [];
}

function service_staff_update(callable $fn) {
  if (!is_dir(SERVICE_DIR)) mkdir(SERVICE_DIR, 0775, true);
  $fp = fopen(SERVICE_STAFF_FILE . '.lock', 'c');
  flock($fp, LOCK_EX);
  try {
    $all = service_staff();
    $r = $fn($all);
    atomic_write(SERVICE_STAFF_FILE, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $r;
  } finally {
    flock($fp, LOCK_UN);
    fclose($fp);
  }
}

// Listan i CMS:et, utan hashar.
function service_staff_list(): array {
  $out = [];
  foreach (service_staff() as $id => $p) $out[] = ['id' => (string)$id, 'namn' => $p['namn'], 'skapad' => $p['skapad'] ?? '', 'senast' => $p['senast'] ?? ''];
  usort($out, fn($a, $b) => strcasecmp($a['namn'], $b['namn']));
  return $out;
}

function service_new_code(array $all): string {
  do {
    $kod = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    $taken = false;
    foreach ($all as $p) if (password_verify($kod, $p['hash'])) $taken = true;
  } while ($taken);
  return $kod;
}

// Ny person. Returnerar ['id', 'kod'] – koden visas bara den här gången.
function service_staff_create(string $namn): array {
  $namn = trim(preg_replace('/\s+/u', ' ', $namn));
  if ($namn === '' || mb_strlen($namn) > 40 || preg_match('/[\x00-\x1F\x7F<>]/', $namn)) throw new InvalidArgumentException('Skriv ett namn (högst 40 tecken).');
  return service_staff_update(function (array &$all) use ($namn) {
    if (count($all) >= SERVICE_STAFF_MAX) throw new InvalidArgumentException('Det får finnas högst ' . SERVICE_STAFF_MAX . ' personer.');
    foreach ($all as $p) if (mb_strtolower($p['namn']) === mb_strtolower($namn)) throw new InvalidArgumentException("$namn finns redan.");
    $id = bin2hex(random_bytes(4));
    $kod = service_new_code($all);
    $all[$id] = ['namn' => $namn, 'hash' => password_hash($kod, PASSWORD_DEFAULT), 'skapad' => date('c'), 'senast' => ''];
    return ['id' => $id, 'kod' => $kod];
  });
}

function service_staff_new_code(string $id): string {
  $kod = service_staff_update(function (array &$all) use ($id) {
    if (!isset($all[$id])) throw new InvalidArgumentException('Personen finns inte längre.');
    $kod = service_new_code($all);
    $all[$id]['hash'] = password_hash($kod, PASSWORD_DEFAULT);
    return $kod;
  });
  service_tokens_forget($id);
  return $kod;
}

function service_staff_delete(string $id): void {
  service_staff_update(function (array &$all) use ($id) { unset($all[$id]); });
  service_tokens_forget($id);
}

// ---- Inloggade mobiler ----

function service_cookie_name(): string {
  return config()['session_name'] . '_service';
}

function service_tokens_update(callable $fn) {
  if (!is_dir(SERVICE_DIR)) mkdir(SERVICE_DIR, 0775, true);
  $fp = fopen(SERVICE_TOKENS_FILE . '.lock', 'c');
  flock($fp, LOCK_EX);
  try {
    $all = is_file(SERVICE_TOKENS_FILE) ? (json_decode((string)file_get_contents(SERVICE_TOKENS_FILE), true) ?: []) : [];
    $all = array_filter($all, fn($t) => is_array($t) && ($t['expires'] ?? 0) > time());
    $r = $fn($all);
    atomic_write(SERVICE_TOKENS_FILE, json_encode($all, JSON_PRETTY_PRINT));
    return $r;
  } finally {
    flock($fp, LOCK_UN);
    fclose($fp);
  }
}

function service_cookie(string $value, int $expires): void {
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
  setcookie(service_cookie_name(), $value, ['expires' => $expires, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

// Kontrollerar koden. Returnerar personens id, eller null.
function service_check_code(string $kod): ?string {
  $kod = preg_replace('/\D/', '', $kod);
  if (strlen($kod) !== 8) return null;
  foreach (service_staff() as $id => $p) if (password_verify($kod, $p['hash'])) return (string)$id;
  return null;
}

function service_login(string $id): void {
  $tid = bin2hex(random_bytes(8));
  $key = bin2hex(random_bytes(24));
  $expires = time() + SERVICE_LOGIN_DAYS * 86400;
  service_tokens_update(function (array &$all) use ($tid, $key, $id, $expires) {
    $all[$tid] = ['vem' => $id, 'hash' => hash('sha256', $key), 'expires' => $expires];
  });
  service_staff_update(function (array &$all) use ($id) { if (isset($all[$id])) $all[$id]['senast'] = date('c'); });
  service_cookie("$tid.$key", $expires);
}

// Den inloggade personen ({id, namn}) utifrån kakan, eller null.
function service_current(): ?array {
  static $me = false;
  if ($me !== false) return $me;
  $me = null;
  $c = (string)($_COOKIE[service_cookie_name()] ?? '');
  if (!preg_match('/^([a-f0-9]{16})\.([a-f0-9]{48})$/', $c, $m) || !is_file(SERVICE_TOKENS_FILE)) return null;
  $all = json_decode((string)file_get_contents(SERVICE_TOKENS_FILE), true) ?: [];
  $t = $all[$m[1]] ?? null;
  if (!is_array($t) || ($t['expires'] ?? 0) <= time() || !hash_equals((string)$t['hash'], hash('sha256', $m[2]))) return null;
  $p = service_staff()[$t['vem']] ?? null;
  if (!$p) return null;
  return $me = ['id' => (string)$t['vem'], 'namn' => (string)$p['namn']];
}

function service_logout(): void {
  $c = (string)($_COOKIE[service_cookie_name()] ?? '');
  if (preg_match('/^([a-f0-9]{16})\./', $c, $m)) service_tokens_update(function (array &$all) use ($m) { unset($all[$m[1]]); });
  service_cookie('', time() - 3600);
}

function service_tokens_forget(string $id): void {
  service_tokens_update(function (array &$all) use ($id) { $all = array_filter($all, fn($t) => $t['vem'] !== $id); });
}

// ---- Kartan (1.36) ----

function service_map_saved(): array {
  $d = is_file(SERVICE_MAP_FILE) ? json_decode((string)file_get_contents(SERVICE_MAP_FILE), true) : [];
  return is_array($d) ? $d : [];
}

// Kartbilden, platsernas lägen och platsnumren, eller null om webbplatsen inte har någon karta.
function service_karta(): ?array {
  static $k = false;
  if ($k !== false) return $k;
  $c = service_settings()['karta'];
  if (!is_array($c)) return $k = null;
  $bild = (string)($c['bild'] ?? '');
  $nummer = [];
  if (($c['fran'] ?? '') !== '' && is_file(SITE_JSON)) {
    $src = json_decode((string)file_get_contents(SITE_JSON), true);
    foreach (explode('.', (string)$c['fran']) as $part) $src = is_array($src) ? ($src[$part] ?? null) : null;
    if (is_array($src)) {
      if (is_string($src['bild'] ?? null) && $src['bild'] !== '') $bild = $src['bild'];
      foreach ($src['platser'] ?? [] as $p) if (is_array($p) && isset($p['nr'], $p['x'], $p['y'])) $nummer[mb_strtolower((string)$p['nr'])] = [(float)$p['x'], (float)$p['y']];
    }
  }
  $fil = ROOT . '/' . ltrim($bild, '/');
  if ($bild === '' || !preg_match('/\.(jpe?g|png|webp|svg)$/i', $bild) || !is_file($fil)) return $k = null;
  $size = @getimagesize($fil) ?: [1000, 1000];
  $platser = [];
  foreach ($c['platser'] ?? [] as $namn => $xy) if (is_array($xy)) $platser[(string)$namn] = ['x' => (float)$xy['x'], 'y' => (float)$xy['y'], 'ungefar' => true];
  foreach (service_map_saved() as $namn => $xy) if (is_array($xy)) $platser[(string)$namn] = ['x' => (float)$xy['x'], 'y' => (float)$xy['y'], 'ungefar' => false];
  return $k = ['bild' => '/' . ltrim($bild, '/') . '?v=' . (int)filemtime($fil), 'w' => (int)$size[0], 'h' => (int)$size[1],
    'platser' => $platser, 'nummer' => $nummer];
}

// Placerar en plats på kartan (x och y i procent), eller tar bort läget (null).
function service_map_place(string $plats, ?float $x, ?float $y): void {
  $plats = trim($plats);
  if ($plats === '' || mb_strlen($plats) > 200) throw new InvalidArgumentException('Välj en plats.');
  if ($x !== null && ($x < 0 || $x > 100 || $y < 0 || $y > 100)) throw new InvalidArgumentException('Läget är utanför kartan.');
  if (!is_dir(SERVICE_DIR)) mkdir(SERVICE_DIR, 0775, true);
  $fp = fopen(SERVICE_MAP_FILE . '.lock', 'c');
  flock($fp, LOCK_EX);
  try {
    $all = service_map_saved();
    if ($x === null) unset($all[$plats]); else $all[$plats] = ['x' => round($x, 2), 'y' => round($y, 2)];
    atomic_write(SERVICE_MAP_FILE, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
  } finally {
    flock($fp, LOCK_UN);
    fclose($fp);
  }
}
