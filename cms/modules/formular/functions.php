<?php
// Modulen "formular": formulär som besökare fyller i (offertförfrågan, felanmälan, intresseanmälan …).
// Gemensamt för redigeringen (module.php, page.php) och webbplatsens sidor (render.php, form.js).
//
//   cms/storage/formular.json             formulären: fält, texter, val, mottagare (redigeras i CMS:et)
//   cms/site/formular-start.json          webbplatsens startformulär, används tills någon har sparat
//   cms/storage/formular/<formulär>/      inskicken (<id>.json) och deras filer (<id>-<n>.jpg eller .pdf)
//   cms/storage/formular-nyckel.txt       hemlig nyckel för tidsstämpeln i formulären
//
// Känsliga uppgifter (1.30, t.ex. avbokning med kontonummer och läkarintyg): per formulär
//   keep_days     hur många dagar inskicken sparas (0 = config form_keep_days). Rensas när någon skickar in eller öppnar Inkommet.
//   mail_details  false = mejlet säger bara att något har kommit in (ämnesraden och en länk), utan fält och bilagor.
// Fälttyperna 'file' (bild eller PDF) och 'consent' (kryssruta, t.ex. godkännande av hur uppgifterna används).
declare(strict_types=1);

const FORMS_FILE = STORAGE_DIR . '/formular.json';
const FORMS_START = SITE_DIR . '/formular-start.json';
const FORMS_ENTRY_DIR = STORAGE_DIR . '/formular';
const FORMS_MAX = 20;
const FORM_FIELDS_MAX = 30;
const FORM_OPTIONS_MAX = 40;
const FORM_RECIPIENTS_MAX = 5;
const FORM_TYPES = ['text', 'textarea', 'email', 'tel', 'select', 'image', 'file', 'consent'];
const FORM_TEXT_MAX = ['text' => 200, 'textarea' => 3000, 'email' => 200, 'tel' => 30, 'select' => 200];
// Fält som tar emot en fil i stället för text.
const FORM_UPLOAD_TYPES = ['image', 'file'];
// PDF i fält av typen 'file' (1.30). Bilder i samma fält krymps som foton.
const FORM_PDF_MAX = 10 * 1024 * 1024;
// Det som sparas för en ikryssad kryssruta (consent).
const FORM_CONSENT_YES = 'Ja';
const FORM_KEEP_MAX = 3650;
// Gäller bara när webbläsaren inte har krympt fotot (form.js gör det före uppladdningen).
const FORM_IMAGE_MAX = 20 * 1024 * 1024;
// Större bilder (i pixlar) än så här får servern inte minne att packa upp.
const FORM_IMAGE_PIXELS = 50_000_000;
const FORM_IMAGE_WIDTH = 1920;
const FORM_ID_PATTERN = '/^[a-z][a-z0-9-]{0,39}$/';
const FORM_FIELD_ID_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/';
const FORM_ENTRY_PATTERN = '/^\d{8}-\d{6}-[a-f0-9]{6}$/';
// Besökarens skräpfälla: dolt fält som bara robotar fyller i.
const FORM_HONEYPOT = 'webbplats';
// Max inskick per IP-adress och kvart (alla formulär tillsammans).
const FORM_SUBMITS_MAX = 5;

// page = sidfilen formuläret visas på (en nyckel i config 'pages', '' = ingen sida). intro = text ovanför
// formuläret när det läggs sist på sidan.
const FORM_DEFAULTS = ['id' => '', 'title' => '', 'active' => true, 'page' => '', 'intro' => '', 'recipients' => [], 'subject' => '',
  'button' => 'Skicka', 'success' => 'Tack! Vi har tagit emot ditt meddelande.', 'keep_days' => 0, 'mail_details' => true, 'fields' => []];
const FORM_FIELD_DEFAULTS = ['id' => '', 'type' => 'text', 'label' => '', 'help' => '', 'placeholder' => '',
  'required' => false, 'options' => [], 'dynamic' => false];

// ---- Formulären ----

function forms_load(): array {
  $file = is_file(FORMS_FILE) ? FORMS_FILE : (is_file(FORMS_START) ? FORMS_START : null);
  if (!$file) return [];
  $list = json_decode((string)file_get_contents($file), true);
  return is_array($list) && array_is_list($list) ? array_map('form_normalize', array_filter($list, 'is_array')) : [];
}

