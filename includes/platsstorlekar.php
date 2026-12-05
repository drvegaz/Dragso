<?php
// Platsstorlekarna (modulen platsstorlekar, site.json → platsstorlekar, 2026-12-04): djup och bredd per campingplats.
// dr_platsstorlekar() ger [NR => ['d' => djupet som tal, 'djup' => "10,2", 'bredd' => "8,0", 's' => *, 'o' => **]].
// Saknas listan (före flytten till skarpa) blir allt tomt och sidorna visar inget om storlek.
// Texterna runt siffrorna på sv/en/de: dr_storlek_texter().

function dr_platsstorlekar(): array {
  static $ut = null;
  if ($ut !== null) return $ut;
  $ut = [];
  foreach ((array)(dr_get('platsstorlekar.platser') ?? []) as $p) {
    if (!is_array($p) || !isset($p['nr'], $p['djup'])) continue;
    $ut[strtoupper((string)$p['nr'])] = ['d' => (float)str_replace(',', '.', (string)$p['djup']), 'djup' => (string)$p['djup'],
      'bredd' => (string)($p['bredd'] ?? ''), 's' => !empty($p['sakerhet']), 'o' => !empty($p['oregelbunden'])];
  }
  return $ut;
}

function dr_storlek_texter(): array {
  $T = [
    'sv' => ['platsNr' => 'Platsnummer', 'ekLangd' => 'Ekipage med drag, m', 'skrivNr' => 'Skriv ett platsnummer, till exempel 612.', 'saknasNr' => 'Vi hittar ingen plats {nr}. Kolla numret på kartan eller i bokningen.', 'racker' => 'Räcker för husvagn eller husbil upp till {m} m med drag, plus bilen.', 'passar' => 'Ditt ekipage på {l} m får plats.', 'passarInte' => 'För kort. Ett ekipage på {l} m behöver minst {k} m djup.', 'onlineSas' => 'Den här platsen kan förbokas online för för- och eftersäsong.', 'antalDjupa' => '{a} av {n} platser är minst {k} m djupa.', 'ledigaRacker' => 'Se lediga platser som räcker', 'visaAlla' => 'Visa alla {n} platser', 'dolj' => 'Dölj tabellen', 'gront' => 'Grönt = minst {k} m djup, räcker för {l} m.', 'skrivLangd' => 'Skriv ekipagets längd ovan så markeras platserna som räcker.', 'mattNot' => 'Mått i meter, djup × bredd.', 'serieAria' => 'Visa platsnummer', 'bada' => 'Måtten räknar med säkerhetsavstånd på upp till 4 m till grannen, och platsen är inte rektangulär.', 'bilKort' => 'Bil +2 m', 'bilOrd' => 'bil', 'andra' => 'Ändra', 'vuxen1' => '1 vuxen', 'vuxnaN' => '{n} vuxna', 'barn1' => '1 barn', 'barnN' => '{n} barn', 'hurBo' => 'Hur vill du bo?', 'typAllt' => 'Allt', 'talt' => 'Tält', 'stuga' => 'Stuga', 'rum' => 'Rum', 'krav' => 'Visar platser som är minst {n} m djupa', 'kravBil' => ' ({v} m + 2 m för bilen, som står på tvären)', 'kravTom' => 'Välj längd, så visas bara platserna som räcker.', 'ekipage' => 'Ekipage', 'ekAlla' => 'Alla', 'husvagn' => 'Husvagn', 'husbil' => 'Husbil', 'baraHusbil' => 'Bara för husbil', 'baraTalt' => 'Bara för tält', 'forhandAlla' => '{n} platser på kartan. Välj längd, så ser du vilka som räcker.', 'forhandAntal' => '{n} platser är minst {l} m djupa.', 'forhandKort' => 'Välj datum och tryck på Visa lediga, så ser du om platsen är ledig.', 'langd' => 'Längd med drag', 'bil' => 'Bil på platsen (+2 m)', 'alla' => 'Alla storlekar', 'm' => '{n} m', 'minst' => 'minst {n} m',
      'storlek' => '{d} × {b} m', 'storlekD' => 'Djup {d} m', 'djupBredd' => 'djup × bredd',
      'sakerhet' => 'Måtten räknar med säkerhetsavstånd på upp till 4 m till grannen.', 'oregelbunden' => 'Platsen är inte rektangulär, bredden varierar.',
      'langdHjalp' => 'Bilen står på tvären och tar 2 m av djupet: husvagn 8 m + bil = plats på minst 10 m.',
      'forLiten' => 'Ingen ledig plats är {n} m djup', 'raknas' => 'Visar platser som är minst {n} m djupa{bil}. Platser utan känd storlek visas också.', 'medBil' => ' ({v} m + 2 m för bilen)',
      'okand' => 'Storleken saknas för den här platsen. Fråga receptionen.',
      'sok' => 'Sök platsnummer', 'plats' => 'Plats', 'djup' => 'Djup (m)', 'bredd' => 'Bredd (m)', 'version' => 'Version {v}',
      'ingen' => 'Ingen plats med det numret.', 'antal' => '{n} platser', 'rubrik' => 'Storleken på varje plats', 'ledigaLank' => 'Se lediga platser som räcker för ditt ekipage'],
    'en' => ['platsNr' => 'Pitch number', 'ekLangd' => 'Unit incl. drawbar, m', 'skrivNr' => 'Enter a pitch number, for example 612.', 'saknasNr' => 'We cannot find pitch {nr}. Check the number on the map or in your booking.', 'racker' => 'Fits a caravan or motorhome up to {m} m including the drawbar, plus the car.', 'passar' => 'Your {l} m unit fits.', 'passarInte' => 'Too short. A {l} m unit needs at least {k} m depth.', 'onlineSas' => 'This pitch can be booked online for the early and late season.', 'antalDjupa' => '{a} of {n} pitches are at least {k} m deep.', 'ledigaRacker' => 'See available pitches that fit', 'visaAlla' => 'Show all {n} pitches', 'dolj' => 'Hide the table', 'gront' => 'Green = at least {k} m deep, fits {l} m.', 'skrivLangd' => 'Enter the length of your unit above to highlight the pitches that fit.', 'mattNot' => 'Measurements in metres, depth × width.', 'serieAria' => 'Show pitch numbers', 'bada' => 'These measurements include a safety distance of up to 4 m to your neighbour, and the pitch is not rectangular.', 'bilKort' => 'Car +2 m', 'bilOrd' => 'car', 'andra' => 'Change', 'vuxen1' => '1 adult', 'vuxnaN' => '{n} adults', 'barn1' => '1 child', 'barnN' => '{n} children', 'hurBo' => 'How would you like to stay?', 'typAllt' => 'All', 'talt' => 'Tent', 'stuga' => 'Cabin', 'rum' => 'Room', 'krav' => 'Showing pitches at least {n} m deep', 'kravBil' => ' ({v} m + 2 m for the car, parked crosswise)', 'kravTom' => 'Choose a length to see only the pitches that fit.', 'ekipage' => 'Vehicle', 'ekAlla' => 'Any', 'husvagn' => 'Caravan', 'husbil' => 'Motorhome', 'baraHusbil' => 'Motorhomes only', 'baraTalt' => 'Tents only', 'forhandAlla' => '{n} pitches on the map. Choose a length to see which ones fit.', 'forhandAntal' => '{n} pitches are at least {l} m deep.', 'forhandKort' => 'Choose dates and press Show available to see if the pitch is free.', 'langd' => 'Length incl. drawbar', 'bil' => 'Car on the pitch (+2 m)', 'alla' => 'Any size', 'm' => '{n} m', 'minst' => 'at least {n} m',
      'storlek' => '{d} × {b} m', 'storlekD' => 'Depth {d} m', 'djupBredd' => 'depth × width',
      'sakerhet' => 'These measurements include a safety distance of up to 4 m to your neighbour.', 'oregelbunden' => 'The pitch is not rectangular; the width varies.',
      'langdHjalp' => 'The car parks crosswise and takes 2 m of the depth: an 8 m caravan + car needs a pitch of at least 10 m.',
      'forLiten' => 'No available pitch is {n} m deep', 'raknas' => 'Showing pitches at least {n} m deep{bil}. Pitches without a known size are shown too.', 'medBil' => ' ({v} m + 2 m for the car)',
      'okand' => 'The size of this pitch is missing. Please ask reception.',
      'sok' => 'Search pitch number', 'plats' => 'Pitch', 'djup' => 'Depth (m)', 'bredd' => 'Width (m)', 'version' => 'Version {v}',
      'ingen' => 'No pitch with that number.', 'antal' => '{n} pitches', 'rubrik' => 'The size of each pitch', 'ledigaLank' => 'See available pitches that fit your unit'],
    'de' => ['platsNr' => 'Platznummer', 'ekLangd' => 'Gespann mit Deichsel, m', 'skrivNr' => 'Geben Sie eine Platznummer ein, zum Beispiel 612.', 'saknasNr' => 'Wir finden keinen Platz {nr}. Prüfen Sie die Nummer auf der Karte oder in der Buchung.', 'racker' => 'Reicht für Wohnwagen oder Wohnmobil bis {m} m mit Deichsel, plus Auto.', 'passar' => 'Ihr Gespann mit {l} m passt.', 'passarInte' => 'Zu kurz. Ein Gespann mit {l} m braucht mindestens {k} m Tiefe.', 'onlineSas' => 'Dieser Platz kann für Vor- und Nachsaison online gebucht werden.', 'antalDjupa' => '{a} von {n} Plätzen sind mindestens {k} m tief.', 'ledigaRacker' => 'Freie Plätze ansehen, die passen', 'visaAlla' => 'Alle {n} Plätze anzeigen', 'dolj' => 'Tabelle ausblenden', 'gront' => 'Grün = mindestens {k} m tief, reicht für {l} m.', 'skrivLangd' => 'Geben Sie oben die Länge ein, dann werden die passenden Plätze markiert.', 'mattNot' => 'Maße in Metern, Tiefe × Breite.', 'serieAria' => 'Platznummern anzeigen', 'bada' => 'Die Maße schließen einen Sicherheitsabstand von bis zu 4 m zum Nachbarn ein, und der Platz ist nicht rechteckig.', 'bilKort' => 'Auto +2 m', 'bilOrd' => 'Auto', 'andra' => 'Ändern', 'vuxen1' => '1 Erwachsener', 'vuxnaN' => '{n} Erwachsene', 'barn1' => '1 Kind', 'barnN' => '{n} Kinder', 'hurBo' => 'Wie möchten Sie wohnen?', 'typAllt' => 'Alle', 'talt' => 'Zelt', 'stuga' => 'Hütte', 'rum' => 'Zimmer', 'krav' => 'Plätze mit mindestens {n} m Tiefe', 'kravBil' => ' ({v} m + 2 m für das quer stehende Auto)', 'kravTom' => 'Wählen Sie eine Länge, dann sehen Sie nur die passenden Plätze.', 'ekipage' => 'Fahrzeug', 'ekAlla' => 'Alle', 'husvagn' => 'Wohnwagen', 'husbil' => 'Wohnmobil', 'baraHusbil' => 'Nur für Wohnmobile', 'baraTalt' => 'Nur für Zelte', 'forhandAlla' => '{n} Plätze auf der Karte. Wählen Sie eine Länge, dann sehen Sie, welche passen.', 'forhandAntal' => '{n} Plätze sind mindestens {l} m tief.', 'forhandKort' => 'Wählen Sie Daten und tippen Sie auf Freie anzeigen, dann sehen Sie, ob der Platz frei ist.', 'langd' => 'Länge mit Deichsel', 'bil' => 'Auto auf dem Platz (+2 m)', 'alla' => 'Alle Größen', 'm' => '{n} m', 'minst' => 'mindestens {n} m',
      'storlek' => '{d} × {b} m', 'storlekD' => 'Tiefe {d} m', 'djupBredd' => 'Tiefe × Breite',
      'sakerhet' => 'Die Maße schließen einen Sicherheitsabstand von bis zu 4 m zum Nachbarn ein.', 'oregelbunden' => 'Der Platz ist nicht rechteckig, die Breite variiert.',
      'langdHjalp' => 'Das Auto steht quer und braucht 2 m der Tiefe: Wohnwagen 8 m + Auto = Platz mit mindestens 10 m.',
      'forLiten' => 'Kein freier Platz ist {n} m tief', 'raknas' => 'Plätze mit mindestens {n} m Tiefe{bil}. Plätze ohne bekannte Größe werden auch gezeigt.', 'medBil' => ' ({v} m + 2 m für das Auto)',
      'okand' => 'Die Größe dieses Platzes fehlt. Fragen Sie an der Rezeption.',
      'sok' => 'Platznummer suchen', 'plats' => 'Platz', 'djup' => 'Tiefe (m)', 'bredd' => 'Breite (m)', 'version' => 'Version {v}',
      'ingen' => 'Kein Platz mit dieser Nummer.', 'antal' => '{n} Plätze', 'rubrik' => 'Die Größe jedes Platzes', 'ledigaLank' => 'Freie Plätze für Ihr Gespann ansehen'],
  ];
  return $T[cms_lang()] ?? $T['en'];
}

// Till skripten: [NR => [djup, "djup", "bredd", s, o]] (kort, för data-attribut).
function dr_platsstorlekar_js(): array {
  $ut = [];
  foreach (dr_platsstorlekar() as $nr => $p) $ut[$nr] = [$p['d'], $p['djup'], $p['bredd'], $p['s'] ? 1 : 0, $p['o'] ? 1 : 0];
  return $ut;
}
