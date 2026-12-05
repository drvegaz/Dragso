<?php
// Områdeskartan i 3D (TEST 2026-12-05, assets/karta3d/): inställningarna till skriptet. Fliken visas på Upplev (aktiviteter.php).
//   window.DragsoKarta3D = { redigera, lagen, sparaUrl, csrf }
// - redigera: true bara för den som är inloggad i CMS:et. Sessionen läses bara om webbläsaren redan har CMS:ets kaka,
//   så att besökare inte får någon (som cms_edit_user() i modulen sprak). Måste anropas före sidans första utskrift.
// - lagen: objektens lägen {grupp: {x, z, r}} från cms/storage/karta3d.json (sparas av api/karta3d.php). Grupper som
//   inte står där ligger där modellen placerar dem. Lägena gäller den här modellen: en ny modell = placera om en gång.
// Ta bort testet: raderna i aktiviteter.php, den här filen, api/karta3d.php, assets/karta3d/ och cms/storage/karta3d.json.

const DR_KARTA3D_FIL = __DIR__ . '/../cms/storage/karta3d.json';

function dr_karta3d_lagen(): array {
  $d = is_file(DR_KARTA3D_FIL) ? json_decode((string)file_get_contents(DR_KARTA3D_FIL), true) : null;
  return is_array($d['lagen'] ?? null) ? $d['lagen'] : [];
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
  $cfg = ['redigera' => $user !== null, 'lagen' => (object)dr_karta3d_lagen(), 'sparaUrl' => '/api/karta3d.php'];
  if ($csrf) $cfg['csrf'] = $csrf;
  return $cfg;
}

// Skripttaggarna, före </body>.
function dr_karta3d_script(): string {
  $json = json_encode(dr_karta3d_cfg(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
  return "<script>window.DragsoKarta3D = $json;</script>\n"
    . '<script src="' . h(dr_asset('/assets/karta3d/karta3d.js')) . '" defer></script>';
}
