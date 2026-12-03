# Bygger om IBM Plex Mono (latin) med nollan utan prick (ss04, zero.alt02) som standard - Andreas tyckte
# att nollorna med prick såg ut som ögon (2026-12-03). Källa: IBM Plex Mono 2.005 (OFL), @ibm/plex-mono på npm.
# python -I tools/plex-nolla.py <IBMPlexMono-Medium.woff2> assets/fonts/ibm-plex-mono-500-latin.woff2 <ut.woff2>
import sys
from fontTools.ttLib import TTFont
from fontTools import subset
full, old, out = sys.argv[1:4]
codes = set(TTFont(old).getBestCmap().keys())
f = TTFont(full)
for t in f['cmap'].tables:
    if 0x30 in t.cmap: t.cmap[0x30] = 'zero.alt02'   # ss04: nolla utan prick
opt = subset.Options(); opt.flavor = 'woff2'; opt.layout_features = ['*']; opt.name_IDs = ['*']; opt.notdef_outline = True
s = subset.Subsetter(opt); s.populate(unicodes=codes); s.subset(f)
f.flavor = 'woff2'; f.save(out)
g = TTFont(out); print(out, len(codes), 'kod', g.getBestCmap()[0x30], g['name'].getDebugName(5))
