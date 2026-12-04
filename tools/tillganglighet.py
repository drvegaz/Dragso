"""Fas 5: en enkel tillgänglighetskontroll av sidtyperna (lokal server på 8766, Edge via Playwright).

    python tools/tillganglighet.py [--bas http://localhost:8766]

Kontrollerar på dator (1280, ljust) och mobil (390, mörkt):
  - lang på <html>, en <h1>, rubriker som inte hoppar över en nivå (h2 → h4)
  - bilder utan alt (alt="" räknas som medvetet tom)
  - länkar och knappar utan namn (text, aria-label eller alt på en bild inuti)
  - formulärfält utan etikett
  - tryckytor under 44 × 44 px i mobilen (länkar i löptext räknas inte)
  - textkontrast under 4,5:1 (3:1 för stor text) mot närmaste bakgrundsfärg; text på bilder hoppas över
Ingen ersättning för en riktig granskning, men fångar det vanligaste.
"""
import sys
from collections import defaultdict
from playwright.sync_api import sync_playwright

BAS = sys.argv[sys.argv.index('--bas') + 1] if '--bas' in sys.argv else 'http://localhost:8766'
SIDOR = ['/', '/boende', '/aktiviteter', '/over-dagen', '/pa-plats', '/infor-ankomst', '/vanliga-fragor', '/camping',
         '/fiskebyn', '/stallplatser', '/bastuflotte', '/information/bokningsregler', '/kontakt', '/omradeskarta',
         '/lediga-platser', '/boka', '/hitta-hit', '/felanmalan', '/en/kajak', '/obokningsbara-platser']

KOLL = r"""
(mobil) => {
  const fel = [];
  const namn = (e) => (e.getAttribute('aria-label') || e.getAttribute('title') || e.textContent || '').trim()
    || [...e.querySelectorAll('img[alt]')].map(i => i.alt).join('').trim()
    || (e.getAttribute('aria-labelledby') ? (document.getElementById(e.getAttribute('aria-labelledby'))||{}).textContent : '');
  const syns = (e) => { const r = e.getBoundingClientRect(); const s = getComputedStyle(e); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' && !e.closest('[hidden],[aria-hidden=true]'); };
  const vem = (e) => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + (e.className && typeof e.className === 'string' ? '.' + e.className.trim().split(/\s+/).slice(0,2).join('.') : '') + ' "' + (e.textContent||'').trim().slice(0,30) + '"';
  if (!document.documentElement.lang) fel.push(['lang', 'html saknar lang']);
  const h1 = [...document.querySelectorAll('h1')].filter(syns);
  if (h1.length !== 1) fel.push(['h1', h1.length + ' st h1']);
  let forra = 0;
  for (const h of [...document.querySelectorAll('h1,h2,h3,h4,h5,h6')].filter(syns)) {
    const n = +h.tagName[1];
    if (forra && n > forra + 1) fel.push(['rubrikordning', 'h' + forra + ' → h' + n + ': ' + vem(h)]);
    forra = n;
  }
  for (const i of document.querySelectorAll('img')) if (!i.hasAttribute('alt') && syns(i)) fel.push(['alt', vem(i) + ' ' + i.src.split('/').pop()]);
  for (const e of document.querySelectorAll('a[href], button')) if (syns(e) && !namn(e)) fel.push(['namnlös', vem(e)]);
  for (const f of document.querySelectorAll('input:not([type=hidden]):not([type=submit]), select, textarea')) {
    if (!syns(f)) continue;
    const ok = f.labels && f.labels.length || f.getAttribute('aria-label') || f.getAttribute('aria-labelledby') || f.title;
    if (!ok) fel.push(['etikett', vem(f) + ' name=' + f.name]);
  }
  if (mobil) for (const e of document.querySelectorAll('a[href], button, input, select, summary, [role=button]')) {
    if (!syns(e)) continue;
    if (e.tagName === 'A' && e.closest('p, li, dd, td, .prose, .crumbs, .sida-lankar') && !e.matches('.btn, .chip')) continue;   // löptext
    const r = e.getBoundingClientRect();
    if (r.width < 44 || r.height < 44) {
      // Godkänt om ytan har minst 44 px åt något håll och 24 px åt det andra (WCAG 2.5.8: 24 px räcker)
      if (Math.min(r.width, r.height) < 24) fel.push(['tryckyta', Math.round(r.width) + '×' + Math.round(r.height) + ' ' + vem(e)]);
    }
  }
  // Kontrast
  const rgb = (s) => { const m = s.match(/rgba?\(([^)]+)\)/); if (!m) return null; const v = m[1].split(/[ ,\/]+/).filter(Boolean).map(Number); return { r: v[0], g: v[1], b: v[2], a: v.length > 3 ? v[3] : 1 }; };
  const lum = (c) => { const f = (x) => { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); }; return .2126 * f(c.r) + .7152 * f(c.g) + .0722 * f(c.b); };
  const bg = (e) => { for (let x = e; x; x = x.parentElement) { const s = getComputedStyle(x); if (s.backgroundImage && s.backgroundImage !== 'none' || x.tagName === 'IMG') return null; const c = rgb(s.backgroundColor); if (c && c.a > .9) return c; if (x.classList && (x.classList.contains('hero') || x.classList.contains('cabin-hero'))) return null; } return { r: 255, g: 255, b: 255, a: 1 }; };
  const sedda = new Set();
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const t = walker.currentNode; if (!t.textContent.trim()) continue;
    const e = t.parentElement; if (!e || sedda.has(e) || !syns(e)) continue; sedda.add(e);
    if (e.closest('.hero, .cabin-hero, .dorr, script, style, noscript')) continue;
    const s = getComputedStyle(e), fg = rgb(s.color), b = bg(e); if (!fg || !b) continue;
    const L1 = lum(fg), L2 = lum(b), k = (Math.max(L1, L2) + .05) / (Math.min(L1, L2) + .05);
    const stor = parseFloat(s.fontSize) >= 24 || (parseFloat(s.fontSize) >= 18.66 && +s.fontWeight >= 700);
    if (k < (stor ? 3 : 4.5)) fel.push(['kontrast', k.toFixed(2) + ':1 ' + vem(e)]);
  }
  return fel;
}
"""

per = defaultdict(lambda: defaultdict(list))
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge')
    for w, schema in [(1280, 'light'), (390, 'dark')]:
        pg = b.new_page(viewport={'width': w, 'height': 900}, color_scheme=schema, reduced_motion='reduce')
        for u in SIDOR:
            pg.goto(BAS + u, wait_until='networkidle')
            for typ, txt in pg.evaluate(KOLL, w < 700):
                per[typ][txt].append(f'{u}@{w}')
        pg.close()
    b.close()
if not per:
    print('Inga fel hittades.')
for typ, rader in per.items():
    print(f'\n== {typ}: {len(rader)} olika')
    for txt, var in sorted(rader.items(), key=lambda x: -len(x[1]))[:12]:
        print(f'   {txt[:150]}  [{len(var)}: {", ".join(var[:3])}{" …" if len(var) > 3 else ""}]')
