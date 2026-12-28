#!/usr/bin/env python3
"""
Writes data/still-colors.php: the light and the colors of every scene of the Oscars pages, 58 letters for each.

    python3 tests/tools/still-colors/mix.py
    python3 tests/tools/still-colors/mix.py https://lunarafilm.com/oscars/categories/
    python3 tests/tools/still-colors/mix.py --stills https://lunarafilm.com/wp-json/lunara-ledger/v1/stills

The first line adds the scenes that somebody chose by eye (data/film-scenes.php, film-frames.php and
award-scenes.php, and film-stills.php for a film without a row in film-frames.php). The second one also reads the list
of all races, and the page of each race that the list links to. A folder with saved pages (directing.html,
best-picture.html and so on) does as well. The third one also reads the stills that the site took for all other films:
the page of a film or a person shows those that are a frame (data/film-photos.php names the others). A scene that no
page shows any more goes then. It needs pillow and numpy, and it keeps the codes of the scenes that it knows.

A code is a scene as a camera sees it that is out of focus: its light in 10 x 6 waves, and its 2 colors (yellow
against blue, red against green) in 4 x 3. Each letter is a number from 0 to 63. First the 3 means, then the 3
scales, then the waves. `soft()` in assets/js/ledger-atlas.js draws the scene from it.
"""
import argparse, io, json, math, pathlib, re, urllib.request

import numpy as np
from PIL import Image

LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_'
WAVES = ((10, 6), (4, 3), (4, 3))  # Across and down, as in ledger-atlas.js.
WIDE, HIGH = 64, 36
ROOT = pathlib.Path(__file__).resolve().parents[3]
DATA = ROOT / 'data/still-colors.php'
CHOSEN = [ROOT / 'data' / name for name in ('film-frames.php', 'film-scenes.php', 'award-scenes.php')]
STILLS = ROOT / 'data/film-stills.php'
PHOTOS = ROOT / 'data/film-photos.php'
TMDB = 'https://image.tmdb.org/t/p/w300'


def read(address):
    if address.startswith('http'):
        return urllib.request.urlopen(urllib.request.Request(address, headers={'User-Agent': 'still-colors'}), timeout=60).read()
    return pathlib.Path(address).read_bytes()


def code(picture):
    pixels = np.asarray(picture.convert('RGB').resize((WIDE, HIGH), Image.BOX), float) / 255
    red, green, blue = pixels[..., 0], pixels[..., 1], pixels[..., 2]
    means, scales, waves = [], [], []
    for number, (values, (across, down)) in enumerate(zip(((red + green + blue) / 3, (red + green) / 2 - blue, red - green), WAVES)):
        means.append(values.mean() if number == 0 else (values.mean() + 1) / 2)
        own = []
        for row in range(down):
            tall = np.cos(math.pi * row * (np.arange(HIGH) + .5) / HIGH)[:, None]
            for column in range(0 if row else 1, across):
                if column * down >= across * (down - row):
                    break
                wide = np.cos(math.pi * column * (np.arange(WIDE) + .5) / WIDE)[None, :]
                own.append((values * wide * tall).mean() * (2 if column else 1) * (2 if row else 1))
        step = max(1, min(63, math.ceil(63 * math.sqrt(max(map(abs, own))))))  # A dark scene has small waves, and the root gives them more steps.
        scales.append(step / 63)
        waves += [(wave / (step / 63) ** 2 + 1) / 2 for wave in own]
    return ''.join(LETTERS[max(0, min(63, round(63 * value)))] for value in means + scales + waves)


def pages(source):
    if not source:
        return []
    if not source.startswith('http'):
        return [page.read_text() for page in sorted(pathlib.Path(source).glob('*.html'))]
    links = sorted(set(re.findall(r'https?://[^"\'\s]+/category/[^"\'\s/#?]+/', read(source).decode())))
    return [read(link).decode() for link in links]


def main():
    options = argparse.ArgumentParser(description=__doc__.split('\n')[1])
    options.add_argument('source', nargs='?', default='', help='the address of the list of all races, or a folder with saved race pages')
    options.add_argument('--stills', default='', help='the list of the stills of all films, or a saved copy of it')
    options.add_argument('--cache', type=pathlib.Path, help='a folder that keeps the pictures')
    options.add_argument('--again', action='store_true', help='make the codes of the known scenes again too')
    options = options.parse_args()
    known = dict(re.findall(r"'([\w-]+)' => '([\w-]+)'", DATA.read_text())) if DATA.exists() else {}
    wanted = {path[1:9]: TMDB + path for path in re.findall(r"[' ](/\w+\.jpg) \d+", ''.join(chosen.read_text() for chosen in CHOSEN))}
    photos = set(re.findall(r"^    '([^']+)',", PHOTOS.read_text(), re.M))  # Only the race of a film that won shows one of these.
    own = set(re.findall(r"^    '(tt\d+)' => '", CHOSEN[0].read_text(), re.M))  # These films show the still of their row, or their poster.
    for film, path, photo in re.findall(r"^    '(tt\d+)' => '(/\w+\.jpg) \d+ \d+( photo)?'", STILLS.read_text(), re.M):
        if film not in own and not photo and path[1:9] not in photos:
            wanted[path[1:9]] = TMDB + path
        own.add(film)
    for page in pages(options.source):
        data = re.search(r'data-llv-pictures[^>]*>([\s\S]*?)</script>', page)
        data = json.loads(data.group(1)) if data else {'stills': {}}
        for film, still in dict(data['stills']).items():  # "/path.jpg 3840" at TMDB, or the addresses of one from the library.
            if isinstance(still, str):
                path = still.rsplit(' ', 1)[0]
                wanted[path[1:9]] = TMDB + path
            else:
                wanted[film] = still.get('300') or list(still.values())[0]
    if options.stills:
        for film, still in json.loads(read(options.stills))['stills'].items():
            path = still.rsplit(' ', 2)[0]
            if film not in own and path[1:9] not in photos:
                wanted.setdefault(path[1:9], TMDB + path)
        stay = {name: letters for name, letters in known.items() if name in photos or re.fullmatch(r'tt\d+', name) and name not in own}
    codes, lost = stay if options.stills else dict(known), []
    for name, address in sorted(wanted.items()):
        if name in known and not options.again:
            codes[name] = known[name]
            continue
        kept = options.cache / re.sub(r'\W+', '-', address.split('://')[1]) if options.cache else None
        try:
            if kept and kept.exists():
                raw = kept.read_bytes()
            else:
                raw = read(address)
                if kept:
                    kept.parent.mkdir(parents=True, exist_ok=True)
                    kept.write_bytes(raw)
            codes[name] = code(Image.open(io.BytesIO(raw)))
        except OSError as error:
            lost.append(f'{name} {address}: {error}')
    lines = ''.join(f"    '{name}' => '{letters}',\n" for name, letters in sorted(codes.items()))
    DATA.write_text(f"""<?php
/**
 * The light and the colors of the scenes on the Oscars pages, for the moment before a scene is there
 * (AAT_Film_Stills::colors()). A name is the first 8 letters of a picture at TMDB, or the ID of the film for a
 * picture of the library.
 *
 * Made by tests/tools/still-colors/mix.py. Do not edit it by hand.
 */

if (!defined('ABSPATH')) {{
    exit;
}}

return array(
{lines});
""")
    print(f'{len(codes)} scenes, {len(set(codes) - set(known))} new, {len(set(known) - set(codes))} gone, {len(lost)} did not load')
    print('\n'.join(lost[:20]))


if __name__ == '__main__':
    main()
