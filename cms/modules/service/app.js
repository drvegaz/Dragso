// Modulen "service": appen för personalen. Läses in av app.php. SERVICE = { api, namn }.
// Vyer: inloggning, lista (Nya, Pågår, Klara), ett fel, Lägg till och Översikt. Listan hämtas igen var 20:e sekund
// när appen syns, och ett nytt fel visas med en ruta längst ned (och vibration där mobilen kan).
'use strict';
(() => {
  const app = document.getElementById('app');
  const S = { data: null, vy: 'lista', flik: 'ny', sel: null, komm: '', foto: null, ny: null, toast: '', fel: '', upptagen: false, kanda: null, kv: null, prick: null, centrera: null };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const FLIKAR = [['ny', 'Nya'], ['pagar', 'Pågår'], ['klar', 'Klara']];
  const MAN = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];

  class InteInloggad extends Error {}

  async function api(action, body, form) {
    const opt = { method: body || form ? 'POST' : 'GET', headers: { 'X-Service': '1' }, credentials: 'same-origin' };
    if (form) opt.body = form;
    else if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    let r;
    try { r = await fetch(SERVICE.api + '?action=' + action, opt); }
    catch (e) { throw new Error('Ingen kontakt med servern. Har mobilen täckning?'); }
    let d = {};
    try { d = await r.json(); } catch (e) { /* inget svar som JSON */ }
    if (r.status === 401 && d.login) throw new InteInloggad();
    if (!r.ok) throw new Error(d.error || 'Något gick fel. Försök igen.');
    return d;
  }

  // ---- Hjälp ----
  const kort = (plats) => (S.data && S.data.val.kortnamn[plats]) || plats || 'Okänd plats';
  const tid = (iso) => {
    if (!iso) return '';
    const d = new Date(iso), nu = new Date();
    const hm = d.toLocaleTimeString('sv-SE', { hour: '2-digit', minute: '2-digit' });
    const dag = (x) => x.toDateString();
    if (dag(d) === dag(nu)) return hm;
    const igar = new Date(nu); igar.setDate(nu.getDate() - 1);
    if (dag(d) === dag(igar)) return 'i går ' + hm;
    return d.getDate() + ' ' + MAN[d.getMonth()] + ' ' + hm;
  };
  const minuter = (m) => m == null ? '–' : m < 60 ? m + ' min' : Math.floor(m / 60) + ' h ' + (m % 60 ? (m % 60) + ' min' : '');
  const titel = (a) => a.sak + (a.nummer ? ' ' + a.nummer : '');
  const visaToast = (t) => {
    S.toast = t;
    rita();
    clearTimeout(visaToast.t);
    visaToast.t = setTimeout(() => { S.toast = ''; rita(); }, 4000);
  };
  const arende = () => S.data.arenden.find((a) => a.id === S.sel);

  // ---- Hämta ----
  async function ladda(tyst) {
    try {
      const d = await api('service_list');
      // Nya fel sedan förra hämtningen: en ruta och vibration.
      const nya = d.arenden.filter((a) => a.status === 'ny');
      if (S.kanda) {
        const nytt = nya.filter((a) => !S.kanda.has(a.id + ':' + a.antal));
        if (nytt.length) {
          const a = nytt[0];
          S.toast = (a.antal > 1 ? 'Anmält igen: ' : 'Nytt fel: ') + kort(a.plats) + ', ' + titel(a) + (nytt.length > 1 ? ' (och ' + (nytt.length - 1) + ' till)' : '');
          clearTimeout(visaToast.t);
          visaToast.t = setTimeout(() => { S.toast = ''; rita(); }, 6000);
          if (navigator.vibrate) navigator.vibrate([150, 80, 150]);
        }
      }
      S.kanda = new Set(nya.map((a) => a.id + ':' + a.antal));
      if (navigator.setAppBadge) navigator.setAppBadge(nya.length).catch(() => {});
      document.title = (nya.length ? '(' + nya.length + ') ' : '') + d.namn;
      S.data = d;
      S.fel = '';
      // Den som skriver eller fyller i ska inte bli avbruten av en uppdatering.
      if (!tyst || S.vy === 'lista' || S.vy === 'oversikt' || (S.vy === 'karta' && !pek.size) || S.toast) rita();
    } catch (e) {
      if (e instanceof InteInloggad) { S.data = null; S.kanda = null; ritaLogin(); return; }
      if (!tyst) { S.fel = e.message; S.data ? rita() : (app.innerHTML = '<main><p class="tomt">' + esc(e.message) + '</p><button class="knapp" data-a="ladda">Försök igen</button></main>'); }
    }
  }

  // ---- Inloggning ----
  function ritaLogin(fel) {
    app.innerHTML = `<div class="top"><div><b>${esc(SERVICE.namn)}</b></div></div>
      <main class="login"><h1>Logga in</h1>
      <p>Skriv din kod med 8 siffror. Du får den av den som sköter webbplatsen. Mobilen kommer ihåg dig sedan.</p>
      <form id="loginForm"><label for="kod">Kod</label>
      <input id="kod" type="tel" inputmode="numeric" autocomplete="one-time-code" maxlength="9" required>
      ${fel ? `<p class="fel" role="alert">${esc(fel)}</p>` : ''}
      <button class="knapp">Logga in</button></form></main>`;
    const f = document.getElementById('loginForm');
    document.getElementById('kod').focus();
    f.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      f.querySelector('button').disabled = true;
      try {
        await api('service_login', { kod: document.getElementById('kod').value });
        await ladda();
      } catch (e) { ritaLogin(e.message); }
    });
  }

  // ---- Vyerna ----
  function kortHtml(a) {
    const info = a.status === 'pagar' ? 'Tagen av ' + a.av : a.status === 'klar' ? 'Klar ' + tid(a.klar) + ', ' + a.av
      : a.antal > 1 ? a.antal + ' anmälningar' : a.kalla === 'personal' ? 'Lagt till av ' + a.skapadAv : 'Från en gäst';
    return `<button class="kort" data-a="oppna" data-v="${a.id}"><span class="rad1"><span>${esc(titel(a))}</span><span class="tid">${esc(tid(a.skapad))}</span></span>
      <span>${esc(a.problem)}</span><span class="info">${esc(info)}</span></button>`;
  }

  function vyLista() {
    const d = S.data;
    const antal = (st) => d.arenden.filter((a) => a.status === st).length;
    let h = '<div class="flikar">' + FLIKAR.map(([id, namn]) =>
      `<button data-a="flik" data-v="${id}" aria-pressed="${S.flik === id}">${namn} (${antal(id)})</button>`).join('') + '</div>';
    const grupper = new Map();
    for (const a of d.arenden.filter((a) => a.status === S.flik)) {
      if (!grupper.has(a.plats)) grupper.set(a.plats, []);
      grupper.get(a.plats).push(a);
    }
    if (!grupper.size) h += `<p class="tomt">${S.flik === 'ny' ? 'Inga nya fel. Bra jobbat!' : S.flik === 'pagar' ? 'Ingen håller på med något just nu.' : 'Inga åtgärdade fel de senaste dagarna.'}</p>`;
    for (const [plats, list] of grupper) {
      h += `<div class="grupp"><span class="etikett">${esc(kort(plats))}</span>`;
      for (const a of list) h += kortHtml(a);
      h += '</div>';
    }
    return h;
  }

  function vyArende() {
    const a = arende();
    if (!a) { S.vy = 'lista'; return vyLista(); }
    const st = { ny: 'Ny', pagar: 'Pågår', klar: 'Åtgärdat' }[a.status];
    let h = `<button class="tillbaka" data-a="vy" data-v="lista">‹ Alla fel</button>
      <span class="etikett">${esc(a.plats || 'Okänd plats')}</span><h1>${esc(titel(a))}</h1><p class="problem">${esc(a.problem)}</p>
      <span class="status st-${a.status}">${st}</span>`;
    if (a.lage && S.data.karta) {
      const k = S.data.karta;
      h += `<button class="minikarta" data-a="visapakarta" data-v="${a.id}" data-x="${a.lage.x}" data-y="${a.lage.y}" aria-label="Visa på kartan"><span class="mk-yta">
        <img src="${esc(k.bild)}" width="${k.w}" height="${k.h}" alt=""><span class="prick st-${a.status} vald" style="left:${a.lage.x}%;top:${a.lage.y}%"></span></span></button>
        <button class="knapp ljus" data-a="visapakarta" data-v="${a.id}">Visa på kartan${a.lage.ungefar ? ' (ungefärligt läge)' : ''}</button>`;
    }
    for (const x of a.anmalningar) {
      if (!x.text && !x.bilder.length) continue;
      h += `<div class="ruta">${x.text ? `<span class="etikett">Gästen skriver</span><p>”${esc(x.text)}”</p>` : ''}
        ${x.bilder.length ? '<div class="bilder">' + x.bilder.map((b) => `<a href="${esc(SERVICE.api)}?action=service_bild&amp;f=${encodeURIComponent(b)}" target="_blank" rel="noopener"><img src="${esc(SERVICE.api)}?action=service_bild&amp;f=${encodeURIComponent(b)}" alt="Gästens bild"></a>`).join('') + '</div>' : ''}</div>`;
    }
    if (a.text) h += `<div class="ruta"><span class="etikett">Anteckning</span><p>${esc(a.text)}</p></div>`;
    const kontakt = a.anmalningar.filter((x) => x.telefon || x.namn).map((x) => [x.namn, x.telefon].filter(Boolean).join(', '));
    h += `<div class="meta"><div>${a.kalla === 'personal' ? 'Lagt till av ' + esc(a.skapadAv) : 'Anmält'} ${esc(tid(a.skapad))}</div>
      ${a.antal > 1 ? `<div><b>${a.antal} gäster har anmält samma fel</b></div>` : ''}
      ${a.status === 'pagar' ? `<div>Tagen av ${esc(a.av)}</div>` : ''}
      ${kontakt.map((k) => `<div>Gäst: ${esc(k)}</div>`).join('')}</div>`;
    if (a.status === 'ny') h += '<button class="knapp" data-a="andra" data-v="ta">Jag tar det</button>';
    if (a.status === 'pagar') {
      const min = a.av === S.data.me;
      h += `<label for="komm">Vad gjorde du? (frivilligt)</label>
        <textarea id="komm" rows="3" maxlength="1000" placeholder="T.ex. bytt munstycke">${esc(S.komm)}</textarea>
        <label class="knapp ljus" style="display:flex;align-items:center;justify-content:center;color:var(--knapp);margin:12px 0 0">
          <input type="file" id="foto" accept="image/*" capture="environment" hidden>${S.foto ? 'Foto valt ✓' : 'Lägg till foto'}</label>
        <button class="knapp ok" data-a="andra" data-v="klar">Markera som åtgärdat</button>
        ${min ? '<button class="lank" data-a="andra" data-v="slapp">Släpp, någon annan får ta det</button>' : `<button class="lank" data-a="andra" data-v="overta">Ta över från ${esc(a.av)}</button>`}`;
    }
    if (a.status === 'klar') {
      h += `<div class="klarruta"><b>Åtgärdat ${esc(tid(a.klar))} av ${esc(a.av)}</b>${a.kommentar ? `<p style="margin:4px 0 0">${esc(a.kommentar)}</p>` : ''}
        ${a.foton.length ? '<div class="bilder">' + a.foton.map((b) => `<img src="${esc(SERVICE.api)}?action=service_bild&amp;f=${encodeURIComponent(b)}" alt="Foto">`).join('') + '</div>' : ''}</div>
        <button class="knapp ljus" data-a="andra" data-v="oppna">Öppna igen</button>`;
    }
    h += '<ul class="logg">' + a.logg.slice().reverse().map((l) => `<li>${esc(tid(l.tid))} · ${esc(l.vad)}${l.vem ? ' · ' + esc(l.vem) : ''}</li>`).join('') + '</ul>';
    return h;
  }

  // Kartan: alla öppna fel som prickar. Fel på samma ställe blir en prick med antalet; ett tryck visar dem under kartan.
  function vyKarta() {
    const k = S.data.karta;
    if (!k) return '<p class="tomt">Ingen karta är inlagd.</p>';
    const oppna = S.data.arenden.filter((a) => a.status !== 'klar');
    const grupper = new Map(), utan = [];
    for (const a of oppna) {
      if (!a.lage) { utan.push(a); continue; }
      const key = a.lage.x.toFixed(1) + ',' + a.lage.y.toFixed(1);
      if (!grupper.has(key)) grupper.set(key, []);
      grupper.get(key).push(a);
    }
    let h = `<div class="kartverktyg"><span class="forklaring"><i class="prick st-ny"></i>Ny <i class="prick st-pagar"></i>Pågår</span>
      <span><button data-a="zoom" data-v="-1" aria-label="Zooma ut">−</button><button data-a="zoom" data-v="1" aria-label="Zooma in">+</button></span></div>
      <div class="kartram" id="kartram"><div class="kartyta"><img draggable="false" src="${esc(k.bild)}" width="${k.w}" height="${k.h}" alt="Kartan över området">`;
    for (const [key, list] of grupper) {
      const a = list[0], st = list.some((x) => x.status === 'ny') ? 'ny' : 'pagar';
      const namn = kort(a.plats) + ': ' + list.map(titel).join(', ');
      h += `<button class="prick st-${st}${S.prick === key ? ' vald' : ''}" style="left:${a.lage.x}%;top:${a.lage.y}%" data-a="prick" data-v="${key}" aria-label="${esc(namn)}">${list.length > 1 ? list.length : ''}</button>`;
    }
    h += '</div></div><p class="kartips">Dra för att flytta. Nyp eller dubbeltryck för att zooma.</p>';
    if (S.prick && grupper.has(S.prick)) {
      const list = grupper.get(S.prick);
      h += `<div class="grupp" style="margin-top:12px"><span class="etikett">${esc(kort(list[0].plats))}${list.some((a) => a.lage.ungefar) ? ' · ungefärligt läge' : ''}</span>${list.map(kortHtml).join('')}</div>`;
    } else if (grupper.size) h += '<p class="meta">Tryck på en prick för att se felen där.</p>';
    else h += '<p class="tomt">Inga öppna fel på kartan.</p>';
    if (utan.length) h += `<div class="grupp"><span class="etikett">Utan läge på kartan (${utan.length})</span>${utan.map(kortHtml).join('')}</div>`;
    return h;
  }

  function vyNy() {
    const v = S.data.val;
    const n = S.ny || (S.ny = { plats: v.platser[0] || '', sak: '', problem: '', nummer: '', text: '', jag: true });
    const saker = v.utrustning[n.plats] || v.saker;
    if (!saker.includes(n.sak)) n.sak = saker[0] || '';
    const probl = v.problemPerSak[n.sak] || v.problem;
    if (!probl.includes(n.problem)) n.problem = probl[0] || '';
    const sel = (id, list, val) => `<select id="${id}" data-f="${id}">` + list.map((o) => `<option${o === val ? ' selected' : ''}>${esc(o)}</option>`).join('') + '</select>';
    return `<h1>Lägg till fel</h1><p class="meta">Något du själv ser. Det hamnar i samma lista som gästernas.</p>
      <label for="plats">Var?</label>${sel('plats', v.platser, n.plats)}
      <label for="nummer">Nummer (stuga eller plats, frivilligt)</label><input type="text" id="nummer" data-f="nummer" maxlength="30" value="${esc(n.nummer)}">
      <label for="sak">Vad?</label>${sel('sak', saker, n.sak)}
      ${probl.length ? `<label for="problem">Vad är fel?</label>${sel('problem', probl, n.problem)}` : ''}
      <label for="text">Anteckning (frivilligt)</label><textarea id="text" data-f="text" rows="2" maxlength="1000">${esc(n.text)}</textarea>
      <label class="kryss"><input type="checkbox" data-f="jag"${n.jag ? ' checked' : ''}> Jag tar det själv</label>
      <button class="knapp" data-a="lagg">Lägg till</button>`;
  }

  function vyOversikt() {
    const s = S.data.statistik;
    const max = Math.max(1, ...s.topp.map((t) => t.antal));
    return `<h1>Översikt</h1>
      <div class="siffror"><div><b>${s.nya + s.pagar}</b><span>öppna just nu</span></div><div><b>${s.klaraIdag}</b><span>åtgärdade i dag</span></div></div>
      <div class="ruta"><span class="etikett">Vanligast de senaste ${s.dagar} dagarna</span>
      ${s.topp.length ? s.topp.map((t) => `<div class="stapel"><div class="t"><span>${esc(t.namn)}</span><b>${t.antal}</b></div><div class="bar"><i style="width:${Math.round(t.antal / max * 100)}%"></i></div></div>`).join('') : '<p>Inga fel än.</p>'}</div>
      <div class="ruta"><span class="etikett">Från anmälan till åtgärdat</span><p>${s.klaraPeriod ? `I snitt <b>${minuter(s.snittMinuter)}</b> (${s.klaraPeriod} fel de senaste ${s.dagar} dagarna).` : 'Inga åtgärdade fel än.'}</p></div>
      <p class="meta">Inloggad som ${esc(S.data.me)}.</p><button class="knapp ljus" data-a="logout">Logga ut</button>`;
  }

  function rita() {
    if (!S.data) return;
    const d = S.data;
    const oppna = d.arenden.filter((a) => a.status !== 'klar').length;
    const vy = S.vy === 'arende' ? vyArende() : S.vy === 'ny' ? vyNy() : S.vy === 'oversikt' ? vyOversikt() : S.vy === 'karta' ? vyKarta() : vyLista();
    const flikar = [['lista', 'Fel'], ...(d.karta ? [['karta', 'Karta']] : []), ['ny', '+ Lägg till'], ['oversikt', 'Översikt']];
    const nav = flikar.map(([id, namn]) =>
      `<button data-a="vy" data-v="${id}"${S.vy === id || (id === 'lista' && S.vy === 'arende') ? ' aria-current="page"' : ''}>${namn}</button>`).join('');
    const y = window.scrollY;
    app.innerHTML = `<div class="top"><div><b>${esc(d.namn)}</b><small>${esc(d.me)}</small></div><span class="pill">${oppna} öppna</span></div>
      <main>${S.fel ? `<p class="fel" role="alert">${esc(S.fel)}</p>` : ''}${vy}</main>
      <nav aria-label="Meny"><div style="grid-template-columns:repeat(${flikar.length},minmax(0,1fr))">${nav}</div></nav>
      ${S.toast ? `<div class="toast" role="status">${esc(S.toast)}</div>` : ''}`;
    window.scrollTo(0, y);
    efterRitning();
  }

  // Kartorna behöver sina mått: den lilla kartan visar felets läge i mitten, den stora behåller utsnittet (S.kv)
  // eller visar ett visst fel i mitten (S.centrera = {x, y, s}).
  function efterRitning() {
    for (const m of app.querySelectorAll('.minikarta')) {
      const yta = m.firstElementChild, C = m.clientWidth, H = m.clientHeight, k = S.data.karta;
      const I = C * 3, IH = I * k.h / k.w;
      yta.style.width = I + 'px';
      yta.style.left = Math.min(0, Math.max(C - I, C / 2 - Number(m.dataset.x) / 100 * I)) + 'px';
      yta.style.top = Math.min(0, Math.max(H - IH, H / 2 - Number(m.dataset.y) / 100 * IH)) + 'px';
    }
    const ram = kram();
    if (!ram) return;
    if (S.centrera) {
      kCentrera(ram, S.centrera.x, S.centrera.y, S.centrera.s || Math.max(S.kv ? S.kv.s : 0, 3));
      S.centrera = null;
    } else if (!S.kv) {
      // Första gången: rutan fylls, med mitten över de öppna felen.
      const k = S.data.karta, p = S.data.arenden.filter((a) => a.status !== 'klar' && a.lage);
      const snitt = (f) => p.length ? p.reduce((t, a) => t + a.lage[f], 0) / p.length : 50;
      kCentrera(ram, snitt('x'), snitt('y'), Math.max(1.5, ram.clientHeight / (ram.clientWidth * k.h / k.w)));
    } else S.kv = kFix(ram, S.kv);
    kVisa(ram);
    ram.addEventListener('pointerdown', kNer);
    ram.addEventListener('wheel', kHjul, { passive: false });
    ram.addEventListener('gesturestart', (e) => e.preventDefault());   // Safari: nyp ska inte förstora sidan
  }

  // ---- Stora kartan: dra, nyp, dubbeltryck och scrollhjul, som i en kartapp ----
  // Kartytan är lika bred som rutan och flyttas och förstoras med transform. S.kv = { s, tx, ty } (förstoring och
  // förflyttning i px) överlever omritningarna. Prickarna krymps tillbaka med --s, så att de behåller sin storlek.
  const KMAX = 6;
  const pek = new Map();   // fingrar (eller musen) som är nere: id → {x, y}
  let gest = null, drog = false, senasteTryck = 0;
  const kram = () => document.getElementById('kartram');
  function kFix(ram, v) {
    const k = S.data.karta, C = ram.clientWidth, H = ram.clientHeight;
    v.s = Math.min(KMAX, Math.max(1, v.s));
    const W = C * v.s, MH = C * k.h / k.w * v.s;
    v.tx = W <= C ? (C - W) / 2 : Math.min(0, Math.max(C - W, v.tx));
    v.ty = MH <= H ? (H - MH) / 2 : Math.min(0, Math.max(H - MH, v.ty));
    return v;
  }
  function kVisa(ram, mjukt) {
    const yta = ram.firstElementChild;
    yta.classList.toggle('mjuk', !!mjukt);
    yta.style.transform = `translate(${S.kv.tx}px,${S.kv.ty}px) scale(${S.kv.s})`;
    yta.style.setProperty('--s', String(S.kv.s));
  }
  function kCentrera(ram, x, y, s) {
    const k = S.data.karta, C = ram.clientWidth, H = ram.clientHeight;
    S.kv = kFix(ram, { s, tx: C / 2 - x / 100 * C * s, ty: H / 2 - y / 100 * C * k.h / k.w * s });
  }
  // Förstorar med faktorn f runt punkten (px, py) i rutan.
  function kZoom(ram, f, px, py, mjukt) {
    const v = S.kv, s = Math.min(KMAX, Math.max(1, v.s * f)), r = s / v.s;
    S.kv = kFix(ram, { s, tx: px - (px - v.tx) * r, ty: py - (py - v.ty) * r });
    kVisa(ram, mjukt);
  }
  // Ny utgångspunkt för gesten: fingrarnas mittpunkt och avstånd, och utsnittet just då.
  function kStart(ram) {
    const r = ram.getBoundingClientRect(), p = [...pek.values()];
    gest = Object.assign(gest || {}, {
      mx: p.reduce((t, q) => t + q.x, 0) / p.length - r.left, my: p.reduce((t, q) => t + q.y, 0) / p.length - r.top,
      d: p.length > 1 ? Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y) : 0, v: { ...S.kv } });
  }
  function kNer(e) {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    pek.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pek.size === 1) { drog = false; gest = { start: { x: e.clientX, y: e.clientY } }; }
    kStart(e.currentTarget);
  }
  window.addEventListener('pointermove', (e) => {
    if (!pek.has(e.pointerId)) return;
    const ram = kram();
    if (!ram) { pek.clear(); return; }
    pek.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pek.size > 1 || Math.hypot(e.clientX - gest.start.x, e.clientY - gest.start.y) > 8) drog = true;
    if (!drog) return;
    const r = ram.getBoundingClientRect(), p = [...pek.values()], v0 = gest.v;
    const mx = p.reduce((t, q) => t + q.x, 0) / p.length - r.left, my = p.reduce((t, q) => t + q.y, 0) / p.length - r.top;
    let s = v0.s;
    if (p.length > 1 && gest.d) s = Math.min(KMAX, Math.max(1, v0.s * Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y) / gest.d));
    // Kartpunkten som var under fingrarna när gesten började stannar under dem.
    const wx = (gest.mx - v0.tx) / v0.s, wy = (gest.my - v0.ty) / v0.s;
    S.kv = kFix(ram, { s, tx: mx - wx * s, ty: my - wy * s });
    kVisa(ram);
  });
  const kUpp = (e) => {
    if (!pek.has(e.pointerId)) return;
    pek.delete(e.pointerId);
    const ram = kram();
    if (!ram) return;
    if (pek.size) { kStart(ram); return; }   // ett finger kvar: fortsätt flytta därifrån
    if (!drog && e.type === 'pointerup' && !e.target.closest('.prick')) {
      const nu = Date.now();
      if (nu - senasteTryck < 320) {
        const r = ram.getBoundingClientRect();
        kZoom(ram, 2, e.clientX - r.left, e.clientY - r.top, true);
        senasteTryck = 0;
      } else senasteTryck = nu;
    }
  };
  window.addEventListener('pointerup', kUpp);
  window.addEventListener('pointercancel', kUpp);
  function kHjul(e) {
    e.preventDefault();
    const ram = e.currentTarget, r = ram.getBoundingClientRect();
    kZoom(ram, Math.exp(-e.deltaY / 400), e.clientX - r.left, e.clientY - r.top);
  }
  // Efter att man dragit i kartan ska inte en prick öppnas av samma tryck.
  app.addEventListener('click', (e) => {
    if (drog && e.target.closest('#kartram')) { e.stopPropagation(); e.preventDefault(); drog = false; }
  }, true);

  // ---- Händelser ----
  app.addEventListener('input', (ev) => {
    const t = ev.target;
    if (t.id === 'komm') S.komm = t.value;
    if (t.dataset.f && S.ny && t.type !== 'checkbox' && t.tagName !== 'SELECT') S.ny[t.dataset.f] = t.value;
  });
  app.addEventListener('change', (ev) => {
    const t = ev.target;
    if (t.id === 'foto') { S.foto = t.files[0] || null; rita(); }
    if (t.dataset.f && S.ny) {
      S.ny[t.dataset.f] = t.type === 'checkbox' ? t.checked : t.value;
      if (t.tagName === 'SELECT') rita();
    }
  });
  app.addEventListener('click', async (ev) => {
    const b = ev.target.closest('[data-a]');
    if (!b || S.upptagen) return;
    const a = b.dataset.a, v = b.dataset.v;
    if (a === 'ladda') return ladda();
    if (a === 'flik') { S.flik = v; return rita(); }
    if (a === 'prick') { S.prick = S.prick === v ? null : v; return rita(); }
    if (a === 'visapakarta') {
      const x = S.data.arenden.find((y) => y.id === Number(v));
      S.vy = 'karta'; S.prick = x.lage.x.toFixed(1) + ',' + x.lage.y.toFixed(1); S.centrera = { x: x.lage.x, y: x.lage.y };
      window.scrollTo(0, 0);
      return rita();
    }
    if (a === 'zoom') {
      // Zooma runt mitten av det som syns.
      const ram = kram();
      return kZoom(ram, v === '1' ? 1.6 : 1 / 1.6, ram.clientWidth / 2, ram.clientHeight / 2, true);
    }
    if (a === 'vy') { S.vy = v; S.fel = ''; window.scrollTo(0, 0); return rita(); }
    if (a === 'oppna') { S.vy = 'arende'; S.sel = Number(v); S.komm = ''; S.foto = null; S.fel = ''; window.scrollTo(0, 0); return rita(); }
    S.upptagen = true;
    b.disabled = true;
    try {
      if (a === 'andra') {
        const fd = new FormData();
        fd.append('id', String(S.sel));
        fd.append('vad', v);
        if (v === 'klar') { fd.append('kommentar', S.komm); if (S.foto) fd.append('foto', S.foto); }
        const r = await api('service_andra', null, fd);
        S.data.arenden = S.data.arenden.map((x) => x.id === r.arende.id ? r.arende : x);
        if (S.kanda) S.kanda.add(r.arende.id + ':' + r.arende.antal);   // egna ändringar ger ingen ruta
        if (v === 'klar') { S.komm = ''; S.foto = null; }
        S.upptagen = false;
        visaToast({ ta: 'Du har tagit felet. De andra ser att det är ditt.', overta: 'Nu är felet ditt.', slapp: 'Felet är släppt.', klar: 'Åtgärdat. Bra jobbat!', oppna: 'Felet är öppnat igen.' }[v]);
        ladda(true);
      } else if (a === 'lagg') {
        const r = await api('service_ny', S.ny);
        if (S.kanda) S.kanda.add(r.arende.id + ':' + r.arende.antal);
        S.upptagen = false;
        S.ny = null;
        S.vy = 'lista';
        S.flik = r.arende.status;
        await ladda(true);
        visaToast(r.arende.hur === 'kand' ? 'Felet fanns redan. Det är markerat som anmält igen.' : 'Felet är tillagt.');
      } else if (a === 'logout') {
        await api('service_logout', {});
        S.data = null;
        S.kanda = null;
        ritaLogin();
      }
    } catch (e) {
      if (e instanceof InteInloggad) { S.data = null; ritaLogin(); }
      else { S.fel = e.message; rita(); }
    } finally {
      S.upptagen = false;
    }
  });

  setInterval(() => { if (!document.hidden && S.data && !S.upptagen) ladda(true); }, 20000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && S.data) ladda(true); });
  // app.php vet redan om mobilen är inloggad, så att inloggningen visas direkt utan ett anrop som nekas.
  if (SERVICE.inloggad) ladda(); else ritaLogin();
})();
