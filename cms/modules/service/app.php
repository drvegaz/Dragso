<?php
// Modulen "service": appen för personalen (cms/app.php?m=service). Sidan är densamma för alla; inloggningen och
// ärendena hämtas med JavaScript från api.php?action=service_…, så att appen kan ligga på hemskärmen och uppdatera sig själv.
// Utseendet (2.0) följer designen i Dragsös design/serviceappen/: ljus sandbakgrund, en accentfärg per camping
// (service.json → farg), egna lokala typsnitt om webbplatsen har några (service.json → typsnitt), annars systemets.
declare(strict_types=1);
$s = service_settings();
$base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/cms/app.php'))), '/');
$start = (string)($s['adress'] ?? '') !== '' ? (string)$s['adress'] : "$base/app.php?m=service";
$ikoner = is_array($s['ikoner'] ?? null) ? $s['ikoner'] : [];
$farg = array_values(array_filter([(string)$s['farg'], (string)config()['accent'], '#2F6B4F'], fn($c) => (bool)preg_match('/^#[0-9a-f]{6}$/i', $c)))[0];
// Typsnitt: { css: "/assets/fonts/fonts.css", text: "Figtree", rubrik: "Familjen Grotesk" } – bara filer på webbplatsen.
$ts = is_array($s['typsnitt'] ?? null) ? $s['typsnitt'] : [];
$tsCss = preg_match('~^/[a-z0-9/_.-]+\.css$~i', (string)($ts['css'] ?? '')) ? (string)$ts['css'] : '';
$famn = fn($k) => preg_match('/^[a-z0-9 ]{1,40}$/i', (string)($ts[$k] ?? '')) ? "'" . $ts[$k] . "'," : '';

