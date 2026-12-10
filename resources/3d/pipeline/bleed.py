"""Remplit le RGB des pixels transparents avec la couleur de roche la plus proche.
Sans ça, le filtrage de texture (mipmaps) mélange le bleu du ciel au bord de la silhouette."""
import sys
import numpy as np
from PIL import Image
from scipy import ndimage
p = sys.argv[1]
im = np.asarray(Image.open(p).convert('RGBA')).copy()
a = im[..., 3]
solid = a == 255
_, (iy, ix) = ndimage.distance_transform_edt(~solid, return_indices=True)
rgb = im[..., :3][iy, ix]
im[..., :3] = np.where(solid[..., None], im[..., :3], rgb)
Image.fromarray(im, 'RGBA').save(p, optimize=True)
print('ok', im.shape)
