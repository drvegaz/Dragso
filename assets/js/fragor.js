// Vanliga frågor (vanliga-fragor.php): sökfältet och ämnesknapparna. Utan skriptet syns alla frågor (details) och
// sök/ämnen är dolda. Inte i redigeringsläget, där allt ska synas.
(() => {
  if (/[?&]edit\b/.test(location.search)) return;
  const sok = document.querySelector('.fragor-sok'), amnen = document.querySelector('.amnen');
  const falt = document.getElementById('sok'), tomt = document.querySelector('.fragor-tomt');
  if (!sok || !amnen || !falt) return;
  sok.hidden = false; amnen.hidden = false;
  const knappar = [...amnen.querySelectorAll('[data-amne]')];
  const grupper = [...document.querySelectorAll('section.amne')];
  let amne = '';
  const visa = () => {
    const ord = falt.value.trim().toLowerCase();
    let antal = 0;
    grupper.forEach(g => {
      let iGruppen = 0;
      g.querySelectorAll('details.fraga').forEach(d => {
        const traff = !ord || d.textContent.toLowerCase().includes(ord);
        const syns = traff && (!amne || g.dataset.amne === amne);
        d.hidden = !syns;
        if (syns) iGruppen++;
        if (ord && syns) d.open = true;   // vid sökning: visa svaren direkt
      });
      g.hidden = iGruppen === 0;
      antal += iGruppen;
    });
    tomt.hidden = antal > 0;
  };
  knappar.forEach(b => b.addEventListener('click', () => {
    amne = b.dataset.amne;
    knappar.forEach(k => k.setAttribute('aria-pressed', k === b ? 'true' : 'false'));
    visa();
  }));
  falt.addEventListener('input', visa);
  tomt.querySelector('button').addEventListener('click', () => {
    falt.value = ''; amne = '';
    knappar.forEach((k, i) => k.setAttribute('aria-pressed', i === 0 ? 'true' : 'false'));
    grupper.forEach(g => g.querySelectorAll('details.fraga').forEach(d => { d.open = false; }));
    visa(); falt.focus();
  });
})();
