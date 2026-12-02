<?php
// Svaren på frågorna i flytt.php. Kräver giltig nyckel (includes/flytt-access.php).
//   GET                         → {"svar": {id: {text, av, tid, filer: [namn]}}}
//   POST JSON {id, text}        → sparar svaret
//   POST multipart id + fil     → sparar en bild/PDF till frågan (högst 10 MB)
//   GET ?fil=<namn>             → visar en uppladdad fil
declare(strict_types=1);
date_default_timezone_set('Europe/Stockholm');
require __DIR__ . '/../includes/flytt-access.php';

header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
$user = flytt_user();
$out = function (array $d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); exit(json_encode($d, JSON_UNESCAPED_UNICODE)); };
if (!$user) $out(['fel' => 'Länken saknas eller är ogiltig.'], 403);

$plan = require __DIR__ . '/../includes/flytt-plan.php';
$ids = [...array_column($plan['fragor'], 'id'), 'offert'];   // 'offert' = ja till priset på offert.php
$ids = [...$ids, ...array_map(fn($t) => 'titel-' . $t['sida'], require __DIR__ . '/../includes/titlar.php')];   // förslagen på Google-titlar
$file = FLYTT_DIR . '/svar.json';
$filesDir = FLYTT_DIR . '/filer';
$load = fn() => is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fil'])) {
  $name = basename((string)$_GET['fil']);
  $path = "$filesDir/$name";
  if (!preg_match('/^[a-z0-9-]+-\d{8}-[0-9a-f]{8}\.(jpg|png|webp|pdf)$/', $name) || !is_file($path)) { http_response_code(404); exit; }
  $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][pathinfo($name, PATHINFO_EXTENSION)];
  header("Content-Type: $mime");
  header('X-Content-Type-Options: nosniff');
  readfile($path);
  exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') $out(['svar' => (object)$load()]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_FLYTT'] ?? '') !== '1') $out(['fel' => 'Fel anrop.'], 400);

$save = function (callable $edit) use ($file): array {
  if (!is_dir(FLYTT_DIR)) mkdir(FLYTT_DIR, 0775, true);
  $fp = fopen("$file.lock", 'c');
  flock($fp, LOCK_EX);
  try {
    $all = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    $all = $edit($all);
    $tmp = "$file." . bin2hex(random_bytes(4)) . '.tmp';
    file_put_contents($tmp, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    rename($tmp, $file);
    return $all;
  } finally { flock($fp, LOCK_UN); fclose($fp); }
};

if (!empty($_FILES['fil'])) {
  $id = (string)($_POST['id'] ?? '');
  if (!in_array($id, $ids, true)) $out(['fel' => 'Okänd fråga.'], 400);
  $f = $_FILES['fil'];
  if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $out(['fel' => 'Filen kom inte fram. Försök igen.'], 400);
  if ($f['size'] > 10 * 1024 * 1024) $out(['fel' => 'Filen är för stor (högst 10 MB).'], 400);
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime] ?? null;
  if (!$ext) $out(['fel' => 'Bara bilder (JPG, PNG, WebP) och PDF.'], 400);
  if (!is_dir($filesDir)) mkdir($filesDir, 0775, true);
  $name = "$id-" . date('Ymd') . '-' . bin2hex(random_bytes(4)) . ".$ext";
  move_uploaded_file($f['tmp_name'], "$filesDir/$name");
  $all = $save(function ($all) use ($id, $name, $user) {
    $all[$id]['filer'][] = $name;
    $all[$id]['av'] = $user; $all[$id]['tid'] = date('c');
    return $all;
  });
  $out(['ok' => true, 'svar' => $all[$id]]);
}

$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$id = (string)($in['id'] ?? '');
if (!in_array($id, $ids, true)) $out(['fel' => 'Okänd fråga.'], 400);
$text = trim((string)($in['text'] ?? ''));
if (mb_strlen($text) > 5000) $out(['fel' => 'Svaret är för långt.'], 400);
$all = $save(function ($all) use ($id, $text, $user) {
  $all[$id]['text'] = $text;
  $all[$id]['av'] = $user; $all[$id]['tid'] = date('c');
  return $all;
});
$out(['ok' => true, 'svar' => $all[$id]]);
