<?php
// Modulen "service": serviceappens regler, utan lagring (tester: php test/service/test.php). 2.0.
//
// Ett ärende är ett fel på en plats (typ fel, t.ex. "Östra servicehuset 3 · Dusch · Munstycket är trasigt") eller ett
// uppdrag med egna ord (typ uppdrag, "Kör och kasta de söndriga grillarna"). Gästernas felanmälningar blir anmälningar
// på ett fel; samma fel som redan är öppet läggs till på det (lager.php, service_db_fel).
//
// Statusarna: ny → tilldelad (någon har fått det) → pagar (någon gör det) → klar → verifierad (ledningen har kollat).
// inkop = väntar på inköp; när det är köpt går ärendet tillbaka till den som hade det. Ärendets fält: se lager.php.
// Personalen: { id, namn, roll }. Roller: SERVICE_ROLLER. Ledningen (ledning, admin) ger ärenden till någon, sätter
// prioritet och verifierar. Har ingen fått en sådan roll får alla göra allt (en liten camping med en eller två personer).
declare(strict_types=1);

const SERVICE_TEXT_MAX = 1000;
const SERVICE_RUBRIK_MAX = 120;
const SERVICE_PRIO_MAX = 5;
const SERVICE_UPPREPA = ['vecka' => 'Varje vecka', 'manad' => 'Varje månad', 'ar' => 'Varje år'];
const SERVICE_ROLLER = ['personal' => 'Servicepersonal', 'vaktmastare' => 'Vaktmästare', 'reception' => 'Reception', 'ledning' => 'Ledning', 'admin' => 'Admin'];
const SERVICE_LEDNINGSROLLER = ['ledning', 'admin'];
const SERVICE_OPPNA = ['ny', 'tilldelad', 'pagar', 'inkop'];
// Tidsmål i minuter från anmälan, per prioritet (1 = akut). Webbplatsen kan ändra dem (service.json → tidsmal).
const SERVICE_TIDSMAL = ['1' => 60, '2' => 240, '3' => 1440];
// Tillbud (2.4): hur allvarligt det kunde ha blivit.
const SERVICE_ALLVAR = [1 => 'Lindrigt', 2 => 'Allvarligt', 3 => 'Mycket allvarligt'];
const SERVICE_BELOPP_MAX = 10000000;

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
      'namn' => $g('namn'), 'telefon' => $g('telefon'), 'epost' => $g('epost'),
      'bilder' => array_values(array_map(fn($f) => (string)($f['file'] ?? ''), array_filter($entry['files'] ?? [], 'is_array')))],
  ];
}

// ---- Besked till gästen (2.2) ----
// Gästen som lämnade sin e-post i felanmälan får ett mejl när personalen skriver Till gästen och när ärendet blir
// klart. Texterna står i inställningarna (besked); de är på svenska och engelska eftersom vi inte vet gästens språk.

// E-postadresserna att skicka till: giltiga och utan dubbletter. $bara_nya = bara anmälningar som inte har fått
// beskedet om att det är klart. Returnerar [adress => [anmälningarnas id]].
function service_besked_mottagare(array $anmalningar, bool $bara_nya = false): array {
  $ut = [];
  foreach ($anmalningar as $x) {
    if ($bara_nya && !empty($x['besked_skickat'])) continue;
    $e = mb_strtolower(trim((string)($x['epost'] ?? '')));
    if ($e === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $e)) continue;
    $ut[$e][] = (int)($x['id'] ?? 0);
  }
  return $ut;
}

