<?php
// Modulen "service": serviceappens regler, utan lagring (tester: php test/service/test.php).
//
// Ett ärende är ett fel på en plats (t.ex. "Östra servicehuset nr 3 · Dusch · Munstycket är trasigt"). Gästernas
// felanmälningar (inskick i modulen formular) blir anmälningar på ärendet; samma fel som redan är öppet läggs till
// på det i stället för att bli ett nytt. Personalen kan också lägga till fel själva.
//
//   { id, skapad, plats, sak, problem, nummer, text, kalla: gast|personal, skapadAv,
//     status: ny|pagar|klar, av, tagen, klar, kommentar, foton: [fil],
//     anmalningar: [{ entry, tid, text, namn, telefon, bilder: [fil] }], logg: [{ tid, vem, vad }] }
//
// Tider är ISO 8601 (date('c')). av, skapadAv och vem är personalens namn.
declare(strict_types=1);

const SERVICE_TEXT_MAX = 1000;

// Samma fel = samma plats, sak, problem och nummer (t.ex. stugans eller platsens nummer).
function service_nyckel(array $a): string {
  return mb_strtolower(implode('|', [trim((string)($a['plats'] ?? '')), trim((string)($a['sak'] ?? '')),
    trim((string)($a['problem'] ?? '')), trim((string)($a['nummer'] ?? ''))]));
}

// Ett inskick från formuläret → fälten för ärendet och anmälan. $falt säger vilket formulärfält som är vad:
// ['plats' => 'plats', 'sak' => 'vad', 'problem' => 'problem', 'nummer' => 'nummer', 'text' => 'beskrivning', …].
function service_fran_inskick(array $entry, array $falt): array {
  $v = [];
  foreach ($entry['values'] ?? [] as $x) if (is_array($x)) $v[(string)($x['id'] ?? '')] = (string)($x['value'] ?? '');
  $g = fn(string $k) => trim($v[(string)($falt[$k] ?? '')] ?? '');
  return [
    'plats' => $g('plats'), 'sak' => $g('sak'), 'problem' => $g('problem'), 'nummer' => $g('nummer'),
    'anmalan' => ['entry' => (string)($entry['id'] ?? ''), 'tid' => (string)($entry['created'] ?? ''), 'text' => $g('text'),
      'namn' => $g('namn'), 'telefon' => $g('telefon'),
      'bilder' => array_values(array_map(fn($f) => (string)($f['file'] ?? ''), array_filter($entry['files'] ?? [], 'is_array')))],
  ];
}

// Lägger till ett fel: på ett öppet ärende med samma nyckel, annars som ett nytt ärende med id $nyttId.
// $in = { plats, sak, problem, nummer, text?, anmalan? }. Returnerar [ärendena, ärendets id, 'ny' | 'kand'].
function service_lagg_till(array $arenden, array $in, int $nyttId, string $nu, string $kalla = 'gast', string $vem = ''): array {
  $key = service_nyckel($in);
  foreach ($arenden as $i => $a) {
    if (($a['status'] ?? '') === 'klar' || service_nyckel($a) !== $key) continue;
    if (isset($in['anmalan'])) $arenden[$i]['anmalningar'][] = $in['anmalan'];
    elseif (($in['text'] ?? '') !== '') $arenden[$i]['text'] = trim(($a['text'] ?? '') . "\n" . $in['text']);
    $arenden[$i]['logg'][] = ['tid' => $nu, 'vem' => $vem, 'vad' => $kalla === 'gast' ? 'Anmält igen av en gäst' : 'Anmält igen'];
    return [$arenden, (int)$a['id'], 'kand'];
  }
  $arenden[] = ['id' => $nyttId, 'skapad' => $nu, 'plats' => trim((string)$in['plats']), 'sak' => trim((string)$in['sak']),
    'problem' => trim((string)$in['problem']), 'nummer' => trim((string)($in['nummer'] ?? '')), 'text' => trim((string)($in['text'] ?? '')),
    'kalla' => $kalla, 'skapadAv' => $vem, 'status' => 'ny', 'av' => '', 'tagen' => '', 'klar' => '', 'kommentar' => '', 'foton' => [],
    'anmalningar' => isset($in['anmalan']) ? [$in['anmalan']] : [],
    'logg' => [['tid' => $nu, 'vem' => $vem, 'vad' => $kalla === 'gast' ? 'Anmält av en gäst' : 'Lagt till']]];
  return [$arenden, $nyttId, 'ny'];
}

