// Öppet i dag på På plats: räknar om läget varje minut medan sidan är öppen (samma regler som dr_oppet_lage i
// includes/site/oppettider.php). Svensk tid, oavsett var besökaren är. Slutar vid midnatt (då gäller nya tider)
// och vid förhandsvisning (?nu=). Utan skriptet står läget från när sidan laddades.
(() => {
  const ruta = document.querySelector('.oppet-idag[data-texter]');
  if (!ruta || ruta.hasAttribute('data-forhand')) return;
  const T = JSON.parse(ruta.dataset.texter);
  const fmt = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/Stockholm', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
  const nu = () => {
    const d = Object.fromEntries(fmt.formatToParts(new Date()).map(p => [p.type, p.value]));
    return { dag: `${d.year}-${d.month}-${d.day}`, min: +d.hour * 60 + +d.minute };
  };
  const hhmm = m => String(Math.floor(m / 60) % 24).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
  const lage = (spann, tid, min) => {
    for (const [fran, till] of spann) {
      if (min < fran) return ['fore', T.oppnar.replace('{tid}', hhmm(fran))];
      if (min < till) return till - min <= T.snartMin ? ['snart', T.snart.replace('{min}', till - min)] : ['oppen', tid];
    }
    return ['stangd', T.stangt];
  };
  const rader = [...ruta.querySelectorAll('[data-spann]')].map(el => ({
    el, b: el.querySelector('b'), tid: el.dataset.tid,
    spann: el.dataset.spann.split(',').map(s => s.split('-').map(Number)),
  }));
  if (!rader.length) return;
  const uppdatera = () => {
    const n = nu();
    if (n.dag !== ruta.dataset.dag) return clearInterval(timer);
    for (const r of rader) {
      const [l, text] = lage(r.spann, r.tid, n.min);
      r.el.className = 'lage-' + l;
      if (r.b && r.b.textContent !== text) r.b.textContent = text;
    }
  };
  const timer = setInterval(uppdatera, 30000);
  uppdatera();
})();
