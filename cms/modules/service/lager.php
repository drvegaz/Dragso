<?php
// Modulen "service": ärenden, meddelanden, personal och inloggningar i databasen (2.0). Bygger på db.php.
//
// Ett ärende ut ur lagret (tider som date('c') i webbplatsens tidszon, tomma id:n som ''):
//   { id, skapad, andrad, typ: fel|uppdrag, rubrik, plats, sak, problem, nummer, text, kalla: gast|personal, skapad_av,
//     status, prio, tilldelad, av, tagen, klar, verifierad, verifierad_av, kategori, regel_id, inkop_belopp, inkop_attest,
//     inkop_attest_av, tillbud_nar, tillbud_allvar, tillbud_skada }
// skapad_av, tilldelad, av, verifierad_av och inkop_attest_av är personalens id. Meddelanden sparar dessutom namnet som det var då.
// Statusarna: ny, tilldelad, pagar, inkop (väntar på inköp), klar, verifierad.
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/logik.php';

const SERVICE_STATUSAR = ['ny', 'tilldelad', 'pagar', 'inkop', 'klar', 'verifierad'];
const SERVICE_STANGDA = ['klar', 'verifierad'];
const SERVICE_MEDDELANDE_TYPER = ['intern', 'gast', 'system'];
// Kolumnerna i service_arenden som ett ärende består av (utom id).
const SERVICE_ARENDE_FALT = ['skapad', 'andrad', 'typ', 'rubrik', 'plats', 'sak', 'problem', 'nummer', 'text', 'kalla', 'skapad_av',
  'status', 'prio', 'tilldelad', 'av', 'tagen', 'klar', 'verifierad', 'verifierad_av', 'kategori', 'regel_id',
  'inkop_belopp', 'inkop_attest', 'inkop_attest_av', 'tillbud_nar', 'tillbud_allvar', 'tillbud_skada'];
const SERVICE_TID_FALT = ['skapad', 'andrad', 'tagen', 'klar', 'verifierad', 'tillbud_nar'];
const SERVICE_ID_FALT = ['skapad_av', 'tilldelad', 'av', 'verifierad_av', 'inkop_attest_av'];

// Text som sparas: alltid giltig UTF-8 (felaktiga byte byts ut), så att en trasig rad aldrig stoppar JSON-svaren.
function service_db_text($v): string { return mb_scrub((string)$v, 'UTF-8'); }

// ---- Ärenden ----

// Nyckeln för det unika indexet: sha1(service_nyckel) för ett öppet fel, annars null.
function service_db_oppen_nyckel(array $a): ?string {
  if (($a['typ'] ?? 'fel') !== 'fel' || in_array($a['status'] ?? 'ny', SERVICE_STANGDA, true)) return null;
  return sha1(service_nyckel($a));
}

function service_db_ut_arende(array $r): array {
  $a = ['id' => (int)$r['id']];
  foreach (SERVICE_ARENDE_FALT as $k) $a[$k] = $r[$k] ?? null;
  foreach (SERVICE_TID_FALT as $k) $a[$k] = service_db_iso($a[$k]);
  foreach (SERVICE_ID_FALT as $k) $a[$k] = (string)($a[$k] ?? '');
  foreach (['rubrik', 'plats', 'sak', 'problem', 'nummer', 'text', 'kategori', 'inkop_attest'] as $k) $a[$k] = (string)($a[$k] ?? '');
  foreach (['prio', 'tillbud_allvar', 'tillbud_skada'] as $k) $a[$k] = (int)$a[$k];
  $a['inkop_belopp'] = $a['inkop_belopp'] === null ? null : (int)$a['inkop_belopp'];
  $a['regel_id'] = $a['regel_id'] === null ? null : (int)$a['regel_id'];
  return $a;
}

