<?php
// Modulen "service": inställningar, databasen, personalens inloggning och hämtning av felanmälningar (2.0).
// Reglerna finns i logik.php, databasen i db.php och lager.php.
//
//   cms/site/config.php → service_db  databasen (se db.php). Utan den säger appen och CMS:et att den inte är inställd.
//   cms/site/service.json            webbplatsens inställningar (formulär, fält, utrustning per plats, problem per sak)
//   cms/storage/service/foton/       personalens foton (<ärende>-<n>.jpg)
//   cms/storage/service/karta.json   platsernas lägen som placerats i CMS:et: { plats: {x, y} }
//   cms/storage/service/*.json       (före 2.0) flyttas in i databasen första gången och döps om till *.migrerad
//
// Personalen loggar in i appen med en kod på 8 siffror som CMS:et ger (Serviceappen under Mer). Mobilen förblir
// inloggad i SERVICE_LOGIN_DAYS dagar. En ny kod eller borttagen person loggar ut alla mobiler för den personen.
declare(strict_types=1);
require_once __DIR__ . '/lager.php';
require_once __DIR__ . '/migrera.php';

const SERVICE_DIR = STORAGE_DIR . '/service';
const SERVICE_PHOTO_DIR = SERVICE_DIR . '/foton';
const SERVICE_SETTINGS_FILE = SITE_DIR . '/service.json';
const SERVICE_MAP_FILE = SERVICE_DIR . '/karta.json';
const SERVICE_LOGIN_DAYS = 180;
const SERVICE_KEEP_DAYS = 400;     // klara ärenden sparas så här länge
const SERVICE_SYNC_DAYS = 30;      // inskick äldre än så hämtas inte (de är redan ärenden eller gamla)
const SERVICE_SHOW_DONE_DAYS = 3;  // klara ärenden syns i appen så här länge
const SERVICE_STAFF_MAX = 50;
const SERVICE_PHOTOS_TOTAL = 30;   // foton på ett ärende
const SERVICE_REGLER_MAX = 100;    // återkommande uppdrag

const SERVICE_DEFAULTS = [
  'namn' => '',                 // appens namn, t.ex. "Dragsö Service" (tomt = webbplatsens namn + " Service")
  'formular' => 'felanmalan',   // formuläret som gästerna anmäler fel i
  'falt' => ['plats' => 'plats', 'sak' => 'vad', 'problem' => 'problem', 'nummer' => 'nummer', 'text' => 'beskrivning',
    'namn' => 'namn', 'telefon' => 'telefon', 'epost' => 'epost'],
  'utrustning' => [],           // plats => [saker som finns där]; saknas platsen visas alla saker
  'problem' => [],              // sak => [vad som kan ha hänt]; saknas saken visas alla problem
  'kortnamn' => [],             // plats => kort namn i appens lista, t.ex. "Östra 3"
  'kand' => 'Vi vet redan om det här felet och jobbar på det.',   // till gästen när felet redan är anmält
  'adress' => '',               // appens adress, t.ex. /service (tomt = /cms/app.php?m=service)
  'farg' => '',                 // appens accentfärg; tomt = config accent
  'ikoner' => [],               // hemskärmens ikoner: { "180": "/…png", "192": "/…png", "512": "/…png" }
  // Kartan (1.36): { bild: "assets/…jpg", fran: "karta", platser: { plats: {x, y} } }. null = ingen karta.
  'karta' => null,
  'arbetsgang' => ['inkop' => true],   // inkop = knappen Begär inköp och fliken Inköp (false = finns inte)
  'tidsmal' => SERVICE_TIDSMAL,        // minuter från anmälan till klart, per prioritet (1 = akut)
];

