// Kalender med lediga datum på stugsidorna. includes/cabin.php skriver <section class="lediga" data-lediga="<sida>" hidden>,
// och skriptet fyller den med en månad i taget (tolv månader framåt). Uppgifterna kommer från /api/lediga.php
// (bokningens kalender, sparad en timme på servern). Utan skriptet syns sidan som vanligt.
(() => {
  const box = document.querySelector('section.lediga[data-lediga]');
  if (!box || /[?&]edit\b/.test(location.search)) return;
  const cabin = box.dataset.lediga;
  const lang = document.documentElement.lang || 'sv';
  const sv = lang === 'sv';
  const T = sv ? {
    title: 'Lediga datum', prev: 'Föregående månad', next: 'Nästa månad',
    ok: 'Ledigt', low: 'Sista lediga', full: 'Fullbokat', loading: 'Hämtar…',
    error: 'Vi kunde inte hämta datumen just nu. Se bokningen för lediga datum.',
    note: 'Pris per natt. Det slutliga priset ser du i bokningen.',
    free: (n) => n === 1 ? 'sista lediga' : `${n} lediga`, none: 'fullbokat',
  } : {
    title: 'Available dates', prev: 'Previous month', next: 'Next month',
    ok: 'Available', low: 'Last one left', full: 'Fully booked', loading: 'Loading…',
    error: 'We couldn’t fetch the dates right now. See the booking for availability.',
    note: 'Price per night in SEK. The final price is shown in the booking.',
    free: (n) => n === 1 ? 'last one available' : `${n} available`, none: 'fully booked',
  };
  const locale = sv ? 'sv-SE' : lang === 'de' ? 'de-DE' : 'en-GB';
  const pad = (n) => String(n).padStart(2, '0');
  const now = new Date();
  const months = Array.from({ length: 12 }, (_, i) => {
    const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
  });
  const cache = {};
  const load = (m) => (cache[m] ||= fetch(`/api/lediga.php?stuga=${encodeURIComponent(cabin)}&m=${m}`)
    .then((r) => r.ok ? r.json() : Promise.reject(r.status))
    .catch((e) => { delete cache[m]; throw e; }));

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
      html += `<span class="day ${cls}" title="${info}"><span aria-hidden="true">${d}${kr ? `<small>${kr}</small>` : ''}</span><span class="sr">${label}: ${info}</span></span>`;
    }
    grid.innerHTML = html;
  };

  $('.lediga-prev').addEventListener('click', () => { if (idx > 0) { idx--; render(); } });
  $('.lediga-next').addEventListener('click', () => { if (idx < months.length - 1) { idx++; render(); } });
  render();
})();
