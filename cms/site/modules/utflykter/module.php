<?php
// Modulen "utflykter" (Dragsö, 2026-12-08): korten under "Utflykter från Dragsö" på sidan Hitta hit.
// Korten ligger i site.json → pages.hitta-hit.around.list:
//   { id, name, text, links: [{ label, href }] }
//   href = en adress utanför (https://…), en sida på sajten (sidnamnet) eller mailto:/tel:. Knapparna ritas av hitta-hit.php.
// id gör att översättningarna följer kortet när det flyttas (…list.@<id>.name). Namn, text och knapptext ändras också
// direkt på sidan; här läggs kort till, tas bort, flyttas och får sina knappar.

const UTF_MAX = 12;
const UTF_LANKAR = 3;

function utf_text($v, int $max): bool {
  return is_string($v) && mb_strlen($v) <= $max && !preg_match('/[\x00-\x1F\x7F<>]/', $v);
}

function validate_utflykter($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med utflykter');
  if (count($list) > UTF_MAX) throw new InvalidArgumentException('Högst ' . UTF_MAX . ' utflykter');
  $ids = [];
  foreach ($list as $i => $a) {
    $where = 'kort ' . ($i + 1) . (is_array($a) && is_string($a['name'] ?? null) && $a['name'] !== '' ? ' (' . $a['name'] . ')' : '');
    if (!is_array($a) || array_is_list($a) || array_keys($a) !== ['id', 'name', 'text', 'links'])
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!is_string($a['id']) || !preg_match('/^[a-z0-9-]{1,40}$/', $a['id']) || isset($ids[$a['id']]))
      throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$a['id']] = true;
    if (!utf_text($a['name'], 80) || trim($a['name']) === '') throw new InvalidArgumentException("Namn saknas i $where");
    if (!utf_text($a['text'], 300)) throw new InvalidArgumentException("För lång eller ogiltig text i $where (högst 300 tecken)");
    if (!is_array($a['links']) || count($a['links']) > UTF_LANKAR)
      throw new InvalidArgumentException('Högst ' . UTF_LANKAR . " knappar i $where");
    try { validate_links($a['links']); }
    catch (InvalidArgumentException $e) { throw new InvalidArgumentException($e->getMessage() . " i $where", 0, $e); }
  }
}

return [
  'title' => 'Utflykter',
  'page' => __DIR__ . '/page.php',
  'lists' => ['pages.hitta-hit.around.list' => 'validate_utflykter'],
  'search_edit' => true,
  // base = kontrollsumma av listan när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    $las = fn(array $site): array => array_values((array)($site['pages']['hitta-hit']['around']['list'] ?? []));
    if ($action === 'utflykter') {
      $l = $las(load_site()['site']);
      json_out(['items' => $l, 'base' => sha1(json_encode($l))]);
    }
    if ($action === 'utflykter_save') {
      require_write();
      $in = json_in();
      $items = $in['items'] ?? null;
      with_site_lock(function () use ($in, $items, $las) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($las($site))))
          json_out(['error' => 'Någon annan har ändrat utflykterna sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        try { validate_utflykter($items); }
        catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 422); }
        backup_current(current_user());
        $site['pages']['hitta-hit']['around']['list'] = $items;
        write_site($site);
      });
      json_out(['items' => $items, 'base' => sha1(json_encode($items))]);
    }
  },
];
