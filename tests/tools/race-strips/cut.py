#!/usr/bin/env python3
"""Cuts the strips of film for the page of all races: one cut from a scene of every winner.

    pip install pillow numpy mediapipe
    python3 tests/tools/race-strips/cut.py https://lunarafilm.com/oscars/categories/ --sheet new.jpg

The page names every winner and its picture. So this reads the page (an address or a file), loads the
pictures, and writes assets/races/*.webp and data/race-strips.php. The sheets (new-1.jpg, new-2.jpg ...)
show each scene that is new in the strips, and what is cut out of it. Look at them before you commit.
When a cut misses its subject, write the middle of a better one into middles.txt (the name of the picture, a
part of its width, the film) and run this again: the pictures stay in the cache, so it takes seconds.

It also writes data/scene-places.php, because the stage of a race cuts a scene on a computer too. --stage stage.jpg
draws each scene there that does not stand in the middle: first as the middle would show it, then as the stage does.
places.txt has the ones that somebody corrected by eye (the name of the picture, the percent, the film). Some races
have no strip, so --races reads the scenes of a folder with saved pages of the races (casting.html and so on) too.
"""
import argparse
import concurrent.futures
import hashlib
import json
import re
import sys
import tempfile
import urllib.request
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter

ROOT = Path(__file__).resolve().parents[3]
MODEL = 'https://storage.googleapis.com/mediapipe-models/face_detector/blaze_face_short_range/float16/1/blaze_face_short_range.tflite'
WIDTH, HEIGHT = 60, 90                      # One cut. 2 winners of one year share it, one above the other.
QUALITY = {16: 74, 24: 68, 36: 62, 60: 50}  # Of each file, by the width of one cut (AAT_Races_Page::CUTS).
START = 22                                  # So many cuts stand in the file for the first look on a phone (AAT_Races_Page::START).
SMALL = 300                                 # So wide is a scene when its cut is chosen.
SHOWN = .71                                 # So much of the width of a scene the stage of a race shows on a screen of 1440 x 900 pixels.
SHADE = ((0, .1, .22, .36, .48), (1, .84, .45, .1, 0))  # How dark the stage is there, from its left side, as in ledger-category.css.



def by_eye(file):
    """The name of a picture => its number in this file."""
    return {name: float(number) for name, number, _ in (line.split(' ', 2) for line in Path(__file__).with_name(file).read_text(encoding='utf-8').splitlines())}


MIDDLES = by_eye('middles.txt')  # The middle of the cut, where the model sees no face, or not the best one.
PLACES = by_eye('places.txt')    # What place() gives, where another place is better.

HEAD = """<?php
/**
 * What stands in the strips of assets/races/, one line for each race of the page of all races:
 * its newest and its oldest ceremony there, the number that its address gets, and the picture of each
 * ceremony. A picture has the first 8 letters of its name at TMDB. "a" is a still of the library, "~" is
 * a poster, "-" is a year without the race, and a comma stands between 2 winners. A winner whose picture
 * changed since then gets a small picture of its own on the page (AAT_Races_Page).
 *
 * Made by tests/tools/race-strips/cut.py. Do not edit it by hand.
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
"""


PLACES_HEAD = """<?php
/**
 * Where the stage of a race holds a scene that is wider than its box, in percent from the left (`object-position`),
 * so the face or the ship is not cut away and does not stand behind the words. A name is the first 8 letters of
 * a picture at TMDB. A scene that is not here stands in the middle, at 50 (AAT_Film_Stills::place()).
 *
 * Made by tests/tools/race-strips/cut.py. Do not edit it by hand.
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
"""


def load(address, cache):
    """The file behind an address, from the cache when it is there."""
    file = cache / (hashlib.md5(address.encode()).hexdigest() + Path(address.split('?')[0]).suffix)
    if not file.exists():
        request = urllib.request.Request(address, headers={'User-Agent': 'race-strips'})
        with urllib.request.urlopen(request, timeout=60) as answer:
            file.write_bytes(answer.read())
    return file


def winners(page):
    """What the script of the page knows: race => its cells, each (ceremony, part, parts, title, kind, name, address)."""
    data = json.loads(re.search(r'<script type="application/json" data-llv-data>(.*?)</script>', page, re.S)[1])

    def picture(film, scene):
        still = scene or film[2]
        if isinstance(still, str) and still.startswith('/'):
            name = still.split(' ')[0]
            return 'scene', name[1:], data['tmdb'] + 'w%d' % SMALL + name
        if isinstance(still, dict):
            kind, address = 'library', still[max(still, key=int)]
        else:
            kind, file = 'poster' if still.startswith('tt') else 'portrait', data['files'][still]
            address = file[max(file, key=int)] if isinstance(file, dict) else data['crop'][0] + file.split(' ')[0]
        address = re.sub(r'^https://i\d\.wp\.com/|^https://', 'https://', address.split('?')[0])  # The file itself.
        return kind, address.rsplit('/', 1)[1], address

    races = {}
    for parts, cells in data['lines']:
        columns = [cell[0] for cell in cells]
        races[parts[0][1].rstrip('/').rsplit('/', 1)[1]] = [
            (len(data['years']) - cell[0], place - columns.index(cell[0]), columns.count(cell[0]), data['films'][cell[2]][0], *picture(data['films'][cell[2]], cell[4] if len(cell) > 4 else ''))
            for place, cell in enumerate(cells)
        ]
    return races


