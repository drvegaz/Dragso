<?php
// Sökningen för besökarna (Mattias 2026-12-06, skissen https://claude.ai/artifact/77DWqSp3jbaA2cvctTed8s): sökrutan i
// sidhuvudet (assets/js/sok.js → api/sidsok.php) och sidan /sok (sok.php). Kräver includes/site.php.
//
// Index per språk (cms/storage/sidsok/index-<språk>.json, byggs om när innehållet eller sidkartan ändras): varje sida med
// rubrik, beskrivning, bild och alla texter som syns där, och alla frågor och svar. Vilka texter som syns var kommer
// från CMS:ets sidkarta (cms/storage/i18n/sidor.json, som modulen sprak och Sök och ersätt i CMS:et läser fram); utan
// den räknas sidans egna texter (pages.<sida>). Gamla fält som inte syns kommer inte med.
//
// Sökningen: alla ord måste finnas (ett ord räcker i någon av sina synonymer, includes/sok-sprak.php). Rubriken väger
// tyngst, sedan beskrivningen, sedan texten. Inga träffar och ett ord: närmaste ord i rubrikerna och frågorna (felstavat,
// "bastuflote" → "bastuflotte"). Snabbsvar: platsnummer (områdeskartan), wifi och receptionens tid i dag.
//
// Sökord sparas i cms/storage/sidsok/sokord-ÅÅÅÅ-MM.json (sökningen, språket, antal gånger och träffar), utan IP-adress
// eller annat om besökaren, och inte sådant som ser ut som e-post eller telefonnummer. Visas i CMS:et under Sökord
// (cms/site/modules/sokord). Integritetssidan beskriver det.
declare(strict_types=1);
require_once __DIR__ . '/../cms/modules/sok/functions.php';

const DR_SOK_DIR = __DIR__ . '/../cms/storage/sidsok';
const DR_SOK_UTAN = ['sok', 'felanmalan', 'karta-labb', 'flytt', 'boka', 'integritet', 'lediga-platser'];

function dr_sok_sprak(): array {
  static $T = null;
  $T ??= require __DIR__ . '/sok-sprak.php';
  return $T[cms_lang()] ?? $T['en'];
}

function dr_sok_norm(string $s): string {
  return trim(preg_replace('/\s+/u', ' ', mb_strtolower($s)));
}

// ---- Indexet ----