// Mejlet: [ämne, text]. $typ = 'klar' eller 'meddelande'. $b = inställningarna besked, $webbplats = webbplatsens namn.
function service_besked_mejl(string $typ, array $a, string $text, array $b, string $webbplats): array {
  $fel = trim(implode(' – ', array_filter([trim((string)($a['sak'] ?? '')), trim((string)($a['problem'] ?? ''))])));
  $var = trim(implode(', ', array_filter([trim((string)($a['plats'] ?? '')), trim((string)($a['nummer'] ?? ''))])));
  if ($fel === '') $fel = trim((string)($a['rubrik'] ?? ''));
  $ers = ['{fel}' => $fel . ($var !== '' ? " ($var)" : ''), '{sak}' => (string)($a['sak'] ?? ''), '{plats}' => (string)($a['plats'] ?? ''),
    '{text}' => trim($text), '{webbplats}' => $webbplats];
  $amne = trim(preg_replace('/\s+/', ' ', strtr((string)($b[$typ . '_amne'] ?? ''), $ers)));
  $kropp = trim(strtr((string)($b[$typ . '_text'] ?? ''), $ers));
  if (trim((string)($b['fot'] ?? '')) !== '') $kropp .= "\n\n-- \n" . trim(strtr((string)$b['fot'], $ers));
  return [$amne, $kropp . "\n"];
}

// ---- Roller ----

// Har personen ledningens rätt? $roller = alla personers roller. Alla har det om ingen har en ledningsroll.
function service_ar_ledning(array $person, array $roller): bool {
  if (in_array($person['roll'] ?? '', SERVICE_LEDNINGSROLLER, true)) return true;
  return !array_intersect($roller, SERVICE_LEDNINGSROLLER);
}

// ---- Ärendets steg ----

