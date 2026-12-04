// Grupper och företag (grupper.php, 2026-12-04): först valet, sedan bara den delen. Adressen bär valet (#foretag), så att
// länken går att dela och bakåtknappen fungerar. #konferens (de gamla adresserna skickas hit) öppnar delen där sidan står
// och rullar till den. Utan skript, och i redigeringsläget (main.visa-alla), syns allt.
(() => {
  const main = document.querySelector('main.grupper-sida');
  if (!main || main.classList.contains('visa-alla')) return;
  main.classList.add('val-js');
  const delar = [...main.querySelectorAll('.grupp-del')];
  const knappar = [...main.querySelectorAll('.grupper-knapp')];
  const lugn = matchMedia('(prefers-reduced-motion: reduce)').matches;

  const visa = (rulla) => {
    const id = decodeURIComponent(location.hash.slice(1));
    const mal = id ? document.getElementById(id) : null;
    const del = mal?.closest('.grupp-del') || null;
    delar.forEach((d) => d.classList.toggle('vald', d === del));
    knappar.forEach((k) => { if (del && k.dataset.grupp === del.dataset.grupp) k.setAttribute('aria-current', 'true'); else k.removeAttribute('aria-current'); });
    main.classList.toggle('har-val', !!del);
    if (del && rulla) {
      (mal.classList.contains('grupp-del') ? del : mal).scrollIntoView({ block: 'start', behavior: lugn ? 'auto' : 'smooth' });
      (mal.classList.contains('grupp-del') ? del : mal).focus({ preventScroll: true });
    }
  };
  addEventListener('hashchange', () => visa(true));
  visa(!!location.hash);
})();
