<?php
// Text som HTML: stycken, listor, tabeller, länkar i texten, och datum som räknas fram (påsk, midsommar). Laddas av includes/site.php.

// Texten i ett avsnitt som HTML: stycken, listor och tabeller. Allt går genom h().
// E-postadresser och telefonnummer i löptext blir länkar (2026-12-02; i flyttade texter stod de som vanlig text).
// Tar emot redan säker (h()) text. Inte i redigeringsläget, där texten ändras som den står.
function dr_link_text(string $safe): string {
  // Länkar som redaktören har lagt in med knappen Länk i CMS:et (cms-core 1.24): [text](mål). Byts mot platshållare
  // medan e-post och telefon letas upp, så att adresserna inuti länkarna inte länkas en gång till.
  $links = [];
  $safe = preg_replace_callback('/\[([^\]
]+)\]\(([^)\s]+)\)/u', function ($m) use (&$links) {
    $href = dr_text_href(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if (!$href) return $m[1];   // okänt mål: bara texten
    $links[] = '<a href="' . h($href[0]) . '"' . ($href[1] ? ' target="_blank" rel="noopener"' : '') . '>' . $m[1] . '</a>';
    return "" . (count($links) - 1) . "";
  }, $safe);
  $back = fn(string $s) => preg_replace_callback('/(\d+)/', fn($m) => $links[(int)$m[1]], $s);
  // Fetstil (knappen Fetstil i CMS:et, cms-core 1.29, Andreas 2026-12-06): **text** på en rad, t.ex. en liten rubrik i texten.
  $safe = preg_replace('/\*\*(?=\S)(.*?\S)\*\*/u', '<strong>$1</strong>', $safe);
  if (isset($_GET['edit'])) return $back($safe);
  $safe = preg_replace('/(?<![\w.@\/-])([\w.+-]+@[\w-]+(?:\.[\w-]+)+)(?![\w@])/u', '<a href="mailto:$1">$1</a>', $safe);
  // Inte efter ett kolon eller en siffra (klockslag som 08:00-1700) och minst 8 siffror, annars är det inget nummer.
  return $back(preg_replace_callback('/(?<![\w+\/.:-])((?:\+46\s?|0)\d{1,3}(?:(?:\s?[-–]\s?|\s)?\d{2,3}){2,3})(?![\w:-])/u',
    fn($m) => strlen((string)preg_replace('/\D+/', '', $m[1])) < 8 ? $m[1]
      : '<a href="' . h(str_starts_with($m[1], '+') ? 'tel:+' . preg_replace('/\D+/', '', $m[1]) : dr_tel($m[1])) . '">' . $m[1] . '</a>', $safe));
}

// Målet för en länk i texten ([text](mål), cms-core 1.24) och för knapparna i ett knappavsnitt (modulen block, 1.25):
// [adress, ny flik] eller null om målet inte är en länk.
// En sida på sajten (restaurang-butik, #/restaurang-butik eller /) får adressen på sidans språk.
function dr_text_href(string $t): ?array {
  if (preg_match('#^https?://[^\s"<>]+$#', $t)) return [$t, true];
  if (preg_match('/^(mailto:[^\s"<>]+|tel:[\d+\-]+)$/', $t)) return [$t, false];
  if ($t === '/') return [cms_url(''), false];
  $page = preg_replace('#^\#/#', '', $t);
  if (preg_match('/^[a-z0-9-]+$/', $page) && in_array($page, dr_pages(), true)) return [dr_url($page), false];
  return null;
}

