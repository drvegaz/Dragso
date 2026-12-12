<?php
// JSON-API för redigeringsläget. Alla skrivande anrop kräver inloggning + CSRF-token.
// Moduler (se modules() i lib.php) får svara på egna anrop före och efter inloggningskontrollen.
declare(strict_types=1);
require __DIR__ . '/lib.php';

$action = $_GET['action'] ?? '';

try {
  // Modulernas öppna anrop (t.ex. ett quiz för besökare, eller en sida där koden i länken är behörigheten).
  // De körs före start_session(), så att besökare inte får någon cookie.
  foreach (modules() as $mod) if (isset($mod['public_api'])) $mod['public_api']($action);

  start_session();

  if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Fel metod'], 405);
    maintenance_stop();
    if (login_attempts() >= 5) json_out(['error' => 'För många försök. Vänta 15 minuter och försök igen.'], 429);
    $in = json_in();
    $user = find_user((string)($in['user'] ?? ''));
    $rec = $user ? user_record($user) : null;
    if (!$rec || !password_verify((string)($in['password'] ?? ''), $rec['hash'])) {
      login_attempts(true);
      usleep(400000);
      json_out(['error' => 'Fel användarnamn eller lösenord.'], 401);
    }
    login_attempts(false);
    session_regenerate_id(true);
    $_SESSION = ['user' => $user, 'seen' => time(), 'must_change' => (bool)$rec['must_change']];
    // Kom ihåg mig (1.28): inte för den som först måste byta lösenord.
    if (!empty($in['remember']) && !$rec['must_change']) remember_issue($user);
    json_out(['ok' => true, 'mustChange' => (bool)$rec['must_change'], 'csrf' => csrf_token()]);
  }

  // Redigeringsläget hämtar här både inloggningen och det som skiljer webbplatserna åt.
  if ($action === 'session') {
    $user = current_user();
    json_out(['user' => $user, 'csrf' => $user ? csrf_token() : null,
      'menu' => $user ? module_menu() : [], 'linkLists' => config()['link_lists'], 'imageLists' => config()['image_lists'], 'pages' => (object)config()['pages'], 'help' => 'cms/hjalp.php',
      'siteUrl' => config()['site_url'], 'textBold' => !empty(config()['text_bold']), 'contact' => (string)config()['contact_person'],
      // Modulernas egna inställningar till redigeringsläget, t.ex. block_lists (modulen block).
      ...($user ? array_merge([], ...array_map(fn($m) => isset($m['session']) ? $m['session']() : [], array_values(modules()))) : []),
      'news' => $user ? ['items' => news(), 'seen' => news_seen($user)] : null]);
  }

  if ($action === 'forgot') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Fel metod'], 405);
    if (login_attempts(null, 'forgot') >= 5) json_out(['error' => 'För många försök. Vänta 15 minuter och försök igen.'], 429);
    login_attempts(true, 'forgot');
    send_reset_link((string)(json_in()['email'] ?? ''));
    json_out(['ok' => true]);
  }

  if ($action === 'reset') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Fel metod'], 405);
    maintenance_stop();
    if (login_attempts(null, 'reset') >= 5) json_out(['error' => 'För många försök. Vänta 15 minuter och försök igen.'], 429);
    $in = json_in();
    $user = user_for_reset((string)($in['token'] ?? ''));
    if (!$user) {
      login_attempts(true, 'reset');
      json_out(['error' => 'Länken är ogiltig eller för gammal. Begär en ny via "Glömt lösenord".'], 400);
    }
    set_password($user, (string)($in['password'] ?? ''));
    json_out(['ok' => true]);
  }

  // Första inloggningen: nytt lösenord krävs innan redigeringsläget öppnas.
  if ($action === 'change_password') {
    $user = pending_user() ?? current_user();
    if (!$user) json_out(['error' => 'Du är inte inloggad.'], 401);
    require_write();
    set_password($user, (string)(json_in()['password'] ?? ''));
    session_regenerate_id(true);
    unset($_SESSION['must_change']);
    json_out(['ok' => true]);
  }

  // Utloggning ska fungera även för den som ännu inte bytt sitt första lösenord, och under en uppdatering (2.7).
  if ($action === 'logout') {
    if (pending_user() ?? current_user()) require_csrf();
    remember_forget();
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);
  }

  if (!current_user()) json_out(['error' => 'Du är inte inloggad.'], 401);

  // Den publicerade versionen och utkastet (sparat men inte publicerat, 1.25), som redigeringsläget lägger ovanpå.
  if ($action === 'load') {
    $d = draft_load();
    json_out(load_site() + ['draft' => $d ? ['changes' => $d['changes'], 'translations' => $d['translations'], 'version' => $d['version'], 'user' => $d['user'] ?? '', 'at' => $d['at'] ?? ''] : null]);
  }

  if ($action === 'history') {
    json_out(['items' => list_history()]);
  }

  // Bildbiblioteket (bilder.php): alla bilder med var de används, och miniatyrer.
  if ($action === 'images') {
    require __DIR__ . '/bilder.php';
    json_out(['items' => images_list()]);
  }
  if ($action === 'thumb') {
    require __DIR__ . '/bilder.php';
    image_send_thumb((string)($_GET['p'] ?? ''));
  }

  // Modulerna anropar själva require_write() för det som ändrar data.
  foreach (modules() as $mod) if (isset($mod['api'])) $mod['api']($action);

  // Resten ändrar data.
  require_write();

  // Användaren har öppnat rutan Nytt: knappen slutar visa att något är nytt (tills nästa version).
  if ($action === 'news_seen') {
    $latest = news()[0]['version'] ?? null;
    if ($latest !== null) news_mark_seen(current_user(), $latest);
    json_out(['ok' => true]);
  }

  // Spara utan att publicera (1.25): ändringarna läggs i utkastet, som ersätts. draft = utkastets version när
  // redaktören hämtade eller sparade det; har någon annan sparat sedan dess stoppas det (409, kind: draft).
  // Inga ändringar = utkastet tas bort. Ändringarna kontrolleras som vid publicering, så att fel syns redan nu.
  if ($action === 'draft_save') {
    $in = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $out = with_site_lock(function () use ($in) {
      $cur = load_site();
      if (($in['base'] ?? '') !== $cur['version']) json_out(['error' => 'Webbplatsen har publicerats sedan du öppnade sidan.', 'kind' => 'base'], 409);
      $d = draft_load();
      if (($d['version'] ?? null) !== ($in['draft'] ?? null))
        json_out(['error' => 'Någon annan har sparat ändringar sedan du öppnade sidan. Ladda om sidan; dina ändringar finns kvar i webbläsaren.', 'kind' => 'draft'], 409);
      $changes = $in['changes'] ?? null;
      if (!is_array($changes) || !array_is_list($changes)) throw new InvalidArgumentException('Felaktigt utkast');
      // Översättningar ändrade i redigeringsläget (2.5, modulen sprak). Sparas först vid Publicera.
      $tr = $in['translations'] ?? [];
      if (!is_array($tr) || !array_is_list($tr) || count($tr) > 2000) throw new InvalidArgumentException('Felaktigt utkast');
      foreach ($tr as $t) if (!is_array($t) || !is_string($t['lang'] ?? null) || !preg_match('/^[a-z]{2}$/', $t['lang'])
        || !is_string($t['key'] ?? null) || !preg_match('/^[\w\-@]+(\.[\w\-@]+)*$/', $t['key']) || !is_string($t['text'] ?? null)
        || mb_strlen($t['text']) > 5000 || !(is_string($t['old'] ?? null) || ($t['old'] ?? null) === null) || count($t) > 4)
        throw new InvalidArgumentException('Felaktig översättning i utkastet');
      if (!$changes && !$tr) { @unlink(DRAFT_FILE); return ['draft' => null]; }
      [$site, $lost] = draft_apply($cur['site'], $changes);
      if ($lost) throw new InvalidArgumentException('Fältet ' . $lost[0] . ' har ändrats av någon annan. Ladda om sidan.');
      validate_change($cur['site'], $site);
      $json = json_encode(['base' => $cur['version'], 'user' => current_user(), 'at' => date('c'), 'changes' => $changes, 'translations' => $tr],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
      if (strlen($json) > 8000000) throw new InvalidArgumentException('Utkastet är för stort. Publicera eller ångra något först.');
      atomic_write(DRAFT_FILE, $json);
      return ['draft' => sha1($json)];
    });
    json_out(['ok' => true] + $out);
  }

  if ($action === 'save') {
    $in = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $version = with_site_lock(function () use ($in) {
      $cur = load_site();
      if (($in['base'] ?? '') !== $cur['version'])
        json_out(['error' => 'Någon annan har sparat ändringar sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
      // Utkastet publiceras med (redigeringsläget har lagt det ovanpå) och tas sedan bort. Har någon annan sparat ett
      // nytt utkast sedan sidan öppnades skulle det försvinna, så då stoppas publiceringen (1.25).
      if (array_key_exists('draft', $in) && (draft_load()['version'] ?? null) !== $in['draft'])
        json_out(['error' => 'Någon annan har sparat ändringar sedan du öppnade sidan. Ladda om sidan; dina ändringar finns kvar i webbläsaren.', 'kind' => 'draft'], 409);
      validate_change($cur['site'], $in['site'] ?? null);
      backup_current(current_user());
      $v = write_site($in['site']);
      @unlink(DRAFT_FILE);
      return $v;
    });
    ensure_youtube_thumbs($in['site']);
    json_out(['ok' => true, 'version' => $version]);
  }

  if ($action === 'restore') {
    $site = json_decode(file_get_contents(history_file((string)(json_in()['id'] ?? ''))), true, 512, JSON_THROW_ON_ERROR);
    $version = with_site_lock(function () use ($site) {
      backup_current(current_user());
      return write_site($site);
    });
    ensure_youtube_thumbs($site);
    json_out(['ok' => true, 'version' => $version, 'site' => $site]);
  }

  if ($action === 'upload') {
    require __DIR__ . '/upload.php';
    json_out(['ok' => true, 'path' => handle_upload($_FILES['file'] ?? null)]);
  }

  // Bildbeskrivningen hör till bilden och följer med nästa gång den väljs.
  if ($action === 'image_alt') {
    require __DIR__ . '/bilder.php';
    $in = json_in();
    image_save_alt((string)($in['path'] ?? ''), (string)($in['alt'] ?? ''));
    json_out(['ok' => true]);
  }

  json_out(['error' => 'Okänd åtgärd'], 404);
} catch (InvalidArgumentException $e) {
  json_out(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('[cms] ' . $e);
  json_out(['error' => 'Något gick fel på servern.'], 500);
}
