<?php
// Öppna sidor som en modul äger (1.35), t.ex. serviceappen: cms/app.php?m=<namn>. Ingen inloggning i CMS:et krävs här;
// modulen sköter själv vem som får se vad. Modulen anger 'app' => PHP-fil i module.php. Webbplatsen kan ge sidan en
// egen adress (t.ex. /service) med en regel i .htaccess.
declare(strict_types=1);
require __DIR__ . '/lib.php';
$module = modules()[(string)($_GET['m'] ?? '')] ?? null;
if (!$module || empty($module['app'])) { http_response_code(404); exit('Sidan finns inte.'); }
require $module['app'];
