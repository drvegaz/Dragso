// FÄRGFÖRSLAG (bara testsidan, 2026-12-03): knappar nere till vänster (assets/css/teman.css).
// Rad 1 "Avsnitt": hur avsnitten skiljs åt. ?tema=isbla|gra|sand|djupbla|linjer|mork|nu
//   "Nuläge" följer webbläsarens ljust/mörkt som i dag; "Mörkt" visar mörkt läge för jämförelse.
// Rad 2 "Meny": menyns blå. ?meny=dragsobla|djup
// Valen sparas i webbläsaren och följer med mellan sidorna.
(() => {
  if (/[?&]edit\b/.test(location.search)) return;
  const teman = [['nu', 'Nuläge', '#f5f9fc'], ['isbla', 'Isblå', '#e8f3fc'], ['gra', 'Grå sten', '#eef1f4'], ['sand', 'Sand', '#f3eee5'],
    ['djupbla', 'Djupblå avsnitt', '#0a3a5e'], ['linjer', 'Linjer', '#028dea'], ['mork', 'Mörkt', '#13202c']];
  const menyer = [['dragsobla', 'Dragsöblå #028dea, stor text', '#028dea'], ['djup', 'Djupare #0277c4, vanlig text', '#0277c4']];
  const root = document.documentElement;
  const store = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };
  const read = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } };
  const mark = (row, v) => row.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.t === v)));
  const setTema = (t) => {
    delete root.dataset.tema; delete root.dataset.theme;
    if (t === 'mork') root.dataset.theme = 'dark';
    else if (t !== 'nu') { root.dataset.tema = t; root.dataset.theme = 'light'; }
    store('dr-tema', t); mark(rad1, t);
  };
  const setMeny = (m) => {
    if (m === 'djup') root.dataset.meny = 'djup'; else delete root.dataset.meny;
    store('dr-meny', m); mark(rad2, m);
  };
  const rad = (label, list, set) => {
    const r = document.createElement('div');
    r.className = 'tema-rad';
    r.setAttribute('role', 'group');
    r.setAttribute('aria-label', label);
    r.innerHTML = `<span>${label}</span>` + list.map(([t, n, c]) => `<button type="button" data-t="${t}" aria-pressed="false"><i style="background:${c}"></i>${n}</button>`).join('');
    r.addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) set(b.dataset.t); });
    return r;
  };
  const box = document.createElement('div');
  box.className = 'tema-val';
  const rad1 = rad('Avsnitt', teman, setTema);
  const rad2 = rad('Meny', menyer, setMeny);
  box.append(rad1, rad2);
  document.body.appendChild(box);
  const t = read('dr-tema') || 'nu';
  setTema(teman.some(([k]) => k === t) ? t : 'nu');
  setMeny(read('dr-meny') === 'djup' ? 'djup' : 'dragsobla');
})();