// Nytt läge för ett ärende. $vad: ta (jag tar det), slapp (någon annan får ta det), klar, oppna (öppna igen).
function service_andra(array $a, string $vad, string $vem, string $nu, string $kommentar = ''): array {
  $st = $a['status'] ?? 'ny';
  if ($vad === 'ta') {
    if ($st === 'klar') throw new InvalidArgumentException('Felet är redan åtgärdat.');
    if ($st === 'pagar' && $a['av'] !== $vem) throw new InvalidArgumentException($a['av'] . ' har redan tagit felet.');
    $a = array_merge($a, ['status' => 'pagar', 'av' => $vem, 'tagen' => $nu]);
    $logg = 'Tog felet';
  } elseif ($vad === 'overta') {
    if ($st !== 'pagar') throw new InvalidArgumentException('Ingen har tagit felet.');
    $logg = 'Tog över från ' . $a['av'];
    $a = array_merge($a, ['av' => $vem, 'tagen' => $nu]);
  } elseif ($vad === 'slapp') {
    if ($st !== 'pagar') throw new InvalidArgumentException('Ingen har tagit felet.');
    $a = array_merge($a, ['status' => 'ny', 'av' => '', 'tagen' => '']);
    $logg = 'Släppte felet';
  } elseif ($vad === 'klar') {
    if ($st === 'klar') throw new InvalidArgumentException('Felet är redan åtgärdat.');
    $kommentar = trim($kommentar);
    if (mb_strlen($kommentar) > SERVICE_TEXT_MAX) throw new InvalidArgumentException('Kommentaren är för lång.');
    $a = array_merge($a, ['status' => 'klar', 'av' => $vem, 'klar' => $nu, 'kommentar' => $kommentar, 'tagen' => $a['tagen'] ?: $nu]);
    $logg = 'Åtgärdat';
  } elseif ($vad === 'oppna') {
    if ($st !== 'klar') throw new InvalidArgumentException('Felet är inte åtgärdat.');
    $a = array_merge($a, ['status' => 'ny', 'av' => '', 'tagen' => '', 'klar' => '']);
    $logg = 'Öppnade igen';
  } else {
    throw new InvalidArgumentException('Okänd ändring.');
  }
  $a['logg'][] = ['tid' => $nu, 'vem' => $vem, 'vad' => $logg];
  return $a;
}

// Översikten: öppna och klara i dag, snittid från anmälan till klart och de vanligaste felen de senaste $dagar dagarna.
function service_statistik(array $arenden, string $nu, int $dagar = 30): array {
  $idag = substr($nu, 0, 10);
  $fran = date('Y-m-d', strtotime($idag) - $dagar * 86400);
  $out = ['nya' => 0, 'pagar' => 0, 'klaraIdag' => 0, 'snittMinuter' => null, 'klaraPeriod' => 0, 'topp' => [], 'dagar' => $dagar];
  $tider = [];
  $antal = [];
  foreach ($arenden as $a) {
    $st = $a['status'] ?? 'ny';
    if ($st === 'ny') $out['nya']++;
    if ($st === 'pagar') $out['pagar']++;
    if ($st === 'klar' && substr((string)$a['klar'], 0, 10) === $idag) $out['klaraIdag']++;
    if ($st === 'klar' && substr((string)$a['klar'], 0, 10) >= $fran) {
      $out['klaraPeriod']++;
      $t = strtotime((string)$a['klar']) - strtotime((string)$a['skapad']);
      if ($t >= 0) $tider[] = $t;
    }
    if (substr((string)$a['skapad'], 0, 10) >= $fran) {
      $namn = implode(' · ', array_filter([$a['plats'], $a['sak'], $a['problem']], fn($x) => $x !== ''));
      $antal[$namn] = ($antal[$namn] ?? 0) + max(1, count($a['anmalningar'] ?? []));
    }
  }
  if ($tider) $out['snittMinuter'] = (int)round(array_sum($tider) / count($tider) / 60);
  arsort($antal);
  foreach (array_slice($antal, 0, 5, true) as $namn => $n) $out['topp'][] = ['namn' => (string)$namn, 'antal' => $n];
  return $out;
}

// Var felet är på kartan: platsens läge (t.ex. servicehuset), annars numret (stugans eller platsens nummer) om
// platsen saknar eget läge. $platser = [plats => {x, y, ungefar}], $nummer = [nummer i gemener => [x, y]] (procent).
// Numret används inte när platsen har ett läge, eftersom det då kan vara duschens eller maskinens nummer.
function service_lage(array $a, array $platser, array $nummer): ?array {
  $p = $platser[$a['plats'] ?? ''] ?? null;
  if (is_array($p)) return ['x' => (float)$p['x'], 'y' => (float)$p['y'], 'ungefar' => !empty($p['ungefar'])];
  $nr = mb_strtolower(trim((string)($a['nummer'] ?? '')));
  if ($nr !== '' && isset($nummer[$nr])) return ['x' => (float)$nummer[$nr][0], 'y' => (float)$nummer[$nr][1], 'ungefar' => false];
  return null;
}
