<?php
// Modulen "service": flyttar ärendena, personalen och inloggningarna från JSON-filerna (1.35–1.37) till databasen (2.0).
// Körs en gång. Filerna döps om till *.migrerad och finns kvar som reserv.
//
// Så blir det gamla det nya:
//   status ny → ny (tilldelad om ärendet var gett till någon), pagar → pagar, inkop → inkop, klar → klar,
//          ledning → ny med en systemrad (statusen Till ledningen finns inte längre; frågan finns kvar i tidslinjen)
//   logg   → systemrader (handelse logg), trad → interna meddelanden (handelse = trådens typ, t.ex. ledning, inkop),
//   kommentar och foton vid Klar → ett internt meddelande (handelse klar) med fotona som bilagor
//   namn (av, till, skapadAv, vem) → personalens id; namn som inte finns i personalen sparas bara på meddelandena
//   återkommande uppdrag: nya id:n (1, 2 …), ärendenas regel följer med
// Ärendena behåller sina id:n. Meddelandena numreras i tidsordning.
declare(strict_types=1);
require_once __DIR__ . '/lager.php';

// Fälten som äldre ärenden (före 1.37) saknar.
function service_migrera_normal(array $a): array {
  return $a + ['typ' => 'fel', 'rubrik' => '', 'prio' => 0, 'till' => '', 'regel' => null, 'trad' => [], 'foton' => [],
    'anmalningar' => [], 'logg' => [], 'text' => '', 'kommentar' => '', 'av' => '', 'tagen' => '', 'klar' => ''];
}

