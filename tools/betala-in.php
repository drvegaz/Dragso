<?php
// Sidan Betala faktura (betala.php, Andreas 2026-12-10): lägger in pages.betala på sv/en/de och översättningarna
// (godkända, AI-utkast). Länken går till Flywires egen betalsida med Dragsös mottagarkod (samma som på gamla
// dragsocamping.com/payment). Rör inget om pages.betala redan finns.
//
//   php tools/betala-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/betala-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

$url = 'https://payment.flywire.com/pay/payment?destination=DRA';
$sidor = [
  'sv' => [
    'title' => 'Betala faktura',
    'summary' => 'Betala din faktura från Dragsö Camping & Stugby från ett annat land, via Flywire.',
    'lead' => 'Bor du utomlands och har fått en faktura från oss? Då kan du betala den hos Flywire, som tar emot betalningar från andra länder.',
    'cta' => 'Betala hos Flywire',
    'sections' => [
      ['title' => 'Så här betalar du', 'text' => 'Knappen tar dig till Flywires betalsida för Dragsö Camping & Stugby. Skriv in beloppet i kronor som det står på fakturan, välj landet du betalar från och följ stegen.'],
      ['title' => 'Om Flywire', 'text' => 'Betalningen görs på Flywires webbplats, och där gäller Flywires villkor och integritetspolicy. Ingenting från Flywire laddas på vår webbplats.'],
    ],
  ],
  'en' => [
    'title' => 'Pay your invoice',
    'summary' => 'Pay your invoice from Dragsö Camping & Stugby from abroad, through Flywire.',
    'lead' => 'Do you live abroad and have an invoice from us? You can pay it with Flywire, which handles payments from other countries.',
    'cta' => 'Pay with Flywire',
    'sections' => [
      ['title' => 'How to pay', 'text' => "The button takes you to Flywire's payment page for Dragsö Camping & Stugby. Enter the amount in Swedish kronor as shown on the invoice, choose the country you are paying from and follow the steps."],
      ['title' => 'About Flywire', 'text' => "The payment is made on Flywire's website, where Flywire's terms and privacy policy apply. Nothing from Flywire is loaded on our website."],
    ],
  ],
  'de' => [
    'title' => 'Rechnung bezahlen',
    'summary' => 'Bezahle deine Rechnung von Dragsö Camping & Stugby aus dem Ausland, über Flywire.',
    'lead' => 'Du wohnst im Ausland und hast eine Rechnung von uns bekommen? Dann kannst du sie über Flywire bezahlen, das Zahlungen aus anderen Ländern annimmt.',
    'cta' => 'Mit Flywire bezahlen',
    'sections' => [
      ['title' => 'So bezahlst du', 'text' => 'Der Button führt dich zur Zahlungsseite von Flywire für Dragsö Camping & Stugby. Gib den Betrag in Kronen ein, wie er auf der Rechnung steht, wähle das Land, aus dem du bezahlst, und folge den Schritten.'],
      ['title' => 'Über Flywire', 'text' => 'Die Zahlung erfolgt auf der Website von Flywire, dort gelten die Bedingungen und die Datenschutzerklärung von Flywire. Auf unserer Website wird nichts von Flywire geladen.'],
    ],
  ],
];

// Alla textfält som nycklar (pages.betala.title, pages.betala.sections.0.text …).
$platt = function (array $a, string $pre) use (&$platt): array {
  $r = [];
  foreach ($a as $k => $v) is_array($v) ? $r += $platt($v, "$pre.$k") : $r["$pre.$k"] = $v;
  return $r;
};

$sv = $read("$in/site.json");
if (isset($sv['pages']['betala'])) exit("pages.betala finns redan. Inget gjort.\n");
$sv['pages']['betala'] = $sidor['sv'] + ['url' => $url];
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: klar\n";
$now = date('c');
$kallor = $platt($sidor['sv'], 'pages.betala');
foreach (['en', 'de'] as $l) {
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  foreach ($platt($sidor[$l], 'pages.betala') as $k => $t)
    $store[$k] = ['text' => $t, 'source' => $kallor[$k], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  if (is_file("$in/site.$l.json")) {
    $site = $read("$in/site.$l.json");
    $site['pages']['betala'] = $sidor[$l] + ['url' => $url];
    file_put_contents("$out/site.$l.json", $enc($site));
    file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  }
  echo "$l: klar\n";
}