// Ärendets fält som databasrad (bara de fält som finns i $a).
function service_db_in_arende(array $a): array {
  $r = [];
  foreach (SERVICE_ARENDE_FALT as $k) {
    if (!array_key_exists($k, $a)) continue;
    $v = $a[$k];
    if (in_array($k, SERVICE_TID_FALT, true)) $v = service_db_tid($v === null ? '' : (string)$v);
    elseif (in_array($k, SERVICE_ID_FALT, true) || $k === 'kategori') $v = ($v === null || $v === '') ? null : (string)$v;
    elseif (in_array($k, ['prio', 'tillbud_allvar', 'tillbud_skada'], true)) $v = (int)$v;
    elseif ($k === 'regel_id' || $k === 'inkop_belopp') $v = $v === null || $v === '' ? null : (int)$v;
    elseif ($k === 'inkop_attest') $v = $v === null || $v === '' ? null : (string)$v;
    else $v = service_db_text($v);
    $r[$k] = $v;
  }
  if (isset($r['status']) && !in_array($r['status'], SERVICE_STATUSAR, true)) throw new InvalidArgumentException('Okänd status: ' . $r['status']);
  return $r;
}

function service_db_arende(int $id, bool $las = false): ?array {
  $r = service_db_rad('SELECT * FROM ' . service_db_t('arenden') . ' WHERE id = ?' . ($las ? service_db_las() : ''), [$id]);
  return $r ? service_db_ut_arende($r) : null;
}

// Ärendet med anmälningarna och hela tidslinjen.
function service_db_arende_allt(int $id): ?array {
  $a = service_db_arende($id);
  if (!$a) return null;
  return $a + ['anmalningar' => service_db_anmalningar($id), 'meddelanden' => service_db_meddelanden($id)];
}

// Ärenden i Att göra-ordning (prioritet 1 högst, ingen sist, sedan äldst). $f:
//   statusar  => de statusar som ska med (standard: alla öppna)
//   klar_efter => tid: stängda ärenden som blev klara efter den kommer också med
//   for       => personalens id: varje ärende får olasta (andras meddelanden, inte systemrader, efter det personen läst) och senaste (meddelandets id)
//   ids       => bara de här ärendena
// Varje ärende får också antal (gästernas anmälningar).
function service_db_arenden(array $f = []): array {
  $t = service_db_t('arenden');
  $statusar = $f['statusar'] ?? array_values(array_diff(SERVICE_STATUSAR, SERVICE_STANGDA));
  $p = [];
  $villkor = [];
  if ($statusar) {
    $villkor[] = 'a.status IN (' . implode(', ', array_fill(0, count($statusar), '?')) . ')';
    array_push($p, ...$statusar);
  }
  if (!empty($f['klar_efter'])) {
    $villkor[] = '(a.status IN (' . implode(', ', array_fill(0, count(SERVICE_STANGDA), '?')) . ') AND a.klar >= ?)';
    array_push($p, ...SERVICE_STANGDA);
    $p[] = service_db_tid((string)$f['klar_efter']);
  }
  $where = $villkor ? '(' . implode(' OR ', $villkor) . ')' : '1 = 1';
  if (isset($f['ids'])) {
    $ids = array_values(array_map('intval', (array)$f['ids']));
    if (!$ids) return [];
    $where .= ' AND a.id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')';
    array_push($p, ...$ids);
  }
  $extra = '';
  $pf = [];
  if (isset($f['for'])) {
    $m = service_db_t('meddelanden');
    $l = service_db_t('last');
    $extra = ", (SELECT COUNT(*) FROM $m m WHERE m.arende_id = a.id AND m.typ <> 'system' AND (m.avsandare IS NULL OR m.avsandare <> ?)
        AND m.id > COALESCE((SELECT l.last_till FROM $l l WHERE l.personal_id = ? AND l.arende_id = a.id), 0)) AS olasta,
      (SELECT MAX(m2.id) FROM $m m2 WHERE m2.arende_id = a.id) AS senaste";
    $pf = [(string)$f['for'], (string)$f['for']];
  }
  $extra .= ', (SELECT COUNT(*) FROM ' . service_db_t('anmalningar') . ' x WHERE x.arende_id = a.id) AS antal';
  $rader = service_db_rader("SELECT a.*$extra FROM $t a WHERE $where ORDER BY CASE WHEN a.prio = 0 THEN 99 ELSE a.prio END, a.skapad, a.id", [...$pf, ...$p]);
  return array_map(function ($r) use ($f) {
    $a = service_db_ut_arende($r) + ['antal' => (int)$r['antal']];
    if (isset($f['for'])) $a += ['olasta' => (int)$r['olasta'], 'senaste' => (int)($r['senaste'] ?? 0)];
    return $a;
  }, $rader);
}

