<?php
// Modulen "service": databasen (2.0). Allt som skiljer MySQL/MariaDB från SQLite finns i den här filen.
//
// Inställningen i cms/site/config.php (och config.server.php), utanför git:
//   'service_db' => ['driver' => 'mysql', 'host' => '…', 'namn' => '…', 'anvandare' => '…', 'losenord' => '…'],
//   'service_db' => ['driver' => 'sqlite', 'fil' => 'service/service.sqlite'],   // fil relativt cms/storage/
// Frivilligt: 'port', och 'prefix' (tabellernas förled, standard service_) om databasen delas med annat.
//
// MySQL/MariaDB är det vanliga (de flesta webbhotell har det). SQLite används lokalt och i testerna.
// Tider sparas som 'YYYY-MM-DD HH:MM:SS' i UTC (service_db_tid / service_db_iso), så att de sorteras rätt också över
// sommartidsbytet. Inga datum- eller JSON-funktioner i SQL och ingen upsert: bara SQL som fungerar i båda.
// Kräver PHP 8.1+ (one.com kör 8.2).
declare(strict_types=1);

const SERVICE_DB_PREFIX = 'service_';

// Anslutningen som används: [pdo, driver, prefix]. service_db_anvand() sätter den (tester, import), annars ansluter
// service_db() med inställningen första gången.
function service_db_lage(?array $nytt = null, bool $glom = false): ?array {
  static $lage = null;
  if ($glom) $lage = null;
  if ($nytt !== null) $lage = $nytt;
  return $lage;
}

// Ansluter med en inställning som service_db. Kastar RuntimeException med ett begripligt fel (utan lösenordet).
function service_db_anslut(array $c): PDO {
  $driver = (string)($c['driver'] ?? 'mysql');
  $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
  try {
    if ($driver === 'sqlite') {
      $fil = (string)($c['fil'] ?? 'service/service.sqlite');
      if ($fil !== ':memory:' && !preg_match('~^([a-z]:)?[/\\\\]~i', $fil)) $fil = (defined('STORAGE_DIR') ? STORAGE_DIR : sys_get_temp_dir()) . '/' . $fil;
      if ($fil !== ':memory:' && !is_dir(dirname($fil))) mkdir(dirname($fil), 0775, true);
      $pdo = new PDO('sqlite:' . $fil, null, null, $opt);
      $pdo->exec('PRAGMA foreign_keys = ON');
      $pdo->exec('PRAGMA busy_timeout = 5000');
      if ($fil !== ':memory:') $pdo->query('PRAGMA journal_mode = WAL')->fetchColumn();
      return $pdo;
    }
    if ($driver !== 'mysql') throw new RuntimeException("Okänd databas: $driver (mysql eller sqlite).");
    foreach (['host', 'namn', 'anvandare'] as $k) if (trim((string)($c[$k] ?? '')) === '') throw new RuntimeException("service_db saknar $k.");
    $dsn = 'mysql:host=' . $c['host'] . (!empty($c['port']) ? ';port=' . (int)$c['port'] : '') . ';dbname=' . $c['namn'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, (string)$c['anvandare'], (string)($c['losenord'] ?? ''), $opt + [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 10]);
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO', time_zone = '+00:00'");
    return $pdo;
  } catch (PDOException $e) {
    $msg = $e->getMessage();
    if (isset($c['losenord']) && $c['losenord'] !== '') $msg = str_replace((string)$c['losenord'], '***', $msg);
    throw new RuntimeException('Serviceappen kommer inte åt databasen: ' . $msg);
  }
}

// Använd den här anslutningen (tester, import, verktyg).
function service_db_anvand(PDO $pdo, string $prefix = SERVICE_DB_PREFIX): void {
  if (!preg_match('/^[a-z][a-z0-9_]{0,20}$/', $prefix)) throw new InvalidArgumentException('Ogiltigt prefix.');
  service_db_lage(['pdo' => $pdo, 'driver' => (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME), 'prefix' => $prefix, 'schema' => null]);
}

