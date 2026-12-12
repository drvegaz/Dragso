<?php
// Formulären på engelska och tyska (cms-core 2.8, Mattias 2026-12-12): lägger in översättningarna av Skicka en förfrågan,
// Avbokning och formulärens fasta texter (formular.ui.*) i cms/storage/i18n/{en,de}.json, godkända, AI-utkast.
// Rör inte en nyckel som redan har en översättning (Andreas kan ha skrivit en egen). Källtexten tas från formulären
// som de är nu (form_translate_fields), så en text som har ändrats i CMS:et hoppas över och syns som saknad under Språk.
//
//   php tools/formular-oversattning-in.php <i18n-mapp> [<formular.json från servern>]
declare(strict_types=1);
$dir = $argv[1] ?? exit("Användning: php tools/formular-oversattning-in.php <i18n-mapp> [<formular.json>]\n");
$formsFile = $argv[2] ?? null;
require dirname(__DIR__) . '/cms/lib.php';
require_once dirname(__DIR__) . '/cms/modules/formular/functions.php';

// Formulären som servern har (Andreas kan ha ändrat dem), annars startformulären.
if ($formsFile) {
  $list = json_decode((string)file_get_contents($formsFile), true, 512, JSON_THROW_ON_ERROR);
  $forms = array_map('form_normalize', $list);
} else $forms = forms_load();
$kallor = [];
foreach ($forms as $f) if ($f['active'] && $f['page'] !== '' && !form_main_language_only($f)) $kallor += form_text_keys($f);
foreach (FORM_UI as $k => $v) if ($k !== 'honeypot') $kallor["formular.ui.$k"] = $v;

