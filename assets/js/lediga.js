// Kalender med lediga datum på stugsidorna. includes/cabin.php skriver <section class="lediga" data-lediga="<sida>" hidden>,
// och skriptet fyller den med en månad i taget (tolv månader framåt). Uppgifterna kommer från /api/lediga.php
// (bokningens kalender, sparad en timme på servern). Utan skriptet syns sidan som vanligt.
// Välja nätter (2026-12-04): varje ledig dag är en knapp för den natten. Första klicket = ankomstnatten, nästa = sista
// natten (också i en annan månad). Under kalendern: datumen, ungefärligt pris, gäster och Boka, som öppnar bokningen
// (data-boka) med datumen och stugan (data-pool, data-pooltype) ifyllda. Nätter med fullbokat emellan går inte att välja.
(() => {
  const box = document.querySelector('section.lediga[data-lediga]');
  if (!box || /[?&]edit\b/.test(location.search)) return;
  const cabin = box.dataset.lediga;
  const lang = document.documentElement.lang || 'sv';
  const sv = lang === 'sv';
  const TX = {
    sv: {
      title: 'Lediga datum', prev: 'Föregående månad', next: 'Nästa månad',
      ok: 'Ledigt', low: 'Sista lediga', full: 'Fullbokat', loading: 'Hämtar…',
      error: 'Vi kunde inte hämta datumen just nu. Se bokningen för lediga datum.',
      note: 'Pris per natt. Det slutliga priset ser du i bokningen.',
      free: (n) => n === 1 ? 'sista lediga' : `${n} lediga`, none: 'fullbokat',
      hint: 'Klicka på dagen du kommer och sedan på den sista natten du stannar.',
      more: 'Stannar du längre? Klicka på den sista natten.',
      nights: (n) => n === 1 ? '1 natt' : `${n} nätter`, arrive: 'Ankomst', depart: 'avresa',
      about: (kr) => `Ca ${kr} kr`, rules: 'Minsta antal nätter och bytesdagar ser du i bokningen.',
      gap: 'Det finns fullbokade nätter emellan. Välj en kortare vistelse eller andra datum.',
      adults: 'Vuxna', children: 'Barn', book: 'Boka', clear: 'Välj om',
    },
    en: {
      title: 'Available dates', prev: 'Previous month', next: 'Next month',
      ok: 'Available', low: 'Last one left', full: 'Fully booked', loading: 'Loading…',
      error: 'We couldn’t fetch the dates right now. See the booking for availability.',
      note: 'Price per night in SEK. The final price is shown in the booking.',
      free: (n) => n === 1 ? 'last one available' : `${n} available`, none: 'fully booked',
      hint: 'Click the day you arrive, then the last night of your stay.',
      more: 'Staying longer? Click the last night.',
      nights: (n) => n === 1 ? '1 night' : `${n} nights`, arrive: 'Arrival', depart: 'departure',
      about: (kr) => `About SEK ${kr}`, rules: 'Minimum stay and changeover days are shown in the booking.',
      gap: 'Some nights in between are fully booked. Choose a shorter stay or other dates.',
      adults: 'Adults', children: 'Children', book: 'Book', clear: 'Start over',
    },
    de: {
      title: 'Freie Termine', prev: 'Vorheriger Monat', next: 'Nächster Monat',
      ok: 'Frei', low: 'Letzte frei', full: 'Ausgebucht', loading: 'Wird geladen…',
      error: 'Die Termine konnten gerade nicht geladen werden. Freie Termine finden Sie in der Buchung.',
      note: 'Preis pro Nacht in SEK. Den endgültigen Preis sehen Sie in der Buchung.',
      free: (n) => n === 1 ? 'letzte frei' : `${n} frei`, none: 'ausgebucht',
      hint: 'Klicken Sie auf den Anreisetag und dann auf die letzte Nacht Ihres Aufenthalts.',
      more: 'Länger bleiben? Klicken Sie auf die letzte Nacht.',
      nights: (n) => n === 1 ? '1 Nacht' : `${n} Nächte`, arrive: 'Anreise', depart: 'Abreise',
      about: (kr) => `Ca. ${kr} SEK`, rules: 'Mindestaufenthalt und Wechseltage sehen Sie in der Buchung.',
      gap: 'Dazwischen sind Nächte ausgebucht. Wählen Sie einen kürzeren Aufenthalt oder andere Termine.',
      adults: 'Erwachsene', children: 'Kinder', book: 'Buchen', clear: 'Neu wählen',
    },
  };
  const T = TX[lang] || TX.en;
  const locale = sv ? 'sv-SE' : lang === 'de' ? 'de-DE' : 'en-GB';
  const pad = (n) => String(n).padStart(2, '0');
  const ymd = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const date = (key) => { const [y, m, d] = key.split('-').map(Number); return new Date(y, m - 1, d); };
  const plus = (key, n) => { const d = date(key); d.setDate(d.getDate() + n); return ymd(d); };
  const now = new Date();
  const months = Array.from({ length: 12 }, (_, i) => {
    const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
  });
  const cache = {}, dagar = {};
  const load = (m) => (cache[m] ||= fetch(`/api/lediga.php?stuga=${encodeURIComponent(cabin)}&m=${m}`)
    .then((r) => r.ok ? r.json() : Promise.reject(r.status))
    .then((data) => { Object.assign(dagar, data.dagar || {}); return data; })
    .catch((e) => { delete cache[m]; throw e; }));

  const opts = (max, val) => Array.from({ length: max + 1 }, (_, i) => i)
    .filter((i) => max === 9 ? i >= 1 : true)
    .map((i) => `<option${i === val ? ' selected' : ''}>${i}</option>`).join('');
  box.innerHTML = `
    <div class="lediga-head">
      <h2>${T.title}</h2>
      <div class="lediga-nav">
        <button type="button" class="lediga-prev" aria-label="${T.prev}">‹</button>
        <p class="lediga-month" aria-live="polite"></p>
        <button type="button" class="lediga-next" aria-label="${T.next}">›</button>
      </div>
    </div>
    <div class="lediga-grid"></div>
    <div class="lediga-val" aria-live="polite">
      <p class="lediga-text"></p>
      <div class="lediga-boka" hidden>
        <label>${T.adults} <select class="lediga-vuxna">${opts(9, 2)}</select></label>
        <label>${T.children} <select class="lediga-barn">${opts(8, 0)}</select></label>
        <a class="btn btn-boka" data-stat="Boka">${T.book}</a>
        <button type="button" class="lediga-rensa">${T.clear}</button>
      </div>
    </div>
    <div class="lediga-foot">
      <ul class="lediga-legend">
        <li><span class="ok"></span>${T.ok}</li><li><span class="low"></span>${T.low}</li><li><span class="full"></span>${T.full}</li>
      </ul>
      <p class="lediga-note">${T.note}</p>
    </div>`;
  box.hidden = false;
  const $ = (s) => box.querySelector(s);
  const weekdays = Array.from({ length: 7 }, (_, i) =>
    new Date(2024, 0, 1 + i).toLocaleDateString(locale, { weekday: 'short' }).replace('.', ''));
  const head = weekdays.map((w) => `<span class="wd" aria-hidden="true">${w}</span>`).join('');

  // Valet: start = första natten, slut = sista natten; valjer = väntar på sista natten.
  let start = null, slut = null, valjer = false, fel = '';
  const ledig = (k) => (dagar[k]?.[0] || 0) > 0;
  const natter = () => { const l = []; for (let k = start; k <= slut; k = plus(k, 1)) l.push(k); return l; };
  const lang_ = (k, o) => date(k).toLocaleDateString(locale, o);

  // Sidospaltens och mobillistens Boka följer valet (tillbaka till sin vanliga adress när valet tas bort).
  const andra = [...document.querySelectorAll('.aside a.btn-boka[data-stat], .mobilbar a.btn-boka')];
  andra.forEach((a) => { a.dataset.href = a.getAttribute('href'); });
  const visaVal = () => {
    const text = $('.lediga-text'), boka = $('.lediga-boka');
    if (!start) {
      text.innerHTML = `<span class="lediga-tips">👆 ${T.hint}</span>`; boka.hidden = true;
      andra.forEach((a) => { a.href = a.dataset.href; });
      return;
    }
    const l = natter(), avresa = plus(slut, 1);
    const priser = l.map((k) => dagar[k]?.[1] || 0);
    const summa = priser.every((p) => p > 0) ? priser.reduce((a, b) => a + b, 0) : 0;
    const dag = { weekday: 'short', day: 'numeric', month: 'short' };
    text.innerHTML = (fel ? `<span class="lediga-fel">${fel}</span>` : '')
      + `<b>${T.arrive} ${lang_(start, dag)} – ${T.depart} ${lang_(avresa, dag)}</b>`
      + ` <span>· ${T.nights(l.length)}${summa ? ` · ${T.about(summa.toLocaleString(locale))}` : ''}</span>`
      + `<small>${valjer ? T.more + ' ' : ''}${T.rules}</small>`;
    const q = new URLSearchParams({
      arrival: start, departure: avresa, adults: $('.lediga-vuxna').value, children: $('.lediga-barn').value,
      poolid: box.dataset.pool || '', poolType: box.dataset.pooltype || '1',
    });
    const href = `${box.dataset.boka || '/boka'}?${q}`;
    $('.lediga-boka a').href = href;
    andra.forEach((a) => { a.href = href; });
    boka.hidden = false;
  };
  const markera = () => {
    box.querySelectorAll('.lediga-grid .day[data-d]').forEach((el) => {
      const k = el.dataset.d, i = start && k >= start && k <= slut;
      el.classList.toggle('sel', !!i);
      el.classList.toggle('sel-start', k === start);
      el.classList.toggle('sel-slut', k === slut);
      el.setAttribute('aria-pressed', i ? 'true' : 'false');
    });
    visaVal();
  };
  const klick = (k) => {
    fel = '';
    if (!start || !valjer || k < start) { start = slut = k; valjer = true; }
    else if (k === start) valjer = false;
    else {
      let k2 = start, hel = true;
      for (; k2 <= k; k2 = plus(k2, 1)) if (!ledig(k2)) { hel = false; break; }
      if (hel) { slut = k; valjer = false; } else fel = T.gap;
    }
    markera();
  };

  let idx = 0, seq = 0;
  const render = async () => {
    const m = months[idx], [y, mo] = m.split('-').map(Number);
    const first = new Date(y, mo - 1, 1);
    $('.lediga-month').textContent = first.toLocaleDateString(locale, { month: 'long', year: 'numeric' });
    $('.lediga-prev').disabled = idx === 0;
    $('.lediga-next').disabled = idx === months.length - 1;
    const grid = $('.lediga-grid');
    grid.innerHTML = head + `<p class="lediga-msg">${T.loading}</p>`;
    const my = ++seq;
    let data;
    try { data = await load(m); } catch (e) {
      if (my === seq) grid.innerHTML = `<p class="lediga-msg lediga-error">${T.error}</p>`;
      return;
    }
    if (my !== seq) return;
    const days = new Date(y, mo, 0).getDate(), lead = (first.getDay() + 6) % 7;
    let html = head + '<span></span>'.repeat(lead);
    for (let d = 1; d <= days; d++) {
      const key = `${m}-${pad(d)}`, [n, price] = data.dagar[key] || [];
      const label = new Date(y, mo - 1, d).toLocaleDateString(locale, { day: 'numeric', month: 'long' });
      if (n === undefined) { html += `<span class="day past" aria-hidden="true">${d}</span>`; continue; }
      const cls = n === 0 ? 'full' : n === 1 ? 'low' : 'ok';
      const kr = n && price ? price.toLocaleString(locale) : '';
      const info = n ? T.free(n) + (kr ? `, ${kr} kr` : '') : T.none;
      const inner = `<span aria-hidden="true">${d}${kr ? `<small>${kr}</small>` : ''}</span><span class="sr">${label}: ${info}</span>`;
      html += n
        ? `<button type="button" class="day ${cls}" data-d="${key}" title="${info}" aria-pressed="false">${inner}</button>`
        : `<span class="day ${cls}" title="${info}">${inner}</span>`;
    }
    grid.innerHTML = html;
    markera();
  };

  $('.lediga-grid').addEventListener('click', (e) => { const b = e.target.closest('.day[data-d]'); if (b) klick(b.dataset.d); });
  $('.lediga-vuxna').addEventListener('change', visaVal);
  $('.lediga-barn').addEventListener('change', visaVal);
  $('.lediga-rensa').addEventListener('click', () => { start = slut = null; valjer = false; fel = ''; markera(); });
  $('.lediga-prev').addEventListener('click', () => { if (idx > 0) { idx--; render(); } });
  $('.lediga-next').addEventListener('click', () => { if (idx < months.length - 1) { idx++; render(); } });
  render();
})();
