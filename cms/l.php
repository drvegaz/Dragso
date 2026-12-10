<?php
// Spårlänkar (modulen statistik): https://webbplatsen/<namn> → cms/l.php?s=<namn>, via en RewriteRule i webbplatsens
// .htaccess. Räknar klicket och skickar vidare dit länken går. Okända namn ger 404.
declare(strict_types=1);
require_once __DIR__ . '/lib.php';   // require_once: modulen sprak lämnar /du hit efter att lib.php redan lästs in (2.5.1)
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
$slug = strtolower((string)($_GET['s'] ?? ''));
$link = isset(modules()['statistik']) && preg_match(STAT_SLUG_RE, $slug) ? stat_find_link($slug) : null;
if (!$link) {
  http_response_code(404);
  // Webbplatsens egen 404-sida om den finns, annars en enkel.
  if (is_file(ROOT . '/404.html')) { readfile(ROOT . '/404.html'); exit; }
  $home = rtrim(config()['site_url'], '/') . '/';
  echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sidan finns inte</title>'
    . '<p style="font:17px/1.5 system-ui,sans-serif;max-width:560px;margin:15vh auto;padding:0 20px">Sidan finns inte. '
    . '<a href="' . h($home) . '">Till startsidan</a></p>';
  exit;
}
stat_link_click($slug);
$target = $link['target'];
// En sida här (/rum) skickas till samma värd som länken öppnades på.
header('Location: ' . $target, true, 302);
