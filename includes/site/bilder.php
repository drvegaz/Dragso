<?php
// Bilder: srcset för mindre versioner, dr_img() och vilken bild som visas överst på en sida. Laddas av includes/site.php.

// Mindre versioner av bilderna i assets/img (tools/bildstorlekar.py): assets/storlek/<sökväg>-<bredd>.webp.
const DR_IMG_WIDTHS = [480, 960, 1600];

// srcset för en bild i assets/img, om de mindre versionerna finns, och för bilder som laddats upp i CMS:et
// (cms_srcset, cms-core 1.18). Originalet är största steget. Tom sträng för andra bilder. Också i redigeringsläget
// (2026-12-07): byts bilden där tar server-sync.js bort srcset, så redigeringsläget behöver inte ladda originalen.
function dr_srcset(string $src): string {
  static $w = [];
  $src = ltrim($src, '/');
  if (str_starts_with($src, 'uploads/cms/')) return cms_srcset($src);
  if (!str_starts_with($src, 'assets/img/')) return '';
  $base = dirname(__DIR__, 2);
  $stem = 'assets/storlek/' . preg_replace('/\.[a-z]+$/i', '', substr($src, strlen('assets/img/')));
  $set = [];
  foreach (DR_IMG_WIDTHS as $x) if (is_file("$base/$stem-$x.webp")) $set[] = "/$stem-$x.webp {$x}w";
  if (!$set) return '';
  $w[$src] ??= (int)(@getimagesize("$base/$src")[0] ?? 0);
  if ($w[$src] > 0) $set[] = '/' . $src . ' ' . $w[$src] . 'w';
  return implode(', ', $set);
}

// Bild med utbytbar källa och bildbeskrivning. $path = sökvägen till bilden; beskrivningen ligger i <sökväg>Alt.
// $sizes = hur bred bilden visas (för srcset), t.ex. "(max-width: 700px) 50vw, 320px" för en liten ruta.
function dr_img(string $path, string $attrs = '', bool $lazy = true, string $sizes = '100vw'): string {
  $src = (string)(dr_get($path) ?? '');
  $alt = (string)(dr_get($path . 'Alt') ?? '');
  $set = dr_srcset($src);
  return '<img src="/' . h(ltrim($src, '/')) . '"' . ($set !== '' ? ' srcset="' . h($set) . '" sizes="' . h($sizes) . '"' : '')
    . ' alt="' . h($alt) . '"' . ($lazy ? ' loading="lazy"' : '')
    . ' data-cms-img="' . h($path) . '" data-cms-alt="' . h($path . 'Alt') . '"' . $attrs . '>';
}

// Som dr_img(), men bilden (och beskrivningen) hämtas från $fromPath medan redigeringsläget byter bilden på $path.
// Används när ett fält saknar egen bild och en annan sidas bild visas i stället (korten på Boende, 2026-12-02).
function dr_img_from(string $path, string $fromPath, string $attrs = '', bool $lazy = true, string $sizes = '100vw'): string {
  $src = (string)(dr_get($fromPath) ?? '');
  $alt = (string)(dr_get($fromPath . 'Alt') ?? '');
  $set = dr_srcset($src);
  return '<img src="/' . h(ltrim($src, '/')) . '"' . ($set !== '' ? ' srcset="' . h($set) . '" sizes="' . h($sizes) . '"' : '')
    . ' alt="' . h($alt) . '"' . ($lazy ? ' loading="lazy"' : '')
    . ' data-cms-img="' . h($path) . '" data-cms-alt="' . h($path . 'Alt') . '"'
    // Reservbilden: visas igen i redigeringsläget om bytet ångras (fältet blir tomt), server-sync.js i cms-core 1.19.2.
    . ' data-cms-img-fallback="/' . h(ltrim($src, '/')) . '" data-cms-alt-fallback="' . h($alt) . '"' . $attrs . '>';
}

// Bilden högst upp på en sida: pages.<sida>.image, annars första bilden i galleriet (samma val som includes/cabin.php).
// $used = bilder som redan visas (dr_img_key): då väljs nästa bild ur galleriet, så att två kort inte får samma foto
// (Skärgårdsbyn 4 och 3 har samma första bild, i två olika mappar). Finns ingen annan blir det den första ändå.
function dr_page_image_path(string $page, array $used = []): ?string {
  if ($page === '') return null;
  $paths = [];
  if ((string)(dr_get("pages.$page.image") ?? '') !== '') $paths[] = "pages.$page.image";
  foreach ((array)(dr_get("pages.$page.gallery") ?? []) as $i => $g) if ((string)($g['image'] ?? '') !== '') $paths[] = "pages.$page.gallery.$i.image";
  foreach ($paths as $path) if (!in_array(dr_img_key((string)dr_get($path)), $used, true)) return $path;
  return $paths[0] ?? null;
}

// Vad en bild är, för att se om två bilder är samma: filens innehåll om filen finns här, annars adressen.
function dr_img_key(string $src): string {
  $f = __DIR__ . '/../../' . ltrim($src, '/');
  return is_file($f) ? 'md5:' . md5_file($f) : $src;
}
