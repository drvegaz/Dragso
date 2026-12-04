<?php
// Vanliga frågor från Andreas (2026-12-04): 19 nya frågor sist i pages.vanliga-fragor.items, sv/en/de (översättningarna som
// godkända). Två av hans 21 fanns redan med samma svar (in- och utcheckning, sänglinne och handduk) och läggs inte till.
// Frågorna läggs sist så att de befintliga frågornas översättningsnycklar (…items.<n>.q/a) inte flyttas; sidan visar dem
// under sitt ämne. Finns frågorna redan (känns igen på första frågans text) uppdateras bara svar som ändrats här.
//
//   php tools/fragor-andreas-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]
declare(strict_types=1);
[$_, $in, $inI18n] = $argv + [null, null, null];
$out = $argv[3] ?? $in;
$outI18n = $argv[4] ?? $inI18n;
if (!$in || !$inI18n) exit("Användning: php tools/fragor-andreas-in.php <data-mapp> <i18n-mapp> [<ut-data> <ut-i18n>]\n");
$enc = fn($s) => json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$js = fn($s, $x = '') => "// GENERERAD av cms/ – ändra innehållet via redigeringsläget (?edit).\nwindow.SITE = "
  . str_replace('@', '\\u0040', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)) . ";\n" . $x;
$read = fn($f) => json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);