// Ett steg i ärendet. $vad:
//   ta (jag tar det), overta, slapp (någon annan får ta det), klar (med kommentar), oppna (öppna igen),
//   inkop (begär inköp, text = vad som behövs, belopp = ungefär i kronor), kopt (inköpet är klart), och för ledningen
//   tilldela (till = personens id, '' = vem som helst), prio (0–5), verifiera, godkann och avsla (inköp över gränsen).
// $me = { id, namn }, $personal = [id => namn] (de som går att ge ärenden till). $attestgrans = kronor som personalen får
// köpa för utan ledningens godkännande (0 = inget godkännande; ledningens egna inköp är alltid inom gränsen).
// Tillbud (typ tillbud) utreds av ledningen: bara ledningen tar, släpper, markerar klart och öppnar dem igen.
// Returnerar [ärendet, nya meddelanden] (meddelandena som lager.php sparar). Kastar InvalidArgumentException med en
// text till personalen.
function service_steg(array $a, string $vad, array $me, string $nu, array $in, bool $ledning, array $personal, int $attestgrans = 0): array {
  $st = (string)$a['status'];
  $text = trim((string)($in['text'] ?? ''));
  if (mb_strlen($text) > SERVICE_TEXT_MAX) throw new InvalidArgumentException('Texten är för lång.');
  $namn = fn(string $id) => $id === $me['id'] ? $me['namn'] : (string)($personal[$id] ?? 'någon');
  $oppen = in_array($st, SERVICE_OPPNA, true);
  $msg = fn(string $handelse, string $t, string $typ = 'system') => ['typ' => $typ, 'handelse' => $handelse, 'text' => $t,
    'avsandare' => $me['id'], 'avsandare_namn' => $me['namn'], 'skapad' => $nu];
  if (in_array($vad, ['tilldela', 'angra', 'prio', 'verifiera', 'godkann', 'avsla'], true) && !$ledning) throw new InvalidArgumentException('Det är ledningen som gör det här.');
  $tillbud = ($a['typ'] ?? '') === 'tillbud';
  if ($tillbud && !$ledning) throw new InvalidArgumentException('Det är ledningen som utreder tillbud.');
  if ($tillbud && in_array($vad, ['inkop', 'kopt', 'godkann', 'avsla'], true)) throw new InvalidArgumentException('Tillbud har inga inköp.');
  $vantar = $st === 'inkop' && ($a['inkop_attest'] ?? '') === 'vantar';
  $tillbaka = fn() => ($a['av'] ?? '') !== '' ? 'pagar' : (($a['tilldelad'] ?? '') !== '' ? 'tilldelad' : 'ny');
  $stangt = ['klar' => 'Ärendet är redan klart.', 'verifierad' => 'Ärendet är redan klart.', 'inkop' => 'Ärendet väntar på inköp.'];

  switch ($vad) {
    case 'ta':
      if (!in_array($st, ['ny', 'tilldelad'], true)) throw new InvalidArgumentException($st === 'pagar' ? $namn((string)$a['av']) . ' gör redan det här.' : $stangt[$st]);
      if ($st === 'tilldelad' && $a['tilldelad'] !== $me['id'] && !$ledning) throw new InvalidArgumentException('Ärendet är givet till ' . $namn((string)$a['tilldelad']) . '.');
      $a = array_merge($a, ['status' => 'pagar', 'av' => $me['id'], 'tilldelad' => $me['id'], 'tagen' => $nu]);
      return [$a, [$msg('ta', $tillbud ? 'Utreder tillbudet' : 'Tog ärendet')]];
    case 'overta':
      if ($st !== 'pagar') throw new InvalidArgumentException('Ingen gör det här just nu.');
      if ($a['av'] === $me['id']) throw new InvalidArgumentException('Du gör redan det här.');
      $fran = $namn((string)$a['av']);
      $a = array_merge($a, ['av' => $me['id'], 'tilldelad' => $me['id'], 'tagen' => $nu]);
      return [$a, [$msg('overta', "Tog över från $fran")]];
    case 'slapp':
      if ($st !== 'pagar' && $st !== 'tilldelad') throw new InvalidArgumentException('Ärendet är inte ditt.');
      if ($a['av'] !== $me['id'] && $a['tilldelad'] !== $me['id'] && !$ledning) throw new InvalidArgumentException('Ärendet är inte ditt.');
      $a = array_merge($a, ['status' => 'ny', 'av' => '', 'tilldelad' => '', 'tagen' => '']);
      return [$a, [$msg('slapp', 'Släppte ärendet' . ($text !== '' ? ": $text" : ''))]];
    case 'tilldela':
      $till = trim((string)($in['till'] ?? ''));
      if ($till !== '' && !isset($personal[$till])) throw new InvalidArgumentException('Personen finns inte i personalen.');
      if (!$oppen) throw new InvalidArgumentException($stangt[$st]);
      if ($till === (string)$a['tilldelad'] && $st !== 'pagar') return [$a, []];
      $ny = ['tilldelad' => $till];
      if ($st !== 'inkop') $ny += ['status' => $till === '' ? 'ny' : 'tilldelad', 'av' => '', 'tagen' => ''];
      elseif ($a['av'] !== $till) $ny['av'] = '';
      return [array_merge($a, $ny), [$msg('tilldelad', $till === '' ? 'Vem som helst kan ta det' : 'Gav ärendet till ' . $namn($till))]];
    case 'angra':
      // Ledningen ångrar en tilldelning (2.4.3, Ångra efter en dragning i Planering): ärendet får tillbaka vem som hade
      // det och statusen. in: till, status (ny, tilldelad, pagar, inkop), av, tagen.
      if (!$oppen) throw new InvalidArgumentException($stangt[$st]);
      $till = trim((string)($in['till'] ?? ''));
      $status = (string)($in['status'] ?? '');
      $av = trim((string)($in['av'] ?? ''));
      if (!in_array($status, SERVICE_OPPNA, true)) throw new InvalidArgumentException('Okänd status.');
      foreach ([$till, $av] as $x) if ($x !== '' && !isset($personal[$x])) throw new InvalidArgumentException('Personen finns inte i personalen.');
      if ($status === 'pagar' && $av === '') throw new InvalidArgumentException('Någon måste göra det som pågår.');
      if (($status === 'inkop') !== ($st === 'inkop')) throw new InvalidArgumentException('Ärendet har ändrats sedan dess.');
      $tagen = (string)($in['tagen'] ?? '');
      $ny = ['status' => $status, 'tilldelad' => $till, 'av' => $status === 'pagar' || $status === 'inkop' ? $av : '',
        'tagen' => $status === 'pagar' || $status === 'inkop' ? ($tagen !== '' && strtotime($tagen) !== false ? date('c', strtotime($tagen)) : ($a['tagen'] ?: $nu)) : ''];
      $vem = $status === 'pagar' ? $av : $till;
      return [array_merge($a, $ny), [$msg('tilldelad', 'Ångrade' . ($vem !== '' ? ': tillbaka till ' . $namn($vem) : ': vem som helst kan ta det'))]];
    case 'prio':
      $prio = (int)($in['prio'] ?? -1);
      if ($prio < 0 || $prio > SERVICE_PRIO_MAX) throw new InvalidArgumentException('Prioriteten är 1–' . SERVICE_PRIO_MAX . ', eller ingen.');
      if ($prio === (int)$a['prio']) return [$a, []];
      return [array_merge($a, ['prio' => $prio]), [$msg('prio', $prio === 1 ? 'Akut' : ($prio ? "Prioritet $prio" : 'Ingen prioritet'))]];
    case 'inkop':
      if (!in_array($st, ['ny', 'tilldelad', 'pagar'], true)) throw new InvalidArgumentException($stangt[$st]);
      if ($text === '') throw new InvalidArgumentException('Skriv vad som behöver köpas.');
      $b = preg_replace('/[\s\x{00A0}]|kr$|:-$/u', '', trim((string)($in['belopp'] ?? '')));
      if ($b !== '' && (!ctype_digit($b) || (int)$b > SERVICE_BELOPP_MAX)) throw new InvalidArgumentException('Skriv beloppet i hela kronor.');
      $belopp = $b === '' ? null : (int)$b;
      if ($attestgrans > 0 && !$ledning && $belopp === null) throw new InvalidArgumentException('Skriv ungefär vad det kostar.');
      $attest = $attestgrans <= 0 || $ledning || $belopp <= $attestgrans ? 'inom' : 'vantar';
      return [array_merge($a, ['status' => 'inkop', 'inkop_belopp' => $belopp, 'inkop_attest' => $attest, 'inkop_attest_av' => '']),
        [$msg('inkop', $text, 'intern')]];
    case 'godkann':
    case 'avsla':
      if (!$vantar) throw new InvalidArgumentException('Inget inköp väntar på godkännande.');
      if ($vad === 'godkann') return [array_merge($a, ['inkop_attest' => 'godkand', 'inkop_attest_av' => $me['id']]),
        [$msg('godkand', 'Godkände inköpet' . ($text !== '' ? ": $text" : ''))]];
      return [array_merge($a, ['status' => $tillbaka(), 'inkop_attest' => 'avslagen', 'inkop_attest_av' => $me['id']]),
        [$msg('avslagen', 'Avslog inköpet' . ($text !== '' ? ": $text" : ''))]];
    case 'kopt':
      if ($st !== 'inkop') throw new InvalidArgumentException('Ärendet väntar inte på inköp.');
      if ($vantar && !$ledning) throw new InvalidArgumentException('Inköpet väntar på att ledningen godkänner det.');
      $ny = ['status' => $tillbaka()] + ($vantar ? ['inkop_attest' => 'godkand', 'inkop_attest_av' => $me['id']] : []);
      return [array_merge($a, $ny), [$msg('kopt', 'Köpt' . ($text !== '' ? ": $text" : ''))]];
    case 'klar':
      if (!$oppen) throw new InvalidArgumentException($stangt[$st]);
      $a = array_merge($a, ['status' => 'klar', 'av' => $me['id'], 'klar' => $nu, 'tagen' => $a['tagen'] ?: $nu]);
      if ($tillbud && $text === '') throw new InvalidArgumentException('Skriv vad som är gjort så att det inte händer igen.');
      return [$a, [$msg('klar', $text, 'intern')]];
    case 'verifiera':
      if ($st !== 'klar') throw new InvalidArgumentException($st === 'verifierad' ? 'Ärendet är redan verifierat.' : 'Ärendet är inte klart.');
      return [array_merge($a, ['status' => 'verifierad', 'verifierad' => $nu, 'verifierad_av' => $me['id']]), [$msg('verifierad', 'Verifierade')]];
    case 'oppna':
      if ($oppen) throw new InvalidArgumentException('Ärendet är redan öppet.');
      $a = array_merge($a, ['status' => 'ny', 'av' => '', 'tilldelad' => '', 'tagen' => '', 'klar' => '', 'verifierad' => '', 'verifierad_av' => '']);
      return [$a, [$msg('oppna', 'Öppnade igen' . ($text !== '' ? ": $text" : ''))]];
  }
  throw new InvalidArgumentException('Okänd ändring.');
}