function form_get(string $id): ?array {
  foreach (forms_load() as $f) if ($f['id'] === $id) return $f;
  return null;
}

// Bara kända nycklar, i fast ordning. Typerna kontrolleras av validate_forms().
function form_normalize(array $f): array {
  $out = [];
  foreach (FORM_DEFAULTS as $k => $d) $out[$k] = array_key_exists($k, $f) ? $f[$k] : $d;
  if (is_array($out['fields'])) $out['fields'] = array_map(function ($x) {
    if (!is_array($x)) return $x;
    $o = [];
    foreach (FORM_FIELD_DEFAULTS as $k => $d) $o[$k] = array_key_exists($k, $x) ? $x[$k] : $d;
    return $o;
  }, $out['fields']);
  return $out;
}

function form_text($v, int $max, string $where, bool $required = true, bool $multiline = false): void {
  $ctrl = $multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
  if (!is_string($v) || mb_strlen($v) > $max || preg_match($ctrl, $v))
    throw new InvalidArgumentException("Ogiltig text i $where (högst $max tecken)");
  if ($required && trim($v) === '') throw new InvalidArgumentException("Fyll i $where");
}

function validate_forms($list): void {
  if (!is_array($list) || !array_is_list($list)) throw new InvalidArgumentException('Ogiltig lista med formulär');
  if (count($list) > FORMS_MAX) throw new InvalidArgumentException('Max ' . FORMS_MAX . ' formulär');
  $ids = [];
  foreach ($list as $i => $f) {
    if (!is_array($f) || array_keys($f) !== array_keys(FORM_DEFAULTS)) throw new InvalidArgumentException('Felaktiga fält i formulär ' . ($i + 1));
    $where = is_string($f['title']) && trim($f['title']) !== '' ? '"' . $f['title'] . '"' : 'formulär ' . ($i + 1);
    if (!is_string($f['id']) || !preg_match(FORM_ID_PATTERN, $f['id']) || isset($ids[$f['id']]))
      throw new InvalidArgumentException("Ogiltigt eller dubblerat id i $where");
    $ids[$f['id']] = true;
    form_text($f['title'], 80, "namnet ($where)");
    if (!is_bool($f['active'])) throw new InvalidArgumentException("Ogiltig status i $where");
    if (!is_string($f['page']) || ($f['page'] !== '' && !isset(config()['pages'][$f['page']])))
      throw new InvalidArgumentException("Okänd sida i $where");
    form_text($f['intro'], 1000, "ingressen ($where)", false, true);
    if (!is_array($f['recipients']) || !array_is_list($f['recipients']) || count($f['recipients']) > FORM_RECIPIENTS_MAX)
      throw new InvalidArgumentException("Högst " . FORM_RECIPIENTS_MAX . " mottagare i $where");
    foreach ($f['recipients'] as $r)
      if (!is_string($r) || !filter_var($r, FILTER_VALIDATE_EMAIL) || mb_strlen($r) > 200)
        throw new InvalidArgumentException('Ogiltig e-postadress "' . (is_string($r) ? $r : '') . "\" i mottagarna ($where)");
    form_text($f['subject'], 150, "ämnesraden ($where)");
    form_text($f['button'], 60, "knapptexten ($where)");
    form_text($f['success'], 500, "tackmeddelandet ($where)", true, true);
    if (!is_int($f['keep_days']) || $f['keep_days'] < 0 || $f['keep_days'] > FORM_KEEP_MAX)
      throw new InvalidArgumentException("Antal dagar som inskicken sparas ska vara 0–" . FORM_KEEP_MAX . " ($where)");
    if (!is_bool($f['mail_details'])) throw new InvalidArgumentException("Ogiltigt val för mejlet i $where");
    if (!is_array($f['fields']) || !array_is_list($f['fields']) || !$f['fields'] || count($f['fields']) > FORM_FIELDS_MAX)
      throw new InvalidArgumentException("$where ska ha 1–" . FORM_FIELDS_MAX . ' fält');
    $fids = [];
    foreach ($f['fields'] as $n => $x) {
      $w = 'fält ' . ($n + 1) . " ($where)";
      if (!is_array($x) || array_keys($x) !== array_keys(FORM_FIELD_DEFAULTS)) throw new InvalidArgumentException("Felaktiga uppgifter i $w");
      if (!is_string($x['id']) || !preg_match(FORM_FIELD_ID_PATTERN, $x['id']) || isset($fids[$x['id']]) || $x['id'] === FORM_HONEYPOT)
        throw new InvalidArgumentException("Ogiltig eller dubblerad kod i $w");
      $fids[$x['id']] = true;
      if (!in_array($x['type'], FORM_TYPES, true)) throw new InvalidArgumentException("Okänd typ i $w");
      form_text($x['label'], 120, "rubriken ($w)");
      form_text($x['help'], 300, "hjälptexten ($w)", false);
      form_text($x['placeholder'], 200, "exempeltexten ($w)", false);
      if (!is_bool($x['required']) || !is_bool($x['dynamic'])) throw new InvalidArgumentException("Ogiltigt val i $w");
      if ($x['dynamic'] && $x['type'] !== 'select') throw new InvalidArgumentException("Bara listval kan hämtas från webbplatsen ($w)");
      if (!is_array($x['options']) || !array_is_list($x['options']) || count($x['options']) > FORM_OPTIONS_MAX)
        throw new InvalidArgumentException("Högst " . FORM_OPTIONS_MAX . " val i $w");
      if ($x['type'] === 'select' && !$x['dynamic'] && !$x['options']) throw new InvalidArgumentException("Lägg till minst ett val i $w");
      foreach ($x['options'] as $o) form_text($o, 120, "valen ($w)");
      if (count(array_unique($x['options'])) !== count($x['options'])) throw new InvalidArgumentException("Samma val finns två gånger i $w");
    }
  }
}

