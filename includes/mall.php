<?php
// Sidor som Andreas skapar i CMS:et (cms-core-modulen sidor, 1.27) har ingen egen fil. .htaccess och router.php skickar
// /<sida>, /en/<sida> och <sida>.php hit (via mall.php i roten) när det inte finns någon fil. Står namnet i
// data/sidor.json ritas sidan av den gemensamma sidmallen (includes/textsida.php, efter pages.<sida>.template);
// annars lämnas adressen till spårlänkarna (cms/l.php), som ger 404 för okända namn.
declare(strict_types=1);
$sida = (string)($_GET['sida'] ?? '');
$lista = is_file(dirname(__DIR__) . '/data/sidor.json') ? json_decode((string)file_get_contents(dirname(__DIR__) . '/data/sidor.json'), true) : [];
if (!preg_match('/^[a-z0-9-]{2,60}$/', $sida) || !in_array($sida, array_column(is_array($lista) ? $lista : [], 'namn'), true)) {
  $_GET['s'] = $sida;
  chdir(dirname(__DIR__) . '/cms');
  require dirname(__DIR__) . '/cms/l.php';
  exit;
}
$_SERVER['SCRIPT_NAME'] = "/$sida.php";
require __DIR__ . '/textsida.php';
