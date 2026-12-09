<?php
// Felanmälan på gästens språk (felanmalan.php). Formuläret i CMS:et är på svenska. Sidan visar texterna på engelska
// eller tyska om mobilen är inställd på det, men skickar in de svenska värdena, så att receptionen alltid får ärendet
// på svenska. Nyckeln är den svenska texten exakt som i formuläret (cms/site/formular-start.json) eller på sidan.
// Ändras en text i formuläret måste den ändras här också, annars visas den på svenska.
$platser = [
  'Östra servicehuset nr 1 (gamla)' => ['East service building no. 1 (old)', 'Servicegebäude Ost Nr. 1 (alt)'],
  'Östra servicehuset nr 2' => ['East service building no. 2', 'Servicegebäude Ost Nr. 2'],
  'Östra servicehuset nr 3' => ['East service building no. 3', 'Servicegebäude Ost Nr. 3'],
  'Östra servicehuset nr 4' => ['East service building no. 4', 'Servicegebäude Ost Nr. 4'],
  'Centrala servicehuset FC1' => ['Central service building FC1', 'Zentrales Servicegebäude FC1'],
  'Centrala servicehuset FC2' => ['Central service building FC2', 'Zentrales Servicegebäude FC2'],
  'Västra servicehuset nr 1' => ['West service building no. 1', 'Servicegebäude West Nr. 1'],
  'Västra servicehuset nr 2' => ['West service building no. 2', 'Servicegebäude West Nr. 2'],
  'Västra servicehuset nr 3' => ['West service building no. 3', 'Servicegebäude West Nr. 3'],
  'Västra servicehuset nr 4' => ['West service building no. 4', 'Servicegebäude West Nr. 4'],
  'Stuga' => ['Cabin', 'Hütte'],
  'Campingplats' => ['Campsite', 'Stellplatz'],
  'Annan plats' => ['Somewhere else', 'Anderer Ort'],
];
$texter = [
  // Sidan
  'Start' => ['Home', 'Start'], 'Kontakt' => ['Contact', 'Kontakt'],
  'Felanmälan' => ['Report a fault', 'Störung melden'],
  'Är något trasigt, slut eller inte städat? Berätta, så åtgärdar vi det så snart vi kan. Vid akuta fel, till exempel vattenläcka eller strömavbrott, ring receptionen direkt.'
    => ['Is something broken, empty or not cleaned? Let us know and we will fix it as soon as we can. For urgent problems, such as a water leak or a power cut, call reception right away.',
        'Ist etwas kaputt, leer oder nicht gereinigt? Sagen Sie uns Bescheid, wir kümmern uns so schnell wie möglich darum. Bei dringenden Störungen, zum Beispiel Wasserschaden oder Stromausfall, rufen Sie bitte direkt die Rezeption an.'],
  'Du står vid' => ['You are at', 'Sie sind hier'],
  'Fel plats? Ändra' => ['Wrong place? Change', 'Falscher Ort? Ändern'],
  'Står du i ett servicehus? Skanna QR-koden på väggen, så fylls rätt servicehus i åt dig.'
    => ['In a service building? Scan the QR code on the wall and the right building is filled in for you.',
        'Sind Sie in einem Servicegebäude? Scannen Sie den QR-Code an der Wand, dann wird das richtige Gebäude automatisch eingetragen.'],
  // Fälten
  'Var är det?' => ['Where is it?', 'Wo ist es?'],
  'Vad gäller det?' => ['What is it about?', 'Worum geht es?'],
  'Vad har hänt?' => ['What has happened?', 'Was ist passiert?'],
  'Nummer' => ['Number', 'Nummer'],
  'Numret på duschen, toaletten, maskinen, stugan eller platsen, om det finns ett.'
    => ['The number of the shower, toilet, machine, cabin or pitch, if there is one.', 'Die Nummer der Dusche, Toilette, Maschine, Hütte oder des Stellplatzes, falls vorhanden.'],
  'Till exempel dusch 3 eller stuga 34' => ['For example shower 3 or cabin 34', 'Zum Beispiel Dusche 3 oder Hütte 34'],
  'Beskriv gärna mer' => ['Tell us more', 'Beschreiben Sie es gern genauer'],
  'Bild' => ['Photo', 'Foto'],
  'Ta gärna en bild av felet.' => ['A photo of the problem helps.', 'Ein Foto der Störung hilft uns.'],
  'Namn' => ['Name', 'Name'],
  'Telefon' => ['Phone', 'Telefon'],
  'Om vi behöver nå dig.' => ['In case we need to reach you.', 'Falls wir Sie erreichen müssen.'],
  'E-post' => ['Email', 'E-Mail'],
  'Vill du få besked när det är fixat? Skriv din e-post, så mejlar vi när det är åtgärdat. Vi använder den bara till det.'
    => ['Want to know when it is fixed? Enter your email and we will let you know. We only use it for that.',
        'Möchten Sie Bescheid bekommen, wenn es behoben ist? Geben Sie Ihre E-Mail-Adresse an, dann schreiben wir Ihnen. Wir verwenden sie nur dafür.'],
  '(frivilligt)' => ['(optional)', '(freiwillig)'],
  'Välj …' => ['Choose …', 'Bitte wählen …'],
  'Skicka felanmälan' => ['Send report', 'Meldung senden'],
  'Tack! Receptionen har fått din felanmälan och tittar på det så snart vi kan.'
    => ['Thank you! Reception has received your report and will look at it as soon as we can.', 'Danke! Die Rezeption hat Ihre Meldung erhalten und kümmert sich so schnell wie möglich darum.'],
  // Vad gäller det?
  'Toalett' => ['Toilet', 'Toilette'], 'Urinoar' => ['Urinal', 'Urinal'], 'Dusch' => ['Shower', 'Dusche'], 'Familjedusch' => ['Family shower', 'Familiendusche'],
  'Handfat' => ['Wash basin', 'Waschbecken'], 'Bastu' => ['Sauna', 'Sauna'], 'Tvättmaskin' => ['Washing machine', 'Waschmaschine'],
  'Torktumlare' => ['Tumble dryer', 'Wäschetrockner'], 'Kök' => ['Kitchen', 'Küche'], 'Diskrum' => ['Washing-up room', 'Spülraum'],
  'Diskmaskin' => ['Dishwasher', 'Geschirrspüler'], 'Ugn' => ['Oven', 'Backofen'], 'Latrin' => ['Chemical toilet disposal', 'Chemietoiletten-Entsorgung'],
  'Kortläsare' => ['Card reader', 'Kartenleser'], 'El' => ['Electricity', 'Strom'], 'Vatten eller avlopp' => ['Water or drain', 'Wasser oder Abfluss'],
  'Värme eller kyla' => ['Heating or cooling', 'Heizung oder Kühlung'], 'Wifi' => ['Wi-Fi', 'WLAN'], 'Annat' => ['Something else', 'Etwas anderes'],
  // Vad har hänt?
  'Toalettpapper slut' => ['Out of toilet paper', 'Toilettenpapier leer'], 'Hushållspapper slut' => ['Out of paper towels', 'Küchenpapier leer'],
  'Behöver städas' => ['Needs cleaning', 'Muss gereinigt werden'], 'Inget varmvatten' => ['No hot water', 'Kein warmes Wasser'],
  'Inget vatten' => ['No water', 'Kein Wasser'], 'Munstycket är trasigt' => ['The nozzle is broken', 'Die Düse ist kaputt'],
  'Kortläsarens lampa är svart' => ['The card reader light is off', 'Die Lampe am Kartenleser ist aus'],
  'Luckan går inte att öppna' => ['The door will not open', 'Die Tür lässt sich nicht öffnen'],
  'Fungerar inte' => ['Does not work', 'Funktioniert nicht'], 'Något är trasigt' => ['Something is broken', 'Etwas ist kaputt'],
  // Rutorna, fotot och akut (2026-12-09)
  'Välj vad det gäller.' => ['Choose what it is about.', 'Wählen Sie, worum es geht.'],
  'Välj vad som har hänt.' => ['Choose what has happened.', 'Wählen Sie, was passiert ist.'],
  '+ Lägg till foto' => ['+ Add a photo', '+ Foto hinzufügen'], 'Byt foto' => ['Change photo', 'Foto ändern'],
  'Akut? Ring receptionen' => ['Urgent? Call reception', 'Dringend? Rufen Sie die Rezeption an'],
];
$out = ['en' => [], 'de' => []];
foreach ($platser + $texter as $sv => [$en, $de]) { $out['en'][$sv] = $en; $out['de'][$sv] = $de; }
return $out;