// Sparar formulären. $base = kontrollsumman när sidan öppnades, så att två personer inte skriver över varandra.
function forms_save(array $list, string $base): string {
  $list = array_map(fn($f) => is_array($f) ? form_normalize($f) : $f, $list);
  validate_forms($list);
  return with_site_lock(function () use ($list, $base) {
    if ($base !== forms_version(forms_load()))
      json_out(['error' => 'Någon annan har ändrat formulären sedan du öppnade sidan. Ladda om och gör om dina ändringar.'], 409);
    if (!is_dir(STORAGE_DIR)) mkdir(STORAGE_DIR, 0775, true);
    if (is_file(FORMS_FILE)) copy(FORMS_FILE, FORMS_FILE . '.bak');
    atomic_write(FORMS_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return forms_version($list);
  });
}

function forms_version(array $list): string {
  return sha1(json_encode($list, JSON_UNESCAPED_UNICODE));
}

// Det besökarens webbläsare får veta om ett formulär (inte mottagare eller ämnesrad).
function form_public(array $f): array {
  return ['id' => $f['id'], 'title' => $f['title'], 'intro' => $f['intro'], 'button' => $f['button'], 'success' => $f['success'],
    'fields' => array_map(fn($x) => array_diff_key($x, ['dynamic' => 1]), $f['fields'])];
}

// ---- Tidsstämpel: stoppar robotar som skickar direkt, utan cookie ----

function form_secret(): string {
  $file = STORAGE_DIR . '/formular-nyckel.txt';
  $key = is_file($file) ? trim((string)file_get_contents($file)) : '';
  if (strlen($key) < 32) {
    if (!is_dir(STORAGE_DIR)) mkdir(STORAGE_DIR, 0775, true);
    $key = bin2hex(random_bytes(32));
    file_put_contents($file, $key, LOCK_EX);
  }
  return $key;
}

function form_token(string $id): string {
  $t = (string)time();
  return $t . '.' . substr(hash_hmac('sha256', "$id|$t", form_secret()), 0, 32);
}

// null = godkänd, annars ett meddelande till besökaren.
function form_token_error(string $id, string $token): ?string {
  [$t, $sig] = array_pad(explode('.', $token, 2), 2, '');
  if (!ctype_digit($t) || !hash_equals(substr(hash_hmac('sha256', "$id|$t", form_secret()), 0, 32), $sig))
    return 'Formuläret kunde inte kontrolleras. Ladda om sidan och försök igen.';
  $age = time() - (int)$t;
  if ($age < 3) return 'Formuläret skickades för snabbt. Vänta någon sekund och försök igen.';
  if ($age > 2 * 86400) return 'Sidan har varit öppen länge. Kontrollera uppgifterna och skicka igen.';
  return null;
}

// ---- Skräpfilter (1.20) ----
// Robotar som klarar skräpfällan och tidsspärren skickar ändå reklam: länkar, SEO- och kryptoerbjudanden och text på
// andra skriftsystem. Sådana inskick sparas som skräp (status 'skräp') och mejlas inte, så att ett riktigt meddelande
// som hamnat fel går att hitta i CMS:et ("Inte skräp" skickar mejlet i efterhand). Besökaren ser samma tack som vanligt.
const FORM_SPAM_ORD = ['seo', 'backlink', 'backlinks', 'bitcoin', 'crypto', 'cryptocurrency', 'casino', 'viagra', 'cialis', 'porn',
  'forex', 'loan', 'loans', 'betting', 'escort', 'nft', 'airdrop', 'whatsapp', 'telegram', 'guest post', 'link building',
  'search engine', 'google ranking', 'rank your', 'first page of google', 'web design', 'website design', 'traffic to your',
  'marketing services', 'lead generation', 'unsubscribe', 'investment opportunity', 'make money', 'earn money'];
const FORM_SPAM_STARKA = ['viagra', 'cialis', 'casino', 'porn', 'escort', 'backlink', 'backlinks', 'bitcoin'];

// null = ser ut som ett riktigt inskick, annars orsaken (visas i CMS:et). $rows = [[fält, värde], …].
function form_spam_reason(array $rows): ?string {
  $all = '';
  foreach ($rows as [$field, $v]) {
    $v = (string)$v;
    if ($v === '') continue;
    $all .= "\n" . $v;
    // Länk i ett kort fält (namn, plats, ämne): det skriver ingen människa.
    if (in_array($field['type'], ['text', 'select'], true) && preg_match('~https?://|www\.\S+\.\w{2,}~i', $v))
      return 'Länk i fältet "' . rtrim($field['label'], ' :') . '"';
  }
  if (preg_match('~<a\s|\[url[=\]]|\[link[=\]]~i', $all)) return 'Länk skriven som HTML eller BBCode';
  $links = preg_match_all('~https?://|www\.\S+\.\w{2,}~i', $all);
  if ($links >= 3) return "$links länkar i texten";
  // Mest ett annat skriftsystem än latinska bokstäver (kyrilliska, kinesiska, arabiska …).
  $letters = preg_match_all('/\p{L}/u', $all);
  $latin = preg_match_all('/\p{Latin}/u', $all);
  if ($letters >= 20 && $latin / $letters < 0.5) return 'Texten är mest skriven med andra tecken än svenska, engelska eller tyska';
  $low = mb_strtolower($all);
  $hits = array_values(array_filter(FORM_SPAM_ORD, fn($w) => preg_match('/(?<!\p{L})' . preg_quote($w, '/') . '(?!\p{L})/u', $low)));
  $strong = array_intersect($hits, FORM_SPAM_STARKA);
  if ($strong) return 'Typiskt spamord: ' . implode(', ', $strong);
  if (count($hits) >= 2 || ($hits && $links >= 1)) return 'Typiska spamord: ' . implode(', ', $hits) . ($links ? " och $links länk(ar)" : '');
  return null;
}

// ---- Inskick ----

// Valen i ett listfält: [värde => text]. Fasta val har texten som värde; dynamiska kommer från webbplatsen.
function form_options(array $field, array $dynamic): array {
  if ($field['dynamic']) return array_map('strval', $dynamic[$field['id']] ?? []);
  return array_combine($field['options'], $field['options']) ?: [];
}

// Tar emot ett inskick. $post/$files = $_POST/$_FILES, $dynamic = [fält-id => [värde => text]] för dynamiska listval.
// Returnerar ['ok' => bool, 'errors' => [...], 'values' => [fält-id => värde]] – värdena för att fylla i formuläret igen.
function form_submit(array $form, array $post, array $files, array $dynamic = []): array {
  $values = [];
  foreach ($form['fields'] as $x) if (!in_array($x['type'], FORM_UPLOAD_TYPES, true)) $values[$x['id']] = is_string($post[$x['id']] ?? null) ? $post[$x['id']] : '';
  $fail = fn(array $errors) => ['ok' => false, 'errors' => $errors, 'values' => $values];

  if (!$form['active']) return $fail(['Formuläret tar inte emot några inskick just nu.']);
  // Robot: låtsas att allt gick bra.
  if (trim((string)($post[FORM_HONEYPOT] ?? '')) !== '') return ['ok' => true, 'errors' => [], 'values' => []];
  if ($e = form_token_error($form['id'], (string)($post['cms_t'] ?? ''))) return $fail([$e]);

  $errors = [];
  $rows = [];
  $images = [];
  foreach ($form['fields'] as $x) {
    $label = $x['label'];
    // Rubriken inom citattecken i felmeddelandena, eftersom den ofta är en fråga ("Vad gäller det?").
    $q = rtrim($label, ' :');
    if (in_array($x['type'], FORM_UPLOAD_TYPES, true)) {
      $file = $files[$x['id']] ?? null;
      if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || ($file['name'] ?? '') === '') {
        if ($x['required']) $errors[] = $x['type'] === 'file' ? "Bifoga en fil i \"$q\"." : "Bifoga en bild i \"$q\".";
        continue;
      }
      // 'file' (1.30): en PDF sparas som den är, en bild krymps som i 'image'. $err nollställs först: för 'image'
      // anropas aldrig form_pdf(), och en odefinierad $err gav en varning som stoppade omdirigeringen efter inskicket (2.4.4).
      $err = null;
      $pdf = $x['type'] === 'file' ? form_pdf($file, $err) : null;
      if ($pdf !== null) { $images[] = ['label' => $label, 'data' => $pdf, 'ext' => 'pdf']; continue; }
      if ($err) { $errors[] = "\"$q\": $err"; continue; }
      $img = form_image($file, $err);
      if ($err) { $errors[] = "\"$q\": " . ($x['type'] === 'file' ? 'Filen är varken en PDF eller en bild som går att läsa (JPG, PNG eller WEBP).' : $err); continue; }
      $images[] = ['label' => $label, 'data' => $img, 'ext' => 'jpg'];
      continue;
    }
    // Kryssruta (1.30): ikryssad = "Ja". Måste den kryssas i stoppas inskicket annars.
    if ($x['type'] === 'consent') {
      $on = ($values[$x['id']] ?? '') !== '';
      $values[$x['id']] = $on ? FORM_CONSENT_YES : '';
      if (!$on && $x['required']) { $errors[] = "Kryssa i \"$q\"."; continue; }
      $rows[] = [$x, $on ? FORM_CONSENT_YES : ''];
      continue;
    }
    if (!mb_check_encoding($values[$x['id']], 'UTF-8')) {
      $values[$x['id']] = '';
      $errors[] = "\"$q\" innehåller otillåtna tecken.";
      continue;
    }
    $v = str_replace("\r\n", "\n", trim($values[$x['id']]));
    if ($x['type'] !== 'textarea') $v = preg_replace('/\s+/u', ' ', $v);
    $values[$x['id']] = $v;
    if ($x['type'] === 'select') {
      $opts = form_options($x, $dynamic);
      if (!array_key_exists($v, $opts)) {
        if ($v === '' && !$x['required']) { $rows[] = [$x, '']; continue; }
        $errors[] = "Välj ett alternativ i \"$q\".";
        continue;
      }
      $rows[] = [$x, $opts[$v]];
      continue;
    }
    if ($v === '') {
      if ($x['required']) $errors[] = "Fyll i \"$q\".";
      $rows[] = [$x, ''];
      continue;
    }
    $max = FORM_TEXT_MAX[$x['type']];
    if (mb_strlen($v) > $max) { $errors[] = "\"$q\" får vara högst $max tecken."; continue; }
    if (preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $v)) { $errors[] = "\"$q\" innehåller otillåtna tecken."; continue; }
    if ($x['type'] === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Ange en giltig e-postadress.'; continue; }
    if ($x['type'] === 'tel' && !preg_match('/^[0-9+\-() ]{5,30}$/', $v)) { $errors[] = 'Ange ett giltigt telefonnummer.'; continue; }
    $rows[] = [$x, $v];
  }
  if ($errors) return $fail($errors);
  if (login_attempts(null, 'form') >= FORM_SUBMITS_MAX)
    return $fail(['Det har kommit många inskick från din anslutning. Vänta en kvart och försök igen.']);
  login_attempts(true, 'form');

  // Spara först, så att inget går förlorat om mejlet inte kommer fram.
  $id = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
  $dir = FORMS_ENTRY_DIR . '/' . $form['id'];
  if (!is_dir($dir)) mkdir($dir, 0775, true);
  $entry = ['id' => $id, 'form' => $form['id'], 'title' => $form['title'], 'created' => date('c'), 'status' => 'ny',
    'values' => array_map(fn($r) => ['id' => $r[0]['id'], 'label' => $r[0]['label'], 'type' => $r[0]['type'], 'value' => $r[1]], $rows),
    'files' => [], 'mailed' => false];
  foreach ($images as $n => $img) {
    $file = "$id-" . ($n + 1) . '.' . ($img['ext'] ?? 'jpg');
    file_put_contents("$dir/$file", $img['data']);
    $entry['files'][] = ['label' => $img['label'], 'file' => $file];
  }
  // Gamla inskick i det här formuläret tas bort nu, inte bara när någon öppnar Inkommet (1.30).
  form_prune($form['id']);
  // Skräp: sparas men mejlas inte. Besökaren (roboten) får samma svar som vanligt.
  if ($spam = form_spam_reason($rows)) {
    $entry['status'] = 'skräp';
    $entry['spam'] = $spam;
    form_entry_write($entry);
    return ['ok' => true, 'errors' => [], 'values' => []];
  }
  form_entry_write($entry);

  $entry['mailed'] = form_mail($form, $entry, $images);
  form_entry_write($entry);
  // Andra moduler (1.35, t.ex. service) får veta att något kom in. De får svara med en notis (ett ord, a–z och -),
  // vars text modulen själv ger med 'form_note' – t.ex. "Vi vet redan om felet" när samma fel redan är anmält.
  $note = '';
  foreach (modules() as $mod) {
    if (!isset($mod['form_submitted'])) continue;
    try { $n = $mod['form_submitted']($form, $entry); } catch (Throwable $e) { error_log('[cms] form_submitted: ' . $e); $n = null; }
    if (is_string($n) && preg_match('/^[a-z][a-z0-9-]{0,39}$/', $n)) $note = $n;
  }
  return ['ok' => true, 'errors' => [], 'values' => [], 'note' => $note];
}