// Ett nytt ärende med sina första meddelanden. $a = fälten (skapad och andrad sätts till nu om de saknas). Returnerar id.
function service_db_nytt_arende(array $a, array $meddelanden = []): int {
  return service_db_tx(function () use ($a, $meddelanden) {
    $nu = date('c');
    $a += ['skapad' => $nu, 'typ' => 'fel', 'kalla' => 'personal', 'status' => 'ny', 'prio' => 0];
    $a['andrad'] = $a['andrad'] ?? $a['skapad'];
    $rad = service_db_in_arende($a) + ['oppen_nyckel' => service_db_oppen_nyckel($a)];
    $id = isset($a['id']) ? (int)$a['id'] : 0;
    if ($id > 0) $rad = ['id' => $id] + $rad;
    $nyttId = service_db_in('arenden', $rad);
    $id = $id > 0 ? $id : $nyttId;
    foreach ($meddelanden as $m) service_db_meddela($id, $m + ['skapad' => $a['skapad']], false);
    return $id;
  });
}

// Ändrar ett ärende i en transaktion. $fn(ärendet) returnerar [ändrat ärende, nya meddelanden]; bara ändrade fält
// skrivs. Returnerar [ärendet efteråt, de nya meddelandenas id:n]. Kastar om ärendet inte finns.
function service_db_andra(int $id, callable $fn): array {
  return service_db_tx(function () use ($id, $fn) {
    $fore = service_db_arende($id, true);
    if (!$fore) throw new InvalidArgumentException('Ärendet finns inte längre.');
    $r = $fn($fore);
    [$efter, $nya] = [$r[0] ?? $fore, $r[1] ?? []];
    $andrat = [];
    foreach (SERVICE_ARENDE_FALT as $k) if ($k !== 'skapad' && $k !== 'andrad' && array_key_exists($k, $efter) && $efter[$k] !== $fore[$k]) $andrat[$k] = $efter[$k];
    $nu = date('c');
    if ($andrat || $nya) {
      $rad = service_db_in_arende($andrat + ['andrad' => $nu]);
      $rad['oppen_nyckel'] = service_db_oppen_nyckel(array_merge($fore, $andrat));
      service_db_upp('arenden', $id, $rad);
    }
    $mid = [];
    foreach ($nya as $m) $mid[] = service_db_meddela($id, $m + ['skapad' => $nu], false);
    return [service_db_arende($id), $mid];
  });
}

// ---- Meddelanden (chatt och logg) ----

// Ett meddelande på ärendet. $m = { typ: intern|gast|system, text, handelse?, avsandare? (id), avsandare_namn?,
// skapad?, bilagor?: [fil] }. $rora = uppdatera ärendets andrad. Returnerar meddelandets id.
function service_db_meddela(int $arende, array $m, bool $rora = true): int {
  $typ = (string)($m['typ'] ?? '');
  if (!in_array($typ, SERVICE_MEDDELANDE_TYPER, true)) throw new InvalidArgumentException('Okänd typ av meddelande.');
  $text = service_db_text($m['text'] ?? '');
  if (mb_strlen($text) > 5000) throw new InvalidArgumentException('Texten är för lång.');
  return service_db_tx(function () use ($arende, $m, $typ, $text, $rora) {
    $skapad = service_db_tid(isset($m['skapad']) ? (string)$m['skapad'] : null) ?? service_db_tid();
    $rad = ['arende_id' => $arende, 'avsandare' => ($m['avsandare'] ?? '') === '' ? null : (string)$m['avsandare'],
      'avsandare_namn' => mb_substr(service_db_text($m['avsandare_namn'] ?? ''), 0, 60), 'typ' => $typ,
      'handelse' => ($m['handelse'] ?? '') === '' ? null : (string)$m['handelse'], 'text' => $text, 'skapad' => $skapad];
    if (isset($m['id'])) $rad = ['id' => (int)$m['id']] + $rad;
    $id = service_db_in('meddelanden', $rad);
    if (isset($m['id'])) $id = (int)$m['id'];   // MySQL ger inte tillbaka ett id man angett själv
    foreach ($m['bilagor'] ?? [] as $fil) service_db_in('bilagor', ['meddelande_id' => $id, 'fil' => (string)$fil]);
    if ($rora) service_db_upp('arenden', $arende, ['andrad' => $skapad]);
    return $id;
  });
}

