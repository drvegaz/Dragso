<?php
// Sidor som Andreas skapar i CMS:et (cms-core-modulen sidor, 1.28) ritas här, efter sin mall (pages.<sida>.template):
//   upplevelse   toppbild, rubrik och ingress; avsnitten; sidokolumn med receptionen
//   boende       rubrik, ingress och pris; bilder (galleriet); avsnitten; lediga datum om sidan har en kategori i
//                includes/lediga.php; fler boenden (Bo hos oss-korten och andra boendesidor)
//   information  rubrik, ingress och bild; innehållsförteckning (vid tre avsnitt med rubrik eller fler); avsnitten
// Alla: rutan Frågor? sist. Mallarna och vilka avsnitt de får ha står i cms/site/config.php ('templates').
// Avsnitten ritas av includes/partials/block.php.
// Adressen: /<sida>, /en/<sida> och <sida>.php (redigeringsläget) skickas hit av .htaccess och router.php när det inte
// finns någon fil. Står namnet inte i data/sidor.json lämnas adressen till spårlänkarna (cms/l.php), som ger 404.
declare(strict_types=1);
$sida = (string)($_GET['sida'] ?? '');
$lista = is_file(dirname(__DIR__) . '/data/sidor.json') ? json_decode((string)file_get_contents(dirname(__DIR__) . '/data/sidor.json'), true) : [];
$finnsHar = preg_match('/^[a-z0-9-]{2,60}$/', $sida) && in_array($sida, array_column(is_array($lista) ? $lista : [], 'namn'), true);
if (!$finnsHar) {
  $_GET['s'] = $sida;
  chdir(dirname(__DIR__) . '/cms');
  require dirname(__DIR__) . '/cms/l.php';
  exit;
}
$_SERVER['SCRIPT_NAME'] = "/$sida.php";
require __DIR__ . '/site.php';
$p = "pages.$sida";
$c = (array)dr_get($p);
$mall = (string)($c['template'] ?? 'information');
$edit = isset($_GET['edit']);
$sections = (array)($c['sections'] ?? []);
if (in_array('formular', array_map(fn($x) => $x['type'] ?? 'text', $sections), true)) {
  require_once dirname(__DIR__) . '/cms/modules/formular/render.php';
  cms_forms_handle();
}
// Gruppen i sidfoten som sidan står i (brödsmulan).
$grupp = null;
foreach ((array)dr_get('footer.groups') as $g => $gr) foreach ((array)($gr['items'] ?? []) as $it) if (($it['page'] ?? '') === $sida) $grupp ??= $g;
$T = [
  'sv' => ['fragor' => 'Frågor?', 'fragorText' => 'Ring receptionen eller skicka ett mejl, så hjälper vi dig.', 'innehall' => 'På den här sidan',
           'fler' => 'Fler boenden', 'perNatt' => 'per natt', 'lediga' => 'Lediga datum'],
  'en' => ['fragor' => 'Questions?', 'fragorText' => 'Call reception or send us an email and we will help you.', 'innehall' => 'On this page',
           'fler' => 'More places to stay', 'perNatt' => 'per night', 'lediga' => 'Available dates'],
  'de' => ['fragor' => 'Fragen?', 'fragorText' => 'Rufen Sie die Rezeption an oder schreiben Sie uns eine E-Mail, wir helfen gern.', 'innehall' => 'Auf dieser Seite',
           'fler' => 'Weitere Unterkünfte', 'perNatt' => 'pro Nacht', 'lediga' => 'Freie Termine'],
][cms_lang()] ?? null;
$T ??= ['fragor' => 'Questions?', 'fragorText' => 'Call reception or send us an email.', 'innehall' => 'On this page', 'fler' => 'More places to stay', 'perNatt' => 'per night', 'lediga' => 'Available dates'];
// Innehållsförteckning (Information): avsnitten med rubrik och id.
$toc = [];
foreach ($sections as $i => $s) if (($s['title'] ?? '') !== '' && ($s['id'] ?? '') !== '') $toc[] = [$s['id'], "$p.sections.$i.title"];
// Lediga datum (Boende): bara om sidan har en kategori i bokningen (includes/lediga.php).
require_once __DIR__ . '/lediga.php';
$kalender = $mall === 'boende' && isset(DR_LEDIGA_POOLER[$sida]);
$harBild = (string)($c['image'] ?? '') !== '';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main id="innehall" class="mallsida mall-<?= h($mall) ?>">
  <?php if ($mall === 'upplevelse' && ($harBild || $edit)): ?>
  <section class="hero mall-topp">
    <?php if ($harBild): ?><?= dr_img("$p.image", ' class="hero-img" fetchpriority="high"', false) ?><?php endif; ?>
    <div class="wrap"><div class="hero-text">
      <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a><?php if ($grupp !== null): ?> / <?= dr_t("footer.groups.$grupp.title") ?><?php endif; ?> / <?= dr_t("$p.title") ?></p>
      <?php if (($c['eyebrow'] ?? '') !== '' || $edit): ?><?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?><?php endif; ?>
      <?= dr_text("$p.title", 'h1') ?>
      <?php if (isset($c['lead'])): ?><?= dr_text("$p.lead", 'p') ?><?php endif; ?>
      <?php if ($edit && !$harBild): ?><p><?= dr_img("$p.image", ' class="mall-bild-val"', false) ?></p><?php endif; ?>
    </div></div>
  </section>
  <?php else: ?>
  <div class="wrap page-head mall-head">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a><?php if ($grupp !== null): ?> / <?= dr_t("footer.groups.$grupp.title") ?><?php endif; ?> / <?= dr_t("$p.title") ?></p>
    <?php if (isset($c['eyebrow']) && ($c['eyebrow'] !== '' || $edit)): ?><?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?><?php endif; ?>
    <?= dr_text("$p.title", 'h1') ?>
    <?php if (isset($c['lead'])): ?><?= dr_text("$p.lead", 'p', ' class="lead"') ?><?php endif; ?>
    <?php if ($mall === 'boende' && ((int)($c['price'] ?? 0) > 0 || $edit)): ?>
    <p class="mall-pris"><?= dr_price((int)($c['price'] ?? 0), "$p.price") ?> <span><?= h($T['perNatt']) ?></span></p>
    <p class="knapprad"><a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
      <?php if ($kalender): ?><a class="btn btn-ljus" href="#lediga"><?= h($T['lediga']) ?></a><?php endif; ?></p>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="wrap sida">
    <div class="sida-main">
      <?php if ($mall !== 'upplevelse' && ($harBild || ($edit && isset($c['image'])))): ?>
      <?= dr_img("$p.image", ' class="mall-bild"', false, '(max-width: 920px) 100vw, 1000px') ?>
      <?php endif; ?>
      <?php if ($mall === 'boende' && (array_filter((array)($c['gallery'] ?? []), fn($g) => ($g['image'] ?? '') !== '') || ($edit && isset($c['gallery'])))): ?>
      <div class="galleri mall-galleri"<?= $edit ? ' data-cms-gallery="' . h("$p.gallery") . '"' : '' ?>>
        <?php foreach ((array)($c['gallery'] ?? []) as $j => $g): if (($g['image'] ?? '') === '') continue; ?><?= dr_img("$p.gallery.$j.image", '', true, '(max-width: 700px) 50vw, 300px') ?><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($mall === 'information' && count($toc) >= 3 && !$edit): ?>
      <nav class="mall-toc" aria-label="<?= h($T['innehall']) ?>">
        <p class="eyebrow"><?= h($T['innehall']) ?></p>
        <ol><?php foreach ($toc as [$id, $path]): ?><li><a href="#a-<?= h((string)$id) ?>"><?= dr_t($path) ?></a></li><?php endforeach; ?></ol>
      </nav>
      <?php endif; ?>
      <div class="sida-avsnitt"<?= $edit ? ' data-cms-blocks="' . h("$p.sections") . '"' : '' ?>>
        <?php foreach ($sections as $i => $s): $s_ = "$p.sections.$i"; require __DIR__ . '/partials/block.php'; endforeach; ?>
      </div>
      <?php if ($kalender): ?><section class="lediga" id="lediga" data-lediga="<?= h($sida) ?>" hidden></section><?php endif; ?>
      <?php if ($mall === 'boende'):
        $fler = [];
        foreach ((array)dr_get('pages.boende.groups') as $gr) foreach ((array)($gr['items'] ?? []) as $it) { $pg = (string)($it['page'] ?? ''); if ($pg !== '' && $pg !== $sida && in_array($pg, dr_pages(), true)) $fler[] = $pg; }
        foreach ((array)(is_array($lista) ? $lista : []) as $x) if (($x['mall'] ?? '') === 'boende' && ($x['namn'] ?? '') !== $sida) $fler[] = (string)$x['namn'];
        $fler = array_slice(array_values(array_unique($fler)), 0, 3);
        if ($fler): ?>
      <section class="avsnitt mall-fler">
        <h2><?= h($T['fler']) ?></h2>
        <div class="kort-lista">
          <?php $usedF = []; foreach ($fler as $pg): $bild = dr_page_image_path($pg, $usedF); if ($bild) $usedF[] = dr_img_key((string)dr_get($bild)); $pris = (int)(dr_get("pages.$pg.price") ?? 0); ?>
          <a class="kort" href="<?= h(dr_url($pg)) ?>">
            <?php if ($bild): ?><?= dr_img($bild, '', true, '(max-width: 700px) 100vw, 300px') ?><?php endif; ?>
            <span class="rad"><b><?= dr_crumb_name($pg) ?></b><?php if ($pris > 0): ?><span class="pris"><?= dr_price($pris, "pages.$pg.price") ?></span><?php endif; ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; endif; ?>
      <section class="mall-fragor" aria-labelledby="mall-fragor">
        <div><h2 id="mall-fragor"><?= h($T['fragor']) ?></h2><p><?= h($T['fragorText']) ?></p></div>
        <p class="knapprad"><a class="btn btn-boka" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
          <a class="btn btn-ljus" href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></p>
      </section>
    </div>
    <aside class="aside sida-aside" aria-label="<?= dr_t('ui.reception') ?>">
      <?= dr_text('ui.reception', 'p', ' class="eyebrow"') ?>
      <p class="num"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"<?= dr_attr('contact.phone') ?>><?= dr_t('contact.phone') ?></a><br>
        <a href="mailto:<?= dr_t('contact.email') ?>"<?= dr_attr('contact.email') ?>><?= dr_t('contact.email') ?></a></p>
      <a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<?php if ($kalender): ?><script src="<?= h(dr_asset('/assets/js/lediga.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
