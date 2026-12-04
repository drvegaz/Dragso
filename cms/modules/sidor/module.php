<?php
// Modulen "sidor" (1.28): redaktören skapar och tar bort sidor i CMS:et, utan att någon behöver lägga till en fil.
// En ny sida får en mall (config 'templates', se modulen block), ett namn (rubriken) och en adress, och börjar med
// mallens avsnitt (templates.<mall>.start). Innehållet ligger i site.json → pages.<adress> = { template, title,
// summary, sections }, och listan över skapade sidor i site.json → sidor [{ namn, mall }].
//
// Efter varje publicering skrivs data/sidor.json ([{ namn, mall, titel }]); config() läser den och lägger till sidorna
// i pages, page_content och block_lists (lib.php, config_with_data_pages). Webbplatsen ritar sidan med sin mall:
// en adress som saknar egen fil skickas dit (t.ex. RewriteCond !-f i .htaccess), och den visar 404 om namnet inte
// finns i data/sidor.json.
//
// Inställningar i config.php:
//   'templates'      mallarna (krävs): ['upplevelse' => ['name' => 'Upplevelse', 'about' => 'kort beskrivning',
//                    'blocks' => [...], 'start' => [...], 'fields' => ['lead' => '', 'image' => '', …]], …]
//   'sidor_grupper'  (valfri) sökvägen till sidfotens grupper, t.ex. 'footer.groups': [{ title, items: [{ page }] }].
//                    Då väljer redaktören en grupp, och sidan läggs sist i den (och tas bort därifrån med sidan).
//   'sidor_upptagna' (valfri) adresser som inte får användas, utöver filer och mappar som finns och kärnans egna.

const SIDOR_MAX = 100;
const SIDOR_UPPTAGNA = ['cms', 'api', 'assets', 'data', 'uploads', 'includes', 'tools', 'design', 'index', 'en', 'de', 'sv',
  'admin', 'sitemap', 'robots', 'favicon', 'mall', 'sok'];

function sidor_lista(array $site): array {
  return array_values(array_filter((array)($site['sidor'] ?? []), fn($x) => is_array($x) && is_string($x['namn'] ?? null)));
}

// Skriver data/sidor.json så att config() känner till sidorna (efter varje publicering, också Ångra i historiken).
function sidor_skriv_fil(array $site): void {
  $out = [];
  foreach (sidor_lista($site) as $x) {
    $n = $x['namn'];
    $out[] = ['namn' => $n, 'mall' => (string)($x['mall'] ?? ''), 'titel' => (string)($site['pages'][$n]['title'] ?? $n)];
  }
  $json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  if (!is_file(DATA_PAGES_FILE) || file_get_contents(DATA_PAGES_FILE) !== $json) atomic_write(DATA_PAGES_FILE, $json);
}

// Adressen av ett namn: små bokstäver, å/ä → a, ö → o, bindestreck.
function sidor_adress(string $t): string {
  $t = mb_strtolower($t);
  $t = strtr($t, ['å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e', 'ü' => 'u']);
  return trim(substr(trim((string)preg_replace('/[^a-z0-9]+/', '-', $t), '-'), 0, 60), '-');
}

// Varför adressen inte går att använda, eller null.
function sidor_upptagen(string $n, array $site): ?string {
  if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $n) || strlen($n) < 2 || strlen($n) > 60)
    return 'Adressen får bara ha små bokstäver a–z, siffror och bindestreck (2–60 tecken).';
  if (in_array($n, array_merge(SIDOR_UPPTAGNA, config()['sidor_upptagna'] ?? []), true)
    || is_file(ROOT . "/$n.php") || is_file(ROOT . "/$n.html") || is_dir(ROOT . "/$n")
    || isset(config()['pages']["$n.php"]) || isset(config()['pages']["$n.html"]) || isset($site['pages'][$n]))
    return "Adressen /$n används redan. Välj en annan.";
  return null;
}

// Grupperna i sidfoten (config 'sidor_grupper'): [index => rubrik].
function sidor_grupper(array $site): array {
  $path = config()['sidor_grupper'] ?? '';
  if (!$path) return [];
  $v = $site;
  foreach (explode('.', $path) as $k) $v = is_array($v) ? ($v[$k] ?? null) : null;
  $out = [];
  foreach (is_array($v) ? $v : [] as $i => $g) if (is_array($g)) $out[$i] = (string)($g['title'] ?? 'Grupp ' . ($i + 1));
  return $out;
}
function &sidor_grupp_lista(array &$site) {
  $ref = &$site;
  foreach (explode('.', config()['sidor_grupper']) as $k) { if (!isset($ref[$k]) || !is_array($ref[$k])) $ref[$k] = []; $ref = &$ref[$k]; }
  return $ref;
}

function sidor_mallar(): array {
  $out = [];
  foreach (config()['templates'] ?? [] as $k => $t) if (preg_match('/^[a-z0-9-]+$/', (string)$k)) $out[$k] = ['name' => (string)($t['name'] ?? $k), 'about' => (string)($t['about'] ?? '')];
  return $out;
}

