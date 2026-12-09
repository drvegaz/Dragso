<?php
// Modulen "service": rutinernas lagring (2.1). Tabellerna rutiner, rutin_versioner, rutin_korningar och rutin_svar
// (db.php, steg 2). Reglerna ligger i rutiner.php. Tider in och ut som ISO 8601 i webbplatsens tidszon.
declare(strict_types=1);
require_once __DIR__ . '/lager.php';
require_once __DIR__ . '/rutiner.php';

const SERVICE_RUTIN_FALT = ['namn', 'plats', 'upprepa', 'dagar', 'manadsdag', 'start', 'senast', 'fran', 'till', 'roll', 'person', 'kontroll', 'slutfoto', 'aktiv'];

function service_db_ut_rutin(array $r): array {
  return ['id' => (int)$r['id'], 'namn' => (string)$r['namn'], 'plats' => (string)$r['plats'], 'upprepa' => (string)$r['upprepa'],
    'dagar' => (string)$r['dagar'], 'manadsdag' => (int)$r['manadsdag'], 'start' => (string)$r['start'], 'senast' => (string)$r['senast'],
    'fran' => (string)$r['fran'], 'till' => (string)$r['till'], 'roll' => (string)$r['roll'], 'person' => (string)$r['person'],
    'kontroll' => (bool)$r['kontroll'], 'slutfoto' => (bool)$r['slutfoto'], 'aktiv' => (bool)$r['aktiv'], 'version_id' => (int)$r['version_id'],
    'skapad' => service_db_iso($r['skapad']), 'andrad' => service_db_iso($r['andrad'])];
}

function service_db_ut_version(array $v): array {
  return ['id' => (int)$v['id'], 'rutin_id' => (int)$v['rutin_id'], 'nr' => (int)$v['nr'], 'steg' => json_decode((string)$v['steg'], true) ?: [],
    'skapad' => service_db_iso($v['skapad']), 'skapad_av' => (string)$v['skapad_av']];
}

function service_db_ut_korning(array $k): array {
  $ut = ['id' => (int)$k['id'], 'rutin_id' => (int)$k['rutin_id'], 'version_id' => (int)$k['version_id'], 'datum' => (string)$k['datum'],
    'status' => (string)$k['status'], 'kontroll_text' => (string)($k['kontroll_text'] ?? ''), 'klar_namn' => (string)$k['klar_namn'],
    'kontroll_namn' => (string)$k['kontroll_namn']];
  foreach (['startad', 'klar', 'kontroll', 'andrad'] as $f) $ut[$f] = service_db_iso($k[$f]);
  foreach (['startad_av', 'klar_av', 'kontroll_av', 'signatur', 'slutfoto'] as $f) $ut[$f] = (string)($k[$f] ?? '');
  return $ut;
}

// Alla rutiner som inte är borttagna (också de som är avstängda).
function service_db_rutiner(): array {
  return array_map('service_db_ut_rutin', service_db_rader('SELECT * FROM ' . service_db_t('rutiner') . ' WHERE borttagen IS NULL ORDER BY namn, id'));
}

function service_db_rutin(int $id): ?array {
  $r = service_db_rad('SELECT * FROM ' . service_db_t('rutiner') . ' WHERE id = ? AND borttagen IS NULL', [$id]);
  return $r ? service_db_ut_rutin($r) : null;
}

function service_db_rutin_version(int $id): ?array {
  $v = service_db_rad('SELECT * FROM ' . service_db_t('rutin_versioner') . ' WHERE id = ?', [$id]);
  return $v ? service_db_ut_version($v) : null;
}

