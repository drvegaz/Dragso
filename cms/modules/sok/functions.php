<?php
// Modulen "sok" (1.31): sök i webbplatsens texter och ersätt på flera ställen på en gång.
//
// Söker i site.json med utkastet ovanpå (det redaktören ser i redigeringsläget), och på andra språk i översättningarna
// (modulen sprak). Varje textfält som redaktören får ändra (editable_keys, open_roots) är en träff som går att ersätta.
// Text i en moduls listor (öppettider, sommarprogram, kartan …) visas som träff med en länk till modulen, där den ändras.
// Moduler vars listor ändras direkt på sidan (avsnitten i modulen block) anger 'search_edit' => true i module.php.
// config 'search_skip' => ['pages.gammal', …]: sökvägar som inte söks (t.ex. innehåll som ligger kvar men inte visas).
//
// Smart sökning (standard):
//   - stora och små bokstäver spelar ingen roll
//   - ett belopp hittas oavsett skrivsätt: "250 kr" hittar 250 kr, 250:-, 250 SEK och 250kr; vid ersättning behålls
//     skrivsättet på varje ställe (250:- blir 275:-)
//   - ett telefonnummer hittas oavsett mellanslag och bindestreck ("0455-153 54" hittar 0455 153 54 och 045515354)
//   - ersätts ett ord som börjar med stor bokstav blir ersättningen det också
// Alternativ: hela ord, skilj på stora och små bokstäver, smart av.
//
// Ersätt lägger ändringarna i utkastet (cms/storage/utkast.json), som vanliga ändringar i redigeringsläget, så att de
// syns för besökarna först när någon publicerar. Ångra (direkt efteråt) tar bort just de ändringarna ur utkastet.
// Belopp och siffror ändras också i översättningarna när svenskan publiceras (cms/storage/sok-oversattningar.json),
// men bara där översättningen var aktuell; andra ord markeras som ändrade under Språk som vanligt.
declare(strict_types=1);

const SOK_PENDING = STORAGE_DIR . '/sok-oversattningar.json';
const SOK_MAX_HITS = 400;
const SOK_FIELD_LABELS = ['body' => 'text', 'text' => 'text', 'title' => 'rubrik', 'lead' => 'ingress', 'intro' => 'ingress',
  'eyebrow' => 'överrubrik', 'summary' => 'beskrivning i Google', 'seoTitle' => 'titel i Google', 'label' => 'knapptext',
  'q' => 'fråga', 'a' => 'svar', 'name' => 'namn', 'note' => 'rad under', 'rows' => 'tabellrad', 'list' => 'punkt',
  'imageAlt' => 'bildbeskrivning', 'value' => 'värde', 'price' => 'pris', 'sub' => 'undertext', 'tag' => 'etikett',
  'badge' => 'märke', 'quote' => 'citat', 'role' => 'roll', 'phone' => 'telefon', 'email' => 'e-post', 'address' => 'adress'];
const SOK_ROOT_LABELS = ['ui' => 'Knappar och korta texter', 'nav' => 'Menyn', 'footer' => 'Sidfoten', 'contact' => 'Kontaktuppgifter'];
// Ord som inte säger något om sammanhanget (för "annat sammanhang").
const SOK_STOPWORDS = ['eller', 'och', 'för', 'med', 'som', 'till', 'från', 'per', 'kan', 'har', 'inte', 'det', 'den', 'att',
  'är', 'vid', 'om', 'på', 'av', 'man', 'du', 'vi', 'ni', 'en', 'ett', 'alla', 'dagar', 'dagen', 'online', 'annars'];

// ---- Mönstret ----

