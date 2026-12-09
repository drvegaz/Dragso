<?php
// Översättningar från redigeringsläget (2.5). Läses in av module.php.
//
// 1. En text ändras på huvudspråket: i18n_editor_field säger vilka språk som har en godkänd översättning av fältet och,
//    när bara siffror har bytts (pris, tid, år), hur översättningen blir med samma siffror bytta. Redaktören godkänner
//    eller skriver om i rutan; översättningarna ligger i utkastet (draft_save, translations) tills Publicera.
// 2. Redigeringsläget på en översatt sida (/en/boende?edit): i18n_editor_lang ger språkets texter per nyckel, så att
//    sidan kan visa och ändra dem. Inget skrivs förrän Publicera.
// Publicera sparar ändringarna med i18n_editor_save, efter huvudspråket, så att källtexten blir den publicerade.

// Ett tal: siffror i grupper om tre med mellanslag (1 500, 12 000), eller siffror med . , : emellan (2,5 · 16:30 · 1,500).
const I18N_NUM_RE = '/\d{1,3}(?:[ \x{00A0}\x{202F}]\d{3})+(?!\d)|\d+(?:[.,:]\d+)*/u';

// [[talet, position], …]
function i18n_nums(string $t): array {
  preg_match_all(I18N_NUM_RE, $t, $m, PREG_OFFSET_CAPTURE);
  return $m[0];
}

// Talets siffror utan skiljetecken: "1 500", "1,500" och "1500" är samma tal, likaså "2,5" och "2.5", på alla språk.
function i18n_digits(string $n): string {
  return preg_replace('/\D/', '', $n);
}

function i18n_skeleton(string $t): string {
  return preg_replace(I18N_NUM_RE, '#', $t);
}

// Vad som har hänt med talen när $old blev $new.
// pure  = bara tal har ändrats (resten av texten är exakt densamma)
// pairs = [[gammalt, nytt, antal], …] för tal som har bytts; antal = hur många gånger talet står i den gamla texten
// unsure = gamla tal som står flera gånger men inte har bytts likadant överallt (går inte att byta automatiskt)
// Talen jämförs i ordning, så det fungerar bara när det är lika många tal före och efter.
function i18n_num_changes(string $old, string $new): array {
  $pure = $old !== $new && i18n_skeleton($old) === i18n_skeleton($new);
  $a = i18n_nums($old);
  $b = i18n_nums($new);
  if (count($a) !== count($b)) return ['pure' => false, 'pairs' => [], 'unsure' => []];
  $map = [];
  $unsure = [];
  foreach ($a as $i => [$s]) {
    $d = i18n_digits($s);
    $n = $b[$i][0];
    if (!isset($map[$d])) $map[$d] = ['old' => $s, 'new' => $n, 'count' => 0];
    elseif (i18n_digits($map[$d]['new']) !== i18n_digits($n)) $unsure[$d] = $s;
    $map[$d]['count']++;
  }
  $pairs = [];
  foreach ($map as $d => $p) {
    if (isset($unsure[$d]) || (string)$d === i18n_digits($p['new'])) continue;
    $pairs[] = [$p['old'], $p['new'], $p['count']];
  }
  return ['pure' => $pure, 'pairs' => $pairs, 'unsure' => array_values($unsure)];
}

// Det nya talet skrivet som översättningen skriver talet: 1,500 → 1,800 och 16.30 → 17.00 (samma antal siffror byts en
// och en), 9:00 → 10:00, heltal med eller utan tusentalsavgränsare. null = vet inte hur (t.ex. decimaltal som blir längre).
function i18n_num_format(string $tok, string $new): ?string {
  $dt = i18n_digits($tok);
  $dn = i18n_digits($new);
  if (strlen($dt) === strlen($dn)) {
    $i = 0;
    return preg_replace_callback('/\d/', function () use ($dn, &$i) { return $dn[$i++]; }, $tok);
  }
  if (preg_match('/^\d{1,2}([:.])\d{2}$/', $tok, $m) && preg_match('/^(\d{1,2})[:.](\d{2})$/', $new, $n)) return $n[1] . $m[1] . $n[2];
  $int = '/^(?:\d{1,3}(?:[ \x{00A0}\x{202F}]\d{3})+|\d+)$/u';
  if (!preg_match($int, $new)) return null;
  if (preg_match('/^\d+$/', $tok)) return $dn;
  if (preg_match('/^\d{1,3}(?:([ \x{00A0}\x{202F},.])\d{3})+$/u', $tok, $m)) {
    return preg_replace('/\B(?=(\d{3})+$)/', $m[1], $dn);
  }
  return null;
}

// Byter talen i en översättning. Ett tal byts bara när det står lika många gånger som i texten på huvudspråket, så att
// inget annat tal med samma siffror råkar bytas. Svar: ['text' => …, 'missing' => [gamla tal som inte gick att byta]].
function i18n_num_apply(string $text, array $changes): array {
  $missing = $changes['unsure'];
  $count = [];
  foreach (i18n_nums($text) as [$s]) $count[i18n_digits($s)] = ($count[i18n_digits($s)] ?? 0) + 1;
  $to = [];
  foreach ($changes['pairs'] as [$old, $new, $n]) {
    if (($count[i18n_digits($old)] ?? 0) !== $n) { $missing[] = $old; continue; }
    $to[i18n_digits($old)] = $new;
  }
  // Allt i ett svep, så att två tal som byter plats (10 och 20 → 20 och 10) blir rätt.
  $out = preg_replace_callback(I18N_NUM_RE, function ($m) use (&$to, &$missing) {
    $d = i18n_digits($m[0]);
    if (!isset($to[$d])) return $m[0];
    $f = i18n_num_format($m[0], $to[$d]);
    if ($f === null) { $missing[] = $m[0]; return $m[0]; }
    return $f;
  }, $text);
  return ['text' => $out, 'missing' => array_values(array_unique($missing))];
}

