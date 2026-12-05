"""Steg 1: STL-modellens översta yta som höjdraster (mm), cellstorlek CELL mm. Skriver raster.json."""
import struct, json, sys
F = r"C:\Users\mattiasb\OneDrive - iLog AB\Dokument\Webfiler\Karta Dragsö 3d\Ingenious Jaiks-Albar.stl"
UT = sys.argv[1]
CELL = 0.2
b = open(F, 'rb').read()
n = struct.unpack('<I', b[80:84])[0]
T = []
for i in range(n):
    o = 84 + i * 50 + 12
    T.append(struct.unpack('<9f', b[o:o + 36]))
xs = [t[k] for t in T for k in (0, 3, 6)]; ys = [t[k] for t in T for k in (1, 4, 7)]
x0, x1, y0, y1 = min(xs), max(xs), min(ys), max(ys)
W = int((x1 - x0) / CELL) + 1; H = int((y1 - y0) / CELL) + 1
z = [[None] * W for _ in range(H)]
for t in T:
    ax, ay, az, bx, by, bz, cx, cy, cz = t
    # Bara ytor som pekar uppåt (översidan)
    if (bx - ax) * (cy - ay) - (by - ay) * (cx - ax) == 0: continue
    i0 = max(0, int((min(ax, bx, cx) - x0) / CELL)); i1 = min(W - 1, int((max(ax, bx, cx) - x0) / CELL) + 1)
    j0 = max(0, int((min(ay, by, cy) - y0) / CELL)); j1 = min(H - 1, int((max(ay, by, cy) - y0) / CELL) + 1)
    d = (by - cy) * (ax - cx) + (cx - bx) * (ay - cy)
    for j in range(j0, j1 + 1):
        py = y0 + (j + 0.5) * CELL
        for i in range(i0, i1 + 1):
            px = x0 + (i + 0.5) * CELL
            l1 = ((by - cy) * (px - cx) + (cx - bx) * (py - cy)) / d
            l2 = ((cy - ay) * (px - cx) + (ax - cx) * (py - cy)) / d
            l3 = 1 - l1 - l2
            if l1 < -1e-6 or l2 < -1e-6 or l3 < -1e-6: continue
            h = l1 * az + l2 * bz + l3 * cz
            r = H - 1 - j   # rad 0 = norr
            if z[r][i] is None or h > z[r][i]: z[r][i] = h
json.dump({'x0': x0, 'y0': y0, 'x1': x1, 'y1': y1, 'cell': CELL, 'w': W, 'h': H, 'z': z}, open(UT, 'w'))
vals = [v for row in z for v in row if v is not None]
print(f'{W}x{H} celler, {len(vals)} med yta, z {min(vals):.2f}..{max(vals):.2f} mm')
# Fördelning av höjder (för att hitta bottenplattan/havsnivån)
import collections
c = collections.Counter(round(v, 1) for v in vals)
print('vanligaste höjder:', c.most_common(8))
