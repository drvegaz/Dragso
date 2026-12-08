<?php
// Modulen "service": appen för personalen (cms/app.php?m=service). Sidan är densamma för alla; inloggningen och
// felen hämtas med JavaScript från api.php?action=service_…, så att appen kan ligga på hemskärmen och uppdatera sig själv.
declare(strict_types=1);
$s = service_settings();
$base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/cms/app.php'))), '/');
$start = (string)($s['adress'] ?? '') !== '' ? (string)$s['adress'] : "$base/app.php?m=service";
$ikoner = is_array($s['ikoner'] ?? null) ? $s['ikoner'] : [];
$farg = array_values(array_filter([(string)$s['farg'], (string)config()['accent'], '#2563EB'], fn($c) => (bool)preg_match('/^#[0-9a-f]{3,8}$/i', $c)))[0];

// Webbappens manifest: så att appen kan läggas på hemskärmen och öppnas utan webbläsarens adressfält.
if (isset($_GET['manifest'])) {
  header('Content-Type: application/manifest+json; charset=utf-8');
  $icons = [];
  foreach ($ikoner as $size => $src) if (in_array((string)$size, ['192', '512'], true)) $icons[] = ['src' => $src, 'sizes' => "{$size}x$size", 'type' => 'image/png'];
  echo json_encode(['name' => $s['namn'], 'short_name' => 'Service', 'start_url' => $start, 'scope' => '/', 'display' => 'standalone',
    'background_color' => '#f3f6f9', 'theme_color' => $farg, 'icons' => $icons], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="<?= h($farg) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Service">
<title><?= h($s['namn']) ?></title>
<link rel="manifest" href="<?= h("$base/app.php?m=service&manifest=1") ?>">
<?php if (isset($ikoner['180'])): ?><link rel="apple-touch-icon" href="<?= h((string)$ikoner['180']) ?>"><?php endif; ?>
<style>
  :root{--accent:<?= h($farg) ?>;--ink:#1f2933;--muted:#5b6670;--line:#d8e0e8;--bg:#f3f6f9;--card:#fff;
    --ny-bg:#fff4e5;--ny:#8a4a12;--pagar-bg:#e3effb;--pagar:#0b4f8a;--klar-bg:#e6f4ea;--klar:#1f5e30;--knapp:#0b62b0;--ok:#237a3b}
  @media (prefers-color-scheme:dark){:root{--ink:#e8edf2;--muted:#a7b3bf;--line:#33404d;--bg:#0f1720;--card:#182330;
    --ny-bg:#3a2a15;--ny:#ffc98a;--pagar-bg:#16324d;--pagar:#9fd0ff;--klar-bg:#163322;--klar:#a6e3b6;--knapp:#2f8de0;--ok:#2f9a4c}}
  *{box-sizing:border-box}
  html,body{margin:0;height:100%}
  body{background:var(--bg);color:var(--ink);font:16px/1.45 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;-webkit-text-size-adjust:100%}
  button,input,select,textarea{font:inherit;color:inherit}
  #app{max-width:640px;margin:0 auto;min-height:100%;display:flex;flex-direction:column}
  .top{background:var(--accent);color:#fff;padding:calc(12px + env(safe-area-inset-top)) 16px 12px;display:flex;align-items:center;justify-content:space-between;gap:12px;position:sticky;top:0;z-index:3}
  .top b{font-size:20px;display:block;line-height:1.2}
  .top small{font-size:14px;opacity:.95}
  .pill{background:#fff;color:#0b3d66;border-radius:999px;padding:4px 12px;font-weight:700;font-size:15px;white-space:nowrap}
  main{flex:1;padding:12px 12px 96px}
  .flikar{display:flex;gap:6px;margin:0 0 12px}
  .flikar button{flex:1;min-height:44px;border-radius:999px;border:1px solid var(--line);background:var(--card);color:var(--knapp);font-weight:700;font-size:15px;cursor:pointer}
  .flikar button[aria-pressed=true]{background:var(--knapp);border-color:var(--knapp);color:#fff}
  .grupp{margin:0 0 16px}
  .etikett{display:block;font-size:13px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;margin:0 0 6px}
  .kort{display:flex;flex-direction:column;gap:2px;width:100%;text-align:left;background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin:0 0 6px;cursor:pointer;min-height:64px}
  .kort .rad1{display:flex;justify-content:space-between;gap:8px;font-weight:700;font-size:17px}
  .kort .tid{font-weight:400;font-size:14px;color:var(--muted);white-space:nowrap}
  .kort .info{font-size:13px;font-weight:600;color:var(--pagar)}
  .tomt{text-align:center;color:var(--muted);margin:48px 16px}
  .tillbaka{background:none;border:0;color:var(--knapp);font-weight:600;min-height:44px;padding:0;cursor:pointer}
  h1{font-size:27px;line-height:1.2;margin:0}
  .problem{font-size:19px;font-weight:600;margin:4px 0 10px}
  .status{display:inline-block;border-radius:999px;padding:3px 10px;font-weight:700;font-size:14px}
  .st-ny{background:var(--ny-bg);color:var(--ny)}.st-pagar{background:var(--pagar-bg);color:var(--pagar)}.st-klar{background:var(--klar-bg);color:var(--klar)}
  .ruta{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin:12px 0}
  .ruta p{margin:0 0 6px}.ruta p:last-child{margin:0}
  .meta{color:var(--muted);font-size:15px;margin:10px 0}
  .meta div{margin:2px 0}
  .bilder{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 0}
  .bilder img{width:96px;height:96px;object-fit:cover;border-radius:8px;border:1px solid var(--line)}
  .knapp{display:block;width:100%;min-height:52px;border:0;border-radius:10px;background:var(--knapp);color:#fff;font-weight:700;font-size:17px;cursor:pointer;margin:12px 0 0}
  .knapp.ok{background:var(--ok)}
  .knapp.ljus{background:var(--card);color:var(--knapp);border:1px solid var(--line);font-size:15px;min-height:48px}
  .knapp:disabled{opacity:.5}
  .lank{display:block;width:100%;background:none;border:0;color:var(--muted);min-height:44px;cursor:pointer;margin:6px 0 0}
  label{display:block;font-size:14px;font-weight:700;color:var(--muted);margin:14px 0 6px}
  select,input[type=text],input[type=tel],textarea{width:100%;min-height:48px;border:1px solid var(--line);border-radius:8px;padding:10px 12px;font-size:16px;background:var(--card)}
  .kryss{display:flex;align-items:center;gap:10px;font-size:16px;color:var(--ink);font-weight:400;min-height:44px}
  .kryss input{width:22px;height:22px}
  .klarruta{background:var(--klar-bg);color:var(--klar);border-radius:10px;padding:12px 14px;margin:12px 0}
  .logg{font-size:14px;color:var(--muted);margin:16px 0 0;padding:0;list-style:none}
  .logg li{padding:4px 0;border-top:1px solid var(--line)}
  .siffror{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:12px 0}
  .siffror div{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px}
  .siffror b{display:block;font-size:30px;color:var(--pagar);font-variant-numeric:tabular-nums}
  .siffror span{font-size:14px;color:var(--muted)}
  .stapel{margin:0 0 10px}
  .stapel .t{display:flex;justify-content:space-between;gap:8px;font-size:14px}
  .stapel .bar{height:8px;background:var(--line);border-radius:4px;margin:4px 0 0}
  .stapel .bar i{display:block;height:8px;background:var(--accent);border-radius:4px}
  nav{position:fixed;left:0;right:0;bottom:0;background:var(--card);border-top:1px solid var(--line);display:flex;justify-content:center;padding-bottom:env(safe-area-inset-bottom);z-index:3}
  nav div{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));width:100%;max-width:640px}
  nav button{min-height:62px;border:0;background:none;font-size:16px;font-weight:600;color:var(--muted);cursor:pointer}
  nav button[aria-current=page]{color:var(--knapp);font-weight:800;box-shadow:inset 0 3px 0 var(--accent)}
  .toast{position:fixed;left:12px;right:12px;bottom:calc(76px + env(safe-area-inset-bottom));max-width:616px;margin:0 auto;background:#0d1626;color:#eef3f8;border-radius:10px;padding:12px 14px;z-index:5;box-shadow:0 6px 20px rgba(0,0,0,.25)}
  .minikarta{display:block;width:100%;padding:0;position:relative;height:200px;overflow:hidden;border-radius:10px;border:1px solid var(--line);margin:12px 0 0;background:#dfe8e2;cursor:pointer}
  .mk-yta{position:absolute;left:0;top:0;display:block}
  .mk-yta img,.kartyta img{display:block;width:100%;height:auto}
  .kartverktyg{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:0 0 8px}
  .kartverktyg button{width:48px;height:44px;margin-left:6px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--knapp);font-size:24px;font-weight:700;cursor:pointer}
  .kartverktyg button:disabled{opacity:.4}
  .forklaring{font-size:14px;color:var(--muted);display:flex;align-items:center;gap:6px}
  .forklaring .prick{position:static;transform:none;width:14px;height:14px;min-width:0;border-width:2px;display:inline-block;margin-left:6px}
  .kartram{position:relative;height:min(62vh,520px);overflow:hidden;border-radius:10px;border:1px solid var(--line);background:#dfe8e2;
    touch-action:none;user-select:none;-webkit-user-select:none;-webkit-touch-callout:none;cursor:grab}
  .kartram:active{cursor:grabbing}
  .kartyta{position:absolute;left:0;top:0;width:100%;transform-origin:0 0;will-change:transform}
  .kartyta.mjuk{transition:transform .25s ease}
  .kartyta img{pointer-events:none;-webkit-user-drag:none}
  .kartyta .prick{transform:translate(-50%,-50%) scale(calc(1 / var(--s, 1)))}
  .kartips{font-size:13px;color:var(--muted);margin:6px 0 0}
  .prick{position:absolute;transform:translate(-50%,-50%);min-width:30px;height:30px;padding:0 6px;border-radius:999px;border:3px solid #fff;
    box-shadow:0 1px 4px rgba(0,0,0,.45);font:700 14px/24px system-ui,sans-serif;color:#fff;cursor:pointer;text-align:center}
  .prick.st-ny{background:#d9731f}.prick.st-pagar{background:#1f6fc4}.prick.st-klar{background:#2f8a47}
  .prick.vald{outline:4px solid #111;outline-offset:1px;z-index:2;animation:puls 1.6s ease-in-out infinite}
  @media (prefers-reduced-motion:reduce){.kartyta.mjuk{transition:none}}
  @keyframes puls{50%{box-shadow:0 0 0 10px rgba(217,115,31,.25)}}
  @media (prefers-reduced-motion:reduce){.prick.vald{animation:none}}
  .fel{color:#b3261e;margin:10px 0 0}
  .login{padding:24px 16px}
  .login input{font-size:28px;letter-spacing:.2em;text-align:center;font-variant-numeric:tabular-nums}
</style>
</head>
<body>
<div id="app"><main><p class="tomt">Laddar …</p></main></div>
<script>
const SERVICE = <?= json_encode(['api' => "$base/api.php", 'namn' => $s['namn'], 'inloggad' => service_current() !== null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
<?= str_ireplace('</script', '<\\/script', (string)file_get_contents(__DIR__ . '/app.js')) ?>
</script>
</body>
</html>
