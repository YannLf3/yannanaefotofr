"""Découpe la photo du refuge (brentei_10.jpg) en 5 calques pour une traversée en caméra.

    uv run --with numpy --with pillow --with scipy --with opencv-python-headless \\
        python -I layers_refuge.py brentei_10.jpg sortie/

Calques, du plus loin au plus proche (c'est aussi l'ordre de rendu) :
    0 fond     vallon, brouillard, aiguilles : toute l'image, le reste comblé
    1 sommet   grand sommet de droite, prolongé vers le bas sous la prairie
    2 falaise  falaise de gauche, prolongée vers le bas sous la prairie
    3 prairie  prairie et éboulis, l'herbe comblée derrière le refuge
    4 refuge   le refuge seul

Chaque calque garde les vrais pixels de la photo là où il est visible. Les zones cachées
par un calque plus proche sont comblées automatiquement, à partir des seuls pixels du calque :
- falaise et sommet : la roche du bas est reflétée vers le bas, colonne par colonne
  (une vraie texture de roche, pas une tache floue) ;
- herbe derrière le refuge : recopiée depuis la prairie à droite du refuge, décalée d'une
  largeur de refuge (de la vraie herbe, pas une tache à la forme du bâtiment). Les lignes
  du toit, sans prairie à droite, sont prises à gauche, dans l'éboulis, au-dessus de la
  cabane qu'il ne faut pas dupliquer ;
- fond : diffusion pyramidale (« push-pull »), douce comme du brouillard, plus un peu de grain.
C'est un comblement d'essai : il se voit de près, mais ces zones ne se découvrent qu'en
avançant, quand le brouillard monte. Un remplissage génératif (Photoshop) ferait mieux. Le bord d'un calque
déborde de quelques pixels en fondu sur les vrais pixels du calque de derrière : au repos,
l'empilement redonne exactement la photo.

Sorties : <nom>.png (RGBA recadré sur la zone utile), layers.npz (profondeur aux sommets
et cellules gardées, par calque), layers.json (ordre, fichier, boîte de la zone dans la photo).
"""
import json
import sys
from pathlib import Path

import cv2
import numpy as np
from PIL import Image, ImageDraw
from scipy import ndimage

src, outdir = sys.argv[1], Path(sys.argv[2])
outdir.mkdir(parents=True, exist_ok=True)

TW = 2048                               # largeur de travail = largeur des textures
NX, NY = 256, 160                       # grille des maillages (rapport 1,6 de la photo)
FEATHER = 5                             # débord en fondu, en px de texture

photo = Image.open(src).convert('RGB')
TH = round(TW * photo.height / photo.width)
rgb = np.asarray(photo.resize((TW, TH), Image.LANCZOS))

def poly(points, w=TW, h=TH):
    """Polygone tracé sur l'aperçu 2000 x 1248, rendu à la taille demandée."""
    m = Image.new('L', (w, h), 0)
    ImageDraw.Draw(m).polygon([(x / 2000 * w, y / 1248 * h) for x, y in points], fill=255)
    return np.asarray(m) > 127

cliff = poly([(0, 225), (170, 255), (330, 300), (560, 345), (600, 410), (700, 450), (740, 560),
              (760, 700), (790, 830), (700, 815), (560, 850), (380, 880), (200, 930), (0, 1000)])
peak = poly([(1340, 560), (1450, 330), (1560, 160), (1760, 10), (2000, 0), (2000, 1030),
             (1500, 1030), (1300, 1000), (1240, 800), (1300, 640)])
ground = poly([(0, 1000), (200, 930), (380, 880), (560, 850), (700, 815), (790, 830), (860, 870),
               (930, 920), (1100, 975), (1300, 990), (1600, 1030), (2000, 1020),
               (2000, 1248), (0, 1248)])
refuge = poly([(915, 930), (1015, 890), (1090, 930), (1130, 990), (1130, 1060), (1090, 1072),
               (915, 1095), (770, 1095), (770, 1010), (910, 1000)])
