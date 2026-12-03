<?php
// Modulen "karta" (Dragsö, 2026-12-03): områdeskartan i CMS:et. Andreas kan byta kartbild, flytta, ändra och lägga till
// punkterna (aktiviteter, bad, service) och platsnumren direkt på kartan. Ligger i site.json under "karta":
//   bild     sökvägen till kartbilden (assets/img/… eller uploads/cms/…)
//   punkter  [{ id, x, y, lager: ['aktiviteter'|'service'], ikon, anim, vatten, sida, namn, text }]
//   platser  [{ nr, x, y, pool }]   nr = platsnumret (34, 41A, T12), pool = bokningens kategori (kan vara tom)
// x, y = läget på bilden i procent. Namn och text översätts (modulen sprak). Sidorna läser allt via dr_karta()
// (includes/karta-data.php), som tar includes/karta-lager.php och platser.json om "karta" saknas.

const KARTA_PUNKTER_MAX = 80;
const KARTA_PLATSER_MAX = 800;
const KARTA_PUNKT_KEYS = ['id', 'x', 'y', 'lager', 'ikon', 'anim', 'vatten', 'sida', 'namn', 'text'];
const KARTA_LAGER = ['aktiviteter', 'service'];
const KARTA_ANIM = ['bastu', 'bubblor', 'bad', 'golf', 'troll'];
const KARTA_VATTEN = ['vanster', 'hoger', 'upp'];

function karta_text($v, int $max, string $where, bool $required = true): void {
  if (!is_string($v) || mb_strlen($v) > $max || preg_match('/[\x00-\x1F\x7F]/', $v))
    throw new InvalidArgumentException("Ogiltig text i $where (högst $max tecken)");
  if ($required && trim($v) === '') throw new InvalidArgumentException("Tom text i $where");
}

function karta_pos($v): bool {
  return (is_int($v) || is_float($v)) && $v >= 0 && $v <= 100;
}

// Sidorna som "Läs mer" får leda till: sidfilerna i config 'pages' (utan .php).
function karta_sidor(): array {
  return array_values(array_filter(array_map(fn($f) => $f === 'index.php' ? '' : basename($f, '.php'), array_keys(config()['pages']))));
}

function validate_karta($k): void {
  if (!is_array($k) || array_is_list($k) || array_diff(array_keys($k), ['bild', 'punkter', 'platser']) || count($k) !== 3)
    throw new InvalidArgumentException('Felaktiga fält i kartan');
  if (!is_string($k['bild']) || !valid_image_path($k['bild'])) throw new InvalidArgumentException('Kartbilden finns inte');

  $p = $k['punkter'];
  if (!is_array($p) || !array_is_list($p)) throw new InvalidArgumentException('Ogiltig lista med punkter');
  if (count($p) > KARTA_PUNKTER_MAX) throw new InvalidArgumentException('Max ' . KARTA_PUNKTER_MAX . ' punkter');
  $sidor = karta_sidor();
  $ids = [];
  foreach ($p as $i => $pt) {
    $where = 'punkt ' . ($i + 1);
    if (!is_array($pt) || array_is_list($pt) || array_diff(array_keys($pt), KARTA_PUNKT_KEYS) || array_diff(KARTA_PUNKT_KEYS, array_keys($pt)))
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!is_string($pt['id']) || !preg_match('/^[a-z0-9-]{1,40}$/', $pt['id']) || isset($ids[$pt['id']]))
      throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$pt['id']] = true;
    if (!karta_pos($pt['x']) || !karta_pos($pt['y'])) throw new InvalidArgumentException("Läget hamnar utanför kartan i $where");
    if (!is_array($pt['lager']) || !array_is_list($pt['lager']) || !$pt['lager'] || array_diff($pt['lager'], KARTA_LAGER) || count(array_unique($pt['lager'])) !== count($pt['lager']))
      throw new InvalidArgumentException("Välj minst en flik i $where");
    karta_text($pt['ikon'], 16, "ikonen ($where)");
    if ($pt['anim'] !== null && !in_array($pt['anim'], KARTA_ANIM, true)) throw new InvalidArgumentException("Okänd animation i $where");
    if ($pt['vatten'] !== null && !in_array($pt['vatten'], KARTA_VATTEN, true)) throw new InvalidArgumentException("Okänd vattenriktning i $where");
    if ($pt['sida'] !== null && !in_array($pt['sida'], $sidor, true)) throw new InvalidArgumentException("Sidan finns inte ($where)");
    karta_text($pt['namn'], 80, "namnet ($where)");
    karta_text($pt['text'], 400, "texten ($where)");
  }

  $pl = $k['platser'];
  if (!is_array($pl) || !array_is_list($pl)) throw new InvalidArgumentException('Ogiltig lista med platser');
  if (count($pl) > KARTA_PLATSER_MAX) throw new InvalidArgumentException('Max ' . KARTA_PLATSER_MAX . ' platser');
  $nr = [];
  foreach ($pl as $i => $x) {
    if (!is_array($x) || array_is_list($x) || array_keys($x) !== ['nr', 'x', 'y', 'pool']) throw new InvalidArgumentException('Felaktiga fält i plats ' . ($i + 1));
    if (!is_string($x['nr']) || !preg_match('/^[A-Za-z0-9]{1,6}$/', $x['nr'])) throw new InvalidArgumentException('Ogiltigt platsnummer i plats ' . ($i + 1) . ' (bokstäver och siffror, högst 6)');
    $key = strtoupper($x['nr']);
    if (isset($nr[$key])) throw new InvalidArgumentException("Plats {$x['nr']} finns två gånger");
    $nr[$key] = true;
    if (!karta_pos($x['x']) || !karta_pos($x['y'])) throw new InvalidArgumentException("Plats {$x['nr']} hamnar utanför kartan");
    if (!is_string($x['pool']) || !preg_match('/^[A-ZÅÄÖ0-9]{0,20}$/u', $x['pool'])) throw new InvalidArgumentException("Ogiltig kategori för plats {$x['nr']}");
  }
}

