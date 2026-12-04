// Nästa båt (På plats): räknar om rutan varje halvminut medan sidan är öppen. Samma regler som includes/batar.php:
// rad 0 = från Dragsö till stan, rad 1 = från stan till Dragsö, * efter en tid = bara måndag–fredag, extra = fler turer
// vissa dagar. Servern har redan ritat rutan; skriptet håller den aktuell.
(() => {
  const box = document.querySelector('[data-batar]');
  if (!box) return;
  const bat = JSON.parse(box.dataset.batar), t = JSON.parse(box.dataset.texter);
  const pad = (n) => String(n).padStart(2, '0');
  const md = (d) => pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  const iPeriod = (f, to, d) => { const x = md(d); return f <= to ? x >= f && x <= to : x >= f || x <= to; };
  const avgangar = (rad, d) => {
    if (!bat.from || !iPeriod(bat.from, bat.to, d)) return [];
    const vardag = d.getDay() >= 1 && d.getDay() <= 5;
    let text = (bat.rows[rad] || [])[1] || '';
    const ex = bat.extra || {};
    if (ex.from && iPeriod(ex.from, ex.to, d)) text += ' ' + ((ex.rows || [])[rad] || [])[1];
    const ut = [];
    for (const s of text.trim().split(/\s+/)) {
      const m = /^(\d{1,2})[.:](\d{2})(\*?)$/.exec(s);
      if (m && (m[3] !== '*' || vardag)) ut.push(+m[1] * 60 + +m[2]);
    }
    return [...new Set(ut)].sort((a, b) => a - b);
  };
  const fmt = (m) => pad(Math.floor(m / 60)) + '.' + pad(m % 60);
  const nasta = (rad, nu) => {
    const nuMin = nu.getHours() * 60 + nu.getMinutes();
    const idag = avgangar(rad, nu).find(m => m >= nuMin);
    if (idag !== undefined) return { tid: fmt(idag), min: idag - nuMin };
    const imorgon = avgangar(rad, new Date(nu.getFullYear(), nu.getMonth(), nu.getDate() + 1));
    return imorgon.length ? { tid: fmt(imorgon[0]), imorgon: true } : null;
  };
  const rita = () => {
    const nu = new Date(Date.now() + (t.skillnad || 0) * 1000);   // skillnad: förhandsvisning med ?nu= (bara testsidan)
    box.querySelectorAll('[data-rad]').forEach(el => {
      const n = nasta(+el.dataset.rad, nu);
      el.hidden = !n;
      if (!n) return;
      el.querySelector('.bat-tid').textContent = n.tid;
      el.querySelector('.bat-om').textContent = n.imorgon ? t.note.replace('{tid}', n.tid) : (n.min === 0 ? t.nu : t.text.replace('{min}', n.min));
      el.classList.toggle('snart', !n.imorgon && n.min <= 15);
    });
    box.hidden = ![...box.querySelectorAll('[data-rad]')].some(el => !el.hidden);
  };
  rita();
  setInterval(rita, 30000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) rita(); });
})();