def other_scenes(folder):
    """The scenes on the saved pages of the races: name => (the ID of the film, race, address)."""
    scenes = {}
    for page in sorted(folder.glob('*.html')):
        data = re.search(r'data-llv-pictures[^>]*>(.*?)</script>', page.read_text(encoding='utf-8'), re.S)
        for film, still in (json.loads(data[1])['stills'] if data else {}).items():
            if isinstance(still, str):  # "/path.jpg 3840". One of the library has its addresses there.
                name = still.split(' ')[0]
                scenes.setdefault(name[1:], (film, page.stem, 'https://image.tmdb.org/t/p/w%d' % SMALL + name))
    return scenes


def small(file):
    with Image.open(file) as image:
        image = image.convert('RGB')
        return image.resize((SMALL, round(SMALL * image.height / image.width)), Image.LANCZOS) if image.width > SMALL * 1.4 else image


def find_faces(images, model):
    """The faces of each picture: x, y, width, height, score. The model sees near faces only, so it looks at the whole picture and at 3 squares of it."""
    import mediapipe as mp
    from mediapipe.tasks.python import BaseOptions, vision
    options = vision.FaceDetectorOptions(base_options=BaseOptions(model_asset_path=str(model)), min_detection_confidence=.45)
    faces = {}
    with vision.FaceDetector.create_from_options(options) as detector:
        for address, image in images.items():
            width, height = image.size
            found = []
            for left, right in [(0, width)] + [(x, min(width, x + height)) for x in (0, (width - height) // 2, width - height)]:
                part = image.crop((left, 0, right, height)).resize(((right - left) * 2, height * 2), Image.BICUBIC)
                for face in detector.detect(mp.Image(image_format=mp.ImageFormat.SRGB, data=np.ascontiguousarray(part))).detections:
                    box = face.bounding_box
                    found.append((left + box.origin_x / 2, box.origin_y / 2, box.width / 2, box.height / 2, face.categories[0].score))
            kept = []
            for face in sorted(found, key=lambda face: -face[4]):
                if all(abs(face[0] + face[2] / 2 - one[0] - one[2] / 2) > max(face[2], one[2]) / 2 or abs(face[1] + face[3] / 2 - one[1] - one[3] / 2) > max(face[3], one[3]) / 2 for one in kept):
                    kept.append(face)
            faces[address] = [[round(float(value), 2) for value in face] for face in kept]
    return faces


def window(image, faces, ratio, kind, name):
    """What to cut out: x, y, width, height."""
    width, height = image.size
    if kind in ('poster', 'portrait'):  # A face stands in its upper part.
        wide = min(width, height * (.94 if kind == 'poster' else .8) * ratio)
        return (width - wide) / 2, height * .04, wide, min(wide / ratio, height * .96)
    top, tall = height * .03, height * .94  # A thin black bar at the edge stays out.
    wide = tall * ratio
    if name in MIDDLES:
        return max(0, min(width - wide, width * MIDDLES[name] - wide / 2)), top, wide, tall
    near = [face for face in faces if face[4] >= .5 and face[3] >= height * .1]
    if near:  # A large and certain face, near the middle.
        x, y, w, h, _ = max(near, key=lambda face: face[4] * min(face[3] / height, .42) * (1 - .35 * abs((face[0] + face[2] / 2) / width - .55)))
        close = min(tall, max(tall * .52, w / .62 / ratio))
        return max(0, min(width - close * ratio, x + w / 2 - close * ratio / 2)), max(top, min(top + tall - close, y + h * .55 - close * .42)), close * ratio, close
    # No face: the part with the most edges, color and light, near the middle.
    colors = np.asarray(image).astype(np.float32)
    light = colors.mean(2)
    much = np.append(np.abs(np.diff(light, axis=1)).mean(0), 0) * 2.2 + (colors.max(2) - colors.min(2)).mean(0) * .9 + light.mean(0) * .25
    size = max(4, int(wide))
    much = np.convolve(much, np.ones(size) / size, 'valid')
    return float((much * (1 - .55 * np.abs((np.arange(len(much)) + size / 2) / width - .55))).argmax()), top, wide, tall


def place(image, faces, name, box):
    """Where the stage holds this scene, in percent from the left: its faces stand inside, and on the light side. 50 when that is as good."""
    if name in PLACES:
        return int(PLACES[name])
    width, height = image.size
    middle = (box[0] + box[2] / 2) / width
    parts = [((face[0] + face[2] / 2) / width, face[2] / width * .62, face[4] * min(face[3] / height, .42)) for face in faces if face[4] >= .5 and face[3] >= height * .1]  # Its middle, half of its width, its weight.
    if name in MIDDLES:
        parts = [(at, half, weight / 2) for at, half, weight in parts if abs(at - middle) > .08] + [(middle, .1, max([.3] + [part[2] for part in parts]))]
    parts = parts or [(middle, .13, .3)]

    def good(percent):
        left, sum_of = percent / 100 * (1 - SHOWN), 0
        for at, half, weight in parts:
            start, end = (at - half - left) / SHOWN, (at + half - left) / SHOWN
            inside = max(0, min(end, 1) - max(start, 0)) / (end - start)
            sum_of += weight * inside ** 2 * (1 - np.interp((start + end) / 2, *SHADE))
        return sum_of / sum(part[2] for part in parts)

    best = max(range(0, 101, 5), key=lambda percent: good(percent) - .22 * abs(percent - 50) / 50)
    return best if good(best) - good(50) >= .1 else 50


def stage_sheets(scenes, path):
    """The scenes that do not stand in the middle, as a screen of 1440 x 900 pixels shows them: from the middle, and from their place."""
    wide, high = 184, 146
    shade = Image.new('L', (wide, 1))
    shade.putdata([round(255 * np.interp(x / wide, *SHADE)) for x in range(wide)])
    shade = shade.resize((wide, high))
    for page in range(0, len(scenes), 60):
        some = scenes[page:page + 60]
        sheet = Image.new('RGB', (5 * 375, (len(some) + 4) // 5 * 160), (60, 60, 60))
        draw = ImageDraw.Draw(sheet)
        for number, (label, image, percent) in enumerate(some):
            x, y = number % 5 * 375, number // 5 * 160
            large = image.resize((round(image.width * high / image.height), high))
            draw.text((x + 2, y + 1), label[:58], fill=(255, 225, 120))
            for column, at in enumerate((50, percent)):
                left = round((large.width - wide) * at / 100)
                part = large.crop((left, 0, left + wide, high))
                part.paste((10, 21, 32), (0, 0), shade)
                sheet.paste(part, (x + column * 187, y + 13))
        file = path.with_name('%s-%d%s' % (path.stem, page // 60 + 1, path.suffix))
        sheet.save(file, quality=82)
        print(file)


def sheets(cuts, path):
    """Each new scene, with a frame around what is cut out of it, and the cut."""
    for page in range(0, len(cuts), 40):
        some = cuts[page:page + 40]
        sheet = Image.new('RGB', (4 * 456, (len(some) + 3) // 4 * 204), (24, 24, 24))
        draw = ImageDraw.Draw(sheet)
        for place, (label, image, box, cut) in enumerate(some):
            x, y = place % 4 * 456, place // 4 * 204
            scale = min(320 / image.width, 180 / image.height)
            draw.text((x + 2, y + 4), label[:70], fill=(255, 225, 120))
            sheet.paste(image.resize((round(image.width * scale), round(image.height * scale))), (x, y + 20))
            draw.rectangle([x + box[0] * scale, y + 20 + box[1] * scale, x + (box[0] + box[2]) * scale, y + 20 + (box[1] + box[3]) * scale], outline=(255, 60, 60), width=2)
            sheet.paste(cut.resize((120, 120 * cut.height // cut.width), Image.LANCZOS), (x + 324, y + 20))
        file = path.with_name('%s-%d%s' % (path.stem, page // 40 + 1, path.suffix))
        sheet.save(file, quality=88)
        print(file)


def main():
    options = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    options.add_argument('page', help='the address or the file of the page of all races')
    options.add_argument('--sheet', type=Path, help='draws the scenes that are new in the strips')
    options.add_argument('--stage', type=Path, help='draws the scenes that do not stand in the middle of the stage of a race')
    options.add_argument('--races', type=Path, help='a folder with saved pages of the races')
    options.add_argument('--cache', type=Path, default=Path(tempfile.gettempdir()) / 'race-strips')
    options.add_argument('--out', type=Path, default=ROOT, help='the folder of the plugin')
    options = options.parse_args()
    options.cache.mkdir(parents=True, exist_ok=True)

    if options.page.startswith('https://'):
        with urllib.request.urlopen(urllib.request.Request(options.page, headers={'User-Agent': 'race-strips'}), timeout=60) as answer:
            page = answer.read().decode()
    else:
        page = Path(options.page).read_text(encoding='utf-8')
    races = winners(page)
    scenes = other_scenes(options.races) if options.races else {}
    scenes.update((name, (title, race, address)) for race, cells in races.items() for _, _, _, title, kind, name, address in cells if kind == 'scene')

    # TMDB answers many questions at once. The site gets one after the other.
    addresses = {cell[6] for cells in races.values() for cell in cells} | {address for _, _, address in scenes.values()}
    there = {address for address in addresses if 'image.tmdb.org' in address}
    with concurrent.futures.ThreadPoolExecutor(8) as pool:
        files = dict(zip(there, pool.map(lambda address: load(address, options.cache), there)))
    files.update((address, load(address, options.cache)) for address in addresses - there)
    images = {address: small(file) for address, file in files.items()}
    known = options.cache / 'faces.json'
    faces = json.loads(known.read_text()) if known.exists() else {}
    faces.update(find_faces({address: image for address, image in images.items() if address not in faces}, load(MODEL, options.cache)))
    known.write_text(json.dumps(faces))

    data = options.out / 'data/race-strips.php'
    before = {race: dict(zip(range(int(last), int(first) - 1, -1), marks.split(' '))) for race, last, first, marks in re.findall(r"'([a-z-]+)' => array\((\d+), (\d+), '\w+', '([^']*)'\)", data.read_text() if data.exists() else '')}
    lines, new, bytes_of = [], [], dict.fromkeys(QUALITY, 0)
    for folder in ('data', 'assets/races'):
        (options.out / folder).mkdir(parents=True, exist_ok=True)
    for race, cells in races.items():
        last, first = cells[0][0], cells[-1][0]
        strip = Image.new('RGB', ((last - first + 1) * WIDTH, HEIGHT), (16, 29, 42))
        marks = {}
        for ceremony, part, parts, title, kind, name, address in cells:
            size = (WIDTH, HEIGHT // parts)
            image = images[address]
            box = window(image, faces[address], size[0] / size[1], kind, name)
            cut = image.resize(size, Image.LANCZOS, box=(box[0], box[1], min(image.width, box[0] + box[2]), min(image.height, box[1] + box[3])))
            strip.paste(cut, ((last - ceremony) * WIDTH, part * size[1]))
            marks.setdefault(ceremony, []).append({'scene': name[:8], 'library': 'a'}.get(kind, '~'))
            if before.get(race, {}).get(ceremony, '').split(',')[part:part + 1] != marks[ceremony][-1:]:
                new.append(('%s %d %s' % (race, ceremony, title), image, box, cut))
        for width, quality in QUALITY.items():
            file = options.out / ('assets/races/%s-%d.webp' % (race, width))
            narrow = strip if width == WIDTH else strip.resize(((last - first + 1) * width, width * 3 // 2), Image.LANCZOS).filter(ImageFilter.UnsharpMask(.6, 40, 0))
            narrow.save(file, quality=quality, method=6)
            bytes_of[width] += file.stat().st_size
        if last - first >= START:
            strip.crop((0, 0, START * WIDTH, HEIGHT)).save(options.out / ('assets/races/%s-start.webp' % race), quality=QUALITY[WIDTH], method=6)
        version = hashlib.sha256(file.read_bytes()).hexdigest()[:8]  # A strip that changed has a new address.
        lines.append("    '%s' => array(%d, %d, '%s', '%s'),\n" % (race, last, first, version, ' '.join(','.join(marks.get(ceremony, ['-'])) for ceremony in range(last, first - 1, -1))))
    data.write_text(HEAD + ''.join(lines) + ');\n')
    places = {}
    for name, (title, race, address) in sorted(scenes.items()):
        percent = place(images[address], faces[address], name, window(images[address], faces[address], WIDTH / HEIGHT, 'scene', name))
        if percent != 50:
            places[name] = (percent, title, race, images[address])
    (options.out / 'data/scene-places.php').write_text(PLACES_HEAD + ''.join("    '%s' => %d,\n" % (name[:8], found[0]) for name, found in places.items()) + ');\n')
    print('%d races, %d winners, %d new in the strips, KB of all races by width: %s' % (len(races), sum(map(len, races.values())), len(new), {width: size // 1024 for width, size in bytes_of.items()}))
    print('%d of %d scenes do not stand in the middle of the stage' % (len(places), len(scenes)))
    if options.sheet:
        sheets(new, options.sheet)
    if options.stage:
        stage_sheets([('%d %s %s' % (percent, title, race), image, percent) for percent, title, race, image in sorted(places.values(), key=lambda found: found[:3])], options.stage)


if __name__ == '__main__':
    sys.exit(main())
