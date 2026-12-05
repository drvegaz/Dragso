// Bo hos oss (boende.php): filtret för stugorna (antal personer, dusch och WC, husdjur). Utan skriptet syns alla
// stugor och filtret är dolt. Inte i redigeringsläget, där allt ska synas.
(() => {
  if (/[?&]edit\b/.test(location.search)) return;
  const filter = document.querySelector('.bo-filter'), antal = document.querySelector('.bo-antal');
  const tomt = document.querySelector('.bo-tomt');
  if (!filter || !antal || !tomt) return;
  filter.hidden = false; antal.hidden = false;
  const lista = document.querySelector('.bo-stugor');
  const kort = [...document.querySelectorAll('.bo-stugor .stuga')];
  const pers = [...filter.querySelectorAll('[data-pers]')], krav = [...filter.querySelectorAll('[data-krav]')];
  let min = 0;
  const visa = () => {
    const maste = krav.filter(k => k.getAttribute('aria-pressed') === 'true').map(k => k.dataset.krav);
    let n = 0;
    kort.forEach(k => {
      const syns = (!min || +k.dataset.max >= min - 1) && maste.every(m => k.dataset[m] === '1');
      k.hidden = !syns;
      if (syns) n++;
    });
    antal.textContent = antal.dataset.mall.replace('{antal}', n).replace('{totalt}', antal.dataset.totalt);
    tomt.hidden = n > 0;
    if (lista) lista.scrollLeft = 0;   // i mobilen rullar korten i sidled: börja från första efter ett nytt val
  };
  // 1–2 → minst 2 bäddar, 3–4 → minst 4 osv. (min − 1 ovan: en stuga med 3 bäddar räcker för tre personer i 3–4)
  pers.forEach(b => b.addEventListener('click', () => {
    min = +b.dataset.pers;
    pers.forEach(p => p.setAttribute('aria-pressed', p === b ? 'true' : 'false'));
    visa();
  }));
  krav.forEach(b => b.addEventListener('click', () => {
    b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
    visa();
  }));
  tomt.querySelector('button').addEventListener('click', () => {
    min = 0;
    pers.forEach((p, i) => p.setAttribute('aria-pressed', i === 0 ? 'true' : 'false'));
    krav.forEach(k => k.setAttribute('aria-pressed', 'false'));
    visa();
  });
  visa();
})();
