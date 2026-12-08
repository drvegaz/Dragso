<?php
// Frågor på en egen sida (Camping, På plats, Hitta hit, Bo hos oss, 2026-12-05): pages.<sida>.faq = { title, items [{ q, a, topic }] }.
// Samma utseende som frågeblocket på textsidorna (type fragor i includes/partials/block.php), och Vanliga frågor samlar dem.
//   $fragorPath = "pages.camping.faq"; require __DIR__ . '/includes/partials/fragor.php';
$fq = (array)dr_get($fragorPath);
if (empty($fq['items'])) return;
$fqEdit = isset($_GET['edit']);
?>
<section class="wrap sida-fragor" id="fragor" aria-labelledby="fragor-rubrik">
  <?= dr_text("$fragorPath.title", 'h2', ' id="fragor-rubrik"') ?>
  <div class="fragor-block">
    <?php foreach ($fq['items'] as $j => $_): ?>
    <details class="fallbar fraga" id="<?= h(dr_fraga_id((string)($_['q'] ?? ''))) ?>"<?= $fqEdit ? ' open' : '' ?>>
      <?= dr_text("$fragorPath.items.$j.q", 'summary') ?>
      <div class="innehall"><?= dr_text("$fragorPath.items.$j.a", 'p', '', true) ?></div>
    </details>
    <?php endforeach; ?>
  </div>
</section>
