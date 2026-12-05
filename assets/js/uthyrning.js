// Uthyrning (uthyrning.php, 2026-12-05): filtret Allt / Paddla / Båtar och flotte / Cykel och raderna som fälls ut.
// En rad i taget är öppen. /aktiviteter/uthyrning#kajak (dit de gamla sidorna /kajak, /sup … skickas) öppnar raden.
// I redigeringsläget (?edit) är alla rader öppna och knapparna gör inget, så att texterna går att ändra.
(() => {
  const lista = document.querySelector('.uth-tabell');
  if (!lista) return;
  const edit = new URLSearchParams(location.search).has('edit');
  const rader = [...lista.querySelectorAll('.uth-rad')];
  const visa = (rad, oppen) => {
    const knapp = rad.querySelector('.uth-rad-knapp'), mer = rad.querySelector('.uth-mer');
    knapp.setAttribute('aria-expanded', String(oppen));
    mer.inert = !oppen;   // fälls ut med CSS (.uth-rad.oppen), inert gör den stängda delen otabbar
    rad.classList.toggle('oppen', oppen);
  };
  if (!edit) {
    rader.forEach((rad) => rad.querySelector('.uth-rad-knapp').addEventListener('click', () => {
      const oppen = rad.querySelector('.uth-rad-knapp').getAttribute('aria-expanded') !== 'true';
      rader.forEach((r) => visa(r, r === rad && oppen));
    }));
  }

  const filter = document.querySelector('.uth-filter');
  if (filter && !edit) {
    filter.hidden = false;
    filter.addEventListener('click', (e) => {
      const b = e.target.closest('button[data-kat]');
      if (!b) return;
      filter.querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      rader.forEach((r) => { r.hidden = b.dataset.kat !== 'alla' && r.dataset.kat !== b.dataset.kat; if (r.hidden) visa(r, false); });
    });
  }

  const franAdress = () => {
    const rad = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (!rad || !rad.classList.contains('uth-rad')) return;
    rader.forEach((r) => { r.hidden = false; visa(r, r === rad); });
    filter?.querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', String(x.dataset.kat === 'alla')));
    rad.scrollIntoView({ block: 'start' });
    // En rad ovanför som fälls ihop (byte via #adress på samma sida) flyttar raden uppåt medan den animeras: scrolla
    // igen när animationen är klar.
    setTimeout(() => rad.scrollIntoView({ block: 'start' }), 450);
  };
  franAdress();
  window.addEventListener('hashchange', franAdress);
})();
