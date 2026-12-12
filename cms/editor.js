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
    let p = location.pathname.replace(/\/+$/, '');
    if (trMode && p.endsWith('/' + trMode.code)) p = p.slice(0, -trMode.code.length - 1) + '/';   // /en/ = startsidan
    const name = decodeURIComponent(p.split('/').pop());
    const files = Object.keys(session.pages || {});
    if (!files.length || files.includes(name)) return name;
    if (name === '') return ['index.php', 'index.html'].find(f => files.includes(f)) || name;
    return files.find(f => f === name + '.php' || f === name + '.html') || name;
  };
  let undo = [];          // [{ path, old, val, g }] sedan senaste publicering; g = grupp (ändringar som hör ihop)
  let group = null;       // satt medan en åtgärd gör flera ändringar (t.ex. ny bild + dess beskrivning)
  const together = (fn) => { group = Date.now() + Math.random(); try { fn(); } finally { group = null; } };
  let editing = null;     // pågående inline-redigering
  // Utkastet på servern (1.25): sparat men inte publicerat. draftVer = dess version, savedSig = de opublicerade
  // ändringarna som de såg ut när de sparades. Skiljer sig pending() från det finns det ändringar som inte är sparade.
  let draftVer = null, savedSig = '[]', saving = false;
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
    checkVersion(r.headers.get('X-CMS-Version'));
    const d = await r.json().catch(() => ({ error: 'Oväntat svar från servern.' }));
    if (!r.ok) { const e = new Error(d.error || 'Något gick fel.'); e.status = r.status; e.kind = d.kind; throw e; }
    return d;
  }

  // Ny version av CMS:et medan sidan är öppen (2.7): servern skickar sin version med varje svar. Första svaret är den här
  // sidans version; ändras den har någon laddat upp en ny version, och då kan den här editor.js inte längre lita på
  // servern. En ruta som står kvar ber redaktören ladda om. Osparade ändringar ligger i webbläsaren (saveDraft) och
  // erbjuds igen efter omladdningen.
  let coreVersion = null, versionShown = false;
  function checkVersion(v) {
    if (!v) return;
    if (coreVersion === null) { coreVersion = v; return; }
    if (v === coreVersion || versionShown || !document.body) return;
    versionShown = true;
    const box = document.createElement('div');
    box.className = 'cms-ny-version';
    box.setAttribute('role', 'alert');
    box.innerHTML = '<span>CMS:et har uppdaterats medan du redigerade. Ladda om sidan innan du fortsätter – dina ändringar finns kvar.</span>';
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'cms-btn cms-pri'; b.textContent = 'Ladda om';
    b.onclick = () => { saveDraft(); location.reload(); };
    box.appendChild(b);
    document.body.appendChild(box);
  }

  // ---- Ändringar, ångra, utkast ----
  function change(path, old, val) {
    if (old === val) return;
    // På en översatt sida (2.5) är window.SITE språket ovanpå huvudspråket; där ändras bara översättningar (commitTr).
    if (trMode) return toast('Det här ändras på svenska.', true);
    set(path, val);
    // Kopior: en lista (t.ex. avsnitten) ändras annars i ångra-listan när en text i den ändras efteråt.
    const cp = (v) => v !== null && typeof v === 'object' ? JSON.parse(JSON.stringify(v)) : v;
    undo.push(group ? { path, old: cp(old), val: cp(val), g: group } : { path, old: cp(old), val: cp(val) });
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
    const reload = blockStructure(path);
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
    lastFollow = trFollowUndo();
    if (reload) saveAndReload('Ångrat');
  }

  function undoLast() {
    // På en översatt sida ångras översättningarna, en i taget (2.5).
    if (trMode) {
      const x = trStack.pop();
      if (!x) return;
      trRestore(x.id, x.prev);
      trChanged();
      return toast('Ångrade senaste ändringen');
    }
    const u = undo.pop();
    if (!u) return;
    set(u.path, u.old);
    // Hörde ändringen ihop med fler (ny bild + beskrivning) ångras de också, i omvänd ordning.
    while (u.g && undo.length && undo[undo.length - 1].g === u.g) { const x = undo.pop(); set(x.path, x.old); }
    saveDraft();
    rerender();
    updateBar();
    const also = trFollowUndo();
    if (blockStructure(u.path)) return saveAndReload('Ångrade senaste ändringen');
    toast('Ångrade senaste ändringen' + (also.length ? ', också på ' + also.join(' och ') : '') + '.');
  }

  const sig = () => JSON.stringify(trEdits.size ? [pending(), trSend()] : pending());
  const dirty = () => sig() !== savedSig;

  // Ändringar som inte är sparade på servern ligger också i webbläsaren (localStorage), om fliken stängs.
  function saveDraft() {
    try {
      if (dirty()) localStorage.setItem(DRAFT_KEY, JSON.stringify({ base: version, draft: draftVer, undo, tr: trList().map(({ lang, key, old, val, path }) => ({ lang, key, old, val, path })) }));
      else localStorage.removeItem(DRAFT_KEY);
    } catch (e) { /* privat läge e.d. – utkast är bara en bekvämlighet */ }
  }

  // Lägg ändringar ovanpå window.SITE, en i taget (1.25). En ändring tas med om fältet har värdet det hade när
  // ändringen gjordes; har det redan det nya hoppas den över, och har någon annan ändrat fältet går den inte. Svar: de som inte gick.
  function replay(entries) {
    const lost = [];
    for (const c of entries) {
      let cur;
      try { cur = get(c.path); } catch (e) { lost.push(c); continue; }
      const curS = JSON.stringify(cur ?? null);
      if (curS === JSON.stringify(c.val ?? null)) continue;
      const fits = curS === JSON.stringify(c.old ?? null) || (cur === undefined && Array.isArray(c.old) && !c.old.length);
      if (!fits) { lost.push(c); continue; }
      try { set(c.path, clone(c.val)); } catch (e) { lost.push(c); continue; }
      undo.push({ path: c.path, old: c.old, val: c.val });
    }
    return lost;
  }

  // Det publicerade och utkastet från servern (api load). Svar: utkastets ändringar som inte gick att lägga på.
  function applyLoad(d) {
    window.SITE = d.site;
    version = d.version;
    undo = [];
    draftVer = d.draft ? d.draft.version : null;
    const lost = d.draft ? replay(d.draft.changes) : [];
    // Översättningarna i utkastet (2.5).
    trEdits = new Map(((d.draft && d.draft.translations) || []).map(t => [t.lang + '|' + t.key, { lang: t.lang, key: t.key, old: t.old, val: t.text }]));
    trStack = [];
    if (trMode) { svSite = window.SITE; window.SITE = trOverlay(); }
    savedSig = sig();
    return lost;
  }

  // Hämta det senaste från servern (någon annan har publicerat eller sparat) och lägg mina ändringar ovanpå.
  async function refresh() {
    const mine = undo.slice(), mineTr = [...trEdits];
    applyLoad(await api('load'));
    const lost = onSv(() => replay(mine));
    for (const [id, t] of mineTr) trEdits.set(id, t);
    if (trMode) window.SITE = trOverlay();
    saveDraft();
    rerender();
    updateBar();
    return lost;
  }
  const lostMsg = (lost) => 'Någon annan har ändrat samma sak som du: ' + [...new Set(lost.map(c => describe(c.path).label))].join(', ')
    + '. Dina övriga ändringar ligger kvar – kontrollera dem och försök igen.';

  // Spara utan att publicera (1.25). quiet = ingen bekräftelse (t.ex. innan sidan byts). Kastar fel vidare.
  async function saveServer(quiet) {
    if (editing) finishInline(true);
    // Hela ångra-listan, i ordning, så att Ångra fungerar steg för steg också efter att sidan laddats om.
    const send = () => api('draft_save', { base: version, draft: draftVer, changes: pending().length ? undo.map(({ path, old, val }) => ({ path, old, val })) : [], translations: trSend() });
    let r;
    try { r = await send(); }
    catch (e) {
      if (e.status !== 409) throw e;
      const lost = await refresh();
      if (lost.length) { showChanges(bar.querySelector('.cms-count')); throw new Error(lostMsg(lost)); }
      r = await send();
    }
    draftVer = r.draft;
    savedSig = sig();
    saveDraft();
    updateBar();
    if (!quiet) toast(pending().length || trEdits.size ? 'Sparat. Besökarna ser ändringarna först när du publicerar.' : 'Sparat.');
  }
  async function saveClick() {
    if (saving) return;
    const btn = bar.querySelector('[data-x=save]');
    saving = true;
    btn.disabled = true;
    btn.textContent = 'Sparar…';
    try { await saveServer(false); }
    catch (e) { saveError(e); }
    finally { saving = false; updateBar(); }
  }

  // Ett meddelande (och ett ställe att visa) efter att sidan laddats om, t.ex. när ett avsnitt har lagts till.
  const FLASH_KEY = 'cms-flash';
  function reloadWith(msg, focus) {
    try { sessionStorage.setItem(FLASH_KEY, JSON.stringify({ msg, focus, y: scrollY })); } catch (e) {}
    location.reload();
  }
  function showFlash() {
    let f = null;
    try { f = JSON.parse(sessionStorage.getItem(FLASH_KEY) || 'null'); sessionStorage.removeItem(FLASH_KEY); } catch (e) { return; }
    if (!f) return;
    if (f.msg) toast(f.msg);
    if (!focusBlock(f.focus, true) && typeof f.y === 'number') scrollTo(0, f.y);
  }

  // Ändringar i webbläsaren som inte hann sparas (fliken stängdes): fråga om de ska tas med.
  function restoreDraft() {
    let d = null;
    try { d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch (e) { return; }
    if (!d) return;
    const svUndo = !trMode && Array.isArray(d.undo) ? d.undo : [];
    // Översättningar (2.5) som inte redan ligger i utkastet på servern.
    const trAdds = (Array.isArray(d.tr) ? d.tr : []).filter(t => t && typeof t.val === 'string' && (trEdits.get(t.lang + '|' + t.key) || {}).val !== t.val);
    if (!svUndo.length && !trAdds.length) return;
    const drop = () => { try { localStorage.removeItem(DRAFT_KEY); } catch (e) {} };
    // Prova på en kopia: ger de något som inte redan finns (sparat på servern eller publicerat)?
    const site0 = window.SITE, undo0 = undo;
    window.SITE = JSON.parse(JSON.stringify(site0));
    undo = undo0.slice();
    replay(svUndo);
    const adds = JSON.stringify(window.SITE) !== JSON.stringify(site0) || trAdds.length > 0;
    window.SITE = site0;
    undo = undo0;
    if (!adds) { drop(); return; }
    if (!confirm('Du har ändringar sedan förra gången som inte är sparade. Vill du fortsätta med dem?\n\n(Avbryt slänger dem.)')) { drop(); return; }
    const lost = replay(svUndo);
    for (const t of trAdds) trEdits.set(t.lang + '|' + t.key, { lang: t.lang, key: t.key, old: t.old ?? null, val: t.val, path: t.path });
    if (trMode) window.SITE = trOverlay();
    saveDraft();
    rerender();
    updateBar();
    if (lost.length) toast(lost.length + ' av ändringarna kunde inte tas med, eftersom någon annan har ändrat samma text: '
      + lost.map(c => describe(c.path).label).join(', ') + '.', true);
  }

  // ---- Inline-redigering ----
  function startInline(el, ev) {
    const path = el.dataset.cms;
    const span = el.querySelector('.sc-interp') || el;
    // Länkknappen (data-cms-page) ligger i samma element som texten; den lyfts ut medan texten redigeras, annars sparades
    // "🔗 Sidnamn" med i texten (2.4.6). Den sätts tillbaka i finishInline.
    const badge = span.querySelector(':scope > .cms-page-btn');
    if (badge) badge.remove();
    const value = get(path);
    const isNum = typeof value === 'number';
    const nodes = [...span.childNodes];
    const orig = span.textContent;
    if (isNum && nodes[0]) nodes[0].nodeValue = String(value);
    editing = { el, span, path, nodes, orig, isNum, badge, last: span.textContent, link: el.closest('a') };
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
    if (editing.place) return editing.finish(keep);
    const { el, span, path, nodes, orig, isNum, link, badge } = editing;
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
    if (badge) span.prepend(badge);
    getSelection().removeAllRanges();
    if (keep) commitValue(path, text, isNum);
  }

  function commitValue(path, text, isNum) {
    if (trMode) return commitTr(path, text);
    const old = get(path);
    if (isNum) {
      const n = parseInt(text.replace(/[^\d]/g, ''), 10);
      if (isNaN(n)) return toast('Skriv ett heltal, t.ex. 995', true);
      return change(path, old, n);
    }
    if (!text) return toast('Texten kan inte vara tom – ändringen ångrades.', true);
    change(path, old, text);
    if (typeof old === 'string' && old !== text && session.i18n && session.i18n.langs.length) offerTranslations(path, old, text);
  }

  // ---- Översättningar från redigeringsläget (2.5, modulen sprak) ----
  // trEdits: översättningar som har ändrats men inte publicerats, 'språk|nyckel' → { lang, key, old, val, path?, prev?, via? }.
  // old = den sparade översättningen när ändringen började (null = ingen). via = { path, val }: följde med en ändring på
  // huvudspråket (ångras den, ångras översättningen också). De ligger i utkastet (draft_save, translations) och sparas vid
  // Publicera (i18n_editor_save), efter huvudspråket.
  // trMode: redigeringsläget på en översatt sida (/en/boende?edit). window.SITE är då huvudspråket med språkets
  // översättningar ovanpå (det sidan visar), svSite det riktiga huvudspråket, som publiceras.
  let trEdits = new Map(), trStack = [], trMode = null, svSite = null;
  const trList = () => [...trEdits.values()].filter(t => t.val !== t.old);
  const trSend = () => trList().map(({ lang, key, old, val }) => ({ lang, key, old: old ?? null, text: val }));
  const langName = (code) => ((session.i18n && session.i18n.langs.find(l => l.code === code)) || {}).name || code;

  // Nyckeln i översättningarna: sökvägen, men poster i listor som har ett id skrivs @id (samma som i18n_fields).
  function i18nKey(path) {
    let o = svSite || window.SITE;
    return parse(path).map(k => {
      const v = o == null ? undefined : o[k];
      const seg = Array.isArray(o) && v && typeof v === 'object' && typeof v.id === 'string' && /^[\w-]{1,40}$/.test(v.id) ? '@' + v.id : k;
      o = v;
      return seg;
    }).join('.');
  }
  // Tillbaka till en sökväg i window.SITE (null om posten inte finns längre).
  function keyPath(key) {
    let o = svSite || window.SITE;
    const out = [];
    for (const s of key.split('.')) {
      if (o == null) return null;
      let k = /^\d+$/.test(s) ? +s : s;
      if (s[0] === '@' && Array.isArray(o)) { k = o.findIndex(x => x && x.id === s.slice(1)); if (k < 0) return null; }
      out.push(k);
      o = o[k];
    }
    return typeof o === 'string' ? out.join('.') : null;
  }

  function setTr(lang, key, saved, val, path, via) {
    const id = lang + '|' + key;
    const cur = trEdits.get(id);
    trStack.push({ id, prev: cur || null });
    const old = cur ? cur.old : saved;
    if (val === old) trEdits.delete(id);
    else trEdits.set(id, { lang, key, old, val, path: path || (cur && cur.path), via });
    trChanged();
  }
  function trRestore(id, prev) {
    if (prev) trEdits.set(id, prev); else trEdits.delete(id);
  }
  function trChanged() {
    saveDraft();
    if (trMode) { window.SITE = trOverlay(); rerender(); }
    updateBar();
  }
  // Ångrades en ändring på huvudspråket tas översättningarna som följde med den tillbaka.
  // Svar: språken som ångrades. Är rutan med översättningarna öppen för en ändring som nu är ångrad stängs den.
  let lastFollow = [];
  function trFollowUndo() {
    const names = [];
    const gone = (via) => { let v; try { v = get(via.path); } catch (e) { v = undefined; } return v !== via.val; };
    if (pop && pop.trVia && gone(pop.trVia)) closePop();
    for (const [id, t] of [...trEdits]) {
      if (t.via && gone(t.via)) { trRestore(id, t.prev || null); names.push(langName(t.lang)); }
    }
    if (names.length) trChanged();
    return [...new Set(names)];
  }

  // Texten på huvudspråket har ändrats: finns den översatt? Har bara siffror bytts (pris, tid, år) och går att byta
  // på alla språk byts de direkt, med en notis. Annars kommer rutan med språken upp.
  async function offerTranslations(path, old, val) {
    const key = i18nKey(path);
    const texts = {};
    for (const t of trEdits.values()) if (t.key === key) texts[t.lang] = t.val;
    let d;
    try { d = await api('i18n_editor_field', { key, old, new: val, texts }); } catch (e) { return; }
    if (!d.langs.length || get(path) !== val) return;
    d.val = val;
    if (d.pure && !d.pairs.length && !d.unsure.length) return;   // bara skrivsättet (1 500 → 1500)
    const before = d.langs.map(l => [l.code + '|' + key, trEdits.get(l.code + '|' + key) || null]);
    const undoAll = () => { for (const [id, prev] of before) trRestore(id, prev); trChanged(); };
    if (d.pure && d.langs.every(l => l.auto && !l.missing.length)) {
      for (const l of d.langs) {
        const prev = trEdits.get(l.code + '|' + key) || null;
        setTr(l.code, key, l.saved, l.auto, path, { path, val });
        const t = trEdits.get(l.code + '|' + key);
        if (t) t.prev = prev;
      }
      const nums = d.pairs.map(p => p[0] + ' → ' + p[1]).join(', ');
      toast(`${nums} är ändrat också på ${d.langs.map(l => l.name).join(' och ')}.`, false, '', [
        ['Visa språken', () => trPanel(path, d, undoAll)],
        ['Bara svenska', () => { undoAll(); toast('Bara den svenska texten ändrades.'); }]]);
      return;
    }
    // Håller redaktören på med något annat (har börjat skriva i en annan text) visas en notis i stället för rutan.
    if (editing || pop) { toast('Texten finns på fler språk.', false, '', [['Ändra dem också', () => trPanel(path, d, undoAll)]]); return; }
    trPanel(path, d, undoAll);
  }

  function trPanel(path, d, undoAll) {
    // Ändringen på svenska kan ha ångrats sedan notisen visades.
    if (get(path) !== d.val) return toast('Den svenska ändringen är ångrad, så det finns inget att översätta.', true);
    const anchor = findField(path) || bar;
    const rows = d.langs.map(l => {
      const cur = trEdits.get(l.code + '|' + d.key);
      const value = cur ? cur.val : (l.auto || l.text);
      const notes = [];
      if (l.auto && !l.missing.length) notes.push('Siffrorna är bytta automatiskt' + (d.pure ? '.' : ' – kontrollera resten av texten.'));
      if (l.missing.length) notes.push('Hittade inte ' + l.missing.join(', ') + ' i översättningen – ändra själv.');
      if (!d.pure && !l.auto) notes.push('Mer än siffror har ändrats på svenska – skriv om översättningen.');
      if (l.stale) notes.push('Översättningen var redan äldre än den svenska texten.');
      if (!l.published) notes.push('Språket visas inte på webbplatsen än.');
      return `<div class="cms-tr" data-lang="${escapeHtml(l.code)}">
        <label class="cms-l">${escapeHtml(l.name)}</label>
        <textarea class="cms-in" rows="${value.length > 90 || value.includes('\n') ? 4 : 2}"></textarea>
        ${notes.length ? `<p class="cms-hint">${notes.map(escapeHtml).join(' ')}</p>` : ''}
      </div>`;
    }).join('');
    const box = openPop(anchor, `<label class="cms-l">Samma text på andra språk</label>
      <p class="cms-hint" style="margin-top:0">Ändra översättningarna också, så att de säger samma sak. De publiceras tillsammans med den svenska texten.</p>
      ${rows}
      <div class="cms-row"><button class="cms-btn" data-x="later" title="Översättningarna visas som ändrade under Språk tills någon har sett över dem.">Senare</button><button class="cms-btn cms-pri" data-x="ok">Ändra på alla språk</button></div>`, 460);
    pop.trVia = { path, val: d.val };
    const tas = [...box.querySelectorAll('textarea')];
    let typed = false;
    tas.forEach((ta, i) => {
      const l = d.langs[i];
      const cur = trEdits.get(l.code + '|' + d.key);
      ta.value = cur ? cur.val : (l.auto || l.text);
      ta.addEventListener('input', () => { typed = true; });
      ta.addEventListener('keydown', (e) => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); ok(); } });
    });
    const first = tas.find((ta, i) => !d.langs[i].auto || d.langs[i].missing.length) || tas[0];
    first.focus();
    const later = () => { closePop(); undoAll(); toast('Bara den svenska texten ändrades. Översättningarna kan ses över under Språk.'); };
    function ok() {
      if (get(path) !== d.val) { closePop(); return toast('Den svenska ändringen är ångrad, så översättningarna ändrades inte.', true); }
      const multi = d.langs.map((l, i) => clean(tas[i].value, l.text.includes('\n') || tas[i].value.includes('\n')));
      const empty = multi.findIndex(t => !t);
      if (empty >= 0) { tas[empty].focus(); return toast('Översättningen kan inte vara tom.', true); }
      closePop();
      d.langs.forEach((l, i) => {
        const cur = trEdits.get(l.code + '|' + d.key);
        // via: ångras den svenska ändringen ångras översättningen också (prev = som det var före rutan).
        if ((cur ? cur.val : l.saved) === multi[i]) return;
        const prev = cur && cur.via && cur.via.val === d.val ? cur.prev || null : cur || null;
        setTr(l.code, d.key, l.saved, multi[i], path, { path, val: d.val });
        const t = trEdits.get(l.code + '|' + d.key);
        if (t) t.prev = prev;
      });
      toast('Ändrat på ' + d.langs.map(l => l.name).join(' och ') + '. Publicera när du är klar.');
    }
    box.querySelector('[data-x=ok]').onclick = ok;
    box.querySelector('[data-x=later]').onclick = later;
    // Klick utanför stänger inte rutan när man har börjat skriva, så att inget försvinner av misstag.
    pop.onClose = pop.onCancel = () => {
      if (!typed) { closePop(); return; }
      box.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(6px)' }, { transform: 'translateX(0)' }], 220);
    };
  }

  // ---- Redigering på en översatt sida (2.5) ----
  // Kör fn med window.SITE = huvudspråket (t.ex. för att lägga utkastets ändringar ovanpå), sedan tillbaka till sidans språk.
  function onSv(fn) {
    if (!trMode) return fn();
    const o = window.SITE;
    window.SITE = svSite;
    try { return fn(); } finally { svSite = window.SITE; window.SITE = o; }
  }
  function trOverlay() {
    const s = clone(svSite);
    const put = (key, text) => {
      const p = keyPath(key);
      if (!p) return;
      const ks = parse(p), last = ks.pop();
      ks.reduce((o, k) => o[k], s)[last] = text;
    };
    for (const [k, f] of Object.entries(trMode.fields)) if (f.text != null) put(k, f.text);
    for (const t of trEdits.values()) if (t.lang === trMode.code && trMode.fields[t.key]) put(t.key, t.val);
    return s;
  }
  // Fält på sidan som inte är översatta (visar huvudspråket) får en streckad ram.
  function trMark() {
    if (!trMode) return;
    document.querySelectorAll('[data-cms]').forEach(el => {
      let key;
      try { key = i18nKey(el.dataset.cms); } catch (e) { return; }
      const f = trMode.fields[key];
      const missing = !!f && f.text == null && !trEdits.has(trMode.code + '|' + key);
      el.classList.toggle('cms-tr-missing', missing);
      if (missing) el.title = 'Inte översatt än – visar svenska. Klicka för att översätta.';
      else if (el.title.startsWith('Inte översatt än')) el.removeAttribute('title');
    });
  }
  function commitTr(path, text) {
    const key = i18nKey(path);
    const f = trMode.fields[key];
    if (!f) return;
    if (!text) return toast('Texten kan inte vara tom – ändringen ångrades.', true);
    if (text === get(path)) return;
    setTr(trMode.code, key, f.text, text, path);
  }
  // Klick på något som inte är en översättningsbar text på en översatt sida. Svar: true = klicket är hanterat.
  function trClick(e) {
    const txt = e.target.closest('[data-cms]');
    const key = txt && isText(txt.dataset.cms) && typeof get(txt.dataset.cms) === 'string' ? i18nKey(txt.dataset.cms) : null;
    if (key && trMode.fields[key]) return false;
    const thing = txt || e.target.closest('[data-cms-img], [data-cms-page-btn], [data-cms-gallery-btn], [data-cms-addlink], [data-cms-blocks], [data-cms-block]');
    if (!thing) return false;
    e.preventDefault();
    e.stopPropagation();
    toast(key && trMode.skipped.has(key) ? 'Den här texten är likadan på alla språk. Ändra den på svenska.'
      : 'Här ändras bara texterna på ' + trMode.name + '. Bilder, länkar, siffror och avsnitt ändras på svenska.');
    return true;
  }
  // Adressen till en sida på samma språk som den här (sidfilen boende.php → /en/boende).
  function trPageUrl(file, code) {
    const name = file.replace(/\.(php|html)$/, '');
    return url((code ? code + '/' : '') + (name === 'index' ? '' : name) + '?edit');
  }
  // Sidans språk (<html lang>), om det är huvudspråket eller ett tillagt språk; annars ''.
  function pageLang() {
    const l = (document.documentElement.lang || '').slice(0, 2).toLowerCase();
    const i = session.i18n;
    return l && i && (l === i.main || i.langs.some(x => x.code === l)) ? l : '';
  }
  async function startTrMode(code) {
    const d = await api('i18n_editor_lang&code=' + encodeURIComponent(code));
    trMode = { code, name: d.name, published: d.published, fields: d.fields, skipped: new Set(d.skipped) };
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
    out += escapeHtml(String(text).slice(last));
    // Fetstil (1.29, config text_bold): **text** på en rad. Länkar får stå inuti.
    return session.textBold ? out.replace(RICH_BOLD, '<b>$1</b>') : out;
  }
  // Fetstil i texten: **text** utan mellanslag närmast stjärnorna, inom en rad (samma regel som webbplatsen ritar).
  const RICH_BOLD = /\*\*(?=\S)([^\n]*?\S)\*\*/g;
  // <b> blir **text** rad för rad; mellanslag i kanterna hamnar utanför stjärnorna, och stjärnor inuti tas bort.
  function boldText(inner) {
    return inner.replace(/\*\*/g, '').split('\n').map(l => {
      const m = /^(\s*)(.*?)(\s*)$/.exec(l);
      return m[2] ? `${m[1]}**${m[2]}**${m[3]}` : l;
    }).join('\n');
  }
  function richFromHtml(node) {
    let out = '';
    node.childNodes.forEach(n => {
      if (n.nodeType === 3) out += n.nodeValue;
      else if (n.nodeName === 'BR') out += '\n';
      else if (n.nodeName === 'A' && n.dataset.href) out += `[${n.textContent.replace(/[\[\]\n]/g, ' ').trim()}](${n.dataset.href})`;
      else if (/^(DIV|P)$/.test(n.nodeName)) out += (out && !out.endsWith('\n') ? '\n' : '') + richFromHtml(n);
      else if (session.textBold && /^(B|STRONG)$/.test(n.nodeName)) out += boldText(richFromHtml(n));
      else out += richFromHtml(n);
    });
    return out;
  }
  // Redigera på plats (1.25), som fälten i Doer: texten blir en skrivruta där den står (tunn ram, texten flyttar sig inte),
  // utan Spara-knapp. Klick utanför, Tab eller Ctrl+Enter sparar, Esc ångrar. Text med länkar (data-cms-links) får knappen
  // Länk under rutan. Används också för flerradig text (data-cms-multiline). Knapptexter ändras i en ruta (startPopoverText).
  // Fetstil (1.29): markeringen blir <b> (eller tillbaka), som richFromHtml sparar som **text**. Ctrl+B gör samma sak;
  // där fetstil inte finns stoppas Ctrl+B, så att webbläsaren inte lägger in en <b> som ändå inte sparas.
  function toggleBold() {
    document.execCommand('styleWithCSS', false, false);
    document.execCommand('bold');
  }
  function boldKey(e, allowed) {
    if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'b') return false;
    e.preventDefault();
    if (allowed && session.textBold) toggleBold();
    return true;
  }
  function startPlaceText(el, links, ev) {
    const path = el.dataset.cms;
    const old = get(path);
    const nodes = [...el.childNodes];
    el.innerHTML = links ? richToHtml(old) : escapeHtml(String(old));
    el.classList.add('cms-place');
    el.contentEditable = 'true';
    el.spellcheck = true;
    const tools = document.createElement('div');
    tools.className = 'cms-place-tools';
    tools.innerHTML = `
      <div class="cms-place-row">
        ${links ? '<button type="button" class="cms-btn" data-x="link" title="Markera text och tryck här för att göra den till en länk">🔗 Länk</button>' : ''}
        ${links && session.textBold ? '<button type="button" class="cms-btn" data-x="bold" title="Markera text och tryck här för fetstil, t.ex. en liten rubrik i texten (Ctrl+B). Tryck igen för att ta bort den."><b>F</b> Fetstil</button>' : ''}
        <span class="cms-hint">Klicka utanför för att spara · Esc ångrar</span>
      </div>
      ${links ? `<div class="cms-rich-form" hidden>
        <label class="cms-l">Länken går till</label>
        <select class="cms-in" data-f="page"><option value="">Välj en sida…</option>${linkPages().map(([v, l]) => `<option value="${escapeHtml(v)}">${escapeHtml(l)}</option>`).join('')}<option value="-">En annan webbplats, e-post eller telefon…</option></select>
        <input class="cms-in" data-f="url" type="text" placeholder="https://…, e-postadress eller telefonnummer" hidden>
        <p class="cms-err"></p>
        <div class="cms-row"><button type="button" class="cms-btn cms-danger" data-x="unlink" hidden>Ta bort länken</button><span class="cms-grow"></span>
          <button type="button" class="cms-btn" data-x="lcancel">Avbryt</button><button type="button" class="cms-btn cms-pri" data-x="lok">Lägg in länken</button></div>
      </div>` : ''}`;
    document.body.appendChild(tools);
    const place = () => {
      const r = el.getBoundingClientRect();
      const w = Math.min(Math.max(r.width, 320), innerWidth - 16);
      tools.style.width = w + 'px';
      tools.style.left = (Math.max(8, Math.min(r.left, innerWidth - w - 8)) + scrollX) + 'px';
      tools.style.top = (r.bottom + scrollY + 6) + 'px';
    };
    place();
    addEventListener('resize', place);
    // Knapparna tar inte fokus från texten (markeringen ligger kvar när man trycker Länk); listan och adressfältet gör det.
    tools.addEventListener('mousedown', (e) => { if (!e.target.closest('select, input')) e.preventDefault(); });

    el.focus();
    const s0 = getSelection(), r0 = ev && caretAt(ev.clientX, ev.clientY);
    s0.removeAllRanges();
    if (r0 && el.contains(r0.startContainer)) s0.addRange(r0);
    else { const end = document.createRange(); end.selectNodeContents(el); end.collapse(false); s0.addRange(end); }

    const value = () => clean(richFromHtml(el), true);
    const update = () => { set(path, value() || old); rerender(); place(); };
    el.addEventListener('input', update);
    const onKey = (e) => {
      e.stopPropagation();
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); done(true); return; }
      if (e.key === 's' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); done(true); if (dirty()) saveClick(); return; }
      if (boldKey(e, links)) return;
      if (e.key === 'Enter') { e.preventDefault(); document.execCommand('insertLineBreak'); }
      if (e.key === 'Escape') { e.preventDefault(); done(false); }
    };
    el.addEventListener('keydown', onKey);
    // Klistra in som vanlig text, så att formatering från Word eller webben inte följer med.
    const onPaste = (e) => { e.preventDefault(); document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain')); };
    el.addEventListener('paste', onPaste);

    let range = null, editingLink = null;
    const form = tools.querySelector('.cms-rich-form');
    const onChip = (e) => {
      const a = e.target.closest('a.cms-rl');
      if (!a || !form) return;
      e.preventDefault();
      editingLink = a;
      range = null;
      openForm(a.dataset.href);
    };
    el.addEventListener('click', onChip);
    const boldBtn = tools.querySelector('[data-x=bold]');
    if (boldBtn) boldBtn.onclick = () => {
      const s = getSelection();
      if (!s.rangeCount || s.isCollapsed || !el.contains(s.anchorNode)) return toast('Markera först texten som ska bli fet.');
      toggleBold();
    };
    let sel, url, unlink, err;
    function openForm(target) {
      form.hidden = false;
      err.textContent = '';
      const isPage = target && linkPages().some(p => p[0] === target);
      sel.value = !target ? '' : isPage ? target : '-';
      url.hidden = sel.value !== '-';
      url.value = isPage ? '' : (target || '').replace(/^mailto:|^tel:/, '');
      unlink.hidden = !editingLink;
      (sel.value === '-' ? url : sel).focus();
      place();
    }
    const closeForm = () => { form.hidden = true; range = null; editingLink = null; el.focus(); };
    if (form) {
      sel = form.querySelector('[data-f=page]'); url = form.querySelector('[data-f=url]'); unlink = form.querySelector('[data-x=unlink]'); err = form.querySelector('.cms-err');
      sel.onchange = () => { url.hidden = sel.value !== '-'; if (!url.hidden) url.focus(); };
      tools.querySelector('[data-x=link]').onclick = () => {
        const s = getSelection();
        if (!s.rangeCount || s.isCollapsed || !el.contains(s.anchorNode)) return toast('Markera först texten som ska bli en länk.');
        range = s.getRangeAt(0);
        if (range.toString().includes('\n') || range.cloneContents().querySelector('a, br')) { range = null; return toast('En länk kan bara vara text på en rad, utan andra länkar i.', true); }
        editingLink = null;
        openForm('');
      };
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
          range = null;
          // Markören efter länken, så att det man skriver sedan inte ersätter den.
          el.focus();
          const after = document.createRange();
          after.setStartAfter(a);
          after.collapse(true);
          getSelection().removeAllRanges();
          getSelection().addRange(after);
        }
        form.hidden = true;
        editingLink = null;
        update();
      };
      form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); form.querySelector('[data-x=lok]').click(); }
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closeForm(); }
      });
    }
    // Fokus lämnar texten (Tab, eller klick någon annanstans) – utom till länkrutan under: spara.
    const onOut = (e) => { if (!e.relatedTarget || !tools.contains(e.relatedTarget)) setTimeout(() => { if (!tools.contains(document.activeElement) && document.activeElement !== el) done(true); }, 0); };
    el.addEventListener('focusout', onOut);

    const state = { place: true, el, span: el, path, finish: (keep) => done(keep) };
    editing = state;
    function done(keep) {
      if (editing !== state) return;
      editing = null;
      const text = value();
      el.removeEventListener('input', update);
      el.removeEventListener('keydown', onKey);
      el.removeEventListener('paste', onPaste);
      el.removeEventListener('click', onChip);
      el.removeEventListener('focusout', onOut);
      removeEventListener('resize', place);
      el.removeAttribute('contenteditable');
      el.classList.remove('cms-place');
      tools.remove();
      getSelection().removeAllRanges();
      set(path, old);
      // Oförändrat: sidans egen återgivning (listor, länkar) kommer tillbaka. Ändrat: förhandsvisningen (server-sync).
      el.replaceChildren(...nodes);
      if (keep && text !== String(old)) commitValue(path, text, false);
      else rerender();
    }
  }

  // ---- Block (modulen block, 1.25) ----
  // Listor som redaktören får lägga till, flytta och ta bort avsnitt i (session.blockLists, från 'block_lists' i
  // config.php). Webbplatsen märker listan med data-cms-blocks="<sökväg>" och varje avsnitt med data-cms-block="<index>".
  // Servern ritar avsnitten, så efter en sådan ändring sparas utkastet och sidan laddas om (där ritas utkastet).
  const patternRe = (p) => new RegExp('^' + p.split('.').map(x => x === '*' ? '[^.]+' : x === '#' ? '\\d+' : x.replace(/[.*+?^${}()|[\]\\-]/g, '\\$&')).join('\\.') + '$');
  const isBlockList = (path) => (session.blockLists || []).some(p => patternRe(p).test(path));
  // Ändrar sökvägen hur sidan är uppbyggd (avsnitten, knapparna eller raderna i ett avsnitt), så att servern måste rita om den?
  const ROW_KEYS = 'links|rows|items|list|pages|images';
  function blockStructure(path) {
    const m = new RegExp('^(.+?)(?:\\.(\\d+)\\.(?:' + ROW_KEYS + '))?$').exec(path);
    return !!m && isBlockList(m[1]) && !!document.querySelector(`[data-cms-blocks="${CSS.escape(m[1])}"]`);
  }
  async function saveAndReload(msg, focus) {
    try { await saveServer(true); await swapBlocks(msg, focus); }
    catch (e) { toast('Kunde inte spara: ' + e.message + ' Ladda om sidan för att se ändringen.', true); }
  }

  // Rita om avsnitten utan att ladda om sidan: hämta sidan igen (servern ritar utkastet i redigeringsläget) och byt ut
  // listorna med avsnitt. Sidan står kvar där den var. Går det inte laddas sidan om.
  async function swapBlocks(msg, focus) {
    try {
      const r = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store' });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
      const pairs = [...document.querySelectorAll('[data-cms-blocks]')].map(c => [c, doc.querySelector(`[data-cms-blocks="${CSS.escape(c.dataset.cmsBlocks)}"]`)]);
      if (!pairs.length || pairs.some(([, n]) => !n)) throw new Error('avsnitten saknas');
      var before = blockRects();
      pairs.forEach(([c, n]) => c.replaceWith(document.adoptNode(n)));
    } catch (e) { return reloadWith(msg, focus); }
    rerender();
    blockControls();
    galleryButtons();
    pageButtons();
    animateBlocks(before);
    if (msg) toast(msg);
    focusBlock(focus, false);
  }
  // Små animationer när avsnitten ritas om: ett nytt tonar in, ett flyttat glider till sin nya plats (FLIP). Avsnitten
  // känns igen på innehållet, så det fungerar också vid Ångra. Inga animationer för den som valt minskad rörelse.
  const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
  const blockEls = () => [...document.querySelectorAll('[data-cms-blocks] [data-cms-block]')];
  function blockKey(el) {
    const parts = [...el.childNodes].filter(n => !(n.classList && n.classList.contains('cms-blk-bar')));
    return parts.map(n => n.textContent).join('').replace(/\s+/g, ' ').trim().slice(0, 400)
      + '|' + [...el.querySelectorAll('img')].map(i => i.getAttribute('src')).join(',');
  }
  function blockRects() {
    const m = new Map();
    for (const el of blockEls()) { const k = blockKey(el); if (!m.has(k)) m.set(k, el.getBoundingClientRect().top); }
    return m;
  }
  function animateBlocks(before) {
    if (!before || calm() || !Element.prototype.animate) return;
    for (const el of blockEls()) {
      const k = blockKey(el);
      if (!before.has(k)) {
        el.animate([{ opacity: 0, transform: 'translateY(-10px)' }, { opacity: 1, transform: 'none' }], { duration: 320, easing: 'ease-out' });
        continue;
      }
      const dy = before.get(k) - el.getBoundingClientRect().top;
      if (Math.abs(dy) > 1) el.animate([{ transform: `translateY(${dy}px)` }, { transform: 'none' }], { duration: 300, easing: 'cubic-bezier(.2,.7,.3,1)' });
      before.delete(k);
    }
  }
  // Ett avsnitt som tas bort tonar ut först.
  function fadeOut(el) {
    if (!el || calm() || !el.animate) return Promise.resolve();
    return el.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateX(16px)' }], { duration: 200, easing: 'ease-in', fill: 'forwards' })
      .finished.catch(() => {});
  }

  // Markera avsnittet (focus = [listans sökväg, index]); rulla bara dit om det inte syns.
  function focusBlock(focus, center) {
    const el = focus && document.querySelector(`[data-cms-blocks="${CSS.escape(focus[0])}"] [data-cms-block="${focus[1]}"]`);
    if (!el) return false;
    el.scrollIntoView({ block: center ? 'center' : 'nearest', behavior: center ? 'auto' : 'smooth' });
    el.classList.add('cms-focus');
    setTimeout(() => el.classList.remove('cms-focus'), 3000);
    return true;
  }
  const clone = (v) => v === undefined ? undefined : JSON.parse(JSON.stringify(v));
  const newId = () => Math.random().toString(36).slice(2, 10).replace(/^\d/, 'b');
  const BLOCK_NAMES = { text: 'Text', bild: 'Bild med text', knappar: 'Knappar', oppettider: 'Öppettider',
    faktarad: 'Faktarad', snabbfakta: 'Snabbfakta', bockar: 'Lista med bockar', pris: 'Priser', galleri: 'Bildgalleri',
    fallbar: 'Fällbar text', kort: 'Kort till andra sidor', fragor: 'Vanliga frågor', formular: 'Formulär', datum: 'Datum' };
  // Raderna i varje sort (1.27): listans namn, högsta antal, och hur en ny rad ser ut (redaktören skriver sedan på sidan).
  const BLOCK_ROWS = {
    faktarad: ['rows', 12, () => ['Rubrik', 'Värde']], pris: ['rows', 30, () => ['Vad', '0 kr']], bockar: ['list', 30, () => 'Ny punkt'],
    snabbfakta: ['items', 8, () => ({ value: '0', text: 'Text' })],
    fragor: ['items', 40, (last) => ({ q: 'Ny fråga?', a: 'Skriv svaret här.', ...(last && last.topic ? { topic: last.topic } : {}) })],
    kort: ['pages', 12, null],
  };
  // Sorterna som får läggas till i listan: sidans mall (session.templates), annars alla som webbplatsen har.
  function allowedTypes(path) {
    const ps = parse(path);
    let tpl = null;
    if (ps[0] === 'pages' && ps[1]) { try { tpl = get('pages.' + ps[1] + '.template'); } catch (e) { tpl = null; } }
    const t = tpl && session.templates && session.templates[tpl];
    return (t && t.blocks) || session.blockTypes || ['text', 'bild', 'knappar', 'oppettider'];
  }
  const BUTTONS_MAX = 6;

  // Ändringarna inuti listan (en text i ett avsnitt) sedan förra ändringen av hela listan slås ihop med nästa, så att
  // Ångra inte hamnar i fel avsnitt när avsnitten har flyttats. Varje ändring av hela listan (lägga till, flytta, ta
  // bort) är ett eget steg att ångra. Svar: listan som den var före ändringarna inuti.
  function foldList(path) {
    const sub = undo.filter(u => u.path.startsWith(path + '.'));
    const box = { v: clone(get(path)) };
    for (const u of sub.slice().reverse()) {
      const ks = ['v', ...parse(u.path.slice(path.length + 1)).filter(k => k !== '')];
      const last = ks.pop();
      const o = ks.reduce((o, k) => (o == null ? o : o[k]), box);
      if (o == null) continue;
      if (u.old === undefined) delete o[last]; else o[last] = clone(u.old);
    }
    undo = undo.filter(u => !sub.includes(u));
    return box.v;
  }

  // Ändra en lista (avsnitten, eller knapparna i ett avsnitt), spara utkastet och rita om sidan.
  async function blockChange(path, fn, msg, focus) {
    if (editing) finishInline(true);
    closePop();
    const undo0 = undo.slice(), cur = clone(get(path));
    const orig = foldList(path);
    const next = fn(clone(cur));
    // Det första avsnittet kan inte stå bredvid något (t.ex. när avsnittet före togs bort eller flyttades).
    if (Array.isArray(next) && next[0] && next[0].bredvid) { next[0] = { ...next[0] }; delete next[0].bredvid; }
    set(path, next);
    undo.push({ path, old: orig, val: clone(next) });
    saveDraft();
    updateBar();
    try { await saveServer(true); }
    catch (e) {
      // Servern godtog inte ändringen (t.ex. en ogiltig adress): ta tillbaka den.
      if (e.status === 422) { set(path, cur); undo = undo0; saveDraft(); updateBar(); saveError(e, 'Kunde inte ändra'); }
      else toast('Kunde inte spara: ' + e.message + ' Ändringen finns kvar – försök igen med Spara.', true);
      return;
    }
    await swapBlocks(msg, focus);
  }

  function blockControls() {
    for (const c of document.querySelectorAll('[data-cms-blocks]')) {
      const path = c.dataset.cmsBlocks;
      if (c.dataset.cmsBlocksOn || !isBlockList(path) || !Array.isArray(get(path))) continue;
      c.dataset.cmsBlocksOn = '1';
      const blocks = [...c.querySelectorAll('[data-cms-block]')].filter(b => b.closest('[data-cms-blocks]') === c);
      const add = (at) => {
        const d = document.createElement('div');
        d.className = 'cms-blk-add';
        d.innerHTML = `<button type="button" data-blk-add="${at}" data-blk-path="${escapeHtml(path)}">+ Lägg till</button>`;
        return d;
      };
      // Avsnitt bredvid varandra (1.29) står i en rad som webbplatsen ritar: + Lägg till hamnar före och efter raden,
      // inte mellan spalterna. top(b) = det som står direkt i listan (raden, eller avsnittet självt).
      const top = (b) => { let n = b; while (n.parentElement && n.parentElement !== c) n = n.parentElement; return n; };
      const MAX_SIDE = 3;
      c.insertBefore(add(0), blocks[0] ? top(blocks[0]) : null);
      blocks.forEach((b, n) => {
        const i = +b.dataset.cmsBlock;
        const list_ = get(path), blk = list_[i] || {};
        // Hur många avsnitt raden har (avsnittet och de som står bredvid före och efter det).
        let a0 = i, a1 = i;
        while (a0 > 0 && (list_[a0] || {}).bredvid) a0--;
        while ((list_[a1 + 1] || {}).bredvid) a1++;
        // Skulle raden bli för bred om avsnittet ställdes bredvid avsnittet före?
        let p0 = i - 1;
        while (p0 > 0 && (list_[p0] || {}).bredvid) p0--;
        const sideFull = !blk.bredvid && a1 - p0 + 1 > MAX_SIDE;
        const t = document.createElement('div');
        t.className = 'cms-blk-bar';
        t.innerHTML = `<button type="button" data-blk="up" title="Flytta upp"${n === 0 ? ' disabled' : ''}>↑</button>`
          + `<button type="button" data-blk="down" title="Flytta ner"${n === blocks.length - 1 ? ' disabled' : ''}>↓</button>`
          + ((get(path)[i] || {}).type === 'oppettider' ? `<button type="button" data-blk="tider" title="Vilka öppettider avsnittet visar">🕒 Vilka tider?</button>` : '')
          + (session.blockSide && i > 0 ? (blk.bredvid
            ? `<button type="button" data-blk="side" title="Visa avsnittet under avsnittet före i stället för bredvid">↓ Under</button>`
            : `<button type="button" data-blk="side"${sideFull ? ' disabled title="En rad har högst ' + MAX_SIDE + ' spalter"' : ' title="Visa avsnittet i en spalt bredvid avsnittet före"'}>⇤ Bredvid</button>`) : '')
          + (session.blockHide ? (blk.dold
            ? `<button type="button" data-blk="hide" class="cms-blk-visa" title="Visa avsnittet för besökarna igen">👁 Visa</button>`
            : `<button type="button" data-blk="hide" title="Dölj avsnittet för besökarna. Det ligger kvar här, så att du kan visa det igen.">Dölj</button>`) : '')
          + `<button type="button" data-blk="del" title="Ta bort avsnittet">Ta bort</button>`;
        // Dolt avsnitt (1.33): blekt, med en lapp, så att det syns att besökarna inte ser det.
        b.classList.toggle('cms-blk-dold', !!(session.blockHide && blk.dold));
        if (session.blockHide && blk.dold && !b.querySelector(':scope > .cms-blk-doldlapp')) {
          const lapp = document.createElement('div');
          lapp.className = 'cms-blk-doldlapp';
          lapp.textContent = 'Dolt för besökarna. Tryck 👁 Visa när det ska synas.';
          b.prepend(lapp);
        }
        t.dataset.blkPath = path;
        t.dataset.blkI = i;
        b.prepend(t);
        const host = top(b);
        if (host === b || i === a1) host.after(add(i + 1));
        // + på högerkanten: lägg till ett avsnitt bredvid (högst MAX_SIDE i en rad).
        if (session.blockSide && i === a1 && a1 - a0 + 1 < MAX_SIDE) {
          const s = document.createElement('button');
          s.type = 'button';
          s.className = 'cms-blk-side';
          s.dataset.blkSide = i + 1;
          s.dataset.blkPath = path;
          s.title = 'Lägg till ett avsnitt bredvid, t.ex. text på ena sidan och en bild på den andra';
          s.setAttribute('aria-label', 'Lägg till ett avsnitt bredvid');
          s.textContent = '+';
          b.appendChild(s);
        }
      });
    }
    // Raderna i ett avsnitt (1.27, data-cms-rows="<sökväg>", varje rad data-cms-row="<index>"): ↑ och × på raden,
    // "+ Rad" efter listan. En rad i en tabell får knapparna i sista cellen, och "+ Rad" hamnar efter tabellen.
    for (const c of document.querySelectorAll('[data-cms-rows]')) {
      const path = c.dataset.cmsRows;
      if (c.dataset.cmsRowsOn || !blockStructure(path) || !Array.isArray(get(path))) continue;
      c.dataset.cmsRowsOn = '1';
      const spec = BLOCK_ROWS[rowsType(path)];
      if (!spec) continue;
      const n = get(path).length;
      [...c.querySelectorAll('[data-cms-row]')].filter(r => r.closest('[data-cms-rows]') === c).forEach(r => {
        const host = r.tagName === 'TR' ? r.lastElementChild : r;
        if (!host) return;
        if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
        const t = document.createElement('span');
        t.className = 'cms-row-bar';
        t.dataset.rowPath = path;
        t.dataset.rowI = r.dataset.cmsRow;
        t.innerHTML = `<button type="button" data-row="up" title="Flytta upp"${+r.dataset.cmsRow === 0 ? ' disabled' : ''}>↑</button>`
          + `<button type="button" data-row="del" title="${n <= 1 ? 'Ett avsnitt har minst en rad. Ta bort hela avsnittet i stället.' : 'Ta bort raden'}"${n <= 1 ? ' disabled' : ''}>×</button>`;
        host.appendChild(t);
      });
      if (n >= spec[1]) continue;
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'cms-btn-add cms-row-add';
      b.dataset.rowAdd = path;
      b.textContent = rowsType(path) === 'kort' ? '+ Sida' : rowsType(path) === 'fragor' ? '+ Fråga' : '+ Rad';
      const after = /^(TBODY|TABLE|UL|OL|DL)$/.test(c.tagName) ? (c.closest('table') || c) : null;
      if (after) after.after(b); else c.appendChild(b);
    }
    // "+ Knapp" i knappavsnitten (data-cms-buttons="<sökväg till links>").
    for (const c of document.querySelectorAll('[data-cms-buttons]')) {
      if (c.dataset.cmsButtonsOn || !blockStructure(c.dataset.cmsButtons)) continue;
      c.dataset.cmsButtonsOn = '1';
      if ((get(c.dataset.cmsButtons) || []).length >= BUTTONS_MAX) continue;
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'cms-btn-add';
      b.dataset.btnAdd = c.dataset.cmsButtons;
      b.textContent = '+ Knapp';
      c.appendChild(b);
    }
  }

  function blockClick(e) {
    const t = e.target.closest('.cms-blk-bar button, .cms-blk-add button, .cms-blk-side, [data-btn-add], [data-cms-buttons] [data-cms-button], .cms-row-bar button, [data-row-add]');
    if (!t) return false;
    e.preventDefault();
    e.stopPropagation();
    if (editing) finishInline(true);
    if (t.dataset.row || t.dataset.rowAdd) return rowClick(t), true;
    if (t.dataset.blk) {
      const bar_ = t.closest('.cms-blk-bar'), path = bar_.dataset.blkPath, i = +bar_.dataset.blkI;
      const list = get(path), title = (list[i] && list[i].title) || '';
      if (t.dataset.blk === 'tider') return startHoursChoice(t, path, i), true;
      if (t.dataset.blk === 'side') {
        const on = !list[i].bredvid;
        blockChange(path, l => { const b = { ...l[i] }; if (on) b.bredvid = true; else delete b.bredvid; l[i] = b; return l; },
          on ? 'Avsnittet står bredvid avsnittet före. I mobilen hamnar de under varandra.' : 'Avsnittet står under avsnittet före.', [path, i]);
        return true;
      }
      if (t.dataset.blk === 'hide') {
        const on = !list[i].dold;
        blockChange(path, l => { const b = { ...l[i] }; if (on) b.dold = true; else delete b.dold; l[i] = b; return l; },
          on ? 'Avsnittet är dolt för besökarna när du publicerar. Det ligger kvar här, så att du kan visa det igen.' : 'Avsnittet syns för besökarna när du publicerar.', [path, i]);
        return true;
      }
      if (t.dataset.blk === 'del') {
        if (!confirm('Ta bort avsnittet' + (title ? ' "' + title + '"' : '') + '?\n\nDet försvinner från sidan när du publicerar. Ångra tar tillbaka det.')) return true;
        const el = t.closest('[data-cms-block]');
        fadeOut(el).then(() =>
          blockChange(path, l => l.filter((_, j) => j !== i), 'Avsnittet är borttaget. Ångra tar tillbaka det.', [path, Math.max(0, i - 1)]))
          .then(() => { if (el.isConnected && el.getAnimations) el.getAnimations().forEach(a => a.cancel()); });   // gick inte: visa det igen
      } else {
        const to = t.dataset.blk === 'up' ? i - 1 : i + 1;
        blockChange(path, l => { [l[i], l[to]] = [l[to], l[i]]; return l; }, 'Avsnittet är flyttat.', [path, to]);
      }
    } else if (t.dataset.blkSide !== undefined) startAddBlock(t, t.dataset.blkPath, +t.dataset.blkSide, null, true);
    else if (t.dataset.blkAdd !== undefined) startAddBlock(t, t.dataset.blkPath, +t.dataset.blkAdd);
    else if (t.dataset.btnAdd) startButton(t, t.dataset.btnAdd, (get(t.dataset.btnAdd) || []).length);
    else startButton(t, t.closest('[data-cms-buttons]').dataset.cmsButtons, +t.dataset.cmsButton);
    return true;
  }

  // Sorten på avsnittet som listan på sökvägen hör till (pages.x.sections.2.rows → sections[2].type).
  function rowsType(path) {
    const m = new RegExp('^(.+)\\.(\\d+)\\.(?:' + ROW_KEYS + ')$').exec(path);
    return m ? ((get(m[1]) || [])[+m[2]] || {}).type || 'text' : '';
  }
  const rowsFocus = (path) => { const m = /^(.+)\.(\d+)\.[a-z]+$/.exec(path); return m ? [m[1], +m[2]] : null; };
  function rowClick(t) {
    if (t.dataset.rowAdd) {
      const path = t.dataset.rowAdd, list = get(path) || [], spec = BLOCK_ROWS[rowsType(path)];
      if (!spec) return;
      if (!spec[2]) return startPagePick(t, path);
      const row = spec[2](list[list.length - 1]);
      return blockChange(path, l => { l.push(row); return l; }, 'Raden är tillagd. Klicka på texten för att skriva i den.', rowsFocus(path));
    }
    const bar_ = t.closest('.cms-row-bar'), path = bar_.dataset.rowPath, i = +bar_.dataset.rowI;
    if (t.dataset.row === 'del') {
      if (!confirm('Ta bort raden?\n\nÅngra tar tillbaka den.')) return;
      blockChange(path, l => l.filter((_, j) => j !== i), 'Raden är borttagen. Ångra tar tillbaka den.', rowsFocus(path));
    } else if (i > 0) blockChange(path, l => { [l[i - 1], l[i]] = [l[i], l[i - 1]]; return l; }, 'Raden är flyttad.', rowsFocus(path));
  }
  // Sidorna som kan bli kort (bara webbplatsens egna sidor, med namn).
  const cardPages = () => linkPages().filter(([v]) => /^[a-z0-9-]+$/.test(v));
  const pageSelect = (cur) => `<select class="cms-in" data-f="page"><option value="">Välj en sida…</option>${cardPages().map(([v, l]) => `<option value="${escapeHtml(v)}"${v === cur ? ' selected' : ''}>${escapeHtml(l)}</option>`).join('')}</select>`;
  function startPagePick(anchor, path) {
    const box = openPop(anchor, `<label class="cms-l">Vilken sida ska få ett kort?</label>${pageSelect('')}<p class="cms-err"></p>
      <div class="cms-row"><span class="cms-grow"></span><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Lägg till</button></div>`, 340);
    const sel = box.querySelector('[data-f=page]');
    sel.focus();
    box.querySelector('[data-x=cancel]').onclick = closePop;
    box.querySelector('[data-x=ok]').onclick = () => {
      if (!sel.value) { box.querySelector('.cms-err').textContent = 'Välj en sida.'; return sel.focus(); }
      const v = sel.value;
      closePop();
      blockChange(path, l => { l.push(v); return l; }, 'Kortet är tillagt.', rowsFocus(path));
    };
  }

  // Välj vart en knapp går: en sida på webbplatsen eller en annan adress. Samma mål som länkarna i texten.
  function targetHtml() {
    return `<select class="cms-in" data-f="page"><option value="">Välj en sida…</option>${linkPages().map(([v, l]) => `<option value="${escapeHtml(v)}">${escapeHtml(l)}</option>`).join('')}<option value="-">En annan webbplats, e-post eller telefon…</option></select>
      <input class="cms-in" data-f="url" type="text" placeholder="https://…, e-postadress eller telefonnummer" hidden>`;
  }
  function targetField(box, current) {
    const sel = box.querySelector('[data-f=page]'), url = box.querySelector('[data-f=url]');
    const isPage = current && linkPages().some(p => p[0] === current);
    sel.value = !current ? '' : isPage ? current : '-';
    url.hidden = sel.value !== '-';
    url.value = isPage || !current ? '' : current.replace(/^mailto:|^tel:/, '');
    sel.onchange = () => { url.hidden = sel.value !== '-'; if (!url.hidden) url.focus(); };
    // Svar: målet, eller null (och felet i err).
    return (err) => {
      let t = sel.value === '-' ? normHref(url.value) : sel.value;
      if (!t) { err.textContent = 'Välj en sida eller skriv en adress.'; sel.focus(); return null; }
      if (t.startsWith('#/') && session.pages && Object.keys(session.pages).length) t = t.slice(2);
      if (!validTarget(t)) { err.textContent = 'Adressen ser inte ut som en länk. Skriv t.ex. https://…, en e-postadress eller ett telefonnummer.'; url.focus(); return null; }
      return t;
    };
  }

  // Ett nytt textavsnitt skrivs direkt på sidan (1.25): ett tomt avsnitt med platshållarna Rubrik och Skriv texten här,
  // där man tryckte + Lägg till. Det ser ut som sidans andra avsnitt (samma element och klasser). Klick utanför lägger till
  // det (sparas som utkast); tomt eller Esc tar bort det igen.
  function startNewText(anchor, path, at, side) {
    const box = anchor.closest('[data-cms-blocks]');
    const like = box.querySelector('[data-cms-block]');
    const h = box.querySelector('[data-cms-block] h2, [data-cms-block] h3');
    const b = box.querySelector('[data-cms-block] [data-cms-links], [data-cms-block] [data-cms-multiline]');
    const sec = document.createElement(like ? like.tagName : 'section');
    sec.className = 'cms-new-blk';
    const title = document.createElement(h ? h.tagName : 'h2');
    if (h) title.className = h.className;
    const body = document.createElement(b ? b.tagName : 'div');
    if (b) body.className = b.className;
    title.dataset.ph = 'Rubrik';
    body.dataset.ph = 'Skriv texten här…';
    for (const f of [title, body]) { f.contentEditable = 'true'; f.spellcheck = true; f.classList.add('cms-new-field'); }
    sec.append(title, body);
    // Bredvid (1.29): det nya avsnittet står till höger om avsnittet där man tryckte +. Står det inte redan i en rad
    // med spalter läggs båda i en tillfällig rad, tills webbplatsen ritar om avsnitten.
    let wrap = null, beside = null;
    if (side) {
      beside = anchor.closest('[data-cms-block]');
      if (beside.parentElement === box) {
        wrap = document.createElement('div');
        wrap.style.cssText = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:24px;align-items:start';
        beside.before(wrap);
        wrap.append(beside);
      }
      beside.after(sec);
    } else anchor.closest('.cms-blk-add').after(sec);
    const tools = document.createElement('div');
    tools.className = 'cms-place-tools';
    tools.innerHTML = '<div class="cms-place-row"><span class="cms-hint">Nytt avsnitt · Klicka utanför för att lägga till · Esc tar bort det' + (session.textBold ? ' · Ctrl+B fetstil' : '') + '</span></div>';
    document.body.appendChild(tools);
    const place = () => {
      const r = sec.getBoundingClientRect();
      tools.style.width = Math.min(Math.max(r.width, 320), innerWidth - 16) + 'px';
      tools.style.left = (Math.max(8, r.left) + scrollX) + 'px';
      tools.style.top = (r.bottom + scrollY + 6) + 'px';
    };
    place();
    if (!calm() && sec.animate) sec.animate([{ opacity: 0, transform: 'translateY(-6px)' }, { opacity: 1, transform: 'none' }], { duration: 220, easing: 'ease-out' });
    title.focus();

    const tidy = (f) => { if (!f.textContent.trim() && !f.querySelector('a')) f.innerHTML = ''; place(); };
    const onInput = (e) => tidy(e.target);
    const onKey = (e) => {
      e.stopPropagation();
      if (e.key === 'Escape') { e.preventDefault(); done(false); return; }
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); done(true); return; }
      if (boldKey(e, e.target === body)) return;
      if (e.key === 'Enter' && e.target === title) { e.preventDefault(); body.focus(); return; }
      if (e.key === 'Enter') { e.preventDefault(); document.execCommand('insertLineBreak'); }
    };
    const onPaste = (e) => {
      e.preventDefault();
      const t = (e.clipboardData || window.clipboardData).getData('text/plain');
      document.execCommand('insertText', false, e.target === title ? t.replace(/\s+/g, ' ') : t);
    };
    const onOut = () => setTimeout(() => { if (!sec.contains(document.activeElement)) done(true); }, 0);
    for (const f of [title, body]) {
      f.addEventListener('input', onInput);
      f.addEventListener('keydown', onKey);
      f.addEventListener('paste', onPaste);
      f.addEventListener('focusout', onOut);
    }
    const state = { place: true, el: sec, span: sec, path, finish: (keep) => done(keep) };
    editing = state;
    function done(keep) {
      if (editing !== state) return;
      editing = null;
      tools.remove();
      const t = title.textContent.replace(/\s+/g, ' ').trim();
      const txt = clean(richFromHtml(body), true);
      if (!keep || (!t && !txt)) {
        const gone = () => { sec.remove(); if (wrap) { wrap.before(beside); wrap.remove(); } };
        if (!calm() && sec.animate) sec.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 150 }).finished.then(gone, gone); else gone();
        return;
      }
      for (const f of [title, body]) f.removeAttribute('contenteditable');
      blockChange(path, l => { l.splice(at, 0, { id: newId(), type: 'text', title: t, body: txt, ...(side ? { bredvid: true } : {}) }); return l; },
        'Avsnittet är tillagt. Det syns för besökarna när du publicerar.', [path, at]);
    }
  }

  // Grupperna i Öppettider (1.26), för valet "Vilka tider?" i ett öppettidsavsnitt: [[namn, rubrik], …]. Namnet är
  // gruppens key, eller rubriken som namn (samma regel som oppet_nyckel i modulen oppettider).
  const hoursKey = (t) => (t || '').toLowerCase().replace(/[åä]/g, 'a').replace(/ö/g, 'o').replace(/é/g, 'e').replace(/ü/g, 'u')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 30).replace(/-+$/, '') || 'grupp';
  function hoursGroups() {
    const seen = new Map();
    for (const gs of [window.SITE.hours || [], ...(window.SITE.hoursSeasons || []).map(x => x.groups || [])])
      for (const g of gs) { const k = g.key || hoursKey(g.title); if (!seen.has(k)) seen.set(k, g.title); }
    return [...seen];
  }
  const hoursSelect = (cur) => `<label class="cms-l">Vilka tider?</label><select class="cms-in" data-f="grupp"><option value="">Alla</option>${hoursGroups().map(([k, t]) => `<option value="${escapeHtml(k)}"${k === cur ? ' selected' : ''}>${escapeHtml(t)}</option>`).join('')}</select>`;
  function startHoursChoice(anchor, path, i) {
    const cur = (get(path)[i] || {}).grupp || '';
    const box = openPop(anchor, `${hoursSelect(cur)}<p class="cms-hint">Tiderna ändras under Öppettider, inte på sidan.</p>
      <div class="cms-row"><span class="cms-grow"></span><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Klar</button></div>`, 320);
    const sel = box.querySelector('[data-f=grupp]');
    sel.focus();
    box.querySelector('[data-x=cancel]').onclick = closePop;
    box.querySelector('[data-x=ok]').onclick = () => {
      const v = sel.value;
      closePop();
      if (v === cur) return;
      blockChange(path, l => { const b = { ...l[i] }; if (v) b.grupp = v; else delete b.grupp; l[i] = b; return l; }, 'Avsnittet visar ' + (v ? sel.selectedOptions[0].textContent : 'alla tider') + '.', [path, i]);
    };
  }

  function startAddBlock(anchor, path, at, preset, side) {
    const hasHours = (session.menu || []).some(m => m.href === 'cms/page.php?m=oppettider');
    const hogtider = Array.isArray(window.SITE.hogtider) ? window.SITE.hogtider : [];
    const allowed = allowedTypes(path);
    const types = [['text', '📝', 'Rubrik och text'], ['bild', '🖼️', 'En bild med rubrik och text'],
      ['knappar', '🔘', 'Knappar till sidor eller andra webbplatser'], ...(hasHours ? [['oppettider', '🕒', 'Tiderna från Öppettider']] : []),
      ['faktarad', '📏', 'Korta fakta på en rad, t.ex. Storlek 44 m²'], ['snabbfakta', '🔢', 'Några stora siffror med text under'],
      ['bockar', '✅', 'En lista med bockar, t.ex. vad som ingår'], ['pris', '💰', 'En pristabell'],
      ['galleri', '🖼️', 'Flera bilder'], ['fallbar', '🔽', 'Text som fälls ut när man klickar på rubriken'],
      ['kort', '🗂️', 'Kort till andra sidor på webbplatsen'], ['fragor', '❓', 'Frågor och svar'],
      ...((session.forms || []).length ? [['formular', '✉️', 'Ett formulär från Formulär']] : []),
      ...(hogtider.length ? [['datum', '📅', 'När en högtid infaller']] : [])].filter(([t]) => allowed.includes(t));
    const box = openPop(anchor, `
      <label class="cms-l">${side ? 'Lägg till ett avsnitt bredvid' : 'Lägg till ett avsnitt här'}</label>
      <div class="cms-blk-typer">${types.map(([t, i, d]) => `<button type="button" class="cms-blk-typ" data-t="${t}"><b>${i} ${BLOCK_NAMES[t]}</b><span>${d}</span></button>`).join('')}</div>
      <div class="cms-blk-form" hidden></div>
      <div class="cms-row cms-blk-cancel"><button class="cms-btn" data-x="cancel">Avbryt</button></div>`, 440);
    const form = box.querySelector('.cms-blk-form');
    box.querySelector('[data-x=cancel]').onclick = closePop;
    pop.onClose = closePop;
    const add = (block, name) => blockChange(path, l => { l.splice(at, 0, { id: newId(), ...block, ...(side ? { bredvid: true } : {}) }); return l; },
      name + ' är tillagt. Det syns för besökarna när du publicerar.', [path, at]);
    const show = (type, img) => {
      box.querySelector('.cms-blk-typer').hidden = true;
      box.querySelector('.cms-blk-cancel').hidden = true;
      form.hidden = false;
      const imgHtml = type === 'bild' ? `<div class="cms-blk-img"><img src="${escapeHtml(url(img.p))}" alt=""><button type="button" class="cms-btn" data-x="img">Byt bild</button></div>
        <label class="cms-l">Bildbeskrivning</label><input class="cms-in" data-f="alt" type="text" maxlength="300" placeholder="Vad syns på bilden?">` : '';
      form.innerHTML = `<strong>${BLOCK_NAMES[type]}</strong>${imgHtml}
        <label class="cms-l">Rubrik${['text', 'bild', 'fallbar'].includes(type) ? '' : ' (kan vara tom)'}</label><input class="cms-in" data-f="title" type="text" maxlength="200">
        ${type === 'faktarad' ? `<label class="cms-l">Första raden</label><div class="cms-row"><input class="cms-in" data-f="r0" type="text" maxlength="100" placeholder="T.ex. Storlek"><input class="cms-in" data-f="r1" type="text" maxlength="200" placeholder="T.ex. 44 m²"></div><p class="cms-hint">Fler rader lägger du till efteråt med "+ Rad".</p>` : ''}
        ${type === 'pris' ? `<label class="cms-l">Första raden</label><div class="cms-row"><input class="cms-in" data-f="r0" type="text" maxlength="200" placeholder="T.ex. 3 timmar"><input class="cms-in" data-f="r1" type="text" maxlength="100" placeholder="T.ex. 2 800 kr"></div><p class="cms-hint">Fler rader lägger du till efteråt med "+ Rad". Texten under tabellen skriver du på sidan.</p>` : ''}
        ${type === 'snabbfakta' ? `<label class="cms-l">Första siffran</label><div class="cms-row"><input class="cms-in" data-f="r0" type="text" maxlength="40" placeholder="T.ex. 18"><input class="cms-in" data-f="r1" type="text" maxlength="200" placeholder="T.ex. hål"></div>` : ''}
        ${type === 'bockar' ? `<label class="cms-l">Punkterna, en per rad</label><textarea class="cms-in" data-f="list" rows="5"></textarea>` : ''}
        ${type === 'kort' ? `<label class="cms-l">Första sidan</label>${pageSelect('')}<p class="cms-hint">Kortet visar sidans bild och namn. Fler lägger du till efteråt med "+ Sida".</p>` : ''}
        ${type === 'fragor' ? `<label class="cms-l">Första frågan</label><input class="cms-in" data-f="q" type="text" maxlength="300" placeholder="T.ex. När kan vi checka in?"><label class="cms-l">Svaret</label><textarea class="cms-in" data-f="a" rows="3" maxlength="5000"></textarea>` : ''}
        ${type === 'formular' ? `<label class="cms-l">Vilket formulär?</label><select class="cms-in" data-f="form">${(session.forms || []).map(x => `<option value="${escapeHtml(x.id)}">${escapeHtml(x.title || x.id)}</option>`).join('')}</select>` : ''}
        ${type === 'datum' ? `<label class="cms-l">Vilken högtid?</label><select class="cms-in" data-f="hogtid">${hogtider.map(x => `<option value="${escapeHtml(x.id)}">${escapeHtml(x.namn || x.id)}</option>`).join('')}</select><p class="cms-hint">Datumen ändras under Högtider.</p>` : ''}
        ${type === 'galleri' ? `<p class="cms-hint">Bilderna lägger du till efteråt med knappen "Lägg till bilder" i avsnittet.</p>` : ''}
        ${type === 'text' || type === 'bild' || type === 'fallbar' ? `<label class="cms-l">Text</label><textarea class="cms-in" data-f="body" rows="5" maxlength="10000"></textarea>
          <p class="cms-hint">Tom rad = nytt stycke. Börja en rad med "• " för en punktlista. Länkar lägger du till efteråt: klicka på texten.</p>` : ''}
        ${type === 'knappar' ? `<label class="cms-l">Knapptext</label><input class="cms-in" data-f="label" type="text" maxlength="80" placeholder="T.ex. Boka bastun">
          <label class="cms-l">Knappen går till</label>${targetHtml()}<p class="cms-hint">Fler knappar lägger du till efteråt med "+ Knapp".</p>` : ''}
        ${type === 'oppettider' ? hoursSelect('') + '<p class="cms-hint">Visar tiderna från Öppettider. De ändras där, inte på sidan.</p>' : ''}
        <p class="cms-err"></p>
        <div class="cms-row"><button class="cms-btn" data-x="back">Tillbaka</button><span class="cms-grow"></span><button class="cms-btn cms-pri" data-x="add">Lägg till</button></div>`;
      const f = (n) => form.querySelector(`[data-f=${n}]`), err = form.querySelector('.cms-err');
      if (type === 'oppettider') {
        f('title').value = 'Öppettider';
        // Väljer man en grupp blir rubriken gruppens namn (om man inte har skrivit en egen).
        let auto = 'Öppettider';
        f('grupp').onchange = () => { if (f('title').value === auto) f('title').value = auto = f('grupp').value ? f('grupp').selectedOptions[0].textContent : 'Öppettider'; };
      }
      if (img) f('alt').value = img.alt || '';
      const target = type === 'knappar' ? targetField(form, '') : null;
      (f('title')).focus();
      form.querySelector('[data-x=back]').onclick = () => { form.hidden = true; box.querySelector('.cms-blk-typer').hidden = false; box.querySelector('.cms-blk-cancel').hidden = false; };
      if (type === 'bild') form.querySelector('[data-x=img]').onclick = () => pickImage(type);
      form.querySelector('[data-x=add]').onclick = () => {
        err.textContent = '';
        const title = f('title').value.replace(/\s+/g, ' ').trim();
        const body = f('body') ? clean(f('body').value, true) : '';
        if (type === 'text' && !title && !body) { err.textContent = 'Skriv en rubrik eller en text.'; return f('title').focus(); }
        if (type === 'text') return add({ type, title, body }, 'Avsnittet');
        if (type === 'bild') return add({ type, title, body, image: img.p, imageAlt: f('alt').value.replace(/\s+/g, ' ').trim() }, 'Bilden');
        if (type === 'oppettider') return add({ type, title, ...(f('grupp').value ? { grupp: f('grupp').value } : {}) }, 'Avsnittet med öppettiderna');
        const one = (n) => (f(n) ? f(n).value.replace(/\s+/g, ' ').trim() : '');
        const need = (n, msg) => { if (one(n)) return true; err.textContent = msg; f(n).focus(); return false; };
        if (type === 'fallbar') { if (!title) { err.textContent = 'Skriv en rubrik – den är det man klickar på.'; return f('title').focus(); } return add({ type, title, body }, 'Avsnittet'); }
        if (type === 'faktarad' || type === 'pris') return need('r0', 'Skriv den första raden.') && need('r1', 'Skriv värdet på raden.') && add({ type, title, rows: [[one('r0'), one('r1')]] }, 'Avsnittet');
        if (type === 'snabbfakta') return need('r0', 'Skriv en siffra eller ett kort värde.') && add({ type, title, items: [{ value: one('r0'), text: one('r1') }] }, 'Avsnittet');
        if (type === 'bockar') {
          const list = f('list').value.split('\n').map(x => x.replace(/^[•\-–*]\s*/, '').replace(/\s+/g, ' ').trim()).filter(Boolean);
          if (!list.length) { err.textContent = 'Skriv minst en punkt.'; return f('list').focus(); }
          return add({ type, title, list }, 'Listan');
        }
        if (type === 'kort') return need('page', 'Välj en sida.') && add({ type, title, pages: [f('page').value] }, 'Korten');
        if (type === 'fragor') return need('q', 'Skriv en fråga.') && add({ type, title, items: [{ q: one('q'), a: clean(f('a').value, true) }] }, 'Frågorna');
        if (type === 'formular') return add({ type, title, form: f('form').value }, 'Formuläret');
        if (type === 'datum') return add({ type, title, hogtid: f('hogtid').value }, 'Datumet');
        if (type === 'galleri') return add({ type, title, images: [] }, 'Galleriet');
        const label = f('label').value.replace(/\s+/g, ' ').trim();
        if (!label) { err.textContent = 'Skriv en knapptext.'; return f('label').focus(); }
        const href = target(err);
        if (href) add({ type, title, links: [{ label, href }] }, 'Knappen');
      };
    };
    const pickImage = () => openLibrary({ current: '', page: parse(path)[1], onPick: (it) => startAddBlock(anchor, path, at, { type: 'bild', img: it }, side) });
    box.querySelector('.cms-blk-typer').onclick = (e) => {
      const b = e.target.closest('[data-t]');
      if (!b) return;
      if (b.dataset.t === 'bild') pickImage();
      else if (b.dataset.t === 'text') { closePop(); startNewText(anchor, path, at, side); }
      else show(b.dataset.t);
    };
    if (preset) show(preset.type, preset.img);
  }

  // En knapp i ett knappavsnitt: text och mål, flytta, ta bort. index = listans längd ger en ny knapp.
  function startButton(anchor, listPath, index) {
    const list = get(listPath) || [];
    const isNew = index >= list.length;
    const cur = list[index] || { label: '', href: '' };
    const box = openPop(anchor, `
      <label class="cms-l">Knapptext</label><input class="cms-in" data-f="label" type="text" maxlength="80">
      <label class="cms-l">Knappen går till</label>${targetHtml()}
      <p class="cms-err"></p>
      <div class="cms-row">
        ${isNew ? '' : `<button class="cms-btn" data-x="up" title="Flytta åt vänster"${index === 0 ? ' disabled' : ''}>←</button>
        <button class="cms-btn" data-x="down" title="Flytta åt höger"${index === list.length - 1 ? ' disabled' : ''}>→</button>
        <button class="cms-btn cms-danger" data-x="del"${list.length === 1 ? ' disabled title="Ett knappavsnitt har minst en knapp. Ta bort hela avsnittet i stället."' : ''}>Ta bort</button>`}
        <span class="cms-grow"></span><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">${isNew ? 'Lägg till' : 'Klar'}</button>
      </div>`, 380);
    const label = box.querySelector('[data-f=label]'), err = box.querySelector('.cms-err');
    label.value = cur.label;
    label.focus();
    label.select();
    const target = targetField(box, cur.href);
    const focus = [listPath.replace(/\.\d+\.links$/, ''), +listPath.match(/\.(\d+)\.links$/)[1]];
    const save = (fn, msg) => blockChange(listPath, fn, msg, focus);
    box.querySelector('[data-x=cancel]').onclick = closePop;
    pop.onClose = closePop;
    const ok = () => {
      err.textContent = '';
      const l = label.value.replace(/\s+/g, ' ').trim();
      if (!l) { err.textContent = 'Skriv en knapptext.'; return label.focus(); }
      const h = target(err);
      if (!h) return;
      if (l === cur.label && h === cur.href) return closePop();
      save(x => { x[index] = { label: l, href: h }; return x; }, isNew ? 'Knappen är tillagd.' : 'Knappen är ändrad.');
    };
    box.querySelector('[data-x=ok]').onclick = ok;
    label.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); ok(); } });
    if (!isNew) {
      const move = (to) => save(x => { [x[index], x[to]] = [x[to], x[index]]; return x; }, 'Knappen är flyttad.');
      box.querySelector('[data-x=up]').onclick = () => move(index - 1);
      box.querySelector('[data-x=down]').onclick = () => move(index + 1);
      box.querySelector('[data-x=del]').onclick = () => {
        if (confirm('Ta bort knappen "' + cur.label + '"?')) save(x => x.filter((_, j) => j !== index), 'Knappen är borttagen. Ångra tar tillbaka den.');
      };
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

  // page = sidans nyckel (pages.<nyckel>): biblioteket börjar då i "Bilder på den här sidan" (1.25), t.ex. när ett
  // avsnitt med bild eller en bild i galleriet läggs till.
  function openLibrary({ current, onPick, onClose, page }) {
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
      const inFolder = (it) => !folder.value || (folder.value === '@sida' ? (it.pages || []).includes(page) : dir(it.p) === folder.value);
      const shown = items.filter(it => inFolder(it) && (!unused.checked || !it.used.length)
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
      const onPage = page ? items.filter(it => (it.pages || []).includes(page)).length : 0;
      if (onPage) folder.insertAdjacentHTML('beforeend', `<option value="@sida">Bilder på den här sidan (${onPage})</option>`);
      folder.innerHTML += dirs.map(d => `<option value="${escapeHtml(d)}">${escapeHtml(d)} (${items.filter(it => dir(it.p) === d).length})</option>`).join('');
      // Börja med bilderna på sidan, annars i mappen där den nuvarande bilden ligger (om det finns fler bilder där).
      if (onPage) folder.value = '@sida';
      else if (cur && dirs.includes(dir(cur)) && items.filter(it => dir(it.p) === dir(cur)).length > 1) folder.value = dir(cur);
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
  const isGallery = (path) => !!path && (galleryPatterns.some(re => re.test(path)) || (/\.\d+\.images$/.test(path) && blockStructure(path)));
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

  // ---- Länkmål (data-cms-page, 1.32) ----
  // En länk vars mål är en sida på webbplatsen och ligger i ett eget fält (t.ex. kortets page). Texten i länken ändras som
  // vanligt; knappen Länk i hörnet väljer en annan sida. Servern godkänner bara sidor i config 'pages' (page_keys).
  function pageButtons() {
    document.querySelectorAll('[data-cms-page]').forEach(el => {
      const path = el.dataset.cmsPage, v = get(path);
      if (typeof v !== 'string') return;
      let b = el.querySelector(':scope > .cms-page-btn');
      if (!b) {
        if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
        b = document.createElement('button');
        b.type = 'button';
        b.className = 'cms-page-btn';
        b.dataset.cmsPageBtn = path;
        el.prepend(b);
      }
      // Länkar som inte är stora kort (text, knappar, lappar): knappen ovanför, så att den inte täcker texten.
      b.classList.toggle('cms-page-btn-ovan', el.offsetHeight < 140);
      const namn = pageName(v) || v || 'ingen sida';
      b.textContent = '🔗 ' + namn;
      b.title = 'Länken går till ' + namn + '. Klicka för att välja en annan sida.';
    });
  }
  function startPageLink(anchor, path) {
    const cur = get(path) || '';
    const finns = cardPages().some(([v]) => v === cur);
    const box = openPop(anchor, `<label class="cms-l">Länken går till</label>${pageSelect(cur)}
      ${cur && !finns ? `<p class="cms-hint">Just nu: ${escapeHtml(cur)} (finns inte bland sidorna).</p>` : ''}<p class="cms-err"></p>
      <div class="cms-row"><span class="cms-grow"></span><button class="cms-btn" data-x="cancel">Avbryt</button><button class="cms-btn cms-pri" data-x="ok">Klar</button></div>`, 340);
    const sel = box.querySelector('[data-f=page]');
    sel.focus();
    box.querySelector('[data-x=cancel]').onclick = closePop;
    pop.onClose = closePop;
    const ok = () => {
      if (!sel.value) { box.querySelector('.cms-err').textContent = 'Välj en sida.'; return sel.focus(); }
      const v = sel.value;
      closePop();
      if (v === cur) return;
      change(path, cur, v);
      pageButtons();
      toast('Länken går nu till ' + (pageName(v) || v) + '.');
    };
    box.querySelector('[data-x=ok]').onclick = ok;
    box.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); ok(); }
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closePop(); }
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
      openLibrary({ current: '', page: path.startsWith('pages.') ? parse(path)[1] : undefined, onPick: (it) => add([{ image: it.p, imageAlt: it.alt || '' }]), onClose: () => { back.hidden = false; } });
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
        if (trMode) commitTr(fields[k].dataset.cms, v);
        else change(fields[k].dataset.cms, get(fields[k].dataset.cms), v);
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
    // Sidor: adresser som slutar på /, .php eller .html, eller utan filändelse (/boende, 1.29.1). Filer (.pdf, .jpg) och
    // CMS:ets egna sidor (/cms/) öppnas som de är.
    const last = url.pathname.split('/').pop();
    if (url.origin === location.origin && !/[?&]edit\b/.test(url.search) && !/\/cms\//.test(url.pathname)
      && (/(\/|\.php|\.html?)$/.test(url.pathname) || !last.includes('.')))
      url.search += (url.search ? '&' : '?') + 'edit';
    if (a.target === '_blank') open(url.href, '_blank', 'noopener');
    else location.href = url.href;
  }

  // ---- Klick på sidan ----
  function onClick(e) {
    if (e.target.closest('.cms-bar, .cms-pop, .cms-toast, .cms-modal-back, .cms-place-tools')) return;
    if (editing && editing.place) {
      if (editing.el.contains(e.target)) return;
      finishInline(true);
    }
    if (pop) { const p = pop; p.onClose ? p.onClose() : closePop(); e.preventDefault(); e.stopPropagation(); return; }
    if (editing && editing.span.contains(e.target)) { e.preventDefault(); e.stopPropagation(); return; }
    if (e.altKey) {
      // Alt+klick följer länken. Webbläsaren skulle annars ladda ner sidan (Alt+klick = spara länk).
      const a = e.target.closest('a[href]');
      if (a) { e.preventDefault(); e.stopPropagation(); followLink(a); }
      return;
    }
    if (!trMode && blockClick(e)) return;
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
    // På en översatt sida går bara texterna att ändra (2.5).
    if (trMode && trClick(e)) { if (editing) finishInline(true); return; }
    const pb = e.target.closest('[data-cms-page-btn]');
    if (pb) {
      e.preventDefault();
      e.stopPropagation();
      if (editing) finishInline(true);
      startPageLink(pb, pb.dataset.cmsPageBtn);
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
    const link = txt && !trMode && linkLabel(txt.dataset.cms);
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
      if (txt.closest('button')) startPopoverText(txt, multi);
      else if ('cmsLinks' in txt.dataset || multi) startPlaceText(txt, 'cmsLinks' in txt.dataset, e);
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
      ${trMode ? `<span class="cms-trbar" title="Här ändras texterna på ${escapeHtml(trMode.name)}. Allt annat ändras på svenska.">${escapeHtml(trMode.name)}${trMode.published ? '' : ' (visas inte än)'}</span>` : ''}
      <select class="cms-sel" aria-label="Gå till sida"></select>
      <button type="button" class="cms-count" title="Visa ändringarna som inte är publicerade"></button>
      <button class="cms-btn" data-x="undo" title="Ångra (Ctrl+Z)">Ångra</button>
      <button class="cms-btn" data-x="history">Historik</button>
      ${session.search ? '<button class="cms-btn" data-x="search" title="Sök på alla sidor (Ctrl+K)"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" style="vertical-align:-2px;margin-right:4px"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>Sök</button>' : ''}
      <button class="cms-btn" data-x="seo" title="Så syns sidan på Google – ändra titel och beskrivning">Google</button>
      <button class="cms-btn" data-x="save" title="Spara utan att publicera (Ctrl+S). Besökarna ser inget förrän du publicerar.">Spara</button>
      <button class="cms-btn cms-pri" data-x="publish">Publicera</button>
      <button class="cms-btn cms-ghost" data-x="exit">Avsluta</button>
      <button class="cms-btn cms-ghost" data-x="logout" title="Inloggad som ${escapeHtml(user)}">Logga ut</button>
      <button class="cms-news" data-x="news" hidden></button>
      <a class="cms-help-link" href="${escapeHtml(url(session.help))}" target="_blank" rel="noopener">Hjälp</a>
      <span class="cms-help">${trMode ? `Klicka på en text för att ändra den på ${escapeHtml(trMode.name)}. Streckad ram = inte översatt än.` : "Klicka på en text, bild eller länk för att ändra den."} Alt+klick följer länkar och knappar.</span>`;
    document.body.appendChild(bar);

    const sel = bar.querySelector('select');
    const files = Object.keys(session.pages || {});
    if (files.length) {
      // Webbplats med flera sidfiler ('pages' i config.php): byt fil och stanna i redigeringsläget.
      sel.innerHTML = '<optgroup label="Sidor">' + files
        .map(f => `<option value="${escapeHtml(f)}">${escapeHtml(session.pages[f])}</option>`).join('') + '</optgroup>' +
        (session.menu.length ? '<optgroup label="Mer">' + session.menu
          .map(m => `<option value="${escapeHtml(m.href)}">${escapeHtml(m.label)}</option>`).join('') + '</optgroup>' : '') +
        // Samma sida på ett annat språk, för att ändra översättningarna där (2.5). Bara på sidor som vet sitt språk (<html lang>).
        (session.i18n && session.i18n.langs.length && pageLang() ? '<optgroup label="Den här sidan på">'
          + [{ code: session.i18n.main, name: session.i18n.mainName || session.i18n.main }, ...session.i18n.langs].filter(l => l.code !== (trMode ? trMode.code : session.i18n.main))
            .map(l => `<option value="lang:${escapeHtml(l.code)}">${escapeHtml(l.name)}</option>`).join('') + '</optgroup>' : '');
      const cur = files.includes(thisFile()) ? thisFile() : (thisFile() === '' ? files[0] : null);
      if (cur) sel.value = cur;
      else sel.selectedIndex = -1;
      sel.onchange = async () => {
        const v = sel.value;
        if (cur) sel.value = cur;
        // Byter man sida sparas ändringarna först (de publiceras inte), så att de finns kvar på nästa sida (1.25).
        if (dirty()) { try { await saveServer(true); } catch (e) { saveError(e); return; } }
        const code = trMode ? trMode.code : '';
        if (v.startsWith('lang:')) { const c = v.slice(5), f = cur || thisFile(); location.href = c === session.i18n.main ? url(f + '?edit') : trPageUrl(f, c); return; }
        location.href = v.startsWith('cms/') ? url(v) : code ? trPageUrl(v, code) : url(v + '?edit');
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
    bar.querySelector('.cms-count').onclick = (e) => { if (pending().length || trList().length) showChanges(e.currentTarget); };
    bar.querySelector('[data-x=history]').onclick = (e) => showHistory(e.currentTarget);
    const sb = bar.querySelector('[data-x=search]');
    if (sb) sb.onclick = (e) => startSearch(e.currentTarget);
    bar.querySelector('[data-x=news]').onclick = showNews;
    updateNews();
    const seo = bar.querySelector('[data-x=seo]');
    const { title, desc } = seoFields();
    if (title || desc) seo.onclick = (e) => startSeo(e.currentTarget);
    else seo.remove();
    bar.querySelector('[data-x=publish]').onclick = publish;
    bar.querySelector('[data-x=save]').onclick = saveClick;
    bar.querySelector('[data-x=exit]').onclick = exit;
    bar.querySelector('[data-x=logout]').onclick = logout;
    updateBar();
  }

  function updateBar() {
    if (!bar) return;
    const n = pending().length + trList().length;
    const count = bar.querySelector('.cms-count');
    count.textContent = n ? n + (n === 1 ? ' ändring' : ' ändringar') + ' ej publicerade ▾' : 'Allt är publicerat';
    count.classList.toggle('cms-warn', n > 0);
    count.disabled = !n;
    bar.querySelector('[data-x=undo]').disabled = trMode ? !trStack.length : !undo.length;
    if (trMode) trMark();
    bar.querySelector('[data-x=publish]').disabled = !n;
    const save = bar.querySelector('[data-x=save]');
    if (!saving) {
      const d = dirty();
      save.disabled = !d;
      save.textContent = d || !n ? 'Spara' : 'Sparat ✓';
    }
    // Listan är öppen: rita om den (t.ex. efter Ångra), eller stäng den när inget är kvar.
    if (pop && pop.changes) showChanges(count, pop.changes.fel);
  }

  async function publish() {
    if (editing) finishInline(true);
    const btn = bar.querySelector('[data-x=publish]');
    btn.disabled = true;
    btn.textContent = 'Publicerar…';
    try {
      // Huvudspråket (på en översatt sida: svSite, det som ligger under översättningarna).
      const site = () => trMode ? svSite : window.SITE;
      if (pending().length) {
        let d;
        try {
          d = await api('save', { site: site(), base: version, draft: draftVer });
        } catch (e) {
          if (e.status !== 409) throw e;
          // Någon annan har publicerat eller sparat sedan sidan öppnades: hämta det senaste, lägg ändringarna ovanpå och
          // publicera igen. Fält som någon annan har ändrat tas inte med; då publiceras inget och listan visas.
          const lost = await refresh();
          if (lost.length) {
            showChanges(bar.querySelector('.cms-count'));
            toast(lostMsg(lost), true);
            return;
          }
          d = await api('save', { site: site(), base: version, draft: draftVer });
        }
        version = d.version;
        undo = [];
        draftVer = null;
      } else if (draftVer) {
        // Bara översättningar: utkastet på servern (där de låg) tas bort, de sparas strax nedan.
        const del = () => api('draft_save', { base: version, draft: draftVer, changes: [], translations: [] });
        try { await del(); } catch (e) { if (e.status !== 409) throw e; await refresh(); await del(); }
        draftVer = null;
      }
      // Översättningarna sparas efter huvudspråket, så att de räknas som översättningar av den publicerade texten (2.5).
      let lostTr = [];
      if (trList().length) {
        const r = await api('i18n_editor_save', { items: trSend() });
        lostTr = r.lost || [];
        trEdits = new Map();
        trStack = [];
      }
      if (trMode) {
        const r = await api('i18n_editor_lang&code=' + encodeURIComponent(trMode.code));
        trMode.fields = r.fields;
        window.SITE = trOverlay();
        rerender();
      }
      savedSig = sig();
      saveDraft();
      closePop();
      if (lostTr.length) toast(lostTr.length + (lostTr.length === 1 ? ' översättning' : ' översättningar') + ' sparades inte, eftersom någon annan har ändrat '
        + (lostTr.length === 1 ? 'den' : 'dem') + ' under tiden: ' + lostTr.map(t => langName(t.lang)).join(', ') + '. Allt annat är publicerat.', true);
      else toast('Publicerat! Ändringarna syns nu för besökarna.');
    } catch (e) {
      if (e.status === 401) toast('Du har blivit utloggad. Logga in i en ny flik (cms/) och klicka Publicera igen – dina ändringar finns kvar här.', true);
      else {
        // Servern säger vilket fält som inte gick (t.ex. "Tom text vid pages.x.title"): visa listan med det markerat.
        const m = /(?:vid|Fältet) ([\w\-.]+)/.exec(e.message || '');
        const fel = m ? pending().find(c => m[1] === c.path || m[1].startsWith(c.path + '.') || c.path.startsWith(m[1] + '.')) : null;
        showChanges(bar.querySelector('.cms-count'), fel ? { path: fel.path, text: e.message } : { text: e.message });
        saveError(e, 'Kunde inte publicera');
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
    if (Array.isArray(v)) kind = (el && el.matches('[data-cms-gallery]')) || /gallery/i.test(key) ? 'Galleri'
      : (el && el.matches('[data-cms-blocks]')) ? 'Avsnitten' : /^links$/.test(key) && blockStructure(path) ? 'Knappar' : 'Lista';
    else if (el && el.dataset.cmsImg === path) kind = 'Bild';
    else if (el && el.dataset.cmsPage === path) kind = 'Länk';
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
    return [...document.querySelectorAll('[data-cms], [data-cms-alt], [data-cms-img], [data-cms-gallery], [data-cms-addlink], [data-cms-blocks], [data-cms-buttons], [data-cms-page]')]
      .find(e => e.dataset.cms === path || e.dataset.cmsAlt === path || e.dataset.cmsImg === path
        || e.dataset.cmsGallery === path || e.dataset.cmsAddlink === path || e.dataset.cmsBlocks === path || e.dataset.cmsButtons === path || e.dataset.cmsPage === path) || null;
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
    const trs = trList();
    if (!list.length && !trs.length) { closePop(); return; }
    // Översättningar (2.5): språket, var på sidan, gammal → ny.
    const trRows = trs.map(t => {
      const path = t.path && keyPath(t.key) === t.path ? t.path : keyPath(t.key);
      const where = path ? describe(path).where : '';
      return `<div class="cms-crow" data-tr="${escapeHtml(t.lang + '|' + t.key)}" data-path="${escapeHtml(path || '')}">
        <div class="cms-chead"><strong>${escapeHtml(langName(t.lang))}</strong>${where ? ' <span>under "' + escapeHtml(where) + '"</span>' : ''}</div>
        <div class="cms-cdiff"><del>${t.old == null ? '<em>(inte översatt)</em>' : showValue(t.old)}</del><span aria-hidden="true">→</span><ins>${showValue(t.val)}</ins></div>
        <div class="cms-cbtns">${path && findField(path) ? '<button type="button" class="cms-btn" data-c="visa">Visa på sidan</button>' : ''}<button type="button" class="cms-btn" data-c="angra">Ångra</button></div>
      </div>`;
    }).join('');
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
    const box = openPop(anchor, `<label class="cms-l">Ej publicerade ändringar (${list.length + trs.length})</label>${top}<div class="cms-clist">${rows}${trRows}</div>
      <p class="cms-cnote">Ångra tar tillbaka det som är publicerat, för just det fältet. Inget av det här syns för besökarna förrän du publicerar.
        ${dirty() ? 'Spara sparar ändringarna utan att publicera dem, så att du eller någon annan kan fortsätta senare.' : 'Ändringarna är sparade.'}</p>`, 440);
    pop.changes = { fel };
    box.onclick = (e) => {
      const b = e.target.closest('[data-c]');
      if (!b) return;
      const row = b.closest('[data-path]');
      const path = row.dataset.path;
      if (b.dataset.c === 'visa') showOnPage(path);
      else if (row.dataset.tr) {
        const t = trEdits.get(row.dataset.tr);
        trStack.push({ id: row.dataset.tr, prev: t || null });
        trEdits.delete(row.dataset.tr);
        trChanged();
        toast('Ångrade: ' + langName(t ? t.lang : ''));
      }
      else { const label = describe(path).label; lastFollow = []; undoPath(path); toast('Ångrade: ' + label + (lastFollow.length ? ', också på ' + lastFollow.join(' och ') : '')); }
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
          await api('restore', { id });
          // Det sparade utkastet finns kvar och läggs ovanpå den återställda versionen; sidan ritas om.
          try { localStorage.removeItem(DRAFT_KEY); } catch (e2) {}
          undo = [];
          savedSig = sig();
          reloadWith('Versionen är återställd och publicerad.');
        } catch (err) { toast(err.message, true); }
      };
    } catch (e) { box.querySelector('.cms-hist').textContent = e.message; }
  }

  // Det som inte är sparat sparas (publiceras inte) innan man lämnar, så att det finns kvar nästa gång (1.25).
  async function exit() {
    if (dirty()) { try { await saveServer(true); } catch (e) { if (!confirm('Kunde inte spara: ' + explain(e.message).text + '\n\nLämna ändå? Ändringarna finns kvar i den här webbläsaren.')) return; } }
    location.href = location.pathname + location.hash;
  }

  async function logout() {
    if (dirty()) { try { await saveServer(true); } catch (e) { if (!confirm('Kunde inte spara: ' + explain(e.message).text + '\n\nLogga ut ändå? Ändringarna finns kvar i den här webbläsaren.')) return; } }
    try { await api('logout', {}); } catch (e) { toast(e.message, true); return; }
    undo = [];
    trEdits = new Map();
    location.href = url('cms/index.php');
  }

  // ---- Notiser ----
  let toastTimer;
  // actions = [[knapptext, funktion], …] (2.5): knappar i notisen, som står kvar lite längre.
  function toast(msg, bad, detail, actions) {
    let t = document.querySelector('.cms-toast');
    if (!t) { t = document.createElement('div'); t.className = 'cms-toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.textContent = msg;
    if (actions && actions.length) {
      const row = document.createElement('span'); row.className = 'cms-toast-acts';
      for (const [label, fn] of actions) {
        const b = document.createElement('button'); b.type = 'button'; b.textContent = label;
        b.onclick = (e) => { e.stopPropagation(); t.classList.remove('cms-show'); fn(); };
        row.appendChild(b);
      }
      t.appendChild(row);
    }
    t.classList.toggle('cms-has-acts', !!(actions && actions.length));
    // Fel med en teknisk uppgift (1.34): står kvar tills man stänger det, så att det hinner läsas och fotograferas.
    if (detail) {
      const d = document.createElement('small'); d.className = 'cms-toast-detail'; d.textContent = 'Teknisk uppgift: ' + detail; t.appendChild(d);
      const x = document.createElement('button'); x.type = 'button'; x.className = 'cms-toast-x'; x.setAttribute('aria-label', 'Stäng'); x.textContent = '×';
      x.onclick = () => { t.classList.remove('cms-show'); document.querySelectorAll('.cms-fel').forEach(el => el.classList.remove('cms-fel')); };
      t.appendChild(x);
    }
    t.classList.toggle('cms-bad', !!bad);
    t.classList.add('cms-show');
    clearTimeout(toastTimer);
    if (!detail) toastTimer = setTimeout(() => t.classList.remove('cms-show'), actions && actions.length ? 10000 : bad ? 7000 : 3500);
  }

  // Ett fel från servern i ord som redaktören förstår (1.34). Servern skriver t.ex. "Fältet pages.camping.zones.list.1.priceTo
  // får inte ändras": sökvägen pekas ut på sidan (röd ram), och meddelandet säger vilken text det gäller och vem man frågar.
  // Ger { text, detail }; detail = serverns meddelande, för den som ska rätta felet.
  function explain(msg) {
    msg = String(msg || '');
    // Uppdatering pågår (2.7): serverns text räcker, inget fält är fel.
    if (/^En uppdatering av CMS:et pågår/.test(msg)) return { text: msg, detail: '' };
    const m = /(?:vid|Fältet)\s+([\w@-]+(?:\.[\w@-]+)+)/.exec(msg);
    if (!m) return { text: msg, detail: '' };
    const path = m[1];
    const all = [...document.querySelectorAll('[data-cms], [data-cms-img]')];
    const el = all.find(e => (e.dataset.cms || e.dataset.cmsImg) === path) || all.find(e => (e.dataset.cms || e.dataset.cmsImg || '').startsWith(path + '.'));
    let where = '';
    if (el) {
      document.querySelectorAll('.cms-fel').forEach(e => e.classList.remove('cms-fel'));
      el.classList.add('cms-fel');
      el.scrollIntoView({ block: 'center', behavior: 'smooth' });
      const txt = (el.textContent || el.getAttribute('alt') || '').replace(/\s+/g, ' ').trim();
      const kort = txt.length > 40 ? txt.slice(0, 38) + '…' : txt;
      // Raden fältet står i (t.ex. zonens namn bredvid priset) och rubriken ovanför, så att redaktören hittar rätt.
      const ren = (x) => x.textContent.replace(/\s+/g, ' ').trim().slice(0, 50);
      let rad = el.parentElement, namn = '';
      for (let i = 0; rad && i < 4 && !namn; i++, rad = rad.parentElement) {
        // Ett namn, inte en siffra: helst en rubrik eller fet text (zonens namn bredvid priset).
        const ok = [...rad.querySelectorAll('[data-cms]')].filter(x => x !== el && !x.contains(el) && !el.contains(x) && /\p{L}/u.test(ren(x)));
        const n = ok.find(x => /^(B|STRONG|H[2-6]|DT|TH)$/.test(x.tagName)) || ok[0];
        if (n) namn = ren(n);
      }
      const box = el.closest('section, article, .band');
      const rub = box && box.querySelector('h1, h2, h3');
      const rubrik = rub && !rub.contains(el) ? ren(rub).replace(/[.:!?]+$/, '') : '';
      where = (kort ? ` Det gäller ”${kort}”` : ' Det gäller fältet med röd ram') + (namn && namn !== rubrik ? ` (${namn})` : '') + (rubrik ? ` under ${rubrik}` : '') + '.';
    }
    const reason = /får inte ändras/.test(msg) ? 'Den här texten går inte att spara från redigeringsläget.'
      : /Ogiltigt id|Felaktiga fält|Fel typ|Fält saknas|Strukturen har ändrats/.test(msg) ? 'Det finns ett tekniskt fel i sidans innehåll.'
      : msg.replace(/\s+vid\s+[\w@.-]+\.?$/, '') + '.';
    const vem = session.contact ? ` Hör av dig till ${session.contact} och skicka gärna en skärmbild.` : ' Skicka gärna en skärmbild till den som sköter webbplatsen.';
    return { text: reason.replace(/\.\.$/, '.') + where + ' Dina ändringar finns kvar i den här webbläsaren.' + vem, detail: msg };
  }
  // "Kunde inte spara: …" med förklaringen ovan.
  function saveError(e, prefix = 'Kunde inte spara') {
    if (e && e.status === 401) { toast('Du har blivit utloggad. Logga in i en ny flik (cms/) och spara igen – dina ändringar finns kvar här.', true); return; }
    if (e && e.kind === 'underhall') { toast(e.message, true); return; }
    const f = explain(e && e.message);
    toast(prefix + ': ' + f.text, true, f.detail);
  }

  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function injectStyles() {
    const css = `
      .cms-ny-version { position: fixed; top: 12px; left: 50%; transform: translateX(-50%); z-index: 2147483647; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; max-width: min(640px, calc(100vw - 24px)); padding: 12px 16px; background: #FEF3C7; color: #78350F; border: 1px solid #F59E0B; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.18); font: 600 14px/1.4 system-ui, -apple-system, 'Segoe UI', sans-serif; }
      .cms-ny-version span { flex: 1; min-width: 200px; }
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
      body.cms-on [data-cms-block] { position: relative; }
      .cms-blk-bar { position: absolute; top: -16px; right: 0; display: flex; gap: 4px; z-index: 20; opacity: 0; transition: opacity .15s; }
      body.cms-on [data-cms-block]:hover > .cms-blk-bar, .cms-blk-bar:focus-within { opacity: 1; }
      @media (hover: none) { .cms-blk-bar { opacity: 1; } }
      .cms-blk-bar button { font: 600 12px/1 system-ui, sans-serif; padding: 7px 10px; border-radius: 6px; border: 1px solid #D1D5DB; background: #fff; color: #111827; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,.15); }
      .cms-blk-bar button:hover:not(:disabled) { border-color: #2563EB; color: #1D4ED8; }
      .cms-blk-bar button:disabled { opacity: .4; cursor: default; }
      .cms-blk-bar [data-blk=del] { color: #B91C1C; }
      .cms-blk-bar .cms-blk-visa { background: #FEF3C7; border-color: #F59E0B; }
      body.cms-on .cms-blk-dold > :not(.cms-blk-bar):not(.cms-blk-doldlapp) { opacity: .45; }
      .cms-blk-doldlapp { position: absolute; top: -14px; left: 12px; z-index: 19; padding: 5px 10px; border-radius: 6px; background: #FEF3C7; border: 1px dashed #D97706; color: #78350F; font: 600 13px/1.3 system-ui, sans-serif; }
      .cms-sok-list { display: grid; gap: 4px; max-height: 50vh; overflow: auto; }
      .cms-sok-list:empty { display: none; }
      .cms-sok-hit { display: grid; gap: 2px; text-align: left; padding: 8px 10px; border: 1px solid #E5E7EB; border-radius: 8px; background: #fff; cursor: pointer; color: #111827; }
      .cms-sok-hit:hover, .cms-sok-hit:focus-visible { border-color: #2563EB; background: #EFF6FF; }
      .cms-sok-txt { color: #374151; font-size: 13px; overflow-wrap: anywhere; }
      .cms-sok-hit mark, .cms-sok-txt mark { background: #FDE68A; color: #111827; padding: 0 2px; border-radius: 3px; }
      .cms-sok-nav { position: fixed; top: 16px; right: 16px; z-index: 2147483001; width: 320px; background: #fff; border: 1px solid #D1D5DB; border-radius: 10px; box-shadow: 0 12px 32px rgba(0,0,0,.2); padding: 12px; display: grid; gap: 8px; font: 14px/1.4 system-ui, -apple-system, 'Segoe UI', sans-serif; color: #1F2937; }
      .cms-sok-nav .cms-btn:disabled { opacity: .4; cursor: default; }
      .cms-sok-nav .cms-row { align-items: center; }
      .cms-blk-side { position: absolute; top: 50%; right: -14px; transform: translate(50%, -50%); z-index: 19; width: 32px; height: 32px; padding: 0; border-radius: 50%; border: 1px dashed #93C5FD; background: #fff; color: #1D4ED8; font: 600 20px/1 system-ui, sans-serif; cursor: pointer; opacity: 0; transition: opacity .15s; }
      body.cms-on [data-cms-block]:hover > .cms-blk-side, .cms-blk-side:focus-visible { opacity: 1; }
      @media (hover: none) { .cms-blk-side { opacity: 1; } }
      .cms-blk-side:hover { background: #EFF6FF; border-style: solid; }
      .cms-blk-add { display: flex; align-items: center; gap: 10px; min-height: 0; }
      .cms-blk-add::before, .cms-blk-add::after { content: ''; flex: 1; border-top: 1px dashed #CBD5E1; }
      .cms-blk-add button, .cms-btn-add { font: 600 13px/1 system-ui, sans-serif; color: #1D4ED8; background: #fff; border: 1px dashed #93C5FD; border-radius: 999px; padding: 7px 14px; cursor: pointer; }
      .cms-btn-add { align-self: center; }
      .cms-row-add { display: block; margin: 8px 0; }
      .cms-row-bar { position: absolute; top: 50%; right: -6px; transform: translate(100%, -50%); display: flex; gap: 2px; z-index: 15; opacity: 0; transition: opacity .15s; }
      [data-cms-row]:hover .cms-row-bar, .cms-row-bar:focus-within { opacity: 1; }
      @media (hover: none) { .cms-row-bar { opacity: 1; } }
      .cms-row-bar button { font: 600 12px/1 system-ui, sans-serif; width: 24px; height: 24px; border-radius: 6px; border: 1px solid #CBD5E1; background: #fff; color: #334155; cursor: pointer; padding: 0; }
      .cms-row-bar button:disabled { opacity: .4; cursor: default; }
      .cms-row-bar button[data-row=del]:not(:disabled):hover { background: #FEF2F2; color: #B91C1C; border-color: #FCA5A5; }
      .cms-blk-add button:hover, .cms-btn-add:hover { background: #EFF6FF; border-style: solid; }
      .cms-blk-typer { display: grid; gap: 8px; }
      .cms-blk-typer[hidden], .cms-blk-form[hidden], .cms-blk-cancel[hidden] { display: none; }
      .cms-blk-typ { display: grid; gap: 2px; text-align: left; padding: 10px 12px; border: 1px solid #E5E7EB; border-radius: 8px; background: #fff; cursor: pointer; font: 14px/1.35 system-ui, sans-serif; color: #111827; }
      .cms-blk-typ:hover, .cms-blk-typ:focus-visible { border-color: #2563EB; background: #EFF6FF; }
      .cms-blk-typ span { color: #4B5563; font-size: 13px; }
      .cms-blk-form { display: grid; gap: 6px; }
      .cms-blk-img { display: flex; gap: 10px; align-items: center; }
      .cms-blk-img img { width: 96px; height: 64px; object-fit: cover; border-radius: 6px; }
      .cms-rich { min-height: 140px; max-height: 50vh; overflow: auto; white-space: pre-wrap; line-height: 1.5; outline: none; }
      .cms-rich:focus { border-color: #2563EB; box-shadow: 0 0 0 2px #BFDBFE; }
      .cms-rich a.cms-rl { color: #1D4ED8; text-decoration: underline; cursor: pointer; background: #EFF6FF; border-radius: 3px; padding: 0 2px; }
      .cms-rich-tools { justify-content: flex-start; align-items: center; flex-wrap: wrap; }
      .cms-rich-form { display: grid; gap: 6px; padding: 10px; background: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 8px; }
      .cms-rich-form[hidden] { display: none; }
      body.cms-on .cms-place { display: block !important; white-space: pre-wrap; cursor: text; outline: none !important; caret-color: #2563EB;
        border: 1px solid #2563EB; border-radius: 6px; padding: 8px 12px; margin: -9px -13px; min-height: 2.4em; box-shadow: 0 0 0 3px rgba(37,99,235,.15); }
      .cms-place a.cms-rl { color: #1D4ED8; text-decoration: underline; cursor: pointer; background: #EFF6FF; border-radius: 3px; padding: 0 2px; }
      .cms-place-tools { position: absolute; z-index: 2147483000; display: grid; gap: 8px; color: #111827; font: 14px/1.4 system-ui, sans-serif; box-sizing: border-box; pointer-events: none; }
      .cms-place-tools > * { pointer-events: auto; justify-self: start; }
      .cms-place-row { background: #fff; border: 1px solid #E5E7EB; border-radius: 8px; padding: 4px 6px; box-shadow: 0 4px 12px rgba(0,0,0,.08); }
      .cms-place-tools .cms-rich-form { justify-self: stretch; background: #fff; border: 1px solid #E5E7EB !important; border-radius: 8px !important; padding: 10px !important; box-shadow: 0 8px 24px rgba(0,0,0,.14); }
      .cms-place-row { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
      .cms-new-blk { border: 1px solid #2563EB; border-radius: 6px; padding: 8px 12px; margin: -9px -13px; box-shadow: 0 0 0 3px rgba(37,99,235,.15); display: grid; gap: 10px; }
      .cms-new-field { outline: none; white-space: pre-wrap; cursor: text; min-height: 1.2em; display: block !important; }
      .cms-new-field:empty::before { content: attr(data-ph); color: #9CA3AF; pointer-events: none; }
      .cms-place-row .cms-hint { margin: 0 4px; font-size: 12px; }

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
      .cms-page-btn { position: absolute; top: 4px; right: 4px; z-index: 6; max-width: calc(100% - 8px); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        padding: 4px 9px; border: 0; border-radius: 6px; background: #2563EB; color: #fff; font: 600 12px/1.3 system-ui, -apple-system, 'Segoe UI', sans-serif;
        letter-spacing: 0; text-transform: none; text-align: left; box-shadow: 0 2px 8px rgba(0,0,0,.25); cursor: pointer; }
      .cms-page-btn:hover { background: #1D4ED8; }
      .cms-page-btn.cms-page-btn-ovan { top: auto; bottom: 100%; left: 0; right: auto; margin-bottom: 3px; max-width: none; }
      body:not(.cms-on) .cms-page-btn { display: none; }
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
      .cms-toast.cms-bad { background: #B91C1C; }
      .cms-toast-detail { display: block; margin-top: 6px; font-size: 12px; opacity: .85; word-break: break-all; }
      .cms-toast-x { position: absolute; top: 4px; right: 6px; width: 28px; height: 28px; border: 0; background: transparent; color: inherit; font-size: 20px; line-height: 1; cursor: pointer; }
      .cms-toast:has(.cms-toast-x) { padding-right: 36px; pointer-events: auto; }
      .cms-toast.cms-has-acts.cms-show { pointer-events: auto; }
      .cms-toast-acts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
      .cms-toast-acts button { font: inherit; font-size: 13px; padding: 5px 12px; border-radius: 6px; border: 1px solid rgba(255,255,255,.45); background: transparent; color: #fff; cursor: pointer; }
      .cms-toast-acts button:first-child { background: #fff; color: #111827; border-color: #fff; }
      .cms-tr + .cms-tr { margin-top: 10px; }
      .cms-tr .cms-hint { margin: 4px 0 0; }
      .cms-trbar { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: #FEF3C7; color: #92400E; font-weight: 600; white-space: nowrap; }
      .cms-trbar a { color: inherit; font-weight: 400; }
      body.cms-on .cms-tr-missing { outline: 2px dashed #F59E0B !important; outline-offset: 2px; }
      body.cms-on .cms-fel { outline: 3px solid #DC2626 !important; outline-offset: 3px; }`;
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

  // ---- Sök (modulen sok, 1.31) ----
  // Knappen Sök och Ctrl+K: ett fält med de första träffarna medan man skriver. En träff öppnar sidan med fältet
  // markerat (?focus=), och träfflistan följer med i sessionStorage ('cms-sok'), så att searchNav() kan visa
  // "Träff 2 av 14" med ‹ › på nästa sida. "Visa alla och ersätt" öppnar sidan Sök och ersätt.
  function hitHref(h) { return new URL(h.url, CMS).href + '&focus=' + encodeURIComponent(h.path); }
  async function goToHit(list, i, q) {
    sessionStorage.setItem('cms-sok', JSON.stringify({ q, list, back: CMS + 'page.php?m=sok&q=' + encodeURIComponent(q) }));
    if (dirty()) { try { await saveServer(true); } catch (e) { saveError(e); return; } }
    location.href = hitHref(list[i]);
  }
  function startSearch(anchor) {
    if (editing) finishInline(true);
    const box = openPop(anchor, `<label class="cms-l" for="cms-sok-q">Sök på alla sidor</label>
      <input class="cms-in" id="cms-sok-q" type="text" autocomplete="off" maxlength="200" placeholder="Ett ord, ett pris, ett telefonnummer …">
      <div class="cms-sok-list" role="list"></div>
      <div class="cms-row"><span class="cms-sok-sum cms-hint"></span><span class="cms-grow"></span><a class="cms-btn" data-x="all" href="${escapeHtml(CMS + 'page.php?m=sok')}">Visa alla och ersätt</a></div>`, 460);
    const inp = box.querySelector('input'), out = box.querySelector('.cms-sok-list'), sum = box.querySelector('.cms-sok-sum'), all = box.querySelector('[data-x=all]');
    let timer = 0, seq = 0, list = [];
    const run = async () => {
      const q = inp.value.trim(), my = ++seq;
      all.href = CMS + 'page.php?m=sok' + (q ? '&q=' + encodeURIComponent(q) : '');
      if (!q) { out.innerHTML = ''; sum.textContent = ''; return; }
      try {
        const d = await api('sok&q=' + encodeURIComponent(q) + '&limit=30');
        if (my !== seq) return;
        d.hits = d.hits.filter(h => h.visible);
        list = d.hits.filter(h => !h.module).map(h => ({ path: h.path, url: h.url, page: h.page, title: h.pageTitle }));
        sum.textContent = d.hits.length ? `${d.total - (d.hidden || 0)} träffar` : 'Inga träffar';
        d.hits = d.hits.slice(0, 8);
        out.innerHTML = d.hits.map((h, i) => `<button type="button" class="cms-sok-hit" data-i="${i}" data-mod="${h.module ? escapeHtml(h.url) : ''}">
          <b>${escapeHtml(h.pageTitle)}</b> <span class="cms-hint">${escapeHtml(h.where)}</span>
          <span class="cms-sok-txt">${escapeHtml(h.pre)}<mark>${escapeHtml(h.match)}</mark>${escapeHtml(h.post)}</span></button>`).join('');
      } catch (e) { out.innerHTML = `<p class="cms-err">${escapeHtml(e.message)}</p>`; }
    };
    inp.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 200); });
    inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); const b = out.querySelector('.cms-sok-hit'); if (b) b.click(); } });
    out.addEventListener('click', (e) => {
      const b = e.target.closest('.cms-sok-hit');
      if (!b) return;
      if (b.dataset.mod) { location.href = new URL(b.dataset.mod, CMS).href; return; }
      const h = list[+b.dataset.i - [...out.querySelectorAll('.cms-sok-hit')].slice(0, +b.dataset.i).filter(x => x.dataset.mod).length];
      if (h) goToHit(list, list.indexOf(h), inp.value.trim());
    });
    const prev = JSON.parse(sessionStorage.getItem('cms-sok') || 'null');
    if (prev && prev.q) { inp.value = prev.q; run(); }
    inp.focus();
    inp.select();
  }
  // Träff i av n, när sidan öppnades från en sökning.
  function searchNav() {
    const path = new URLSearchParams(location.search).get('focus');
    let s = null;
    try { s = JSON.parse(sessionStorage.getItem('cms-sok') || 'null'); } catch (e) { s = null; }
    if (!path || !s || !Array.isArray(s.list)) return;
    const i = s.list.findIndex(x => x.path === path);
    if (i < 0) return;
    const nav = document.createElement('div');
    nav.className = 'cms-sok-nav';
    nav.setAttribute('role', 'dialog');
    nav.setAttribute('aria-label', 'Sökträffar');
    nav.innerHTML = `<div class="cms-row"><b class="cms-grow">${escapeHtml(s.q)}</b><span>Träff ${i + 1} av ${s.list.length}</span>
        <button type="button" class="cms-btn" data-x="close" aria-label="Stäng">×</button></div>
      <div class="cms-row"><button type="button" class="cms-btn" data-x="prev" aria-label="Föregående träff"${i ? '' : ' disabled'}>‹</button>
        <button type="button" class="cms-btn" data-x="next" aria-label="Nästa träff"${i < s.list.length - 1 ? '' : ' disabled'}>›</button>
        <span class="cms-grow"></span><a class="cms-btn" href="${escapeHtml(s.back || CMS + 'page.php?m=sok')}">Alla träffar</a></div>
      ${i < s.list.length - 1 && s.list[i + 1].page !== s.list[i].page ? `<p class="cms-hint" style="margin:0">Nästa träff ligger på ${escapeHtml(s.list[i + 1].title)}.</p>` : ''}`;
    document.body.appendChild(nav);
    nav.querySelector('[data-x=close]').onclick = () => { sessionStorage.removeItem('cms-sok'); nav.remove(); };
    nav.querySelector('[data-x=prev]').onclick = () => goToHit(s.list, i - 1, s.q);
    nav.querySelector('[data-x=next]').onclick = () => goToHit(s.list, i + 1, s.q);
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
    // En översatt sida (/en/boende?edit): texterna på det språket ändras (2.5).
    const lang = pageLang();
    if (lang && lang !== session.i18n.main) await startTrMode(lang);
    const lostDraft = applyLoad(await api('load'));
    injectStyles();
    document.body.classList.add('cms-on');
    buildBar();
    rerender();
    restoreDraft();
    if (lostDraft.length) toast(lostDraft.length + ' av de sparade ändringarna kunde inte tas med, eftersom det publicerade har ändrats sedan dess: '
      + lostDraft.map(c => describe(c.path).label).join(', ') + '.', true);
    focusFromUrl();
    searchNav();
    // Kommer redaktören tillbaka till fliken efter en stund: fråga servern, så att en ny version märks direkt (2.7).
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') api('session').catch(() => {}); });
    if (trMode) {
      trMark();
      addEventListener('cms:change', () => setTimeout(trMark));
    } else {
      galleryButtons();
      pageButtons();
      blockControls();
      addEventListener('cms:change', galleryButtons);
      addEventListener('cms:change', pageButtons);
    }
    showFlash();

    addEventListener('click', onClick, true);
    addEventListener('keydown', (e) => {
      if (editing || (pop && e.key !== 'Escape')) return;
      if (e.key === 'Escape' && pop) { pop.onCancel ? pop.onCancel() : closePop(); return; }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.target.closest('input, textarea, select')) { e.preventDefault(); undoLast(); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (dirty()) saveClick(); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && session.search) { e.preventDefault(); const b = bar.querySelector('[data-x=search]'); if (b) startSearch(b); }
    });
    addEventListener('beforeunload', (e) => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
    // Om elementet som redigeras försvinner (t.ex. en meny som stängs) sparas texten ändå.
    new MutationObserver(() => { if (editing && !editing.span.isConnected) finishInline(true); })
      .observe(document.body, { childList: true, subtree: true });
  }

  const start = () => init().catch(e => { console.error(e); alert('Redigeringsläget kunde inte startas: ' + e.message); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
