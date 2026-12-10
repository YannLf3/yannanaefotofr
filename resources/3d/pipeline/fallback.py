"""Images de repli du hero : la photo détourée posée sur --c-ink, recadrée comme la
caméra three.js au repos (cadrage « cover » 8 % plus serré que la photo)."""
import sys
from PIL import Image
src, outdir = sys.argv[1], sys.argv[2]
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

crop(16 / 9).resize((1920, 1080), Image.LANCZOS).save(f'{outdir}/montagne-fallback.webp', quality=70, method=6)
crop(9 / 16).resize((720, 1280), Image.LANCZOS).save(f'{outdir}/montagne-fallback-portrait.webp', quality=65, method=6)  # léger : c'est le LCP mobile
