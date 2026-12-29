#!/usr/bin/env python3
"""Makes the picture files of the Best Picture scenes from data/scenes.php.

    python3 tools/build-scenes.py [folder that keeps the downloads]

  assets/img/scenes-strip.webp        one narrow cut of each scene, 24 x 228, side by side
  assets/img/scenes-sheet.webp        every scene, 192 x 108, 14 in a row
  assets/img/scenes-sheet-large.webp  the same sheet at 320 x 180, for a screen of 3,000 pixels and more
  assets/img/scenes-sheet-small.webp  the same sheet at 96 x 54, for the first look of a phone
  assets/img/scene-(name)-(width).webp  the newest scene, the first picture of a page, 780, 1,280 and 1,920 wide

It needs Pillow. The scenes come from TMDB, 1,280 pixels wide, one after the other, and the newest one in full.
"""
import re
import sys
import tempfile
import urllib.request
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
ACROSS = 14
CUT = (24, 228)


def scenes():
    row = re.compile(r"'(tt\d+)' => '(/\S+\.jpg) (\d+) (\d+) (\d+) (\d+) (\d+) (\d+) (\d+)'")
    return [(m[1], m[2], int(m[7])) for m in row.finditer((ROOT / 'data/scenes.php').read_text('utf-8'))]


def picture(path, folder, size='w1280'):
    file = folder / ('' if size == 'w1280' else size) / path[1:]
    file.parent.mkdir(parents=True, exist_ok=True)
    if not file.exists():
        with urllib.request.urlopen('https://image.tmdb.org/t/p/' + size + path, timeout=60) as answer:
            file.write_bytes(answer.read())
    with Image.open(file) as image:
        return image.convert('RGB')


def cover(image, width, height, middle=50):
    """The largest part of the picture with this shape, its middle at `middle` percent from the left."""
    wide = min(image.width, image.height * width / height)
    high = wide * height / width
    left = min(max(image.width * middle / 100 - wide / 2, 0), image.width - wide)
    top = (image.height - high) / 2
    return image.resize((width, height), Image.LANCZOS, (left, top, left + wide, top + high))


def main():
    folder = Path(sys.argv[1] if len(sys.argv) > 1 else tempfile.mkdtemp(prefix='scenes-'))
    folder.mkdir(parents=True, exist_ok=True)
    every = scenes()
    rows = -(-len(every) // ACROSS)
    strip = Image.new('RGB', (CUT[0] * len(every), CUT[1]))
    sheets = {(192, 108): 'scenes-sheet', (320, 180): 'scenes-sheet-large', (96, 54): 'scenes-sheet-small'}
    pages = {cell: Image.new('RGB', (cell[0] * ACROSS, cell[1] * rows)) for cell in sheets}
    for index, (film, path, face) in enumerate(every):
        image = picture(path, folder)
        strip.paste(cover(image, *CUT, face), (index * CUT[0], 0))
        for cell, page in pages.items():
            page.paste(cover(image, *cell), (index % ACROSS * cell[0], index // ACROSS * cell[1]))
    target = ROOT / 'assets/img'
    strip.save(target / 'scenes-strip.webp', 'WEBP', quality=62, method=6)
    for cell, page in pages.items():
        page.save(target / (sheets[cell] + '.webp'), 'WEBP', quality=60, method=6)
    for old in target.glob('scene-*-*.webp'):
        old.unlink()
    newest = every[-1][1]
    image = picture(newest, folder, 'original')
    for width in (780, 1280, 1920):
        size = (width, round(width * image.height / image.width))
        image.resize(size, Image.LANCZOS).save(target / f'scene-{newest[1:-4]}-{width}.webp', 'WEBP', quality=72, method=6)
    print(len(every), 'scenes', folder)


if __name__ == '__main__':
    main()
