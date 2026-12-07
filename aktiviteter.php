<?php
// Upplev (/aktiviteter), omgjord i ombyggnaden (PLAN-ombyggnad.md fas 2; förslaget Upplev/UpplevMobil): toppbild, tre
// stora, alla aktiviteter med filter (på vattnet, på land, fiske, för barnen), under året och "hyr i receptionen".
// Innehållet i pages.aktiviteter (nya delar: tools/arkiv/ombyggnad-sidor-in.php). Varje aktivitet har en egen sida med priser
// och villkor; korten leder dit. Bilden är kortets egen eller sidans första (dr_page_image_path).
// De gamla avsnitten (summer, rent, sauna, golf, terrace, more) ligger kvar i innehållet men visas inte här längre;
// samma uppgifter står på aktiviteternas egna sidor. Under året läser pages.start.year (samma lista som startsidan).
// Skript: assets/js/upplev.js (filtret). Korten läggs till, tas bort och flyttas i CMS:et (Mer → Aktiviteter, modulen
// aktiviteter); i redigeringsläget visar knappen $aktKnapp vägen dit.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/karta3d.php'; dr_karta3d_cfg();   // TEST: 3D-kartan (läser inloggningen före första utskriften)
$p = 'pages.aktiviteter';
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$amnen = (array)dr_get("$p.all.topics");
// Korten för det som hyrs leder till raden på Uthyrning (Claude Design 2026-12-05). Kajak, kanot, SUP, trampbåt, vattencykel
// och cykel gör det redan (DR_SAMLAD); motorbåten har kvar sin egen sida men kortet går till raden.
$kortHref = fn(string $page) => $page === 'motorbat' && $finns('uthyrning') ? dr_url('uthyrning') . '#motorbat' : dr_url($page);
// Äta och dricka (Mattias 2026-12-07): korten går till sitt avsnitt på Restaurang och butik (avsnittens id). Finns inte
// avsnittet längre hamnar man överst på sidan.
$kortAnkare = ['beach-lounge' => 'bkvuftbr', 'restaurang' => 'a2765b04', 'kiosk' => 'a9fc79e5'];
$ankare = function (array $a) use ($kortAnkare): string {
  $id = $kortAnkare[$a['id'] ?? ''] ?? null;
  if ($id === null || ($a['page'] ?? '') !== 'restaurang-butik') return '';
  foreach ((array)dr_get('pages.restaurang-butik.sections') as $s) if (($s['id'] ?? '') === $id) return '#a-' . $id;
  return '';
};
$aktKnapp = fn() => isset($_GET['edit']) ? '<p class="upplev-cms" data-cms-module="aktiviteter" data-cms-module-text="Kort läggs till, tas bort och flyttas under Aktiviteter i CMS:et (menyn Mer). Där väljer du också vilken sida kortet leder till och under vilket filter det visas. Namn, pris, text och bild ändrar du direkt här på sidan."><span class="btn btn-ljus">+ Lägg till, ta bort eller flytta aktiviteter</span></p>' : '';
$used = [];
// Kortets bild: egen, annars sidans första som inte redan visats.
$bild = function (array $a, string $a_, string $sizes) use (&$used): string {
  if (!empty($a['image'])) { $used[] = dr_img_key((string)$a['image']); return dr_img("$a_.image", '', true, $sizes); }
  $fran = dr_page_image_path((string)($a['page'] ?? ''), $used);
  // Ingen bild alls: i redigeringsläget en ruta som går att klicka på för att lägga till en (Andreas 2026-12-04).
  if ($fran === null) return isset($_GET['edit'])
    ? '<img class="upplev-utan-bild" src="data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400"><rect width="600" height="400" fill="#e6eef5"/><text x="300" y="215" font-family="sans-serif" font-size="34" font-weight="600" fill="#4b6478" text-anchor="middle">+ Klicka för att lägga till bild</text></svg>')
      . '" alt="" data-cms-img="' . h("$a_.image") . '" data-cms-alt="' . h("$a_.imageAlt") . '">'
    : '<span class="upplev-utan-bild" aria-hidden="true"></span>';
  $used[] = dr_img_key((string)dr_get($fran));
  return dr_img_from("$a_.image", $fran, '', true, $sizes);
};
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="upplev">
  <section class="hero upplev-topp">
    <?= dr_img("$p.image", ' class="hero-img" fetchpriority="high"', false) ?>
    <div class="wrap">
      <div class="hero-text">
        <p class="crumbs"><a href="<?= h(cms_url('')) ?>"<?= dr_attr('ui.home') ?>><?= dr_t('ui.home') ?></a> / <?= dr_crumb_name('aktiviteter') ?></p>
        <?= dr_text("$p.eyebrow", 'p', ' class="eyebrow"') ?>
        <?= dr_text("$p.intro", 'h1') ?>
        <?= dr_text("$p.text", 'p') ?>
      </div>
    </div>
  </section>

  <section class="wrap upplev-tre" aria-label="<?= h(dr_t("$p.eyebrow")) ?>">
    <?php foreach ((array)dr_get("$p.top.items") as $i => $a): $a_ = "$p.top.items.$i"; $page = (string)($a['page'] ?? '');
      if (!$finns($page)) continue; ?>
    <a class="upplev-stor" href="<?= h(dr_url($page)) ?>"<?= dr_page_attr("$a_.page") ?>>
      <?= $bild($a, $a_, '(max-width: 900px) 100vw, 33vw') ?>
      <span class="upplev-stor-text">
        <?= dr_text("$a_.tag", 'span', ' class="eyebrow"') ?>
        <?= dr_text("$a_.name", 'b') ?>
        <?= dr_text("$a_.text") ?>
      </span>
    </a>
    <?php endforeach; ?>
    <?= $aktKnapp() ?>
  </section>

  <?php // Högtiderna direkt under de tre stora korten (Mattias 2026-12-05: utanför säsong ska man inte behöva skrolla förbi alla
  // aktiviteter för att hitta dem). Samma lista som på startsidan (pages.start.year.items); Påsklov visar nästa påsk ({pask}),
  // och den högtid som pågår (Mer → Högtider) får etiketten Nu. ?>
  <section class="wrap upplev-aret" aria-labelledby="aret-rubrik">
    <?= dr_text("$p.year.eyebrow", 'h2', ' class="eyebrow" id="aret-rubrik"') ?>
    <div class="aret-rad">
      <?php $hogNu = hogtider_nu(dr_hogtider_site(), date('Y-m-d'));
        $pagar = fn(string $page, string $href) => (bool)array_filter($hogNu, fn($h) => ($page !== '' && ($h['sida'] ?? '') === $page) || ($href !== '' && ($h['url'] ?? '') === $href));
        $nuOrd = ['sv' => 'Nu', 'en' => 'Now', 'de' => 'Jetzt'][cms_lang()] ?? 'Now';
        foreach ((array)dr_get('pages.start.year.items') as $i => $y): $y_ = "pages.start.year.items.$i";
        $page = (string)($y['page'] ?? ''); $href = (string)($y['href'] ?? '');
        if ($page !== '' && !$finns($page)) continue;
        $extern = $page === '' && $href !== ''; $nu = $pagar($page, $href); ?>
      <a class="<?= $nu ? 'nu' : '' ?>" href="<?= h($page !== '' ? dr_url($page) : $href) ?>"<?= $extern ? ' target="_blank" rel="noopener"' : '' ?><?= dr_page_attr("$y_.page") ?>>
        <span><?= dr_text("$y_.name", 'b') ?><?= dr_text("$y_.tag", 'span') ?></span><?php if ($nu): ?><em><?= h($nuOrd) ?></em><?php endif; ?><span class="aret-pil" aria-hidden="true"><?= $extern ? '↗' : '→' ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="band upplev-alla-band" aria-labelledby="alla-rubrik">
    <div class="wrap">
      <div class="rubrik-rad">
        <?= dr_text("$p.all.title", 'h2', ' id="alla-rubrik"') ?>
        <div class="chips upplev-filter" role="group" aria-labelledby="alla-rubrik" hidden>
          <button type="button" class="chip" data-amne="" aria-pressed="true"<?= dr_attr("$p.all.label") ?>><?= dr_t("$p.all.label") ?></button>
          <?php foreach ($amnen as $t => $amne): ?>
          <button type="button" class="chip" data-amne="<?= h((string)$amne['id']) ?>" aria-pressed="false"<?= dr_attr("$p.all.topics.$t.title") ?>><?= dr_t("$p.all.topics.$t.title") ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="kort-lista upplev-alla">
        <?php foreach ((array)dr_get("$p.all.items") as $i => $a): $a_ = "$p.all.items.$i"; $page = (string)($a['page'] ?? '');
          if (!$finns($page)) continue;
          $t = array_search($a['topic'] ?? '', array_column($amnen, 'id'), true); ?>
        <a class="kort upplev-kort" href="<?= h($kortHref($page) . $ankare($a)) ?>"<?= dr_page_attr("$a_.page") ?> data-amne="<?= h((string)($a['topic'] ?? '')) ?>">
          <span class="upplev-bild"><?= $bild($a, $a_, '(max-width: 700px) 100vw, 300px') ?>
            <?php if ($t !== false): ?><span class="upplev-amne"><?= dr_t("$p.all.topics.$t.title") ?></span><?php endif; ?></span>
          <span class="rad"><?= dr_text("$a_.name", 'b') ?><?php if (($a['value'] ?? '') !== ''): ?><?= dr_text("$a_.value", 'span', ' class="pris"') ?><?php endif; ?></span>
          <?= dr_text("$a_.text", 'span', ' class="upplev-text"') ?>
        </a>
        <?php endforeach; ?>
      </div>
      <?= dr_text("$p.all.note", 'p', ' class="upplev-tomt" hidden') ?>
      <?php if ($finns('utflyktsmal-i-narheten') && dr_get("$p.nearby.label")): // Utflyktsmål (Mattias 2026-12-05: länkades bara från sidfoten) ?>
      <p class="upplev-narheten"><?= dr_text("$p.nearby.text") ?> <a href="<?= h(dr_url('utflyktsmal-i-narheten')) ?>"<?= dr_attr("$p.nearby.label") ?>><?= dr_t("$p.nearby.label") ?> →</a></p>
      <?php endif; ?>
      <?= $aktKnapp() ?>
    </div>
  </section>


  <section class="band upplev-boka-band" aria-labelledby="boka-rubrik">
    <div class="wrap"><div class="upplev-boka">
      <div>
        <?= dr_text("$p.book.title", 'h2', ' id="boka-rubrik"') ?>
        <?= dr_text("$p.book.text", 'p') ?>
      </div>
      <p class="knapprad">
        <?php // Uthyrning är målet för allt som handlar om att hyra (Claude Design 2026-12-05). ?>
        <?php if ($finns('uthyrning')): ?><a class="btn btn-boka" href="<?= h(dr_url('uthyrning')) ?>"<?= dr_attr("$p.book.rent") ?>><?= dr_t("$p.book.rent") ?></a><?php endif; ?>
        <a class="btn btn-ljus" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
        <?php if ($finns('over-dagen')): ?><a class="btn btn-ljus" href="<?= h(dr_url('over-dagen')) ?>"<?= dr_attr("$p.book.sub") ?>><?= dr_t("$p.book.sub") ?></a><?php endif; ?>
      </p>
    </div></div>
  </section>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/upplev.js')) ?>" defer></script>
<?php /* TEST 2026-12-05: områdeskartan i 3D, fliken på Upplev (Mattias 2026-12-05; förut startsidan). Ta bort: se includes/karta3d.php. */ ?>
<?= dr_karta3d_script() ?>
</body>
</html>