// [ämne, sida, [sv q, sv a], [en q, en a], [de q, de a]]
$fragor = [
  ['plats', '', ['Vilken plats har mina vänner bokat?', 'Vi får inte lämna ut uppgifter om någon annans bokning, bara om din egen (GDPR). Fråga dina vänner innan ni checkar in om ni vill försöka få platser nära varandra.'],
    ['Which pitch have my friends booked?', 'Because of GDPR we can only give out information about your own booking, not anyone else’s. Ask your friends before check-in if you want to try to get pitches close to each other.'],
    ['Welchen Platz haben meine Freunde gebucht?', 'Wegen der DSGVO dürfen wir nur Auskunft über Ihre eigene Buchung geben, nicht über die anderer. Fragen Sie Ihre Freunde vor dem Check-in, wenn Sie versuchen möchten, Plätze nahe beieinander zu bekommen.']],
  ['plats', 'skargardstrafiken', ['Hur tar jag mig runt med skärgårdstrafiken?', 'Det finns flera olika turer, så svaret beror på vart du ska. Enklast är att kliva på vid Dragsös brygga och kliva av där igen om du bara vill åka runt i skärgården. Ska du in till Karlskrona centrum kliver du av vid Fisketorget.'],
    ['How do I get around by archipelago boat?', 'There are several different routes, so it depends on where you are going. The easiest is to board at the Dragsö jetty and get off there again if you just want a trip around the archipelago. If you are going to Karlskrona centre, get off at Fisketorget.'],
    ['Wie komme ich mit den Schärenbooten herum?', 'Es gibt mehrere Routen, daher hängt es davon ab, wohin Sie möchten. Am einfachsten steigen Sie am Steg von Dragsö ein und dort wieder aus, wenn Sie nur eine Runde durch die Schären fahren möchten. Ins Zentrum von Karlskrona steigen Sie am Fisketorget aus.']],
  ['plats', 'hitta-hit', ['Går det bussar till Dragsö?', 'Nej. Närmaste busshållplats ligger på grannön Saltö, ungefär 15 minuters promenad från Dragsö.'],
    ['Are there buses to Dragsö?', 'No. The nearest bus stop is on the neighbouring island of Saltö, about a 15-minute walk from Dragsö.'],
    ['Fahren Busse nach Dragsö?', 'Nein. Die nächste Bushaltestelle liegt auf der Nachbarinsel Saltö, etwa 15 Gehminuten von Dragsö entfernt.']],
  ['plats', 'omradeskarta', ['Hur tar jag mig till Brändaholm?', 'Enklast är att gå, Brändaholm ligger här på Dragsö. Missa inte en av Sveriges mest fotograferade platser!'],
    ['How do I get to Brändaholm?', 'The easiest way is to walk – Brändaholm is right here on Dragsö. Don’t miss one of the most photographed places in Sweden!'],
    ['Wie komme ich nach Brändaholm?', 'Am einfachsten zu Fuß – Brändaholm liegt hier auf Dragsö. Verpassen Sie nicht einen der meistfotografierten Orte Schwedens!']],
  ['plats', 'restaurang-butik', ['Måste jag förboka frallor?', 'Nej, på sommaren förbokar vi inte frallor, så det är först till kvarn som gäller. Frallorna säljs i Havsvikens butik.'],
    ['Do I need to pre-order bread rolls?', 'No, in summer we don’t take pre-orders for bread rolls – it’s first come, first served. The rolls are sold in the Havsviken shop.'],
    ['Muss ich Brötchen vorbestellen?', 'Nein, im Sommer nehmen wir keine Vorbestellungen für Brötchen an – wer zuerst kommt, mahlt zuerst. Die Brötchen gibt es im Laden Havsviken.']],
  ['akt', 'sportfiske', ['Var får jag fiska?', 'I havet är fisket fritt, men inte vid badplatserna på Dragsö. Tänk på att du bara får behålla en gädda per dag och att den ska vara mellan 40 och 75 cm lång. Andra gäddor ska tillbaka i havet.'],
    ['Where am I allowed to fish?', 'Fishing in the sea is free, but not at the bathing areas on Dragsö. Remember that you may only keep one pike per day, and it must be between 40 and 75 cm long. Any other pike must go back into the sea.'],
    ['Wo darf ich angeln?', 'Im Meer ist das Angeln frei, aber nicht an den Badestellen auf Dragsö. Denken Sie daran: Sie dürfen nur einen Hecht pro Tag behalten, und er muss zwischen 40 und 75 cm lang sein. Andere Hechte müssen zurück ins Meer.']],
  ['plats', 'omradeskarta', ['Får hunden vara på badstranden?', 'Hundar är välkomna på badplatserna men ska vara kopplade och får inte bada där. Vill hunden bada finns hundbadplatsen nära den lilla badplatsen på norra delen av campingen, se kartan.'],
    ['Can I bring my dog to the beach?', 'Dogs are welcome at the bathing areas but must be kept on a lead and may not swim there. If your dog wants a swim, use the dog beach near the small bathing area in the northern part of the campsite – see the map.'],
    ['Darf mein Hund an den Badestrand?', 'Hunde sind an den Badestellen willkommen, müssen aber angeleint sein und dürfen dort nicht baden. Zum Baden gibt es den Hundestrand bei der kleinen Badestelle im Norden des Campingplatzes – siehe Karte.']],
  ['camping', 'ordningsregler', ['Mellan vilka tider kan man köra in på området?', 'Bommen vid entrén är öppen 06:00–23:00. Efter 23:00 är bommarna låsta.'],
    ['When can I drive into the site?', 'The barrier at the entrance is open 06:00–23:00. After 23:00 the barriers are locked.'],
    ['Wann kann man auf das Gelände fahren?', 'Die Schranke an der Einfahrt ist von 06:00 bis 23:00 Uhr geöffnet. Nach 23:00 Uhr sind die Schranken geschlossen.']],
  ['camping', 'hitta-hit', ['Finns det parkering om vi har med oss mer än en bil?', 'Ja. Sväng höger precis före receptionen, där finns en större parkering där du får stå upp till 24 timmar. Läs skyltarna noga, parkeringen sköts av Karlskrona kommun.'],
    ['Is there parking if we bring more than one car?', 'Yes. Turn right just before reception, where there is a larger car park with parking for up to 24 hours. Read the signs carefully – the car park is run by Karlskrona Municipality.'],
    ['Gibt es Parkplätze, wenn wir mehr als ein Auto dabeihaben?', 'Ja. Biegen Sie kurz vor der Rezeption rechts ab, dort gibt es einen größeren Parkplatz, auf dem Sie bis zu 24 Stunden parken dürfen. Beachten Sie die Schilder – der Parkplatz wird von der Gemeinde Karlskrona betrieben.']],
  ['camping', 'obokningsbara-platser', ['Kan man boka de röda platserna?', 'Nej, de röda platserna går inte att boka. De delas ut i mån av plats och i turordning. Vill du ha en röd plats, kom till receptionen och skriv upp dig på kölistan.'],
    ['Can I book the red pitches?', 'No, the red pitches can’t be booked. They are given out when available, in order of arrival on the waiting list. If you want a red pitch, come to reception and put your name on the list.'],
    ['Kann man die roten Plätze buchen?', 'Nein, die roten Plätze sind nicht buchbar. Sie werden je nach Verfügbarkeit in der Reihenfolge der Warteliste vergeben. Wenn Sie einen roten Platz möchten, tragen Sie sich an der Rezeption in die Warteliste ein.']],
  ['plats', 'internet-access-wifi', ['Finns det internet?', 'Ja, gratis wifi finns på nästan hela området. Vi kan inte lova att det fungerar på just din plats. Räcker det inte där är du välkommen att sitta i matsalen i det centrala servicehuset.'],
    ['Is there internet?', 'Yes, free wifi covers almost the whole site. We can’t guarantee that it works at your particular pitch. If it doesn’t reach you, you are welcome to sit in the dining room in the central service building.'],
    ['Gibt es Internet?', 'Ja, kostenloses WLAN gibt es fast auf dem ganzen Gelände. Wir können nicht garantieren, dass es an Ihrem Platz funktioniert. Reicht es dort nicht, können Sie sich gern in den Speisesaal im zentralen Servicegebäude setzen.']],
  ['camping', 'obokningsbara-platser', ['Kan jag ställa mig i kö för de röda platserna innan jag är på campingen?', 'Nej, du måste vara på Dragsö och anmäla dig i receptionen för att få en röd plats.'],
    ['Can I join the queue for the red pitches before I arrive?', 'No, you need to be on Dragsö and sign up at reception to get a red pitch.'],
    ['Kann ich mich für die roten Plätze anmelden, bevor ich auf dem Campingplatz bin?', 'Nein, Sie müssen auf Dragsö sein und sich an der Rezeption anmelden, um einen roten Platz zu bekommen.']],
  ['camping', '', ['Har ni säsongsplatser?', 'Inte just nu, men det finns en kölista för säsongsplatser som du kan skriva upp dig på i receptionen. Välkommen!'],
    ['Do you have seasonal pitches?', 'Not at the moment, but there is a waiting list for seasonal pitches that you can join at reception. Welcome!'],
    ['Haben Sie Saisonplätze?', 'Derzeit nicht, aber es gibt eine Warteliste für Saisonplätze, in die Sie sich an der Rezeption eintragen können. Willkommen!']],
  ['akt', 'motorbat', ['Kan jag hyra en båt samma dag?', 'Nej, hyrbåtar måste bokas senast dagen innan.'],
    ['Can I rent a boat on the same day?', 'No, rental boats must be booked no later than the day before.'],
    ['Kann ich am selben Tag ein Boot mieten?', 'Nein, Mietboote müssen spätestens am Vortag gebucht werden.']],
  ['boka', 'kontakt', ['Kan jag stanna en natt till på min plats?', 'Det beror på om platsen går att boka, för då kan den redan vara bokad. Kontakta receptionen så hjälper de dig att se vilka möjligheter som finns.'],
    ['Can I stay an extra night at my pitch?', 'It depends on whether the pitch is bookable, because then it may already be booked. Contact reception and they will help you see what is possible.'],
    ['Kann ich eine Nacht länger auf meinem Platz bleiben?', 'Das hängt davon ab, ob der Platz buchbar ist, denn dann kann er bereits gebucht sein. Wenden Sie sich an die Rezeption, dort hilft man Ihnen gern weiter.']],
  ['plats', 'skargardstrafiken', ['Får jag ta med cykel på skärgårdsbåten?', 'Hur många cyklar som får plats varierar mellan båtar och turer, och personalen ombord avgör alltid om cykeln kan följa med på ett säkert sätt. Vi kan därför inte lova att cykeln får plats.'],
    ['Can I take my bike on the archipelago boat?', 'The number of bikes that fit varies between boats and departures, and the crew always decide whether a bike can be carried safely. So we can’t guarantee room for your bike.'],
    ['Darf ich mein Fahrrad auf das Schärenboot mitnehmen?', 'Wie viele Fahrräder Platz haben, ist je nach Boot und Abfahrt unterschiedlich, und die Besatzung entscheidet immer, ob ein Fahrrad sicher mitgenommen werden kann. Wir können daher keinen Platz für Ihr Fahrrad garantieren.']],
  ['boka', 'infor-ankomst', ['Måste jag ha Camping-ID?', 'Ja, alla som checkar in hos oss på Dragsö behöver ett Camping-ID. Det kostar inget och ordnas när du checkar in, men du måste ha giltig legitimation med dig.'],
    ['Do I need a Camping ID?', 'Yes, everyone who checks in with us on Dragsö needs a Camping ID. It is free and arranged when you check in, but you must bring valid photo ID.'],
    ['Brauche ich eine Camping-ID?', 'Ja, alle, die bei uns auf Dragsö einchecken, brauchen eine Camping-ID. Sie ist kostenlos und wird beim Check-in ausgestellt, Sie müssen aber einen gültigen Ausweis dabeihaben.']],
  ['plats', 'skargardstrafiken', ['Vad kostar båten in till stan?', 'En resa mellan Dragsö och Karlskrona centrum kostar 32 kr för vuxen (2026).'],
    ['How much is the boat into town?', 'A trip between Dragsö and Karlskrona centre costs SEK 32 for adults (2026).'],
    ['Was kostet das Boot in die Stadt?', 'Eine Fahrt zwischen Dragsö und dem Zentrum von Karlskrona kostet 32 SEK für Erwachsene (2026).']],
  ['boka', 'bokningsregler', ['Kan man betala med Swish?', 'Nej, i receptionen tar vi bara kort eller kontanter. Det finns två undantag: har du bokat sent och kommer efter att receptionen har stängt kan du betala med Swish efter överenskommelse med receptionen, och vissa utomhusaktiviteter går att betala med Swish under lågsäsong, när receptionen inte är bemannad.'],
    ['Can I pay with Swish?', 'No, at reception we only take cards or cash. There are two exceptions: if you book late and arrive after reception has closed, you can pay with Swish by arrangement with reception, and some outdoor activities can be paid with Swish in the low season, when reception is not staffed.'],
    ['Kann man mit Swish bezahlen?', 'Nein, an der Rezeption nehmen wir nur Karte oder Bargeld. Es gibt zwei Ausnahmen: Wenn Sie spät buchen und nach Schließung der Rezeption ankommen, können Sie nach Absprache mit der Rezeption mit Swish bezahlen, und einige Aktivitäten im Freien können in der Nebensaison, wenn die Rezeption nicht besetzt ist, mit Swish bezahlt werden.']],
];

