"""Flyttlistan: allt innehåll på gamla dragso.se (WordPress) och om det finns på nya sajten.

    python tools/flyttlista.py [--gsc C:/Web/Dragso_Search-2026-12-02/Sidor.csv] [--ny http://localhost:8766] [--fresh]

Går igenom alla sidor på dragso.se (wp-json + den färdiga sidan), och för varje sida:
  - vart adressen leder på nya sajten (samma adress, en motsvarande sida via .htaccess, eller ingenting),
  - hur mycket av texten som finns på den nya sidan (andel av sidans ord, grovt mått),
  - vilka bilder som finns på nya sajten (jämförs med bildavtryck, så att omdöpta och omskalade bilder hittas),
  - PDF:er, formulär, 360-visningar, video och kartor på sidan, och Google-titel och beskrivning (Yoast),
  - klick från Google (Search Console-exporten, om den finns).
Skriver design/flyttlista.html (laddas upp till testsidan som /flyttlista.html) och tools/flyttlista.json.
Bara läsning mot dragso.se. Sidorna sparas i tools/.flytt-cache/ (inte i git); --fresh hämtar om dem.
Nya sajten måste köras lokalt (php -S localhost:8766 router.php) för textjämförelsen.
"""
import argparse, csv, hashlib, html, io, json, re, sys, time, urllib.parse, urllib.request
from collections import Counter
from pathlib import Path
from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
CACHE = ROOT / "tools/.flytt-cache"
OLD = "https://www.dragso.se"
UA = {"User-Agent": "Mozilla/5.0 (dragso-flyttlista)"}

# Sidor som får vara kvar med egen adress: minst 100 klick/år utan motsvarighet (seo-analys.html), och sidor som
# troligen finns i QR-koder och tryckt material (Andreas 2026-12-02). Uppdatera när Andreas skickar QR-listan.
KEEP = {"omradeskarta", "camping-karlskrona/priser-camping", "aktiviteter/aventyrsminigolf", "bastuflotte",
        "camping-karlskrona/midsommar", "motorbat", "skargardstrafiken", "pasklov", "information/restaurang-butik",
        "ankomst-pa-dragso", "infor-ankomst", "aktiviteter/sommarprogram", "information/bokningsregler", "kanot",
        "trampbat", "kontakta-oss/jobba-hos-oss", "information/ordningsregler", "aktiviteter/gaddsafari",
        "aktiviteter/biljardgolf", "camping-karlskrona/for-eftersasong", "aktiviteter/uthyrning", "cykel", "information",
        "obokningsbara-platser", "kajak", "utflyktsmal-i-narheten", "aktiviteter/sportfiske"}
