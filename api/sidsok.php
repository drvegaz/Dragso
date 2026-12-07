<?php
// Sökrutan i sidhuvudet (assets/js/sok.js): GET ?q=…&lang=en → de första träffarna som JSON. spara=1 sparar sökordet
// (rutan skickar det när besökaren har slutat skriva eller klickar på en träff), se includes/sidsok.php.
declare(strict_types=1);
define('CMS_PAGE', 'sok');
require __DIR__ . '/../includes/site.php';
require __DIR__ . '/../includes/sidsok.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: private, max-age=60');
$q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$r = dr_sidsok($q);
if (($_GET['spara'] ?? '') === '1') dr_sok_logga($q, $r['total']);
$T = dr_sok_sprak();
echo json_encode([
  'q' => $r['q'], 'fixed' => $r['fixed'], 'total' => $r['total'],
  'quick' => $r['quick'],
  'answers' => array_map(fn($a) => ['q' => $a['q'], 'a' => $a['a'], 'url' => $a['url'], 'src' => $a['src']], array_slice($r['answers'], 0, 3)),
  'pages' => array_map(fn($p) => ['title' => $p['title'], 'url' => $p['url'], 'img' => $p['img'], 'crumb' => $p['crumb'], 'text' => $p['text']], array_slice($r['pages'], 0, 6)),
  'all' => dr_url('sok') . '?q=' . rawurlencode($r['fixed'] ?? $r['q']),
  'none' => str_replace('{q}', $r['q'], $T['ingen']),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