// Är databasen inställd i config.php?
function service_db_installd(): bool {
  return service_db_lage() !== null || (function_exists('config') && is_array(config()['service_db'] ?? null));
}

function service_db(): PDO {
  if (!service_db_lage()) {
    $c = function_exists('config') ? (config()['service_db'] ?? null) : null;
    if (!is_array($c)) throw new RuntimeException('Serviceappens databas är inte inställd (service_db i cms/site/config.php).');
    service_db_anvand(service_db_anslut($c), (string)($c['prefix'] ?? SERVICE_DB_PREFIX));
    service_db_schema();
  }
  return service_db_lage()['pdo'];
}

function service_db_driver(): string { service_db(); return service_db_lage()['driver']; }

// Tabellens fulla namn: service_db_t('arenden') = service_arenden.
function service_db_t(string $tabell): string {
  service_db();
  return service_db_lage()['prefix'] . $tabell;
}

// ---- Det som skiljer sig ----

// Byter platshållarna i en CREATE TABLE mot rätt typer: {id} auto-id, {ref} heltal som pekar på ett id, {tid} tid,
// {str:N} kort text, {text} lång text, {int} heltal, {t:namn} tabellnamn, {svans} efter tabellen.
function service_db_sql(string $sql): string {
  $my = service_db_driver() === 'mysql';
  $sql = preg_replace_callback('/\{t:([a-z_]+)\}/', fn($m) => service_db_t($m[1]), $sql);
  $sql = preg_replace_callback('/\{str:(\d+)\}/', fn($m) => $my ? "VARCHAR({$m[1]})" : 'TEXT', $sql);
  return strtr($sql, $my ? [
    '{id}' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', '{ref}' => 'INT UNSIGNED', '{tid}' => 'DATETIME',
    '{text}' => 'MEDIUMTEXT', '{int}' => 'INT', '{svans}' => ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
  ] : [
    '{id}' => 'INTEGER PRIMARY KEY AUTOINCREMENT', '{ref}' => 'INTEGER', '{tid}' => 'TEXT', '{text}' => 'TEXT', '{int}' => 'INTEGER', '{svans}' => '',
  ]);
}

// Radlåset i en SELECT inom service_db_tx (SQLite låser hela databasen i transaktionen i stället).
function service_db_las(): string { return service_db_driver() === 'mysql' ? ' FOR UPDATE' : ''; }

// Ett index. MySQL har inte CREATE INDEX IF NOT EXISTS, så där tål det att indexet redan finns.
function service_db_index(string $tabell, string $namn, string $kolumner, bool $unikt = false): void {
  $u = $unikt ? 'UNIQUE ' : '';
  $t = service_db_t($tabell);
  $n = service_db_lage()['prefix'] . $namn;
  if (service_db_driver() === 'sqlite') { service_db()->exec("CREATE {$u}INDEX IF NOT EXISTS $n ON $t ($kolumner)"); return; }
  try {
    service_db()->exec("CREATE {$u}INDEX $n ON $t ($kolumner)");
  } catch (PDOException $e) {
    if ((int)($e->errorInfo[1] ?? 0) !== 1061) throw $e;   // 1061 = indexet finns redan
  }
}

// Bröt raden mot ett unikt index (samma fel öppet två gånger, samma inskick två gånger)?
function service_db_dubblett(PDOException $e): bool {
  return ($e->errorInfo[0] ?? '') === '23000' || (string)$e->getCode() === '23000';
}

// Ska transaktionen göras om? Dubblett (två gjorde samma sak samtidigt) eller deadlock/låsväntan i MySQL.
function service_db_forsok_igen(PDOException $e): bool {
  return service_db_dubblett($e) || in_array($e->errorInfo[0] ?? '', ['40001'], true) || in_array((int)($e->errorInfo[1] ?? 0), [1205, 1213], true);
}

