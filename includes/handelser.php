<?php
// Sommarprogrammet (2026-12-04): "Händer i dag" på På plats och schemat på sidan Sommarprogram. Andreas lägger in
// händelserna i CMS:et (Mer → Sommarprogram, cms/site/modules/program, fälten beskrivs där); de ligger i innehållet
// under "program", med namn, plats, info, pris och anmälan översatta som allt annat. assets/js/handelser.js håller
// rutan på På plats aktuell medan sidan är öppen. Exemplen ur 2026 års program lades in med tools/arkiv/program-in.php.
declare(strict_types=1);

// Nu, eller tiden i ?nu=2026-07-17T15:40 (förhandsvisning, bara testsidan och lokalt).
function handelser_nu(): DateTimeImmutable {
  $tz = new DateTimeZone('Europe/Stockholm');
  if (!dr_is_live() && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string)($_GET['nu'] ?? ''))) return new DateTimeImmutable((string)$_GET['nu'], $tz);
  return new DateTimeImmutable('now', $tz);
}

function handelser_program(): array {
  $p = dr_get('program');
  return is_array($p) ? $p : [];
}

// Minuter efter midnatt, eller null för '' (hela dagen). 00:00 som sluttid = midnatt (1440).
function handelser_min(string $t, bool $slut = false): ?int {
  if (!preg_match('/^(\d{1,2})[.:](\d{2})$/', trim($t), $m)) return null;
  $min = (int)$m[1] * 60 + (int)$m[2];
  return $slut && $min === 0 ? 1440 : $min;
}

// Händelsen med start och slutMin (minuter) och tiden som text ("16.00–17.00", "20.30", "Hela dagen").
function handelser_med_tid(array $h, array $T): array {
  $start = handelser_min((string)$h['tid']);
  $slut = handelser_min((string)$h['slut'], true) ?? ($start === null ? null : $start + 60);
  $text = $start === null ? $T['hela'] : str_replace(':', '.', (string)$h['tid']) . ($h['slut'] !== '' ? '–' . str_replace(':', '.', (string)$h['slut']) : '');
  return ['start' => $start, 'slutMin' => $slut, 'tidText' => $text] + $h;
}

// Händelserna en dag (Y-m-d) i tidsordning, hela dagen sist.
function handelser_dag(array $prog, string $datum, array $T): array {
  $vd = (int)date('N', strtotime($datum));
  $ut = [];
  foreach ($prog as $h) {
    if ($h['typ'] === 'vecka' ? in_array($vd, (array)$h['dagar'], true) && $datum >= $h['from'] && $datum <= $h['to'] : $h['datum'] === $datum)
      $ut[] = handelser_med_tid($h, $T);
  }
  usort($ut, fn($a, $b) => [$a['start'] ?? 9999, $a['namn']] <=> [$b['start'] ?? 9999, $b['namn']]);
  return $ut;
}

function handelser_texter(): array {
  return [
    'sv' => ['rubrik' => 'Händer i dag', 'imorgon' => 'I morgon', 'inget' => 'Inget mer på programmet i dag.', 'nu' => 'Pågår nu', 'om' => 'om {min} min',
      'omh' => 'om {h} h {min} min', 'kvar' => 'till {tid}', 'hela' => 'Hela dagen', 'varit' => 'Visa det som redan har varit ({n})', 'dolj' => 'Dölj det som har varit',
      'alla' => 'Alla', 'barn' => 'Barn och unga', 'vuxna' => 'Vuxna', 'hela_prog' => 'Hela sommarprogrammet', 'tomt' => 'Inget för den här gruppen i dag.',
      'vecka' => 'Varje vecka', 'datum' => 'Datum i sommar', 'gratis' => ['gratis']],
    'en' => ['rubrik' => 'Happening today', 'imorgon' => 'Tomorrow', 'inget' => 'Nothing more on the programme today.', 'nu' => 'On now', 'om' => 'in {min} min',
      'omh' => 'in {h} h {min} min', 'kvar' => 'until {tid}', 'hela' => 'All day', 'varit' => 'Show what has already happened ({n})', 'dolj' => 'Hide what has happened',
      'alla' => 'All', 'barn' => 'Kids and teens', 'vuxna' => 'Adults', 'hela_prog' => 'Full summer programme', 'tomt' => 'Nothing for this group today.',
      'vecka' => 'Every week', 'datum' => 'Dates this summer', 'gratis' => ['free', 'gratis']],
    'de' => ['rubrik' => 'Heute auf Dragsö', 'imorgon' => 'Morgen', 'inget' => 'Heute steht nichts mehr auf dem Programm.', 'nu' => 'Läuft jetzt', 'om' => 'in {min} Min.',
      'omh' => 'in {h} Std. {min} Min.', 'kvar' => 'bis {tid}', 'hela' => 'Ganztägig', 'varit' => 'Bereits Vergangenes zeigen ({n})', 'dolj' => 'Vergangenes ausblenden',
      'alla' => 'Alle', 'barn' => 'Kinder und Jugendliche', 'vuxna' => 'Erwachsene', 'hela_prog' => 'Ganzes Sommerprogramm', 'tomt' => 'Heute nichts für diese Gruppe.',
      'vecka' => 'Jede Woche', 'datum' => 'Termine im Sommer', 'gratis' => ['kostenlos', 'gratis']],
  ][cms_lang()] ?? [];
}

// Platsen, infon och lapparna (pris, anmälan) för en händelse.
function handelser_detaljer(array $h, array $T): string {
  $meta = array_filter([(string)$h['plats'], (string)$h['info']]);
  $taggar = array_filter([(string)$h['pris'], (string)$h['anm']]);
  return ($meta ? '<span class="h-meta">' . h(implode(' · ', $meta)) . '</span>' : '')
    . ($taggar ? '<span class="h-taggar">' . implode('', array_map(fn($t) => '<span' . (in_array(mb_strtolower($t), $T['gratis'], true) ? ' class="gratis"' : '') . '>' . h($t) . '</span>', $taggar)) . '</span>' : '');
}

// En rad i listan på På plats. $nuMin = minuter efter midnatt nu, eller null för morgondagens lista (ingen status).
function handelser_rad(array $h, ?int $nuMin, array $T): string {
  $klass = $status = '';
  if ($nuMin !== null && $h['start'] !== null) {
    if ($h['slutMin'] <= $nuMin) $klass = 'varit';
    elseif ($h['start'] <= $nuMin) { $klass = 'nu'; $status = $T['nu']; }
  }
  return '<li class="' . $klass . '"' . ($klass === 'varit' ? ' hidden' : '') . ' data-start="' . ($h['start'] ?? '') . '" data-slut="' . ($h['slutMin'] ?? '') . '" data-for="' . h((string)$h['for']) . '">'
    . '<span class="h-tid">' . h($h['tidText']) . '</span>'
    . '<span class="h-text"><b>' . h((string)$h['namn']) . '</b>' . handelser_detaljer($h, $T) . '</span>'
    . '<span class="h-status">' . h($status) . '</span></li>';
}
