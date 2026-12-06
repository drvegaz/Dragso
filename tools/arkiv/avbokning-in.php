<?php
// Avbokningsformuläret (Mattias 2026-12-06: fanns på gamla /avbokning men föll bort när Avbokning slogs ihop med
// Bokningsregler). Formuläret självt (id avbokning, cms-core 1.30: mejlar inte uppgifterna, sparas 60 dagar) ligger i
// cms/site/formular-start.json. Det här skriptet ändrar innehållet på sv/en/de:
//   - Bokningsregler: avsnittet "Avboka din bokning" (formuläret) direkt efter Avbokningsregler, en rad om formuläret
//     sist i Avbokningsregler, och "Avbokning sker skriftligt …" i Vid bokning pekar på formuläret.
//   - Integritet: avsnittet "När du avbokar" före "Dina rättigheter" (avsnitten saknar id, så översättningarna för
//     avsnitt 3 och 4 flyttas ett steg).
// Stoppar utan att ändra något om innehållet inte ser ut som väntat (t.ex. redan inlagt).
//
//   php tools/arkiv/avbokning-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/arkiv/avbokning-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
$L = ['sv', 'en', 'de'];
$trad = ['sv' => $read("$in/site.json"), 'en' => $read("$in/site.en.json"), 'de' => $read("$in/site.de.json")];
$store = ['en' => $read("$inI18n/en.json"), 'de' => $read("$inI18n/de.json")];
$tid = date('Y-m-d\TH:i:sP');
$by = ['en' => 'mattias', 'de' => 'mattias (AI-utkast)'];

// ---- Bokningsregler ----
$B = 'pages.bokningsregler.sections';
$index = function (array $sections, string $id): int {
  foreach ($sections as $i => $s) if (($s['id'] ?? '') === $id) return $i;
  throw new RuntimeException("Avsnittet $id saknas");
};
$gammal = [
  'sv' => 'Avbokning sker skriftligt till receptionen, se [Kontakt](kontakt).',
  'en' => 'Cancellations are made in writing to reception, see [Contact](kontakt).',
  'de' => 'Stornierungen erfolgen schriftlich an die Rezeption, siehe [Kontakt](kontakt).',
];
$ny = [
  'sv' => 'Avbokning sker skriftligt med formuläret under Avbokningsregler.',
  'en' => 'Cancellations are made in writing using the form under Cancellation policy.',
  'de' => 'Stornierungen erfolgen schriftlich über das Formular unter Stornierungsbedingungen.',
];
$rad = [
  'sv' => 'Avboka med formuläret nedan.',
  'en' => 'To cancel, use the form below.',
  'de' => 'Zum Stornieren nutzt ihr das Formular unten.',
];
$rubrik = ['sv' => 'Avboka din bokning', 'en' => 'Cancel your booking', 'de' => 'Buchung stornieren'];

// ---- Integritet ----
$I = 'pages.integritet.sections';
$integritet = [
  'sv' => ['title' => 'När du avbokar', 'text' => "Avbokar du med formuläret under Bokningsregler lämnar du namn, fakturanummer, e-post och telefon, och om du ska få pengar tillbaka även bank och kontonummer. Avbokar du på grund av sjukdom kan du bifoga ett läkarintyg. Det är en hälsouppgift, och vi använder det bara om du godkänner det i formuläret och bara för att pröva återbetalningen.\nUppgifterna skickas inte med e-post. De sparas i vårt webbsystem, där bara receptionen kommer åt dem, och raderas när ärendet är klart, senast efter 60 dagar."],
  'en' => ['title' => 'When you cancel', 'text' => "If you cancel using the form under Booking rules, you give your name, invoice number, email and phone number, and, if you are due a refund, your bank and account number. If you cancel because of illness, you can attach a medical certificate. This is health information, and we only use it if you agree to it in the form, and only to assess the refund.\nThe details are not sent by email. They are stored in our web system, where only reception can see them, and deleted when the matter is closed, after 60 days at the latest."],
  'de' => ['title' => 'Wenn du stornierst', 'text' => "Wenn du über das Formular unter Buchungsregeln stornierst, gibst du Namen, Rechnungsnummer, E-Mail und Telefon an und, falls du Geld zurückbekommst, auch Bank und Kontonummer. Wenn du wegen Krankheit stornierst, kannst du ein ärztliches Attest anhängen. Das ist eine Gesundheitsangabe, und wir verwenden es nur, wenn du im Formular zustimmst, und nur, um die Rückerstattung zu prüfen.\nDie Angaben werden nicht per E-Mail verschickt. Sie werden in unserem Websystem gespeichert, wo nur die Rezeption sie sieht, und gelöscht, wenn der Fall abgeschlossen ist, spätestens nach 60 Tagen."],
];

