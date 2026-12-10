<?php
// Gamla adresser på dragsocamping.com => sida på nya sajten. Läses av dragsocamping.php och router.php.
// Används också av skyddsnätet i .htaccess (/en/<gammalt namn>): ändras listan, ändra regeln där också.
declare(strict_types=1);
// Gammal sökväg (utan snedstreck i början och slutet) => sida på nya sajten ('' = startsidan).
const DR_DRAGSOCAMPING = [
  '' => '', 'social-instagram' => '', 'exempelsida' => '', 'footer' => '',
  'cabins' => 'boende', 'naval-cabins' => 'orlogsbyn', 'cabin-suite' => 'stugsviter', 'stugsviterteman' => 'stugsviter',
  'luxus-cabin' => 'varldsarvsbyn', 'exclusive-cabin' => 'fiskebyn', 'standard' => 'skargardsbyn-4',
  'three-bed-cabin' => 'skargardsbyn-3', 'tvabaddsstugan' => 'strandstugan', 'dragsocabin' => 'dragsostugan',
  'houseboat' => 'boende', 'vandrarhem' => 'rum', 'cabins/priser-stugorrum' => 'boende',
  'cabins/business-accommodations' => 'foretagsboende', 'sofabed' => 'baddsoffa',
  'camping' => 'camping', 'camping/prices-camping' => 'priser-camping', 'camping/for-eftersasong' => 'for-eftersasong',
  'camping/midsummer' => 'midsommar', 'camping/booking-agreements' => 'bokningsregler', 'pitch-sizes' => 'platsstorlekar',
  'unbookable-places' => 'obokningsbara-platser', 'area-map' => 'omradeskarta', 'book-online' => 'boka',
  'payment' => 'betala', 'cancellation' => 'avbokning', 'arrival' => 'ankomst-pa-dragso',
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
