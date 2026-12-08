<?php
// Områdeskartan för sidorna (omradeskarta.php, lediga-platser.php, karta-labb.php): bilden, punkterna och platsnumren.
// Andreas ändrar dem i CMS:et (modulen karta, cms/site/modules/karta) och de ligger då i innehållet under "karta",
// med punkternas namn och text översatta som allt annat. Saknas "karta" i innehållet används filerna
// includes/karta-lager.php och includes/platser.json, där de låg innan modulen fanns.

function dr_karta(): array {
  static $k = null;
  if ($k !== null) return $k;
  $lang = cms_lang();
  $L = require __DIR__ . '/karta-lager.php';
  $data = dr_get('karta');
  if (is_array($data)) {
    $bild = (string)$data['bild'];
    $punkter = $data['punkter'];
    $platser = [];
    foreach ($data['platser'] as $p) $platser[$p['nr']] = ['x' => $p['x'], 'y' => $p['y'], 'pool' => $p['pool']];
  } else {
    $bild = 'assets/img/omradeskarta.jpg';
    $punkter = [];
    foreach ($L['punkter'] as $pt) {
      [$namn, $text] = $pt[$lang] ?? $pt['en'];
      $punkter[] = $pt + ['anim' => null, 'vatten' => null, 'sida' => null, 'namn' => $namn, 'text' => $text];
    }
    $platser = json_decode((string)file_get_contents(__DIR__ . '/platser.json'), true) ?: [];
  }
  $size = @getimagesize(__DIR__ . '/../' . $bild) ?: [2400, 1694];
  $ut = [];
  foreach ($punkter as $pt) {
    $ut[] = ['id' => $pt['id'], 'x' => $pt['x'], 'y' => $pt['y'], 'lager' => $pt['lager'], 'ikon' => $pt['ikon'],
      'anim' => $pt['anim'] ?? null, 'vatten' => $pt['vatten'] ?? null, 'namn' => $pt['namn'], 'text' => $pt['text'],
      'href' => !empty($pt['sida']) ? dr_url($pt['sida']) : null];
  }
  // ?v= (filens ändringstid): en ny kartbild syns direkt, utan att webbläsaren visar den gamla ur sin cache.
  return $k = ['bild' => '/' . ltrim($bild, '/') . '?v=' . (int)@filemtime(__DIR__ . '/../' . ltrim($bild, '/')), 'w' => $size[0], 'h' => $size[1], 'punkter' => $ut, 'platser' => $platser,
    'flikar' => $L['flikar'], 'texter' => $L['texter'][$lang] ?? $L['texter']['en']];
}

// Platsernas typ per bokningskategori (pool): typ (plats, talt, stuga, rum), zon och namn, och för stugor och rum sidan.
// $T = språkets texter i includes/karta-sprak.php. Används av omradeskarta.php och 3D-kartan (includes/karta3d.php).
function dr_karta_pooler(array $T): array {
  require_once __DIR__ . '/lediga.php';
  $zonPool = ['ELGRÖN' => 'gron', 'ELBLÅ' => 'bla', 'HUSBIL' => 'bla', 'ELLILA' => 'lila', 'HUSBILLI' => 'lila', 'LITENT' => 'orange'];
  $pooler = [];
  foreach ($zonPool as $id => $z) $pooler[$id] = ['typ' => 'plats', 'zon' => $z, 'namn' => $T['zoner'][$z]];
  $pooler['LITENT']['typ'] = 'talt';
  $pooler['STORTÄLT'] = ['typ' => 'talt', 'zon' => 'lila', 'namn' => $T['plats']['talt']];
  foreach (DR_LEDIGA_POOLER as $sida => $pool) $pooler[$pool] = ['typ' => $pool === 'VHEM' ? 'rum' : 'stuga', 'zon' => 'falu', 'namn' => dr_t("pages.$sida.title"), 'href' => dr_url($sida)];
  return $pooler;
}
