// Nästa båt (På plats): räknar om rutan varje halvminut medan sidan är öppen. Servern ger avgångarna dag för dag
// (includes/batar.php, ur tidtabellerna): { "Y-m-d": [[till stan], [till Dragsö]] } i minuter efter midnatt.
// Servern har redan ritat rutan; skriptet håller den aktuell.
(() => {
  const box = document.querySelector('[data-batar]');
  if (!box) return;
  const dagar = JSON.parse(box.dataset.batar), t = JSON.parse(box.dataset.texter);
  const pad = (n) => String(n).padStart(2, '0');
  const iso = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  const avgangar = (rad, d) => (dagar[iso(d)] || [[], []])[rad] || [];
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
