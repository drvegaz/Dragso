// Besöksstatistik utan kakor (modulen statistik i cms-core). Webbplatsen lägger in den på sina sidor:
//   <script defer src="/cms/stat.js"></script>
// Skickar sidans adress, varifrån besökaren kom (bara vid första sidan) och fönstrets bredd till cms/api.php?action=stat.
// Inget sparas i besökarens webbläsare. Undantag: redaktören kan själv välja "Räkna inte mina besök" på sidan Statistik
// (localStorage cms-stat-off i den webbläsaren). Redigeringsläget (?edit) räknas inte.
// Klick på ett element med data-stat="Namn" (t.ex. Boka-knappen) räknas som en händelse. Utan data-stat räknas också
// klick på telefonnummer (Ring), e-postadresser (Mejla), sms-nummer (SMS) och länkar till andra webbplatser
// ("Till värd/första-mappen", t.ex. "Till elev.trossotrafikskola.se/shop").
// Sidor med adresser som #/priser (en sida som ritas med JavaScript) räknas varje gång adressen byts. En webbplats som
// byter adress med history.pushState (/priser utan omladdning) skickar window.dispatchEvent(new Event('cms:navigate'))
// efteråt. Bakåt och framåt i webbläsaren räknas av sig själv.
(() => {
  // Inte i redigeringsläget, inte för automatiserade webbläsare och inte i en ram (en sida inbäddad i en annan).
  if (/[?&]edit\b/.test(location.search) || navigator.webdriver || window.top !== window.self) return;
  try { if (localStorage.getItem('cms-stat-off')) return; } catch (e) { /* privat läge */ }
  const src = document.currentScript && document.currentScript.src;
  const api = new URL('api.php?action=stat', src || location.origin + '/cms/').href;
  const send = (data) => {
    const body = JSON.stringify(data);
    if (navigator.sendBeacon && navigator.sendBeacon(api, new Blob([body], { type: 'text/plain' }))) return;
    fetch(api, { method: 'POST', body, keepalive: true, credentials: 'omit' }).catch(() => {});
  };
  const page = () => location.pathname + (location.hash.startsWith('#/') ? location.hash.split('?')[0] : '');
  let last = '';
  const view = () => {
    const p = page();
    if (p === last) return;
    const first = !last;
    last = p;
    send({ t: 'view', p, r: first ? document.referrer : '', w: innerWidth });
  };
  view();
  addEventListener('hashchange', view);
  addEventListener('popstate', view);
  addEventListener('cms:navigate', view);
  const eventName = (el) => {
    if (el.dataset.stat) return el.dataset.stat;
    const h = el.getAttribute('href') || '';
    if (/^tel:/i.test(h)) return 'Ring';
    if (/^mailto:/i.test(h)) return 'Mejla';
    if (/^sms:/i.test(h)) return 'SMS';
    try {
      const u = new URL(h, location.href);
      if (/^https?:$/.test(u.protocol) && u.host !== location.host)
        return ('Till ' + u.host.replace(/^www\./, '') + (u.pathname.split('/')[1] ? '/' + u.pathname.split('/')[1] : '')).slice(0, 40);
    } catch (err) { /* ogiltig adress */ }
    return '';
  };
  document.addEventListener('click', (e) => {
    const el = e.target.closest && e.target.closest('[data-stat], a[href]');
    const name = el ? eventName(el) : '';
    if (name) send({ t: 'event', e: name, p: page() });
  }, true);
})();
