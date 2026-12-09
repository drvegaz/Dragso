<?php
// Modulen "service": rutinernas regler (2.1). Rena funktioner utan databas, så att de går att testa
// (test/service/rutiner.php). Lagringen ligger i rutiner-lager.php.
//
// En rutin är en mall som admin bygger i CMS:et: namn, plats, schema, vem som gör den, och stegen. Stegen sparas i
// versioner: ändras stegen blir det en ny version, och ett genomförande (en körning) sparar vilken version som gällde.
// En körning är rutinen en viss dag: svaren per steg, vem som signerade och när, och ledningens kontrollsignering.
declare(strict_types=1);

// Stegtyper: rubrik (en avdelning, t.ex. DAMTOALETTER), bock, ja/nej (Nej = avvikelse), siffra (utanför min–max =
// avvikelse), foto och fritext.
const SERVICE_STEGTYPER = ['rubrik' => 'Rubrik', 'bock' => 'Bock', 'janej' => 'Ja/nej', 'siffra' => 'Siffra', 'foto' => 'Foto', 'text' => 'Fritext'];
// Hur ofta: varje dag, vissa veckodagar, en dag i månaden, eller vid behov (startas när någon behöver den, t.ex. från en QR-kod).
const SERVICE_RUTIN_UPPREPA = ['dag' => 'Varje dag', 'vecka' => 'Vissa veckodagar', 'manad' => 'En dag i månaden', 'behov' => 'Vid behov'];
const SERVICE_RUTIN_STEG_MAX = 100;
const SERVICE_RUTIN_TEXT_MAX = 200;     // stegets text
const SERVICE_RUTIN_HJALP_MAX = 2000;   // instruktionen
const SERVICE_RUTIN_SVAR_MAX = 1000;    // fritext i ett svar

// Ett id för ett nytt steg (stegen behåller sitt id mellan versionerna, så att svaren går att jämföra).
function service_rutin_steg_id(): string { return 's' . bin2hex(random_bytes(4)); }

