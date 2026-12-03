<?php
// Bildbiblioteket (PLAN-bilder.md, steg 1): alla bilder på webbplatsen, var de används, bildbeskrivningar och
// miniatyrer. Används av api.php (images, thumb, image_alt) och bildväljaren i editor.js.
declare(strict_types=1);

const IMAGES_META = STORAGE_DIR . '/bilder.json';
const THUMBS_DIR = STORAGE_DIR . '/thumbs';
const THUMB_WIDTH = 360;
const THUMB_VERSION = 2;   // höj när miniatyrerna ska göras om (ingår i filnamnet)
const IMAGES_MAX = 3000;
const IMAGE_EXT = '/\.(jpe?g|png|webp|gif|svg)$/i';

// Mapparna där bilder får ligga: image_dirs i config.php plus uppladdningarna.
function image_roots(): array {
  return array_values(array_unique(array_map(fn($d) => trim($d, '/'), array_merge(config()['image_dirs'], ['uploads/cms']))));
}

// Alla bildfiler som sökvägar relativt webbplatsens rot, t.ex. "assets/img/stugor/orlogsbyn/01.jpg".
function image_files(): array {
  $out = [];
  foreach (image_roots() as $root) {
    $dir = ROOT . '/' . $root;
    if (!is_dir($dir)) continue;
    $it = new RecursiveIteratorIterator(
      new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        fn($f) => !str_starts_with($f->getFilename(), '.') && !($f->isDir() && in_array($f->getFilename(), ['youtube', 'storlek'], true) && str_ends_with(str_replace('\\', '/', $f->getPath()), 'uploads/cms'))),
      RecursiveIteratorIterator::LEAVES_ONLY);
    foreach ($it as $f) {
      if (!$f->isFile() || !preg_match(IMAGE_EXT, $f->getFilename())) continue;
      $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen(ROOT))), '/');
      $out[$rel] = true;
      if (count($out) >= IMAGES_MAX) break 2;
    }
  }
  return array_keys($out);
}

function images_meta(): array {
  return is_file(IMAGES_META) ? (json_decode((string)file_get_contents(IMAGES_META), true) ?: []) : [];
}

// Var bilderna används i innehållet: [sökväg => [['path' => 'pages.x.image', 'label' => 'Örlogsbyn', 'alt' => '…'], …]].
function image_usage(array $site): array {
  $out = [];
  $walk = function ($node, array $path) use (&$walk, &$out, $site): void {
    if (!is_array($node)) return;
    foreach ($node as $k => $v) {
      if (is_array($v)) { $walk($v, [...$path, $k]); continue; }
      if (!is_string($v) || !preg_match(IMAGE_EXT, $v) || str_contains($v, '//')) continue;
      $img = ltrim($v, '/');
      $alt = is_string($k) && is_string($node[$k . 'Alt'] ?? null) ? trim($node[$k . 'Alt']) : '';
      $label = ($path[0] ?? '') === 'pages' && isset($path[1]) && is_string($site['pages'][$path[1]]['title'] ?? null)
        ? $site['pages'][$path[1]]['title'] : (string)($path[0] ?? $k);
      $out[$img][] = ['path' => implode('.', [...$path, $k]), 'label' => $label, 'alt' => $alt];
    }
  };
  $walk($site, []);
  return $out;
}

// Bildens beskrivning: den sparade, annars den som oftast står bredvid bilden i innehållet.
function image_alt_for(string $img, array $meta, array $usage): string {
  if (($meta[$img]['alt'] ?? '') !== '') return $meta[$img]['alt'];
  $alts = array_filter(array_column($usage[$img] ?? [], 'alt'));
  if (!$alts) return '';
  $count = array_count_values($alts);
  arsort($count);
  return (string)array_key_first($count);
}

