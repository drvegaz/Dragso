"""Testar att alla adresser på gamla dragsocamping.com leder till rätt engelska sida (dragsocamping.php).

    python tools/dragsocamping.py                      # lokalt: php -S localhost:8766 router.php
    python tools/dragsocamping.py --bas https://www.dragsocamping.com   # efter bytet

Lokalt skickas Host: www.dragsocamping.com till den lokala servern. Adresserna (sidor och inlägg i gamla WordPress,
hämtade 2026-12-02 från /wp-json/wp/v2/pages och /posts) ligger i tools/dragsocamping-adresser.json.
Fel: första svaret är inte en 301, eller målet svarar inte 200.
"""
import argparse, json, urllib.error, urllib.parse, urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None


def get(url, host=None, follow=False):
    h = {"User-Agent": "Mozilla/5.0 (dragso-test)"}
    if host: h["Host"] = host
    op = urllib.request.build_opener() if follow else urllib.request.build_opener(NoRedirect)
    try:
        r = op.open(urllib.request.Request(url, headers=h), timeout=30)
        return r.status, None
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--bas", default="http://localhost:8766")
    a = ap.parse_args()
    lokal = "localhost" in a.bas
    fel = 0
    for p in json.load(open(ROOT / "tools/dragsocamping-adresser.json", encoding="utf-8")):
        code, loc = get(a.bas + p, "www.dragsocamping.com" if lokal else None)
        slut = get(urllib.parse.urljoin(a.bas, loc), follow=True)[0] if loc else None
        ok = code == 301 and slut == 200
        fel += not ok
        print(("   " if ok else "FEL"), f"{p:45} {code} → {loc} ({slut})")
    print(f"{fel} fel")


if __name__ == "__main__":
    main()
