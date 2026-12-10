"""Builds the B logo (two lines + ridge) and favicons as pure-path SVGs.

Usage: venv/bin/python build.py <fonts dir> <out dir>
Text is shaped with HarfBuzz (kerning included), then converted to outlines,
so the files do not depend on any installed font.
"""
import io
import sys
from pathlib import Path

import uharfbuzz as hb
from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

FONTS, OUT = Path(sys.argv[1]), Path(sys.argv[2])
OUT.mkdir(parents=True, exist_ok=True)

INK, CREAM, TERRA, TERRA_L = "#211D20", "#F4EFE6", "#A9543A", "#EB8F73"


class Face:
    def __init__(self, woff2: Path):
        self.tt = TTFont(woff2)
        buf = io.BytesIO()
        self.tt.flavor = None
        self.tt.save(buf)
        self.hb_font = hb.Font(hb.Face(buf.getvalue()))
        self.upem = self.tt["head"].unitsPerEm
        self.glyphs = self.tt.getGlyphSet()
        self.order = self.tt.getGlyphOrder()

    def run(self, text: str, size: float, x: float, y: float):
        """Returns (svg path data, advance width, bounds) for text at baseline (x, y)."""
        buf = hb.Buffer()
        buf.add_str(text)
        buf.guess_segment_properties()
        hb.shape(self.hb_font, buf, {"kern": True, "liga": True})
        s = size / self.upem
        pen = SVGPathPen(None)
        bpen = BoundsPen(None)
        cx = 0
        for info, pos in zip(buf.glyph_infos, buf.glyph_positions):
            name = self.order[info.codepoint]
            # y flip: font units go up, SVG goes down
            t = (s, 0, 0, -s, x + (cx + pos.x_offset) * s, y - pos.y_offset * s)
            self.glyphs[name].draw(TransformPen(pen, t))
            self.glyphs[name].draw(TransformPen(bpen, t))
            cx += pos.x_advance
        return pen.getCommands(), cx * s, bpen.bounds


roman = Face(FONTS / "cormorant/cormorant-garamond-latin-500-normal.woff2")
italic = Face(FONTS / "cormorant/cormorant-garamond-latin-400-italic.woff2")

# Ridge drawn in a 200 x 14 box, stretched to the logo width (same as the board).
RIDGE = [(0, 13), (38, 13), (58, 4), (70, 9), (84, 1), (104, 11), (118, 7), (134, 13), (200, 13)]


def logo(ink: str, accent: str, name: str):
    size = 100
    b1 = 100
    top_d, top_w, top_b = roman.run("À Travers", size, 0, b1)
    indent = 0.9 * size
    ridge_top = b1 + 7
    ridge_h = 30
    b2 = ridge_top + ridge_h + 8 + 63
    bot_d, bot_w, bot_b = italic.run("Nos Yeux", size, indent, b2)
    width = max(top_w, indent + bot_w)
    pts = " ".join(f"{px / 200 * width:.1f} {ridge_top + py / 14 * ridge_h:.1f}" for px, py in RIDGE)
    x0 = min(top_b[0], bot_b[0], 0) - 2
    y0 = top_b[1] - 4
    x1 = max(top_b[2], bot_b[2], width) + 2
    y1 = max(bot_b[3], ridge_top + ridge_h) + 4
    svg = (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{x0:.1f} {y0:.1f} {x1 - x0:.1f} {y1 - y0:.1f}" '
        f'role="img" aria-label="À Travers Nos Yeux">\n'
        f'  <path fill="{ink}" d="{top_d}"/>\n'
        f'  <path fill="none" stroke="{accent}" stroke-width="3.4" stroke-linejoin="round" d="M{pts}"/>\n'
        f'  <path fill="{ink}" d="{bot_d}"/>\n'
        f"</svg>\n"
    )
    (OUT / name).write_text(svg)
    return (x1 - x0) / (y1 - y0)


def favicon(name: str, stroke: float, full_bleed: bool = False):
    d, w, b = roman.run("À", 40, 0, 38)
    dx = 32 - (b[0] + b[2]) / 2  # centre the glyph's ink, not its advance
    bg = '<rect width="64" height="64" fill="' + INK + '"/>' if full_bleed else f'<rect width="64" height="64" rx="14" fill="{INK}"/>'
    svg = (
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
        f"{bg}"
        f'<path transform="translate({dx:.2f} 0)" fill="{CREAM}" d="{d}"/>'
        f'<path fill="none" stroke="{TERRA_L}" stroke-width="{stroke}" stroke-linejoin="round" stroke-linecap="round" '
        'd="M8 53 L20 53 L28 46.5 L33 49.5 L39 43.5 L47 51 L56 53"/>'
        "</svg>\n"
    )
    (OUT / name).write_text(svg)


ratio = logo(INK, TERRA, "logo.svg")
logo(CREAM, TERRA_L, "logo-clair.svg")
favicon("favicon.svg", 3.6)
favicon("fav-16.svg", 5.5)
favicon("fav-32.svg", 4.2)
favicon("fav-touch.svg", 3.2, full_bleed=True)
print(f"logo ratio {ratio:.3f}")
