// Hitta din plats på områdeskartan (omradeskarta.php, 2026-12-02). Gästen skriver plats- eller stugnumret (612, T12,
// 34, 41A); kartan zoomar in, scrollar dit och markerar platsen. Lägena: includes/platser.json (data-plats).
// ?plats=612 i adressen (eller /plats/612, som .htaccess skickar hit) visar platsen direkt.
(() => {
  const form = document.querySelector('form.hitta-plats');
  if (!form) return;
  const D = JSON.parse(form.dataset.plats);
  const T = D.texter;
  const svar = form.querySelector('.hitta-svar'), input = form.elements.plats;
  const root = document.querySelector('main.sok');
  const mapBox = root.querySelector('.sok-karta'), frame = root.querySelector('.sok-karta-ram');
  const markor = root.querySelector('.plats-markor'), markorText = markor.querySelector('.plats-markor-text');
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const fyll = (t, v) => String(t).replace(/\{(\w+)\}/g, (_, k) => v[k] ?? '');

  // "plats 612", " t 12 ", "41a" → 612, T12, 41A.
  const norm = (s) => String(s).toUpperCase().replace(/^(PLATS|STUGA|PITCH|CABIN|PLATZ|HÜTTE)\s*/, '').replace(/[^0-9A-ZÅÄÖ]/g, '');

  function visa(raw, fran) {
    const n = norm(raw);
    if (!n) { svar.textContent = T.tom; svar.className = 'hitta-svar fel'; return; }
    const o = D.platser[n];
    if (!o) {
      markor.hidden = true;
      svar.innerHTML = esc(fyll(T.saknas, { n, telefon: T.telefon }));
      svar.className = 'hitta-svar fel';
      return;
    }
    const pool = D.pooler[o.pool] || { typ: 'plats', namn: '' };
    const etikett = pool.typ === 'talt' ? n : `${T[pool.typ] || T.plats} ${n}`;
    // Zooma in två steg från helt utzoomat (zoomknapparna i boka-karta.js), så att platsen syns ordentligt.
    const ut = root.querySelector('[data-zoom="-1"]'), inn = root.querySelector('[data-zoom="1"]');
    if (ut && inn) { for (let i = 0; i < 4; i++) ut.click(); inn.click(); inn.click(); }
    markor.style.left = o.x + '%'; markor.style.top = o.y + '%';
    markorText.textContent = etikett;
    markor.hidden = false;
    markor.classList.remove('ny'); void markor.offsetWidth; markor.classList.add('ny');
    requestAnimationFrame(() => mapBox.scrollTo({ left: markor.offsetLeft - mapBox.clientWidth / 2, top: markor.offsetTop - mapBox.clientHeight / 2, behavior: fran === 'start' ? 'auto' : 'smooth' }));
    svar.className = 'hitta-svar ok';
    svar.innerHTML = `<b>${esc(etikett)}</b> <span class="sok-dot z-${esc(pool.zon || 'falu')}" aria-hidden="true"></span> ${esc(pool.namn)}`
      + (pool.href ? ` · <a href="${esc(pool.href)}">${esc(fyll(T.lasMer, { n: pool.namn }))}</a>` : '');
    if (fran !== 'start') frame.scrollIntoView({ block: 'center', behavior: 'smooth' });
    const u = new URL(location.href);
    u.searchParams.set('plats', n);
    history.replaceState(null, '', u);
  }

  form.addEventListener('submit', (e) => { e.preventDefault(); visa(input.value); });

  // Börjar man använda filtret (söka lediga, byta typ, klicka i resultatet) tas platsmarkeringen bort, så att de två
  // inte ligger ovanpå varandra.
  const rensa = () => {
    if (markor.hidden && !svar.textContent) return;
    markor.hidden = true;
    svar.textContent = ''; svar.className = 'hitta-svar';
    input.value = '';
    const u = new URL(location.href);
    if (u.searchParams.has('plats')) { u.searchParams.delete('plats'); history.replaceState(null, '', u); }
  };
  root.querySelector('.sok-form')?.addEventListener('submit', rensa, true);
  root.querySelector('.sok-typer')?.addEventListener('click', rensa, true);
  root.querySelector('.sok-lista')?.addEventListener('click', (e) => { if (e.target.closest('.sok-pool, .sok-lor')) rensa(); }, true);
  const q = new URLSearchParams(location.search).get('plats');
  if (q) {
    input.value = norm(q);
    const go = () => { visa(q, 'start'); frame.scrollIntoView({ block: 'center' }); };
    const img = mapBox.querySelector('img');
    if (img.complete) requestAnimationFrame(go); else img.addEventListener('load', go, { once: true });
  }
})();
