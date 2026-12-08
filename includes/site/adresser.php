<?php
// Adresser och vägar: bokningen, sidornas adresser (dr_url), sammanslagna sidor, menyns avdelning och brödsmulorna. Laddas av includes/site.php.

// Bokningssystemet. Boka-knapparna går till sidan /boka (boka.php), som bäddar in det.
const DR_BOOKING_URL = 'https://boka.dragso.se/';

// Det gästen redan har valt följer med till bokningen (2026-12-04, Mattias): bokningen läser ?arrival, departure (Y-m-d),
// adults, children, poolid (kategori, t.ex. ÖRLOGSBY) och poolType (0 camping, 1 stugor, 3 rum, 4 övrigt), fyller i
// sökningen och söker direkt; med poolid visas bara den kategorin. Provat mot boka.dragso.se 2026-12-04.
// dr_boka_url() = sidan Boka med valet, dr_booking_src() = bokningens adress med valet från sidan Boka (bara giltiga värden).
function dr_boka_val(array $q): array {
  $ut = [];
  foreach (['arrival', 'departure'] as $k)
    if (isset($q[$k]) && is_string($q[$k]) && preg_match('/^\d{4}-\d\d-\d\d$/', $q[$k])) $ut[$k] = $q[$k];
  foreach (['adults' => [1, 9], 'children' => [0, 9], 'poolType' => [0, 4]] as $k => [$min, $max])
    if (isset($q[$k]) && is_scalar($q[$k]) && preg_match('/^\d$/', (string)$q[$k]) && (int)$q[$k] >= $min && (int)$q[$k] <= $max) $ut[$k] = (int)$q[$k];
  if (isset($q['poolid']) && is_string($q['poolid']) && preg_match('/^[\p{Lu}\d_-]{1,20}$/u', $q['poolid'])) $ut['poolid'] = $q['poolid'];
  return $ut;
}
// Boendetypen i sökrutan på sidan Boka (includes/boka-sok.php, Mattias 2026-12-08): ?boende=<val> blir poolType och
// poolid. Kategorierna är bokningens (loadPools); campingens zoner har en kategori var för husvagn/husbil/tält.
const DR_BOKA_BOENDE = [
  'camping' => [0, null], 'lila' => [0, 'ELLILA'], 'lila-husbil' => [0, 'HUSBILLI'], 'bla' => [0, 'ELBLÅ'],
  'bla-husbil' => [0, 'HUSBIL'], 'gron' => [0, 'ELGRÖN'], 'talt' => [0, 'STORTÄLT'], 'liten-talt' => [0, 'LITENT'],
  'stugor' => [1, null], 'orlogsbyn' => [1, 'ÖRLOGSBY'], 'stugsviter' => [1, 'STUGSVIT'], 'varldsarvsbyn' => [1, 'SS7'],
  'fiskebyn' => [1, 'SS6'], 'skargardsbyn-4' => [1, 'CS4'], 'skargardsbyn-3' => [1, 'CS3'], 'strandstugan' => [1, 'CS2'],
  'dragsostugan' => [1, 'CS16'], 'rum' => [3, 'VHEM'],
];
// $q med boende översatt till poolType/poolid (boende tas bort). Okänt eller tomt boende = alla boenden.
function dr_boka_boende(array $q): array {
  $b = is_string($q['boende'] ?? null) ? $q['boende'] : '';
  unset($q['boende']);
  if (isset(DR_BOKA_BOENDE[$b])) {
    [$typ, $pool] = DR_BOKA_BOENDE[$b];
    $q['poolType'] = $typ;
    if ($pool !== null) $q['poolid'] = $pool; else unset($q['poolid']);
  }
  return $q;
}
function dr_boka_url(array $q = []): string {
  $v = dr_boka_val($q);
  return dr_url('boka') . ($v ? '?' . http_build_query($v) : '');
}
function dr_booking_src(): string {
  $v = dr_boka_val(dr_boka_boende($_GET));
  return DR_BOOKING_URL . ($v ? '?' . http_build_query($v) : '');
}
// Namnet på en överordnad sida i sökvägen överst (Start / Camping / …): menyns korta namn om sidan finns i menyn,
// annars sidans rubrik. Rubriken kan vara lång ("Camping med havet runt hörnet"), menyns namn är det besökaren känner igen.
function dr_crumb_name(string $page): string {
  foreach ((array)dr_get('nav') as $i => $n) if (($n['page'] ?? '') === $page) return dr_t("nav.$i.label");
  // Annars sidfotens korta namn (t.ex. "Camping"), om sidan har ett där (footer.groups, ombyggnaden).
  foreach ((array)dr_get('footer.groups') as $g => $grp)
    foreach ((array)($grp['items'] ?? []) as $r => $it)
      if (($it['page'] ?? '') === $page && isset($it['label'])) return dr_t("footer.groups.$g.items.$r.label");
  return dr_t("pages.$page.title");
}

