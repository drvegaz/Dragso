<?php
// Sidhuvudet: banners, logga, meny, språkväljare och Boka. $current = sidans namn ('' = startsidan).
$current ??= cms_page();
$langs = cms_languages();
// Sidor som inte finns på svenska (DR_UTAN_HUVUDSPRAK, t.ex. Betala): svenska i språkväljaren går till startsidan, annars
// skickar sidan tillbaka till engelska och det går inte att byta till svenska (Andreas 2026-12-10).
if (in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? ''), '.php'), DR_UTAN_HUVUDSPRAK, true))
  foreach ($langs as &$l) if ($l['code'] === cms_main_lang()) $l['url'] = cms_url('', $l['code']);
unset($l);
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
    <?php // Menyknappen är en ikon (☰, ✕ när menyn är öppen) som i skissen; ordet Meny läses av skärmläsare (2026-12-04). ?>
    <button class="menu-btn" id="menuBtn" type="button" aria-expanded="false" aria-controls="mainnav"><svg class="ikon-meny" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg><svg class="ikon-stang" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg><span class="sr"><?= dr_t('ui.menu') ?></span></button>
    <nav class="mainnav" id="mainnav" aria-label="<?= dr_t('ui.nav') ?>">
      <?php $avdelning = dr_nav_avdelning((string)$current);
      // Står sidan själv i menyn som högtid (t.ex. Jul & nyår under Upplev) markeras bara den, inte avdelningen (2026-12-06).
      if (array_filter(dr_hogtider_meny(), fn($ht) => $ht['sida'] !== '' && $ht['sida'] === $current)) $avdelning = ''; ?>
      <?php foreach ((array)dr_get('nav') as $i => $item): if (!in_array($item['page'], dr_pages(), true)) continue; // sidan finns inte än ?>
      <a href="<?= h(dr_url($item['page'])) ?>"<?= $item['page'] === $current ? ' aria-current="page"' : ($item['page'] === $avdelning ? ' aria-current="true"' : '') ?><?= dr_attr("nav.$i.label") ?>><?= dr_t("nav.$i.label") ?></a>
      <?php endforeach; ?>
      <?php foreach (dr_hogtider_meny() as $ht): // högtider under sin period (modulen hogtider) ?>
      <a href="<?= h($ht['href']) ?>" class="nav-hogtid nav-<?= h($ht['id']) ?>"<?= $ht['sida'] !== '' && $ht['sida'] === $current ? ' aria-current="page"' : '' ?><?= $ht['extern'] ? ' target="_blank" rel="noopener"' : '' ?>><?php if ($ht['ikon'] !== ''): ?><span class="nav-ikon" aria-hidden="true"><?= h($ht['ikon']) ?></span><?php endif; ?><?= h($ht['namn']) ?></a>
      <?php endforeach; ?>
      <?php if (count($langs) > 1): // språken längst ner i mobilmenyn; i mobilens sidhuvud står bara Boka och menyknappen ?>
      <div class="langs-meny" aria-label="<?= dr_t('ui.language') ?>" role="group">
        <?php foreach ($langs as $l): ?>
        <a href="<?= h($l['url']) ?>" hreflang="<?= h($l['code']) ?>" lang="<?= h($l['code']) ?>"<?= $l['current'] ? ' aria-current="true"' : '' ?>><?= h($l['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </nav>
    <div class="head-tools">
      <?php if (in_array('sok', dr_pages(), true) && $current !== 'sok'): // Sök (assets/js/sok.js öppnar rutan; utan JavaScript går länken till /sok)
        $sokT = (require __DIR__ . '/../sok-sprak.php'); $sokT = $sokT[cms_lang()] ?? $sokT['en'];
        $sokC = ['api' => '/api/sidsok.php', 'sida' => dr_url('sok'), 'lang' => cms_lang(), 'telefon' => (string)dr_get('contact.phone'), 'tel' => dr_tel((string)dr_get('contact.phone')),
          'texter' => array_intersect_key($sokT, array_flip(['rubrik', 'falt', 'stang', 'manga', 'platsTips', 'svar', 'sidor', 'visar', 'ingenText', 'alla', 'hittade', 'forslag']))]; ?>
      <a class="sidsok-knapp" href="<?= h(dr_url('sok')) ?>" aria-label="<?= h($sokT['knapp']) ?>" data-sok="<?= h(json_encode($sokC, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></a>
      <?php endif; ?>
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
