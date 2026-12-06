<?php
// Modulen "sok" (1.31): Sök och ersätt. Se functions.php. Sidan: cms/page.php?m=sok (&q=…).
// Redigeringsläget har knappen Sök (och Ctrl+K) med de första träffarna; "Visa alla och ersätt" öppnar sidan.
require_once __DIR__ . '/functions.php';

$sokOpt = fn(array $in) => ['smart' => ($in['smart'] ?? '1') !== '0' && ($in['smart'] ?? true) !== false,
  'word' => !empty($in['word']) && $in['word'] !== '0', 'case' => !empty($in['case']) && $in['case'] !== '0'];

return [
  'title' => 'Sök och ersätt',
  'page' => __DIR__ . '/page.php',
  'session' => fn() => ['search' => true],
  'after_save' => fn(array $site) => sok_after_save($site),

  'api' => function (string $action) use ($sokOpt): void {
    // api.php?action=sok&q=…&lang=en&smart=1&word=0&case=0&repl=…&limit=8
    if ($action === 'sok') {
      $lang = (string)($_GET['lang'] ?? '');
      if ($lang !== '' && (!function_exists('i18n_languages') || !in_array($lang, array_column(i18n_languages(), 'code'), true)))
        json_out(['error' => 'Okänt språk.'], 400);
      $r = sok_search(mb_substr((string)($_GET['q'] ?? ''), 0, 200), $sokOpt($_GET), $lang, mb_substr((string)($_GET['repl'] ?? ''), 0, 200));
      $limit = (int)($_GET['limit'] ?? 0);
      if ($limit > 0) $r['hits'] = array_slice($r['hits'], 0, $limit);
      json_out($r + ['languages' => function_exists('i18n_languages') ? array_map(fn($l) => ['code' => $l['code'], 'name' => $l['name']], i18n_languages()) : []]);
    }
    if ($action === 'sok_ersatt') {
      require_write();
      $in = json_in();
      $r = sok_replace(mb_substr((string)($in['q'] ?? ''), 0, 200), $sokOpt($in), mb_substr((string)($in['repl'] ?? ''), 0, 200),
        is_array($in['paths'] ?? null) ? array_slice($in['paths'], 0, 2000) : [], !empty($in['alsoLang']));
      json_out(['ok' => true] + $r);
    }
    if ($action === 'sok_angra') {
      require_write();
      sok_undo(is_array(json_in()['undo'] ?? null) ? json_in()['undo'] : []);
      json_out(['ok' => true]);
    }
  },
];
