<?php
// En sida som samlats på en annan (DR_GRUPPER i includes/site/adresser.php, 2026-12-04): den gamla adressen skickas dit med 301,
// till rätt del (/grupper#konferens). I redigeringsläget (?edit) öppnas samlingssidan i redigeringsläget, så att länken
// från CMS:et (sidlistan, Språk) fortfarande fungerar.
//   Sidfil: <?php $sida = 'konferens'; require __DIR__ . '/includes/samlad.php';
declare(strict_types=1);
$sidor = require __DIR__ . '/sidor.php';
if (isset($sidor[$sida]) && !defined('CMS_PAGE')) define('CMS_PAGE', $sidor[$sida]['path']);
require_once __DIR__ . '/site.php';
$url = dr_url($sida);
if (isset($_GET['edit'])) $url = preg_replace('/(#|$)/', '?edit$1', $url, 1);
header('Cache-Control: no-store');
header('Location: ' . $url, true, isset($_GET['edit']) ? 302 : 301);
exit;
