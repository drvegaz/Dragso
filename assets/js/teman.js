// FÄRGFÖRSLAG (bara testsidan): knappar nere till vänster som byter tema (assets/css/teman.css).
// Valet sparas i webbläsaren, så det följer med mellan sidorna. ?tema=sand|skargard|ljus|dragsobla|original i adressen fungerar också.
(() => {
  if (/[?&]edit\b/.test(location.search)) return;
  const teman = [['original', 'Original', '#233f8c'], ['sand', 'Sand & faluröd', '#b23a2a'], ['skargard', 'Skärgård', '#2e6a4c'], ['ljus', 'Ljust & hav', '#11709f'], ['dragsobla', 'Dragsöblå', '#028dea']];
  const root = document.documentElement;
  const set = (t) => {
    if (t === 'original') { delete root.dataset.tema; delete root.dataset.theme; } else { root.dataset.tema = t; root.dataset.theme = 'light'; }
    try { localStorage.setItem('dr-tema', t); } catch (e) {}
    box.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.t === t)));
  };
  const box = document.createElement('div');
  box.className = 'tema-val';
  box.setAttribute('role', 'group');
  box.setAttribute('aria-label', 'Färgförslag');
  box.innerHTML = '<span>Färgförslag</span>' + teman.map(([t, n, c]) => `<button type="button" data-t="${t}" aria-pressed="false"><i style="background:${c}"></i>${n}</button>`).join('');
  box.addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) set(b.dataset.t); });
  document.body.appendChild(box);
  set(root.dataset.tema || 'original');
})();
