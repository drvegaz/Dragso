"""Fas 5: hittar texter som inte är översatta – samma text på engelska/tyska som på svenska.

    python tools/oversattning-kolla.py <data-mapp> [--lista]

Jämför site.json med site.en.json och site.de.json, fält för fält (bara redigerbara textfält). Hoppar över korta texter,
siffror, tider, adresser, telefon, e-post och namn som är lika på alla språk (NAMN nedan). Skriver antal per sida och
med --lista varje text.
"""
import json
import re
import sys
from collections import defaultdict
from pathlib import Path

TEXTFALT = {'title', 'eyebrow', 'lead', 'text', 'label', 'intro', 'body', 'list', 'sub', 'note', 'q', 'a', 'quote', 'name',
            'summary', 'role', 'rows', 'tag', 'badge', 'imageAlt', 'seoTitle', 'value', 'offText', 'namn'}
NAMN = {'Dragsö', 'Dragsö Camping', 'Dragsö Camping & Stugby', 'Örlogsbyn', 'Fiskebyn', 'Världsarvsbyn', 'Strandstugan',
        'Dragsöstugan', 'Skärgårdsbyn', 'Stugsviter', 'SUP', 'Wifi', 'Camperclean', 'Halloweek', 'Facebook', 'Instagram',
        'Kids Club', 'Return of Grim', 'Shuffleboard', 'Beer pong', 'Kajak', 'Kanot', 'Master 500 Pro, 50 hk'}


def strangar(o, p=''):
    if isinstance(o, dict):
        for k, v in o.items():
            yield from strangar(v, f'{p}.{k}' if p else k)
    elif isinstance(o, list):
        for i, v in enumerate(o):
            yield from strangar(v, f'{p}.{i}')
    elif isinstance(o, str):
        yield p, o


def faltnamn(p):
    for d in reversed(p.split('.')):
        if not d.isdigit():
            return d
    return ''


def ar_text(s):
    s = s.strip()
    if len(s) < 4 or s in NAMN:
        return False
    if re.fullmatch(r'[\d\s:.,–\-/+()%kr]*|https?://\S+|\S+@\S+|assets/\S+|[\d\s\-+]{6,}', s):
        return False
    return bool(re.search(r'[a-zåäö]{3}', s, re.I))


def main():
    mapp = Path(sys.argv[1] if len(sys.argv) > 1 else 'data')
    lista = '--lista' in sys.argv
    sv = dict(strangar(json.loads((mapp / 'site.json').read_text(encoding='utf-8'))))
    for lang in ('en', 'de'):
        f = mapp / f'site.{lang}.json'
        if not f.exists():
            print(f'{lang}: finns inte')
            continue
        lt = dict(strangar(json.loads(f.read_text(encoding='utf-8'))))
        per = defaultdict(list)
        for p, t in sv.items():
            if faltnamn(p) not in TEXTFALT or not ar_text(t):
                continue
            if lt.get(p) == t:
                per['.'.join(p.split('.')[:2])].append((p, t))
        n = sum(len(v) for v in per.values())
        print(f'\n{lang}: {n} texter på svenska')
        for sida, v in sorted(per.items(), key=lambda x: -len(x[1])):
            print(f'  {sida}: {len(v)}')
            if lista:
                for p, t in v:
                    print(f'      {p}: {t[:90]!r}')


if __name__ == '__main__':
    main()
