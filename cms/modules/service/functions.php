<?php
// Modulen "service": inställningar, databasen, personalens inloggning och hämtning av felanmälningar (2.0).
// Reglerna finns i logik.php, databasen i db.php och lager.php.
//
//   cms/site/config.php → service_db  databasen (se db.php). Utan den säger appen och CMS:et att den inte är inställd.
//   cms/site/service.json            webbplatsens inställningar (formulär, fält, utrustning per plats, problem per sak)
//   cms/storage/service/foton/       personalens foton (<ärende>-<n>.jpg)
//   cms/storage/service/karta.json   platsernas lägen som placerats i CMS:et: { plats: {x, y} }
//   cms/storage/service/rutiner/     rutinernas filer: instruktioner (h-<slump>.jpg/.mp4/.webm), foton och signaturer
//                                    från körningarna (k<körning>-<namn>.jpg/.png)
//   cms/storage/service/*.json       (före 2.0) flyttas in i databasen första gången och döps om till *.migrerad
//
// Personalen loggar in i appen med en kod på 8 siffror som CMS:et ger (Serviceappen under Mer). Mobilen förblir
// inloggad i SERVICE_LOGIN_DAYS dagar. En ny kod eller borttagen person loggar ut alla mobiler för den personen.
declare(strict_types=1);
require_once __DIR__ . '/lager.php';
require_once __DIR__ . '/migrera.php';
require_once __DIR__ . '/rutiner-lager.php';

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
const SERVICE_RUTIN_DIR = SERVICE_DIR . '/rutiner';
const SERVICE_RUTIN_KEEP_DAYS = 1100;           // genomförda rutiner sparas i tre år (egenkontroll)
const SERVICE_RUTIN_VIDEO_MAX = 60 * 1024 * 1024;
const SERVICE_RUTINER_MAX = 200;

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
  // inkop = knappen Begär inköp och fliken Inköp (false = finns inte). attestgrans (2.4) = kronor som personalen får
  // köpa för utan ledningens godkännande (0 = inget godkännande). tillbud (2.4) = tillbudsrapporten (false = finns inte).
  // tillbud_epost (2.4.1) = adresser (komma mellan) som får mejl om varje nytt tillbud; tomt = inget mejl.
  'arbetsgang' => ['inkop' => true, 'attestgrans' => 0, 'tillbud' => true, 'tillbud_epost' => ''],
  'tidsmal' => SERVICE_TIDSMAL,        // minuter från anmälan till klart, per prioritet (1 = akut)
  // Besked till gästen med e-post (2.2): när personalen skriver Till gästen och när ärendet blir klart. epost = false
  // stänger av. svara_till = Reply-To (t.ex. receptionen). {fel}, {sak}, {plats}, {text}, {webbplats} byts ut.
  'besked' => [
    'epost' => true,
    'svara_till' => '',
    'klar_amne' => 'Åtgärdat: {fel} / Fixed',
    'klar_text' => "Hej!

Tack för att du sa till. Det du anmälde är nu åtgärdat:
{fel}

Hälsningar
{webbplats}

---

Hello!

Thank you for letting us know. The problem you reported has now been fixed.

Best regards
{webbplats}",
    'meddelande_amne' => 'Om din felanmälan: {fel} / About your report',
    'meddelande_text' => "Hej!

{text}

Hälsningar
{webbplats}

---

A message about the problem you reported (in Swedish above).",
    'fot' => 'Du får det här mejlet för att du lämnade din e-post i felanmälan hos {webbplats}. Vi använder den bara för besked om felet. / You get this email because you left your address when reporting a problem.',
  ],
];

