// Lagren på områdeskartan (omradeskarta.php, PROTOTYP 2026-12-02). Flikarna Aktiviteter, Bad, Service och Lediga
// platser sätter data-lager på <main>; CSS visar punkterna och listan för fliken (Lediga platser = boka-karta.js).
// Klicka eller tryck på en punkt (eller raden i listan): en ruta med kartan inzoomad runt punkten, en liten animation
// (mallarna anim-<namn>), texten och Läs mer. "Var är jag?" visar mobilens position om den är på Dragsö.
(() => {
  const root = document.querySelector('main.karta-sida[data-karta]');
  if (!root) return;
  const K = JSON.parse(root.dataset.karta);
  const T = K.texter;
  const $ = (s) => root.querySelector(s);
  const card = $('.karta-kort'), mapBox = $('.sok-karta'), img = $('.sok-bild img');
  const byId = Object.fromEntries(K.punkter.map((p) => [p.id, p]));
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const hover = matchMedia('(hover: hover) and (pointer: fine)').matches;
  let open = null;
  // Labbet (data-paanim): animationerna ligger direkt på kartan, vid sina platser, och växer med kartans zoom.
  // Klick visar då bara en enkel ruta (namn, text, Läs mer) utan inzoomat utsnitt.
  const paKartan = !!root.dataset.paanim;
  // Områdeskartan (data-enkel): samma enkla ruta, men inga animationer alls.
  const enkel = paKartan || !!root.dataset.enkel;
  if (paKartan) {
    const lager = root.querySelector('.karta-punkter');
    K.punkter.filter((p) => p.anim).forEach((p) => {
      const tpl = document.getElementById('anim-' + p.anim);
      if (!tpl) return;
      const d = document.createElement('div');
      d.className = 'karta-anim karta-paanim';
      d.dataset.lager = p.lager.join(' ');
      if (p.vatten) d.dataset.vatten = p.vatten;
      d.style.left = p.x + '%'; d.style.top = p.y + '%';
      d.setAttribute('aria-hidden', 'true');
      d.innerHTML = tpl.innerHTML;
      lager.prepend(d);
      lager.querySelector(`.karta-punkt[data-punkt="${CSS.escape(p.id)}"]`)?.classList.add('har-anim');
    });
  }

  // ---- Flikar ----
  const setLager = (k, push) => {
    root.dataset.lager = k;
    root.querySelectorAll('.karta-flikar [role=tab]').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.lager === k)));
    close();
    if (push) {
      const u = new URL(location.href);
      if (k === 'lediga' || k === 'alla') u.searchParams.delete('lager'); else { u.searchParams.set('lager', k); ['arrival', 'departure', 'adults', 'childs'].forEach((x) => u.searchParams.delete(x)); }
      history.replaceState(null, '', u);
    }
  };
  root.querySelectorAll('.karta-flikar [role=tab]').forEach((b) => b.addEventListener('click', () => setLager(b.dataset.lager, true)));
  // Piltangenter mellan flikarna.
  $('.karta-flikar').addEventListener('keydown', (e) => {
    if (!['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
    const tabs = [...root.querySelectorAll('.karta-flikar [role=tab]')];
    const i = tabs.indexOf(document.activeElement);
    if (i < 0) return;
    const n = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
    n.focus(); n.click();
  });

  // ---- Inzoomad ruta ----
  // Utsnittet är kartbilden i full storlek (2400 px) som bakgrund, flyttad så att punkten hamnar i mitten.
  const W = 2400, H = 1694;
  function show(id) {
    const p = byId[id];
    if (!p) return;
    if (open === id) return;
    open = id;
    root.querySelectorAll('.karta-punkt.vald, .karta-rad.vald').forEach((x) => x.classList.remove('vald'));
    root.querySelectorAll(`[data-punkt="${CSS.escape(id)}"]`).forEach((x) => x.classList.add('vald'));
    const tpl = document.getElementById('anim-' + p.anim);
    if (enkel) {
      card.innerHTML = `
      <button type="button" class="karta-stang" aria-label="${esc(T.stang)}">×</button>
      <div class="karta-kort-text karta-enkel">
        <h3><span aria-hidden="true">${esc(p.ikon)}</span> ${esc(p.namn)}</h3>
        <p>${esc(p.text)}</p>
        ${p.href ? `<a class="karta-las" href="${esc(p.href)}">${esc(T.lasMer)} →</a>` : ''}
      </div>`;
      card.hidden = false;
      anchor();
      return;
    }
    card.innerHTML = `
      <button type="button" class="karta-stang" aria-label="${esc(T.stang)}">×</button>
      <div class="karta-lupp"><div class="karta-lupp-bild"></div><div class="karta-anim"${p.vatten ? ` data-vatten="${esc(p.vatten)}"` : ''}>${tpl ? tpl.innerHTML : ''}</div><span class="karta-lupp-ikon" aria-hidden="true">${esc(p.ikon)}</span></div>
      <div class="karta-kort-text">
        <h3>${esc(p.namn)}</h3>
        <p>${esc(p.text)}</p>
        ${p.href ? `<a class="karta-las" href="${esc(p.href)}">${esc(T.lasMer)} →</a>` : ''}
      </div>`;
    card.hidden = false;
    const lupp = card.querySelector('.karta-lupp-bild');
    const place = () => {
      const w = lupp.clientWidth, h = lupp.clientHeight;
      lupp.style.backgroundPosition = `${-(p.x / 100 * W - w / 2)}px ${-(p.y / 100 * H - h / 2)}px`;
    };
    place();
    requestAnimationFrame(place);
    anchor();
  }

  // Rutan som en pratbubbla vid punkten: helst ovanför, annars under, annars bredvid, alltid inom den del av kartan som
  // syns (inte under panelen på labbsidan). Följer med när kartan dras. På smala skärmar ligger den nere (CSS).
  const frame = card.parentElement;
  const panelEl = root.querySelector('.labb-panel');
  function anchor() {
    if (!open || card.hidden) return;
    if (matchMedia('(max-width: 860px)').matches) { card.classList.remove('flyt'); card.removeAttribute('style'); return; }
    const m = root.querySelector(`.karta-punkt[data-punkt="${CSS.escape(open)}"]`);
    if (!m) return;
    card.classList.add('flyt');
    const fr = frame.getBoundingClientRect(), mb = mapBox.getBoundingClientRect(), mr = m.getBoundingClientRect();
    const covered = panelEl && !root.classList.contains('panel-dold') ? panelEl.offsetWidth + 24 : 0;
    const area = { l: mb.left + 10, r: mb.right - 10 - covered, t: mb.top + 10, b: mb.bottom - 10 };
    const cw = card.offsetWidth, ch = card.offsetHeight, gap = 16;
    const cx = mr.left + mr.width / 2, cy = mr.top + mr.height / 2;
    let side, left, top;
    if (mr.top - gap - ch >= area.t) { side = 'ovan'; top = mr.top - gap - ch; }
    else if (mr.bottom + gap + ch <= area.b) { side = 'under'; top = mr.bottom + gap; }
    else { side = cx + gap + cw <= area.r ? 'hoger' : 'vanster'; top = Math.min(Math.max(cy - ch / 2, area.t), area.b - ch); }
    if (side === 'ovan' || side === 'under') left = Math.min(Math.max(cx - cw / 2, area.l), area.r - cw);
    else left = side === 'hoger' ? mr.right + gap : mr.left - gap - cw;
    card.dataset.sida = side;
    card.style.left = (left - fr.left) + 'px';
    card.style.top = (top - fr.top) + 'px';
    // Pilen pekar på punkten.
    card.style.setProperty('--pil-x', Math.min(Math.max(cx - left, 18), cw - 18) + 'px');
    card.style.setProperty('--pil-y', Math.min(Math.max(cy - top, 18), ch - 18) + 'px');
  }
  let raf = 0;
  const follow = () => { if (!raf) raf = requestAnimationFrame(() => { raf = 0; anchor(); }); };
  mapBox.addEventListener('scroll', follow, { passive: true });
  addEventListener('resize', follow);
  new MutationObserver(follow).observe(root, { attributes: true, attributeFilter: ['class'] });
  function close() {
    open = null;
    card.hidden = true;
    card.innerHTML = '';
    card.classList.remove('flyt');
    card.removeAttribute('style');
    root.querySelectorAll('.karta-punkt.vald, .karta-rad.vald').forEach((x) => x.classList.remove('vald'));
  }

  // Punkten syns på kartan (scrollas fram om kartan är inzoomad).
  const reveal = (id) => {
    const b = root.querySelector(`.karta-punkt[data-punkt="${CSS.escape(id)}"]`);
    if (!b) return;
    const r = b.getBoundingClientRect(), m = mapBox.getBoundingClientRect();
    if (r.left < m.left || r.right > m.right || r.top < m.top || r.bottom > m.bottom)
      mapBox.scrollTo({ left: b.offsetLeft - mapBox.clientWidth / 2, top: b.offsetTop - mapBox.clientHeight / 2, behavior: 'smooth' });
  };

  const punkter = $('.karta-punkter');
  // Rutan öppnas bara vid klick (Mattias 2026-12-02), inte när musen passerar. Klick på samma punkt igen stänger.
  punkter.addEventListener('click', (e) => {
    const b = e.target.closest('.karta-punkt');
    if (!b) return;
    if (open === b.dataset.punkt) close(); else show(b.dataset.punkt);
  });
  const panel = $('.hitta-lista') || $('.karta-panel');
  panel.addEventListener('click', (e) => {
    const b = e.target.closest('.karta-rad');
    if (!b) return;
    show(b.dataset.punkt);
    reveal(b.dataset.punkt);
    if (!hover) frame.scrollIntoView({ block: 'center', behavior: 'smooth' });
  });
  if (hover) {
    panel.addEventListener('mouseover', (e) => {
      const b = e.target.closest('.karta-rad');
      root.querySelectorAll('.karta-punkt.lys').forEach((x) => x.classList.remove('lys'));
      if (b) root.querySelector(`.karta-punkt[data-punkt="${CSS.escape(b.dataset.punkt)}"]`)?.classList.add('lys');
    });
    panel.addEventListener('mouseleave', () => root.querySelectorAll('.karta-punkt.lys').forEach((x) => x.classList.remove('lys')));
  }
  card.addEventListener('click', (e) => { if (e.target.closest('.karta-stang')) close(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && open) close(); });

  // ---- Dra kartan med musen ----
  // Pekskärmar flyttar kartan själva. Med mus: håll ner och dra. Ett klick som inte flyttat kartan räknas som klick.
  let drag = null;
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
      // Klicket som avslutar en dragning ska inte öppna en punkt.
      const stop = (e) => { e.stopPropagation(); e.preventDefault(); };
      mapBox.addEventListener('click', stop, { capture: true, once: true });
      setTimeout(() => mapBox.removeEventListener('click', stop, { capture: true }), 0);
    }
    drag = null;
  });

  // ---- Var är jag? ----
  // Kartans hörn i lat/lng (DR_SOK_KARTA, samma som de lediga platserna) → läget i procent.
  const gps = $('.karta-gps'), msg = $('.karta-gps-msg'), har = $('.karta-har');
  let watch = null;
  const say = (t) => { msg.textContent = t; msg.hidden = !t; };
  const stop = () => { if (watch !== null) navigator.geolocation.clearWatch(watch); watch = null; har.hidden = true; gps.setAttribute('aria-pressed', 'false'); };
  gps.addEventListener('click', () => {
    if (watch !== null) { stop(); say(''); return; }
    if (!navigator.geolocation) return say(T.nekad);
    gps.setAttribute('aria-pressed', 'true');
    say(T.hittar);
    let first = true;
    watch = navigator.geolocation.watchPosition((pos) => {
      const { latitude: lat, longitude: lng } = pos.coords, h = K.horn;
      const x = (lng - h.w) / (h.e - h.w) * 100, y = (h.n - lat) / (h.n - h.s) * 100;
      if (x < 0 || x > 100 || y < 0 || y > 100) { stop(); return say(T.utanfor); }
      har.style.left = x + '%'; har.style.top = y + '%'; har.hidden = false;
      if (first) { say(''); first = false; mapBox.scrollTo({ left: har.offsetLeft - mapBox.clientWidth / 2, top: har.offsetTop - mapBox.clientHeight / 2, behavior: 'smooth' }); }
    }, () => { stop(); say(T.nekad); }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 });
  });
})();