// ---- Tidsmål och ordning ----

// Tidsmålet för ärendet: { mal: minuter eller null, kvar: minuter kvar (negativt = över tiden) eller null, akut: bool }.
// Målet räknas från anmälan och gäller bara öppna ärenden som inte väntar på inköp.
function service_mal(array $a, string $nu, array $tidsmal = SERVICE_TIDSMAL): array {
  $mal = $tidsmal[(string)(int)$a['prio']] ?? null;
  $mal = $mal === null ? null : (int)$mal;
  $akut = (int)$a['prio'] === 1;
  if ($mal === null || !in_array($a['status'], ['ny', 'tilldelad', 'pagar'], true)) return ['mal' => $mal, 'kvar' => null, 'akut' => $akut];
  $gatt = intdiv(strtotime($nu) - strtotime((string)$a['skapad']), 60);
  return ['mal' => $mal, 'kvar' => $mal - $gatt, 'akut' => $akut];
}

// Ordningen i listorna: akut och över tidsmålet först, sedan prioritet (1 högst, ingen sist), sedan äldst.
// $a och $b har fälten från service_mal (akut, kvar).
function service_ordning(array $a, array $b): int {
  $fram = fn($x) => !empty($x['akut']) || (isset($x['kvar']) && $x['kvar'] !== null && $x['kvar'] < 0) ? 0 : 1;
  $p = fn($x) => (int)($x['prio'] ?? 0) ?: 99;
  return [$fram($a), $p($a), (string)$a['skapad'], (int)$a['id']] <=> [$fram($b), $p($b), (string)$b['skapad'], (int)$b['id']];
}

