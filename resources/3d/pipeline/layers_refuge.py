"""Découpe la photo du refuge (brentei_10.jpg) en 5 calques pour une traversée en caméra.

    uv run --with numpy --with pillow --with scipy --with opencv-python-headless \\
        python -I layers_refuge.py brentei_10.jpg sortie/

Calques, du plus loin au plus proche (c'est aussi l'ordre de rendu) :
    0 fond     vallon, brouillard, aiguilles : toute l'image, le reste comblé
    1 sommet   grand sommet de droite, prolongé vers le bas sous la prairie
    2 falaise  falaise de gauche, prolongée vers le bas sous la prairie
    3 prairie  prairie et éboulis, l'herbe comblée derrière le bas du refuge
    4 refuge   le refuge seul

Chaque calque garde les vrais pixels de la photo là où il est visible. Les zones cachées
par un calque plus proche sont comblées automatiquement par « quilting » : la zone est
pavée de carreaux de 32 px pris ailleurs dans le même calque, chacun choisi pour se
raccorder au mieux à ce qui l'entoure déjà (de la vraie roche, du vrai brouillard, de la
vraie herbe, plutôt qu'une tache floue). Les carreaux sont posés de l'extérieur vers
l'intérieur de la zone et cherchés d'abord dans les environs. Les écarts de luminosité d'un
carreau à l'autre dessineraient un damier : on retire du résultat la bande de détails de
10 à 40 px, où il se forme, en gardant le grain fin et le ton d'ensemble de la roche.

Le haut du refuge se découpe sur la paroi du fond, pas sur l'herbe : la prairie ne comble
que la partie du refuge sous la ligne de crête, le reste revient au fond.

Les calques proches débordent de 6 px sur leurs voisins (bords de toit, liseré de roche
restés hors des masques : sinon ils flottent sur le fond), puis de 5 px en fondu. Au
repos, l'empilement redonne exactement la photo.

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
ground_full = ground.copy()            # prairie jusqu'à la ligne de crête, refuge compris
ground &= ~refuge
cliff &= ~ground
peak &= ~ground
# Prolongements sous la prairie : ce qui se découvre en bas quand la prairie passe sous la caméra
cliff_ext = (ground | refuge) & poly([(0, 800), (860, 800), (860, 1248), (0, 1248)])
peak_ext = (ground | refuge) & poly([(1150, 950), (2000, 950), (2000, 1248), (1150, 1248)])

DILATE = 6                              # débord des calques proches, en px de texture
grow = lambda m: ndimage.binary_dilation(m, iterations=DILATE)

BLOCK, OVERLAP = 32, 8                  # carreaux du quilting et leur recouvrement, en px
NEAR = 220                              # rayon de recherche locale, en px

def quilt(img, known, region, seed):
    """Comble region & ~known avec des carreaux de BLOCK px pris dans known."""
    rng = np.random.default_rng(seed)
    H, W = known.shape
    out = img.astype(np.float32).copy()
    todo = region & ~known
    if not todo.any():
        return out
    # Coins hauts-gauches dont tout le carreau est connu (image intégrale)
    S = np.pad(known.astype(np.int32).cumsum(0).cumsum(1), ((1, 0), (1, 0)))
    full = (S[BLOCK:, BLOCK:] - S[:-BLOCK, BLOCK:] - S[BLOCK:, :-BLOCK] + S[:-BLOCK, :-BLOCK]) == BLOCK * BLOCK
    sources = np.argwhere(full)
    view = np.lib.stride_tricks.sliding_window_view(out.copy(), (BLOCK, BLOCK), axis=(0, 1))
    defined = known.copy()
    synth = np.zeros_like(known)
    step = BLOCK - OVERLAP
    ys, xs = np.nonzero(todo)
    dist = ndimage.distance_transform_edt(todo)
    blocks = []
    for y in range(max(ys.min() - OVERLAP, 0), ys.max() + 1, step):
        for x in range(max(xs.min() - OVERLAP, 0), xs.max() + 1, step):
            y, x = min(y, H - BLOCK), min(x, W - BLOCK)
            if todo[y:y + BLOCK, x:x + BLOCK].any():
                blocks.append((dist[y + BLOCK // 2, x + BLOCK // 2], y, x))
    blocks.sort()                       # de l'extérieur de la zone vers l'intérieur
    for _, y, x in blocks:
        win = out[y:y + BLOCK, x:x + BLOCK]
        ctx = defined[y:y + BLOCK, x:x + BLOCK]
        write = todo[y:y + BLOCK, x:x + BLOCK] & ~ctx
        if not write.any():
            continue
        # Candidats : d'abord autour du carreau, puis n'importe où dans le calque
        ny = rng.integers(y - NEAR, y + NEAR, 2000)
        nx = rng.integers(x - NEAR, x + NEAR, 2000)
        ok = (ny >= 0) & (nx >= 0) & (ny < full.shape[0]) & (nx < full.shape[1])
        ny, nx = ny[ok], nx[ok]
        ok = full[ny, nx]
        near = np.stack([ny[ok], nx[ok]], 1)[:400]
        far = sources[rng.integers(0, len(sources), 200)]
        cand = np.concatenate([near, far])
        patches = view[cand[:, 0], cand[:, 1]].transpose(0, 2, 3, 1)      # (n, B, B, 3)
        if ctx.any():
            err = (((patches - win) ** 2).sum(-1) * ctx).sum((1, 2)) / ctx.sum()
            pick = cand[rng.choice(np.argsort(err)[:3])]
        else:
            pick = cand[0]
        patch = view[pick[0], pick[1]].transpose(1, 2, 0)
        # Pose : plein là où rien n'existe ; sur les carreaux déjà posés, fondu qui s'éteint en
        # OVERLAP px à partir du bord du nouveau carreau (pas de marche visible entre carreaux)
        prev = synth[y:y + BLOCK, x:x + BLOCK] & ~write
        ramp = np.clip(1 - ndimage.distance_transform_edt(~write) / OVERLAP, 0, 1)
        a = np.where(write, 1.0, np.where(prev, ramp, 0.0))
        out[y:y + BLOCK, x:x + BLOCK] = patch * a[..., None] + win * (1 - a[..., None])
        defined[y:y + BLOCK, x:x + BLOCK] |= write
        synth[y:y + BLOCK, x:x + BLOCK] |= write
    return out

BAND = (10, 40)                         # bande retirée (damier des carreaux), en px

def fill(known, region, seed):
    q = quilt(rgb, known, region, seed)
    big = q - (cv2.GaussianBlur(q, (0, 0), BAND[0]) - cv2.GaussianBlur(q, (0, 0), BAND[1]))
    big = np.clip(big, 0, 255).astype(np.uint8)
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
fond_known = ~grow(near_all) & (poly([(0, 0), (2000, 0), (2000, 874), (0, 874)])
                                | poly([(860, 860), (1330, 860), (1330, 1010), (860, 1010)]))
prairie_hole = refuge & ground_full     # bas du refuge, devant l'herbe
layers = [
    # nom, support (où le calque existe), zone à combler, pixels sources, profondeur (× D)
    ('fond', np.ones_like(cliff), ~fond_known, fond_known, np.full_like(v, 2.6)),
    ('sommet', grow(peak) | peak_ext, peak_ext, peak, 1.85 + 0.30 * (0.80 - v) + relief),
    ('falaise', grow(cliff) | cliff_ext, cliff_ext, cliff, 1.25 + 0.50 * (0.68 - v) + relief),
    ('prairie', grow(ground) | prairie_hole, prairie_hole, ground, 1.00 + 1.50 * (0.80 - v) + relief),
    ('refuge', grow(refuge), None, None, np.full_like(v, 0.90)),
]

manifest, arrays = [], {}
for order, (name, support, region, known, depth) in enumerate(layers):
    img = fill(known, region, seed=order) if region is not None else rgb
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