function service_settings(): array {
  static $s = null;
  if ($s !== null) return $s;
  $f = is_file(SERVICE_SETTINGS_FILE) ? json_decode((string)file_get_contents(SERVICE_SETTINGS_FILE), true) : [];
  if (!is_array($f)) { error_log('[cms] cms/site/service.json är trasig.'); $f = []; }
  $s = array_merge(SERVICE_DEFAULTS, $f);
  // array_replace, inte array_merge: tidsmal har siffror som nycklar (prioriteten), som array_merge skulle numrera om.
  foreach (['falt', 'arbetsgang', 'tidsmal'] as $k) $s[$k] = array_replace(SERVICE_DEFAULTS[$k], is_array($f[$k] ?? null) ? $f[$k] : []);
  if ($s['namn'] === '') $s['namn'] = config()['site_name'] . ' Service';
  return $s;
}

function service_formular_klar(): void {
  if (!function_exists('form_get')) throw new RuntimeException('Serviceappen kräver modulen formular.');
}

// Ansluter, bygger tabellerna och flyttar in filerna från före 2.0 (en gång). Kastar RuntimeException med en text som
// går att visa om databasen inte är inställd eller inte svarar.
function service_klar(): void {
  static $klar = false;
  if ($klar) return;
  if (!service_db_installd()) throw new RuntimeException('Serviceappens databas är inte inställd. Den som sköter webbplatsen lägger in service_db i cms/site/config.php.');
  service_db();
  if ((is_file(SERVICE_DIR . '/arenden.json') || is_file(SERVICE_DIR . '/personal.json')) && service_db_meta('json_migrerad') === null) {
    $r = service_migrera_json(SERVICE_DIR);
    if ($r['klar']) error_log('[cms] Serviceappen: ' . $r['arenden'] . ' ärenden och ' . $r['personal'] . ' personer flyttade till databasen.');
  }
  $klar = true;
}

// ---- Ärendena ----

// Gör ärenden av nya inskick i formuläret och av återkommande uppdrag som kommit fram, och rensar gamla klara ärenden
// en gång om dagen. Returnerar [inskick => [ärendets id, 'ny'|'kand'|'sedd']].
function service_sync(): array {
  service_formular_klar();
  $s = service_settings();
  $form = (string)$s['formular'];
  $out = [];
  if (preg_match(FORM_ID_PATTERN, $form)) {
    $limit = date('Ymd', time() - SERVICE_SYNC_DAYS * 86400);
    $files = [];
    foreach (glob(FORMS_ENTRY_DIR . "/$form/*.json") ?: [] as $f) {
      $id = basename($f, '.json');
      if (preg_match(FORM_ENTRY_PATTERN, $id) && substr($id, 0, 8) >= $limit) $files[$id] = $f;
    }
    ksort($files);
    $sedda = service_db_sedda(array_keys($files));
    foreach ($files as $id => $f) {
      if (isset($sedda[$id])) continue;
      $e = json_decode((string)file_get_contents($f), true);
      if (!is_array($e) || ($e['status'] ?? '') === 'skräp') continue;
      $out[$id] = service_db_fel(service_fran_inskick($e, $s['falt']), (string)($e['created'] ?? date('c')), 'gast');
    }
  }
  service_regler_kor();
  if (service_db_meta('rensad') !== date('Y-m-d')) {
    foreach (service_db_rensa(date('c', time() - SERVICE_KEEP_DAYS * 86400)) as $foto) if (preg_match('/^\d+-\d+\.jpg$/', $foto)) @unlink(SERVICE_PHOTO_DIR . "/$foto");
    service_db_inlogg_stada();
    service_db_meta_satt('rensad', date('Y-m-d'));
  }
  return $out;
}