function dr_body_html(string $text): string {
  $text = dr_pask_text($text);
  $out = '';
  foreach (preg_split('/\n{2,}/', trim($text)) as $block) {
    $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn($l) => $l !== ''));
    if (!$lines) continue;
    // Tabellrader (" | ") i samma stycke som vanlig text: dela stycket, så att tabellen blir en tabell och texten
    // före och efter blir stycken (2026-12-03, t.ex. en mening direkt under pristabellen på Obokningsbara platser).
    $isRow = fn($l) => str_contains($l, ' | ');
    $rows = count(array_filter($lines, $isRow));
    if ($rows >= 2 && $rows < count($lines)) {
      $parts = []; $cur = []; $curRow = null;
      foreach ($lines as $l) {
        if ($curRow !== null && $isRow($l) !== $curRow) { $parts[] = implode("\n", $cur); $cur = []; }
        $cur[] = $l; $curRow = $isRow($l);
      }
      $parts[] = implode("\n", $cur);
      $out .= dr_body_html(implode("\n\n", $parts));
      continue;
    }
    if (count(array_filter($lines, fn($l) => str_starts_with($l, '• '))) === count($lines)) {
      $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . dr_link_text(h(substr($l, strlen('• ')))) . '</li>', $lines)) . '</ul>';
    } elseif (count($lines) >= 2 && count(array_filter($lines, fn($l) => str_contains($l, ' | '))) === count($lines)) {
      $out .= '<div class="tabell"><table>';
      foreach ($lines as $i => $l) {
        $tag = $i === 0 && count($lines) > 2 && !preg_match('/\d{1,2}[:.]\d{2}/', $l) ? 'th' : 'td';   // rubrikrad, men inte en rad med klockslag
        // Tidtabellerna (Skärgårdstrafiken): raderna där båten går från Dragsö i fetstil (Andreas 2026-12-04), på alla
        // språk och utan märkning, så att de följer med när tabellerna byts. Första rutan börjar med Dragsö och raden har klockslag.
        $franDragso = $tag === 'td' && str_starts_with($l, 'Dragsö') && preg_match('/\d{1,2}[:.]\d{2}/', $l);
        $out .= '<tr' . ($franDragso ? ' class="fran-dragso"' : '') . '>' . implode('', array_map(fn($cell) => "<$tag>" . dr_link_text(h(trim($cell))) . "</$tag>", explode(' | ', $l))) . '</tr>';
      }
      $out .= '</table></div>';
    } else {
      $out .= '<p>' . implode('<br>', array_map(fn($l) => dr_link_text(h($l)), $lines)) . '</p>';
    }
  }
  return $out;
}

// Påskens datum i texten (2026-12-04), så att Påsklov inte behöver skrivas om varje år:
//   {pask}    skärtorsdag–annandag påsk med år: "25–29 mars 2027", "25–29 March 2027", "25.–29. März 2027"
//   {pask-3}  en dag räknat från påskdagen: {pask-3} skärtorsdag, {pask+0} påskdagen, {pask+1} annandagen ("25 mars")
//   {paskar}  året
// Gäller påsken i år till och med annandagen, sedan nästa års. Inte i redigeringsläget, där platshållarna står kvar.
// ?pask=2027 visar ett annat år (inte skarpt).
function dr_pask_text(string $s): string {
  if (str_contains($s, '{midsommar}') && !isset($_GET['edit'])) $s = str_replace('{midsommar}', dr_midsommar_text(), $s);
  if (!str_contains($s, '{pask') || isset($_GET['edit'])) return $s;
  $y = (int)date('Y');
  if (!dr_is_live() && preg_match('/^20\d\d$/', (string)($_GET['pask'] ?? ''))) $y = (int)$_GET['pask'];
  $pd = new DateTimeImmutable(hogtid_paskdag($y));
  if (!isset($_GET['pask']) && date('Y-m-d') > $pd->modify('+1 day')->format('Y-m-d')) $pd = new DateTimeImmutable(hogtid_paskdag($y + 1));
  $man = dr_hours_sprak()['man'];
  $de = cms_lang() === 'de';
  $dag = fn(DateTimeImmutable $d) => $d->format('j') . ($de ? '. ' : ' ') . $man[(int)$d->format('n') - 1];
  // Två dagar i samma månad ({pask-2}–{pask+0}) skrivs ihop: "26–28 mars", "26.–28. März".
  $s = preg_replace_callback('/\{pask([+-]\d{1,2})\}–\{pask([+-]\d{1,2})\}/', function ($m) use ($pd, $dag, $de) {
    [$f, $t] = [$pd->modify($m[1] . ' days'), $pd->modify($m[2] . ' days')];
    return $f->format('n') === $t->format('n') ? $f->format('j') . ($de ? '.' : '') . '–' . $dag($t) : $dag($f) . '–' . $dag($t);
  }, $s);
  return preg_replace_callback('/\{pask(?:([+-]\d{1,2})|(ar))?\}/', function ($m) use ($pd, $dag, $de) {
    if (($m[2] ?? '') === 'ar') return $pd->format('Y');
    if (($m[1] ?? '') !== '') return $dag($pd->modify($m[1] . ' days'));
    [$f, $t] = [$pd->modify('-3 days'), $pd->modify('+1 day')];
    return ($f->format('n') === $t->format('n') ? $f->format('j') . ($de ? '.' : '') : $dag($f)) . '–' . $dag($t) . ' ' . $t->format('Y');
  }, $s);
}

