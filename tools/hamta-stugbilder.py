"""Hämtar stugornas bilder, planlösningar och 360-visningar från gamla dragso.se (WordPress) till nya sajten.

    python tools/hamta-stugbilder.py

Läser varje gammal stugsida, tar bilderna som hör till just den sidan (inte märkena som finns på alla sidor),
och 360-visningarna (tillägget iPanorama, /wp-json/ipanorama/v1/item/<id>). Sparar
  assets/img/stugor/<stuga>/NN.jpg       bilder, högst 1600 px
  assets/img/stugor/<stuga>/plan.jpg     planlösningen
  assets/img/360/<stuga>/<id>-N.jpg      panoramabilder (equirektangulära), högst 4096 px breda
och skriver tools/stugbilder.json med fälten gallery, plan och tours per stugsida, som sedan läggs in i site.json.
Bara läsning mot dragso.se, en sida i taget. Kör om när Andreas har lagt till bilder i WordPress före bytet.
"""
import io, json, re, sys, time, urllib.parse, urllib.request
from collections import Counter
from pathlib import Path
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
UA = {"User-Agent": "Mozilla/5.0 (dragso-flytt)"}
# gammal sida -> ny stugsida (pages.<nyckel>)
PAGES = {"orlogsbyn": "orlogsbyn", "stugsvit": "stugsviter", "stugsviterteman": "stugsviter", "luxus-sjalvhushallsstuga": "varldsarvsbyn",
         "sjalvhushallsstuga": "fiskebyn", "fyrbaddsstuga": "skargardsbyn-4", "trebaddsstuga": "skargardsbyn-3",
         "tvabaddsstugan": "strandstugan", "dragsostugan": "dragsostugan", "husbaten": "husbaten", "vandrarhem": "rum"}
NAMES = {"orlogsbyn": "Örlogsbyn", "stugsviter": "Stugsviterna", "varldsarvsbyn": "Världsarvsbyn", "fiskebyn": "Fiskebyn",
         "skargardsbyn-4": "Skärgårdsbyn, fyra bäddar", "skargardsbyn-3": "Skärgårdsbyn, tre bäddar", "strandstugan": "Strandstugan",
         "dragsostugan": "Dragsöstugan", "husbaten": "Husbåten", "rum": "Vandrarhemsrummet"}


def get(url, binary=False):
    url = urllib.parse.quote(url, safe=":/?=&%")   # å, ä, ö och mellanslag i filnamn
    for i in range(3):
        try:
            data = urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=60).read()
            time.sleep(0.3)
            return data if binary else data.decode("utf-8", "replace")
        except Exception as e:
            if i == 2: raise
            time.sleep(2)


def original(u):
    u = re.sub(r"^https://usercontent\.one/wp/www\.dragso\.se", "https://www.dragso.se", u)
    u = re.sub(r"(?<=dragso\.se)/(?:\.\./)+", "/", u)   # relativa ../ i WordPress-sidan
    return re.sub(r"-\d{2,4}x\d{2,4}(?=\.(?:jpe?g|png|webp)$)", "", u, flags=re.I)


def page_images(slug):
    h = get(f"https://www.dragso.se/{slug}/").replace("\\/", "/")
    tours = list(dict.fromkeys(re.findall(r"ipanorama/virtualtour/(\d+)", h)))
    cand = re.findall(r'(?:src|data-lazy-src|data-src|href|data-thumb|data-original)="(https://[^"]+/wp-content/uploads/[^"]+?\.(?:jpe?g|png|webp))"', h, re.I)
    cand += re.findall(r"url\(['\"]?(https://[^'\")]+/wp-content/uploads/[^'\")]+?\.(?:jpe?g|png|webp))", h, re.I)
    imgs = list(dict.fromkeys(original(u) for u in cand if not re.search(r"logo|loggo|icon|ikon", u, re.I)))
    return imgs, tours


def ahash(data):
    """Enkelt bildavtryck (8x8 gråskala), för att hitta samma bild i olika filer och storlekar."""
    im = Image.open(io.BytesIO(data)).convert("L").resize((16, 16), Image.LANCZOS)
    px = list(im.getdata()); avg = sum(px) / len(px)
    return sum(1 << i for i, v in enumerate(px) if v > avg)


