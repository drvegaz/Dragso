<?php
// Modulen "service": serviceappen, där personalen tar hand om gästernas felanmälningar och ledningens uppdrag i mobilen.
// 1.35 felanmälan, 1.36 karta, 1.37 arbetsgången. 2.0: databas (service_db), nytt gränssnitt (Mina uppgifter, Ärende med
// chatt), statusarna Ny, Tilldelad, Pågår, Väntar på inköp, Klar och Verifierad, roller och tidsmål. 2.1: rutiner
// (checklistor med versioner, signering, kontrollsignering och rapport).
// Kräver modulen formular (gästernas felanmälningar är inskick i ett formulär). Appen: cms/app.php?m=service
// (webbplatsen kan ge den en egen adress, t.ex. /service). Personalen och deras koder: CMS:et, Mer → Serviceappen.
// Inställningarna per webbplats: cms/site/service.json (se SERVICE_DEFAULTS i functions.php).
require_once __DIR__ . '/functions.php';

// Ett ärende i appens form: lagrets fält, tidsmålet (mal, kvar, akut) och läget på kartan (lage, eller null).
$service_ut = function (array $a): array {
  $k = service_karta();
  return $a + service_mal($a, date('c'), service_settings()['tidsmal']) + ['lage' => $k ? service_lage($a, $k['platser'], $k['nummer']) : null];
};
// Kartbilden till appen och CMS:et (utan platsnumren, som bara behövs på servern).
$service_karta_ut = function (): ?array {
  $k = service_karta();
  return $k ? ['bild' => $k['bild'], 'w' => $k['w'], 'h' => $k['h']] : null;
};
// Kartans platser med lägen (servicehusen m.fl.) till appens karta (2.4).
$service_objekt_ut = function (): array {
  $k = service_karta();
  $ut = [];
  foreach ($k['platser'] ?? [] as $namn => $p) $ut[] = ['namn' => (string)$namn, 'x' => $p['x'], 'y' => $p['y']];
  return $ut;
};