// Sidorna som flyttats från gamla sajten med samma adress: namn → ['path' => 'aktiviteter/sommarprogram', 'parent' => …].
function dr_sidor(): array {
  static $s = null;
  return $s ??= (is_file(__DIR__ . '/../sidor.php') ? require __DIR__ . '/../sidor.php' : []);
}

// Grupper och företag (grupper.php, Andreas 2026-12-04): en sida där besökaren först väljer vad gruppen är, och sedan bara
// ser det som gäller den. Innehållet ligger kvar i sidorna nedan (pages.<sida>, med översättningar och avsnitt); deras
// gamla adresser skickas till /grupper#<sida> (includes/samlad.php), och dr_url() leder dit.
const DR_GRUPPER = [
  'foretag' => ['konferens', 'event', 'friskvard'],
  'forening' => ['for-forening'],
  'seniorer' => ['seniorlager'],
  'sallskap' => ['paket-erbjudanden'],
];
function dr_samlad(string $page): ?string {
  foreach (DR_GRUPPER as $sidor) if (in_array($page, $sidor, true)) return 'grupper';
  return null;
}
// Andra sidor som samlats på en annan sida, med ankare (Andreas 2026-12-04: bara På plats, Inför ankomst tas bort).
// Innehållet ligger kvar i pages.<sida> och visas där; den gamla adressen skickas vidare (includes/samlad.php).
// Uthyrningen (2026-12-05): kajak, kanot, SUP, trampbåt, vattencykel och cykel är rader på /aktiviteter/uthyrning.
const DR_SAMLAD = ['infor-ankomst' => ['pa-plats', 'ankomst'],
  'kajak' => ['uthyrning', 'kajak'], 'kanot' => ['uthyrning', 'kanot'], 'sup' => ['uthyrning', 'sup'],
  'trampbat' => ['uthyrning', 'trampbat'], 'vattencykel' => ['uthyrning', 'vattencykel'], 'cykel' => ['uthyrning', 'cykel'],
  // Färre sidor steg 1 (Andreas 2026-12-05), dubbletter. Kopior i tools/sparade-sidor/, tools/arkiv/farre-sidor-1.php flyttade det som
  // saknades. Ankaret a-<id> är avsnittets id på målsidan; tomt = sidans topp.
  'information' => ['pa-plats', ''], 'ankomst-pa-dragso' => ['pa-plats', ''], 'stadlista' => ['stadning', ''],
  'kosystem-hogsasong' => ['obokningsbara-platser', 'a-a4623880'], 'avbokning' => ['bokningsregler', 'a-ab8605f0'],
  // Steg 2 (2026-12-05, tools/arkiv/farre-sidor-2.php) och wifi.
  'biljardgolf' => ['aventyrsminigolf', 'a-a159280b'], 'shuffleboard' => ['aventyrsminigolf', 'a-a8002f9f'],
  'returnofgrim' => ['skattjakt', 'a-a12f5eb2'], 'hallbarhet' => ['om-dragso', 'a-a28bbe71'], 'fototavling' => ['om-dragso', 'a-adaf7006'],
  'forsaljare' => ['kontakt', 'mer-1'], 'internet-access-wifi' => ['pa-plats', 'wifi'],
  // Steg 3 (2026-12-05, tools/arkiv/camping-in.php): Camping efter Claude Design.
  'platsstorlekar' => ['camping', 'platsstorlekar'], 'for-eftersasong' => ['camping', 'for-eftersasong']];

