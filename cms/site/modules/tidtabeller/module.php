<?php
// Modulen "tidtabeller" (Dragsö, 2026-12-04): skärgårdsbåtarnas tidtabeller, som Andreas gör ur Blekingetrafikens.
// Visas på sidan Skärgårdstrafiken, och "Nästa båt" på På plats räknas fram ur dem (includes/tidtabeller.php,
// includes/batar.php). Ligger i site.json → tidtabeller, en lista med tabeller:
//   id, titel, from, to (Y-m-d), intro, hallplats (rubriken över hållplatserna), text (under tabellen, flera rader)
//   turer   [{ id, namn, dagar: 'alla' | 'mf' | 'helg' }]
//   rader   [{ id, stopp, tider: [en ruta per tur] }]     rutan: "09.30", "09.30 (KTD)", "–", ""
//   priser  [{ id, celler: [...] }]                       första raden = rubriken, alla rader lika många celler
// (KTK)/(TK) i en ruta = båten går från Dragsö till stan, (KTD)/(TD) = från stan till Dragsö (Nästa båt).

const TT_MAX = 12;
const TT_KEYS = ['id', 'titel', 'from', 'to', 'intro', 'hallplats', 'turer', 'rader', 'priser', 'text'];
const TT_DAGAR = ['alla', 'mf', 'helg'];

function tt_text($v, int $max, bool $rader = false): bool {
  return is_string($v) && mb_strlen($v) <= $max && !preg_match($rader ? '/[\x00-\x09\x0B-\x1F\x7F<>]/' : '/[\x00-\x1F\x7F<>]/', $v);
}

function tt_id($v): bool {
  return is_string($v) && preg_match('/^[a-z0-9-]{1,40}$/', $v) === 1;
}

function tt_datum($v): bool {
  return is_string($v) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

// Listan med objekt som var och en har exakt nycklarna $keys och ett unikt id.
function tt_objekt($list, array $keys, int $max, string $vad, string $where): void {
  if (!is_array($list) || !array_is_list($list) || count($list) > $max) throw new InvalidArgumentException("För många $vad i $where (högst $max)");
  $ids = [];
  foreach ($list as $o) {
    if (!is_array($o) || array_is_list($o) || array_diff(array_keys($o), $keys) || array_diff($keys, array_keys($o)))
      throw new InvalidArgumentException("Felaktiga fält bland $vad i $where");
    if (!tt_id($o['id']) || isset($ids[$o['id']])) throw new InvalidArgumentException("Ogiltigt id bland $vad i $where");
    $ids[$o['id']] = true;
  }
}

function validate_tidtabeller($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med tidtabeller');
  if (count($list) > TT_MAX) throw new InvalidArgumentException('Högst ' . TT_MAX . ' tidtabeller');
  $ids = [];
  foreach ($list as $i => $t) {
    $where = 'tidtabell ' . ($i + 1) . (is_array($t) && is_string($t['titel'] ?? null) && $t['titel'] !== '' ? ' (' . $t['titel'] . ')' : '');
    if (!is_array($t) || array_is_list($t) || array_diff(array_keys($t), TT_KEYS) || array_diff(TT_KEYS, array_keys($t)))
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!tt_id($t['id']) || isset($ids[$t['id']])) throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$t['id']] = true;
    if (!tt_text($t['titel'], 80) || trim($t['titel']) === '') throw new InvalidArgumentException("Rubrik saknas i $where");
    if (!tt_datum($t['from']) || !tt_datum($t['to'])) throw new InvalidArgumentException("Fyll i perioden i $where");
    if ($t['from'] > $t['to']) throw new InvalidArgumentException("Perioden slutar innan den börjar i $where");
    if (!tt_text($t['intro'], 200)) throw new InvalidArgumentException("För lång text under rubriken i $where (högst 200 tecken)");
    if (!tt_text($t['hallplats'], 40)) throw new InvalidArgumentException("För lång rubrik över hållplatserna i $where");
    if (!tt_text($t['text'], 3000, true)) throw new InvalidArgumentException("För lång text under tabellen i $where (högst 3000 tecken)");
    tt_objekt($t['turer'], ['id', 'namn', 'dagar'], 24, 'turer', $where);
    foreach ($t['turer'] as $k => $tur) {
      if (!tt_text($tur['namn'], 40)) throw new InvalidArgumentException('För långt namn på tur ' . ($k + 1) . " i $where");
      if (!in_array($tur['dagar'], TT_DAGAR, true)) throw new InvalidArgumentException('Välj vilka dagar tur ' . ($k + 1) . " går i $where");
    }
    tt_objekt($t['rader'], ['id', 'stopp', 'tider'], 60, 'hållplatser', $where);
    foreach ($t['rader'] as $r => $rad) {
      $vid = 'hållplats ' . ($r + 1) . ($rad['stopp'] !== '' && is_string($rad['stopp']) ? ' (' . $rad['stopp'] . ')' : '') . " i $where";
      if (!tt_text($rad['stopp'], 60)) throw new InvalidArgumentException("För långt namn på $vid");
      if (!is_array($rad['tider']) || !array_is_list($rad['tider']) || count($rad['tider']) !== count($t['turer']))
        throw new InvalidArgumentException("Fel antal tider för $vid");
      foreach ($rad['tider'] as $x) if (!tt_text($x, 30)) throw new InvalidArgumentException("För lång ruta för $vid (högst 30 tecken)");
    }
    tt_objekt($t['priser'], ['id', 'celler'], 15, 'prisrader', $where);
    $n = null;
    foreach ($t['priser'] as $rad) {
      if (!is_array($rad['celler']) || !array_is_list($rad['celler']) || count($rad['celler']) < 2 || count($rad['celler']) > 6)
        throw new InvalidArgumentException("Prisraderna i $where ska ha 2–6 kolumner");
      if ($n !== null && count($rad['celler']) !== $n) throw new InvalidArgumentException("Prisraderna i $where har olika många kolumner");
      $n = count($rad['celler']);
      foreach ($rad['celler'] as $c) if (!tt_text($c, 160)) throw new InvalidArgumentException("För lång text bland priserna i $where (högst 160 tecken)");
    }
  }
}

return [
  'title' => 'Tidtabeller',
  'page' => __DIR__ . '/page.php',
  'lists' => ['tidtabeller' => 'validate_tidtabeller'],
  'translate' => ['tidtabeller.#.titel', 'tidtabeller.#.intro', 'tidtabeller.#.hallplats', 'tidtabeller.#.text',
    'tidtabeller.#.turer.#.namn', 'tidtabeller.#.rader.#.stopp', 'tidtabeller.#.priser.#.celler.#'],
  // base = kontrollsumma av tabellerna när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    if ($action === 'tidtabeller') {
      $list = load_site()['site']['tidtabeller'] ?? [];
      json_out(['list' => $list, 'base' => sha1(json_encode($list))]);
    }
    if ($action === 'tidtabeller_save') {
      require_write();
      $in = json_in();
      $list = $in['list'] ?? null;
      with_site_lock(function () use ($in, $list) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($site['tidtabeller'] ?? [])))
          json_out(['error' => 'Någon annan har ändrat tidtabellerna sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        try { validate_tidtabeller($list); }
        catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 422); }
        backup_current(current_user());
        $site['tidtabeller'] = $list;
        write_site($site);
      });
      json_out(['list' => $list, 'base' => sha1(json_encode($list))]);
    }
  },
];