// ---- Tillbud (2.4) ----

// Kontrollerar och städar fälten för ett tillbud: vad som hände (rubrik), var, när (tom = nu, inte i framtiden),
// hur allvarligt det kunde ha blivit (1–3), om någon skadades och en beskrivning.
function service_tillbud_falt(array $in, string $nu): array {
  $t = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', (string)($in[$k] ?? ''))), 0, $max);
  $f = ['rubrik' => $t('rubrik', SERVICE_RUBRIK_MAX), 'plats' => $t('plats', 200), 'text' => $t('text', SERVICE_TEXT_MAX),
    'tillbud_allvar' => (int)($in['allvar'] ?? 0), 'tillbud_skada' => !empty($in['skada']) && $in['skada'] !== '0' ? 1 : 0];
  if ($f['rubrik'] === '') throw new InvalidArgumentException('Skriv vad som hände.');
  if (!isset(SERVICE_ALLVAR[$f['tillbud_allvar']])) throw new InvalidArgumentException('Välj hur allvarligt det kunde ha blivit.');
  $nar = trim((string)($in['nar'] ?? ''));
  $ts = $nar === '' ? strtotime($nu) : strtotime($nar);
  if ($ts === false) throw new InvalidArgumentException('Skriv när det hände.');
  if ($ts > strtotime($nu) + 600) throw new InvalidArgumentException('Tiden kan inte vara i framtiden.');
  $f['tillbud_nar'] = date('c', $ts);
  return $f;
}

