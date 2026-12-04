// Sökrutan över tabellen på sidan Platsstorlekar (includes/partials/platsstorlekar.php, 2026-12-04): visar raderna vars
// platsnummer börjar med det man skriver ("61" → 610–619).
(() => {
  const box = document.querySelector('.platsstorlekar');
  if (!box) return;
  const input = box.querySelector('.ps-sok input'), ingen = box.querySelector('.ps-ingen');
  const rader = [...box.querySelectorAll('tr[data-nr]')];
  input.addEventListener('input', () => {
    const q = input.value.toUpperCase().replace(/[^0-9A-Z]/g, '');
    let n = 0;
    for (const r of rader) { const ok = !q || r.dataset.nr.startsWith(q); r.hidden = !ok; if (ok) n++; }
    ingen.hidden = n > 0;
  });
})();