// Kartan som den ligger i site.json, eller (första gången) som den står i filerna på webbplatsen.
function karta_load(array $site): array {
  if (isset($site['karta'])) return $site['karta'];
  $L = require ROOT . '/includes/karta-lager.php';
  $punkter = [];
  foreach ($L['punkter'] as $pt) {
    [$namn, $text] = $pt['sv'];
    $punkter[] = ['id' => $pt['id'], 'x' => $pt['x'], 'y' => $pt['y'], 'lager' => $pt['lager'], 'ikon' => $pt['ikon'],
      'anim' => $pt['anim'] ?? null, 'vatten' => $pt['vatten'] ?? null, 'sida' => $pt['sida'] ?? null, 'namn' => $namn, 'text' => $text];
  }
  $platser = [];
  foreach (json_decode((string)file_get_contents(ROOT . '/includes/platser.json'), true) ?: [] as $nr => $x)
    $platser[] = ['nr' => (string)$nr, 'x' => $x['x'], 'y' => $x['y'], 'pool' => (string)($x['pool'] ?? '')];
  return ['bild' => 'assets/img/omradeskarta.jpg', 'punkter' => $punkter, 'platser' => $platser];
}

return [
  'title' => 'Områdeskartan',
  'page' => __DIR__ . '/page.php',
  'lists' => ['karta' => 'validate_karta'],
  // Fält som översätts (modulen sprak). "text" översätts redan (editable_keys).
  'translate' => ['karta.punkter.#.namn', 'karta.punkter.#.text'],
  // base = kontrollsumma av kartan när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    if ($action === 'karta') {
      $k = karta_load(load_site()['site']);
      $size = @getimagesize(ROOT . '/' . $k['bild']) ?: [2400, 1694];
      json_out(['karta' => $k, 'w' => $size[0], 'h' => $size[1], 'base' => sha1(json_encode($k))]);
    }
    if ($action === 'karta_save') {
      require_write();
      $in = json_in();
      $k = $in['karta'] ?? null;
      with_site_lock(function () use ($in, $k) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode(karta_load($site))))
          json_out(['error' => 'Någon annan har ändrat kartan sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        validate_karta($k);
        backup_current(current_user());
        $site['karta'] = $k;
        write_site($site);
      });
      $size = @getimagesize(ROOT . '/' . $k['bild']) ?: [2400, 1694];
      json_out(['karta' => $k, 'w' => $size[0], 'h' => $size[1], 'base' => sha1(json_encode($k))]);
    }
    // Ny kartbild: sparas i uploads/cms. Den används först när kartan sparas.
    if ($action === 'karta_bild') {
      require_write();
      require_once CMS_DIR . '/upload.php';
      try { $src = handle_upload($_FILES['bild'] ?? null); }
      catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 400); }
      $size = getimagesize(ROOT . '/' . $src) ?: [0, 0];
      json_out(['bild' => $src, 'w' => $size[0], 'h' => $size[1]]);
    }
  },
];
