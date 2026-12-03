<?php
// Modulen "block" (1.25): redaktören lägger till, flyttar och tar bort avsnitt (block) på de sidor som webbplatsen
// väljer. Listorna står i config.php: 'block_lists' => ['pages.kajak.sections', …] (mönster som i link_lists).
// Sidor som inte står där ser ut och fungerar som förut.
//
// Ett block är { id?, type?, title, … }. Typerna:
//   text        (eller utan type) title, body – och image/imageAlt i äldre innehåll, där bilden visas i avsnittet
//   bild        title, body, image, imageAlt – en bild med text
//   knappar     title, links [{ label, href }] – en eller flera knappar
//   oppettider  title, grupp – tiderna från modulen oppettider; grupp (1.26) = en grupps namn (key), tomt eller saknas = alla
// href i knapparna: en sida på webbplatsen (sidans namn, t.ex. kontakt, eller / för startsidan), #/sida, https://…,
// mailto: eller tel: – samma mål som länkarna i texten (data-cms-links). id (bokstäver, siffror, -) gör att
// översättningarna följer blocket när det flyttas (modulen sprak, nyckeln blir …sections.@<id>.body).
//
// Webbplatsen ritar blocken själv. I redigeringsläget märks listan med data-cms-blocks="<sökväg>" och varje block
// med data-cms-block="<index>"; knapparna i ett knappblock med data-cms-buttons="<sökväg till links>" och varje knapp
// med data-cms-button="<index>". Se README.

const BLOCKS_MAX = 40;
const BLOCK_TYPES = ['text' => ['title', 'body', 'image', 'imageAlt'], 'bild' => ['title', 'body', 'image', 'imageAlt'],
  'knappar' => ['title', 'links'], 'oppettider' => ['title', 'grupp']];
const BLOCK_BUTTONS_MAX = 6;

function block_text_ok($v, int $max, bool $multi): bool {
  return is_string($v) && mb_strlen($v) <= $max && !preg_match($multi ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', $v);
}

// Målet för en knapp: samma som länkarna i texten (editor.js validTarget). Sidnamn bara om sidan finns i 'pages'.
function block_href_ok(string $h): bool {
  if ($h === '/' || preg_match('#^\#/[\w\-/]*$#', $h)) return true;
  if (preg_match('/^[a-z0-9-]+$/', $h)) return isset(config()['pages']["$h.php"]) || isset(config()['pages']["$h.html"]);
  return mb_strlen($h) <= 500 && valid_href($h);
}

function validate_blocks($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med avsnitt');
  if (count($list) > BLOCKS_MAX) throw new InvalidArgumentException('Max ' . BLOCKS_MAX . ' avsnitt på en sida');
  $ids = [];
  foreach ($list as $i => $b) {
    $where = 'avsnitt ' . ($i + 1);
    if (!is_array($b) || ($b && array_is_list($b))) throw new InvalidArgumentException("Felaktigt $where");
    $type = $b['type'] ?? 'text';
    if (!is_string($type) || !isset(BLOCK_TYPES[$type])) throw new InvalidArgumentException("Okänd sorts avsnitt i $where");
    if (array_diff(array_keys($b), [...BLOCK_TYPES[$type], 'id', 'type'])) throw new InvalidArgumentException("Felaktiga fält i $where");
    if (isset($b['id'])) {
      if (!is_string($b['id']) || !preg_match('/^[a-z0-9-]{1,20}$/', $b['id']) || isset($ids[$b['id']]))
        throw new InvalidArgumentException("Ogiltigt id i $where");
      $ids[$b['id']] = true;
    }
    if (!block_text_ok($b['title'] ?? '', 200, false)) throw new InvalidArgumentException("Ogiltig rubrik i $where");
    if (!block_text_ok($b['body'] ?? '', 10000, true)) throw new InvalidArgumentException("Ogiltig text i $where");
    if (!block_text_ok($b['imageAlt'] ?? '', 300, false)) throw new InvalidArgumentException("Ogiltig bildbeskrivning i $where");
    if (isset($b['image']) && (!is_string($b['image']) || !valid_image_path($b['image']))) throw new InvalidArgumentException("Ogiltig bild i $where");
    if ($type === 'bild' && ($b['image'] ?? '') === '') throw new InvalidArgumentException("Bild saknas i $where");
    // Bara nya avsnitt (med type): äldre innehåll kan ha ett tomt avsnitt (t.ex. Bäddsoffa), och det ska inte stoppa annat.
    if (isset($b['type']) && $type === 'text' && trim($b['title'] ?? '') === '' && trim($b['body'] ?? '') === '' && ($b['image'] ?? '') === '')
      throw new InvalidArgumentException("Tomt $where – skriv en rubrik eller text, eller ta bort avsnittet");
    if (isset($b['grupp']) && (!is_string($b['grupp']) || !preg_match('/^[a-z0-9-]{0,30}$/', $b['grupp'])))
      throw new InvalidArgumentException("Ogiltigt val av öppettider i $where");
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

return [
  'lists' => array_fill_keys(config()['block_lists'] ?? [], 'validate_blocks'),
  'session' => fn() => ['blockLists' => array_values(config()['block_lists'] ?? [])],
];
