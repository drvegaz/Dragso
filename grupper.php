<?php
// Grupper och företag (/grupper, Andreas 2026-12-04: "en sida där man först får välja vad man är, och klickar man på
// företag kommer bara företagsinformationen upp"). Ersätter sex sidor med få besök: Konferens, Event, Friskvård,
// För föreningar, Seniorläger och Paket och erbjudanden (DR_GRUPPER i includes/site/adresser.php).
// Först valet (pages.grupper.val: id, namn, text). Klick visar den delen (#foretag, #forening, …; assets/js/grupper.js).
// Innehållet i varje del är de gamla sidornas (pages.<sida>: titel, bild, avsnitt, länkar), så översättningarna och
// avsnitten följer med och ändras som förut; i redigeringsläget visas alla delar. De gamla adresserna skickas hit till
// rätt sida (/grupper#konferens, includes/samlad.php), och skriptet öppnar delen där sidan står.
// Utan skript visas allt. Företagsboende står kvar som egen sida (en annan sorts gäst) och länkas från Företag.
// Egen sidfil: tools/hamta-sidor.py skriver inte över den.
declare(strict_types=1);
if (!defined('CMS_PAGE')) define('CMS_PAGE', 'grupper');
require __DIR__ . '/includes/site.php';
$p = 'pages.grupper';
$edit = isset($_GET['edit']);
// Bildvisaren (assets/js/bilder.js): delarnas bilder och gallerier i en lista, data-bild = platsen i listan.
$photos = [];
$bildNr = function (string $path) use (&$photos): int {
  $photos[] = ['src' => '/' . ltrim((string)dr_get("$path.image"), '/'), 'alt' => (string)(dr_get("$path.imageAlt") ?? '')];
  return count($photos) - 1;
};
$val = [];
foreach ((array)dr_get("$p.val") as $vi => $v) if (isset(DR_GRUPPER[$v['id'] ?? ''])) $val[$v['id']] = $vi;
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="grupper-sida<?= $edit ? ' visa-alla' : '' ?>">
  <section class="hero mall-topp grupper-topp">
    <?= dr_img("$p.image", ' class="hero-img" fetchpriority="high"', false) ?>
    <div class="wrap"><div class="hero-text">
      <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <?= dr_t("$p.title") ?></p>
      <?= dr_text("$p.title", 'h1') ?>
      <?= dr_text("$p.lead", 'p') ?>
    </div></div>
  </section>

  <div class="wrap grupper-valruta">
    <?= dr_text("$p.fraga", 'h2', ' class="grupper-fraga" id="grupper-fraga"') ?>
    <nav class="grupper-val" aria-labelledby="grupper-fraga">
      <?php foreach ($val as $id => $vi): ?>
      <a class="grupper-knapp" href="#<?= h($id) ?>" data-grupp="<?= h($id) ?>">
        <span><?= dr_text("$p.val.$vi.namn", 'b') ?><?= dr_text("$p.val.$vi.text", 'small') ?></span>
        <span class="pil" aria-hidden="true">→</span>
      </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <?php foreach ($val as $id => $vi): ?>
  <section class="grupp-del" id="<?= h($id) ?>" data-grupp="<?= h($id) ?>" aria-labelledby="gr-<?= h($id) ?>" tabindex="-1">
    <div class="wrap">
      <?= dr_text("$p.val.$vi.namn", 'h2', ' class="grupp-rubrik" id="gr-' . h($id) . '"') ?>
      <?php $settAvsnitt = []; $delSidor = array_values(array_filter(DR_GRUPPER[$id], fn($sd) => is_array(dr_get("pages.$sd")))); ?>
      <?php if (count($delSidor) > 1): ?>
      <p class="grupp-genvagar"><?php foreach ($delSidor as $sd): ?><a href="#<?= h($sd) ?>"><?= dr_t("pages.$sd.title") ?></a><?php endforeach; ?></p>
      <?php endif; ?>
      <?php // Företagsboende direkt under Företag (Claude Design 2026-12-05: sist i avdelningen såg den ut att höra till Friskvård). ?>
      <?php if ($id === 'foretag' && in_array('foretagsboende', dr_pages(), true)): ?>
      <a class="grupp-vidare grupp-vidare-topp" href="<?= h(dr_url('foretagsboende')) ?>">
        <span><?= dr_text("$p.foretagsboende.text", 'small') ?><b><?= dr_t('pages.foretagsboende.title') ?> <span class="pil" aria-hidden="true">→</span></b></span>
      </a>
      <?php endif; ?>
      <?php foreach ($delSidor as $sd):
        $c = (array)dr_get("pages.$sd");
        $sections = dr_avsnitt((array)($c['sections'] ?? []));
        // En första rad som bara upprepar sidans rubrik visas inte (som på textsidorna).
        $skipDup = function (string $body) use ($c): string {
          if (isset($_GET['edit'])) return $body;
          $parts = preg_split('/\n{2,}/', trim($body), 2);
          return mb_strtolower(trim($parts[0])) === mb_strtolower(trim((string)($c['title'] ?? ''))) ? (string)($parts[1] ?? '') : $body;
        };
        $secIdx = []; ?>
      <?php
        // Bildraden under texten (som i skissen MallUpplevelse): galleriets bilder utom toppbilden och smala banderoller
        // (t.ex. loggor), högst fyra. I redigeringsläget hela galleriet, så att det går att ändra (data-cms-gallery).
        $rad = [];
        foreach ((array)($c['gallery'] ?? []) as $gi => $g) {
          $fil = (string)($g['image'] ?? '');
          if ($fil === '' || $fil === ($c['image'] ?? '')) continue;
          $sz = @getimagesize(__DIR__ . '/' . ltrim($fil, '/'));
          if (!$edit && $sz && $sz[0] / max(1, $sz[1]) > 2.2) continue;
          $rad[] = $gi;
        }
        if (!$edit) $rad = array_slice($rad, 0, 4); ?>
      <article class="grupp-sida" id="<?= h($sd) ?>" tabindex="-1">
        <div class="grupp-sida-huvud<?= ($c['image'] ?? '') !== '' ? ' med-bild' : '' ?>">
          <div class="grupp-sida-text">
            <?= dr_text("pages.$sd.title", 'h2') ?>
            <?php if (($c['lead'] ?? '') !== '' || $edit): ?><?= dr_text("pages.$sd.lead", 'p', ' class="lead"') ?><?php endif; ?>
            <?php if (!empty($c['fakta'])): ?>
            <ul class="grupp-fakta"><?php foreach ($c['fakta'] as $fi => $_): ?><?= dr_text("pages.$sd.fakta.$fi", 'li') ?><?php endforeach; ?></ul>
            <?php endif; ?>
          </div>
          <?php if (($c['image'] ?? '') !== ''): ?>
          <button type="button" class="grupp-sida-bild" data-bild="<?= $bildNr("pages.$sd") ?>"><?= dr_img("pages.$sd.image", '', true, '(max-width: 760px) 100vw, 520px') ?></button>
          <?php endif; ?>
        </div>
        <div class="sida-avsnitt"<?= $edit ? ' data-cms-blocks="' . h("pages.$sd.sections") . '"' : '' ?>>
        <?php foreach ($sections as $i => $s): $s_ = "pages.$sd.sections.$i";
          // Ett avsnitt med samma rubrik och text som ett tidigare i samma del (t.ex. Aktiviteter på både Konferens och
          // Event) visas bara en gång. I redigeringsläget syns alla.
          $nyckel = mb_strtolower(trim(($s['title'] ?? '') . '|' . ($s['body'] ?? '')));
          if (!$edit && ($s['body'] ?? '') !== '' && isset($settAvsnitt[$nyckel]) && dr_rad_fore($sections, $i) . dr_rad_efter($sections, $i) === '' && empty($s['bredvid'])) continue;
          $settAvsnitt[$nyckel] = true; ?>
        <?= dr_rad_fore($sections, $i) ?><?php require __DIR__ . '/includes/partials/block.php'; ?><?= dr_rad_efter($sections, $i) ?>
        <?php endforeach; ?>
        </div>
        <?php if ($rad): ?>
        <div class="grupp-bilder bild-rutor"<?= $edit ? ' data-cms-gallery="' . h("pages.$sd.gallery") . '"' : '' ?>>
          <?php foreach ($rad as $gi): ?>
          <button type="button" class="bild-ruta" data-bild="<?= $bildNr("pages.$sd.gallery.$gi") ?>"><?= dr_img("pages.$sd.gallery.$gi.image", '', true, '(max-width: 700px) 50vw, 220px') ?></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($c['links'])): ?>
        <ul class="sida-lankar">
          <?php foreach ($c['links'] as $li => $l): [$href, $ext] = dr_link_href((string)($l['href'] ?? '')); ?>
          <li><a href="<?= h($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?><?= dr_attr("pages.$sd.links.$li.label") ?>><?= dr_t("pages.$sd.links.$li.label") ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <div class="wrap">
    <section class="mall-fragor grupper-kontakt" aria-labelledby="grupper-kontakt">
      <div><?= dr_text("$p.kontakt.title", 'h2', ' id="grupper-kontakt"') ?><?= dr_text("$p.kontakt.text", 'p') ?></div>
      <p class="knapprad"><a class="btn btn-boka" href="<?= h(dr_url('kontakt')) ?>"<?= dr_attr("$p.kontakt.label") ?>><?= dr_t("$p.kontakt.label") ?></a>
        <a class="btn btn-ljus" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('ui.call') ?> <?= dr_t('contact.phone') ?></a>
        <a class="btn btn-ljus" href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a></p>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<?php if ($photos): ?>
<script type="application/json" id="bild-data"><?= json_encode([
  'photos' => $photos, 'tours' => [],
  'ui' => ['close' => dr_get('ui.close'), 'prev' => dr_get('ui.prevPhoto'), 'next' => dr_get('ui.nextPhoto'), 'tour' => dr_get('ui.tour360'), 'title' => dr_get("$p.title")],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= h(dr_asset('/assets/js/bilder.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= h(dr_asset('/assets/js/grupper.js')) ?>" defer></script>
</body>
</html>