// Svaret till modulsidan.
function sidor_svar(array $site): array {
  $list = [];
  foreach (sidor_lista($site) as $x) {
    $n = $x['namn'];
    $grupp = null;
    foreach (sidor_grupper($site) as $gi => $gt) {
      $v = $site; foreach (explode('.', config()['sidor_grupper']) as $k) $v = $v[$k] ?? [];
      foreach ((array)($v[$gi]['items'] ?? []) as $it) if (($it['page'] ?? '') === $n) $grupp = $gt;
    }
    $list[] = ['namn' => $n, 'mall' => (string)($x['mall'] ?? ''), 'titel' => (string)($site['pages'][$n]['title'] ?? $n), 'grupp' => $grupp];
  }
  return ['list' => $list, 'mallar' => (object)sidor_mallar(), 'grupper' => (object)sidor_grupper($site), 'base' => sha1(json_encode($site['sidor'] ?? []))];
}

// Innehållet med en ny sida (rubrik, mallens fält och startavsnitt; sist i sidfotsgruppen $grupp). Kastar
// InvalidArgumentException med ett meddelande till redaktören.
function sidor_skapa_i(array $site, string $n, string $titel, string $mall, $grupp = null): array {
  $titel = trim((string)preg_replace('/\s+/u', ' ', $titel));
  if ($titel === '' || mb_strlen($titel) > 120 || preg_match('/[\x00-\x1F\x7F<>]/', $titel)) throw new InvalidArgumentException('Skriv sidans namn (högst 120 tecken).');
  if (!isset(sidor_mallar()[$mall])) throw new InvalidArgumentException('Välj en mall.');
  if ($fel = sidor_upptagen($n, $site)) throw new InvalidArgumentException($fel);
  if (count(sidor_lista($site)) >= SIDOR_MAX) throw new InvalidArgumentException('Max ' . SIDOR_MAX . ' sidor.');
  $start = [];
  foreach ((array)(config()['templates'][$mall]['start'] ?? []) as $b) if (is_array($b)) $start[] = ['id' => substr(bin2hex(random_bytes(5)), 0, 8)] + $b;
  try { validate_blocks($start, ['pages', $n, 'sections']); }
  catch (InvalidArgumentException $e) { throw new InvalidArgumentException('Mallens första avsnitt är felaktiga (' . $e->getMessage() . '). Hör av dig till den som byggt webbplatsen.'); }
  // fields = fälten sidan börjar med utöver rubriken (t.ex. lead, image, price, gallery), så att redaktören kan fylla
  // i dem på sidan: redigeringsläget ändrar bara fält som finns.
  $site['pages'][$n] = ['template' => $mall, 'title' => $titel, 'summary' => '']
    + array_diff_key((array)(config()['templates'][$mall]['fields'] ?? []), array_flip(['template', 'title', 'sections']))
    + ['sections' => $start];
  $site['sidor'] = [...sidor_lista($site), ['namn' => $n, 'mall' => $mall]];
  if ($grupp !== null && $grupp !== '' && isset(sidor_grupper($site)[(int)$grupp])) {
    $grupper = &sidor_grupp_lista($site);
    $grupper[(int)$grupp]['items'][] = ['page' => $n];
    unset($grupper);
  }
  return $site;
}

// Innehållet utan sidan $n (bara sidor som skapats här), också borta ur sidfotens grupper.
function sidor_ta_bort_i(array $site, string $n): array {
  if (!in_array($n, array_column(sidor_lista($site), 'namn'), true)) throw new InvalidArgumentException('Sidan finns inte (eller är inte skapad här).');
  unset($site['pages'][$n]);
  $site['sidor'] = array_values(array_filter(sidor_lista($site), fn($x) => $x['namn'] !== $n));
  if (config()['sidor_grupper'] ?? '') {
    $grupper = &sidor_grupp_lista($site);
    foreach ($grupper as &$gr) if (isset($gr['items']) && is_array($gr['items']))
      $gr['items'] = array_values(array_filter($gr['items'], fn($it) => ($it['page'] ?? '') !== $n));
    unset($gr, $grupper);
  }
  return $site;
}

return [
  'title' => 'Sidor',
  'page' => __DIR__ . '/page.php',
  'after_save' => function (array $site): void { sidor_skriv_fil($site); },
  'api' => function (string $action): void {
    if ($action === 'sidor') json_out(sidor_svar(load_site()['site']));
    if ($action === 'sidor_adress') {
      $in = json_in();
      $n = sidor_adress((string)($in['titel'] ?? ''));
      json_out(['adress' => $n, 'fel' => $n === '' ? null : sidor_upptagen($n, load_site()['site'])]);
    }
    if ($action === 'sidor_skapa' || $action === 'sidor_ta_bort') {
      require_write();
      $in = json_in();
      $svar = with_site_lock(function () use ($in, $action) {
        $site = load_site()['site'];
        if (($in['base'] ?? '') !== sha1(json_encode($site['sidor'] ?? [])))
          json_out(['error' => 'Någon annan har ändrat sidorna sedan du öppnade den här sidan. Ladda om och försök igen.'], 409);
        $n = (string)($in['namn'] ?? '');
        try {
          $site = $action === 'sidor_skapa'
            ? sidor_skapa_i($site, $n, (string)($in['titel'] ?? ''), (string)($in['mall'] ?? ''), $in['grupp'] ?? null)
            : sidor_ta_bort_i($site, $n);
        } catch (InvalidArgumentException $e) { json_out(['error' => $e->getMessage()], 422); }
        backup_current(current_user());
        write_site($site);
        return sidor_svar($site);
      });
      json_out($svar);
    }
  },
];
