<?php
// Områdeskartan i 3D (TEST 2026-12-05, assets/karta3d/): inställningarna till skriptet. Fliken visas på Upplev (aktiviteter.php).
//   window.DragsoKarta3D = { redigera, lagen, tillagg, utkast, sparaUrl, csrf }
// - lagen och tillagg: det publicerade läget som alla ser (objektens lägen {grupp: {x, z, r}} och det som redaktörerna har
//   byggt: stugor, föremål, områden, linjer, träd, symboler; formatet står i assets/karta3d/README.md).
// - redigera, csrf, utkast: bara för den som är inloggad i CMS:et. Sessionen läses bara om webbläsaren redan har CMS:ets kaka,
//   så att besökare inte får någon (som cms_edit_user() i modulen sprak). Måste anropas före sidans första utskrift.
// Lagringen: cms/storage/karta3d.json {lagen, tillagg, av, tid, utkast?: {lagen, tillagg, av, tid}} och historiken i
// cms/storage/karta3d-historik.json (de senaste 50 sparningarna). api/karta3d.php sparar, publicerar och visar historiken.
// Äldre fil med bara {lagen, av, tid} läses som publicerad utan tillägg.
// Ta bort testet: raderna i aktiviteter.php, den här filen, api/karta3d.php, assets/karta3d/ och cms/storage/karta3d*.json.

const DR_KARTA3D_FIL = __DIR__ . '/../cms/storage/karta3d.json';
const DR_KARTA3D_HISTORIK = __DIR__ . '/../cms/storage/karta3d-historik.json';
const DR_KARTA3D_MAX_HISTORIK = 50;

function dr_karta3d_las(): array {
  $d = is_file(DR_KARTA3D_FIL) ? json_decode((string)file_get_contents(DR_KARTA3D_FIL), true) : null;
  return is_array($d) ? $d : [];
}

// Det publicerade läget: ['lagen' => [...], 'tillagg' => [...] | null]
function dr_karta3d_publicerat(): array {
  $d = dr_karta3d_las();
  return ['lagen' => is_array($d['lagen'] ?? null) ? $d['lagen'] : [], 'tillagg' => is_array($d['tillagg'] ?? null) ? $d['tillagg'] : null];
}

function dr_karta3d_cfg(): array {
  static $cfg = null;
  if ($cfg !== null) return $cfg;
  $user = null;
  $csrf = null;
  if (login_cookie_present() && !headers_sent()) {
    start_session();
    $user = current_user();
    if ($user) $csrf = csrf_token();
    session_write_close();
  }
  $pub = dr_karta3d_publicerat();
  $cfg = ['redigera' => $user !== null, 'lagen' => (object)$pub['lagen']];
  if ($pub['tillagg'] !== null) $cfg['tillagg'] = (object)$pub['tillagg'];
  if ($user !== null) {
    $cfg['sparaUrl'] = '/api/karta3d.php';
    $cfg['csrf'] = $csrf;
    $u = dr_karta3d_las()['utkast'] ?? null;
    if (is_array($u)) $cfg['utkast'] = ['lagen' => (object)($u['lagen'] ?? []), 'tillagg' => (object)($u['tillagg'] ?? []), 'tid' => (string)($u['tid'] ?? '')];
  }
  return $cfg;
}

// Skripttaggarna, före </body>.
function dr_karta3d_script(): string {
  $json = json_encode(dr_karta3d_cfg(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
  return "<script>window.DragsoKarta3D = $json;</script>\n"
    . '<script src="' . h(dr_asset('/assets/karta3d/karta3d.js')) . '" defer></script>';
}
