<?php
// Modulen "uthyrning" (Dragsö, 2026-12-07): listan med det som går att hyra på sidan Uthyrning (/aktiviteter/uthyrning).
// Raderna ligger i site.json → pages.uthyrning.list.items:
//   { id, kat, page, bokaTyp, name, text, pers, kort, heldag, boka, om, punkter[], priser[[text, pris]], knapp, sidtext?, image, imageAlt }
//   kat = ett filter i pages.uthyrning.list.filters (utom "alla"); bokaTyp = ja (kan förbokas), maste (måste förbokas),
//   nej (kan inte förbokas: knappen ringer). kort/heldag "–" = saknas (visas inte i raden).
// id gör att översättningarna följer raden när den flyttas (…items.@<id>.name). Texterna ändras också direkt på sidan;
// här läggs rader till, tas bort, flyttas, och får kategori, bokningstyp, sida, priser och punkter.
// image/imageAlt finns alltid (tomma = bild från sidan raden leder till), så att bilden kan bytas på sidan.

const UTH_MAX = 30;
const UTH_PUNKTER = 8;
const UTH_PRISER = 12;
const UTH_BOKA = ['ja', 'maste', 'nej'];

function uth_text($v, int $max): bool {
  return is_string($v) && mb_strlen($v) <= $max && !preg_match('/[\x00-\x09\x0B-\x1F\x7F<>]/', $v);
}

function uth_kategorier(): array {
  return array_values(array_filter(array_keys((array)(load_site()['site']['pages']['uthyrning']['list']['filters'] ?? [])), fn($k) => $k !== 'alla'));
}

function validate_uthyrning($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med uthyrning');
  if (count($list) > UTH_MAX) throw new InvalidArgumentException('Högst ' . UTH_MAX . ' saker i listan');
  $krav = ['id', 'kat', 'page', 'bokaTyp', 'name', 'text', 'pers', 'kort', 'heldag', 'boka', 'om', 'punkter', 'priser', 'knapp'];
  $tillatna = array_merge($krav, ['sidtext', 'image', 'imageAlt']);
  $kat = uth_kategorier();
  $ids = [];
  foreach ($list as $i => $a) {
    $where = 'rad ' . ($i + 1) . (is_array($a) && is_string($a['name'] ?? null) && $a['name'] !== '' ? ' (' . $a['name'] . ')' : '');
    if (!is_array($a) || array_is_list($a) || array_diff(array_keys($a), $tillatna) || array_diff($krav, array_keys($a)))
      throw new InvalidArgumentException("Felaktiga fält i $where");
    if (!is_string($a['id']) || !preg_match('/^[a-z0-9-]{1,40}$/', $a['id']) || isset($ids[$a['id']]))
      throw new InvalidArgumentException("Ogiltigt id i $where");
    $ids[$a['id']] = true;
    if (!in_array($a['kat'], $kat, true)) throw new InvalidArgumentException("Välj kategori i $where");
    if (!in_array($a['bokaTyp'], UTH_BOKA, true)) throw new InvalidArgumentException("Välj om det går att förboka i $where");
    if (!is_string($a['page']) || ($a['page'] !== '' && !uth_sida_finns($a['page']))) throw new InvalidArgumentException("Sidan finns inte i $where");
    if (!uth_text($a['name'], 80) || trim($a['name']) === '') throw new InvalidArgumentException("Namn saknas i $where");
    foreach (['text' => 300, 'pers' => 60, 'kort' => 80, 'heldag' => 80, 'boka' => 120, 'knapp' => 80, 'sidtext' => 120, 'imageAlt' => 300] as $k => $max)
      if (isset($a[$k]) && !uth_text($a[$k], $max)) throw new InvalidArgumentException("För lång eller ogiltig text i $where ($k, högst $max tecken)");
    if (!uth_text($a['om'], 2000)) throw new InvalidArgumentException("För lång beskrivning i $where (högst 2000 tecken)");
    if (!is_array($a['punkter']) || !array_is_list($a['punkter']) || count($a['punkter']) > UTH_PUNKTER)
      throw new InvalidArgumentException("Högst " . UTH_PUNKTER . " punkter under Bra att veta i $where");
    foreach ($a['punkter'] as $t) if (!uth_text($t, 500) || trim($t) === '') throw new InvalidArgumentException("Tom eller för lång punkt i $where");
    if (!is_array($a['priser']) || !array_is_list($a['priser']) || count($a['priser']) > UTH_PRISER)
      throw new InvalidArgumentException("Högst " . UTH_PRISER . " prisrader i $where");
    foreach ($a['priser'] as $r)
      if (!is_array($r) || !array_is_list($r) || count($r) !== 2 || !uth_text($r[0], 120) || !uth_text($r[1], 80) || trim($r[0]) === '')
        throw new InvalidArgumentException("Prisraden saknar text i $where");
    if (isset($a['image']) && (!is_string($a['image']) || ($a['image'] !== '' && !valid_image_path($a['image']))))
      throw new InvalidArgumentException("Ogiltig bild i $where");
  }
}

function uth_sida_finns(string $p): bool {
  return preg_match('/^[a-z0-9-]{1,60}$/', $p) === 1 && (isset(config()['pages']["$p.php"]) || isset(config()['pages']["$p.html"]));
}

return [
  'title' => 'Uthyrning',
  'page' => __DIR__ . '/page.php',
  'lists' => ['pages.uthyrning.list.items' => 'validate_uthyrning'],
  'search_edit' => true,
  // base = kontrollsumma av listan när sidan öppnades, så att två personer inte skriver över varandra.
  'api' => function (string $action): void {
    $las = fn(array $site): array => array_values((array)($site['pages']['uthyrning']['list']['items'] ?? []));
    if ($action === 'uthyrning') {
      $site = load_site()['site'];
      $l = $las($site);
      $sidor = [];
      foreach (config()['pages'] as $fil => $namn) if (preg_match('/^([a-z0-9-]+)\.(php|html)$/', $fil, $m)) $sidor[] = [$m[1], $namn];
      $kat = [];
      foreach ((array)($site['pages']['uthyrning']['list']['filters'] ?? []) as $k => $v) if ($k !== 'alla') $kat[] = [$k, (string)$v];
      json_out(['items' => $l, 'sidor' => $sidor, 'kat' => $kat, 'base' => sha1(json_encode($l))]);
    }
    if ($action === 'uthyrning_save') {
      require_write();
      $in = json_in();
      $items = $in['items'] ?? null;
      // Varje rad får bildfälten (tomma om bilden saknas), så att bilden kan bytas direkt på sidan.
      if (is_array($items)) $items = array_map(fn($a) => is_array($a) && !array_is_list($a) ? $a + ['image' => '', 'imageAlt' => ''] : $a, $items);
      with_site_lock(function () use ($in, $items, $las) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($las($site))))
          json_out(['error' => 'Någon annan har ändrat uthyrningen sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
        try { validate_uthyrning($items); }
        catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 422); }
        backup_current(current_user());
        $site['pages']['uthyrning']['list']['items'] = $items;
        write_site($site);
      });
      json_out(['items' => $items, 'base' => sha1(json_encode($items))]);
    }
  },
];
