// Redigeringsläge (cms-core). Laddas av webbplatsens sidor när adressen innehåller ?edit.
// Sidor som ritas av servern (PHP) laddar också server-sync.js, som uppdaterar sidan efter varje ändring.
// Element med data-cms="sökväg" blir redigerbar text, data-cms-img="sökväg" blir utbytbar bild.
// Strukturen är låst: bara befintliga värden kan ändras, inget kan läggas till eller tas bort.
// Undantag: länklistorna i config.php ('link_lists') – där kan länkar läggas till, ändras, flyttas och tas bort
// (data-cms-addlink="<sökväg till ägaren>" ger knappen för en ny länk).
// Efter varje ändring skickas händelsen "cms:change" på window, så att sidan kan rita om sig från window.SITE.
(() => {
  // Adresser räknas från var editor.js ligger (…/cms/editor.js), så att redigeringsläget fungerar även på adresser
  // som /rum/ eller /en/rum, där en relativ adress som "cms/api.php" annars hamnar i fel mapp.
  // url('cms/x') → CMS-mappen, url('rum.php') → webbplatsens rot.
  const CMS = new URL('.', (document.currentScript && document.currentScript.src) || new URL('cms/', location.href)).href;
  const ROOT = new URL('..', CMS).href;
  const url = (p) => p.startsWith('cms/') ? CMS + p.slice(4) : new URL(p, ROOT).href;
  const API = CMS + 'api.php';
  const DRAFT_KEY = 'cms-draft:' + location.pathname;
  let csrf = null, version = null, user = null;
  let session = { menu: [], linkLists: [], pages: {}, help: 'cms/hjalp.php' };
  // Sidfilen för den här adressen ('pages' i config.php), även när webbplatsen visar sidor utan .php (/rum → rum.php)
  // eller med / på slutet. Startsidan (/) blir index.php eller index.html om den finns i listan.
  const thisFile = () => {
    const name = decodeURIComponent(location.pathname.replace(/\/+$/, '').split('/').pop());
    const files = Object.keys(session.pages || {});
    if (!files.length || files.includes(name)) return name;
    if (name === '') return ['index.php', 'index.html'].find(f => files.includes(f)) || name;
    return files.find(f => f === name + '.php' || f === name + '.html') || name;
  };
  let undo = [];          // [{ path, old, val, g }] sedan senaste publicering; g = grupp (ändringar som hör ihop)
  let group = null;       // satt medan en åtgärd gör flera ändringar (t.ex. ny bild + dess beskrivning)
  const together = (fn) => { group = Date.now() + Math.random(); try { fn(); } finally { group = null; } };
  let editing = null;     // pågående inline-redigering
  let pop = null;         // öppen popover

  // ---- Sökvägar i window.SITE ----
  const parse = (p) => p.split('.').map(s => /^\d+$/.test(s) ? +s : s);
  const get = (path) => parse(path).reduce((o, k) => (o == null ? undefined : o[k]), window.SITE);
  const set = (path, v) => { const ks = parse(path); const last = ks.pop(); ks.reduce((o, k) => o[k], window.SITE)[last] = v; };
  const isText = (path) => !!path && ['string', 'number'].includes(typeof get(path));
  const isImage = (path) => !!path && typeof get(path) === 'string';
  const rerender = () => window.dispatchEvent(new Event('cms:change'));

  async function api(action, body, form) {
    const opts = { method: body || form ? 'POST' : 'GET', credentials: 'same-origin', headers: {} };
    if (csrf) opts.headers['X-CSRF-Token'] = csrf;
    if (form) opts.body = form;
    else if (body) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    const r = await fetch(API + '?action=' + action, opts);
    const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
    if (!r.ok) { const e = new Error(d.error || 'Något gick fel.'); e.status = r.status; throw e; }
    return d;
  }

  // ---- Ändringar, ångra, utkast ----
  function change(path, old, val) {
    if (old === val) return;
    set(path, val);
    undo.push(group ? { path, old, val, g: group } : { path, old, val });
    saveDraft();
    rerender();
    updateBar();
  }

  // De opublicerade ändringarna per fält (1.19): första gamla värdet och senaste nya. Ett fält som ändrats tillbaka
  // till det publicerade räknas inte. Det är de här som visas i listan och räknas i verktygsraden.
  function pending() {
    const m = new Map();
    for (const u of undo) {
      const c = m.get(u.path);
      if (c) c.val = u.val; else m.set(u.path, { path: u.path, old: u.old, val: u.val });
    }
    return [...m.values()].filter(c => JSON.stringify(c.old) !== JSON.stringify(c.val));
  }

  // Ångra ett fält (och det som ligger inuti det, t.ex. en bildbeskrivning i ett galleri) – oavsett ordning.
  function undoPath(path) {
    const first = undo.find(u => u.path === path);
    if (!first) return;
    // Ändringar i samma åtgärd som något av fältets ändringar (t.ex. beskrivningen som följde med en ny bild).
    const groups = new Set(undo.filter(u => u.path === path && u.g).map(u => u.g));
    const others = [...new Set(undo.filter(u => u.path !== path && groups.has(u.g)).map(u => u.path))];
    set(path, first.old);
    undo = undo.filter(u => u.path !== path && !u.path.startsWith(path + '.'));
    for (const o of others) {
      const i = undo.findIndex(u => u.path === o && groups.has(u.g));
      if (i < 0) continue;
      set(o, undo[i].old);
      undo = undo.filter((u, j) => u.path !== o || j < i);
    }
    saveDraft();
    rerender();
    updateBar();
  }

  // Lägg ändringarna ovanpå en nyare version av webbplatsen (någon annan har publicerat, eller servern har ändrats).
  // En ändring går att lägga på om fältet fortfarande har det värde det hade när ändringen gjordes (eller redan har
  // det nya). Annars har någon annan ändrat samma fält, och då hoppas den över. Svar: de som inte gick.
  function rebase(site, newVersion, changes) {
    window.SITE = site;
    version = newVersion;
    const kept = [], lost = [];
    for (const c of changes) {
      let cur;
      try { cur = JSON.stringify(get(c.path)); } catch (e) { cur = undefined; }
      if (cur !== undefined && (cur === JSON.stringify(c.old) || cur === JSON.stringify(c.val))) {
        set(c.path, c.val);
        kept.push({ path: c.path, old: c.old, val: c.val });
      } else lost.push(c);
    }
    undo = kept;
    saveDraft();
    rerender();
    updateBar();
    return lost;
  }

  function undoLast() {
    const u = undo.pop();
    if (!u) return;
    set(u.path, u.old);
    // Hörde ändringen ihop med fler (ny bild + beskrivning) ångras de också, i omvänd ordning.
    while (u.g && undo.length && undo[undo.length - 1].g === u.g) { const x = undo.pop(); set(x.path, x.old); }
    saveDraft();
    rerender();
    updateBar();
    toast('Ångrade senaste ändringen');
  }

  function saveDraft() {
    try {
      if (undo.length) localStorage.setItem(DRAFT_KEY, JSON.stringify({ base: version, undo }));
      else localStorage.removeItem(DRAFT_KEY);
    } catch (e) { /* privat läge e.d. – utkast är bara en bekvämlighet */ }
  }

  function restoreDraft() {
    let d = null;
    try { d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch (e) { return; }
    if (!d || !d.undo || !d.undo.length) return;
    // Webbplatsen kan ha publicerats sedan utkastet sparades (av någon annan, eller från en annan flik). Förr slängdes
    // utkastet då utan att fråga; nu läggs ändringarna ovanpå den nya versionen, utom de fält som någon annan ändrat.
    undo = d.undo;
    const changes = pending();
    undo = [];
    if (!changes.length) { try { localStorage.removeItem(DRAFT_KEY); } catch (e) {} return; }
    const n = changes.length, word = n === 1 ? 'ändring' : 'ändringar';
    const newer = d.base !== version ? ' Webbplatsen har publicerats sedan dess; dina ändringar läggs ovanpå den nya versionen.' : '';
    if (!confirm('Du har ' + n + ' opublicerade ' + word + ' sedan förra gången.' + newer + ' Vill du fortsätta med dem?\n\n(Avbryt slänger dem.)')) {
      try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
      return;
    }
    const lost = rebase(window.SITE, version, changes);
    if (lost.length) toast(lost.length + ' av ändringarna kunde inte tas med, eftersom någon annan har ändrat samma text: '
      + lost.map(c => describe(c.path).label).join(', ') + '.', true);
  }

  // ---- Inline-redigering ----
  function startInline(el, ev) {
    const path = el.dataset.cms;
    const span = el.querySelector('.sc-interp') || el;
    const value = get(path);
    const isNum = typeof value === 'number';
    const nodes = [...span.childNodes];
    const orig = span.textContent;
    if (isNum && nodes[0]) nodes[0].nodeValue = String(value);
    editing = { el, span, path, nodes, orig, isNum, last: span.textContent, link: el.closest('a') };
    if (editing.link) editing.link.setAttribute('draggable', 'false');
    el.classList.add('cms-editing');
    span.contentEditable = 'plaintext-only';
    if (span.contentEditable !== 'plaintext-only') span.contentEditable = 'true';
    span.spellcheck = true;
    span.focus();
    const sel = getSelection();
    const r = caretAt(ev.clientX, ev.clientY);
    sel.removeAllRanges();
    if (r && !isNum && span.contains(r.startContainer)) sel.addRange(r);
    else { const all = document.createRange(); all.selectNodeContents(span); sel.addRange(all); }
    span.addEventListener('keydown', onKey);
    span.addEventListener('input', onInput);
    span.addEventListener('paste', onPaste);
    span.addEventListener('blur', onBlur);
  }

  function caretAt(x, y) {
    if (document.caretRangeFromPoint) return document.caretRangeFromPoint(x, y);
    const p = document.caretPositionFromPoint && document.caretPositionFromPoint(x, y);
    if (!p) return null;
    const r = document.createRange();
    r.setStart(p.offsetNode, p.offset);
    return r;
  }

  const onInput = () => { if (editing) editing.last = editing.span.textContent; };
  const onBlur = () => finishInline(true);
  function onKey(e) {
    e.stopPropagation();
    if (e.key === 'Enter') { e.preventDefault(); finishInline(true); }
    else if (e.key === 'Escape') { e.preventDefault(); finishInline(false); }
  }
  function onPaste(e) {
    e.preventDefault();
    const t = (e.clipboardData || window.clipboardData).getData('text/plain').replace(/\s+/g, ' ');
    document.execCommand('insertText', false, t);
  }

  function finishInline(keep) {
    if (!editing) return;
    const { el, span, path, nodes, orig, isNum, link } = editing;
    const text = (span.isConnected ? span.textContent : editing.last).replace(/\s+/g, ' ').trim();
    editing = null;
    span.removeEventListener('keydown', onKey);
    span.removeEventListener('input', onInput);
    span.removeEventListener('paste', onPaste);
    span.removeEventListener('blur', onBlur);
    span.removeAttribute('contenteditable');
    el.classList.remove('cms-editing');
    if (link) link.removeAttribute('draggable');
    // Lämna tillbaka exakt de DOM-noder React äger, så att React själv kan rita det nya värdet.
    span.replaceChildren(...nodes);
    if (nodes[0]) nodes[0].nodeValue = orig;
    getSelection().removeAllRanges();
    if (keep) commitValue(path, text, isNum);
  }

  function commitValue(path, text, isNum) {
    const old = get(path);
    if (isNum) {
      const n = parseInt(text.replace(/[^\d]/g, ''), 10);
      if (isNaN(n)) return toast('Skriv ett heltal, t.ex. 995', true);
      return change(path, old, n);
    }
    if (!text) return toast('Texten kan inte vara tom – ändringen ångrades.', true);
    change(path, old, text);
  }

  // ---- Popover för text i knappar (där inline-redigering fungerar dåligt) ----
  // och för text med radbrytningar (data-cms-multiline): Enter ger ny rad, Ctrl+Enter är Klar.
  // Radbrytningarna sparas som \n, och sidan ritar dem själv (t.ex. <br> eller white-space: pre-line).
  const clean = (s, multi) => multi
    ? s.replace(/\r/g, '').split('\n').map(l => l.replace(/\s+/g, ' ').trim()).join('\n').replace(/\n{3,}/g, '\n\n').trim()
    : s.replace(/\s+/g, ' ').trim();
  function startPopoverText(el, multi) {
    const path = el.dataset.cms;
    const old = get(path);
    const box = openPop(el, `
      <label class="cms-l">Text</label>
      <textarea class="cms-in" rows="${multi ? 6 : 2}"></textarea>
      ${multi ? '<p class="cms-hint">Enter ger en ny rad. Ctrl+Enter sparar.</p>' : ''}
      <div class="cms-row"><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Klar</button></div>`, multi ? 460 : 340);
    const ta = box.querySelector('textarea');
    ta.value = String(old);
    ta.focus();
    ta.select();
    ta.addEventListener('input', () => { set(path, clean(ta.value, multi) || old); rerender(); });
    ta.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && (!multi || e.ctrlKey || e.metaKey)) { e.preventDefault(); done(true); }
      if (e.key === 'Escape') { e.preventDefault(); done(false); }
    });
    box.querySelector('[data-x=ok]').onclick = () => done(true);
    box.querySelector('[data-x=cancel]').onclick = () => done(false);
    pop.onClose = () => done(true);
    function done(keep) {
      const text = clean(ta.value, multi);
      set(path, old);
      closePop();
      if (keep) commitValue(path, text, typeof old === 'number');
      else rerender();
    }
  }

  // ---- Text med länkar (data-cms-links, 1.24) ----
  // Fält där webbplatsen ritar länkar i texten. Länkarna sparas som [text](mål) – mål = en sida på webbplatsen
  // (sidans namn, t.ex. restaurang-butik, eller #/priser), https://…, mailto: eller tel: – men redaktören ser dem som
  // länkar: markera text och tryck Länk, klicka på en länk för att ändra eller ta bort den. Radbrytningar som i
  // textrutan (\n). Webbplatsen ritar [text](mål) själv och visar bara mål den känner igen som länk.
  const RICH_LINK = /\[([^\]\n]+)\]\(([^)\s]+)\)/g;
  const validTarget = (t) => /^([a-z0-9-]+|\/|#\/[\w\-/]*|https?:\/\/[^\s"<>()]+|mailto:[^\s"<>()]+|tel:[\d+\-]+)$/.test(t);
  // Sidorna som en länk kan gå till: sidfilerna ('pages' i config.php) eller window.SITE.pages (#/…).
  function linkPages() {
    const files = Object.keys(session.pages || {});
    if (files.length) return files.map(f => [f === 'index.php' || f === 'index.html' ? '/' : f.replace(/\.(php|html)$/, ''), session.pages[f]]);
    const pages = window.SITE.pages || {};
    return Object.keys(pages).map(k => ['#/' + k, pages[k].title || k]);
  }
  const pageName = (t) => (linkPages().find(p => p[0] === t) || [])[1];
  function richToHtml(text) {
    let out = '', last = 0;
    String(text).replace(RICH_LINK, (m, t, u, i) => {
      out += escapeHtml(String(text).slice(last, i));
      out += `<a class="cms-rl" contenteditable="false" data-href="${escapeHtml(u)}" title="${escapeHtml(pageName(u) || u)}">${escapeHtml(t)}</a>`;
      last = i + m.length;
      return m;
    });
    return out + escapeHtml(String(text).slice(last));
  }
  function richFromHtml(node) {
    let out = '';
    node.childNodes.forEach(n => {
      if (n.nodeType === 3) out += n.nodeValue;
      else if (n.nodeName === 'BR') out += '\n';
      else if (n.nodeName === 'A' && n.dataset.href) out += `[${n.textContent.replace(/[\[\]\n]/g, ' ').trim()}](${n.dataset.href})`;
      else if (/^(DIV|P)$/.test(n.nodeName)) out += (out && !out.endsWith('\n') ? '\n' : '') + richFromHtml(n);
      else out += richFromHtml(n);
    });
    return out;
  }
  function startRichText(el) {
    const path = el.dataset.cms;
    const old = get(path);
    const box = openPop(el, `
      <label class="cms-l">Text</label>
      <div class="cms-in cms-rich" contenteditable="true" spellcheck="true" role="textbox" aria-multiline="true"></div>
      <div class="cms-row cms-rich-tools"><button class="cms-btn" data-x="link" title="Gör den markerade texten till en länk">🔗 Länk</button>
        <span class="cms-hint">Markera text och tryck Länk. Klicka på en länk för att ändra eller ta bort den.</span></div>
      <div class="cms-rich-form" hidden>
        <label class="cms-l">Länken går till</label>
        <select class="cms-in" data-f="page"><option value="">Välj en sida…</option>${linkPages().map(([v, l]) => `<option value="${escapeHtml(v)}">${escapeHtml(l)}</option>`).join('')}<option value="-">En annan webbplats, e-post eller telefon…</option></select>
        <input class="cms-in" data-f="url" type="text" placeholder="https://…, e-postadress eller telefonnummer" hidden>
        <p class="cms-err"></p>
        <div class="cms-row"><button class="cms-btn cms-danger" data-x="unlink" hidden>Ta bort länken</button><span class="cms-grow"></span>
          <button class="cms-btn" data-x="lcancel">Avbryt</button><button class="cms-btn cms-pri" data-x="lok">Klar</button></div>
      </div>
      <p class="cms-hint">Enter ger en ny rad. Ctrl+Enter sparar. Börja en rad med "• " för en punktlista.</p>
      <div class="cms-row"><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Klar</button></div>`, 520);
    const ed = box.querySelector('.cms-rich'), form = box.querySelector('.cms-rich-form'), err = form.querySelector('.cms-err');
    const sel = form.querySelector('[data-f=page]'), url = form.querySelector('[data-f=url]'), unlink = form.querySelector('[data-x=unlink]');
    ed.innerHTML = richToHtml(old);
    ed.focus();
    const value = () => clean(richFromHtml(ed), true);
    const update = () => { set(path, value() || old); rerender(); };
    ed.addEventListener('input', update);
    ed.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); done(true); return; }
      if (e.key === 'Enter') { e.preventDefault(); document.execCommand('insertLineBreak'); }
      if (e.key === 'Escape') { e.preventDefault(); done(false); }
    });
    // Klistra in som vanlig text, så att formatering från Word eller webben inte följer med.
    ed.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain')); });

    let range = null, editingLink = null;
    function openForm(target) {
      form.hidden = false;
      err.textContent = '';
      const isPage = target && linkPages().some(p => p[0] === target);
      sel.value = !target ? '' : isPage ? target : '-';
      url.hidden = sel.value !== '-';
      url.value = isPage ? '' : (target || '').replace(/^mailto:|^tel:/, '');
      unlink.hidden = !editingLink;
      (sel.value === '-' ? url : sel).focus();
    }
    const closeForm = () => { form.hidden = true; range = null; editingLink = null; ed.focus(); };
    sel.onchange = () => { url.hidden = sel.value !== '-'; if (!url.hidden) url.focus(); };
    // mousedown utan standardbeteende: markeringen i texten ligger kvar när man trycker på knappen.
    box.querySelector('[data-x=link]').addEventListener('mousedown', (e) => e.preventDefault());
    box.querySelector('[data-x=link]').onclick = () => {
      const s = getSelection();
      if (!s.rangeCount || s.isCollapsed || !ed.contains(s.anchorNode)) return toast('Markera först texten som ska bli en länk.');
      range = s.getRangeAt(0);
      if (range.toString().includes('\n') || range.cloneContents().querySelector('a, br')) { range = null; return toast('En länk kan bara vara text på en rad, utan andra länkar i.', true); }
      editingLink = null;
      openForm('');
    };
    ed.addEventListener('click', (e) => {
      const a = e.target.closest('a.cms-rl');
      if (!a) return;
      e.preventDefault();
      editingLink = a;
      range = null;
      openForm(a.dataset.href);
    });
    form.querySelector('[data-x=lcancel]').onclick = closeForm;
    unlink.onclick = () => { if (editingLink) editingLink.replaceWith(document.createTextNode(editingLink.textContent)); closeForm(); update(); };
    form.querySelector('[data-x=lok]').onclick = () => {
      let t = sel.value === '-' ? normHref(url.value) : sel.value;
      if (!t) { err.textContent = 'Välj en sida eller skriv en adress.'; return; }
      if (t.startsWith('#/') && !(window.SITE.pages || {})[t.slice(2)] && (session.pages && Object.keys(session.pages).length)) t = t.slice(2);
      if (!validTarget(t)) { err.textContent = 'Adressen ser inte ut som en länk. Skriv t.ex. https://…, en e-postadress eller ett telefonnummer.'; return url.focus(); }
      if (editingLink) { editingLink.dataset.href = t; editingLink.title = pageName(t) || t; }
      else if (range) {
        const a = document.createElement('a');
        a.className = 'cms-rl';
        a.contentEditable = 'false';
        a.dataset.href = t;
        a.title = pageName(t) || t;
        a.textContent = range.toString().trim();
        range.deleteContents();
        range.insertNode(a);
      }
      closeForm();
      update();
    };
    box.querySelector('[data-x=ok]').onclick = () => done(true);
    box.querySelector('[data-x=cancel]').onclick = () => done(false);
    pop.onClose = () => done(true);
    function done(keep) {
      const text = value();
      set(path, old);
      closePop();
      if (keep) commitValue(path, text, false);
      else rerender();
    }
  }

  // ---- Länklistor ----
  // Samma regler som servern (valid_href i lib.php). Hela listan ändras i ett steg så att Ångra fungerar.
  // Mönstren kommer från config.php: 'pages.*.blocks.#.links' → ägaren 'pages.x.blocks.2', listan 'links'.
  let linkPatterns = [];
  const buildLinkPatterns = () => {
    linkPatterns = session.linkLists.map(p => {
      const segs = p.split('.'), key = segs.pop();
      const owner = segs.map(s => s === '*' ? '[^.]+' : s === '#' ? '\\d+' : s.replace(/[.*+?^${}()|[\]\\-]/g, '\\$&')).join('\\.');
      return { key, owner: new RegExp('^' + owner + '$'), label: new RegExp('^(' + owner + ')\\.' + key + '\\.(\\d+)\\.label$') };
    });
  };
  // Är path texten på en länk i en länklista? Returnerar sökvägen till listan och länkens index.
  const linkLabel = (path) => {
    for (const p of linkPatterns) { const m = p.label.exec(path); if (m) return [m[1] + '.' + p.key, +m[2]]; }
    return null;
  };
  // Sökvägen till länklistan för ett data-cms-addlink-element (ägaren).
  const listPathFor = (owner) => { const p = linkPatterns.find(p => p.owner.test(owner)); return p ? owner + '.' + p.key : null; };
  const LINKS_MAX = 8;
  const validHref = (h) => /^(#\/[\w\-/]*|#[\w\-]+|https?:\/\/[^\s"<>]+|mailto:[^\s"<>]+|tel:[\d+\- ]+)$/.test(h);
  function normHref(h) {
    h = h.trim();
    const page = h.replace(/^[\/#]+/, '');
    if (/^www\./i.test(h)) return 'https://' + h;
    if (/^[^\s@\/:]+@[^\s@\/]+\.[a-z]{2,}$/i.test(h)) return 'mailto:' + h;
    if (/^\+?[\d\s-]{6,}$/.test(h)) return 'tel:' + h.replace(/[\s-]/g, '');
    if (page && (window.SITE.pages || {})[page]) return '#/' + page;
    if (/^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(\/\S*)?$/i.test(h)) return 'https://' + h;   // havsviken.se (1.24)
    return h;
  }

  function startLink(anchor, listPath, index) {
    const list = get(listPath) || [];
    const isNew = index >= list.length;
    if (isNew && list.length >= LINKS_MAX) return toast('Max ' + LINKS_MAX + ' länkar per avsnitt.', true);
    const cur = list[index] || { label: '', href: '' };
    const pages = window.SITE.pages || {};
    // Textlänkar visas ovanför filmerna, så pilarna flyttar bara förbi länkar av samma sort.
    const isVideo = (l) => /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))[\w-]{11}/.test(l.href);
    const same = list.map((l, i) => i).filter(i => isVideo(list[i]) === isVideo(cur));
    const pos = same.indexOf(index);
    const prev = same[pos - 1], next = same[pos + 1];
    const box = openPop(anchor, `
      <label class="cms-l">Länktext</label>
      <input class="cms-in" data-f="label" type="text" maxlength="80">
      <label class="cms-l">Adress</label>
      <input class="cms-in" data-f="href" type="text" list="cms-pages" placeholder="https://… eller välj en sida" autocomplete="off">
      <datalist id="cms-pages">${Object.keys(pages).map(k => `<option value="#/${escapeHtml(k)}">${escapeHtml(pages[k].title || k)}</option>`).join('')}</datalist>
      <p class="cms-hint">Webbadress, sida på webbplatsen (#/priser), e-postadress eller telefonnummer. YouTube-länkar visas som film.</p>
      <p class="cms-err"></p>
      <div class="cms-row">
        ${isNew ? '' : `<button class="cms-btn" data-x="up" title="Flytta upp"${prev === undefined ? ' disabled' : ''}>↑</button>
        <button class="cms-btn" data-x="down" title="Flytta ner"${next === undefined ? ' disabled' : ''}>↓</button>
        <button class="cms-btn cms-danger" data-x="del">Ta bort</button>`}
        <span class="cms-grow"></span>
        <button class="cms-btn" data-x="cancel">Avbryt</button>
        <button class="cms-btn cms-pri" data-x="ok">${isNew ? 'Lägg till' : 'Klar'}</button>
      </div>`, 380);
    const [label, href] = ['label', 'href'].map(f => box.querySelector(`[data-f=${f}]`));
    const err = box.querySelector('.cms-err');
    label.value = cur.label;
    href.value = cur.href;
    label.focus();
    label.select();
    const save = (next) => { closePop(); change(listPath, list, next); };
    const ok = () => {
      const l = label.value.replace(/\s+/g, ' ').trim(), h = normHref(href.value);
      if (!l) { err.textContent = 'Skriv en länktext.'; return label.focus(); }
      if (!validHref(h)) { err.textContent = 'Adressen ser inte ut som en länk. Använd t.ex. https://…, #/priser, en e-postadress eller ett telefonnummer.'; return href.focus(); }
      if (l === cur.label && h === cur.href) return closePop();
      const next = list.slice();
      next[index] = { label: l, href: h };
      save(next);
    };
    const move = (to) => { const out = list.slice(); [out[index], out[to]] = [out[to], out[index]]; save(out); };
    box.querySelector('[data-x=ok]').onclick = ok;
    box.querySelector('[data-x=cancel]').onclick = closePop;
    if (!isNew) {
      box.querySelector('[data-x=up]').onclick = () => move(prev);
      box.querySelector('[data-x=down]').onclick = () => move(next);
      box.querySelector('[data-x=del]').onclick = () => { save(list.filter((_, i) => i !== index)); toast('Länken är borttagen. Ångra om det var fel.'); };
    }
    box.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); ok(); }
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closePop(); }
    });
    pop.onClose = closePop;
  }

  // ---- Bilder ----
  // Rutan när man klickar på en bild: välj bland bilderna på webbplatsen (biblioteket) eller ladda upp en ny.
  // Bildbeskrivningen hör till bilden: den som skrivs här sparas också för bilden (image_alt) och fylls i
  // nästa gång bilden väljs någon annanstans. Se PLAN-bilder.md.
  function startImage(el, focusAlt) {
    const path = el.dataset.cmsImg;
    const altPath = el.dataset.cmsAlt;
    const hasAlt = altPath && typeof get(altPath) === 'string';
    const box = openPop(el, `
      <div class="cms-thumb"><img alt=""></div>
      <div class="cms-row cms-row-2"><button class="cms-btn cms-pri" data-x="lib">Välj bild…</button><button class="cms-btn" data-x="pick">Ladda upp ny…</button></div>
      <input type="file" accept="image/jpeg,image/png,image/webp" hidden>
      <p class="cms-hint">Välj bland bilderna som redan finns på webbplatsen, eller ladda upp en ny (JPG, PNG eller WebP; stora bilder skalas ner).</p>
      ${hasAlt ? '<label class="cms-l">Bildbeskrivning (för skärmläsare och Google)</label><input class="cms-in" type="text">' : ''}
      <div class="cms-row"><button class="cms-btn" data-x="close">Klar</button></div>`);
    const img = box.querySelector('.cms-thumb img');
    img.src = url(get(path));
    const alt = box.querySelector('input[type=text]');
    if (alt) alt.value = get(altPath);
    const saveAlt = () => {
      if (!alt) return;
      const v = alt.value.trim();
      if (v && v !== get(altPath)) { change(altPath, get(altPath), v); rememberAlt(get(path), v); }
    };
    const done = () => { closePop(); saveAlt(); };
    // En ny bild är vald: byt, och använd bildens egen beskrivning om den har en (den gamla beskrev den gamla bilden).
    const use = (src, imgAlt) => {
      together(() => {
        change(path, get(path), src);
        if (hasAlt && imgAlt) change(altPath, get(altPath), imgAlt);
      });
      toast(hasAlt && !imgAlt ? 'Bilden är bytt. Skriv en bildbeskrivning för den nya bilden.' : 'Bilden är bytt');
      startImage(el, hasAlt && !imgAlt);
    };
    box.querySelector('[data-x=lib]').onclick = () => {
      done();
      openLibrary({ current: get(path), onPick: (it) => use(it.p, it.alt) });
    };
    const file = box.querySelector('input[type=file]');
    const pick = box.querySelector('[data-x=pick]');
    pick.onclick = () => file.click();
    file.onchange = async () => {
      if (!file.files[0]) return;
      const fd = new FormData();
      fd.append('file', file.files[0]);
      pick.disabled = true;
      pick.textContent = 'Laddar upp…';
      try {
        const d = await api('upload', null, fd);
        libCache = null;
        saveAlt();
        use(d.path, '');
      } catch (e) {
        toast(e.message, true);
        pick.disabled = false;
        pick.textContent = 'Ladda upp ny…';
        file.value = '';
      }
    };
    box.querySelector('[data-x=close]').onclick = done;
    pop.onClose = done;
    if (alt && focusAlt) { alt.focus(); alt.select(); }
  }

  // ---- Bildbiblioteket: alla bilder på webbplatsen ----
  let libCache = null;
  const loadLibrary = () => (libCache ||= api('images').then(d => d.items).catch(e => { libCache = null; throw e; }));
  const plainPath = (p) => String(p || '').replace(/^\/+/, '');
  function rememberAlt(src, v) {
    const p = plainPath(src);
    if (!p || /^(https?:|data:)/.test(p)) return;
    api('image_alt', { path: p, alt: v }).catch(() => {});
    if (libCache) libCache.then(items => { const it = items.find(i => i.p === p); if (it) it.alt = v; }).catch(() => {});
  }

  function openLibrary({ current, onPick, onClose }) {
    closePop();
    const cur = plainPath(current);
    const back = document.createElement('div');
    back.className = 'cms-modal-back';
    back.innerHTML = `
      <div class="cms-modal cms-lib" role="dialog" aria-modal="true" aria-labelledby="cms-lib-h">
        <div class="cms-modal-head"><strong id="cms-lib-h">Välj bild</strong><button class="cms-btn cms-ghost" data-x="close" aria-label="Stäng">✕</button></div>
        <div class="cms-lib-tools">
          <input class="cms-in" type="search" placeholder="Sök på namn, beskrivning eller sida" aria-label="Sök bland bilderna">
          <select class="cms-in" aria-label="Mapp"><option value="">Alla mappar</option></select>
          <label class="cms-lib-check"><input type="checkbox"> Bara bilder som inte används</label>
          <button class="cms-btn" data-x="upload">Ladda upp ny…</button>
          <input type="file" accept="image/jpeg,image/png,image/webp" hidden>
        </div>
        <div class="cms-lib-main">
          <div class="cms-lib-grid" role="listbox" aria-label="Bilder"><p class="cms-hint">Hämtar bilderna…</p></div>
          <aside class="cms-lib-info" aria-live="polite"><p class="cms-hint">Klicka på en bild för att se den större och var den används. Dubbelklicka för att använda den direkt.</p></aside>
        </div>
        <div class="cms-lib-foot"><span class="cms-lib-count"></span><button class="cms-btn" data-x="close">Avbryt</button><button class="cms-btn cms-pri" data-x="use" disabled>Använd bilden</button></div>
      </div>`;
    document.body.appendChild(back);
    const $ = (s) => back.querySelector(s);
    const grid = $('.cms-lib-grid'), info = $('.cms-lib-info'), q = $('input[type=search]'), folder = $('select'), unused = $('input[type=checkbox]');
    const useBtn = $('[data-x=use]');
    let items = [], sel = null;
    const close = () => { back.remove(); if (pop && pop.box === back) pop = null; if (onClose) onClose(); };
    pop = { box: back, onClose: close };
    const dir = (p) => p.includes('/') ? p.slice(0, p.lastIndexOf('/')) : '';
    const name = (p) => p.slice(p.lastIndexOf('/') + 1);
    const thumb = (it) => API + '?action=thumb&p=' + encodeURIComponent(it.p) + '&t=' + it.t;
    const usedText = (it) => it.used.length ? 'Används på ' + it.used.map(u => u.label).join(', ') : 'Används inte';
    const hay = (it) => (it.p + ' ' + it.alt + ' ' + it.used.map(u => u.label).join(' ')).toLowerCase();

    function render() {
      const words = q.value.toLowerCase().split(/\s+/).filter(Boolean);
      const shown = items.filter(it => (!folder.value || dir(it.p) === folder.value) && (!unused.checked || !it.used.length)
        && words.every(w => hay(it).includes(w)));
      $('.cms-lib-count').textContent = shown.length === items.length ? `${items.length} bilder` : `${shown.length} av ${items.length} bilder`;
      grid.innerHTML = shown.length ? shown.map(it => `
        <button type="button" class="cms-lib-tile${it.p === cur ? ' cms-lib-cur' : ''}" role="option" aria-selected="${sel && sel.p === it.p}" data-p="${escapeHtml(it.p)}" title="${escapeHtml(name(it.p) + (it.alt ? ' – ' + it.alt : ''))}">
          <img src="${escapeHtml(thumb(it))}" alt="" loading="lazy" decoding="async">
          <span>${escapeHtml(name(it.p))}</span>${it.used.length ? '' : '<i>Används inte</i>'}${it.p === cur ? '<b>Nu</b>' : ''}
        </button>`).join('') : '<p class="cms-hint">Inga bilder matchar.</p>';
    }
    function select(it) {
      sel = it;
      useBtn.disabled = !it || it.p === cur;
      grid.querySelectorAll('.cms-lib-tile').forEach(b => b.setAttribute('aria-selected', String(!!it && b.dataset.p === it.p)));
      if (!it) return;
      info.innerHTML = `
        <div class="cms-lib-big"><img src="${escapeHtml(url(it.p))}" alt=""></div>
        <p class="cms-lib-name">${escapeHtml(name(it.p))}</p>
        <p class="cms-hint">${escapeHtml(dir(it.p))}<br>${it.w && it.h ? `${it.w} × ${it.h} px · ` : ''}${it.kb} kB</p>
        <p>${it.alt ? escapeHtml(it.alt) : '<span class="cms-hint">Ingen bildbeskrivning än.</span>'}</p>
        <p class="cms-hint">${escapeHtml(it.used.length ? 'Används på: ' + it.used.map(u => u.label + (u.n > 1 ? ` (${u.n})` : '')).join(', ') : 'Används inte på webbplatsen.')}</p>`;
    }
    const pickIt = (it) => { if (!it || it.p === cur) return; close(); onPick(it); };

    loadLibrary().then(list => {
      items = list;
      const dirs = [...new Set(items.map(it => dir(it.p)))].sort((a, b) => a.localeCompare(b, 'sv'));
      folder.innerHTML += dirs.map(d => `<option value="${escapeHtml(d)}">${escapeHtml(d)} (${items.filter(it => dir(it.p) === d).length})</option>`).join('');
      // Börja i mappen där den nuvarande bilden ligger, om det finns fler bilder där.
      if (cur && dirs.includes(dir(cur)) && items.filter(it => dir(it.p) === dir(cur)).length > 1) folder.value = dir(cur);
      render();
      const now = items.find(it => it.p === cur);
      if (now) { select(now); grid.querySelector('.cms-lib-cur')?.scrollIntoView({ block: 'nearest' }); }
      q.focus();
    }).catch(e => { grid.innerHTML = `<p class="cms-err">${escapeHtml(e.message)}</p>`; });

    q.addEventListener('input', render);
    folder.addEventListener('change', render);
    unused.addEventListener('change', render);
    grid.addEventListener('click', (e) => { const b = e.target.closest('.cms-lib-tile'); if (b) select(items.find(it => it.p === b.dataset.p)); });
    grid.addEventListener('dblclick', (e) => { const b = e.target.closest('.cms-lib-tile'); if (b) pickIt(items.find(it => it.p === b.dataset.p)); });
    grid.addEventListener('keydown', (e) => { if (e.key === 'Enter' && sel && e.target.closest('.cms-lib-tile')) { e.preventDefault(); pickIt(sel); } });
    useBtn.onclick = () => pickIt(sel);
    back.addEventListener('click', (e) => { if (e.target === back || e.target.closest('[data-x=close]')) close(); });
    back.addEventListener('keydown', (e) => { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); } });
    const file = $('input[type=file]'), up = $('[data-x=upload]');
    up.onclick = () => file.click();
    file.onchange = async () => {
      if (!file.files[0]) return;
      const fd = new FormData();
      fd.append('file', file.files[0]);
      up.disabled = true; up.textContent = 'Laddar upp…';
      try {
        const d = await api('upload', null, fd);
        libCache = null;
        items = await loadLibrary();
        folder.value = ''; q.value = ''; unused.checked = false;
        render();
        const it = items.find(i => i.p === plainPath(d.path));
        if (it) { select(it); grid.querySelector(`[data-p="${CSS.escape(it.p)}"]`)?.scrollIntoView({ block: 'nearest' }); }
        toast('Bilden är uppladdad. Tryck på Använd bilden.');
      } catch (e) { toast(e.message, true); }
      finally { up.disabled = false; up.textContent = 'Ladda upp ny…'; file.value = ''; }
    };
  }

  // ---- Gallerier (bildlistor) ----
  // 'image_lists' i config.php, t.ex. 'pages.*.gallery'. Webbplatsen märker galleriet med data-cms-gallery="<sökväg>";
  // där visas knappen "Ändra bilderna". Rutan: dra eller flytta med pilarna, ta bort, skriv bildbeskrivningar, lägg
  // till från webbplatsen eller ladda upp flera nya (också genom att dra in filer). Klar = en ändring (Ångra fungerar).
  // Sidor som ritas av servern visar det nya galleriet först efter publicering, så det står i knappen och i toasten.
  const IMAGE_LIST_MAX = 100;
  let galleryPatterns = [];
  const buildGalleryPatterns = () => {
    galleryPatterns = (session.imageLists || []).map(p => new RegExp('^' + p.split('.')
      .map(s => s === '*' ? '[^.]+' : s === '#' ? '\\d+' : s.replace(/[.*+?^${}()|[\]\\-]/g, '\\$&')).join('\\.') + '$'));
  };
  const isGallery = (path) => !!path && galleryPatterns.some(re => re.test(path));
  const changedGalleries = new Set();

  function galleryButtons() {
    document.querySelectorAll('[data-cms-gallery]').forEach(el => {
      const path = el.dataset.cmsGallery;
      if (!isGallery(path)) return;
      let b = el.querySelector(':scope > .cms-gallery-btn');
      if (!b) {
        if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
        b = document.createElement('button');
        b.type = 'button';
        b.className = 'cms-gallery-btn';
        b.dataset.cmsGalleryBtn = path;
        el.prepend(b);
      }
      const n = (get(path) || []).length;
      b.textContent = (n ? `Ändra bilderna (${n})` : 'Lägg till bilder') + (changedGalleries.has(path) ? ' · syns efter publicering' : '');
    });
  }

  function openGallery(path) {
    closePop();
    const old = Array.isArray(get(path)) ? get(path) : [];
    let list = old.map(b => ({ image: String(b.image || ''), imageAlt: String(b.imageAlt || '') }));
    const back = document.createElement('div');
    back.className = 'cms-modal-back';
    back.innerHTML = `
      <div class="cms-modal cms-lib cms-gal" role="dialog" aria-modal="true" aria-labelledby="cms-gal-h">
        <div class="cms-modal-head"><strong id="cms-gal-h">Bilderna i galleriet</strong><button class="cms-btn cms-ghost" data-x="cancel" aria-label="Stäng">✕</button></div>
        <div class="cms-lib-tools">
          <button class="cms-btn cms-pri" data-x="upload">Ladda upp bilder…</button>
          <button class="cms-btn" data-x="lib">Välj från webbplatsen…</button>
          <input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>
          <span class="cms-hint">Dra bilderna för att ändra ordningen, eller dra in bilder från datorn. Den första bilden visas först.</span>
        </div>
        <div class="cms-gal-grid" role="list"></div>
        <div class="cms-lib-foot"><span class="cms-lib-count"></span><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Klar</button></div>
      </div>`;
    document.body.appendChild(back);
    const $ = (s) => back.querySelector(s);
    const grid = $('.cms-gal-grid'), file = $('input[type=file]'), up = $('[data-x=upload]');
    const thumb = (p) => API + '?action=thumb&p=' + encodeURIComponent(plainPath(p));
    const name = (p) => p.slice(p.lastIndexOf('/') + 1);
    let busy = false, dragFrom = null;

    const count = () => {
      const missing = list.filter(b => !b.imageAlt.trim()).length;
      $('.cms-lib-count').textContent = `${list.length} ${list.length === 1 ? 'bild' : 'bilder'}` + (missing ? ` · ${missing} utan bildbeskrivning` : '');
    };
    function render(focusIdx) {
      count();
      grid.innerHTML = list.length ? list.map((b, i) => `
        <div class="cms-gal-item" role="listitem" data-i="${i}">
          <div class="cms-gal-img" draggable="true" title="Dra för att flytta"><img src="${escapeHtml(thumb(b.image))}" alt="" loading="lazy" decoding="async"><span>${i + 1}</span></div>
          <input class="cms-in${b.imageAlt.trim() ? '' : ' cms-gal-tom'}" type="text" maxlength="300" value="${escapeHtml(b.imageAlt)}" placeholder="Bildbeskrivning" aria-label="Bildbeskrivning för bild ${i + 1} (${escapeHtml(name(b.image))})" title="${escapeHtml(name(b.image))}">
          <div class="cms-row">
            <button class="cms-btn" data-x="left" title="Flytta fram"${i === 0 ? ' disabled' : ''}>←</button>
            <button class="cms-btn" data-x="right" title="Flytta bak"${i === list.length - 1 ? ' disabled' : ''}>→</button>
            <span class="cms-grow"></span>
            <button class="cms-btn cms-danger" data-x="del" title="Ta bort ur galleriet (bilden finns kvar på webbplatsen)">Ta bort</button>
          </div>
        </div>`).join('') : '<p class="cms-hint">Galleriet är tomt. Ladda upp bilder eller välj bland bilderna på webbplatsen.</p>';
      if (focusIdx !== undefined) grid.querySelector(`[data-i="${focusIdx}"] input`)?.focus();
    }
    const add = (items) => {
      const have = new Set(list.map(b => b.image));
      const fresh = items.filter(it => !have.has(it.image));
      const room = IMAGE_LIST_MAX - list.length;
      if (fresh.length > room) toast(`Max ${IMAGE_LIST_MAX} bilder i ett galleri.`, true);
      list = list.concat(fresh.slice(0, Math.max(0, room)));
      if (fresh.length < items.length) toast('Bilden finns redan i galleriet.');
      render();
      grid.lastElementChild?.scrollIntoView({ block: 'nearest' });
    };
    const move = (from, to) => { if (to < 0 || to >= list.length || from === to) return; const [b] = list.splice(from, 1); list.splice(to, 0, b); render(); };

    async function uploadFiles(files) {
      files = [...files].filter(f => /^image\/(jpeg|png|webp)$/.test(f.type));
      if (!files.length) return toast('Endast JPG, PNG och WebP stöds.', true);
      if (busy) return;
      busy = true; up.disabled = true;
      const done = [];
      try {
        for (let i = 0; i < files.length; i++) {
          up.textContent = `Laddar upp ${i + 1} av ${files.length}…`;
          const fd = new FormData();
          fd.append('file', files[i]);
          try { const d = await api('upload', null, fd); done.push({ image: plainPath(d.path), imageAlt: '' }); }
          catch (e) { toast(`${files[i].name}: ${e.message}`, true); }
        }
      } finally {
        busy = false; up.disabled = false; up.textContent = 'Ladda upp bilder…'; file.value = '';
        libCache = null;
      }
      if (done.length) { add(done); toast(done.length === 1 ? 'Bilden är uppladdad. Skriv en bildbeskrivning.' : `${done.length} bilder är uppladdade. Skriv en bildbeskrivning till var och en.`); }
    }

    const close = () => back.remove();
    const cancel = () => {
      if (JSON.stringify(list) !== JSON.stringify(old.map(b => ({ image: String(b.image || ''), imageAlt: String(b.imageAlt || '') })))
        && !confirm('Vill du stänga utan att spara ändringarna i galleriet?')) return;
      close();
    };
    const ok = () => {
      if (busy) return toast('Vänta tills uppladdningen är klar.', true);
      const next = list.map(b => ({ image: b.image, imageAlt: b.imageAlt.replace(/\s+/g, ' ').trim() }));
      close();
      if (JSON.stringify(next) === JSON.stringify(old)) return;
      const before = new Map(old.map(b => [b.image, b.imageAlt]));
      next.forEach(b => { if (b.imageAlt && b.imageAlt !== before.get(b.image)) rememberAlt(b.image, b.imageAlt); });
      changedGalleries.add(path);
      change(path, old, next);
      galleryButtons();
      toast('Galleriet är ändrat. Det syns på sidan när du har publicerat.');
    };

    grid.addEventListener('input', (e) => {
      const it = e.target.closest('.cms-gal-item');
      if (!it) return;
      list[+it.dataset.i].imageAlt = e.target.value;
      e.target.classList.toggle('cms-gal-tom', !e.target.value.trim());
      count();
    });
    grid.addEventListener('click', (e) => {
      const b = e.target.closest('button[data-x]'), it = e.target.closest('.cms-gal-item');
      if (!b || !it) return;
      const i = +it.dataset.i;
      if (b.dataset.x === 'left') move(i, i - 1);
      if (b.dataset.x === 'right') move(i, i + 1);
      if (b.dataset.x === 'del') { list.splice(i, 1); render(); }
    });
    // Dra och släpp: en bild i galleriet flyttas, filer från datorn laddas upp.
    grid.addEventListener('dragstart', (e) => {
      const it = e.target.closest('.cms-gal-item');
      if (!it || !e.target.closest('.cms-gal-img')) return;
      dragFrom = +it.dataset.i;
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', String(dragFrom));
      it.classList.add('cms-gal-drag');
    });
    grid.addEventListener('dragend', () => { dragFrom = null; grid.querySelectorAll('.cms-gal-drag, .cms-gal-over').forEach(x => x.classList.remove('cms-gal-drag', 'cms-gal-over')); });
    back.addEventListener('dragover', (e) => {
      e.preventDefault();
      const it = e.target.closest('.cms-gal-item');
      grid.querySelectorAll('.cms-gal-over').forEach(x => { if (x !== it) x.classList.remove('cms-gal-over'); });
      if (it && dragFrom !== null) it.classList.add('cms-gal-over');
      back.querySelector('.cms-gal').classList.toggle('cms-gal-filer', dragFrom === null);
    });
    back.addEventListener('dragleave', (e) => { if (e.target === back) back.querySelector('.cms-gal').classList.remove('cms-gal-filer'); });
    back.addEventListener('drop', (e) => {
      e.preventDefault();
      back.querySelector('.cms-gal').classList.remove('cms-gal-filer');
      if (dragFrom === null) { if (e.dataTransfer.files.length) uploadFiles(e.dataTransfer.files); return; }
      const it = e.target.closest('.cms-gal-item');
      const to = it ? +it.dataset.i : list.length - 1;
      const from = dragFrom;
      dragFrom = null;
      move(from, to);
    });

    up.onclick = () => file.click();
    file.onchange = () => uploadFiles(file.files);
    $('[data-x=lib]').onclick = () => {
      back.hidden = true;
      openLibrary({ current: '', onPick: (it) => add([{ image: it.p, imageAlt: it.alt || '' }]), onClose: () => { back.hidden = false; } });
    };
    back.querySelectorAll('[data-x=cancel]').forEach(b => b.onclick = cancel);
    $('[data-x=ok]').onclick = ok;
    back.addEventListener('click', (e) => { if (e.target === back) cancel(); });
    back.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cancel(); }
      if (e.key === 'Enter' && e.target.matches('.cms-gal-item input')) { e.preventDefault(); ok(); }
    });
    render();
    up.focus();
  }

  // ---- Så syns sidan på Google ----
  // <title data-cms="…"> och <meta name="description" data-cms="…"> i <head> syns inte på sidan, så de ändras
  // i en ruta från verktygsraden (knappen Google) med en förhandsvisning av sökträffen. Lägger sidan till något
  // runt titeln (t.ex. " – Företaget") anges det med data-cms-template="{} – Företaget".
  const headField = (sel) => { const el = document.head.querySelector(sel); return el && isText(el.dataset.cms) ? el : null; };
  const seoFields = () => ({ title: headField('title[data-cms]'), desc: headField('meta[name="description"][data-cms]') });
  const fullTitle = (el, v) => (el.dataset.cmsTemplate || '{}').replace('{}', v);

  function startSeo(anchor) {
    const { title, desc } = seoFields();
    if (!title && !desc) return;
    let url;
    try { url = new URL(location.pathname, session.siteUrl || location.origin); } catch (e) { url = new URL(location.href); }
    const onPage = title && [...document.body.querySelectorAll('[data-cms]')].some(e => e.dataset.cms === title.dataset.cms);
    const box = openPop(anchor, `
      <label class="cms-l">Så syns sidan på Google</label>
      <div class="cms-serp">
        <div class="cms-serp-url">${escapeHtml(url.host + url.pathname.replace(/\/index\.(php|html?)$/, '/').replace(/\/$/, ''))}</div>
        <div class="cms-serp-title"></div>
        <div class="cms-serp-desc"></div>
      </div>
      ${title ? '<label class="cms-l">Titel <span class="cms-n" data-n="title"></span></label><input class="cms-in" data-f="title" type="text">' : ''}
      ${title && onPage ? '<p class="cms-hint">Titeln är också rubriken på sidan och ändras på båda ställena.</p>' : ''}
      ${desc ? '<label class="cms-l">Beskrivning <span class="cms-n" data-n="desc"></span></label><textarea class="cms-in" data-f="desc" rows="4"></textarea>' : ''}
      <p class="cms-hint">Titeln blir bäst med högst 60 tecken och beskrivningen med 120–160. Google visar ibland en annan text från sidan i stället.</p>
      <div class="cms-row"><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Klar</button></div>`, 480);
    const fields = { title, desc };
    const inputs = {}, olds = {};
    for (const k of ['title', 'desc']) {
      if (!fields[k]) continue;
      inputs[k] = box.querySelector(`[data-f=${k}]`);
      olds[k] = String(get(fields[k].dataset.cms));
      inputs[k].value = olds[k];
    }
    const preview = () => {
      const t = title ? fullTitle(title, clean(inputs.title.value) || olds.title) : document.title;
      const d = desc ? clean(inputs.desc.value) : '';
      box.querySelector('.cms-serp-title').textContent = t;
      box.querySelector('.cms-serp-desc').textContent = d;
      const count = (k, n, lo, hi) => {
        const el = box.querySelector(`[data-n=${k}]`);
        if (!el) return;
        el.textContent = n + ' tecken';
        el.classList.toggle('cms-warn', n < lo || n > hi);
      };
      count('title', t.length, 1, 60);
      if (desc) count('desc', d.length, 120, 160);
    };
    Object.values(inputs).forEach(i => i.addEventListener('input', preview));
    preview();
    (inputs.desc || inputs.title).focus();
    const done = (keep) => {
      closePop();
      if (!keep) return;
      for (const k of Object.keys(inputs)) {
        const v = clean(inputs[k].value);
        if (!v) { toast((k === 'title' ? 'Titeln' : 'Beskrivningen') + ' kan inte vara tom – den ändrades inte.', true); continue; }
        change(fields[k].dataset.cms, get(fields[k].dataset.cms), v);
      }
    };
    box.querySelector('[data-x=ok]').onclick = () => done(true);
    box.querySelector('[data-x=cancel]').onclick = () => done(false);
    box.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); done(true); }
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); done(false); }
    });
    pop.onClose = () => done(true);
  }

  // ---- Nytt i CMS:et ----
  // Nyheterna kommer från cms/site/nytt.json (via session). Har användaren inte sett den senaste versionen visar knappen
  // "Nytt i version X" med en prick, och den första nyheten som verktygstips. Rutan markerar den som sedd.
  const plain = (html) => { const d = document.createElement('div'); d.innerHTML = html; return d.textContent.replace(/\s+/g, ' ').trim(); };
  function updateNews() {
    const btn = bar && bar.querySelector('[data-x=news]');
    const n = session.news;
    if (!btn || !n || !n.items || !n.items.length) return;
    const latest = n.items[0];
    const fresh = n.seen !== latest.version;
    btn.hidden = false;
    btn.classList.toggle('cms-news-fresh', fresh);
    btn.textContent = fresh ? 'Nytt i version ' + latest.version : 'Nytt';
    btn.title = fresh ? plain(latest.items[0] || '') : 'Vad är nytt i CMS:et';
  }

  function showNews() {
    const n = session.news;
    if (!n || !n.items.length) return;
    closePop();
    const back = document.createElement('div');
    back.className = 'cms-modal-back';
    back.innerHTML = `
      <div class="cms-modal" role="dialog" aria-modal="true" aria-labelledby="cms-news-h">
        <div class="cms-modal-head"><strong id="cms-news-h">Nytt i CMS:et</strong><button class="cms-btn cms-ghost" data-x="close" aria-label="Stäng">✕</button></div>
        <div class="cms-modal-body">${n.items.map((e, i) => `
          <section class="cms-news-v${i === 0 && n.seen !== e.version ? ' cms-news-latest' : ''}">
            <h3>Version ${escapeHtml(e.version)}${e.date ? ' · ' + escapeHtml(e.date) : ''}</h3>
            ${e.intro ? `<p>${e.intro}</p>` : ''}
            <ul>${e.items.map(x => `<li>${x}</li>`).join('')}</ul>
          </section>`).join('')}
        </div>
      </div>`;
    // Länkar till avsnitt på hjälpsidan (#angra) öppnar hjälpsidan i en ny flik, andra länkar också i en ny flik.
    back.querySelectorAll('.cms-modal-body a[href]').forEach(a => {
      const h = a.getAttribute('href');
      if (h.startsWith('#')) a.href = url(session.help) + h;
      a.target = '_blank';
      a.rel = 'noopener';
    });
    document.body.appendChild(back);
    const close = () => { back.remove(); if (pop && pop.box === back) pop = null; };
    back.addEventListener('click', (e) => { if (e.target === back || e.target.closest('[data-x=close]')) close(); });
    pop = { box: back, onClose: close };
    back.querySelector('[data-x=close]').focus();
    const latest = n.items[0].version;
    if (n.seen !== latest) {
      n.seen = latest;
      updateNews();
      api('news_seen', {}).catch(() => {});
    }
  }

  // ---- Popover-ram ----
  function openPop(anchor, html, width = 340) {
    closePop();
    const box = document.createElement('div');
    box.className = 'cms-pop';
    box.innerHTML = html;
    document.body.appendChild(box);
    const r = anchor.getBoundingClientRect();
    const w = Math.min(width, innerWidth - 32);
    box.style.width = w + 'px';
    box.style.left = Math.max(16, Math.min(r.left, innerWidth - w - 16)) + 'px';
    // Förankra mot den sida som har mest plats, så att innehåll som fylls i senare växer inåt på skärmen.
    // Får rutan inte plats ovanför eller under (t.ex. en stor bild på en låg skärm) läggs den mitt på skärmen,
    // över det man klickade på, i stället för att bli liten och behöva rullas.
    // Nederkanten är verktygsraden (på mobilen är den hög), om ytan ovanför den räcker till.
    const barTop = bar ? bar.getBoundingClientRect().top - 12 : innerHeight - 16;
    const bottom = barTop - 16 >= 300 ? barTop : innerHeight - 16;
    const spaceBelow = bottom - r.bottom, spaceAbove = r.top - 16;
    const need = Math.min(420, bottom - 16);
    if (Math.max(spaceBelow, spaceAbove) - 8 < need) {
      box.style.left = Math.round((innerWidth - w) / 2) + 'px';
      box.style.maxHeight = (bottom - 16) + 'px';
      box.style.top = Math.round(16 + Math.max(0, (bottom - 16 - box.offsetHeight) / 2)) + 'px';
    } else if (spaceBelow >= need || spaceBelow >= spaceAbove) {
      box.style.top = (r.bottom + 8) + 'px';
      box.style.maxHeight = (spaceBelow - 8) + 'px';
    } else {
      box.style.bottom = (innerHeight - r.top + 8) + 'px';
      box.style.maxHeight = (spaceAbove - 8) + 'px';
    }
    pop = { box, onClose: null };
    return box;
  }
  function moduleInfo(el) {
    const name = el.dataset.cmsModule;
    const m = (session.menu || []).find(x => x.href === 'cms/page.php?m=' + name);
    const label = m ? m.label : name;
    const text = el.dataset.cmsModuleText || `Det här ändras inte på sidan, utan under ${label} i CMS:et (menyn Mer). Då blir det rätt överallt där det visas på webbplatsen.`;
    const box = openPop(el, `<strong>${escapeHtml(label)}</strong><p class="cms-hint" style="font-size:14px;color:#374151">${escapeHtml(text)}</p>
      <div class="cms-row"><button class="cms-btn" data-x="cancel">Stäng</button>${m ? `<a class="cms-btn cms-pri" href="${escapeHtml(url(m.href))}">Öppna ${escapeHtml(label)}</a>` : ''}</div>`);
    box.querySelector('[data-x=cancel]').onclick = closePop;
    box.querySelector('a.cms-pri')?.focus();
  }
  function closePop() {
    if (!pop) return;
    pop.box.remove();
    pop = null;
  }

  // Andra sidor på samma webbplats öppnas i redigeringsläget, så att man kan fortsätta ändra där.
  function followLink(a) {
    const url = new URL(a.getAttribute('href'), location.href);
    if (url.origin === location.origin && !/[?&]edit\b/.test(url.search) && /(\/|\.php|\.html?)$/.test(url.pathname))
      url.search += (url.search ? '&' : '?') + 'edit';
    if (a.target === '_blank') open(url.href, '_blank', 'noopener');
    else location.href = url.href;
  }

  // ---- Klick på sidan ----
  function onClick(e) {
    if (e.target.closest('.cms-bar, .cms-pop, .cms-toast, .cms-modal-back')) return;
    if (pop) { const p = pop; p.onClose ? p.onClose() : closePop(); e.preventDefault(); e.stopPropagation(); return; }
    if (editing && editing.span.contains(e.target)) { e.preventDefault(); e.stopPropagation(); return; }
    if (e.altKey) {
      // Alt+klick följer länken. Webbläsaren skulle annars ladda ner sidan (Alt+klick = spara länk).
      const a = e.target.closest('a[href]');
      if (a) { e.preventDefault(); e.stopPropagation(); followLink(a); }
      return;
    }
    // Ett område som en modul äger (data-cms-module="oppettider"), t.ex. öppettiderna: texterna ändras inte här utan på
    // modulens sida, så att de blir rätt överallt. Klick visar var (1.23).
    const mod = e.target.closest('[data-cms-module]');
    if (mod) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      moduleInfo(mod);
      return;
    }
    const gal = e.target.closest('[data-cms-gallery-btn]');
    if (gal) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      openGallery(gal.dataset.cmsGalleryBtn);
      return;
    }
    const add = e.target.closest('[data-cms-addlink]');
    const addList = add && listPathFor(add.dataset.cmsAddlink);
    if (addList) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      startLink(add, addList, (get(addList) || []).length);
      return;
    }
    const txt = e.target.closest('[data-cms]');
    const link = txt && linkLabel(txt.dataset.cms);
    if (link) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      startLink(txt, link[0], link[1]);
      return;
    }
    if (txt && isText(txt.dataset.cms)) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      const multi = 'cmsMultiline' in txt.dataset;
      if ('cmsLinks' in txt.dataset) startRichText(txt);
      else if (multi || txt.closest('button')) startPopoverText(txt, multi);
      else startInline(txt, e);
      return;
    }
    const img = e.target.closest('[data-cms-img]');
    if (img && isImage(img.dataset.cmsImg)) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      startImage(img);
      return;
    }
    const a = e.target.closest('a[href]');
    if (a && !a.getAttribute('href').startsWith('#')) {
      e.preventDefault();
      toast('Länkar som lämnar sidan är avstängda medan du redigerar. Håll Alt och klicka för att öppna ändå.');
    }
  }

  // ---- Verktygsfält ----
  let bar;
  function buildBar() {
    bar = document.createElement('div');
    bar.className = 'cms-bar';
    bar.innerHTML = `
      <span class="cms-dot"></span><strong>Redigeringsläge</strong>
      <select class="cms-sel" aria-label="Gå till sida"></select>
      <button type="button" class="cms-count" title="Visa ändringarna som inte är publicerade"></button>
      <button class="cms-btn" data-x="undo" title="Ångra (Ctrl+Z)">Ångra</button>
      <button class="cms-btn" data-x="history">Historik</button>
      <button class="cms-btn" data-x="seo" title="Så syns sidan på Google – ändra titel och beskrivning">Google</button>
      <button class="cms-btn cms-pri" data-x="publish">Publicera</button>
      <button class="cms-btn cms-ghost" data-x="exit">Avsluta</button>
      <button class="cms-btn cms-ghost" data-x="logout" title="Inloggad som ${escapeHtml(user)}">Logga ut</button>
      <button class="cms-news" data-x="news" hidden></button>
      <a class="cms-help-link" href="${escapeHtml(url(session.help))}" target="_blank" rel="noopener">Hjälp</a>
      <span class="cms-help">Klicka på en text, bild eller länk för att ändra den. Alt+klick följer länkar och knappar.</span>`;
    document.body.appendChild(bar);

    const sel = bar.querySelector('select');
    const files = Object.keys(session.pages || {});
    if (files.length) {
      // Webbplats med flera sidfiler ('pages' i config.php): byt fil och stanna i redigeringsläget.
      sel.innerHTML = '<optgroup label="Sidor">' + files
        .map(f => `<option value="${escapeHtml(f)}">${escapeHtml(session.pages[f])}</option>`).join('') + '</optgroup>' +
        (session.menu.length ? '<optgroup label="Mer">' + session.menu
          .map(m => `<option value="${escapeHtml(m.href)}">${escapeHtml(m.label)}</option>`).join('') + '</optgroup>' : '');
      const cur = files.includes(thisFile()) ? thisFile() : (thisFile() === '' ? files[0] : null);
      if (cur) sel.value = cur;
      else sel.selectedIndex = -1;
      sel.onchange = () => {
        const v = sel.value;
        if (cur) sel.value = cur;
        location.href = url(v.startsWith('cms/') ? v : v + '?edit');
      };
    } else {
    const pages = window.SITE.pages || {};
    // Sidorna på webbplatsen (window.SITE.pages, adresser #/<nyckel>), plus "Mer": modulernas sidor,
    // som öppnas i stället för att byta sida (värde börjar med "cms/").
    sel.innerHTML = '<optgroup label="Sidor"><option value="hem">Startsida</option>' + Object.keys(pages)
      .map(k => `<option value="${escapeHtml(k)}">${escapeHtml(pages[k].title || k)}</option>`).join('') + '</optgroup>' +
      (session.menu.length ? '<optgroup label="Mer">' + session.menu
        .map(m => `<option value="${escapeHtml(m.href)}">${escapeHtml(m.label)}</option>`).join('') + '</optgroup>' : '');
    const syncSel = () => { sel.value = (location.hash.replace(/^#\/?/, '').split('?')[0]) || 'hem'; };
    syncSel();
    addEventListener('hashchange', syncSel);
    sel.onchange = () => {
      const v = sel.value;
      if (v.startsWith('cms/')) { syncSel(); location.href = url(v); return; }
      location.hash = v === 'hem' ? '#/' : '#/' + v;
    };
    }

    bar.querySelector('[data-x=undo]').onclick = undoLast;
    bar.querySelector('.cms-count').onclick = (e) => { if (pending().length) showChanges(e.currentTarget); };
    bar.querySelector('[data-x=history]').onclick = (e) => showHistory(e.currentTarget);
    bar.querySelector('[data-x=news]').onclick = showNews;
    updateNews();
    const seo = bar.querySelector('[data-x=seo]');
    const { title, desc } = seoFields();
    if (title || desc) seo.onclick = (e) => startSeo(e.currentTarget);
    else seo.remove();
    bar.querySelector('[data-x=publish]').onclick = publish;
    bar.querySelector('[data-x=exit]').onclick = exit;
    bar.querySelector('[data-x=logout]').onclick = logout;
    updateBar();
  }

  function updateBar() {
    if (!bar) return;
    const n = pending().length;
    const count = bar.querySelector('.cms-count');
    count.textContent = n ? n + (n === 1 ? ' ändring' : ' ändringar') + ' ej publicerade ▾' : 'Allt är publicerat';
    count.classList.toggle('cms-warn', n > 0);
    count.disabled = !n;
    bar.querySelector('[data-x=undo]').disabled = !undo.length;
    bar.querySelector('[data-x=publish]').disabled = !n;
    // Listan är öppen: rita om den (t.ex. efter Ångra), eller stäng den när inget är kvar.
    if (pop && pop.changes) showChanges(count, pop.changes.fel);
  }

  async function publish() {
    if (editing) finishInline(true);
    const btn = bar.querySelector('[data-x=publish]');
    btn.disabled = true;
    btn.textContent = 'Publicerar…';
    try {
      let d;
      try {
        d = await api('save', { site: window.SITE, base: version });
      } catch (e) {
        if (e.status !== 409) throw e;
        // Webbplatsen har publicerats sedan sidan öppnades: hämta den nya versionen, lägg ändringarna ovanpå och
        // publicera igen. Fält som någon annan har ändrat tas inte med; då publiceras inget och listan visas.
        const fresh = await api('load');
        const lost = rebase(fresh.site, fresh.version, pending());
        if (lost.length) {
          showChanges(bar.querySelector('.cms-count'));
          toast('Någon annan har publicerat ändringar i samma text som du: ' + lost.map(c => describe(c.path).label).join(', ')
            + '. Dina övriga ändringar ligger kvar – kontrollera dem och klicka Publicera igen.', true);
          return;
        }
        d = await api('save', { site: window.SITE, base: version });
      }
      version = d.version;
      undo = [];
      saveDraft();
      closePop();
      toast('Publicerat! Ändringarna syns nu för besökarna.');
    } catch (e) {
      if (e.status === 401) toast('Du har blivit utloggad. Logga in i en ny flik (cms/) och klicka Publicera igen – dina ändringar finns kvar här.', true);
      else {
        // Servern säger vilket fält som inte gick (t.ex. "Tom text vid pages.x.title"): visa listan med det markerat.
        const m = /(?:vid|Fältet) ([\w\-.]+)/.exec(e.message || '');
        const fel = m ? pending().find(c => m[1] === c.path || m[1].startsWith(c.path + '.') || c.path.startsWith(m[1] + '.')) : null;
        showChanges(bar.querySelector('.cms-count'), fel ? { path: fel.path, text: e.message } : { text: e.message });
        toast('Kunde inte publicera: ' + e.message, true);
      }
    } finally {
      btn.textContent = 'Publicera';
      updateBar();
    }
  }

  // ---- Listan över opublicerade ändringar (1.19) ----
  // Vad fältet är (bild, bildbeskrivning, galleri, Google-titel, text …) och rubriken närmast före det på sidan.
  function describe(path) {
    const el = findField(path);
    const key = path.split('.').pop();
    let v;
    try { v = get(path); } catch (e) { v = undefined; }
    let kind = 'Text';
    if (Array.isArray(v)) kind = (el && el.matches('[data-cms-gallery]')) || /gallery/i.test(key) ? 'Galleri' : 'Lista';
    else if (el && el.dataset.cmsImg === path) kind = 'Bild';
    else if (/Alt$/.test(key)) kind = 'Bildbeskrivning';
    else if (/seoTitle$/i.test(key) || (el && el.tagName === 'TITLE')) kind = 'Google-titel';
    else if (el && el.tagName === 'META') kind = 'Google-beskrivning';
    else if (typeof v === 'number') kind = 'Siffra';
    let where = '';
    if (el && !document.head.contains(el)) {
      const hs = [...document.querySelectorAll('h1, h2, h3')].filter(h => !h.closest('.cms-bar, .cms-pop'));
      const before = hs.filter(h => h !== el && ((h.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING) || h.contains(el))).pop();
      if (before) where = before.textContent.trim().replace(/\s+/g, ' ').slice(0, 60);
    }
    return { kind, where, label: kind + (where ? ' under "' + where + '"' : '') };
  }
  function findField(path) {
    return [...document.querySelectorAll('[data-cms], [data-cms-alt], [data-cms-img], [data-cms-gallery], [data-cms-addlink]')]
      .find(e => e.dataset.cms === path || e.dataset.cmsAlt === path || e.dataset.cmsImg === path
        || e.dataset.cmsGallery === path || e.dataset.cmsAddlink === path) || null;
  }
  function showValue(v) {
    if (v == null || v === '') return '<em>(tom)</em>';
    if (Array.isArray(v)) return v.length + (v.length === 1 ? ' rad' : ' rader');
    if (typeof v === 'object') return '<em>(ändrad)</em>';
    const t = String(v);
    if (/\.(jpe?g|png|webp|gif|svg)$/i.test(t)) return escapeHtml(t.split('/').pop());
    return escapeHtml(t.length > 140 ? t.slice(0, 140) + '…' : t);
  }
  function showOnPage(path) {
    const el = findField(path);
    if (el && document.head.contains(el)) { closePop(); const b = bar.querySelector('[data-x=seo]'); if (b) startSeo(b); return; }
    if (!el) { toast('Det här fältet syns inte på sidan just nu (det kan ligga i en meny, i Google-rutan eller på en annan sida).', true); return; }
    closePop();
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    el.classList.add('cms-focus');
    setTimeout(() => el.classList.remove('cms-focus'), 4000);
  }
  // fel = { path?, text }: publiceringen stoppades; raden för fältet markeras och felet står där (eller överst).
  function showChanges(anchor, fel) {
    const list = pending();
    if (!list.length) { closePop(); return; }
    const rows = list.map(c => {
      const d = describe(c.path);
      const bad = fel && fel.path === c.path;
      return `<div class="cms-crow${bad ? ' cms-cbad' : ''}" data-path="${escapeHtml(c.path)}">
        <div class="cms-chead"><strong>${escapeHtml(d.kind)}</strong>${d.where ? ' <span>under "' + escapeHtml(d.where) + '"</span>' : ''}</div>
        <div class="cms-cdiff"><del>${showValue(c.old)}</del><span aria-hidden="true">→</span><ins>${showValue(c.val)}</ins></div>
        ${bad ? `<div class="cms-cfel">${escapeHtml(fel.text)}</div>` : ''}
        <div class="cms-cbtns"><button type="button" class="cms-btn" data-c="visa">Visa på sidan</button><button type="button" class="cms-btn" data-c="angra">Ångra</button></div>
      </div>`;
    }).join('');
    const top = fel && !fel.path ? `<div class="cms-cfel">${escapeHtml(fel.text)}</div>` : '';
    const box = openPop(anchor, `<label class="cms-l">Ej publicerade ändringar (${list.length})</label>${top}<div class="cms-clist">${rows}</div>
      <p class="cms-cnote">Ångra tar tillbaka det som är publicerat, för just det fältet. Inget av det här syns för besökarna förrän du publicerar.</p>`, 440);
    pop.changes = { fel };
    box.onclick = (e) => {
      const b = e.target.closest('[data-c]');
      if (!b) return;
      const path = b.closest('[data-path]').dataset.path;
      if (b.dataset.c === 'visa') showOnPage(path);
      else { const label = describe(path).label; undoPath(path); toast('Ångrade: ' + label); }
    };
  }

  async function showHistory(anchor) {
    const box = openPop(anchor, '<label class="cms-l">Tidigare versioner</label><div class="cms-hist">Hämtar…</div>');
    try {
      const { items } = await api('history');
      const list = box.querySelector('.cms-hist');
      if (!items.length) { list.textContent = 'Inga tidigare versioner ännu.'; return; }
      list.innerHTML = items.map(i => `<div class="cms-hrow"><span>${escapeHtml(i.date)} <em>${escapeHtml(i.user)}</em></span><button class="cms-btn" data-id="${escapeHtml(i.id)}">Återställ</button></div>`).join('');
      list.onclick = async (e) => {
        const id = e.target.dataset && e.target.dataset.id;
        if (!id) return;
        if (!confirm('Återställa webbplatsen till versionen från ' + e.target.parentNode.querySelector('span').textContent + '? Den nuvarande versionen sparas i historiken.')) return;
        try {
          const d = await api('restore', { id });
          window.SITE = d.site;
          version = d.version;
          undo = [];
          saveDraft();
          closePop();
          rerender();
          updateBar();
          toast('Versionen är återställd och publicerad.');
        } catch (err) { toast(err.message, true); }
      };
    } catch (e) { box.querySelector('.cms-hist').textContent = e.message; }
  }

  function exit() {
    if (undo.length && !confirm('Du har ändringar som inte är publicerade. Lämna ändå? (De sparas som utkast i den här webbläsaren.)')) return;
    location.href = location.pathname + location.hash;
  }

  async function logout() {
    if (undo.length && !confirm('Du har ändringar som inte är publicerade. Logga ut ändå? (De sparas som utkast i den här webbläsaren.)')) return;
    try { await api('logout', {}); } catch (e) { toast(e.message, true); return; }
    undo = [];
    location.href = url('cms/index.php');
  }

  // ---- Notiser ----
  let toastTimer;
  function toast(msg, bad) {
    let t = document.querySelector('.cms-toast');
    if (!t) { t = document.createElement('div'); t.className = 'cms-toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.toggle('cms-bad', !!bad);
    t.classList.add('cms-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('cms-show'), bad ? 7000 : 3500);
  }

  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function injectStyles() {
    const css = `
      body.cms-on [data-cms]:not([data-cms^="-"]), body.cms-on [data-cms-img]:not([data-cms-img^="-"]) { pointer-events: auto !important; }
      body.cms-on [data-cms]:not([data-cms^="-"]):hover { outline: 2px dashed #2563EB; outline-offset: 2px; cursor: text; }
      body.cms-on [data-cms-img]:not([data-cms-img^="-"]):hover { outline: 3px solid #2563EB; outline-offset: -3px; cursor: pointer; }
      body.cms-on [data-cms-module] [data-cms]:hover, body.cms-on [data-cms-module] [data-cms-img]:hover { outline: none; cursor: help; }
      body.cms-on [data-cms-module]:hover { outline: 2px dashed #9CA3AF; outline-offset: 4px; cursor: help; }
      body.cms-on .cms-editing { outline: 2px solid #2563EB !important; outline-offset: 2px; background-color: rgba(37,99,235,.12); }
      body.cms-on .cms-editing .sc-interp { outline: none; cursor: text; }
      body.cms-on .cms-focus { outline: 3px solid #F59E0B !important; outline-offset: 3px; background-color: rgba(245,158,11,.18) !important; transition: background-color .3s; }
      body.cms-on { padding-bottom: 72px; }
      .cms-bar, .cms-pop, .cms-toast { font: 14px/1.4 system-ui, -apple-system, 'Segoe UI', sans-serif; color: #1F2937; box-sizing: border-box; }
      /* Eget ljust färgschema: en sajt med color-scheme: dark (mörkt läge) ger annars ljus text i vita listor. */
      .cms-bar, .cms-pop, .cms-toast { color-scheme: light; }
      .cms-bar *, .cms-pop * { box-sizing: border-box; font: inherit; }
      .cms-bar { position: fixed; left: 50%; bottom: 12px; transform: translateX(-50%); z-index: 2147483000; display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px;
        width: max-content; max-width: calc(100vw - 24px); padding: 10px 14px; background: #fff; border: 1px solid #D1D5DB; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.18); }
      .cms-dot { width: 8px; height: 8px; border-radius: 50%; background: #2563EB; }
      .cms-sel { height: 32px; border: 1px solid #D1D5DB; border-radius: 6px; padding: 0 8px; background: #fff; color: #1F2937; max-width: 200px; }
      .cms-sel option, .cms-sel optgroup { background: #fff; color: #1F2937; }
      .cms-count { color: #6B7280; }
      .cms-count.cms-warn { color: #B45309; font-weight: 600; }
      button.cms-count { height: 32px; padding: 0 6px; border: 0; border-radius: 6px; background: none; cursor: pointer; }
      button.cms-count:disabled { cursor: default; opacity: 1; }
      button.cms-count.cms-warn:hover { background: #FEF3C7; }
      .cms-clist { display: flex; flex-direction: column; gap: 8px; }
      .cms-crow { border: 1px solid #E5E7EB; border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 6px; }
      .cms-crow.cms-cbad { border-color: #DC2626; background: #FEF2F2; }
      .cms-chead span { color: #6B7280; }
      .cms-cdiff { display: grid; grid-template-columns: 1fr auto 1fr; gap: 8px; align-items: start; font-size: 13px; word-break: break-word; }
      .cms-cdiff del { color: #9CA3AF; }
      .cms-cdiff ins { text-decoration: none; color: #111827; background: #ECFDF5; border-radius: 4px; padding: 0 3px; }
      .cms-cfel { color: #B91C1C; font-size: 13px; }
      .cms-cbtns { display: flex; gap: 6px; justify-content: flex-end; }
      .cms-cnote { margin: 0; color: #6B7280; font-size: 12px; }
      .cms-help { flex-basis: 100%; color: #6B7280; font-size: 12px; }
      .cms-btn { height: 32px; padding: 0 12px; border: 1px solid #D1D5DB; border-radius: 6px; background: #fff; color: #1F2937; cursor: pointer; white-space: nowrap; }
      .cms-btn:hover:not(:disabled) { background: #F3F4F6; }
      .cms-btn:disabled { opacity: .45; cursor: default; }
      .cms-pri { background: #2563EB; border-color: #2563EB; color: #fff; font-weight: 600; }
      .cms-pri:hover:not(:disabled) { background: #1D4ED8; }
      .cms-ghost { border-color: transparent; }
      .cms-danger { color: #B91C1C; }
      .cms-grow { flex: 1; }
      a.cms-btn { display: inline-flex; align-items: center; text-decoration: none; }
      .cms-help-link { margin-left: auto; padding: 0 4px; color: #2563EB; text-decoration: underline; text-underline-offset: 2px; white-space: nowrap; }
      .cms-help-link:hover { color: #1D4ED8; }
      .cms-wide { width: 100%; }
      .cms-pop { position: fixed; z-index: 2147483001; background: #fff; border: 1px solid #D1D5DB; border-radius: 10px; box-shadow: 0 12px 32px rgba(0,0,0,.2); padding: 14px; display: flex; flex-direction: column; gap: 10px; max-height: 70vh; overflow: auto; }
      .cms-pop > * { flex-shrink: 0; }
      .cms-rich { min-height: 140px; max-height: 50vh; overflow: auto; white-space: pre-wrap; line-height: 1.5; outline: none; }
      .cms-rich:focus { border-color: #2563EB; box-shadow: 0 0 0 2px #BFDBFE; }
      .cms-rich a.cms-rl { color: #1D4ED8; text-decoration: underline; cursor: pointer; background: #EFF6FF; border-radius: 3px; padding: 0 2px; }
      .cms-rich-tools { justify-content: flex-start; align-items: center; flex-wrap: wrap; }
      .cms-rich-form { display: grid; gap: 6px; padding: 10px; background: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 8px; }
      .cms-rich-form[hidden] { display: none; }
      .cms-l { font-weight: 600; font-size: 13px; }
      .cms-in { width: 100%; padding: 8px 10px; border: 1px solid #D1D5DB; border-radius: 6px; resize: vertical; }
      .cms-row { display: flex; justify-content: flex-end; gap: 8px; }
      .cms-hint { margin: 0; color: #6B7280; font-size: 12px; }
      .cms-thumb { background: #F3F4F6; border-radius: 6px; overflow: hidden; aspect-ratio: 16/10; }
      .cms-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
      .cms-row-2 > .cms-btn { flex: 1; }
      .cms-hrow { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 0; border-top: 1px solid #F3F4F6; }
      .cms-hrow em { color: #6B7280; font-style: normal; margin-left: 4px; }
      .cms-serp { padding: 12px 14px; border: 1px solid #E5E7EB; border-radius: 8px; font-family: Arial, sans-serif; }
      .cms-serp-url { font-size: 12px; color: #4D5156; overflow-wrap: anywhere; }
      .cms-serp-title { font-size: 19px; line-height: 1.3; color: #1A0DAB; margin: 2px 0 4px; }
      .cms-serp-desc { font-size: 13px; line-height: 1.5; color: #4D5156; }
      .cms-serp-desc:empty { display: none; }
      .cms-n { font-weight: 400; color: #6B7280; margin-left: 4px; }
      .cms-n.cms-warn { color: #B45309; }
      .cms-news { height: 32px; padding: 0 10px; border: 1px solid transparent; border-radius: 6px; background: none; color: #2563EB; cursor: pointer; white-space: nowrap; text-decoration: underline; text-underline-offset: 2px; }
      .cms-news:hover { color: #1D4ED8; }
      .cms-news.cms-news-fresh { display: inline-flex; align-items: center; gap: 6px; background: #EFF6FF; border-color: #BFDBFE; color: #1D4ED8; font-weight: 600; text-decoration: none; }
      .cms-news.cms-news-fresh::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: #F59E0B; }
      .cms-modal-back { position: fixed; inset: 0; z-index: 2147483003; background: rgba(17,24,39,.45); display: flex; align-items: center; justify-content: center; padding: 16px;
        font: 14px/1.5 system-ui, -apple-system, 'Segoe UI', sans-serif; color: #1F2937; color-scheme: light; }
      .cms-modal-back * { box-sizing: border-box; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; letter-spacing: normal; text-transform: none; }
      .cms-modal { width: min(560px, 100%); max-height: min(80vh, 720px); display: flex; flex-direction: column; background: #fff; border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,.3); }
      .cms-modal-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px 10px 20px; border-bottom: 1px solid #F3F4F6; font-size: 16px; }
      .cms-modal-body { overflow: auto; padding: 6px 20px 18px; }
      .cms-news-v h3 { margin: 16px 0 6px; font-size: 14px; font-weight: 700; }
      .cms-news-v p { margin: 0 0 6px; }
      .cms-news-v ul { margin: 0; padding-left: 20px; }
      .cms-modal a { color: #2563EB; }
      .cms-news-v li { margin: 4px 0; }
      .cms-news-latest { margin-top: 12px; padding: 2px 14px 12px; background: #EFF6FF; border-radius: 8px; }
      .cms-news-latest h3::after { content: 'Nytt'; margin-left: 8px; padding: 1px 7px; border-radius: 999px; background: #F59E0B; color: #fff; font-size: 11px; font-weight: 700; vertical-align: 1px; }
      .cms-lib { width: min(1120px, 100%); height: min(88vh, 900px); max-height: none; }
      .cms-lib-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 20px; border-bottom: 1px solid #F3F4F6; }
      .cms-lib-tools input[type=search] { flex: 1 1 240px; width: auto; }
      .cms-lib-tools select { flex: 0 1 260px; width: auto; }
      .cms-lib-check { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #374151; white-space: nowrap; }
      .cms-lib-main { flex: 1; min-height: 0; display: grid; grid-template-columns: minmax(0, 1fr) 300px; }
      .cms-lib-grid { overflow: auto; padding: 14px 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; align-content: start; }
      .cms-lib-grid > p { grid-column: 1 / -1; }
      .cms-lib-tile { position: relative; display: flex; flex-direction: column; gap: 4px; padding: 4px; border: 2px solid transparent; border-radius: 8px; background: #fff; cursor: pointer; text-align: left; }
      .cms-lib-tile:hover { background: #F3F4F6; }
      .cms-lib-tile[aria-selected=true] { border-color: #2563EB; background: #EFF6FF; }
      .cms-lib-tile img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 5px; background: #F3F4F6; display: block; }
      .cms-lib-tile span { font-size: 12px; color: #374151; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .cms-lib-tile i, .cms-lib-tile b { position: absolute; top: 8px; font-style: normal; font-size: 11px; font-weight: 600; padding: 1px 6px; border-radius: 999px; }
      .cms-lib-tile i { left: 8px; background: rgba(255,255,255,.92); color: #92400E; }
      .cms-lib-tile b { right: 8px; background: #2563EB; color: #fff; }
      .cms-lib-info { overflow: auto; padding: 14px 20px; border-left: 1px solid #F3F4F6; display: flex; flex-direction: column; gap: 8px; }
      .cms-lib-info p { margin: 0; overflow-wrap: anywhere; }
      .cms-lib-big { background: #F3F4F6; border-radius: 8px; overflow: hidden; }
      .cms-lib-big img { width: 100%; max-height: 260px; object-fit: contain; display: block; }
      .cms-lib-name { font-weight: 600; }
      .cms-lib-foot { display: flex; align-items: center; justify-content: flex-end; gap: 8px; padding: 12px 20px; border-top: 1px solid #F3F4F6; }
      .cms-lib-count { margin-right: auto; color: #6B7280; font-size: 13px; }
      @media (max-width: 760px) {
        .cms-modal-back:has(.cms-lib) { padding: 0; }
        .cms-lib { height: 100dvh; border-radius: 0; }
        .cms-lib-main { grid-template-columns: 1fr; grid-template-rows: minmax(0, 1fr) auto; }
        .cms-lib-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); padding: 10px; gap: 6px; }
        .cms-lib-info { border-left: 0; border-top: 1px solid #F3F4F6; max-height: 34vh; flex-direction: row; flex-wrap: wrap; }
        .cms-lib-big { width: 96px; flex: none; } .cms-lib-big img { max-height: 72px; }
        .cms-lib-info p { flex: 1 1 60%; font-size: 13px; }
      }
      .cms-gallery-btn { position: absolute; top: 8px; right: 8px; z-index: 5; padding: 8px 14px; border: 0; border-radius: 8px; background: #2563EB; color: #fff;
        font: 600 14px/1.2 system-ui, -apple-system, 'Segoe UI', sans-serif; box-shadow: 0 4px 14px rgba(0,0,0,.25); cursor: pointer; }
      .cms-gallery-btn:hover { background: #1D4ED8; }
      body:not(.cms-on) .cms-gallery-btn { display: none; }
      [data-cms-gallery]:empty, [data-cms-gallery]:has(> .cms-gallery-btn:only-child) { min-height: 56px; }
      .cms-gal-grid { flex: 1; min-height: 0; overflow: auto; padding: 14px 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; align-content: start; }
      .cms-gal-grid > p { grid-column: 1 / -1; }
      .cms-gal-item { display: flex; flex-direction: column; gap: 6px; padding: 6px; border: 2px solid transparent; border-radius: 8px; background: #F9FAFB; }
      .cms-gal-item .cms-row { margin: 0; gap: 4px; }
      .cms-gal-item .cms-btn { padding: 4px 8px; }
      .cms-gal-img { position: relative; cursor: grab; }
      .cms-gal-img img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 5px; background: #E5E7EB; display: block; pointer-events: none; }
      .cms-gal-img span { position: absolute; top: 6px; left: 6px; min-width: 22px; padding: 1px 6px; border-radius: 999px; background: rgba(17,24,39,.75); color: #fff; font-size: 12px; text-align: center; }
      .cms-gal-tom { border-color: #F59E0B !important; background: #FFFBEB !important; }
      .cms-gal-drag { opacity: .4; }
      .cms-gal-over { border-color: #2563EB; background: #EFF6FF; }
      .cms-gal-filer .cms-gal-grid { outline: 3px dashed #2563EB; outline-offset: -10px; background: #EFF6FF; }
      .cms-gal .cms-lib-tools .cms-hint { flex: 1 1 260px; margin: 0; }
      @media (max-width: 760px) { .cms-modal-back:has(.cms-gal) { padding: 0; } .cms-gal-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 10px; gap: 8px; } }
      .cms-modal .ui { display: inline-block; padding: 0 6px; border: 1px solid #D1D5DB; border-radius: 4px; background: #F9FAFB; font-size: 13px; white-space: nowrap; }
      .cms-err { margin: 0; color: #B91C1C; font-size: 13px; }
      .cms-err:empty { display: none; }
      .cms-toast { position: fixed; left: 50%; bottom: 110px; transform: translate(-50%, 12px); z-index: 2147483002; max-width: min(520px, calc(100vw - 32px)); padding: 10px 16px;
        background: #111827; color: #fff; border-radius: 8px; opacity: 0; pointer-events: none; transition: opacity .2s, transform .2s; }
      .cms-toast.cms-show { opacity: 1; transform: translate(-50%, 0); }
      .cms-toast.cms-bad { background: #B91C1C; }`;
    const s = document.createElement('style');
    s.textContent = css;
    document.head.appendChild(s);
  }

  // ?edit&focus=<sökväg>: visa och markera ett fält (t.ex. från översättningssidan, "Visa på sidan").
  // Sidan kan rita fältet en stund efter start (byte av sida via #/…), så vi letar några gånger.
  function focusFromUrl() {
    const path = new URLSearchParams(location.search).get('focus');
    if (!path) return;
    let tries = 0;
    const find = () => {
      const el = [...document.querySelectorAll('[data-cms], [data-cms-alt], [data-cms-img]')]
        .find(e => e.dataset.cms === path || e.dataset.cmsAlt === path || e.dataset.cmsImg === path);
      // Titeln och beskrivningen i <head> syns inte på sidan: öppna Google-rutan i stället.
      if (el && document.head.contains(el)) { const b = bar.querySelector('[data-x=seo]'); if (b) startSeo(b); return; }
      if (el) {
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        el.classList.add('cms-focus');
        setTimeout(() => el.classList.remove('cms-focus'), 5000);
        return;
      }
      if (++tries < 20) setTimeout(find, 150);
      else toast('Texten syns inte på den här sidan just nu (den kan ligga i en meny eller på en annan sida).', true);
    };
    find();
  }

  // ---- Start ----
  async function init() {
    let s;
    try { s = await api('session'); } catch (e) { s = {}; }
    session = { ...session, ...s };   // pages behövs redan här, för att inloggningen ska leda tillbaka till rätt sida
    if (!s.user) { location.href = url('cms/index.php') + '?hash=' + encodeURIComponent(location.hash) + '&page=' + encodeURIComponent(thisFile()); return; }
    user = s.user;
    csrf = s.csrf;
    buildLinkPatterns();
    buildGalleryPatterns();
    const d = await api('load');
    window.SITE = d.site;
    version = d.version;
    injectStyles();
    document.body.classList.add('cms-on');
    buildBar();
    rerender();
    restoreDraft();
    focusFromUrl();
    galleryButtons();
    addEventListener('cms:change', galleryButtons);

    addEventListener('click', onClick, true);
    addEventListener('keydown', (e) => {
      if (editing || (pop && e.key !== 'Escape')) return;
      if (e.key === 'Escape' && pop) { pop.onCancel ? pop.onCancel() : closePop(); return; }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.target.closest('input, textarea, select')) { e.preventDefault(); undoLast(); }
    });
    addEventListener('beforeunload', (e) => { if (undo.length) { e.preventDefault(); e.returnValue = ''; } });
    // Om elementet som redigeras försvinner (t.ex. en meny som stängs) sparas texten ändå.
    new MutationObserver(() => { if (editing && !editing.span.isConnected) finishInline(true); })
      .observe(document.body, { childList: true, subtree: true });
  }

  const start = () => init().catch(e => { console.error(e); alert('Redigeringsläget kunde inte startas: ' + e.message); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