function service_settings(): array {
  static $s = null;
  if ($s !== null) return $s;
  $f = is_file(SERVICE_SETTINGS_FILE) ? json_decode((string)file_get_contents(SERVICE_SETTINGS_FILE), true) : [];
  if (!is_array($f)) { error_log('[cms] cms/site/service.json är trasig.'); $f = []; }
  $s = array_merge(SERVICE_DEFAULTS, $f);
  // array_replace, inte array_merge: tidsmal har siffror som nycklar (prioriteten), som array_merge skulle numrera om.
  foreach (['falt', 'arbetsgang', 'tidsmal', 'besked'] as $k) $s[$k] = array_replace(SERVICE_DEFAULTS[$k], is_array($f[$k] ?? null) ? $f[$k] : []);
  if ($s['namn'] === '') $s['namn'] = config()['site_name'] . ' Service';
  return $s;
}

// Besked till gästen med e-post (2.2). $typ = 'meddelande' (personalen skrev Till gästen; alla gäster på ärendet med
// e-post) eller 'klar' (de som inte redan har fått beskedet). $foto = ett foto i meddelandet (filnamn) som bifogas.
// Skriver en systemrad i ärendet och returnerar hur många som fick mejlet. Ett mejl som inte går iväg stoppar inget.
function service_besked(string $typ, int $id, string $text = '', string $foto = '', ?string $nu = null): int {
  $s = service_settings();
  $b = $s['besked'];
  if (empty($b['epost'])) return 0;
  $a = service_db_arende($id);
  if (!$a) return 0;
  $till = service_besked_mottagare(service_db_anmalningar($id), $typ === 'klar');
  if (!$till) return 0;
  [$amne, $kropp] = service_besked_mejl($typ, $a, $text, $b, (string)config()['site_name']);
  $bilagor = [];
  if ($foto !== '' && ($p = service_photo_path($foto)) && filesize($p) < 8 * 1024 * 1024)
    $bilagor[] = ['name' => 'foto.jpg', 'mime' => 'image/jpeg', 'data' => (string)file_get_contents($p)];
  $svar = (string)($b['svara_till'] ?? '');
  $ok = 0;
  $gjorda = [];
  foreach ($till as $epost => $anm) {
    if (send_mail($epost, $amne, $kropp, ['reply_to' => $svar, 'attachments' => $bilagor])) { $ok++; $gjorda = array_merge($gjorda, $anm); }
  }
  $nu ??= date('c');
  if ($typ === 'klar') service_db_besked_markera($gjorda, $nu);
  $n = count($till);
  $vad = $typ === 'klar' ? 'Besked om att det är åtgärdat' : 'Meddelandet';
  $rad = $ok === $n ? "$vad skickades med e-post till " . ($n === 1 ? 'gästen' : "$n gäster") . '.'
    : ($ok ? "$vad skickades med e-post till $ok av $n gäster." : "$vad gick inte att skicka med e-post.");
  service_db_meddela($id, ['typ' => 'system', 'handelse' => 'besked', 'text' => $rad, 'skapad' => $nu], false);
  return $ok;
}

