"""Flyttar in sidorna som ska behållas från gamla dragso.se (WordPress) till nya sajten, med samma adress.

    python tools/hamta-sidor.py                        alla sidor (skriver också sidfilerna, sidor.php och .htaccess)
    python tools/hamta-sidor.py --bara jobba-hos-oss,…  bara de sidorna: uppdaterar dem i tools/sidor-import.json
Gamla sidor och bilder sparas i tools/.flytt-cache/ (hämtas en gång).
2026-12-02: rubrikmoduler (<h3><p>…</p></h3>), helt fetstilta stycken (lista eller underrubrik), en fetstilt
första rad ("Vad ingår?", "Allmänt:") som underrubrik och bakgrundsbilder i CSS (vc_custom_…) följer med.

För varje sida i SIDOR: rubriker, stycken, listor och tabellrader blir avsnitt (sections: [{title, body}]), bilderna
huvudbild (image) och galleri (gallery), PDF:er, filmer och kartor länkar (links), och Yoast-titeln och beskrivningen
blir seoTitle och summary. Bilder som redan finns på nya sajten återanvänds (bildavtryck), övriga sparas i
assets/img/sidor/<sida>/, PDF:er i assets/pdf/.
Skriver:
  <sida>.php                    sidfilen (tre rader, mallen är includes/textsida.php)
  includes/sidor.php            sidorna: namn → adress, föräldersida (läses av site.php och router.php)
  tools/sidor-import.json       innehållet, som läggs in i site.json med tools/sidor-in.php
  .htaccess                     blocket mellan "# Sidor från gamla sajten" och "# /Sidor från gamla sajten"
Innehållet skrivs inte direkt i site.json (det lever på servern); se tools/sidor-in.php.
"""
import hashlib, html, io, json, re, sys, time, urllib.parse, urllib.request
from html.parser import HTMLParser
from pathlib import Path
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
CACHE = ROOT / "tools/.flytt-cache"
OLD = "https://www.dragso.se"
UA = {"User-Agent": "Mozilla/5.0 (dragso-flytt)"}

# Gammal adress → (sidans namn = filnamn, föräldersida på nya sajten för brödsmulorna).
SIDOR = {
    "omradeskarta": ("omradeskarta", "camping"), "camping-karlskrona/priser-camping": ("priser-camping", "camping"),
    "aktiviteter/aventyrsminigolf": ("aventyrsminigolf", "aktiviteter"), "bastuflotte": ("bastuflotte", "aktiviteter"),
    "camping-karlskrona/midsommar": ("midsommar", "camping"), "motorbat": ("motorbat", "aktiviteter"),
    "skargardstrafiken": ("skargardstrafiken", "hitta-hit"), "pasklov": ("pasklov", ""),
    "information/restaurang-butik": ("restaurang-butik", "information"), "ankomst-pa-dragso": ("ankomst-pa-dragso", "hitta-hit"),
    "aktiviteter/sommarprogram": ("sommarprogram", "aktiviteter"), "infor-ankomst": ("infor-ankomst", "hitta-hit"),
    "information/bokningsregler": ("bokningsregler", "information"), "kanot": ("kanot", "aktiviteter"),
    "trampbat": ("trampbat", "aktiviteter"), "kontakta-oss/jobba-hos-oss": ("jobba-hos-oss", "kontakt"),
    "information/ordningsregler": ("ordningsregler", "information"),   # gaddsafari borttagen 2026-12-04
    "aktiviteter/biljardgolf": ("biljardgolf", "aktiviteter"), "camping-karlskrona/for-eftersasong": ("for-eftersasong", "camping"),
    "aktiviteter/uthyrning": ("uthyrning", "aktiviteter"), "cykel": ("cykel", "aktiviteter"), "information": ("information", ""),
    "obokningsbara-platser": ("obokningsbara-platser", "camping"), "kajak": ("kajak", "aktiviteter"),
    "utflyktsmal-i-narheten": ("utflyktsmal-i-narheten", "hitta-hit"), "aktiviteter/sportfiske": ("sportfiske", "aktiviteter"),
    "shuffleboard": ("shuffleboard", "aktiviteter"), "returnofgrim": ("returnofgrim", "aktiviteter"), "baddsoffa": ("baddsoffa", "boende"),
    # Omgång 2 (2026-12-02): sidor som först slogs ihop med en större sida men har eget innehåll.
    "konferens": ("konferens", "kontakt"), "event": ("event", "kontakt"), "stugor/foretagsboende": ("foretagsboende", "boende"),
    "friskvard": ("friskvard", "aktiviteter"), "sup": ("sup", "aktiviteter"), "vattencykel": ("vattencykel", "aktiviteter"),
    "skattjakt": ("skattjakt", "aktiviteter"), "om-dragso": ("om-dragso", ""), "tillganlighet": ("tillganlighet", ""),
    "seniorlager": ("seniorlager", ""), "stadning": ("stadning", "boende"), "stadlista": ("stadlista", "boende"),
    "internet-access-wifi": ("internet-access-wifi", "information"), "kontakta-oss/avbokning": ("avbokning", "kontakt"),
    "kontakta-oss/forsaljare": ("forsaljare", "kontakt"), "for-forening": ("for-forening", "kontakt"),
    "paket-erbjudanden": ("paket-erbjudanden", ""), "hallbarhet": ("hallbarhet", ""),
    "kosystem-hogsasong": ("kosystem-hogsasong", "camping"), "platsstorlekar": ("platsstorlekar", "camping"),
    "fototavling": ("fototavling", ""),
}
# Rättade sidtitlar (WordPress-titeln är ibland versaler eller har stavfel).
TITLAR = {"information": "Information", "skargardstrafiken": "Skärgårdstrafiken", "ankomst-pa-dragso": "Ankomst på Dragsö",
          "for-eftersasong": "För- och eftersäsong", "returnofgrim": "Return of Grim", "baddsoffa": "Bäddsoffan",
          "priser-camping": "Priser camping", "restaurang-butik": "Restaurang och butik", "motorbat": "Motorbåt",
          "tillganlighet": "Tillgänglighet", "internet-access-wifi": "Internet och wifi", "sup": "SUP",
          "paket-erbjudanden": "Paket och erbjudanden", "foretagsboende": "Företagsboende", "kosystem-hogsasong": "Kösystem på högsäsong",
          "for-forening": "För föreningar", "om-dragso": "Om Dragsö", "stadlista": "Städlista", "stadning": "Städning och utcheckning",
          "seniorlager": "Seniorläger", "fototavling": "Fototävling", "hallbarhet": "Hållbarhet", "friskvard": "Friskvård",
          "forsaljare": "Försäljare", "avbokning": "Avbokning", "skattjakt": "Skattjakt", "platsstorlekar": "Platsstorlekar",
          "konferens": "Konferens", "event": "Event", "vattencykel": "Vattencykel"}