// Webbappens manifest: så att appen kan läggas på hemskärmen och öppnas utan webbläsarens adressfält.
if (isset($_GET['manifest'])) {
  header('Content-Type: application/manifest+json; charset=utf-8');
  $icons = [];
  foreach ($ikoner as $size => $src) if (in_array((string)$size, ['192', '512'], true)) $icons[] = ['src' => $src, 'sizes' => "{$size}x$size", 'type' => 'image/png'];
  echo json_encode(['name' => $s['namn'], 'short_name' => 'Service', 'start_url' => $start, 'scope' => '/', 'display' => 'standalone',
    'background_color' => '#F4F3EE', 'theme_color' => $farg, 'icons' => $icons], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
<meta name="theme-color" content="#F4F3EE" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#141816" media="(prefers-color-scheme: dark)">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Service">
<title><?= h($s['namn']) ?></title>
<link rel="manifest" href="<?= h("$base/app.php?m=service&manifest=1") ?>">
<?php if (isset($ikoner['180'])): ?><link rel="apple-touch-icon" href="<?= h((string)$ikoner['180']) ?>"><?php endif; ?>
<?php if ($tsCss !== ''): ?><link rel="stylesheet" href="<?= h($tsCss) ?>"><?php endif; ?>
<style>
  :root{--accent:<?= h($farg) ?>;--bg:#F4F3EE;--yta:#fff;--ink:#1C2320;--dampad:#5B635F;--linje:#E2E0D8;--linje2:#D9D7CE;--sand:#E8E6DE;
    --akut:#C2410C;--akut-text:#9A330A;--akut-bg:#FFF4EE;--akut-bricka:#FFE6DA;--vantar:#8A5A00;--vantar-bg:#FBEFD5;
    --klar:#1F4A36;--klar-bg:#E3EFE8;--intern-bg:#FBEFD5;--intern-text:#8A5A00;
    --text:<?= $famn('text') ?>system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;--rubrik:<?= $famn('rubrik') ?>var(--text)}
  @media (prefers-color-scheme:dark){:root{--bg:#141816;--yta:#1D2321;--ink:#E9ECEA;--dampad:#A3ABA7;--linje:#2E3532;--linje2:#3A423E;--sand:#262D2A;
    --akut:#F28B5B;--akut-text:#FFB892;--akut-bg:#3A2219;--akut-bricka:#4A2A1C;--vantar:#F0C36A;--vantar-bg:#3A3018;
    --klar:#9FD6B7;--klar-bg:#1E3329;--intern-bg:#3A3018;--intern-text:#F0C36A}}
  *{box-sizing:border-box}
  html,body{margin:0;min-height:100%}
  body{background:var(--bg);color:var(--ink);font:16px/1.45 var(--text);-webkit-text-size-adjust:100%}
  button,input,select,textarea{font:inherit;color:inherit}
  button{cursor:pointer}
  :focus-visible{outline:3px solid var(--accent);outline-offset:2px}
  .sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
  #app{max-width:680px;margin:0 auto;min-height:100vh;display:flex;flex-direction:column}
  h1,h2,.rubrik{font-family:var(--rubrik)}

  /* Mina uppgifter */
  .topp{padding:calc(20px + env(safe-area-inset-top)) 20px 12px;display:flex;flex-direction:column;gap:14px}
  .topp .rad{display:flex;justify-content:space-between;align-items:center;gap:12px}
  .topp p{margin:0;font-size:13px;color:var(--dampad)}
  .topp h1{margin:2px 0 0;font-size:28px;font-weight:700;letter-spacing:-.5px;line-height:1.15}
  .rund{width:44px;height:44px;border-radius:22px;border:1px solid var(--linje2);background:var(--yta);display:flex;align-items:center;justify-content:center;position:relative;flex:none;padding:0}
  .rund .prick{position:absolute;top:6px;right:6px;min-width:16px;height:16px;padding:0 4px;border-radius:8px;background:var(--akut);color:#fff;font-size:11px;font-weight:700;line-height:16px}
  .segment{display:flex;background:var(--sand);border-radius:12px;padding:4px;gap:2px}
  .segment button{flex:1;min-height:40px;border:0;border-radius:9px;background:transparent;font-size:14px;font-weight:500;color:var(--dampad);padding:0 6px}
  .segment button[aria-pressed=true]{background:var(--yta);font-weight:600;color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.08)}
  .filter{display:flex;gap:6px}
  .filter button{min-height:36px;padding:0 14px;border-radius:18px;border:1px solid var(--linje2);background:var(--yta);font-size:14px;color:var(--ink)}
  .filter button[aria-pressed=true]{background:var(--ink);border-color:var(--ink);color:var(--bg);font-weight:600}
  .lista{flex:1;padding:4px 20px calc(110px + env(safe-area-inset-bottom));display:flex;flex-direction:column;gap:10px}
  .lista h2{margin:10px 0 0;font-size:13px;font-weight:600;color:var(--dampad);letter-spacing:.4px;text-transform:uppercase;font-family:var(--text)}
  .kort{display:flex;flex-direction:column;gap:6px;text-align:left;width:100%;background:var(--yta);border:1px solid var(--linje);border-radius:16px;padding:14px 16px;color:inherit;text-decoration:none}
  .kort.akut{background:var(--akut-bg);border:1.5px solid var(--akut)}
  .kort.klar{opacity:.8}
  .kort .rad{display:flex;justify-content:space-between;align-items:center;gap:8px}
  .kort .titel{margin:0;font-size:17px;font-weight:600;line-height:1.3}
  .kort .sub{margin:0;font-size:14px;color:var(--dampad)}
  .kort .vem{display:flex;align-items:center;gap:8px;margin-top:2px;font-size:14px;font-weight:500;color:var(--ink)}
  .kort .vem .ini{flex:none;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:700;background:var(--sand);color:var(--ink)}
  .kort .vem.jag .ini{background:var(--accent);color:#fff}
  .kort .meta{font-size:12px;color:var(--dampad);display:flex;align-items:center;gap:6px;white-space:nowrap}
  .olast{min-width:20px;height:20px;padding:0 6px;border-radius:10px;background:var(--accent);color:#fff;font-size:12px;font-weight:700;line-height:20px;text-align:center}
  .akutrad{font-size:12px;font-weight:700;color:var(--akut-text);letter-spacing:.4px;text-transform:uppercase}
  .bricka{font-size:12px;font-weight:600;padding:3px 8px;border-radius:6px;white-space:nowrap;background:var(--sand);color:var(--ink)}
  .st-tilldelad,.st-pagar{background:var(--klar-bg);color:var(--accent)}
  .st-inkop{background:var(--vantar-bg);color:var(--vantar)}
  .st-klar,.st-verifierad{background:var(--klar-bg);color:var(--klar)}
  .st-akut{background:var(--akut-bricka);color:var(--akut-text);font-weight:700}
  @media (prefers-color-scheme:dark){.st-tilldelad,.st-pagar{color:var(--klar)}}
  .tomt{text-align:center;color:var(--dampad);margin:40px 16px;line-height:1.5}
  .lank{background:none;border:0;color:var(--accent);font-weight:600;min-height:44px;padding:0 4px;text-decoration:underline;text-underline-offset:3px}
  .fot{text-align:center;font-size:13px;color:var(--dampad);margin:20px 0 0}

  nav.botten{position:fixed;left:0;right:0;bottom:0;background:var(--yta);border-top:1px solid var(--linje);display:flex;justify-content:center;padding-bottom:env(safe-area-inset-bottom);z-index:5}
  nav.botten div{display:flex;justify-content:space-around;align-items:flex-start;width:100%;max-width:680px;height:72px;padding-top:6px}
  nav.botten button{width:64px;min-height:52px;border:0;background:none;display:flex;flex-direction:column;align-items:center;gap:3px;font-size:11px;color:var(--dampad);padding:0}
  nav.botten button[aria-current=page]{color:var(--accent);font-weight:600}
  nav.botten .plus{width:56px;height:56px;min-height:56px;margin-top:-22px;border-radius:28px;background:var(--accent);box-shadow:0 4px 12px rgba(0,0,0,.25);justify-content:center}

  /* Ärende med chatt */
  .arende{display:flex;flex-direction:column;min-height:100vh}
  .ahuvud{position:sticky;top:0;z-index:4;padding:calc(12px + env(safe-area-inset-top)) 16px 12px;background:var(--yta);border-bottom:1px solid var(--linje);display:flex;flex-direction:column;gap:12px}
  .ahuvud .rad{display:flex;align-items:center;gap:8px}
  .ahuvud .rad > div{flex:1;min-width:0}
  .ahuvud p{margin:0;font-size:12px;color:var(--dampad)}
  .ahuvud h1{margin:0;font-size:21px;font-weight:700;line-height:1.25}
  .tillbaka{width:44px;height:44px;flex:none;display:flex;align-items:center;justify-content:center;border-radius:22px;border:0;background:none;padding:0}
  .chips{display:flex;gap:8px;flex-wrap:wrap}
  .chips span{font-size:13px;background:var(--bg);border-radius:8px;padding:6px 10px}
  .chips span.bricka{font-size:13px;padding:6px 10px;border-radius:8px}
  .knappar{display:flex;gap:8px}
  .knapp{flex:1;min-height:44px;border:0;border-radius:12px;background:var(--accent);color:#fff;font-size:15px;font-weight:600;padding:0 12px}
  .knapp.ram{border:1.5px solid var(--accent);background:var(--yta);color:var(--accent)}
  .knapp.mer{flex:none;width:44px;border:1px solid var(--linje2);background:var(--yta);color:var(--ink);padding:0;display:flex;align-items:center;justify-content:center}
  .knapp:disabled{opacity:.5;cursor:default}
  .info{font-size:14px;color:var(--dampad);margin:0}
  .tidslinje{flex:1;padding:12px 16px 16px;display:flex;flex-direction:column;gap:10px}
  .bubbla{max-width:min(320px,85%);background:var(--yta);border:1px solid var(--linje);border-radius:4px 16px 16px 16px;padding:10px 12px;align-self:flex-start}
  .bubbla.egen{align-self:flex-end;border-radius:16px 4px 16px 16px}
  .bubbla.intern.egen{background:var(--intern-bg);border-color:transparent}
  .bubbla.gast{background:var(--accent);border-color:transparent;color:#fff}
  .bubbla .vem{margin:0 0 4px;font-size:12px;font-weight:600;color:var(--dampad)}
  .bubbla.intern.egen .vem{color:var(--intern-text)}
  .bubbla.gast .vem{color:rgba(255,255,255,.8)}
  .bubbla .txt{margin:0;font-size:15px;line-height:1.4;white-space:pre-wrap;overflow-wrap:anywhere}
  .bubbla .stor{font-weight:600}
  .bubbla .omn{font-weight:700}
  .bubbla.klarkort{border-color:var(--klar-bg);background:var(--klar-bg);color:var(--klar)}
  .bubbla.klarkort .vem{color:var(--klar)}
  .bubbla .bricka{display:inline-block;margin-top:8px}
  .foton{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
  .foton a{display:block}
  .foton img{width:96px;height:96px;object-fit:cover;border-radius:10px;display:block;background:var(--sand)}
  .system{align-self:center;margin:0;font-size:12px;color:var(--dampad);background:var(--sand);border-radius:10px;padding:4px 10px;text-align:center;max-width:90%}
  .beskrivning{background:var(--yta);border:1px solid var(--linje);border-radius:12px;padding:10px 12px;font-size:15px;white-space:pre-wrap}
  .skriv{position:sticky;bottom:0;z-index:4;padding:10px 12px calc(12px + env(safe-area-inset-bottom));background:var(--yta);border-top:1px solid var(--linje);display:flex;flex-direction:column;gap:8px}
  .lagen{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
  .lagen button{min-height:32px;padding:0 12px;border:1px solid var(--linje2);border-radius:16px;background:var(--yta);font-size:13px}
  .lagen button[aria-pressed=true]{background:var(--ink);border-color:var(--ink);color:var(--bg);font-weight:600}
  .lagen button.gastlage[aria-pressed=true]{background:var(--accent);border-color:var(--accent);color:#fff}
  .lagen small{font-size:12px;color:var(--dampad)}
  .skrivrad{display:flex;gap:8px;align-items:flex-end}
  .skrivrad textarea{flex:1;min-height:44px;max-height:140px;border:1px solid var(--linje2);border-radius:22px;padding:11px 16px;font-size:15px;background:var(--bg);resize:none;line-height:1.35}
  .skicka{width:44px;height:44px;border:0;border-radius:22px;background:var(--accent);display:flex;align-items:center;justify-content:center;flex:none;padding:0}
  .skicka:disabled{opacity:.5}
  .bifogat{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--dampad)}
  .bifogat img{width:44px;height:44px;object-fit:cover;border-radius:8px}
  .forslag{display:flex;gap:6px;flex-wrap:wrap}
  .forslag button{min-height:36px;padding:0 12px;border-radius:18px;border:1px solid var(--linje2);background:var(--bg);font-size:14px}

  /* Rutiner (2.1): kortet i listan och checklistan */
  .kort .antal{font-size:15px;font-weight:700;color:var(--ink)}
  .stapel{display:block;flex:1;height:8px;border-radius:4px;background:var(--sand);overflow:hidden}
  .stapel span{display:block;height:8px;background:var(--accent);border-radius:4px;transition:width .2s}
  .kort .stapel{margin-top:4px}
  .forlopp{display:flex;align-items:center;gap:10px;font-size:13px}
  .steglista{flex:1;padding:12px 16px 24px;display:flex;flex-direction:column;gap:8px}
  .avdelning{margin:10px 0 0;font-size:12px;font-weight:600;color:var(--dampad);letter-spacing:.4px;text-transform:uppercase;font-family:var(--text)}
  .steg{background:var(--yta);border:1px solid var(--linje);border-radius:14px;padding:12px 14px;display:flex;flex-direction:column;gap:10px}
  .steg.oppen{border:1.5px solid var(--accent)}
  .stegrad{display:flex;align-items:center;gap:12px;min-height:28px}
  .stegtext{flex:1;font-size:15px;line-height:1.35}
  .stegtext.stark{font-weight:600}
  .stegtext small{font-weight:400;color:var(--dampad)}
  .steg.gjort .bock + .stegtext{color:var(--dampad)}
  .nar{font-size:12px;color:var(--dampad);white-space:nowrap}
  .bock{width:44px;height:44px;margin:-8px -8px -8px -8px;flex:none;border:0;background:none;display:flex;align-items:center;justify-content:center;padding:0;position:relative}
  .bock::before{content:'';position:absolute;width:28px;height:28px;border-radius:8px;border:2px solid #9AA19D;box-sizing:border-box}
  .bock.pa::before{background:var(--accent);border-color:var(--accent)}
  .bock svg{position:relative}
  .hjalpknapp{min-height:32px;padding:0 10px;border:0;border-radius:8px;background:var(--klar-bg);color:var(--klar);font-size:13px;font-weight:600;flex:none}
  .hjalp{display:flex;flex-direction:column;gap:8px}
  .hjalp img,.hjalp video{width:100%;max-height:320px;object-fit:contain;border-radius:10px;background:var(--sand)}
  .hjalp p{margin:0;font-size:14px;line-height:1.45;white-space:pre-wrap}
  .janej{display:flex;gap:8px}
  .janej button{flex:1;min-height:44px;border:1.5px solid var(--linje2);border-radius:10px;background:var(--yta);font-size:15px;font-weight:600}
  .janej button[aria-pressed=true]{border-color:var(--accent);background:var(--klar-bg);color:var(--klar)}
  .janej button.nej[aria-pressed=true]{border-color:var(--akut);background:var(--akut-bg);color:var(--akut-text)}
  .siffrarad{display:flex;align-items:center;gap:10px}
  .siffrarad input{width:110px;height:44px;border:1px solid var(--linje2);border-radius:10px;text-align:center;font-size:16px;background:var(--bg)}
  .siffrarad small{font-size:13px;color:var(--dampad)}
  .steg textarea{width:100%;min-height:64px;border:1px solid var(--linje2);border-radius:10px;padding:10px 12px;font-size:16px;background:var(--bg);resize:vertical}
  .fotorad{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
  .fotorad img{width:72px;height:72px;object-fit:cover;border-radius:10px;display:block}
  .fotoknapp.streck{margin:0;border:1.5px dashed var(--accent);color:var(--accent);font-weight:600;border-radius:10px}
  .avvikelse{background:var(--akut-bg);border-radius:10px;padding:10px 12px;display:flex;align-items:center;gap:10px;font-size:13px;color:var(--akut-text)}
  .avvikelse span{flex:1}
  .avvikelse button{min-height:36px;padding:0 12px;border:0;border-radius:8px;background:var(--akut);color:#fff;font-size:13px;font-weight:600}
  .avvikelse .lank{min-height:36px;display:inline-flex;align-items:center;color:var(--akut-text)}
  .steg input:disabled,.steg textarea:disabled,.steg button:disabled{opacity:.7;cursor:default}
  .rutinfot{position:sticky;bottom:0;z-index:4;padding:12px 16px calc(14px + env(safe-area-inset-bottom));background:var(--yta);border-top:1px solid var(--linje);display:flex;flex-direction:column;gap:10px}
  .knapp.stor{width:100%;min-height:52px;border-radius:14px;font-size:16px}
  .knapp.stor:disabled{background:var(--linje2);color:var(--ink);opacity:1}
  a.knapp{display:flex;align-items:center;justify-content:center;text-decoration:none}
  .signatur{display:block;width:100%;height:180px;background:#fff;border:1px solid var(--linje2);border-radius:12px;touch-action:none;margin:4px 0}

  /* Blad (dialoger), meny, formulär, inloggning */
  .tackning{position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:10;display:flex;align-items:flex-end;justify-content:center}
  .blad{background:var(--yta);width:100%;max-width:680px;border-radius:20px 20px 0 0;padding:20px 20px calc(20px + env(safe-area-inset-bottom));max-height:88vh;overflow:auto}
  .blad h2{margin:0 0 4px;font-size:20px}
  .blad p{margin:0 0 12px;color:var(--dampad);font-size:14px}
  .blad .val{display:flex;flex-direction:column;gap:6px;margin:8px 0}
  .blad .val button{min-height:48px;text-align:left;padding:0 14px;border:1px solid var(--linje2);border-radius:12px;background:var(--yta);font-size:16px}
  .blad .val button[aria-pressed=true]{border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent);font-weight:600}
  .blad .knappar{margin-top:14px}
  label.falt{display:block;font-size:14px;font-weight:600;color:var(--dampad);margin:12px 0 6px}
  .blad textarea,.blad select,.blad input[type=text],.ny select,.ny input[type=text],.ny textarea{width:100%;min-height:48px;border:1px solid var(--linje2);border-radius:12px;padding:10px 12px;font-size:16px;background:var(--bg)}
  .blad textarea,.ny textarea{min-height:88px;resize:vertical}
  .kryss{display:flex;align-items:center;gap:10px;min-height:44px;font-size:16px;margin-top:8px}
  .kryss input{width:22px;height:22px}
  .fotoknapp{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px;border:1px solid var(--linje2);border-radius:22px;background:var(--yta);font-size:14px;margin-top:10px}
  .ny{padding:calc(12px + env(safe-area-inset-top)) 20px 40px}
  .ny .rad{display:flex;align-items:center;gap:8px;margin-bottom:12px}
  .ny h1{margin:0;font-size:24px}
  .fel{color:var(--akut-text);background:var(--akut-bg);border-radius:10px;padding:10px 12px;margin:10px 0 0;font-size:14px}
  .login{padding:calc(48px + env(safe-area-inset-top)) 24px 24px;max-width:420px;margin:0 auto;width:100%}
  .login h1{font-size:28px;margin:0 0 6px}
  .login p{color:var(--dampad);margin:0 0 20px}
  .login input{width:100%;min-height:56px;border:1px solid var(--linje2);border-radius:14px;background:var(--yta);font-size:28px;letter-spacing:.2em;text-align:center;font-variant-numeric:tabular-nums}
  .login .knapp{width:100%;margin-top:14px;min-height:52px;font-size:17px}
  .toast{position:fixed;left:12px;right:12px;bottom:calc(88px + env(safe-area-inset-bottom));max-width:656px;margin:0 auto;background:var(--ink);color:var(--bg);border-radius:12px;padding:12px 14px;z-index:20;box-shadow:0 6px 20px rgba(0,0,0,.25);font-size:15px}
  .arende ~ .toast,.toast.hog{bottom:calc(150px + env(safe-area-inset-bottom))}
  .toast{pointer-events:none}
  .toast.topp{bottom:auto;top:calc(12px + env(safe-area-inset-top))}
  .meny{position:absolute;right:16px;top:100%;margin-top:-6px;background:var(--yta);border:1px solid var(--linje);border-radius:14px;box-shadow:0 8px 24px rgba(0,0,0,.18);display:flex;flex-direction:column;min-width:220px;overflow:hidden;z-index:6}
  .meny button{min-height:48px;border:0;background:none;text-align:left;padding:0 16px;font-size:15px;border-top:1px solid var(--linje)}
  .meny button:first-child{border-top:0}
</style>
</head>
<body>
<div id="app"><p class="tomt">Laddar …</p></div>
<script>
const SERVICE = <?= json_encode(['api' => "$base/api.php", 'namn' => $s['namn']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
<?= str_ireplace('</script', '<\\/script', (string)file_get_contents(__DIR__ . '/app.js')) ?>
</script>
</body>
</html>