// Mejl till ledningen om ett nytt tillbud (2.4.1), med fotot som bilaga. Tidslinjen får en rad. Returnerar antal skickade.
function service_tillbud_meddela(int $id, array $me, string $foto = ''): int {
  $s = service_settings();
  $till = [];
  foreach (preg_split('/[,;\s]+/', (string)($s['arbetsgang']['tillbud_epost'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $e)
    if (filter_var($e, FILTER_VALIDATE_EMAIL)) $till[mb_strtolower($e)] = true;
  $a = service_db_arende($id);
  if (!$till || !$a) return 0;
  $lank = rtrim((string)config()['site_url'], '/') . ($s['adress'] ?: '/cms/app.php?m=service') . '#/arende/' . $id;
  [$amne, $kropp] = service_tillbud_mejl($a, (string)($me['namn'] ?? ''), (string)config()['site_name'], $lank);
  $bilagor = [];
  if ($foto !== '' && ($p = service_photo_path($foto)) && filesize($p) < 8 * 1024 * 1024)
    $bilagor[] = ['name' => 'foto.jpg', 'mime' => 'image/jpeg', 'data' => (string)file_get_contents($p)];
  $ok = 0;
  foreach (array_keys($till) as $e) if (send_mail($e, $amne, $kropp, ['attachments' => $bilagor])) $ok++;
  service_db_meddela($id, ['typ' => 'system', 'handelse' => 'besked', 'skapad' => date('c'),
    'text' => $ok ? 'Ledningen fick besked med e-post.' : 'Mejlet till ledningen gick inte att skicka.'], false);
  return $ok;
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
    foreach (service_db_rutin_rensa(date('Y-m-d', time() - SERVICE_RUTIN_KEEP_DAYS * 86400)) as $f) if (service_rutin_filnamn($f) !== '') @unlink(SERVICE_RUTIN_DIR . "/$f");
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

// ---- Rutinerna (2.1) ----

// Sökvägen till en av rutinernas filer, eller null.
function service_rutin_fil_path(string $f): ?string {
  if (service_rutin_filnamn($f) === '') return null;
  $p = SERVICE_RUTIN_DIR . "/$f";
  return is_file($p) ? $p : null;
}

function service_rutin_mapp(): void {
  if (!is_dir(SERVICE_RUTIN_DIR)) mkdir(SERVICE_RUTIN_DIR, 0775, true);
}

// En instruktionsbild eller -video från admin. Bilder krymps som formulärens. Returnerar filnamnet (h-<slump>.<typ>).
function service_rutin_spara_hjalp(array $file): string {
  service_rutin_mapp();
  $slump = bin2hex(random_bytes(8));
  $tmp = (string)($file['tmp_name'] ?? '');
  $mime = $tmp !== '' && is_file($tmp) ? (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
  if (in_array($mime, ['video/mp4', 'video/webm', 'video/quicktime'], true)) {
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) throw new InvalidArgumentException('Videon kunde inte laddas upp.');
    if ((int)$file['size'] > SERVICE_RUTIN_VIDEO_MAX) throw new InvalidArgumentException('Videon är för stor (max ' . (SERVICE_RUTIN_VIDEO_MAX >> 20) . ' MB).');
    $namn = "h-$slump." . ($mime === 'video/webm' ? 'webm' : 'mp4');
    if (!move_uploaded_file($tmp, SERVICE_RUTIN_DIR . "/$namn")) throw new InvalidArgumentException('Videon kunde inte sparas.');
    return $namn;
  }
  if (in_array((int)($file['error'] ?? 0), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('Filen är för stor för servern (max ' . ini_get('upload_max_filesize') . ').');
  $data = form_image($file, $err);
  if ($data === null) throw new InvalidArgumentException($err ?: 'Bilden kunde inte sparas.');
  file_put_contents(SERVICE_RUTIN_DIR . "/h-$slump.jpg", $data);
  return "h-$slump.jpg";
}

// Ett foto från en körning (ett fotosteg eller fotot när allt är klart). $vad = stegets id eller "slut".
function service_rutin_spara_foto(int $korning, string $vad, array $file): string {
  $data = form_image($file, $err);
  if ($data === null) throw new InvalidArgumentException($err ?: 'Fotot kunde inte sparas.');
  service_rutin_mapp();
  $namn = "k$korning-" . preg_replace('/[^a-z0-9]/', '', strtolower($vad)) . bin2hex(random_bytes(2)) . '.jpg';
  file_put_contents(SERVICE_RUTIN_DIR . "/$namn", $data);
  return $namn;
}

// Skickar en av rutinernas filer, med Range (Safari kräver det för att spela video).
function service_rutin_skicka_fil(string $p): never {
  $typ = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'mp4' => 'video/mp4', 'webm' => 'video/webm'][pathinfo($p, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
  $storlek = filesize($p);
  $fran = 0; $till = $storlek - 1;
  header("Content-Type: $typ");
  header('X-Content-Type-Options: nosniff');
  header('Cache-Control: private, max-age=86400');
  header('Accept-Ranges: bytes');
  if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') { $fran = max(0, $storlek - (int)$m[2]); } else { $fran = (int)$m[1]; if ($m[2] !== '') $till = min($till, (int)$m[2]); }
    if ($fran > $till || $fran >= $storlek) { http_response_code(416); header("Content-Range: bytes */$storlek"); exit; }
    http_response_code(206);
    header("Content-Range: bytes $fran-$till/$storlek");
  }
  header('Content-Length: ' . ($till - $fran + 1));
  $f = fopen($p, 'rb');
  fseek($f, $fran);
  $kvar = $till - $fran + 1;
  while ($kvar > 0 && !feof($f)) { $bit = fread($f, min(65536, $kvar)); echo $bit; $kvar -= strlen($bit); }
  fclose($f);
  exit;
}

// Dagens rutiner för appen: de som görs i dag och de som görs vid behov, med körningens förlopp. Varje rad: rutinen,
// min (given till mig/min roll), totalt (antal steg), korning (eller null), status, sen.
function service_rutiner_idag(array $me, string $nu): array {
  $idag = substr($nu, 0, 10);
  $korningar = [];
  foreach (service_db_korningar($idag, $idag) as $k) $korningar[$k['rutin_id']] = $k;
  $ut = [];
  foreach (service_db_rutiner() as $r) {
    if (!$r['aktiv'] || !$r['version_id']) continue;
    $k = $korningar[$r['id']] ?? null;
    if (!service_rutin_idag($r, $idag) && $r['upprepa'] !== 'behov' && !$k) continue;
    $v = service_db_rutin_version($k['version_id'] ?? $r['version_id']);
    $f = service_rutin_forlopp($v['steg'] ?? [], []);
    $ut[] = ['id' => $r['id'], 'namn' => $r['namn'], 'plats' => $r['plats'], 'start' => $r['start'], 'senast' => $r['senast'],
      'behov' => $r['upprepa'] === 'behov', 'kontroll' => $r['kontroll'], 'min' => service_rutin_min($r, $me), 'totalt' => $f['totalt'],
      'korning' => $k ? array_intersect_key($k, array_flip(['id', 'status', 'klara', 'totalt', 'kvar', 'avvikelser', 'klar', 'klar_namn', 'kontroll_namn'])) : null]
      + service_rutin_status($r, $k, $nu);
  }
  // Sena först, sedan de som inte är klara efter starttid, de klara sist.
  $vikt = fn($x) => [in_array($x['status'], ['klar', 'kontrollerad'], true) ? 1 : 0, $x['behov'] ? 1 : 0, $x['sen'] ? 0 : 1, $x['start'] ?: '99', $x['namn']];
  usort($ut, fn($a, $b) => $vikt($a) <=> $vikt($b));
  return $ut;
}

// En rutin med allt för checklistan: rutinen, stegen (körningens version, annars den nuvarande), körningen och svaren.
function service_rutin_allt(int $id, string $datum): ?array {
  $r = service_db_rutin($id);
  $k = service_db_korning_dag($id, $datum);
  if (!$r && !$k) return null;
  if (!$r) $r = service_db_ut_rutin(service_db_rad('SELECT * FROM ' . service_db_t('rutiner') . ' WHERE id = ?', [$id]));
  $v = service_db_rutin_version($k['version_id'] ?? $r['version_id']);
  return ['rutin' => $r, 'version' => $v ? ['id' => $v['id'], 'nr' => $v['nr']] : null, 'steg' => $v['steg'] ?? [], 'korning' => $k,
    'svar' => $k ? (object)service_db_svar($k['id']) : (object)[]];
}

// Veckan i Planering (2.4). $fran = en dag i veckan (tom = i dag); veckan börjar på måndagen. Per dag:
//   rutiner: [{ id, namn, start, status }], status = klar | kontrollerad | pagar | missad | sen | ej (i dag, inte gjord än) | planerad
//   in: ärenden som kom in den dagen, klara: ärenden som blev klara, uppdrag: återkommande uppdrag som kommer.
// Tillbuden räknas för sig (tillbud: rapporterade den dagen).
function service_vecka(string $fran, string $nu): array {
  $idag = substr($nu, 0, 10);
  $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fran) ? new DateTimeImmutable($fran) : new DateTimeImmutable($idag);
  $man = $d->modify('-' . ((int)$d->format('N') - 1) . ' days');
  $datum = array_map(fn($i) => $man->modify("+$i days")->format('Y-m-d'), range(0, 6));
  $till = $datum[6];
  $dagar = [];
  foreach ($datum as $x) $dagar[$x] = ['datum' => $x, 'rutiner' => [], 'in' => [], 'klara' => [], 'tillbud' => [], 'uppdrag' => []];

  $korningar = [];
  foreach (service_db_korningar($datum[0], $till) as $k) $korningar[$k['rutin_id']][$k['datum']] = $k;
  foreach (service_db_rutiner() as $r) {
    if (!$r['version_id']) continue;
    $skapad = substr((string)($r['skapad'] ?? ''), 0, 10);
    foreach ($datum as $x) {
      $k = $korningar[$r['id']][$x] ?? null;
      if (!$k && (!service_rutin_idag($r, $x) || ($skapad !== '' && $x < $skapad))) continue;
      if ($k) $st = $k['status'] === 'pagar' && $x < $idag ? 'missad' : $k['status'];
      elseif ($x < $idag) $st = 'missad';
      elseif ($x > $idag) $st = 'planerad';
      else $st = service_rutin_status($r, null, $nu)['sen'] ? 'sen' : 'ej';
      if ($st === 'pagar' && $x === $idag && service_rutin_status($r, $k, $nu)['sen']) $st = 'sen';
      $dagar[$x]['rutiner'][] = ['id' => $r['id'], 'namn' => $r['namn'], 'start' => $r['start'], 'status' => $st, 'korning' => $k['id'] ?? null];
    }
  }
  foreach ($dagar as &$dag) usort($dag['rutiner'], fn($a, $b) => [$a['start'] ?: '99', $a['namn']] <=> [$b['start'] ?: '99', $b['namn']]);
  unset($dag);

  $t = service_db_t('arenden');
  $a0 = service_db_tid($datum[0] . 'T00:00:00' . substr($nu, 19));
  $a1 = service_db_tid($man->modify('+7 days')->format('Y-m-d') . 'T00:00:00' . substr($nu, 19));
  $rader = service_db_rader("SELECT * FROM $t WHERE (skapad >= ? AND skapad < ?) OR (klar >= ? AND klar < ?) ORDER BY skapad", [$a0, $a1, $a0, $a1]);
  foreach ($rader as $rad) {
    $a = service_db_ut_arende($rad);
    $kort = ['id' => $a['id'], 'typ' => $a['typ'], 'rubrik' => $a['rubrik'], 'plats' => $a['plats'], 'sak' => $a['sak'],
      'problem' => $a['problem'], 'nummer' => $a['nummer'], 'status' => $a['status'], 'prio' => $a['prio']];
    $s = substr($a['skapad'], 0, 10);
    if (isset($dagar[$s])) $dagar[$s][$a['typ'] === 'tillbud' ? 'tillbud' : 'in'][] = $kort;
    $k = substr($a['klar'], 0, 10);
    if ($a['typ'] !== 'tillbud' && $a['klar'] !== '' && in_array($a['status'], SERVICE_STANGDA, true) && isset($dagar[$k])) $dagar[$k]['klara'][] = $kort;
  }

  foreach (service_db_regler() as $r) {
    for ($k = $r['k'], $n = 0; $n < 40; $k++, $n++) {
      $x = service_period_datum($r['start'], $r['upprepa'], $k);
      if ($x > $till) break;
      if ($x >= $datum[0] && $x >= $idag) $dagar[$x]['uppdrag'][] = ['id' => $r['id'], 'rubrik' => $r['rubrik'], 'plats' => $r['plats']];
    }
  }
  return ['fran' => $datum[0], 'till' => $till, 'vecka' => (int)$man->format('W'), 'idag' => $idag, 'dagar' => array_values($dagar)];
}