// Mejlet till ledningen om ett nytt tillbud (2.4.1): [ämne, text]. $a = tillbudet, $vem = den som rapporterade,
// $lank = tillbudet i appen.
function service_tillbud_mejl(array $a, string $vem, string $webbplats, string $lank): array {
  $nar = (string)($a['tillbud_nar'] ?? '');
  $rader = ['Ett nytt tillbud är rapporterat i serviceappen.', '',
    'Vad hände: ' . $a['rubrik'],
    'Var: ' . (($a['plats'] ?? '') !== '' ? $a['plats'] : '(inte angivet)'),
    'När: ' . ($nar !== '' ? date('Y-m-d H:i', strtotime($nar)) : '(inte angivet)'),
    'Kunde ha blivit: ' . (SERVICE_ALLVAR[(int)($a['tillbud_allvar'] ?? 0)] ?? '(inte angivet)'),
    'Skadades någon: ' . (!empty($a['tillbud_skada']) ? 'Ja' : 'Nej'),
    'Rapporterat av: ' . ($vem !== '' ? $vem : 'personalen')];
  if (trim((string)($a['text'] ?? '')) !== '') array_push($rader, '', trim((string)$a['text']));
  array_push($rader, '', 'Utred tillbudet i appen:', $lank, '', '-- ', $webbplats);
  $amne = 'Nytt tillbud: ' . preg_replace('/\s+/u', ' ', (string)$a['rubrik']) . (!empty($a['tillbud_skada']) ? ' (någon skadades)' : '');
  return [$amne, implode("\n", $rader) . "\n"];
}

// ---- Uppdrag och återkommande ----

// Kontrollerar och städar fälten för ett uppdrag (och ett återkommande uppdrag). $personal = [id => namn].
function service_uppdrag_falt(array $in, array $personal): array {
  $t = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', (string)($in[$k] ?? ''))), 0, $max);
  $f = ['rubrik' => $t('rubrik', SERVICE_RUBRIK_MAX), 'plats' => $t('plats', 200), 'text' => $t('text', SERVICE_TEXT_MAX),
    'prio' => (int)($in['prio'] ?? 0), 'tilldelad' => $t('tilldelad', 16)];
  if ($f['rubrik'] === '') throw new InvalidArgumentException('Skriv vad som ska göras.');
  if ($f['prio'] < 0 || $f['prio'] > SERVICE_PRIO_MAX) throw new InvalidArgumentException('Prioriteten är 1–' . SERVICE_PRIO_MAX . '.');
  if ($f['tilldelad'] !== '' && !isset($personal[$f['tilldelad']])) throw new InvalidArgumentException('Personen finns inte i personalen.');
  return $f;
}

// Ett återkommande uppdrag: { id, start: YYYY-MM-DD, upprepa: vecka|manad|ar, k, … }. k = hur många gånger uppdraget
// har kommit. Nästa gång = start + k perioder. En månad/ett år framåt behåller dagen i månaden, men inte förbi
// månadens slut (31 jan → 28 feb → 31 mar).
function service_period_datum(string $start, string $upprepa, int $k): string {
  $s = new DateTimeImmutable($start);
  if ($upprepa === 'vecka') return $s->modify('+' . (7 * $k) . ' days')->format('Y-m-d');
  $m = (int)$s->format('n') - 1 + $k * ($upprepa === 'ar' ? 12 : 1);
  $y = (int)$s->format('Y') + intdiv($m, 12);
  $m = $m % 12 + 1;
  $sista = (int)(new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
  return sprintf('%04d-%02d-%02d', $y, $m, min((int)$s->format('j'), $sista));
}

// Ett nytt återkommande uppdrag. $in = uppdragets fält + start och upprepa. Returnerar raden för lager.php.
function service_regel_ny(array $in, string $vem, string $nu, array $personal): array {
  $f = service_uppdrag_falt($in, $personal);
  $start = trim((string)($in['start'] ?? ''));
  $upprepa = (string)($in['upprepa'] ?? '');
  if (!isset(SERVICE_UPPREPA[$upprepa])) throw new InvalidArgumentException('Välj hur ofta uppdraget kommer.');
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !checkdate((int)substr($start, 5, 2), (int)substr($start, 8, 2), (int)substr($start, 0, 4)))
    throw new InvalidArgumentException('Välj när uppdraget kommer första gången.');
  return $f + ['start' => $start, 'upprepa' => $upprepa, 'k' => 0, 'skapad_av' => $vem, 'skapad' => $nu];
}