ground &= ~refuge
cliff &= ~ground
peak &= ~ground
# Prolongements sous la prairie : ce qui se découvre en bas quand la prairie passe sous la caméra
cliff_ext = (ground | refuge) & poly([(0, 800), (860, 800), (860, 1248), (0, 1248)])
peak_ext = (ground | refuge) & poly([(1150, 950), (2000, 950), (2000, 1248), (1150, 1248)])

def push_pull(img, known):
    """Comble les pixels inconnus par moyennes pondérées sur une pyramide : chaque niveau
    plus petit bouche les trous du précédent, puis on remonte en ne remplaçant que les trous."""
    levels = [(img.astype(np.float32) * known[..., None], known.astype(np.float32))]
    while min(levels[-1][1].shape) > 2:
        c, w = levels[-1]
        h2, w2 = (c.shape[0] + 1) // 2, (c.shape[1] + 1) // 2
        levels.append((cv2.resize(c, (w2, h2), interpolation=cv2.INTER_AREA),
                       cv2.resize(w, (w2, h2), interpolation=cv2.INTER_AREA)))
    c, w = levels[-1]
    out = c / np.maximum(w, 1e-6)[..., None]
    for c, w in reversed(levels[:-1]):
        up = cv2.resize(out, (c.shape[1], c.shape[0]), interpolation=cv2.INTER_LINEAR)
        own = c / np.maximum(w, 1e-6)[..., None]
        t = np.clip(w * 4, 0, 1)[..., None]          # niveau assez renseigné : on le garde
        out = own * t + up * (1 - t)
    return out

def mirror_down(img, known, region):
    """Prolonge vers le bas en reflétant, dans chaque colonne, les pixels connus au-dessus."""
    out = img.astype(np.float32).copy()
    todo = region & ~known
    for x in np.nonzero(todo.any(0))[0]:
        col = np.nonzero(known[:, x])[0]
        if len(col) < 8:
            continue
        top, bot = col.min(), col.max()
        span = max(bot - top, 1)
        for y in np.nonzero(todo[:, x])[0]:
            k = (y - bot) % (2 * span)
            src_y = bot - k if k <= span else top + (k - span)
            out[y, x] = img[np.clip(src_y, top, bot), x]
    return out

def shift_from_right(img, known, region):
    """Recopie chaque pixel inconnu depuis la droite, d'une largeur de zone, sinon depuis la
    gauche, puis à deux et trois largeurs."""
    out = img.astype(np.float32).copy()
    todo = region & ~known
    xs = np.nonzero(todo.any(0))[0]
    dx = int(xs.max() - xs.min()) + 8
    for step in range(1, 4):
        for shift in (-dx * step, dx * step):
            sel = todo & np.roll(known, shift, axis=1)
            if shift < 0:
                sel[:, shift:] = False
            else:
                sel[:, :shift] = False
            out[sel] = np.roll(img, shift, axis=1)[sel]
            todo &= ~sel
    if todo.any():
        out[todo] = push_pull(img, known)[todo]
    return out

def fill(known, region, method):
    if method == 'decalage':
        big = shift_from_right(rgb, known, region)
        big = cv2.GaussianBlur(big, (0, 0), 0.6)
    elif method == 'miroir':
        big = mirror_down(rgb, known, region)
        rest = region & ~known & ~(np.abs(big - rgb).sum(-1) > 0)   # colonnes sans source
        if rest.any():
            pp = push_pull(rgb, known)
            big[rest] = pp[rest]
        big = cv2.GaussianBlur(big, (0, 0), 0.8)                  # adoucit les raccords
    else:
        big = push_pull(rgb, known)
    grain = np.random.default_rng(7).normal(0, 2.5, big.shape)
    big = np.clip(big + grain, 0, 255).astype(np.uint8)
    out = rgb.copy()
    out[region] = big[region]
    return out

def feathered(support):
    """Alpha : 1 dans le support, fondu sur FEATHER px vers l'extérieur."""
    d = ndimage.distance_transform_edt(~support)
    return np.clip(1 - d / FEATHER, 0, 1)

v = np.linspace(0, 1, NY + 1)[:, None] * np.ones((1, NX + 1))   # 0 en haut, 1 en bas
lum = cv2.resize(cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY), (NX + 1, NY + 1), interpolation=cv2.INTER_AREA) / 255.0
blur = lambda a, s: ndimage.gaussian_filter(a, s, mode='nearest')
relief = np.clip(-0.015 * (blur(lum, 1.5) - blur(lum, 8.0)) / 0.1, -0.015, 0.015)

