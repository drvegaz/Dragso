<?php
// Högtiderna i menyn (modulen hogtider) och texten när en högtids sida inte gäller nu. Laddas av includes/site.php.

// Högtider i menyn (modulen hogtider, cms-core 1.22): jul, påsk, Halloweek … under sin period varje år. Andreas
// ställer in dem i CMS:et (Mer → Högtider); reglerna ligger i cms/modules/hogtider/visas.php. Saknas "hogtider" i
// innehållet (före flytten) gäller DR_HOGTIDER, som är det som stod här förut. ?hogtid=<id> visar en högtid i menyn
// när som helst, för att se hur det ser ut (?jul och ?halloweek som förut).
require_once __DIR__ . '/../../cms/modules/hogtider/visas.php';
const DR_HOGTIDER = [
  ['id' => 'jul', 'namn' => 'Jul & nyår', 'ikon' => '🎄', 'sida' => 'jul-nyar', 'url' => '', 'typ' => 'datum', 'from' => '11-01', 'to' => '12-31', 'fore' => 0, 'efter' => 0, 'aktiv' => true],
  ['id' => 'halloweek', 'namn' => 'Halloweek', 'ikon' => '🎃', 'sida' => '', 'url' => 'https://halloweek.se/', 'typ' => 'datum', 'from' => '09-01', 'to' => '11-07', 'fore' => 0, 'efter' => 0, 'aktiv' => true],
];
function dr_hogtider_site(): array {
  $site = dr_site();
  return isset($site['hogtider']) ? $site : ['hogtider' => DR_HOGTIDER];
}

// Högtiderna i menyn just nu: [['id', 'namn', 'ikon', 'href', 'extern', 'sida']].
function dr_hogtider_meny(): array {
  $site = dr_hogtider_site();
  $visa = array_filter([$_GET['hogtid'] ?? null, isset($_GET['jul']) ? 'jul' : null, isset($_GET['halloweek']) ? 'halloweek' : null]);
  $nu = array_column(hogtider_nu($site, date('Y-m-d')), 'id');
  $ut = [];
  foreach (array_values($site['hogtider']) as $i => $h) {
    if (!is_array($h) || (!in_array($h['id'], $nu, true) && !in_array($h['id'], $visa, true))) continue;
    // Namnet ändras på sidan Högtider i CMS:et, inte i menyn (därför inget data-cms).
    $ut[] = ['id' => $h['id'], 'namn' => (string)$h['namn'],
      'ikon' => (string)$h['ikon'], 'href' => $h['url'] !== '' ? $h['url'] : dr_url($h['sida']), 'extern' => $h['url'] !== '', 'sida' => $h['sida']];
  }
  return $ut;
}

// Sidan hör till en högtid som inte gäller nu: texten "… Välkommen tillbaka 1 november!" på sidans språk, annars null.
function dr_hogtid_utanfor(string $page): ?string {
  $site = dr_hogtider_site();
  $x = hogtid_for_sida($site, $page);
  if (!$x || hogtid_galler($x['hogtid'], date('Y-m-d'))) return null;
  $n = hogtid_nasta($x['hogtid'], date('Y-m-d'));
  if (!$n) return null;
  $man = dr_hours_sprak()['man'];
  $t = strtotime($n[0]);
  $datum = date('j', $t) . (cms_lang() === 'de' ? '. ' : ' ') . $man[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
  $mall = ['sv' => '{namn} är slut för den här gången. Välkommen tillbaka {datum}!',
    'en' => "That's it for {namn} this time. Welcome back on {datum}!",
    'de' => "Das war's mit {namn} für dieses Mal. Willkommen zurück am {datum}!"];
  return strtr($mall[cms_lang()] ?? $mall['en'], ['{namn}' => (string)$x['hogtid']['namn'], '{datum}' => $datum]);
}