# Sidor med egen sidfil i stället för mallen (innehållet importeras ändå till pages.<namn>).
# Samlade på Grupper och företag (grupper.php, DR_GRUPPER i includes/site/adresser.php): sidfilen skickar till /grupper#<namn>.
EGNA_SIDOR = {"omradeskarta", "infor-ankomst", "platsstorlekar", "for-eftersasong", "biljardgolf", "shuffleboard", "returnofgrim", "hallbarhet", "fototavling", "forsaljare", "internet-access-wifi", "information", "ankomst-pa-dragso", "kosystem-hogsasong", "stadlista", "avbokning", "uthyrning", "kajak", "kanot", "sup", "trampbat", "vattencykel", "cykel", "konferens", "event", "friskvard", "for-forening", "seniorlager", "paket-erbjudanden"}
MANUELLT = {k: v for k, v in json.loads((Path(__file__).resolve().parent / "sidor-manuellt.json").read_text(encoding="utf-8")).items() if not k.startswith("_")}
JUNK = re.compile(r"Warning:|Notice:|Deprecated:|Undefined (variable|index|array key)|/customers/\d|wp-content/plugins", re.I)
# Rester av WordPress-formulär (SureForms, pwebcontact) och kortkoder. Formulären finns inte kvar; sidan har kontaktrutan.
FORM_JUNK = re.compile(r"^(This field is required\.?|There was an error trying to submit your form\..*|Submit|Click to upload or drag and drop"
                       r"|Ladda upp sjukintyg:?|Fyll\s+i\s+formulär(et)?\s+nedan.*|Klicka\s+på\s+knappen\s+ovan.*|Bokningsförfrågan|(boka online\s*)+|Slider with alias .*|There is nothing to show here!?)$", re.I)
SHORTCODE = re.compile(r"\[/?[a-z_]+(?: [^\]]*)?\]")
SKIP_TEXT = re.compile(r"^(tillbaka( till)?|läs mer|klicka här|boka (här|nu|online))\b.*$", re.I)


def get(url, binary=False):
    f = CACHE / (("bin-" if binary else "txt-") + hashlib.sha1(url.encode()).hexdigest()[:20])
    if f.exists():
        data = f.read_bytes()
        return (data or None) if binary else (data.decode("utf-8") if data else None)
    data = _get(url, binary)
    CACHE.mkdir(parents=True, exist_ok=True)
    f.write_bytes((data or b"") if binary else (data or "").encode("utf-8"))
    return data


def _get(url, binary=False):
    url = urllib.parse.quote(url, safe=":/?=&%#")
    for i in range(3):
        try:
            data = urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=60).read()
            time.sleep(0.25)
            return data if binary else data.decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            if e.code == 404: return None
            if i == 2: raise
        except Exception:
            if i == 2: raise
        time.sleep(2)


def original(u):
    u = html.unescape(u)
    if u.startswith("//"): u = "https:" + u
    u = re.sub(r"^https://usercontent\.one/wp/www\.dragso\.se", OLD, u)
    u = re.sub(r"^https?://(www\.)?dragso\.se", OLD, u)
    u = re.sub(r"(?<=dragso\.se)/(?:\.\./)+", "/", u)
    return re.sub(r"-\d{2,4}x\d{2,4}(?=\.(?:jpe?g|png|webp)$)", "", u, flags=re.I)


def ahash(data):
    im = Image.open(io.BytesIO(data)).convert("L").resize((16, 16), Image.LANCZOS)
    px = list(im.tobytes()); avg = sum(px) / len(px)
    return sum(1 << i for i, v in enumerate(px) if v > avg)


VOID = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"}


