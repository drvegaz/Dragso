<?php
// Modulen "block" (1.25, fler sorter och mallar 1.27): redaktören lägger till, flyttar och tar bort avsnitt (block) på
// de sidor som webbplatsen väljer. Listorna står i config.php: 'block_lists' => ['pages.kajak.sections', …] (mönster
// som i link_lists). Sidor som inte står där ser ut och fungerar som förut.
//
// Ett block är { id?, type?, title, … }. Sorterna och deras fält (BLOCK_TYPES):
//   text        (eller utan type) title, body – och image/imageAlt i äldre innehåll, där bilden visas i avsnittet
//   bild        title, body, image, imageAlt – en bild med text
//   knappar     title, links [{ label, href }] – en eller flera knappar
//   oppettider  title, grupp – tiderna från modulen oppettider; grupp (1.26) = en grupps namn (key), tomt eller saknas = alla
//   (1.27:)
//   faktarad    title, rows [[rubrik, värde]] – korta fakta på en rad, t.ex. Storlek 44 m²
//   snabbfakta  title, items [{ value, text }] – några stora siffror med text under
//   bockar      title, list [text] – en lista med bockar
//   pris        title, rows [[vad, pris]], note – en pristabell med en rad under
//   galleri     title, images [{ image, imageAlt }] – bilder (rutan Ändra bilderna, som gallerierna i image_lists)
//   fallbar     title, body – text som fälls ut när man klickar på rubriken
//   kort        title, pages [sidnamn] – kort till andra sidor på webbplatsen (webbplatsen ritar bild, namn och pris)
//   fragor      title, items [{ q, a, topic? }] – frågor och svar; topic = ämnets namn (för en samlad frågesida)
//   formular    title, form – ett formulär från modulen formular (formulärets namn)
//   datum       title, hogtid – när en högtid från modulen hogtider infaller (högtidens id)
// Alla sorter (1.33, config 'block_hide' => true): dold (true) = avsnittet syns bara i redigeringsläget, t.ex. en nyhet
// som förbereds eller en annons som bara gäller på sommaren. Webbplatsen hoppar över det för besökarna.
// Alla sorter (1.29, config 'block_side' => true): bredvid (true) = avsnittet står i en spalt till höger om avsnittet före
// (webbplatsen ritar spalterna; i mobilen under varandra). Inte på det första avsnittet.
// href i knapparna: en sida på webbplatsen (sidans namn, t.ex. kontakt, eller / för startsidan), #/sida, https://…,
// mailto: eller tel: – samma mål som länkarna i texten (data-cms-links). id (bokstäver, siffror, -) gör att
// översättningarna följer blocket när det flyttas (modulen sprak, nyckeln blir …sections.@<id>.body).
//
// Mallar (1.27): config 'templates' => ['upplevelse' => ['name' => 'Upplevelse', 'blocks' => ['text', 'pris', …],
// 'start' => [ { type, title, … }, … ]], …]. En sida med "template": "upplevelse" i innehållet får bara de sorterna
// (blocks); start är avsnitten en ny sida börjar med (modulen sidor, 1.28). Utan mall: alla sorter, eller
// 'block_types' i config om den finns.
//
// Webbplatsen ritar blocken själv. I redigeringsläget märks listan med data-cms-blocks="<sökväg>" och varje block
// med data-cms-block="<index>"; knapparna i ett knappblock med data-cms-buttons="<sökväg till links>" och varje knapp
// med data-cms-button="<index>"; raderna i ett block (rows, items, list, pages) med data-cms-rows="<sökväg>" och varje
// rad med data-cms-row="<index>" (1.27). Se README.

const BLOCKS_MAX = 40;
const BLOCK_TYPES = ['text' => ['title', 'body', 'image', 'imageAlt'], 'bild' => ['title', 'body', 'image', 'imageAlt'],
  'knappar' => ['title', 'links'], 'oppettider' => ['title', 'grupp'],
  'faktarad' => ['title', 'rows'], 'snabbfakta' => ['title', 'items'], 'bockar' => ['title', 'list'],
  'pris' => ['title', 'rows', 'note'], 'galleri' => ['title', 'images'], 'fallbar' => ['title', 'body'],
  'kort' => ['title', 'pages'], 'fragor' => ['title', 'items'], 'formular' => ['title', 'form'], 'datum' => ['title', 'hogtid']];
const BLOCK_BUTTONS_MAX = 6;
// Listan med rader i varje sort och hur många rader den får ha (minst 1).
const BLOCK_ROWS = ['faktarad' => ['rows', 12], 'snabbfakta' => ['items', 8], 'bockar' => ['list', 30], 'pris' => ['rows', 30],
  'kort' => ['pages', 12], 'fragor' => ['items', 40]];