// Kör $fn i en transaktion och returnerar dess värde. SQLite: BEGIN IMMEDIATE (en skrivare i taget, som filernas lås).
// En transaktion inuti en annan blir en del av den yttre.
function service_db_tx(callable $fn) {
  static $djup = 0;
  $pdo = service_db();
  if ($djup > 0) return $fn();
  $sqlite = service_db_driver() === 'sqlite';
  if ($sqlite) $pdo->exec('BEGIN IMMEDIATE'); else $pdo->beginTransaction();
  $djup++;
  try {
    $r = $fn();
    $djup--;
    if ($sqlite) $pdo->exec('COMMIT'); else $pdo->commit();
    return $r;
  } catch (Throwable $e) {
    $djup = 0;
    try { if ($sqlite) $pdo->exec('ROLLBACK'); else $pdo->rollBack(); } catch (Throwable $x) {}
    throw $e;
  }
}

// ---- Tider ----

// En tid (ISO 8601 som date('c'), eller nu) som databasens UTC-text. '' och null blir null.
function service_db_tid(?string $iso = null): ?string {
  if ($iso === '') return null;
  try {
    $d = $iso === null ? new DateTimeImmutable() : new DateTimeImmutable($iso);
  } catch (Exception $e) {
    throw new InvalidArgumentException("Ogiltig tid: $iso");
  }
  return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

// Databasens UTC-text som ISO 8601 i webbplatsens tidszon (som date('c')). null blir ''.
function service_db_iso(?string $tid): string {
  if ($tid === null || $tid === '') return '';
  return (new DateTimeImmutable($tid, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('c');
}

// ---- Frågor ----

function service_db_q(string $sql, array $p = []): PDOStatement {
  $st = service_db()->prepare($sql);
  $st->execute($p);
  return $st;
}

function service_db_rader(string $sql, array $p = []): array { return service_db_q($sql, $p)->fetchAll(); }
function service_db_rad(string $sql, array $p = []): ?array { $r = service_db_q($sql, $p)->fetch(); return $r === false ? null : $r; }
function service_db_varde(string $sql, array $p = []) { $v = service_db_q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

// INSERT av en rad (kolumn => värde). Returnerar det nya id:t (0 om tabellen inte har auto-id).
function service_db_in(string $tabell, array $rad): int {
  $k = array_keys($rad);
  service_db_q('INSERT INTO ' . service_db_t($tabell) . ' (' . implode(', ', $k) . ') VALUES (' . implode(', ', array_fill(0, count($k), '?')) . ')', array_values($rad));
  return (int)service_db()->lastInsertId();
}

// UPDATE av en rad med id (kolumn => värde).
function service_db_upp(string $tabell, $id, array $rad, string $idKolumn = 'id'): void {
  if (!$rad) return;
  $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($rad)));
  service_db_q('UPDATE ' . service_db_t($tabell) . " SET $set WHERE $idKolumn = ?", [...array_values($rad), $id]);
}

// ---- Schemat ----

function service_db_meta(string $nyckel): ?string {
  return service_db_varde('SELECT varde FROM ' . service_db_t('meta') . ' WHERE nyckel = ?', [$nyckel]);
}

function service_db_meta_satt(string $nyckel, ?string $varde): void {
  service_db_q('DELETE FROM ' . service_db_t('meta') . ' WHERE nyckel = ?', [$nyckel]);
  if ($varde !== null) service_db_in('meta', ['nyckel' => $nyckel, 'varde' => $varde]);
}

// Stegen som bygger databasen. Lägg till nya steg sist (rutiner, tillbud …); ändra aldrig ett steg som redan körts.
function service_db_steg(): array {
  return [
    1 => function () {
      $pdo = service_db();
      foreach ([
        'CREATE TABLE IF NOT EXISTS {t:meta} (nyckel {str:60} NOT NULL PRIMARY KEY, varde {text}){svans}',
        // Personalen. roll: se modulen. omraden = JSON-lista (tom = alla). borttagen: personen syns inte längre men namnet
        // finns kvar på det personen gjort.
        'CREATE TABLE IF NOT EXISTS {t:personal} (id {str:16} NOT NULL PRIMARY KEY, namn {str:60} NOT NULL, hash {str:255} NOT NULL,
          roll {str:20} NOT NULL, omraden {text}, slutdatum {str:10}, skapad {tid}, senast {tid}, borttagen {tid}){svans}',
        'CREATE TABLE IF NOT EXISTS {t:inloggad} (id {str:16} NOT NULL PRIMARY KEY, personal_id {str:16} NOT NULL, hash {str:64} NOT NULL,
          utgar {tid} NOT NULL, FOREIGN KEY (personal_id) REFERENCES {t:personal} (id) ON DELETE CASCADE){svans}',
        'CREATE TABLE IF NOT EXISTS {t:aterkommande} (id {id}, rubrik {str:120} NOT NULL, plats {str:200} NOT NULL, text {text},
          prio {int} NOT NULL DEFAULT 0, tilldelad {str:16}, start {str:10} NOT NULL, upprepa {str:10} NOT NULL, k {int} NOT NULL DEFAULT 0,
          skapad_av {str:16}, skapad {tid}){svans}',
        // Ärendena. oppen_nyckel = sha1(service_nyckel) medan ett fel är öppet, annars NULL: det unika indexet hindrar två öppna
        // ärenden för samma fel. andrad = senaste ändringen (listans uppdatering).
        'CREATE TABLE IF NOT EXISTS {t:arenden} (id {id}, skapad {tid} NOT NULL, andrad {tid} NOT NULL, typ {str:10} NOT NULL,
          rubrik {str:120} NOT NULL DEFAULT \'\', plats {str:200} NOT NULL DEFAULT \'\', sak {str:200} NOT NULL DEFAULT \'\',
          problem {str:200} NOT NULL DEFAULT \'\', nummer {str:30} NOT NULL DEFAULT \'\', text {text}, kalla {str:10} NOT NULL,
          skapad_av {str:16}, status {str:12} NOT NULL, prio {int} NOT NULL DEFAULT 0, tilldelad {str:16}, av {str:16}, tagen {tid},
          klar {tid}, verifierad {tid}, verifierad_av {str:16}, kategori {str:40}, regel_id {ref}, oppen_nyckel {str:40}){svans}',
        'CREATE TABLE IF NOT EXISTS {t:anmalningar} (id {id}, arende_id {ref} NOT NULL, entry {str:40}, tid {tid} NOT NULL,
          text {text}, namn {str:100} NOT NULL DEFAULT \'\', telefon {str:40} NOT NULL DEFAULT \'\', epost {str:200} NOT NULL DEFAULT \'\',
          bilder {text}, besked_skickat {tid}, FOREIGN KEY (arende_id) REFERENCES {t:arenden} (id) ON DELETE CASCADE){svans}',
        // Chatt och logg i en tidslinje. typ: intern | gast (till gästen) | system. handelse = vad en systemrad betyder.
        'CREATE TABLE IF NOT EXISTS {t:meddelanden} (id {id}, arende_id {ref} NOT NULL, avsandare {str:16}, avsandare_namn {str:60} NOT NULL DEFAULT \'\',
          typ {str:10} NOT NULL, handelse {str:30}, text {text}, skapad {tid} NOT NULL,
          FOREIGN KEY (arende_id) REFERENCES {t:arenden} (id) ON DELETE CASCADE){svans}',
        'CREATE TABLE IF NOT EXISTS {t:bilagor} (id {id}, meddelande_id {ref} NOT NULL, fil {str:100} NOT NULL,
          FOREIGN KEY (meddelande_id) REFERENCES {t:meddelanden} (id) ON DELETE CASCADE){svans}',
        'CREATE TABLE IF NOT EXISTS {t:last} (personal_id {str:16} NOT NULL, arende_id {ref} NOT NULL, last_till {ref} NOT NULL,
          PRIMARY KEY (personal_id, arende_id), FOREIGN KEY (personal_id) REFERENCES {t:personal} (id) ON DELETE CASCADE,
          FOREIGN KEY (arende_id) REFERENCES {t:arenden} (id) ON DELETE CASCADE){svans}',
      ] as $sql) $pdo->exec(service_db_sql($sql));
      service_db_index('arenden', 'arenden_oppen', 'oppen_nyckel', true);
      service_db_index('arenden', 'arenden_lista', 'status, prio, skapad');
      service_db_index('arenden', 'arenden_andrad', 'andrad');
      service_db_index('anmalningar', 'anmalningar_entry', 'entry', true);
      service_db_index('anmalningar', 'anmalningar_arende', 'arende_id');
      service_db_index('meddelanden', 'meddelanden_arende', 'arende_id, id');
      service_db_index('bilagor', 'bilagor_meddelande', 'meddelande_id');
      service_db_index('inloggad', 'inloggad_personal', 'personal_id');
    },
    // 2.1: rutinerna. En rutin (mall) har versioner av stegen (JSON); en körning är rutinen en viss dag och sparar vilken
    // version som gällde; svaren är en rad per steg. rutiner.version_id = den version som gäller nu.
    2 => function () {
      $pdo = service_db();
      foreach ([
        'CREATE TABLE IF NOT EXISTS {t:rutiner} (id {id}, namn {str:120} NOT NULL, plats {str:200} NOT NULL DEFAULT \'\',
          upprepa {str:10} NOT NULL, dagar {str:20} NOT NULL DEFAULT \'\', manadsdag {int} NOT NULL DEFAULT 0,
          start {str:5} NOT NULL DEFAULT \'\', senast {str:5} NOT NULL DEFAULT \'\', fran {str:5} NOT NULL DEFAULT \'\',
          till {str:5} NOT NULL DEFAULT \'\', roll {str:20} NOT NULL DEFAULT \'\', person {str:16} NOT NULL DEFAULT \'\',
          kontroll {int} NOT NULL DEFAULT 0, slutfoto {int} NOT NULL DEFAULT 0, aktiv {int} NOT NULL DEFAULT 1, version_id {ref},
          skapad {tid}, andrad {tid}, borttagen {tid}){svans}',
        'CREATE TABLE IF NOT EXISTS {t:rutin_versioner} (id {id}, rutin_id {ref} NOT NULL, nr {int} NOT NULL, steg {text} NOT NULL,
          skapad {tid}, skapad_av {str:60}, FOREIGN KEY (rutin_id) REFERENCES {t:rutiner} (id) ON DELETE CASCADE){svans}',
        // status: pagar | klar | kontrollerad. Namnen sparas, så att rapporten stämmer även om personen tas bort.
        'CREATE TABLE IF NOT EXISTS {t:rutin_korningar} (id {id}, rutin_id {ref} NOT NULL, version_id {ref} NOT NULL,
          datum {str:10} NOT NULL, status {str:12} NOT NULL, startad {tid}, startad_av {str:16}, klar {tid}, klar_av {str:16},
          klar_namn {str:60} NOT NULL DEFAULT \'\', signatur {str:100}, slutfoto {str:100}, kontroll {tid}, kontroll_av {str:16},
          kontroll_namn {str:60} NOT NULL DEFAULT \'\', kontroll_text {text}, andrad {tid},
          FOREIGN KEY (rutin_id) REFERENCES {t:rutiner} (id) ON DELETE CASCADE,
          FOREIGN KEY (version_id) REFERENCES {t:rutin_versioner} (id)){svans}',
        'CREATE TABLE IF NOT EXISTS {t:rutin_svar} (id {id}, korning_id {ref} NOT NULL, steg {str:16} NOT NULL, varde {text},
          avvikelse {int} NOT NULL DEFAULT 0, foto {str:100}, arende_id {ref}, av {str:16}, av_namn {str:60} NOT NULL DEFAULT \'\',
          tid {tid}, FOREIGN KEY (korning_id) REFERENCES {t:rutin_korningar} (id) ON DELETE CASCADE){svans}',
      ] as $sql) $pdo->exec(service_db_sql($sql));
      service_db_index('rutin_versioner', 'rutin_versioner_rutin', 'rutin_id, nr', true);
      service_db_index('rutin_korningar', 'rutin_korningar_dag', 'rutin_id, datum', true);
      service_db_index('rutin_korningar', 'rutin_korningar_datum', 'datum');
      service_db_index('rutin_svar', 'rutin_svar_steg', 'korning_id, steg', true);
    },
    // 2.4: inköpets belopp och attest (inom | vantar | godkand | avslagen), och tillbuden (ärenden med typ tillbud):
    // när det hände, hur allvarligt det kunde ha blivit (1–3) och om någon skadades.
    3 => function () {
      foreach (['inkop_belopp {int}', 'inkop_attest {str:10}', 'inkop_attest_av {str:16}', 'tillbud_nar {tid}',
        'tillbud_allvar {int} NOT NULL DEFAULT 0', 'tillbud_skada {int} NOT NULL DEFAULT 0'] as $kolumn)
        service_db()->exec(service_db_sql("ALTER TABLE {t:arenden} ADD COLUMN $kolumn"));
      service_db_index('arenden', 'arenden_typ', 'typ, status');
    },
  ];
}

