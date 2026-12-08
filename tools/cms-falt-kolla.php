<?php
// Kontrollerar att allt som går att klicka på i redigeringsläget också går att spara (2026-12-08, efter att Andreas fick
// "Fältet pages.camping.zones.list.1.priceTo får inte ändras"). Två delar:
//  1. Hämtar varje sida i config 'pages' från den lokala servern (?edit), samlar alla data-cms-fält, ändrar värdet i en
//     kopia av innehållet och kör CMS:ets egen kontroll (validate_change). Fel = fältet är klickbart men går inte att spara,
//     oftast för att nyckeln saknas i editable_keys (lägg till den i båda config-filerna och i testsidans config.php).
//  2. Kör varje fri listas kontroll (block, uthyrning, utflykter …) på innehållet som det ligger. Fel = ingenting på den
//     sidan går att spara förrän innehållet är rättat.
//
//   php -S localhost:8766 router.php        (i ett annat fönster)
//   php tools/cms-falt-kolla.php [<site.json>]
// <site.json>: t.ex. en hämtad kopia av testsidans data/site.json (standard: lokala data/site.json). Bilder som bara finns
// på servern (uploads/cms/…) ger "Ogiltig bild" här; kontrollera dem på testsidan i stället.
declare(strict_types=1);
$rot = dirname(__DIR__);
chdir("$rot/cms");
require "$rot/cms/lib.php";
$site = isset($argv[1]) ? json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR) : load_site()['site'];
$bas = 'http://localhost:8766';

// 1. Fälten på sidorna
$falt = [];
foreach (array_keys(config()['pages']) as $fil) {
  if (!preg_match('/^([a-z0-9-]+)\.php$/', $fil, $m)) continue;
  $u = $m[1] === 'index' ? '/' : '/' . $m[1];
  $h = @file_get_contents("$bas$u?edit");
  if ($h === false) exit("Kan inte hämta $bas$u – kör php -S localhost:8766 router.php i projektmappen.\n");
  preg_match_all('/data-cms="([^"]+)"/', $h, $mm);
  foreach ($mm[1] as $p) $falt[html_entity_decode($p)][$u] = true;
}
$fel = [];
foreach ($falt as $path => $sidor) {
  $ks = array_map(fn($s) => ctype_digit($s) ? (int)$s : $s, explode('.', $path));
  $v = $site; $finns = true;
  foreach ($ks as $k) { if (!is_array($v) || !array_key_exists($k, $v)) { $finns = false; break; } $v = $v[$k]; }
  if (!$finns || is_array($v) || $v === null || is_bool($v)) continue;
  $ny = $site; $r = &$ny; foreach ($ks as $k) $r = &$r[$k]; $r = is_int($v) ? $v + 1 : ($v === '' ? 'x' : "$v x"); unset($r);
  try { validate_change($site, $ny); }
  catch (Throwable $e) { if (!str_contains($e->getMessage(), 'Ogiltig bild')) $fel[$e->getMessage()] = "$path  (" . implode(' ', array_keys($sidor)) . ')'; }
}
echo count($falt) . " fält på sidorna, " . count($fel) . " går inte att spara\n";
foreach ($fel as $msg => $var) echo "  $var\n    $msg\n";

// 2. De fria listorna som de ligger
$listfel = 0;
$walk = function ($node, array $path) use (&$walk, &$listfel) {
  foreach (free_lists() as $pattern => $validator) {
    if (!path_matches($path, $pattern)) continue;
    try { $validator($node, $path); }
    catch (Throwable $e) { if (!str_contains($e->getMessage(), 'Ogiltig bild')) { echo '  ' . implode('.', $path) . ': ' . $e->getMessage() . "\n"; $listfel++; } }
    return;
  }
  if (is_array($node)) foreach ($node as $k => $v) $walk($v, array_merge($path, [$k]));
};
echo "Listor som inte går att spara:\n";
$walk($site, []);
echo $listfel ? "$listfel listor med fel\n" : "  inga\n";
exit($fel || $listfel ? 1 : 0);
