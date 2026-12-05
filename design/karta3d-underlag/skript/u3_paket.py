"""Steg 3: underlagspaketet till Claude Design. Skriver hojd.png, lager.json och oversikt.png i mappen UT."""
import json, re, sys, math
from PIL import Image, ImageDraw
UT = sys.argv[1]
SVG = r"C:\Users\mattiasb\OneDrive - iLog AB\Dokument\Webfiler\Karta Dragsö 3d\cadmapper-karlskrona-blekinge-se.svg"
r = json.load(open('raster.json')); W, H, z = r['w'], r['h'], r['z']
P = json.load(open('passning.json')); a, b, s = P['a'], P['b'], P['s']
STRAND = 2.88          # mm: översidan av bottenplattan = strandkanten
land = [[z[y][x] is not None and z[y][x] >= STRAND for x in range(W)] for y in range(H)]
Z = [[(z[y][x] if land[y][x] else STRAND) for x in range(W)] for y in range(H)]

# Detaljer som inte är terräng: hus (upphöjda) och vägar/stigar (nedsänkta). Mask = skillnad mot utjämnad yta,
# plus husen och vägarna ur SVG:n (vidgade), men inte vid kusten.
I = [[0.0] * (W + 1) for _ in range(H + 1)]
for y in range(H):
    t = 0.0
    for x in range(W):
        t += Z[y][x]; I[y + 1][x + 1] = I[y][x + 1] + t
def medel(x, y, R):
    xa, xb, ya, yb = max(0, x - R), min(W, x + R + 1), max(0, y - R), min(H, y + R + 1)
    return (I[yb][xb] - I[ya][xb] - I[yb][xa] + I[ya][xa]) / ((xb - xa) * (yb - ya))
mask = [[False] * W for _ in range(H)]
for y in range(H):
    for x in range(W):
        if land[y][x] and abs(Z[y][x] - medel(x, y, 6)) > 0.08: mask[y][x] = True
svg = open(SVG, encoding='utf-8').read()
def lager(namn):
    g = re.search(r'<g id="%s">(.*?)</g>' % namn, svg, re.S)
    return [(tag, [tuple(map(float, p.split(','))) for p in pts.split()]) for tag, pts in re.findall(r'<(\w+)[^>]*points="([^"]+)"', g.group(1))] if g else []
mimg = Image.new('L', (W, H), 0); md = ImageDraw.Draw(mimg)
cell = lambda p: (a + s * p[0], b + s * p[1])
for _, pts in lager('buildings'): md.polygon([cell(p) for p in pts], fill=255, outline=255)
for n, bredd in (('major_roads', 5), ('minor_roads', 4), ('paths', 3)):
    for _, pts in lager(n): md.line([cell(p) for p in pts], fill=255, width=bredd)
for y in range(H):
    for x in range(W):
        if mimg.getpixel((x, y)): mask[y][x] = land[y][x]
# Vidga masken 2 celler, och släpp den nära kusten (där sluttar modellens kant)
def vidga(m, n):
    for _ in range(n):
        m = [[m[y][x] or any(m[yy][xx] for yy in (y - 1, y, y + 1) for xx in (x - 1, x, x + 1) if 0 <= yy < H and 0 <= xx < W) for x in range(W)] for y in range(H)]
    return m
mask = vidga(mask, 2)
nara_kust = vidga([[not land[y][x] for x in range(W)] for y in range(H)], 3)
celler = [(x, y) for y in range(H) for x in range(W) if mask[y][x] and land[y][x] and not nara_kust[y][x]]
# Fyll i (Laplace): börja med utjämnad yta utan detaljer, iterera medelvärdet av grannarna
for x, y in celler: Z[y][x] = medel(x, y, 10)
for it in range(400):
    for x, y in celler:
        g = [Z[yy][xx] for xx, yy in ((x - 1, y), (x + 1, y), (x, y - 1), (x, y + 1)) if 0 <= xx < W and 0 <= yy < H and land[yy][xx]]
        if g: Z[y][x] = sum(g) / len(g)
zmax = max(Z[y][x] for y in range(H) for x in range(W) if land[y][x])
img = Image.new('L', (W, H), 0)
for y in range(H):
    for x in range(W):
        if land[y][x]: img.putpixel((x, y), 1 + round(254 * max(0.0, Z[y][x] - STRAND) / (zmax - STRAND)))
img.save(UT + '/hojd.png', optimize=True)

# Vektorlagren i SVG-koordinater (enhet ≈ meter, x österut, y söderut, origo uppe till vänster i CADMapper-utsnittet)
L = {}
for n in ('coastline', 'major_roads', 'minor_roads', 'paths', 'buildings', 'parks'):
    L[n] = [{'typ': 'yta' if tag == 'polygon' else 'linje', 'p': [[round(p[0], 1), round(p[1], 1)] for p in pts]} for tag, pts in lager(n)]
cellm = 1 / s
info = {
    'om': 'Dragsö, underlag till områdeskartan i 3D. Kartdata © OpenStreetMap contributors (ODbL), via CADMapper. '
          'Höjder ur Andreas 3D-modell (Ingenious Jaiks-Albar.stl), hus och vägar borttagna ur höjderna.',
    'koordinater': 'Enhet ≈ meter. x österut, y söderut (norr uppåt), origo = övre vänstra hörnet av CADMapper-utsnittet (1007 × 1007).',
    'hojd': {'fil': 'hojd.png', 'bredd': W, 'hojd': H, 'cell_m': round(cellm, 4),
             'origo_m': [round(-a / s, 2), round(-b / s, 2)],
             'pixel_till_m': 'x = origo_m[0] + (kolumn + 0.5) * cell_m, y = origo_m[1] + (rad + 0.5) * cell_m',
             'varden': '0 = vatten, 1 = strandkanten, 255 = högsta punkten. Skalan är relativ: modellen var gjord för 3D-utskrift och höjden '
                       'är överdriven. Välj höjdskala efter hur det ser ut; 255 motsvarar ungefär 20–25 m i verkligheten (uppskattning).'},
    'lager': L,
}
json.dump(info, open(UT + '/lager.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))

# Översiktsbild: höjderna med lagren ovanpå
ov = Image.new('RGB', (W, H), (40, 110, 170))
for y in range(H):
    for x in range(W):
        if land[y][x]:
            v = img.getpixel((x, y)); ov.putpixel((x, y), (int(150 + v * .4), int(180 + v * .25), int(110 + v * .3)))
d = ImageDraw.Draw(ov)
for n, col, w in (('parks', (120, 170, 90), 1), ('paths', (250, 250, 240), 1), ('minor_roads', (255, 255, 255), 2), ('major_roads', (255, 230, 160), 3)):
    for f in L[n]: (d.polygon if f['typ'] == 'yta' else (lambda q, fill: d.line(q, fill=fill, width=w)))([cell(p) for p in f['p']], fill=col)
for f in L['buildings']: d.polygon([cell(p) for p in f['p']], fill=(170, 70, 60))
ov = ov.resize((W * 2, H * 2), Image.LANCZOS); ov.save(UT + '/oversikt.png', optimize=True)
print('celler ifyllda:', len(celler), '| zmax', round(zmax, 2), 'mm | cell', round(cellm, 3), 'm |', W, 'x', H)
