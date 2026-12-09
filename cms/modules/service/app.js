// Modulen "service": appen för personalen (2.0). Läses in av app.php. SERVICE = { api, namn }.
// Vyer (adressen efter #): Mina uppgifter (#/), ett ärende med chatt (#/arende/12) och Nytt ärende (#/ny).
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
  };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const DAGAR = ['Söndag', 'Måndag', 'Tisdag', 'Onsdag', 'Torsdag', 'Fredag', 'Lördag'];
  const MAN = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
  const STATUS = { ny: 'Ny', tilldelad: 'Tilldelad', pagar: 'Pågår', inkop: 'Väntar på inköp', klar: 'Klar', verifierad: 'Verifierad' };
  const OPPNA = ['ny', 'tilldelad', 'pagar', 'inkop'];
  const svg = (d, w = 22, extra = '') => `<svg width="${w}" height="${w}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"${extra}>${d}</svg>`;
  const ikon = {
    tillbaka: svg('<path d="M15 18l-6-6 6-6"/>'),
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
      const nytt = S.kanda ? d.arenden.filter((a) => nyttForMig(a, d) && !S.kanda.has(nyckel(a))) : [];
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
      } else if (!tyst || S.vy === 'lista') ritaBevara();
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
    else if (S.vy === 'ny') app.innerHTML = ritaNy();
    else app.innerHTML = ritaLista();
    if (S.toast) app.insertAdjacentHTML('beforeend', `<div class="toast${S.vy === 'arende' ? ' hog' : ''}" role="status">${esc(S.toast)}</div>`);
    if (S.blad) app.insertAdjacentHTML('beforeend', ritaBlad());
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

  function ritaLista() {
    const d = S.data;
    const oppna = d.arenden.filter((a) => OPPNA.includes(a.status));
    const nMina = oppna.filter((a) => a.status !== 'inkop' && mina(a)).length;
    const nAlla = oppna.filter((a) => a.status !== 'inkop').length;
    const nInkop = oppna.filter((a) => a.status === 'inkop').length;
    const olasta = d.arenden.filter((a) => a.olasta > 0).length;
    const lista = listan();
    let innehall;
    if (S.flik === 'rutiner') {
      innehall = '<p class="tomt">Rutinerna, checklistor som städning och stängning, kommer i en senare version av appen.</p>';
    } else {
      const tomt = S.flik === 'inkop' ? 'Inget väntar på inköp.' : S.visa === 'mina' ? 'Du har inga ärenden just nu.' : 'Inga öppna ärenden.';
      innehall = lista.length ? lista.map(kortHtml).join('') : `<p class="tomt">${tomt}</p>`;
      if (S.flik === 'arenden') {
        const klara = d.arenden.filter((a) => !OPPNA.includes(a.status) && (S.visa === 'alla' || a.av === me().id));
        if (klara.length) innehall += '<h2>Klara senaste dagarna</h2>' + klara.slice(0, 8).map(kortHtml).join('');
      }
    }
    const flikar = [['arenden', 'Ärenden', nMina], ['rutiner', 'Rutiner', 0], ...(d.inkop ? [['inkop', 'Inköp', nInkop]] : [])];
    return `<header class="topp"><div class="rad"><div><p>${esc(DAGAR[new Date().getDay()])} · ${esc(d.me.namn)} · ${esc(d.me.rollNamn)}</p><h1>Mina uppgifter</h1></div>
        <button class="rund" data-a="olasta" aria-label="${olasta ? olasta + ' ärenden med olästa meddelanden' : 'Inga olästa meddelanden'}">${ikon.klocka}${olasta ? `<span class="prick">${olasta}</span>` : ''}</button></div>
      <div class="segment" role="group" aria-label="Visa">${flikar.map(([id, t, n]) => `<button data-flik="${id}" aria-pressed="${S.flik === id}">${t} · ${n}</button>`).join('')}</div>
      ${S.flik === 'arenden' && nAlla !== nMina ? `<div class="filter" role="group" aria-label="Vems ärenden"><button data-visa="mina" aria-pressed="${S.visa === 'mina'}">Mina · ${nMina}</button><button data-visa="alla" aria-pressed="${S.visa === 'alla'}">Alla öppna · ${nAlla}</button></div>` : ''}
      ${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}</header>
      <main class="lista">${innehall}<p class="fot">${esc(d.namn)} · <button class="lank" data-a="loggaut">Logga ut</button></p></main>
      ${ritaNav()}`;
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
    const hjalp = S.lage === 'gast' ? (a.kontakt ? 'Sparas i ärendet. Utskicket till gästen kommer i en senare version.' : 'Gästen lämnade ingen kontaktuppgift. Sparas i ärendet.') : '';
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
      inne = `<h2>Markera klar</h2><p>Skriv gärna vad du gjorde. Ett foto visar att det är åtgärdat.</p>
        <label class="falt" for="bladtext">Vad gjorde du? (frivilligt)</label><textarea id="bladtext" maxlength="1000"></textarea>
        <label class="fotoknapp">${ikon.kamera}<span>${b.foto ? 'Foto valt: ' + esc(b.foto.name) : 'Ta eller välj foto'}</span><input id="bladfoto" type="file" accept="image/*" class="sr"></label>`;
    } else if (b.typ === 'inkop') {
      inne = `<h2>Begär inköp</h2><p>Ärendet väntar tills någon har köpt det och tryckt Köpt. Sedan går det tillbaka till den som hade det.</p>
        <label class="falt" for="bladtext">Vad behövs?</label><textarea id="bladtext" maxlength="1000" placeholder="t.ex. Jordfelsbrytare 30 mA, 1 st"></textarea>`;
    } else if (b.typ === 'tilldela') {
      inne = `<h2>Ge till</h2><div class="val">${[{ id: '', namn: 'Vem som helst' }, ...S.data.personal].map((p) => `<button data-till="${esc(p.id)}" aria-pressed="${(a.tilldelad || '') === p.id}">${esc(p.id === me().id ? p.namn + ' (du)' : p.namn)}</button>`).join('')}</div>`;
    } else if (b.typ === 'prio') {
      inne = `<h2>Prioritet</h2><p>Akut och prioritet 2–3 har tidsmål. Akut och det som är över tidsmålet syns alltid överst.</p><div class="val">${[[1, 'Akut'], [2, 'Prioritet 2'], [3, 'Prioritet 3'], [4, 'Prioritet 4'], [5, 'Prioritet 5'], [0, 'Ingen prioritet']].map(([p, t]) => `<button data-prio="${p}" aria-pressed="${a.prio === p}">${t}</button>`).join('')}</div>`;
    } else if (b.typ === 'oppna' || b.typ === 'slapp') {
      inne = `<h2>${b.typ === 'oppna' ? 'Öppna igen' : 'Släpp ärendet'}</h2><p>${b.typ === 'oppna' ? 'Ärendet blir nytt igen och vem som helst kan ta det.' : 'Någon annan får ta det.'}</p>
        <label class="falt" for="bladtext">Varför? (frivilligt)</label><textarea id="bladtext" maxlength="1000"></textarea>`;
    }
    const okText = { klar: 'Markera klar', inkop: 'Skicka', oppna: 'Öppna igen', slapp: 'Släpp' }[b.typ];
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
      await api('service_skicka', { form: f });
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
      route();
    } catch (e) { ritaLogin(e.message); }
  });

  app.addEventListener('click', (ev) => {
    const t = ev.target.closest('[data-a],[data-steg],[data-flik],[data-visa],[data-lage],[data-till],[data-prio],[data-nytyp],[data-namn]');
    if (!t) { if (S.meny && !ev.target.closest('.meny')) { S.meny = false; ritaBevara(); } return; }
    const a = t.dataset.a;
    if (a === 'stang' && ev.target !== t) return;   // klick inne i bladet
    if (t.dataset.flik) { S.flik = t.dataset.flik; rita(); return; }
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
    if (a === 'hem') { location.hash = '#/'; return; }
    if (a === 'ny') { S.fel = ''; location.hash = '#/ny'; return; }
    if (a === 'meny') { S.meny = !S.meny; ritaBevara(); return; }
    if (a === 'skicka') { skicka(); return; }
    if (a === 'spara') { spara(); return; }
    if (a === 'tabortfoto') { S.foto = null; ritaBevara(); return; }
    if (a === 'stang' || a === 'stangblad') { S.blad = null; S.fel = ''; ritaBevara(); return; }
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
    if (t.id === 'meddelande') {
      const fore = mentionForslag().map((p) => p.id).join();
      S.text = t.value;
      vaxa(t);
      if (fore !== mentionForslag().map((p) => p.id).join()) ritaBevara();
      return;
    }
    if (t.dataset && t.dataset.ny && t.tagName !== 'SELECT') S.ny[t.dataset.ny] = t.type === 'checkbox' ? t.checked : t.value;
  });

  app.addEventListener('change', (ev) => {
    const t = ev.target;
    if (t.id === 'fotoval' && t.files[0]) { S.foto = { fil: t.files[0], url: URL.createObjectURL(t.files[0]) }; ritaBevara(); }
    if (t.id === 'bladfoto' && t.files[0] && S.blad) { S.blad.foto = t.files[0]; ritaBevara(); }
    if (t.dataset && t.dataset.ny && t.tagName === 'SELECT') {
      S.ny[t.dataset.ny] = t.value;
      if (t.dataset.ny === 'plats') { S.ny.sak = ''; S.ny.problem = ''; ritaBevara(); }
      if (t.dataset.ny === 'sak') { S.ny.problem = ''; ritaBevara(); }
    }
  });

  app.addEventListener('keydown', (ev) => {
    if (ev.target.id === 'meddelande' && ev.key === 'Enter' && !ev.shiftKey && window.matchMedia('(hover: hover)').matches) { ev.preventDefault(); skicka(); }
    if (ev.key === 'Escape' && (S.blad || S.meny)) { S.blad = null; S.meny = false; ritaBevara(); }
  });

  // ---- Adresser ----
  function route() {
    if (!S.data) return;
    const h = location.hash;
    const m = h.match(/^#\/arende\/(\d+)$/);
    S.fel = ''; S.blad = null; S.meny = false;
    if (m) { S.vy = 'arende'; window.scrollTo(0, 0); oppnaArende(Number(m[1])); return; }
    S.sel = null; S.ar = null;
    S.vy = h === '#/ny' ? 'ny' : 'lista';
    rita();
    window.scrollTo(0, 0);
  }
  window.addEventListener('hashchange', route);

  // ---- Uppdatering ----
  setInterval(() => { if (!document.hidden && S.data && S.vy === 'lista') laddaLista(true); }, LISTA_MS);
  setInterval(() => { if (!document.hidden && S.data && S.vy === 'arende') hamtaNytt(); }, ARENDE_MS);
  setInterval(() => { if (!document.hidden && S.data && S.vy !== 'ny') ritaBevara(); }, 60000);   // tiden kvar
  document.addEventListener('visibilitychange', () => {
    if (document.hidden || !S.data) return;
    if (S.vy === 'arende') { hamtaNytt(); markeraLast(); } else laddaLista(true);
  });

  laddaLista().then(() => { if (S.data) route(); });
})();
