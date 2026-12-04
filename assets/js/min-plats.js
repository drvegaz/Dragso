// Sparat platsnummer på På plats (2026-12-04): när gästen har sökt sin plats sparas numret i webbläsaren (localStorage
// dr-plats, skickas aldrig till servern). Nästa gång visas en liten ruta "Din plats 612 · Visa på kartan · Byt plats" i
// stället för den stora sökrutan. Skriptet i <head> på pa-plats.php sätter klassen har-plats innan sidan ritas.
// hitta-plats.js tar bort numret om det inte finns på kartan.
(() => {
  const html = document.documentElement, form = document.querySelector('[data-plats-form]');
  if (!form) return;
  const input = form.querySelector('input[name="plats"]');
  const visa = (n) => {
    document.querySelector('[data-plats-nr]').textContent = n;
    const a = document.querySelector('[data-plats-lank]'), u = new URL(a.href, location.href);
    u.searchParams.set('plats', n);
    a.href = u.pathname + u.search;
    input.value = n;
  };
  if (html.dataset.plats) visa(html.dataset.plats);
  form.addEventListener('submit', () => {
    const n = input.value.toUpperCase().replace(/^(PLATS|STUGA|PITCH|CABIN|PLATZ|HÜTTE)\s*/, '').replace(/[^0-9A-Z]/g, '');   // som hitta-plats.js
    try { if (/^[A-Z0-9]{1,6}$/.test(n)) localStorage.setItem('dr-plats', n); } catch (e) {}
  });
  document.querySelector('[data-plats-byt]').addEventListener('click', () => {
    html.classList.remove('har-plats');
    input.select();
    input.focus();
  });
})();