// {midsommar} (2026-12-05): midsommarafton–midsommardagen med år, "25–26 juni 2027" (afton = fredagen 19–25 juni).
// Efter midsommardagen visas nästa år. Används i listan "Under året" (startsidan och Upplev).
function dr_midsommar_text(): string {
  $afton = function (int $y): DateTimeImmutable {
    $d = new DateTimeImmutable("$y-06-19");
    return $d->modify('+' . ((5 - (int)$d->format('N') + 7) % 7) . ' days');
  };
  $y = (int)date('Y');
  $a = $afton($y);
  if (date('Y-m-d') > $a->modify('+1 day')->format('Y-m-d')) $a = $afton($y + 1);
  $dag = $a->modify('+1 day');
  $man = dr_hours_sprak()['man'];
  $de = cms_lang() === 'de';
  return $a->format('j') . ($de ? '.' : '') . '–' . $dag->format('j') . ($de ? '. ' : ' ') . $man[(int)$dag->format('n') - 1] . ' ' . $dag->format('Y');
}

// Avsnitt bredvid varandra (cms-core 1.29, config block_side, Andreas 2026-12-06): ett avsnitt med "bredvid": true står i
// en spalt till höger om avsnittet före. Runt varje sådan rad: dr_rad_fore() före avsnittet och dr_rad_efter() efter
// (textsida.php, grupper.php). Spalterna (2–3) delar bredden lika; i mobilen står de under varandra (site.css, .avsnitt-rad).
// $sections får sakna nycklar (dolda avsnitt, dr_avsnitt()): "nästa" är nästa avsnitt som finns kvar.
function dr_rad_fore(array $sections, int $i): string {
  $k = array_keys($sections);
  $pos = array_search($i, $k, true);
  if ($pos === false || !empty($sections[$i]['bredvid']) || empty($sections[$k[$pos + 1] ?? -1]['bredvid'])) return '';
  $n = 1;
  while (!empty($sections[$k[$pos + $n] ?? -1]['bredvid'])) $n++;
  return '<div class="avsnitt-rad" style="--spalter:' . min($n, 3) . '">';
}
function dr_rad_efter(array $sections, int $i): string {
  $k = array_keys($sections);
  $pos = array_search($i, $k, true);
  $nasta = $pos === false ? [] : ($sections[$k[$pos + 1] ?? -1] ?? []);
  return (!empty($sections[$i]['bredvid']) || !empty($nasta['bredvid'])) && empty($nasta['bredvid']) ? '</div>' : '';
}

// Dolda avsnitt (cms-core 1.33, config block_hide): "dold": true = syns bara i redigeringsläget (Andreas förbereder en
// nyhet, eller en annons som bara gäller på sommaren). Besökarna får listan utan dem; nycklarna behålls, eftersom
// texterna hämtas med sökvägen (pages.<sida>.sections.<i>).
function dr_avsnitt(array $sections): array {
  return isset($_GET['edit']) ? $sections : array_filter($sections, fn($s) => !is_array($s) || empty($s['dold']));
}

// Id för en fråga (<details class="fraga" id="fraga-…">), så att en träff i sökningen kan länka till just den frågan och
// öppna svaret (site.js öppnar en details som adressens # pekar på). Byggs av frågans text, samma i sökindexet
// (includes/sidsok.php) som på sidorna. Samma fråga två gånger på en sida får -2, -3 … (länken går till den första).
function dr_fraga_id(string $q, bool $sida = true): string {
  static $seen = [];
  $q = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', str_replace('**', '', $q));
  $s = strtr(mb_strtolower(trim($q)), ['å' => 'a', 'ä' => 'a', 'ö' => 'o', 'é' => 'e', 'ü' => 'u', 'ß' => 'ss']);
  $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
  $s = 'fraga-' . (rtrim(substr($s, 0, 60), '-') ?: 'x');
  if (!$sida) return $s;
  $seen[$s] = ($seen[$s] ?? 0) + 1;
  return $seen[$s] > 1 ? "$s-{$seen[$s]}" : $s;
}
