<?php
// Vem som ser flytt.php och svarar på frågorna: en personlig länk (?k=…) per person, eller alla (FLYTT_OPPEN). Nycklarna ligger som
// sha256 i cms/storage/flytt/nycklar.json: [{ "namn": "Andreas", "hash": "…" }]. Första besöket med länken sätter
// kakan "flytt" (ett år), så att sidan fungerar utan nyckeln i adressen sedan. Aldrig på den skarpa sajten.
//   Ny nyckel: python tools/flytt-nyckel.py "Namn"   (skriver ut länken och raden till nycklar.json)
declare(strict_types=1);

const FLYTT_DIR = __DIR__ . '/../cms/storage/flytt';
// Mattias 2026-12-04: sidan behöver inte vara skyddad. Utan nyckel får man se den och svara, och svaret sparas som
// Andreas. En personlig länk fungerar som förut (då står ditt namn vid svaret). Sätt false för att kräva länken igen.
const FLYTT_OPPEN = true;
const FLYTT_OPPEN_NAMN = 'Andreas';

// Namnet på den som har en giltig nyckel, annars null.
function flytt_user(): ?string {
  $key = is_string($_GET['k'] ?? null) ? $_GET['k'] : (is_string($_COOKIE['flytt'] ?? null) ? $_COOKIE['flytt'] : '');
  if ($key === '' || strlen($key) > 100) return FLYTT_OPPEN ? FLYTT_OPPEN_NAMN : null;
  $list = is_file(FLYTT_DIR . '/nycklar.json') ? (json_decode((string)file_get_contents(FLYTT_DIR . '/nycklar.json'), true) ?: []) : [];
  $hash = hash('sha256', $key);
  foreach ($list as $n) {
    if (hash_equals((string)($n['hash'] ?? ''), $hash)) {
      if (($_COOKIE['flytt'] ?? '') !== $key && !headers_sent())
        setcookie('flytt', $key, ['expires' => time() + 365 * 86400, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
      return (string)$n['namn'];
    }
  }
  return FLYTT_OPPEN ? FLYTT_OPPEN_NAMN : null;
}
