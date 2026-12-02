<?php
// Lägger in de flyttade sidorna (tools/sidor-import.json från hamta-sidor.py) i innehållet, och bygger site.js.
//   php tools/sidor-in.php <in-mapp> <ut-mapp> [sida,sida]   (in: site.json och site.en.json, t.ex. hämtade från servern)
// Sidor som anges sist ersätts (t.ex. efter en förbättrad import), bara om ingen har ändrat dem i CMS:et än.
// Sidor som redan finns i site.json rörs inte (redaktören kan ha ändrat dem). Engelska sidan får den svenska texten
// tills den är översatt (modulen sprak), så att /en/… fungerar.
declare(strict_types=1);
[$_, $in, $out, $replace] = $argv + [null, null, null, ''];
$replace = array_filter(explode(',', (string)$replace));
if (!$in || !$out) exit("php tools/sidor-in.php <in-mapp> <ut-mapp>\n");
$import = json_decode(file_get_contents(__DIR__ . '/sidor-import.json'), true, 512, JSON_THROW_ON_ERROR);
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
foreach (['site.json' => '', 'site.en.json' => "window.SITE_LANG = \"en\";\n"] as $f => $extra) {
  if (!is_file("$in/$f")) continue;
  $site = json_decode(file_get_contents("$in/$f"), true, 512, JSON_THROW_ON_ERROR);
  $added = 0;
  foreach ($import as $name => $d) {
    if (isset($site['pages'][$name]) && !in_array($name, $replace, true)) continue;
    $site['pages'][$name] = $d['page'];
    $added++;
  }
  file_put_contents("$out/$f", $enc($site));
  file_put_contents("$out/" . preg_replace('/\.json$/', '.js', $f), $js($site, $extra));
  echo "$f: $added sidor tillagda\n";
}
