// Lediga platser på områdeskartan (lediga-platser.php, karta-labb.php). Utan sökformulär (omradeskarta.php) sköter
// skriptet bara zoomen. Hämtar /api/sok.php och visar
// - listan med kategorier: pris för hela vistelsen, antal lediga, eller varför det inte går (t.ex. "Lör-Lör"),
// - de lediga platserna som prickar på kartan, i zonens färg. Klick på en prick visar platsen och Boka.
// Typknapparna (Camping, Stugor, Rum) och klick på en kategori filtrerar kartan.
(() => {
  const root = document.querySelector('main.sok');
  if (!root) return;
  // Boka: sidan Boka (bokningen inbäddad). data-autosok="0": sök först när gästen väljer datum (eller datum finns i adressen).
  const BOOK = root.dataset.boka || 'https://boka.dragso.se/';
  const BOOK_EXT = /^https?:/.test(BOOK);
  const $ = (s) => root.querySelector(s);
  const form = $('.sok-form'), list = $('.sok-lista'), dots = $('.sok-prickar'), card = $('.sok-kort');
  const mapBox = $('.sok-karta'), img = $('.sok-bild');
  // Texterna på sidans språk (includes/karta-sprak.php via data-texter). t('natter_n', {n: 3}) → "3 nätter".
  // tr() översätter bokningens svenska kategorinamn och orsaker med listan termer (hela ord).
  const T = JSON.parse(root.dataset.texter || '{}');
  const t = (k, v = {}) => String(T[k] ?? k).replace(/\{(\w+)\}/g, (_, x) => v[x] ?? '');
  const TERMER = (T.termer || []).map(([sv, ny]) => [new RegExp('(?<!\\p{L})' + sv.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?!\\p{L})', 'gu'), ny]);
  const tr = (s) => TERMER.reduce((a, [re, ny]) => a.replace(re, ny), String(s ?? ''));
  const LOC = T.locale || 'sv-SE';
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const kr = (n) => t('kr', { n: n.toLocaleString(LOC) });
  const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
  const fmt = (s) => parse(s).toLocaleDateString(LOC, { weekday: 'short', day: 'numeric', month: 'short' });

  // Zonens färg, som på områdeskartan.
  const color = (p) => /lila/i.test(p.title) ? 'lila' : /blå/i.test(p.title) ? 'bla' : /grön/i.test(p.title) ? 'gron'
    : p.type === 'camping' ? 'orange' : p.type === 'rum' ? 'hav' : 'falu';

  let search = null;
  if (form) {
  // Datum: från adressen, annars första lördagen i juli (en vecka) – så att det syns något direkt.
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const qs = new URLSearchParams(location.search);
  let start = new Date(today.getFullYear(), 6, 1);
  if (start < today) start = new Date(today.getFullYear() + 1, 6, 1);
  while (start.getDay() !== 6) start = addDays(start, 1);
  form.arrival.min = iso(today); form.arrival.max = iso(addDays(today, 395));
  form.arrival.value = qs.get('arrival') || iso(start);
  form.departure.value = qs.get('departure') || iso(addDays(start, 7));
  if (qs.get('adults')) form.adults.value = qs.get('adults');
  if (qs.get('childs')) form.childs.value = qs.get('childs');
  const syncMin = () => { form.departure.min = form.arrival.value ? iso(addDays(parse(form.arrival.value), 1)) : ''; };
  form.arrival.addEventListener('change', () => {
    syncMin();
    if (form.arrival.value && (!form.departure.value || form.departure.value <= form.arrival.value)) form.departure.value = iso(addDays(parse(form.arrival.value), 2));
  });
  syncMin();

  let data = null, typ = '', only = null, seq = 0;

  search = async () => {
    const q = new URLSearchParams(new FormData(form));
    history.replaceState(null, '', '?' + q);
    const my = ++seq;
    list.innerHTML = `<p class="sok-msg">${esc(t('soker'))}</p>`;
    dots.innerHTML = ''; card.hidden = true; only = null;
    try {
      const r = await fetch('/api/sok.php?' + q);
      const j = await r.json();
      if (my !== seq) return;
      if (!r.ok) throw new Error(j.kod && T[j.kod] ? t(j.kod) : (j.fel || t('fel')));
      data = j;
      root.querySelector('.sok-typer').hidden = false;
      render();
    } catch (e) {
      if (my === seq) list.innerHTML = `<p class="sok-msg sok-fel">${esc(e instanceof TypeError ? t('svarar') : e.message)}</p>`;
    }
  };

  const visible = (p) => (!typ || p.type === typ) && (!only || p.id === only);

  const render = () => {
    if (!data) return;
    const { arrival, departure } = data.q;
    const n = data.nights, nights = n === 1 ? t('natt1') : t('natter_n', { n });
    const pools = data.pools.filter((p) => !typ || p.type === typ);
    const free = pools.filter((p) => p.price !== null).sort((a, b) => a.price - b.price);
    const no = pools.filter((p) => p.price === null);
    let html = `<p class="sok-sum">${fmt(arrival)} – ${fmt(departure)} · ${nights} · ${esc(t('avLediga', { a: free.length, b: pools.length }))}</p>`;
    html += free.map((p) => `
      <button type="button" class="sok-pool${only === p.id ? ' on' : ''}" data-id="${esc(p.id)}" aria-pressed="${only === p.id}">
        <span class="sok-dot z-${color(p)}" aria-hidden="true"></span>
        <span class="sok-namn"><b>${esc(tr(p.title))}</b>${p.sub ? `<small>${esc(tr(p.sub))}</small>` : ''}</span>
        <span class="sok-pris"><b>${kr(p.price)}</b><small>${esc(p.objects.length ? t('paKartan', { n: p.objects.length }) : t('ledigt'))}</small></span>
      </button>`).join('');
    if (no.length) {
      html += `<p class="sok-rubrik">${esc(t('garInte'))}</p>`;
      html += no.map((p) => {
        const sat = /lör-lör/i.test(p.reason || '');
        return `<div class="sok-pool av"><span class="sok-dot z-${color(p)}" aria-hidden="true"></span>
          <span class="sok-namn"><b>${esc(tr(p.title))}</b><small>${esc(p.reason ? tr(p.reason) : t('fullbokat'))}</small></span>
          ${sat ? `<button type="button" class="sok-lor">${esc(t('lorLor'))}</button>` : ''}</div>`;
      }).join('');
    }
    html += `<p class="sok-not">${esc(t('prisVuxna', { n: data.q.adults }) + (data.q.childs ? t('prisBarn', { n: data.q.childs }) : '') + t('prisSlut'))}</p>`;
    list.innerHTML = html;
    drawDots();
  };

  const drawDots = () => {
    card.hidden = true;
    dots.innerHTML = data.pools.filter(visible).flatMap((p) => p.objects.map((o) =>
      `<button type="button" class="sok-prick z-${color(p)}" style="left:${o.x}%;top:${o.y}%" data-id="${esc(p.id)}" data-n="${esc(o.n)}"
        aria-label="${esc(t('plats'))} ${esc(o.n)}, ${esc(tr(p.title))}, ${kr(p.price)}"></button>`)).join('');
    mapBox.classList.toggle('har-urval', !!data);
    fitDots();
  };

  // Zooma så att alla synliga prickar får plats (efter sökning, typbyte eller val i listan): det största zoomsteget där
  // prickarnas ruta ryms i den del av kartan som syns, och centrera. Inga prickar = helt utzoomat.
  const fitDots = () => {
    const pts = data.pools.filter(visible).flatMap((p) => p.objects);
    if (!pts.length) { setZoom(0); return; }
    const xs = pts.map((o) => o.x), ys = pts.map((o) => o.y);
    const x0 = Math.min(...xs), x1 = Math.max(...xs), y0 = Math.min(...ys), y1 = Math.max(...ys);
    const vw = mapBox.clientWidth - covered(), vh = mapBox.clientHeight, pad = 40;
    let nz = 0;
    for (let i = Math.min(zooms.length - 1, 2); i >= 0; i--) {   // högst näst största steget, så att sammanhanget syns
      const w = mapBox.clientWidth * zooms[i] * base(), h = w * 1694 / 2400;
      if ((x1 - x0) / 100 * w <= vw - 2 * pad && (y1 - y0) / 100 * h <= vh - 2 * pad) { nz = i; break; }
    }
    setZoom(nz);
    const cx = (x0 + x1) / 200 * img.offsetWidth, cy = (y0 + y1) / 200 * img.offsetHeight;
    mapBox.scrollTo({ left: cx - vw / 2, top: cy - vh / 2, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  };

  const showCard = (btn) => {
    const p = data.pools.find((x) => x.id === btn.dataset.id);
    if (!p) return;
    dots.querySelectorAll('.vald').forEach((b) => b.classList.remove('vald'));
    btn.classList.add('vald');
    const n = data.nights;
    card.innerHTML = `
      <button type="button" class="sok-stang" aria-label="${esc(t('stang'))}">×</button>
      <p class="eyebrow"><span class="sok-dot z-${color(p)}"></span> ${esc(t(p.type === 'stuga' ? 'stuga' : p.type === 'rum' ? 'rumEtt' : 'plats'))} ${esc(btn.dataset.n)}</p>
      <h3>${esc(tr(p.title))}</h3>
      ${p.sub ? `<p class="sok-sub">${esc(tr(p.sub))}</p>` : ''}
      <p class="sok-kpris"><b>${kr(p.price)}</b> ${esc(t('for'))} ${esc(n === 1 ? t('natt1') : t('natter_n', { n }))}</p>
      ${p.fee ? `<p class="sok-sub">${esc(t('platsval', { n: kr(p.fee) }))}</p>` : ''}
      <a class="btn btn-boka" href="${esc(BOOK)}" data-stat="Boka"${BOOK_EXT ? ' target="_blank" rel="noopener"' : ''}>${esc(t('boka'))}</a>
      <p class="sok-sub">${esc(t('oppnar', { d: `${fmt(data.q.arrival)} – ${fmt(data.q.departure)}` }) + (p.fee ? t('ochPlats', { n: btn.dataset.n }) : ''))}.</p>
      ${p.page ? `<a class="sok-las" href="${esc((T.sidor || {})[p.page] || '/' + p.page)}">${esc(t('lasMer', { n: tr(p.title) }))}</a>` : ''}`;
    card.hidden = false;
  };

  form.addEventListener('submit', (e) => { e.preventDefault(); if (form.arrival.value && form.departure.value) search(); });
  root.querySelectorAll('.sok-typer button').forEach((b) => b.addEventListener('click', () => {
    typ = b.dataset.typ; only = null;
    root.querySelectorAll('.sok-typer button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    render();
  }));
  list.addEventListener('click', (e) => {
    const lor = e.target.closest('.sok-lor');
    if (lor) {   // närmaste lördag från vald ankomst, en vecka
      let d = parse(form.arrival.value);
      while (d.getDay() !== 6) d = addDays(d, 1);
      form.arrival.value = iso(d); form.departure.value = iso(addDays(d, 7)); syncMin(); search();
      return;
    }
    const b = e.target.closest('.sok-pool[data-id]');
    if (!b) return;
    only = only === b.dataset.id ? null : b.dataset.id;
    render();
  });
  list.addEventListener('mouseover', (e) => {
    const b = e.target.closest('.sok-pool[data-id]');
    dots.querySelectorAll('.sok-prick').forEach((d) => d.classList.toggle('lys', !!b && d.dataset.id === b.dataset.id));
  });
  list.addEventListener('mouseleave', () => dots.querySelectorAll('.lys').forEach((d) => d.classList.remove('lys')));
  dots.addEventListener('click', (e) => { const b = e.target.closest('.sok-prick'); if (b) showCard(b); });
  const hideCard = () => { card.hidden = true; dots.querySelectorAll('.vald').forEach((b) => b.classList.remove('vald')); };
  card.addEventListener('click', (e) => { if (e.target.closest('.sok-stang')) hideCard(); });
  // Klick utanför rutan stänger den, som på Hitta på området (dragningar av kartan räknas inte som klick).
  document.addEventListener('click', (e) => { if (!card.hidden && !e.target.closest('.sok-kort, .sok-prick, .sok-pool')) hideCard(); });

  }

  // Zoom: kartans bredd i steg; mitten av det som syns stannar kvar.
  const zooms = [1, 1.6, 2.5, 4];
  // Kartan över hela skärmen (karta-labb.php): minsta steget täcker hela ytan, även när den är högre än kartbilden.
  const cover = root.classList.contains('karta-labb');
  // Panelen till höger täcker en del av kartan, så kartan görs så mycket bredare att allt går att dra fram bredvid den.
  const panel = root.querySelector('.labb-panel');
  const covered = () => panel && !root.classList.contains('panel-dold') && innerWidth > 860 ? panel.offsetWidth + 28 : 0;
  const base = () => cover ? Math.max((mapBox.clientWidth + covered()) / mapBox.clientWidth, (mapBox.clientHeight / mapBox.clientWidth) * (2400 / 1694)) : 1;
  let z = matchMedia('(max-width: 700px)').matches && !cover ? 1 : 0;
  const setZoom = (nz) => {
    nz = Math.max(0, Math.min(zooms.length - 1, nz));
    const cx = (mapBox.scrollLeft + mapBox.clientWidth / 2) / img.offsetWidth, cy = (mapBox.scrollTop + mapBox.clientHeight / 2) / img.offsetHeight;
    z = nz;
    img.style.width = zooms[z] * base() * 100 + '%';
    mapBox.scrollLeft = cx * img.offsetWidth - mapBox.clientWidth / 2;
    mapBox.scrollTop = cy * img.offsetHeight - mapBox.clientHeight / 2;
    root.style.setProperty('--prick', (zooms[z] >= 2.5 ? 16 : zooms[z] >= 1.6 ? 13 : 10) + 'px');
  };
  root.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => setZoom(z + Number(b.dataset.zoom))));
  setZoom(z);
  if (cover) {
    addEventListener('resize', () => setZoom(z));
    // Panelen fälls ihop eller ut: räkna om bredden.
    new MutationObserver(() => setZoom(z)).observe(root, { attributes: true, attributeFilter: ['class'] });
  }
  // Labbet: börja med campingens mitt (kring Centrala) mitt i den del av kartan som syns.
  if (cover) { mapBox.scrollLeft = img.offsetWidth * 0.42 - (mapBox.clientWidth - covered()) / 2; mapBox.scrollTop = img.offsetHeight * 0.5 - mapBox.clientHeight / 2; }
  if (z) { mapBox.scrollLeft = (img.offsetWidth - mapBox.clientWidth) * 0.35; mapBox.scrollTop = (img.offsetHeight - mapBox.clientHeight) * 0.6; }

  // ---- Flytta kartan som på Google Maps (2026-12-03) ----
  // Inga rullister: mushjulet och ett finger rullar sidan, så att man inte fastnar i kartan. Kartan flyttas genom att
  // dra med musen eller med två fingrar; Ctrl/⌘ + hjul och två fingrar isär/ihop zoomar. Piltangenterna flyttar den.
  // Labbet (helskärm) behåller vanlig rullning och ett finger, där finns ingen sida att rulla.
  const TIPS = JSON.parse(mapBox.dataset.tips || '{}');
  let tipsEl = null, tipsT = 0;
  const tips = (text) => {
    if (!text) return;
    if (!tipsEl) { tipsEl = document.createElement('div'); tipsEl.className = 'karta-tips'; tipsEl.setAttribute('aria-hidden', 'true'); mapBox.parentElement.appendChild(tipsEl); }
    tipsEl.textContent = text; tipsEl.classList.add('syns');
    clearTimeout(tipsT); tipsT = setTimeout(() => tipsEl.classList.remove('syns'), 1400);
  };
  if (!cover) {
    mapBox.classList.add('dra-karta');
    const mac = /Mac|iPhone|iPad/.test(navigator.platform);
    let acc = 0;
    mapBox.addEventListener('wheel', (e) => {
      if (!(e.ctrlKey || e.metaKey)) { tips(mac ? TIPS.cmd : TIPS.ctrl); return; }   // sidan rullar som vanligt
      e.preventDefault();
      acc += e.deltaY;   // styrplattans nyp ger många små steg
      if (Math.abs(acc) >= 60) { setZoom(z + (acc < 0 ? 1 : -1)); acc = 0; }
    }, { passive: false });
    // Två fingrar: flytta och zooma. Ett finger: sidan rullar, tipset visas.
    let two = null;
    const mid = (ts) => ({ x: (ts[0].clientX + ts[1].clientX) / 2, y: (ts[0].clientY + ts[1].clientY) / 2, d: Math.hypot(ts[0].clientX - ts[1].clientX, ts[0].clientY - ts[1].clientY) });
    mapBox.addEventListener('touchstart', (e) => {
      if (e.touches.length === 2) { const m = mid(e.touches); two = { ...m, l: mapBox.scrollLeft, t: mapBox.scrollTop }; }
    }, { passive: true });
    mapBox.addEventListener('touchmove', (e) => {
      if (e.touches.length === 2 && two) {
        e.preventDefault();
        const m = mid(e.touches);
        if (m.d / two.d > 1.4 || m.d / two.d < 0.7) { setZoom(z + (m.d > two.d ? 1 : -1)); two = { ...m, l: mapBox.scrollLeft, t: mapBox.scrollTop }; return; }
        mapBox.scrollLeft = two.l - (m.x - two.x); mapBox.scrollTop = two.t - (m.y - two.y);
      } else if (e.touches.length === 1 && img.offsetWidth > mapBox.clientWidth + 2) tips(TIPS.tva);
    }, { passive: false });
    mapBox.addEventListener('touchend', (e) => { if (e.touches.length < 2) two = null; });
    mapBox.addEventListener('keydown', (e) => {
      const d = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
      if (d) { e.preventDefault(); mapBox.scrollBy({ left: d[0] * 80, top: d[1] * 80 }); }
      else if (e.key === '+' || e.key === '-') { e.preventDefault(); setZoom(z + (e.key === '+' ? 1 : -1)); }
    });
  }

  // Dra med musen (alla kartor). Ett klick som inte flyttat kartan räknas som klick på punkten/pricken.
  let drag = null;
  mapBox.addEventListener('dragstart', (e) => e.preventDefault());
  mapBox.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    drag = { x: e.clientX, y: e.clientY, l: mapBox.scrollLeft, t: mapBox.scrollTop, moved: false };
  });
  addEventListener('pointermove', (e) => {
    if (!drag) return;
    const dx = e.clientX - drag.x, dy = e.clientY - drag.y;
    if (!drag.moved && Math.hypot(dx, dy) < 5) return;
    if (!drag.moved) { drag.moved = true; mapBox.classList.add('drar'); }
    mapBox.scrollLeft = drag.l - dx; mapBox.scrollTop = drag.t - dy;
  });
  addEventListener('pointerup', () => {
    if (drag && drag.moved) {
      mapBox.classList.remove('drar');
      const stop = (e) => { e.stopPropagation(); e.preventDefault(); };
      mapBox.addEventListener('click', stop, { capture: true, once: true });
      setTimeout(() => mapBox.removeEventListener('click', stop, { capture: true }), 0);
    }
    drag = null;
  });

  if (search && (root.dataset.autosok !== '0' || new URLSearchParams(location.search).get('arrival'))) search();
})();