class Blocks(HTMLParser):
    """Sidans innehåll i ordning: ('h', text), ('p', text), ('li', text), ('row', text), ('img', src), ('a', href, text), ('iframe', src)."""
    def __init__(self, bg=None):
        super().__init__(convert_charrefs=True)
        self.out, self.buf, self.stack, self.skip, self.cells, self.link = [], [], [], 0, None, None
        self.tables = 0
        self.bg = bg or {}   # CSS-klass (vc_custom_…) → bakgrundsbild
        self.btn = None      # pågående knapp/länk som ska bli en länkknapp: (href, position i buf)
        # Rader som är dolda på stor skärm (vc_hidden-lg) är mobilversionen av samma innehåll: hoppas över, annars kommer
        # texten två gånger (Midsommar, Inför ankomst m.fl.). depth = antal öppna element, hidden_at = där döljandet började.
        self.depth, self.hidden_at = 0, None
        # Bildruta (dfd-info-banner: bild, rubrik som "RESTAURANG", osynlig länk över rutan) → en länkknapp.
        self.banner = None

    def flush(self, kind):
        t = re.sub(r"[ \t\u00a0]+", " ", "".join(self.buf)).strip()
        t = re.sub(r" *\n *", "\n", t).strip("\n ")
        self.buf = []
        if not t.replace("\x01", "").replace("\x02", "").strip(): return
        if kind != "p":
            self.out.append((kind, t.replace("\x01", "").replace("\x02", "")))
            return
        # Fetstil (\x01 … \x02): vilka rader är helt fetstilta?
        lines, bold, on = [], [], False
        for raw in t.split("\n"):
            states = []
            for ch in raw:
                if ch == "\x01": on = True
                elif ch == "\x02": on = False
                elif not ch.isspace(): states.append(on)
            plain = raw.replace("\x01", "").replace("\x02", "").strip()
            if not plain: continue
            lines.append(plain); bold.append(bool(states) and all(states))
        if not lines: return
        short = lambda x: len(x) <= 70 and not x.endswith((".", "!"))   # en fråga ("Vad ingår?") går bra som rubrik
        if all(bold) and len(lines) >= 2 and all(len(x) <= 80 for x in lines):
            for x in lines: self.out.append(("li", x))                     # t.ex. yrkena på Jobba hos oss
        elif all(bold) and len(lines) == 1 and short(lines[0]):
            self.out.append(("h", lines[0].rstrip(":")))                   # fetstilt rad = underrubrik
        elif bold[0] and short(lines[0]) and len(lines) >= 2 and not any(bold[1:]):
            self.out.append(("h", lines[0].rstrip(":")))                   # "Vad ingår?" + rader, "Allmänt:" + text
            rest = lines[1:]
            if len(rest) >= 3 and all(len(x) <= 100 for x in rest):
                for x in rest: self.out.append(("li", x))
            else:
                self.out.append(("p", "\n".join(rest)))
        else:
            self.out.append(("p", "\n".join(lines)))

    def handle_starttag(self, tag, a):
        a = dict(a)
        if tag not in VOID:
            self.depth += 1
            if self.hidden_at is None and {"vc_hidden-lg", "dfd_vc_hidden-lg"} & set((a.get("class") or "").split()):
                self.hidden_at = self.depth
        if self.hidden_at is not None:
            # Mobilkopian: texten hoppas över, men bilderna behålls (datorversionen kan sakna dem, t.ex. tidtabellen på
            # Ankomst). Samma bild två gånger sorteras bort med bildavtrycket.
            if tag == "img":
                src = a.get("data-lazy-src") or a.get("data-src") or a.get("src") or ""
                if "/wp-content/uploads/" in src: self.out.append(("img", original(src)))
            if tag == "a" and re.search(r"/wp-content/uploads/.+\.(?:jpe?g|png|webp)$", a.get("href") or "", re.I):
                self.out.append(("img", original(a.get("href"))))
            for c in (a.get("class") or "").split():
                if c in self.bg: self.out.append(("img", original(self.bg[c])))
            return
        if self.banner is None and tag == "div" and "dfd-info-banner" in (a.get("class") or "").split():
            self.banner = {"depth": self.depth, "fields": {"title": [], "sub": [], "desc": []}, "field": None,
                           "field_depth": 0, "href": "", "links": [], "link": None}
            return
        if self.banner is not None:
            b, cls = self.banner, (a.get("class") or "").split()
            if tag == "a":
                if "full-box-link" in cls: b["href"] = a.get("href") or ""
                else: b["link"] = [a.get("href") or "", []]
            elif tag == "br" and b["field"]: b["fields"][b["field"]].append("\n")
            elif tag == "img":
                src = a.get("data-lazy-src") or a.get("data-src") or a.get("src") or ""
                if "/wp-content/uploads/" in src: b["img"] = original(src)
            for key, c in (("title", "info-box-title"), ("sub", "info-box-subtitle"), ("desc", "description")):
                if c in cls and tag not in VOID: b["field"], b["field_depth"] = key, self.depth
            return
        if tag in ("script", "style", "noscript", "svg"): self.skip += 1; return
        if self.skip: return
        for c in (a.get("class") or "").split():   # bakgrundsbild via CSS-klass, där raden börjar
            if c in self.bg: self.out.append(("img", original(self.bg[c])))
        m = re.search(r"background-image:\s*url\(['\"]?([^'\")]+/wp-content/uploads/[^'\")]+)", a.get("style") or "")
        if m: self.out.append(("img", original(m.group(1))))
        if tag == "p" and self.stack and self.stack[-1][0] == "h": return   # <h3><p>Rubrik</p></h3> (temats rubrikmodul)
        if tag in ("strong", "b"): self.buf.append("\x01"); return
        if tag in ("h1", "h2", "h3", "h4", "h5", "h6", "p", "li"):
            self.flush("p"); self.stack.append(tag)
        elif tag == "table": self.tables += 1   # varje tabell blir en egen tabell (t.ex. pristabellen direkt efter tidtabellen)
        elif tag == "tr": self.cells = []
        elif tag in ("td", "th") and self.cells is not None: self.buf = []
        elif tag == "br": self.buf.append("\n")
        elif tag == "img":
            srcset = (a.get("data-lazy-srcset") or a.get("srcset") or "").split(",")[0].strip().split(" ")[0]
            src = a.get("data-lazy-src") or a.get("data-src") or srcset or a.get("src") or ""
            if "/wp-content/uploads/" in src: self.out.append(("img", original(src)))
        elif tag == "a":
            # WordPress-knappar (dfd-button, vc_btn) och länkar som är en uppmaning ("Till havsvikens hemsida") blir
            # länkknappar (links); avgörs för länkar i texten när texten är känd (handle_endtag).
            cls = a.get("class") or ""
            self.btn = (a.get("href") or "", len(self.buf), "dfd-button" in cls or "vc_btn" in cls)
            self.link = (a.get("href") or "", len(self.buf))
            if re.search(r"/wp-content/uploads/.+\.(?:jpe?g|png|webp)$", a.get("href") or "", re.I):   # länk till en större bild
                self.out.append(("img", original(a.get("href"))))
        elif tag == "iframe":
            src = a.get("data-lazy-src") or a.get("src") or ""
            if src and not src.startswith("about:"): self.out.append(("iframe", src))

    def handle_endtag(self, tag):
        if tag not in VOID:
            was_hidden = self.hidden_at is not None
            if was_hidden and self.depth == self.hidden_at: self.hidden_at = None
            self.depth = max(0, self.depth - 1)
            if was_hidden: return
            if self.banner is not None and self.depth < self.banner["depth"]:
                b, self.banner = self.banner, None
                f = {k: re.sub(r"[ \t]+", " ", "".join(v)).strip() for k, v in b["fields"].items()}
                if f["sub"] or f["desc"]:   # ruta med text: rubrik, text och länkarna
                    if b.get("img"): self.out.append(("img", b["img"]))
                    if f["title"]: self.out.append(("h", f["title"]))
                    self.out.append(("p", "\n".join(x for x in (f["sub"], f["desc"]) if x)))
                    for href, text in b["links"]: self.out.append(("btn", href, text))
                    if b["href"]: self.out.append(("btn", b["href"], f["title"]))
                elif b["href"]:   # bildruta: en länkknapp (utan rubrik, t.ex. appbutiker: knapptext efter adressen)
                    self.out.append(("btn", b["href"], f["title"]))
                return
            if self.banner is not None:
                b = self.banner
                if tag == "a" and b["link"] is not None:
                    href, text = b["link"]; b["link"] = None
                    t = re.sub(r"\s+", " ", "".join(text)).strip()
                    if href and t: b["links"].append((href, t))
                if b["field"] and self.depth < b["field_depth"]: b["field"] = None
                return
        if self.banner is not None:
            return
        if tag in ("script", "style", "noscript", "svg"): self.skip = max(0, self.skip - 1); return
        if self.skip: return
        if tag in ("strong", "b"): self.buf.append("\x02"); return
        if tag == "p" and self.stack and self.stack[-1][0] == "h": return
        if tag == "a" and self.btn:
            href, start, knapp = self.btn; self.btn = None
            text = re.sub(r"\s+", " ", "".join(self.buf[start:]).replace("\x01", "").replace("\x02", "")).strip()
            if text and not re.search(r"\.pdf($|\?)", href, re.I) and not href.startswith(("mailto:", "tel:", "#")) and \
                    (knapp or re.match(r"(till |läs mer|besök |boka |gå till |se |klicka )", text, re.I)):
                del self.buf[start:]
                self.out.append(("btn", href, text))
                self.link = None
                return
            # Övriga länkar i texten ("mer information hittar ni här", "Biljardgolf"): texten står kvar och länken
            # blir också en länkknapp, så att adressen inte försvinner.
            if text and href and not re.search(r"\.(pdf|jpe?g|png|webp)($|\?)", href, re.I) \
                    and not href.startswith(("mailto:", "tel:", "#", "javascript:")):
                self.out.append(("btn", href, text))
        if tag == "a" and self.link:
            href, start = self.link; self.link = None
            text = "".join(self.buf[start:]).replace("\x01", "").replace("\x02", "").strip()
            if re.search(r"\.pdf($|\?)", href, re.I): self.out.append(("a", original(href), text))
        elif tag in ("td", "th") and self.cells is not None:
            t = re.sub(r"\s+", " ", "".join(self.buf).replace("\x01", "").replace("\x02", "")).strip(); self.buf = []
            if t: self.cells.append(t)
        elif tag == "tr" and self.cells is not None:
            if self.cells: self.out.append(("row", " | ".join(self.cells), self.tables))
            self.cells = None
        elif tag in ("h1", "h2", "h3", "h4", "h5", "h6", "p", "li") and self.stack:
            self.stack.pop()
            self.flush("h" if tag.startswith("h") else tag)

    def handle_data(self, d):
        if self.banner is not None:
            b = self.banner
            if b["link"] is not None: b["link"][1].append(d)
            elif b["field"]: b["fields"][b["field"]].append(d)
            return
        if not self.skip and self.hidden_at is None: self.buf.append(d)


