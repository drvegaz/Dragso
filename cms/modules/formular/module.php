<?php
// Modulen "formular": formulär som redaktören bygger och ändrar, och inskick som sparas och mejlas.
// Se functions.php för lagringen, render.php för PHP-sidor och form.js för statiska sidor.
require_once __DIR__ . '/functions.php';

return [
  'title' => 'Formulär',
  'page' => __DIR__ . '/page.php',
  // Formulärens texter översätts under Mer → Språk (2.8, modulen sprak).
  'translate_fields' => 'form_translate_fields',
  // Formulären till redigeringsläget (1.27): valet i avsnittet Formulär (modulen block).
  'session' => fn() => ['forms' => array_values(array_map(fn($f) => ['id' => $f['id'], 'title' => $f['title']], forms_load()))],

  // Statiska sidor (form.js) hämtar formuläret och skickar in det här. PHP-sidor använder render.php.
  // Språket (2.8): ?lang= när formuläret hämtas, fältet cms_lang när det skickas in.
  'public_api' => function (string $action): void {
    if ($action === 'form' || $action === 'form_submit') {
      $f = form_get((string)($_GET['id'] ?? $_POST['cms_form'] ?? ''));
      form_lang($f && form_main_language_only($f) ? '' : (string)($_REQUEST['lang'] ?? $_POST['cms_lang'] ?? ''));
    }
    if ($action === 'form') {
      $f = form_get((string)($_GET['id'] ?? ''));
      if (!$f || !$f['active']) json_out(['error' => form_ui('inactive')], 404);
      json_out(['form' => form_public($f), 'token' => form_token($f['id'])]);
    }
    if ($action === 'form_submit') {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Fel metod'], 405);
      $f = form_get((string)($_POST['cms_form'] ?? ''));
      if (!$f) json_out(['error' => 'Formuläret finns inte.'], 404);
      $r = form_submit($f, $_POST, $_FILES);
      $note = $r['ok'] ? form_note_text($f, (string)($r['note'] ?? '')) : null;
      json_out($r['ok'] ? ['ok' => true, 'message' => form_localize($f)['success'] . ($note !== null ? "\n\n" . $note : '')] : ['errors' => $r['errors'], 'token' => form_token($f['id'])], $r['ok'] ? 200 : 422);
    }
  },

  'api' => function (string $action): void {
    if ($action === 'forms') {
      $forms = forms_load();
      json_out(['forms' => $forms, 'base' => forms_version($forms), 'types' => FORM_TYPES]);
    }
    if ($action === 'forms_save') {
      require_write();
      $in = json_in();
      $version = forms_save(is_array($in['forms'] ?? null) ? $in['forms'] : [], (string)($in['base'] ?? ''));
      json_out(['ok' => true, 'forms' => forms_load(), 'base' => $version]);
    }
    if ($action === 'form_entries') {
      // keep: hur många dagar varje formulärs inskick sparas (1.30, keep_days i formuläret, annars keepDays).
      json_out(['entries' => (object)form_entries(), 'keepDays' => (int)config()['form_keep_days'],
        'keep' => (object)array_column(array_map(fn($f) => [$f['id'], form_keep_days($f)], forms_load()), 1, 0)]);
    }
    if ($action === 'form_entry') {
      require_write();
      $in = json_in();
      $form = (string)($in['form'] ?? '');
      $id = (string)($in['id'] ?? '');
      if (!empty($in['delete'])) {
        form_entry_delete($form, $id);
        json_out(['ok' => true]);
      }
      $e = form_entry_read($form, $id);
      $wasSpam = ($e['status'] ?? '') === 'skräp';
      $e['status'] = in_array($in['status'] ?? '', ['hanterad', 'skräp'], true) ? $in['status'] : 'ny';
      // "Inte skräp": mejla det i efterhand, som om det kommit in nu.
      if ($wasSpam && $e['status'] !== 'skräp') { unset($e['spam']); if (empty($e['mailed'])) $e['mailed'] = form_mail_saved($e); }
      if ($e['status'] === 'skräp' && !$wasSpam) $e['spam'] = 'Markerat som skräp i CMS:et';
      form_entry_write($e);
      json_out(['ok' => true, 'entry' => $e]);
    }
    // Bild eller PDF (1.30) till ett inskick: api.php?action=form_file&form=…&file=…
    if ($action === 'form_file') {
      $form = (string)($_GET['form'] ?? '');
      $file = (string)($_GET['file'] ?? '');
      if (!preg_match(FORM_ID_PATTERN, $form) || !preg_match('/^\d{8}-\d{6}-[a-f0-9]{6}-\d{1,2}\.(jpg|pdf)$/', $file)
        || !is_file($path = FORMS_ENTRY_DIR . "/$form/$file")) json_out(['error' => 'Filen finns inte.'], 404);
      header('Content-Type: ' . (str_ends_with($file, '.pdf') ? 'application/pdf' : 'image/jpeg'));
      header('X-Content-Type-Options: nosniff');
      // Inte i webbläsarens cache: filen kan vara ett läkarintyg som tas bort när ärendet är klart.
      header('Cache-Control: private, no-store');
      header('Content-Disposition: inline; filename="' . $file . '"');
      readfile($path);
      exit;
    }
  },
];