$sv = $read("$in/site.json");
$items = (array)($sv['pages']['vanliga-fragor']['items'] ?? []);
// Finns frågorna redan: uppdatera bara svar och sida som ändrats här (gäddan, Brändaholm och Swish 2026-12-04), sv/en/de.
if (in_array($fragor[0][2][0], array_column($items, 'q'), true)) {
  $now = date('c'); $byt = [];
  foreach ($fragor as $f) { $i = array_search($f[2][0], array_column($items, 'q'), true); if ($i !== false && ($items[$i]['a'] !== $f[2][1] || ($items[$i]['page'] ?? '') !== $f[1])) $byt[$i] = $f; }
  if (!$byt) exit("Frågorna finns redan och svaren är aktuella. Inget gjort.\n");
  foreach ($byt as $i => $f) { $sv['pages']['vanliga-fragor']['items'][$i]['a'] = $f[2][1]; $sv['pages']['vanliga-fragor']['items'][$i]['page'] = $f[1]; }
  if (!is_dir($out)) mkdir($out, 0775, true);
  file_put_contents("$out/site.json", $enc($sv));
  file_put_contents("$out/site.js", $js($sv));
  echo "sv: frågorna " . implode(', ', array_keys($byt)) . " uppdaterade\n";
  foreach (['en' => 3, 'de' => 4] as $l => $k) {
    if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
    $site = $read("$in/site.$l.json");
    $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
    foreach ($byt as $i => $f) {
      $site['pages']['vanliga-fragor']['items'][$i]['a'] = $f[$k][1];
      $site['pages']['vanliga-fragor']['items'][$i]['page'] = $f[1];
      $store["pages.vanliga-fragor.items.$i.a"] = ['text' => $f[$k][1], 'source' => $f[2][1], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
    }
    if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
    file_put_contents("$outI18n/$l.json", $enc($store));
    file_put_contents("$out/site.$l.json", $enc($site));
    file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
    echo "$l: klar\n";
  }
  exit;
}
$sidor = array_keys($sv['pages'] ?? []);
$start = count($items);
foreach ($fragor as [$topic, $page, [$q, $a]]) {
  if ($page !== '' && !in_array($page, $sidor, true)) exit("Sidan $page finns inte i innehållet. Inget gjort.\n");
  $items[] = ['topic' => $topic, 'page' => $page, 'q' => $q, 'a' => $a];
}
$sv['pages']['vanliga-fragor']['items'] = $items;
if (!is_dir($out)) mkdir($out, 0775, true);
file_put_contents("$out/site.json", $enc($sv));
file_put_contents("$out/site.js", $js($sv));
echo "sv: " . count($fragor) . " frågor tillagda (" . $start . "–" . (count($items) - 1) . ")\n";
$now = date('c');
foreach (['en' => 3, 'de' => 4] as $l => $k) {
  if (!is_file("$in/site.$l.json")) { echo "$l: finns inte, hoppar över\n"; continue; }
  $site = $read("$in/site.$l.json");
  $store = is_file("$inI18n/$l.json") ? $read("$inI18n/$l.json") : [];
  $litems = (array)($site['pages']['vanliga-fragor']['items'] ?? []);
  if (count($litems) !== $start) exit("$l: har " . count($litems) . " frågor, svenska $start. Inget mer gjort.\n");
  foreach ($fragor as $n => $f) {
    $i = $start + $n;
    $litems[] = ['topic' => $f[0], 'page' => $f[1], 'q' => $f[$k][0], 'a' => $f[$k][1]];
    foreach (['q' => 0, 'a' => 1] as $falt => $j)
      $store["pages.vanliga-fragor.items.$i.$falt"] = ['text' => $f[$k][$j], 'source' => $f[2][$j], 'status' => 'approved', 'by' => 'mattias (AI-utkast)', 'at' => $now];
  }
  $site['pages']['vanliga-fragor']['items'] = $litems;
  if (!is_dir($outI18n)) mkdir($outI18n, 0775, true);
  file_put_contents("$outI18n/$l.json", $enc($store));
  file_put_contents("$out/site.$l.json", $enc($site));
  file_put_contents("$out/site.$l.js", $js($site, 'window.SITE_LANG = ' . json_encode($l) . ";\n"));
  echo "$l: klar\n";
}
