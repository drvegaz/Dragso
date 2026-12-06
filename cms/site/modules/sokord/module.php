<?php
// Modulen "sokord" (Dragsö, 2026-12-06): vad besökarna söker efter i sökrutan på sajten (includes/sidsok.php), särskilt
// sökningar utan träffar, som visar vad som saknas. Läser cms/storage/sidsok/sokord-ÅÅÅÅ-MM.json (bara sökorden, språket,
// antal och träffar; ingen IP-adress). Filer äldre än 13 månader tas bort när sidan öppnas.
const SOKORD_DIR = STORAGE_DIR . '/sidsok';

// Sökningarna de senaste $dagar dagarna: [['q', 'lang', 'n', 'hits', 'last']], flest först.
function sokord_lista(int $dagar): array {
  $from = date('Y-m-d', time() - $dagar * 86400);
  $alla = [];
  foreach (glob(SOKORD_DIR . '/sokord-*.json') ?: [] as $f) {
    if (preg_match('/sokord-(\d{4}-\d{2})\.json$/', $f, $m) && $m[1] < date('Y-m', strtotime('-13 months'))) { @unlink($f); continue; }
    foreach (json_decode((string)file_get_contents($f), true) ?: [] as $k => $r) {
      if (!is_array($r) || ($r['last'] ?? '') < $from) continue;
      $a = &$alla[$k];
      $a = ['q' => (string)$r['q'], 'lang' => (string)$r['lang'], 'n' => ($a['n'] ?? 0) + (int)$r['n'],
        'hits' => max($a['last'] ?? '', '') <= $r['last'] ? (int)$r['hits'] : $a['hits'], 'last' => max($a['last'] ?? '', (string)$r['last'])];
      unset($a);
    }
  }
  usort($alla, fn($x, $y) => [$y['n'], $y['last']] <=> [$x['n'], $x['last']]);
  return $alla;
}

return [
  'title' => 'Sökord',
  'page' => __DIR__ . '/page.php',
];