near_all = cliff | peak | ground | refuge
# Le fond ne garde rien sous 70 % de la hauteur : les bouts de terrain restés entre les masques
# flotteraient à sa profondeur. Seule exception, le fond du vallon visible derrière le refuge
# (avec la chapelle) : il est vraiment loin, et sans lui l'empilement au repos ne redonnerait
# plus la photo.
fond_known = ~near_all & (poly([(0, 0), (2000, 0), (2000, 874), (0, 874)])
                          | poly([(860, 860), (1330, 860), (1330, 1010), (860, 1010)]))
layers = [
    # nom, support (où le calque existe), zone à combler, pixels sources, méthode, profondeur (× D)
    ('fond', np.ones_like(cliff), ~fond_known, fond_known, 'diffusion', np.full_like(v, 2.6)),
    ('sommet', peak | peak_ext, peak_ext, peak, 'miroir', 1.85 + 0.30 * (0.80 - v) + relief),
    ('falaise', cliff | cliff_ext, cliff_ext, cliff, 'miroir', 1.25 + 0.50 * (0.68 - v) + relief),
    ('prairie', ground | refuge, refuge, ground, 'decalage', 1.00 + 1.50 * (0.80 - v) + relief),
    ('refuge', refuge, None, None, None, np.full_like(v, 0.90)),
]

manifest, arrays = [], {}
for order, (name, support, region, known, method, depth) in enumerate(layers):
    img = fill(known, region, method) if region is not None else rgb
    alpha = np.ones(support.shape) if name == 'fond' else feathered(support)
    rgba = np.dstack([img, (alpha * 255).astype(np.uint8)])
    # Sous les pixels transparents, couleur du pixel visible le plus proche : pas de liseré
    # sombre au filtrage des mipmaps
    if name != 'fond':
        _, (iy, ix) = ndimage.distance_transform_edt(alpha < 0.5, return_indices=True)
        rgba[..., :3] = np.where((alpha < 0.5)[..., None], img[iy, ix], img)
    ys, xs = np.nonzero(alpha > 0)
    y0, y1, x0, x1 = ys.min(), ys.max() + 1, xs.min(), xs.max() + 1
    Image.fromarray(rgba[y0:y1, x0:x1]).save(outdir / f'{name}.png', optimize=True)
    # Cellules gardées : celles où le calque a de la matière, plus une de marge
    a_cells = cv2.resize(alpha.astype(np.float32), (NX, NY), interpolation=cv2.INTER_AREA)
    keep = ndimage.binary_dilation(a_cells > 0.001, iterations=1)
    arrays[f'{name}_depth'] = depth.astype(np.float32)
    arrays[f'{name}_keep'] = keep
    manifest.append({'name': name, 'order': order, 'png': f'{name}.png',
                     'box': [x0 / TW, y0 / TH, x1 / TW, y1 / TH]})   # u0, v0, u1, v1 (v vers le bas)
    print(f'{order} {name:8} {x1 - x0}x{y1 - y0}px  cells {int(keep.sum())}  depth {depth.min():.2f}-{depth.max():.2f}')

np.savez(outdir / 'layers.npz', **arrays)
(outdir / 'layers.json').write_text(json.dumps({'image': [photo.width, photo.height], 'layers': manifest}, indent=2))

# Contrôle : l'empilement des calques au repos doit redonner la photo
acc = np.zeros((TH, TW, 3))
for m in manifest:
    t = np.asarray(Image.open(outdir / m['png'])).astype(float)
    x0, y0 = round(m['box'][0] * TW), round(m['box'][1] * TH)
    a = t[..., 3:] / 255
    acc[y0:y0 + t.shape[0], x0:x0 + t.shape[1]] = t[..., :3] * a + acc[y0:y0 + t.shape[0], x0:x0 + t.shape[1]] * (1 - a)
print('écart empilement / photo : moyen', round(float(np.abs(acc - rgb).mean()), 2), ' max', int(np.abs(acc - rgb).max()))
