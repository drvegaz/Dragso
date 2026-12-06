<?php
// Modulen "sokord": sidan i CMS:et. Körs via cms/page.php (inloggningen är kontrollerad).
$dagar = in_array((int)($_GET['dagar'] ?? 30), [7, 30, 90, 365], true) ? (int)$_GET['dagar'] : 30;
$lista = sokord_lista($dagar);
$utan = array_values(array_filter($lista, fn($r) => $r['hits'] === 0));
$med = array_values(array_filter($lista, fn($r) => $r['hits'] > 0));
$sprak = ['sv' => 'svenska', 'en' => 'engelska', 'de' => 'tyska'];
$lank = fn(array $r) => '../' . ($r['lang'] !== 'sv' ? $r['lang'] . '/' : '') . 'sok?q=' . rawurlencode($r['q']) . '&fran=cms';
$rad = fn(array $r) => '<tr><td><a href="' . h($lank($r)) . '" target="_blank" rel="noopener">' . h($r['q']) . '</a>'
  . ($r['lang'] !== 'sv' ? ' <span class="lang">' . h($sprak[$r['lang']] ?? $r['lang']) . '</span>' : '') . '</td><td class="n">' . $r['n']
  . '</td><td class="n">' . ($r['hits'] ?: '–') . '</td><td class="d">' . h($r['last']) . '</td></tr>';
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sökord – <?= h(config()['site_name']) ?></title>
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff}
  header div{max-width:900px;margin:0 auto;padding:12px 20px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
  header a{color:#fff}
  main{max-width:900px;margin:0 auto;padding:24px 20px 60px;display:grid;gap:18px}
  h1{font-size:26px;margin:0} h2{font-size:18px;margin:0 0 8px}
  .lead{color:#4B5563;margin:4px 0 0}
  .bar{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
  .chip{height:34px;padding:0 12px;border:1px solid #D1D5DB;background:#fff;border-radius:999px;font-weight:600;font-size:14px;color:#1F2937;text-decoration:none;display:inline-flex;align-items:center}
  .chip[aria-current]{background:#1F2937;border-color:#1F2937;color:#fff}
  .card{background:#fff;border:1px solid #E4E0D9;padding:16px 20px}
  table{width:100%;border-collapse:collapse}
  th,td{text-align:left;padding:7px 8px;border-bottom:1px solid #F0EDE8}
  th{font-size:13px;color:#4B5563}
  td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;width:80px}
  td.d{color:#4B5563;width:110px;font-variant-numeric:tabular-nums}
  .lang{font-size:12px;color:#4B5563;background:#F3F4F6;border-radius:999px;padding:1px 8px}
  .empty{color:#4B5563;margin:0}
  .hint{color:#4B5563;font-size:14px;margin:8px 0 0}
</style>
</head>
<body>
<header><div><strong>Sökord</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div>
    <h1>Vad besökarna söker efter</h1>
    <p class="lead">Det besökarna skriver i sökrutan på sajten. Sökningar utan träffar visar vad som saknas eller heter något annat på sajten. Bara orden sparas, inget om vem som sökte.</p>
  </div>
  <div class="bar"><?php foreach ([7 => '7 dagar', 30 => '30 dagar', 90 => '90 dagar', 365 => 'Ett år'] as $d => $namn): ?>
    <a class="chip" href="page.php?m=sokord&amp;dagar=<?= $d ?>"<?= $d === $dagar ? ' aria-current="true"' : '' ?>><?= h($namn) ?></a><?php endforeach; ?></div>
  <section class="card">
    <h2>Utan träffar (<?= count($utan) ?>)</h2>
    <?php if ($utan): ?>
    <table><thead><tr><th>Sökning</th><th class="n">Gånger</th><th class="n">Träffar</th><th>Senast</th></tr></thead><tbody><?= implode('', array_map($rad, array_slice($utan, 0, 100))) ?></tbody></table>
    <p class="hint">Tips: lägg till ordet i en text där det hör hemma, eller en fråga under Vanliga frågor, så hittar nästa besökare rätt.</p>
    <?php else: ?><p class="empty">Inga sökningar utan träffar.</p><?php endif; ?>
  </section>
  <section class="card">
    <h2>Mest sökt (<?= count($med) ?>)</h2>
    <?php if ($med): ?>
    <table><thead><tr><th>Sökning</th><th class="n">Gånger</th><th class="n">Träffar</th><th>Senast</th></tr></thead><tbody><?= implode('', array_map($rad, array_slice($med, 0, 100))) ?></tbody></table>
    <?php else: ?><p class="empty">Inga sökningar ännu.</p><?php endif; ?>
  </section>
</main>
</body>
</html>