function block_text_ok($v, int $max, bool $multi): bool {
  return is_string($v) && mb_strlen($v) <= $max && !preg_match($multi ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', $v);
}

// Målet för en knapp: samma som länkarna i texten (editor.js validTarget). Sidnamn bara om sidan finns i 'pages'.
function block_href_ok(string $h): bool {
  if ($h === '/' || preg_match('#^\#/[\w\-/]*$#', $h)) return true;
  if (preg_match('/^[a-z0-9-]+$/', $h)) return block_page_ok($h);
  return mb_strlen($h) <= 500 && valid_href($h);
}
function block_page_ok(string $p): bool {
  return isset(config()['pages']["$p.php"]) || isset(config()['pages']["$p.html"]);
}

// Sorterna som får finnas i listan på sökvägen (sidans mall), annars alla.
function block_allowed_types(?array $path): array {
  $all = config()['block_types'] ?? array_keys(BLOCK_TYPES);
  if (!$path || ($path[0] ?? '') !== 'pages' || !isset($path[1])) return $all;
  static $site = null;
  $site ??= load_site()['site'];
  $tpl = $site['pages'][$path[1]]['template'] ?? null;
  $types = is_string($tpl) ? (config()['templates'][$tpl]['blocks'] ?? null) : null;
  return is_array($types) ? $types : $all;
}

// Godkänns raden $r i listan i ett block av sorten $type?
function block_row_ok(string $type, $r): bool {
  $strs = fn(array $max) => is_array($r) && array_is_list($r) && count($r) === count($max)
    && !array_filter(array_keys($max), fn($k) => !block_text_ok($r[$k], $max[$k], false));
  // Objekt med fälten $f (namn => [max, flera rader]); $req får inte vara tomma.
  $obj = fn(array $f, array $req) => is_array($r) && $r && !array_is_list($r) && !array_diff(array_keys($r), array_keys($f))
    && !array_diff($req, array_keys($r))
    && !array_filter(array_keys($r), fn($k) => !block_text_ok($r[$k], $f[$k][0], $f[$k][1]) || (in_array($k, $req, true) && trim($r[$k]) === ''));
  return match ($type) {
    'faktarad' => $strs([100, 200]),
    'pris' => $strs([200, 100]),
    'bockar' => block_text_ok($r, 300, false) && trim($r) !== '',
    'snabbfakta' => $obj(['value' => [40, false], 'text' => [200, false]], ['value']),
    'fragor' => $obj(['q' => [300, false], 'a' => [5000, true], 'topic' => [30, false]], ['q'])
      && (!isset($r['topic']) || preg_match('/^[a-z0-9-]{0,30}$/', $r['topic'])),
    'kort' => is_string($r) && preg_match('/^[a-z0-9-]{1,60}$/', $r) && block_page_ok($r),
    default => false,
  };
}

function validate_blocks($list, ?array $path = null): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med avsnitt');
  if (count($list) > BLOCKS_MAX) throw new InvalidArgumentException('Max ' . BLOCKS_MAX . ' avsnitt på en sida');
  $allowed = block_allowed_types($path);
  $ids = [];
  foreach ($list as $i => $b) {
    $where = 'avsnitt ' . ($i + 1);
    if (!is_array($b) || ($b && array_is_list($b))) throw new InvalidArgumentException("Felaktigt $where");
    $type = $b['type'] ?? 'text';
    if (!is_string($type) || !isset(BLOCK_TYPES[$type])) throw new InvalidArgumentException("Okänd sorts avsnitt i $where");
    if (!in_array($type, $allowed, true)) throw new InvalidArgumentException("Sidans mall har inte den sortens avsnitt ($type) i $where");
    if (array_diff(array_keys($b), [...BLOCK_TYPES[$type], 'id', 'type', ...(!empty(config()['block_side']) ? ['bredvid'] : []), ...(!empty(config()['block_hide']) ? ['dold'] : [])])) throw new InvalidArgumentException("Felaktiga fält i $where");
    if (isset($b['id'])) {
      if (!is_string($b['id']) || !preg_match('/^[a-z0-9-]{1,20}$/', $b['id']) || isset($ids[$b['id']]))
        throw new InvalidArgumentException("Ogiltigt id i $where");
      $ids[$b['id']] = true;
    }
    if (isset($b['dold']) && $b['dold'] !== true) throw new InvalidArgumentException("Felaktigt val av dold i $where");
    if (isset($b['bredvid']) && ($b['bredvid'] !== true || $i === 0)) throw new InvalidArgumentException("Felaktigt val av spalt i $where");
    if (!block_text_ok($b['title'] ?? '', 200, false)) throw new InvalidArgumentException("Ogiltig rubrik i $where");
    if (!block_text_ok($b['body'] ?? '', 10000, true)) throw new InvalidArgumentException("Ogiltig text i $where");
    if (!block_text_ok($b['note'] ?? '', 1000, true)) throw new InvalidArgumentException("Ogiltig text under tabellen i $where");
    if (!block_text_ok($b['imageAlt'] ?? '', 300, false)) throw new InvalidArgumentException("Ogiltig bildbeskrivning i $where");
    if (isset($b['image']) && (!is_string($b['image']) || !valid_image_path($b['image']))) throw new InvalidArgumentException("Ogiltig bild i $where");
    if ($type === 'bild' && ($b['image'] ?? '') === '') throw new InvalidArgumentException("Bild saknas i $where");
    // Bara nya avsnitt (med type): äldre innehåll kan ha ett tomt avsnitt (t.ex. Bäddsoffa), och det ska inte stoppa annat.
    if (isset($b['type']) && $type === 'text' && trim($b['title'] ?? '') === '' && trim($b['body'] ?? '') === '' && ($b['image'] ?? '') === '')
      throw new InvalidArgumentException("Tomt $where – skriv en rubrik eller text, eller ta bort avsnittet");
    if ($type === 'fallbar' && trim($b['title'] ?? '') === '') throw new InvalidArgumentException("Rubrik saknas i $where (den är det man klickar på)");
    if (isset($b['grupp']) && (!is_string($b['grupp']) || !preg_match('/^[a-z0-9-]{0,30}$/', $b['grupp'])))
      throw new InvalidArgumentException("Ogiltigt val av öppettider i $where");
    if ($type === 'formular' && (!is_string($b['form'] ?? null) || !preg_match('/^[a-z0-9-]{1,40}$/', $b['form'])))
      throw new InvalidArgumentException("Välj ett formulär i $where");
    if ($type === 'datum' && (!is_string($b['hogtid'] ?? null) || !preg_match('/^[a-z0-9-]{1,40}$/', $b['hogtid'])))
      throw new InvalidArgumentException("Välj en högtid i $where");
    if ($type === 'galleri') {
      try { validate_image_list($b['images'] ?? null); }
      catch (InvalidArgumentException $e) { throw new InvalidArgumentException($e->getMessage() . " i $where", 0, $e); }
    }
    if (isset(BLOCK_ROWS[$type])) {
      [$key, $max] = BLOCK_ROWS[$type];
      $rows = $b[$key] ?? null;
      if (!is_array($rows) || !array_is_list($rows) || !$rows || count($rows) > $max) throw new InvalidArgumentException("1–$max rader i $where");
      foreach ($rows as $j => $r) if (!block_row_ok($type, $r)) throw new InvalidArgumentException('Felaktig eller tom rad ' . ($j + 1) . " i $where");
    }
    if ($type === 'knappar') {
      $links = $b['links'] ?? null;
      if (!is_array($links) || !array_is_list($links) || !$links || count($links) > BLOCK_BUTTONS_MAX)
        throw new InvalidArgumentException("1–" . BLOCK_BUTTONS_MAX . " knappar i $where");
      foreach ($links as $j => $l) {
        $w = 'knapp ' . ($j + 1) . " i $where";
        if (!is_array($l) || array_is_list($l) || array_diff(array_keys($l), ['label', 'href']) || count($l) !== 2)
          throw new InvalidArgumentException("Felaktiga fält i $w");
        if (!block_text_ok($l['label'], 80, false) || trim($l['label']) === '') throw new InvalidArgumentException("Ogiltig knapptext i $w");
        if (!is_string($l['href']) || !block_href_ok($l['href'])) throw new InvalidArgumentException("Ogiltig adress i $w");
      }
    }
  }
}

// Mallarna till redigeringsläget: [namn => { name, blocks }] (start behövs bara när en sida skapas).
function block_templates(): array {
  $out = [];
  foreach (config()['templates'] ?? [] as $k => $t)
    $out[$k] = ['name' => (string)($t['name'] ?? $k), 'blocks' => array_values($t['blocks'] ?? config()['block_types'] ?? array_keys(BLOCK_TYPES))];
  return $out;
}

return [
  'lists' => array_fill_keys(config()['block_lists'] ?? [], 'validate_blocks'),
  // Avsnittens texter ändras direkt på sidan, så Sök och ersätt (modulen sok) får ersätta i dem.
  'search_edit' => true,
  'session' => fn() => ['blockLists' => array_values(config()['block_lists'] ?? []),
    'blockTypes' => array_values(config()['block_types'] ?? array_keys(BLOCK_TYPES)), 'templates' => (object)block_templates(), 'blockSide' => !empty(config()['block_side']), 'blockHide' => !empty(config()['block_hide'])],
];
