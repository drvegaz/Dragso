<?php
// Uthyrning (/aktiviteter/uthyrning, 2026-12-05): allt som går att hyra på en sida, efter Claude Design-förslaget
// (Uthyrning + UthyrningMobil). Kajak, kanot, SUP, trampbåt, vattencykel och cykel är samlade här (DR_SAMLAD i includes/site/adresser.php,
// de gamla adresserna går till /aktiviteter/uthyrning#<id>); motorbåten och bastuflotten finns i listan men har kvar sina
// egna sidor. Innehållet: pages.uthyrning (tools/arkiv/uthyrning-in.php). Filter och rader som fälls ut: assets/js/uthyrning.js.
// Egen sidfil: tools/hamta-sidor.py skriver inte över den (EGNA_SIDOR).
declare(strict_types=1);
$sidor = require __DIR__ . '/includes/sidor.php';
if (!defined('CMS_PAGE')) define('CMS_PAGE', $sidor['uthyrning']['path'] ?? 'uthyrning');
require __DIR__ . '/includes/site.php';
$p = 'pages.uthyrning';
$edit = isset($_GET['edit']);
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$parent = 'aktiviteter';
$tel = dr_tel((string)dr_get('contact.phone'));
// Förboka: ett mejl med ämnet ifyllt, och Ring bredvid (Andreas 2026-12-05, frågan uthyrning-boka på /flytt).
$amne = ['sv' => 'Förbokning', 'en' => 'Advance booking', 'de' => 'Vorbuchung'][cms_lang()] ?? 'Förbokning';
$mejl = fn(string $namn) => 'mailto:' . dr_get('contact.email') . '?subject=' . rawurlencode("$amne: $namn");
$items = (array)dr_get("$p.list.items");
$filter = (array)dr_get("$p.list.filters");
// Ikon för rader utan bild: cykel eller vågor.
$ikon = fn(string $kat) => $kat === 'land'
  ? '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M5.5 17l4-8h6l3 8M9.5 9L8 6H6M15.5 9l-3 8"/></svg>'
  : '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 15c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M2 19c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M5 11l7-6 7 6"/></svg>';
