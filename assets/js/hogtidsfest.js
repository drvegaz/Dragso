// Påskägg på högtidssidorna (Mattias 2026-12-06). Dolt: skriv ett ord var som helst på sidan (inte i ett fält), eller
// tryck fem gånger snabbt på sidans rubrik (mobilen).
//   Jul & nyår (data-fest="jul"):      "snö" (eller "sno") = snöfall, "pang" = fyrverkerier (rubriken växlar mellan dem)
//   Påsklov (data-fest="pask"):        "pip" = ägg som kläcks och kycklingar som hoppar iväg
//   Midsommar (data-fest="midsommar"): "sommar" = blommor som växer upp längs nederkanten
// Allt ritas på en <canvas> ovanpå sidan (inga bilder eller externa filer) och försvinner efter cirka 14 sekunder.
// Laddas av includes/partials/footer.php på högtidssidorna, inte i redigeringsläget. Minskad rörelse: inget visas.
(() => {
  const skript = document.currentScript;
  const fest = skript && skript.dataset.fest;
  if (!fest || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const ORD = {
    jul: { 'snö': 'sno', 'sno': 'sno', 'pang': 'fyrverkeri' },   // sno: tangentbord utan ö
    pask: { 'pip': 'kycklingar' },
    midsommar: { 'sommar': 'blommor' },
  }[fest] || {};
  const RUBRIK = { jul: ['sno', 'fyrverkeri'], pask: ['kycklingar'], midsommar: ['blommor'] }[fest] || [];

  const LANGD = 14000, TONA = 1500;
  let kor = null;   // { stop() } för den effekt som visas

  // ---- Tangentbordet: de senaste tecknen jämförs med orden ----
  let skrivet = '';
  addEventListener('keydown', (e) => {
    if (e.ctrlKey || e.metaKey || e.altKey || e.key.length !== 1) return;
    const t = e.target;
    if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
    skrivet = (skrivet + e.key.toLowerCase()).slice(-12);
    for (const [ord, effekt] of Object.entries(ORD)) if (skrivet.endsWith(ord)) { skrivet = ''; starta(effekt); }
  });

  // ---- Mobilen: fem snabba tryck på rubriken ----
  const h1 = document.querySelector('main h1');
  let tryck = [], nasta = 0;
  if (h1 && RUBRIK.length) h1.addEventListener('click', () => {
    const nu = Date.now();
    tryck = tryck.filter((x) => nu - x < 2000).concat(nu);
    if (tryck.length >= 5) { tryck = []; starta(RUBRIK[nasta++ % RUBRIK.length]); }
  });

  // ---- Ritytan ----
  function starta(namn) {
    if (kor) kor.stop();
    const c = document.createElement('canvas');
    c.setAttribute('aria-hidden', 'true');
    c.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9500;transition:opacity ' + TONA + 'ms';
    document.body.appendChild(c);
    const g = c.getContext('2d');
    let B = 0, H = 0, dpr = 1;
    const storlek = () => { dpr = Math.min(devicePixelRatio || 1, 2); B = innerWidth; H = innerHeight; c.width = B * dpr; c.height = H * dpr; g.setTransform(dpr, 0, 0, dpr, 0, 0); };
    storlek();
    addEventListener('resize', storlek);
    const effekt = EFFEKTER[namn]();
    const start = performance.now();
    let id = 0, slut = false;
    const ruta = (nu) => {
      const t = nu - start;
      g.clearRect(0, 0, B, H);
      effekt(g, B, H, t, t > LANGD - TONA);
      if (t > LANGD - TONA && !slut) { slut = true; c.style.opacity = '0'; }
      if (t > LANGD) return stop();
      id = requestAnimationFrame(ruta);
    };
    const stop = () => { cancelAnimationFrame(id); removeEventListener('resize', storlek); c.remove(); if (kor && kor.c === c) kor = null; };
    kor = { c, stop };
    id = requestAnimationFrame(ruta);
  }

  const slump = (a, b) => a + Math.random() * (b - a);
  const valj = (lista) => lista[Math.floor(Math.random() * lista.length)];
  // Natthimmel bakom snön och fyrverkerierna, så att de syns mot den ljusa sidan. Tonas in under första sekunden.
  const natt = (g, B, H, t, styrka) => {
    const a = Math.min(1, t / 900) * styrka;
    const gr = g.createLinearGradient(0, 0, 0, H);
    gr.addColorStop(0, `rgba(3, 18, 40, ${a})`);
    gr.addColorStop(1, `rgba(3, 40, 80, ${a * 0.75})`);
    g.fillStyle = gr;
    g.fillRect(0, 0, B, H);
  };

  const EFFEKTER = {
    // ---- Snöfall ----
    sno() {
      const flingor = Array.from({ length: 220 }, () => ({ x: Math.random(), y: slump(-1, 0), r: slump(1.2, 4.2), v: slump(0.03, 0.09), fas: slump(0, 6.3), stjarna: Math.random() < 0.12 }));
      let forra = 0;
      return (g, B, H, t, slutar) => {
        const dt = Math.min(50, t - forra); forra = t;
        natt(g, B, H, t, 0.42);
        for (const f of flingor) {
          f.y += (f.v * dt) / H * (f.r * 0.35 + 0.6) * 4;
          f.fas += dt * 0.0012;
          if (f.y > 1.02) { if (slutar) continue; f.y = -0.02; f.x = Math.random(); }
          const x = f.x * B + Math.sin(f.fas) * 18 * (f.r / 4), y = f.y * H;
          g.fillStyle = 'rgba(255,255,255,0.92)';
          if (f.stjarna) {
            g.strokeStyle = 'rgba(255,255,255,0.95)'; g.lineWidth = 1.4;
            g.beginPath();
            for (let i = 0; i < 6; i++) { const v = i * Math.PI / 3 + f.fas * 0.3; g.moveTo(x, y); g.lineTo(x + Math.cos(v) * f.r * 2.4, y + Math.sin(v) * f.r * 2.4); }
            g.stroke();
          } else { g.beginPath(); g.arc(x, y, f.r, 0, 7); g.fill(); }
        }
      };
    },

    // ---- Fyrverkerier ----
    fyrverkeri() {
      const FARGER = ['#ff5a5f', '#ffd23f', '#3ec1ff', '#7cff6b', '#ff8bd1', '#ffffff', '#ffa23f', '#b28dff'];
      const raketer = [], gnistor = [];
      let nastaRaket = 300, forra = 0;
      return (g, B, H, t, slutar) => {
        const dt = Math.min(50, t - forra); forra = t;
        natt(g, B, H, t, 0.86);
        if (!slutar && t > nastaRaket) {
          nastaRaket = t + slump(280, 720);
          raketer.push({ x: slump(0.12, 0.88) * B, y: H + 10, vy: -slump(0.55, 0.8), mal: slump(0.15, 0.45) * H, farg: valj(FARGER) });
        }
        for (let i = raketer.length - 1; i >= 0; i--) {
          const r = raketer[i];
          r.y += r.vy * dt;
          g.fillStyle = 'rgba(255,230,180,0.9)'; g.fillRect(r.x - 1, r.y, 2, 10);
          if (r.y <= r.mal) {
            raketer.splice(i, 1);
            const n = Math.round(slump(60, 95)), farg2 = Math.random() < 0.4 ? valj(FARGER) : r.farg;
            for (let k = 0; k < n; k++) {
              const v = (k / n) * Math.PI * 2, fart = slump(0.08, 0.26);
              gnistor.push({ x: r.x, y: r.y, vx: Math.cos(v) * fart, vy: Math.sin(v) * fart, liv: 1, farg: k % 3 ? r.farg : farg2, glitter: Math.random() < 0.25 });
            }
          }
        }

        for (let i = gnistor.length - 1; i >= 0; i--) {
          const s = gnistor[i];
          s.vy += 0.00018 * dt; s.vx *= 0.985; s.vy *= 0.985;
          s.x += s.vx * dt; s.y += s.vy * dt; s.liv -= dt / 1600;
          if (s.liv <= 0) { gnistor.splice(i, 1); continue; }
          if (s.glitter && Math.random() < 0.4) continue;
          // Svans bakåt längs farten och en ljus kärna.
          const ljus = Math.min(1, s.liv * 1.6);
          g.globalAlpha = ljus;
          g.strokeStyle = s.farg; g.lineWidth = 2.4; g.lineCap = 'round';
          g.beginPath(); g.moveTo(s.x - s.vx * 70, s.y - s.vy * 70); g.lineTo(s.x, s.y); g.stroke();
          g.fillStyle = '#fff8e6';
          g.beginPath(); g.arc(s.x, s.y, 1.3, 0, 7); g.fill();
        }
        g.globalAlpha = 1;
      };
    },

    // ---- Påsk: ägg som kläcks och kycklingar som hoppar iväg ----
    kycklingar() {
      const kull = Array.from({ length: 9 }, (_, i) => ({ start: 200 + i * 750 + slump(0, 300), x: slump(0.08, 0.92), riktning: Math.random() < 0.5 ? -1 : 1, fart: slump(0.07, 0.12), skala: slump(0.85, 1.25), farg: valj(['#ffd23f', '#ffdc5c', '#ffc93c']) }));
      const agg = (g, x, y, s, vick, oppen) => {
        g.save(); g.translate(x, y); g.rotate(vick); g.scale(s, s);
        g.fillStyle = '#fdf6e9'; g.strokeStyle = '#d9c7a7'; g.lineWidth = 1.5;
        // nedre halvan
        g.beginPath(); g.moveTo(-15, -6); g.lineTo(-9, -12); g.lineTo(-3, -6); g.lineTo(3, -12); g.lineTo(9, -6); g.lineTo(15, -12);
        g.bezierCurveTo(17, 6, 10, 16, 0, 16); g.bezierCurveTo(-10, 16, -17, 6, -15, -6); g.fill(); g.stroke();
        // övre halvan (lyfts av när ägget kläcks)
        g.translate(oppen * 10, -oppen * 34); g.rotate(oppen * 0.9);
        g.beginPath(); g.moveTo(-15, -6); g.lineTo(-9, -12); g.lineTo(-3, -6); g.lineTo(3, -12); g.lineTo(9, -6); g.lineTo(15, -12);
        g.bezierCurveTo(15, -26, 8, -34, 0, -34); g.bezierCurveTo(-8, -34, -15, -26, -15, -6); g.fill(); g.stroke();
        g.restore();
      };
      const kyckling = (g, x, y, s, riktning, steg, farg) => {
        g.save(); g.translate(x, y); g.scale(s * riktning, s);
        g.strokeStyle = '#f08a24'; g.lineWidth = 2.4; g.lineCap = 'round';
        const ben = Math.sin(steg) * 4;
        g.beginPath(); g.moveTo(-4, 10); g.lineTo(-4 - ben, 19); g.moveTo(4, 10); g.lineTo(4 + ben, 19); g.stroke();
        g.fillStyle = farg;
        g.beginPath(); g.ellipse(0, 0, 15, 13, 0, 0, 7); g.fill();              // kroppen
        g.beginPath(); g.arc(9, -13, 9, 0, 7); g.fill();                         // huvudet
        g.fillStyle = '#f5b800';
        g.beginPath(); g.ellipse(-3, 1, 8, 5, -0.4 + Math.sin(steg * 2) * 0.3, 0, 7); g.fill();   // vingen
        g.fillStyle = '#f08a24';
        g.beginPath(); g.moveTo(17, -14); g.lineTo(24, -11); g.lineTo(17, -9); g.fill();          // näbben
        g.fillStyle = '#1b1b1b';
        g.beginPath(); g.arc(12, -15, 1.8, 0, 7); g.fill();                      // ögat
        g.restore();
      };
      return (g, B, H, t) => {
        const mark = H - 18;
        for (const k of kull) {
          const u = t - k.start;
          if (u < 0) continue;
          const x0 = k.x * B;
          if (u < 1400) {   // ägget kommer upp, vickar och kläcks
            const upp = Math.min(1, u / 300), vick = u > 300 && u < 1100 ? Math.sin(u / 45) * 0.18 : 0, oppen = Math.max(0, (u - 1100) / 300);
            agg(g, x0, mark + (1 - upp) * 60, k.skala, vick, oppen);
            if (oppen > 0) kyckling(g, x0, mark - 6 - oppen * 8, k.skala * Math.min(1, oppen + 0.3), k.riktning, 0, k.farg);
            continue;
          }
          const v = u - 1400, x = x0 + k.riktning * v * k.fart, hopp = Math.abs(Math.sin(v / 170)) * 26 * k.skala;
          agg(g, x0, mark, k.skala, 0, 1);
          kyckling(g, x, mark - 14 - hopp, k.skala, k.riktning, v / 90, k.farg);
        }
      };
    },

    // ---- Midsommar: blommor som växer upp längs nederkanten ----
    blommor() {
      const SORTER = [
        { kronblad: '#ffffff', mitt: '#ffcc1f', antal: 12, form: 'smal' },   // prästkrage
        { kronblad: '#3f6fe0', mitt: '#26368c', antal: 9, form: 'tagg' },     // blåklint
        { kronblad: '#ffd21f', mitt: '#e7a600', antal: 5, form: 'rund' },     // smörblomma
        { kronblad: '#e3342f', mitt: '#2a1a1a', antal: 5, form: 'rund' },     // vallmo
        { kronblad: '#f49ac1', mitt: '#ffe08a', antal: 6, form: 'rund' },     // rosa
        { kronblad: '#b28dff', mitt: '#ffe08a', antal: 5, form: 'smal' },     // lila
      ];
      const n = Math.max(18, Math.round(innerWidth / 42));
      const blommor = Array.from({ length: n }, (_, i) => ({ x: (i + slump(0.1, 0.9)) / n, hojd: slump(70, 230), start: slump(0, 2600), bojning: slump(-0.25, 0.25), sort: valj(SORTER), storlek: slump(9, 16), fas: slump(0, 6.3), blad: Math.random() < 0.7 }));
      blommor.sort((a, b) => b.hojd - a.hojd);
      const ease = (x) => 1 - Math.pow(1 - Math.min(1, Math.max(0, x)), 3);
      return (g, B, H, t) => {
        for (const f of blommor) {
          const u = t - f.start;
          if (u < 0) continue;
          const vaxt = ease(u / 1800), blom = ease((u - 1500) / 900);
          const bas = { x: f.x * B, y: H + 4 }, svaj = Math.sin(t / 900 + f.fas) * 6 * blom;
          const topp = { x: bas.x + f.bojning * f.hojd + svaj, y: H - f.hojd * vaxt };
          const kontroll = { x: bas.x + f.bojning * f.hojd * 0.2, y: H - f.hojd * vaxt * 0.55 };
          g.strokeStyle = '#3f8f3a'; g.lineWidth = 3; g.lineCap = 'round';
          g.beginPath(); g.moveTo(bas.x, bas.y); g.quadraticCurveTo(kontroll.x, kontroll.y, topp.x, topp.y); g.stroke();
          if (f.blad && vaxt > 0.5) {
            const s = ease((vaxt - 0.5) * 2) * 14;
            g.fillStyle = '#4fa646';
            g.beginPath(); g.ellipse(kontroll.x + 7, kontroll.y + 8, s, s * 0.38, -0.6, 0, 7); g.fill();
          }
          if (blom <= 0) continue;
          const r = f.storlek * blom, S = f.sort;
          g.save(); g.translate(topp.x, topp.y); g.rotate(t / 6000 + f.fas);
          g.fillStyle = S.kronblad;
          for (let i = 0; i < S.antal; i++) {
            g.rotate((Math.PI * 2) / S.antal);
            g.beginPath();
            if (S.form === 'smal') g.ellipse(r * 0.95, 0, r * 0.85, r * 0.28, 0, 0, 7);
            else if (S.form === 'tagg') { g.moveTo(r * 0.3, -r * 0.3); g.lineTo(r * 1.5, -r * 0.35); g.lineTo(r * 1.25, 0); g.lineTo(r * 1.5, r * 0.35); g.lineTo(r * 0.3, r * 0.3); }
            else g.ellipse(r * 0.7, 0, r * 0.75, r * 0.6, 0, 0, 7);
            g.fill();
            if (S.kronblad === '#ffffff') { g.strokeStyle = 'rgba(0,0,0,.14)'; g.lineWidth = 1; g.stroke(); }   // syns mot ljus bakgrund
          }
          g.fillStyle = S.mitt;
          g.beginPath(); g.arc(0, 0, r * 0.42, 0, 7); g.fill();
          g.restore();
        }
      };
    },
  };
})();
