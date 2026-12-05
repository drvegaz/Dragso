"""Steg 2: hitta skala och förskjutning så att husen i CADMapper-SVG:n hamnar på husen i STL-rastret.
Rastercell (kolumn, rad) = (a + s*x, b + s*y) för SVG-punkten (x, y). Skriver passning.json."""
import json, re
SVG = r"C:\Users\mattiasb\OneDrive - iLog AB\Dokument\Webfiler\Karta Dragsö 3d\cadmapper-karlskrona-blekinge-se.svg"
r = json.load(open('raster.json')); W, H, z = r['w'], r['h'], r['z']
Z = [[(v if v is not None else 0.0) for v in row] for row in z]
# Utjämnad yta (lådfilter 9x9 via integralbild) → upphöjda detaljer = z - utjämnad
I = [[0.0] * (W + 1) for _ in range(H + 1)]
for y in range(H):
    s = 0.0
    for x in range(W):
        s += Z[y][x]; I[y + 1][x + 1] = I[y][x + 1] + s
R = 6
def medel(x, y):
    xa, xb, ya, yb = max(0, x - R), min(W, x + R + 1), max(0, y - R), min(H, y + R + 1)
    return (I[yb][xb] - I[ya][xb] - I[yb][xa] + I[ya][xa]) / ((xb - xa) * (yb - ya))
upp = [[(Z[y][x] - medel(x, y)) if z[y][x] is not None else 0.0 for x in range(W)] for y in range(H)]
s_ = open(SVG, encoding='utf-8').read()
hus = []
for pts in re.findall(r'points="([^"]+)"', re.search(r'<g id="buildings">(.*?)</g>', s_, re.S).group(1)):
    P = [tuple(map(float, p.split(','))) for p in pts.split()]
    hus.append((sum(p[0] for p in P) / len(P), sum(p[1] for p in P) / len(P)))
def poang(a, b, s):
    t = 0.0
    for x, y in hus:
        c, rr = int(a + s * x), int(b + s * y)
        if 0 <= c < W and 0 <= rr < H: t += max(0.0, upp[rr][c])
    return t
bast = None
for s in [0.70 + i * 0.01 for i in range(18)]:
    for a in range(-400, 200, 8):
        for b in range(-300, 200, 8):
            p = poang(a, b, s)
            if bast is None or p > bast[0]: bast = (p, a, b, s)
print('grov:', bast)
p0, a0, b0, s0 = bast
for s in [s0 - 0.012 + i * 0.001 for i in range(25)]:
    for a in [a0 - 10 + i * 0.5 for i in range(41)]:
        for b in [b0 - 10 + i * 0.5 for i in range(41)]:
            p = poang(a, b, s)
            if p > bast[0]: bast = (p, a, b, s)
print('fin:', bast, 'träffar:', sum(1 for x, y in hus if 0 <= int(bast[1] + bast[3] * x) < W and 0 <= int(bast[2] + bast[3] * y) < H and upp[int(bast[2] + bast[3] * y)][int(bast[1] + bast[3] * x)] > 0.15), 'av', len(hus))
json.dump({'a': bast[1], 'b': bast[2], 's': bast[3]}, open('passning.json', 'w'))
