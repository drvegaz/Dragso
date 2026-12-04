// Datumväljare med från och till i ett fält (Andreas 2026-12-04: "slipper välja två datum i två olika väljare").
// Gäller alla formulär med fälten arrival och departure (Bo hos oss, Lediga platser, karta-labb). Utan skript syns de
// två vanliga datumfälten. Med skript blir de dolda fält och ett fält "Datum" öppnar en kalender: första klicket är
// ankomsten, andra avresan. Två månader bredvid varandra (i mobilen under varandra), måndag först.
// Andra skript som ändrar datumen (t.ex. Nästa dag på Lediga platser) skickar händelsen 'datumval' på formuläret, så
// skrivs fältet om. När gästen valt skickas 'change' på båda fälten och 'datumval-klar' på formuläret.
// data-dagpilar på formuläret (Lediga platser, Mattias 2026-12-04): pilar ‹ › på var sida om fältet flyttar vistelsen en
// dag (lika många nätter) och skickar 'datumval-flytta' på formuläret.
(() => {
  const lang = (document.documentElement.lang || 'sv').slice(0, 2);
  const ALLA = {
    sv: { datum: 'Datum', valj: 'Välj datum', ankomst: 'Välj ankomstdag', avresa: 'Välj avresedag', rensa: 'Rensa', klar: 'Klar',
      natt1: '1 natt', natter: '{n} nätter', forra: 'Förra månaden', nasta: 'Nästa månad', kalender: 'Välj ankomst och avresa', dagFore: 'Dagen före', dagEfter: 'Nästa dag', locale: 'sv-SE' },
    en: { datum: 'Dates', valj: 'Choose dates', ankomst: 'Choose arrival date', avresa: 'Choose departure date', rensa: 'Clear', klar: 'Done',
      natt1: '1 night', natter: '{n} nights', forra: 'Previous month', nasta: 'Next month', kalender: 'Choose arrival and departure', dagFore: 'Previous day', dagEfter: 'Next day', locale: 'en-GB' },
    de: { datum: 'Datum', valj: 'Datum wählen', ankomst: 'Anreisetag wählen', avresa: 'Abreisetag wählen', rensa: 'Löschen', klar: 'Fertig',
      natt1: '1 Nacht', natter: '{n} Nächte', forra: 'Vorheriger Monat', nasta: 'Nächster Monat', kalender: 'Anreise und Abreise wählen', dagFore: 'Vortag', dagEfter: 'Nächster Tag', locale: 'de-DE' },
  };
  const S = ALLA[lang] || ALLA.en;
  const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
  const natter = (a, b) => Math.round((parse(b) - parse(a)) / 864e5);
  const kort = (s) => parse(s).toLocaleDateString(S.locale, { weekday: 'short', day: 'numeric', month: 'short' });
  const smal = () => matchMedia('(max-width: 700px)').matches;
  let nr = 0;

  document.querySelectorAll('form').forEach((form) => {
    const fa = form.querySelector('input[name="arrival"]'), fd = form.querySelector('input[name="departure"]');
    if (!fa || !fd) return;
    const id = 'dv' + ++nr;
    const la = fa.closest('label'), ld = fd.closest('label');
    // Fältet i stället för de två etiketterna (fälten flyttas in i det och blir dolda).
    const box = document.createElement('div'), pilar = form.dataset.dagpilar !== undefined;
    box.className = 'dv' + (pilar ? ' med-pilar' : '');
    box.innerHTML = `<span class="dv-etikett" id="${id}-e">${S.datum}</span>
      <div class="dv-rad">${pilar ? `<button type="button" class="dv-dagpil" data-flytta="-1" aria-label="${S.dagFore}" title="${S.dagFore}">‹</button>` : ''}
      <button type="button" class="dv-falt" aria-haspopup="dialog" aria-expanded="false" aria-controls="${id}-p" aria-labelledby="${id}-e ${id}-v">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></svg>
        <span id="${id}-v" class="dv-varde"></span></button>
      ${pilar ? `<button type="button" class="dv-dagpil" data-flytta="1" aria-label="${S.dagEfter}" title="${S.dagEfter}">›</button>` : ''}</div>
      <div class="dv-pop" id="${id}-p" role="dialog" aria-label="${S.kalender}" hidden>
        <div class="dv-huvud"><button type="button" class="dv-pil" data-steg="-1" aria-label="${S.forra}">‹</button>
          <p class="dv-hjalp" aria-live="polite"></p>
          <button type="button" class="dv-pil" data-steg="1" aria-label="${S.nasta}">›</button></div>
        <div class="dv-manader"></div>
        <div class="dv-fot"><button type="button" class="dv-rensa">${S.rensa}</button><span class="dv-sum"></span><button type="button" class="btn btn-boka dv-klar">${S.klar}</button></div>
      </div>`;
    (la || fa).before(box);
    for (const [f, l] of [[fa, la], [fd, ld]]) { f.type = 'hidden'; f.required = false; box.appendChild(f); l?.remove(); }
    const knapp = box.querySelector('.dv-falt'), pop = box.querySelector('.dv-pop'), manader = box.querySelector('.dv-manader');
    const hjalp = box.querySelector('.dv-hjalp'), sum = box.querySelector('.dv-sum'), varde = box.querySelector('.dv-varde');

    const idag = new Date(); idag.setHours(0, 0, 0, 0);
    const sista = addDays(idag, 395);
    let a = '', d = '', hover = '', visad = null;   // visad = första månaden som visas

    const pilFore = box.querySelector('[data-flytta="-1"]'), pilEfter = box.querySelector('[data-flytta="1"]');
    const text = () => {
      const tomt = !fa.value || !fd.value;
      if (pilFore) { pilFore.disabled = tomt || parse(fa.value) <= idag; pilEfter.disabled = tomt || parse(fd.value) >= sista; }
      if (tomt) { varde.textContent = S.valj; box.classList.add('tom'); return; }
      box.classList.remove('tom');
      const n = natter(fa.value, fd.value);
      varde.innerHTML = `${kort(fa.value)} – ${kort(fd.value)} <small>${n === 1 ? S.natt1 : S.natter.replace('{n}', n)}</small>`;
    };

    const manad = (start) => {
      const y = start.getFullYear(), m = start.getMonth();
      const forst = new Date(y, m, 1), dagar = new Date(y, m + 1, 0).getDate(), tom = (forst.getDay() + 6) % 7;
      const namn = forst.toLocaleDateString(S.locale, { month: 'long', year: 'numeric' });
      const vd = [...Array(7)].map((_, i) => new Date(2024, 0, 1 + i).toLocaleDateString(S.locale, { weekday: 'short' }).replace('.', '').slice(0, 2));
      const slutet = d || (a && hover > a ? hover : '');
      let h = `<div class="dv-manad"><p class="dv-namn">${namn}</p><div class="dv-rutnat" role="grid">${vd.map((x) => `<span class="dv-vd" aria-hidden="true">${x}</span>`).join('')}`;
      h += '<span></span>'.repeat(tom);
      for (let i = 1; i <= dagar; i++) {
        const dag = new Date(y, m, i), s = iso(dag);
        const av = dag < idag || dag > sista;
        const k = ['dv-dag'];
        if (s === a) k.push('start');
        if (s === slutet) k.push('slut');
        if (a && slutet && s > a && s < slutet) k.push('mellan');
        if (s === iso(idag)) k.push('idag');
        h += `<button type="button" class="${k.join(' ')}" data-d="${s}"${av ? ' disabled' : ''} aria-pressed="${s === a || s === d}"
          aria-label="${dag.toLocaleDateString(S.locale, { weekday: 'long', day: 'numeric', month: 'long' })}" tabindex="-1">${i}</button>`;
      }
      return h + '</div></div>';
    };

    const rita = (fokus) => {
      const antal = 2;
      manader.innerHTML = [...Array(antal)].map((_, i) => manad(new Date(visad.getFullYear(), visad.getMonth() + i, 1))).join('');
      pop.querySelector('[data-steg="-1"]').disabled = visad <= new Date(idag.getFullYear(), idag.getMonth(), 1);
      pop.querySelector('[data-steg="1"]').disabled = new Date(visad.getFullYear(), visad.getMonth() + antal, 1) > sista;
      hjalp.textContent = !a || d ? S.ankomst : S.avresa;
      sum.innerHTML = a && d ? `${kort(a)} – ${kort(d)} · ${natter(a, d) === 1 ? S.natt1 : S.natter.replace('{n}', natter(a, d))}` : a ? kort(a) + ' –' : '';
      pop.querySelector('.dv-klar').disabled = !(a && d);
      // Rovande tabbindex: en dag i taget går att nå med Tab, pilarna flyttar.
      const knappar = [...manader.querySelectorAll('.dv-dag:not(:disabled)')];
      const mal = knappar.find((b) => b.dataset.d === fokus) || knappar.find((b) => b.dataset.d === (d || a)) || knappar[0];
      if (mal) { mal.tabIndex = 0; if (fokus) mal.focus(); }
    };

    const oppna = () => {
      a = fa.value; d = fd.value; hover = '';
      const bas = a ? parse(a) : idag;
      visad = new Date(bas.getFullYear(), bas.getMonth(), 1);
      pop.hidden = false; knapp.setAttribute('aria-expanded', 'true'); box.classList.add('oppen');
      rita(a || iso(idag));
    };
    const stang = (tillbaka) => {
      if (pop.hidden) return;
      pop.hidden = true; knapp.setAttribute('aria-expanded', 'false'); box.classList.remove('oppen');
      if (tillbaka) knapp.focus();
    };
    const spara = () => {
      fa.value = a; fd.value = d;
      fa.dispatchEvent(new Event('change', { bubbles: true })); fd.dispatchEvent(new Event('change', { bubbles: true }));
      text();
      form.dispatchEvent(new CustomEvent('datumval-klar', { bubbles: true }));
    };

    knapp.addEventListener('click', () => (pop.hidden ? oppna() : stang()));
    box.querySelectorAll('[data-flytta]').forEach((b) => b.addEventListener('click', () => {
      if (!fa.value || !fd.value) return;
      const n = Number(b.dataset.flytta), na = addDays(parse(fa.value), n), nd = addDays(parse(fd.value), n);
      if (na < idag || nd > sista) return;
      fa.value = iso(na); fd.value = iso(nd);
      stang();
      text();
      form.dispatchEvent(new CustomEvent('datumval-flytta', { bubbles: true, detail: n }));
    }));
    pop.addEventListener('click', (e) => {
      const steg = e.target.closest('[data-steg]');
      if (steg) { visad = new Date(visad.getFullYear(), visad.getMonth() + Number(steg.dataset.steg), 1); rita(); return; }
      if (e.target.closest('.dv-rensa')) { a = d = ''; fa.value = fd.value = ''; text(); rita(iso(idag)); return; }
      if (e.target.closest('.dv-klar')) { if (a && d) { spara(); stang(true); } return; }
      const b = e.target.closest('.dv-dag');
      if (!b || b.disabled) return;
      const s = b.dataset.d;
      if (!a || d || s <= a) { a = s; d = ''; rita(s); return; }
      d = s; spara(); rita(s);
      setTimeout(() => stang(true), 250);   // så att man hinner se valet
    });
    // Förhandsvisning av perioden när man pekar på avresedagen.
    manader.addEventListener('mouseover', (e) => {
      const b = e.target.closest('.dv-dag');
      if (!a || d || !b || b.dataset.d === hover) return;
      hover = b.dataset.d;
      manader.querySelectorAll('.dv-dag').forEach((x) => {
        x.classList.toggle('mellan', x.dataset.d > a && x.dataset.d < hover);
        x.classList.toggle('slut', x.dataset.d === hover && hover > a);
      });
    });
    pop.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { e.preventDefault(); stang(true); return; }
      const b = e.target.closest('.dv-dag');
      const steg = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
      if (!b || !steg) return;
      e.preventDefault();
      const ny = addDays(parse(b.dataset.d), steg);
      if (ny < idag || ny > sista) return;
      const forsta = visad, efter = new Date(visad.getFullYear(), visad.getMonth() + 2, 1);
      if (ny < forsta) visad = new Date(visad.getFullYear(), visad.getMonth() - 1, 1);
      if (ny >= efter) visad = new Date(visad.getFullYear(), visad.getMonth() + 1, 1);
      rita(iso(ny));
    });
    // composedPath: dagknappen man klickade har redan ritats om (och tagits bort) när klicket når dokumentet.
    document.addEventListener('click', (e) => { if (!pop.hidden && !e.composedPath().includes(box)) stang(); });
    // Sök utan datum: öppna kalendern i stället.
    form.addEventListener('submit', (e) => {
      if (fa.value && fd.value) return;
      e.preventDefault(); e.stopImmediatePropagation();
      oppna();
    }, true);
    form.addEventListener('datumval', text);
    text();
  });
})();
