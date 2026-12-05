<?php
// Färre sidor steg 2 (Andreas 2026-12-05): samlad på en annan sida, se DR_SAMLAD i includes/site/adresser.php. Innehållet ligger kvar i
// pages.hallbarhet, och en kopia finns i tools/sparade-sidor/hallbarhet.json. Ångra: ta bort raden i DR_SAMLAD och återställ den här filen
// (förut: $sida = 'hallbarhet'; require __DIR__ . '/includes/textsida.php';).
$sida = 'hallbarhet';
require __DIR__ . '/includes/samlad.php';
