<?php
// Färre sidor steg 1 (Andreas 2026-12-05): samlad på en annan sida, se DR_SAMLAD i includes/site/adresser.php. Innehållet ligger kvar i
// pages.information, och en kopia finns i tools/sparade-sidor/information.json. Ångra: ta bort raden i DR_SAMLAD och återställ den här filen
// (förut: $sida = 'information'; require __DIR__ . '/includes/textsida.php';).
$sida = 'information';
require __DIR__ . '/includes/samlad.php';