// Texten till en notis från form_submitted (1.35), eller null. Visas under formulärets vanliga tack-text.
function form_note_text(array $form, string $note): ?string {
  if (!preg_match('/^[a-z][a-z0-9-]{0,39}$/', $note)) return null;
  foreach (modules() as $mod) {
    if (!isset($mod['form_note'])) continue;
    $t = $mod['form_note']($form, $note);
    if (is_string($t) && $t !== '') return $t;
  }
  return null;
}

// Mejlar ett sparat inskick i efterhand (t.ex. när det markerats som "Inte skräp"). Bilderna läses från disken.
function form_mail_saved(array $entry): bool {
  $form = form_get($entry['form']);
  if (!$form) return false;
  $images = [];
  foreach ($entry['files'] as $f) {
    $path = FORMS_ENTRY_DIR . '/' . $entry['form'] . '/' . $f['file'];
    if (is_file($path)) $images[] = ['label' => $f['label'], 'data' => (string)file_get_contents($path), 'ext' => pathinfo($f['file'], PATHINFO_EXTENSION)];
  }
  return form_mail($form, $entry, $images);
}

function form_mail(array $form, array $entry, array $images): bool {
  if (!$form['recipients']) return false;
  $by = [];
  $replyTo = '';
  foreach ($entry['values'] as $v) {
    $by[$v['id']] = $v['value'];
    if ($replyTo === '' && $v['type'] === 'email' && $v['value'] !== '') $replyTo = $v['value'];
  }
  $subject = preg_replace_callback('/\{([a-z][a-z0-9_]*)\}/', fn($m) => preg_replace('/\s+/u', ' ', $by[$m[1]] ?? ''), $form['subject']);
  $subject = mb_substr(trim(preg_replace('/\(\s*\)|\s{2,}/u', ' ', $subject)), 0, 200);
  $lines = ["Nytt inskick från formuläret \"{$form['title']}\" på webbplatsen.", ''];
  $url = rtrim(config()['site_url'], '/');
  if (!$form['mail_details']) {
    // Känsliga uppgifter (1.30): bara att något har kommit in. Fälten och filerna finns i CMS:et, bakom inloggning.
    $lines[] = 'Uppgifterna skickas inte med e-post. Logga in i CMS:et och läs dem under Formulär → Inkommet'
      . ($url !== '' ? ":\n$url/cms/page.php?m=formular" : '.');
    $keep = form_keep_days($form);
    $lines[] = "\nInskicket tas bort automatiskt efter $keep dagar. Ta bort det med \"Klar – radera\" när ärendet är klart.";
    $images = [];
    $replyTo = '';
  } else {
    foreach ($entry['values'] as $v) {
      $val = $v['value'] === '' ? '(ej ifyllt)' : $v['value'];
      $lines[] = $v['type'] === 'textarea' ? "{$v['label']}:\n$val\n" : "{$v['label']}: $val";
    }
    if ($images) $lines[] = "\nBifogade filer: " . count($images);
    if ($url !== '') $lines[] = "\nAlla inskick finns också i CMS:et: $url/cms/page.php?m=formular";
  }
  if ($replyTo !== '') $lines[] = 'Svara på det här mejlet för att svara avsändaren.';
  $att = array_map(fn($img, $n) => ($img['ext'] ?? 'jpg') === 'pdf'
    ? ['name' => $form['id'] . '-fil-' . ($n + 1) . '.pdf', 'mime' => 'application/pdf', 'data' => $img['data']]
    : ['name' => $form['id'] . '-bild-' . ($n + 1) . '.jpg', 'mime' => 'image/jpeg', 'data' => $img['data']], $images, array_keys($images));
  $ok = false;
  foreach ($form['recipients'] as $to) {
    $sent = send_mail($to, $subject, implode("\n", $lines), ['reply_to' => $replyTo, 'attachments' => $att]);
    if (!$sent) error_log("[cms] Kunde inte mejla inskick {$entry['id']} till $to");
    $ok = $ok || $sent;
  }
  return $ok;
}

