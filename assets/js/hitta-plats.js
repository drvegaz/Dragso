// Sökfältet på Hitta på området (omradeskarta.php, 2026-12-02). Gästen skriver plats- eller stugnumret (612, T12,
// 34, 41A); kartan zoomar in, scrollar dit och markerar platsen. Lägena: includes/platser.json (data-plats).
// ?plats=612 i adressen (eller /plats/612, som .htaccess skickar hit) visar platsen direkt.
// Hitta på området (2026-12-02): samma fält söker också på ord. Ett ord (dusch, bastu) filtrerar listan och kartans
// ikoner (li[data-sok] i .hitta-lista) medan man skriver; Sök med en enda träff öppnar den.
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

  // Platsens storlek (modulen platsstorlekar): "📏 10,2 × 8,0 m (djup × bredd)".
  const storlek = (n) => {
    const x = D.storlekar && D.storlekar[n], S = D.st || {};
    if (!x) return '';
    const mat = x[2] ? fyll(S.storlek, { d: x[1], b: x[2] }) + ` (${S.djupBredd})` : fyll(S.storlekD, { d: x[1] });
    return `<span class="hitta-storlek"><span aria-hidden="true">📏</span> ${esc(mat)}${x[3] ? ' *' : ''}${x[4] ? ' **' : ''}`
      + `${x[3] ? `<small>* ${esc(S.sakerhet)}</small>` : ''}${x[4] ? `<small>** ${esc(S.oregelbunden)}</small>` : ''}</span>`;
  };

  function visa(raw, fran) {
    const n = norm(raw);
    if (!n) { svar.textContent = T.tom; svar.className = 'hitta-svar fel'; return; }
    const o = D.platser[n];
    if (!o) {
      markor.hidden = true;
      svar.innerHTML = esc(fyll(T.saknas, { n, telefon: T.telefon })) + storlek(n);   // storleken finns ofta ändå (platsstorlekar)
      svar.className = 'hitta-svar fel';
      try { if (localStorage.getItem('dr-plats') === n) localStorage.removeItem('dr-plats'); } catch (e) {}   // sparat på På plats (min-plats.js)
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
      + (pool.href ? ` · <a href="${esc(pool.href)}">${esc(fyll(T.lasMer, { n: pool.namn }))}</a>` : '')
      + storlek(n);
    if (fran !== 'start') frame.scrollIntoView({ block: 'center', behavior: 'smooth' });
    const u = new URL(location.href);
    u.searchParams.set('plats', n);
    history.replaceState(null, '', u);
  }

  // Ordsökning: listans rader och ikonerna på kartan som inte matchar döljs. Sökningen gäller alla lager (filtret Allt).
  const lista = root.querySelector('.hitta-lista');
  const arNummer = (s) => /^[A-ZÅÄÖ]{0,2}\d+[A-Z]?$/.test(norm(s)) && /\d/.test(s);
  const filtrera = (ord) => {
    if (!lista) return [];
    const q = ord.trim().toLowerCase();
    const traffar = [];
    lista.querySelectorAll('li[data-sok]').forEach((li) => {
      const ok = !q || li.dataset.sok.includes(q);
      li.hidden = !ok;
      if (ok) traffar.push(li.querySelector('[data-punkt]').dataset.punkt);
    });
    root.querySelectorAll('.karta-punkt').forEach((b) => b.classList.toggle('ej-traff', !!q && !traffar.includes(b.dataset.punkt)));
    if (q) root.querySelector('.karta-flikar [data-lager="alla"][aria-selected="false"]')?.click();
    return traffar;
  };
  input.addEventListener('input', () => {
    const v = input.value;
    if (v.trim() === '') { filtrera(''); svar.textContent = ''; svar.className = 'hitta-svar'; return; }
    if (lista && !arNummer(v) && v.trim().length >= 2) { filtrera(v); svar.textContent = ''; svar.className = 'hitta-svar'; }
  });
  // Byter man filter tas ordsökningen bort.
  root.querySelector('.karta-flikar')?.addEventListener('click', (e) => {
    if (e.target.closest('[data-lager]:not([data-lager="alla"])') && input.value && !arNummer(input.value)) { input.value = ''; filtrera(''); }
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    root.querySelector('.karta-kort .karta-stang')?.click();   // en öppen ruta (karta-lager.js) stängs vid ny sökning
    const v = input.value;
    if (!lista || arNummer(v) || !v.trim()) { filtrera(''); visa(v); return; }
    markor.hidden = true;
    const traffar = filtrera(v);
    if (!traffar.length) { svar.textContent = T.ingen; svar.className = 'hitta-svar fel'; return; }
    svar.textContent = ''; svar.className = 'hitta-svar';
    if (traffar.length === 1) lista.querySelector(`[data-punkt="${CSS.escape(traffar[0])}"]`).click();
  });

  const q = new URLSearchParams(location.search).get('plats');
  if (q) {
    input.value = norm(q);
    const go = () => { visa(q, 'start'); frame.scrollIntoView({ block: 'center' }); };
    const img = mapBox.querySelector('img');
    if (img.complete) requestAnimationFrame(go); else img.addEventListener('load', go, { once: true });
  }
})();
