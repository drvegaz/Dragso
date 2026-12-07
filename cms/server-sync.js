// För webbplatser där servern (t.ex. PHP) ritar sidan från site.json i stället för JavaScript.
// Laddas tillsammans med editor.js i redigeringsläget, och uppdaterar de märkta elementen
// från window.SITE efter varje ändring (händelsen "cms:change"), så att man ser resultatet direkt:
//   data-cms="sökväg"            texten (med data-cms-multiline blir radbrytningar <br>)
//   data-cms-img="sökväg"        <img> får ny src; annars den första <img> inuti, en CSS-variabel
//                                (data-cms-bgvar="--hero-image") eller background-image
//   data-cms-alt="sökväg"        alt-texten på bilden
//   data-cms-links               texten har länkar som [text](mål) (1.24), visas som länkar, och **fetstil** (1.29)
//   data-cms-img-fallback="src"  bilden som visas när fältet är tomt (data-cms-alt-fallback = dess alt-text)
//   data-cms-gallery="sökväg"    ett galleri: bilderna inuti följer listan efter plats, och en ruta vars plats inte
//                                längre finns (en bild togs bort) döljs (1.20.2). Nya bilder syns efter publicering.
//   <title data-cms="sökväg">    sidans titel (med data-cms-template="{} – Företaget" runt texten)
//   <meta data-cms="sökväg">     content, t.ex. <meta name="description">
// Länkar och annat som servern räknar fram (t.ex. tel:-adresser) uppdateras vid nästa sidladdning.
(() => {
  // Bildernas sökvägar i site.json (assets/img/x.jpg) räknas från webbplatsens rot, inte från sidan: på /info/sida
  // blev assets/img/x.jpg annars /info/assets/img/x.jpg, och bilden syntes inte (1.32.1). Roten = där cms/ ligger.
  const ROOT = ((document.currentScript && document.currentScript.src) || '').replace(/cms\/server-sync\.js(\?.*)?$/, '') || location.origin + '/';
  const absUrl = (p) => new URL(/^([a-z]+:|\/)/i.test(p) ? p : ROOT + p, location.href).href;
  const utanFraga = (u) => u.split(/[?#]/)[0];
  const parse = (p) => p.split('.').map(s => /^\d+$/.test(s) ? +s : s);
  const get = (path) => parse(path).reduce((o, k) => (o == null ? undefined : o[k]), window.SITE);

  // Text med länkar (data-cms-links, 1.24): [text](mål) blir en understruken länk i förhandsvisningen. Rätt adress och
  // listor/tabeller ritar servern vid nästa sidladdning.
  function linkNodes(line) {
    const out = [];
    let last = 0;
    line.replace(/\[([^\]\n]+)\]\(([^)\s]+)\)/g, (m, t, u, i) => {
      out.push(line.slice(last, i));
      const a = document.createElement('a');
      a.textContent = t;
      a.title = u;
      out.push(a);
      last = i + m.length;
      return m;
    });
    out.push(line.slice(last));
    return out;
  }

  // Fetstil (1.29): **text** blir <b>, med länkarna inuti.
  function boldNodes(line) {
    const out = [];
    let last = 0;
    line.replace(/\*\*(?=\S)(.*?\S)\*\*/g, (m, t, i) => {
      out.push(...linkNodes(line.slice(last, i)));
      const b = document.createElement('b');
      b.append(...linkNodes(t));
      out.push(b);
      last = i + m.length;
      return m;
    });
    out.push(...linkNodes(line.slice(last)));
    return out;
  }

  function setText(el, value) {
    if ('cmsLinks' in el.dataset) {
      // I en egen <div>, eftersom fältet ofta är en flex- eller grid-behållare (då skulle varje länk bli en egen rad).
      const div = document.createElement('div');
      div.append(...String(value).split('\n').flatMap((line, i) => i ? [document.createElement('br'), ...boldNodes(line)] : boldNodes(line)));
      el.replaceChildren(div);
    } else if ('cmsMultiline' in el.dataset) {
      el.replaceChildren(...String(value).split('\n').flatMap((line, i) => i ? [document.createElement('br'), line] : [line]));
    } else if (el.textContent !== String(value)) {
      el.textContent = String(value);
    }
  }

  function setImage(el, src, alt) {
    const img = el.tagName === 'IMG' ? el : el.querySelector('img');
    src = absUrl(String(src));
    const url = `url("${src.replace(/["\\]/g, '\\$&')}")`;
    if (el.dataset.cmsBgvar) el.style.setProperty(el.dataset.cmsBgvar, url);
    else if (img) {
      // srcset (mindre versioner av den gamla bilden) skulle annars fortsätta visa den gamla bilden. Samma bild (också med
      // ?v= eller utan inledande /) rörs inte, så att srcset och de mindre versionerna står kvar (1.32.1).
      if (utanFraga(img.src) !== utanFraga(src)) { img.removeAttribute('srcset'); img.removeAttribute('sizes'); img.src = src; }
    }
    else el.style.backgroundImage = url;
    if (img && typeof alt === 'string') img.alt = alt;
  }

  // Rutan i ett galleri som bilden ligger i: barnet till [data-cms-gallery] som innehåller bilden.
  function galleryItem(el) {
    const g = el.closest('[data-cms-gallery]');
    if (!g || g === el) return null;
    let n = el;
    while (n.parentElement && n.parentElement !== g) n = n.parentElement;
    return n.parentElement === g ? n : null;
  }

  function sync() {
    if (!window.SITE) return;
    document.querySelectorAll('[data-cms]').forEach(el => {
      if (el.isContentEditable) return;
      const v = get(el.dataset.cms);
      if (typeof v !== 'string' && typeof v !== 'number') return;
      if (el.tagName === 'META') el.setAttribute('content', String(v));
      else if (el.tagName === 'TITLE') document.title = (el.dataset.cmsTemplate || '{}').replace('{}', String(v));
      else setText(el, v);
    });
    document.querySelectorAll('[data-cms-img]').forEach(el => {
      const v = get(el.dataset.cmsImg);
      const alt = el.dataset.cmsAlt ? get(el.dataset.cmsAlt) : undefined;
      // Galleriet blev kortare: rutan utan bild i listan döljs, annars skulle den visa sin gamla bild (samma bild
      // som rutan före, eftersom bilderna har flyttat ett steg). Ångra visar den igen.
      const item = galleryItem(el);
      if (item) item.style.display = v === undefined ? 'none' : '';
      if (typeof v === 'string' && v) setImage(el, v, alt);
      // Tomt fält (t.ex. efter Ångra) där sidan visar en reservbild (data-cms-img-fallback): visa den igen.
      else if (v === '' && el.dataset.cmsImgFallback) setImage(el, el.dataset.cmsImgFallback, el.dataset.cmsAltFallback ?? alt);
    });
  }

  window.addEventListener('cms:change', sync);
})();