// Skapar de återkommande uppdrag som har kommit fram till i dag.
function service_regler_kor(): void {
  $idag = date('Y-m-d');
  foreach (service_db_regler() as $r) {
    if (service_regel_nasta($r) > $idag) continue;
    service_db_tx(function () use ($r, $idag) {
      $oppet = (int)service_db_varde('SELECT COUNT(*) FROM ' . service_db_t('arenden') . ' WHERE regel_id = ? AND status IN (' .
        implode(', ', array_fill(0, count(SERVICE_OPPNA), '?')) . ')', [$r['id'], ...SERVICE_OPPNA]) > 0;
      [$k, $skapa] = service_regel_kor($r, $idag, $oppet);
      service_db_regel_andra($r['id'], ['k' => $k]);
      if (!$skapa) return;
      $vem = $r['skapad_av'] !== '' ? service_db_person($r['skapad_av']) : null;
      service_db_nytt_arende(['typ' => 'uppdrag', 'rubrik' => $r['rubrik'], 'plats' => $r['plats'], 'text' => $r['text'], 'prio' => $r['prio'],
        'tilldelad' => $r['tilldelad'], 'status' => $r['tilldelad'] !== '' ? 'tilldelad' : 'ny', 'skapad_av' => $r['skapad_av'], 'regel_id' => $r['id'], 'kalla' => 'personal'],
        [['typ' => 'system', 'handelse' => 'skapat', 'text' => 'Återkommande uppdrag', 'avsandare' => $r['skapad_av'], 'avsandare_namn' => $vem['namn'] ?? '']]);
    });
  }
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

// Alla filer på ärendet (meddelandenas bilagor), för att numrera nästa foto och räkna dem.
function service_arendets_filer(int $arende): array {
  return array_map(fn($r) => (string)$r['fil'], service_db_rader('SELECT b.fil FROM ' . service_db_t('bilagor') . ' b JOIN ' . service_db_t('meddelanden') .
    ' m ON m.id = b.meddelande_id WHERE m.arende_id = ?', [$arende]));
}

// Sökvägen till en bild som appen får visa: personalens foto eller en bild som gästen skickade med felanmälan.
function service_photo_path(string $file): ?string {
  if (preg_match('/^\d+-\d+\.jpg$/', $file)) $p = SERVICE_PHOTO_DIR . "/$file";
  elseif (preg_match('/^\d{8}-\d{6}-[a-f0-9]{6}-\d{1,2}\.jpg$/', $file)) $p = FORMS_ENTRY_DIR . '/' . service_settings()['formular'] . "/$file";
  else return null;
  return is_file($p) ? $p : null;
}

// ---- Personalen ----

// [id => namn] för dem som går att ge ärenden till.
function service_personal_namn(): array {
  $out = [];
  foreach (service_db_personal() as $p) $out[$p['id']] = $p['namn'];
  return $out;
}

// Har personen ledningens rätt? Alla har det om ingen har fått en ledningsroll.
function service_ledning(array $me): bool {
  return service_ar_ledning($me, array_column(service_db_personal(), 'roll'));
}

// Listan i CMS:et, utan hashar.
function service_staff_list(): array {
  return array_map(fn($p) => ['id' => $p['id'], 'namn' => $p['namn'], 'roll' => $p['roll'], 'skapad' => $p['skapad'], 'senast' => $p['senast'],
    'slutdatum' => $p['slutdatum']], service_db_personal());
}

function service_new_code(): string {
  $hashar = array_column(service_db_personal(), 'hash');
  do {
    $kod = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    $taken = false;
    foreach ($hashar as $h) if ($h !== '' && password_verify($kod, $h)) $taken = true;
  } while ($taken);
  return $kod;
}

// Ny person. Returnerar ['id', 'kod'] – koden visas bara den här gången.
function service_staff_create(string $namn, string $roll = 'personal'): array {
  $namn = trim(preg_replace('/\s+/u', ' ', $namn));
  if ($namn === '' || mb_strlen($namn) > 40 || preg_match('/[\x00-\x1F\x7F<>@]/', $namn)) throw new InvalidArgumentException('Skriv ett namn (högst 40 tecken, utan @).');
  if (!isset(SERVICE_ROLLER[$roll])) throw new InvalidArgumentException('Okänd roll.');
  return service_db_tx(function () use ($namn, $roll) {
    $alla = service_db_personal();
    if (count($alla) >= SERVICE_STAFF_MAX) throw new InvalidArgumentException('Det får finnas högst ' . SERVICE_STAFF_MAX . ' personer.');
    foreach ($alla as $p) if (mb_strtolower($p['namn']) === mb_strtolower($namn)) throw new InvalidArgumentException("$namn finns redan.");
    $id = bin2hex(random_bytes(4));
    $kod = service_new_code();
    service_db_person_ny(['id' => $id, 'namn' => $namn, 'hash' => password_hash($kod, PASSWORD_DEFAULT), 'roll' => $roll]);
    return ['id' => $id, 'kod' => $kod];
  });
}

function service_staff_new_code(string $id): string {
  if (!service_db_person($id)) throw new InvalidArgumentException('Personen finns inte längre.');
  $kod = service_new_code();
  service_db_person_andra($id, ['hash' => password_hash($kod, PASSWORD_DEFAULT)]);
  service_db_inlogg_bort_for($id);
  return $kod;
}

function service_staff_roll(string $id, string $roll): void {
  if (!isset(SERVICE_ROLLER[$roll])) throw new InvalidArgumentException('Okänd roll.');
  if (!service_db_person($id)) throw new InvalidArgumentException('Personen finns inte längre.');
  service_db_person_andra($id, ['roll' => $roll]);
}

function service_staff_delete(string $id): void {
  service_db_person_bort($id);
}

// ---- Inloggade mobiler ----

function service_cookie_name(): string {
  return config()['session_name'] . '_service';
}

function service_cookie(string $value, int $expires): void {
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
  setcookie(service_cookie_name(), $value, ['expires' => $expires, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

// Kontrollerar koden. Returnerar personens id, eller null. Säsongsanställda kan inte logga in efter sitt slutdatum.
function service_check_code(string $kod): ?string {
  $kod = preg_replace('/\D/', '', $kod);
  if (strlen($kod) !== 8) return null;
  foreach (service_db_personal() as $p) {
    if ($p['hash'] === '' || !password_verify($kod, $p['hash'])) continue;
    return $p['slutdatum'] !== '' && $p['slutdatum'] < date('Y-m-d') ? null : $p['id'];
  }
  return null;
}

function service_login(string $id): void {
  $tid = bin2hex(random_bytes(8));
  $key = bin2hex(random_bytes(24));
  $expires = time() + SERVICE_LOGIN_DAYS * 86400;
  service_db_inlogg_ny($tid, $id, hash('sha256', $key), $expires);
  service_db_person_andra($id, ['senast' => date('c')]);
  service_cookie("$tid.$key", $expires);
}

// Den inloggade personen ({id, namn, roll}) utifrån kakan, eller null.
function service_current(): ?array {
  static $me = false;
  if ($me !== false) return $me;
  $me = null;
  $c = (string)($_COOKIE[service_cookie_name()] ?? '');
  if (!preg_match('/^([a-f0-9]{16})\.([a-f0-9]{48})$/', $c, $m) || !service_db_installd()) return null;
  service_klar();
  $t = service_db_inlogg($m[1]);
  if (!$t || !hash_equals($t['hash'], hash('sha256', $m[2]))) return null;
  $p = service_db_person($t['personal_id']);
  if (!$p || ($p['slutdatum'] !== '' && $p['slutdatum'] < date('Y-m-d'))) return null;
  return $me = ['id' => $p['id'], 'namn' => $p['namn'], 'roll' => $p['roll']];
}

function service_logout(): void {
  $c = (string)($_COOKIE[service_cookie_name()] ?? '');
  if (preg_match('/^([a-f0-9]{16})\./', $c, $m) && service_db_installd()) { service_klar(); service_db_inlogg_bort($m[1]); }
  service_cookie('', time() - 3600);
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
