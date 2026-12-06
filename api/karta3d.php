<?php
// Områdeskartan i 3D (TEST 2026-12-05, se includes/karta3d.php): spara utkast, publicera och tidigare versioner.
//   POST JSON {"lagen": {grupp: {x, z, r, y?}}, "tillagg": {…}, "status": "utkast" | "publicerad"} med rubriken X-CSRF-Token
//     → {"ok": true, "tid": "…"}. Utkast rör inte det publicerade; publicera ersätter det och tar bort utkastet.
//   GET ?historik=1 → {"versioner": [{id, tid, status, av}]} (nyast först), GET ?version=<id> → {"lagen", "tillagg"}.
// Allt kräver inloggning i CMS:et. Varje sparning hamnar också i historiken (de senaste 50).
// Texterna i tillagg tvättas: kartans kort skriver symbolernas namn som HTML, så < och > tas bort, kategorin måste vara
// aktivitet eller service och länkar får bara gå till sajtens egna sidor eller till https.
declare(strict_types=1);
require __DIR__ . '/../cms/lib.php';
require_once __DIR__ . '/../includes/karta3d.php';

header('X-Robots-Tag: noindex');
start_session();
$user = current_user();
if (!$user) json_out(['error' => 'Logga in i CMS:et först.'], 401);

$historik = fn() => is_file(DR_KARTA3D_HISTORIK) ? (json_decode((string)file_get_contents(DR_KARTA3D_HISTORIK), true) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  session_write_close();
  if (isset($_GET['historik'])) {
    $v = array_map(fn($h) => ['id' => $h['id'], 'tid' => $h['tid'], 'status' => $h['status'], 'av' => $h['av']], array_reverse($historik()));
    json_out(['versioner' => $v]);
  }
  if (isset($_GET['version'])) {
    foreach ($historik() as $h) if (($h['id'] ?? '') === (string)$_GET['version']) json_out(['lagen' => (object)($h['lagen'] ?? []), 'tillagg' => (object)($h['tillagg'] ?? [])]);
    json_out(['error' => 'Versionen finns inte.'], 400);
  }
  json_out(['error' => 'Ogiltig begäran.'], 400);
}

require_write();
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) json_out(['error' => 'För stort (högst 1 MB).'], 400);
$ra = (string)file_get_contents('php://input');
if (strlen($ra) > 1048576) json_out(['error' => 'För stort (högst 1 MB).'], 400);
$in = json_decode($ra, true);
if (!is_array($in)) json_out(['error' => 'Ogiltig JSON.'], 400);

// Lägena
$lagen = $in['lagen'] ?? [];
if (!is_array($lagen) || count($lagen) > 300) json_out(['error' => 'Ogiltiga lägen.'], 400);
$lUt = [];
foreach ($lagen as $id => $v) {
  if (!is_string($id) || !preg_match('/^[A-Za-z0-9_:-]{1,60}$/', $id) || !is_array($v)) json_out(['error' => "Ogiltigt id: $id"], 400);
  $tal = [];
  foreach (['x', 'z', 'r'] as $k) {
    $t = $v[$k] ?? ($k === 'r' ? 0 : null);
    if (!is_int($t) && !is_float($t) || !is_finite((float)$t) || abs((float)$t) > 100000) json_out(['error' => "Ogiltigt värde för $id.$k"], 400);
    $tal[$k] = round((float)$t, 3);
  }
  // Höjden (kartan version 14): byggnaderna på grundkartan kan höjas och sänkas. Saknas eller 0 = på marken.
  if (isset($v['y'])) {
    $t = $v['y'];
    if (!is_int($t) && !is_float($t) || !is_finite((float)$t) || abs((float)$t) > 1000) json_out(['error' => "Ogiltigt värde för $id.y"], 400);
    if (round((float)$t, 3) != 0) $tal['y'] = round((float)$t, 3);
  }
  $lUt[$id] = $tal;
}

// Tilläggen: ett objekt, tvättat (se överst)
$tillagg = $in['tillagg'] ?? [];
if (!is_array($tillagg) || ($tillagg !== [] && array_is_list($tillagg))) json_out(['error' => 'Ogiltiga tillägg.'], 400);
$tvatta = function ($v, string $nyckel = '', int $djup = 0) use (&$tvatta) {
  if ($djup > 12) json_out(['error' => 'Tilläggen är för djupt nästlade.'], 400);
  if (is_array($v)) { $ut = []; foreach ($v as $k => $x) $ut[is_int($k) ? $k : mb_substr(str_replace(['<', '>'], '', (string)$k), 0, 80)] = $tvatta($x, (string)$k, $djup + 1); return $ut; }
  if (is_float($v) && !is_finite($v)) return 0;
  if (!is_string($v)) return is_bool($v) || is_int($v) || is_float($v) || $v === null ? $v : null;
  $v = mb_substr(str_replace(['<', '>'], '', $v), 0, 1000);
  if ($nyckel === 'kat') return in_array($v, ['aktivitet', 'service'], true) ? $v : 'aktivitet';   // "bad" o.d. → aktivitet
  if ($nyckel === 'url') return preg_match('~^(/(?!/)[^\s"\'\\\\]*|https://[^\s"\'\\\\]+)$~', $v) ? $v : '';
  if ($nyckel === 'ikon' || $nyckel === 'id') return preg_replace('/[^A-Za-z0-9_:-]/', '', $v);
  return str_replace('"', '”', $v);
};
$tUt = $tvatta($tillagg);

$status = ($in['status'] ?? 'publicerad') === 'utkast' ? 'utkast' : 'publicerad';
$tid = date('c');
$d = dr_karta3d_las();
$post = ['lagen' => (object)$lUt, 'tillagg' => (object)$tUt, 'av' => $user, 'tid' => $tid];
if ($status === 'utkast') {
  $d['utkast'] = $post;
} else {
  $d = $post;   // publicerat; utkastet tas bort
}
$enc = fn($x) => json_encode($x, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
atomic_write(DR_KARTA3D_FIL, $enc($d));

$h = $historik();
$h[] = ['id' => date('YmdHis') . '-' . bin2hex(random_bytes(3)), 'tid' => $tid, 'status' => $status, 'av' => $user, 'lagen' => (object)$lUt, 'tillagg' => (object)$tUt];
atomic_write(DR_KARTA3D_HISTORIK, $enc(array_slice($h, -DR_KARTA3D_MAX_HISTORIK)));
json_out(['ok' => true, 'tid' => $tid]);
