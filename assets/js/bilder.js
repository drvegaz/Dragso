// Stugornas bilder (includes/cabin.php): knappar och bildrutor med data-bild="<nr>" öppnar en bildvisare med alla
// bilder och planlösningen, och data-360="<visning>" en visning där man kan se sig runt i stugan. 360-visaren (Pannellum, assets/lib/pannellum/)
// laddas först när någon trycker på knappen. I redigeringsläget gör klick på bilderna ingenting (då byts bilden).
(() => {
  const dataEl = document.getElementById('bild-data');
  if (!dataEl || !window.HTMLDialogElement) return;
  const edit = /[?&]edit\b/.test(location.search);
  const { photos, tours, ui } = JSON.parse(dataEl.textContent);
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  // ---- Bildvisaren ----
  const dlg = document.createElement('dialog');
  dlg.className = 'bildvisare';
  dlg.setAttribute('aria-label', ui.title);
  dlg.innerHTML = `
    <button type="button" class="bv-stang" aria-label="${esc(ui.close)}">×</button>
    <button type="button" class="bv-prev" aria-label="${esc(ui.prev)}">‹</button>
    <figure><img alt=""><figcaption><span class="bv-text"></span><span class="bv-nr"></span></figcaption></figure>
    <button type="button" class="bv-next" aria-label="${esc(ui.next)}">›</button>
    <div class="bv-rad"></div>`;
  document.body.appendChild(dlg);
  const img = dlg.querySelector('img'), row = dlg.querySelector('.bv-rad');
  row.innerHTML = photos.map((p, i) => `<button type="button" data-i="${i}" aria-label="${esc(p.alt || i + 1)}"><img src="${esc(p.src)}" alt="" loading="lazy"></button>`).join('');
  let cur = 0;
  const show = (i) => {
    cur = (i + photos.length) % photos.length;
    const p = photos[cur];
    img.src = p.src; img.alt = p.alt || '';
    img.classList.toggle('plan', !!p.plan);
    dlg.querySelector('.bv-text').textContent = p.alt || '';
    dlg.querySelector('.bv-nr').textContent = `${cur + 1} / ${photos.length}`;
    row.querySelectorAll('button').forEach((b, j) => b.toggleAttribute('aria-current', j === cur));
    row.children[cur]?.scrollIntoView({ block: 'nearest', inline: 'center' });
    // Nästa bild i förväg, så att bläddringen går snabbt.
    new Image().src = photos[(cur + 1) % photos.length].src;
  };
  dlg.querySelector('.bv-prev').addEventListener('click', () => show(cur - 1));
  dlg.querySelector('.bv-next').addEventListener('click', () => show(cur + 1));
  dlg.querySelector('.bv-stang').addEventListener('click', () => dlg.close());
  row.addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) show(Number(b.dataset.i)); });
  dlg.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  let x0 = null;   // svep i mobilen
  img.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  img.addEventListener('touchend', (e) => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) show(cur + (dx < 0 ? 1 : -1)); x0 = null; });

  document.addEventListener('click', (e) => {
    if (e.target.closest('dialog')) return;
    const b = e.target.closest('[data-bild]'), v = e.target.closest('[data-360]');
    if (edit && e.target.closest('.bild-ruta, .cabin-hero img')) return;   // i redigeringsläget byts bilden i stället
    if (b) { show(Number(b.dataset.bild)); dlg.showModal(); }
    if (v) open360(Number(v.dataset['360']) || 0);
  });

  // ---- 360-visningen ----
  let dlg360 = null, viewer = null;
  const load = (tag, attrs) => new Promise((ok, fail) => { const el = Object.assign(document.createElement(tag), attrs); el.onload = ok; el.onerror = fail; document.head.appendChild(el); });
  const sceneId = (t, s) => `t${t}s${s}`;
  async function open360(start = 0) {
    if (!tours.length) return;
    start = Math.min(start, tours.length - 1);
    if (!dlg360) {
      dlg360 = document.createElement('dialog');
      dlg360.className = 'visning360';
      dlg360.setAttribute('aria-label', `${ui.tour} – ${ui.title}`);
      dlg360.innerHTML = `
        <div class="v360-head"><b>${esc(ui.title)}</b>
          ${tours.length > 1 ? `<div class="v360-teman" role="group">${tours.map((t, i) => `<button type="button" data-t="${i}">${esc(t.title)}</button>`).join('')}</div>` : ''}
          <button type="button" class="bv-stang" aria-label="${esc(ui.close)}">×</button></div>
        <div class="v360-vy"></div>
        <div class="v360-rum" role="group"></div>`;
      document.body.appendChild(dlg360);
      dlg360.querySelector('.bv-stang').addEventListener('click', () => dlg360.close());
      dlg360.addEventListener('click', (e) => {
        const t = e.target.closest('[data-t]'), s = e.target.closest('[data-s]');
        if (t) go(Number(t.dataset.t), 0);
        if (s && viewer) go(Number(s.dataset.tour), Number(s.dataset.s));
      });
    }
    dlg360.showModal();
    if (viewer) { go(start, 0); return; }
    {
      try {
        await Promise.all([load('link', { rel: 'stylesheet', href: '/assets/lib/pannellum/pannellum.css' }), window.pannellum ? 0 : load('script', { src: '/assets/lib/pannellum/pannellum.js' })]);
      } catch (e) { dlg360.querySelector('.v360-vy').textContent = '360° kunde inte laddas.'; return; }
      const scenes = {};
      tours.forEach((t, ti) => t.scenes.forEach((s, si) => {
        scenes[sceneId(ti, si)] = { type: 'equirectangular', panorama: s.src, title: s.title, hfov: 100, autoLoad: true };
      }));
      viewer = window.pannellum.viewer(dlg360.querySelector('.v360-vy'), {
        default: { firstScene: sceneId(start, 0), sceneFadeDuration: 600, autoLoad: true, showZoomCtrl: true, compass: false, autoRotate: -2, autoRotateInactivityDelay: 6000 },
        scenes,
      });
      viewer.on('scenechange', mark);
      mark(sceneId(start, 0));
    }
  }
  function go(t, s) { if (viewer) viewer.loadScene(sceneId(t, s)); }
  function mark(id) {
    const [, t, s] = id.match(/t(\d+)s(\d+)/).map(Number);
    dlg360.querySelectorAll('[data-t]').forEach((b) => b.setAttribute('aria-pressed', String(Number(b.dataset.t) === t)));
    dlg360.querySelector('.v360-rum').innerHTML = tours[t].scenes.length > 1
      ? tours[t].scenes.map((sc, i) => `<button type="button" data-tour="${t}" data-s="${i}" aria-pressed="${i === s}">${esc(sc.title)}</button>`).join('') : '';
  }
})();
