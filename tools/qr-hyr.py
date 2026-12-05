"""QR-kod till Uthyrning för skylten vid badstranden (Andreas 2026-12-05, frågan hyr-qr på /flytt).

Skriver design/qr/hyr.svg (för tryck, skalbar) och design/qr/hyr.png (2 000 px). Adressen är den skarpa kortadressen,
som fungerar först efter bytet (.htaccess: /hyr → /uthyrning). Felkorrigering Q, så att koden tål smuts och repor.
Kör:  python tools/qr-hyr.py   (kräver: pip install segno)
"""
from pathlib import Path
import segno

ADRESS = "https://www.dragso.se/hyr"
ut = Path(__file__).resolve().parent.parent / "design" / "qr"
ut.mkdir(parents=True, exist_ok=True)
qr = segno.make(ADRESS, error="q")
qr.save(ut / "hyr.svg", kind="svg", scale=10, border=4, dark="#06243b", light="#ffffff", xmldecl=False, svgns=True)
qr.save(ut / "hyr.png", kind="png", scale=max(1, 2000 // (qr.symbol_size(border=4)[0])), border=4, dark="#06243b", light="#ffffff")
print(ADRESS, "→", ut / "hyr.svg", ut / "hyr.png", "| version", qr.version, qr.error)