return [
  'title' => 'Serviceappen',
  'page' => __DIR__ . '/page.php',
  'app' => __DIR__ . '/app.php',

  // En gäst har skickat en felanmälan: gör ett ärende direkt, så att gästen kan få veta om felet redan var anmält.
  // Är databasen inte inställd eller nere tas anmälan ändå emot (den blir ett ärende vid nästa hämtning).
  'form_submitted' => function (array $form, array $entry): ?string {
    if ($form['id'] !== service_settings()['formular']) return null;
    try {
      service_klar();
      $r = service_sync();
    } catch (Throwable $e) {
      error_log('[cms] Serviceappen: ' . $e->getMessage());
      return null;
    }
    return ($r[$entry['id']][1] ?? '') === 'kand' ? 'service-kand' : null;
  },
  'form_note' => fn(array $form, string $note): ?string => $note === 'service-kand' ? (string)service_settings()['kand'] : null,

  // Appens anrop (cms/api.php?action=service_…). Behörigheten är personalens kaka, inte CMS-inloggningen.
  'public_api' => function (string $action) use ($service_ut, $service_karta_ut, $service_objekt_ut): void {
    if (!str_starts_with($action, 'service_')) return;
    service_formular_klar();
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    // Skydd mot förfalskade anrop från andra sajter: de kan inte sätta egna rubriker utan att webbläsaren frågar först.
    if ($post && ($_SERVER['HTTP_X_SERVICE'] ?? '') !== '1') json_out(['error' => 'Ogiltig begäran. Ladda om sidan.'], 403);
    try {
      service_klar();
    } catch (RuntimeException $e) {
      error_log('[cms] Serviceappen: ' . $e->getMessage());
      json_out(['error' => service_db_installd() ? 'Serviceappen kommer inte åt sin databas just nu. Försök igen om en stund.' : $e->getMessage()], 503);
    }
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
    $ledning = service_ledning($me);
    $personal = service_personal_namn();
    $s = service_settings();
    $id = (int)($in['id'] ?? $_GET['id'] ?? 0);
    $foto = fn() => is_array($_FILES['foto'] ?? null) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $_FILES['foto'] : null;
    $nyttFoto = function (int $id, array $f): string {
      $filer = service_arendets_filer($id);
      if (count($filer) >= SERVICE_PHOTOS_TOTAL) throw new InvalidArgumentException('Ärendet har redan ' . SERVICE_PHOTOS_TOTAL . ' foton.');
      return service_save_photo($id, $f, service_nasta_foto($filer));
    };

    // Mina uppgifter: alla öppna ärenden och de som blev klara de senaste dagarna, med olästa meddelanden för mig.
    if ($action === 'service_lista') {
      service_sync();
      $alla = array_map($service_ut, service_db_arenden(['for' => $me['id'], 'klar_efter' => date('c', time() - SERVICE_SHOW_DONE_DAYS * 86400)]));
      // Vad inköpet gäller (det senaste inköpet på ärendet), till fliken Inköp och ledningens beslut (2.4).
      $ik = array_map(fn($a) => (int)$a['id'], array_filter($alla, fn($a) => $a['status'] === 'inkop'));
      if ($ik) {
        $txt = [];
        foreach (service_db_rader('SELECT arende_id, text FROM ' . service_db_t('meddelanden') . " WHERE handelse = 'inkop' AND arende_id IN ("
          . implode(', ', $ik) . ') ORDER BY id') as $r) $txt[(int)$r['arende_id']] = (string)$r['text'];
        foreach ($alla as &$a) if (isset($txt[$a['id']])) $a['inkop_text'] = $txt[$a['id']];
        unset($a);
      }
      $oppna = array_values(array_filter($alla, fn($a) => in_array($a['status'], SERVICE_OPPNA, true)));
      $klara = array_values(array_filter($alla, fn($a) => !in_array($a['status'], SERVICE_OPPNA, true)));
      usort($oppna, 'service_ordning');
      usort($klara, fn($a, $b) => strcmp($b['klar'], $a['klar']));
      json_out(['me' => $me + ['rollNamn' => SERVICE_ROLLER[$me['roll']] ?? $me['roll']], 'ledning' => $ledning, 'namn' => $s['namn'],
        'personal' => array_map(fn($id, $n) => ['id' => (string)$id, 'namn' => $n], array_keys($personal), $personal),
        'inkop' => !empty($s['arbetsgang']['inkop']), 'attestgrans' => (int)$s['arbetsgang']['attestgrans'],
        'tillbud' => !empty($s['arbetsgang']['tillbud']), 'nu' => date('c'), 'arenden' => array_merge($oppna, $klara),
        'val' => service_val(), 'karta' => $service_karta_ut(), 'objekt' => $service_objekt_ut(), 'rutiner' => service_rutiner_idag($me, date('c'))]);
    }

    // Chatten (2.4): ärendena med de senaste meddelandena från personalen eller till gästen, nyast först.
    if ($action === 'service_chatt') {
      $m = service_db_t('meddelanden');
      $rader = service_db_rader("SELECT x.* FROM $m x JOIN (SELECT arende_id, MAX(id) AS mid FROM $m WHERE typ <> 'system' GROUP BY arende_id) y
        ON x.id = y.mid ORDER BY x.id DESC LIMIT 60");
      $ar = [];
      foreach (service_db_arenden(['for' => $me['id'], 'statusar' => SERVICE_STATUSAR, 'ids' => array_map(fn($r) => (int)$r['arende_id'], $rader) ?: [0]]) as $a) $ar[$a['id']] = $a;
      $ut = [];
      foreach ($rader as $r) {
        $a = $ar[(int)$r['arende_id']] ?? null;
        if (!$a) continue;
        $ut[] = ['id' => $a['id'], 'typ' => $a['typ'], 'rubrik' => $a['rubrik'], 'plats' => $a['plats'], 'sak' => $a['sak'], 'problem' => $a['problem'],
          'nummer' => $a['nummer'], 'status' => $a['status'], 'olasta' => (int)($a['olasta'] ?? 0),
          'senaste' => ['typ' => (string)$r['typ'], 'text' => mb_substr((string)$r['text'], 0, 140), 'namn' => (string)$r['avsandare_namn'],
            'avsandare' => (string)($r['avsandare'] ?? ''), 'tid' => service_db_iso((string)$r['skapad'])]];
      }
      json_out(['chatt' => $ut, 'nu' => date('c')]);
    }

    // Veckan i Planering (2.4): per dag rutinerna (gjorda, missade eller planerade), ärendena som kom in och blev klara,
    // och de återkommande uppdragen som kommer. fran = veckans måndag.
    if ($action === 'service_vecka') {
      if (!$ledning) throw new InvalidArgumentException('Det är ledningen som ser veckan.');
      json_out(service_vecka((string)($_GET['fran'] ?? ''), date('c')));
    }

    // En rutin med stegen, dagens körning och svaren (korning = en viss körning, t.ex. gårdagens som inte blev klar).
    if ($action === 'service_rutin') {
      $kid = (int)($_GET['korning'] ?? 0);
      $k = $kid ? service_db_korning($kid) : null;
      $d = $k ? service_rutin_allt($k['rutin_id'], $k['datum']) : service_rutin_allt($id, date('Y-m-d'));
      if (!$d) json_out(['error' => 'Rutinen finns inte längre.'], 404);
      json_out($d + ['nu' => date('c')]);
    }

    if ($action === 'service_rutinfil') {
      $p = service_rutin_fil_path((string)($_GET['f'] ?? ''));
      if (!$p) json_out(['error' => 'Filen finns inte.'], 404);
      service_rutin_skicka_fil($p);
    }

    if ($action === 'service_rapport') {
      require_once __DIR__ . '/rapport.php';
      service_rutin_rapport((int)($_GET['korning'] ?? 0), "$_SERVER[SCRIPT_NAME]?action=service_rutinfil&f=");
    }

    // Ett ärende med anmälningarna och hela tidslinjen.
    if ($action === 'service_arende') {
      $a = service_db_arende_allt($id);
      if (!$a) json_out(['error' => 'Ärendet finns inte längre.'], 404);
      $kontakt = (bool)array_filter($a['anmalningar'], fn($x) => $x['telefon'] !== '' || $x['epost'] !== '');
      $epost = !empty($s['besked']['epost']) ? count(service_besked_mottagare($a['anmalningar'])) : 0;
      json_out(['arende' => $service_ut($a) + ['kontakt' => $kontakt, 'epost' => $epost], 'nu' => date('c')]);
    }

    // Det som hänt i ärendet sedan meddelandet efter (polling medan ärendet är öppet).
    if ($action === 'service_nytt') {
      $a = service_db_arende($id);
      if (!$a) json_out(['error' => 'Ärendet finns inte längre.'], 404);
      json_out(['arende' => $service_ut($a), 'meddelanden' => service_db_meddelanden($id, (int)($_GET['efter'] ?? 0)), 'nu' => date('c')]);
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

    // Ett meddelande i chatten: intern (personalen) eller till gästen, med text och/eller foto.
    if ($action === 'service_skicka') {
      $typ = (string)($in['typ'] ?? 'intern');
      if (!in_array($typ, ['intern', 'gast'], true)) throw new InvalidArgumentException('Okänd typ av meddelande.');
      $text = trim((string)($in['text'] ?? ''));
      if (mb_strlen($text) > SERVICE_TEXT_MAX) throw new InvalidArgumentException('Texten är för lång.');
      $f = $foto();
      if ($text === '' && !$f) throw new InvalidArgumentException('Skriv något eller välj ett foto.');
      if (!service_db_arende($id)) throw new InvalidArgumentException('Ärendet finns inte längre.');
      if ($typ === 'gast' && !service_db_anmalningar($id)) throw new InvalidArgumentException('Ärendet kom inte från en gäst.');
      $fil = $f ? $nyttFoto($id, $f) : '';
      $mid = service_db_meddela($id, ['typ' => $typ, 'text' => $text, 'avsandare' => $me['id'], 'avsandare_namn' => $me['namn'],
        'skapad' => $nu, 'bilagor' => $fil !== '' ? [$fil] : []]);
      // Till gästen (2.2): gästerna som lämnade sin e-post får meddelandet.
      $besked = $typ === 'gast' ? service_besked('meddelande', $id, $text, $fil, $nu) : 0;
      service_db_last_satt($me['id'], $id, (int)service_db_varde('SELECT MAX(id) FROM ' . service_db_t('meddelanden') . ' WHERE arende_id = ?', [$id]));
      json_out(['ok' => true, 'id' => $mid, 'besked' => $besked]);
    }

    // Ett steg i ärendet (logik.php, service_steg): ta, overta, slapp, tilldela, prio, inkop, kopt, klar (med foto),
    // verifiera, oppna.
    if ($action === 'service_steg') {
      $vad = (string)($in['vad'] ?? '');
      if ($vad === 'inkop' && empty($s['arbetsgang']['inkop'])) throw new InvalidArgumentException('Inköp används inte här.');
      $f = $vad === 'klar' ? $foto() : null;
      try {
        $grans = (int)$s['arbetsgang']['attestgrans'];
        [$a] = service_db_andra($id, function (array $a) use ($vad, $me, $nu, $in, $ledning, $personal, $f, $id, $nyttFoto, $grans) {
          [$a, $nya] = service_steg($a, $vad, $me, $nu, $in, $ledning, $personal, $grans);
          if ($f && $nya) $nya[0]['bilagor'] = [$nyttFoto($id, $f)];
          return [$a, $nya];
        });
      } catch (PDOException $e) {
        if (!service_db_dubblett($e)) throw $e;
        throw new InvalidArgumentException('Samma fel är redan öppet i ett annat ärende.');
      }
      // Klart (2.2): gästerna som lämnade sin e-post får besked, en gång per anmälan.
      $besked = $vad === 'klar' && $a['status'] === 'klar' ? service_besked('klar', $id, '', '', $nu) : 0;
      json_out(['ok' => true, 'arende' => $service_ut($a), 'besked' => $besked]);
    }

    // ---- Rutinerna ----
    // Körningen som svaret gäller: den angivna (om den inte är signerad), annars dagens, som startas om den inte finns.
    $korningen = function () use ($in, $id, $me): array {
      $kid = (int)($in['korning'] ?? 0);
      if ($kid) {
        $k = service_db_korning($kid);
        if (!$k) throw new InvalidArgumentException('Rutinen finns inte längre.');
        return $k;
      }
      return service_db_korning_starta($id, date('Y-m-d'), $me);
    };
    $stegI = function (array $d, string $sid): array {
      foreach ($d['steg'] as $x) if ($x['id'] === $sid && $x['typ'] !== 'rubrik') return $x;
      throw new InvalidArgumentException('Steget finns inte i rutinen.');
    };

    // Svaret på ett steg (värde, eller foto för ett fotosteg). Tomt värde tar bort svaret.
    if ($action === 'service_rutin_svar') {
      $k = $korningen();
      $d = service_rutin_allt($k['rutin_id'], $k['datum']);
      $st = $stegI($d, (string)($in['steg'] ?? ''));
      $f = $foto();
      if ($st['typ'] === 'foto' && $f) {
        $namn = service_rutin_spara_foto($k['id'], $st['id'], $f);
        service_db_svar_satt($k['id'], $st['id'], [$namn, false], $me, $namn);
      } else {
        service_db_svar_satt($k['id'], $st['id'], service_rutin_svar($st, $in['varde'] ?? ''), $me);
      }
      json_out(['ok' => true] + service_rutin_allt($k['rutin_id'], $k['datum']));
    }

    // En avvikelse (Nej, en siffra utanför gränserna) blir ett ärende. Finns det redan ett returneras det.
    if ($action === 'service_rutin_arende') {
      $k = $korningen();
      $d = service_rutin_allt($k['rutin_id'], $k['datum']);
      $st = $stegI($d, (string)($in['steg'] ?? ''));
      $sv = service_db_svar($k['id'])[$st['id']] ?? null;
      if (!$sv) throw new InvalidArgumentException('Svara på steget först.');
      if ($sv['arende_id']) json_out(['ok' => true, 'id' => $sv['arende_id']]);
      $r = $d['rutin'];
      $svar = $st['typ'] === 'siffra' ? $sv['varde'] . ($st['enhet'] ? ' ' . $st['enhet'] : '') : ($sv['varde'] === 'nej' ? 'Nej' : $sv['varde']);
      $nyId = service_db_nytt_arende(['typ' => 'uppdrag', 'kalla' => 'personal', 'skapad_av' => $me['id'], 'skapad' => $nu, 'status' => 'ny',
        'rubrik' => mb_substr($st['text'], 0, SERVICE_RUBRIK_MAX), 'plats' => $r['plats'],
        'text' => "Avvikelse i rutinen {$r['namn']} ({$k['datum']}): {$st['text']} – $svar"],
        [['typ' => 'system', 'handelse' => 'skapat', 'text' => 'Avvikelse i rutinen ' . $r['namn'], 'avsandare' => $me['id'], 'avsandare_namn' => $me['namn']]]);
      service_db_svar_arende($k['id'], $st['id'], $nyId);
      json_out(['ok' => true, 'id' => $nyId]);
    }

    // Signera och slutför: alla obligatoriska steg gjorda, signaturen ritad (PNG) och fotot om rutinen kräver det.
    if ($action === 'service_rutin_signera') {
      $k = $korningen();
      if ($k['status'] !== 'pagar') throw new InvalidArgumentException('Rutinen är redan signerad.');
      $d = service_rutin_allt($k['rutin_id'], $k['datum']);
      $f = $foto();
      $saknas = service_rutin_kan_signera($d['rutin'], $d['steg'], service_db_svar($k['id']), (bool)$f);
      if ($saknas) throw new InvalidArgumentException($saknas);
      $png = service_rutin_signatur((string)($in['signatur'] ?? ''));
      service_rutin_mapp();
      $sig = "k{$k['id']}-signatur" . bin2hex(random_bytes(2)) . '.png';
      file_put_contents(SERVICE_RUTIN_DIR . "/$sig", $png);
      service_db_korning_signera($k['id'], $me, $sig, $f ? service_rutin_spara_foto($k['id'], 'slut', $f) : null);
      json_out(['ok' => true] + service_rutin_allt($k['rutin_id'], $k['datum']));
    }

    // Ledningens kontrollsignering av en signerad rutin.
    if ($action === 'service_rutin_kontroll') {
      if (!$ledning) throw new InvalidArgumentException('Det är ledningen som kontrollsignerar.');
      $k = $korningen();
      service_db_korning_kontroll($k['id'], $me, service_rutin_rent($in['text'] ?? '', SERVICE_RUTIN_SVAR_MAX));
      json_out(['ok' => true] + service_rutin_allt($k['rutin_id'], $k['datum']));
    }

    // Jag har läst ärendet fram till meddelandet till.
    if ($action === 'service_last') {
      service_db_last_satt($me['id'], $id, (int)($in['till'] ?? 0));
      json_out(['ok' => true]);
    }

    // Personalen lägger till ett fel (plats, sak, problem; jag = tar det direkt), eller ledningen ett uppdrag.
    if ($action === 'service_ny') {
      $t = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', (string)($in[$k] ?? ''))), 0, $max);
      $jag = !empty($in['jag']);
      // Ett tillbud (2.4): vem som helst i personalen rapporterar, med ett foto om det finns.
      if (($in['typ'] ?? 'fel') === 'tillbud') {
        if (empty($s['arbetsgang']['tillbud'])) throw new InvalidArgumentException('Tillbudsrapporten används inte här.');
        $u = service_tillbud_falt($in, $nu);
        $f = $foto();
        if ($f && form_image($f, $err) === null) throw new InvalidArgumentException($err ?: 'Fotot kunde inte sparas.');
        $nyId = service_db_nytt_arende($u + ['typ' => 'tillbud', 'kalla' => 'personal', 'skapad_av' => $me['id'], 'skapad' => $nu, 'status' => 'ny'],
          [['typ' => 'system', 'handelse' => 'skapat', 'text' => 'Tillbud rapporterat', 'avsandare' => $me['id'], 'avsandare_namn' => $me['namn']]]);
        $fil = $f ? $nyttFoto($nyId, $f) : '';
        if ($fil !== '') service_db_meddela($nyId, ['typ' => 'intern', 'text' => '', 'avsandare' => $me['id'], 'avsandare_namn' => $me['namn'],
          'skapad' => $nu, 'bilagor' => [$fil]]);
        service_tillbud_meddela($nyId, $me, $fil);
        json_out(['ok' => true, 'id' => $nyId, 'hur' => 'ny']);
      }
      if (($in['typ'] ?? 'fel') === 'uppdrag') {
        if (!$ledning) throw new InvalidArgumentException('Det är ledningen som skriver uppdrag.');
        $u = service_uppdrag_falt($in, $personal);
        $nyId = service_db_nytt_arende($u + ['typ' => 'uppdrag', 'kalla' => 'personal', 'skapad_av' => $me['id'], 'skapad' => $nu,
          'status' => $u['tilldelad'] !== '' ? 'tilldelad' : 'ny'],
          [['typ' => 'system', 'handelse' => 'skapat', 'text' => 'Uppdrag skapat', 'avsandare' => $me['id'], 'avsandare_namn' => $me['namn']]]);
        json_out(['ok' => true, 'id' => $nyId, 'hur' => 'ny']);
      }
      $ny = ['plats' => $t('plats', 200), 'sak' => $t('sak', 200), 'problem' => $t('problem', 200), 'nummer' => $t('nummer', 30), 'text' => $t('text', SERVICE_TEXT_MAX)];
      if ($ny['plats'] === '' || $ny['sak'] === '') throw new InvalidArgumentException('Välj var och vad.');
      [$nyId, $hur] = service_db_fel($ny, $nu, 'personal', $me);
      if ($jag) {
        $a = service_db_arende($nyId);
        if (in_array($a['status'], ['ny', 'tilldelad'], true) && ($a['tilldelad'] === '' || $a['tilldelad'] === $me['id'] || $ledning))
          service_db_andra($nyId, fn(array $a) => service_steg($a, 'ta', $me, $nu, [], $ledning, $personal));
      }
      json_out(['ok' => true, 'id' => $nyId, 'hur' => $hur]);
    }

    json_out(['error' => 'Okänd åtgärd'], 404);
  },

  // CMS:ets sida (page.php): personalen och deras koder, roller och kartan.
  'api' => function (string $action) use ($service_karta_ut): void {
    if (!str_starts_with($action, 'serviceadmin_')) return;
    try {
      service_klar();
    } catch (RuntimeException $e) {
      json_out(['error' => $e->getMessage()], 503);
    }
    // Kartan i CMS:et: bilden, platserna att placera och deras lägen (ungefar = startläget från service.json).
    $karta = fn() => ($k = $service_karta_ut()) ? $k + ['platser' => (object)service_karta()['platser'], 'val' => service_val()['platser']] : null;
    $lista = fn() => ['personal' => service_staff_list(), 'roller' => SERVICE_ROLLER];
    if ($action === 'serviceadmin_list') {
      service_sync();
      $ar = service_db_arenden(['klar_efter' => date('c', time() - 30 * 86400)]);
      $idag = array_filter(service_rutiner_idag(['id' => '', 'roll' => ''], date('c')), fn($r) => !$r['behov'] || $r['korning']);
      json_out($lista() + ['statistik' => service_statistik($ar, date('c'), 30, service_settings()['tidsmal']) + [
        'rutinerIdag' => count($idag), 'rutinerKlara' => count(array_filter($idag, fn($r) => in_array($r['status'], ['klar', 'kontrollerad'], true)))],
        'karta' => $karta()]);
    }

    // Rutinerna: mallarna med nuvarande steg, de senaste körningarna och dagarna då en rutin inte blev gjord.
    $rutinlista = function (): array {
      $idag = date('Y-m-d');
      $korningar = service_db_korningar(date('Y-m-d', strtotime('-60 days')), $idag);
      $gjorda = [];
      foreach ($korningar as $k) $gjorda[$k['rutin_id']][$k['datum']] = $k['status'];
      $namn = [];
      $rutiner = array_map(function ($r) use ($gjorda, $idag, &$namn) {
        $namn[$r['id']] = $r['namn'];
        $v = service_db_rutin_version($r['version_id']);
        return $r + ['steg' => $v['steg'] ?? [], 'versionNr' => $v['nr'] ?? 0, 'missade' => service_rutin_missade($r, $gjorda[$r['id']] ?? [], $idag)];
      }, service_db_rutiner());
      foreach ($korningar as &$k) $k['namn'] = $namn[$k['rutin_id']] ?? (string)service_db_varde('SELECT namn FROM ' . service_db_t('rutiner') . ' WHERE id = ?', [$k['rutin_id']]);
      return ['rutiner' => $rutiner, 'korningar' => array_slice($korningar, 0, 100), 'stegtyper' => SERVICE_STEGTYPER, 'upprepa' => SERVICE_RUTIN_UPPREPA,
        'roller' => SERVICE_ROLLER, 'personal' => service_staff_list(), 'platser' => service_val()['platser']];
    };
    if ($action === 'serviceadmin_rutiner') json_out($rutinlista());
    if ($action === 'serviceadmin_rutinfil') {
      $p = service_rutin_fil_path((string)($_GET['f'] ?? ''));
      if (!$p) json_out(['error' => 'Filen finns inte.'], 404);
      service_rutin_skicka_fil($p);
    }
    if ($action === 'serviceadmin_rapport') {
      require_once __DIR__ . '/rapport.php';
      service_rutin_rapport((int)($_GET['korning'] ?? 0), "$_SERVER[SCRIPT_NAME]?action=serviceadmin_rutinfil&f=");
    }
    require_write();
    // En instruktionsbild eller -video (multipart, fältet fil).
    if ($action === 'serviceadmin_rutin_fil') {
      if (!is_array($_FILES['fil'] ?? null)) json_out(['error' => 'Välj en fil.'], 400);
      json_out(['ok' => true, 'fil' => service_rutin_spara_hjalp($_FILES['fil'])]);
    }
    $in = json_in();
    if ($action === 'serviceadmin_rutin_spara') {
      $id = (int)($in['id'] ?? 0);
      if ($id === 0 && count(service_db_rutiner()) >= SERVICE_RUTINER_MAX) throw new InvalidArgumentException('Det finns redan ' . SERVICE_RUTINER_MAX . ' rutiner.');
      $r = service_rutin_in($in, SERVICE_ROLLER, service_personal_namn());
      $id = service_db_rutin_spara($id, $r, service_rutin_steg_in($in['steg'] ?? null), (string)(current_user() ?? ''));
      json_out(['ok' => true, 'id' => $id] + $rutinlista());
    }
    if ($action === 'serviceadmin_rutin_bort') {
      service_db_rutin_bort((int)($in['id'] ?? 0));
      json_out(['ok' => true] + $rutinlista());
    }
    if ($action === 'serviceadmin_add') {
      $r = service_staff_create((string)($in['namn'] ?? ''), (string)($in['roll'] ?? 'personal'));
      json_out(['ok' => true, 'kod' => $r['kod']] + $lista());
    }
    if ($action === 'serviceadmin_roll') {
      service_staff_roll((string)($in['id'] ?? ''), (string)($in['roll'] ?? ''));
      json_out(['ok' => true] + $lista());
    }
    if ($action === 'serviceadmin_code') json_out(['ok' => true, 'kod' => service_staff_new_code((string)($in['id'] ?? ''))] + $lista());
    if ($action === 'serviceadmin_karta') {
      $bort = !empty($in['bort']);
      service_map_place((string)($in['plats'] ?? ''), $bort ? null : (float)($in['x'] ?? -1), $bort ? null : (float)($in['y'] ?? -1));
      json_out(['ok' => true, 'karta' => $karta()]);
    }
    if ($action === 'serviceadmin_delete') {
      service_staff_delete((string)($in['id'] ?? ''));
      json_out(['ok' => true] + $lista());
    }
    json_out(['error' => 'Okänd åtgärd'], 404);
  },
];
