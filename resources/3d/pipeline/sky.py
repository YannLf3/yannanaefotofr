"""Détourage du ciel : bleu + nuages blancs/gris -> alpha 0. Le rocher (rouge/brun) reste opaque."""
import sys
import numpy as np
from PIL import Image, ImageFilter
from scipy import ndimage

src, dst = sys.argv[1], sys.argv[2]
img = np.asarray(Image.open(src).convert('RGB')).astype(np.float32) / 255.0
r, g, b = img[..., 0], img[..., 1], img[..., 2]
mx, mn = img.max(-1), img.min(-1)
sat = (mx - mn) / np.maximum(mx, 1e-4)

# Ciel bleu : B domine. Nuages : clairs et peu saturés, sans dominante rouge.
blue = (b > r + 0.04) & (b >= g - 0.02)
cloud = (mx > 0.55) & ((sat < 0.22) | (b >= r - 0.02))
sky = blue | cloud

# Ne garder que le ciel connecté au bord haut (évite les reflets clairs dans la roche)
lab, n = ndimage.label(sky)
top = np.unique(lab[0][lab[0] > 0])
sky = np.isin(lab, top)
# Bouche les trous du rocher et les petites îles de ciel isolées
rock = ~sky
rock = ndimage.binary_opening(rock, iterations=2)
lab, n = ndimage.label(~rock)
keep = np.unique(lab[0][lab[0] > 0])
sky = np.isin(lab, keep)
sky = ndimage.binary_opening(sky, iterations=2)

alpha = (~sky).astype(np.uint8) * 255
a = Image.fromarray(alpha).filter(ImageFilter.GaussianBlur(1.2))  # bord adouci 1-2 px
out = Image.open(src).convert('RGB')
out.putalpha(a)
out.save(dst, optimize=True)
print('sky ratio', round(float(sky.mean()), 3), out.size)
