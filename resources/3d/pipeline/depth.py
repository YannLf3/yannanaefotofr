"""Carte de profondeur d'une géométrie proxy pour la projection caméra.

La profondeur est exprimée en multiples de la distance de base D (le long de l'axe de visée).
Trois plans : le massif principal (A), les aiguilles de droite plus loin (B), la paroi
de premier plan à droite plus proche (C). Dans chaque plan : le haut fuit (on regarde
vers le haut une paroi qui recule), l'intérieur bombe vers la caméra, les zones claires
avancent un peu. Tout est flouté pour éviter les marches qui étireraient la texture.
"""
import sys
import numpy as np
from PIL import Image, ImageDraw
from scipy import ndimage

src, out = sys.argv[1], sys.argv[2]
NX, NY = 256, 144                      # cellules de la grille
im = Image.open(src)
W, H = im.size

def at(nx, ny, mode):
    return np.asarray(im.getchannel('A').resize((nx, ny), mode)).astype(np.float32) / 255

cover = at(NX, NY, Image.BOX)          # couverture d'alpha par cellule
lum = np.asarray(im.convert('L').resize((NX + 1, NY + 1), Image.BILINEAR)).astype(np.float32) / 255
alpha_v = at(NX + 1, NY + 1, Image.BILINEAR)

# Masques de plans, tracés sur l'aperçu 1600 x 899 puis normalisés
def poly(points):
    m = Image.new('L', (NX + 1, NY + 1), 0)
    ImageDraw.Draw(m).polygon([(x / 1600 * NX, y / 899 * NY) for x, y in points], fill=255)
    return np.asarray(m).astype(np.float32) / 255

C = poly([(1452, 560), (1600, 200), (1600, 899), (1065, 899), (1160, 815), (1310, 700)])
B = poly([(1088, 420), (1460, 420), (1452, 560), (1310, 700), (1160, 815), (1090, 760)])
B = np.clip(B - C, 0, 1)
blur = lambda a, s: ndimage.gaussian_filter(a, s, mode='nearest')
C, B = blur(C, 3.0), blur(B, 3.0)
base = 1.0 + 0.16 * B - 0.20 * C

ys = np.linspace(0, 1, NY + 1)[:, None] * np.ones((1, NX + 1))
recul = 0.12 * (1 - ys)                # le haut de l'image est plus loin

# Bombé : distance au bord de la silhouette (les bords du cadre ne comptent pas)
rock = alpha_v > 0.5
pad = 40
rp = np.pad(rock, pad, mode='edge')
dist = ndimage.distance_transform_edt(rp)[pad:-pad, pad:-pad]
t = np.clip(dist / 14.0, 0, 1)
bombe = -0.05 * (t * t * (3 - 2 * t))

relief = -0.015 * (blur(lum, 1.5) - blur(lum, 8.0)) / 0.1   # micro-relief, clair = avance

depth = base + recul + bombe + np.clip(relief, -0.03, 0.03)

# Hors silhouette : on prolonge la profondeur du rocher le plus proche (pas de marche)
_, (iy, ix) = ndimage.distance_transform_edt(~rock, return_indices=True)
depth = depth[iy, ix]
depth = np.where(rock, depth, blur(depth, 1.0))

# Cellules gardées : celles qui touchent du rocher, plus une cellule de marge
keep = ndimage.binary_dilation(cover > 0.002, iterations=1)
np.savez(out, depth=depth.astype(np.float32), keep=keep)
print('cells kept', int(keep.sum()), 'of', NX * NY, '-> tris', int(keep.sum()) * 2,
      'depth range', round(float(depth.min()), 3), round(float(depth.max()), 3))

# Aperçu de la profondeur
v = (depth - depth.min()) / (depth.max() - depth.min())
Image.fromarray((255 * (1 - v) * rock).astype(np.uint8)).resize((1024, 576), Image.NEAREST).save(out.replace('.npz', '.png'))
