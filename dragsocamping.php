<?php
// Gamla engelska sajten dragsocamping.com (egen WordPress, 54 sidor 2026-12-02) läggs ner. Andreas vill att den
// leder till den engelska delen av nya sajten (svar på /flytt 2026-12-02). När dragsocamping.com pekar på samma
// webbplats som dragso.se skickar .htaccess (och router.php lokalt) alla besök från den domänen hit, och varje
// gammal adress får en 301 till motsvarande sida under /en/. Okända adresser går till engelska startsidan.
// Testas med python tools/dragsocamping.py (lokalt, eller mot riktiga domänen efter bytet).
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require_once __DIR__ . '/includes/dragsocamping-karta.php';

// ?gammal= kommer från skyddsnätet i .htaccess (/en/naval-cabins på dragso.se), annars är det adressen på dragsocamping.com.
$path = trim(strtolower(isset($_GET['gammal']) ? (string)$_GET['gammal'] : urldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH))), '/');
$page = DR_DRAGSOCAMPING[$path] ?? '';
$base = rtrim((string)(config()['site_url'] ?? 'https://www.dragso.se'), '/');
header('Location: ' . $base . cms_url(dr_sidor()[$page]['path'] ?? $page, 'en'), true, 301);