function dr_sok_index(): array {
  static $mem = [];
  $lang = cms_lang();
  if (isset($mem[$lang])) return $mem[$lang];
  $siteFile = $lang === cms_main_lang() ? SITE_JSON : ROOT . "/data/site.$lang.json";
  $mapFile = STORAGE_DIR . '/i18n/sidor.json';
  $key = sha1(implode('|', [@filemtime($siteFile), @filemtime($mapFile), @filemtime(__DIR__ . '/../cms/site/config.php'), @filemtime(__FILE__)]));
  $cache = DR_SOK_DIR . "/index-$lang.json";
  $c = is_file($cache) ? json_decode((string)file_get_contents($cache), true) : null;
  if (is_array($c) && ($c['key'] ?? '') === $key) return $mem[$lang] = $c;

  $site = dr_site();
  $map = [];
  $m = is_file($mapFile) ? json_decode((string)file_get_contents($mapFile), true) : null;
  if (is_array($m['map'] ?? null)) $map = $m['map'];
  $files = config()['pages'];
  $hidden = array_merge(DR_HIDDEN_PAGES, DR_SOK_UTAN, $lang === cms_main_lang() ? DR_UTAN_HUVUDSPRAK : []);
  $stugor = [];
  foreach ((array)($site['pages']['boende']['groups'] ?? []) as $g) foreach ((array)($g['items'] ?? []) as $it) if (!empty($it['page'])) $stugor[] = $it['page'];

  $docs = [];
  $answers = [];
  foreach (sok_fields($site) as $f) {
    $ps = implode('.', $f['path']);
    $file = $map ? ($map[$ps] ?? null) : null;
    if (!$map && ($f['path'][0] ?? '') === 'pages' && isset($files[($f['path'][1] ?? '') . '.php'])) $file = $f['path'][1] . '.php';
    if (!$file || !isset($files[$file])) continue;
    $page = $file === 'index.php' ? '' : basename($file, '.php');
    // En sammanslagen sida (DR_SAMLAD) skickar vidare till en annan; sidkartan har då läst den sidans texter.
    if (isset(DR_SAMLAD[$page])) $page = DR_SAMLAD[$page][0];
    if (in_array($page, $hidden, true)) continue;
    // Dolda avsnitt (cms-core 1.33, "dold": true) syns inte för besökarna och kommer inte med i sökningen.
    for ($n = 3, $dold = false; $n < count($f['path']) && !$dold; $n++) { $nod = sok_get($site, array_slice($f['path'], 0, $n)); $dold = is_array($nod) && ($nod['dold'] ?? null) === true; }
    if ($dold) continue;
    $fk = last_key($f['path']);
    $text = trim(preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', str_replace('**', '', $f['text'])));
    if ($text === '' || preg_match('/^[\w.-]+$/', $text) && mb_strlen($text) < 3) continue;
    $docs[$page] ??= ['page' => $page, 'texts' => []];
    $w = in_array($fk, ['title', 'name', 'q'], true) ? 3 : (in_array($fk, ['summary', 'lead', 'eyebrow', 'intro'], true) ? 2 : 1);
    $docs[$page]['texts'][] = [$w, $text];
    // Frågor och svar: frågan och svaret i samma post.
    if ($fk === 'q') {
      $parent = sok_get($site, array_slice($f['path'], 0, -1));
      if (is_array($parent) && is_string($parent['a'] ?? null) && trim($parent['a']) !== '') {
        $k = dr_sok_norm($text);
        $answers[$k] ??= ['q' => $text, 'a' => trim(preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', str_replace('**', '', $parent['a']))), 'page' => $page];
      }
    }
  }
  $out = [];
  foreach ($docs as $page => $d) {
    $title = trim((string)($site['pages'][$page === '' ? 'start' : $page]['title'] ?? $files[$page === '' ? 'index.php' : "$page.php"] ?? $page));
    $summary = trim((string)($site['pages'][$page === '' ? 'start' : $page]['summary'] ?? ''));
    $img = $page !== '' ? dr_page_image_path($page) : null;
    $src = $img ? (string)dr_get($img) : '';
    if ($src !== '' && !is_file(ROOT . '/' . ltrim($src, '/'))) $src = '';
    $thumb = '';
    if ($src !== '') {
      $stem = 'assets/storlek/' . preg_replace('/\.[a-z]+$/i', '', preg_replace('#^assets/img/#', '', ltrim($src, '/')));
      $thumb = is_file(ROOT . "/$stem-480.webp") ? "/$stem-480.webp" : '/' . ltrim($src, '/');
    }
    $out[] = ['page' => $page, 'title' => $title, 'summary' => $summary, 'img' => $thumb, 'kind' => in_array($page, $stugor, true) ? 'stugor' : 'sidor',
      'crumb' => mb_strtoupper(dr_sok_crumb($page)), 'texts' => array_merge([[5, $title], [4, $summary]], $d['texts'])];
  }
  $idx = ['key' => $key, 'docs' => $out, 'answers' => array_values($answers)];
  if (!is_dir(DR_SOK_DIR)) @mkdir(DR_SOK_DIR, 0775, true);
  @atomic_write($cache, json_encode($idx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  return $mem[$lang] = $idx;
}

// Sidans plats på sajten, för raden ovanför rubriken: "Bo hos oss › Stugor" blir "Bo hos oss".
function dr_sok_crumb(string $page): string {
  if ($page === '') return (string)(dr_sok_sprak()['start']);
  $avd = dr_nav_avdelning($page);
  return $avd !== '' && $avd !== $page ? html_entity_decode(strip_tags(dr_crumb_name($avd)), ENT_QUOTES) : html_entity_decode(strip_tags(dr_crumb_name($page)), ENT_QUOTES);
}

// ---- Sökningen ----

// Svar: ['q', 'fixed' (rättat ord eller null), 'quick', 'answers', 'pages', 'total', 'counts' => [fragor, stugor, sidor]].
function dr_sidsok(string $q, string $typ = ''): array {
  $T = dr_sok_sprak();
  $q = mb_substr(trim(preg_replace('/\s+/u', ' ', $q)), 0, 80);
  $res = ['q' => $q, 'fixed' => null, 'quick' => [], 'answers' => [], 'pages' => [], 'total' => 0, 'counts' => ['fragor' => 0, 'stugor' => 0, 'sidor' => 0]];
  if (mb_strlen($q) < 2 && !preg_match('/^\d$/', $q)) return $res;
  $res['quick'] = dr_sok_snabb($q, $T);
  $idx = dr_sok_index();
  [$answers, $pages] = dr_sok_match($idx, $q, $T);
  if (!$answers && !$pages && !$res['quick'] && !str_contains($q, ' ') && mb_strlen($q) >= 4) {
    $fix = dr_sok_narmast($idx, dr_sok_norm($q));
    if ($fix) { [$answers, $pages] = dr_sok_match($idx, $fix, $T); if ($answers || $pages) $res['fixed'] = $fix; }
  }
  $res['counts'] = ['fragor' => count($answers), 'stugor' => count(array_filter($pages, fn($p) => $p['kind'] === 'stugor')),
    'sidor' => count(array_filter($pages, fn($p) => $p['kind'] === 'sidor'))];
  if ($typ === 'fragor') $pages = [];
  if ($typ === 'stugor' || $typ === 'sidor') { $answers = []; $pages = array_values(array_filter($pages, fn($p) => $p['kind'] === $typ)); }
  $res['answers'] = $answers;
  $res['pages'] = $pages;
  $res['total'] = count($res['quick']) + array_sum($res['counts']);
  return $res;
}

// Orden i sökningen, var och en med sina synonymer: [['hund', 'husdjur'], …].
function dr_sok_ord(string $q, array $T): array {
  $out = [];
  foreach (preg_split('/\s+/u', dr_sok_norm($q)) as $w) {
    $w = trim($w, " \t.,;:!?\"'()");
    if ($w === '' || (mb_strlen($w) < 2 && !ctype_digit($w))) continue;
    $out[] = array_values(array_unique([$w, ...($T['synonymer'][$w] ?? [])]));
  }
  return $out;
}

function dr_sok_match(array $idx, string $q, array $T): array {
  $groups = dr_sok_ord($q, $T);
  if (!$groups) return [[], []];
  // Ordet i början av ett ord i texten (hund hittar hundbadplatsen, men inte "chund").
  $res = [];
  foreach ($groups as $g) foreach ($g as $a) $res[$a] = '/(?<![\p{L}\d])' . preg_quote($a, '/') . '/iu';
  // mb_stripos först (snabbt), regexen bara när ordet finns någonstans i texten.
  $has = function (string $text, array $alts) use ($res): bool { foreach ($alts as $a) if (mb_stripos($text, $a) !== false && preg_match($res[$a], $text)) return true; return false; };
  $answers = [];
  foreach ($idx['answers'] as $a) {
    $score = 0;
    foreach ($groups as $g) {
      $s = $has($a['q'], $g) ? 6 : ($has($a['a'], $g) ? 3 : 0);
      if (!$s) continue 2;
      $score += $s;
    }
    $answers[] = $a + ['score' => $score];
  }
  usort($answers, fn($x, $y) => $y['score'] <=> $x['score']);
  // Adressen (till frågan på sidan, som öppnas där) och sidans namn bara för de svar som visas.
  $answers = array_map(fn($a) => $a + ['url' => dr_url($a['page']) . '#' . dr_fraga_id($a['q'], false), 'src' => html_entity_decode(strip_tags(dr_crumb_name($a['page'])), ENT_QUOTES)], array_slice($answers, 0, 12));
  $pages = [];
  foreach ($idx['docs'] as $d) {
    $score = 0;
    $snip = null;
    foreach ($groups as $g) {
      $best = 0;
      foreach ($d['texts'] as [$w, $t]) {
        if (!$has($t, $g)) continue;
        // Sidans egen rubrik väger mest, sedan beskrivningen, rubriker och namn på sidan, ingresser och sist texten.
        $best = max($best, [5 => 20, 4 => 8, 3 => 6, 2 => 4, 1 => 2][$w] ?? 2);
        if ($snip === null && $w < 5) $snip = dr_sok_utdrag($t, $g);
      }
      if (!$best) continue 2;
      $score += $best;
    }
    $pages[] = ['page' => $d['page'], 'title' => $d['title'], 'img' => $d['img'], 'kind' => $d['kind'],
      'crumb' => $d['crumb'], 'text' => $snip ?? dr_sok_utdrag($d['summary'], $groups[0]), 'score' => $score];
  }
  usort($pages, fn($x, $y) => $y['score'] <=> $x['score']);
  $pages = array_map(fn($p) => $p + ['url' => dr_url($p['page'])], array_slice($pages, 0, 40));
  return [$answers, $pages];
}

// Ett utdrag runt det första stället ordet står på: ['pre', 'match', 'post'].
function dr_sok_utdrag(string $t, array $alts): array {
  foreach ($alts as $a) {
    $i = mb_stripos($t, $a);
    if ($i === false) continue;
    $pre = mb_substr($t, 0, $i);
    if (mb_strlen($pre) > 60) $pre = '…' . mb_substr($pre, -55);
    return ['pre' => preg_replace('/\s+/u', ' ', $pre), 'match' => mb_substr($t, $i, mb_strlen($a)), 'post' => preg_replace('/\s+/u', ' ', mb_strimwidth(mb_substr($t, $i + mb_strlen($a)), 0, 140, '…'))];
  }
  return ['pre' => mb_strimwidth(preg_replace('/\s+/u', ' ', $t), 0, 160, '…'), 'match' => '', 'post' => ''];
}

// Närmaste ord (felstavat): bland orden i rubrikerna, beskrivningarna och frågorna, högst 1–2 bokstäver fel.
function dr_sok_narmast(array $idx, string $w): ?string {
  $ord = [];
  foreach ($idx['docs'] as $d) foreach (array_slice($d['texts'], 0, 2) as [, $t]) foreach (preg_split('/[^\p{L}\d-]+/u', dr_sok_norm($t)) as $o) if (mb_strlen($o) >= 4) $ord[$o] = true;
  foreach ($idx['answers'] as $a) foreach (preg_split('/[^\p{L}\d-]+/u', dr_sok_norm($a['q'])) as $o) if (mb_strlen($o) >= 4) $ord[$o] = true;
  $max = mb_strlen($w) >= 7 ? 2 : 1;
  $best = null;
  $bestD = $max + 1;
  foreach (array_keys($ord) as $o) {
    if (abs(mb_strlen($o) - mb_strlen($w)) > $max) continue;
    $d = levenshtein($w, $o);
    if ($d < $bestD) { $bestD = $d; $best = $o; }
  }
  return $best;
}

// Snabbsvar: platsnummer, wifi, receptionen i dag.
function dr_sok_snabb(string $q, array $T): array {
  $n = dr_sok_norm($q);
  $out = [];
  if (preg_match('/^(?:plats |pitch |stellplatz )?(t?\d{1,3}[a-z]?)$/iu', $n, $m)) {
    $nr = mb_strtoupper($m[1]);
    $platser = function_exists('dr_karta') ? (dr_karta()['platser'] ?? []) : [];
    if (!$platser || isset($platser[$nr]) || isset($platser[strtolower($nr)]))
      $out[] = ['label' => $T['platsEtikett'], 'title' => str_replace('{n}', $nr, $T['plats']), 'text' => $T['platsText'], 'go' => $T['platsGa'],
        'url' => dr_url('omradeskarta') . '?plats=' . rawurlencode($nr), 'icon' => 'karta'];
  }
  $ord = preg_split('/\s+/u', $n);
  if (array_intersect($ord, $T['wifi']) && is_string(dr_get('pages.pa-plats.wifi.network')))
    $out[] = ['label' => $T['wifiEtikett'], 'title' => (string)dr_get('pages.pa-plats.wifi.network'),
      'text' => mb_strimwidth((string)dr_get('pages.pa-plats.wifi.text'), 0, 150, '…'), 'go' => $T['wifiGa'], 'url' => dr_url('pa-plats'), 'icon' => 'wifi'];
  if (array_intersect($ord, $T['reception']) || str_starts_with($n, 'öppettid') || str_starts_with($n, 'opening') || str_starts_with($n, 'öffnungsz')) {
    $tid = function_exists('dr_hours_today') ? trim(html_entity_decode(strip_tags(dr_hours_today()), ENT_QUOTES)) : '';
    $out[] = ['label' => $T['recEtikett'], 'title' => $tid !== '' ? $tid : $T['recStangt'],
      'text' => (string)dr_get('contact.phone'), 'go' => $T['recGa'], 'url' => dr_url('kontakt'), 'icon' => 'klocka'];
  }
  return $out;
}

// ---- Sökorden i CMS:et ----

// Sparar en sökning (bara själva orden, språket och antal träffar). Inte sådant som kan vara personuppgifter.
function dr_sok_logga(string $q, int $total): void {
  $n = dr_sok_norm($q);
  if (mb_strlen($n) < 2 || mb_strlen($n) > 60 || str_contains($n, '@') || preg_match('/\d[\d\s-]{5,}/', $n)) return;
  if (!is_dir(DR_SOK_DIR)) @mkdir(DR_SOK_DIR, 0775, true);
  $f = DR_SOK_DIR . '/sokord-' . date('Y-m') . '.json';
  $fp = @fopen($f, 'c+');
  if (!$fp) return;
  if (flock($fp, LOCK_EX)) {
    $d = json_decode((string)stream_get_contents($fp), true) ?: [];
    $k = cms_lang() . ':' . $n;
    if (!isset($d[$k]) && count($d) >= 5000) { flock($fp, LOCK_UN); fclose($fp); return; }
    $d[$k] = ['q' => $n, 'lang' => cms_lang(), 'n' => ($d[$k]['n'] ?? 0) + 1, 'hits' => $total, 'last' => date('Y-m-d')];
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($d, JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
  }
  fclose($fp);
}