// Regexen (PCRE, u) för sökningen, eller null för en tom sökning. $o = ['smart' => bool, 'word' => bool, 'case' => bool].
function sok_pattern(string $q, array $o): ?string {
  $q = trim(preg_replace('/\s+/u', ' ', $q));
  if ($q === '') return null;
  $flags = 'u' . (!empty($o['case']) ? '' : 'i');
  $smart = $o['smart'] ?? true;
  if ($smart && preg_match('/^(\d{1,7})\s*(kr|:-|sek)?$/iu', $q, $m))
    return '/(?<![\d,.])' . $m[1] . '(?:\s?kr\b|:-|\s?SEK\b)?(?![\d])/' . $flags;
  if ($smart && preg_match('/^\+?[\d][\d\s\-]{5,}\d$/', $q)) {
    $digits = str_split(preg_replace('/\D/', '', $q));
    return '/(?<!\d)' . implode('[\s\-]?', array_map(fn($d) => preg_quote($d, '/'), $digits)) . '(?!\d)/' . $flags;
  }
  $p = preg_quote($q, '/');
  if (!empty($o['word'])) $p = '(?<![\p{L}\d])' . $p . '(?![\p{L}\d])';
  return '/' . $p . '/' . $flags;
}

// Ersättningen för en träff. Smart: ett belopp behåller träffens skrivsätt (250:- → 275:-), och ett ord med stor
// begynnelsebokstav får det i ersättningen också.
function sok_new_value(string $match, string $repl, array $o): string {
  $repl = trim($repl);
  if (!($o['smart'] ?? true)) return $repl;
  if (preg_match('/^(\d{1,7})\s*(kr|:-|sek)?$/iu', $repl, $r) && preg_match('/^\d{1,7}(.*)$/su', $match, $m)) return $r[1] . $m[1];
  if (empty($o['case']) && $repl !== '' && mb_strtoupper(mb_substr($match, 0, 1)) === mb_substr($match, 0, 1)
    && mb_strtolower(mb_substr($match, 0, 1)) !== mb_substr($match, 0, 1))
    return mb_strtoupper(mb_substr($repl, 0, 1)) . mb_substr($repl, 1);
  return $repl;
}

// Är sökningen ett belopp eller en siffra (då ändras översättningarna också)?
function sok_is_number(string $q, string $repl): bool {
  return (bool)preg_match('/^\d{1,7}\s*(kr|:-|sek)?$/iu', trim($q)) && (bool)preg_match('/^\d{1,7}\s*(kr|:-|sek)?$/iu', trim($repl));
}

// ---- Fälten ----

// Vilken modul (om någon) som äger sökvägen: ['namn', 'titel'] eller null.
function sok_module_of(array $path): ?array {
  foreach (modules() as $name => $mod) {
    if (!empty($mod['search_edit'])) continue;
    foreach (array_keys($mod['lists'] ?? []) as $pattern) {
      $n = $pattern === '' ? 0 : count(explode('.', $pattern));
      if ($n && count($path) >= $n && path_matches(array_slice($path, 0, $n), $pattern))
        return [$name, (string)($mod['title'] ?? $name)];
    }
  }
  return null;
}

function sok_editable(array $path): bool {
  $c = config();
  $key = last_key($path);
  if (in_array($key, $c['image_keys'], true)) return false;
  return in_array($path[0] ?? null, $c['open_roots'], true) || in_array($key, $c['editable_keys'], true);
}

// Alla texter som söks: [['path' => [...], 'text' => string, 'module' => [namn, titel]|null, 'num' => bool]].
function sok_fields(array $site): array {
  $skip = array_map(fn($p) => $p . '.', config()['search_skip'] ?? []);
  $out = [];
  $walk = function ($node, array $path) use (&$walk, &$out, $skip): void {
    if (is_array($node)) { foreach ($node as $k => $v) $walk($v, [...$path, $k]); return; }
    if (!$path || !(is_string($node) || is_int($node) || is_float($node))) return;
    $p = implode('.', $path) . '.';
    foreach ($skip as $s) if (str_starts_with($p, $s)) return;
    $text = is_string($node) ? $node : (string)$node;
    if (trim($text) === '') return;
    $mod = sok_module_of($path);
    if (!$mod && !sok_editable($path)) return;
    if ($mod && !is_string($node)) return;
    $out[] = ['path' => $path, 'text' => $text, 'module' => $mod, 'num' => !is_string($node)];
  };
  $walk($site, []);
  return $out;
}

