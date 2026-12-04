<?php
// Modulen "program" (Dragsö, 2026-12-04): sommarprogrammet i CMS:et. Visas som "Händer i dag" på På plats och som
// veckoschema och datumlista på sidan Sommarprogram (includes/handelser.php). Ligger i site.json → program, en lista:
//   id     fast id (översättningarna följer det)
//   typ    'vecka' = återkommer vissa veckodagar mellan from och to, 'datum' = en enda dag (datum)
//   dagar  [1–7] (1 = måndag) för vecka, annars []
//   from, to, datum   Y-m-d ('' när de inte används)
//   tid, slut         HH:MM, eller '' (tid '' = hela dagen; slut '' = en timme). Slut 00:00 = midnatt.
//   namn, plats, info, pris, anm   texterna (översätts); pris t.ex. "Gratis" eller "25 kr", anm t.ex. "Föranmälan i receptionen"
//   for    'alla' | 'barn' | 'unga' | 'vuxna' (filtret på På plats)

const PROGRAM_MAX = 300;
const PROGRAM_KEYS = ['id', 'typ', 'dagar', 'from', 'to', 'datum', 'tid', 'slut', 'namn', 'plats', 'info', 'pris', 'anm', 'for'];
const PROGRAM_FOR = ['alla', 'barn', 'unga', 'vuxna'];

function program_datum($v): bool {
  return is_string($v) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

function program_tid($v): bool {
  return is_string($v) && ($v === '' || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v));
}

function validate_program($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med händelser');
  if (count($list) > PROGRAM_MAX) throw new InvalidArgumentException('Max ' . PROGRAM_MAX . ' händelser');
  $ids = [];
  foreach ($list as $i => $h) {
    $where = 'händelse ' . ($i + 1) . (is_array($h) && is_string($h['namn'] ?? null) && $h['namn'] !== '' ? ' (' . $h['namn'] . ')' : '');
    if (!is_array($h) || array_is_list($h) || array_diff(array_keys($h), PROGRAM_KEYS) || array_diff(PROGRAM_KEYS, array_keys($h)))
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!is_string($h['id']) || !preg_match('/^[a-z0-9-]{1,40}$/', $h['id']) || isset($ids[$h['id']]))
      throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$h['id']] = true;
    if ($h['typ'] === 'vecka') {
      if (!is_array($h['dagar']) || !array_is_list($h['dagar']) || !$h['dagar'] || count(array_unique($h['dagar'])) !== count($h['dagar'])
        || array_filter($h['dagar'], fn($d) => !is_int($d) || $d < 1 || $d > 7))
        throw new InvalidArgumentException("Välj minst en veckodag i $where");
      if (!program_datum($h['from']) || !program_datum($h['to'])) throw new InvalidArgumentException("Ogiltig period i $where");
      if ($h['from'] > $h['to']) throw new InvalidArgumentException("Perioden slutar innan den börjar i $where");
      if ($h['datum'] !== '') throw new InvalidArgumentException("Felaktigt datum i $where");
    } elseif ($h['typ'] === 'datum') {
      if (!program_datum($h['datum'])) throw new InvalidArgumentException("Ogiltigt datum i $where");
      if ($h['dagar'] !== [] || $h['from'] !== '' || $h['to'] !== '') throw new InvalidArgumentException("Felaktig period i $where");
    } else throw new InvalidArgumentException("Ogiltig typ i $where");
    if (!program_tid($h['tid']) || !program_tid($h['slut'])) throw new InvalidArgumentException("Ogiltig tid i $where");
    if ($h['tid'] === '' && $h['slut'] !== '') throw new InvalidArgumentException("Sluttid utan starttid i $where");
    if ($h['slut'] !== '' && $h['slut'] !== '00:00' && $h['slut'] <= $h['tid']) throw new InvalidArgumentException("Sluttiden är före starttiden i $where");
    foreach (['namn' => 80, 'plats' => 60, 'info' => 160, 'pris' => 30, 'anm' => 80] as $k => $max) {
      if (!is_string($h[$k]) || mb_strlen($h[$k]) > $max || preg_match('/[\x00-\x1F\x7F<>]/', $h[$k]))
        throw new InvalidArgumentException("Ogiltig text i $where (högst $max tecken)");
    }
    if (trim($h['namn']) === '') throw new InvalidArgumentException("Namn saknas i $where");
    if (!in_array($h['for'], PROGRAM_FOR, true)) throw new InvalidArgumentException("Välj vem händelsen passar i $where");
  }
}

return [
  'title' => 'Sommarprogram',
  'page' => __DIR__ . '/page.php',
  'lists' => ['program' => 'validate_program'],
  'translate' => ['program.#.namn', 'program.#.plats', 'program.#.info', 'program.#.pris', 'program.#.anm'],
  // base = kontrollsumma av programmet när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    if ($action === 'program') {
      $list = load_site()['site']['program'] ?? [];
      json_out(['list' => $list, 'base' => sha1(json_encode($list))]);
    }
    if ($action === 'program_save') {
      require_write();
      $in = json_in();
      $list = $in['list'] ?? null;
      with_site_lock(function () use ($in, $list) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($site['program'] ?? [])))
          json_out(['error' => 'Någon annan har ändrat programmet sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        validate_program($list);
        backup_current(current_user());
        $site['program'] = $list;
        write_site($site);
      });
      json_out(['list' => $list, 'base' => sha1(json_encode($list))]);
    }
  },
];