// En uppladdad PDF (1.30): innehållet om filen är en PDF, annars null. $err sätts bara när filen inte gick att ta emot
// eller är en för stor PDF; är den ingen PDF är $err null (då prövas den som bild).
function form_pdf(array $file, ?string &$err): ?string {
  $err = null;
  $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
  $tmp = (string)($file['tmp_name'] ?? '');
  if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) { $err = 'Filen är för stor (max ' . (FORM_PDF_MAX >> 20) . ' MB).'; return null; }
  if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { $err = 'Filen kunde inte laddas upp. Försök igen.'; return null; }
  $head = (string)@file_get_contents($tmp, false, null, 0, 5);
  if ($head !== '%PDF-' || (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== 'application/pdf') return null;
  if (filesize($tmp) > FORM_PDF_MAX) { $err = 'PDF:en är för stor (max ' . (FORM_PDF_MAX >> 20) . ' MB).'; return null; }
  return (string)file_get_contents($tmp);
}

// Kontrollerar en uppladdad bild, vänder den rätt, skalar ned den och returnerar den som JPEG.
function form_image(array $file, ?string &$err): ?string {
  $err = null;
  $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
  if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > FORM_IMAGE_MAX) {
    $err = 'Bilden är för stor (max ' . (FORM_IMAGE_MAX >> 20) . ' MB).';
    return null;
  }
  $tmp = (string)($file['tmp_name'] ?? '');
  if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { $err = 'Bilden kunde inte laddas upp. Försök igen.'; return null; }
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
  $size = @getimagesize($tmp);
  if (!$size) { $err = 'Filen är inte en bild som går att läsa (JPG, PNG eller WEBP).'; return null; }
  if ($size[0] * $size[1] > FORM_IMAGE_PIXELS) { $err = 'Bilden har för hög upplösning. Prova att ta en skärmbild av den och skicka den i stället.'; return null; }
  // En mobilbild på 12–48 megapixlar behöver mycket minne när den packas upp.
  $mem = (string)ini_get('memory_limit');
  $bytes = (int)$mem * (['k' => 1 << 10, 'm' => 1 << 20, 'g' => 1 << 30][strtolower(substr($mem, -1))] ?? 1);
  if ($mem !== '-1' && $bytes < (384 << 20) && function_exists('ini_set')) @ini_set('memory_limit', '384M');
  $src = match ($mime) {
    'image/jpeg' => @imagecreatefromjpeg($tmp),
    'image/png' => @imagecreatefrompng($tmp),
    'image/webp' => @imagecreatefromwebp($tmp),
    default => false,
  };
  if (!$src) { $err = 'Filen är inte en bild som går att läsa (JPG, PNG eller WEBP).'; return null; }
  // Mobilbilder ligger ofta på sidan med en EXIF-uppgift om hur de ska vändas.
  if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
    $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
    $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($deg && ($r = imagerotate($src, $deg, 0))) $src = $r;
  }
  $w = imagesx($src);
  $hgt = imagesy($src);
  $nw = min($w, FORM_IMAGE_WIDTH);
  $nh = max(1, (int)round($hgt * $nw / $w));
  $out = imagecreatetruecolor($nw, $nh);
  imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
  imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $hgt);
  ob_start();
  imagejpeg($out, null, 85);
  return (string)ob_get_clean();
}