// En text utan styrtecken, högst $max tecken.
function service_rutin_rent($v, int $max): string {
  return mb_substr(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', mb_scrub((string)$v, 'UTF-8'))), 0, $max);
}

// Ett filnamn som rutinerna själva har sparat (instruktionsbild/-video, foto, signatur), eller ''.
function service_rutin_filnamn($f): string {
  $f = (string)$f;
  return preg_match('/^(h-[a-f0-9]{16}\.(jpg|mp4|webm)|k\d+-[a-z0-9]+\.(jpg|png))$/', $f) ? $f : '';
}

// Stegen som admin skickade, kontrollerade och i samma form varje gång (så att två versioner går att jämföra).
function service_rutin_steg_in($steg): array {
  if (!is_array($steg)) throw new InvalidArgumentException('Stegen saknas.');
  if (count($steg) > SERVICE_RUTIN_STEG_MAX) throw new InvalidArgumentException('En rutin har högst ' . SERVICE_RUTIN_STEG_MAX . ' steg.');
  $ut = [];
  $ids = [];
  foreach (array_values($steg) as $i => $s) {
    if (!is_array($s)) throw new InvalidArgumentException('Steg ' . ($i + 1) . ' är trasigt.');
    $typ = (string)($s['typ'] ?? '');
    if (!isset(SERVICE_STEGTYPER[$typ])) throw new InvalidArgumentException('Steg ' . ($i + 1) . ' har en okänd typ.');
    $text = service_rutin_rent($s['text'] ?? '', SERVICE_RUTIN_TEXT_MAX);
    if ($text === '') throw new InvalidArgumentException('Steg ' . ($i + 1) . ' saknar text.');
    $id = preg_match('/^s[a-f0-9]{8}$/', (string)($s['id'] ?? '')) ? (string)$s['id'] : service_rutin_steg_id();
    while (isset($ids[$id])) $id = service_rutin_steg_id();
    $ids[$id] = true;
    $x = ['id' => $id, 'typ' => $typ, 'text' => $text];
    if ($typ !== 'rubrik') {
      $x['frivillig'] = !empty($s['frivillig']);
      $hjalp = is_array($s['hjalp'] ?? null) ? $s['hjalp'] : [];
      $h = ['text' => service_rutin_rent($hjalp['text'] ?? '', SERVICE_RUTIN_HJALP_MAX),
        'bild' => service_rutin_filnamn($hjalp['bild'] ?? ''), 'video' => service_rutin_filnamn($hjalp['video'] ?? '')];
      if ($h['bild'] !== '' && !str_ends_with($h['bild'], '.jpg')) $h['bild'] = '';
      if ($h['video'] !== '' && str_ends_with($h['video'], '.jpg')) $h['video'] = '';
      $x['hjalp'] = array_filter($h, fn($v) => $v !== '') ?: null;
      if ($x['hjalp'] === null) unset($x['hjalp']);
    }
    if ($typ === 'siffra') {
      $tal = fn($v) => $v === null || $v === '' ? null : (is_numeric(str_replace(',', '.', (string)$v)) ? (float)str_replace(',', '.', (string)$v) : throw new InvalidArgumentException('Steg ' . ($i + 1) . ': gränsvärdet är inte en siffra.'));
      $x['min'] = $tal($s['min'] ?? null);
      $x['max'] = $tal($s['max'] ?? null);
      if ($x['min'] !== null && $x['max'] !== null && $x['min'] > $x['max']) throw new InvalidArgumentException('Steg ' . ($i + 1) . ': lägsta värdet är större än högsta.');
      $x['enhet'] = service_rutin_rent($s['enhet'] ?? '', 12);
    }
    $ut[] = $x;
  }
  if (!array_filter($ut, fn($s) => $s['typ'] !== 'rubrik')) throw new InvalidArgumentException('Rutinen behöver minst ett steg att göra.');
  return $ut;
}

// Rutinens uppgifter (utom stegen) från CMS:et, kontrollerade. $roller = SERVICE_ROLLER, $personal = [id => namn].
function service_rutin_in(array $in, array $roller, array $personal): array {
  $hm = function ($v, string $vad): string {
    $v = trim((string)$v);
    if ($v === '') return '';
    if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $v, $m)) throw new InvalidArgumentException("$vad ska vara en tid som 12:00.");
    return sprintf('%02d:%02d', $m[1], $m[2]);
  };
  $md = function ($v, string $vad): string {
    $v = trim((string)$v);
    if ($v === '') return '';
    if (!preg_match('/^(\d{1,2})-(\d{1,2})$/', $v, $m) || !checkdate((int)$m[1], (int)$m[2], 2024)) throw new InvalidArgumentException("$vad ska vara månad och dag som 05-01.");
    return sprintf('%02d-%02d', $m[1], $m[2]);
  };
  $r = [
    'namn' => service_rutin_rent($in['namn'] ?? '', 120),
    'plats' => service_rutin_rent($in['plats'] ?? '', 200),
    'upprepa' => (string)($in['upprepa'] ?? ''),
    'dagar' => '',
    'manadsdag' => 0,
    'start' => $hm($in['start'] ?? '', 'Starttiden'),
    'senast' => $hm($in['senast'] ?? '', 'Klar senast'),
    'fran' => $md($in['fran'] ?? '', 'Säsongens början'),
    'till' => $md($in['till'] ?? '', 'Säsongens slut'),
    'roll' => (string)($in['roll'] ?? ''),
    'person' => (string)($in['person'] ?? ''),
    'kontroll' => !empty($in['kontroll']),
    'slutfoto' => !empty($in['slutfoto']),
    'aktiv' => !array_key_exists('aktiv', $in) || !empty($in['aktiv']),
  ];
  if ($r['namn'] === '') throw new InvalidArgumentException('Ge rutinen ett namn.');
  if (!isset(SERVICE_RUTIN_UPPREPA[$r['upprepa']])) throw new InvalidArgumentException('Välj hur ofta rutinen görs.');
  if ($r['upprepa'] === 'vecka') {
    $d = array_values(array_unique(array_filter(array_map('intval', (array)($in['dagar'] ?? [])), fn($x) => $x >= 1 && $x <= 7)));
    sort($d);
    if (!$d) throw new InvalidArgumentException('Välj vilka veckodagar.');
    $r['dagar'] = implode(',', $d);
  }
  if ($r['upprepa'] === 'manad') {
    $r['manadsdag'] = (int)($in['manadsdag'] ?? 0);
    if ($r['manadsdag'] < 1 || $r['manadsdag'] > 31) throw new InvalidArgumentException('Välj en dag i månaden (1–31).');
  }
  if (($r['fran'] === '') !== ($r['till'] === '')) throw new InvalidArgumentException('Fyll i både början och slutet av säsongen, eller ingen av dem.');
  if ($r['roll'] !== '' && !isset($roller[$r['roll']])) throw new InvalidArgumentException('Okänd roll.');
  if ($r['person'] !== '' && !isset($personal[$r['person']])) throw new InvalidArgumentException('Personen finns inte i personalen.');
  return $r;
}

// Görs rutinen dag $datum (YYYY-MM-DD)? Vid behov = aldrig av sig själv. En dag i månaden som inte finns (31 i april)
// blir månadens sista dag. Säsongen (fran–till, MM-DD) kan gå över nyår (10-01–04-30).
function service_rutin_idag(array $r, string $datum): bool {
  if (empty($r['aktiv']) || ($r['upprepa'] ?? '') === 'behov') return false;
  $d = new DateTimeImmutable($datum);
  $md = $d->format('m-d');
  $fran = (string)($r['fran'] ?? ''); $till = (string)($r['till'] ?? '');
  if ($fran !== '' && $till !== '' && !($fran <= $till ? $md >= $fran && $md <= $till : $md >= $fran || $md <= $till)) return false;
  switch ($r['upprepa']) {
    case 'dag': return true;
    case 'vecka': return in_array((int)$d->format('N'), array_map('intval', explode(',', (string)$r['dagar'])), true);
    case 'manad': return (int)$d->format('j') === min((int)$r['manadsdag'], (int)$d->format('t'));
  }
  return false;
}

