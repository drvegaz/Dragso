<?php
// Vanliga frågor (/vanliga-fragor, ny i ombyggnaden, PLAN-ombyggnad.md fas 2; förslaget Fragor/FragorMobil).
// Sök, ämnen och frågorna (details, fungerar utan skript). Frågan vars sida är omradeskarta får platssökningen i svaret och
// frågan vars sida är skargardstrafiken båttiderna från På plats (2026-12-04; förut två stora rutor mellan sökningen och frågorna).
// Innehållet i pages.vanliga-fragor (tools/arkiv/ombyggnad-sidor-in.php); Andreas frågor (19 st) lades till sist 2026-12-04
// (tools/arkiv/fragor-andreas-in.php). Två av hans fanns redan (in- och utcheckning, lakan och handduk).
// Frågeblocken (avsnitt "Vanliga frågor") på alla sidor samlas också här, under sitt ämne, med länk till sidan. Skript: assets/js/fragor.js (sök och ämnen).
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$p = 'pages.vanliga-fragor';
$finns = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$amnen = (array)dr_get("$p.topics");
// Frågorna: sidans egna (pages.vanliga-fragor.items) och frågeblocken på alla andra sidor (avsnitt med type fragor,
// cms-core 1.27). En fråga utan ämne, eller med ett ämne som inte finns här, hamnar under det sista ämnet.
// [sökväg till frågan, sidan den kommer från, ämne]
$amnesId = array_map(fn($a) => (string)$a['id'], $amnen);
$fragor = [];
foreach ((array)dr_get("$p.items") as $i => $f) $fragor[] = ["$p.items.$i", (string)($f['page'] ?? ''), (string)($f['topic'] ?? '')];
foreach ((array)dr_get('pages') as $namn => $sidan) {
  if ($namn === 'vanliga-fragor' || !is_array($sidan) || !in_array((string)$namn, dr_pages(), true)) continue;
  foreach (dr_avsnitt((array)($sidan['sections'] ?? [])) as $si => $b) if (($b['type'] ?? '') === 'fragor')
    foreach ((array)($b['items'] ?? []) as $fi => $f) $fragor[] = ["pages.$namn.sections.$si.items.$fi", (string)$namn, (string)($f['topic'] ?? '')];
  // De egna sidorna (Camping, På plats …) har frågorna i pages.<sida>.faq (includes/partials/fragor.php, 2026-12-05).
  foreach ((array)($sidan['faq']['items'] ?? []) as $fi => $f) $fragor[] = ["pages.$namn.faq.items.$fi", (string)$namn, (string)($f['topic'] ?? '')];
}
$fragor = array_map(fn($x) => in_array($x[2], $amnesId, true) ? $x : [$x[0], $x[1], (string)end($amnesId)], $fragor);
$bat = (array)dr_get('pages.pa-plats.boat');
require_once __DIR__ . '/includes/batar.php';   // båttiderna ur tidtabellerna (Mer → Tidtabeller)
$batNu = bat_idag(date('Y-m-d'));
?><!doctype html>
<html lang="<?= h(cms_lang()) ?>">
<head>
<?php dr_head("$p.title", "$p.summary", null, null, "$p.seoTitle"); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall" class="fragor-sida">
  <section class="fragor-topp">
    <div class="wrap">
      <div>
        <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a><?php if ($finns('pa-plats')): ?> / <a href="<?= h(dr_url('pa-plats')) ?>"><?= dr_crumb_name('pa-plats') ?></a><?php endif; ?> / <?= dr_t("$p.title") ?></p>
        <?= dr_text("$p.title", 'h1') ?>
        <?= dr_text("$p.lead", 'p', ' class="lead"') ?>
      </div>
      <div class="fragor-sok" hidden>
        <?= dr_text("$p.search.label", 'label', ' for="sok"') ?>
        <input id="sok" type="search" autocomplete="off" placeholder="<?= h(dr_t("$p.search.note")) ?>">
      </div>
    </div>
  </section>

  <div class="wrap fragor-innehall">
    <div class="fragor-lista">
      <nav class="amnen" aria-label="<?= h(dr_t("$p.title")) ?>" hidden>
        <button type="button" class="chip" aria-pressed="true" data-amne=""><?= dr_t("$p.label") ?></button>
        <?php foreach ($amnen as $a): ?>
        <button type="button" class="chip" aria-pressed="false" data-amne="<?= h((string)$a['id']) ?>"><?= h(dr_t("$p.topics." . array_search($a, $amnen, true) . '.title')) ?></button>
        <?php endforeach; ?>
      </nav>
      <div>
        <?php foreach ($amnen as $ai => $a): $id = (string)$a['id']; ?>
        <section class="amne" data-amne="<?= h($id) ?>" aria-labelledby="amne-<?= h($id) ?>">
          <?= dr_text("$p.topics.$ai.title", 'h2', ' id="amne-' . h($id) . '"') ?>
          <?php foreach ($fragor as [$f_, $page, $topic]): if ($topic !== $id) continue; ?>
          <details class="fallbar fraga" id="<?= h(dr_fraga_id((string)(dr_get("$f_.q") ?? ''))) ?>">
            <?= dr_text("$f_.q", 'summary') ?>
            <div class="innehall">
              <?= dr_text("$f_.a", 'p') ?>
              <?php if (str_starts_with($f_, "$p.items.") && $page === 'omradeskarta' && !($platsGjord ?? false)): $platsGjord = true; ?>
              <form class="steg-sok" action="<?= h(dr_url('omradeskarta')) ?>" method="get">
                <?= dr_text("$p.place.label", 'label', ' for="plats"') ?>
                <input id="plats" name="plats" type="text" inputmode="numeric" autocomplete="off" placeholder="612" required>
                <button class="btn btn-boka" type="submit"<?= dr_attr("$p.place.sub") ?>><?= dr_t("$p.place.sub") ?></button>
              </form>
              <?php elseif (str_starts_with($f_, "$p.items.") && $page === 'skargardstrafiken' && !($batGjord ?? false)): $batGjord = true; ?>
              <div class="fraga-bat">
                <?php if ($batNu): ?>
                <?= dr_text('pages.pa-plats.boat.eyebrow', 'p', ' class="eyebrow"') ?>
                <dl>
                  <?php foreach ([0, 1] as $r): ?>
                  <div><?= dr_text("pages.pa-plats.boat.rows.$r.0", 'dt') ?><dd data-cms-module="tidtabeller"><?php foreach (bat_avgangar($r, date('Y-m-d')) as $m): ?><span><?= bat_hhmm($m) ?></span><?php endforeach; ?></dd></div>
                  <?php endforeach; ?>
                </dl>
                <?= dr_text('pages.pa-plats.boat.text', 'p') ?>
                <?php else: ?>
                <?= dr_text('pages.pa-plats.boat.offText', 'p') ?>
                <?php endif; ?>
              </div>
              <?php endif; ?>
              <?php if ($finns($page)): ?><p><a href="<?= h(dr_url($page)) ?>"><?= dr_t("$p.note") ?> <?= dr_crumb_name($page) ?> →</a></p><?php endif; ?>
            </div>
          </details>
          <?php endforeach; ?>
        </section>
        <?php endforeach; ?>
        <div class="fragor-tomt" hidden>
          <?= dr_text("$p.search.text", 'p') ?>
          <button type="button" class="btn btn-ljus"<?= dr_attr("$p.search.sub") ?>><?= dr_t("$p.search.sub") ?></button>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/partials/footer.php'; ?>
<script src="<?= h(dr_asset('/assets/js/fragor.js')) ?>" defer></script>
</body>
</html>
