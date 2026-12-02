<?php
// Lediga datum för en stugsida, för kalendern på stugsidorna (assets/js/lediga.js).
//   /api/lediga.php?stuga=fiskebyn&m=2027-07  →  {"m":"2027-07","dagar":{"2027-07-01":[5,1780],…}}  (antal lediga, pris per natt)
// Se includes/lediga.php.
declare(strict_types=1);
date_default_timezone_set('Europe/Stockholm');
require __DIR__ . '/../includes/lediga.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
$cabin = is_string($_GET['stuga'] ?? null) ? $_GET['stuga'] : '';
$month = is_string($_GET['m'] ?? null) ? $_GET['m'] : '';
if (!isset(DR_LEDIGA_POOLER[$cabin]) || !in_array($month, dr_lediga_manader(), true)) {
  http_response_code(400);
  exit('{"fel":"stuga eller månad saknas"}');
}
$days = dr_lediga($cabin, $month);
if ($days === null) {
  http_response_code(503);
  header('Cache-Control: no-store');
  exit('{"fel":"bokningen svarar inte"}');
}
header('Cache-Control: public, max-age=600');
echo json_encode(['m' => $month, 'dagar' => (object)$days]);