def nice(t):
    """VERSALER → Versaler (rubriker i WordPress är ofta skrivna med versaler)."""
    letters = [c for c in t if c.isalpha()]
    if letters and sum(c.isupper() for c in letters) / len(letters) > 0.8 and len(letters) > 3:
        t = t.lower()
        t = t[0].upper() + t[1:]
    return t


def textlike(t):
    """En "rubrik" som egentligen är text: lång, en hel mening eller flera rader."""
    return len(t) > 48 or t.rstrip().endswith((".", "!")) or "\n" in t   # en kort fråga ("Vad ingår?") får vara rubrik


def tidy(sections):
    """WordPress-sidorna använder ofta rubrikformat för vanlig text. Rubriker som ser ut som text blir text, och
    korta rader utan egen text under en rubrik (t.ex. "Campingplats 13:00" under "Utcheckning") blir rader där."""
    out = []
    for s in sections:
        title, body = s["title"].strip(), s["body"].strip()
        if "\n" in title:   # rubrik på flera rader: första raden är rubriken, resten text
            first, rest = title.split("\n", 1)
            title, body = first.strip(), (rest.strip() + ("\n\n" + body if body else "")).strip()
        if title and textlike(title):
            body = (title + ("\n\n" + body if body else "")).strip()
            title = ""
        if not title and out:
            prev = out[-1]
            if body:
                sep = "\n" if prev["title"] and not prev["body"] else "\n\n"
                prev["body"] = (prev["body"] + sep + body).strip()
            continue
        out.append({"title": title, "body": body})
    # En rubrik utan text följd av korta rubriker utan text: de korta är rader under den första.
    res = []
    for s in out:
        if res and res[-1]["title"] and s["title"] and not s["body"] and len(s["title"]) <= 40 \
                and (not res[-1]["body"] or all(len(l) <= 48 for l in res[-1]["body"].split("\n"))):
            res[-1]["body"] = (res[-1]["body"] + "\n" + s["title"]).strip()
            continue
        res.append(s)
    while res and not res[-1]["body"]: res.pop()   # rubrik sist utan text (i WordPress följde en bild eller knapp)
    return [s for s in res if s["title"] or s["body"]]


