<?php
// Modulen "statistik": besöksstatistik utan kakor och spårlänkar. Körs via cms/page.php, som redan har kontrollerat
// inloggningen. Data: cms/api.php?action=stat_report&range=7|30|365, spårlänkarna sparas med stat_links_save.
?><!DOCTYPE html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Statistik – <?= h(config()['site_name']) ?></title>
<link rel="icon" href="../favicon.ico?v=2" sizes="any">
<style>
  <?= brand_css() ?>
  *{box-sizing:border-box}
  body{margin:0;background:#F5F3EF;color:#1F2937;font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif}
  header{background:#404040;color:#fff}
  header div{max-width:1000px;margin:0 auto;padding:12px 16px;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between}
  header a{color:#fff}
  main{max-width:1000px;margin:0 auto;padding:24px 16px 80px;display:grid;gap:16px}
  h1{font-size:24px;margin:0}
  h2{font-size:16px;margin:0 0 10px}
  .lead{color:#6B7280;margin:4px 0 0}
  .top{display:flex;flex-wrap:wrap;gap:12px;align-items:end;justify-content:space-between}
  .seg{display:inline-flex;border:1px solid #CFC9BF;border-radius:8px;overflow:hidden;background:#fff}
  .seg button{height:36px;padding:0 14px;border:0;background:none;font:inherit;font-weight:600;color:#374151;cursor:pointer}
  .seg button+button{border-left:1px solid #E4E0D9}
  .seg button[aria-pressed=true]{background:#1F2937;color:#fff}
  .card{background:#fff;border:1px solid #E4E0D9;padding:16px 20px 18px;border-radius:4px;min-width:0}
  .tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px}
  .tile .label{color:#6B7280;font-size:14px;font-weight:600}
  .tile .num{font-size:32px;font-weight:700;line-height:1.15;margin:4px 0 2px;font-variant-numeric:tabular-nums}
  .tile .cmp{font-size:13px;color:#6B7280}
  .up{color:#166534}.down{color:#B91C1C}
  .chart{position:relative}
  .chart svg{display:block;width:100%;height:220px;overflow:visible}
  .chart .grid line{stroke:#EEEBE5}
  .chart .axis text{fill:#6B7280;font-size:11px}
  .chart .bar{fill:var(--accent);pointer-events:none}
  .chart .hit{fill:transparent;cursor:default}
  .chart .hit:hover+.bar,.chart .bar.on{fill:var(--accent-dark)}
  .tip{position:absolute;pointer-events:none;background:#111827;color:#fff;font-size:13px;padding:6px 10px;border-radius:6px;white-space:nowrap;transform:translate(-50%,-100%);margin-top:-8px;display:none}
  .tip b{display:block;font-weight:600}
  .cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px}
  .rank{list-style:none;margin:0;padding:0;display:grid;gap:6px}
  .rank li{display:grid;grid-template-columns:1fr auto;gap:2px 12px;align-items:baseline}
  .rank .name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .rank .name small{color:#6B7280;margin-left:6px}
  .rank .n{font-variant-numeric:tabular-nums;font-weight:600}
  .rank .meter{grid-column:1/-1;height:4px;background:#F3F1ED;border-radius:2px;overflow:hidden}
  .rank .meter span{display:block;height:100%;background:var(--accent);border-radius:2px;opacity:.75}
  .empty{color:#6B7280;margin:0}
  details{margin-top:10px}
  summary{cursor:pointer;color:#2563EB;font-size:14px}
  table{width:100%;border-collapse:collapse;font-size:14px}
  th,td{text-align:left;padding:6px 8px;border-bottom:1px solid #F3F1ED;vertical-align:top}
  th{color:#6B7280;font-weight:600}
  td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}
  .links td{vertical-align:middle}
  .links code{font:13px ui-monospace,Consolas,monospace;background:#F5F3EF;padding:2px 6px;border-radius:4px}
  .btn{height:34px;padding:0 12px;border:1px solid #D1D5DB;background:#fff;color:#1F2937;font:inherit;font-size:14px;font-weight:600;cursor:pointer;border-radius:6px;white-space:nowrap}
  .btn:hover:not(:disabled){background:#F3F4F6}
  .btn.pri{background:#2563EB;border-color:#2563EB;color:#fff}
  .btn.pri:hover:not(:disabled){background:#1D4ED8}
  .btn.del{color:#B91C1C}
  .btn.sm{height:30px;padding:0 10px;font-size:13px}
  .form{display:grid;grid-template-columns:1fr 1fr 1.4fr auto;gap:10px;align-items:end;margin-top:14px;padding:14px;background:#FAFAF9;border:1px solid #F3F1ED}
  .form label{display:block;font-weight:600;font-size:13px;margin:0 0 4px}
  .form input{width:100%;height:36px;padding:0 10px;border:1px solid #CFC9BF;font:inherit;background:#fff}
  .prefix{display:flex;align-items:center;border:1px solid #CFC9BF;background:#fff}
  .prefix span{padding:0 0 0 10px;color:#6B7280;font-size:14px;white-space:nowrap}
  .prefix input{border:0;padding-left:2px}
  .msg{font-size:14px;margin:8px 0 0;min-height:1.5em}
  .msg.bad{color:#B91C1C}.msg.good{color:#166534}
  .about{font-size:14px;color:#4B5563}
  .about p{margin:0 0 8px}
  .check{display:flex;gap:8px;align-items:center;font-weight:600;cursor:pointer;margin-top:10px}
  .check input{width:18px;height:18px;accent-color:#2563EB}
  @media (max-width:700px){.form{grid-template-columns:1fr}.links .to{display:none}}
</style>
</head>
<body>
<header><div><strong>Statistik</strong><a href="<?= h(edit_url()) ?>">← Till redigeringsläget</a></div></header>
<main>
  <div class="top">
    <div>
      <h1>Statistik</h1>
      <p class="lead" id="period">Hämtar…</p>
    </div>
    <div class="seg" role="group" aria-label="Period">
      <button type="button" data-range="7">7 dagar</button>
      <button type="button" data-range="30" aria-pressed="true">30 dagar</button>
      <button type="button" data-range="365">12 månader</button>
      <button type="button" data-range="ar">År</button>
    </div>
  </div>

  <div class="tiles">
    <div class="card tile"><div class="label">Besökare</div><div class="num" id="tU">–</div><div class="cmp" id="cU"></div></div>
    <div class="card tile"><div class="label">Sidvisningar</div><div class="num" id="tV">–</div><div class="cmp" id="cV"></div></div>
    <div class="card tile"><div class="label">Sidor per besökare</div><div class="num" id="tP">–</div><div class="cmp">i snitt</div></div>
  </div>

  <div class="card">
    <h2 id="chartTitle">Besökare per dag</h2>
    <div class="chart" id="chart"></div>
    <details><summary>Visa som tabell</summary><div id="chartTable"></div></details>
  </div>

  <div class="cols">
    <div class="card"><h2>Mest besökta sidor</h2><ul class="rank" id="pages"></ul></div>
    <div class="card"><h2>Varifrån besökarna kom</h2><ul class="rank" id="sources"></ul></div>
    <div class="card"><h2>Enheter</h2><ul class="rank" id="devices"></ul></div>
    <div class="card"><h2>Klick</h2><ul class="rank" id="events"></ul></div>
  </div>

  <div class="card">
    <h2>Spårlänkar</h2>
    <p class="lead" style="margin:-4px 0 10px">En egen länk till en annons eller ett utskick, t.ex. <code id="exLink">/sommar</code>. Den skickar besökaren vidare dit du vill och räknar hur många som har klickat.</p>
    <div id="links"></div>
    <form class="form" id="linkForm" autocomplete="off">
      <div><label for="lName">Namn (bara för dig)</label><input id="lName" maxlength="80" placeholder="Annons i BLT, juni"></div>
      <div><label for="lSlug">Länk</label><div class="prefix"><span id="lPrefix"></span><input id="lSlug" maxlength="40" placeholder="sommar" required></div></div>
      <div><label for="lTarget">Går till</label><input id="lTarget" maxlength="500" placeholder="/ eller https://…" required></div>
      <div><button class="btn pri" type="submit" id="lSave">Lägg till</button></div>
    </form>
    <p class="msg" id="lMsg" role="status"></p>
  </div>

  <div class="card about">
    <h2>Om statistiken</h2>
    <p>Statistiken använder inga kakor och sparar ingenting i besökarnas telefoner eller datorer, så det behövs ingen cookie-ruta. Besökare räknas per dygn med en anonym kod som byts varje natt. Därför går det inte att se vem någon är eller följa någon mellan dagar, och samma person som kommer tillbaka en annan dag räknas igen.</p>
    <p>Sökmotorer och andra robotar räknas inte, och inte heller sidor du öppnar i redigeringsläget. Ingenting skickas till andra företag.</p>
    <label class="check"><input type="checkbox" id="optOut"> Räkna inte mina besök i den här webbläsaren</label>
  </div>
</main>
<div class="tip" id="tip"></div>
<script>
(() => {
  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (n) => Math.round(n).toLocaleString('sv-SE');
  const months = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
  const dayLabel = (d, long) => { const [y, m, dd] = d.split('-').map(Number); return !m ? String(y) : dd ? (long ? dd + ' ' + months[m - 1] + ' ' + y : dd + ' ' + months[m - 1]) : months[m - 1] + ' ' + y; };
  let csrf = null, report = null, range = '30';

  async function api(action, body) {
    const opts = { credentials: 'same-origin', headers: {} };
    if (body) { opts.method = 'POST'; opts.headers['Content-Type'] = 'application/json'; opts.headers['X-CSRF-Token'] = csrf; opts.body = JSON.stringify(body); }
    const r = await fetch('api.php?action=' + action, opts);
    const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
    if (!r.ok) throw new Error(d.error || 'Något gick fel.');
    return d;
  }

  // Källor med kända namn. "" = ingen källa (skrev adressen, bokmärke, app eller sida som inte berättar).
  const sourceName = (h) => {
    if (h === '') return 'Direkt eller okänd';
    if (h === '(övriga)') return 'Övriga';
    const known = [[/(^|\.)google\./, 'Google'], [/(^|\.)bing\.com$/, 'Bing'], [/duckduckgo\.com$/, 'DuckDuckGo'], [/(^|\.)facebook\.com$/, 'Facebook'],
      [/(^|\.)instagram\.com$/, 'Instagram'], [/booking\.com$/, 'Booking.com'], [/tripadvisor\./, 'Tripadvisor'], [/(^|\.)linkedin\.com$/, 'LinkedIn'], [/t\.co$/, 'X (Twitter)']];
    for (const [re, name] of known) if (re.test(h)) return name;
    return h;
  };
  // Händelser: Ring/Mejla/SMS och "Till värd" kommer automatiskt från stat.js, resten från data-stat på webbplatsen.
  const eventLabel = (k) => ({ Ring: 'Klick på telefonnummer', Mejla: 'Klick på e-postadress', SMS: 'Klick på sms-nummer' })[k]
    || (k.startsWith('Till ') ? 'Länk till ' + k.slice(5) : 'Klick på ' + k);
  const deviceName = { mobil: 'Mobil', surfplatta: 'Surfplatta', dator: 'Dator', 'okänd': 'Okänd' };

  function rank(el, map, label, empty) {
    // Samma källa kan ha flera värdar (google.se, google.com): slå ihop på namnet.
    const merged = {};
    for (const [k, n] of Object.entries(map)) { const { name, sub } = label(k); merged[name] ??= { name, sub, n: 0 }; merged[name].n += n; }
    const rows = Object.values(merged).sort((a, b) => b.n - a.n).slice(0, 10);
    if (!rows.length) { el.innerHTML = `<li class="empty">${esc(empty)}</li>`; return; }
    const max = rows[0].n;
    el.innerHTML = rows.map(r => `<li><span class="name" title="${esc(r.name + (r.sub ? ' ' + r.sub : ''))}">${esc(r.name)}${r.sub ? `<small>${esc(r.sub)}</small>` : ''}</span>`
      + `<span class="n">${fmt(r.n)}</span><span class="meter"><span style="width:${Math.max(2, r.n / max * 100)}%"></span></span></li>`).join('');
  }

  function compare(el, now, before, hasData, label) {
    if (!hasData) { el.textContent = 'Ingen jämförelse än'; el.className = 'cmp'; return; }
    const pct = before ? Math.round((now - before) / before * 100) : 100;
    el.textContent = (pct > 0 ? '+' : '') + pct + ' % ' + (label || 'mot perioden innan');
    el.className = 'cmp ' + (pct > 0 ? 'up' : pct < 0 ? 'down' : '');
  }

  // Stapeldiagram: besökare per dag (eller månad). En serie, så ingen förklaring behövs – rubriken säger vad det är.
  function chart(series, byMonth, byYear) {
    const box = $('chart'), W = Math.max(320, box.clientWidth), H = 220, L = 36, B = 22, T = 8;
    const max = Math.max(4, ...series.map(s => s.u));
    const step = Math.pow(10, Math.floor(Math.log10(max))), nice = Math.ceil(max / step) * step;
    const ticks = [0, nice / 2, nice];
    // Få staplar (t.ex. år för år) blir högst 90 px breda och centreras.
    const bw = Math.min((W - L) / series.length, 90), gap = Math.min(4, bw * 0.25), x0 = L + ((W - L) - bw * series.length) / 2;
    const y = (v) => T + (H - T - B) * (1 - v / nice);
    const every = Math.ceil(series.length / (W < 500 ? 4 : 8));
    let svg = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc($('chartTitle').textContent)}"><g class="grid">`
      + ticks.map(t => `<line x1="${L}" x2="${W}" y1="${y(t)}" y2="${y(t)}"/>`).join('') + '</g><g class="axis">'
      + ticks.map(t => `<text x="${L - 6}" y="${y(t) + 4}" text-anchor="end">${fmt(t)}</text>`).join('');
    series.forEach((s, i) => { if (i % every === 0 || i === series.length - 1 && series.length < 15) svg += `<text x="${x0 + bw * i + bw / 2}" y="${H - 6}" text-anchor="middle">${esc(dayLabel(s.date))}</text>`; });
    svg += '</g><g>';
    series.forEach((s, i) => {
      const x = x0 + bw * i + gap / 2, w = Math.max(1, bw - gap), top = y(s.u), h = Math.max(0, y(0) - top), r = Math.min(4, w / 2, h);
      // Rundade hörn upptill, rakt mot nollan.
      const path = h <= 0 ? '' : `M${x},${y(0)}V${top + r}Q${x},${top} ${x + r},${top}H${x + w - r}Q${x + w},${top} ${x + w},${top + r}V${y(0)}Z`;
      svg += `<rect class="hit" data-i="${i}" x="${x0 + bw * i}" y="${T}" width="${bw}" height="${H - T - B}"/><path class="bar" d="${path}"/>`;
    });
    box.innerHTML = svg + '</g></svg>';
    const tip = $('tip');
    box.querySelectorAll('.hit').forEach(el => {
      el.addEventListener('mouseenter', () => {
        const s = series[+el.dataset.i], r = el.getBoundingClientRect();
        tip.innerHTML = `<b>${esc(byMonth || byYear ? dayLabel(s.date) : dayLabel(s.date, true))}${byYear && +s.date === new Date().getFullYear() ? ' hittills' : ''}</b>${fmt(s.u)} besökare · ${fmt(s.v)} sidvisningar`;
        tip.style.left = (r.left + r.width / 2 + scrollX) + 'px';
        tip.style.top = (box.getBoundingClientRect().top + scrollY + Math.min(y(s.u), H - B - 10)) + 'px';
        tip.style.display = 'block';
      });
      el.addEventListener('mouseleave', () => { tip.style.display = 'none'; });
    });
    // År för år: förändringen mot året innan (innevarande år är inte slut, så den jämförs inte).
    const change = (i) => { if (!byYear || i === 0 || i === series.length - 1 || !series[i - 1].u) return ''; const p = Math.round((series[i].u - series[i - 1].u) / series[i - 1].u * 100); return (p > 0 ? '+' : '') + p + ' %'; };
    $('chartTable').innerHTML = '<table><thead><tr><th>' + (byYear ? 'År' : byMonth ? 'Månad' : 'Dag') + '</th><th class="n">Besökare</th><th class="n">Sidvisningar</th>' + (byYear ? '<th class="n">Besökare mot året innan</th>' : '') + '</tr></thead><tbody>'
      + series.map((s, i) => ({ s, i })).reverse().map(({ s, i }) => `<tr><td>${esc(dayLabel(s.date, !byMonth && !byYear))}${byYear && i === series.length - 1 ? ' (hittills)' : ''}</td><td class="n">${fmt(s.u)}</td><td class="n">${fmt(s.v)}</td>${byYear ? `<td class="n">${change(i)}</td>` : ''}</tr>`).join('') + '</tbody></table>';
  }

  function links() {
    const list = report.links, clicks = report.sum.l, base = report.siteUrl.replace(/^https?:\/\//, '');
    $('lPrefix').textContent = base + '/';
    $('exLink').textContent = base + '/sommar';
    if (!list.length) { $('links').innerHTML = '<p class="empty">Inga spårlänkar än.</p>'; return; }
    $('links').innerHTML = '<table class="links"><thead><tr><th>Namn</th><th>Länk</th><th class="to">Går till</th><th class="n">Klick</th><th></th></tr></thead><tbody>'
      + list.map((l, i) => `<tr><td>${esc(l.name || '–')}</td><td><code>${esc(base + '/' + l.slug)}</code></td><td class="to">${esc(l.target)}</td>`
        + `<td class="n">${fmt(clicks[l.slug] || 0)}</td><td style="text-align:right;white-space:nowrap"><button class="btn sm" data-copy="${i}" type="button">Kopiera</button> `
        + `<button class="btn sm del" data-del="${i}" type="button">Ta bort</button></td></tr>`).join('') + '</tbody></table>';
  }

  function render() {
    const r = report, s = r.sum;
    $('period').textContent = r.byYear ? 'I år hittills, ' + dayLabel(r.from, true) + ' – ' + dayLabel(r.to, true) + '. Staplarna visar varje år.'
      : (r.range === '365' ? '12 månader' : 'De senaste ' + r.range + ' dagarna') + ', ' + dayLabel(r.from, true) + ' – ' + dayLabel(r.to, true);
    $('tU').textContent = fmt(s.u); $('tV').textContent = fmt(s.v);
    $('tP').textContent = s.u ? (s.v / s.u).toLocaleString('sv-SE', { maximumFractionDigits: 1 }) : '–';
    compare($('cU'), s.u, r.prev.u, r.prev.hasData, r.prev.label); compare($('cV'), s.v, r.prev.v, r.prev.hasData, r.prev.label);
    $('chartTitle').textContent = r.byYear ? 'Besökare per år' : r.byMonth ? 'Besökare per månad' : 'Besökare per dag';
    chart(r.series, r.byMonth, r.byYear);
    rank($('pages'), s.p, (p) => ({ name: r.titles[p] || p, sub: r.titles[p] ? p : '' }), 'Inga sidvisningar än.');
    rank($('sources'), s.r, (h) => ({ name: sourceName(h), sub: '' }), 'Inga besök än.');
    rank($('devices'), s.d, (d) => ({ name: deviceName[d] || d, sub: '' }), 'Inga besök än.');
    rank($('events'), s.e, (k) => ({ name: eventLabel(k), sub: '' }), 'Inga klick än.');
    links();
  }

  async function load() {
    document.querySelectorAll('.seg button').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.range === range)));
    try { report = await api('stat_report&range=' + range); render(); }
    catch (e) { $('period').textContent = e.message; }
  }

  async function saveLinks(list, okMsg) {
    const msg = $('lMsg');
    msg.className = 'msg'; msg.textContent = 'Sparar…';
    try {
      const d = await api('stat_links_save', { links: list });
      report.links = d.links; links();
      msg.className = 'msg good'; msg.textContent = okMsg;
      return true;
    } catch (e) { msg.className = 'msg bad'; msg.textContent = e.message; return false; }
  }

  $('linkForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const slug = $('lSlug').value.trim().toLowerCase().replace(/^\/+/, '');
    let target = $('lTarget').value.trim();
    if (/^www\./i.test(target)) target = 'https://' + target;
    if (target && !/^(https?:\/\/|\/)/.test(target)) target = '/' + target;
    const list = report.links.concat([{ slug, target, name: $('lName').value.trim() }]);
    if (await saveLinks(list, 'Länken är sparad: ' + report.siteUrl + '/' + slug)) $('linkForm').reset();
  });
  $('links').addEventListener('click', async (e) => {
    const c = e.target.dataset.copy, d = e.target.dataset.del;
    if (c !== undefined) {
      const url = report.siteUrl + '/' + report.links[+c].slug;
      try { await navigator.clipboard.writeText(url); e.target.textContent = 'Kopierad'; setTimeout(() => { e.target.textContent = 'Kopiera'; }, 1500); }
      catch (err) { prompt('Kopiera länken:', url); }
    }
    if (d !== undefined) {
      const l = report.links[+d];
      if (!confirm('Ta bort länken /' + l.slug + '? Den slutar fungera direkt (klicken som redan är räknade finns kvar i statistiken).')) return;
      saveLinks(report.links.filter((_, i) => i !== +d), 'Länken är borttagen.');
    }
  });

  document.querySelectorAll('.seg button').forEach(b => b.addEventListener('click', () => { range = b.dataset.range; load(); }));
  let resizeT; addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(() => report && chart(report.series, report.byMonth, report.byYear), 150); });

  const opt = $('optOut');
  try { opt.checked = !!localStorage.getItem('cms-stat-off'); } catch (e) { opt.disabled = true; }
  opt.addEventListener('change', () => { try { opt.checked ? localStorage.setItem('cms-stat-off', '1') : localStorage.removeItem('cms-stat-off'); } catch (e) {} });

  api('session').then(s => { csrf = s.csrf; }).catch(() => {});
  load();
})();
</script>
</body>
</html>
