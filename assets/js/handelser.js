// FÖRSLAG "Händer i dag" (På plats, includes/handelser.php): servern ritar dagens lista; skriptet sätter Pågår nu,
// "om 25 min" på nästa händelse, gömmer det som har varit och visar morgondagen när dagen är slut. Räknar om varje halvminut.
(() => {
  const box = document.querySelector('[data-handelser]');
  if (!box) return;
  const T = JSON.parse(box.dataset.handelser);
  const lista = box.querySelector('.h-idag'), imorgon = box.querySelector('.h-imorgon'), knapp = box.querySelector('.h-visa-varit');
  const rader = [...lista.querySelectorAll('li')];
  const pad = (n) => String(n).padStart(2, '0');
  const fmt = (m) => pad(Math.floor(m / 60) % 24) + '.' + pad(m % 60);
  let filter = 'alla', visaVarit = false;
  const passar = (li) => filter === 'alla' || li.dataset.for === 'alla' || (filter === 'barn' ? ['barn', 'unga'] : ['vuxna']).includes(li.dataset.for);

  const rita = () => {
    const d = new Date(Date.now() + (T.skillnad || 0) * 1000);
    const nu = d.getHours() * 60 + d.getMinutes();
    // Ny dag medan sidan är öppen: ladda om (servern ritar dagens lista). Bara en gång per minut, så att den aldrig snurrar.
    const pad2 = (n) => String(n).padStart(2, '0'), dagNu = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    if (/^\d{4}-\d\d-\d\d$/.test(T.idag || '') && dagNu > T.idag && Date.now() - (+(() => { try { return sessionStorage.getItem('dr-h-omladdad'); } catch (e) { return 0; } })() || 0) > 60000) {
      try { sessionStorage.setItem('dr-h-omladdad', String(Date.now())); } catch (e) {}
      location.reload(); return;
    }
    let varit = 0, nastaSatt = false, kvar = 0;
    for (const li of rader) {
      const start = li.dataset.start === '' ? null : +li.dataset.start, slut = +li.dataset.slut;
      const st = li.querySelector('.h-status');
      li.classList.remove('nu', 'nasta', 'varit');
      st.textContent = '';
      if (start !== null && slut <= nu) { li.classList.add('varit'); if (passar(li)) varit++; }
      else if (start !== null && start <= nu) { li.classList.add('nu'); st.textContent = T.nu + ' · ' + T.kvar.replace('{tid}', fmt(slut)); }
      else if (start !== null && !nastaSatt && passar(li)) {
        nastaSatt = true; li.classList.add('nasta');
        const m = start - nu;
        st.textContent = m < 60 ? T.om.replace('{min}', m) : T.omh.replace('{h}', Math.floor(m / 60)).replace('{min}', m % 60);
      }
      li.hidden = !passar(li) || (li.classList.contains('varit') && !visaVarit);
      if (passar(li) && start !== null && !li.classList.contains('varit')) kvar++;
    }
    knapp.hidden = varit === 0;
    knapp.textContent = visaVarit ? T.dolj : T.varit.replace('{n}', varit);
    const slut = kvar === 0;
    box.querySelector('.h-inget').hidden = !slut;
    if (imorgon) imorgon.hidden = !slut;
    box.querySelector('.h-tomt').hidden = slut || rader.some(li => !li.hidden);
  };

  box.querySelectorAll('.h-filter .chip').forEach(b => b.addEventListener('click', () => {
    filter = b.dataset.filter;
    box.querySelectorAll('.h-filter .chip').forEach(x => x.setAttribute('aria-pressed', String(x === b)));
    rita();
  }));
  knapp.addEventListener('click', () => { visaVarit = !visaVarit; rita(); });
  rita();
  setInterval(rita, 30000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) rita(); });
})();
