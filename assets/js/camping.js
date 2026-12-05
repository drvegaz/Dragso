// Camping (camping.php, 2026-12-05): sök på platsnummer och ekipagets längd, och hela tabellen med platsstorlekar (hopfälld,
// en hundraserie i taget). Data i data-storlekar på .camp-sok: p = {NR: [djup, "djup", "bredd", *, **]} (modulen
// platsstorlekar), online = [[från, till, [undantag]]] (platser som går att förboka för säsong), t = texterna (sv/en/de),
// lediga = adressen till Lediga platser. Bilen står på tvären och tar 2 m av djupet (Andreas 2026-12-04).
// Också: knappen "Läs mer om campingen / Fäll ihop" i Mer om camping.
(() => {
  const mer = document.querySelector('.camp-mer details');
  if (mer) {
    const knapp = mer.querySelector('.camp-mer-oppna');
    mer.addEventListener('toggle', () => { knapp.textContent = mer.open ? knapp.dataset.stang : knapp.dataset.oppna; });
  }

  const box = document.querySelector('.camp-sok');
  if (!box) return;
  let D;
  try { D = JSON.parse(box.dataset.storlekar); } catch (e) { return; }
  const T = D.t || {}, P = D.p || {};
  const t = (k, v = {}) => String(T[k] ?? k).replace(/\{(\w+)\}/g, (_, x) => v[x] ?? '');
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const tal = (s) => parseFloat(String(s).replace(',', '.'));
  const fmt = (x) => (Math.round(x * 10) / 10).toFixed(1).replace('.', D.lang === 'en' ? '.' : ',');
  const nr = Object.keys(P);
  const plats = box.querySelector('[name="plats"]'), langd = box.querySelector('[name="langd"]');
  const svar = box.querySelector('.camp-svar');
  const online = (n) => {
    if (!/^\d+$/.test(n)) return false;
    const x = +n;
    return (D.online || []).some(([a, b, u]) => x >= a && x <= b && !u.includes(x));
  };
  const markText = (s, o) => s && o ? T.bada : s ? T.sakerhet : o ? T.oregelbunden : '';
  const lediga = (l) => D.lediga ? `${D.lediga}?typ=husvagn&langd=${Math.max(4, Math.min(13, Math.round(l)))}` : '';

  const visa = () => {
    const q = plats.value.trim().toUpperCase().replace(/^(PLATS|PITCH|PLATZ)\s*/, '');
    const l = tal(langd.value), harL = langd.value.trim() !== '' && isFinite(l) && l > 0, krav = harL ? l + 2 : 0;
    let html = '';
    if (!q) html = `<p class="camp-tom">${esc(t('skrivNr'))}</p>`;
    else if (!P[q]) html = `<p class="camp-saknas">${esc(t('saknasNr', { nr: q }))}</p>`;
    else {
      const [d, dj, br, s, o] = P[q];
      const m = markText(s, o);
      html = `<div class="camp-plats"><div class="camp-plats-huvud"><b>${esc(t('plats'))} ${esc(q)}</b><span>${esc(dj)} × ${esc(br)} m</span></div>
        <div class="camp-plats-text"><span class="eyebrow">${esc(t('djupBredd'))}</span>
        <span>${esc(t('racker', { m: fmt(d - 2) }))}</span>
        ${harL ? (d >= krav ? `<span class="camp-ok">✓ ${esc(t('passar', { l: fmt(l) }))}</span>`
          : `<span class="camp-inte">✕ ${esc(t('passarInte', { l: fmt(l), k: fmt(krav) }))}</span>`) : ''}
        ${m ? `<span class="camp-mark"><b>${s && o ? '*/**' : s ? '*' : '**'}</b> ${esc(m)}</span>` : ''}
        ${online(q) ? `<span class="camp-mark"><a href="#for-eftersasong">${esc(t('onlineSas'))}</a></span>` : ''}</div></div>`;
    }
    if (harL) {
      const antal = nr.filter((n) => P[n][0] >= krav).length;
      html += `<p class="camp-antal"><span>${esc(t('antalDjupa', { a: antal, n: nr.length, k: fmt(krav) }))}</span>
        ${D.lediga ? `<a href="${esc(lediga(l))}">${esc(t('ledigaRacker'))} →</a>` : ''}</p>`;
    }
    svar.innerHTML = html;
    rita();
  };

  // Hela tabellen: en hundraserie i taget (100, 200 …), grönt = räcker för längden.
  const alla = box.querySelector('.camp-alla'), visaKnapp = box.querySelector('.camp-visa-alla');
  const serierEl = box.querySelector('.camp-serier'), listaEl = box.querySelector('.camp-lista'), notEl = box.querySelector('.camp-lista-not');
  const serier = [...new Set(nr.map((n) => n.charAt(0)))].sort();
  let serie = serier[0];
  const rita = () => {
    if (alla.hidden) return;
    const l = tal(langd.value), harL = langd.value.trim() !== '' && isFinite(l) && l > 0, krav = harL ? l + 2 : 0;
    serierEl.innerHTML = serier.map((s) => `<button type="button" data-serie="${s}" aria-pressed="${s === serie}">${s}00</button>`).join('');
    notEl.textContent = (harL ? t('gront', { k: fmt(krav), l: fmt(l) }) : t('skrivLangd')) + ' ' + t('mattNot');
    listaEl.innerHTML = nr.filter((n) => n.charAt(0) === serie).map((n) => {
      const [d, dj, br, s, o] = P[n], ok = harL && d >= krav, kort = harL && d < krav;
      return `<div class="${ok ? 'ok' : kort ? 'kort' : ''}"><b>${esc(n)}${s && o ? ' */**' : s ? ' *' : o ? ' **' : ''}</b><span>${esc(dj)} × ${esc(br)}${ok ? ' ✓' : ''}</span></div>`;
    }).join('');
  };
  serierEl.addEventListener('click', (e) => { const b = e.target.closest('[data-serie]'); if (b) { serie = b.dataset.serie; rita(); } });
  visaKnapp.addEventListener('click', () => {
    alla.hidden = !alla.hidden;
    visaKnapp.setAttribute('aria-expanded', String(!alla.hidden));
    visaKnapp.textContent = alla.hidden ? t('visaAlla', { n: nr.length }) : t('dolj');
    if (!alla.hidden) {
      const q = plats.value.trim().toUpperCase();
      if (P[q]) serie = q.charAt(0);
      rita();
    }
  });
  plats.addEventListener('input', visa);
  langd.addEventListener('input', visa);
  // ?plats=612 eller ?langd=8 i adressen fyller i rutorna (länkar från Hitta din plats och Lediga platser).
  const u = new URLSearchParams(location.search);
  if (u.get('plats')) plats.value = u.get('plats');
  if (u.get('langd')) langd.value = u.get('langd');
  if (u.get('plats') || u.get('langd')) visa();
})();
