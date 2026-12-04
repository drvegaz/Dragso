<?php
// Prototyp: egen sökning med karta (boka-karta.php). Läser samma anrop som bokningssidan själv gör (inget officiellt
// API): loadPools (kategorierna), poolAvailable (pris eller varför det inte går) och getAvailablePools (lediga platser
// med koordinater, samma som bokningens karta). Varje sökning sparas tio minuter i cms/storage/sok/, kategorierna en timme.
// Boka öppnar bokningen med datum, gäster och kategori ifyllda (dr_boka_url(), 2026-12-04); platsen väljs där.
declare(strict_types=1);

const DR_SOK_BAS = 'https://boka.dragso.se';
const DR_SOK_CACHE = __DIR__ . '/../cms/storage/sok';
// Områdeskartan (assets/img/omradeskarta.jpg, från bokningens /api/map/getMap): hörnens koordinater.
const DR_SOK_KARTA = ['s' => 56.173683, 'w' => 15.562047, 'n' => 56.178173, 'e' => 15.574606];
const DR_SOK_DOLDA = ['KONF'];   // testkategori i bokningen

function dr_sok_cache(string $name, int $ttl, callable $fetch): ?array {
  $file = DR_SOK_CACHE . "/$name.json";
  if (is_file($file) && time() - filemtime($file) < $ttl) return json_decode((string)file_get_contents($file), true);
  $data = $fetch();
  if ($data !== null) {
    if (!is_dir(DR_SOK_CACHE)) @mkdir(DR_SOK_CACHE, 0775, true);
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE)) !== false) @rename($tmp, $file);
  }
  return $data;
}

// Hämtar flera adresser samtidigt. Svar: [nyckel => avkodad JSON eller null].
function dr_sok_hamta(array $urls): array {
  $out = array_fill_keys(array_keys($urls), null);
  if (!function_exists('curl_multi_init')) {
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    foreach ($urls as $k => $u) { $r = @file_get_contents($u, false, $ctx); $out[$k] = is_string($r) ? json_decode($r, true) : null; }
    return $out;
  }
  $mh = curl_multi_init(); $hs = [];
  foreach ($urls as $k => $u) {
    $h = curl_init($u);
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    // Lokalt på Windows saknar PHP:s curl en egen certifikatlista; då används systemets.
    if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($h, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    curl_multi_add_handle($mh, $h); $hs[$k] = $h;
  }
  do { $st = curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 1); } while ($running && $st === CURLM_OK);
  foreach ($hs as $k => $h) {
    $r = curl_multi_getcontent($h);
    $out[$k] = is_string($r) && curl_getinfo($h, CURLINFO_HTTP_CODE) === 200 ? json_decode($r, true) : null;
    curl_multi_remove_handle($mh, $h);
  }
  curl_multi_close($mh);
  return $out;
}

// Kategorierna: [{id, title, sub, type (camping|stuga|rum), beds, extraBeds, fee, page}].
function dr_sok_pooler(): ?array {
  return dr_sok_cache('pooler', 3600, function () {
    $r = dr_sok_hamta(['p' => DR_SOK_BAS . '/api/pool/loadPools'])['p'];
    if (!is_array($r['pools'] ?? null)) return null;
    require_once __DIR__ . '/lediga.php';
    $pages = array_flip(DR_LEDIGA_POOLER);
    $out = [];
    foreach ($r['pools'] as $p) {
      $id = (string)($p['poolId'] ?? '');
      if ($id === '' || in_array($id, DR_SOK_DOLDA, true)) continue;
      $cat = (int)($p['poolCategory'] ?? 0);
      $out[] = [
        'id' => $id, 'title' => trim((string)preg_replace('/\s+/', ' ', (string)$p['title'])),
        'sub' => trim((string)preg_replace('/\s+/', ' ', (string)($p['subtitle'] ?? ''))),
        'type' => $id === 'VHEM' ? 'rum' : (in_array($cat, [1, 2, 3], true) ? 'camping' : 'stuga'),
        'beds' => (int)($p['beds'] ?? 0), 'extraBeds' => (int)($p['extraBeds'] ?? 0),
        'fee' => (int)($p['objectNumberFee'] ?? 0), 'page' => $pages[$id] ?? null,
      ];
    }
    // Samma namn två gånger (Skärgårdsbyn 4 och 3 bäddar): lägg till bäddarna.
    $count = array_count_values(array_column($out, 'title'));
    foreach ($out as &$p) if ($count[$p['title']] > 1) $p['title'] .= ", {$p['beds']} bäddar";
    unset($p);
    return $out;
  });
}

// En sökning: alla kategorier med pris (eller orsak) och lediga platser på kartan (x, y i procent).
function dr_sok(string $arrival, string $departure, int $adults, int $childs): ?array {
  $pools = dr_sok_pooler();
  if ($pools === null) return null;
  $q = ['arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'childs' => $childs];
  return dr_sok_cache('s-' . md5(json_encode($q)), 600, function () use ($pools, $q) {
    $urls = [];
    foreach ($pools as $p) {
      $qs = http_build_query(['poolId' => $p['id']] + $q);
      $urls["a|{$p['id']}"] = DR_SOK_BAS . "/api/pool/poolAvailable?$qs";
      $urls["m|{$p['id']}"] = DR_SOK_BAS . "/api/map/getAvailablePools?$qs";
    }
    $r = dr_sok_hamta($urls);
    $k = DR_SOK_KARTA; $fail = 0;
    foreach ($pools as &$p) {
      $a = $r["a|{$p['id']}"]; $m = $r["m|{$p['id']}"];
      if (!is_array($a)) $fail++;
      $ok = ($a['status'] ?? '') === 'OK';
      $p['price'] = $ok ? (int)round((float)($a['newPrice'] ?? $a['price'] ?? 0)) : null;
      $p['reason'] = $ok ? null : (trim((string)($a['reason'] ?? '')) ?: null);
      $p['objects'] = [];
      if ($ok) foreach ((array)($m['objectList'] ?? []) as $o) {
        $lat = (float)($o['lat'] ?? 0); $lng = (float)($o['lng'] ?? 0);
        $x = ($lng - $k['w']) / ($k['e'] - $k['w']) * 100; $y = ($k['n'] - $lat) / ($k['n'] - $k['s']) * 100;
        if ($x < 0 || $x > 100 || $y < 0 || $y > 100) continue;
        $p['objects'][] = ['n' => (string)$o['objectNumber'], 'x' => round($x, 2), 'y' => round($y, 2)];
      }
    }
    unset($p);
    return $fail === count($pools) ? null : ['q' => $q, 'pools' => $pools];
  });
}
