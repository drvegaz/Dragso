<?php
// Ett avsnitt (block, cms-core-modulen block) av vilken sort som helst. Används av textsidorna (includes/textsida.php)
// och mallsidorna (includes/mall.php). In: $s (avsnittet), $s_ (sökvägen till det), $i (index), $edit (redigeringsläget).
// Valfritt: $secIdx (bildvisarens index för avsnittens bilder), $skipDup (tar bort en första rad som upprepar rubriken).
// Sorterna och fälten: se cms/modules/block/module.php. Listorna i ett avsnitt märks med data-cms-rows / data-cms-row i
// redigeringsläget, så att Andreas kan lägga till, flytta och ta bort rader (cms-core 1.27).
$typ = $s['type'] ?? 'text';
$rows = fn(string $key) => $edit ? ' data-cms-rows="' . h("$s_.$key") . '"' : '';
$row = fn(int $j) => $edit ? " data-cms-row=\"$j\"" : '';
$finnsSida = fn(string $page) => $page !== '' && in_array($page, dr_pages(), true);
$rubrik = ($s['title'] ?? '') !== '' || ($edit && $typ !== 'fallbar');
?>
<section class="avsnitt avsnitt-<?= h($typ) ?><?= isset($secIdx[$i]) ? ' sida-avsnitt-bild' : '' ?>"<?= $edit ? " data-cms-block=\"$i\"" : '' ?><?= ($s['id'] ?? '') !== '' ? ' id="a-' . h((string)$s['id']) . '"' : '' ?>>
  <?php if ($typ === 'fallbar'): ?>
  <details class="fallbar"<?= $edit ? ' open' : '' ?>>
    <?= dr_text("$s_.title", 'summary') ?>
    <div class="innehall prose"<?= dr_attr("$s_.body", true) ?> data-cms-links><?= dr_body_html((string)($s['body'] ?? '')) ?></div>
  </details>
  <?php else: ?>
  <?php if ($rubrik && ($s['title'] ?? '') !== ''): ?><?= dr_text("$s_.title", 'h2') ?><?php elseif ($edit): ?><?= dr_text("$s_.title", 'h2', ' class="tom-rubrik"') ?><?php endif; ?>

  <?php if ($typ === 'knappar'): ?>
  <div class="knapp-rad"<?= $edit ? ' data-cms-buttons="' . h("$s_.links") . '"' : '' ?>>
    <?php foreach ((array)($s['links'] ?? []) as $j => $l): $mal = dr_text_href((string)($l['href'] ?? '')); if (!$mal && !$edit) continue; ?>
    <a class="btn <?= $j === 0 ? 'btn-boka' : 'btn-ghost' ?>" href="<?= h($mal[0] ?? '#') ?>"<?= !empty($mal[1]) ? ' target="_blank" rel="noopener"' : '' ?><?= $edit ? " data-cms-button=\"$j\"" : '' ?>><?= dr_t("$s_.links.$j.label") ?></a>
    <?php endforeach; ?>
  </div>

  <?php elseif ($typ === 'oppettider'): ?>
  <div class="avsnitt-tider"><?php $hoursUtanKontakt = true; $hoursVilka = ($s['grupp'] ?? '') !== '' ? $s['grupp'] : 'alla'; $hoursUtanGruppnamn = $hoursVilka !== 'alla' && ($s['title'] ?? '') !== ''; require __DIR__ . '/hours.php'; ?></div>

  <?php elseif ($typ === 'faktarad'): ?>
  <dl class="faktarad"<?= $rows('rows') ?>>
    <?php foreach ((array)($s['rows'] ?? []) as $j => $r): ?>
    <div<?= $row($j) ?>><?= dr_text("$s_.rows.$j.0", 'dt') ?><?= dr_text("$s_.rows.$j.1", 'dd') ?></div>
    <?php endforeach; ?>
  </dl>

  <?php elseif ($typ === 'snabbfakta'): ?>
  <ul class="snabbsiffror"<?= $rows('items') ?>>
    <?php foreach ((array)($s['items'] ?? []) as $j => $r): ?>
    <li<?= $row($j) ?>><?= dr_text("$s_.items.$j.value", 'b') ?><?php if (($r['text'] ?? '') !== '' || $edit): ?><?= dr_text("$s_.items.$j.text") ?><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>

  <?php elseif ($typ === 'bockar'): ?>
  <ul class="checks"<?= $rows('list') ?>>
    <?php foreach ((array)($s['list'] ?? []) as $j => $r): ?>
    <li<?= $row($j) ?><?= dr_attr("$s_.list.$j") ?>><?= dr_t("$s_.list.$j") ?></li>
    <?php endforeach; ?>
  </ul>

  <?php elseif ($typ === 'pris'): ?>
  <table class="pristabell">
    <tbody<?= $rows('rows') ?>>
      <?php foreach ((array)($s['rows'] ?? []) as $j => $r): ?>
      <tr<?= $row($j) ?>><?= dr_text("$s_.rows.$j.0", 'th', ' scope="row"') ?><?= dr_text("$s_.rows.$j.1", 'td') ?></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (($s['note'] ?? '') !== '' || $edit): ?><?= dr_text("$s_.note", 'p', ' class="pris-not"', true) ?><?php endif; ?>

  <?php elseif ($typ === 'galleri'): ?>
  <div class="galleri"<?= $edit ? ' data-cms-gallery="' . h("$s_.images") . '"' : '' ?>>
    <?php foreach ((array)($s['images'] ?? []) as $j => $g): if (($g['image'] ?? '') === '') continue; ?>
    <?= dr_img("$s_.images.$j.image", '', true, '(max-width: 700px) 50vw, 300px') ?>
    <?php endforeach; ?>
  </div>

  <?php elseif ($typ === 'kort'): ?>
  <div class="kort-lista"<?= $rows('pages') ?>>
    <?php $usedKort = []; foreach ((array)($s['pages'] ?? []) as $j => $page): $page = (string)$page; if (!$finnsSida($page) && !$edit) continue;
      $bild = dr_page_image_path($page, $usedKort); if ($bild) $usedKort[] = dr_img_key((string)dr_get($bild));
      $pris = dr_kortpris($page); ?>
    <a class="kort" href="<?= h(dr_url($page)) ?>"<?= $row($j) ?>>
      <?php if ($bild): ?><?= dr_img($bild, '', true, '(max-width: 700px) 100vw, 300px') ?><?php endif; ?>
      <span class="rad"><b><?= dr_crumb_name($page) ?></b><?php if ($pris > 0): ?><span class="pris"><?= dr_price($pris, "pages.$page.price") ?></span><?php endif; ?></span>
      <?php if ((string)(dr_get("pages.$page.summary") ?? '') !== ''): ?><span class="kort-text"><?= h(mb_strimwidth(html_entity_decode(dr_t("pages.$page.summary"), ENT_QUOTES), 0, 120, '…')) ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>

  <?php elseif ($typ === 'fragor'): ?>
  <div class="fragor-block"<?= $rows('items') ?>>
    <?php foreach ((array)($s['items'] ?? []) as $j => $f): ?>
    <details class="fallbar fraga" id="<?= h(dr_fraga_id((string)(dr_get("$s_.items.$j.q") ?? ''))) ?>"<?= $row($j) ?><?= $edit ? ' open' : '' ?>>
      <?= dr_text("$s_.items.$j.q", 'summary') ?>
      <div class="innehall"><?= dr_text("$s_.items.$j.a", 'p', '', true) ?></div>
    </details>
    <?php endforeach; ?>
  </div>

  <?php elseif ($typ === 'formular'): ?>
  <?php if (function_exists('cms_form_html')): ?><?= cms_form_html((string)($s['form'] ?? ''), ['button_class' => 'btn btn-boka']) ?><?php endif; ?>

  <?php elseif ($typ === 'datum'): ?>
  <?php foreach ((array)(dr_hogtider_site()['hogtider'] ?? []) as $h) if (is_array($h) && ($h['id'] ?? '') === ($s['hogtid'] ?? '')) {
    $nu = hogtid_galler($h, date('Y-m-d'));
    $per = $nu ? null : hogtid_nasta($h, date('Y-m-d'));
    if (!$per) { $y = (int)date('Y'); foreach ([$y - 1, $y] as $yy) { $pp = hogtid_period($h, $yy); if (date('Y-m-d') >= $pp[0] && date('Y-m-d') <= $pp[1]) $per = $pp; } }
    if (!$per) break;
    $man = dr_hours_sprak()['man'];
    $d = fn(string $x) => (int)substr($x, 8, 2) . (cms_lang() === 'de' ? '. ' : ' ') . $man[(int)substr($x, 5, 2) - 1];
    echo '<p class="datum-rad"><b>' . h($d($per[0]) . ' – ' . $d($per[1]) . ' ' . substr($per[1], 0, 4)) . '</b></p>';
  } ?>

  <?php else: ?>
  <?php if (isset($secIdx[$i])): ?>
  <button type="button" class="sida-bild" data-bild="<?= $secIdx[$i] ?>"><?= dr_img("$s_.image", '', true, '(max-width: 920px) 100vw, 1000px') ?></button>
  <?php elseif ($typ === 'bild' && ($s['image'] ?? '') !== ''): ?>
  <?= dr_img("$s_.image", ' class="avsnitt-bild"', true, '(max-width: 920px) 100vw, 1000px') ?>
  <?php endif; ?>
  <?php if (($s['body'] ?? '') !== '' || $edit): ?>
  <div class="prose"<?= dr_attr("$s_.body", true) ?> data-cms-links><?= dr_body_html(isset($skipDup) && $i === 0 ? $skipDup((string)($s['body'] ?? '')) : (string)($s['body'] ?? '')) ?></div>
  <?php endif; ?>
  <?php endif; ?>
  <?php endif; ?>
</section>