# Huvudsidorna på gamla sajten → sidorna på den nya (för knappar och länkar).
HUVUDSIDOR = {"": "", "kontakta-oss": "kontakt", "boka-online": "boka", "stugor": "boende", "camping-karlskrona": "camping",
              "aktiviteter": "aktiviteter", "hitta-hit": "hitta-hit", "information": "information", "jul-nyar": "jul-nyar",
              "stallplatser": "stallplatser", "omradeskarta": "omradeskarta"}


# Knapptexter för länkar vars egen text inte säger något ("här", "HÄR", "Klicka Här!", hela meningar).
ETIKETT_ADRESS = [(r"camping\.se/.*camping-key", "Om Camping Key Europe"), (r"fb\.me/|facebook\.com/events", "Evenemanget på Facebook"),
                  (r"havsviken\.se/a-la-carte", "À la carte-meny (Havsviken)"), (r"havsviken\.se/lunch", "Lunchmeny (Havsviken)"),
                  (r"blekingetrafiken\.se", "Skärgårdsbåtarna (Blekingetrafiken)"), (r"karlskrona\.se/.*idrott", "Idrott och motion i Karlskrona"),
                  (r"dragsosportfishing", "Dragsö Sportfishing"), (r"havsviken\.se/?$", "Havsvikens hemsida"),
                  (r"barnensgard", "Barnens gård"), (r"funplays", "Funplays"), (r"bodaborg", "Boda Borg"),
                  (r"cyberzone", "Cyberzone"), (r"marinmuseum", "Marinmuseum"), (r"fabas\.se", "Fabas museer"),
                  (r"blekingemuseum", "Blekinge museum"), (r"visitblekinge", "Visit Blekinge"), (r"wamoparken", "Wämöparken"),
                  (r"xn--asp-una|aspö\.nu", "Aspö"), (r"blekingetrafiken\.se/reseinformation/skargardstrafik", "Skärgårdstrafiken"),
                  (r"play\.google\.com.*hittaut", "Hitta ut i Google Play"), (r"apps\.apple\.com.*hittaut", "Hitta ut i App Store"),
                  (r"play\.google\.com.*ark56", "ARK56 i Google Play"), (r"apple\.com.*ark56", "ARK56 i App Store")]
ETIKETT_SIDA = {"uthyrning": "Alla uthyrningsobjekt", "kontakt": "Kontakta receptionen", "platsstorlekar": "Platsstorlekar",
                "obokningsbara-platser": "Obokningsbara platser", "avbokning": "Avbokning", "information": "Information",
                "biljardgolf": "Biljardgolf", "aventyrsminigolf": "Äventyrsminigolf", "sommarprogram": "Händer hos oss",
                "aktiviteter": "Aktiviteter", "utflyktsmal-i-narheten": "Utflyktsmål i närheten"}


