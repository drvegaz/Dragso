<?php
// Vem som får se flytt.php och svara på frågorna: en hemlig länk (?k=…) per person. Nycklarna ligger som
// sha256 i cms/storage/flytt/nycklar.json: [{ "namn": "Andreas", "hash": "…" }]. Första besöket med länken sätter
// kakan "flytt" (ett år), så att sidan fungerar utan nyckeln i adressen sedan. Aldrig på den skarpa sajten.
//   Ny nyckel: python tools/flytt-nyckel.py "Namn"   (skriver ut länken och raden till nycklar.json)
declare(strict_types=1);

const FLYTT_DIR = __DIR__ . '/../cms/storage/flytt';

// Namnet på den som har en giltig nyckel, annars null.
function flytt_user(): ?string {
  $key = is_string($_GET['k'] ?? null) ? $_GET['k'] : (is_string($_COOKIE['flytt'] ?? null) ? $_COOKIE['flytt'] : '');
  if ($key === '' || strlen($key) > 100) return null;
  $list = is_file(FLYTT_DIR . '/nycklar.json') ? (json_decode((string)file_get_contents(FLYTT_DIR . '/nycklar.json'), true) ?: []) : [];
  $hash = hash('sha256', $key);
  foreach ($list as $n) {
    if (hash_equals((string)($n['hash'] ?? ''), $hash)) {
      if (($_COOKIE['flytt'] ?? '') !== $key && !headers_sent())
        setcookie('flytt', $key, ['expires' => time() + 365 * 86400, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
      return (string)$n['namn'];
    }
  }
  return null;
}
