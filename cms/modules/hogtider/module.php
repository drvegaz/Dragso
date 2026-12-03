<?php
// Modulen "hogtider" (1.22): högtider som jul, påsk och Halloween, som visas i menyn under en period varje år.
// Ligger i site.json → hogtider (se visas.php för fälten och reglerna). Sidan utanför perioden finns kvar men syns
// inte i menyn; webbplatsen ritar menyn och "välkommen tillbaka" själv med funktionerna i visas.php.

require_once __DIR__ . '/visas.php';

const HOGTIDER_MAX = 12;
const HOGTID_KEYS = ['id', 'namn', 'ikon', 'sida', 'url', 'typ', 'from', 'to', 'fore', 'efter', 'aktiv'];

// Sidorna som en högtid kan visa: 'pages' i config.php (filnamn => namn), som [namn utan .php => namn].
function hogtid_sidor(): array {
  $out = [];
  foreach (config()['pages'] ?? [] as $file => $label) {
    if (preg_match('/^([a-z0-9-]+)\.(php|html)$/', (string)$file, $m) && $m[1] !== 'index') $out[$m[1]] = (string)$label;
  }
  return $out;
}

function validate_hogtider($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med högtider');
  if (count($list) > HOGTIDER_MAX) throw new InvalidArgumentException('Max ' . HOGTIDER_MAX . ' högtider');
  $ids = [];
  $sidor = hogtid_sidor();
  foreach ($list as $i => $h) {
    $where = 'högtid ' . ($i + 1);
    if (!is_array($h) || array_is_list($h) || array_diff(array_keys($h), HOGTID_KEYS) || array_diff(HOGTID_KEYS, array_keys($h)))
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!is_string($h['id']) || !preg_match('/^[a-z0-9-]{1,20}$/', $h['id']) || isset($ids[$h['id']]))
      throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$h['id']] = true;
    if (!is_string($h['namn']) || trim($h['namn']) === '' || mb_strlen($h['namn']) > 40 || preg_match('/[\x00-\x1F\x7F<>]/', $h['namn']))
      throw new InvalidArgumentException("Ogiltigt namn i $where (1–40 tecken)");
    if (!is_string($h['ikon']) || mb_strlen($h['ikon']) > 8 || preg_match('/[\x00-\x7F]/', $h['ikon']))
      throw new InvalidArgumentException("Ogiltig ikon i $where");
    if (!is_string($h['sida']) || !is_string($h['url'])) throw new InvalidArgumentException("Ogiltig sida i $where");
    if (($h['sida'] === '') === ($h['url'] === '')) throw new InvalidArgumentException("Välj en sida eller skriv en adress i $where");
    if ($h['sida'] !== '' && !isset($sidor[$h['sida']])) throw new InvalidArgumentException("Sidan finns inte ($where)");
    if ($h['url'] !== '' && (!preg_match('#^https://[^\s<>"]+$#', $h['url']) || strlen($h['url']) > 300))
      throw new InvalidArgumentException("Adressen ska börja med https:// ($where)");
    if (!is_bool($h['aktiv'])) throw new InvalidArgumentException("Ogiltig status i $where");
    if ($h['typ'] === 'datum') {
      foreach (['from', 'to'] as $k) {
        if (!is_string($h[$k]) || !preg_match('/^(\d\d)-(\d\d)$/', $h[$k], $m) || !checkdate((int)$m[1], (int)$m[2], 2024))
          throw new InvalidArgumentException("Ogiltigt datum i $where");
      }
    } elseif ($h['typ'] === 'pask') {
      foreach (['fore', 'efter'] as $k) {
        if (!is_int($h[$k]) || $h[$k] < 0 || $h[$k] > 60) throw new InvalidArgumentException("Antalet dagar ska vara 0–60 ($where)");
      }
    } else throw new InvalidArgumentException("Ogiltig period i $where");
  }
}

return [
  'title' => 'Högtider',
  'page' => __DIR__ . '/page.php',
  'lists' => ['hogtider' => 'validate_hogtider'],
  'translate' => ['hogtider.#.namn'],
  // base = kontrollsumma av högtiderna när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    if ($action === 'hogtider') {
      $list = load_site()['site']['hogtider'] ?? [];
      json_out(['list' => $list, 'base' => sha1(json_encode($list)), 'sidor' => hogtid_sidor()]);
    }
    if ($action === 'hogtider_save') {
      require_write();
      $in = json_in();
      $list = $in['list'] ?? null;
      with_site_lock(function () use ($in, $list) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($site['hogtider'] ?? [])))
          json_out(['error' => 'Någon annan har ändrat högtiderna sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        validate_hogtider($list);
        backup_current(current_user());
        $site['hogtider'] = $list;
        write_site($site);
      });
      json_out(['list' => $list, 'base' => sha1(json_encode($list)), 'sidor' => hogtid_sidor()]);
    }
  },
];