// Gör om filernas innehåll till databasrader (tider i UTC). Rent: läser och skriver ingenting.
// $json = arenden.json, $personal = personal.json, $tokens = inloggad.json. $nu = tiden för migreringen.
// Returnerar { personal, inloggad, aterkommande, arenden, anmalningar, meddelanden (med bilagor), omatchade: [namn] }.
function service_migrera_omvandla(array $json, array $personal, array $tokens, string $nu): array {
  $tid = fn($v) => service_db_tid(is_string($v) ? $v : '');
  $out = ['personal' => [], 'inloggad' => [], 'aterkommande' => [], 'arenden' => [], 'anmalningar' => [], 'meddelanden' => [], 'omatchade' => []];

  $idFor = [];   // namn i gemener → personalens id
  foreach ($personal as $id => $p) {
    if (!is_array($p) || !isset($p['namn'], $p['hash'])) continue;
    $id = (string)$id;
    $idFor[mb_strtolower(trim((string)$p['namn']))] = $id;
    $out['personal'][] = ['id' => $id, 'namn' => (string)$p['namn'], 'hash' => (string)$p['hash'],
      'roll' => ($p['roll'] ?? '') === 'ledning' ? 'ledning' : 'personal', 'omraden' => '[]', 'slutdatum' => null,
      'skapad' => $tid($p['skapad'] ?? ''), 'senast' => $tid($p['senast'] ?? ''), 'borttagen' => null];
  }
  $omatchade = [];
  $pid = function ($namn) use ($idFor, &$omatchade): ?string {
    $n = trim((string)$namn);
    if ($n === '') return null;
    if (isset($idFor[mb_strtolower($n)])) return $idFor[mb_strtolower($n)];
    $omatchade[$n] = true;
    return null;
  };

  $nuUnix = (new DateTimeImmutable($nu))->getTimestamp();
  foreach ($tokens as $tid_ => $t) {
    if (!is_array($t) || ($t['expires'] ?? 0) <= $nuUnix || !isset($personal[$t['vem'] ?? ''])) continue;
    $out['inloggad'][] = ['id' => (string)$tid_, 'personal_id' => (string)$t['vem'], 'hash' => (string)$t['hash'], 'utgar' => gmdate('Y-m-d H:i:s', (int)$t['expires'])];
  }

  $regelId = [];   // gammalt id (hex) → nytt
  foreach (array_values($json['aterkommande'] ?? []) as $i => $r) {
    if (!is_array($r)) continue;
    $regelId[(string)($r['id'] ?? '')] = $i + 1;
    $out['aterkommande'][] = ['id' => $i + 1, 'rubrik' => (string)($r['rubrik'] ?? ''), 'plats' => (string)($r['plats'] ?? ''),
      'text' => (string)($r['text'] ?? ''), 'prio' => (int)($r['prio'] ?? 0), 'tilldelad' => $pid($r['till'] ?? ''),
      'start' => (string)($r['start'] ?? ''), 'upprepa' => (string)($r['upprepa'] ?? ''), 'k' => (int)($r['k'] ?? 0),
      'skapad_av' => $pid($r['skapadAv'] ?? ''), 'skapad' => $tid($r['skapad'] ?? '')];
  }

  $meddelanden = [];   // [utc, ärende, ordning, rad]
  $oppna = [];         // oppen_nyckel som redan används (två öppna ärenden för samma fel: bara det första får nyckeln)
  $arenden = array_values(array_filter($json['arenden'] ?? [], 'is_array'));
  usort($arenden, fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);
  foreach ($arenden as $a) {
    $a = service_migrera_normal($a);
    $id = (int)$a['id'];
    $gammal = (string)($a['status'] ?? 'ny');
    $tilldelad = $pid($a['till']);
    $status = match ($gammal) {
      'pagar' => 'pagar', 'inkop' => 'inkop', 'klar' => 'klar',
      default => $tilldelad !== null ? 'tilldelad' : 'ny',
    };
    $n = 0;
    $med = function (string $iso, array $rad) use (&$meddelanden, &$n, $id, $tid, $nu) {
      $meddelanden[] = [$tid($iso) ?? $tid($nu), $id, $n++, $rad + ['arende_id' => $id]];
    };
    $senast = (string)$a['skapad'];
    foreach ($a['logg'] as $l) {
      $med((string)($l['tid'] ?? $a['skapad']), ['avsandare' => $pid($l['vem'] ?? ''), 'avsandare_namn' => (string)($l['vem'] ?? ''),
        'typ' => 'system', 'handelse' => 'logg', 'text' => (string)($l['vad'] ?? ''), 'bilagor' => []]);
    }
    foreach ($a['trad'] as $t) {
      $med((string)($t['tid'] ?? $a['skapad']), ['avsandare' => $pid($t['vem'] ?? ''), 'avsandare_namn' => (string)($t['vem'] ?? ''),
        'typ' => 'intern', 'handelse' => ($t['typ'] ?? '') !== '' ? (string)$t['typ'] : null, 'text' => (string)($t['text'] ?? ''),
        'bilagor' => array_values(array_map('strval', $t['foton'] ?? []))]);
    }
    if ($gammal === 'klar' && (trim((string)$a['kommentar']) !== '' || $a['foton'])) {
      $med((string)($a['klar'] ?: $a['skapad']), ['avsandare' => $pid($a['av']), 'avsandare_namn' => (string)$a['av'], 'typ' => 'intern',
        'handelse' => 'klar', 'text' => trim((string)$a['kommentar']), 'bilagor' => array_values(array_map('strval', $a['foton']))]);
    }
    if ($gammal === 'ledning') {
      $med($nu, ['avsandare' => null, 'avsandare_namn' => '', 'typ' => 'system', 'handelse' => 'ledning_bort',
        'text' => 'Väntade på ledningen när appen byttes. Ärendet ligger nu bland de nya.', 'bilagor' => []]);
    }
    foreach ($a['anmalningar'] as $x) {
      if (!is_array($x)) continue;
      $out['anmalningar'][] = ['arende_id' => $id, 'entry' => ($x['entry'] ?? '') === '' ? null : (string)$x['entry'],
        'tid' => $tid($x['tid'] ?? '') ?? $tid($a['skapad']), 'text' => (string)($x['text'] ?? ''), 'namn' => (string)($x['namn'] ?? ''),
        'telefon' => (string)($x['telefon'] ?? ''), 'epost' => (string)($x['epost'] ?? ''),
        'bilder' => json_encode(array_values($x['bilder'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'besked_skickat' => null];
    }
    foreach (array_merge(array_column($a['logg'], 'tid'), array_column($a['trad'], 'tid'), [$a['klar']]) as $t)
      if (is_string($t) && $t !== '' && $tid($t) > $tid($senast)) $senast = $t;
    $rad = ['id' => $id, 'skapad' => $tid($a['skapad']), 'andrad' => $tid($senast), 'typ' => $a['typ'] === 'uppdrag' ? 'uppdrag' : 'fel',
      'rubrik' => (string)$a['rubrik'], 'plats' => (string)($a['plats'] ?? ''), 'sak' => (string)($a['sak'] ?? ''),
      'problem' => (string)($a['problem'] ?? ''), 'nummer' => (string)($a['nummer'] ?? ''), 'text' => (string)$a['text'],
      'kalla' => ($a['kalla'] ?? '') === 'gast' ? 'gast' : 'personal', 'skapad_av' => $pid($a['skapadAv'] ?? ''), 'status' => $status,
      'prio' => (int)$a['prio'], 'tilldelad' => $tilldelad, 'av' => in_array($status, ['pagar', 'klar'], true) ? $pid($a['av']) : null,
      'tagen' => $tid($a['tagen']), 'klar' => $status === 'klar' ? $tid($a['klar']) : null, 'verifierad' => null, 'verifierad_av' => null,
      'kategori' => null, 'regel_id' => isset($a['regel']) && $a['regel'] !== null ? ($regelId[(string)$a['regel']] ?? null) : null];
    $nyckel = service_db_oppen_nyckel($rad);
    if ($nyckel !== null && isset($oppna[$nyckel])) $nyckel = null;
    if ($nyckel !== null) $oppna[$nyckel] = true;
    $out['arenden'][] = $rad + ['oppen_nyckel' => $nyckel];
  }

  usort($meddelanden, fn($x, $y) => [$x[0], $x[1], $x[2]] <=> [$y[0], $y[1], $y[2]]);
  foreach ($meddelanden as $i => [$utc, , , $rad]) $out['meddelanden'][] = ['id' => $i + 1] + $rad + ['skapad' => $utc];
  $out['omatchade'] = array_keys($omatchade);
  sort($out['omatchade']);
  return $out;
}

// Flyttar in filerna i $dir (cms/storage/service) i databasen, om det inte redan är gjort och databasen är tom.
// Returnerar { klar: bool, orsak?, arenden, meddelanden, anmalningar, personal, inloggad, aterkommande, omatchade }.
function service_migrera_json(string $dir): array {
  $las = fn(string $f) => is_file("$dir/$f") ? (json_decode((string)file_get_contents("$dir/$f"), true) ?: []) : [];
  if (service_db_meta('json_migrerad') !== null) return ['klar' => false, 'orsak' => 'Redan gjort ' . service_db_meta('json_migrerad') . '.'];
  if (!is_file("$dir/arenden.json") && !is_file("$dir/personal.json")) return ['klar' => false, 'orsak' => 'Det finns inga filer att flytta.'];
  $nu = date('c');
  $d = service_migrera_omvandla($las('arenden.json'), $las('personal.json'), $las('inloggad.json'), $nu);
  $n = service_db_tx(function () use ($d, $nu) {
    foreach (['arenden', 'personal', 'aterkommande'] as $t)
      if ((int)service_db_varde('SELECT COUNT(*) FROM ' . service_db_t($t)) > 0) throw new RuntimeException('Databasen har redan ärenden eller personal. Inget flyttades.');
    $n = [];
    foreach (['personal', 'inloggad', 'aterkommande', 'arenden', 'anmalningar'] as $t) {
      foreach ($d[$t] as $rad) service_db_in($t, $rad);
      $n[$t] = count($d[$t]);
    }
    foreach ($d['meddelanden'] as $m) {
      $bilagor = $m['bilagor'];
      unset($m['bilagor']);
      service_db_in('meddelanden', $m);
      foreach ($bilagor as $fil) service_db_in('bilagor', ['meddelande_id' => $m['id'], 'fil' => $fil]);
    }
    $n['meddelanden'] = count($d['meddelanden']);
    service_db_meta_satt('json_migrerad', $nu);
    return $n;
  });
  foreach (['arenden.json', 'personal.json', 'inloggad.json'] as $f) if (is_file("$dir/$f")) rename("$dir/$f", "$dir/$f.migrerad");
  return ['klar' => true] + $n + ['omatchade' => $d['omatchade']];
}
