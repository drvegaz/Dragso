<?php
// Läs också (Claudes ingångsanalys + Claude Designs genomgång, Mattias 2026-12-05): två till fyra länkar längst ned på
// sidan, så att ingen sida blir en återvändsgränd och sidor med få ingångar (Över dagen, Vanliga frågor, Om Dragsö,
// Tillgänglighet, Skattjakt) får fler. Ritas av includes/partials/relaterat.php (från footer.php).
// Nyckel = sidans namn ('' = startsidan). Värde = sidor; 'sida#ankare' går till ett avsnitt, sammanslagna sidor
// (DR_SAMLAD) går till sin plats på målsidan av sig själva. Sidor som inte finns hoppas över.
// Länken tillbaka till avdelningen (första sidan i sidfotens grupp, dr_nav_avdelning) läggs till av sig själv.
// Texten är menyns namn för sidor i menyn, annars sidans titel; DR_RELATERAT_ETIKETT ger en egen text för vissa länkar.
const DR_RELATERAT = [
  '' => ['vanliga-fragor', 'om-dragso'],
  // Boende
  'boende' => ['tillganlighet', 'vanliga-fragor'],
  'orlogsbyn' => ['stugsviter', 'varldsarvsbyn', 'aktiviteter', 'bokningsregler'],
  'stugsviter' => ['orlogsbyn', 'varldsarvsbyn', 'aktiviteter', 'bokningsregler'],
  'varldsarvsbyn' => ['stugsviter', 'fiskebyn', 'aktiviteter', 'bokningsregler'],
  'fiskebyn' => ['varldsarvsbyn', 'skargardsbyn-4', 'aktiviteter', 'bokningsregler'],
  'skargardsbyn-4' => ['skargardsbyn-3', 'fiskebyn', 'aktiviteter', 'bokningsregler'],
  'skargardsbyn-3' => ['skargardsbyn-4', 'strandstugan', 'aktiviteter', 'bokningsregler'],
  'strandstugan' => ['dragsostugan', 'skargardsbyn-3', 'aktiviteter', 'bokningsregler'],
  'dragsostugan' => ['strandstugan', 'rum', 'aktiviteter', 'bokningsregler'],
  'rum' => ['dragsostugan', 'orlogsbyn', 'aktiviteter', 'bokningsregler'],
  'priser-camping' => ['lediga-platser', 'obokningsbara-platser'],   // Platsstorlekar och säsongerna står i sidans länkar
  'tillganlighet' => ['orlogsbyn', 'varldsarvsbyn', 'hitta-hit'],
  // Över dagen och upplevelserna
  'over-dagen' => ['skattjakt', 'hitta-hit'],
  'aventyrsminigolf' => ['over-dagen', 'restaurang-butik', 'skattjakt', 'hitta-hit'],
  'bastuflotte' => ['over-dagen', 'grupper', 'restaurang-butik', 'hitta-hit'],
  'motorbat' => ['over-dagen', 'sportfiske', 'uthyrning', 'hitta-hit'],
  'uthyrning' => ['over-dagen', 'motorbat', 'bastuflotte', 'hitta-hit'],
  'sportfiske' => ['motorbat', 'uthyrning', 'bokningsregler#a-a3e19ba8', 'over-dagen'],
  'skattjakt' => ['over-dagen', 'aventyrsminigolf', 'utflyktsmal-i-narheten', 'hitta-hit'],
  'utflyktsmal-i-narheten' => ['over-dagen', 'skargardstrafiken'],
  'pasklov' => ['skattjakt', 'over-dagen'],
  // På plats och före resan
  'restaurang-butik' => ['over-dagen', 'aventyrsminigolf', 'skargardstrafiken'],
  'skargardstrafiken' => ['over-dagen', 'hitta-hit', 'utflyktsmal-i-narheten'],
  'ordningsregler' => ['bokningsregler', 'stadning'],
  'stadning' => ['ordningsregler', 'bokningsregler'],
  'bokningsregler' => ['ordningsregler', 'vanliga-fragor'],
  'vanliga-fragor' => ['kontakt', 'tillganlighet', 'bokningsregler'],
  'boka' => ['vanliga-fragor', 'bokningsregler'],
  'kontakt' => ['vanliga-fragor', 'om-dragso', 'hitta-hit'],
];

const DR_RELATERAT_TEXT = [
  'sv' => ['rubrik' => 'Läs också', 'tillbaka' => 'Tillbaka till {sida}',
    'etikett' => ['hitta-hit' => 'Så tar du dig hit', 'lediga-platser' => 'Lediga platser och stugor', 'bokningsregler#a-a3e19ba8' => 'Fiske- och båtregler']],
  'en' => ['rubrik' => 'See also', 'tillbaka' => 'Back to {sida}',
    'etikett' => ['hitta-hit' => 'How to get here', 'lediga-platser' => 'Available pitches and cabins', 'bokningsregler#a-a3e19ba8' => 'Fishing and boat rules']],
  'de' => ['rubrik' => 'Siehe auch', 'tillbaka' => 'Zurück zu {sida}',
    'etikett' => ['hitta-hit' => 'So kommst du her', 'lediga-platser' => 'Freie Plätze und Hütten', 'bokningsregler#a-a3e19ba8' => 'Angel- und Bootsregeln']],
];

// Länkarna för en sida: [[href, text], …] och länken tillbaka (eller null).
function dr_relaterat(string $sida): array {
  // Sidor med adress i två led (CMS_PAGE = 'aktiviteter/aventyrsminigolf'): adressen → sidans namn.
  if (!isset(DR_RELATERAT[$sida])) foreach (dr_sidor() as $namn => $info) if (($info['path'] ?? '') === $sida) { $sida = (string)$namn; break; }
  $T = DR_RELATERAT_TEXT[cms_lang()] ?? DR_RELATERAT_TEXT['en'];
  $finns = fn(string $p) => in_array($p, dr_pages(), true);
  // Sidor i menyn heter som i menyn (Bo hos oss, Upplev), övriga som sidans titel.
  $meny = [];
  foreach ((array)dr_get('nav') as $i => $n) $meny[(string)($n['page'] ?? '')] = "nav.$i.label";
  $titel = fn(string $p) => html_entity_decode(strip_tags(dr_t($meny[$p] ?? "pages.$p.title")), ENT_QUOTES);
  $lankar = [];
  $sidor = [];
  foreach (DR_RELATERAT[$sida] ?? [] as $mal) {
    [$p, $ankare] = array_pad(explode('#', $mal, 2), 2, '');
    if (!$finns($p) || $p === $sida) continue;
    $text = $T['etikett'][$mal] ?? $titel($p);
    if (trim($text) === '') continue;
    $sidor[] = $p;
    $lankar[] = [dr_url($p) . ($ankare !== '' ? "#$ankare" : ''), $text];
  }
  $hem = dr_nav_avdelning($sida);
  $tillbaka = ($lankar && $hem !== '' && $hem !== $sida && !in_array($hem, $sidor, true) && $finns($hem))
    ? [dr_url($hem), str_replace('{sida}', $titel($hem), $T['tillbaka'])] : null;
  return [$lankar, $tillbaka, $T['rubrik']];
}