// Sidan fältet syns på: ['id', 'title', 'url'] (url öppnar sidan i redigeringsläget). Som grupperna i modulen sprak.
function sok_page_of(array $path, array $site): array {
  $p = implode('.', $path) . '.';
  $files = config()['pages'];
  foreach (config()['page_content'] as $file => $prefix)
    if (isset($files[$file]) && str_starts_with($p, $prefix . '.')) return ['id' => $file, 'title' => (string)$files[$file], 'url' => '../' . $file . '?edit'];
  if (!$files && ($path[0] ?? '') === 'pages' && isset($path[1]))
    return ['id' => 'pages.' . $path[1], 'title' => (string)($site['pages'][$path[1]]['title'] ?? $path[1]), 'url' => edit_url() . '#/' . $path[1]];
  return ['id' => '', 'title' => 'Det som syns på alla sidor', 'url' => edit_url()];
}

// Var på sidan: "Avsnittet Avbokningsregler · text". Närmaste poster i listor med en rubrik eller ett namn tas med.
function sok_where(array $path, array $site): string {
  $parts = [];
  $node = $site;
  $n = count($path);
  foreach ($path as $i => $k) {
    $node = is_array($node) ? ($node[$k] ?? null) : null;
    // En del av sidan med egen rubrik (t.ex. villkoren på stugsidorna), men inte sidan själv.
    if (is_string($k) && $i >= 2 && $i < $n - 1 && is_array($node) && !array_is_list($node) && is_string($node['title'] ?? null) && trim($node['title']) !== '')
      $parts[] = '"' . mb_strimwidth(trim($node['title']), 0, 40, '…') . '"';
    // En cell i en tabellrad: radens första cell säger vilken rad det är.
    if (is_int($k) && $i === $n - 2 && is_array($node) && array_is_list($node) && ($path[$n - 1] ?? 0) > 0 && is_string($node[0] ?? null)) {
      $parts[] = '"' . mb_strimwidth(trim($node[0]), 0, 40, '…') . '"';
      continue;
    }
    if (is_int($k) && is_array($node) && !array_is_list($node)) {
      foreach (['title', 'name', 'namn', 'label', 'q', 'titel'] as $f) {
        if (is_string($node[$f] ?? null) && trim($node[$f]) !== '' && $i < count($path) - 1) {
          $parts[] = '"' . mb_strimwidth(trim($node[$f]), 0, 40, '…') . '"';
          break;
        }
      }
    }
  }
  $key = last_key($path);
  $label = SOK_FIELD_LABELS[$key] ?? $key;
  if (count($path) <= 2 && isset(SOK_ROOT_LABELS[$path[0]])) array_unshift($parts, SOK_ROOT_LABELS[$path[0]]);
  if (in_array('sections', $path, true) && $parts) $parts[0] = 'Avsnittet ' . $parts[0];
  return implode(' · ', [...array_slice($parts, -2), $label]);
}

// Orden runt en träff: fältets text och syskonen i samma post (t.ex. raden "Avbeställningsskydd, per stuga" bredvid
// "250 kr" i en tabell) – för att se vilka träffar som hör ihop.
function sok_context(array $path, array $site, string $text): array {
  $parent = $site;
  foreach (array_slice($path, 0, -1) as $k) $parent = is_array($parent) ? ($parent[$k] ?? null) : null;
  $t = $text;
  if (is_array($parent)) foreach ($parent as $v) if (is_string($v)) $t .= ' ' . $v;
  preg_match_all('/\p{L}{4,}/u', mb_strtolower($t), $m);
  return array_values(array_diff(array_unique($m[0]), SOK_STOPWORDS));
}

// ---- Sökningen ----

