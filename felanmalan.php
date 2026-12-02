<?php
// Felanmälan (formuläret "felanmalan", modulen formular). Gästerna kommer hit via QR-koderna i servicehusen:
// dragso.se/FV2 → /felanmalan?plats=v2 (reglerna i .htaccess). Platsen och vad det gäller fylls i från adressen.
// Ersätter de 14 felanmälningsformulären i gamla WordPress (ett per servicehus, dusch, tvättmaskin osv).
// Syns inte i Google eller sitemap (DR_HIDDEN_PAGES). Formuläret finns bara på svenska.
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/cms/modules/formular/render.php';

// Koderna i QR-länkarna → valen i formuläret.
const DR_FEL_PLATS = [
  'o1' => 'Östra servicehuset nr 1 (gamla)', 'o2' => 'Östra servicehuset nr 2', 'o3' => 'Östra servicehuset nr 3', 'o4' => 'Östra servicehuset nr 4',
  'c1' => 'Centrala servicehuset FC1', 'c2' => 'Centrala servicehuset FC2',
  'v1' => 'Västra servicehuset nr 1', 'v2' => 'Västra servicehuset nr 2', 'v3' => 'Västra servicehuset nr 3', 'v4' => 'Västra servicehuset nr 4',
];
const DR_FEL_VAD = ['dusch' => 'Dusch', 'tvatt' => 'Tvättmaskin', 'tork' => 'Torktumlare', 'toalett' => 'Toalett'];

// Vad som finns i varje servicehus (från de gamla formulären, ett per hus). Gästen får bara välja det som finns där,
// plus "Annat". Hus som saknas här (och stuga, campingplats, annan plats) visar alla val. Ändra här om utrustningen ändras.
const DR_FEL_UTRUSTNING = [
  'o1' => ['Toalett', 'Dusch', 'Handfat', 'Bastu'],
  'o2' => ['Toalett', 'Dusch', 'Tvättmaskin', 'Torktumlare', 'Diskrum', 'Kök'],
  'o4' => ['Toalett', 'Urinoar'],
  'c1' => ['Toalett', 'Dusch'],
  'c2' => ['Kök', 'Diskmaskin', 'Ugn'],
  'v1' => ['Toalett', 'Dusch'],
  'v2' => ['Toalett', 'Dusch', 'Tvättmaskin', 'Torktumlare'],
  'v3' => ['Toalett', 'Tvättmaskin', 'Torktumlare'],
  'v4' => ['Kök', 'Diskmaskin', 'Ugn', 'Latrin'],
];
// Vad som kan ha hänt med varje sak (också från de gamla formulären). Det som saknas här får alla val.
const DR_FEL_PROBLEM = [
  'Toalett' => ['Toalettpapper slut', 'Behöver städas', 'Något är trasigt'],
  'Urinoar' => ['Behöver städas', 'Något är trasigt'],
  'Dusch' => ['Inget varmvatten', 'Kortläsarens lampa är svart', 'Behöver städas', 'Något är trasigt'],
  'Handfat' => ['Inget vatten', 'Behöver städas', 'Något är trasigt'],
  'Bastu' => ['Fungerar inte', 'Behöver städas', 'Något är trasigt'],
  'Tvättmaskin' => ['Kortläsarens lampa är svart', 'Luckan går inte att öppna', 'Behöver städas', 'Något är trasigt'],
  'Torktumlare' => ['Kortläsarens lampa är svart', 'Behöver städas', 'Något är trasigt'],
  'Kök' => ['Hushållspapper slut', 'Behöver städas', 'Något är trasigt'],
  'Diskrum' => ['Hushållspapper slut', 'Behöver städas', 'Något är trasigt'],
  'Diskmaskin' => ['Fungerar inte', 'Något är trasigt'],
  'Ugn' => ['Fungerar inte', 'Något är trasigt'],
  'Latrin' => ['Behöver städas', 'Något är trasigt'],
  'Kortläsare' => ['Kortläsarens lampa är svart', 'Fungerar inte'],
];