function form_entry_file(string $form, string $id): string {
  if (!preg_match(FORM_ID_PATTERN, $form) || !preg_match(FORM_ENTRY_PATTERN, $id)) throw new InvalidArgumentException('Ogiltigt inskick');
  return FORMS_ENTRY_DIR . "/$form/$id.json";
}

function form_entry_write(array $entry): void {
  atomic_write(form_entry_file($entry['form'], $entry['id']), json_encode($entry, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function form_entry_read(string $form, string $id): array {
  $f = form_entry_file($form, $id);
  $e = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
  if (!is_array($e)) throw new InvalidArgumentException('Inskicket finns inte längre');
  return $e;
}

function form_entry_delete(string $form, string $id): void {
  $e = form_entry_read($form, $id);
  foreach ($e['files'] ?? [] as $x) if (preg_match('/^[\w-]+\.(jpg|pdf)$/', $x['file'])) @unlink(FORMS_ENTRY_DIR . "/$form/{$x['file']}");
  @unlink(form_entry_file($form, $id));
}

// Hur många dagar formulärets inskick sparas: formulärets keep_days (1.30), annars config form_keep_days.
function form_keep_days(?array $form): int {
  $own = (int)($form['keep_days'] ?? 0);
  return $own > 0 ? $own : max(1, (int)config()['form_keep_days']);
}

// Tar bort ett formulärs inskick som är äldre än formulärets sparatid. Formulär som tagits bort: config form_keep_days.
function form_prune(string $form): void {
  if (!preg_match(FORM_ID_PATTERN, $form)) return;
  $limit = date('Ymd', time() - form_keep_days(form_get($form)) * 86400);
  foreach (glob(FORMS_ENTRY_DIR . "/$form/*.json") ?: [] as $f) {
    $id = basename($f, '.json');
    if (preg_match(FORM_ENTRY_PATTERN, $id) && substr($id, 0, 8) < $limit) form_entry_delete($form, $id);
  }
}

// Alla inskick, nyast först, grupperade per formulär. Gamla inskick rensas bort först.
function form_entries(): array {
  $out = [];
  foreach (glob(FORMS_ENTRY_DIR . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
    $form = basename($dir);
    if (!preg_match(FORM_ID_PATTERN, $form)) continue;
    form_prune($form);
    $files = glob("$dir/*.json") ?: [];
    rsort($files);
    foreach ($files as $f) {
      $id = basename($f, '.json');
      if (!preg_match(FORM_ENTRY_PATTERN, $id)) continue;
      $e = json_decode((string)file_get_contents($f), true);
      if (is_array($e)) $out[$form][] = $e;
    }
  }
  return $out;
}