// Svar: ['hits' => [...], 'total', 'pages', 'more'] för språket $lang ('' = huvudspråket). $repl (valfri) ger
// förhandsvisningen (new) på varje träff.
function sok_search(string $q, array $o, string $lang = '', string $repl = ''): array {
  $re = sok_pattern($q, $o);
  if (!$re) return ['hits' => [], 'total' => 0, 'pages' => 0, 'more' => false];
  $site = draft_site(load_site()['site']);
  $fields = sok_fields($site);
  $tr = [];
  $keys = [];
  if ($lang !== '' && function_exists('i18n_fields')) {
    $tr = i18n_translations($lang);
    foreach (i18n_fields($site) as $k => $f) $keys[$f['path']] = $k;
  }
  // Var texterna syns (modulen sprak läser sidorna efter data-cms och sparar det i tio minuter). Tom karta (t.ex. php -S
  // eller utan sprak): allt räknas som synligt.
  $map = function_exists('i18n_page_map') ? i18n_page_map() : [];
  $files = config()['pages'];
  $hits = [];
  $total = 0;
  $hidden = 0;
  foreach ($fields as $f) {
    $ps = implode('.', $f['path']);
    $text = $f['text'];
    if ($lang !== '') {
      $k = $keys[$ps] ?? null;
      if (!$k || !isset($tr[$k]['text'])) continue;
      $text = (string)$tr[$k]['text'];
    }
    if (!preg_match_all($re, $text, $m, PREG_OFFSET_CAPTURE)) continue;
    $shownOn = $map ? ($map[$ps] ?? null) : '';
    if ($shownOn === null && !$f['module']) $hidden++;
    $total++;
    if (count($hits) >= SOK_MAX_HITS) continue;
    $first = $m[0][0];
    $pre = preg_replace('/\s+/u', ' ', substr($text, 0, $first[1]));
    $post = preg_replace('/\s+/u', ' ', substr($text, $first[1] + strlen($first[0])));
    $page = $f['module'] ? ['id' => 'm:' . $f['module'][0], 'title' => $f['module'][1], 'url' => 'page.php?m=' . $f['module'][0]]
      : ($shownOn && isset($files[$shownOn]) ? ['id' => $shownOn, 'title' => (string)$files[$shownOn], 'url' => '../' . $shownOn . '?edit'] : sok_page_of($f['path'], $site));
    // Översättningar ändras under Språk, inte på sidan.
    if ($lang !== '' && !$f['module']) $page['url'] = 'page.php?m=sprak#oversatt-' . $lang;
    $hits[] = [
      'path' => $ps, 'text' => $text, 'where' => sok_where($f['path'], $site),
      'pre' => mb_strlen($pre) > 80 ? '…' . mb_substr($pre, -80) : $pre, 'match' => $first[0],
      'post' => mb_strlen($post) > 90 ? mb_substr($post, 0, 90) . '…' : $post,
      'count' => count($m[0]), 'new' => $repl !== '' ? sok_new_value($first[0], $repl, $o) : null,
      'page' => $page['id'], 'pageTitle' => $page['title'], 'url' => $page['url'],
      'module' => $f['module'] ? $f['module'][0] : null, 'translation' => $lang !== '',
      'replaceable' => !$f['module'] && $lang === '' && (!$f['num'] || preg_match('/^\d{1,7}$/', trim($repl)) || $repl === ''),
      'context' => sok_context($f['path'], $site, $text), 'rel' => sok_rel($f['path']),
      'visible' => $shownOn !== null || (bool)$f['module'],
    ];
  }
  sok_mark_other($hits, $q);
  foreach ($hits as &$h) unset($h['context']);
  unset($h);
  return ['hits' => $hits, 'total' => $total, 'pages' => count(array_unique(array_column($hits, 'page'))), 'more' => $total > count($hits), 'hidden' => $hidden];
}

// Sökvägen inom sidan (utan pages.<sida>), för att känna igen samma fält på flera sidor (t.ex. villkoren på stugsidorna).
function sok_rel(array $path): string {
  return ($path[0] ?? '') === 'pages' ? implode('.', array_slice($path, 2)) : '';
}

