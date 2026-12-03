<?php
// Avsnittet "Mer om …" längst ner på en huvudsida: text från gamla sajten som inte ryms i den nya designen men ger
// besök från Google (2026-12-02). Innehållet i <$p>.more: title, sections [{ title, body, image?, imageAlt? }],
// links [{ label, href }].
// Texten skrivs som på de flyttade sidorna (tom rad = stycke, "• " = lista, " | " = tabell, {telefon} = numret).
// Saknas more syns inget.
$m = "$p.more";
$mer = (array)dr_get($m);
if (empty($mer['sections'])) return;
?>
<section class="mer" aria-labelledby="mer-rubrik">
  <div class="wrap">
    <?= dr_text("$m.title", 'h2', ' id="mer-rubrik"') ?>
    <div class="mer-grid<?= count($mer['sections']) <= 2 ? ' fa-' . count($mer['sections']) : '' ?>">
      <?php foreach ($mer['sections'] as $i => $s): $s_ = "$m.sections.$i"; ?>
      <article id="mer-<?= (int)$i ?>">
        <?php if (($s['image'] ?? '') !== ''): ?><?= dr_img("$s_.image", ' class="mer-bild"', true, '(max-width: 700px) 100vw, 420px') ?><?php endif; ?>
        <?php if (($s['title'] ?? '') !== ''): ?><?= dr_text("$s_.title", 'h3') ?><?php endif; ?>
        <div class="prose"<?= dr_attr("$s_.body", true) ?> data-cms-links><?= dr_fill(dr_body_html((string)($s['body'] ?? ''))) ?></div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($mer['links'])): ?>
    <ul class="sida-lankar">
      <?php foreach ($mer['links'] as $i => $l): [$href, $ext] = dr_link_href((string)($l['href'] ?? '')); ?>
      <li><a href="<?= h($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?><?= dr_attr("$m.links.$i.label") ?>><?= dr_t("$m.links.$i.label") ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>
