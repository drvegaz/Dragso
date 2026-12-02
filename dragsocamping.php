<?php
// Gamla engelska sajten dragsocamping.com (egen WordPress, 54 sidor 2026-12-02) läggs ner. Andreas vill att den
// leder till den engelska delen av nya sajten (svar på /flytt 2026-12-02). När dragsocamping.com pekar på samma
// webbplats som dragso.se skickar .htaccess (och router.php lokalt) alla besök från den domänen hit, och varje
// gammal adress får en 301 till motsvarande sida under /en/. Okända adresser går till engelska startsidan.
// Testas med python tools/dragsocamping.py (lokalt, eller mot riktiga domänen efter bytet).
declare(strict_types=1);
require __DIR__ . '/includes/site.php';

// Gammal sökväg (utan snedstreck i början och slutet) => sida på nya sajten ('' = startsidan).
const DR_DRAGSOCAMPING = [
  '' => '', 'social-instagram' => '', 'exempelsida' => '', 'footer' => '',
  'cabins' => 'boende', 'naval-cabins' => 'orlogsbyn', 'cabin-suite' => 'stugsviter', 'stugsviterteman' => 'stugsviter',
  'luxus-cabin' => 'varldsarvsbyn', 'exclusive-cabin' => 'fiskebyn', 'standard' => 'skargardsbyn-4',
  'three-bed-cabin' => 'skargardsbyn-3', 'tvabaddsstugan' => 'strandstugan', 'dragsocabin' => 'dragsostugan',
  'houseboat' => 'husbaten', 'vandrarhem' => 'rum', 'cabins/priser-stugorrum' => 'boende',
  'cabins/business-accommodations' => 'foretagsboende', 'sofabed' => 'baddsoffa',
  'camping' => 'camping', 'camping/prices-camping' => 'priser-camping', 'camping/for-eftersasong' => 'for-eftersasong',
  'camping/midsummer' => 'midsommar', 'camping/booking-agreements' => 'bokningsregler', 'pitch-sizes' => 'platsstorlekar',
  'unbookable-places' => 'obokningsbara-platser', 'area-map' => 'omradeskarta', 'book-online' => 'boka',
  'payment' => 'boka', 'cancellation' => 'avbokning', 'arrival' => 'ankomst-pa-dragso',
  'activities' => 'aktiviteter', 'activities/rental' => 'uthyrning', 'activities/pit-pat-table-golf' => 'biljardgolf',
  'activities/adventure-minigolf' => 'aventyrsminigolf', 'activities/sauna-spa-raft' => 'bastuflotte',
  'activities/sportfishing' => 'sportfiske', 'activities-nearby' => 'utflyktsmal-i-narheten',
  'single-kayak' => 'kajak', 'canoe' => 'kanot', 'bike' => 'cykel', 'water-bike' => 'vattencykel',
  'pedal-boat' => 'trampbat', 'motor-boat' => 'motorbat', 'conference' => 'konferens',
  'information' => 'information', 'information/regulations' => 'ordningsregler',
  'information/restaurang-butik' => 'restaurang-butik', 'information/oppettider' => 'kontakt', 'contact' => 'kontakt',
  'accessability' => 'tillganlighet', 'sustainability' => 'hallbarhet', 'sustainability-2' => 'hallbarhet',
  'cleaning' => 'stadning',
];

$path = trim(strtolower(urldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH))), '/');
$page = DR_DRAGSOCAMPING[$path] ?? '';
$base = rtrim((string)(config()['site_url'] ?? 'https://www.dragso.se'), '/');
header('Location: ' . $base . cms_url(dr_sidor()[$page]['path'] ?? $page, 'en'), true, 301);
