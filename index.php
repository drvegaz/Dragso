<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.start';
// Startsidan efter ombyggnaden (PLAN-ombyggnad.md, fas 2; förslaget design/forslag-besokare/Main.dc.html):
// toppbild, fyra dörrar efter vad besökaren vill, fakta, boende, över dagen, redan på ön, under året, grupper.
// Innehållet i pages.start (doors, stays, day, onsite, year, groups) lades in med tools/arkiv/ombyggnad-sidor-in.php.
// Länk till en sida som inte finns än: tom (dr_url ger '#'), och kortet visas inte.
$finns = fn(string $page) => $page === '' || in_array($page, dr_pages(), true);
$halsning = ['sv' => ['God morgon!', 'God dag!', 'God kväll!', 'Välkommen till Dragsö', 'Platsnummer, t.ex. 612'],
  'en' => ['Good morning!', 'Hello!', 'Good evening!', 'Welcome to Dragsö', 'Pitch number, e.g. 612'],
  'de' => ['Guten Morgen!', 'Guten Tag!', 'Guten Abend!', 'Willkommen auf Dragsö', 'Platznummer, z. B. 612']][cms_lang()] ?? null;
$halsning ??= ['Good morning!', 'Hello!', 'Good evening!', 'Welcome to Dragsö', 'Pitch number, e.g. 612'];
$timme = (int)date('G');
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="start">
  <div class="hero start-hero">
    <?= dr_img("$p.hero.image", ' class="hero-img" fetchpriority="high"', false) ?>
    <div class="wrap">
      <div class="hero-text">
        <p class="eyebrow"><span class="stars" aria-hidden="true">★★★★</span><?= dr_text("$p.hero.eyebrow", 'span', '', true) ?></p>
        <?= dr_text("$p.hero.title", 'h1') ?>
        <?= dr_text("$p.hero.text", 'p') ?>
      </div>
    </div>
  </div>

  <section class="dorrar" aria-labelledby="dorrar-rubrik">
    <div class="wrap">
      <?= dr_text("$p.doors.title", 'h2', ' id="dorrar-rubrik" class="sr"') ?>
      <div class="dorr-lista">
        <?php foreach ((array)dr_get("$p.doors.items") as $i => $d): if (!$finns((string)($d['page'] ?? ''))) continue; $d_ = "$p.doors.items.$i"; ?>
        <a class="dorr" href="<?= h(dr_url((string)$d['page']) . ($d['page'] === 'lediga-platser' ? '?ikvall' : '')) ?>"<?= dr_page_attr("$d_.page") ?>>
          <?= dr_img("$d_.image", '', true, '(max-width: 700px) 100vw, 340px') ?>
          <span class="dorr-text">
            <?= dr_text("$d_.eyebrow", 'span', ' class="eyebrow"') ?>
            <?= dr_text("$d_.name", 'span', ' class="dorr-namn"') ?>
            <?= dr_text("$d_.text", 'span', ' class="dorr-om"') ?>
            <?= dr_text("$d_.label", 'span', ' class="dorr-pil"') ?>
          </span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <div class="start-fakta">
    <div class="wrap">
      <?php foreach ((array)dr_get("$p.facts") as $i => $f): ?>
      <?php // "hours": true = dagens öppettid från modulen Öppettider (dr_hours_today), ändras där och inte här. ?>
      <div><?= !empty($f['hours']) ? '<b data-cms-module="oppettider">' . h(dr_hours_today()) . '</b>' : dr_text("$p.facts.$i.value", 'b') ?><?= dr_text("$p.facts.$i.label") ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php // Aktuellt (Andreas 2026-12-07): nyheter och annonser som bild med text, text, knappar eller galleri, efter dörrarna
  // (som ligger över toppbilden). Avsnitt (modulen block, block_lists pages.start.aktuellt, ritas av includes/partials/block.php). Tom = syns
  // inte; i redigeringsläget finns + Lägg till. Det fasta på startsidan ändras inte.
  // Dolda avsnitt (cms-core 1.33) syns bara i redigeringsläget, t.ex. sommarannonsen för Beach Loungen.
  $aktuellt = dr_avsnitt((array)(dr_get("$p.aktuellt") ?? [])); $edit = isset($_GET['edit']);
  if ($aktuellt || ($edit && is_array(dr_get("$p.aktuellt")))): ?>
  <section class="start-aktuellt" aria-label="<?= h(['sv' => 'Aktuellt', 'en' => 'News', 'de' => 'Aktuelles'][cms_lang()] ?? 'News') ?>">
    <div class="wrap">
      <?php if (!$aktuellt): ?><p class="start-aktuellt-tips"><b>Aktuellt:</b> här kan du lägga in en nyhet eller en annons, med bild och text. Syns för besökarna bara när något ligger här.</p><?php endif; ?>
      <div class="sida-avsnitt"<?= $edit ? ' data-cms-blocks="' . h("$p.aktuellt") . '"' : '' ?>>
      <?php foreach ($aktuellt as $i => $s): $s_ = "$p.aktuellt.$i"; ?>
      <?= dr_rad_fore($aktuellt, $i) ?><?php require __DIR__ . '/includes/partials/block.php'; ?><?= dr_rad_efter($aktuellt, $i) ?>
      <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="band start-bo" aria-labelledby="bo-rubrik">
    <div class="wrap">
      <div class="rubrik-rad">
        <div class="section-head">
          <?= dr_text("$p.stays.eyebrow", 'p', ' class="eyebrow"') ?>
          <?= dr_text("$p.stays.title", 'h2', ' id="bo-rubrik"') ?>
        </div>
        <?php if ($finns((string)dr_get("$p.stays.page"))): ?>
        <a class="btn btn-ljus" href="<?= h(dr_url((string)dr_get("$p.stays.page"))) ?>"<?= dr_page_attr("$p.stays.page") ?><?= dr_attr("$p.stays.label") ?>><?= dr_t("$p.stays.label") ?></a>
        <?php endif; ?>
      </div>
      <div class="kort-lista rulla">
        <?php foreach ((array)dr_get("$p.stays.cards") as $i => $c): $page = (string)($c['page'] ?? ''); if (!$finns($page)) continue; $c_ = "$p.stays.cards.$i";
          $bild = !empty($c['image']) ? "$c_.image" : dr_page_image_path($page);
          $pris = dr_kortpris($page); ?>
        <a class="kort" href="<?= h(dr_url($page)) ?>"<?= dr_page_attr("$c_.page") ?>>
          <?= $bild === null ? '' : ($bild === "$c_.image" ? dr_img($bild, '', true, '(max-width: 700px) 80vw, 320px') : dr_img_from("$c_.image", $bild, '', true, '(max-width: 700px) 80vw, 320px')) ?>
          <span class="rad"><?= isset($c['name']) ? dr_text("$c_.name", 'b') : '<b>' . dr_crumb_name($page) . '</b>' ?>
            <?= $pris > 0 ? '<span class="pris">' . dr_price($pris, "pages.$page.price") . '</span>' : (isset($c['value']) ? dr_text("$c_.value", 'span', ' class="pris"') : '') ?></span>
          <?= dr_text("$c_.text") ?>
        </a>
        <?php endforeach; ?>
      </div>
      <p class="start-fler"><?= dr_text("$p.stays.more.text") ?> <a href="<?= h(dr_url('boende')) ?>"<?= dr_attr("$p.stays.more.label") ?>><?= dr_t("$p.stays.more.label") ?></a></p>
    </div>
  </section>

  <section class="band band-alt start-dag" aria-labelledby="dag-rubrik">
    <div class="wrap">
      <div class="start-dag-bild">
        <?= dr_img("$p.day.image", '', true, '(max-width: 900px) 100vw, 50vw') ?>
        <a class="batlapp" href="<?= h(dr_url((string)dr_get("$p.day.boat.page"))) ?>"<?= dr_page_attr("$p.day.boat.page") ?>>
          <?= dr_text("$p.day.boat.value", 'b') ?>
          <span><?= dr_text("$p.day.boat.name") ?><?= dr_text("$p.day.boat.text", 'small') ?></span>
        </a>
      </div>
      <div class="start-dag-text">
        <?= dr_text("$p.day.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.day.title", 'h2', ' id="dag-rubrik"') ?>
        <?= dr_text("$p.day.text", 'p', ' class="lead"') ?>
        <ul class="prislista">
          <?php foreach ((array)dr_get("$p.day.rows") as $i => $r): $r_ = "$p.day.rows.$i"; $page = (string)($r['page'] ?? ''); ?>
          <li><span><?= $page !== '' && $finns($page) ? '<a href="' . h(dr_url($page)) . '"' . dr_page_attr("$r_.page") . dr_attr("$r_.name") . '>' . dr_t("$r_.name") . '</a>' : dr_text("$r_.name", 'b') ?>
            <?= dr_text("$r_.note", 'small') ?></span><?= dr_text("$r_.value", 'span', ' class="pris"') ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($finns((string)dr_get("$p.day.page"))): ?>
        <a class="btn btn-boka" href="<?= h(dr_url((string)dr_get("$p.day.page"))) ?>"<?= dr_page_attr("$p.day.page") ?><?= dr_attr("$p.day.label") ?>><?= dr_t("$p.day.label") ?></a>
        <?php else: ?>
        <a class="btn btn-boka" href="<?= h(dr_url('aktiviteter')) ?>"<?= dr_attr("$p.day.label") ?>><?= dr_t("$p.day.label") ?></a>
        <?php endif; ?>
        <?php if ($finns('uthyrning') && dr_get("$p.day.rent")): ?><a class="dag-hyr" href="<?= h(dr_url('uthyrning')) ?>"<?= dr_attr("$p.day.rent") ?>><?= dr_t("$p.day.rent") ?> →</a><?php endif; ?>
      </div>
    </div>
  </section>

  <section class="start-paon" aria-labelledby="paon-rubrik">
    <div class="wrap">
      <div class="start-paon-text">
        <?= dr_text("$p.onsite.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.onsite.title", 'h2', ' id="paon-rubrik"') ?>
        <?= dr_text("$p.onsite.text", 'p', ' class="lead"') ?>
        <?= dr_list("$p.onsite.list", 'paon-lista') ?>
        <a class="btn btn-vit" href="<?= h(dr_url($finns((string)dr_get("$p.onsite.page")) ? (string)dr_get("$p.onsite.page") : 'omradeskarta')) ?>"<?= dr_page_attr("$p.onsite.page") ?><?= dr_attr("$p.onsite.label") ?>><?= dr_t("$p.onsite.label") ?></a>
      </div>
      <?php // Bild av På plats i en mobil (bara utseende; samma uppgifter finns på sidan). ?>
      <div class="mobilram" aria-hidden="true">
        <div class="mobilskarm">
          <div class="mobil-topp"><?= h($halsning[$timme < 10 ? 0 : ($timme < 18 ? 1 : 2)]) ?><br><?= h($halsning[3]) ?></div>
          <div class="mobil-inne">
            <div class="mobil-rad"><span><?= dr_t('ui.reception') ?></span><b><?= h(dr_hours_today()) ?></b></div>
            <div class="mobil-rad mobil-falt"><?= h($halsning[4]) ?></div>
            <?= dr_img("$p.onsite.image", '', false, '280px') ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="band start-aret" aria-labelledby="aret-rubrik">
    <div class="wrap">
      <div class="section-head">
        <?= dr_text("$p.year.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.year.title", 'h2', ' id="aret-rubrik"') ?>
      </div>
      <div class="aret-lista">
        <?php foreach ((array)dr_get("$p.year.items") as $i => $y): $y_ = "$p.year.items.$i";
          $page = (string)($y['page'] ?? ''); $href = (string)($y['href'] ?? '');
          if ($page !== '' && !$finns($page)) continue;
          $extern = $page === '' && $href !== ''; ?>
        <a href="<?= h($page !== '' ? dr_url($page) : $href) ?>"<?= $extern ? ' target="_blank" rel="noopener"' : '' ?><?= dr_page_attr("$y_.page") ?>>
          <?= dr_text("$y_.tag", 'span', ' class="eyebrow"') ?><?= dr_text("$y_.name", 'b') ?>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="start-grupper">
        <div>
          <?= dr_text("$p.groups.title", 'h2') ?>
          <?= dr_text("$p.groups.text", 'p') ?>
        </div>
        <div class="grupp-lankar">
          <?php foreach ((array)dr_get("$p.groups.items") as $i => $g): if (!$finns((string)$g['page'])) continue; ?>
          <a href="<?= h(dr_url((string)$g['page'])) ?>"<?= dr_page_attr("$p.groups.items.$i.page") ?><?= dr_attr("$p.groups.items.$i.label") ?>><?= dr_t("$p.groups.items.$i.label") ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
  <?php require __DIR__ . '/includes/partials/mer.php'; ?>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
