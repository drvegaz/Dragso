<?php
// Färre sidor steg 1 (Andreas 2026-12-05): samlad på en annan sida, se DR_SAMLAD i includes/site/adresser.php. Innehållet ligger kvar i
// pages.avbokning, och en kopia finns i tools/sparade-sidor/avbokning.json. Ångra: ta bort raden i DR_SAMLAD och återställ den här filen
// (förut: $sida = 'avbokning'; require __DIR__ . '/includes/textsida.php';).
$sida = 'avbokning';
require __DIR__ . '/includes/samlad.php';
