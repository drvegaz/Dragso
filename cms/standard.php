<?php
// Standardvärden för nya fält (cms-core 1.13). En webbplats kan lägga cms/site/standard.json, med samma form som
// data/site.json. Fält som saknas i innehållet fylls i därifrån när det läses in, både i CMS:et (load_site) och på
// sidorna (cms_site i modulen sprak, eller webbplatsens egen inläsning via cms_with_defaults). Då kan nya fält läggas
// till i koden utan att någon ändrar det levande innehållet för hand, och de sparas i site.json första gången
// redaktören publicerar. Bara objekt fylls i, aldrig listor, och värden som redan finns ändras inte.
declare(strict_types=1);

function cms_defaults(): array {
  static $d = null;
  if ($d !== null) return $d;
  $f = __DIR__ . '/site/standard.json';
  $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
  if (!is_array($d)) { error_log('[cms] cms/site/standard.json är trasig och används inte.'); $d = []; }
  return $d;
}

function cms_with_defaults(array $site, ?array $defaults = null): array {
  foreach ($defaults ?? cms_defaults() as $k => $v) {
    if (!array_key_exists($k, $site)) $site[$k] = $v;
    elseif (is_array($v) && is_array($site[$k]) && $v && !array_is_list($v) && ($site[$k] === [] || !array_is_list($site[$k])))
      $site[$k] = cms_with_defaults($site[$k], $v);
  }
  return $site;
}
