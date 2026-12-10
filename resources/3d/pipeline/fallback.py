"""Images de repli du hero : la photo (détourée ou non) posée sur --c-ink, recadrée comme la
caméra three.js au repos (cadrage « cover » 8 % plus serré que la photo).

    fallback.py montagne-detouree.png public/3d            -> montagne-fallback*.webp
    fallback.py brentei_10.jpg public/3d refuge            -> refuge-fallback*.webp
"""
import sys
from PIL import Image
src, outdir = sys.argv[1], sys.argv[2]
name = sys.argv[3] if len(sys.argv) > 3 else 'montagne'
OVERSCAN = 1.08
INK = (0x21, 0x1D, 0x20, 255)
im = Image.open(src).convert('RGBA')
W, H = im.size
bg = Image.new('RGBA', im.size, INK)
bg.alpha_composite(im)
flat = bg.convert('RGB')

def crop(aspect):
    h = H / OVERSCAN
    w = W / OVERSCAN
    if w / h > aspect:          # plus large que voulu : on rogne les côtés
        w = h * aspect
    else:
        h = w / aspect
    l, t = (W - w) / 2, (H - h) / 2
    return flat.crop((round(l), round(t), round(l + w), round(t + h)))

# Paysage : au format de la photo, comme la caméra (cadrage « cover » de la photo / 1,08) ;
# l'object-fit: cover du navigateur rogne ensuite exactement comme elle, quel que soit l'écran.
crop(W / H).resize((1920, round(1920 * H / W)), Image.LANCZOS).save(f'{outdir}/{name}-fallback.webp', quality=70, method=6)
crop(9 / 16).resize((720, 1280), Image.LANCZOS).save(f'{outdir}/{name}-fallback-portrait.webp', quality=65, method=6)  # léger : c'est le LCP mobile
