<?php
// Integritetssidan, avsnittet Cookies och statistik (2026-12-04): På plats sparar nu platsnumret i webbläsaren
// (assets/js/min-plats.js), så "Inget sparas i din webbläsare" gäller bara statistiken, och ett stycke om platsnumret
// läggs till. Byter pages.integritet.sections.0.text på sv/en/de och översättningarnas källtext (godkända).
// Rör inget om texten redan nämner platsnumret.
//
//   php tools/integritet-plats-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/integritet-plats-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$key = 'pages.integritet.sections.0.text';

$text = [
  'sv' => 'Webbplatsen använder inga cookies för besökare och visar ingen reklam. Vi räknar besöken med en egen, enkel statistik: vilka sidor som besöks, varifrån besökarna kommer (till exempel Google), om det är mobil eller dator och hur många som klickar på Boka. Statistiken sparar inget i din webbläsare, ingen kan följas från en dag till nästa och inget skickas till andra företag. Vi hämtar inte heller typsnitt eller annat från andra företag. Därför frågar vi inte om cookies när du kommer hit.'
    . "\n\nDitt platsnummer: om du söker din plats eller stuga på sidan På plats sparas numret i din webbläsare, så att du slipper skriva det igen. Det stannar på din telefon eller dator och skickas inte till oss. Du tar bort det med Byt plats eller genom att rensa webbläsarens data."
    . "\n\nBara den som loggar in för att redigera webbplatsen får en cookie, som behövs för inloggningen.",
  'en' => "The website uses no cookies for visitors and shows no advertising. We count visits with our own simple statistics: which pages are visited, where visitors come from (for example Google), whether they use a phone or a computer and how many click Book. The statistics store nothing in your browser, nobody can be followed from one day to the next and nothing is sent to other companies. We don't load fonts or anything else from other companies either. That is why we don't ask about cookies when you arrive."
    . "\n\nYour pitch number: if you look up your pitch or cabin on the On site page, the number is saved in your browser so you don't have to type it again. It stays on your phone or computer and is not sent to us. You can remove it with Change or by clearing your browser data."
    . "\n\nOnly people who log in to edit the website get a cookie, which is needed for the login.",
  'de' => 'Die Website verwendet keine Cookies für Besucher und zeigt keine Werbung. Wir zählen die Besuche mit einer eigenen, einfachen Statistik: welche Seiten besucht werden, woher die Besucher kommen (zum Beispiel von Google), ob mit Handy oder Computer und wie viele auf Buchen klicken. Die Statistik speichert nichts in deinem Browser, niemand kann von einem Tag zum nächsten verfolgt werden, und nichts wird an andere Unternehmen geschickt. Wir laden auch keine Schriftarten oder anderes von anderen Unternehmen. Deshalb fragen wir nicht nach Cookies, wenn du hierherkommst.'
    . "\n\nDeine Platznummer: Wenn du auf der Seite Vor Ort deinen Platz oder deine Hütte suchst, wird die Nummer in deinem Browser gespeichert, damit du sie nicht noch einmal eingeben musst. Sie bleibt auf deinem Handy oder Computer und wird nicht an uns geschickt. Du entfernst sie mit Ändern oder indem du die Browserdaten löschst."
    . "\n\nNur wer sich anmeldet, um die Website zu bearbeiten, bekommt ein Cookie, das für die Anmeldung nötig ist.",
];

$sv = $read("$in/site.json");
if (str_contains((string)($sv['pages']['integritet']['sections'][0]['text'] ?? ''), 'platsnummer')) exit("Texten nämner redan platsnumret. Inget gjort.\n");
if (($sv['pages']['integritet']['sections'][0]['title'] ?? '') !== 'Cookies och statistik') exit("Avsnitt 0 är inte Cookies och statistik. Inget gjort.\n");
$sv['pages']['integritet']['sections'][0]['text'] = $text['sv'];
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar\n";
$now = date('c');
foreach (['en', 'de'] as $l) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $site['pages']['integritet']['sections'][0]['text'] = $text[$l];
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $store[$key] = ['text' => $text[$l], 'source' => $text['sv'], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