$b = 'formular.@bokningsforfragan';
$a = 'formular.@avbokning';
// [svenska källan, engelska, tyska]. Källan kontrolleras mot formuläret.
$T = [
  "$b.title" => ['Skicka en förfrågan', 'Send an enquiry', 'Anfrage senden'],
  "$b.intro" => ['Har du frågor om boende, grupper, bastuflotten eller något annat? Skriv till oss, så svarar vi så snart vi kan. Det här är en förfrågan, inte en bokning.',
    'Do you have questions about accommodation, groups, the sauna raft or anything else? Write to us and we will reply as soon as we can. This is an enquiry, not a booking.',
    'Hast du Fragen zu Unterkünften, Gruppen, dem Saunafloß oder etwas anderem? Schreib uns, wir antworten so schnell wie möglich. Dies ist eine Anfrage, keine Buchung.'],
  "$b.button" => ['Skicka förfrågan', 'Send enquiry', 'Anfrage senden'],
  "$b.success" => ['Tack! Vi har fått din förfrågan och svarar så snart vi kan.', 'Thank you! We have received your enquiry and will reply as soon as we can.',
    'Danke! Wir haben deine Anfrage erhalten und antworten so schnell wie möglich.'],
  "$b.fields.@namn.label" => ['Namn', 'Name', 'Name'],
  "$b.fields.@epost.label" => ['E-post', 'Email', 'E-Mail'],
  "$b.fields.@telefon.label" => ['Telefon', 'Phone', 'Telefon'],
  "$b.fields.@typ.label" => ['Vad gäller det?', 'What is it about?', 'Worum geht es?'],
  "$b.fields.@typ.options.0" => ['Stuga', 'Cabin', 'Hütte'],
  "$b.fields.@typ.options.1" => ['Campingplats eller ställplats', 'Camping pitch or motorhome pitch', 'Campingplatz oder Wohnmobilstellplatz'],
  "$b.fields.@typ.options.2" => ['Bastuflotten', 'The sauna raft', 'Das Saunafloß'],
  "$b.fields.@typ.options.3" => ['Grupp, förening eller företag', 'Group, club or company', 'Gruppe, Verein oder Firma'],
  "$b.fields.@typ.options.4" => ['Annat', 'Other', 'Sonstiges'],
  "$b.fields.@datum.label" => ['Datum', 'Dates', 'Datum'],
  "$b.fields.@datum.help" => ['När vill du komma, och hur länge?', 'When would you like to come, and for how long?', 'Wann möchtest du kommen, und wie lange?'],
  "$b.fields.@datum.placeholder" => ['Till exempel 4–7 juli', 'For example 4–7 July', 'Zum Beispiel 4.–7. Juli'],
  "$b.fields.@antal.label" => ['Antal personer', 'Number of people', 'Anzahl Personen'],
  "$b.fields.@meddelande.label" => ['Meddelande', 'Message', 'Nachricht'],

  "$a.title" => ['Avbokning och återbetalning', 'Cancellation and refund', 'Stornierung und Rückerstattung'],
  "$a.button" => ['Skicka avbokningen', 'Send cancellation', 'Stornierung senden'],
  "$a.success" => ['Tack! Receptionen har fått din avbokning och hör av sig om eventuell återbetalning.',
    'Thank you! Reception has received your cancellation and will contact you about any refund.',
    'Danke! Die Rezeption hat deine Stornierung erhalten und meldet sich wegen einer möglichen Rückerstattung.'],
  "$a.fields.@fornamn.label" => ['Förnamn', 'First name', 'Vorname'],
  "$a.fields.@efternamn.label" => ['Efternamn', 'Last name', 'Nachname'],
  "$a.fields.@faktura.label" => ['Fakturanummer', 'Invoice number', 'Rechnungsnummer'],
  "$a.fields.@faktura.help" => ['Står på fakturan och i bokningsbekräftelsen.', 'Shown on the invoice and in the booking confirmation.',
    'Steht auf der Rechnung und in der Buchungsbestätigung.'],
  "$a.fields.@epost.label" => ['E-post', 'Email', 'E-Mail'],
  "$a.fields.@telefon.label" => ['Telefon', 'Phone', 'Telefon'],
  "$a.fields.@bank.label" => ['Bank', 'Bank', 'Bank'],
  "$a.fields.@bank.placeholder" => ['T.ex. Swedbank', 'E.g. Swedbank', 'Z. B. Swedbank'],
  "$a.fields.@konto.label" => ['Clearing- och kontonummer', 'Account number (with clearing number, or IBAN and BIC)', 'Kontonummer (mit Clearingnummer, oder IBAN und BIC)'],
  "$a.fields.@konto.help" => ['Dit vi betalar tillbaka, om du har rätt till återbetalning.', 'Where we pay the money back, if you are entitled to a refund.',
    'Wohin wir das Geld zurückzahlen, wenn du Anspruch auf eine Rückerstattung hast.'],
  "$a.fields.@konto.placeholder" => ['T.ex. 8327-9 123 456 789-0', 'E.g. 8327-9 123 456 789-0 or an IBAN', 'Z. B. eine IBAN'],
  "$a.fields.@intyg.label" => ['Läkarintyg', 'Medical certificate', 'Ärztliches Attest'],
  "$a.fields.@intyg.help" => ['Om du avbokar på grund av sjukdom eller olycksfall senare än 15 dagar före ankomst. PDF eller foto.',
    'If you cancel because of illness or an accident later than 15 days before arrival. PDF or photo.',
    'Wenn du wegen Krankheit oder eines Unfalls später als 15 Tage vor der Ankunft stornierst. PDF oder Foto.'],
  "$a.fields.@meddelande.label" => ['Övrigt', 'Other information', 'Sonstiges'],
  "$a.fields.@samtycke.label" => ['Jag godkänner att Dragsö Camping använder uppgifterna, och ett bifogat läkarintyg, för att hantera avbokningen.',
    'I agree that Dragsö Camping may use this information, and any attached medical certificate, to handle the cancellation.',
    'Ich bin damit einverstanden, dass Dragsö Camping diese Angaben und ein beigefügtes ärztliches Attest zur Bearbeitung der Stornierung verwendet.'],
  "$a.fields.@samtycke.help" => ['Uppgifterna mejlas inte. De finns bara hos receptionen och raderas när ärendet är klart, senast efter 60 dagar.',
    'The information is not sent by email. Only reception has it, and it is deleted when the matter is closed, after 60 days at the latest.',
    'Die Angaben werden nicht per E-Mail verschickt. Nur die Rezeption hat sie, und sie werden gelöscht, wenn die Sache erledigt ist, spätestens nach 60 Tagen.'],

  'formular.ui.optional' => ['(frivilligt)', '(optional)', '(freiwillig)'],
  'formular.ui.choose' => ['Välj …', 'Choose …', 'Bitte wählen …'],
  'formular.ui.inactive' => ['Formuläret tar inte emot några inskick just nu.', 'The form is not accepting submissions right now.', 'Das Formular nimmt im Moment keine Anfragen an.'],
  'formular.ui.failed' => ['Något gick fel när formuläret skulle skickas. Försök igen, eller kontakta oss på annat sätt.',
    'Something went wrong when sending the form. Please try again, or contact us another way.',
    'Beim Senden des Formulars ist etwas schiefgegangen. Bitte versuch es noch einmal oder kontaktiere uns auf anderem Weg.'],
  'formular.ui.offline' => ['Kunde inte skicka formuläret. Kontrollera anslutningen och försök igen.', 'Could not send the form. Check your connection and try again.',
    'Das Formular konnte nicht gesendet werden. Prüfe deine Verbindung und versuch es noch einmal.'],
  'formular.ui.token_bad' => ['Formuläret kunde inte kontrolleras. Ladda om sidan och försök igen.', 'The form could not be verified. Reload the page and try again.',
    'Das Formular konnte nicht geprüft werden. Lade die Seite neu und versuch es noch einmal.'],
  'formular.ui.token_fast' => ['Formuläret skickades för snabbt. Vänta någon sekund och försök igen.', 'The form was sent too quickly. Wait a second and try again.',
    'Das Formular wurde zu schnell gesendet. Warte einen Moment und versuch es noch einmal.'],
  'formular.ui.token_old' => ['Sidan har varit öppen länge. Kontrollera uppgifterna och skicka igen.', 'The page has been open for a long time. Check the details and send again.',
    'Die Seite war lange geöffnet. Prüfe die Angaben und sende das Formular noch einmal.'],
  'formular.ui.required' => ['Fyll i "{fält}".', 'Please fill in "{fält}".', 'Bitte fülle „{fält}“ aus.'],
  'formular.ui.choose_option' => ['Välj ett alternativ i "{fält}".', 'Please choose an option in "{fält}".', 'Bitte wähle eine Option bei „{fält}“.'],
  'formular.ui.consent' => ['Kryssa i "{fält}".', 'Please tick "{fält}".', 'Bitte kreuze „{fält}“ an.'],
  'formular.ui.attach_file' => ['Bifoga en fil i "{fält}".', 'Please attach a file in "{fält}".', 'Bitte füge bei „{fält}“ eine Datei bei.'],
  'formular.ui.attach_image' => ['Bifoga en bild i "{fält}".', 'Please attach a picture in "{fält}".', 'Bitte füge bei „{fält}“ ein Bild bei.'],
  'formular.ui.bad_chars' => ['"{fält}" innehåller otillåtna tecken.', '"{fält}" contains characters that are not allowed.', '„{fält}“ enthält unzulässige Zeichen.'],
  'formular.ui.too_long' => ['"{fält}" får vara högst {max} tecken.', '"{fält}" can be at most {max} characters.', '„{fält}“ darf höchstens {max} Zeichen lang sein.'],
  'formular.ui.email' => ['Ange en giltig e-postadress.', 'Please enter a valid email address.', 'Bitte gib eine gültige E-Mail-Adresse an.'],
  'formular.ui.tel' => ['Ange ett giltigt telefonnummer.', 'Please enter a valid phone number.', 'Bitte gib eine gültige Telefonnummer an.'],
  'formular.ui.too_many' => ['Det har kommit många inskick från din anslutning. Vänta en kvart och försök igen.',
    'We have received many submissions from your connection. Wait fifteen minutes and try again.',
    'Von deiner Verbindung sind viele Anfragen gekommen. Warte eine Viertelstunde und versuch es noch einmal.'],
  'formular.ui.file_failed' => ['Filen kunde inte laddas upp. Försök igen.', 'The file could not be uploaded. Please try again.', 'Die Datei konnte nicht hochgeladen werden. Bitte versuch es noch einmal.'],
  'formular.ui.file_big' => ['Filen är för stor (max {max} MB).', 'The file is too large (max {max} MB).', 'Die Datei ist zu groß (max. {max} MB).'],
  'formular.ui.pdf_big' => ['PDF:en är för stor (max {max} MB).', 'The PDF is too large (max {max} MB).', 'Die PDF ist zu groß (max. {max} MB).'],
  'formular.ui.file_unreadable' => ['Filen är varken en PDF eller en bild som går att läsa (JPG, PNG eller WEBP).',
    'The file is neither a PDF nor a readable picture (JPG, PNG or WEBP).', 'Die Datei ist weder eine PDF noch ein lesbares Bild (JPG, PNG oder WEBP).'],
  'formular.ui.image_failed' => ['Bilden kunde inte laddas upp. Försök igen.', 'The picture could not be uploaded. Please try again.', 'Das Bild konnte nicht hochgeladen werden. Bitte versuch es noch einmal.'],
  'formular.ui.image_big' => ['Bilden är för stor (max {max} MB).', 'The picture is too large (max {max} MB).', 'Das Bild ist zu groß (max. {max} MB).'],
  'formular.ui.image_unreadable' => ['Filen är inte en bild som går att läsa (JPG, PNG eller WEBP).', 'The file is not a readable picture (JPG, PNG or WEBP).',
    'Die Datei ist kein lesbares Bild (JPG, PNG oder WEBP).'],
  'formular.ui.image_pixels' => ['Bilden har för hög upplösning. Prova att ta en skärmbild av den och skicka den i stället.',
    'The picture has too high a resolution. Try taking a screenshot of it and sending that instead.',
    'Das Bild hat eine zu hohe Auflösung. Mach am besten einen Screenshot davon und sende diesen.'],
];

$now = date('c');
foreach (['en' => 1, 'de' => 2] as $code => $col) {
  $file = "$dir/$code.json";
  $store = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
  $ny = $fanns = $andrad = 0;
  foreach ($T as $k => $row) {
    if (!isset($kallor[$k])) continue;   // formuläret eller fältet finns inte (längre)
    if ($kallor[$k] !== $row[0]) { $andrad++; echo "  ändrad i CMS:et, hoppar över: $k\n"; continue; }
    if (isset($store[$k]['text'])) { $fanns++; continue; }
    $store[$k] = ['text' => $row[$col], 'source' => $row[0], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    $ny++;
  }
  $saknas = array_diff(array_keys($kallor), array_keys($T));
  foreach ($saknas as $k) echo "  ingen översättning i skriptet: $k\n";
  file_put_contents($file, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
  echo "$code: $ny nya, $fanns fanns redan, $andrad ändrade i CMS:et\n";
}
