<?php
// Läs också längst ned på sidan (includes/relaterat.php säger vilka länkar). Från footer.php, före sidfoten.
require_once __DIR__ . '/../relaterat.php';
[$relLankar, $relTillbaka, $relRubrik] = dr_relaterat((string)($current ?? cms_page()));
if ($relLankar): ?>
<nav class="relaterat" aria-labelledby="relaterat-rubrik">
  <div class="wrap">
    <h2 id="relaterat-rubrik" class="eyebrow"><?= h($relRubrik) ?></h2>
    <ul class="relaterat-lista">
      <?php foreach ($relLankar as [$href, $text]): ?>
      <li><a href="<?= h($href) ?>"><?= h($text) ?> <span class="pil" aria-hidden="true">→</span></a></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($relTillbaka): ?><p class="relaterat-tillbaka"><a href="<?= h($relTillbaka[0]) ?>">← <?= h($relTillbaka[1]) ?></a></p><?php endif; ?>
  </div>
</nav>
<?php endif;