// Översättningarna av ett fält, för rutan som kommer upp när texten på huvudspråket har ändrats.
// $texts = språk => text som redaktören redan har ändrat men inte publicerat (används i stället för den sparade).
function i18n_editor_field(string $key, string $old, string $new, array $texts): array {
  $site = load_site()['site'];
  $all = i18n_fields($site);
  $active = i18n_active($all);
  $changes = i18n_num_changes($old, $new);
  $langs = [];
  if (isset($active[$key])) {
    foreach (i18n_languages() as $l) {
      $code = $l['code'];
      [$tr] = i18n_reconcile($all, i18n_translations($code));
      $t = $tr[$key] ?? null;
      $saved = ($t['status'] ?? '') === 'approved' && isset($t['text']) ? (string)$t['text'] : null;
      $text = is_string($texts[$code] ?? null) ? $texts[$code] : $saved;
      if ($text === null) continue;
      $a = $changes['pairs'] || $changes['unsure'] ? i18n_num_apply($text, $changes) : ['text' => $text, 'missing' => []];
      $langs[] = ['code' => $code, 'name' => $l['name'], 'published' => !empty($l['published']), 'text' => $text, 'saved' => $saved,
        'auto' => $a['text'] !== $text ? $a['text'] : null, 'missing' => $a['missing'],
        // Var översättningen redan gammal (huvudspråket ändrat utan att översättningen följde med)?
        'stale' => $saved !== null && i18n_status($t, $all[$key]['source']) === 'changed'];
    }
  }
  return ['key' => $key, 'pure' => $changes['pure'], 'pairs' => array_map(fn($p) => [$p[0], $p[1]], $changes['pairs']),
    'unsure' => $changes['unsure'], 'langs' => $langs];
}

// Ett språks texter per nyckel, för redigeringsläget på en översatt sida. text = null: ingen godkänd översättning
// (sidan visar huvudspråket). skipped = fält som är likadana på alla språk.
function i18n_editor_lang(string $code): array {
  $lang = i18n_lang($code);
  $all = i18n_fields(load_site()['site']);
  [$active, $skipped] = i18n_split($all);
  [$tr] = i18n_reconcile($all, i18n_translations($code));
  $fields = [];
  foreach ($active as $k => $f) {
    $t = $tr[$k] ?? null;
    $fields[$k] = ['text' => ($t['status'] ?? '') === 'approved' && isset($t['text']) ? (string)$t['text'] : null,
      'status' => i18n_status($t, $f['source'])];
  }
  return ['code' => $code, 'name' => $lang['name'], 'published' => !empty($lang['published']), 'fields' => $fields,
    'skipped' => array_keys($skipped)];
}

// Kontrollerar en översättning i utkastet eller vid publicering: { lang, key, old: text|null, text }.
function i18n_editor_item($x): array {
  if (!is_array($x) || !is_string($x['lang'] ?? null) || !preg_match('/^[a-z]{2}$/', $x['lang'])
    || !is_string($x['key'] ?? null) || !preg_match('/^[\w\-@]+(\.[\w\-@]+)*$/', $x['key']) || strlen($x['key']) > 300
    || !is_string($x['text'] ?? null) || !(is_string($x['old'] ?? null) || ($x['old'] ?? null) === null))
    throw new InvalidArgumentException('Felaktig översättning i utkastet.');
  return ['lang' => $x['lang'], 'key' => $x['key'], 'old' => $x['old'] ?? null, 'text' => $x['text']];
}

// Sparar översättningar från redigeringsläget som godkända. En översättning som någon annan har ändrat sedan
// redaktören började (den sparade texten är varken old eller den nya) skrivs inte över utan kommer tillbaka i lost.
// Källtexten blir huvudspråkets publicerade text, så att översättningen räknas som klar. Körs inom with_site_lock().
function i18n_editor_save(array $items): array {
  $items = array_map('i18n_editor_item', $items);
  $site = load_site()['site'];
  $all = i18n_fields($site);
  $active = i18n_active($all);
  $by = [];
  foreach ($items as $it) $by[$it['lang']][] = $it;
  $saved = 0;
  $lost = [];
  foreach ($by as $code => $list) {
    i18n_lang($code);
    [$tr] = i18n_reconcile($all, i18n_translations($code));
    foreach ($list as $it) {
      $k = $it['key'];
      $f = $active[$k] ?? null;
      if (!$f) { $lost[] = $it + ['why' => 'gone']; continue; }
      $text = trim(str_replace("\r\n", "\n", $it['text']));
      if (!str_contains($f['source'], "\n")) $text = preg_replace('/\s*\n\s*/', ' ', $text);
      i18n_check_text($text);
      $cur = ($tr[$k]['status'] ?? '') === 'approved' && isset($tr[$k]['text']) ? (string)$tr[$k]['text'] : null;
      if ($cur !== $it['old'] && $cur !== $text) { $lost[] = $it + ['why' => 'changed', 'now' => $cur]; continue; }
      $tr[$k] = ['text' => $text, 'source' => $f['source'], 'status' => 'approved', 'by' => current_user(), 'at' => date('c')];
      $saved++;
    }
    [$tr] = i18n_memory_fill($active, $tr);
    i18n_backup($code);
    i18n_write(i18n_file($code), $tr);
  }
  if ($by) i18n_publish_all($site);
  return ['saved' => $saved, 'lost' => $lost];
}
