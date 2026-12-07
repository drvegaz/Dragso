// Lediga platser på områdeskartan (lediga-platser.php, karta-labb.php). Utan sökformulär (omradeskarta.php) sköter
// skriptet bara zoomen. Hämtar /api/sok.php och visar
// - listan med kategorier: pris för hela vistelsen, antal lediga, eller varför det inte går (t.ex. "Lör-Lör"),
// - de lediga platserna som prickar på kartan, i zonens färg. Klick på en prick visar platsen och Boka.
// Typknapparna (Camping, Stugor, Rum) och klick på kategorier filtrerar kartan; flera kan väljas samtidigt (2026-12-04).
// ?ikvall (länkarna "i kväll" på start, Boende, Över dagen) = sök i natt direkt. Dagen före / Nästa dag flyttar vistelsen
// en dag. Inget ledigt = en tydlig ruta (pilarna ovanför tar en till nästa dag).
// I kväll söker en natt (under högsäsong öppnar campingen för en natt, Andreas 2026-12-04). Är inget ledigt och bokningen
// kräver minst N nätter söks N nätter direkt, en gång, med en rad om det.
// Före sökningen (inga datum) visar kartan campingplatserna, och med en vald längd bara de som räcker (2026-12-04).
(() => {
  const root = document.querySelector('main.sok');
  if (!root) return;
  // Boka: sidan Boka (bokningen inbäddad). data-autosok="0": sök först när gästen väljer datum (eller datum finns i adressen).
  // Datum, gäster och kategori följer med (bokningen läser arrival, departure, adults, children, poolid, poolType).
  const BOOK = root.dataset.boka || 'https://boka.dragso.se/';
  const POOLTYPE = { camping: 0, stuga: 1, rum: 3 };
  const bokaHref = (p, q) => BOOK + (BOOK.includes('?') ? '&' : '?') + new URLSearchParams({ arrival: q.arrival, departure: q.departure,
    adults: q.adults, children: q.childs || 0, poolid: p.id, poolType: POOLTYPE[p.type] ?? 0 });
  const BOOK_EXT = /^https?:/.test(BOOK);
  const $ = (s) => root.querySelector(s);
  const form = $('.sok-form'), list = $('.sok-lista'), dots = $('.sok-prickar'), card = $('.sok-kort');
  // Skugga under datumraden när listan rullats, så att det syns att innehållet går in under den (Mattias 2026-12-04).
  const skugga = () => list?.classList.toggle('rullad', list.scrollTop > 2);
  list?.addEventListener('scroll', skugga, { passive: true });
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
  // Ekipagets längd (Andreas 2026-12-04): platsstorlekarna (modulen platsstorlekar) som [djup, "djup", "bredd", *, **] per
  // platsnummer. Platser med mindre djup än längden visas inte; platser utan känd storlek visas.
  const SZ = T.storlekar || null, ST = T.st || {};
  const st = (k, v = {}) => String(ST[k] ?? k).replace(/\{(\w+)\}/g, (_, x) => v[x] ?? '');
  const storlek = (n) => SZ && SZ[String(n).toUpperCase()];

  // Zonens färg, som på områdeskartan.
  const color = (p) => /lila/i.test(p.title) ? 'lila' : /blå/i.test(p.title) ? 'bla' : /grön/i.test(p.title) ? 'gron'
    : p.type === 'camping' ? 'orange' : p.type === 'rum' ? 'hav' : 'falu';

  let search = null, forhand = null;
  if (form) {
  // Datum: från adressen, i kväll med ?ikvall, annars tomma: gästen väljer längd först (kartan visar platserna som räcker
  // direkt) och sedan datum (Andreas 2026-12-04). Datumväljaren (assets/js/datumval.js) skrivs om via 'datumval'.
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const qs = new URLSearchParams(location.search);
  form.arrival.min = iso(today); form.arrival.max = iso(addDays(today, 395));
  const ikvall = qs.has('ikvall') && !qs.get('arrival');
  form.arrival.value = qs.get('arrival') || (ikvall ? iso(today) : '');
  form.departure.value = qs.get('departure') || (ikvall ? iso(addDays(today, 1)) : '');
  const nyaDatum = () => form.dispatchEvent(new Event('datumval'));
  nyaDatum();
  root.dataset.ikvall = ikvall ? '1' : '';
  if (qs.get('adults')) form.adults.value = qs.get('adults');
  if (qs.get('childs')) form.childs.value = qs.get('childs');
  const syncMin = () => { form.departure.min = form.arrival.value ? iso(addDays(parse(form.arrival.value), 1)) : ''; };
  form.arrival.addEventListener('change', () => {
    syncMin();
    if (form.arrival.value && (!form.departure.value || form.departure.value <= form.arrival.value)) form.departure.value = iso(addDays(parse(form.arrival.value), 2));
  });
  syncMin();

  let data = null, seq = 0, info = '', ikvallKvar = ikvall;
  const typer = new Set(), valda = new Set();   // valda typer och kategorier (tomt = allt)
  // Hur vill du bo? (Mattias 2026-12-04, radioknapparna typ på Lediga platser): ett val styr både filtret och fälten.
  // husvagn: campingplatser utom husbilsplatserna (T.baraHusbil) och tält, längd + bil; husbil: campingplatser utom tält,
  // längd utan bil; talt: tältplatserna; stuga, rum: de boendena; tomt = allt. karta-labb har typknapparna i stället.
  const typ = () => form.querySelector('input[name="typ"]:checked')?.value || '';
  const BARA_HUSBIL = T.baraHusbil || [];
  const fordonTyp = () => typ() === 'husvagn' || typ() === 'husbil';
  const talt = (p) => /^tält/i.test(p.title);
  // Djupet platsen behöver: husvagnen/husbilen med drag + 2 m om bilen står på platsen (på tvären, bara husvagn).
  const fordon = () => fordonTyp() ? +(form.langd?.value || 0) : 0;
  const medBil = () => !!form.bil?.checked && typ() === 'husvagn';
  const langd = () => fordon() && fordon() + (medBil() ? 2 : 0);
  const passar = (o) => { const x = storlek(o.n), L = langd(); return !L || !x || x[0] >= L; };
  const typPool = (p) => {
    switch (typ()) {
      case 'husvagn': return p.type === 'camping' && !talt(p) && !BARA_HUSBIL.includes(p.id);
      case 'husbil': return p.type === 'camping' && !talt(p);
      case 'talt': return p.type === 'camping' && talt(p);
      case 'stuga': return p.type === 'stuga';
      case 'rum': return p.type === 'rum';
      default: return true;
    }
  };
  const objs = (p) => p.objects.filter(passar);
  // Ett ledigt boende med platser på kartan där ingen räcker för längden räknas som "går inte".
  const hinder = (p) => p.price === null || !p.objects.length || objs(p).length ? null : st('forLiten', { n: langd() });
  const forLiten = (p) => !!hinder(p);

  // Väntan på bokningen (Mattias 2026-12-07): en ny sökning tar ca 3 s, högst 8 s (gränsen i includes/sok.php), en sparad
  // 2 ms. Den första halva sekunden syns inget (så blixtrar inte en sparad sökning till). Sedan: "Söker…" med snurra på
  // knappen (spärrad), en slöja med löpande stapel över kartan (prickarna kvar men bleka) och platshållarkort i listan.
  // Efter 4 s en rad om att det brukar ta 5–10 s, efter 12 s Försök igen och receptionens nummer (också vid fel).
  const knapp = form.querySelector('button[type="submit"]');
  let vantaT = [], sloja = null, sparrad = false;
  const ringHtml = () => T.telefon && T.ring ? esc(T.ring).split('{telefon}').join(`<a href="${esc(T.tel || '')}">${esc(T.telefon)}</a>`) : '';
  const hjalpHtml = (rubrik, fel) => `<div class="sok-langsam${fel ? ' sok-fel' : ''}" role="status"><b>${esc(rubrik)}</b>
    ${ringHtml() ? `<p>${ringHtml()}</p>` : ''}<button type="button" class="btn btn-ghost sok-igen">${esc(t('forsok'))}</button></div>`;
  const skelett = '<div class="sok-skelett" aria-hidden="true"><i></i><span><b></b><b></b></span><span><b></b><b></b></span></div>'.repeat(4);
  const visaSloja = (text, sub = '') => {
    if (!sloja) {
      sloja = document.createElement('div');
      sloja.className = 'sok-sloja';
      sloja.setAttribute('aria-hidden', 'true');   // listan (aria-live) säger samma sak
      sloja.innerHTML = '<div class="sok-sloja-ruta"><b></b><small></small><span class="sok-stapel"></span></div>';
      mapBox.parentElement.appendChild(sloja);
    }
    sloja.style.top = mapBox.offsetTop + 'px'; sloja.style.height = mapBox.offsetHeight + 'px';
    sloja.querySelector('b').textContent = text;
    const s = sloja.querySelector('small'); s.textContent = sub; s.hidden = !sub;
    sloja.hidden = false;
  };
  const knappTillbaka = () => {
    sparrad = false;
    if (!knapp) return;
    knapp.removeAttribute('aria-disabled');
    if (knapp.dataset.text !== undefined) { knapp.innerHTML = knapp.dataset.text; delete knapp.dataset.text; knapp.style.minWidth = ''; }
  };
  const sluta = () => {
    vantaT.forEach(clearTimeout); vantaT = [];
    root.classList.remove('soker');
    knappTillbaka();
    if (sloja) sloja.hidden = true;
  };
  const vanta = () => {
    sluta();
    sparrad = true;
    knapp?.setAttribute('aria-disabled', 'true');
    vantaT = [
      setTimeout(() => {
        root.classList.add('soker');
        if (knapp) {
          knapp.style.minWidth = knapp.offsetWidth + 'px';   // samma bredd, inget hopp
          knapp.dataset.text = knapp.innerHTML;
          knapp.innerHTML = `<span class="sok-snurra" aria-hidden="true"></span>${esc(t('soker'))}`;
        }
        visaSloja(t('vantaKarta'));
        list.innerHTML = `<p class="sok-msg sok-vanta-text">${esc(t('soker'))}</p>${skelett}`;
      }, 500),
      setTimeout(() => {
        visaSloja(t('vantaKarta'), t('vanta4'));
        const p = list.querySelector('.sok-vanta-text'); if (p) p.textContent = t('vanta4');
      }, 4000),
      setTimeout(() => {
        knappTillbaka();   // gästen kan ändra datum och söka igen
        visaSloja(t('vantaKarta'), t('langre'));
        list.innerHTML = hjalpHtml(t('langre')) + skelett;
      }, 12000),
    ];
  };

  search = async () => {
    const q = new URLSearchParams(new FormData(form));
    if (!q.get('langd') || !fordonTyp()) q.delete('langd');
    if (!q.get('typ')) q.delete('typ');
    q.delete('bil');
    if (form.bil && !form.bil.checked && typ() === 'husvagn') q.set('bil', '0');   // ikryssad är standard och syns inte i adressen
    history.replaceState(null, '', '?' + q);
    q.delete('langd'); q.delete('bil'); q.delete('typ');   // bokningen bryr sig inte om dem, de filtreras här   // bokningen bryr sig inte om längden, den filtreras här
    const my = ++seq;
    vanta();
    card.hidden = true;   // valen ligger kvar (t.ex. vid Nästa dag); prickarna också, bleka, tills svaret kommer
    try {
      const r = await fetch('/api/sok.php?' + q);
      const j = await r.json();
      if (my !== seq) return;
      if (!r.ok) throw new Error(j.kod && T[j.kod] ? t(j.kod) : (j.fel || t('fel')));
      if (ikvallKvar) {
        ikvallKvar = false;
        const min = Math.min(...j.pools.map((p) => +((p.reason || '').match(/minst\s+(\d+)\s+nätter/i) || [])[1] || Infinity));
        if (j.nights === 1 && !j.pools.some((p) => p.price !== null) && min > 1 && min <= 7) {
          form.departure.value = iso(addDays(parse(form.arrival.value), min)); syncMin(); nyaDatum();
          info = t('minNatter', { n: min });
          return search();
        }
      }
      data = j;
      const typerEl = root.querySelector('.sok-typer');
      if (typerEl) typerEl.hidden = false;
      render();
      fallIhop();
    } catch (e) {
      if (my === seq) {
        dots.innerHTML = '';   // de gamla prickarna gäller inte de nya datumen
        mapBox.parentElement.querySelectorAll('.sok-tom-karta, .sok-tips-plats').forEach((x) => { x.hidden = true; });
        list.innerHTML = hjalpHtml(e instanceof TypeError || e instanceof SyntaxError ? t('svarar') : e.message, true);
      }
    } finally {
      if (my === seq) sluta();
    }
  };

  const avTyp = (p) => typPool(p) && (!typer.size || typer.has(p.type));
  const visible = (p) => avTyp(p) && (!valda.size || valda.has(p.id));
  // Flytta vistelsen n dagar (lika många nätter) och sök igen.
  const flytta = (n) => {
    const a = addDays(parse(form.arrival.value), n), d = addDays(parse(form.departure.value), n);
    if (a < today) return;
    form.arrival.value = iso(a); form.departure.value = iso(d); syncMin(); nyaDatum(); search();
  };

  const render = () => {
    if (!data) return;
    const { arrival, departure } = data.q;
    const n = data.nights, nights = n === 1 ? t('natt1') : t('natter_n', { n });
    const pools = data.pools.filter(avTyp);
    const free = pools.filter((p) => p.price !== null && !forLiten(p)).sort((a, b) => a.price - b.price);
    const no = pools.filter((p) => p.price === null || forLiten(p));
    const datum = `${fmt(arrival)} – ${fmt(departure)}`, forst = parse(arrival) <= today;
    // Med pilarna i datumfältet (data-dagpilar, Lediga platser) står bara sammanfattningen här; karta-labb har kvar pilarna.
    let html = form.dataset.dagpilar !== undefined
      ? `<p class="sok-sum sok-sum-rad" aria-live="polite">${esc(t('avLediga', { a: free.length, b: pools.length }))}<small>${nights}</small></p>${kravRad(false)}`
      : `<div class="sok-dagar">
      <button type="button" data-dag="-1" aria-label="${esc(t('dagenFore'))}" title="${esc(t('dagenFore'))}"${forst ? ' disabled' : ''}>‹</button>
      <p class="sok-sum" aria-live="polite">${datum}<small>${nights} · ${esc(t('avLediga', { a: free.length, b: pools.length }))}</small></p>
      <button type="button" data-dag="1" aria-label="${esc(t('nastaDag'))}" title="${esc(t('nastaDag'))}">›</button></div>`;
    if (info) { html += `<p class="sok-info">${esc(info)}</p>`; info = ''; }
    if (!free.length) {
      const annat = (typer.size || typ()) && data.pools.some((p) => p.price !== null);
      html += `<div class="sok-tomt" role="status"><b>${esc(t(annat ? 'ingetValt' : 'ingetLedigt', { d: datum }))}</b>
        <p>${esc(t(annat ? 'tomtValt' : 'tomtText'))}</p></div>`;
    }
    // Varje ledigt boende: kortet (klick = visa på kartan), priset och Boka med datum, gäster och kategori (2026-12-04).
    // Namnet till vänster, pris över Boka till höger (Mattias ville ha lägre kort). Hela kortet väljer (sok-pool::after), utom Boka.
    html += free.map((p) => `
      <div class="sok-rad${valda.has(p.id) ? ' on' : ''}">
      <button type="button" class="sok-pool" data-id="${esc(p.id)}" aria-pressed="${valda.has(p.id)}">
        <span class="sok-dot z-${color(p)}" aria-hidden="true"></span>
        <span class="sok-namn"><b>${esc(tr(p.title))}</b>${p.sub ? `<small>${esc(tr(p.sub))}</small>` : ''}${objs(p).length ? `<small class="sok-valj">${esc(t('paKartan', { n: objs(p).length }))}</small>` : ''}</span>
      </button>
      <span class="sok-hoger"><span class="sok-pris"><b>${kr(p.price)}</b></span>
      <a class="btn btn-boka sok-boka" href="${esc(bokaHref(p, data.q))}" data-stat="Boka"${BOOK_EXT ? ' target="_blank" rel="noopener"' : ''}
        aria-label="${esc(t('boka') + ': ' + tr(p.title))}">${esc(t('boka'))}</a></span></div>`).join('');
    if (no.length) {
      html += `<p class="sok-rubrik">${esc(t('garInte'))}</p>`;
      html += no.map((p) => {
        const sat = /lör-lör/i.test(p.reason || '');
        return `<div class="sok-pool av"><span class="sok-dot z-${color(p)}" aria-hidden="true"></span>
          <span class="sok-namn"><b>${esc(tr(p.title))}</b><small>${esc(forLiten(p) ? hinder(p) : p.reason ? tr(p.reason) : t('fullbokat'))}</small></span>
          ${sat ? `<button type="button" class="sok-lor">${esc(t('lorLor'))}</button>` : ''}</div>`;
      }).join('');
    }
    html += `<p class="sok-not">${esc(t('prisVuxna', { n: data.q.adults }) + (data.q.childs ? t('prisBarn', { n: data.q.childs }) : '') + t('prisSlut'))}</p>`;
    list.innerHTML = html;
    drawDots();
  };

  const drawDots = () => {
    card.hidden = true;
    dots.innerHTML = data.pools.filter(visible).flatMap((p) => objs(p).map((o) =>
      `<button type="button" class="sok-prick z-${color(p)}" style="left:${o.x}%;top:${o.y}%" data-id="${esc(p.id)}" data-n="${esc(o.n)}"
        aria-label="${esc(t('plats'))} ${esc(o.n)}, ${esc(tr(p.title))}, ${kr(p.price)}"></button>`)).join('');
    mapBox.classList.toggle('har-urval', !!data);
    let tom = mapBox.parentElement.querySelector('.sok-tom-karta');
    const inga = !data.pools.some((p) => avTyp(p) && p.price !== null && !forLiten(p));
    if (inga && !tom) { tom = document.createElement('p'); tom.className = 'sok-tom-karta'; mapBox.parentElement.appendChild(tom); }
    if (tom) { tom.hidden = !inga; tom.textContent = t('kartaTom'); }
    visaTips();
    fitDots();
  };

  // Lappen "Vill du ha en viss plats? Klicka på en prick" (Mattias 2026-12-04: många missar att man kan välja plats på kartan).
  // Syns när det finns prickar och ingen ruta är öppen, tills gästen har klickat på en prick (den här besöket).
  let tips = null;
  const klickat = () => { try { return sessionStorage.getItem('dr-prick') === '1'; } catch { return false; } };
  const visaTips = () => {
    const syns = !!dots.querySelector('.sok-prick') && card.hidden && !klickat();
    if (syns && !tips) { tips = document.createElement('p'); tips.className = 'sok-tips-plats'; tips.setAttribute('role', 'note'); mapBox.parentElement.appendChild(tips); }
    if (tips) { tips.hidden = !syns; tips.textContent = t('valjPlats'); }
  };

  // Zooma så att alla synliga prickar får plats (efter sökning, typbyte eller val i listan): det största zoomsteget där
  // prickarnas ruta ryms i den del av kartan som syns, och centrera. Inga prickar = helt utzoomat.
  const fitDots = (pts = data.pools.filter(visible).flatMap(objs)) => {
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

  // Platsens storlek i rutan: "10,2 × 8,0 m (djup × bredd)" och stjärnornas förklaring.
  const storlekRad = (n, p) => {
    if (!SZ || p.type !== 'camping') return '';
    const x = storlek(n);
    if (!x) return /^tält/i.test(p.title) ? '' : `<p class="sok-storlek okand">${esc(st('okand'))}</p>`;
    const mat = x[2] ? st('storlek', { d: x[1], b: x[2] }) + ` <small>(${esc(st('djupBredd'))})</small>` : esc(st('storlekD', { d: x[1] }));
    return `<p class="sok-storlek"><b><span aria-hidden="true">📏</span> ${mat}</b>${x[3] ? `<small>* ${esc(st('sakerhet'))}</small>` : ''}${x[4] ? `<small>** ${esc(st('oregelbunden'))}</small>` : ''}</p>`;
  };

  // Före sökningen (inga datum än): platserna och stugorna på kartan efter valet (T.platser: [nr, x, y, färg, sort], ur
  // områdeskartans platser; sort camping, husbil, talt, stuga, rum), utan de som är för små för den valda längden. Kräver
  // inget anrop till bokningen. Klick visar platsens storlek.
  const PL = T.platser || [];
  const ordPlats = (sort) => sort === 'stuga' ? 'stuga' : sort === 'rum' ? 'rumEtt' : 'plats';
  const startText = list.querySelector('.sok-msg')?.textContent || '';   // "Välj datum och antal gäster …" från sidan
  const SORTER = { '': null, husvagn: ['camping'], husbil: ['camping', 'husbil'], talt: ['talt'], stuga: ['stuga'], rum: ['rum'] };
  const forhandPts = () => PL.filter(([n, , , , sort]) => (!SORTER[typ()] || SORTER[typ()].includes(sort)) && passar({ n }))
    .map(([n, x, y, c, sort]) => ({ n, x, y, c, sort }));
  forhand = () => {
    if (data || !PL.length) return;
    const pts = forhandPts();
    dots.innerHTML = pts.map((o) => `<button type="button" class="sok-prick forhand z-${o.c}" style="left:${o.x}%;top:${o.y}%" data-n="${esc(o.n)}"
      aria-label="${esc(t(ordPlats(o.sort)))} ${esc(o.n)}"></button>`).join('');
    const rad = langd() ? st('forhandAntal', { n: pts.length, l: langd() }) : fordonTyp() ? st('forhandAlla', { n: pts.length }) : '';
    list.innerHTML = (rad ? `<p class="sok-info">${esc(rad)}</p>` : '') + kravRad(true) + `<p class="sok-msg">${esc(startText)}</p>`;
    card.hidden = true;
    visaTips();
    fitDots(typ() ? pts : []);
  };
  const visaForhand = (btn) => {
    const p = PL.find(([n]) => String(n) === btn.dataset.n);
    if (!p) return;
    dots.querySelectorAll('.vald').forEach((b) => b.classList.remove('vald'));
    btn.classList.add('vald');
    card.innerHTML = `
      <button type="button" class="sok-stang" aria-label="${esc(t('stang'))}">×</button>
      <p class="eyebrow"><span class="sok-dot z-${p[3]}"></span> ${esc(t(ordPlats(p[4])))} ${esc(p[0])}</p>
      ${storlekRad(p[0], { type: p[4] === 'stuga' || p[4] === 'rum' ? p[4] : 'camping', title: p[4] === 'talt' ? 'Tält' : '' })}
      <p class="sok-sub">${esc(st('forhandKort'))}</p>`;
    card.hidden = false;
    try { sessionStorage.setItem('dr-prick', '1'); } catch {}
    visaTips();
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
      ${storlekRad(btn.dataset.n, p)}
      <p class="sok-kpris"><b>${kr(p.price)}</b> ${esc(t('for'))} ${esc(n === 1 ? t('natt1') : t('natter_n', { n }))}</p>
      ${p.fee ? `<p class="sok-sub">${esc(t('platsval', { n: kr(p.fee) }))}</p>` : ''}
      <a class="btn btn-boka" href="${esc(bokaHref(p, data.q))}" data-stat="Boka"${BOOK_EXT ? ' target="_blank" rel="noopener"' : ''}>${esc(t('boka'))}</a>
      <p class="sok-sub">${esc(t('oppnar', { d: `${fmt(data.q.arrival)} – ${fmt(data.q.departure)}` }) + (p.fee ? t('ochPlats', { n: btn.dataset.n }) : ''))}.</p>
      ${p.page ? `<a class="sok-las" href="${esc((T.sidor || {})[p.page] || '/' + p.page)}">${esc(t('lasMer', { n: tr(p.title) }))}</a>` : ''}`;
    card.hidden = false;
    try { sessionStorage.setItem('dr-prick', '1'); } catch {}
    visaTips();
  };

  form.addEventListener('submit', (e) => { e.preventDefault(); if (!sparrad && form.arrival.value && form.departure.value) search(); });
  // Längden filtrerar det som redan hämtats; ingen ny sökning. Valet står i adressen (?langd=8, ?bil=0 utan bil).
  const nyLangd = () => {
    const u = new URL(location.href);
    if (fordon()) u.searchParams.set('langd', fordon()); else u.searchParams.delete('langd');
    if (typ()) u.searchParams.set('typ', typ()); else u.searchParams.delete('typ');
    u.searchParams.delete('ekipage');
    if (form.bil && !form.bil.checked && typ() === 'husvagn') u.searchParams.set('bil', '0'); else u.searchParams.delete('bil');
    visaFordon();
    history.replaceState(null, '', u);
    for (const id of [...valda]) { const p = data?.pools.find((x) => x.id === id); if (p && (forLiten(p) || !avTyp(p))) valda.delete(id); }
    if (data) render(); else forhand();
  };
  form.langd?.addEventListener('change', nyLangd);
  form.bil?.addEventListener('change', nyLangd);
  // Fälten följer valet: längd och bil fälls ut till höger om husvagn/husbil (order efter den valda knappen; i mobilen en rad
  // under), bilrutan bara för husvagn (husbil har ingen bil på platsen). Hur djup platsen måste vara står i listan (kravRad).
  const fordonRad = root.querySelector('.sok-fordon');
  const typRadio = [...form.querySelectorAll('input[name="typ"]')];
  const visaFordon = () => {
    const bil = form.bil?.closest('label');
    if (!fordonRad) { if (bil) bil.hidden = typ() !== 'husvagn'; return; }
    const oppen = !!fordonTyp(), ord = String(typRadio.findIndex((r) => r.checked) * 2 + 1), var_ = fordonRad.classList.contains('oppen');
    if (oppen && var_ && fordonRad.style.order !== ord && !matchMedia('(max-width: 700px)').matches) {
      // Från husvagn till husbil (eller tvärtom) på datorn: en kopia fälls ihop vid den gamla knappen medan lådan fälls ut vid
      // den nya, samtidigt. Bredden i raden är då nästan densamma hela tiden, så knapparna däremellan glider i stället för att hoppa.
      document.querySelectorAll('.sok-fordon.spoke').forEach((g) => g.remove());
      const spoke = fordonRad.cloneNode(true);
      spoke.classList.add('spoke');
      spoke.inert = true;
      spoke.setAttribute('aria-hidden', 'true');
      spoke.querySelectorAll('[name]').forEach((e) => e.removeAttribute('name'));   // följer inte med i formuläret
      const s1 = spoke.querySelector('select'); if (s1) s1.value = form.langd.value;
      fordonRad.after(spoke);
      fordonRad.classList.add('utan-anim');
      fordonRad.classList.remove('oppen');
      fordonRad.style.order = ord;
      void fordonRad.offsetWidth;
      fordonRad.classList.remove('utan-anim');
      spoke.classList.remove('oppen');
      setTimeout(() => spoke.remove(), 450);
    } else if (oppen) fordonRad.style.order = ord;
    if (bil) bil.hidden = typ() !== 'husvagn';   // efter kopian, som ska ha den gamla bredden
    fordonRad.classList.toggle('oppen', oppen);
    fordonRad.inert = !oppen;
  };
  // Raden i listan om hur djupa platserna är (kort: före sökningen, där antalet redan står), med länk till Platsstorlekar.
  const kravRad = (kort) => {
    if (!fordonTyp() || !SZ) return '';
    const bilText = medBil() ? st('kravBil', { v: fordon() }) : '';
    const x = !langd() ? (typ() === 'husvagn' ? st('langdHjalp') : '')
      : kort ? (bilText ? bilText.trim().replace(/^\(|\)$/g, '') + '.' : '') : st('krav', { n: langd() }) + bilText + '.';
    return `<p class="sok-krav-rad">${x ? esc(x) + ' ' : ''}<a href="${esc(T.storlekUrl || '#')}">${esc(T.storlekNamn || '')} →</a></p>`;
  };
  typRadio.forEach((r) => r.addEventListener('change', () => {
    nyLangd();
    if (mobil.matches) r.closest('label').scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
  }));
  // Mobilen: efter en sökning fälls formuläret ihop till datumfältet (med dagspilarna) och en rad med valet, gästerna och
  // Ändra, så att kartan och listan får skärmen. Visa lediga fäller ihop det igen.
  const mobil = matchMedia('(max-width: 700px)');
  let ihopRad = null;
  const fallIhop = () => {
    if (form.dataset.dagpilar === undefined || !SZ) return;
    if (!ihopRad) {
      ihopRad = document.createElement('div');
      ihopRad.className = 'sok-ihop';
      ihopRad.innerHTML = `<span class="sok-ihop-text"></span><button type="button">${esc(st('andra'))}</button>`;
      ihopRad.querySelector('button').addEventListener('click', () => {
        form.classList.remove('ihop');
        (typRadio.find((r) => r.checked) || typRadio[0])?.focus({ preventScroll: true });
      });
      form.append(ihopRad);
    }
    const v = +form.adults.value, b = +form.childs.value, vald = typRadio.find((r) => r.checked);
    const delar = [vald?.nextElementSibling?.textContent || ''];
    if (fordon()) delar.push(st('m', { n: fordon() }) + (medBil() ? ' + ' + st('bilOrd') : ''));
    delar.push(st(v === 1 ? 'vuxen1' : 'vuxnaN', { n: v }) + (b ? ', ' + st(b === 1 ? 'barn1' : 'barnN', { n: b }) : ''));
    ihopRad.firstElementChild.textContent = delar.filter(Boolean).join(' · ');
    form.classList.toggle('ihop', mobil.matches);
  };

  visaFordon();
  // Pilarna i datumfältet (assets/js/datumval.js) flyttar vistelsen en dag; efter en sökning söks det igen direkt.
  form.addEventListener('datumval-flytta', () => { syncMin(); if (data) search(); else forhand(); });
  // Typerna: Allt tömmer valet, de andra slås av och på var för sig (flera samtidigt).
  root.querySelectorAll('.sok-typer button').forEach((b) => b.addEventListener('click', () => {
    const v = b.dataset.typ;
    if (!v) typer.clear(); else if (typer.has(v)) typer.delete(v); else typer.add(v);
    for (const id of [...valda]) if (!avTyp(data.pools.find((p) => p.id === id) || {})) valda.delete(id);
    root.querySelectorAll('.sok-typer button').forEach((x) => x.setAttribute('aria-pressed', String(x.dataset.typ ? typer.has(x.dataset.typ) : !typer.size)));
    render();
  }));
  list.addEventListener('click', (e) => {
    if (e.target.closest('.sok-igen')) { search(); return; }
    const lor = e.target.closest('.sok-lor');
    if (lor) {   // närmaste lördag från vald ankomst, en vecka
      let d = parse(form.arrival.value);
      while (d.getDay() !== 6) d = addDays(d, 1);
      form.arrival.value = iso(d); form.departure.value = iso(addDays(d, 7)); syncMin(); nyaDatum(); search();
      return;
    }
    const dag = e.target.closest('[data-dag]');
    if (dag) { flytta(Number(dag.dataset.dag)); return; }
    const b = e.target.closest('.sok-pool[data-id]');
    if (!b) return;
    if (valda.has(b.dataset.id)) valda.delete(b.dataset.id); else valda.add(b.dataset.id);
    render();
    // I mobilen ligger kartan ovanför listan: visa den, så att man ser platserna och kan klicka på en.
    if (valda.has(b.dataset.id) && matchMedia('(max-width: 960px)').matches)
      mapBox.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
  list.addEventListener('mouseover', (e) => {
    const b = e.target.closest('.sok-pool[data-id]');
    dots.querySelectorAll('.sok-prick').forEach((d) => d.classList.toggle('lys', !!b && d.dataset.id === b.dataset.id));
  });
  list.addEventListener('mouseleave', () => dots.querySelectorAll('.lys').forEach((d) => d.classList.remove('lys')));
  dots.addEventListener('click', (e) => { const b = e.target.closest('.sok-prick'); if (b) (data ? showCard : visaForhand)(b); });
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

  if (search && (root.dataset.autosok !== '0' || root.dataset.ikvall || new URLSearchParams(location.search).get('arrival'))) search();
  else if (forhand) forhand();
})();