# Sidor som Andreas QR-koder leder till (via kortlänkarna nedan, Andreas 2026-12-02). De behåller adress och innehåll.
# Sidor som ersatts med avsikt och inte ska flyttas ord för ord (räknas som klara):
ERSATT = {
    "imprint": "Integritetssidan har företagsuppgifterna.",
    "privacy-statement-eu": "Ny integritetstext för nya sajten (ingen Google Analytics, inga kakor från andra).",
    "cookie-policy-eu": "Som ovan.", "disclaimer": "Som ovan.",
    "information/oppettider": "Trasig sida: innehöll engelska fiskepaket, inga öppettider. Öppettiderna står i sidfoten och på Kontakt.",
    "jul-nyar": "Omskriven på nya sajten med samma aktiviteter. Årets kampanjkod och datum väntar på svar (julerbjudande).",
    "kontakta-oss": "Resten av gamla texten var formulär, knappar och en kartbild. Kontakt har nytt formulär och karta finns på Hitta hit.",
    "grim": "Engelska versionen av Skattjakt (/skattjakt). Texten blir den engelska översättningen, /en/skattjakt.",
    "stugsviterteman":"Temana står på Stugsviter. PDF:en (områdeskartan 2018) leder till senaste kartan.",
    "infor-ankomst": "Samlad på På plats (rutan Inför ankomst, /pa-plats#ankomst), Andreas 2026-12-04.",
    "kajak": "Samlad på Uthyrning (/aktiviteter/uthyrning#kajak), 2026-12-05.",
    "kanot": "Samlad på Uthyrning (/aktiviteter/uthyrning#kanot), 2026-12-05.",
    "sup": "Samlad på Uthyrning (/aktiviteter/uthyrning#sup), 2026-12-05.",
    "trampbat": "Samlad på Uthyrning (/aktiviteter/uthyrning#trampbat), 2026-12-05.",
    "vattencykel": "Samlad på Uthyrning (/aktiviteter/uthyrning#vattencykel), 2026-12-05.",
    "cykel": "Samlad på Uthyrning (/aktiviteter/uthyrning#cykel), 2026-12-05.",
    "information": "Kopior av karta, kösystem, obokningsbara platser och wifi. Går till På plats (Färre sidor steg 1, 2026-12-05; kopia i tools/sparade-sidor/).",
    "ankomst-pa-dragso": "Samma som På plats (Färre sidor steg 1, 2026-12-05; kopia i tools/sparade-sidor/).",
    "kosystem-hogsasong": "Samlad på Obokningsbara platser (Färre sidor steg 1, 2026-12-05; kopia i tools/sparade-sidor/).",
    "stadlista": "Samma text som Städning (Färre sidor steg 1, 2026-12-05; kopia i tools/sparade-sidor/).",
    "avbokning": "Samlad på Bokningsregler (#a-ab8605f0) (Färre sidor steg 1, 2026-12-05; kopia i tools/sparade-sidor/).",
    "aktiviteter/biljardgolf": "Samlad på Äventyrsminigolf (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "shuffleboard": "Samlad på Äventyrsminigolf (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "returnofgrim": "Samlad på Skattjakt (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "hallbarhet": "Samlad på Om Dragsö (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "fototavling": "Samlad på Om Dragsö (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "forsaljare": "Samlad på Kontakt (Bra att veta) (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "internet-access-wifi": "Wifi-rutan på På plats (Färre sidor steg 2, 2026-12-05; kopia i tools/sparade-sidor/).",
    "platsstorlekar": "Samlad på Camping (#platsstorlekar, Färre sidor steg 3, 2026-12-05; kopia i tools/sparade-sidor/).",
    "camping-karlskrona/for-eftersasong": "Samlad på Camping (#for-eftersasong, Färre sidor steg 3, 2026-12-05; kopia i tools/sparade-sidor/).",
}
QR = {"ankomst-pa-dragso", "returnofgrim", "aktiviteter/sommarprogram", "shuffleboard", "bastuflotte", "baddsoffa"}
# Andreas kortlänkar (Pretty Links) i QR-koder: dragso.se/<kod>. Alla ska finnas kvar med exakt samma adress.
# FO1–FO4 skrev Andreas som F01–F04. /form/felanmalan-… är SureForms-formulär som blir ett formulär på nya sajten
# (felanmalan.php). "1" leder till en skärmbild från WordPress och flyttas inte förrän Andreas svarat.
SHORT = ["HG", "TF", "FC1", "FC2", "FO1", "FO2", "FO3", "FO4", "FV1", "FV2", "FV3", "FV4", "FTT", "FT", "DU", "so",
         "icj1", "review", "ankomst", "sb", "ba", "1", "c"]
SKIP = {"test", "exempelsida", "footer", "360-2", "social-media"}   # sidor som inte är riktigt innehåll
# Sidor som tagits bort med avsikt och inte ska flyttas (visas inte i listan). Adressen leder vidare enligt .htaccess.
BORTTAGNA = {"husbaten", "aktiviteter/gaddsafari"}   # husbåten såld 2026-12-02 (→ /boende), gäddsafarin borta 2026-12-04 (→ sportfiske)


def get(url, binary=False, retries=3):
    url = urllib.parse.quote(url, safe=":/?=&%#")
    for i in range(retries):
        try:
            r = urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=60)
            data = r.read()
            time.sleep(0.25)
            return (data, r.headers) if binary else data.decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            if e.code in (404, 410): return (None, None) if binary else None
            if i == retries - 1: raise
        except Exception:
            if i == retries - 1: raise
        time.sleep(2)


def cached(name, fetch, fresh):
    f = CACHE / name
    if f.exists() and not fresh: return f.read_text(encoding="utf-8")
    data = fetch()
    if data is None: return None
    f.parent.mkdir(parents=True, exist_ok=True)
    f.write_text(data, encoding="utf-8")
    return data


class _NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None


def short_target(code):
    """Vart dragso.se/<kod> leder i dag (utan att följa vidare)."""
    try:
        urllib.request.build_opener(_NoRedirect).open(urllib.request.Request(f"{OLD}/{code}", headers=UA), timeout=30)
        return ""
    except urllib.error.HTTPError as e:
        return e.headers.get("Location", "") if e.code in (301, 302, 307, 308) else ""


def new_short(code, base):
    """Vart samma kortadress leder på nya sajten (lokalt, router.php gör inte .htaccess-reglerna: läses därifrån)."""
    for line in (ROOT / ".htaccess").read_text(encoding="utf-8").splitlines():
        m = re.match(r"RewriteRule \^\(\?:([^)]*)\)/\?\$ (\S+)", line)
        if m and code.lower() in [x.lower() for x in m.group(1).split("|")]: return m.group(2)
    return ""


def text_of(h):
    h = re.sub(r"<(script|style|noscript)[^>]*>.*?</\1>", " ", h, flags=re.S | re.I)
    h = re.sub(r"<[^>]+>", " ", h)
    return re.sub(r"\s+", " ", html.unescape(h)).strip()


def words(t):
    return {w for w in re.findall(r"[a-zåäöéü]{5,}", t.lower())}


def ahash(data):
    im = Image.open(io.BytesIO(data)).convert("L").resize((16, 16), Image.LANCZOS)
    px = list(im.tobytes()); avg = sum(px) / len(px)
    return sum(1 << i for i, v in enumerate(px) if v > avg)


def near(a, b): return bin(a ^ b).count("1") <= 20


def original(u):
    u = html.unescape(u)
    u = re.sub(r"^https://usercontent\.one/wp/www\.dragso\.se", OLD, u)
    u = re.sub(r"^https?://(www\.)?dragso\.se", OLD, u)
    u = re.sub(r"(?<=dragso\.se)/(?:\.\./)+", "/", u)
    return re.sub(r"-\d{2,4}x\d{2,4}(?=\.(?:jpe?g|png|webp)$)", "", u, flags=re.I)


def redirects():
    """Gamla adresser → nya, från .htaccess (samma regler som på servern)."""
    rules = []
    for line in (ROOT / ".htaccess").read_text(encoding="utf-8").splitlines():
        m = re.match(r"RewriteRule \^\(\?:([^)]*)\)(.*?)/\?\$ (\S+) ", line)
        if m:
            for alt in m.group(1).split("|"):
                rules.append((alt.replace("\\-", "-"), m.group(3)))
    return rules


def moved_paths():
    """Adresserna för sidorna som flyttats med samma adress (includes/sidor.php)."""
    f = ROOT / "includes/sidor.php"
    return set(re.findall(r"'path' => '([^']+)'", f.read_text(encoding="utf-8"))) if f.exists() else set()


def target(path, rules, pages):
    if path in pages or path == "" or path in moved_paths(): return "/" + path, "samma"
    for alt, to in rules:
        if alt.endswith("/.+"):
            if path.startswith(alt[:-3] + "/"): return to, "301"
        elif path == alt: return to, "301"
    return None, "saknas"


def new_text(url, base, cache):
    if url in cache: return cache[url]
    t = ""
    if url.startswith("/"):
        try:
            h = urllib.request.urlopen(base + url, timeout=30).read().decode("utf-8", "replace")
            m = re.search(r"<main.*?</main>", h, re.S)
            t = text_of(m.group(0) if m else h)
        except Exception:
            t = ""
    cache[url] = t
    return t


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--gsc", default="C:/Web/Dragso_Search-2026-12-02/Sidor.csv")
    ap.add_argument("--ny", default="http://localhost:8766")
    ap.add_argument("--fresh", action="store_true")
    ap.add_argument("--fran-json", action="store_true", help="bygg om listan och siffrorna från tools/flyttlista.json utan att hämta något")
    a = ap.parse_args()
    if a.fran_json:
        data = json.loads((ROOT / "tools/flyttlista.json").read_text(encoding="utf-8"))
        data["sidor"] = [r for r in data["sidor"] if r["path"] not in BORTTAGNA and r["path"].split("/")[-1] not in SKIP]
        (ROOT / "tools/flyttlista.json").write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
        write_html(data)
        write_status(data)
        print("ombyggd från tools/flyttlista.json:", len(data["sidor"]), "sidor")
        return

    # Gamla sidor
    pages_raw = []
    for n in (1, 2, 3):
        raw = cached(f"pages-{n}.json", lambda n=n: get(f"{OLD}/wp-json/wp/v2/pages?per_page=50&page={n}&_fields=id,link,slug,title,yoast_head_json"), a.fresh)
        if not raw or "[" not in raw: break
        chunk = json.loads(raw[raw.find("["):])
        if not chunk: break
        pages_raw += chunk
        if len(chunk) < 50: break
    print("gamla sidor:", len(pages_raw))

    gsc = {}
    if Path(a.gsc).exists():
        for r in csv.DictReader(open(a.gsc, encoding="utf-8")):
            p = re.sub(r"^https?://(www\.)?dragso\.se/?", "", r["Populäraste sidorna"]).split("?")[0].strip("/")
            gsc[p] = gsc.get(p, 0) + int(r["Klick"])

    new_pages = {f[:-4] for f in [p.name for p in ROOT.glob("*.php")] if f not in ("router.php", "sitemap.php")} - {"index"}
    rules = redirects()

    # Nya sajtens bilder (avtryck)
    new_hash = []
    for f in list((ROOT / "assets/img").rglob("*")) + list((ROOT / "uploads").rglob("*")):
        if f.suffix.lower() in (".jpg", ".jpeg", ".png", ".webp") and f.is_file():
            try: new_hash.append((ahash(f.read_bytes()), str(f.relative_to(ROOT)).replace("\\", "/")))
            except Exception: pass
    print("bilder på nya sajten:", len(new_hash))

    # Gamla sidornas innehåll
    rendered = {}
    for p in pages_raw:
        path = re.sub(r"^https://www\.dragso\.se/?", "", p["link"]).strip("/")
        h = cached("sida-" + (re.sub(r"\W+", "_", path) or "start") + ".html", lambda u=p["link"]: get(u), a.fresh)
        if h is None: continue
        m = re.search(r'<div[^>]*id="main-wrap".*?(?=<div[^>]*id="footer-wrap")', h, re.S)   # själva innehållet, utan meny och sidfot
        rendered[path] = (p, m.group(0) if m else h)

    # Märken och bilder som finns på många sidor hör inte till en viss sida
    img_re = r'(?:src|data-lazy-src|data-src|href|data-thumb|data-original)="(https?://[^"]+/wp-content/uploads/[^"]+?\.(?:jpe?g|png|webp))"'
    per_page = {k: list(dict.fromkeys(original(u) for u in re.findall(img_re, body, re.I)
                                       + re.findall(r"url\(['\"]?(https?://[^'\")]+/wp-content/uploads/[^'\")]+?\.(?:jpe?g|png|webp))", body, re.I)))
                for k, (_, body) in rendered.items()}
    common = {u for u, n in Counter(u for v in per_page.values() for u in set(v)).items() if n >= 6}

    old_hash = {}
    def hash_of(u):
        if u in old_hash: return old_hash[u]
        name = "bild-" + hashlib.sha1(u.encode()).hexdigest()[:16]
        f = CACHE / name
        if f.exists() and not a.fresh:
            old_hash[u] = int(f.read_text())
        else:
            data, _ = get(u, True)
            old_hash[u] = ahash(data) if data else None
            f.parent.mkdir(parents=True, exist_ok=True)
            f.write_text(str(old_hash[u]) if old_hash[u] is not None else "")
            if old_hash[u] is None: f.unlink()
        return old_hash[u]

    texts = {}
    out = []
    for path, (p, body) in sorted(rendered.items(), key=lambda kv: -gsc.get(kv[0], 0)):
        if path.split("/")[-1] in SKIP or path in SKIP or path in BORTTAGNA: continue
        y = p.get("yoast_head_json") or {}
        old_t = re.sub(r"(Warning|Notice|Deprecated): .*? on line \d+", " ", text_of(body))   # PHP-varningar från WordPress
        to, how = target(path, rules, new_pages)
        imgs = [u for u in per_page.get(path, []) if u not in common and not re.search(r"logo|loggo|icon|ikon|/EN\.png", u, re.I)]   # EN.png = språkflaggan
        found, missing = [], []
        for u in imgs:
            hv = hash_of(u)
            if hv is None: continue
            hit = next((n for hh, n in new_hash if near(hv, hh)), None)
            (found if hit else missing).append({"old": u, "new": hit})
        pdfs = sorted(set(original(u) for u in re.findall(r'href="(https?://[^"]+\.pdf)', body, re.I)))
        pdfs = [u for u in pdfs if not (ROOT / "assets/pdf" / urllib.parse.unquote(u.rsplit("/", 1)[-1])).exists()]   # redan kopierade
        tours = sorted(set(re.findall(r"ipanorama/virtualtour/(\d+)", body)))
        forms = bool(re.search(r"sureforms|srfm-|wpforms|<form(?![^>]*role=\"search\")", body, re.I))
        video = bool(re.search(r"youtube\.com/embed|youtu\.be|vimeo\.com", body, re.I))
        maps = bool(re.search(r"google\.com/maps|maps\.google", body, re.I))
        ow = words(old_t)
        cover = None
        if to and to.startswith("/") and ow:
            nt = new_text(to, a.ny, texts)
            cover = round(len(ow & words(nt)) / len(ow) * 100) if nt else 0
        cat = "behalls" if path in KEEP else "qr" if path in QR else "ny" if how == "samma" else "ihop"
        # Klar = alla bilder finns, minst 40 % av orden finns (texterna är omskrivna, så aldrig 100 %) och inga PDF:er
        # som inte har flyttats. Sidor som ska ha egen adress är "Ska flyttas" tills sidan finns.
        text_ok = cover is None or len(ow) < 15 or cover >= 40   # sidor nästan utan text (t.ex. en inbäddning) räknas som klara
        done = not missing and text_ok and not pdfs
        if how == "samma" and (path in new_pages or path in moved_paths()): status = "klar" if done else "delvis"
        elif cat in ("behalls", "qr"): status = "bygga"
        elif to is None: status = "saknas"
        elif to.startswith("http"): status = "extern"
        else: status = "klar" if done else "delvis"
        if path in ERSATT and status == "delvis": status = "klar"   # ersatt med avsikt, se ERSATT
        kvar = []
        if status != "klar":
            if missing: kvar.append(f"{len(missing)} bild{'er' if len(missing) > 1 else ''}")
            if pdfs: kvar.append(f"{len(pdfs)} PDF")
            if not text_ok and status != "bygga": kvar.append(f"text {cover} %")
            if forms: kvar.append("formulär")
        out.append({
            "path": path, "title": html.unescape(p["title"]["rendered"]), "klick": gsc.get(path, 0),
            "seoTitle": html.unescape(y.get("title", "")), "seoDesc": html.unescape(y.get("description", "") or ""),
            "ord": len(old_t.split()), "till": to, "hur": how, "andel": cover, "kat": cat, "status": status,
            "kvar": kvar, "bilder": found, "saknas": missing, "pdf": pdfs, "360": tours, "formular": forms, "video": video, "karta": maps,
        })

    # PDF:er i mediebiblioteket
    pdf_lib = []
    for n in range(1, 6):
        raw = cached(f"media-pdf-{n}.json", lambda n=n: get(f"{OLD}/wp-json/wp/v2/media?mime_type=application/pdf&per_page=100&page={n}&_fields=source_url,title,date"), a.fresh)
        if not raw or "[" not in raw: break
        chunk = json.loads(raw[raw.find("["):])
        pdf_lib += chunk
        if len(chunk) < 100: break

    # Kortlänkarna: vart de leder i dag, och om adressen finns på nya sajten (ännu inte omdirigerade = "Ska flyttas").
    short = []
    for code in SHORT:
        loc = cached(f"kort-{code}.txt", lambda code=code: short_target(code), a.fresh) or ""
        ny = new_short(code, a.ny)
        short.append({"kod": code, "till": loc, "ny": ny})

    data = {"skapad": time.strftime("%Y-%m-%d %H:%M"), "sidor": out, "kort": short,
            "pdf": [{"url": d["source_url"], "titel": html.unescape(d["title"]["rendered"]), "datum": d["date"][:10]} for d in pdf_lib]}
    (ROOT / "tools/flyttlista.json").write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
    write_html(data)
    write_status(data)
    c = Counter(r["status"] for r in out)
    print("status:", dict(c), "| bilder hittade", sum(len(r["bilder"]) for r in out), "saknas", sum(len(r["saknas"]) for r in out), "| PDF i biblioteket", len(pdf_lib))


def write_status(data):
    # Siffrorna till framstegssidan (flytt.php).
    out, pdf_n = data["sidor"], len(data["pdf"])
    cs = Counter(r["status"] for r in out)
    (ROOT / "includes/flytt-status.json").write_text(json.dumps({
        "skapad": data["skapad"], "sidor": len(out), "klar": cs.get("klar", 0), "delvis": cs.get("delvis", 0),
        "bygga": cs.get("bygga", 0), "bilderOk": sum(len(r["bilder"]) for r in out),
        "bilder": sum(len(r["bilder"]) + len(r["saknas"]) for r in out), "pdf": pdf_n}, ensure_ascii=False, indent=1), encoding="utf-8")


STATUS = {"klar": ("Klar", "ok"), "delvis": ("Delvis", "warn"), "bygga": ("Ska flyttas", "todo"), "saknas": ("Saknas", "bad"), "extern": ("Extern länk", "info")}
KAT = [("behalls", "Sidor som behålls med egen adress (minst 100 klick/år)"), ("qr", "Troliga QR-sidor och tryckta länkar"),
       ("ny", "Sidor som finns med samma adress"), ("ihop", "Sidor som läggs ihop med en annan sida")]


def write_html(d):
    e = html.escape
    n = lambda x: f"{x:,}".replace(",", "\u202f")
    rows = d["sidor"]
    tot_img = sum(len(r["bilder"]) + len(r["saknas"]) for r in rows)
    ok_img = sum(len(r["bilder"]) for r in rows)
    c = Counter(r["status"] for r in rows)
    def row(r):
        lab, cls = STATUS[r["status"]]
        flags = []
        if r["pdf"]: flags.append(f'{len(r["pdf"])} PDF')
        if r["360"]: flags.append("360°")
        if r["formular"]: flags.append("formulär")
        if r["video"]: flags.append("video")
        if r["karta"]: flags.append("karta")
        imgs = len(r["bilder"]) + len(r["saknas"])
        det = []
        if r["seoTitle"]: det.append(f'<p><b>Google-titel:</b> {e(r["seoTitle"])}</p>')
        if r["seoDesc"]: det.append(f'<p><b>Beskrivning:</b> {e(r["seoDesc"])}</p>')
        if r["saknas"]:
            det.append('<p><b>Bilder som saknas på nya sajten:</b></p><div class="thumbs">' + "".join(
                f'<a href="{e(m["old"])}" target="_blank" rel="noopener"><img src="{e(m["old"])}" alt="" loading="lazy"></a>' for m in r["saknas"]) + "</div>")
        if r["pdf"]:
            det.append("<p><b>PDF:er:</b> " + ", ".join(f'<a href="{e(u)}" target="_blank" rel="noopener">{e(u.rsplit("/", 1)[-1])}</a>' for u in r["pdf"]) + "</p>")
        if r["360"]: det.append(f'<p><b>360-visningar:</b> {", ".join(r["360"])}</p>')
        if r["formular"]: det.append("<p><b>Formulär</b> på sidan: kontrollera fälten och vart det skickas.</p>")
        till = (f'<a href="{e(r["till"])}" target="_blank">{e(r["till"])}</a>' if r["till"] and r["till"].startswith("/") else e(r["till"] or "–"))
        return f'''<details class="r {cls}"><summary>
          <span class="st">{lab}</span>
          <span class="nm"><b>{e(r["title"])}</b><code>/{e(r["path"])}{"/" if r["path"] else ""}</code></span>
          <span class="to">{till}</span>
          <span class="num">{n(r["klick"]) if r["klick"] else "–"}</span>
          <span class="num">{f'{r["andel"]}&nbsp;%' if r["andel"] is not None else "–"}</span>
          <span class="num">{f'{len(r["bilder"])}/{imgs}' if imgs else "–"}</span>
          <span class="fl">{"Kvar: " + ", ".join(r["kvar"]) if r["kvar"] else " · ".join(flags)}</span></summary>
          <div class="det">{"".join(det) or '<p class="muted">Inget mer att notera.</p>'}</div></details>'''
    groups = "".join(
        f'<h2>{e(t)} <small>({sum(1 for r in rows if r["kat"] == k)})</small></h2><div class="head"><span>Status</span><span>Sida på dragso.se</span><span>På nya sajten</span><span class="num">Klick/år</span><span class="num">Text</span><span class="num">Bilder</span><span>Kvar att göra</span></div>'
        + "".join(row(r) for r in rows if r["kat"] == k) for k, t in KAT)
    used_pdf = {u for r in rows for u in r["pdf"]}
    pdf_rows = "".join(f'<tr><td><a href="{e(p["url"])}" target="_blank" rel="noopener">{e(p["titel"] or p["url"].rsplit("/", 1)[-1])}</a></td><td>{e(p["datum"])}</td><td>{"länkas från en sida" if p["url"] in used_pdf else "<span class=muted>länkas inte från någon sida</span>"}</td></tr>' for p in sorted(d["pdf"], key=lambda p: p["datum"], reverse=True))
    # Testet av gamla adresser (tools/omdirigeringar.py), om det har körts.
    om_file = ROOT / "tools/omdirigeringar.json"
    om = json.loads(om_file.read_text(encoding="utf-8")) if om_file.exists() else None
    if om:
        rs = om["adresser"]
        bad = [r for r in rs if r["fel"]]
        lab = {"ok": "Leder rätt", "extern": "Annan webbplats", "borta (avsiktligt)": "Borta med avsikt"}
        om_rows = "".join(f'<tr><td><code>{e(r["adress"])}</code></td><td>{e(r["källa"])}</td><td>{e(r["slut"])}</td>'
                          f'<td>{("<span class=st-todo>" + e(r["fel"]) + "</span>") if r["fel"] else "<span class=st-ok>" + e(lab.get(r["resultat"], r["resultat"])) + "</span>"}</td></tr>' for r in rs)
        om_html = (f'<h2>Gamla adresser <small>({len(rs)} testade {e(om["tid"])})</small></h2>'
                   f'<p class="muted">Alla sidor i gamla WordPress, alla adresser Google skickar besök till, PDF:erna, QR-koderna och WordPress egna adresser, testade mot {e(om["bas"])}. '
                   f'<b>{len(rs) - len(bad)} av {len(rs)} leder rätt</b>, högst {max(r["steg"] for r in rs)} steg. '
                   'Temats demosidor (som aldrig var Dragsös) är borta med avsikt, så att Google släpper dem. Gamla PDF:er leder till senaste versionen.</p>'
                   f'<details><summary class="muted" style="cursor:pointer">Visa alla {len(rs)} adresser</summary><table><tr><td><b>Gammal adress</b></td><td><b>Källa</b></td><td><b>Leder till</b></td><td><b>Resultat</b></td></tr>{om_rows}</table></details>')
    else:
        om_html = ""
    kort_rows = "".join(
        f'<tr><td><code>dragso.se/{e(k["kod"])}</code></td><td><a href="{e(k["till"])}" target="_blank" rel="noopener">{e(re.sub(r"^https?://(www\.)?dragso\.se", "", k["till"]) or k["till"])}</a></td>'
        f'<td>{("<span class=st-ok>" + e(k["ny"]) + "</span>") if k["ny"] else "<span class=st-todo>Ska flyttas</span>"}</td></tr>' for k in d.get("kort", []))
    page = f"""<!doctype html><html lang="sv"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Flyttlista – dragso.se till nya sajten</title>
<link rel="stylesheet" href="/assets/fonts/fonts.css">
<style>
:root {{ --paper:#f6f8f9; --surface:#fff; --ink:#1c2430; --muted:#5b6573; --line:#dfe5ea; --ok:#2f7a47; --ok-s:#e3f1e7; --warn:#8a5a00; --warn-s:#fbefd5; --todo:#1d4f91; --todo-s:#e3ecf8; --bad:#a33224; --bad-s:#f8e1de; --info:#5b6573; --info-s:#eceff2; }}
* {{ box-sizing:border-box; }} body {{ margin:0; background:var(--paper); color:var(--ink); font:400 16px/1.5 "Figtree",system-ui,sans-serif; }}
main {{ max-width:1200px; margin:0 auto; padding:40px 20px 80px; }} h1,h2 {{ font-family:"Familjen Grotesk",system-ui,sans-serif; line-height:1.15; }}
h1 {{ font-size:clamp(1.9rem,4vw,2.6rem); margin:0; }} h2 {{ font-size:1.3rem; margin:44px 0 10px; }} h2 small {{ color:var(--muted); font-weight:400; }}
p {{ margin:8px 0 0; max-width:75ch; }} .muted {{ color:var(--muted); }}
.tiles {{ display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px; margin-top:22px; }}
.tile {{ background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:14px; }} .tile b {{ display:block; font:600 1.6rem "Familjen Grotesk",sans-serif; }} .tile span {{ font-size:.88rem; color:var(--muted); }}
.head, summary {{ display:grid; grid-template-columns:110px minmax(0,2.2fr) minmax(0,1.2fr) 80px 60px 70px minmax(0,1fr); gap:10px; align-items:center; }}
.head {{ font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); padding:0 14px 6px; }}
details.r {{ background:var(--surface); border:1px solid var(--line); border-left:4px solid var(--line); border-radius:8px; margin-top:6px; }}
summary {{ list-style:none; cursor:pointer; padding:10px 14px; font-size:.92rem; }} summary::-webkit-details-marker {{ display:none; }}
.nm b {{ display:block; }} .nm code, .to {{ font:500 .8rem ui-monospace,Consolas,monospace; color:var(--muted); word-break:break-all; }}
.num {{ text-align:right; font-variant-numeric:tabular-nums; }} .fl {{ font-size:.82rem; color:var(--muted); }}
.st {{ font-size:.8rem; font-weight:700; padding:3px 8px; border-radius:999px; justify-self:start; }}
.ok {{ border-left-color:var(--ok); }} .ok .st {{ background:var(--ok-s); color:var(--ok); }}
.warn {{ border-left-color:#d69a2b; }} .warn .st {{ background:var(--warn-s); color:var(--warn); }}
.todo {{ border-left-color:var(--todo); }} .todo .st {{ background:var(--todo-s); color:var(--todo); }}
.bad {{ border-left-color:var(--bad); }} .bad .st {{ background:var(--bad-s); color:var(--bad); }}
.info .st {{ background:var(--info-s); color:var(--info); }}
.det {{ padding:4px 14px 14px; border-top:1px solid var(--line); font-size:.92rem; }}
.thumbs {{ display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }} .thumbs img {{ width:110px; height:74px; object-fit:cover; border-radius:4px; display:block; }}
table {{ width:100%; border-collapse:collapse; font-size:.92rem; margin-top:8px; }} td {{ padding:7px 8px; border-bottom:1px solid var(--line); }}
a {{ color:#1d4f91; }} .st-ok {{ color:var(--ok); font-weight:600; }} .st-todo {{ color:var(--todo); font-weight:600; }}
@media (max-width:820px) {{ .head {{ display:none; }} summary {{ grid-template-columns:1fr auto; }} summary .to, summary .fl, summary .num:nth-of-type(5) {{ display:none; }} }}
</style></head><body><main>
<p class="muted" style="margin:0 0 6px">Dragsö Camping · uppdaterad {e(d["skapad"])}</p>
<h1>Flyttlista: dragso.se till nya sajten</h1>
<p>Alla sidor på dagens dragso.se och om innehållet finns på nya sajten. Listan görs automatiskt och uppdateras allteftersom vi flyttar. Klicka på en rad för detaljer: Google-titel, bilder som saknas, PDF:er och formulär.</p>
<p class="muted"><b>Text</b> = hur stor del av sidans ord som finns på den nya sidan (grovt mått). <b>Bilder</b> = hur många av sidans bilder som finns på nya sajten (också omdöpta och omskalade).</p>
<div class="tiles">
<div class="tile"><b>{len(rows)}</b><span>sidor på dragso.se</span></div>
<div class="tile"><b>{c.get("klar", 0)}</b><span>klara</span></div>
<div class="tile"><b>{c.get("delvis", 0)}</b><span>delvis (text eller bilder saknas)</span></div>
<div class="tile"><b>{c.get("bygga", 0)}</b><span>ska flyttas med egen adress</span></div>
<div class="tile"><b>{ok_img}/{tot_img}</b><span>bilder finns på nya sajten</span></div>
<div class="tile"><b>{len(d["pdf"])}</b><span>PDF:er i mediebiblioteket</span></div>
</div>
{groups}
{om_html}

<h2>Kortlänkar i QR-koder <small>({len(d.get("kort", []))})</small></h2>
<p class="muted">Andreas QR-koder pekar på korta adresser som dragso.se/FV2. Alla behåller exakt samma adress på nya sajten, så att ingen kod behöver tryckas om. Felanmälningsformulären (ett per servicehus) blir ett formulär där servicehuset fylls i automatiskt.</p>
<table><tr><td><b>Kortadress</b></td><td><b>Leder i dag till</b></td><td><b>På nya sajten</b></td></tr>{kort_rows}</table>

<h2>PDF:er i mediebiblioteket <small>({len(d["pdf"])})</small></h2>
<p class="muted">Gamla PDF-adresser får klick från Google och kan finnas i QR-koder. De som ska vara kvar flyttas med samma adress eller skickas vidare.</p>
<table>{pdf_rows}</table>
</main></body></html>"""
    (ROOT / "design/flyttlista.html").write_text(page, encoding="utf-8")


if __name__ == "__main__":
    main()