// "Annat sammanhang": de flesta träffar delar ett ord (t.ex. Avbeställningsskydd); de som saknar det kryssas inte i
// från början. Bara när ordet finns i minst hälften av träffarna, men inte alla.
function sok_mark_other(array &$hits, string $q): void {
  foreach ($hits as &$h) $h['other'] = false;
  unset($h);
  $cand = array_values(array_filter($hits, fn($h) => $h['replaceable'] && $h['visible']));
  if (count($cand) < 3) return;
  preg_match_all('/\p{L}{4,}/u', mb_strtolower($q), $qw);
  $count = [];
  foreach ($cand as $h) foreach (array_diff($h['context'], $qw[0]) as $w) $count[$w] = ($count[$w] ?? 0) + 1;
  if (!$count) return;
  arsort($count);
  $word = array_key_first($count);
  $n = $count[$word];
  if ($n < count($cand) / 2 || $n === count($cand)) return;
  foreach ($hits as &$h) if ($h['replaceable'] && $h['visible'] && !in_array($word, $h['context'], true)) { $h['other'] = true; $h['topic'] = $word; }
  unset($h);
}

// ---- Ersätt ----

// Ersätter i fälten $paths (de som redaktören har kryssat i). Lägger ändringarna sist i utkastet. Svar: antal fält och
// sidor, och det som behövs för att ångra.
function sok_replace(string $q, array $o, string $repl, array $paths, bool $alsoLang): array {
  $re = sok_pattern($q, $o);
  if (!$re) throw new InvalidArgumentException('Skriv något att söka efter.');
  if (trim($repl) === '') throw new InvalidArgumentException('Skriv vad det ska ersättas med.');
  if (!$paths) throw new InvalidArgumentException('Kryssa i minst en träff.');
  $paths = array_values(array_unique(array_filter($paths, 'is_string')));
  return with_site_lock(function () use ($re, $o, $repl, $paths, $alsoLang, $q) {
    $cur = load_site();
    $d = draft_load();
    if ($d && ($d['base'] ?? '') !== $cur['version'])
      throw new InvalidArgumentException('Utkastet gjordes på en äldre version av webbplatsen. Öppna redigeringsläget och publicera eller ångra det först.');
    $prev = $d['changes'] ?? [];
    $site = $prev ? draft_apply($cur['site'], $prev)[0] : $cur['site'];
    $allowed = [];
    foreach (sok_fields($site) as $f) if (!$f['module']) $allowed[implode('.', $f['path'])] = $f;
    $changes = [];
    $pages = [];
    $pending = [];
    $keys = [];
    if ($alsoLang && sok_is_number($q, $repl) && function_exists('i18n_fields'))
      foreach (i18n_fields($site) as $k => $f) $keys[$f['path']] = $k;
    foreach ($paths as $ps) {
      $f = $allowed[$ps] ?? null;
      if (!$f) continue;
      $old = $f['num'] ? (is_float(sok_get($site, $f['path'])) ? (float)$f['text'] : (int)$f['text']) : $f['text'];
      $new = preg_replace_callback($re, fn($m) => sok_new_value($m[0], $repl, $o), $f['text']);
      if ($new === $f['text']) continue;
      if ($f['num']) {
        if (!preg_match('/^\d{1,7}$/', $new)) throw new InvalidArgumentException('Fältet ' . $ps . ' tar bara siffror.');
        $new = (int)$new;
      }
      $changes[] = ['path' => $ps, 'old' => $old, 'val' => $new];
      $pages[sok_page_of($f['path'], $site)['id']] = true;
      // Siffran i översättningarna, när svenskan publiceras.
      if (isset($keys[$ps]) && is_string($new)) {
        preg_match('/\d{1,7}/', trim($q), $from);
        preg_match('/\d{1,7}/', trim($repl), $to);
        foreach (function_exists('i18n_languages') ? i18n_languages() : [] as $l)
          $pending[] = ['lang' => $l['code'], 'key' => $keys[$ps], 'source' => $f['text'], 'newSource' => $new, 'from' => $from[0], 'to' => $to[0]];
      }
    }
    if (!$changes) throw new InvalidArgumentException('Inget att ersätta i de markerade träffarna (texten kan ha ändrats). Sök igen.');
    $all = [...$prev, ...$changes];
    [$newSite, $lost] = draft_apply($cur['site'], $all);
    if ($lost) throw new InvalidArgumentException('Fältet ' . $lost[0] . ' har ändrats av någon annan. Sök igen.');
    validate_change($cur['site'], $newSite);
    $json = json_encode(['base' => $cur['version'], 'user' => current_user(), 'at' => date('c'), 'changes' => $all, 'translations' => $d['translations'] ?? []],
      JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (strlen($json) > 8000000) throw new InvalidArgumentException('Utkastet blir för stort. Publicera först.');
    atomic_write(DRAFT_FILE, $json);
    $batch = bin2hex(random_bytes(6));
    if ($pending) {
      $all = sok_pending_load();
      foreach ($pending as $p) $all[] = $p + ['batch' => $batch];
      atomic_write(SOK_PENDING, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    return ['count' => count($changes), 'pages' => count($pages), 'translations' => count($pending),
      'undo' => ['draft' => sha1($json), 'n' => count($changes), 'batch' => $batch]];
  });
}

function sok_get(array $site, array $path) {
  foreach ($path as $k) $site = is_array($site) ? ($site[$k] ?? null) : null;
  return $site;
}

// Ångrar den senaste ersättningen: tar bort dess ändringar ur utkastet, om ingen har sparat något sedan dess.
function sok_undo(array $u): void {
  with_site_lock(function () use ($u) {
    $d = draft_load();
    if (!$d || $d['version'] !== ($u['draft'] ?? '') || !is_int($u['n'] ?? null) || $u['n'] < 1 || $u['n'] > count($d['changes']))
      throw new InvalidArgumentException('Utkastet har ändrats sedan dess, så ersättningen kan inte ångras här. Använd Ångra i redigeringsläget.');
    $left = array_slice($d['changes'], 0, -$u['n']);
    if (!$left && !$d['translations']) @unlink(DRAFT_FILE);
    else atomic_write(DRAFT_FILE, json_encode(['base' => $d['base'], 'user' => current_user(), 'at' => date('c'), 'changes' => $left, 'translations' => $d['translations']],
      JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    $pending = array_values(array_filter(sok_pending_load(), fn($p) => ($p['batch'] ?? '') !== ($u['batch'] ?? '')));
    if ($pending) atomic_write(SOK_PENDING, json_encode($pending, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    else @unlink(SOK_PENDING);
  });
}

function sok_pending_load(): array {
  $p = is_file(SOK_PENDING) ? json_decode((string)file_get_contents(SOK_PENDING), true) : null;
  return is_array($p) ? $p : [];
}

// Efter publicering: siffran byts i översättningarna där svenskan nu har den nya texten och översättningen var aktuell
// (källan var den gamla svenska texten). Annat lämnas åt Språk (ändrade fält). Väntande ändringar tas sedan bort.
function sok_after_save(array $site): void {
  $pending = sok_pending_load();
  if (!$pending || !function_exists('i18n_fields')) return;
  $fields = i18n_fields($site);
  $changed = false;
  foreach (array_unique(array_column($pending, 'lang')) as $lang) {
    $tr = i18n_translations($lang);
    $did = false;
    foreach ($pending as $p) {
      if ($p['lang'] !== $lang || ($fields[$p['key']]['source'] ?? null) !== $p['newSource']) continue;
      $t = $tr[$p['key']] ?? null;
      if (!$t || ($t['source'] ?? null) !== $p['source'] || !isset($t['text'])) continue;
      $text = preg_replace('/(?<![\d,.])' . preg_quote($p['from'], '/') . '(?!\d)/u', $p['to'], (string)$t['text']);
      $tr[$p['key']] = ['text' => $text, 'source' => $p['newSource'], 'status' => 'approved', 'by' => 'Sök och ersätt', 'at' => date('c')];
      $did = true;
    }
    if ($did) { i18n_write(i18n_file($lang), $tr); $changed = true; }
  }
  @unlink(SOK_PENDING);
  if ($changed) i18n_publish_all($site);
}
