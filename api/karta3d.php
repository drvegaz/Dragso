<?php
// Sparar lägena för områdeskartan i 3D (TEST 2026-12-05, se includes/karta3d.php).
//   POST JSON {"lagen": {grupp: {x, z, r}, …}} med rubriken X-CSRF-Token → {"ok": true, "tid": "…"}
// Kräver inloggning i CMS:et. Hela läget ersätts (skriptet skickar alla grupper som inte ligger i modellens grundläge).
// Förra versionen sparas som karta3d.forra.json, så att en felaktig sparning går att ångra för hand.
declare(strict_types=1);
require __DIR__ . '/../cms/lib.php';
require_once __DIR__ . '/../includes/karta3d.php';

header('X-Robots-Tag: noindex');
start_session();
if (!current_user()) json_out(['error' => 'Logga in i CMS:et först.'], 401);
require_write();

$in = json_in();
$lagen = $in['lagen'] ?? null;
if (!is_array($lagen) || count($lagen) > 300) json_out(['error' => 'Ogiltiga lägen.'], 400);
$ut = [];
foreach ($lagen as $id => $v) {
  if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,60}$/', $id) || !is_array($v)) json_out(['error' => "Ogiltigt id: $id"], 400);
  $tal = [];
  foreach (['x', 'z', 'r'] as $k) {
    $t = $v[$k] ?? ($k === 'r' ? 0 : null);
    if (!is_int($t) && !is_float($t) || !is_finite((float)$t) || abs((float)$t) > 100000) json_out(['error' => "Ogiltigt värde för $id.$k"], 400);
    $tal[$k] = round((float)$t, 3);
  }
  $ut[$id] = $tal;
}

$tid = date('c');
if (is_file(DR_KARTA3D_FIL)) @copy(DR_KARTA3D_FIL, preg_replace('/\.json$/', '.forra.json', DR_KARTA3D_FIL));
atomic_write(DR_KARTA3D_FIL, json_encode(['lagen' => (object)$ut, 'av' => current_user(), 'tid' => $tid],
  JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
json_out(['ok' => true, 'tid' => $tid]);
