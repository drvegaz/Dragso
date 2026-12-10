<?php
// Bara för utveckling, gör samma sak som .htaccess:  php -S localhost:8766 router.php
// (PHP:s inbyggda server läser inte .htaccess.)
$uri = urldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/(includes|cms/(site|storage))/|^/data/site(\.[a-z]{2})?\.json$|^/router\.php$#', $uri)) { http_response_code(403); exit('Förbjudet.'); }
if (preg_match('/(^|\.)dragsocamping\.com(:\d+)?$/i', $_SERVER['HTTP_HOST'] ?? '')) { require __DIR__ . '/dragsocamping.php'; return true; }
// Skyddsnät som i .htaccess: gamla dragsocamping-namn under /en/ (vidarebefordran med sökvägen kvar).
if (preg_match('#^/en/(.+?)/?$#i', $uri, $m)) { require_once __DIR__ . '/includes/dragsocamping-karta.php'; $g = strtolower($m[1]);
  if (isset(DR_DRAGSOCAMPING[$g]) && DR_DRAGSOCAMPING[$g] !== $g && !is_file(__DIR__ . "/$g.php")) { $_GET['gammal'] = $g; require __DIR__ . '/dragsocamping.php'; return true; } }
if (preg_match('#^/plats/([A-Za-z0-9]{1,6})/?$#', $uri, $m)) { header('Location: /omradeskarta?plats=' . $m[1], true, 302); exit; }
if ($uri === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }
if (preg_match('#^/service/?$#', $uri)) { $_GET['m'] = 'service'; $_SERVER['SCRIPT_NAME'] = '/cms/app.php'; chdir(__DIR__ . '/cms'); require __DIR__ . '/cms/app.php'; return true; }
if ($uri !== '/' && is_file(__DIR__ . $uri)) return false;
// Mappar med index.php (t.ex. /cms/) visas som vanligt; utan snedstreck först till /cms/, så att relativa länkar fungerar.
if ($uri !== '/' && is_file(__DIR__ . rtrim($uri, '/') . '/index.php')) {
  if (!str_ends_with($uri, '/')) { header('Location: ' . $uri . '/', true, 301); exit; }
  return false;
}
// Sidor som flyttats från gamla sajten med adresser i flera led (includes/sidor.php), t.ex. /aktiviteter/sommarprogram.
foreach ((require __DIR__ . '/includes/sidor.php') as $n => $d) {
  if (str_contains($d['path'], '/') && preg_match('#^(?:/([a-z]{2}))?/' . preg_quote($d['path'], '#') . '/?$#', $uri, $m)) {
    if (!empty($m[1])) $_GET['lang'] = $m[1];
    $_SERVER['SCRIPT_NAME'] = "/$n.php"; chdir(__DIR__); require __DIR__ . "/$n.php"; return true;
  }
}
if (preg_match('#^/([a-z]{2})(?:/([a-z0-9-]*))?/?$#', $uri, $m)) { $_GET['lang'] = $m[1]; $page = ($m[2] ?? '') ?: 'index'; }
elseif (preg_match('#^/([a-z0-9-]*)/?$#i', $uri, $m)) $page = $m[1] ?: 'index';   // /FO1: spårlänken fo1 (mall.php → cms/l.php)
elseif (preg_match('#^/([a-z0-9-]+)\.php$#', $uri, $m)) $page = $m[1];   // <sida>.php för en sida utan fil (redigeringsläget)
else $page = '';
// Sidor som skapats i CMS:et (modulen sidor) och spårlänkar (modulen statistik): mall.php ritar sidan om den står i
// data/sidor.json, annars går /sommar vidare till cms/l.php.
if ($page !== '' && !is_file(__DIR__ . "/$page.php") && preg_match('#^[a-z0-9][a-z0-9-]{0,59}$#i', $page)) { $_GET['sida'] = $page; chdir(__DIR__); require __DIR__ . '/mall.php'; return true; }
if ($page === '' || !is_file(__DIR__ . "/$page.php")) { http_response_code(404); exit('Sidan finns inte.'); }
$_SERVER['SCRIPT_NAME'] = "/$page.php";
chdir(__DIR__);
require __DIR__ . "/$page.php";