// Adress till en sida på samma språk. Sidor som inte är byggda än får "#". Flyttade sidor får sin gamla adress.
// Sidor som samlats på Grupper och företag får /grupper#<sida>.
function dr_url(string $page): string {
  if (($samlad = dr_samlad($page)) && in_array($samlad, dr_pages(), true)) return dr_url($samlad) . '#' . $page;
  if (isset(DR_SAMLAD[$page]) && in_array(DR_SAMLAD[$page][0], dr_pages(), true)) return dr_url(DR_SAMLAD[$page][0]) . (DR_SAMLAD[$page][1] !== '' ? '#' . DR_SAMLAD[$page][1] : '');
  return in_array($page, dr_pages(), true) ? cms_url(dr_sidor()[$page]['path'] ?? $page) : '#';
}

// Menylänken som en sida hör till: den första sidan i sidfotens grupp där sidan står (Fiskebyn → boende,
// Bastuflotte → aktiviteter). Tom sträng om sidan inte står i någon grupp. Används för markeringen i menyn.
function dr_nav_avdelning(string $page): string {
  $page = dr_sidnamn($page);
  if ($page === '') return '';
  // En sida som själv står i menyn är sin egen avdelning (Över dagen står i sidfotens grupp Upplev, men har egen menylänk).
  if (in_array($page, array_column((array)dr_get('nav'), 'page'), true)) return $page;
  foreach ((array)dr_get('footer.groups') as $g) {
    $sidor = array_column((array)($g['items'] ?? []), 'page');
    if (in_array($page, $sidor, true)) return (string)($sidor[0] ?? '');
  }
  return '';
}

// Sidans namn från cms_page(), som för sidor med adress i två led ger adressen ('aktiviteter/aventyrsminigolf').
function dr_sidnamn(string $s): string {
  if ($s === '' || in_array($s, dr_pages(), true)) return $s;
  foreach (dr_sidor() as $namn => $info) if (($info['path'] ?? '') === $s) return (string)$namn;
  return $s;
}

// Föräldern i brödsmulan (Claude Design 2026-12-05: brödsmulorna ska följa sidfoten). Sidor i menyn har ingen. Annars
// sidans förälder i includes/sidor.php om den står i samma grupp i sidfoten (Priser camping → Camping), annars gruppens
// första sida (Restaurang och butik → På plats, Påsklov → Upplev). Sidor utan grupp: föräldern i sidor.php.
// DR_CRUMB_FORALDER går före allt: Bokningsregler står under Före resan i sidfoten, vars första sida är Hitta hit.
const DR_CRUMB_FORALDER = ['bokningsregler' => 'boende'];
function dr_crumb_parent(string $page): string {
  $page = dr_sidnamn($page);
  $finns = fn(string $p) => $p !== '' && $p !== $page && in_array($p, dr_pages(), true);
  if (isset(DR_CRUMB_FORALDER[$page])) return $finns(DR_CRUMB_FORALDER[$page]) ? DR_CRUMB_FORALDER[$page] : '';
  if (in_array($page, array_column((array)dr_get('nav'), 'page'), true)) return '';
  $parent = (string)(dr_sidor()[$page]['parent'] ?? '');
  foreach ((array)dr_get('footer.groups') as $g) {
    $sidor = array_column((array)($g['items'] ?? []), 'page');
    if (!in_array($page, $sidor, true)) continue;
    if (in_array($parent, $sidor, true) && $finns($parent)) return $parent;
    return $finns((string)($sidor[0] ?? '')) ? (string)$sidor[0] : '';
  }
  return $finns($parent) ? $parent : '';
}

// Brödsmulan som HTML: Start / förälder / sidan. $namn = sidans text (redan escapad, t.ex. dr_t("pages.x.title")).
function dr_crumbs(string $page, string $namn): string {
  $out = '<a href="' . h(cms_url('')) . '">' . dr_t('ui.home') . '</a> / ';
  if (($f = dr_crumb_parent($page)) !== '') $out .= '<a href="' . h(dr_url($f)) . '">' . dr_crumb_name($f) . '</a> / ';
  return $out . $namn;
}

// Länkar: 'boka' = boka-sidan, en sida på sajten, en fil (assets/…) eller en adress utanför.
function dr_link_href(string $href): array {
  if ($href === 'boka') return [dr_url('boka'), false];
  if (str_starts_with($href, 'http')) return [$href, true];
  if (str_starts_with($href, 'assets/')) return ['/' . $href, true];
  return [dr_url($href), false];
}
