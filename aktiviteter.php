<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.aktiviteter';
// Snabbval högst upp (Andreas önskemål 2026-12-02): avsnitt på sidan scrollar ner (↓), aktiviteter med egen sida leder
// dit (→). Texterna är avsnittens egna rubriker (eyebrow) och länkarna i "Mer om", så de följer med när de ändras.
$avsnitt = ['summer' => 'sommar', 'rent' => 'uthyrning', 'sauna' => 'bastuflotten', 'golf' => 'minigolf', 'terrace' => 'terrassen'];
$hopp = [];
foreach ($avsnitt as $k => $id) if (dr_get("$p.$k.eyebrow") !== null) $hopp[] = ['label' => dr_t("$p.$k.eyebrow"), 'href' => "#$id", 'egen' => false];
$merTitlar = [];
foreach ((array)dr_get("$p.more.sections") as $i => $s) if (($s['title'] ?? '') !== '') { $hopp[] = ['label' => dr_t("$p.more.sections.$i.title"), 'href' => "#mer-$i", 'egen' => false]; $merTitlar[] = mb_strtolower((string)$s['title']); }
foreach ((array)dr_get("$p.more.links") as $i => $l) {
  if (in_array(mb_strtolower((string)($l['label'] ?? '')), $merTitlar, true)) continue;   // beskrivs redan på sidan
  [$href] = dr_link_href((string)($l['href'] ?? ''));
  $hopp[] = ['label' => dr_t("$p.more.links.$i.label"), 'href' => $href, 'egen' => true];
}
$hoppAria = ['sv' => 'Hoppa till', 'en' => 'Jump to', 'de' => 'Springe zu'][cms_lang()] ?? 'Jump to';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
    <?= dr_text("$p.title", 'h1') ?>
    <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
    <?php if ($hopp): ?>
    <nav class="hoppa" aria-label="<?= h($hoppAria) ?>">
      <?php foreach ($hopp as $x): ?><a href="<?= h($x['href']) ?>"<?= $x['egen'] ? ' class="egen"' : '' ?>><?= $x['label'] ?><span aria-hidden="true"><?= $x['egen'] ? '→' : '↓' ?></span></a><?php endforeach; ?>
    </nav>
    <?php endif; ?>
  </div>

  <div class="wrap split" id="sommar" style="padding-bottom:48px">
    <div class="prose">
      <?= dr_text("$p.summer.eyebrow", 'p', ' class="eyebrow"') ?>
      <?= dr_text("$p.summer.title", 'h2') ?>
      <?= dr_text("$p.summer.text", 'p') ?>
      <?= dr_text("$p.summer.note", 'p', ' class="aside-note"') ?>
    </div>
    <?= dr_img("$p.summer.image") ?>
  </div>

  <div class="band band-alt" id="uthyrning">
    <div class="wrap">
      <div class="section-head">
        <?= dr_text("$p.rent.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.rent.title", 'h2') ?>
        <?= dr_text("$p.rent.lead", 'p', ' class="lead"') ?>
      </div>
      <div class="rent">
        <?php foreach ((array)dr_get("$p.rent.list") as $i => $r): $r_ = "$p.rent.list.$i"; ?>
        <div class="rent-item">
          <?= dr_text("$r_.name", 'h3') ?>
          <?= dr_text("$r_.value", 'p', ' class="rent-price"') ?>
          <?php if (($r['note'] ?? '') !== ''): ?><?= dr_text("$r_.note", 'p', ' class="rent-note"') ?><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php foreach (['sauna', 'golf', 'terrace'] as $n => $s): $s_ = "$p.$s"; ?>
  <div class="band<?= $n % 2 ? ' band-alt' : '' ?>" id="<?= h($avsnitt[$s]) ?>">
    <div class="wrap split<?= $n % 2 ? ' flip' : '' ?>">
      <?= dr_img("$s_.image", '', true, '(max-width: 700px) 100vw, 420px') ?>
      <div class="prose">
        <?= dr_text("$s_.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$s_.title", 'h2') ?>
        <?= dr_text("$s_.text", 'p') ?>
        <?= dr_rows("$s_.rows") ?>
        <?php if (dr_get("$s_.list")): ?><?= dr_text('ui.included', 'h3') ?><?= dr_list("$s_.list") ?><?php endif; ?>
        <?= dr_text("$s_.note", 'p', ' class="aside-note"') ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php require __DIR__ . '/includes/partials/mer.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
