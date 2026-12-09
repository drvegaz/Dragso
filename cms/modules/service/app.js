// Modulen "service": appen för personalen (2.0). Läses in av app.php. SERVICE = { api, namn }.
// Vyer (adressen efter #): Mina uppgifter (#/), ett ärende med chatt (#/arende/12), Nytt ärende (#/ny) och en rutin
// med checklistan (#/rutin/3 = dagens körning, #/rutin/3/k40 = en viss körning; 2.1) och Planering för ledningen på
// datorn (#/planering, 2.3: nyckeltal, tavla per status eller per person, beslut att fatta, dagens rutiner).
// Uppdatering med polling: listan var 30:e sekund, ett öppet ärende var 5:e sekund (bara det som är nytt, efter=<id>),
// ingenting när appen ligger i bakgrunden. Inga websockets.
'use strict';
(() => {
  const app = document.getElementById('app');
  const LISTA_MS = 30000, ARENDE_MS = 5000;
  const S = {
    data: null, hamtad: 0, flik: 'arenden', visa: 'mina', vy: 'lista', sel: null,
    ar: null, med: [], senaste: 0, lastTill: 0, lage: 'intern', text: '', foto: null, meny: false, blad: null,
    toast: '', fel: '', upptagen: false, kanda: null, ny: { typ: 'fel', jag: true },
    rutin: null, rutinVal: null, hjalp: new Set(), utkast: {}, ko: Promise.resolve(),
    tillbaka: '#/', sok: '', planVy: 'tavla', efter: null,
  };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const DAGAR = ['Söndag', 'Måndag', 'Tisdag', 'Onsdag', 'Torsdag', 'Fredag', 'Lördag'];
  const MAN = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
  const STATUS = { ny: 'Ny', tilldelad: 'Tilldelad', pagar: 'Pågår', inkop: 'Väntar på inköp', klar: 'Klar', verifierad: 'Verifierad' };
  const OPPNA = ['ny', 'tilldelad', 'pagar', 'inkop'];
  const svg = (d, w = 22, extra = '') => `<svg width="${w}" height="${w}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"${extra}>${d}</svg>`;
  const ikon = {
    tillbaka: svg('<path d="M15 18l-6-6 6-6"/>'),
    tavla: svg('<rect x="3" y="4" width="5" height="16" rx="1"/><rect x="10" y="4" width="5" height="10" rx="1"/><rect x="17" y="4" width="4" height="13" rx="1"/>', 20),
    klocka: svg('<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/>', 20),
    mer: '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>',
    kamera: svg('<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>', 20),
    skicka: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
    lista: svg('<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>'),
    karta: svg('<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2zM9 4v14M15 6v14"/>'),
    plus: '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>',
    chatt: svg('<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>'),
    tillbud: svg('<path d="M12 9v4M12 17h.01M10.3 3.9 2 18a2 2 0 0 0 1.7 3h16.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>'),
  };

  class InteInloggad extends Error {}

  async function api(action, { get, body, form } = {}) {
    const opt = { method: body || form ? 'POST' : 'GET', headers: { 'X-Service': '1' }, credentials: 'same-origin' };
    if (form) opt.body = form;
    else if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    const q = new URLSearchParams({ action, ...(get || {}) });
    let r;
    try { r = await fetch(SERVICE.api + '?' + q, opt); } catch (e) { throw new Error('Ingen kontakt med servern. Har mobilen täckning?'); }
    let d = {};
    try { d = await r.json(); } catch (e) { /* inget svar som JSON */ }
    if (r.status === 401 && d.login) throw new InteInloggad();
    if (!r.ok) throw new Error(d.error || 'Något gick fel. Försök igen.');
    return d;
  }

  // ---- Hjälp ----
  const me = () => S.data.me;
  const namn = (id) => id === me().id ? 'Du' : ((S.data.personal.find((p) => p.id === id) || {}).namn || 'någon');
  const kortPlats = (p) => (S.data.val.kortnamn && S.data.val.kortnamn[p]) || p || '';
  const titel = (a) => a.typ === 'uppdrag' ? a.rubrik : [a.sak + (a.nummer ? ' ' + a.nummer : ''), a.problem].filter(Boolean).join(' – ') || 'Fel';
  const tid = (iso) => {
    if (!iso) return '';
    const d = new Date(iso), nu = new Date();
    const hm = d.toLocaleTimeString('sv-SE', { hour: '2-digit', minute: '2-digit' });
    if (d.toDateString() === nu.toDateString()) return hm;
    const igar = new Date(nu); igar.setDate(nu.getDate() - 1);
    if (d.toDateString() === igar.toDateString()) return 'i går ' + hm;
    return d.getDate() + ' ' + MAN[d.getMonth()] + ' ' + hm;
  };
  const langd = (min) => { const m = Math.abs(min); return m < 60 ? m + ' min' : m < 1440 ? Math.floor(m / 60) + ' h' + (m % 60 ? ' ' + (m % 60) + ' min' : '') : Math.floor(m / 1440) + ' d'; };
  // Minuter kvar till tidsmålet nu (servern räknade när listan eller ärendet hämtades).
  const kvar = (a) => a.kvar == null ? null : a.kvar - Math.floor((Date.now() - (a._hamtad || S.hamtad)) / 60000);
  const brattom = (a) => OPPNA.includes(a.status) && (a.akut || (kvar(a) != null && kvar(a) < 0));
  const bild = (f) => SERVICE.api + '?action=service_bild&f=' + encodeURIComponent(f);
  const rfil = (f) => SERVICE.api + '?action=service_rutinfil&f=' + encodeURIComponent(f);
  const KLARA_R = ['klar', 'kontrollerad'];
  const idag = () => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  // @Namn i en text: fetstil när namnet finns i personalen.
  const omn = (txt) => {
    let ut = esc(txt);
    for (const p of [...S.data.personal].sort((x, y) => y.namn.length - x.namn.length)) {
      const n = esc(p.namn).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      ut = ut.replace(new RegExp('(^|\\s)@' + n + '(?![\\p{L}])', 'gu'), '$1<span class="omn">@' + esc(p.namn) + '</span>');
    }
    return ut;
  };
  const visaToast = (t, ms = 4000) => {
    S.toast = t;
    ritaBevara();
    clearTimeout(visaToast.t);
    visaToast.t = setTimeout(() => { S.toast = ''; ritaBevara(); }, ms);
  };
  const mina = (a) => a.tilldelad === me().id || a.av === me().id || (a.status === 'ny' && !a.tilldelad);
  const listan = () => {
    const oppna = S.data.arenden.filter((a) => OPPNA.includes(a.status));
    if (S.flik === 'inkop') return oppna.filter((a) => a.status === 'inkop');
    return oppna.filter((a) => a.status !== 'inkop' && (S.visa === 'alla' || mina(a)));
  };
  const nyttForMig = (a, d) => ['ny', 'tilldelad'].includes(a.status) && (a.tilldelad === d.me.id || !a.tilldelad);
  // Det som väntar på mig (siffran på ikonen): olästa meddelanden och nya ärenden som är mina eller som vem som helst kan ta.
  const vantar = (d) => d.arenden.filter((a) => OPPNA.includes(a.status) && (a.olasta > 0 || nyttForMig(a, d)));

  // ---- Hämta ----
  async function laddaLista(tyst) {
    try {
      const d = await api('service_lista');
      const nyckel = (a) => a.id + ':' + a.antal + ':' + a.status;
      // Det man själv just har skapat (t.ex. ett ärende från en rutin) aviseras inte.
      const nytt = S.kanda ? d.arenden.filter((a) => nyttForMig(a, d) && !S.kanda.has(nyckel(a)) && !(a.skapad_av === d.me.id && a.antal <= 1)) : [];
      S.kanda = new Set(d.arenden.map(nyckel));
      const antal = vantar(d).length;
      if (navigator.setAppBadge) navigator.setAppBadge(antal).catch(() => {});
      document.title = (antal ? '(' + antal + ') ' : '') + d.namn;
      S.data = d;
      S.hamtad = Date.now();
      S.fel = '';
      if (nytt.length) {
        const a = nytt[0];
        visaToast((a.antal > 1 ? 'Anmält igen: ' : a.typ === 'uppdrag' ? 'Nytt uppdrag: ' : 'Nytt ärende: ') + titel(a) + (nytt.length > 1 ? ' (och ' + (nytt.length - 1) + ' till)' : ''), 6000);
        if (navigator.vibrate) navigator.vibrate([150, 80, 150]);
      } else if (!tyst || S.vy === 'lista' || S.vy === 'planering') ritaBevara();
    } catch (e) {
      if (e instanceof InteInloggad) { S.data = null; S.kanda = null; ritaLogin(); return; }
      if (!tyst) { S.fel = e.message; S.data ? rita() : ritaFel(e.message); }
    }
  }

  async function oppnaArende(id) {
    Object.assign(S, { sel: id, ar: null, med: [], senaste: 0, lastTill: 0, meny: false, blad: null, text: '', foto: null, lage: 'intern' });
    rita();
    try {
      const d = await api('service_arende', { get: { id } });
      if (S.sel !== id) return;
      S.ar = { ...d.arende, _hamtad: Date.now() };
      S.med = d.arende.meddelanden;
      S.senaste = S.med.length ? S.med[S.med.length - 1].id : 0;
      if (S.efter === 'tilldela' && S.data.ledning && OPPNA.includes(S.ar.status)) S.blad = { typ: 'tilldela' };
      S.efter = null;
      rita();
      tillBotten();
      markeraLast();
    } catch (e) {
      if (e instanceof InteInloggad) { ritaLogin(); return; }
      S.fel = e.message;
      rita();
    }
  }

  // Det som hänt i det öppna ärendet sedan senaste meddelandet.
  async function hamtaNytt(alltid) {
    if (S.vy !== 'arende' || !S.ar || (S.upptagen && !alltid)) return;
    const id = S.sel;
    try {
      const d = await api('service_nytt', { get: { id, efter: S.senaste } });
      if (S.sel !== id || !S.ar) return;
      const nere = narBotten();
      const fore = JSON.stringify([S.ar.status, S.ar.tilldelad, S.ar.av, S.ar.prio]);
      S.ar = { ...S.ar, ...d.arende, _hamtad: Date.now() };
      const nya = d.meddelanden.filter((m) => m.id > S.senaste);
      if (nya.length || fore !== JSON.stringify([S.ar.status, S.ar.tilldelad, S.ar.av, S.ar.prio])) {
        S.med = S.med.concat(nya);
        if (nya.length) S.senaste = nya[nya.length - 1].id;
        ritaBevara();
        if (nere && nya.length) tillBotten();
        markeraLast();
      }
    } catch (e) {
      if (e instanceof InteInloggad) ritaLogin();
    }
  }

  function markeraLast() {
    if (!S.senaste || S.senaste <= S.lastTill || document.hidden) return;
    S.lastTill = S.senaste;
    api('service_last', { body: { id: S.sel, till: S.senaste } }).catch(() => {});
    const a = S.data && S.data.arenden.find((x) => x.id === S.sel);
    if (a) a.olasta = 0;
  }

  const narBotten = () => window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 120;
  const tillBotten = () => requestAnimationFrame(() => window.scrollTo(0, document.documentElement.scrollHeight));

  // ---- Rita ----
  function ritaLogin(fel) {
    app.innerHTML = `<main class="login"><h1>${esc(SERVICE.namn)}</h1><p>Logga in med din kod på 8 siffror.</p>
      <form id="loginForm"><label class="sr" for="kod">Kod</label>
      <input id="kod" inputmode="numeric" autocomplete="one-time-code" maxlength="9" placeholder="•••• ••••" required>
      <button class="knapp">Logga in</button>${fel ? `<p class="fel" role="alert">${esc(fel)}</p>` : ''}</form></main>`;
    document.getElementById('kod').focus();
  }
  function ritaFel(t) {
    app.innerHTML = `<main class="login"><h1>${esc(SERVICE.namn)}</h1><p class="fel" role="alert">${esc(t)}</p><button class="knapp" data-a="ladda">Försök igen</button></main>`;
  }

  function rita() {
    if (!S.data) return;
    if (S.vy === 'arende') app.innerHTML = ritaArende();
    else if (S.vy === 'rutin') app.innerHTML = ritaRutin();
    else if (S.vy === 'ny') app.innerHTML = ritaNy();
    else if (S.vy === 'planering') app.innerHTML = ritaPlanering();
    else app.innerHTML = ritaLista();
    document.body.classList.toggle('bred', S.vy === 'planering');
    if (S.toast) app.insertAdjacentHTML('beforeend', `<div class="toast${S.blad ? ' topp' : S.vy === 'arende' || S.vy === 'rutin' ? ' hog' : ''}" role="status">${esc(S.toast)}</div>`);
    if (S.blad) { app.insertAdjacentHTML('beforeend', ritaBlad()); if (S.blad.typ === 'signera') startaSignatur(); }
    const ta = document.getElementById('meddelande');
    if (ta) { ta.value = S.text; vaxa(ta); }
  }
  // Rita om utan att tappa det man skriver eller var man är på sidan.
  function ritaBevara() {
    const ak = document.activeElement, id = ak && ak.id, pos = ak && ak.selectionStart, y = window.scrollY;
    const blad = document.getElementById('bladtext');
    const bladText = blad ? blad.value : null;
    rita();
    window.scrollTo(0, y);
    const nyBlad = document.getElementById('bladtext');
    if (nyBlad && bladText != null) nyBlad.value = bladText;
    const el = id && document.getElementById(id);
    if (el) { el.focus(); if (pos != null && el.setSelectionRange) try { el.setSelectionRange(pos, pos); } catch (e) { /* inte ett textfält */ } }
  }

  function kortHtml(a) {
    const k = kvar(a);
    const akut = brattom(a);
    const topp = akut
      ? `<span class="akutrad">${a.akut ? 'Akut' : 'Över tidsmålet'}${k != null ? ' · ' + (k >= 0 ? langd(k) + ' kvar' : langd(k) + ' över') : ''}</span>`
      : `<span class="bricka st-${a.status}">${STATUS[a.status]}</span>`;
    const kalla = a.kalla === 'gast' ? 'Gäst via QR' : a.typ === 'uppdrag' ? 'Uppdrag' : 'Personal';
    const meta = (!akut && a.mal && OPPNA.includes(a.status) ? 'Mål: ' + langd(a.mal) : kalla) + (a.olasta ? ` <span class="olast" aria-label="${a.olasta} olästa">${a.olasta}</span>` : '');
    const v = vemHar(a);
    const sub = [kortPlats(a.plats), a.typ === 'uppdrag' && a.text ? a.text.split('\n')[0].slice(0, 60) : '', a.antal > 1 ? a.antal + ' anmälningar' : ''].filter(Boolean).join(' · ');
    return `<a class="kort${akut ? ' akut' : ''}${OPPNA.includes(a.status) ? '' : ' klar'}" href="#/arende/${a.id}">
      <span class="rad">${topp}<span class="meta">${meta}</span></span>
      <span class="titel">${esc(titel(a))}</span>${sub ? `<span class="sub">${esc(sub)}</span>` : ''}${v ? `<span class="vem${v.jag ? ' jag' : ''}"><span class="ini" aria-hidden="true">${esc(v.ini)}</span>${esc(v.text)}</span>` : ''}</a>`;
  }

  // Vem som har ärendet, för kortet i listan: den som tagit det, fått det, väntar på inköp eller gjorde det klart.
  function vemHar(a) {
    let id = '', text = '';
    if (a.status === 'pagar' && a.av) { id = a.av; text = id === me().id ? 'Du har tagit det' : namn(id) + ' har tagit det'; }
    else if (a.status === 'tilldelad' && a.tilldelad) { id = a.tilldelad; text = id === me().id ? 'Tilldelat dig' : 'Tilldelat ' + namn(id); }
    else if (a.status === 'inkop' && (a.av || a.tilldelad)) { id = a.av || a.tilldelad; text = (id === me().id ? 'Du' : namn(id)) + ' väntar på inköp'; }
    else if (!OPPNA.includes(a.status) && a.av) { id = a.av; text = 'Klart av ' + (id === me().id ? 'dig' : namn(id)); }
    if (!id) return null;
    const p = S.data.personal.find((x) => x.id === id);
    return { text, jag: id === me().id, ini: ((p && p.namn) || '?').trim().charAt(0).toUpperCase() };
  }

  // En rutin i listan: status, förlopp och när den ska vara klar.
  function rutinKort(r) {
    const k = r.korning;
    const klara = k ? k.klara : 0, totalt = k ? k.totalt : r.totalt;
    const klar = KLARA_R.includes(r.status);
    const topp = r.sen ? `<span class="akutrad">Sen · klar senast ${esc(r.senast)}</span>`
      : klar ? `<span class="bricka st-klar">${r.status === 'kontrollerad' ? 'Kontrollerad' : 'Klar ' + esc(tid(k.klar))}</span>`
      : r.status === 'pagar' ? '<span class="bricka st-pagar">Pågår</span>'
      : `<span class="bricka">${r.behov ? 'Vid behov' : 'Inte påbörjad'}</span>`;
    const nar = klar ? (k.klar_namn ? 'Signerad av ' + (k.klar_namn === me().namn ? 'dig' : k.klar_namn) : '') + (r.kontroll && r.status === 'klar' ? ' · väntar på kontroll' : '')
      : [r.plats, r.senast ? 'klar senast ' + r.senast : r.start ? 'startar ' + r.start : '', !k ? totalt + ' steg' : ''].filter(Boolean).join(' · ');
    return `<a class="kort rutin${r.sen ? ' akut' : ''}${klar ? ' klar' : ''}" href="#/rutin/${r.id}">
      <span class="rad">${topp}<span class="meta">${k ? `<b class="antal">${klara}/${totalt}</b>` : ''}${k && k.avvikelser ? ` <span class="bricka st-akut">${k.avvikelser} avvikelse${k.avvikelser > 1 ? 'r' : ''}</span>` : ''}</span></span>
      <span class="titel">${esc(r.namn)}</span>${nar ? `<span class="sub">${esc(nar)}</span>` : ''}
      ${k && !klar ? `<span class="stapel" aria-hidden="true"><span style="width:${totalt ? Math.round(klara / totalt * 100) : 0}%"></span></span>` : ''}</a>`;
  }

  function ritaLista() {
    const d = S.data;
    const oppna = d.arenden.filter((a) => OPPNA.includes(a.status));
    const nMina = oppna.filter((a) => a.status !== 'inkop' && mina(a)).length;
    const nAlla = oppna.filter((a) => a.status !== 'inkop').length;
    const nInkop = oppna.filter((a) => a.status === 'inkop').length;
    const olasta = d.arenden.filter((a) => a.olasta > 0).length;
    const lista = listan();
    let innehall;
    const rutiner = d.rutiner || [];
    const minaR = rutiner.filter((r) => r.min && !r.behov);
    const nRutiner = minaR.filter((r) => !KLARA_R.includes(r.status)).length;
    if (S.flik === 'rutiner') {
      const visa = S.visa === 'alla' ? rutiner.filter((r) => !r.behov || r.korning) : rutiner.filter((r) => r.min && (!r.behov || r.korning));
      const behov = rutiner.filter((r) => r.behov && !r.korning);
      innehall = visa.length ? visa.map(rutinKort).join('') : `<p class="tomt">${S.visa === 'alla' ? 'Inga rutiner i dag.' : 'Du har inga rutiner i dag.'}</p>`;
      if (behov.length) innehall += '<h2>Vid behov</h2>' + behov.map(rutinKort).join('');
    } else {
      const tomt = S.flik === 'inkop' ? 'Inget väntar på inköp.' : S.visa === 'mina' ? 'Du har inga ärenden just nu.' : 'Inga öppna ärenden.';
      innehall = lista.length ? lista.map(kortHtml).join('') : `<p class="tomt">${tomt}</p>`;
      if (S.flik === 'arenden') {
        const klara = d.arenden.filter((a) => !OPPNA.includes(a.status) && (S.visa === 'alla' || a.av === me().id));
        const dagens = minaR.filter((r) => !KLARA_R.includes(r.status));
        if (dagens.length && S.visa === 'mina') innehall += '<h2>Dagens rutiner</h2>' + dagens.slice(0, 4).map(rutinKort).join('');
        if (klara.length) innehall += '<h2>Klara senaste dagarna</h2>' + klara.slice(0, 8).map(kortHtml).join('');
      }
    }
    const flikar = [['arenden', 'Ärenden', nMina], ['rutiner', 'Rutiner', nRutiner], ...(d.inkop ? [['inkop', 'Inköp', nInkop]] : [])];
    const visaFilter = S.flik === 'arenden' ? nAlla !== nMina : S.flik === 'rutiner' && rutiner.some((r) => !r.min && !r.behov);
    const [fMina, fAlla] = S.flik === 'rutiner' ? [minaR.length, rutiner.filter((r) => !r.behov).length] : [nMina, nAlla];
    return `<header class="topp"><div class="rad"><div><p>${esc(DAGAR[new Date().getDay()])} · ${esc(d.me.namn)} · ${esc(d.me.rollNamn)}</p><h1>Mina uppgifter</h1></div>
        <div class="toppknappar">${d.ledning ? `<a class="rund" href="#/planering" aria-label="Planering" title="Planering">${ikon.tavla}</a>` : ''}<button class="rund" data-a="olasta" aria-label="${olasta ? olasta + ' ärenden med olästa meddelanden' : 'Inga olästa meddelanden'}">${ikon.klocka}${olasta ? `<span class="prick">${olasta}</span>` : ''}</button></div></div>
      <div class="segment" role="group" aria-label="Visa">${flikar.map(([id, t, n]) => `<button data-flik="${id}" aria-pressed="${S.flik === id}">${t} · ${n}</button>`).join('')}</div>
      ${visaFilter ? `<div class="filter" role="group" aria-label="Vems"><button data-visa="mina" aria-pressed="${S.visa === 'mina'}">Mina · ${fMina}</button><button data-visa="alla" aria-pressed="${S.visa === 'alla'}">${S.flik === 'rutiner' ? 'Alla' : 'Alla öppna'} · ${fAlla}</button></div>` : ''}
      ${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}</header>
      <main class="lista">${innehall}<p class="fot">${esc(d.namn)} · <button class="lank" data-a="loggaut">Logga ut</button></p></main>
      ${ritaNav()}`;
  }

  // ---- Planering (2.3): ledningens överblick på datorn ----
  const veckonr = (d) => {
    const t = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
    t.setUTCDate(t.getUTCDate() + 4 - (t.getUTCDay() || 7));
    return Math.ceil(((t - Date.UTC(t.getUTCFullYear(), 0, 1)) / 86400000 + 1) / 7);
  };
  const traff = (a) => {
    const q = S.sok.trim().toLowerCase();
    if (!q) return true;
    const vem = [a.tilldelad, a.av].filter(Boolean).map(namn).join(' ');
    return [titel(a), a.plats, kortPlats(a.plats), a.text, a.nummer, vem, '#' + a.id].join(' ').toLowerCase().includes(q);
  };
  // Det som väntar på ledningen: över tidsmålet eller akut, klart men inte verifierat, rutiner att kontrollsignera.
  function beslut(d) {
    const ut = [];
    for (const a of d.arenden) {
      if (brattom(a)) {
        const k = kvar(a);
        ut.push({ typ: 'akut', a, etikett: (a.akut ? 'Akut' : 'Eskalerat · över tidsmålet') + (k != null && k < 0 ? ' · ' + langd(k) + ' över' : k != null ? ' · ' + langd(k) + ' kvar' : '') });
      } else if (a.status === 'klar') ut.push({ typ: 'verifiera', a, etikett: 'Klart · väntar på verifiering' });
    }
    for (const r of d.rutiner || []) if (r.kontroll && r.status === 'klar') ut.push({ typ: 'kontroll', r, etikett: 'Rutin · väntar på kontrollsignering' });
    return ut;
  }
  function planKort(a) {
    const k = kvar(a), akut = brattom(a), v = vemHar(a);
    const topp = akut ? `<span class="pk-akut">${a.akut ? 'Akut' : 'Över tidsmålet'}${k != null ? ' · ' + (k >= 0 ? langd(k) + ' kvar' : langd(k) + ' över') : ''}</span>` : '';
    const kalla = a.kalla === 'gast' ? 'Gäst via QR' : a.typ === 'uppdrag' ? 'Uppdrag' : 'Personal';
    const sub = [kortPlats(a.plats), kalla, a.antal > 1 ? a.antal + ' anmälningar' : '', a.olasta ? a.olasta + ' olästa' : ''].filter(Boolean).join(' · ');
    const nere = v ? `<span class="pk-vem${v.jag ? ' jag' : ''}">${esc(v.text)}${!akut && a.mal && a.status !== 'inkop' ? ' · mål ' + esc(langd(a.mal)) : ''}</span>`
      : a.status === 'ny' && S.data.ledning ? `<button class="pk-tilldela" data-tilldela="${a.id}">Tilldela</button>`
      : !akut && a.mal ? `<span class="pk-vem">Mål ${esc(langd(a.mal))}</span>` : '';
    return `<div class="pkort${akut ? ' akut' : ''}">${topp}<a class="pk-titel" href="#/arende/${a.id}">${esc(titel(a))}</a>
      <span class="pk-sub">${esc(sub)}</span>${a.status === 'inkop' ? '<span class="bricka st-inkop">Väntar på inköp</span>' : ''}${nere}</div>`;
  }
  function ritaPlanering() {
    const d = S.data;
    const oppna = d.arenden.filter((a) => OPPNA.includes(a.status));
    const synliga = oppna.filter(traff).sort((x, y) => (brattom(y) - brattom(x)) || (x.prio || 9) - (y.prio || 9) || x.id - y.id);
    const rutiner = (d.rutiner || []).filter((r) => !r.behov || r.korning);
    const rKlara = rutiner.filter((r) => KLARA_R.includes(r.status)).length;
    const bes = beslut(d);
    const nAkut = oppna.filter(brattom).length;
    let kolumner;
    if (S.planVy === 'personal') {
      const har = (a) => a.status === 'pagar' || a.status === 'inkop' ? (a.av || a.tilldelad) : a.tilldelad;
      kolumner = [['', 'Ingen har det än'], ...d.personal.map((p) => [p.id, p.id === me().id ? p.namn + ' (du)' : p.namn])]
        .map(([id, t]) => [t, synliga.filter((a) => (har(a) || '') === id)])
        .filter(([, l], i) => i === 0 || l.length);
    } else {
      kolumner = ['ny', 'tilldelad', 'pagar', ...(d.inkop ? ['inkop'] : [])].map((st) => [STATUS[st], synliga.filter((a) => a.status === st)]);
    }
    const tavla = kolumner.map(([t, l]) => `<section class="pkol"><h2>${esc(t)} · ${l.length}</h2>${l.length ? l.map(planKort).join('') : '<p class="pk-tom">Inget här.</p>'}</section>`).join('');
    const besHtml = bes.length ? bes.map((b) => {
      if (b.typ === 'kontroll') {
        const href = '#/rutin/' + b.r.id + (b.r.korning ? '/k' + b.r.korning.id : '');
        return `<div class="beslut"><p class="be-etikett">${esc(b.etikett)}</p><p class="be-titel">${esc(b.r.namn)}</p>
          <p class="be-sub">${esc(b.r.korning && b.r.korning.klar_namn ? 'Signerad av ' + b.r.korning.klar_namn : '')}</p><div class="be-knappar"><a class="knapp" href="${href}">Kontrollsignera</a></div></div>`;
      }
      const a = b.a, v = vemHar(a);
      const knappar = b.typ === 'verifiera'
        ? `<button class="knapp" data-verifiera="${a.id}">Verifiera</button><a class="knapp ram" href="#/arende/${a.id}">Öppna</a>`
        : a.status === 'ny' && !a.tilldelad ? `<button class="knapp" data-tilldela="${a.id}">Tilldela</button><a class="knapp ram" href="#/arende/${a.id}">Öppna</a>`
        : `<a class="knapp ram" href="#/arende/${a.id}">Öppna</a>`;
      return `<div class="beslut${b.typ === 'akut' ? ' akut' : ''}"><p class="be-etikett">${esc(b.etikett)}</p><p class="be-titel">${esc(titel(a))}</p>
        <p class="be-sub">${esc([kortPlats(a.plats), v ? v.text : ''].filter(Boolean).join(' · '))}</p><div class="be-knappar">${knappar}</div></div>`;
    }).join('') : '<p class="pk-tom">Inget väntar på beslut.</p>';
    const rutRad = (r) => {
      const k = r.korning, klar = KLARA_R.includes(r.status);
      const [cls, txt] = klar ? ['klar', r.status === 'kontrollerad' ? 'Kontrollerad' : 'Klar ' + tid(k.klar)]
        : r.sen ? ['sen', 'Sen · klar senast ' + r.senast]
        : r.status === 'pagar' ? ['pagar', k.klara + '/' + k.totalt]
        : ['ej', r.senast ? 'Klar senast ' + r.senast : r.start ? 'Startar ' + r.start : 'I dag'];
      return `<a class="prutin" href="#/rutin/${r.id}"><span class="prick ${cls}" aria-hidden="true"></span><span class="pr-namn">${esc(r.namn)}</span><span class="pr-nar ${cls}">${esc(txt)}</span></a>`;
    };
    const nu = new Date();
    const sida = (h, t, a, cur) => `<${h ? 'a href="' + h + '"' : 'button data-a="' + a + '"'}${cur ? ' aria-current="page"' : ''}>${t}</${h ? 'a' : 'button'}>`;
    return `<div class="plan">
      <aside class="plansida"><p class="plannamn">${esc(d.namn)}</p>
        <nav aria-label="Serviceappen">${sida('#/planering', 'Planering', '', true)}${sida('', 'Ärenden', 'till-arenden')}${sida('', 'Rutiner', 'till-rutiner')}${d.inkop ? sida('', 'Inköp', 'till-inkop') : ''}</nav>
        <p class="planvem">${esc(d.me.namn)} · ${esc(d.me.rollNamn)}<br><button class="lank" data-a="loggaut">Logga ut</button></p></aside>
      <div class="planyta">
        <header class="planhuvud"><div><p>${esc(DAGAR[nu.getDay()])} · vecka ${veckonr(nu)}</p><h1>Planering</h1></div>
          <div class="planverktyg"><label class="sr" for="plansok">Sök</label><input id="plansok" type="search" placeholder="Sök ärende, plats eller person" value="${esc(S.sok)}" autocomplete="off">
            <div class="segment" role="group" aria-label="Visa tavlan"><button data-planvy="tavla" aria-pressed="${S.planVy === 'tavla'}">Status</button><button data-planvy="personal" aria-pressed="${S.planVy === 'personal'}">Personal</button></div>
            <button class="knapp" data-a="ny">+ Nytt ärende</button></div></header>
        ${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}
        <section class="nyckeltal" aria-label="Läget">
          <div><p>Öppna ärenden</p><b>${oppna.length}</b></div>
          <div class="${nAkut ? 'akut' : ''}"><p>Akuta / över tidsmål</p><b>${nAkut}</b></div>
          <div><p>Rutiner i dag</p><b>${rKlara} / ${rutiner.length}</b></div>
          <div><p>Beslut väntar</p><b>${bes.length}</b></div></section>
        <div class="planrad">
          <div class="tavla" style="--kol:${kolumner.length}">${tavla}</div>
          <aside class="plankol">
            <section class="pruta"><h2>Beslut att fatta</h2>${besHtml}</section>
            <section class="pruta"><h2>Dagens rutiner</h2>${rutiner.length ? rutiner.map(rutRad).join('') : '<p class="pk-tom">Inga rutiner i dag.</p>'}</section>
          </aside></div>
        ${S.sok.trim() && !synliga.length ? '<p class="pk-tom">Inga öppna ärenden matchar sökningen.</p>' : ''}
      </div></div>`;
  }

  function ritaNav() {
    const b = (a, ik, t, cur) => `<button data-a="${a}"${cur ? ' aria-current="page"' : ''}>${ik}${t}</button>`;
    return `<nav class="botten" aria-label="Meny"><div>${b('hem', ikon.lista, 'Uppgifter', true)}${b('snart-karta', ikon.karta, 'Karta')}
      <button class="plus" data-a="ny" aria-label="Nytt ärende">${ikon.plus}</button>${b('snart-chatt', ikon.chatt, 'Chatt')}${b('snart-tillbud', ikon.tillbud, 'Tillbud')}</div></nav>`;
  }

  // Vad man kan göra med ärendet just nu: [huvudknapp, andraknapp, menyval]. Varje val = [steg, text].
  function valFor(a) {
    const jag = me().id, led = S.data.ledning, inkop = S.data.inkop;
    let hv = null, an = null;
    const meny = [];
    if (a.status === 'ny' || a.status === 'tilldelad') {
      hv = !a.tilldelad || a.tilldelad === jag || led ? ['ta', 'Jag tar det'] : null;
      an = ['klar', 'Markera klar'];
      if (a.tilldelad === jag) meny.push(['slapp', 'Släpp ärendet']);
    } else if (a.status === 'pagar') {
      hv = a.av === jag ? ['klar', 'Markera klar'] : ['overta', 'Ta över'];
      an = a.av === jag ? (inkop ? ['inkop', 'Begär inköp'] : null) : ['klar', 'Markera klar'];
      if (a.av === jag || led) meny.push(['slapp', 'Släpp ärendet']);
    } else if (a.status === 'inkop') {
      hv = ['kopt', 'Köpt'];
      an = ['klar', 'Markera klar'];
    } else {
      hv = a.status === 'klar' && led ? ['verifiera', 'Verifiera'] : null;
      an = ['oppna', 'Öppna igen'];
    }
    if (['ny', 'tilldelad', 'pagar'].includes(a.status) && inkop && !(an && an[0] === 'inkop')) meny.push(['inkop', 'Begär inköp']);
    if (led && OPPNA.includes(a.status)) meny.push(['tilldela', 'Ge till …'], ['prio', 'Prioritet …']);
    return [hv, an, meny];
  }

  function ritaArende() {
    const a = S.ar || S.data.arenden.find((x) => x.id === S.sel);
    const tillbaka = `<button class="tillbaka" data-a="hem" aria-label="Tillbaka till Mina uppgifter">${ikon.tillbaka}</button>`;
    if (!a) return `<div class="arende"><header class="ahuvud"><div class="rad">${tillbaka}<div><h1>Ärendet</h1></div></div></header>
      <main class="tidslinje">${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : '<p class="tomt">Laddar …</p>'}</main></div>`;
    const [hv, an, meny] = valFor(a);
    const k = kvar(a);
    const oppen = OPPNA.includes(a.status);
    const kalla = a.kalla === 'gast' ? 'Gäst via QR' : a.typ === 'uppdrag' ? 'Uppdrag från ' + (a.skapad_av ? namn(a.skapad_av) : 'ledningen') : 'Lagt till av ' + (a.skapad_av ? namn(a.skapad_av) : 'personalen');
    const chips = [
      a.plats ? `<span>${esc([kortPlats(a.plats), a.typ === 'fel' && a.nummer ? 'nr ' + a.nummer : ''].filter(Boolean).join(' · '))}</span>` : '',
      a.antal > 1 ? `<span>${a.antal} anmälningar</span>` : '',
      `<span class="bricka st-${a.status}">${STATUS[a.status]}</span>`,
      a.tilldelad && a.status !== 'pagar' && oppen ? `<span>Till ${a.tilldelad === me().id ? 'dig' : esc(namn(a.tilldelad))}</span>` : '',
      a.status === 'pagar' && a.av ? `<span>${esc(namn(a.av))} gör det</span>` : '',
      a.prio > 1 ? `<span>Prioritet ${a.prio}</span>` : '',
      oppen && k != null ? `<span${k < 0 ? ' class="bricka st-akut"' : ''}>${k >= 0 ? langd(k) + ' kvar' : langd(k) + ' över tidsmålet'}</span>` : '',
    ].join('');
    const knapp = (v, ram) => v ? `<button class="knapp${ram ? ' ram' : ''}" data-steg="${v[0]}"${S.upptagen ? ' disabled' : ''}>${esc(v[1])}</button>` : '';
    const givet = !hv && (a.status === 'ny' || a.status === 'tilldelad') ? `<p class="info">Givet till ${esc(namn(a.tilldelad))}.</p>` : '';
    return `<div class="arende"><header class="ahuvud"><div class="rad">${tillbaka}
        <div><p>#${a.id} · ${esc(kalla)} · ${esc(tid(a.skapad))}</p><h1>${esc(titel(a))}</h1></div>
        ${a.akut && oppen ? '<span class="bricka st-akut">AKUT</span>' : ''}</div>
      <div class="chips">${chips}</div>${givet}
      <div class="knappar">${knapp(hv)}${knapp(an, true)}${meny.length ? `<button class="knapp mer" data-a="meny" aria-label="Fler val" aria-expanded="${S.meny}">${ikon.mer}</button>` : ''}</div>
      ${S.meny ? `<div class="meny" role="menu">${meny.map(([v, t]) => `<button role="menuitem" data-steg="${v}">${esc(t)}</button>`).join('')}</div>` : ''}
      ${S.fel && !S.blad ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}</header>
      <main class="tidslinje" aria-live="polite">${S.ar ? ritaTidslinje(S.ar) : '<p class="tomt">Laddar …</p>'}</main>
      ${S.ar ? ritaSkriv(S.ar) : ''}</div>`;
  }

  const fotonHtml = (filer) => filer && filer.length ? `<div class="foton">${filer.map((f) => `<a href="${esc(bild(f))}" target="_blank" rel="noopener"><img src="${esc(bild(f))}" alt="Foto" loading="lazy"></a>`).join('')}</div>` : '';

  function ritaTidslinje(a) {
    const rader = [];
    for (const x of a.anmalningar || []) rader.push({ tid: x.tid, sort: 0, html: `<div class="bubbla"><p class="vem">Gäst${x.namn ? ' · ' + esc(x.namn) : ''} · ${esc(tid(x.tid))}</p>
      <p class="txt">${x.text ? esc(x.text) : 'Anmälde felet.'}</p>${fotonHtml(x.bilder)}</div>` });
    const kopt = S.med.some((m) => m.handelse === 'kopt');
    for (const m of S.med) {
      const egen = m.avsandare === me().id;
      const vem = egen ? 'Du' : esc(m.avsandare_namn || 'Någon');
      const nar = esc(tid(m.skapad));
      let html;
      if (m.typ === 'system') {
        html = `<p class="system">${esc(m.text)}${m.avsandare_namn ? ' · ' + vem : ''} · ${nar}</p>`;
      } else if (m.handelse === 'inkop') {
        html = `<div class="bubbla${egen ? ' egen' : ''}"><p class="vem">Inköp · ${vem} · ${nar}</p><p class="txt stor">${esc(m.text)}</p>
          <span class="bricka ${kopt ? 'st-klar">Köpt' : 'st-inkop">Väntar på inköp'}</span></div>`;
      } else if (m.handelse === 'klar') {
        html = `<div class="bubbla klarkort${egen ? ' egen' : ''}"><p class="vem">Markerade klar · ${vem} · ${nar}</p>${m.text ? `<p class="txt">${omn(m.text)}</p>` : ''}${fotonHtml(m.bilagor)}</div>`;
      } else if (m.typ === 'gast') {
        html = `<div class="bubbla gast${egen ? ' egen' : ''}"><p class="vem">Till gästen · ${vem} · ${nar}</p>${m.text ? `<p class="txt">${esc(m.text)}</p>` : ''}${fotonHtml(m.bilagor)}</div>`;
      } else {
        html = `<div class="bubbla intern${egen ? ' egen' : ''}"><p class="vem">${egen ? 'Intern anteckning · Du' : 'Intern · ' + vem} · ${nar}</p>${m.text ? `<p class="txt">${omn(m.text)}</p>` : ''}${fotonHtml(m.bilagor)}</div>`;
      }
      rader.push({ tid: m.skapad, sort: 1, html });
    }
    rader.sort((x, y) => (new Date(x.tid) - new Date(y.tid)) || (x.sort - y.sort));
    return (a.text ? `<div class="beskrivning">${esc(a.text)}</div>` : '') + rader.map((r) => r.html).join('');
  }

  function ritaSkriv(a) {
    const gast = (a.anmalningar || []).length > 0;
    if (!gast && S.lage === 'gast') S.lage = 'intern';
    const hjalp = S.lage === 'gast' ? (a.epost ? `Skickas med e-post till ${a.epost === 1 ? 'gästen' : a.epost + ' gäster'} och sparas i ärendet.`
      : a.kontakt ? 'Gästen lämnade ingen e-post, bara telefon. Sparas i ärendet; ring om det behövs.' : 'Gästen lämnade ingen kontaktuppgift. Sparas i ärendet.') : '';
    const forslag = mentionForslag();
    return `<footer class="skriv">
      ${gast ? `<div class="lagen" role="group" aria-label="Vem ser meddelandet"><button data-lage="intern" aria-pressed="${S.lage === 'intern'}">Intern</button><button class="gastlage" data-lage="gast" aria-pressed="${S.lage === 'gast'}">Till gästen</button>${hjalp ? `<small>${esc(hjalp)}</small>` : ''}</div>` : ''}
      ${forslag.length ? `<div class="forslag" aria-label="Nämn någon">${forslag.map((p) => `<button data-namn="${esc(p.namn)}">@${esc(p.namn)}</button>`).join('')}</div>` : ''}
      ${S.foto ? `<div class="bifogat"><img src="${esc(S.foto.url)}" alt="">Foto bifogat <button class="lank" data-a="tabortfoto">Ta bort</button></div>` : ''}
      <div class="skrivrad">
        <label class="rund" title="Bifoga foto">${ikon.kamera}<span class="sr">Bifoga foto</span><input id="fotoval" type="file" accept="image/*" class="sr"></label>
        <label for="meddelande" class="sr">Meddelande</label>
        <textarea id="meddelande" rows="1" placeholder="${S.lage === 'gast' ? 'Skriv till gästen …' : 'Skriv ett meddelande … (@ för att nämna någon)'}" maxlength="1000"></textarea>
        <button class="skicka" data-a="skicka" aria-label="Skicka"${S.upptagen ? ' disabled' : ''}>${ikon.skicka}</button>
      </div></footer>`;
  }

  // @-förslag: ordet vid markören börjar med @.
  function mentionForslag() {
    const ta = document.getElementById('meddelande');
    const pos = ta ? ta.selectionStart : S.text.length;
    const m = S.text.slice(0, pos).match(/(?:^|\s)@([\p{L}-]*)$/u);
    if (!m) return [];
    const q = m[1].toLowerCase();
    return S.data.personal.filter((p) => p.id !== me().id && p.namn.toLowerCase().startsWith(q)).slice(0, 6);
  }

  function ritaBlad() {
    const b = S.blad, a = S.ar;
    let inne = '';
    if (b.typ === 'klar') {
      inne = `<h2>Markera klar</h2><p>Skriv gärna vad du gjorde. Ett foto visar att det är åtgärdat.${a.epost ? ` ${a.epost === 1 ? 'Gästen' : 'Gästerna'} får besked med e-post om att det är åtgärdat.` : ''}</p>
        <label class="falt" for="bladtext">Vad gjorde du? (frivilligt)</label><textarea id="bladtext" maxlength="1000"></textarea>
        <label class="fotoknapp">${ikon.kamera}<span>${b.foto ? 'Foto valt: ' + esc(b.foto.name) : 'Ta eller välj foto'}</span><input id="bladfoto" type="file" accept="image/*" class="sr"></label>`;
    } else if (b.typ === 'inkop') {
      inne = `<h2>Begär inköp</h2><p>Ärendet väntar tills någon har köpt det och tryckt Köpt. Sedan går det tillbaka till den som hade det.</p>
        <label class="falt" for="bladtext">Vad behövs?</label><textarea id="bladtext" maxlength="1000" placeholder="t.ex. Jordfelsbrytare 30 mA, 1 st"></textarea>`;
    } else if (b.typ === 'tilldela') {
      inne = `<h2>Ge till</h2><div class="val">${[{ id: '', namn: 'Vem som helst' }, ...S.data.personal].map((p) => `<button data-till="${esc(p.id)}" aria-pressed="${(a.tilldelad || '') === p.id}">${esc(p.id === me().id ? p.namn + ' (du)' : p.namn)}</button>`).join('')}</div>`;
    } else if (b.typ === 'prio') {
      inne = `<h2>Prioritet</h2><p>Akut och prioritet 2–3 har tidsmål. Akut och det som är över tidsmålet syns alltid överst.</p><div class="val">${[[1, 'Akut'], [2, 'Prioritet 2'], [3, 'Prioritet 3'], [4, 'Prioritet 4'], [5, 'Prioritet 5'], [0, 'Ingen prioritet']].map(([p, t]) => `<button data-prio="${p}" aria-pressed="${a.prio === p}">${t}</button>`).join('')}</div>`;
    } else if (b.typ === 'signera') {
      const r = S.rutin.rutin;
      inne = `<h2>Signera och slutför</h2><p>Rita din signatur med fingret. ${esc(me().namn)} · ${esc(new Date().toLocaleString('sv-SE', { dateStyle: 'short', timeStyle: 'short' }))}</p>
        <canvas id="signatur" class="signatur" aria-label="Rita din signatur här"></canvas>
        <button class="lank" data-a="rensasig">Rita om</button>
        ${r.slutfoto ? `<label class="fotoknapp">${ikon.kamera}<span>${b.foto ? 'Foto valt: ' + esc(b.foto.name) : 'Ta foto när allt är klart (krävs)'}</span><input id="bladfoto" type="file" accept="image/*" capture="environment" class="sr"></label>` : ''}`;
    } else if (b.typ === 'kontroll') {
      inne = `<h2>Kontrollsignera</h2><p>Du intygar att rutinen är gjord och har sett svaren och avvikelserna.</p>
        <label class="falt" for="bladtext">Kommentar (frivilligt)</label><textarea id="bladtext" maxlength="1000"></textarea>`;
    } else if (b.typ === 'oppna' || b.typ === 'slapp') {
      inne = `<h2>${b.typ === 'oppna' ? 'Öppna igen' : 'Släpp ärendet'}</h2><p>${b.typ === 'oppna' ? 'Ärendet blir nytt igen och vem som helst kan ta det.' : 'Någon annan får ta det.'}</p>
        <label class="falt" for="bladtext">Varför? (frivilligt)</label><textarea id="bladtext" maxlength="1000"></textarea>`;
    }
    const okText = { klar: 'Markera klar', inkop: 'Skicka', oppna: 'Öppna igen', slapp: 'Släpp', signera: 'Signera', kontroll: 'Kontrollsignera' }[b.typ];
    const ok = okText ? `<button class="knapp" data-a="bladok"${S.upptagen ? ' disabled' : ''}>${okText}</button>` : '';
    return `<div class="tackning" data-a="stang"><div class="blad" role="dialog" aria-modal="true" aria-label="${esc(okText || 'Välj')}">${inne}
      ${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}
      <div class="knappar"><button class="knapp ram" data-a="stangblad">Avbryt</button>${ok}</div></div></div>`;
  }

  function ritaNy() {
    const d = S.data, n = S.ny, v = d.val;
    const opt = (lista, vald, tom) => `<option value="">${tom}</option>` + lista.map((x) => `<option${x === vald ? ' selected' : ''}>${esc(x)}</option>`).join('');
    const saker = n.plats && v.utrustning[n.plats] ? v.utrustning[n.plats] : v.saker;
    const problem = n.sak && v.problemPerSak[n.sak] ? v.problemPerSak[n.sak] : v.problem;
    const fel = `<label class="falt" for="ny-plats">Var?</label><select id="ny-plats" data-ny="plats">${opt(v.platser, n.plats, 'Välj plats')}</select>
      <label class="falt" for="ny-sak">Vad?</label><select id="ny-sak" data-ny="sak">${opt(saker, n.sak, 'Välj')}</select>
      <label class="falt" for="ny-problem">Vad är fel?</label><select id="ny-problem" data-ny="problem">${opt(problem, n.problem, 'Välj (frivilligt)')}</select>
      <label class="falt" for="ny-nummer">Nummer (stuga, plats, dusch …)</label><input id="ny-nummer" type="text" data-ny="nummer" maxlength="30" value="${esc(n.nummer || '')}">
      <label class="falt" for="ny-text">Beskrivning (frivilligt)</label><textarea id="ny-text" data-ny="text" maxlength="1000">${esc(n.text || '')}</textarea>
      <label class="kryss"><input type="checkbox" data-ny="jag"${n.jag ? ' checked' : ''}> Jag tar det själv</label>`;
    const upp = `<label class="falt" for="ny-rubrik">Vad ska göras?</label><input id="ny-rubrik" type="text" data-ny="rubrik" maxlength="120" value="${esc(n.rubrik || '')}">
      <label class="falt" for="ny-uplats">Var? (frivilligt)</label><input id="ny-uplats" type="text" data-ny="uplats" maxlength="200" value="${esc(n.uplats || '')}">
      <label class="falt" for="ny-utext">Beskrivning (frivilligt)</label><textarea id="ny-utext" data-ny="utext" maxlength="1000">${esc(n.utext || '')}</textarea>
      <label class="falt" for="ny-prio">Prioritet</label><select id="ny-prio" data-ny="prio">${[[0, 'Ingen'], [1, 'Akut'], [2, '2'], [3, '3'], [4, '4'], [5, '5']].map(([p, t]) => `<option value="${p}"${String(n.prio || 0) === String(p) ? ' selected' : ''}>${t}</option>`).join('')}</select>
      <label class="falt" for="ny-till">Ge till</label><select id="ny-till" data-ny="tilldelad"><option value="">Vem som helst</option>${d.personal.map((p) => `<option value="${esc(p.id)}"${n.tilldelad === p.id ? ' selected' : ''}>${esc(p.namn)}</option>`).join('')}</select>`;
    return `<main class="ny"><div class="rad"><button class="tillbaka" data-a="hem" aria-label="Tillbaka">${ikon.tillbaka}</button><h1>Nytt ärende</h1></div>
      ${d.ledning ? `<div class="segment" role="group" aria-label="Typ"><button data-nytyp="fel" aria-pressed="${n.typ === 'fel'}">Fel</button><button data-nytyp="uppdrag" aria-pressed="${n.typ === 'uppdrag'}">Uppdrag</button></div>` : ''}
      ${n.typ === 'uppdrag' && d.ledning ? upp : fel}
      ${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}
      <div class="knappar" style="margin-top:18px"><button class="knapp" data-a="spara"${S.upptagen ? ' disabled' : ''}>Lägg till</button></div></main>`;
  }


  // ---- Rutinen (checklistan) ----
  const ikonBock = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>';
  // Förloppet räknat i appen (samma regler som servern), så att det följer med direkt när man bockar.
  function forlopp(steg, svar) {
    const f = { klara: 0, totalt: 0, kvar: 0 };
    for (const x of steg) {
      if (x.typ === 'rubrik') continue;
      const v = svar[x.id];   // frivilliga steg räknas bara när de är ifyllda
      if (v && v.varde !== '') { f.klara++; f.totalt++; } else if (!x.frivillig) { f.kvar++; f.totalt++; }
    }
    return f;
  }
  const gransText = (x) => x.min != null && x.max != null ? `${x.min}–${x.max}` : x.min != null ? `minst ${x.min}` : x.max != null ? `högst ${x.max}` : '';

  function ritaRutin() {
    const d = S.rutin;
    const tillbaka = `<button class="tillbaka" data-a="hem" aria-label="Tillbaka till Mina uppgifter">${ikon.tillbaka}</button>`;
    if (!d) return `<div class="arende"><header class="ahuvud"><div class="rad">${tillbaka}<div><h1>Rutin</h1></div></div></header>
      <main class="tidslinje">${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : '<p class="tomt">Laddar …</p>'}</main></div>`;
    const r = d.rutin, k = d.korning, svar = d.svar || {};
    const oppen = !k || k.status === 'pagar';
    const f = forlopp(d.steg, svar);
    const datum = k && k.datum !== idag() ? ' · ' + k.datum : '';
    const ovan = ['Rutin', r.senast ? 'klar senast ' + r.senast : r.start ? 'startar ' + r.start : '', r.plats].filter(Boolean).join(' · ') + datum;
    let html = '';
    for (const x of d.steg) {
      if (x.typ === 'rubrik') { html += `<h2 class="avdelning">${esc(x.text)}</h2>`; continue; }
      html += stegHtml(x, svar[x.id], oppen);
    }
    let fot;
    if (oppen) {
      const knapptext = f.kvar ? `Signera och slutför · ${f.kvar} steg kvar` : 'Signera och slutför';
      fot = `<button class="knapp stor" data-a="signera"${f.kvar || S.upptagen ? ' disabled' : ''}>${knapptext}</button>`;
    } else {
      const kontroll = r.kontroll && k.status === 'klar' && S.data.ledning;
      fot = `<p class="info">Signerad av ${esc(k.klar_namn)} ${esc(tid(k.klar))}${k.status === 'kontrollerad' ? ` · kontrollerad av ${esc(k.kontroll_namn)} ${esc(tid(k.kontroll))}` : r.kontroll ? ' · väntar på kontroll' : ''}</p>
        <div class="knappar">${kontroll ? '<button class="knapp" data-a="kontroll">Kontrollsignera</button>' : ''}<a class="knapp ram" href="${esc(SERVICE.api + '?action=service_rapport&korning=' + k.id)}" target="_blank" rel="noopener">Rapport (PDF)</a></div>`;
    }
    return `<div class="arende rutinvy"><header class="ahuvud"><div class="rad">${tillbaka}<div><p>${esc(ovan)}</p><h1>${esc(r.namn)}</h1></div></div>
        <div class="forlopp"><span class="stapel" aria-hidden="true"><span style="width:${f.totalt ? Math.round(f.klara / f.totalt * 100) : 0}%"></span></span><b>${f.klara} av ${f.totalt}</b></div>
        ${S.fel && !S.blad ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}</header>
      <main class="steglista">${html}${k && k.kontroll_text ? `<div class="beskrivning">Kontroll: ${esc(k.kontroll_text)}</div>` : ''}</main>
      <footer class="rutinfot">${fot}</footer></div>`;
  }

  function stegHtml(x, v, oppen) {
    const varde = v ? v.varde : '';
    const gjort = varde !== '';
    const avv = v && v.avvikelse;
    const dis = oppen ? '' : ' disabled';
    const hjalpKnapp = x.hjalp ? `<button class="hjalpknapp" data-hjalp="${esc(x.id)}" aria-expanded="${S.hjalp.has(x.id)}">${S.hjalp.has(x.id) ? 'Dölj hjälp' : 'Visa hjälp'}</button>` : '';
    const vem = gjort && v.av && v.av !== me().id ? `<span class="nar">${esc(v.av_namn)} ${esc(tid(v.tid))}</span>` : gjort && v.tid ? `<span class="nar">${esc(tid(v.tid))}</span>` : '';
    let kropp = '';
    if (x.typ === 'bock') {
      return `<div class="steg${gjort ? ' gjort' : ''}${S.hjalp.has(x.id) ? ' oppen' : ''}"><div class="stegrad">
        <button class="bock${gjort ? ' pa' : ''}" data-rbock="${esc(x.id)}" aria-pressed="${gjort}" aria-label="${esc(x.text)}"${dis}>${gjort ? ikonBock : ''}</button>
        <span class="stegtext">${esc(x.text)}${x.frivillig ? ' <small>(frivilligt)</small>' : ''}</span>${vem}${hjalpKnapp}</div>${hjalpHtml(x)}</div>`;
    }
    if (x.typ === 'janej') {
      kropp = `<div class="janej"><button data-rjanej="ja" data-steg-id="${esc(x.id)}" aria-pressed="${varde === 'ja'}"${dis}>Ja</button><button class="nej" data-rjanej="nej" data-steg-id="${esc(x.id)}" aria-pressed="${varde === 'nej'}"${dis}>Nej</button></div>`;
    } else if (x.typ === 'siffra') {
      const u = S.utkast[x.id] != null ? S.utkast[x.id] : varde;
      const g = gransText(x);
      kropp = `<div class="siffrarad"><label class="sr" for="r-${esc(x.id)}">${esc(x.text)}</label>
        <input id="r-${esc(x.id)}" class="siffra" data-rsvar="${esc(x.id)}" inputmode="decimal" autocomplete="off" placeholder="${esc(x.enhet || '')}" value="${esc(u)}"${dis}>
        ${g ? `<small>${esc(g)}${x.enhet ? ' ' + esc(x.enhet) : ''}</small>` : ''}</div>`;
    } else if (x.typ === 'text') {
      const u = S.utkast[x.id] != null ? S.utkast[x.id] : varde;
      kropp = `<label class="sr" for="r-${esc(x.id)}">${esc(x.text)}</label><textarea id="r-${esc(x.id)}" data-rsvar="${esc(x.id)}" rows="2" maxlength="1000"${dis}>${esc(u)}</textarea>`;
    } else if (x.typ === 'foto') {
      kropp = `<div class="fotorad">${gjort ? `<a href="${esc(rfil(varde))}" target="_blank" rel="noopener"><img src="${esc(rfil(varde))}" alt="Foto"></a>` : ''}
        ${oppen ? `<label class="fotoknapp streck">${ikon.kamera}<span>${gjort ? 'Byt foto' : 'Ta foto'}</span><input type="file" accept="image/*" capture="environment" class="sr" data-rfoto="${esc(x.id)}"></label>` : ''}</div>`;
    }
    const avvRuta = avv ? `<div class="avvikelse"><span>Avvikelse${x.typ === 'siffra' && gransText(x) ? ' – ska vara ' + esc(gransText(x)) + (x.enhet ? ' ' + esc(x.enhet) : '') : ''}${v.arende_id ? '' : ' – skapa ett ärende?'}</span>
      ${v.arende_id ? `<a class="lank" href="#/arende/${v.arende_id}">Ärende #${v.arende_id}</a>` : `<button data-rarende="${esc(x.id)}"${S.upptagen ? ' disabled' : ''}>Skapa ärende</button>`}</div>` : '';
    return `<div class="steg${gjort ? ' gjort' : ''}${S.hjalp.has(x.id) ? ' oppen' : ''}"><div class="stegrad"><span class="stegtext stark">${esc(x.text)}${x.frivillig ? ' <small>(frivilligt)</small>' : ''}</span>${vem}${hjalpKnapp}</div>
      ${hjalpHtml(x)}${kropp}${avvRuta}</div>`;
  }

  function hjalpHtml(x) {
    if (!x.hjalp || !S.hjalp.has(x.id)) return '';
    const h = x.hjalp;
    return `<div class="hjalp">${h.bild ? `<img src="${esc(rfil(h.bild))}" alt="Instruktionsbild">` : ''}
      ${h.video ? `<video src="${esc(rfil(h.video))}" controls playsinline preload="metadata"></video>` : ''}
      ${h.text ? `<p>${esc(h.text)}</p>` : ''}</div>`;
  }

  async function oppnaRutin(id, korning) {
    Object.assign(S, { rutinVal: { id, korning }, rutin: null, blad: null, utkast: {}, hjalp: new Set() });
    rita();
    try {
      const d = await api('service_rutin', { get: korning ? { korning } : { id } });
      if (!S.rutinVal || S.rutinVal.id !== id) return;
      S.rutin = d;
      rita();
    } catch (e) {
      if (e instanceof InteInloggad) { ritaLogin(); return; }
      S.fel = e.message;
      rita();
    }
  }

  // Sparar ett svar. Svaren köas, så att två snabba tryck inte startar körningen två gånger.
  function rutinSvar(steg, varde, foto) {
    const d = S.rutin;
    if (!d) return;
    const gammal = d.svar[steg];
    if (!foto) {
      if (varde === '') delete d.svar[steg];
      else d.svar[steg] = { ...(gammal || {}), varde, av: me().id, av_namn: me().namn, tid: new Date().toISOString() };
    }
    S.fel = '';
    ritaBevara();
    S.ko = S.ko.then(async () => {
      const f = new FormData();
      f.append('id', d.rutin.id);
      if (S.rutin && S.rutin.korning) f.append('korning', S.rutin.korning.id);
      f.append('steg', steg);
      f.append('varde', varde);
      if (foto) f.append('foto', foto);
      try {
        const ny = await api('service_rutin_svar', { form: f });
        if (S.rutin && S.rutin.rutin.id === ny.rutin.id) {
          S.rutin = ny;
          delete S.utkast[steg];
          ritaBevara();
        }
      } catch (e) {
        if (e instanceof InteInloggad) { ritaLogin(); return; }
        if (gammal) d.svar[steg] = gammal; else delete d.svar[steg];
        S.fel = e.message;
        ritaBevara();
      }
    });
  }

  async function rutinAtgard(action, extra, foto) {
    if (S.upptagen || !S.rutin) return null;
    S.upptagen = true; S.fel = '';
    ritaBevara();
    await S.ko;
    const f = new FormData();
    f.append('id', S.rutin.rutin.id);
    if (S.rutin.korning) f.append('korning', S.rutin.korning.id);
    for (const [k2, v] of Object.entries(extra)) f.append(k2, v);
    if (foto) f.append('foto', foto);
    try {
      const d = await api(action, { form: f });
      S.upptagen = false;
      return d;
    } catch (e) {
      S.upptagen = false;
      if (e instanceof InteInloggad) { ritaLogin(); return null; }
      S.fel = e.message;
      ritaBevara();
      return null;
    }
  }

  // Signaturen: rita med fingret på en vit yta.
  function startaSignatur() {
    const c = document.getElementById('signatur');
    if (!c) return;
    const dpr = window.devicePixelRatio || 1;
    const w = c.clientWidth, h = c.clientHeight;
    c.width = w * dpr; c.height = h * dpr;
    const ctx = c.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.lineWidth = 2.5; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#1C2320';
    let ritar = false;
    const pos = (e) => { const b = c.getBoundingClientRect(); return [e.clientX - b.left, e.clientY - b.top]; };
    c.onpointerdown = (e) => { ritar = true; c.setPointerCapture(e.pointerId); const [x, y] = pos(e); ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x + 0.1, y + 0.1); ctx.stroke(); S.blad.ritad = true; };
    c.onpointermove = (e) => { if (!ritar) return; const [x, y] = pos(e); ctx.lineTo(x, y); ctx.stroke(); };
    c.onpointerup = c.onpointercancel = () => { if (ritar) S.blad.bild = c.toDataURL('image/png'); ritar = false; };
    // Ritades signaturen innan bladet ritades om (t.ex. ett felmeddelande) läggs den tillbaka.
    if (S.blad.bild) { const img = new Image(); img.onload = () => ctx.drawImage(img, 0, 0, w, h); img.src = S.blad.bild; }
  }

  // ---- Göra ----
  async function steg(vad, extra = {}, foto = null) {
    if (S.upptagen) return;
    S.upptagen = true; S.fel = '';
    ritaBevara();
    try {
      let d;
      if (foto) {
        const f = new FormData();
        f.append('id', S.sel); f.append('vad', vad);
        for (const [k, v] of Object.entries(extra)) f.append(k, v);
        f.append('foto', foto);
        d = await api('service_steg', { form: f });
      } else d = await api('service_steg', { body: { id: S.sel, vad, ...extra } });
      S.ar = { ...S.ar, ...d.arende, _hamtad: Date.now() };
      S.blad = null; S.meny = false;
      if (d.besked) visaToast(d.besked === 1 ? 'Gästen har fått besked med e-post.' : `${d.besked} gäster har fått besked med e-post.`);
      await hamtaNytt(true);
      S.upptagen = false;
      ritaBevara();
      tillBotten();
      laddaLista(true);
    } catch (e) {
      S.upptagen = false;
      if (e instanceof InteInloggad) { ritaLogin(); return; }
      S.fel = e.message;
      ritaBevara();
    }
  }

  async function skicka() {
    const text = S.text.trim();
    if ((!text && !S.foto) || S.upptagen) return;
    S.upptagen = true; S.fel = '';
    ritaBevara();
    const f = new FormData();
    f.append('id', S.sel); f.append('typ', S.lage); f.append('text', text);
    if (S.foto) f.append('foto', S.foto.fil);
    try {
      const d = await api('service_skicka', { form: f });
      if (d.besked) visaToast(d.besked === 1 ? 'Skickat till gästen med e-post.' : `Skickat till ${d.besked} gäster med e-post.`);
      S.text = ''; S.foto = null;
      await hamtaNytt(true);
      S.upptagen = false;
      rita();
      tillBotten();
      document.getElementById('meddelande')?.focus();
    } catch (e) {
      S.upptagen = false;
      if (e instanceof InteInloggad) { ritaLogin(); return; }
      S.fel = e.message;
      ritaBevara();
    }
  }

  async function spara() {
    const n = S.ny;
    const body = n.typ === 'uppdrag' && S.data.ledning
      ? { typ: 'uppdrag', rubrik: n.rubrik || '', plats: n.uplats || '', text: n.utext || '', prio: Number(n.prio || 0), tilldelad: n.tilldelad || '' }
      : { typ: 'fel', plats: n.plats || '', sak: n.sak || '', problem: n.problem || '', nummer: n.nummer || '', text: n.text || '', jag: !!n.jag };
    S.upptagen = true; S.fel = '';
    ritaBevara();
    try {
      const d = await api('service_ny', { body });
      S.upptagen = false;
      S.ny = { typ: 'fel', jag: true };
      await laddaLista(true);
      location.hash = '#/arende/' + d.id;
      if (d.hur === 'kand') visaToast('Felet var redan anmält. Det lades på det öppna ärendet.');
    } catch (e) {
      S.upptagen = false;
      if (e instanceof InteInloggad) { ritaLogin(); return; }
      S.fel = e.message;
      ritaBevara();
    }
  }

  const vaxa = (ta) => { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight + 2, 140) + 'px'; };

  // ---- Händelser ----
  app.addEventListener('submit', async (ev) => {
    if (ev.target.id !== 'loginForm') return;
    ev.preventDefault();
    try {
      await api('service_login', { body: { kod: document.getElementById('kod').value } });
      await laddaLista();
      start();
    } catch (e) { ritaLogin(e.message); }
  });

  app.addEventListener('click', (ev) => {
    const t = ev.target.closest('[data-a],[data-steg],[data-flik],[data-visa],[data-lage],[data-till],[data-prio],[data-nytyp],[data-namn],[data-rbock],[data-rjanej],[data-rarende],[data-hjalp],[data-planvy],[data-tilldela],[data-verifiera]');
    if (!t) { if (S.meny && !ev.target.closest('.meny')) { S.meny = false; ritaBevara(); } return; }
    const a = t.dataset.a;
    if (a === 'stang' && ev.target !== t) return;   // klick inne i bladet
    if (t.dataset.flik) { S.flik = t.dataset.flik; rita(); return; }
    if (t.dataset.planvy) { S.planVy = t.dataset.planvy; ritaBevara(); return; }
    if (t.dataset.tilldela) { S.efter = 'tilldela'; location.hash = '#/arende/' + t.dataset.tilldela; return; }
    if (t.dataset.verifiera) {
      if (S.upptagen) return;
      S.upptagen = true;
      api('service_steg', { body: { id: Number(t.dataset.verifiera), vad: 'verifiera' } })
        .then(() => { S.upptagen = false; visaToast('Verifierat.'); return laddaLista(true); })
        .catch((e) => { S.upptagen = false; if (e instanceof InteInloggad) { ritaLogin(); return; } S.fel = e.message; ritaBevara(); });
      return;
    }
    if (t.dataset.rbock) { const v = S.rutin.svar[t.dataset.rbock]; rutinSvar(t.dataset.rbock, v && v.varde !== '' ? '' : '1'); return; }
    if (t.dataset.rjanej) { const id = t.dataset.stegId, v = S.rutin.svar[id]; rutinSvar(id, v && v.varde === t.dataset.rjanej ? '' : t.dataset.rjanej); return; }
    if (t.dataset.hjalp) { const id = t.dataset.hjalp; if (S.hjalp.has(id)) S.hjalp.delete(id); else S.hjalp.add(id); ritaBevara(); return; }
    if (t.dataset.rarende) {
      rutinAtgard('service_rutin_arende', { steg: t.dataset.rarende }).then((d) => {
        if (!d) return;
        const v = S.rutin.svar[t.dataset.rarende];
        if (v) v.arende_id = d.id;
        ritaBevara();
        visaToast('Ärende #' + d.id + ' skapat. Det finns under Ärenden.');
        laddaLista(true);
      });
      return;
    }
    if (t.dataset.visa) { S.visa = t.dataset.visa; rita(); return; }
    if (t.dataset.lage) { S.lage = t.dataset.lage; ritaBevara(); document.getElementById('meddelande')?.focus(); return; }
    if (t.dataset.nytyp) { S.ny.typ = t.dataset.nytyp; S.fel = ''; rita(); return; }
    if (t.dataset.till != null && S.blad) { steg('tilldela', { till: t.dataset.till }); return; }
    if (t.dataset.prio != null && S.blad) { steg('prio', { prio: Number(t.dataset.prio) }); return; }
    if (t.dataset.namn) {
      const ta = document.getElementById('meddelande');
      const pos = ta ? ta.selectionStart : S.text.length;
      const fore = S.text.slice(0, pos).replace(/@[\p{L}-]*$/u, '@' + t.dataset.namn + ' ');
      S.text = fore + S.text.slice(pos);
      rita();
      const el = document.getElementById('meddelande');
      if (el) { el.focus(); el.setSelectionRange(fore.length, fore.length); }
      return;
    }
    if (t.dataset.steg) {
      const v = t.dataset.steg;
      S.meny = false; S.fel = '';
      if (['klar', 'inkop', 'tilldela', 'prio', 'oppna', 'slapp'].includes(v)) { S.blad = { typ: v }; ritaBevara(); document.getElementById('bladtext')?.focus(); return; }
      steg(v);
      return;
    }
    if (a === 'hem') { location.hash = S.tillbaka; return; }
    if (a && a.startsWith('till-')) { S.flik = { 'till-arenden': 'arenden', 'till-rutiner': 'rutiner', 'till-inkop': 'inkop' }[a]; S.visa = 'alla'; location.hash = '#/'; return; }
    if (a === 'ny') { S.fel = ''; location.hash = '#/ny'; return; }
    if (a === 'meny') { S.meny = !S.meny; ritaBevara(); return; }
    if (a === 'skicka') { skicka(); return; }
    if (a === 'spara') { spara(); return; }
    if (a === 'tabortfoto') { S.foto = null; ritaBevara(); return; }
    if (a === 'stang' || a === 'stangblad') { S.blad = null; S.fel = ''; ritaBevara(); return; }
    if (a === 'signera') { S.fel = ''; S.blad = { typ: 'signera' }; ritaBevara(); return; }
    if (a === 'kontroll') { S.fel = ''; S.blad = { typ: 'kontroll' }; ritaBevara(); document.getElementById('bladtext')?.focus(); return; }
    if (a === 'rensasig') { delete S.blad.bild; S.blad.ritad = false; ritaBevara(); return; }
    if (a === 'bladok' && S.blad.typ === 'signera') {
      if (!S.blad.ritad) { S.fel = 'Rita din signatur först.'; ritaBevara(); return; }
      if (S.rutin.rutin.slutfoto && !S.blad.foto) { S.fel = 'Ta ett foto när allt är klart.'; ritaBevara(); return; }
      const sig = document.getElementById('signatur').toDataURL('image/png');
      rutinAtgard('service_rutin_signera', { signatur: sig }, S.blad.foto || null).then((d) => {
        if (!d) return;
        S.rutin = d; S.blad = null;
        rita();
        visaToast('Rutinen är signerad. Bra jobbat!');
        laddaLista(true);
      });
      return;
    }
    if (a === 'bladok' && S.blad.typ === 'kontroll') {
      rutinAtgard('service_rutin_kontroll', { text: (document.getElementById('bladtext') || {}).value || '' }).then((d) => {
        if (!d) return;
        S.rutin = d; S.blad = null;
        rita();
        visaToast('Kontrollsignerad.');
        laddaLista(true);
      });
      return;
    }
    if (a === 'bladok') { steg(S.blad.typ, { text: (document.getElementById('bladtext') || {}).value || '' }, S.blad.foto || null); return; }
    if (a === 'olasta') {
      const x = S.data.arenden.find((y) => y.olasta > 0);
      if (x) location.hash = '#/arende/' + x.id; else visaToast('Inga olästa meddelanden.');
      return;
    }
    if (a && a.startsWith('snart-')) { visaToast({ 'snart-karta': 'Kartan', 'snart-chatt': 'Chattlistan', 'snart-tillbud': 'Tillbudsrapporten' }[a] + ' kommer i en senare version av appen.'); return; }
    if (a === 'loggaut') { api('service_logout', { body: {} }).finally(() => { S.data = null; S.kanda = null; ritaLogin(); }); return; }
    if (a === 'ladda') laddaLista();
  });

  app.addEventListener('input', (ev) => {
    const t = ev.target;
    if (t.id === 'plansok') { S.sok = t.value; ritaBevara(); return; }
    if (t.id === 'meddelande') {
      const fore = mentionForslag().map((p) => p.id).join();
      S.text = t.value;
      vaxa(t);
      if (fore !== mentionForslag().map((p) => p.id).join()) ritaBevara();
      return;
    }
    if (t.dataset && t.dataset.ny && t.tagName !== 'SELECT') S.ny[t.dataset.ny] = t.type === 'checkbox' ? t.checked : t.value;
    if (t.dataset && t.dataset.rsvar) S.utkast[t.dataset.rsvar] = t.value;
  });

  app.addEventListener('change', (ev) => {
    const t = ev.target;
    if (t.id === 'fotoval' && t.files[0]) { S.foto = { fil: t.files[0], url: URL.createObjectURL(t.files[0]) }; ritaBevara(); }
    if (t.id === 'bladfoto' && t.files[0] && S.blad) { S.blad.foto = t.files[0]; ritaBevara(); }
    if (t.dataset && t.dataset.rfoto && t.files[0]) { rutinSvar(t.dataset.rfoto, '', t.files[0]); return; }
    if (t.dataset && t.dataset.rsvar) {
      const v = S.rutin && S.rutin.svar[t.dataset.rsvar];
      if ((v ? v.varde : '') !== t.value.trim()) rutinSvar(t.dataset.rsvar, t.value.trim()); else delete S.utkast[t.dataset.rsvar];
    }
    if (t.dataset && t.dataset.ny && t.tagName === 'SELECT') {
      S.ny[t.dataset.ny] = t.value;
      if (t.dataset.ny === 'plats') { S.ny.sak = ''; S.ny.problem = ''; ritaBevara(); }
      if (t.dataset.ny === 'sak') { S.ny.problem = ''; ritaBevara(); }
    }
  });

  app.addEventListener('keydown', (ev) => {
    if (ev.target.id === 'meddelande' && ev.key === 'Enter' && !ev.shiftKey && window.matchMedia('(hover: hover)').matches) { ev.preventDefault(); skicka(); }
    if (ev.target.classList && ev.target.classList.contains('siffra') && ev.key === 'Enter') ev.target.blur();
    if (ev.key === 'Escape' && (S.blad || S.meny)) { S.blad = null; S.meny = false; ritaBevara(); }
  });

  // ---- Adresser ----
  function route() {
    if (!S.data) return;
    const h = location.hash;
    const m = h.match(/^#\/arende\/(\d+)$/);
    S.fel = ''; S.blad = null; S.meny = false;
    if (m) { S.vy = 'arende'; window.scrollTo(0, 0); oppnaArende(Number(m[1])); return; }
    const mr = h.match(/^#\/rutin\/(\d+)(?:\/k(\d+))?$/);
    if (mr) { S.vy = 'rutin'; S.flik = 'rutiner'; window.scrollTo(0, 0); oppnaRutin(Number(mr[1]), mr[2] ? Number(mr[2]) : 0); return; }
    S.sel = null; S.ar = null; S.rutin = null; S.rutinVal = null;
    S.vy = h === '#/ny' ? 'ny' : h === '#/planering' && S.data.ledning ? 'planering' : 'lista';
    if (S.vy !== 'ny') S.tillbaka = S.vy === 'planering' ? '#/planering' : '#/';
    rita();
    window.scrollTo(0, 0);
  }
  window.addEventListener('hashchange', route);

  // ---- Uppdatering ----
  setInterval(() => { if (!document.hidden && S.data && (S.vy === 'lista' || S.vy === 'planering')) laddaLista(true); }, LISTA_MS);
  setInterval(() => { if (!document.hidden && S.data && S.vy === 'arende') hamtaNytt(); }, ARENDE_MS);
  setInterval(() => { if (!document.hidden && S.data && S.vy !== 'ny' && !(S.blad && S.blad.typ === 'signera')) ritaBevara(); }, 60000);   // tiden kvar
  document.addEventListener('visibilitychange', () => {
    if (document.hidden || !S.data) return;
    if (S.vy === 'arende') { hamtaNytt(); markeraLast(); } else if (S.vy !== 'rutin') laddaLista(true);
  });

  // Första vyn: ledningen på en dator börjar i Planering, alla andra i Mina uppgifter.
  function start() {
    if (!S.data) return;
    if ((!location.hash || location.hash === '#/') && S.data.ledning && window.matchMedia('(min-width: 1000px)').matches) history.replaceState(null, '', '#/planering');
    route();
  }
  laddaLista().then(start);
})();