function service_regel_nasta(array $r): string {
  return service_period_datum((string)$r['start'], (string)$r['upprepa'], (int)($r['k'] ?? 0));
}

// Ska det återkommande uppdraget komma nu? Returnerar [nytt k, skapa: bool]. Missade gånger (ingen öppnade appen)
// blir ett uppdrag, och inget nytt skapas medan förra gångens uppdrag är öppet ($oppet).
function service_regel_kor(array $r, string $idag, bool $oppet): array {
  $k = (int)($r['k'] ?? 0);
  if (service_period_datum($r['start'], $r['upprepa'], $k) > $idag) return [$k, false];
  while (service_period_datum($r['start'], $r['upprepa'], $k + 1) <= $idag) $k++;
  return [$k + 1, !$oppet];
}

// ---- Foton, statistik och kartan ----

// Numret till ärendets nästa foto (<ärende>-<n>.jpg), utifrån ärendets filer.
function service_nasta_foto(array $filer): int {
  $n = 0;
  foreach ($filer as $f) if (preg_match('/^\d+-(\d+)\.jpg$/', (string)$f, $m)) $n = max($n, (int)$m[1]);
  return $n + 1;
}

// Översikten: öppna per status, över tidsmålet, klara i dag, snittid från anmälan till klart och de vanligaste felen de
// senaste $dagar dagarna. $arenden = lagrets ärenden (öppna och klara).
function service_statistik(array $arenden, string $nu, int $dagar = 30, array $tidsmal = SERVICE_TIDSMAL): array {
  $idag = substr($nu, 0, 10);
  $fran = date('Y-m-d', strtotime($idag) - $dagar * 86400);
  $out = ['ny' => 0, 'tilldelad' => 0, 'pagar' => 0, 'inkop' => 0, 'overMal' => 0, 'klaraIdag' => 0, 'snittMinuter' => null, 'klaraPeriod' => 0, 'topp' => [], 'dagar' => $dagar];
  $tider = [];
  $antal = [];
  foreach ($arenden as $a) {
    if (($a['typ'] ?? '') === 'tillbud') continue;   // tillbuden har egen lista
    $st = (string)$a['status'];
    if (isset($out[$st]) && in_array($st, SERVICE_OPPNA, true)) $out[$st]++;
    $m = service_mal($a, $nu, $tidsmal);
    if ($m['kvar'] !== null && $m['kvar'] < 0) $out['overMal']++;
    $klar = (string)($a['klar'] ?? '');
    if ($klar !== '' && !in_array($st, SERVICE_OPPNA, true)) {
      if (substr($klar, 0, 10) === $idag) $out['klaraIdag']++;
      if (substr($klar, 0, 10) >= $fran) {
        $out['klaraPeriod']++;
        $t = strtotime($klar) - strtotime((string)$a['skapad']);
        if ($t >= 0) $tider[] = $t;
      }
    }
    if ($a['typ'] === 'fel' && substr((string)$a['skapad'], 0, 10) >= $fran) {
      $namn = implode(' · ', array_filter([$a['plats'], $a['sak'], $a['problem']], fn($x) => $x !== ''));
      $antal[$namn] = ($antal[$namn] ?? 0) + max(1, (int)($a['antal'] ?? 1));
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
