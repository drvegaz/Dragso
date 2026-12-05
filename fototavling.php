<?php
// Färre sidor steg 2 (Andreas 2026-12-05): samlad på en annan sida, se DR_SAMLAD i includes/site/adresser.php. Innehållet ligger kvar i
// pages.fototavling, och en kopia finns i tools/sparade-sidor/fototavling.json. Ångra: ta bort raden i DR_SAMLAD och återställ den här filen
// (förut: $sida = 'fototavling'; require __DIR__ . '/includes/textsida.php';).
$sida = 'fototavling';
require __DIR__ . '/includes/samlad.php';
