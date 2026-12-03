// Upplev (aktiviteter.php): filtret för alla aktiviteter (på vattnet, på land, fiske, för barnen). Utan skriptet syns
// alla och filtret är dolt. Inte i redigeringsläget, där allt ska synas. ?amne=vatten väljer en grupp direkt.
(() => {
  if (/[?&]edit\b/.test(location.search)) return;
  const filter = document.querySelector('.upplev-filter'), tomt = document.querySelector('.upplev-tomt');
  if (!filter || !tomt) return;
  filter.hidden = false;
  const knappar = [...filter.querySelectorAll('[data-amne]')];
  const kort = [...document.querySelectorAll('.upplev-alla .upplev-kort')];
  const valj = amne => {
    let n = 0;
    knappar.forEach(k => k.setAttribute('aria-pressed', k.dataset.amne === amne ? 'true' : 'false'));
    kort.forEach(k => { k.hidden = !!amne && k.dataset.amne !== amne; if (!k.hidden) n++; });
    tomt.hidden = n > 0;
  };
  knappar.forEach(b => b.addEventListener('click', () => valj(b.dataset.amne)));
  const fran = new URLSearchParams(location.search).get('amne');
  if (fran && knappar.some(k => k.dataset.amne === fran)) valj(fran);
})();
