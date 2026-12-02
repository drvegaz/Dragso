<?php
// Lägger in "Mer om …"-avsnitten (tools/mer.json) i innehållet som pages.<sida>.more, och bygger site.js.
//   php tools/mer-in.php <in-mapp> <ut-mapp> [sida,sida]   (in: site.json, t.ex. hämtad från servern)
// Bara svenska. Sidor som redan har more rörs inte (redaktören kan ha ändrat dem), utom de som anges sist.
declare(strict_types=1);
[$_, $in, $out, $replace] = $argv + [null, null, null, ''];
$replace = array_filter(explode(',', (string)$replace));
if (!$in || !$out) exit("php tools/mer-in.php <in-mapp> <ut-mapp>\n");
$mer = json_decode(file_get_contents(__DIR__ . '/mer.json'), true, 512, JSON_THROW_ON_ERROR);
$site = json_decode(file_get_contents("$in/site.json"), true, 512, JSON_THROW_ON_ERROR);
$n = 0;
foreach ($mer as $page => $more) {
  if (str_starts_with($page, '_')) continue;
  if (!isset($site['pages'][$page])) { echo "saknas i site.json: $page\n"; continue; }
  if (isset($site['pages'][$page]['more']) && !in_array($page, $replace, true)) continue;
  $site['pages'][$page]['more'] = $more;
  $n++;
}
file_put_contents("$out/site.json", json_encode($site, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
file_put_contents("$out/site.js", "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\u0040', json_encode($site, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n");
echo "site.json: $n sidor fick more\n";