def same(a, b):
    return bin(a ^ b).count("1") <= 20


def save(data, dest, maxw, maxh=None, q=80):
    im = ImageOps.exif_transpose(Image.open(io.BytesIO(data))).convert("RGB")
    if maxh is None:
        im.thumbnail((maxw, maxw), Image.LANCZOS)
    else:
        im.thumbnail((maxw, maxh), Image.LANCZOS)
    dest.parent.mkdir(parents=True, exist_ok=True)
    im.save(dest, "JPEG", quality=q, optimize=True, progressive=True)
    return im.size


def main():
    found = {slug: page_images(slug) for slug in PAGES}
    # Märken och annat som finns på många sidor hör inte till stugan.
    common = {u for u, n in Counter(u for imgs, _ in found.values() for u in set(imgs)).items() if n >= 4}
    out = {}
    for slug, (imgs, tours) in found.items():
        key = PAGES[slug]
        o = out.setdefault(key, {"photos": [], "plan": None, "tours": []})
        for u in imgs:
            if u in common: continue
            if re.search(r"planlosning", u, re.I):
                o["plan"] = o["plan"] or u
            elif u not in o["photos"]:
                o["photos"].append(u)
        for t in tours:
            if any(x["id"] == t for x in o["tours"]): continue
            raw = get(f"https://www.dragso.se/wp-json/ipanorama/v1/item/{t}")
            d = json.loads(raw[raw.find("{"):])
            scenes = [{"title": (s.get("title") or "").strip(), "src": s["image"]} for s in d.get("scenes", []) if s.get("image")]
            o["tours"].append({"id": t, "title": (d.get("title") or "").strip(), "scenes": scenes})

    site = json.loads((ROOT / "data/site.json").read_text(encoding="utf-8"))
    result = {}
    for key, o in out.items():
        name = NAMES[key]
        seen = []   # avtryck för sidans stora bild och de bilder som redan tagits med
        hero = site["pages"].get(key, {}).get("image")
        if hero and (ROOT / hero).is_file(): seen.append(ahash((ROOT / hero).read_bytes()))
        gallery = []
        for u in o["photos"]:
            i = len(gallery) + 1
            rel = f"assets/img/stugor/{key}/{i:02d}.jpg"
            try:
                data = get(u, True)
                hsh = ahash(data)
                if any(same(hsh, x) for x in seen):
                    print("  dubblett, hoppar över", u.split("/uploads/")[-1]); continue
                seen.append(hsh)
                save(data, ROOT / rel, 1600)
            except Exception as e:
                print("  hoppar över", u, e); continue
            gallery.append({"image": rel, "imageAlt": f"{name}, bild {i}"})
        plan = None
        if o["plan"]:
            rel = f"assets/img/stugor/{key}/plan.jpg"
            try:
                save(get(o["plan"], True), ROOT / rel, 1600, q=85)
                plan = {"image": rel, "imageAlt": f"Planlösning, {name}"}
            except Exception as e:
                print("  hoppar över planlösningen", o["plan"], e)
        tours = []
        for t in o["tours"]:
            scenes = []
            for j, s in enumerate(t["scenes"], 1):
                rel = f"assets/img/360/{key}/{t['id']}-{j}.jpg"
                try:
                    save(get(s["src"], True), ROOT / rel, 4096, 2048, q=82)
                except Exception as e:
                    print("  hoppar över 360-bilden", s["src"], e); continue
                scenes.append({"title": s["title"] or f"Vy {j}", "image": rel})
            tours.append({"title": t["title"] or name, "scenes": scenes})
        result[key] = {"gallery": gallery, "plan": plan, "tours": tours}
        print(f"{key:15} bilder {len(gallery):3}  planlösning {'ja' if plan else 'nej'}  360: {sum(len(t['scenes']) for t in tours)} vyer i {len(tours)} visningar")
    (ROOT / "tools/stugbilder.json").write_text(json.dumps(result, ensure_ascii=False, indent=1), encoding="utf-8")


if __name__ == "__main__":
    main()
