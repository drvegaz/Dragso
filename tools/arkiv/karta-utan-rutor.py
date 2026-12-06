# Tar bort de vita rutorna Trampbåtar och Havskajak ur områdeskartan (Mattias 2026-12-06): ytan fylls med vattnet runt
# omkring (upprepad utjämning mot grannarna, så att toningen möter vattnet åt alla håll).
import sys
from PIL import Image
src, dst = sys.argv[1], sys.argv[2]
im = Image.open(src).convert('RGB'); px = im.load()
def mask(x, y):
    if 284 <= x <= 393 and 733 <= y <= 752: return True
    return 274 <= x <= 513 and 751 <= y <= 948
def vatten(c): return c[2] - c[0] > 45 and c[1] > 175
def kant(x, y):
    # Under bryggan: bara vatten räknas som kant, inte stolpar, stenar och skugga.
    return not (x >= 440 and y < 751) or vatten(px[x, y])
pts = [(x, y) for y in range(728, 955) for x in range(268, 520) if mask(x, y)]
M = set(pts)
val = {}
for (x, y) in pts:
    a = x
    while (a - 1, y) in M: a -= 1
    b = x
    while (b + 1, y) in M: b += 1
    L = px[a - 1, y]; R = px[b + 1, max(y, 762)]
    t = (x - a + 1) / (b - a + 2)
    val[(x, y)] = [L[i] * (1 - t) + R[i] * t for i in range(3)]
nb = {}
for (x, y) in pts:
    lst = []
    for (nx, ny) in ((x - 1, y), (x + 1, y), (x, y - 1), (x, y + 1)):
        if (nx, ny) in M: lst.append(('m', (nx, ny)))
        elif kant(nx, ny): lst.append(('f', px[nx, ny]))
    nb[(x, y)] = lst
for it in range(260):
    for p in pts:
        acc = [0.0, 0.0, 0.0]; n = 0
        for kind, v in nb[p]:
            c = val[v] if kind == 'm' else v
            acc[0] += c[0]; acc[1] += c[1]; acc[2] += c[2]; n += 1
        if n:
            cur = val[p]
            for i in range(3): cur[i] += 1.85 * (acc[i] / n - cur[i])
for (x, y), c in val.items(): px[x, y] = tuple(max(0, min(255, int(round(v)))) for v in c)
im.save(dst, quality=92, subsampling=0)