// Schemats version i databasen (0 = tom).
function service_db_version(): int {
  try {
    return (int)(service_db_meta('schema') ?? 0);
  } catch (PDOException $e) {
    return 0;   // tabellen meta finns inte än
  }
}

// Kör de steg som saknas. Två anrop samtidigt väntar på varandra (MySQL: GET_LOCK, SQLite: transaktionen).
function service_db_schema(): void {
  $lage = service_db_lage();
  $steg = service_db_steg();
  $sista = max(array_keys($steg));
  if (($lage['schema'] ?? null) === $sista) return;
  $pdo = $lage['pdo'];
  $my = $lage['driver'] === 'mysql';
  $las = 'service_schema_' . $lage['prefix'];
  if ($my && (int)$pdo->query('SELECT GET_LOCK(' . $pdo->quote($las) . ', 30)')->fetchColumn() !== 1) throw new RuntimeException('Databasen uppdateras redan. Försök igen.');
  try {
    if (!$my) $pdo->exec('BEGIN IMMEDIATE');
    for ($v = service_db_version() + 1; $v <= $sista; $v++) {
      $steg[$v]();
      service_db_meta_satt('schema', (string)$v);
    }
    if (!$my) $pdo->exec('COMMIT');
  } catch (Throwable $e) {
    if (!$my) try { $pdo->exec('ROLLBACK'); } catch (Throwable $x) {}
    throw $e;
  } finally {
    if ($my) $pdo->query('SELECT RELEASE_LOCK(' . $pdo->quote($las) . ')')->fetchColumn();
  }
  $lage['schema'] = $sista;
  service_db_lage($lage);
}

// Alla modulens tabeller, i en ordning där en tabell bara pekar på tabeller före den (för export, import och tester).
const SERVICE_DB_TABELLER = ['meta', 'personal', 'inloggad', 'aterkommande', 'arenden', 'anmalningar', 'meddelanden', 'bilagor', 'last',
  'rutiner', 'rutin_versioner', 'rutin_korningar', 'rutin_svar'];

// Tar bort modulens tabeller (bara tester och verktyg).
function service_db_ta_bort_allt(): void {
  foreach (array_reverse(SERVICE_DB_TABELLER) as $t) service_db()->exec('DROP TABLE IF EXISTS ' . service_db_t($t));
  $lage = service_db_lage();
  $lage['schema'] = null;
  service_db_lage($lage);
}
