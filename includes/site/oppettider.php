<?php
// Öppettiderna på sidans språk (modulen oppettider): grupper, säsonger, avvikelser och dagens tid. Laddas av includes/site.php.

// Öppettiderna (modulen oppettider, cms-core 1.21): ordinarie tider, säsonger och avvikelser. Reglerna för vad som
// gäller en dag ligger i cms/modules/oppettider/tider.php; här står bara texterna på sidans språk och utseendet.
require_once __DIR__ . '/../../cms/modules/oppettider/tider.php';

// Dag- och månadsnamn och de fasta rubrikerna på sidans språk.
function dr_hours_sprak(): array {
  $namn = [
    'sv' => ['avvikande' => 'Avvikande öppettider', 'andra' => 'Andra tider under året', 'resten' => 'Resten av året', 'stangt' => 'Stängt för tillfället',
      'nu_stangt' => 'Stängt', 'snart' => 'Stänger om {min} min', 'oppnar' => 'Öppnar {tid}',
      'dagar' => ['söndag', 'måndag', 'tisdag', 'onsdag', 'torsdag', 'fredag', 'lördag'],
      'man' => ['januari', 'februari', 'mars', 'april', 'maj', 'juni', 'juli', 'augusti', 'september', 'oktober', 'november', 'december']],
    'en' => ['avvikande' => 'Changed opening hours', 'andra' => 'Other times of the year', 'resten' => 'Rest of the year', 'stangt' => 'Temporarily closed',
      'nu_stangt' => 'Closed', 'snart' => 'Closes in {min} min', 'oppnar' => 'Opens {tid}',
      'dagar' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
      'man' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']],
    'de' => ['avvikande' => 'Geänderte Öffnungszeiten', 'andra' => 'Andere Zeiten im Jahr', 'resten' => 'Übriges Jahr', 'stangt' => 'Vorübergehend geschlossen',
      'nu_stangt' => 'Geschlossen', 'snart' => 'Schließt in {min} Min.', 'oppnar' => 'Öffnet {tid}',
      'dagar' => ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'],
      'man' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']],
  ];
  return $namn[cms_lang()] ?? $namn['en'];
}

// Innehållet på svenska: dagtexterna ("Måndag–fredag") läses där, eftersom de skrivs på svenska i CMS:et.
function dr_site_sv(): array {
  static $sv = null;
  if (cms_lang() === 'sv') return dr_site();
  return $sv ??= (json_decode((string)@file_get_contents(__DIR__ . '/../../data/site.json'), true) ?: dr_site());
}

// "22 juni–16 augusti" (en säsongs period, MM-DD) på sidans språk.
function dr_period(string $from, string $to): string {
  $man = dr_hours_sprak()['man'];
  $f = fn(string $md) => (int)substr($md, 3, 2) . (cms_lang() === 'de' ? '. ' : ' ') . $man[(int)substr($md, 0, 2) - 1];
  return $f($from) . '–' . $f($to);
}

// Grupperna under sökvägen (hours eller hoursSeasons.<i>.groups) som ska visas: [index => grupp].
// $vilka: 'sidfot' = de som visas i sidfoten och på startsidan (valet i Öppettider), 'alla', eller en grupps namn
// (oppet_nyckel, t.ex. bastuflotten) för bara den.
function dr_hours_grupper(string $path, string $vilka = 'sidfot'): array {
  $ut = [];
  foreach ((array)dr_get($path) as $i => $g) {
    if (!is_array($g)) continue;
    if ($vilka === 'sidfot' ? oppet_i_sidfot($g) : ($vilka === 'alla' || oppet_nyckel($g) === $vilka)) $ut[$i] = $g;
  }
  return $ut;
}

// Texten för en stängd grupp: gruppens egen (t.ex. "Öppnar igen i maj") eller "Stängt för tillfället".
function dr_hours_stangt(string $gpath): string {
  return trim((string)dr_get("$gpath.stangtText")) !== '' ? dr_text("$gpath.stangtText") : h(dr_hours_sprak()['stangt']);
}

// Tiderna som gäller i dag: ['path' => 'hours' eller 'hoursSeasons.<i>.groups', 'groups', 'season' => index|null,
// 'titel' => sökväg till säsongens namn, 'period' => "22 juni–16 augusti"], och 'andra': övriga säsonger och de
// ordinarie tiderna (när en säsong gäller), för listan "Andra tider under året".
function dr_hours_now(): array {
  static $ut = null;
  if ($ut !== null) return $ut;
  $site = dr_site();
  $g = oppet_grupper($site, date('Y-m-d'));
  $seasons = array_values((array)($site['hoursSeasons'] ?? []));
  if ($g['season'] !== null) {
    $x = $seasons[$g['season']];
    $g += ['titel' => "hoursSeasons.{$g['season']}.title", 'period' => dr_period($x['from'], $x['to'])];
  }
  $andra = [];
  foreach ($seasons as $i => $x) {
    if ($i !== $g['season']) $andra[] = ['titel' => "hoursSeasons.$i.title", 'period' => dr_period($x['from'], $x['to']), 'path' => "hoursSeasons.$i.groups", 'from' => $x['from']];
  }
  // Ordnade efter när på året de börjar, räknat från i dag.
  $idag = date('m-d');
  usort($andra, fn($a, $b) => [$a['from'] < $idag, $a['from']] <=> [$b['from'] < $idag, $b['from']]);
  if ($g['season'] !== null && !empty($site['hours'])) $andra[] = ['titel' => null, 'period' => dr_hours_sprak()['resten'], 'path' => 'hours'];
  return $ut = $g + ['andra' => $andra];
}

// Avvikande öppettider (hoursExceptions): 'vecka' = publicerade avvikelser med de dagar som ligger i innevarande vecka
// (mån–sön), visas vid öppettiderna; 'banner' = publicerade avvikelser med banner satt, visas överst med bannerText
// eller "<titel>: <dag> <tid>, …". Publicerad = oppet_publicerad() i tider.php.
function dr_hours_exc(): array {
  static $ut = null;
  if ($ut !== null) return $ut;
  ['avvikande' => $rubrik, 'dagar' => $dagar, 'man' => $man] = dr_hours_sprak();
  $dag = function (string $iso, bool $kort) use ($dagar, $man): string {
    $t = strtotime($iso . ' 00:00:00');
    $d = $dagar[(int)date('w', $t)];
    return ($kort ? mb_strtolower(mb_substr($d, 0, 3)) : $d) . ' ' . date('j', $t) . ' ' . ($kort ? mb_substr($man[(int)date('n', $t) - 1], 0, 3) : $man[(int)date('n', $t) - 1]);
  };
  $now = time();
  $mandag = strtotime('monday this week 00:00:00');
  $sondag = $mandag + 7 * 86400;
  $vecka = [];
  $banner = [];
  foreach ((array)dr_get('hoursExceptions') as $i => $x) {
    if (!is_array($x) || !oppet_publicerad($x, $now)) continue;
    $rader = [];
    foreach ($x['days'] as $j => $d) {
      $t = strtotime($d['date'] . ' 00:00:00');
      if ($t >= $mandag && $t < $sondag) $rader[] = ['dag' => $dag($d['date'], false), 'tid' => "hoursExceptions.$i.days.$j.time"];
    }
    if ($rader) $vecka[] = ['titel' => "hoursExceptions.$i.title", 'dagar' => $rader];
    if (!empty($x['banner'])) {
      $text = trim((string)($x['bannerText'] ?? ''));
      $banner[] = $text !== '' ? ['path' => "hoursExceptions.$i.bannerText", 'text' => $text]
        : ['path' => null, 'text' => $x['title'] . ': ' . implode(', ', array_map(fn($d) => $dag($d['date'], true) . ' ' . $d['time'], $x['days']))];
    }
  }
  return $ut = ['rubrik' => $rubrik, 'vecka' => $vecka, 'banner' => $banner];
}

// Dagens tid för receptionen (den första gruppen), för faktarutan på startsidan (facts med "hours": true):
// avvikelsen för i dag, annars säsongens eller de ordinarie tidernas rad för veckodagen.
function dr_hours_today(): string {
  return oppet_idag(dr_site(), dr_site_sv(), time());
}

// Läget just nu för en tidstext från öppettiderna ("08:00–16:30", "08–12, 13–16", "från 15:00", "Stängt"), för rutan
// Öppet i dag på På plats (Mattias 2026-12-05: röd prick när det är stängt, "Stänger om 25 min" nära stängning).
// 'spann' = [[från, till], …] i minuter efter midnatt (till efter midnatt räknas som nästa dygn, t.ex. 18–01).
// 'lage': oppen, snart (högst DR_OPPET_SNART minuter kvar), fore (öppnar senare i dag), stangd (stängt i dag eller
// redan stängt) eller info (en tid utan slut, t.ex. incheckning "från 15:00": visas som förut).
const DR_OPPET_SNART = 60;
function dr_oppet_spann(string $tid): array {
  preg_match_all('/(\d{1,2})(?:[:.](\d{2}))?\s*[–—-]\s*(\d{1,2})(?:[:.](\d{2}))?/u', $tid, $m, PREG_SET_ORDER);
  $ut = [];
  foreach ($m as $x) {
    $fran = (int)$x[1] * 60 + (int)($x[2] ?? 0);
    $till = (int)$x[3] * 60 + (int)($x[4] ?? 0);
    if ($fran > 1440 || $till > 1440) continue;
    if ($till <= $fran) $till += 1440;
    $ut[] = [$fran, $till];
  }
  usort($ut, fn($a, $b) => $a[0] <=> $b[0]);
  return $ut;
}
function dr_oppet_lage(string $tid, int $now): array {
  $T = dr_hours_sprak();
  $spann = dr_oppet_spann($tid);
  if (!$spann) {
    $stangt = $tid !== '' && preg_match('/st[äa]ng|closed|geschlossen/iu', $tid);
    return ['lage' => $stangt ? 'stangd' : 'info', 'text' => $tid, 'spann' => []];
  }
  $min = (int)date('G', $now) * 60 + (int)date('i', $now);
  foreach ($spann as [$fran, $till]) {
    if ($min < $fran) return ['lage' => 'fore', 'text' => str_replace('{tid}', sprintf('%02d:%02d', intdiv($fran, 60), $fran % 60), $T['oppnar']), 'spann' => $spann];
    if ($min < $till) {
      $kvar = $till - $min;
      return $kvar <= DR_OPPET_SNART ? ['lage' => 'snart', 'text' => str_replace('{min}', (string)$kvar, $T['snart']), 'spann' => $spann]
        : ['lage' => 'oppen', 'text' => $tid, 'spann' => $spann];
    }
  }
  return ['lage' => 'stangd', 'text' => $T['nu_stangt'], 'spann' => $spann];
}

// En grupp i modulen Öppettider efter nyckel (t.ex. 'incheckning'), i säsongen som gäller i dag eller de ordinarie
// tiderna: sökvägen "hours.1" eller "hoursSeasons.0.groups.1", eller null om gruppen saknas.
function dr_hours_grupp(string $key): ?string {
  foreach ([dr_hours_now()['path'], 'hours'] as $path) {
    foreach (dr_hours_grupper($path, $key) as $g => $group) if (!empty($group['rows'])) return "$path.$g";
  }
  return null;
}

// In- och utcheckning ur modulen Öppettider (grupperna incheckning och utcheckning): [sökväg => visa rubriken], där en grupp
// med flera rader (eller en rad med annan text än rubriken) visar sin rubrik. Tom lista om grupperna saknas.
function dr_hours_in_ut_grupper(): array {
  $ut = [];
  foreach (['incheckning', 'utcheckning'] as $key) {
    if (($g = dr_hours_grupp($key)) === null) continue;
    $rows = (array)dr_get("$g.rows");
    $ut[$g] = count($rows) > 1 || trim((string)($rows[0][0] ?? '')) !== trim((string)dr_get("$g.title"));
  }
  return $ut;
}

// Samma som rader [[rubrik, värde], …] (Hitta hit, Inför ankomst). Saknas grupperna visas $reserv.
function dr_hours_in_ut(string $reserv): string {
  $html = '';
  foreach (dr_hours_in_ut_grupper() as $g => $rubrik) $html .= ($rubrik ? dr_text("$g.title", 'h3', ' class="in-ut-grupp"') : '') . dr_rows("$g.rows");
  return $html === '' ? dr_rows($reserv) : '<div class="in-ut" data-cms-module="oppettider">' . $html . '</div>';
}