# Sidornas namn (för knappar till dem): de flyttade sidorna och de egna.
SIDTITEL = {"motorbat": "Motorbåt", "trampbat": "Trampbåt", "vattencykel": "Vattencykel", "cykel": "Cykel", "kanot": "Kanot",
            "kajak": "Kajak", "sup": "SUP", "orlogsbyn": "Örlogsbyn", "stugsviter": "Stugsviter", "varldsarvsbyn": "Världsarvsbyn",
            "fiskebyn": "Fiskebyn", "boende": "Boende", "camping": "Camping", "hitta-hit": "Hitta hit", "boka": "Boka"}


def link_label(old, href, text):
    """Texten på länkknappen: den egna texten om den är tydlig, annars efter adressen eller sidan."""
    t = re.sub(r"\s+", " ", nice(text)).strip(" →».!")
    vag = (not t or re.fullmatch(r"(klicka )?här|läs mer( här)?|tillbaka.*|.*klicka här|för frågor.*|kontakta (oss|receptionen)|https?://.*",
                                  t, re.I) or len(t) > 45)
    for pat, lab in ETIKETT_ADRESS:
        if re.search(pat, old, re.I): return lab
    if vag and href in ETIKETT_SIDA: return ETIKETT_SIDA[href]
    if vag and href and not href.startswith("http"): return SIDTITEL.get(href, href.replace("-", " ").capitalize())
    if vag and href.startswith("http"): return re.sub(r"^www\.", "", urllib.parse.urlparse(href).netloc)
    if vag: return ""
    return t[0].upper() + t[1:]


def htaccess_map():
    """Exakta omdirigeringar i .htaccess: gammal adress → ny sida (utan /)."""
    out, wild = {}, []
    for pat, dest in re.findall(r"^RewriteRule \^\(\?:([^)]*)\)/\?\$ /(\S*) \[R=30[12]", (ROOT / ".htaccess").read_text(encoding="utf-8"), re.M):
        for alt in pat.split("|"):
            alt = alt.replace("\\-", "-")
            if alt.endswith("/.+"): wild.append((alt[:-3], dest))
            else: out.setdefault(alt, dest)
    return out, wild


def resolve_path(path):
    path = re.sub(r"^(?:\.\./)+", "", path.strip("/")).strip("/")
    if path.startswith(("form/", "kontakta-oss/form")): return "kontakt"   # formulären → Kontakt
    exact, wild = htaccess_map()
    names = {n for n, _ in SIDOR.values()}
    if path in SIDOR: return SIDOR[path][0]
    for cand in (path, path.rsplit("/", 1)[-1]):
        if cand in HUVUDSIDOR: return HUVUDSIDOR[cand]
        if cand in exact: return exact[cand].strip("/").split("/")[-1] or ""
        if cand in names or (ROOT / f"{cand}.php").exists(): return cand   # en sida på nya sajten
    for pre, dest in wild:
        if path.startswith(pre + "/"): return dest.strip("/")
    return None


def new_href(h):
    """Adressen på gamla sajten → nya sajten: sidans namn (dr_url), "boka", eller en extern adress som den är."""
    h = html.unescape(h or "").strip()
    if not h or h.startswith(("mailto:", "tel:", "#", "javascript:")): return ""
    if "boka.dragso.se" in h: return "boka"
    h = re.sub(r"^(?:\.\./)+/*", "/", h)   # relativa adresser i WordPress, t.ex. "..//orlogsbyn/"
    m = re.match(r"^(?:https?://(?:www\.)?dragso\.se)?/(.*?)/?(?:[?#].*)?$", h)
    if m and (h.startswith("/") or "dragso.se" in h):
        path = m.group(1)
        hit = resolve_path(path)
        if hit is not None: return hit
        if path.startswith(("form/", "kontakta-oss/")): return "kontakt"
        return "https://www.dragso.se/" + path + ("/" if path else "")
    return h if h.startswith("http") else ""


def pdf_label(label, src):
    fn = urllib.parse.unquote(src.split("?")[0].rsplit("/", 1)[-1])
    if not label or label.lower().endswith(".pdf") or label.lower().startswith("http") or "?" in label:
        label = re.sub(r"[_-]+", " ", re.sub(r"\.pdf$", "", fn, flags=re.I)).strip()
        label = re.sub(r"(?<=[a-zåäö])(?=\d{4})", " ", label)
    return label + " (PDF)"