// Är rutinen min? Given till mig, till min roll, eller till ingen särskild.
function service_rutin_min(array $r, array $me): bool {
  if (($r['person'] ?? '') !== '') return $r['person'] === $me['id'];
  return ($r['roll'] ?? '') === '' || $r['roll'] === ($me['roll'] ?? '');
}

// Svaret på ett steg, kontrollerat: [värde, avvikelse]. Tomt värde = steget är inte gjort (svaret tas bort).
function service_rutin_svar(array $steg, $varde): array {
  $v = trim((string)$varde);
  switch ($steg['typ']) {
    case 'bock':
      return [$v === '' || $v === '0' ? '' : '1', false];
    case 'janej':
      if (!in_array($v, ['', 'ja', 'nej'], true)) throw new InvalidArgumentException('Svara ja eller nej.');
      return [$v, $v === 'nej'];
    case 'siffra':
      if ($v === '') return ['', false];
      $v = str_replace([',', ' '], ['.', ''], $v);
      if (!is_numeric($v)) throw new InvalidArgumentException('Skriv en siffra.');
      $t = (float)$v;
      $ut = ($steg['min'] ?? null) !== null && $t < $steg['min'] || ($steg['max'] ?? null) !== null && $t > $steg['max'];
      return [rtrim(rtrim(number_format($t, 3, '.', ''), '0'), '.'), $ut];
    case 'text':
      return [service_rutin_rent(str_replace(["\r\n", "\r"], "\n", $v), SERVICE_RUTIN_SVAR_MAX), false];
    case 'foto':
      return [service_rutin_filnamn($v), false];
  }
  throw new InvalidArgumentException('Steget går inte att svara på.');
}

// Hur långt körningen har kommit: { klara, totalt, kvar (obligatoriska steg utan svar), avvikelser }.
// $svar = [steg-id => ['varde' => …, 'avvikelse' => bool]].
// Frivilliga steg räknas bara när de är ifyllda (2.1), så att en klar rutin visar t.ex. 4 av 4.
function service_rutin_forlopp(array $steg, array $svar): array {
  $ut = ['klara' => 0, 'totalt' => 0, 'kvar' => 0, 'avvikelser' => 0];
  foreach ($steg as $s) {
    if ($s['typ'] === 'rubrik') continue;
    $x = $svar[$s['id']] ?? null;
    if ($x !== null && (string)$x['varde'] !== '') {
      $ut['totalt']++;
      $ut['klara']++;
      if (!empty($x['avvikelse'])) $ut['avvikelser']++;
    } elseif (empty($s['frivillig'])) {
      $ut['totalt']++;
      $ut['kvar']++;
    }
  }
  return $ut;
}

// Får körningen signeras? Returnerar null eller vad som saknas.
function service_rutin_kan_signera(array $rutin, array $steg, array $svar, bool $harSlutfoto): ?string {
  $f = service_rutin_forlopp($steg, $svar);
  if ($f['kvar'] > 0) return $f['kvar'] === 1 ? 'Ett steg är inte gjort.' : $f['kvar'] . ' steg är inte gjorda.';
  if (!empty($rutin['slutfoto']) && !$harSlutfoto) return 'Ta ett foto när allt är klart.';
  return null;
}

// Rutinens status en dag, för listan: ej (inte påbörjad), pagar, klar, kontrollerad, och sen (klar senast har passerat).
function service_rutin_status(array $rutin, ?array $korning, string $nu): array {
  $st = $korning['status'] ?? 'ej';
  $datum = (string)($korning['datum'] ?? substr($nu, 0, 10));
  $sen = !in_array($st, ['klar', 'kontrollerad'], true) && ($rutin['senast'] ?? '') !== '' && $datum === substr($nu, 0, 10)
    && substr($nu, 11, 5) > $rutin['senast'];
  return ['status' => $st, 'sen' => $sen];
}

// De dagar de senaste $dagar dagarna (inte i dag) då rutinen skulle ha gjorts men inte blev signerad.
// $gjorda = [datum => status]. Rutinen räknas från dagen den skapades.
function service_rutin_missade(array $r, array $gjorda, string $idag, int $dagar = 14): array {
  $ut = [];
  $skapad = substr((string)($r['skapad'] ?? ''), 0, 10);
  for ($i = $dagar; $i >= 1; $i--) {
    $d = date('Y-m-d', strtotime("$idag -$i days"));
    if ($skapad !== '' && $d < $skapad) continue;
    if (service_rutin_idag($r, $d) && !in_array($gjorda[$d] ?? '', ['klar', 'kontrollerad'], true)) $ut[] = $d;
  }
  return $ut;
}

// En signatur ritad i appen: data:image/png;base64,… Returnerar PNG-filens innehåll eller kastar.
function service_rutin_signatur(string $data): string {
  if (!preg_match('~^data:image/png;base64,([A-Za-z0-9+/=]+)$~', $data, $m)) throw new InvalidArgumentException('Rita din signatur.');
  $png = base64_decode($m[1], true);
  if ($png === false || strlen($png) > 300000 || substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n") throw new InvalidArgumentException('Signaturen gick inte att läsa. Rita den igen.');
  return $png;
}
