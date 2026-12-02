"""Ny personlig länk till flytt.php (framsteg och frågor om flytten).

    python tools/flytt-nyckel.py "Andreas"

Skriver ut länken och lägger nyckelns sha256 i cms/storage/flytt/nycklar.json (lokalt). Ladda sedan upp den filen
till testsidan: /kunder/dragso/cms/storage/flytt/nycklar.json. Själva nyckeln sparas ingenstans; tappas länken
bort görs en ny. Ta bort en rad i nycklar.json för att stänga en länk.
"""
import hashlib, json, secrets, sys
from pathlib import Path

name = (sys.argv[1] if len(sys.argv) > 1 else "").strip()
if not name: sys.exit('Ange ett namn: python tools/flytt-nyckel.py "Andreas"')
f = Path(__file__).resolve().parent.parent / "cms/storage/flytt/nycklar.json"
f.parent.mkdir(parents=True, exist_ok=True)
keys = json.loads(f.read_text(encoding="utf-8")) if f.exists() else []
key = secrets.token_urlsafe(24)
keys.append({"namn": name, "hash": hashlib.sha256(key.encode()).hexdigest()})
f.write_text(json.dumps(keys, ensure_ascii=False, indent=1), encoding="utf-8")
print(f"https://dragso.arcticweb.se/flytt?k={key}")