def main():
    bara = set()
    if "--bara" in sys.argv: bara = set(sys.argv[sys.argv.index("--bara") + 1].split(","))
    flytt = json.loads((ROOT / "tools/flyttlista.json").read_text(encoding="utf-8"))
    meta = {r["path"]: r for r in flytt["sidor"]}
    new_hash = []
    for f in (ROOT / "assets/img").rglob("*"):
        if f.suffix.lower() in (".jpg", ".jpeg", ".png", ".webp") and f.is_file() and "/360/" not in f.as_posix():
            try: new_hash.append((ahash(f.read_bytes()), f.relative_to(ROOT).as_posix()))
            except Exception: pass

    out, sidor_php = {}, {}
    for old, (name, parent) in SIDOR.items():
        if bara and name not in bara: continue
        cache = CACHE / ("sida-" + re.sub(r"\W+", "_", old) + ".html")
        h = cache.read_text(encoding="utf-8") if cache.exists() else get(f"{OLD}/{old}/")
        m = re.search(r'<div[^>]*id="main-wrap".*?(?=<div[^>]*id="footer-wrap")', h, re.S)
        css = "\n".join(re.findall(r"<style[^>]*>(.*?)</style>", h, re.S))
        bg = dict(re.findall(r"\.(vc_custom_\d+)\{[^}]*background-image:\s*url\(['\"]?([^'\")]+/wp-content/uploads/[^'\")?]+)", css))
        p = Blocks(bg); p.feed(m.group(0) if m else h); p.close()
        r = meta.get(old, {})
        title = TITLAR.get(name) or nice(html.unescape(r.get("title") or name))
        sections, images, links = [], [], []
        cur = {"title": "", "body": []}
        def push():
            # Listpunkter och tabellrader i följd hålls ihop (en rad var), annat blir egna stycken.
            if cur["title"] or cur["body"]:
                text, prev = "", None
                for kind, t in cur["body"]:
                    sep = "" if not text else ("\n" if kind == prev and (kind == "li" or kind.startswith("row")) else "\n\n")
                    text += sep + t
                    prev = kind
                sections.append({"title": cur["title"], "body": text})
        for b in p.out:
            k = b[0]
            if k in ("h", "p", "li", "row") and JUNK.search(b[1]): continue   # PHP-varningar från WordPress-tillägg
            if k == "h" and FORM_JUNK.match(b[1].strip()): continue
            if k == "h":
                t = nice(b[1])
                if t.lower() == title.lower() and not sections and not cur["body"]: continue   # samma som sidans rubrik
                if cur["title"] and not cur["body"]:   # rubrik direkt efter rubrik: den andra är text
                    cur["body"].append(("p", b[1])); continue
                push(); cur = {"title": t, "body": []}
            elif k in ("p", "li", "row"):
                t = "\n".join(l for l in SHORTCODE.sub("", b[1]).split("\n")
                              if not FORM_JUNK.match(l.strip()) and not SKIP_TEXT.match(l.strip()))
                t = re.sub(r"\n\s*\n(\s*\n)+", "\n\n", t).strip()
                if SKIP_TEXT.match(t) or FORM_JUNK.match(t) or len(t) < 2: continue
                if len(t) < 60: t = nice(t)   # korta rader i versaler, t.ex. "PRIS KAJAK SINGEL"
                cur["body"].append((f"row{b[2]}" if k == "row" else k, ("• " if k == "li" else "") + t))
            elif k == "img":
                if not re.search(r"logo|loggo|icon|ikon|campers|booking_|hotels_|swedish_welcome|/EN\.png", b[1], re.I) and b[1] not in images:
                    images.append(b[1])
            elif k == "btn":
                href = new_href(b[1])
                label = link_label(b[1], href, b[2])
                if href and label and href != name and not any(l.get("href") == href or l.get("label") == label for l in links):
                    links.append({"label": label, "href": href})
            elif k == "a":
                if not any(l.get("src") == b[1] for l in links): links.append({"label": pdf_label(nice(b[2]), b[1]), "src": b[1]})
            elif k == "iframe":
                src = b[1]
                yt = re.search(r"youtube(?:-nocookie)?\.com/embed/([\w-]+)", src)
                if yt: links.append({"label": "Se filmen på YouTube", "href": f"https://www.youtube.com/watch?v={yt.group(1)}"})
                elif "google.com/maps" in src: links.append({"label": "Öppna kartan i Google Maps", "href": "https://maps.google.com/?q=Dragsö+Camping+Karlskrona"})
                elif "boka.dragso.se" in src: links.append({"label": "Sök datum och se priser i bokningen", "href": "boka"})
        push()
        sections = tidy(sections)
        # Samma avsnitt två gånger (WordPress visade olika kopior på olika skärmstorlekar): bara det första.
        seen = set()
        sections = [x for x in sections if not ((x["title"], x["body"]) in seen or seen.add((x["title"], x["body"])))]
        # En ensam första rad som bara är sidans namn ("Bokningsregler", "Bastuflotte med badtunna") är en rubrik från
        # WordPress-mallen, inte text.
        if sections and not sections[0]["title"] and "\n" not in sections[0]["body"] and len(sections[0]["body"]) <= 60 \
                and sections[0]["body"].lower().startswith(title.lower()):
            sections.pop(0)

        # Bilder: återanvänd det som redan finns, annars hämta.
        img_dir = ROOT / "assets/img/sidor" / name
        gallery = []
        for i, u in enumerate(images, 1):
            data = get(u, True)
            if not data: continue
            try: hv = ahash(data)
            except Exception: continue
            hit = next((n for hh, n in new_hash if bin(hv ^ hh).count("1") <= 20), None)
            if not hit:
                img_dir.mkdir(parents=True, exist_ok=True)
                im = ImageOps.exif_transpose(Image.open(io.BytesIO(data))).convert("RGB")
                im.thumbnail((1600, 1600), Image.LANCZOS)
                hit = f"assets/img/sidor/{name}/{len(list(img_dir.glob('*.jpg'))) + 1:02d}.jpg"
                im.save(ROOT / hit, "JPEG", quality=80, optimize=True, progressive=True)
                new_hash.append((hv, hit))
            if hit not in [g["image"] for g in gallery]:
                gallery.append({"image": hit, "imageAlt": f"{title}, bild {len(gallery) + 1}"})
        # PDF:er: kopiera till assets/pdf/ (gamla WordPress försvinner vid bytet).
        for l in links:
            src = l.pop("src", None)
            if not src: continue
            fn = urllib.parse.unquote(src.split("?")[0].split("#")[0].rsplit("/", 1)[-1])
            dest = ROOT / "assets/pdf" / fn
            if not dest.exists():
                data = get(src, True)
                if data:
                    dest.parent.mkdir(parents=True, exist_ok=True)
                    dest.write_bytes(data)
            l["href"] = "assets/pdf/" + fn

        hero = gallery.pop(0) if gallery else None
        y_title = (r.get("seoTitle") or "").strip()
        y_desc = (r.get("seoDesc") or "").strip()
        first_text = next((s["body"] for s in sections if s["body"]), "")
        summary = y_desc if y_desc and not y_desc.startswith("[") else re.sub(r"\s+", " ", first_text)[:155].rsplit(" ", 1)[0]
        page = {"title": title, "seoTitle": y_title if y_title and "[vc_" not in y_title else "", "summary": summary,
                "image": hero["image"] if hero else "", "imageAlt": hero["imageAlt"] if hero else "",
                "sections": sections or [{"title": "", "body": ""}], "gallery": gallery, "links": links}
        manual = MANUELLT.get(name, {})
        page.update({k: v for k, v in manual.items() if k in page})   # handgjort innehåll (tools/sidor-manuellt.json)
        if manual.get("sections") and not y_desc:
            page["summary"] = re.sub(r"\s+", " ", manual["sections"][0]["body"])[:155]
        out[name] = {"path": old, "parent": parent, "page": page}
        sidor_php[name] = {"path": old, "parent": parent}
        print(f"{name:24} avsnitt {len(sections):2}  bilder {len(gallery) + (1 if hero else 0):2}  länkar {len(links)}  /{old}")

    if bara:   # bara några sidor: uppdatera dem i den befintliga filen, rör inte sidfiler, sidor.php eller .htaccess
        allt = json.loads((ROOT / "tools/sidor-import.json").read_text(encoding="utf-8"))
        allt.update(out)
        (ROOT / "tools/sidor-import.json").write_text(json.dumps(allt, ensure_ascii=False, indent=1), encoding="utf-8")
        return
    (ROOT / "tools/sidor-import.json").write_text(json.dumps(out, ensure_ascii=False, indent=1), encoding="utf-8")

    write_files(out)


