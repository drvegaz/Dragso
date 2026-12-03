<?php
// Sidhuvudet: banners, logga, meny, språkväljare och Boka. $current = sidans namn ('' = startsidan).
$current ??= cms_page();
$langs = cms_languages();
?>
<a class="skip" href="#innehall"><?= dr_t('ui.skip') ?></a>
<?php foreach (dr_notices() as $i => $n): ?>
<div class="notice" role="region" aria-label="Meddelande"><div class="wrap">
  <?= dr_text("notices.$i.text") ?>
  <?php if (($n['linkLabel'] ?? '') !== '' && ($n['linkHref'] ?? '') !== ''): ?><a href="<?= h($n['linkHref']) ?>"<?= dr_attr("notices.$i.linkLabel") ?>><?= dr_t("notices.$i.linkLabel") ?></a><?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php foreach (dr_hours_exc()['banner'] as $b): // avvikande öppettider med banner (modulen oppettider) ?>
<div class="notice" role="region" aria-label="Meddelande" data-cms-module="oppettider"><div class="wrap">
  <span<?= $b['path'] ? dr_attr($b['path']) : '' ?>><?= h($b['text']) ?></span>
</div></div>
<?php endforeach; ?>
<?php if ($ht = dr_hogtid_utanfor((string)$current)): // högtidssida utanför sin period (modulen hogtider) ?>
<div class="notice notice-hogtid" role="region" aria-label="Meddelande"><div class="wrap"><span><?= h($ht) ?></span></div></div>
<?php endif; ?>
<header class="site-head">
  <div class="wrap">
    <a class="logo" href="<?= h(cms_url('')) ?>" aria-label="<?= dr_t('contact.name') ?>">
      <?php // Menyn är blå i både ljust och mörkt läge (Andreas 2026-12-03), så loggan är alltid den vita. ?>
      <img src="/assets/img/logo-vit.png" alt="<?= dr_t('contact.name') ?>" width="412" height="113">
    </a>
    <button class="menu-btn" id="menuBtn" type="button" aria-expanded="false" aria-controls="mainnav"><?= dr_t('ui.menu') ?></button>
    <nav class="mainnav" id="mainnav" aria-label="<?= dr_t('ui.nav') ?>">
      <?php $avdelning = dr_nav_avdelning((string)$current); ?>
      <?php foreach ((array)dr_get('nav') as $i => $item): if (!in_array($item['page'], dr_pages(), true)) continue; // sidan finns inte än ?>
      <a href="<?= h(dr_url($item['page'])) ?>"<?= $item['page'] === $current ? ' aria-current="page"' : ($item['page'] === $avdelning ? ' aria-current="true"' : '') ?><?= dr_attr("nav.$i.label") ?>><?= dr_t("nav.$i.label") ?></a>
      <?php endforeach; ?>
      <?php foreach (dr_hogtider_meny() as $ht): // högtider under sin period (modulen hogtider) ?>
      <a href="<?= h($ht['href']) ?>" class="nav-hogtid nav-<?= h($ht['id']) ?>"<?= $ht['sida'] !== '' && $ht['sida'] === $current ? ' aria-current="page"' : '' ?><?= $ht['extern'] ? ' target="_blank" rel="noopener"' : '' ?>><?php if ($ht['ikon'] !== ''): ?><span class="nav-ikon" aria-hidden="true"><?= h($ht['ikon']) ?></span><?php endif; ?><?= h($ht['namn']) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="head-tools">
      <?php if (count($langs) > 1): ?>
      <nav class="langs" aria-label="<?= dr_t('ui.language') ?>">
        <?php foreach ($langs as $l): ?>
        <a href="<?= h($l['url']) ?>" hreflang="<?= h($l['code']) ?>" lang="<?= h($l['code']) ?>" title="<?= h($l['name']) ?>"<?= $l['current'] ? ' aria-current="true"' : '' ?>><?= h(strtoupper($l['code'])) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <a class="btn btn-boka" href="<?= h(dr_url('boka')) ?>" data-stat="Boka"<?= dr_attr('ui.book') ?>><?= dr_t('ui.book') ?></a>
    </div>
  </div>
</header>