$values = [];
if (isset(DR_FEL_PLATS[$_GET['plats'] ?? ''])) $values['plats'] = DR_FEL_PLATS[$_GET['plats']];
if (isset(DR_FEL_VAD[$_GET['vad'] ?? ''])) $values['vad'] = DR_FEL_VAD[$_GET['vad']];
$opt = ['button_class' => 'btn btn-boka', 'cms_path' => '/cms/', 'values' => $values];
cms_forms_handle($opt);
$form = form_get('felanmalan');
$title = $form['title'] ?? 'Felanmälan';
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head('', '', $title, (string)($form['intro'] ?? '')); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head" style="padding-bottom:8px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <a href="<?= h(cms_url('kontakt')) ?>"><?= dr_t('pages.kontakt.title') ?></a> / <?= h($title) ?></p>
    <h1><?= h($title) ?></h1>
    <?php if ($form && $form['intro'] !== ''): ?><p class="lead"><?= nl2br(h($form['intro'])) ?> <a class="num" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('contact.phone') ?></a></p><?php endif; ?>
  </div>
  <div class="wrap form-wrap felanmalan" style="padding-bottom:72px">
    <?php if ($form && $form['active']): ?>
    <?php if (isset($values['plats'])): // Från QR-koden: platsen är redan rätt, så den visas som fakta och inte som ett val. ?>
    <div class="fel-plats" id="felPlats">
      <p><span class="eyebrow">Du står vid</span><b><?= h($values['plats']) ?></b></p>
      <button type="button" class="link-btn" id="felPlatsAndra">Fel plats? Ändra</button>
    </div>
    <?php else: ?>
    <p class="fel-tips">Står du i ett servicehus? Skanna QR-koden på väggen, så fylls rätt servicehus i åt dig.</p>
    <?php endif; ?>
    <?= cms_form_html('felanmalan', $opt) ?>
    <script type="application/json" id="felData"><?= json_encode([
      'utrustning' => array_combine(array_map(fn($k) => DR_FEL_PLATS[$k], array_keys(DR_FEL_UTRUSTNING)), array_values(DR_FEL_UTRUSTNING)),
      'problem' => DR_FEL_PROBLEM,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script>
    (() => {
      const plats = document.getElementById('f-felanmalan-plats'), vad = document.getElementById('f-felanmalan-vad'), prob = document.getElementById('f-felanmalan-problem');
      if (!plats || !vad || !prob) return;
      const data = JSON.parse(document.getElementById('felData').textContent);
      // Bara de val som passar: servicehusets utrustning, och vad som kan ha hänt med just den saken. Listan byggs om
      // (dolda <option> fungerar inte i Safari). "Annat" finns alltid kvar.
      const all = s => [...s.options].filter(o => o.value).map(o => o.value);
      const allVad = all(vad), allProb = all(prob);
      const fill = (sel, list) => {
        const cur = sel.value;
        while (sel.options.length > 1) sel.remove(1);
        for (const v of list) sel.add(new Option(v, v, false, v === cur));
        if (!list.includes(cur)) sel.value = '';
      };
      const update = () => {
        const u = data.utrustning[plats.value];
        fill(vad, u ? [...u, 'Annat'] : allVad);
        const p = data.problem[vad.value];
        fill(prob, p ? [...p, 'Annat'] : allProb);
      };
      plats.addEventListener('change', update);
      vad.addEventListener('change', update);
      update();
      const f = plats.closest('.field'), b = document.getElementById('felPlatsAndra');
      if (f && b) {
        f.hidden = true;
        b.addEventListener('click', () => { f.hidden = false; document.getElementById('felPlats').hidden = true; plats.focus(); });
      }
    })();
    </script>
    <?php else: ?>
    <p class="lead">Ring receptionen på <a class="num" href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><?= dr_t('contact.phone') ?></a> eller mejla <a href="mailto:<?= dr_t('contact.email') ?>"><?= dr_t('contact.email') ?></a>.</p>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
