<?php
// Sökrutan på sidan Boka (Mattias 2026-12-08, som Boka på På Hörnet): boendetyp, datum (från och till i ett fält,
// assets/js/datumval.js), vuxna och barn. Skickar till sidan Boka igen, som öppnar bokningen med sökningen gjord
// (?boende= blir poolType/poolid i dr_boka_boende()). Utan skript syns två vanliga datumfält.
$sprakSok = require __DIR__ . '/karta-sprak.php';
$K = $sprakSok[cms_lang()] ?? $sprakSok['en'];
$BS = [
  'sv' => ['rubrik' => 'Sök och boka', 'boende' => 'Boendetyp', 'alla' => 'Alla boenden', 'camping' => 'Camping', 'campingAlla' => 'Alla campingplatser',
    'lila' => 'Lila zon, sjötomter: husvagn, husbil, tält', 'lila-husbil' => 'Lila zon, sjötomter: husbil', 'bla' => 'Blå zon: husvagn, husbil, tält',
    'bla-husbil' => 'Blå zon: husbil, tält', 'gron' => 'Grön zon: husvagn, husbil, tält', 'talt' => 'Tältplats', 'liten-talt' => 'Liten tältplats utan bil, Orange zon',
    'stugor' => 'Stugor och rum', 'stugorAlla' => 'Alla stugor', 'sok' => 'Sök'],
  'en' => ['rubrik' => 'Search and book', 'boende' => 'Type of stay', 'alla' => 'All types', 'camping' => 'Camping', 'campingAlla' => 'All pitches',
    'lila' => 'Purple zone, waterfront: caravan, motorhome, tent', 'lila-husbil' => 'Purple zone, waterfront: motorhome', 'bla' => 'Blue zone: caravan, motorhome, tent',
    'bla-husbil' => 'Blue zone: motorhome, tent', 'gron' => 'Green zone: caravan, motorhome, tent', 'talt' => 'Tent pitch', 'liten-talt' => 'Small tent pitch without car, Orange zone',
    'stugor' => 'Cabins and rooms', 'stugorAlla' => 'All cabins', 'sok' => 'Search'],
  'de' => ['rubrik' => 'Suchen und buchen', 'boende' => 'Unterkunft', 'alla' => 'Alle Unterkünfte', 'camping' => 'Camping', 'campingAlla' => 'Alle Stellplätze',
    'lila' => 'Lila Zone, am Wasser: Wohnwagen, Wohnmobil, Zelt', 'lila-husbil' => 'Lila Zone, am Wasser: Wohnmobil', 'bla' => 'Blaue Zone: Wohnwagen, Wohnmobil, Zelt',
    'bla-husbil' => 'Blaue Zone: Wohnmobil, Zelt', 'gron' => 'Grüne Zone: Wohnwagen, Wohnmobil, Zelt', 'talt' => 'Zeltplatz', 'liten-talt' => 'Kleiner Zeltplatz ohne Auto, Orange Zone',
    'stugor' => 'Hütten und Zimmer', 'stugorAlla' => 'Alle Hütten', 'sok' => 'Suchen'],
];
$BS = $BS[cms_lang()] ?? $BS['en'];
$valt = is_string($_GET['boende'] ?? null) ? $_GET['boende'] : '';
$stugor = [];
foreach (DR_BOKA_BOENDE as $namn => [$typ]) if ($typ !== 0 && $namn !== 'stugor' && in_array($namn, dr_pages(), true)) $stugor[$namn] = dr_t("pages.$namn.title");
$opt = fn(string $v, string $text) => '<option value="' . h($v) . '"' . ($v === $valt ? ' selected' : '') . '>' . h($text) . '</option>';
?>
<form class="bo-sok boka-sok" action="<?= h(dr_url('boka')) ?>" method="get" aria-label="<?= h($BS['rubrik']) ?>">
  <label class="boka-sok-typ"><?= h($BS['boende']) ?><select name="boende">
    <?= $opt('', $BS['alla']) ?>
    <optgroup label="<?= h($BS['camping']) ?>">
      <?= $opt('camping', $BS['campingAlla']) ?><?php foreach (['lila', 'lila-husbil', 'bla', 'bla-husbil', 'gron', 'talt', 'liten-talt'] as $v) echo $opt($v, $BS[$v]); ?>
    </optgroup>
    <optgroup label="<?= h($BS['stugor']) ?>">
      <?= $opt('stugor', $BS['stugorAlla']) ?><?php foreach ($stugor as $v => $text) echo $opt($v, $text); ?>
    </optgroup>
  </select></label>
  <label><?= h($K['ankomst']) ?><input type="date" name="arrival" required></label>
  <label><?= h($K['avresa']) ?><input type="date" name="departure" required></label>
  <label><?= h($K['vuxna']) ?><select name="adults"><?php for ($i = 1; $i <= 8; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
  <label><?= h($K['barn']) ?><select name="children"><?php for ($i = 0; $i <= 8; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></label>
  <button class="btn btn-boka" type="submit" data-stat="Boka sök"><?= h($BS['sok']) ?></button>
</form>
<script src="<?= h(dr_asset('/assets/js/datumval.js')) ?>" defer></script>
