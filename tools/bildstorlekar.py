"""Mindre versioner av bilderna, så att mobilen inte laddar ner bilder i full storlek.

    python tools/bildstorlekar.py          (gör bara de som saknas eller är äldre än originalet)

För varje bild i assets/img (utom loggorna) skrivs assets/storlek/<samma sökväg>-<bredd>.webp i
bredderna nedan, bara de som är mindre än originalet. 360-bilderna får bara de två minsta (rutan på stugsidan;
visningen själv laddar originalet). dr_img() i includes/site/bilder.php hittar dem och skriver srcset, så
väljer webbläsaren rätt storlek själv. Mappen ligger utanför assets/img, så att versionerna inte syns i bildbiblioteket.
Bilder som laddas upp i CMS:et (uploads/) får inga versioner och visas som förut. Ladda upp assets/storlek med koden.
"""
import sys
from pathlib import Path
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
SRC, DST = ROOT / "assets/img", ROOT / "assets/storlek"
WIDTHS = [480, 960, 1600]   # samma som DR_IMG_WIDTHS i includes/site/bilder.php
SKIP = ("logo",)


def main():
    made = skipped = 0
    for f in sorted(SRC.rglob("*")):
        rel = f.relative_to(SRC).as_posix()
        if f.suffix.lower() not in (".jpg", ".jpeg", ".png", ".webp") or any(s in rel for s in SKIP): continue
        im = None
        for w in (WIDTHS[:2] if rel.startswith("360/") else WIDTHS):
            out = DST / f"{rel.rsplit('.', 1)[0]}-{w}.webp"
            if out.exists() and out.stat().st_mtime >= f.stat().st_mtime: skipped += 1; continue
            if im is None:
                im = ImageOps.exif_transpose(Image.open(f))
                im = im.convert("RGBA" if im.mode in ("RGBA", "LA", "P") else "RGB")
            if im.width <= w: continue
            out.parent.mkdir(parents=True, exist_ok=True)
            im.resize((w, round(im.height * w / im.width)), Image.LANCZOS).save(out, "WEBP", quality=78, method=6)
            made += 1
    total = sum(p.stat().st_size for p in DST.rglob("*.webp")) / 1e6
    print(f"{made} nya, {skipped} redan klara, assets/storlek: {total:.1f} MB")


if __name__ == "__main__":
    main()
