"""QR-koder till På plats (rutan "Ta med På plats i mobilen" på Inför ankomst).

Skriver assets/img/qr/pa-plats-<live|test>-<språk>.svg. Sidan väljer live när dr_is_live(), annars test.
Kör om om adressen till På plats eller testsidan ändras:  python tools/qr-pa-plats.py   (kräver: pip install segno)
"""
from pathlib import Path
import segno

BASER = {"live": "https://www.dragso.se", "test": "https://dragso.arcticweb.se"}
SPRAK = {"sv": "/pa-plats", "en": "/en/pa-plats", "de": "/de/pa-plats"}
ut = Path(__file__).resolve().parent.parent / "assets" / "img" / "qr"
ut.mkdir(parents=True, exist_ok=True)
for namn, bas in BASER.items():
    for sprak, vag in SPRAK.items():
        fil = ut / f"pa-plats-{namn}-{sprak}.svg"
        segno.make(bas + vag, error="m").save(fil, kind="svg", scale=4, border=2, dark="#06243b", light="#ffffff", xmldecl=False, svgns=True)
        print(fil.name, bas + vag)
