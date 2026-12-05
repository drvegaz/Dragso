<?php
// Tar bort pages.hitta-hit.arrival.rows (in- och utcheckningstiderna som text) i sv, en, de och översättningarna.
// Tiderna läses nu ur modulen Öppettider (dr_hours_in_ut(), Mattias 2026-12-05). Kan köras flera gånger.
//
//   php tools/arkiv/hitta-hit-tider-bort.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/hitta-hit-tider-bort.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

foreach (['sv' => 'site', 'en' => 'site.en', 'de' => 'site.de'] as $lang => $fil) {
  if (!is_file("$in/$fil.json")) continue;
  $site = $read("$in/$fil.json");
  $fanns = isset($site['pages']['hitta-hit']['arrival']['rows']);
  unset($site['pages']['hitta-hit']['arrival']['rows']);
  file_put_contents("$out/$fil.json", $enc($site));
  file_put_contents("$out/$fil.js", $js($site, $lang === 'sv' ? '' : 'window.SITE_LANG = ' . json_encode($lang) . ";\n"));
  $bort = 0;
  if ($lang !== 'sv' && is_file("$inI18n/$lang.json")) {
    $store = $read("$inI18n/$lang.json");
    foreach (array_keys($store) as $k) if (str_starts_with($k, 'pages.hitta-hit.arrival.rows.')) { unset($store[$k]); $bort++; }
    file_put_contents("$outI18n/$lang.json", $enc($store));
  }
  echo "$lang: " . ($fanns ? 'borttagen' : 'fanns inte') . ", $bort översättningar\n";
}