$pil = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="uth">
  <section class="wrap uth-topp">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <a href="<?= h(dr_url($parent)) ?>"><?= dr_crumb_name($parent) ?></a> / <?= dr_t("$p.title") ?></p>
    <div class="uth-topp-rad">
      <div>
        <?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.heading", 'h1') ?>
        <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
        <p class="knapprad">
          <a class="btn btn-boka" href="#priser"<?= dr_attr("$p.cta") ?>><?= dr_t("$p.cta") ?></a>
          <a class="btn btn-ljus" href="<?= h($tel) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
        </p>
      </div>
      <figure class="uth-bild">
        <?= dr_img("$p.heroImage", ' fetchpriority="high"', false, '(max-width: 900px) 100vw, 45vw') ?>
        <figcaption class="uth-pris"><?= dr_text("$p.badge.price", 'b') ?><span><?= dr_text("$p.badge.name") ?><br><?= dr_text("$p.badge.note", 'small') ?></span></figcaption>
      </figure>
    </div>
  </section>

  <section class="uth-fakta">
    <div class="wrap">
      <?php foreach ((array)dr_get("$p.fakta") as $i => $f): $f_ = "$p.fakta.$i"; ?>
      <div><?= dr_text("$f_.label", 'span', ' class="eyebrow"') ?><?= dr_text("$f_.title", 'b') ?><?= dr_text("$f_.text", 'span') ?></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="uth-lista" id="priser" aria-labelledby="priser-rubrik">
    <div class="wrap">
      <div class="uth-lista-huvud">
        <div>
          <?= dr_text("$p.list.title", 'h2', ' id="priser-rubrik"') ?>
          <?= dr_text("$p.list.text", 'p') ?>
        </div>
        <div class="uth-filter" role="group" aria-label="<?= h(dr_t("$p.list.title")) ?>" hidden>
          <?php foreach ($filter as $id => $namn): ?>
          <button type="button" data-kat="<?= h((string)$id) ?>" aria-pressed="<?= $id === 'alla' ? 'true' : 'false' ?>"<?= dr_attr("$p.list.filters.$id") ?>><?= dr_t("$p.list.filters.$id") ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="uth-tabell">
        <div class="uth-rubriker" aria-hidden="true">
          <?php foreach ((array)dr_get("$p.list.cols") as $i => $c): ?><span<?= dr_attr("$p.list.cols.$i") ?>><?= dr_t("$p.list.cols.$i") ?></span><?php endforeach; ?><span></span>
        </div>
        <?php foreach ($items as $n => $it): $i_ = "$p.list.items.$n"; $id = (string)($it['id'] ?? $n); $page = (string)($it['page'] ?? '');
          $fran = !empty($it['image']) ? null : ($page !== '' ? dr_page_image_path($page) : null); ?>
        <div class="uth-rad<?= $edit ? ' oppen' : '' ?>" id="<?= h($id) ?>" data-kat="<?= h((string)($it['kat'] ?? '')) ?>">
          <button type="button" class="uth-rad-knapp" aria-expanded="<?= $edit ? 'true' : 'false' ?>" aria-controls="<?= h($id) ?>-mer">
            <span class="uth-namn">
              <?php if (!empty($it['image'])): ?><?= dr_img("$i_.image", '', true, '72px') ?>
              <?php elseif ($fran): ?><?= dr_img_from("$i_.image", $fran, '', true, '72px') ?>
              <?php elseif ($edit): // Utan bild och sida: ikonen som bild, så att en bild går att välja i redigeringsläget.
                $svg = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="72" height="72" viewBox="-12 -12 48 48" style="background:#e3eef6;color:#0369a1">' . str_replace(['currentColor', ' aria-hidden="true"'], ['#0369a1', ''], $ikon((string)($it['kat'] ?? ''))) . '</svg>'); ?>
              <img src="<?= h($svg) ?>" alt="" data-cms-img="<?= h("$i_.image") ?>" data-cms-alt="<?= h("$i_.imageAlt") ?>" data-cms-img-fallback="<?= h($svg) ?>" data-cms-alt-fallback="">
              <?php else: ?><span class="uth-ikon"><?= $ikon((string)($it['kat'] ?? '')) ?></span><?php endif; ?>
              <span><?= dr_text("$i_.name", 'b') ?><?= dr_text("$i_.text", 'span', ' class="uth-text"') ?>
                <span class="uth-prisrad"><?= dr_t("$i_.kort") !== '–' ? dr_text("$i_.kort") : '' ?><?= dr_t("$i_.kort") !== '–' && dr_t("$i_.heldag") !== '–' ? ' · ' : '' ?><?= dr_t("$i_.heldag") !== '–' ? h(mb_strtolower(dr_t("$p.list.cols.3"))) . ' ' . dr_text("$i_.heldag") : '' ?></span>
                <span class="uth-boka-mobil" aria-hidden="true"><span class="uth-boka uth-boka-<?= h((string)($it['bokaTyp'] ?? 'ja')) ?>"><?= dr_t("$i_.boka") ?></span></span></span>
            </span>
            <?= dr_text("$i_.pers", 'span', ' class="uth-pers"') ?>
            <?= dr_text("$i_.kort", 'span', ' class="uth-kort"') ?>
            <?= dr_text("$i_.heldag", 'span', ' class="uth-heldag"') ?>
            <span class="uth-boka-cell"><?= dr_text("$i_.boka", 'span', ' class="uth-boka uth-boka-' . h((string)($it['bokaTyp'] ?? 'ja')) . '"') ?></span>
            <span class="uth-pil"><?= $pil ?></span>
          </button>
          <div class="uth-mer" id="<?= h($id) ?>-mer"<?= $edit ? '' : ' inert' ?>><div><div class="uth-mer-flex">
            <div class="uth-om">
              <?= dr_text("$i_.om", 'p') ?>
              <?= dr_text("$p.list.know", 'p', ' class="eyebrow"') ?>
              <ul><?php foreach ((array)($it['punkter'] ?? []) as $k => $_): ?><?= dr_text("$i_.punkter.$k", 'li') ?><?php endforeach; ?></ul>
            </div>
            <div class="uth-priser">
              <?php foreach ((array)($it['priser'] ?? []) as $k => $_): ?>
              <div><?= dr_text("$i_.priser.$k.0", 'span') ?><?= dr_text("$i_.priser.$k.1", 'b') ?></div>
              <?php endforeach; ?>
              <?php if (($it['bokaTyp'] ?? 'ja') === 'nej'): // går inte att förboka: knappen ringer ?>
              <a class="btn btn-boka" href="<?= h($tel) ?>"<?= dr_attr("$i_.knapp") ?>><?= dr_t("$i_.knapp") ?></a>
              <?php else: ?>
              <a class="btn btn-boka" href="<?= h($mejl((string)($it['name'] ?? ''))) ?>"<?= dr_attr("$i_.knapp") ?>><?= dr_t("$i_.knapp") ?></a>
              <a class="uth-ring" href="<?= h($tel) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
              <?php endif; ?>
              <?php if (!empty($it['sidtext']) && $finns($page)): ?><a class="uth-sida" href="<?= h(dr_url($page)) ?>"<?= dr_page_attr("$i_.page") ?><?= dr_attr("$i_.sidtext") ?>><?= dr_t("$i_.sidtext") ?> →</a><?php endif; ?>
            </div>
          </div></div></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?= dr_text("$p.list.note", 'p', ' class="uth-not"') ?>
      <?php if ($edit): // Modulen uthyrning (Mer → Uthyrning): lägga till, ta bort och flytta rader. ?>
      <p class="upplev-cms" data-cms-module="uthyrning" data-cms-module-text="Saker att hyra läggs till, tas bort och flyttas under Uthyrning i CMS:et (menyn Mer). Där väljer du också kategori, om det går att förboka, vilken sida raden leder till, prisraderna och Bra att veta. Texterna och bilden ändrar du direkt här på sidan."><span class="btn btn-ljus">+ Lägg till, ta bort eller flytta saker att hyra</span></p>
      <?php endif; ?>
    </div>
  </section>

  <section class="wrap uth-steg" aria-labelledby="steg-rubrik">
    <?= dr_text("$p.steps.eyebrow", 'p', ' class="eyebrow"') ?>
    <?= dr_text("$p.steps.title", 'h2', ' id="steg-rubrik"') ?>
    <ol>
      <?php foreach ((array)dr_get("$p.steps.items") as $i => $s): $s_ = "$p.steps.items.$i"; ?>
      <li><span class="nr" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span><?= dr_text("$s_.name", 'h3') ?><?= dr_text("$s_.text", 'p') ?></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section class="uth-bat" aria-labelledby="bat-rubrik">
    <div class="wrap">
      <?= dr_img("$p.boat.image", '', true, '(max-width: 900px) 100vw, 45vw') ?>
      <div>
        <?= dr_text("$p.boat.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.boat.title", 'h2', ' id="bat-rubrik"') ?>
        <?= dr_text("$p.boat.text", 'p', ' class="lead"') ?>
        <ul>
          <?php foreach ((array)dr_get("$p.boat.points") as $i => $_): $b_ = "$p.boat.points.$i"; ?>
          <li><?= dr_text("$b_.title", 'b') ?> <?= dr_text("$b_.text", 'span') ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($finns('bokningsregler')): ?><a class="uth-lank" href="<?= h(dr_url('bokningsregler')) ?>#a-a3e19ba8"<?= dr_attr("$p.boat.label") ?>><?= dr_t("$p.boat.label") ?> →</a><?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($finns('bastuflotte')): ?>
  <section class="wrap uth-bastu">
    <a href="<?= h(dr_url('bastuflotte')) ?>">
      <?= dr_img("$p.sauna.image", '', true, '100vw') ?>
      <span class="uth-bastu-text">
        <?= dr_text("$p.sauna.meta", 'span', ' class="eyebrow"') ?>
        <?= dr_text("$p.sauna.title", 'b') ?>
        <?= dr_text("$p.sauna.text", 'span') ?>
        <span class="btn btn-vit"<?= dr_attr("$p.sauna.label") ?>><?= dr_t("$p.sauna.label") ?></span>
      </span>
    </a>
  </section>
  <?php endif; ?>

  <section class="wrap uth-fragor" aria-labelledby="fragor-rubrik">
    <div>
      <?= dr_text("$p.faq.eyebrow", 'p', ' class="eyebrow"') ?>
      <?= dr_text("$p.faq.title", 'h2', ' id="fragor-rubrik"') ?>
      <?php if ($finns('vanliga-fragor')): ?><a href="<?= h(dr_url('vanliga-fragor')) ?>"<?= dr_attr("$p.faq.label") ?>><?= dr_t("$p.faq.label") ?></a><?php endif; ?>
    </div>
    <div class="uth-fragelista">
      <?php foreach ((array)dr_get("$p.faq.items") as $i => $_): $q_ = "$p.faq.items.$i"; ?>
      <details<?= $edit ? ' open' : '' ?>><summary><?= dr_text("$q_.q", 'b') ?><span class="uth-tecken" aria-hidden="true"></span></summary><?= dr_text("$q_.a", 'p') ?></details>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="uth-kontakt">
    <div class="wrap">
      <div><?= dr_text("$p.contact.title", 'h2') ?><?= dr_text("$p.contact.text", 'p') ?></div>
      <p class="knapprad">
        <a class="btn btn-vit" href="<?= h($tel) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
        <a class="btn btn-ram" href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a>
      </p>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/uthyrning.js')) ?>" defer></script>
</body>
</html>
