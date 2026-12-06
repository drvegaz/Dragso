<?php
// Modulen "aktiviteter" (Dragsö, 2026-12-04): korten på sidan Upplev (/aktiviteter) – vilka som finns, i vilken ordning
// och vart de leder. Två listor i site.json → pages.aktiviteter:
//   top.items  de stora överst   { id, page, tag, name, text, image?, imageAlt? }
//   all.items  alla aktiviteter  { id, page, topic, name, value, text, image?, imageAlt? }   topic = ett id i all.topics
// id gör att översättningarna följer kortet när det flyttas (nyckeln …items.@<id>.name). Texterna och bilden kan
// fortfarande ändras direkt på sidan; här läggs kort till, tas bort, flyttas och får sida och ämne. Korten har alltid
// image och imageAlt (tomma utan egen bild), annars går bilden inte att lägga till på sidan (tools/arkiv/aktiviteter-bildfalt.php).
// Kort vars sida inte finns visas inte (aktiviteter.php).

const AKT_TOP_MAX = 6;
const AKT_ALL_MAX = 40;

function akt_text($v, int $max): bool {
  return is_string($v) && mb_strlen($v) <= $max && !preg_match('/[\x00-\x1F\x7F<>]/', $v);
}

function akt_sida_finns(string $p): bool {
  return preg_match('/^[a-z0-9-]{1,60}$/', $p) === 1 && (isset(config()['pages']["$p.php"]) || isset(config()['pages']["$p.html"]));
}

function akt_validate(array $list, bool $top): void {
  if (!array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med aktiviteter');
  $max = $top ? AKT_TOP_MAX : AKT_ALL_MAX;
  if (count($list) > $max) throw new InvalidArgumentException("Högst $max aktiviteter i listan");
  $krav = $top ? ['id', 'page', 'tag', 'name', 'text'] : ['id', 'page', 'topic', 'name', 'value', 'text'];
  $tillatna = array_merge($krav, ['image', 'imageAlt']);
  $amnen = array_column((array)(load_site()['site']['pages']['aktiviteter']['all']['topics'] ?? []), 'id');
  $ids = [];
  foreach ($list as $i => $a) {
    $where = 'aktivitet ' . ($i + 1) . (is_array($a) && is_string($a['name'] ?? null) && $a['name'] !== '' ? ' (' . $a['name'] . ')' : '');
    if (!is_array($a) || array_is_list($a) || array_diff(array_keys($a), $tillatna) || array_diff($krav, array_keys($a)))
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!is_string($a['id']) || !preg_match('/^[a-z0-9-]{1,40}$/', $a['id']) || isset($ids[$a['id']]))
      throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$a['id']] = true;
    if (!is_string($a['page']) || !akt_sida_finns($a['page'])) throw new InvalidArgumentException("Välj vilken sida kortet leder till i $where");
    if (!akt_text($a['name'], 80) || trim($a['name']) === '') throw new InvalidArgumentException("Namn saknas i $where");
    if (!akt_text($a['text'], 300)) throw new InvalidArgumentException("För lång text i $where (högst 300 tecken)");
    if ($top && !akt_text($a['tag'], 80)) throw new InvalidArgumentException("För lång liten rubrik i $where");
    if (!$top && !akt_text($a['value'], 40)) throw new InvalidArgumentException("För långt pris i $where (högst 40 tecken)");
    if (!$top && !in_array($a['topic'], $amnen, true)) throw new InvalidArgumentException("Välj ämne i $where");
    if (isset($a['image']) && (!is_string($a['image']) || ($a['image'] !== '' && !valid_image_path($a['image']))))
      throw new InvalidArgumentException("Ogiltig bild i $where");
    if (isset($a['imageAlt']) && !akt_text($a['imageAlt'], 200)) throw new InvalidArgumentException("För lång bildbeskrivning i $where");
  }
}
function validate_akt_top($list): void { if (!is_array($list)) throw new InvalidArgumentException('Ogiltig lista'); akt_validate($list, true); }
function validate_akt_all($list): void { if (!is_array($list)) throw new InvalidArgumentException('Ogiltig lista'); akt_validate($list, false); }

return [
  'title' => 'Aktiviteter',
  'page' => __DIR__ . '/page.php',
  'lists' => ['pages.aktiviteter.top.items' => 'validate_akt_top', 'pages.aktiviteter.all.items' => 'validate_akt_all'],
  // Kortens texter ändras direkt på sidan, så Sök och ersätt (cms-core 1.31) får ersätta i dem.
  'search_edit' => true,
  // base = kontrollsumma av listorna när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    $las = function (array $site): array {
      $a = $site['pages']['aktiviteter'] ?? [];
      return ['top' => $a['top']['items'] ?? [], 'all' => $a['all']['items'] ?? []];
    };
    if ($action === 'aktiviteter') {
      $site = load_site()['site'];
      $l = $las($site);
      $sidor = [];
      foreach (config()['pages'] as $fil => $namn) if (preg_match('/^([a-z0-9-]+)\.(php|html)$/', $fil, $m)) $sidor[] = [$m[1], $namn];
      $amnen = array_map(fn($t) => [$t['id'], $t['title']], (array)($site['pages']['aktiviteter']['all']['topics'] ?? []));
      json_out(['top' => $l['top'], 'all' => $l['all'], 'sidor' => $sidor, 'amnen' => $amnen, 'base' => sha1(json_encode($l))]);
    }
    if ($action === 'aktiviteter_save') {
      require_write();
      $in = json_in();
      // Varje kort får bildfälten (tomma om bilden saknas), så att bilden kan läggas till direkt på sidan.
      $bildfalt = fn($l) => is_array($l) ? array_map(fn($a) => is_array($a) && !array_is_list($a) ? $a + ['image' => '', 'imageAlt' => ''] : $a, $l) : $l;
      $top = $bildfalt($in['top'] ?? null);
      $all = $bildfalt($in['all'] ?? null);
      with_site_lock(function () use ($in, $top, $all, $las) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($las($site))))
          json_out(['error' => 'Någon annan har ändrat aktiviteterna sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        try { validate_akt_top($top); validate_akt_all($all); }
        catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 422); }
        backup_current(current_user());
        $site['pages']['aktiviteter']['top']['items'] = $top;
        $site['pages']['aktiviteter']['all']['items'] = $all;
        write_site($site);
      });
      $l = ['top' => $top, 'all' => $all];
      json_out(['top' => $top, 'all' => $all, 'base' => sha1(json_encode($l))]);
    }
  },
];
