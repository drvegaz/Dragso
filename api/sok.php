<?php
// Prototyp: sökning för boka-karta.php.  /api/sok.php?arrival=2027-07-12&departure=2027-07-15&adults=2&childs=0
// Se includes/sok.php.
declare(strict_types=1);
date_default_timezone_set('Europe/Stockholm');
require __DIR__ . '/../includes/sok.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
// kod: nyckeln för texten på sidans språk (includes/karta-sprak.php), fel: samma text på svenska.
$fel = function (int $code, string $msg, string $kod): never {
  http_response_code($code);
  header('Cache-Control: no-store');
  exit(json_encode(['fel' => $msg, 'kod' => $kod], JSON_UNESCAPED_UNICODE));
};
$date = fn(string $k) => is_string($_GET[$k] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET[$k])
  ? DateTimeImmutable::createFromFormat('!Y-m-d', $_GET[$k]) : false;
$a = $date('arrival');
$d = $date('departure');
$adults = filter_var($_GET['adults'] ?? 2, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
$childs = filter_var($_GET['childs'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10]]);
$today = new DateTimeImmutable('today');
if (!$a || !$d || $adults === false || $childs === false) $fel(400, 'Välj datum och antal gäster.', 'datum');
if ($a < $today || $a > $today->modify('+13 months')) $fel(400, 'Välj ett ankomstdatum inom ett år.', 'ar');
$nights = (int)$a->diff($d)->format('%r%a');
if ($nights < 1 || $nights > 28) $fel(400, 'Välj mellan 1 och 28 nätter.', 'natter');
$r = dr_sok($a->format('Y-m-d'), $d->format('Y-m-d'), $adults, $childs);
if ($r === null) $fel(503, 'Bokningen svarar inte just nu.', 'svarar');
header('Cache-Control: private, max-age=300');
echo json_encode($r + ['nights' => $nights], JSON_UNESCAPED_UNICODE);
