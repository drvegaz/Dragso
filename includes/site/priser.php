<?php
// Priser: "från"-priser, spann för zonerna och korten. Laddas av includes/site.php.

// "från 700 kr" på sidans språk (ui.priceFrom med {pris}). Tusental som språket skriver dem: 2 000, 2,000, 2.000.
// $path = priset i innehållet (t.ex. "pages.orlogsbyn.price"): då blir siffran redigerbar i redigeringsläget.
// (Under redigeringen visas siffran utan mellanrum, t.ex. 2000; efter publicering som vanligt.)
// Pris från–till (zonerna och tältplatserna, Andreas 2026-12-05: inga "från"-priser, utan spannet för säsongen).
// Mallen ui.priceRange med {fran} och {till}; siffrorna går att ändra i redigeringsläget.
function dr_price_range(int $fran, int $till, string $pathFran, string $pathTill): string {
  $sep = ['en' => ',', 'de' => '.', 'da' => '.', 'nl' => '.', 'it' => '.', 'es' => '.'][cms_lang()] ?? "\u{00A0}";
  $num = fn(int $n, string $path) => '<span class="price-num"' . dr_attr($path) . '>' . h(number_format($n, 0, ',', $sep)) . '</span>';
  $delar = preg_split('/(\{fran\}|\{till\})/', (string)dr_get('ui.priceRange'), -1, PREG_SPLIT_DELIM_CAPTURE);
  return implode('', array_map(fn($d) => $d === '{fran}' ? $num($fran, $pathFran) : ($d === '{till}' ? $num($till, $pathTill) : h($d)), $delar));
}
// Priset för en zon eller tältplatserna: spannet om båda priserna finns (eller i redigeringsläget, så att de går att fylla i),
// annars "se pris i bokningen".
function dr_zon_pris(array $z, string $path): string {
  $fran = (int)($z['price'] ?? 0); $till = (int)($z['priceTo'] ?? 0);
  if (($fran > 0 && $till > 0) || isset($_GET['edit'])) return dr_price_range($fran, $till, "$path.price", "$path.priceTo");
  return dr_t('ui.priceInBooking');
}
// Priset på ett kort för en sida: 0 för stugorna och rummet (Andreas 2026-12-05: inga "från"-priser på stugorna; gästen ser
// priset för sina datum i kalendern och bokningen), annars pages.<sida>.price.
function dr_kortpris(string $page): int {
  require_once __DIR__ . '/../lediga.php';
  return isset(DR_LEDIGA_POOLER[$page]) ? 0 : (int)(dr_get("pages.$page.price") ?? 0);
}

function dr_price(int $price, string $path = ''): string {
  $sep = ['en' => ',', 'de' => '.', 'da' => '.', 'nl' => '.', 'it' => '.', 'es' => '.'][cms_lang()] ?? "\u{00A0}";
  $num = number_format($price, 0, ',', $sep);
  $tpl = (string)dr_get('ui.priceFrom');
  if ($path === '') return h(str_replace('{pris}', $num, $tpl));
  [$before, $after] = array_pad(explode('{pris}', $tpl, 2), 2, '');
  return h($before) . '<span class="price-num"' . dr_attr($path) . '>' . h($num) . '</span>' . h($after);
}
