"""Testar att alla gamla adresser på dragso.se leder rätt på nya sajten (testservern, eller skarpt efter bytet).

    python tools/omdirigeringar.py [--bas https://dragso.arcticweb.se] [--gsc C:/Web/Dragso_Search-2026-12-02/Sidor.csv]

Adresserna: alla sidor i gamla WordPress (tools/.flytt-cache från flyttlista.py), alla adresser i Search Console-
exporten, PDF:erna i mediebiblioteket, QR-kodernas kortlänkar och vanliga WordPress-adresser (feed, sitemap osv).
Varje adress följs steg för steg (högst 6 omdirigeringar). Fel: slutar inte med 200, slinga, eller fler än två steg.
Skriver tools/omdirigeringar.json, som flyttlista.py visar.
"""
import argparse, csv, json, re, sys, time, urllib.parse, urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
CACHE = ROOT / "tools/.flytt-cache"
UA = {"User-Agent": "Mozilla/5.0 (dragso-omdirigeringar)"}
EXTRA = ["/feed/", "/comments/feed/", "/sitemap_index.xml", "/page-sitemap.xml", "/wp-sitemap.xml", "/category/okategoriserade/",
         "/?page_id=2", "/wp-login.php", "/wp-admin/", "/en/", "/ReturnOfGrim", "/kontakta-oss/", "/form/kontakt/"]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None


OPENER = urllib.request.build_opener(NoRedirect)


def step(url):
    try:
        r = OPENER.open(urllib.request.Request(url, headers=UA, method="GET"), timeout=30)
        return r.status, None
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location")
    except Exception as e:
        return 0, None


def follow(base, path):
    url, chain, seen = base + urllib.parse.quote(path, safe="/?=&%:#"), [], set()
    for _ in range(7):
        code, loc = step(url)
        chain.append([code, url.replace(base, "") or "/"])
        if code in (301, 302, 303, 307, 308) and loc:
            nxt = urllib.parse.urljoin(url, loc)
            if nxt in seen: return chain, "slinga"
            seen.add(nxt); url = nxt
            if not nxt.startswith(base): chain.append([0, nxt]); return chain, "extern"
            continue
        return chain, ("ok" if code == 200 else f"{code}")
    return chain, "för många steg"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--bas", default="https://dragso.arcticweb.se")
    ap.add_argument("--gsc", default="C:/Web/Dragso_Search-2026-12-02/Sidor.csv")
    a = ap.parse_args()
    paths = {}
    def add(p, src):
        p = re.sub(r"^https?://(www\.)?dragso\.se", "", p).replace("https://usercontent.one/wp/www.dragso.se", "")
        if not p.startswith("/"): p = "/" + p
        paths.setdefault(p, src)
    for f in sorted(CACHE.glob("pages-*.json")):
        raw = f.read_text(encoding="utf-8")
        for x in json.loads(raw[raw.find("["):]): add(x["link"], "sida")
    if Path(a.gsc).exists():
        for r in csv.DictReader(open(a.gsc, encoding="utf-8")):
            if not r["Populäraste sidorna"].startswith("https://www.dragso.se"): continue
            add(r["Populäraste sidorna"], "google")
    for f in sorted(CACHE.glob("media-pdf-*.json")):
        raw = f.read_text(encoding="utf-8")
        for x in json.loads(raw[raw.find("["):]): add(x["source_url"], "pdf")
    for code in ["HG", "TF", "FC1", "FC2", "FO1", "FO2", "FO3", "FO4", "F01", "F02", "F03", "F04", "FV1", "FV2", "FV3", "FV4", "FTT", "FT", "DU", "so",
                 "icj1", "review", "ankomst", "sb", "ba", "c"]:
        add("/" + code, "qr")
    for p in EXTRA: add(p, "wordpress")

    out = []
    for p, src in paths.items():
        chain, res = follow(a.bas, p)
        hops = len([c for c in chain if c[0] in (301, 302, 303, 307, 308)])
        # Avsiktligt: 410 = borta för gott (temats demoinnehåll), 404 för WordPress inloggning (finns inte längre).
        if res == "410" or (res == "404" and p.startswith(("/wp-login", "/wp-admin"))): res = "borta (avsiktligt)"
        flag = res if res not in ("ok", "extern", "borta (avsiktligt)") else ("lång kedja" if hops > 2 else "")
        out.append({"adress": p, "källa": src, "resultat": res, "steg": hops, "slut": chain[-1][1], "fel": flag, "kedja": chain})
        time.sleep(0.05)
    out.sort(key=lambda r: (r["fel"] == "", r["källa"], r["adress"]))
    (ROOT / "tools/omdirigeringar.json").write_text(json.dumps({"bas": a.bas, "tid": time.strftime("%Y-%m-%d %H:%M"), "adresser": out}, ensure_ascii=False, indent=1), encoding="utf-8")
    bad = [r for r in out if r["fel"]]
    print(f"{len(out)} adresser, {len(bad)} med fel")
    for r in bad: print(f"  {r['fel']:14} {r['källa']:9} {r['adress'][:70]:70} -> {r['slut'][:60]}")


if __name__ == "__main__":
    main()
