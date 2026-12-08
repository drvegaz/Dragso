<?php
// Modulen "service" (1.35): serviceappen, där personalen tar hand om gästernas felanmälningar i mobilen.
// Kräver modulen formular (gästernas felanmälningar är inskick i ett formulär). Appen: cms/app.php?m=service
// (webbplatsen kan ge den en egen adress, t.ex. /service). Personalen och deras koder: CMS:et, Mer → Serviceappen.
// Inställningarna per webbplats: cms/site/service.json (se SERVICE_DEFAULTS i functions.php).
require_once __DIR__ . '/functions.php';

// Ett ärende i appens form: bara det appen behöver.
// lage = var felet är på kartan (1.36), eller null.
$service_ut = function (array $a): array {
  $k = service_karta();
  return $a + ['antal' => max(1, count($a['anmalningar'] ?? [])), 'lage' => $k ? service_lage($a, $k['platser'], $k['nummer']) : null];
};
// Kartbilden till appen och CMS:et (utan platsnumren, som bara behövs på servern).
$service_karta_ut = function (): ?array {
  $k = service_karta();
  return $k ? ['bild' => $k['bild'], 'w' => $k['w'], 'h' => $k['h']] : null;
};

return [
  'title' => 'Serviceappen',
  'page' => __DIR__ . '/page.php',
  'app' => __DIR__ . '/app.php',

  // En gäst har skickat en felanmälan: gör ett ärende direkt, så att gästen kan få veta om felet redan var anmält.
  'form_submitted' => function (array $form, array $entry): ?string {
    if ($form['id'] !== service_settings()['formular']) return null;
    $r = service_update(fn(array &$d) => service_sync($d));
    return ($r[$entry['id']][1] ?? '') === 'kand' ? 'service-kand' : null;
  },
  'form_note' => fn(array $form, string $note): ?string => $note === 'service-kand' ? (string)service_settings()['kand'] : null,

  // Appens anrop (cms/api.php?action=service_…). Behörigheten är personalens kaka, inte CMS-inloggningen.
  'public_api' => function (string $action) use ($service_ut, $service_karta_ut): void {
    if (!str_starts_with($action, 'service_')) return;
    service_formular_klar();
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    // Skydd mot förfalskade anrop från andra sajter: de kan inte sätta egna rubriker utan att webbläsaren frågar först.
    if ($post && ($_SERVER['HTTP_X_SERVICE'] ?? '') !== '1') json_out(['error' => 'Ogiltig begäran. Ladda om sidan.'], 403);
    $in = $post && str_starts_with((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? json_in() : $_POST;

    if ($action === 'service_login') {
      if (!$post) json_out(['error' => 'Fel metod'], 405);
      if (login_attempts(null, 'service') >= 5) json_out(['error' => 'För många försök. Vänta 15 minuter och försök igen.'], 429);
      $id = service_check_code((string)($in['kod'] ?? ''));
      if ($id === null) {
        login_attempts(true, 'service');
        usleep(400000);
        json_out(['error' => 'Fel kod. Koden har 8 siffror och finns hos den som sköter webbplatsen.'], 401);
      }
      login_attempts(false, 'service');
      service_login($id);
      json_out(['ok' => true]);
    }
    if ($action === 'service_logout') {
      if (!$post) json_out(['error' => 'Fel metod'], 405);
      service_logout();
      json_out(['ok' => true]);
    }

    $me = service_current();
    if (!$me) json_out(['error' => 'Du är inte inloggad.', 'login' => true], 401);

    if ($action === 'service_list') {
      $d = service_update(function (array &$d) { service_sync($d); return $d; });
      json_out(['me' => $me['namn'], 'namn' => service_settings()['namn'], 'arenden' => array_map($service_ut, service_visa($d)),
        'statistik' => service_statistik($d['arenden'], date('c')), 'val' => service_val(), 'karta' => $service_karta_ut()]);
    }

    if ($action === 'service_bild') {
      $p = service_photo_path((string)($_GET['f'] ?? ''));
      if (!$p) json_out(['error' => 'Bilden finns inte.'], 404);
      header('Content-Type: image/jpeg');
      header('X-Content-Type-Options: nosniff');
      header('Cache-Control: private, max-age=86400');
      readfile($p);
      exit;
    }

    if (!$post) json_out(['error' => 'Fel metod'], 405);
    $nu = date('c');

    // Jag tar det, släpp, klar (med kommentar och foto) och öppna igen.
    if ($action === 'service_andra') {
      $id = (int)($in['id'] ?? 0);
      $vad = (string)($in['vad'] ?? '');
      $foto = $vad === 'klar' && is_array($_FILES['foto'] ?? null) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $_FILES['foto'] : null;
      $a = service_update(function (array &$d) use ($id, $vad, $me, $nu, $in, $foto) {
        foreach ($d['arenden'] as $i => $a) {
          if ((int)$a['id'] !== $id) continue;
          $a = service_andra($a, $vad, $me['namn'], $nu, (string)($in['kommentar'] ?? ''));
          if ($foto && count($a['foton']) < SERVICE_PHOTOS_MAX) $a['foton'][] = service_save_photo($id, $foto, count($a['foton']) + 1);
          return $d['arenden'][$i] = $a;
        }
        throw new InvalidArgumentException('Felet finns inte längre.');
      });
      json_out(['ok' => true, 'arende' => $service_ut($a)]);
    }

    // Personalen lägger till ett fel själv. jag = true: personen tar det direkt.
    if ($action === 'service_ny') {
      $f = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', '', (string)($in[$k] ?? ''))), 0, $max);
      $ny = ['plats' => $f('plats', 200), 'sak' => $f('sak', 200), 'problem' => $f('problem', 200), 'nummer' => $f('nummer', 30), 'text' => $f('text', SERVICE_TEXT_MAX)];
      if ($ny['plats'] === '' || $ny['sak'] === '') throw new InvalidArgumentException('Välj var och vad.');
      $a = service_update(function (array &$d) use ($ny, $me, $nu, $in) {
        service_sync($d);
        [$d['arenden'], $id, $hur] = service_lagg_till($d['arenden'], $ny, $d['seq'] + 1, $nu, 'personal', $me['namn']);
        if ($hur === 'ny') $d['seq']++;
        foreach ($d['arenden'] as $i => $a) {
          if ((int)$a['id'] !== $id) continue;
          if (!empty($in['jag']) && $a['status'] === 'ny') $d['arenden'][$i] = $a = service_andra($a, 'ta', $me['namn'], $nu);
          return $a + ['hur' => $hur];
        }
      });
      json_out(['ok' => true, 'arende' => $service_ut($a)]);
    }

    json_out(['error' => 'Okänd åtgärd'], 404);
  },

  // CMS:ets sida (page.php): personalen och deras koder.
  'api' => function (string $action) use ($service_karta_ut): void {
    if (!str_starts_with($action, 'serviceadmin_')) return;
    // Kartan i CMS:et: bilden, platserna att placera och deras lägen (ungefar = startläget från service.json).
    $karta = fn() => ($k = $service_karta_ut()) ? $k + ['platser' => (object)service_karta()['platser'], 'val' => service_val()['platser']] : null;
    if ($action === 'serviceadmin_list') {
      $d = service_update(function (array &$d) { service_sync($d); return $d; });
      json_out(['personal' => service_staff_list(), 'statistik' => service_statistik($d['arenden'], date('c')), 'karta' => $karta()]);
    }
    require_write();
    $in = json_in();
    if ($action === 'serviceadmin_add') {
      $r = service_staff_create((string)($in['namn'] ?? ''));
      json_out(['ok' => true, 'kod' => $r['kod'], 'personal' => service_staff_list()]);
    }
    if ($action === 'serviceadmin_code') json_out(['ok' => true, 'kod' => service_staff_new_code((string)($in['id'] ?? '')), 'personal' => service_staff_list()]);
    if ($action === 'serviceadmin_karta') {
      $bort = !empty($in['bort']);
      service_map_place((string)($in['plats'] ?? ''), $bort ? null : (float)($in['x'] ?? -1), $bort ? null : (float)($in['y'] ?? -1));
      json_out(['ok' => true, 'karta' => $karta()]);
    }
    if ($action === 'serviceadmin_delete') {
      service_staff_delete((string)($in['id'] ?? ''));
      json_out(['ok' => true, 'personal' => service_staff_list()]);
    }
    json_out(['error' => 'Okänd åtgärd'], 404);
  },
];