// Ärendets tidslinje, äldst först. $efter = bara meddelanden med högre id (polling).
function service_db_meddelanden(int $arende, int $efter = 0): array {
  $rader = service_db_rader('SELECT * FROM ' . service_db_t('meddelanden') . ' WHERE arende_id = ? AND id > ? ORDER BY id', [$arende, $efter]);
  if (!$rader) return [];
  $ids = array_column($rader, 'id');
  $bil = [];
  foreach (service_db_rader('SELECT meddelande_id, fil FROM ' . service_db_t('bilagor') . ' WHERE meddelande_id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') ORDER BY id', $ids) as $b)
    $bil[(int)$b['meddelande_id']][] = (string)$b['fil'];
  return array_map(fn($r) => ['id' => (int)$r['id'], 'arende_id' => (int)$r['arende_id'], 'avsandare' => (string)($r['avsandare'] ?? ''),
    'avsandare_namn' => (string)$r['avsandare_namn'], 'typ' => (string)$r['typ'], 'handelse' => (string)($r['handelse'] ?? ''),
    'text' => (string)($r['text'] ?? ''), 'skapad' => service_db_iso($r['skapad']), 'bilagor' => $bil[(int)$r['id']] ?? []], $rader);
}

// Personen har läst ärendet fram till meddelandet $till (bara framåt).
function service_db_last_satt(string $personal, int $arende, int $till): void {
  service_db_tx(function () use ($personal, $arende, $till) {
    $t = service_db_t('last');
    $nu = service_db_varde("SELECT last_till FROM $t WHERE personal_id = ? AND arende_id = ?" . service_db_las(), [$personal, $arende]);
    if ($nu === null) service_db_in('last', ['personal_id' => $personal, 'arende_id' => $arende, 'last_till' => $till]);
    elseif ((int)$nu < $till) service_db_q("UPDATE $t SET last_till = ? WHERE personal_id = ? AND arende_id = ?", [$till, $personal, $arende]);
  });
}

// ---- Fel från gäster och personal ----

function service_db_anmalningar(int $arende): array {
  return array_map(fn($r) => ['id' => (int)$r['id'], 'entry' => (string)($r['entry'] ?? ''), 'tid' => service_db_iso($r['tid']),
    'text' => (string)($r['text'] ?? ''), 'namn' => (string)$r['namn'], 'telefon' => (string)$r['telefon'], 'epost' => (string)$r['epost'],
    'bilder' => json_decode((string)($r['bilder'] ?? '[]'), true) ?: [], 'besked_skickat' => service_db_iso($r['besked_skickat'])],
    service_db_rader('SELECT * FROM ' . service_db_t('anmalningar') . ' WHERE arende_id = ? ORDER BY id', [$arende]));
}

// Anmälningarna som har fått beskedet om att ärendet är klart (2.2).
function service_db_besked_markera(array $ids, string $nu): void {
  $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
  if (!$ids) return;
  service_db_q('UPDATE ' . service_db_t('anmalningar') . ' SET besked_skickat = ? WHERE id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')',
    array_merge([service_db_tid($nu)], $ids));
}

