<?php
// /sitemap.xml (via .htaccess): alla sidor i 'pages' (cms/site/config.php) på alla språk som visas,
// med hreflang-länkar mellan språken. Uppdateras av sig själv när ett språk visas eller döljs.
declare(strict_types=1);
require __DIR__ . '/cms/modules/sprak/lang.php';
header('Content-Type: application/xml; charset=utf-8');
$base = rtrim(config()['site_url'], '/');
$langs = cms_languages_all();
require __DIR__ . '/includes/site.php';
$pages = array_diff(array_map(fn($f) => $f === 'index.php' ? '' : basename($f, '.php'), array_keys(config()['pages'])), DR_HIDDEN_PAGES, array_merge(...array_values(DR_GRUPPER)), array_keys(DR_SAMLAD));   // samlade på /grupper och andra sidor
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";
foreach ($pages as $page) {
  $path = dr_sidor()[$page]['path'] ?? $page;   // flyttade sidor har kvar sin gamla adress
  $sl = in_array($page, DR_UTAN_HUVUDSPRAK, true) ? array_values(array_filter($langs, fn($l) => $l['code'] !== cms_main_lang())) : $langs;
  foreach ($sl as $l) {
    echo '  <url><loc>' . h($base . cms_url($path, $l['code'])) . "</loc>\n";
    if (count($sl) > 1) foreach ($sl as $a)
      echo '    <xhtml:link rel="alternate" hreflang="' . h($a['code']) . '" href="' . h($base . cms_url($path, $a['code'])) . "\"/>\n";
    echo "  </url>\n";
  }
}
echo "</urlset>\n";