// ---- Kontroller: allt som väntat på alla språk, innan något ändras ----
foreach ($L as $l) {
  $s = $trad[$l]['pages']['bokningsregler']['sections'];
  if (in_array('avboka', array_column($s, 'id'), true)) exit("Avsnittet avboka finns redan ($l), inget ändrat.\n");
  $vb = $s[$index($s, 'ae1c2c17')]['body'];
  if (substr_count($vb, $gammal[$l]) !== 1) exit("Raden om skriftlig avbokning ser inte ut som väntat ($l), inget ändrat.\n");
  $ig = $trad[$l]['pages']['integritet']['sections'];
  if (count($ig) !== 5) exit("Integritetssidan har inte fem avsnitt längre ($l), inget ändrat.\n");
}
if ($trad['sv']['pages']['integritet']['sections'][4]['title'] !== 'Dina rättigheter') exit("Avsnitt 4 på Integritet är inte Dina rättigheter, inget ändrat.\n");

// ---- Ändra ----
foreach ($L as $l) {
  $s = &$trad[$l]['pages']['bokningsregler']['sections'];
  $vb = $index($s, 'ae1c2c17');
  $s[$vb]['body'] = str_replace($gammal[$l], $ny[$l], $s[$vb]['body']);
  $ar = $index($s, 'ab8605f0');
  $s[$ar]['body'] = rtrim($s[$ar]['body']) . "\n\n" . $rad[$l];
  array_splice($s, $ar + 1, 0, [['id' => 'avboka', 'type' => 'formular', 'title' => $rubrik[$l], 'form' => 'avbokning']]);
  unset($s);
  $ig = &$trad[$l]['pages']['integritet']['sections'];
  array_splice($ig, 3, 0, [$integritet[$l]]);
  unset($ig);
}

// Översättningarna: integritetens avsnitt 4 → 5 och 3 → 4 (bakifrån), sedan de nya och ändrade texterna.
foreach (['en', 'de'] as $l) {
  foreach ([4, 3] as $n) foreach (['title', 'text'] as $f) {
    if (isset($store[$l]["$I.$n.$f"])) { $store[$l]["$I." . ($n + 1) . ".$f"] = $store[$l]["$I.$n.$f"]; unset($store[$l]["$I.$n.$f"]); }
  }
  $sv = $trad['sv'];
  $satt = function (string $nyckel, string $text, string $kalla) use (&$store, $l, $tid, $by) {
    $store[$l][$nyckel] = ['text' => $text, 'source' => $kalla, 'status' => 'approved', 'by' => $by[$l], 'at' => $tid];
  };
  $svS = $sv['pages']['bokningsregler']['sections'];
  $lS = $trad[$l]['pages']['bokningsregler']['sections'];
  foreach (['ae1c2c17', 'ab8605f0'] as $id) $satt("$B.@$id.body", $lS[$index($lS, $id)]['body'], $svS[$index($svS, $id)]['body']);
  $satt("$B.@avboka.title", $rubrik[$l], $rubrik['sv']);
  foreach (['title', 'text'] as $f) $satt("$I.3.$f", $integritet[$l][$f], $integritet['sv'][$f]);
}

file_put_contents("$out/site.json", $enc($trad['sv']));
file_put_contents("$out/site.js", $js($trad['sv']));
foreach (['en', 'de'] as $l) {
  file_put_contents("$out/site.$l.json", $enc($trad[$l]));
  file_put_contents("$out/site.$l.js", $js($trad[$l], 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  file_put_contents("$outI18n/$l.json", $enc($store[$l]));
}
echo "Bokningsregler: formuläret efter Avbokningsregler, två texter ändrade. Integritet: När du avbokar (översättningarna flyttade).\n";
