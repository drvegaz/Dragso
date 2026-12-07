<?php
// Sök på Dragsö (Mattias 2026-12-06): alla träffar för en sökning, med filter (Frågor och svar, Stugor, Sidor). Sökrutan
// i sidhuvudet (assets/js/sok.js) visar de första och länkar hit; sidan fungerar också utan JavaScript (sökknappen är en
// länk hit). Syns inte i Google eller sitemap (DR_HIDDEN_PAGES). Texterna: includes/sok-sprak.php, sökningen: includes/sidsok.php.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/sidsok.php';
$T = dr_sok_sprak();
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
$typ = in_array($_GET['typ'] ?? '', ['fragor', 'stugor', 'sidor'], true) ? $_GET['typ'] : '';
$antal = max(10, min(80, (int)($_GET['antal'] ?? 20)));
$r = dr_sidsok($q, $typ);
// Sparas inte när besökaren kommer från sökrutan (den har redan sparat sökningen).
if ($q !== '' && !isset($_GET['fran']) && !isset($_GET['typ']) && !isset($_GET['antal'])) dr_sok_logga($q, $r['total']);
$lank = fn(array $extra) => dr_url('sok') . '?' . http_build_query(array_filter(['q' => $q, 'typ' => $typ, 'fran' => 'sidan'] + $extra, fn($v) => $v !== '' && $v !== null));
$telefon = (string)dr_get('contact.phone');
$ikon = ['karta' => 'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15', 'wifi' => 'M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a15 15 0 0 1 20 0M12 20h.01',
  'klocka' => 'M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z'];
$mark = fn(array $s) => h($s['pre']) . ($s['match'] !== '' ? '<mark>' . h($s['match']) . '</mark>' : '') . h($s['post']);
$lista = array_merge(array_map(fn($a) => ['typ' => 'svar'] + $a, $r['answers']), array_map(fn($p) => ['typ' => 'sida'] + $p, $r['pages']));
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head('', '', $q !== '' ? $T['rubrik'] . ': ' . $q : $T['rubrik'], ''); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head" style="padding-bottom:0">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= h($T['start']) ?></a> / <?= h($T['sok']) ?></p>
    <h1><?= h($T['rubrik']) ?></h1>
  </div>
  <div class="wrap sida sidsok-resultat">
    <div class="sida-main">
      <form class="sidsok-form" action="<?= h(dr_url('sok')) ?>" method="get" role="search">
        <label for="sidsok-q" class="visually-hidden"><?= h($T['sok']) ?></label>
        <input id="sidsok-q" type="search" name="q" value="<?= h($q) ?>" placeholder="<?= h($T['falt']) ?>" autocomplete="off" maxlength="80">
        <button type="submit" class="btn btn-boka"><?= h($T['sok']) ?></button>
      </form>

      <?php if ($q === ''): ?>
      <div class="sidsok-forslag">
        <p class="eyebrow"><?= h($T['manga']) ?></p>
        <p class="chips"><?php foreach ($T['forslag'] as $f): ?><a class="chip" href="<?= h(dr_url('sok') . '?q=' . rawurlencode($f)) ?>"><?= h($f) ?></a><?php endforeach; ?></p>
        <p class="sidsok-tips"><?= h($T['platsTips']) ?></p>
      </div>
      <?php else: ?>
      <?php if ($r['total'] > count($r['quick'])): ?>
      <nav class="chips sidsok-filter" aria-label="<?= h($T['filterAria']) ?>">
        <?php foreach ($T['filter'] as $k => $namn): $n = $k === '' ? array_sum($r['counts']) : $r['counts'][$k]; if ($k !== '' && !$n) continue; ?>
        <a class="chip" href="<?= h(dr_url('sok') . '?' . http_build_query(array_filter(['q' => $q, 'typ' => $k]))) ?>"<?= $k === $typ ? ' aria-current="true"' : '' ?>><?= h($namn) ?> <span class="num"><?= $n ?></span></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <?php if ($r['fixed']): ?><p class="sidsok-tips"><?= h($T['visar']) ?> <b><?= h($r['fixed']) ?></b>.</p><?php endif; ?>

      <?php foreach ($typ === '' ? $r['quick'] : [] as $k): ?>
      <a class="sidsok-snabb" href="<?= h($k['url']) ?>">
        <span class="sidsok-snabb-ikon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= h($ikon[$k['icon']] ?? '') ?>"/></svg></span>
        <span><span class="eyebrow"><?= h($k['label']) ?></span><b><?= h($k['title']) ?></b><span><?= h($k['text']) ?></span></span>
        <span class="sidsok-ga"><?= h($k['go']) ?> →</span>
      </a>
      <?php endforeach; ?>

      <?php if (!$lista && !$r['quick']): ?>
      <div class="sidsok-ingen">
        <b><?= h(str_replace('{q}', $q, $T['ingen'])) ?></b>
        <p><?= str_replace('{telefon}', '<a href="' . h(dr_tel($telefon)) . '">' . h($telefon) . '</a>', h($T['ingenText'])) ?></p>
      </div>
      <?php endif; ?>

      <?php if ($lista): ?>
      <ol class="sidsok-lista">
        <?php foreach (array_slice($lista, 0, $antal) as $x): ?>
        <?php if ($x['typ'] === 'svar'): ?>
        <li>
          <span class="sidsok-var"><?= h(mb_strtoupper(mb_strtolower($x['src']) === mb_strtolower($T['fragor']) ? $T['fragor'] : $x['src'] . ' · ' . $T['fragor'])) ?></span>
          <a href="<?= h($x['url']) ?>" class="sidsok-titel"><?= h($x['q']) ?></a>
          <span class="sidsok-text"><?= h($x['a']) ?></span>
        </li>
        <?php else: ?>
        <li class="<?= $x['img'] ? 'med-bild' : '' ?>">
          <?php if ($x['img']): ?><img src="<?= h($x['img']) ?>" alt="" loading="lazy" width="120" height="84"><?php endif; ?>
          <span>
            <span class="sidsok-var"><?= h($x['crumb']) ?></span>
            <a href="<?= h($x['url']) ?>" class="sidsok-titel"><?= h($x['title']) ?></a>
            <span class="sidsok-text"><?= $mark($x['text']) ?></span>
          </span>
        </li>
        <?php endif; ?>
        <?php endforeach; ?>
      </ol>
      <?php if (count($lista) > $antal): ?><p><a class="btn btn-ghost" href="<?= h($lank(['antal' => $antal + 20])) ?>"><?= h($T['mer']) ?></a></p><?php endif; ?>
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <aside class="aside sida-aside">
      <p class="eyebrow"><?= h($T['hittadeInte']) ?></p>
      <p><?= h($T['ringOss']) ?></p>
      <p class="num"><a href="<?= h(dr_tel($telefon)) ?>"><?= h($telefon) ?></a><br><a href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></p>
      <?php if (in_array('vanliga-fragor', dr_pages(), true)): ?><a class="btn btn-boka" href="<?= h(dr_url('vanliga-fragor')) ?>"><?= h($T['fragor']) ?></a><?php endif; ?>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
