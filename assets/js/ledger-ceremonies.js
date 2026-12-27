/*
 * The page of all ceremonies (includes/class-aat-ceremonies-page.php): a journey through the years.
 *
 * The strip has a narrow cut of every Best Picture, and a lens is always open at the year on the
 * stage. A finger moves the lens, and the stage follows it. All scenes also hang on one wall, and
 * a camera looks at it: at rest one scene fills the stage, and on the way to a year far away the
 * camera goes back, crosses the wall and comes down on the other scene.
 *
 * Both are canvases, so a year costs no element. The scenes come from TMDB, small while time
 * moves and large when a year rests. The words and the links are the elements of the page: this
 * script changes their text, and they rest while the scene rests.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas) return;
    const el = Atlas.el;

    const TMDB = 'https://image.tmdb.org/t/p/';
    const WIDTHS = [300, 780, 1280, 1920, 2560, 3200]; // TMDB has the first 3 and the original. The image CDN makes the others.
    const KEEP = 14; // Large scenes in memory.
    const CELL = 16, ROW = 9, GAP = 0.28; // The wall, in units: a scene is 16 by 9.
    const LABELS = 24; // The years under the strip, in pixels.
    const REST = 3600; // How long a year stays while time plays.
    const SHARP = 1500; // And how long at least when its scene has arrived,
    const SLOW = 20000; // which it waits for on a slow line, up to this time.
    const WAIT = 3000; // Nobody did anything for so long: the journey begins.
    const SWIPE = 44;
    const COLOR = 100; // From here the order of the colors has the films in color.
    const PLACE = 'llv-reel-place';

    const clamp = function (value, low, high) { return Math.max(low, Math.min(high, value)); };
    const mix = function (a, b, t) { return a + (b - a) * t; };
    const soft = function (t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const out = function (t) { return 1 - Math.pow(1 - t, 3); };

    function decode(raw) {
        return raw.nights.map(function (night, index) {
            const s = night.scene;
            return Object.assign({}, night, {
                index: index, sort: parseInt(night.year, 10),
                scene: s && { path: s[0], width: s[1], x: s[2] / 100, y: s[3] / 100, face: s[4] / 100, tint: s[5] / 100, hue: s[6], cell: s[7], own: s[8] || {} }
            });
        });
    }

    /* ---- Pictures ------------------------------------------------------ */

    function address(scene, width) {
        if (scene.path.charAt(0) !== '/') return scene.path; // A still from the library of the site has one size.
        if (scene.own[width]) return scene.own[width]; // The newest scene is also a file of the plugin.
        if (width <= 1280) return TMDB + 'w' + width + scene.path;
        return 'https://i0.wp.com/' + TMDB.slice(8) + 'original' + scene.path + '?w=' + width + '&quality=82&ssl=1';
    }

    /** A picture of another host: no script may read its bytes, but a canvas can show it. */
    function fetched(file) {
        const image = new Image();
        image.decoding = 'async';
        image.src = file;
        return image.decode().then(function () { return image; });
    }

    /** Scenes in several sizes. `arrived` is called for each one that can be drawn. */
    function gallery(nights, arrived) {
        const files = new Map();
        const large = [];
        let count = 0; // Of all that arrived.
        const key = function (index, step) { return index * 10 + step; };

        function largest(scene) {
            let step = WIDTHS.length - 1;
            while (step > 2 && WIDTHS[step] > scene.width) step--;
            return scene.path.charAt(0) === '/' ? step : 0;
        }

        /** The size that is at least `width` pixels wide, where TMDB has it. */
        function fit(scene, width) {
            const step = WIDTHS.findIndex(function (size) { return size >= width; });
            return Math.min(step < 0 ? WIDTHS.length : step, largest(scene));
        }

        /** The scene in that size. */
        function ask(index, width) {
            const scene = nights[index] && nights[index].scene;
            if (!scene) return;
            const step = fit(scene, width), id = key(index, step);
            if (files.has(id)) return;
            const entry = { image: null, step: step, since: 0 }, file = address(scene, WIDTHS[step]);
            files.set(id, entry);
            (file === scene.own[WIDTHS[step]] ? Atlas.decoded(file) : fetched(file)).then(function (image) {
                entry.image = image;
                entry.since = performance.now();
                count++;
                if (step > 0) {
                    large.push(id);
                    while (large.length > KEEP) files.delete(large.shift());
                }
                arrived(index);
            }).catch(function () {
                entry.lost = true;
                if (step > 2) ask(index, WIDTHS[2]); // The image CDN does not answer. TMDB itself has this size.
                window.setTimeout(function () { files.delete(id); }, 8000);
            });
        }

        /** The best one that is here, and the one below it, for a soft change. */
        function best(index) {
            const found = [];
            for (let step = WIDTHS.length - 1; step >= 0 && found.length < 2; step--) {
                const entry = files.get(key(index, step));
                if (entry && entry.since) found.push(entry);
            }
            return found;
        }

        /** When the scene arrived in that size: a time, 0 while it is on its way, and -1 for one that nobody asked for or that does not come. */
        function since(index, width) {
            const scene = nights[index].scene, entry = scene && files.get(key(index, fit(scene, width)));
            return entry && !entry.lost ? entry.since : -1;
        }

        return { ask: ask, best: best, since: since, count: function () { return count; } };
    }

    /* ---- The camera ---------------------------------------------------- */

    /**
     * The shortest smooth way between two views of the wall: first back, then across, then down.
     * (J. van Wijk and W. Nuij, "Smooth and efficient zooming and panning", 2003.)
     * A view is the point in its middle and its width in units.
     */
    function way(a, b, bend) {
        const dx = b.x - a.x, dy = b.y - a.y, far = Math.hypot(dx, dy), r2 = bend * bend;
        if (far < 0.01) {
            const size = Math.log(b.w / a.w);
            return { length: Math.abs(size) / bend, at: function (t) { return { x: mix(a.x, b.x, t), y: mix(a.y, b.y, t), w: a.w * Math.exp(size * t) }; } };
        }
        const turn = function (w, sign) {
            const v = (b.w * b.w - a.w * a.w + sign * r2 * r2 * far * far) / (2 * w * r2 * far);
            return Math.log(-v + Math.sqrt(v * v + 1));
        };
        const r0 = turn(a.w, 1), r1 = turn(b.w, -1), length = (r1 - r0) / bend;
        return {
            length: length,
            at: function (t) {
                if (t >= 1) return { x: b.x, y: b.y, w: b.w };
                const s = t * length;
                const u = a.w / (r2 * far) * (Math.cosh(r0) * Math.tanh(bend * s + r0) - Math.sinh(r0));
                return { x: a.x + u * dx, y: a.y + u * dy, w: a.w * Math.cosh(r0) / Math.cosh(bend * s + r0) };
            }
        };
    }

    /* ---- The page ------------------------------------------------------ */

    function create(root) {
        const find = function (name) { return root.querySelector('[data-reel-' + name + ']'); };
        const raw = JSON.parse(find('nights').textContent);
        const nights = decode(raw);
        const count = nights.length, last = count - 1;
        const base = root.dataset.base;
        const stage = find('stage'), view = find('view'), film = find('film'), strip = find('strip'), time = find('time');
        const words = find('words'), when = find('when'), title = find('title'), line = find('line'), more = find('more'), opens = Array.from(root.querySelectorAll('[data-reel-open]')), that = find('that');
        const review = find('review'), cast = find('cast'), range = find('range'), tools = find('tools'), playing = find('play'), all = find('all'), spoken = find('spoken');
        const orders = Array.from(root.querySelectorAll('[data-reel-order]')), steps = Array.from(root.querySelectorAll('[data-reel-step]'));
        const ink = film.getContext('2d', { alpha: false }), pen = strip.getContext('2d', { alpha: false });
        const controller = new AbortController(), on = { signal: controller.signal };
        const calm = Atlas.reducedMotion;
        const wide = window.matchMedia('(min-width: 1000px)');
        const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
        const styles = window.getComputedStyle(root);
        const ground = styles.getPropertyValue('--llv-ground').trim() || '#0a1520', gold = styles.getPropertyValue('--llv-gold').trim() || '#c9a961';

        const printed = view.querySelector('img'); // The newest scene, from the server.
        const scenes = gallery(nights, function () { wake(); });

        let now = last;          // The night on the stage.
        let order = 'year';
        let place = [], sorted = []; // Night => its place in the order, and the other way round.
        let box = { w: 0, h: 0, port: null, bar: 0, high: 0, dpr: 1 };
        let wall = { across: 1, down: 1 };
        let camera = null;       // The view of the wall: x, y, w, and the part of the stage it is for.
        let flight = null, slide = null, drift = null, sort = null;
        let lens = last, aim = last; // Where the lens is, and where it goes.
        let open_ = false, mapped = false, lifted = -1, lift = 0;
        let strips = null, sheet = null; // The file with all cuts and the file with all small scenes, when they are here.
        let late = false;        // The first look is complete, or somebody does something: all pictures may come.
        let playAt = 0, plays = false, began = false, seen = true, landed = 0;
        let raf = 0, before = 0, gone = false;
        const painted = { stage: '', strip: '' }; // What the canvases show.

        /* ---- First the scene of the server, then all other pictures ---- */

        function bring(file, keep) {
            Atlas.decoded(file).then(function (image) { keep(image); wake(); }).catch(function () {});
        }

        /** The canvas begins with the picture that the server printed. It is in the cache. */
        function adopt() {
            const size = /\/w(\d+)\/|[?&]w=(\d+)|-(\d+)\.webp/.exec(printed.currentSrc) || [];
            scenes.ask(last, +(size[1] || size[2] || size[3] || 300));
        }

        function hurry() {
            if (late || gone) return;
            late = true;
            bring(raw.sheet[0], function (image) { sheet = image; });
            if (box.w && !mapped) sharp(now);
        }

        /* ---- Orders ---- */

        const by = {
            year: function (a, b) { return a.index - b.index; },
            color: function (a, b) { return hue(a) - hue(b) || a.index - b.index; },
            oscars: function (a, b) { return b.wins - a.wins || a.index - b.index; }
        };
        function hue(night) { return night.scene && night.scene.hue >= 0 ? night.scene.hue : 999; }

        function ranked(name) {
            const list = nights.slice().sort(by[name]).map(function (night) { return night.index; });
            const places = [];
            list.forEach(function (index, at) { places[index] = at; });
            return { list: list, places: places };
        }

        /** What stands under the strip: a year for each decade, the word for a part of the colors, or a number of Oscars. */
        function marks(name) {
            const found = [];
            sorted.forEach(function (index, at) {
                const night = nights[index], previous = at ? nights[sorted[at - 1]] : null;
                if (name === 'year' && night.sort % 10 === 0) found.push({ at: at, text: String(night.sort), short: '\u2019' + String(night.sort).slice(2) });
                if (name === 'oscars' && (!previous || previous.wins !== night.wins)) found.push({ at: at, text: String(night.wins) });
            });
            if (name === 'color') {
                found.push({ at: 0, text: 'Black and white' }, { at: sorted.findIndex(function (index) { return hue(nights[index]) >= COLOR; }), text: 'Color' });
            }
            return found;
        }

        let labels = [];
        (function () { const first = ranked('year'); place = first.places; sorted = first.list; labels = marks('year'); })();

        /* ---- The wall ---- */

        /** As many scenes in a row as make them the largest in this stage. */
        function hang() {
            let most = 0;
            const room = roomy();
            for (let across = 4; across <= 20; across++) {
                const down = Math.ceil(count / across);
                const scale = Math.min(room.w / (across * (CELL + GAP) - GAP), room.h / (down * (ROW + GAP) - GAP));
                if (scale > most) { most = scale; wall = { across: across, down: down }; }
            }
        }

        /** The part of the stage for the whole wall: below the heading. */
        function roomy() {
            const side = wide.matches ? 32 : 10, top = wide.matches ? 64 : 56;
            return { x: side, y: top, w: box.w - side * 2, h: box.h - top - (wide.matches ? 24 : 12) };
        }

        /** Where a scene hangs: its left upper corner. While the order changes, on the way between two places. */
        function spot(index) {
            const at = function (at) { return { x: (at % wall.across) * (CELL + GAP), y: Math.floor(at / wall.across) * (ROW + GAP) }; };
            const to = at(place[index]);
            if (!sort) return to;
            const from = at(sort.place[index]), t = sort.at(index);
            return { x: mix(from.x, to.x, t), y: mix(from.y, to.y, t) };
        }

        /** One scene fills the stage. The part that counts stays in the middle of a tall screen. */
        function rest(index) {
            const corner = spot(index), scene = nights[index].scene || { x: 0.5, y: 0.3 };
            const ratio = box.port.w / box.port.h;
            const w = Math.min(CELL, ROW * ratio), h = w / ratio;
            return { x: corner.x + clamp(scene.x * CELL, w / 2, CELL - w / 2), y: corner.y + (ROW - h) * scene.y + h / 2, w: w, port: box.port };
        }

        function whole() {
            const room = roomy(), w = wall.across * (CELL + GAP) - GAP, h = wall.down * (ROW + GAP) - GAP;
            return { x: w / 2, y: h / 2, w: Math.max(w, h * room.w / room.h), port: room };
        }

        function between(a, b, t) { return { x: mix(a.x, b.x, t), y: mix(a.y, b.y, t), w: mix(a.w, b.w, t), h: mix(a.h, b.h, t) }; }

        /* ---- Drawing the stage ---- */

        /** Draws a scene into a box, as sharp as it is here, cut to 16:9. */
        function hangs(context, index, x, y, w, h, dpr) {
            const scene = nights[index].scene;
            if (!scene) return;
            const found = scenes.best(index);
            const small = w * dpr <= raw.sheet[1] * 1.25;
            const entry = found[0];
            if ((small || !entry) && sheet && scene.cell >= 0) {
                context.drawImage(sheet, (scene.cell % raw.sheet[3]) * raw.sheet[1], Math.floor(scene.cell / raw.sheet[3]) * raw.sheet[2], raw.sheet[1], raw.sheet[2], x, y, w, h);
                return;
            }
            if (!entry) return;
            const tiny = sheet && scene.cell >= 0;
            const age = calm() || !(found[1] || tiny) ? 1 : clamp((performance.now() - entry.since) / 260, 0, 1);
            if (age < 1) {
                if (found[1]) paste(context, found[1].image, x, y, w, h);
                else context.drawImage(sheet, (scene.cell % raw.sheet[3]) * raw.sheet[1], Math.floor(scene.cell / raw.sheet[3]) * raw.sheet[2], raw.sheet[1], raw.sheet[2], x, y, w, h);
                context.globalAlpha = age;
                wake();
            }
            paste(context, entry.image, x, y, w, h);
            context.globalAlpha = 1;
        }

        function paste(context, image, x, y, w, h) {
            const iw = image.naturalWidth || image.width, ih = image.naturalHeight || image.height, ratio = CELL / ROW;
            const sw = Math.min(iw, ih * ratio), sh = Math.min(ih, iw / ratio);
            context.drawImage(image, (iw - sw) / 2, (ih - sh) / 2, sw, sh, x, y, w, h);
        }

        function paintStage() {
            const dpr = box.dpr, single = !flight && !mapped, sharpest = scenes.best(now)[0];
            // A scene that rests, with no change to come, is not drawn again when only the strip moves.
            const look = single && !slide && lifted < 0 && sharpest && performance.now() - sharpest.since > 300 ? [now, camera.x, camera.y, camera.w, box.w, box.h, dpr, sharpest.step].join(' ') : '';
            if (look && look === painted.stage) return;
            painted.stage = look;
            ink.setTransform(dpr, 0, 0, dpr, 0, 0);
            ink.fillStyle = ground;
            ink.fillRect(0, 0, box.w, box.h);
            if (slide) { paintSlide(); return; }
            const port = camera.port, scale = port.w / camera.w;
            const left = port.x + port.w / 2 - camera.x * scale, top = port.y + port.h / 2 - camera.y * scale;
            for (let k = 0; k < count; k++) {
                const index = sorted[k];
                if (single && index !== now) continue;
                if (index === lifted) continue;
                const corner = spot(index), x = left + corner.x * scale, y = top + corner.y * scale, w = CELL * scale, h = ROW * scale;
                if (x > box.w || y > box.h || x + w < 0 || y + h < 0) continue;
                if (!single && w * dpr > raw.sheet[1] * 1.25) scenes.ask(index, 300);
                hangs(ink, index, x, y, w, h, dpr);
            }
            if (lifted >= 0) {
                const corner = spot(lifted), t = out(lift), grow = 1 + ((wide.matches ? 2 : 2.7) - 1) * t, w = CELL * scale * grow, h = ROW * scale * grow;
                const over = hold ? hold.lift : 0; // Above the finger.
                const x = clamp(left + (corner.x + CELL / 2) * scale - w / 2, 6, box.w - w - 6), y = clamp(top + (corner.y + ROW / 2) * scale - h / 2 - over * t, 6, box.h - h - 6);
                if (w * dpr > raw.sheet[1]) scenes.ask(lifted, w * dpr > 340 ? 780 : 300);
                ink.fillStyle = ground;
                ink.fillRect(x - 3, y - 3, w + 6, h + 6);
                hangs(ink, lifted, x, y, w, h, dpr);
                box.lifted = { x: x, y: y, w: w, h: h };
            }
        }

        /** Two scenes side by side. Each one moves slower than its frame, as if it stood behind a window. */
        function paintSlide() {
            const w = box.port.w;
            [[slide.from, slide.x], [slide.to, slide.x + (slide.side > 0 ? w + 3 : -w - 3)]].forEach(function (one) {
                const index = one[0], x = one[1];
                if (index < 0 || x >= box.w || x <= -w) return;
                const target = rest(index), corner = spot(index), scale = box.port.w / (index === slide.from ? slide.w : target.w);
                ink.save();
                ink.beginPath();
                ink.rect(x, 0, w, box.h);
                ink.clip();
                hangs(ink, index, w / 2 - (target.x - corner.x) * scale + x * 0.55, box.port.h / 2 - (target.y - corner.y) * scale, CELL * scale, ROW * scale, box.dpr);
                ink.restore();
            });
        }

        /* ---- The strip ---- */

        /** The places of the cuts for one position of the lens: left edges and widths. */
        function lay(at) {
            const width = wide.matches ? 1.9 : 1.35, most = wide.matches ? clamp(box.w * 0.095, 100, 260) : 46;
            const widths = new Array(count);
            let sum = 0;
            for (let k = 0; k < count; k++) { widths[k] = Math.exp(-Math.pow((k - at) / width, 2)); sum += widths[k]; }
            const plain = (box.w - most * sum) / count, edges = new Array(count);
            let x = 0;
            for (let k = 0; k < count; k++) { widths[k] = plain + most * widths[k]; edges[k] = x; x += widths[k]; }
            return { edges: edges, widths: widths, most: plain + most, plain: plain };
        }

        /** The place under a point of the strip, when the lens stands under that point, too. */
        function under(x) {
            let low = -0.5, high = last + 0.5;
            for (let turn = 0; turn < 18; turn++) {
                const middle = (low + high) / 2, cuts = lay(clamp(middle, 0, last)), k = clamp(Math.round(middle), 0, last);
                if (cuts.edges[k] + cuts.widths[k] * (middle - k + 0.5) < x) low = middle; else high = middle;
            }
            return clamp((low + high) / 2, 0, last);
        }

        function paintStrip() {
            const look = sort ? '' : [lens, order, box.w, box.bar, box.dpr, !strips, !sheet, scenes.count()].join(' ');
            if (look && look === painted.strip) return;
            painted.strip = look;
            const dpr = box.dpr, high = box.high, cuts = lay(lens), old = sort ? lay(sort.lens) : null;
            pen.setTransform(dpr, 0, 0, dpr, 0, 0);
            pen.fillStyle = ground;
            pen.fillRect(0, 0, box.w, box.bar);
            for (let k = 0; k < count; k++) {
                const index = sorted[k], night = nights[index], scene = night.scene;
                let x = cuts.edges[k], w = cuts.widths[k], tall = order === 'oscars' ? night.wins / 11 : 1, t = 1;
                if (sort) {
                    t = sort.at(index);
                    const from = sort.place[index];
                    x = mix(old.edges[from], x, t);
                    w = mix(old.widths[from], w, t);
                    tall = mix(sort.order === 'oscars' ? night.wins / 11 : 1, tall, t);
                }
                if (!scene) continue;
                const h = high * (0.12 + 0.88 * tall), y = high - h;
                cut(index, scene, x, y, w + 0.5, h, dpr, cuts.most, (sort && t < 0.5 ? sort.order : order) === 'color');
            }
            const at = clamp(Math.round(lens), 0, last);
            if (!sort) {
                pen.fillStyle = gold;
                pen.fillRect(cuts.edges[at], high, cuts.widths[at], 3);
            }
            pen.fillStyle = '#b7c0cc';
            pen.font = '13px ' + (styles.getPropertyValue('--llv-text') || 'serif');
            pen.textBaseline = 'alphabetic';
            let free = 0;
            pen.globalAlpha = sort ? Math.abs(sort.t * 2 - 1) : 1;
            labels.forEach(function (mark) {
                const text = mark.short && !wide.matches ? mark.short : mark.text, size = pen.measureText(text).width;
                const colors = order === 'color', start = cuts.edges[mark.at] + (colors ? 0 : cuts.widths[mark.at] / 2 - size / 2);
                const x = clamp(colors ? Math.max(start, free) : start, 6, box.w - size - 6);
                if (x < free) return;
                pen.fillText(text, x, box.bar - 6);
                free = x + size + 9;
            });
            pen.globalAlpha = 1;
        }

        /** One cut. A narrow one comes from the file of the strip, a wide one shows more of its scene. */
        function cut(index, scene, x, y, w, h, dpr, most, tinted) {
            const slim = raw.strip[1] / raw.strip[2] * h * 1.15;
            if (!tinted && w <= slim && strips && scene.cell >= 0) {
                pen.drawImage(strips, scene.cell * raw.strip[1], 0, raw.strip[1], raw.strip[2] * Math.min(1, h / box.high * 1.0), x, y, w, h);
                return;
            }
            const part = clamp(w / h * (ROW / CELL), 0.004, 1); // The part of the width of the scene that this cut shows.
            const open = clamp((w - slim) / Math.max(1, most - slim), 0, 1);
            const middle = clamp(mix(tinted ? scene.tint : scene.face, scene.x, open * 0.6), part / 2, 1 - part / 2);
            const found = scenes.best(index), entry = found[found.length - 1];
            if (entry && w > slim) {
                const image = entry.image, iw = image.naturalWidth || image.width, ih = image.naturalHeight || image.height, sw = Math.min(iw, ih * CELL / ROW), left = (iw - sw) / 2;
                pen.drawImage(image, left + (middle - part / 2) * sw, 0, part * sw, ih, x, y, w, h);
            } else if (sheet && scene.cell >= 0) {
                const [, cw, ch, across] = raw.sheet;
                pen.drawImage(sheet, (scene.cell % across) * cw + (middle - part / 2) * cw, Math.floor(scene.cell / across) * ch, part * cw, ch, x, y, w, h);
            } else if (strips && scene.cell >= 0) {
                pen.drawImage(strips, scene.cell * raw.strip[1], 0, raw.strip[1], raw.strip[2], x, y, w, h);
            }
        }

        /* ---- Time ---- */

        function wake() {
            if (!raf && !gone && seen && box.w) raf = window.requestAnimationFrame(frame);
        }

        /** Both canvases again, whatever they showed. A phone can empty them while the page is out of sight. */
        function renew() {
            painted.stage = painted.strip = '';
            wake();
        }

        function frame(clock) {
            raf = 0;
            const past = Math.min(50, before ? clock - before : 16);
            let alive = false;
            if (flight) {
                const t = clamp((clock - flight.start) / flight.time, 0, 1), eased = flight.ease(t);
                camera = Object.assign(flight.way.at(eased), { port: between(flight.from.port, flight.to.port, eased) });
                if (flight.lens) lens = mix(flight.lens[0], flight.lens[1], eased);
                if (flight.during) flight.during(eased);
                alive = true;
                if (t >= 1) { const done = flight.done; camera = flight.to; flight = null; if (done) done(); }
            } else if (slide && slide.goal !== undefined) {
                const t = clamp((clock - slide.start) / slide.time, 0, 1), eased = slide.ease(t);
                slide.x = mix(slide.away, slide.goal, eased);
                if (slide.lens) lens = mix(slide.lens[0], slide.lens[1], eased);
                alive = true;
                if (t >= 1) { const done = slide.done; slide = null; done(); }
            } else if (drift && !mapped) {
                const t = clamp((clock - drift.start) / drift.time, 0, 1), goal = rest(now);
                camera = Object.assign({}, goal, { w: goal.w * (1 - 0.055 * (1 - Math.pow(1 - t, 2))) });
                if (t >= 1) drift = null; else alive = true;
            }
            if (sort) {
                sort.t = clamp((clock - sort.start) / sort.time, 0, 1);
                alive = true;
                if (sort.t >= 1) sort = null;
                if (!mapped && !flight && !slide) camera = Object.assign(rest(now), { w: camera.w });
            }
            if (mapped && lifted >= 0 && lift < 1) { lift = Math.min(1, lift + past / 170); alive = true; }
            if (!flight && !slide && Math.abs(aim - lens) > 0.002) {
                lens = calm() ? aim : aim + (lens - aim) * Math.exp(-past / 55);
                if (Math.abs(aim - lens) <= 0.002) lens = aim;
                alive = true;
            }
            // Until a canvas has something to show, the picture of the server stays.
            if (sheet || scenes.best(now).length) { paintStage(); film.classList.add('is-drawn'); }
            if (strips || sheet) { paintStrip(); strip.classList.add('is-drawn'); }
            if (label.classList.contains('is-on')) tag();
            if (plays && !flight && !slide && playAt && clock >= playAt) { playAt = 0; onward(); alive = true; }
            before = alive || (plays && playAt) ? clock : 0;
            if (alive || (plays && playAt)) wake();
        }

        /* ---- The year, as large as the screen ---- */

        const year = el('p', 'llv-reel__year');
        const rolls = [0, 1, 2, 3].map(function () {
            const window_ = el('span', 'llv-reel__digit'), roll = el('span', 'llv-reel__digits');
            for (let n = 0; n < 10; n++) roll.appendChild(el('i', '', n));
            window_.appendChild(roll);
            year.appendChild(window_);
            return roll;
        });
        const second = el('span', 'llv-reel__second');
        year.appendChild(second);
        year.setAttribute('aria-hidden', 'true');
        root.insertBefore(year, words);
        let big = false;

        function dial(index, slow) {
            const night = nights[index];
            year.style.setProperty('--roll', slow ? slow + 'ms' : '');
            String(night.sort).split('').forEach(function (digit, at) { rolls[at].style.transform = 'translateY(' + -digit + 'em)'; });
            second.textContent = night.year.slice(4);
        }

        /** The large year goes to its small place above the title, and back. */
        function settle(large) {
            big = large;
            const frame_ = root.getBoundingClientRect(), small = when.getBoundingClientRect();
            const late = stage.getBoundingClientRect().bottom - words.getBoundingClientRect().bottom; // The words end where the stage ends. Safari moves them there one layout later.
            const size = parseFloat(window.getComputedStyle(when).fontSize) / parseFloat(window.getComputedStyle(year).fontSize);
            if (large) { year.style.transform = ''; year.classList.add('is-large'); return; }
            year.classList.remove('is-large');
            when.style.minWidth = year.offsetWidth * size + 'px'; // The rolling digits are all as wide as the widest one.
            year.style.transform = 'translate(' + (small.left - frame_.left - year.offsetLeft) + 'px,' + (small.bottom + late - frame_.top - (year.offsetTop + year.offsetHeight)) + 'px) scale(' + size + ')';
        }

        /* ---- The words ---- */

        const label = el('p', 'llv-reel__label');
        const labelYear = el('b'), labelFilm = el('span');
        label.appendChild(labelYear);
        label.appendChild(labelFilm);
        label.setAttribute('aria-hidden', 'true');
        root.appendChild(label);

        function face(person) {
            const link = el('a', 'llv-reel__plate'), image = el('img');
            link.href = base + 'name/' + person[1] + '/';
            link.tabIndex = -1;
            link.setAttribute('aria-hidden', 'true');
            image.alt = '';
            image.width = 320;
            image.height = 480;
            image.decoding = 'async';
            image.src = person[2];
            if (!image.complete) {
                image.style.opacity = '0.01';
                image.addEventListener('load', function () { image.style.opacity = ''; if (!calm()) image.animate([{ opacity: 0.01 }, { opacity: 1 }], { duration: 220 }); });
            }
            image.addEventListener('error', function () { link.remove(); });
            link.appendChild(image);
            return link;
        }

        function cell(role, people) {
            const item = el('li', 'llv-reel__cell'), plates = el('span', 'llv-reel__plates'), names = el('span', 'llv-reel__names');
            people.forEach(function (person, at) {
                if (person[2]) plates.appendChild(face(person));
                if (at) names.appendChild(document.createTextNode(at === people.length - 1 ? ' and ' : ', '));
                const link = el('a');
                link.href = base + 'name/' + person[1] + '/';
                link.appendChild(el('span', '', person[0]));
                names.appendChild(link);
            });
            item.appendChild(plates);
            item.appendChild(names);
            item.appendChild(el('span', 'llv-reel__role', role));
            return item;
        }

        let told = last;

        /** Writes the words of a night. */
        function tell(index) {
            if (told === index) return;
            told = index;
            const night = nights[index];
            when.textContent = night.year.slice(0, 4);
            when.appendChild(el('span', 'llv-reel__second', night.year.slice(4))); // As small as in the rolling year, which stands over it.
            title.firstElementChild.textContent = night.film;
            title.href = base + 'title/' + night.id + '/';
            line.textContent = night.line;
            opens.forEach(function (link) { link.href = base + 'ceremony/' + night.number + '/'; });
            that.firstElementChild.textContent = night.year;
            that.lastElementChild.textContent = night.film;
            review.hidden = !night.review;
            if (night.review) review.href = night.review; else review.removeAttribute('href');
            const door = cast.lastElementChild;
            Atlas.clear(cast);
            night.cast.forEach(function (group) { cast.appendChild(cell(group[0], group[1])); });
            cast.appendChild(door);
        }

        /** The range is the strip for a keyboard and for a screen reader. */
        function count_(index) {
            const at = place[index] + 1;
            if (+range.value !== at) range.value = at;
            range.setAttribute('aria-valuetext', nights[index].year + ', ' + nights[index].film);
        }

        /** While time moves, the words rest and the year is large. */
        function hush(large) {
            root.classList.add('is-moving');
            if (large && !big) settle(true);
        }

        /** A year rests: its words, its faces and its large scene arrive. */
        function land(index, quick) {
            now = index;
            tell(index);
            count_(index);
            dial(index);
            root.classList.remove('is-moving');
            settle(false);
            sharp(index);
            keep();
            camera = rest(index);
            landed = performance.now();
            drift = calm() ? null : { start: landed, time: plays ? REST + 1400 : 7000 };
            if (!quick && !calm()) appear();
            if (plays) playAt = performance.now() + REST;
            wake();
        }

        function appear() {
            const parts = [when.nextElementSibling, title.parentNode, line, line.nextElementSibling].concat(wide.matches || open_ ? Array.from(cast.children) : []);
            parts.forEach(function (part, at) {
                part.animate([{ opacity: 0.01, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }], { duration: 420, delay: at ? 60 + at * 45 : 260, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)', fill: 'backwards' });
            });
        }

        /** How many pixels the scene of this year has across the stage. */
        function pixels(index) { return CELL * box.port.w / rest(index).w * Math.min(box.dpr, wide.matches ? 2 : 2.1); }

        /** The large scene of this year, then the small ones around it, for the next movement. */
        function sharp(index) {
            if (!late) return;
            scenes.ask(index, pixels(index));
            const at = place[index];
            [1, -1, 2, -2, 3].forEach(function (step) { const near = sorted[at + step]; if (near !== undefined) scenes.ask(near, Math.abs(step) === 1 ? 780 : 300); });
        }

        function keep() {
            try { window.sessionStorage.setItem(PLACE, order + ' ' + nights[now].number); } catch (e) { /* No storage: the next visit starts at the newest year. */ }
        }

        /* ---- Movements ---- */

        /** Straight to a scene, as in a film that somebody winds. */
        function cutTo(index) {
            if (index === now) return;
            now = index;
            flight = slide = drift = null;
            camera = rest(index);
            dial(index);
            count_(index);
            scenes.ask(index, 300);
            const at = place[index];
            [1, 2, -1, -2, 4, -4].forEach(function (step) { if (sorted[at + step] !== undefined) scenes.ask(sorted[at + step], 300); });
            if (open_) tell(index);
            wake();
        }

        function speak(index) { spoken.textContent = nights[index].year + ', ' + nights[index].film; }

        /** To the neighbor in the order: the next scene pushes this one away. */
        function step(side, slow) {
            const from = now, to = sorted[place[now] + side];
            if (to === undefined || flight) return false;
            finish();
            if (calm()) { now = -1; cutTo(to); aim = place[to]; land(to, true); return true; }
            hush(false);
            dial(to, slow);
            sharp(to);
            begin(from, to, side, 0);
            glide(-side * (box.port.w + 3), slow || 520, slow ? soft : out, to);
            return true;
        }

        function begin(from, to, side, x) {
            const w = slide ? slide.w : camera.w; // The scene keeps the size that it has now.
            drift = null;
            slide = { from: from, to: to === undefined ? -1 : to, side: side, x: x, w: w };
            wake();
        }

        function glide(goal, time_, ease, to) {
            Object.assign(slide, { away: slide.x, goal: goal, start: performance.now(), time: time_, ease: ease });
            if (to !== undefined) slide.lens = [lens, place[to]];
            const w = slide.w;
            slide.done = function () {
                if (to === undefined) { root.classList.remove('is-moving'); camera = Object.assign(rest(now), { w: w }); if (plays) playAt = performance.now() + REST; return; }
                lens = aim = place[to];
                land(to);
            };
            wake();
        }

        /** A movement that somebody interrupts ends at once. */
        function finish() {
            if (slide && slide.goal !== undefined) { const done = slide.done; slide = null; done(); }
        }

        /** Over the wall to a scene far away. */
        function fly(index, more_) {
            if (index === now && !mapped) return;
            finish();
            if (calm()) { mapped = false; root.classList.remove('is-wall'); now = -1; cutTo(index); aim = lens = place[index]; land(index, true); return; }
            const from = camera || rest(now), to = rest(index);
            const path = way(from, to, mapped ? 1.1 : 1.35);
            drift = null;
            hush(!open_);
            sharp(index);
            const time_ = clamp(path.length * 330, 900, 2400) * (more_ || 1);
            dial(index, time_ * 0.8);
            flight = { from: from, to: to, way: path, start: performance.now(), time: time_, ease: soft, lens: [lens, place[index]] };
            flight.done = function () { lens = aim = place[index]; land(index); };
            now = index;
            if (mapped) leave();
            wake();
        }

        function go(index) {
            label.classList.remove('is-on');
            const far = Math.abs(place[index] - place[now]);
            if (far === 1) step(place[index] > place[now] ? 1 : -1); else fly(index);
        }

        /* ---- All scenes at once ---- */

        function leave() {
            mapped = false;
            lifted = -1;
            label.classList.remove('is-on');
            root.classList.remove('is-wall');
            all.setAttribute('aria-pressed', 'false');
        }

        function enter() {
            if (mapped) return;
            pause();
            finish();
            shut();
            const from = camera, to = whole();
            mapped = true;
            drift = null;
            root.classList.add('is-wall');
            all.setAttribute('aria-pressed', 'true');
            const path = way(from, to, 1.1);
            if (calm()) { camera = to; wake(); return; }
            flight = { from: from, to: to, way: path, start: performance.now(), time: 1000, ease: soft, done: null };
            wake();
        }

        /** The scene on the wall under a point of the stage, or -1. */
        function hit(x, y) {
            const port = camera.port, scale = port.w / camera.w;
            const ux = (x - port.x - port.w / 2) / scale + camera.x, uy = (y - port.y - port.h / 2) / scale + camera.y;
            const across = Math.floor(ux / (CELL + GAP)), down = Math.floor(uy / (ROW + GAP));
            if (ux < 0 || uy < 0 || across >= wall.across) return -1;
            const index = sorted[down * wall.across + across];
            return index === undefined ? -1 : index;
        }

        function raise(index) {
            if (index === lifted) return;
            lifted = index;
            lift = 0;
            label.classList.toggle('is-on', index >= 0);
            if (index >= 0) { name(index); aim = place[index]; } else aim = place[now];
            wake();
        }

        function name(index) { labelYear.textContent = nights[index].year; labelFilm.textContent = nights[index].film; }

        /** The label stands above the cut under the mouse, or below the scene that a finger lifts. */
        function tag() {
            let x, y;
            if (mapped && lifted >= 0) {
                if (!box.lifted) return;
                x = box.lifted.x + box.lifted.w / 2;
                y = box.lifted.y > label.offsetHeight + 8 ? box.lifted.y - label.offsetHeight : box.lifted.y + box.lifted.h;
            } else {
                const cuts = lay(lens), at = clamp(Math.round(lens), 0, last);
                x = cuts.edges[at] + cuts.widths[at] / 2;
                y = time.offsetTop - label.offsetHeight - 6;
            }
            const room = window.getComputedStyle(label), from = parseFloat(room.marginLeft); // Its margins keep it off the edge, and off the camera of a phone that lies on its side.
            x = clamp(x - label.offsetWidth / 2, from, box.w - label.offsetWidth - parseFloat(room.marginRight)) - from;
            label.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px)';
        }

        /* ---- Orders ---- */

        function arrange(name_) {
            if (name_ === order) return;
            finish();
            const old = { order: order, place: place, lens: lens };
            const next = ranked(name_);
            order = name_;
            place = next.places;
            sorted = next.list;
            labels = marks(name_);
            lens = aim = place[now];
            orders.forEach(function (button) { button.setAttribute('aria-pressed', String(button.dataset.reelOrder === name_)); });
            count_(now);
            keep();
            if (!calm()) {
                sort = Object.assign(old, { start: performance.now(), time: 1300, t: 0 });
                // Each cut starts a little later than its neighbor, so they pass one another as a wave.
                sort.at = function (index) { return soft(clamp((this.t - old.place[index] / count * 0.35) / 0.65, 0, 1)); };
            }
            if (!mapped) camera = Object.assign(rest(now), { w: camera.w });
            if (plays) playAt = performance.now() + REST;
            wake();
        }

        /* ---- Play ---- */

        function onward() {
            const clock = performance.now(), since = scenes.since(now, pixels(now));
            const early = clock - landed < SLOW && (since === 0 || clock - since < SHARP); // On a slow line the scene of this year is not here yet, or only for a moment.
            if (Atlas.touched() || document.hidden || early) { playAt = clock + (early ? 200 : 900); wake(); return; }
            const at = place[now];
            if (at >= last) { fly(sorted[0]); return; }
            step(1, 900);
        }

        function play() {
            if (mapped) fly(now);
            plays = true;
            playing.textContent = 'Pause';
            playing.classList.add('is-playing');
            playAt = performance.now() + (flight ? REST : 500);
            wake();
        }

        function pause() {
            began = true;
            if (!plays) return;
            plays = false;
            playAt = 0;
            playing.textContent = 'Play';
            playing.classList.remove('is-playing');
        }

        /* ---- Who won that night ---- */

        function shut() {
            if (!open_) return;
            open_ = false;
            root.classList.remove('is-open');
            more.setAttribute('aria-expanded', 'false');
        }

        function unfold() {
            if (open_) { shut(); return; }
            pause();
            open_ = true;
            root.classList.add('is-open');
            more.setAttribute('aria-expanded', 'true');
            if (!calm()) appear();
            find('shut').focus({ preventScroll: true });
        }

        /* ---- Fingers, mouse and keys ---- */

        let hold = null;

        function point(event, node) {
            const place_ = node.getBoundingClientRect();
            return { x: event.clientX - place_.left, y: event.clientY - place_.top };
        }

        // The strip: a finger winds the film.
        strip.addEventListener('pointerdown', function (event) {
            if (event.button) return;
            pause();
            finish();
            const p = point(event, strip);
            hold = { on: 'strip', id: event.pointerId, x: p.x, y: p.y, start: performance.now(), moved: false, touch: event.pointerType !== 'mouse', trail: [] };
            strip.setPointerCapture(event.pointerId);
            aim = under(p.x);
            wake();
        }, on);
        strip.addEventListener('pointermove', function (event) {
            const p = point(event, strip);
            if (!hold || hold.on !== 'strip') {
                if (event.pointerType !== 'mouse' || flight || slide) return;
                aim = under(p.x);
                name(sorted[Math.round(aim)]);
                label.classList.add('is-on');
                wake();
                return;
            }
            if (!hold.moved && Math.abs(p.x - hold.x) < 4) return;
            if (!hold.moved) {
                hold.moved = true;
                label.classList.remove('is-on');
                if (mapped) { leave(); camera = rest(now); }
                hush(!open_);
            }
            aim = under(p.x);
            hold.trail.push([performance.now(), aim]);
            if (hold.trail.length > 6) hold.trail.shift();
            cutTo(sorted[Math.round(aim)]);
            wake();
        }, on);
        const release = function (event) {
            if (!hold || hold.on !== 'strip' || event.pointerId !== hold.id) return;
            const was = hold;
            hold = null;
            if (event.type === 'pointercancel' && !was.moved) { aim = place[now]; wake(); return; }
            if (!was.moved) {
                const index = sorted[Math.round(aim)];
                aim = place[index];
                if (index === now && !mapped) { wake(); return; }
                go(index);
                return;
            }
            // A quick finger lets go: the film runs on a little and stops at a year.
            const first = was.trail[0], end = was.trail[was.trail.length - 1];
            const speed = first && end && end[0] > first[0] && performance.now() - end[0] < 60 ? (end[1] - first[1]) / (end[0] - first[0]) : 0;
            const goal = clamp(Math.round(aim + clamp(speed * 170, -14, 14)), 0, last);
            const from = aim, distance = Math.abs(goal - from), start = performance.now(), time_ = calm() ? 0 : Math.min(620, 90 + distance * 70);
            const run = function () {
                if (gone || hold) return;
                const t = time_ ? clamp((performance.now() - start) / time_, 0, 1) : 1;
                aim = mix(from, goal, out(t));
                cutTo(sorted[Math.round(aim)]);
                if (t < 1) { window.requestAnimationFrame(run); return; }
                aim = goal;
                land(sorted[goal]);
            };
            run();
        };
        strip.addEventListener('pointerup', release, on);
        strip.addEventListener('pointercancel', release, on);
        strip.addEventListener('pointerleave', function () {
            if (hold) return;
            label.classList.remove('is-on');
            if (!flight && !slide) aim = lifted >= 0 ? place[lifted] : place[now];
            wake();
        }, on);

        // The stage: a finger pushes the scene away, and on the wall it lifts one.
        film.addEventListener('pointerdown', function (event) {
            if (event.button) return;
            pause();
            const p = point(event, film);
            if (mapped) {
                if (flight) return;
                hold = { on: 'wall', id: event.pointerId, lift: event.pointerType === 'mouse' ? 0 : 76 };
                film.setPointerCapture(event.pointerId);
                raise(hit(p.x, p.y));
                return;
            }
            if (flight) return;
            finish();
            hold = { on: 'stage', id: event.pointerId, x: event.clientX, y: event.clientY, start: performance.now(), moved: false };
        }, on);
        film.addEventListener('pointermove', function (event) {
            const p = point(event, film);
            if (mapped) {
                if (flight || (!hold && event.pointerType !== 'mouse')) return;
                raise(p.y > box.h || p.y < 0 ? -1 : hit(p.x, p.y));
                return;
            }
            if (!hold || hold.on !== 'stage') return;
            const dx = event.clientX - hold.x, dy = event.clientY - hold.y;
            if (!hold.moved) {
                if (Math.abs(dx) < 9 || Math.abs(dx) < Math.abs(dy)) return;
                hold.moved = true;
                film.setPointerCapture(event.pointerId);
                hush(false);
                sharp(now);
            }
            const side = dx < 0 ? 1 : -1, to = sorted[place[now] + side];
            begin(now, to, side, to === undefined ? dx * 0.25 : dx);
            lens = aim = clamp(place[now] - dx / box.port.w, 0, last);
        }, on);
        const drop = function (event) {
            if (!hold || hold.on === 'strip' || event.pointerId !== hold.id) return;
            const was = hold;
            hold = null;
            if (was.on === 'wall') {
                const index = lifted;
                if (event.type === 'pointercancel' || index < 0) { raise(-1); return; }
                fly(index);
                return;
            }
            const dx = event.clientX - was.x, quick = Math.abs(dx) / Math.max(1, performance.now() - was.start) > 0.45;
            if (!was.moved) {
                if (event.type === 'pointerup' && !wide.matches && performance.now() - was.start < 400) unfold();
                return;
            }
            const side = dx < 0 ? 1 : -1, to = sorted[place[now] + side];
            if (!slide) { land(now, true); return; }
            if (event.type === 'pointercancel' || to === undefined || (Math.abs(dx) < SWIPE && !quick) || Math.abs(dx) < 16) {
                aim = place[now];
                glide(0, 260, out);
                return;
            }
            dial(to);
            glide(-side * (box.port.w + 3), clamp(520 * (1 - Math.abs(dx) / box.port.w), 200, 420), out, to);
        };
        film.addEventListener('pointerup', drop, on);
        film.addEventListener('pointercancel', drop, on);
        film.addEventListener('pointerleave', function () { if (mapped && !hold) raise(-1); }, on);
        film.addEventListener('dragstart', function (event) { event.preventDefault(); }, on);
        // The finger that moves on the wall does not move the page.
        film.addEventListener('touchmove', function (event) { if (mapped) event.preventDefault(); }, { passive: false, signal: controller.signal });
        // The film answers when the finger goes up. The browser would then give the same tap to the winner or the button that came up below it.
        film.addEventListener('touchend', function (event) { if (event.cancelable) event.preventDefault(); }, { passive: false, signal: controller.signal });

        range.addEventListener('input', function () {
            pause();
            if (flight && flight.done) { const done = flight.done; flight = null; done(); }
            const index = sorted[+range.value - 1];
            if (mapped) { fly(index); return; }
            if (Math.abs(place[index] - place[now]) === 1) { step(place[index] > place[now] ? 1 : -1); return; }
            if (index !== now) fly(index);
        }, on);
        root.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            if (mapped) fly(now); else if (open_) { shut(); more.focus({ preventScroll: true }); }
        }, on);
        steps.forEach(function (button) {
            button.addEventListener('click', function () {
                pause();
                const side = +button.dataset.reelStep, goal = sorted[clamp(place[now] + side, 0, last)];
                if (step(side)) speak(goal);
            }, on);
        });
        more.addEventListener('click', unfold, on);
        find('shut').addEventListener('click', function () { shut(); more.focus({ preventScroll: true }); }, on);
        // On a phone that lies on its side, these buttons stand below the screen that shows the scene.
        all.addEventListener('click', function () { if (mapped) fly(now); else enter(); Atlas.bring(stage); }, on);
        orders.forEach(function (button) { button.addEventListener('click', function () { pause(); arrange(button.dataset.reelOrder); if (mapped) Atlas.bring(stage); }, on); });
        playing.addEventListener('click', function () { if (plays) { pause(); return; } play(); Atlas.bring(stage); }, on);

        /* ---- Sizes ---- */

        function measure() {
            const wide_ = root.clientWidth, port = view.getBoundingClientRect(), whole_ = stage.getBoundingClientRect(), bar = time.getBoundingClientRect();
            if (!wide_ || !whole_.height) return;
            const dpr = Math.min(window.devicePixelRatio || 1, 3), size = [wide_, whole_.height, port.height, bar.height, dpr].join(' ');
            if (size === box.size) return;
            box = { size: size, w: wide_, h: whole_.height, port: { x: 0, y: 0, w: wide_, h: port.height }, bar: bar.height, high: bar.height - LABELS, dpr: dpr };
            [[film, box.h], [strip, box.bar]].forEach(function (pair) {
                const w = Math.round(wide_ * dpr), h = Math.round(pair[1] * dpr);
                if (pair[0].width !== w || pair[0].height !== h) { pair[0].width = w; pair[0].height = h; }
            });
            hang();
            const moving = flight || slide, goal = slide && slide.goal ? slide.to : now;
            flight = slide = hold = null; // Their places are those of the old size, so a movement ends here.
            if (mapped) camera = whole(); else if (moving) land(goal, true); else camera = rest(now);
            settle(big);
            if (raf) window.cancelAnimationFrame(raf);
            raf = 0;
            frame(performance.now());
            if (!mapped) sharp(now);
        }

        const sizes = new ResizeObserver(measure);
        const beside = new ResizeObserver(function () { if (!big) settle(false); }); // The words moved: a second line, or the font of the site arrived.
        const sight = new IntersectionObserver(function (entries) {
            seen = entries[entries.length - 1].isIntersecting;
            if (seen) { before = 0; if (plays) playAt = performance.now() + 900; renew(); }
        });

        document.addEventListener('visibilitychange', function () { if (!document.hidden) renew(); }, on);
        window.addEventListener('pageshow', renew, on);

        /* ---- Start ---- */

        function start() {
            [tools].concat(steps).forEach(function (node) { node.hidden = false; });
            root.classList.add('is-live');
            dial(now);
            let kept = '';
            try { kept = window.sessionStorage.getItem(PLACE) || ''; } catch (e) { /* As a first visit. */ }
            const [order_, number] = kept.split(' ');
            const index = nights.findIndex(function (night) { return night.number === +number; });
            if (by[order_] && order_ !== 'year') {
                const next = ranked(order_);
                order = order_; place = next.places; sorted = next.list; labels = marks(order_);
                orders.forEach(function (button) { button.setAttribute('aria-pressed', String(button.dataset.reelOrder === order_)); });
            }
            if (index >= 0) { now = index; began = true; tell(now); dial(now); }
            count_(now);
            lens = aim = place[now];
            year.style.transition = 'none'; // It starts at its small place. Only a journey makes it large.
            measure();
            window.requestAnimationFrame(function () { window.requestAnimationFrame(function () { year.style.transition = ''; }); });
            sizes.observe(root);
            beside.observe(words);
            sight.observe(root);
            bring(raw.strip[0], function (image) { strips = image; });
            if (now !== last || !printed) hurry();
            else if (printed.complete) adopt();
            else printed.addEventListener('load', adopt, on);
            Atlas.complete(hurry);
            if (document.fonts) document.fonts.ready.then(function () { if (!gone) { settle(big); renew(); } });
            if (!calm() && !began) window.setTimeout(function begin() {
                if (began || gone || Atlas.touched() || !seen || document.hidden || window.scrollY > 40 || mapped || open_ || hold) return;
                if (!sheet) { window.setTimeout(begin, 600); return; } // Nobody flies over a dark wall.
                began = true;
                plays = true;
                playing.textContent = 'Pause';
                playing.classList.add('is-playing');
                fly(sorted[0], 1.35);
            }, WAIT);
        }

        ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach(function (name_) { root.addEventListener(name_, function (event) { hurry(); if (!playing.contains(event.target)) { began = true; } }, { passive: true, signal: controller.signal }); });
        start();

        return function () {
            gone = true;
            controller.abort();
            sizes.disconnect();
            beside.disconnect();
            sight.disconnect();
            if (raf) window.cancelAnimationFrame(raf);
            year.remove();
            label.remove();
            root.classList.remove('is-live', 'is-moving', 'is-open', 'is-wall');
            [film, strip].forEach(function (canvas) { canvas.classList.remove('is-drawn'); });
        };
    }

    Atlas.register('ledger-ceremonies', '[data-ledger-reel]', create);
})();