def write_files(out):
    nl = "\n"
    # Sidfilerna
    for name in out:
        if name in EGNA_SIDOR: continue   # egen sidfil, skrivs inte över
        (ROOT / f"{name}.php").write_text(
            "<?php" + nl + f"// Sida från gamla dragso.se (tools/hamta-sidor.py). Innehållet: pages.{name} i site.json." + nl
            + f"$sida = '{name}';" + nl + "require __DIR__ . '/includes/textsida.php';" + nl, encoding="utf-8")
    # includes/sidor.php: namn → adress och föräldersida
    rows = nl.join(f"  '{n}' => ['path' => '{d['path']}', 'parent' => '{d['parent']}']," for n, d in out.items())
    (ROOT / "includes/sidor.php").write_text(
        "<?php" + nl + "// Sidorna som flyttats från gamla dragso.se med samma adress (tools/hamta-sidor.py skriver filen)." + nl
        + "// namn (= sidfil och pages.<namn>) => adress på sajten och föräldersida för brödsmulorna." + nl
        + "return [" + nl + rows + nl + "];" + nl, encoding="utf-8")
    # .htaccess: adresser i flera led skrivs om till sidfilen (adressen i webbläsaren ändras inte), också med språkkod.
    # Den korta adressen (/sommarprogram) skickas till den långa, så att det bara finns en adress per sida.
    rules = ["# Sidor från gamla sajten (tools/hamta-sidor.py skriver blocket). Samma adress som i WordPress."]
    for n, d in out.items():
        if "/" in d["path"]:
            rules.append(f"RewriteRule ^{d['path']}/?$ {n}.php [QSA,L]")
            rules.append(f"RewriteRule ^([a-z]{{2}})/{d['path']}/?$ {n}.php?lang=$1 [QSA,L]")
            rules.append(f"RewriteRule ^{n}/?$ /{d['path']} [R=301,L]")
            rules.append(f"RewriteRule ^([a-z]{{2}})/{n}/?$ /$1/{d['path']} [R=301,L]")
    rules.append("# /Sidor från gamla sajten")
    ht = (ROOT / ".htaccess").read_text(encoding="utf-8")
    ht = re.sub(r"# Sidor från gamla sajten.*?# /Sidor från gamla sajten\n", "", ht, flags=re.S)
    i = ht.index("RewriteRule ^(?:test|exempelsida")
    ht = ht[:i] + nl.join(rules) + nl + ht[i:]
    # Ta bort sidorna ur de gamla omdirigeringarna (de skickades till en allmän sida innan de flyttades).
    for old in out.values():
        esc = old["path"].replace("-", "\\-")
        ht = re.sub(r"(?<=\(\?:)" + re.escape(esc) + r"\|", "", ht)
        ht = re.sub(r"\|" + re.escape(esc) + r"(?=[|)])", "", ht)
    (ROOT / ".htaccess").write_text(ht, encoding="utf-8")


if __name__ == "__main__":
    main()
