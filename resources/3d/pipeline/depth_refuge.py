"""Carte de profondeur de la photo du refuge (brentei_10.jpg) pour la projection caméra.

Photo pleine (pas de ciel détouré) : toutes les cellules de la grille sont gardées.
Profondeur en multiples de la distance de base D, le long de l'axe de visée :
- prairie et éboulis du bas : un sol qui fuit vers le haut de l'image (0,70 en bas) ;
- refuge : vertical, à la profondeur du sol à son pied ;
- falaise de gauche et ses terrasses : 1,25 au pied, le haut recule ;
- grand sommet de droite : 1,85, le haut recule un peu ;
- aiguilles en haut à gauche, fond du vallon et brouillard : au loin.
Les plans sont fondus les uns dans les autres (masques flous) : pas de marche qui
déchirerait la texture, seulement un étirement doux aux bords quand la caméra bouge.
"""
import sys
import numpy as np
from PIL import Image, ImageDraw
from scipy import ndimage

src, out = sys.argv[1], sys.argv[2]
NX, NY = 256, 160                      # cellules : même rapport que la photo (1,6)
im = Image.open(src).convert('RGB')
lum = np.asarray(im.convert('L').resize((NX + 1, NY + 1), Image.BILINEAR)).astype(np.float32) / 255

# Masques tracés sur l'aperçu 2000 x 1248 puis normalisés
def poly(points):
    m = Image.new('L', (NX + 1, NY + 1), 0)
    ImageDraw.Draw(m).polygon([(x / 2000 * NX, y / 1248 * NY) for x, y in points], fill=255)
    return np.asarray(m).astype(np.float32) / 255

blur = lambda a, s: ndimage.gaussian_filter(a, s, mode='nearest')
v = np.linspace(0, 1, NY + 1)[:, None] * np.ones((1, NX + 1))   # 0 en haut, 1 en bas

spires = poly([(0, 0), (640, 0), (640, 360), (560, 345), (330, 300), (170, 255), (0, 225)])
cliff = poly([(0, 225), (170, 255), (330, 300), (560, 345), (600, 410), (700, 450), (740, 560),
              (760, 700), (790, 830), (700, 815), (560, 850), (380, 880), (200, 930), (0, 1000)])
peak = poly([(1340, 560), (1450, 330), (1560, 160), (1760, 10), (2000, 0), (2000, 1030),
             (1500, 1030), (1300, 1000), (1240, 800), (1300, 640)])
ground = poly([(0, 1000), (200, 930), (380, 880), (560, 850), (700, 815), (790, 830), (860, 870),
               (930, 920), (1100, 975), (1300, 990), (1600, 1030), (2000, 1020),
               (2000, 1248), (0, 1248)])
refuge = poly([(915, 930), (1015, 890), (1090, 930), (1130, 990), (1130, 1060), (1090, 1072),
               (915, 1095), (770, 1095), (770, 1010), (910, 1000)])

layers = [  # (masque, profondeur, flou en cellules), du plus loin au plus proche
    (spires, np.full_like(v, 2.30), 2.0),
    (peak, 1.85 + 0.30 * (0.80 - v), 2.0),
    (cliff, 1.25 + 0.50 * (0.68 - v), 1.5),
    (ground, 1.00 + 1.50 * (0.80 - v), 1.5),
    (refuge, np.full_like(v, 0.90), 1.0),
]
depth = np.full_like(v, 2.35)          # fond du vallon et brouillard
for mask, d, s in layers:
    m = blur(mask, s)
    depth = depth * (1 - m) + d * m

relief = -0.015 * (blur(lum, 1.5) - blur(lum, 8.0)) / 0.1   # micro-relief, clair = avance
depth = depth + np.clip(relief, -0.02, 0.02)

keep = np.ones((NY, NX), bool)
np.savez(out, depth=depth.astype(np.float32), keep=keep)
print('cells', int(keep.sum()), '-> tris', int(keep.sum()) * 2,
      'depth range', round(float(depth.min()), 3), round(float(depth.max()), 3))

# Aperçu : clair = proche
p = (depth - depth.min()) / (depth.max() - depth.min())
Image.fromarray((255 * (1 - p)).astype(np.uint8)).resize((1000, 624), Image.NEAREST).save(out.replace('.npz', '.png'))