function service_db_anmalan_in(int $arende, array $x): void {
  service_db_in('anmalningar', ['arende_id' => $arende, 'entry' => ($x['entry'] ?? '') === '' ? null : (string)$x['entry'],
    'tid' => service_db_tid(($x['tid'] ?? '') === '' ? null : (string)$x['tid']), 'text' => service_db_text($x['text'] ?? ''),
    'namn' => mb_substr(service_db_text($x['namn'] ?? ''), 0, 100), 'telefon' => mb_substr((string)($x['telefon'] ?? ''), 0, 40),
    'epost' => mb_substr((string)($x['epost'] ?? ''), 0, 200),
    'bilder' => json_encode(array_values($x['bilder'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
}

// Vilka av formulärets inskick har redan blivit anmälningar? Returnerar [entry => true].
function service_db_sedda(array $entries): array {
  $out = [];
  foreach (array_chunk(array_values(array_unique(array_map('strval', $entries))), 200) as $del)
    foreach (service_db_rader('SELECT entry FROM ' . service_db_t('anmalningar') . ' WHERE entry IN (' . implode(', ', array_fill(0, count($del), '?')) . ')', $del) as $r)
      $out[(string)$r['entry']] = true;
  return $out;
}

// Lägger till ett fel: på det öppna ärendet för samma fel (service_nyckel), annars som ett nytt ärende med status $start.
// $in = { plats, sak, problem, nummer, text?, anmalan?: { entry, tid, text, namn, telefon, epost?, bilder } }.
// $vem = ['id' => …, 'namn' => …] för personalen ([] för en gäst). Returnerar [ärendets id, 'ny' | 'kand' | 'sedd']
// ('sedd' = inskicket var redan en anmälan). Två samtidiga anmälningar av samma fel blir ett ärende: det unika indexet
// avvisar den andra, som då görs om och hamnar på det första.
function service_db_fel(array $in, string $nu, string $kalla = 'gast', array $vem = [], string $start = 'ny'): array {
  for ($forsok = 1; ; $forsok++) {
    try {
      return service_db_tx(function () use ($in, $nu, $kalla, $vem, $start) {
        $x = $in['anmalan'] ?? null;
        if ($x && ($x['entry'] ?? '') !== '') {
          $fanns = service_db_varde('SELECT arende_id FROM ' . service_db_t('anmalningar') . ' WHERE entry = ?', [(string)$x['entry']]);
          if ($fanns !== null) return [(int)$fanns, 'sedd'];
        }
        $falt = ['plats' => trim((string)($in['plats'] ?? '')), 'sak' => trim((string)($in['sak'] ?? '')),
          'problem' => trim((string)($in['problem'] ?? '')), 'nummer' => trim((string)($in['nummer'] ?? ''))];
        $text = trim((string)($in['text'] ?? ''));
        $sys = fn(string $vad, string $h) => ['typ' => 'system', 'handelse' => $h, 'text' => $vad, 'avsandare' => $vem['id'] ?? '',
          'avsandare_namn' => $vem['namn'] ?? '', 'skapad' => $nu];
        $finns = service_db_rad('SELECT id, text FROM ' . service_db_t('arenden') . ' WHERE oppen_nyckel = ?' . service_db_las(),
          [service_db_oppen_nyckel($falt + ['typ' => 'fel', 'status' => 'ny'])]);
        if ($finns) {
          $id = (int)$finns['id'];
          if ($x) service_db_anmalan_in($id, $x);
          elseif ($text !== '') service_db_upp('arenden', $id, ['text' => trim((string)$finns['text'] . "\n" . $text)]);
          service_db_meddela($id, $sys($kalla === 'gast' ? 'Anmält igen av en gäst' : 'Anmält igen', 'anmalt_igen'));
          return [$id, 'kand'];
        }
        $id = service_db_nytt_arende($falt + ['skapad' => $nu, 'typ' => 'fel', 'text' => $text, 'kalla' => $kalla,
          'skapad_av' => $vem['id'] ?? '', 'status' => in_array($start, ['ny', 'tilldelad', 'pagar'], true) ? $start : 'ny'],
          [$sys($kalla === 'gast' ? 'Anmält av en gäst' : 'Lagt till', 'skapat')]);
        if ($x) service_db_anmalan_in($id, $x);
        return [$id, 'ny'];
      });
    } catch (PDOException $e) {
      if ($forsok >= 3 || !service_db_forsok_igen($e)) throw $e;
    }
  }
}

// Tar bort stängda ärenden som blev klara före $fore. Returnerar filnamnen på deras bilagor (fotona tas bort av den som anropar).
function service_db_rensa(string $fore): array {
  return service_db_tx(function () use ($fore) {
    $a = service_db_t('arenden');
    $in = implode(', ', array_fill(0, count(SERVICE_STANGDA), '?'));
    $p = [...SERVICE_STANGDA, service_db_tid($fore)];
    $filer = array_map(fn($r) => (string)$r['fil'], service_db_rader('SELECT b.fil FROM ' . service_db_t('bilagor') . ' b JOIN ' . service_db_t('meddelanden') .
      " m ON m.id = b.meddelande_id JOIN $a a ON a.id = m.arende_id WHERE a.status IN ($in) AND a.klar < ?", $p));
    service_db_q("DELETE FROM $a WHERE status IN ($in) AND klar < ?", $p);
    return $filer;
  });
}

// ---- Personalen ----

function service_db_ut_person(array $r): array {
  return ['id' => (string)$r['id'], 'namn' => (string)$r['namn'], 'hash' => (string)$r['hash'], 'roll' => (string)$r['roll'],
    'omraden' => json_decode((string)($r['omraden'] ?? '[]'), true) ?: [], 'slutdatum' => (string)($r['slutdatum'] ?? ''),
    'skapad' => service_db_iso($r['skapad']), 'senast' => service_db_iso($r['senast']), 'borttagen' => service_db_iso($r['borttagen'])];
}

// Personalen i namnordning. Borttagna kommer bara med om $borttagna.
function service_db_personal(bool $borttagna = false): array {
  $rader = service_db_rader('SELECT * FROM ' . service_db_t('personal') . ($borttagna ? '' : ' WHERE borttagen IS NULL'));
  $out = array_map('service_db_ut_person', $rader);
  usort($out, fn($a, $b) => strcasecmp($a['namn'], $b['namn']));
  return $out;
}

function service_db_person(string $id): ?array {
  $r = service_db_rad('SELECT * FROM ' . service_db_t('personal') . ' WHERE id = ?', [$id]);
  return $r ? service_db_ut_person($r) : null;
}

function service_db_person_rad(array $p): array {
  $r = [];
  foreach (['namn', 'hash', 'roll', 'slutdatum'] as $k) if (array_key_exists($k, $p)) $r[$k] = $k === 'slutdatum' && $p[$k] === '' ? null : (string)$p[$k];
  if (array_key_exists('omraden', $p)) $r['omraden'] = json_encode(array_values((array)$p['omraden']), JSON_UNESCAPED_UNICODE);
  foreach (['skapad', 'senast', 'borttagen'] as $k) if (array_key_exists($k, $p)) $r[$k] = service_db_tid((string)($p[$k] ?? ''));
  return $r;
}

// Ny person: { id, namn, hash, roll, omraden?, slutdatum?, skapad? }.
function service_db_person_ny(array $p): void {
  service_db_in('personal', ['id' => (string)$p['id']] + service_db_person_rad($p + ['omraden' => [], 'skapad' => date('c')]));
}

function service_db_person_andra(string $id, array $p): void {
  service_db_upp('personal', $id, service_db_person_rad(array_intersect_key($p, array_flip(['namn', 'hash', 'roll', 'omraden', 'slutdatum', 'senast', 'borttagen']))));
}

// Tar bort en person: personen kan inte logga in och syns inte i listan, men namnet finns kvar på det personen gjort.
function service_db_person_bort(string $id): void {
  service_db_tx(function () use ($id) {
    service_db_upp('personal', $id, ['hash' => '', 'borttagen' => service_db_tid()]);
    service_db_inlogg_bort_for($id);
  });
}

// ---- Inloggade mobiler ----

function service_db_inlogg_ny(string $id, string $personal, string $hash, int $utgar): void {
  service_db_in('inloggad', ['id' => $id, 'personal_id' => $personal, 'hash' => $hash, 'utgar' => gmdate('Y-m-d H:i:s', $utgar)]);
}

// Inloggningen om den gäller (inte utgången, personen finns kvar): { id, personal_id, hash, utgar (unix-tid) }.
function service_db_inlogg(string $id): ?array {
  $r = service_db_rad('SELECT i.* FROM ' . service_db_t('inloggad') . ' i JOIN ' . service_db_t('personal') .
    ' p ON p.id = i.personal_id WHERE i.id = ? AND i.utgar > ? AND p.borttagen IS NULL', [$id, gmdate('Y-m-d H:i:s')]);
  return $r ? ['id' => (string)$r['id'], 'personal_id' => (string)$r['personal_id'], 'hash' => (string)$r['hash'],
    'utgar' => (new DateTimeImmutable((string)$r['utgar'], new DateTimeZone('UTC')))->getTimestamp()] : null;
}

function service_db_inlogg_bort(string $id): void { service_db_q('DELETE FROM ' . service_db_t('inloggad') . ' WHERE id = ?', [$id]); }
function service_db_inlogg_bort_for(string $personal): void { service_db_q('DELETE FROM ' . service_db_t('inloggad') . ' WHERE personal_id = ?', [$personal]); }
function service_db_inlogg_stada(): void { service_db_q('DELETE FROM ' . service_db_t('inloggad') . ' WHERE utgar <= ?', [gmdate('Y-m-d H:i:s')]); }

// ---- Återkommande uppdrag ----
// { id, rubrik, plats, text, prio, tilldelad, start, upprepa, k, skapad_av, skapad }

function service_db_regler(): array {
  return array_map(fn($r) => ['id' => (int)$r['id'], 'rubrik' => (string)$r['rubrik'], 'plats' => (string)$r['plats'], 'text' => (string)($r['text'] ?? ''),
    'prio' => (int)$r['prio'], 'tilldelad' => (string)($r['tilldelad'] ?? ''), 'start' => (string)$r['start'], 'upprepa' => (string)$r['upprepa'],
    'k' => (int)$r['k'], 'skapad_av' => (string)($r['skapad_av'] ?? ''), 'skapad' => service_db_iso($r['skapad'])],
    service_db_rader('SELECT * FROM ' . service_db_t('aterkommande') . ' ORDER BY id'));
}

function service_db_regel_rad(array $r): array {
  $out = [];
  foreach (['rubrik', 'plats', 'text', 'start', 'upprepa'] as $k) if (array_key_exists($k, $r)) $out[$k] = (string)$r[$k];
  foreach (['prio', 'k'] as $k) if (array_key_exists($k, $r)) $out[$k] = (int)$r[$k];
  foreach (['tilldelad', 'skapad_av'] as $k) if (array_key_exists($k, $r)) $out[$k] = $r[$k] === '' || $r[$k] === null ? null : (string)$r[$k];
  if (array_key_exists('skapad', $r)) $out['skapad'] = service_db_tid((string)($r['skapad'] ?? ''));
  return $out;
}

function service_db_regel_ny(array $r): int {
  $rad = service_db_regel_rad($r + ['prio' => 0, 'k' => 0, 'skapad' => date('c')]);
  if (isset($r['id'])) $rad = ['id' => (int)$r['id']] + $rad;
  $id = service_db_in('aterkommande', $rad);
  return isset($r['id']) ? (int)$r['id'] : $id;
}

function service_db_regel_andra(int $id, array $r): void { service_db_upp('aterkommande', $id, service_db_regel_rad($r)); }
function service_db_regel_bort(int $id): void { service_db_q('DELETE FROM ' . service_db_t('aterkommande') . ' WHERE id = ?', [$id]); }

// ---- Export och import (flytt mellan servrar, t.ex. testsidan → skarpa) ----

// Alla modulens rader som de ligger i databasen (tider i UTC).
function service_db_export(): array {
  $out = ['format' => 'service-db', 'schema' => service_db_version(), 'exporterad' => date('c'), 'tabeller' => []];
  foreach (SERVICE_DB_TABELLER as $t) $out['tabeller'][$t] = service_db_rader('SELECT * FROM ' . service_db_t($t) . ($t === 'meta' ? ' ORDER BY nyckel' : ($t === 'last' ? ' ORDER BY personal_id, arende_id' : ' ORDER BY id')));
  return $out;
}

// Läser in en export i en tom databas med samma schema. Returnerar antalet rader per tabell.
function service_db_import(array $d): array {
  if (($d['format'] ?? '') !== 'service-db') throw new InvalidArgumentException('Filen är ingen export från serviceappen.');
  if ((int)($d['schema'] ?? 0) !== service_db_version()) throw new InvalidArgumentException('Exporten har en annan version av databasen.');
  return service_db_tx(function () use ($d) {
    foreach (['arenden', 'personal', 'aterkommande'] as $t)
      if ((int)service_db_varde('SELECT COUNT(*) FROM ' . service_db_t($t)) > 0) throw new InvalidArgumentException('Databasen är inte tom.');
    $n = [];
    foreach (SERVICE_DB_TABELLER as $t) {
      $n[$t] = 0;
      foreach ($d['tabeller'][$t] ?? [] as $rad) {
        if ($t === 'meta' && in_array($rad['nyckel'] ?? '', ['schema'], true)) continue;
        if ($t === 'meta') service_db_meta_satt((string)$rad['nyckel'], $rad['varde']);
        else service_db_in($t, $rad);
        $n[$t]++;
      }
    }
    return $n;
  });
}