// Sparar en rutin (ny om $id = 0). En ny version av stegen bara om de ändrats. Returnerar rutinens id.
// $r = service_rutin_in(), $steg = service_rutin_steg_in().
function service_db_rutin_spara(int $id, array $r, array $steg, string $vem): int {
  return service_db_tx(function () use ($id, $r, $steg, $vem) {
    $nu = service_db_tid();
    $rad = [];
    foreach (SERVICE_RUTIN_FALT as $f) $rad[$f] = is_bool($r[$f]) ? (int)$r[$f] : $r[$f];
    $rad['andrad'] = $nu;
    if ($id === 0) {
      $id = service_db_in('rutiner', $rad + ['skapad' => $nu]);
      $forra = null;
    } else {
      $gammal = service_db_rad('SELECT * FROM ' . service_db_t('rutiner') . ' WHERE id = ? AND borttagen IS NULL' . service_db_las(), [$id]);
      if (!$gammal) throw new InvalidArgumentException('Rutinen finns inte längre.');
      service_db_upp('rutiner', $id, $rad);
      $forra = $gammal['version_id'] ? service_db_rutin_version((int)$gammal['version_id']) : null;
    }
    $json = json_encode($steg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!$forra || json_encode($forra['steg'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !== $json) {
      $vid = service_db_in('rutin_versioner', ['rutin_id' => $id, 'nr' => ($forra['nr'] ?? 0) + 1, 'steg' => $json, 'skapad' => $nu, 'skapad_av' => mb_substr($vem, 0, 60)]);
      service_db_upp('rutiner', $id, ['version_id' => $vid]);
    }
    return $id;
  });
}

// Tar bort en rutin ur listorna. Körningarna och versionerna finns kvar (rapporterna).
function service_db_rutin_bort(int $id): void {
  service_db_upp('rutiner', $id, ['borttagen' => service_db_tid(), 'aktiv' => 0]);
}

function service_db_korning(int $id): ?array {
  $k = service_db_rad('SELECT * FROM ' . service_db_t('rutin_korningar') . ' WHERE id = ?', [$id]);
  return $k ? service_db_ut_korning($k) : null;
}

function service_db_korning_dag(int $rutin, string $datum): ?array {
  $k = service_db_rad('SELECT * FROM ' . service_db_t('rutin_korningar') . ' WHERE rutin_id = ? AND datum = ?', [$rutin, $datum]);
  return $k ? service_db_ut_korning($k) : null;
}

// Körningarna mellan två datum (YYYY-MM-DD), med förloppet: [körning + klara, totalt, kvar, avvikelser].
function service_db_korningar(string $fran, string $till, ?int $rutin = null): array {
  $k = service_db_t('rutin_korningar');
  $p = [$fran, $till];
  $extra = '';
  if ($rutin !== null) { $extra = ' AND rutin_id = ?'; $p[] = $rutin; }
  $rader = array_map('service_db_ut_korning', service_db_rader("SELECT * FROM $k WHERE datum >= ? AND datum <= ?$extra ORDER BY datum DESC, id DESC", $p));
  if (!$rader) return [];
  $ids = array_column($rader, 'id');
  $svar = [];
  foreach (service_db_rader('SELECT korning_id, steg, varde, avvikelse FROM ' . service_db_t('rutin_svar') . ' WHERE korning_id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids) as $s)
    $svar[(int)$s['korning_id']][(string)$s['steg']] = ['varde' => (string)$s['varde'], 'avvikelse' => (bool)$s['avvikelse']];
  $versioner = [];
  foreach ($rader as &$r) {
    $versioner[$r['version_id']] ??= service_db_rutin_version($r['version_id']);
    $r += service_rutin_forlopp($versioner[$r['version_id']]['steg'] ?? [], $svar[$r['id']] ?? []);
  }
  return $rader;
}

// Svaren på en körning: [steg-id => svar].
function service_db_svar(int $korning): array {
  $ut = [];
  foreach (service_db_rader('SELECT * FROM ' . service_db_t('rutin_svar') . ' WHERE korning_id = ? ORDER BY id', [$korning]) as $s)
    $ut[(string)$s['steg']] = ['varde' => (string)$s['varde'], 'avvikelse' => (bool)$s['avvikelse'], 'foto' => (string)($s['foto'] ?? ''),
      'arende_id' => $s['arende_id'] !== null ? (int)$s['arende_id'] : null, 'av' => (string)($s['av'] ?? ''), 'av_namn' => (string)$s['av_namn'],
      'tid' => service_db_iso($s['tid'])];
  return $ut;
}

// Körningen för rutinen dag $datum. Finns den inte startas den med rutinens nuvarande version.
function service_db_korning_starta(int $rutin, string $datum, array $me): array {
  for ($forsok = 0; ; $forsok++) {
    try {
      return service_db_tx(function () use ($rutin, $datum, $me) {
        $k = service_db_korning_dag($rutin, $datum);
        if ($k) return $k;
        $r = service_db_rutin($rutin);
        if (!$r || !$r['version_id']) throw new InvalidArgumentException('Rutinen finns inte längre.');
        $nu = service_db_tid();
        $id = service_db_in('rutin_korningar', ['rutin_id' => $rutin, 'version_id' => $r['version_id'], 'datum' => $datum, 'status' => 'pagar',
          'startad' => $nu, 'startad_av' => $me['id'], 'andrad' => $nu]);
        return service_db_korning($id);
      });
    } catch (PDOException $e) {
      if ($forsok >= 3 || !service_db_forsok_igen($e)) throw $e;   // två startade samtidigt: den andra läser den första
    }
  }
}

// Sparar svaret på ett steg ($v = [värde, avvikelse] från service_rutin_svar; tomt värde tar bort svaret).
// Ett steg med ett ärende behåller ärendet. En signerad körning går inte att ändra.
function service_db_svar_satt(int $korning, string $steg, array $v, array $me, ?string $foto = null): void {
  service_db_tx(function () use ($korning, $steg, $v, $me, $foto) {
    $k = service_db_rad('SELECT status FROM ' . service_db_t('rutin_korningar') . ' WHERE id = ?' . service_db_las(), [$korning]);
    if (!$k) throw new InvalidArgumentException('Rutinen finns inte längre.');
    if ($k['status'] !== 'pagar') throw new InvalidArgumentException('Rutinen är redan signerad.');
    $t = service_db_t('rutin_svar');
    $fanns = service_db_rad("SELECT id, arende_id FROM $t WHERE korning_id = ? AND steg = ?", [$korning, $steg]);
    $nu = service_db_tid();
    if ($v[0] === '' && !($fanns['arende_id'] ?? null)) {
      service_db_q("DELETE FROM $t WHERE korning_id = ? AND steg = ?", [$korning, $steg]);
    } else {
      $rad = ['varde' => $v[0], 'avvikelse' => (int)$v[1], 'av' => $me['id'], 'av_namn' => mb_substr((string)$me['namn'], 0, 60), 'tid' => $nu];
      if ($foto !== null) $rad['foto'] = $foto;
      if ($fanns) service_db_upp('rutin_svar', (int)$fanns['id'], $rad);
      else service_db_in('rutin_svar', $rad + ['korning_id' => $korning, 'steg' => $steg]);
    }
    service_db_upp('rutin_korningar', $korning, ['andrad' => $nu]);
  });
}

// Kopplar ett ärende till steget (avvikelse → ärende).
function service_db_svar_arende(int $korning, string $steg, int $arende): void {
  service_db_q('UPDATE ' . service_db_t('rutin_svar') . ' SET arende_id = ? WHERE korning_id = ? AND steg = ?', [$arende, $korning, $steg]);
}

// Signerar körningen (status klar). $kontroll = om rutinen kräver kontrollsignering är den ändå klar tills ledningen signerat.
function service_db_korning_signera(int $korning, array $me, string $signatur, ?string $slutfoto): void {
  $nu = service_db_tid();
  $n = service_db_q('UPDATE ' . service_db_t('rutin_korningar') . " SET status = 'klar', klar = ?, klar_av = ?, klar_namn = ?, signatur = ?, slutfoto = ?, andrad = ?
    WHERE id = ? AND status = 'pagar'", [$nu, $me['id'], mb_substr((string)$me['namn'], 0, 60), $signatur, $slutfoto, $nu, $korning])->rowCount();
  if ($n !== 1) throw new InvalidArgumentException('Rutinen är redan signerad.');
}

// Ledningens kontrollsignering av en signerad körning.
function service_db_korning_kontroll(int $korning, array $me, string $text): void {
  $nu = service_db_tid();
  $n = service_db_q('UPDATE ' . service_db_t('rutin_korningar') . " SET status = 'kontrollerad', kontroll = ?, kontroll_av = ?, kontroll_namn = ?, kontroll_text = ?, andrad = ?
    WHERE id = ? AND status = 'klar'", [$nu, $me['id'], mb_substr((string)$me['namn'], 0, 60), $text, $nu, $korning])->rowCount();
  if ($n !== 1) throw new InvalidArgumentException('Rutinen är inte signerad, eller redan kontrollerad.');
}

// Tar bort körningar före $fore (YYYY-MM-DD). Returnerar deras filer (foton och signaturer), som anroparen tar bort.
function service_db_rutin_rensa(string $fore): array {
  return service_db_tx(function () use ($fore) {
    $k = service_db_t('rutin_korningar');
    $filer = [];
    foreach (service_db_rader("SELECT signatur, slutfoto FROM $k WHERE datum < ?", [$fore]) as $r) array_push($filer, (string)$r['signatur'], (string)$r['slutfoto']);
    foreach (service_db_rader('SELECT s.foto FROM ' . service_db_t('rutin_svar') . " s JOIN $k k ON k.id = s.korning_id WHERE k.datum < ?", [$fore]) as $r) $filer[] = (string)$r['foto'];
    service_db_q("DELETE FROM $k WHERE datum < ?", [$fore]);
    return array_values(array_filter($filer));
  });
}