// Listan till bildväljaren.
function images_list(): array {
  $site = load_site()['site'];
  $usage = image_usage($site);
  $meta = images_meta();
  $out = [];
  foreach (image_files() as $img) {
    $file = ROOT . '/' . $img;
    $size = @getimagesize($file) ?: [0, 0];
    $used = [];
    $pages = [];   // sidorna (pages.<nyckel>) där bilden används, för "Bilder på den här sidan" (1.25)
    foreach ($usage[$img] ?? [] as $u) {
      $used[$u['label']] = ($used[$u['label']] ?? 0) + 1;
      if (preg_match('/^pages\.([^.]+)\./', $u['path'], $m)) $pages[$m[1]] = true;
    }
    $out[] = [
      'p' => $img, 'w' => (int)$size[0], 'h' => (int)$size[1],
      'kb' => (int)round(filesize($file) / 1024), 't' => filemtime($file),
      'alt' => image_alt_for($img, $meta, $usage),
      'used' => array_map(fn($l, $n) => ['label' => $l, 'n' => $n], array_keys($used), $used),
      'pages' => array_keys($pages),
    ];
  }
  usort($out, fn($a, $b) => strnatcasecmp($a['p'], $b['p']));
  return $out;
}

function image_save_alt(string $img, string $alt): void {
  if (!valid_image_path($img)) throw new InvalidArgumentException('Okänd bild.');
  $alt = trim(preg_replace('/\s+/u', ' ', $alt));
  if (mb_strlen($alt) > 300) throw new InvalidArgumentException('Bildbeskrivningen är för lång (högst 300 tecken).');
  $fp = fopen(IMAGES_META . '.lock', 'c');
  flock($fp, LOCK_EX);
  try {
    $meta = images_meta();
    if ($alt === '') unset($meta[$img]['alt']);
    else $meta[$img] = array_merge($meta[$img] ?? [], ['alt' => $alt, 'by' => current_user(), 'at' => date('c')]);
    if (isset($meta[$img]) && !array_diff(array_keys($meta[$img]), ['by', 'at'])) unset($meta[$img]);
    $tmp = IMAGES_META . '.' . bin2hex(random_bytes(4)) . '.tmp';
    file_put_contents($tmp, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    rename($tmp, IMAGES_META);
  } finally {
    flock($fp, LOCK_UN);
    fclose($fp);
  }
}

// Skickar miniatyren (görs och sparas första gången). Avslutar anropet.
function image_send_thumb(string $img): never {
  if (!valid_image_path($img)) { http_response_code(404); exit; }
  $file = ROOT . '/' . $img;
  $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'][strtolower(pathinfo($img, PATHINFO_EXTENSION))];
  header('Cache-Control: private, max-age=604800');
  header('X-Content-Type-Options: nosniff');
  $thumb = THUMBS_DIR . '/' . sha1($img . '|' . filemtime($file) . '|' . THUMB_VERSION) . '.jpg';
  if (!is_file($thumb) && extension_loaded('gd') && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) image_make_thumb($file, $mime, $thumb);
  if (is_file($thumb)) { header('Content-Type: image/jpeg'); header('Content-Length: ' . filesize($thumb)); readfile($thumb); exit; }
  if ($mime === 'image/svg+xml') header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
  header("Content-Type: $mime");
  header('Content-Length: ' . filesize($file));
  readfile($file);
  exit;
}

function image_make_thumb(string $file, string $mime, string $thumb): void {
  $size = @getimagesize($file);
  if (!$size || $size[0] * $size[1] > 60_000_000) return;
  @ini_set('memory_limit', '512M');
  $img = match ($mime) { 'image/jpeg' => @imagecreatefromjpeg($file), 'image/png' => @imagecreatefrompng($file), 'image/webp' => @imagecreatefromwebp($file) };
  if (!$img) return;
  $w = imagesx($img); $h = imagesy($img);
  $tw = min(THUMB_WIDTH, $w); $th = max(1, (int)round($h * $tw / $w));
  $out = imagecreatetruecolor($tw, $th);
  // Genomskinligt blir mellangrått, så att både vita och mörka loggor syns i miniatyren.
  imagefill($out, 0, 0, $mime === 'image/jpeg' ? imagecolorallocate($out, 255, 255, 255) : imagecolorallocate($out, 176, 182, 190));
  imagecopyresampled($out, $img, 0, 0, 0, 0, $tw, $th, $w, $h);
  if (!is_dir(THUMBS_DIR)) @mkdir(THUMBS_DIR, 0775, true);
  $tmp = $thumb . '.' . bin2hex(random_bytes(4)) . '.tmp';
  if (@imagejpeg($out, $tmp, 78)) @rename($tmp, $thumb); else @unlink($tmp);
}
