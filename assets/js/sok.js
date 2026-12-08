// Sökrutan i sidhuvudet (Mattias 2026-12-06, skissen https://claude.ai/artifact/77DWqSp3jbaA2cvctTed8s). Sökknappen
// (a.sidsok-knapp i includes/partials/header.php) är en länk till /sok; med JavaScript öppnar den i stället en ruta ovanpå
// sidan (hela skärmen i mobilen) som visar träffarna medan man skriver, från /api/sidsok.php. Esc, krysset eller ett klick
// utanför stänger, och fokus går tillbaka till knappen. Sökordet sparas (spara=1) när besökaren har slutat skriva en
// stund eller klickar på en träff. Texterna kommer från knappens data-sok (includes/sok-sprak.php).
(() => {
  const knapp = document.querySelector('.sidsok-knapp[data-sok]');
  if (!knapp) return;
  const C = JSON.parse(knapp.dataset.sok);
  const T = C.texter;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const IKON = { karta: 'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15', wifi: 'M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a15 15 0 0 1 20 0M12 20h.01',
    klocka: 'M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z' };
  const svg = (d, s = 22, w = 2) => `<svg width="${s}" height="${s}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
  let lager = null, input, ut, timer = 0, sparaTimer = 0, ctrl = null, sparat = '';

  function oppna() {
    if (lager) return;
    lager = document.createElement('div');
    lager.className = 'sidsok-lager';
    lager.innerHTML = `<div class="sidsok-ruta" role="dialog" aria-modal="true" aria-label="${esc(T.rubrik)}">
      <div class="sidsok-topp">
        <button type="button" class="sidsok-stang" aria-label="${esc(T.stang)}">${svg('M15 6l-6 6 6 6', 22, 2.4)}<span>ESC</span></button>
        <span class="sidsok-lupp">${svg('M20 20l-4-4M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z', 24, 2.4)}</span>
        <input type="search" class="sidsok-falt" placeholder="${esc(T.falt)}" aria-label="${esc(T.rubrik)}" autocomplete="off" maxlength="80" enterkeyhint="search">
      </div>
      <div class="sidsok-innehall" aria-live="polite"></div>
    </div>`;
    document.body.appendChild(lager);
    document.documentElement.classList.add('sidsok-oppen');
    input = lager.querySelector('.sidsok-falt');
    ut = lager.querySelector('.sidsok-innehall');
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(sok, 160); });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); const q = input.value.trim(); if (q) { spara(q); location.href = C.sida + '?q=' + encodeURIComponent(q) + '&fran=ruta'; } }
      if (e.key === 'ArrowDown') { const a = ut.querySelector('a, button'); if (a) { e.preventDefault(); a.focus(); } }
    });
    lager.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { e.preventDefault(); stang(); }
      // Fokus stannar i rutan.
      if (e.key === 'Tab') {
        const f = [...lager.querySelectorAll('button, a, input')].filter((x) => x.offsetParent !== null);
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      }
    });
    lager.addEventListener('click', (e) => {
      if (e.target === lager || e.target.closest('.sidsok-stang')) { stang(); return; }
      const f = e.target.closest('[data-forslag]');
      if (f) { input.value = f.dataset.forslag; input.focus(); sok(); return; }
      const a = e.target.closest('a');
      if (!a) return;
      spara(input.value.trim());
      // En fråga på den här sidan (samma adress, bara #fraga-…): sidan laddas inte om, så rutan stängs här.
      if (a.pathname === location.pathname && a.hash && !e.ctrlKey && !e.metaKey && !e.shiftKey) stang();
    });
    tom();
    requestAnimationFrame(() => lager.classList.add('synlig'));
    input.focus();
  }

  function stang() {
    if (!lager) return;
    const q = input.value.trim();
    if (q) spara(q);
    lager.remove();
    lager = null;
    document.documentElement.classList.remove('sidsok-oppen');
    knapp.focus();
  }

  function tom() {
    ut.innerHTML = `<p class="eyebrow">${esc(T.manga)}</p>
      <p class="chips">${T.forslag.map((f) => `<button type="button" class="chip" data-forslag="${esc(f)}">${esc(f)}</button>`).join('')}</p>
      <p class="sidsok-tips">${esc(T.platsTips)}</p>`;
  }

  async function sok() {
    const q = input.value.trim();
    clearTimeout(sparaTimer);
    if (!q) { tom(); return; }
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    try {
      const r = await fetch(`${C.api}?lang=${encodeURIComponent(C.lang)}&q=${encodeURIComponent(q)}`, { signal: ctrl.signal });
      const d = await r.json();
      if (input.value.trim() !== q) return;
      visa(d);
      sparaTimer = setTimeout(() => spara(q), 1500);
    } catch (e) { if (e.name !== 'AbortError') ut.innerHTML = ''; }
  }

  function spara(q) {
    if (!q || q.length < 2 || q === sparat) return;
    sparat = q;
    const u = `${C.api}?lang=${encodeURIComponent(C.lang)}&q=${encodeURIComponent(q)}&spara=1`;
    if (navigator.sendBeacon) navigator.sendBeacon(u); else fetch(u, { keepalive: true }).catch(() => {});
  }

  function utdrag(t) { return esc(t.pre) + (t.match ? `<mark>${esc(t.match)}</mark>` : '') + esc(t.post); }

  function visa(d) {
    let h = '';
    if (d.fixed) h += `<p class="sidsok-tips">${esc(T.visar)} <b>${esc(d.fixed)}</b></p>`;
    for (const k of d.quick) h += `<a class="sidsok-snabb" href="${esc(k.url)}"><span class="sidsok-snabb-ikon">${svg(IKON[k.icon] || '')}</span>
      <span><span class="eyebrow">${esc(k.label)}</span><b>${esc(k.title)}</b><span>${esc(k.text)}</span></span><span class="sidsok-ga">${esc(k.go)} →</span></a>`;
    if (d.answers.length) h += `<p class="eyebrow">${esc(T.svar)}</p>` + d.answers.map((a) => `<article class="sidsok-svar"><b>${esc(a.q)}</b><span>${esc(a.a)}</span><a href="${esc(a.url)}">${esc(a.src)} →</a></article>`).join('');
    if (d.pages.length) h += `<p class="eyebrow">${esc(T.sidor)}</p><div class="sidsok-sidor">` + d.pages.map((p) => `<a class="sidsok-sida" href="${esc(p.url)}">
      ${p.img ? `<img src="${esc(p.img)}" alt="" loading="lazy" width="72" height="54">` : '<span class="sidsok-bild-tom"></span>'}
      <span><span class="sidsok-var">${esc(p.crumb)}</span><b>${esc(p.title)}</b><span class="sidsok-text">${utdrag(p.text)}</span></span></a>`).join('') + '</div>';
    if (!d.total) h += `<div class="sidsok-ingen"><b>${esc(d.none)}</b><p>${esc(T.ingenText).replace('{telefon}', `<a href="${esc(C.tel)}">${esc(C.telefon)}</a>`)}</p></div>`;
    if (d.total > 1) h += `<div class="sidsok-fot"><a href="${esc(d.all)}&fran=ruta">${esc(T.alla.replace('{n}', d.total))} →</a><span>${esc(T.hittade)} <a href="${esc(C.tel)}">${esc(C.telefon)}</a></span></div>`;
    ut.innerHTML = h;
  }

  knapp.addEventListener('click', (e) => {
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
    e.preventDefault();
    oppna();
  });
})();
