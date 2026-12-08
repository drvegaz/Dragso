// Dragsö: mobilmenyn, filtret på boendesidan, skugga på sidhuvudet och innehåll som tonar fram vid skrollning.
// Sidan fungerar utan skriptet; allt här är förbättringar.
(() => {
  const btn = document.getElementById('menuBtn'), nav = document.getElementById('mainnav');
  if (btn && nav) btn.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Får menyn inte plats på en rad (långa ord på engelska/tyska, jul- eller Halloweek-länken) visas menyknappen i
  // stället, som på mobilen (.smal i site.css).
  const head = document.querySelector('.site-head'), wrap = head && head.querySelector('.wrap');
  if (head && wrap && nav && window.ResizeObserver) {
    const fit = () => {
      head.classList.remove('smal');
      if (getComputedStyle(nav).display !== 'none' && wrap.scrollWidth > wrap.clientWidth + 1) head.classList.add('smal');
    };
    new ResizeObserver(fit).observe(document.documentElement);
    if (document.fonts) document.fonts.ready.then(fit);
  }

  // Sidfotens sidgrupper: fällbara i mobilen, alltid utfällda på bredare skärmar. Inte i redigeringsläget, där allt
  // ska synas och rubrikerna kunna klickas för att ändras.
  const grupper = document.querySelector('.foot-grupper');
  if (grupper && !/[?&]edit\b/.test(location.search)) {
    const smal = matchMedia('(max-width: 700px)');
    const knappar = [...grupper.querySelectorAll('.foot-rubrik button')];
    const lista = (b) => document.getElementById(b.getAttribute('aria-controls'));
    const satt = (b, oppen) => { b.setAttribute('aria-expanded', oppen ? 'true' : 'false'); lista(b).hidden = !oppen; };
    const lage = () => {
      grupper.classList.toggle('fallbar', smal.matches);
      knappar.forEach(b => { satt(b, !smal.matches); b.tabIndex = smal.matches ? 0 : -1; if (!smal.matches) b.removeAttribute('aria-expanded'); });
    };
    knappar.forEach(b => b.addEventListener('click', () => { if (smal.matches) satt(b, b.getAttribute('aria-expanded') !== 'true'); }));
    smal.addEventListener('change', lage);
    lage();
  }

  // Boende: visa en grupp i taget.
  const chips = document.querySelector('[data-filter-chips]');
  if (chips) {
    chips.hidden = false;
    chips.addEventListener('click', (e) => {
      const b = e.target.closest('[data-filter]');
      if (!b || document.body.classList.contains('cms-on')) return;
      chips.querySelectorAll('[data-filter]').forEach(c => c.setAttribute('aria-pressed', c === b ? 'true' : 'false'));
      document.querySelectorAll('[data-group]').forEach(g => { g.hidden = b.dataset.filter !== 'all' && g.dataset.group !== b.dataset.filter; });
    });
  }

  // Skugga på sidhuvudet vid skrollning (head ovan).
  if (head) addEventListener('scroll', () => head.classList.toggle('scrolled', scrollY > 8), { passive: true });

  // Tonar fram det som ligger under första skärmen. Inte i redigeringsläget, och inte för den som valt minskade rörelser.
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduced || !('IntersectionObserver' in window) || /[?&]edit\b/.test(location.search)) return;
  const io = new IntersectionObserver((entries) => entries.forEach(e => {
    if (!e.isIntersecting) return;
    const el = e.target;
    el.classList.remove('pending'); io.unobserve(el);
    // Fördröjningen gäller bara intoningen; annars blir hovringen på korten trög efteråt.
    setTimeout(() => { el.style.transitionDelay = ''; }, 600);
  }), { rootMargin: '0px 0px 40px 0px' });   /* börjar strax innan blocket syns (förut 8 % in i bilden) */
  document.querySelectorAll('.section-head, .path, .tile, .season, .find > *, .zone, .stat-row, .split > *, .cabin-main section, .help, .group-head, .stay').forEach(el => {
    if (el.getBoundingClientRect().top < innerHeight) return;
    el.style.transitionDelay = (Array.prototype.indexOf.call(el.parentNode.children, el) % 4) * 50 + 'ms';
    el.classList.add('reveal', 'pending');
    io.observe(el);
  });
})();

// En länk till en hopfälld ruta (<details id="…">, t.ex. /pa-plats#ankomst eller en fråga från sökningen, #fraga-…) öppnar
// den, också när adressen ändras på sidan.
(() => {
  const oppna = () => {
    const id = decodeURIComponent(location.hash.slice(1));
    const el = id && document.getElementById(id);
    if (!el || el.tagName !== 'DETAILS') return;
    el.open = true;
    el.scrollIntoView({ block: 'start' });
    // En fråga från sökningen (#fraga-…) markeras en kort stund, så att man ser vilken det var.
    if (el.classList.contains('fraga')) { el.classList.remove('fraga-vald'); void el.offsetWidth; el.classList.add('fraga-vald'); }
  };
  oppna();
  window.addEventListener('hashchange', oppna);
  // Bilder och annat som laddas efteråt kan flytta ned rutan: rulla dit igen när sidan är klar, om besökaren inte har rullat själv.
  let rullat = false;
  addEventListener('wheel', () => { rullat = true; }, { once: true, passive: true });
  addEventListener('touchmove', () => { rullat = true; }, { once: true, passive: true });
  addEventListener('load', () => {
    const el = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (el && el.tagName === 'DETAILS' && !rullat) el.scrollIntoView({ block: 'start' });
  });
})();
