<?php
// Modulen "platsstorlekar" (Dragsö, 2026-12-04): hur stor varje campingplats är, som i Andreas PDF Platsstorlekar.pdf.
// Andreas ville att gästen ska se om ekipaget får plats innan bokningen. Ligger i site.json → platsstorlekar:
//   version  texten "VERSION …" i PDF:en, t.ex. 2025-06-21 (visas på sidan Platsstorlekar)
//   platser  [{ nr, djup, bredd, sakerhet, oregelbunden }]
//            nr = platsnumret (101, 41A), djup = största längd på husvagn/husbil med drag och bil i meter ("10,2"),
//            bredd = bredden ("8,0", eller "5,2-3,4" / "3,5/11,5" när den varierar), sakerhet = * i PDF:en (måtten
//            räknar med säkerhetsavstånd upp till 4 m till grannen), oregelbunden = ** (inte rektangulär, bredden varierar).
// Används av Lediga platser (sök på ekipagets längd), Hitta din plats och tabellen på sidan Platsstorlekar
// (includes/platsstorlekar.php). Siffror översätts inte.

const PS_MAX = 1500;
const PS_KEYS = ['nr', 'djup', 'bredd', 'sakerhet', 'oregelbunden'];

function validate_platsstorlekar($ps): void {
  if (!is_array($ps) || array_is_list($ps) || array_diff(array_keys($ps), ['version', 'platser']) || count($ps) !== 2)
    throw new InvalidArgumentException('Felaktiga fält i platsstorlekarna');
  if (!is_string($ps['version']) || mb_strlen($ps['version']) > 40 || preg_match('/[\x00-\x1F\x7F<>]/', $ps['version']))
    throw new InvalidArgumentException('Ogiltig version (högst 40 tecken)');
  $l = $ps['platser'];
  if (!is_array($l) || !array_is_list($l)) throw new InvalidArgumentException('Ogiltig lista med platser');
  if (count($l) > PS_MAX) throw new InvalidArgumentException('Högst ' . PS_MAX . ' platser');
  $nr = [];
  foreach ($l as $i => $p) {
    $where = 'rad ' . ($i + 1);
    if (!is_array($p) || array_is_list($p) || array_diff(array_keys($p), PS_KEYS) || array_diff(PS_KEYS, array_keys($p)))
      throw new InvalidArgumentException("Felaktiga fält på $where");
    if (!is_string($p['nr']) || !preg_match('/^[A-Za-z0-9]{1,6}$/', $p['nr'])) throw new InvalidArgumentException("Ogiltigt platsnummer på $where (bokstäver och siffror, högst 6)");
    $where = 'plats ' . $p['nr'];
    $key = strtoupper($p['nr']);
    if (isset($nr[$key])) throw new InvalidArgumentException("Plats {$p['nr']} finns två gånger");
    $nr[$key] = true;
    if (!is_string($p['djup']) || !preg_match('/^\d{1,2}(,\d{1,2})?$/', $p['djup'])) throw new InvalidArgumentException("Skriv djupet i meter på $where, t.ex. 10,2");
    if (!is_string($p['bredd']) || !preg_match('/^[0-9,\/\- ]{0,20}$/', $p['bredd'])) throw new InvalidArgumentException("Skriv bredden i meter på $where, t.ex. 8,0 eller 5,2-3,4");
    if (!is_bool($p['sakerhet']) || !is_bool($p['oregelbunden'])) throw new InvalidArgumentException("Felaktiga markeringar på $where");
  }
}

return [
  'title' => 'Platsstorlekar',
  'page' => __DIR__ . '/page.php',
  'lists' => ['platsstorlekar' => 'validate_platsstorlekar'],
  // base = kontrollsumma när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    if ($action === 'platsstorlekar') {
      $ps = load_site()['site']['platsstorlekar'] ?? ['version' => '', 'platser' => []];
      json_out(['ps' => $ps, 'base' => sha1(json_encode($ps))]);
    }
    if ($action === 'platsstorlekar_save') {
      require_write();
      $in = json_in();
      $ps = $in['ps'] ?? null;
      with_site_lock(function () use ($in, $ps) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($site['platsstorlekar'] ?? ['version' => '', 'platser' => []])))
          json_out(['error' => 'Någon annan har ändrat platsstorlekarna sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        try { validate_platsstorlekar($ps); }
        catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 422); }
        backup_current(current_user());
        $site['platsstorlekar'] = $ps;
        write_site($site);
      });
      json_out(['ps' => $ps, 'base' => sha1(json_encode($ps))]);
    }
  },
];
