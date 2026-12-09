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

// Vad som finns i varje servicehus och vad som kan ha hänt med varje sak står i cms/site/service.json (utrustning,
// problem), samma som serviceappen (modulen service) använder. Gästen får bara välja det som finns där, plus "Annat".
// Platser som saknas där (stuga, campingplats, annan plats) och saker utan egen lista visar alla val.
// Ändra där om utrustningen ändras. Östra 3 (Andreas 2026-12-04): duschar och familjedusch; munstyckena går ofta sönder.
$dr_service = json_decode((string)@file_get_contents(__DIR__ . '/cms/site/service.json'), true) ?: [];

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
<?php // Kort beskrivning för länkförhandsvisningar (introt på sidan är 171 tecken; sidan syns inte i Google).
dr_head('', '', $title, 'Något trasigt, slut eller inte städat i servicehuset, stugan eller på platsen? Berätta, så åtgärdar vi det.'); ?>
</head>
<body>
<?php require __DIR__ . '/includes/partials/header.php'; ?>
<main id="innehall">
  <div class="wrap page-head" style="padding-bottom:8px">
    <p class="crumbs"><a href="<?= h(cms_url('')) ?>"><?= dr_t('ui.home') ?></a> / <a href="<?= h(cms_url('kontakt')) ?>"><?= dr_t('pages.kontakt.title') ?></a> / <span><?= h($title) ?></span></p>
    <div class="fel-sprak" role="group" aria-label="Språk / Language / Sprache" hidden>
      <button type="button" data-l="sv" lang="sv">Svenska</button><button type="button" data-l="en" lang="en">English</button><button type="button" data-l="de" lang="de">Deutsch</button>
    </div>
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
    <p class="fel-akut"><a href="<?= h(dr_tel((string)dr_get('contact.phone'))) ?>"><span>Akut? Ring receptionen</span> <span class="num"><?= dr_t('contact.phone') ?></span></a></p>
    <script type="application/json" id="felData"><?= json_encode([
      'utrustning' => (object)($dr_service['utrustning'] ?? []),
      'problem' => (object)($dr_service['problem'] ?? []),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script type="application/json" id="felSprak"><?= json_encode(require __DIR__ . '/includes/felanmalan-sprak.php', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script>
    // Gästens språk: ?lang=, sedan senaste valet, sedan mobilens språk. Svenska, norska och danska visar svenska,
    // tyska visar tyska, allt annat engelska. Bara texterna översätts; värdena som skickas in är alltid svenska.
    const felSprak = (() => {
      const T = JSON.parse(document.getElementById('felSprak').textContent);
      const pick = () => {
        const q = new URLSearchParams(location.search).get('lang');
        if (['sv', 'en', 'de'].includes(q)) return q;
        try { const s = localStorage.getItem('felLang'); if (['sv', 'en', 'de'].includes(s)) return s; } catch (e) {}
        if (['en', 'de'].includes(document.documentElement.lang)) return document.documentElement.lang;
        const n = ((navigator.languages || [navigator.language])[0] || 'sv').toLowerCase().slice(0, 2);
        return ['sv', 'nb', 'nn', 'no', 'da'].includes(n) ? 'sv' : n === 'de' ? 'de' : 'en';
      };
      let lang = pick();
      const orig = new WeakMap();   // textnod → svensk text, så att man kan byta tillbaka
      const tr = (sv) => lang === 'sv' ? sv : (T[lang][sv.trim()] !== undefined ? sv.replace(sv.trim(), T[lang][sv.trim()]) : sv);
      const apply = () => {
        const main = document.getElementById('innehall');
        const w = document.createTreeWalker(main, NodeFilter.SHOW_TEXT);
        for (let n; (n = w.nextNode());) {
          if (!n.nodeValue.trim()) continue;
          if (!orig.has(n)) orig.set(n, n.nodeValue);
          n.nodeValue = tr(orig.get(n));
        }
        for (const el of main.querySelectorAll('[placeholder]')) {
          el.dataset.sv ??= el.placeholder;
          el.placeholder = tr(el.dataset.sv);
        }
        document.documentElement.lang = lang;
        for (const b of document.querySelectorAll('.fel-sprak button')) b.setAttribute('aria-pressed', String(b.dataset.l === lang));
      };
      const box = document.querySelector('.fel-sprak');
      box.hidden = false;
      box.addEventListener('click', e => {
        const b = e.target.closest('button[data-l]'); if (!b) return;
        lang = b.dataset.l;
        try { localStorage.setItem('felLang', lang); } catch (err) {}
        apply();
      });
      apply();
      return { apply };
    })();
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
        felSprak.apply();   // de nya valen på rätt språk
      };
      plats.addEventListener('change', update);
      vad.addEventListener('change', update);
      update();
      const f = plats.closest('.field'), b = document.getElementById('felPlatsAndra');
      if (f && b) {
        f.hidden = true;
        b.addEventListener('click', () => { f.hidden = false; document.getElementById('felPlats').hidden = true; plats.focus(); });
      }

      // Stora rutor i stället för rullistorna Vad gäller det? och Vad har hänt? (skärm 4 i serviceappens design).
      // Rullistorna finns kvar, dolda, och det är de som skickas in; rutorna visar deras val och sätter värdet.
      const ikon = (d) => `<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
      const IKONER = {
        'Toalett': '<path d="M6 4h5v7H6zM4 11h16a6 6 0 0 1-6 6h-4a6 6 0 0 1-6-6zM9 17l-1 4h8l-1-4"/>',
        'Urinoar': '<path d="M7 3h10v9a5 5 0 0 1-10 0zM12 17v4M9 21h6"/>',
        'Dusch': '<path d="M5 21V8a4 4 0 0 1 8 0M10 8h6M12 12v1M15 12v1M18 12v1M12 16v1M15 16v1M18 16v1"/>',
        'Familjedusch': '<path d="M5 21V8a4 4 0 0 1 8 0M10 8h6M12 12v1M15 12v1M18 12v1M12 16v1M15 16v1M18 16v1"/>',
        'Handfat': '<path d="M3 11h18a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5zM12 11V5h4M10 16v5h4v-5"/>',
        'Bastu': '<path d="M4 20h16M6 20V10l6-5 6 5v10M9 14c1-1 1-2 0-3M12 14c1-1 1-2 0-3M15 14c1-1 1-2 0-3"/>',
        'Tvättmaskin': '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="13" r="4.5"/><path d="M8 6.5h.01M11 6.5h3"/>',
        'Torktumlare': '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="13" r="4.5"/><path d="M10 12c1.2-1 2.8 1 4 0M8 6.5h.01"/>',
        'Kök': '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10M16 3c-2 1-3 4-3 7h3v11"/>',
        'Diskrum': '<path d="M3 10h18v3a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6zM8 10V6M12 10V4M16 10V6"/>',
        'Diskmaskin': '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 8h16M8 13h8M8 17h8M8 5.5h.01"/>',
        'Ugn': '<rect x="3" y="4" width="18" height="16" rx="2"/><rect x="6" y="10" width="12" height="7" rx="1"/><path d="M7 7h.01M11 7h.01M15 7h.01"/>',
        'Latrin': '<path d="M8 3h8l-1 5H9zM6 8h12v10a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3zM10 13h4"/>',
        'Kortläsare': '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'El': '<path d="M13 2 5 13h6l-1 9 8-11h-6z"/>',
        'Vatten eller avlopp': '<path d="M12 3c3 4 6 7.5 6 11a6 6 0 0 1-12 0c0-3.5 3-7 6-11z"/>',
        'Värme eller kyla': '<path d="M12 14V4a2 2 0 0 0-4 0v10a4 4 0 1 0 4 0zM16 6h4M16 10h4"/>',
        'Wifi': '<path d="M5 12a10 10 0 0 1 14 0M8.5 15.5a5 5 0 0 1 7 0M12 19h.01M2 8.5a15 15 0 0 1 20 0"/>',
        'Annat': '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6M12 17h.01"/>',
        'Toalettpapper slut': '<circle cx="9" cy="9" r="5"/><circle cx="9" cy="9" r="1.5"/><path d="M14 9h6v11H9v-6"/>',
        'Hushållspapper slut': '<circle cx="9" cy="9" r="5"/><circle cx="9" cy="9" r="1.5"/><path d="M14 9h6v11H9v-6"/>',
        'Behöver städas': '<path d="M14 3 8 13M5 13h10l2 8H3zM8 17v4M12 17v4"/>',
        'Inget varmvatten': '<path d="M12 3c3 4 6 7.5 6 11a6 6 0 0 1-12 0c0-3.5 3-7 6-11zM4 4l16 16"/>',
        'Inget vatten': '<path d="M12 3c3 4 6 7.5 6 11a6 6 0 0 1-12 0c0-3.5 3-7 6-11zM4 4l16 16"/>',
        'Munstycket är trasigt': '<path d="M5 21V8a4 4 0 0 1 8 0M10 8h6M13 13l5 5M18 13l-5 5"/>',
        'Kortläsarens lampa är svart': '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="16" cy="12" r="2" fill="currentColor"/><path d="M7 12h4"/>',
        'Luckan går inte att öppna': '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'Fungerar inte': '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        'Något är trasigt': '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
      };
      const rutor = (sel, vad) => {
        const falt = sel.closest('.field');
        const box = document.createElement('div');
        box.className = 'fel-rutor';
        box.setAttribute('role', 'group');
        box.setAttribute('aria-labelledby', sel.id + '-rubrik');
        const lbl = falt.querySelector('label[for="' + sel.id + '"]');
        if (lbl) lbl.id = sel.id + '-rubrik';
        const msg = document.createElement('p');
        msg.className = 'fel-saknas';
        msg.setAttribute('role', 'alert');
        msg.hidden = true;
        msg.textContent = vad;
        sel.after(box, msg);
        sel.classList.add('fel-dold');
        const rita = () => {
          box.innerHTML = [...sel.options].filter((o) => o.value).map((o) =>
            `<button type="button" data-v="${o.value.replace(/"/g, '&quot;')}" aria-pressed="${o.value === sel.value}">${ikon(IKONER[o.value] || IKONER['Annat'])}<span>${o.value.replace(/&/g, '&amp;').replace(/</g, '&lt;')}</span></button>`).join('');
          if (sel.value) msg.hidden = true;
        };
        box.addEventListener('click', (e) => {
          const k = e.target.closest('button[data-v]');
          if (!k) return;
          sel.value = k.dataset.v;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
        });
        sel.addEventListener('invalid', (e) => { e.preventDefault(); msg.hidden = false; felSprak.apply(); box.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
        return { rita, falt };
      };
      const rVad = rutor(vad, 'Välj vad det gäller.'), rProb = rutor(prob, 'Välj vad som har hänt.');
      const ritaRutor = () => {
        rVad.rita();
        rProb.rita();
        rProb.falt.hidden = !vad.value;   // Vad har hänt? visas när man har valt vad det gäller
        felSprak.apply();
      };
      plats.addEventListener('change', ritaRutor);
      vad.addEventListener('change', () => { ritaRutor(); if (vad.value) rProb.falt.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); });
      prob.addEventListener('change', ritaRutor);
      ritaRutor();

      // Fotot: en streckad knapp med en liten förhandsbild i stället för webbläsarens filfält.
      const bild = document.getElementById('f-felanmalan-bild');
      if (bild) {
        const knapp = document.createElement('label');
        knapp.htmlFor = bild.id;
        knapp.className = 'fel-foto';
        knapp.innerHTML = '<img alt="" hidden><span>+ Lägg till foto</span>';
        bild.classList.add('fel-dold-fil');
        bild.after(knapp);
        bild.addEventListener('change', () => {
          const img = knapp.querySelector('img'), f = bild.files[0];
          if (img.src) URL.revokeObjectURL(img.src);
          img.hidden = !f;
          if (f) img.src = URL.createObjectURL(f);
          knapp.querySelector('span').textContent = f ? 'Byt foto' : '+ Lägg till foto';
          felSprak.apply();
        });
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
