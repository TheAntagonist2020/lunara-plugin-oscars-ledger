/*
 * The page of one race: the stage with one year, the row of all winners, and the wall of scenes.
 *
 * Every year stands once in the record of its decade (includes/class-aat-category-page.php).
 * The stage shows a copy of it. Before an Oscar night the newest year has no winner. Then each
 * nominee has a place of their own in the row, and a turn in front with a scene of their film.
 * A visitor moves through the years in three ways:
 *  - a finger moves the row of winners, and the year, the winner and the scene follow it at once;
 *  - a tap or an arrow asks for one year: its nominees stand side by side, then the winner comes
 *    forward and the light goes on in the scene;
 *  - by itself the stage goes a few years back, one scene after the other, and it stops at the
 *    first use. Play goes on to the first year.
 * A tap on the scene, or on one of the wall, opens the same stage on the whole screen. The
 * movement is transform and opacity only.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas || window.LunaraLedgerCategory) return;

    const el = Atlas.el;
    const SCENE_MS = 3400;    // One winner, while the years play.
    const FIRST_MS = 4200;    // The newest winner, before the first change.
    const BRIEF_MS = 1100;    // The nominees, when the visitor asked for a year.
    const BY_ITSELF = 7;      // So many years play without a tap.
    const TRAVEL_MS = 780;
    const LEAVE_MS = 260;
    const FADE_MS = 900;      // One scene gives way to the next.
    const LOAD_MS = 1600;     // The time that the pictures of the next year have, before the stage looks again.
    const ASK_MS = 420;       // The longest wait for them, when the visitor asked for a year.
    const REST_MS = 150;      // The row stands still for so long: then the whole year appears.
    const DECODE_MS = 120;    // A scene that has loaded can still need a moment to stand there. The old scene does not wait longer.
    const FACES_AHEAD = [600, 2400]; // So many pixels of the row load before they are in view: at first, and when a hand is on it.
    const EASE = 'cubic-bezier(.22, .78, .2, 1)';
    const SWIPE_PX = 44;
    const later = window.setTimeout.bind(window);

    /* ---- Pictures ----------------------------------------------------- */

    const density = function () { return Math.min(window.devicePixelRatio || 1, 2); };

    /** A portrait or a poster stands in the place of this scene. */
    const upright = function (link) { return link.parentNode.classList.contains('is-upright'); };

    function decoded(img) { return img.decode ? img.decode().catch(function () {}) : Promise.resolve(); }

    /** The places of the small pictures, for a phone, where many of them stand like cards behind each other. */
    function places_of(list) {
        if (!list) return;
        const tiles = list.querySelectorAll('.llv-year__tile:not(.is-plain)');
        list.style.setProperty('--others', tiles.length);
        tiles.forEach(function (tile, index) { tile.style.setProperty('--at', index); });
    }

    /** A picture that does not arrive leaves no empty frame. The words beside it stand alone. */
    function lose(img) {
        const front = img.closest('.llv-year__front'), tile = img.closest('.llv-year__tile'), scene = img.closest('.llv-scene'), light = img.closest('.llv-light');
        ((front && tile) || img.closest('.llv-year__picture') || img.closest('.llv-plate') || img).remove();
        if (front && !front.children.length) front.remove();
        if (tile) { // The name stands alone, as for a nominee who never had a picture.
            tile.classList.add('is-plain');
            places_of(tile.closest('.llv-year__others'));
        }
        if (scene) scene.classList.add('is-plain');
        if (light) light.classList.remove('has-face');
    }

    /**
     * Gives the pictures of a year their addresses. Until then nothing of it loads. No frame stands empty: a smaller
     * picture that is here already stands in it, or the frame comes with its picture.
     */
    function dress(images, address, width, small) {
        images.forEach(function (img) {
            const plate = img.closest('.llv-plate'), here = small && small(img);
            img.addEventListener('error', function () { lose(img); }, { once: true });
            img.src = address.face(img.dataset.llvPicture, width(img));
            if (here) plate.style.background = 'center / cover url("' + here + '")';
            if (here || img.complete) return;
            plate.classList.add('is-coming');
            img.addEventListener('load', function () { plate.classList.remove('is-coming'); }, { once: true });
        });
    }
    const undressed = function (part, where) { return part.querySelectorAll((where || '') + ' img[data-llv-picture]:not([src])'); };

    /* ---- The stage ---------------------------------------------------- */

    /** `years` are the places of the row, and the first `turns` of them are nominees before the night. `left` is what the visitor left here before the way back, or an empty object. */
    function stage(root, years, turns, left) {
        const scene = root.querySelector('[data-llv-scene]');
        const frame = scene && scene.closest('.llv-stage__frame');
        const screen = root.querySelector('[data-llv-screen]');
        const way = root.querySelector('[data-llv-way]');
        const row = root.querySelector('[data-llv-reel]');
        const player = root.querySelector('[data-llv-player]');
        const play = root.querySelector('[data-llv-play]');
        const spoken = root.querySelector('[data-llv-spoken]');
        const data = root.querySelector('[data-llv-pictures]');
        if (!scene || !screen || !data || !years.length || !scene.animate) return null;

        const address = Atlas.addresses(JSON.parse(data.textContent));
        const steps = row ? Array.from(row.querySelectorAll('[data-llv-go]')) : [];
        const last = years.length - 1;
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const waiting = new Map(); // Index => a year whose pictures load.
        const listeners = [];
        let at = 0, want = 0, playing = false, started = false, inView = false, limit = 0, again = false;
        let timer = 0, ticket = 0, shot = 0, watch = null, swiped = false;
        let more = null; // Leads to the whole year in the record.
        let large = null, widen = null; // The scene as a button, and what it does: it opens the whole screen.

        const year = function () { return scene.querySelector('.llv-year'); };
        const tiles = function () { return Array.from(scene.querySelectorAll('.llv-year__tile[data-llv-tile]')); };
        const picture = function (tile) { return tile.querySelector('.llv-year__picture'); };
        const front = function (part) { return Boolean(part.closest('.llv-year__front')); };
        const nominees = function (part) { return part.querySelectorAll('[data-llv-tile]:not(.is-more)').length; }; // Two people can share one nomination.
        const said = function (index) { return steps[index] ? steps[index].title : ''; };

        /* ---- One year --------------------------------------------------- */

        /** How wide a picture of the stage is, in pixels of the screen. */
        function width(img) {
            const tall = parseFloat(window.getComputedStyle(probe()).height) || 340;
            if (front(img) && img.closest('.is-bare')) return Math.max(tall * 2 / 3, widest()); // It stands in the place of the scene.
            return (front(img) ? tall * 2 / 3 : tall * .55 * 2 / 3) * density();
        }
        const widest = function () { return screen.offsetHeight * 2 / 3 * density(); };
        let ruler = null;
        function probe() {
            if (!ruler) {
                ruler = el('i');
                ruler.setAttribute('aria-hidden', 'true');
                ruler.style.cssText = 'position:absolute;width:0;height:var(--tall);visibility:hidden';
                root.appendChild(ruler);
            }
            return ruler;
        }

        /** A phone has no room for a name below each small picture. There one line names them all. */
        function also(part) {
            const names = Array.from(part.querySelectorAll('.llv-year__others .llv-year__name'));
            const list = part.querySelector('.llv-year__others');
            if (!names.length || part.querySelector('.llv-year__also')) return; // The first year has it from the start.
            const line = el('p', 'llv-year__also', list.getAttribute('aria-label') + ': ');
            names.forEach(function (name, index) {
                if (index) line.append(index === names.length - 1 ? ' and ' : ', ');
                Array.from(name.childNodes).forEach(function (node) { line.append(node.cloneNode(true)); });
            });
            list.after(line);
        }

        /** "14 awards" leads to all of them in the record. */
        function whole(part, index) {
            const count = part.querySelector('[data-llv-all]');
            if (!count || !years[index].id) return;
            const link = el('a', '', count.textContent);
            link.href = '#' + years[index].id;
            count.replaceChildren(link);
        }

        function set(part, index) {
            also(part);
            places_of(part.querySelector('.llv-year__others'));
            whole(part, index);
            return part;
        }

        function copy(index) {
            const part = document.importNode(years[index], true);
            part.removeAttribute('id');
            return set(part, index);
        }

        function image(name, url) {
            const img = el('img', name);
            img.alt = '';
            img.src = url;
            return img;
        }

        /**
         * What a year without a scene has on the screen: its poster, whole and on its own colors. Where that picture stands
         * in front already, only the colors do. With the address of a `near` picture nothing has to load.
         */
        function poster(index, near) {
            const year = years[index], id = year.dataset.llvPoster, part = el('span', 'llv-stage__poster');
            part.appendChild(image('llv-stage__ground', near || address.face(id, 200)));
            if (!near && !year.classList.contains('is-bare')) part.appendChild(image('llv-stage__whole', address.face(id, widest())));
            return part;
        }

        /** What stands behind the words of a year. */
        function backdrop(index) {
            const film = years[index].dataset.llvStill;
            if (film) return held(image('llv-stage__still', address.scene(film, Math.max(screen.offsetWidth, screen.offsetHeight * 16 / 9) * density())), index);
            return years[index].dataset.llvPoster ? poster(index) : null;
        }
        const files = function (still) { return !still ? [] : still.tagName === 'IMG' ? [still] : Array.from(still.querySelectorAll('img')); };

        /** The stage of a computer is narrower than a scene. So the scene gets the place where its faces stay in the picture. */
        const held = function (part, index) {
            part.style.setProperty('--from', address.from(years[index].dataset.llvStill));
            return part;
        };

        /** The row shows the winner of a year already: the same picture, cut to another size. */
        const small = function (index) {
            const near = beside(index);
            const file = function (url) { return url.split('?')[0]; };
            return function (img) { return near && file(near.src) === file(address.face(img.dataset.llvPicture, 200)) ? near.currentSrc : ''; };
        };
        const beside = function (index) {
            const near = steps[index] && steps[index].querySelector('img');
            return near && near.complete && near.naturalWidth ? near : null;
        };

        /** A copy of a year with all of its pictures on their way. */
        function prepare(index) {
            if (!waiting.has(index)) {
                const part = copy(index);
                dress(undressed(part), address, width, small(index));
                const still = backdrop(index);
                const loads = Array.from(part.querySelectorAll('img[src]')).concat(files(still)).map(decoded);
                waiting.set(index, { part: part, still: still, loads: Promise.all(loads) });
            }
            return waiting.get(index);
        }

        function take(index) {
            const ready = prepare(index);
            waiting.delete(index);
            return ready;
        }

        /** Resolves when the pictures of a year can stand on the screen at once, or after a short wait. */
        function ready(index, longest) {
            return Promise.race([prepare(index).loads, new Promise(function (resolve) { later(resolve, longest); })]);
        }

        /** A picture of this year is still on its way. */
        function loading(index) {
            const next = prepare(index);
            return Array.from(next.part.querySelectorAll('img[src]')).concat(files(next.still)).some(function (img) { return !img.complete; });
        }

        /* ---- The scene behind it ---------------------------------------- */

        /** The scene of a year as a camera sees it that is out of focus. It is in the page already. Without a scene the picture of the row has the colors. */
        function tint(index) {
            const near = years[index].dataset.llvPoster && beside(index);
            if (near) return poster(index, near.currentSrc);
            const colors = address.soft(years[index].dataset.llvStill), canvas = colors && Atlas.enlarge(colors);
            if (canvas) held(canvas, index).className = 'llv-stage__still';
            return canvas;
        }

        /** Puts the scene of a year on the screen. While its file is on its way it stands there out of focus, because the old scene is from another film. */
        function light(index, still, time) {
            const mine = ++shot;
            const put = function (part) {
                const before = Array.from(screen.children);
                const clear = function () { before.forEach(function (old) { old.remove(); }); };
                screen.appendChild(part);
                if (time) part.animate([{ opacity: 0.01 }, { opacity: 1 }], { duration: time, easing: 'ease-out' }).finished.then(clear, clear); else clear();
            };
            const empty = function () {
                Array.from(screen.children).forEach(function (old) {
                    if (!time) { old.remove(); return; }
                    const gone = function () { old.remove(); };
                    old.animate([{ opacity: 1 }, { opacity: 0 }], { duration: time, fill: 'forwards' }).finished.then(gone, gone);
                });
            };
            if (!still) { empty(); return; }
            still.classList.toggle('is-live', time > 0 && !Atlas.reducedMotion());
            const all = files(still);
            const soft = function () { const colors = tint(index); if (colors) put(colors); else empty(); };
            let late = 0;
            if (all.every(function (img) { return img.complete; })) late = later(function () { if (mine === shot) soft(); }, DECODE_MS); else soft();
            Promise.all(all.map(decoded)).then(function () {
                window.clearTimeout(late);
                if (mine !== shot || controller.signal.aborted) return;
                if (all.some(function (img) { return img.complete && !img.naturalWidth; })) empty(); else put(still); // One that does not arrive leaves nothing behind.
            });
        }

        const dark = function (is) { screen.classList.toggle('is-dark', is); };

        /* ---- Moving ----------------------------------------------------- */

        function places() {
            const seen = new Map();
            tiles().forEach(function (tile) {
                const box = picture(tile);
                if (box) seen.set(tile.dataset.llvTile, { tile: tile, rect: box.getBoundingClientRect(), front: front(tile) });
            });
            const number = scene.querySelector('.llv-year__digits');
            if (number) seen.set('year', { tile: number, rect: number.getBoundingClientRect() });
            return seen;
        }

        /** Every picture travels from its old place to its new one. A new one arrives from the side where its year stands in the row. */
        function travel(before, side) {
            const all = tiles();
            let fresh = 0;
            all.forEach(function (tile) {
                const box = picture(tile);
                if (!box) return;
                const now = box.getBoundingClientRect();
                const old = before.get(tile.dataset.llvTile);
                if (!now.width) return;
                if (old && old.rect.width) {
                    tile.style.zIndex = front(tile) ? 3 : 2;
                    box.animate([
                        { transform: 'translate(' + (old.rect.left - now.left) + 'px,' + (old.rect.top - now.top) + 'px) scale(' + old.rect.width / now.width + ')' },
                        { transform: 'none' }
                    ], { duration: TRAVEL_MS, easing: EASE }).finished.then(function () { tile.style.zIndex = ''; }, function () {});
                } else {
                    const from = side ? 'translateX(' + side * (front(tile) ? 60 : 26) + 'px)' : 'translateY(28px) scale(.96)';
                    box.animate([{ opacity: 0.01, transform: from }, { opacity: 1, transform: 'none' }],
                        { duration: TRAVEL_MS * .8, delay: Math.min(45, 280 / all.length) * fresh++, easing: EASE, fill: 'backwards' });
                }
            });
            const number = scene.querySelector('.llv-year__digits');
            const old = before.get('year');
            if (number && old && old.rect.width) {
                const now = number.getBoundingClientRect();
                const same = old.tile.textContent === number.textContent;
                number.animate([{ opacity: same ? 1 : 0.01, transform: same ? 'translate(' + (old.rect.left - now.left) + 'px,' + (old.rect.top - now.top) + 'px)' : 'translateX(' + side * 40 + 'px)' }, { opacity: 1, transform: 'none' }],
                    { duration: TRAVEL_MS * (same ? 1 : .7), easing: EASE });
            }
        }

        /** The words of 2 years are not equally high. So the row of winners glides to its new height. */
        function glide(top) {
            const by = way && !Atlas.reducedMotion() ? top - way.getBoundingClientRect().top : 0;
            if (Math.abs(by) > 1) way.animate([{ transform: 'translateY(' + by + 'px)' }, { transform: 'none' }], { duration: 360, easing: EASE });
        }
        const height = function () { return way ? way.getBoundingClientRect().top : 0; };

        /** What is not in the next year goes out where it stands. */
        function leave(before, staying, side) {
            const frame = scene.getBoundingClientRect();
            const out = function (part, rect, way) {
                const ghost = el('span', 'llv-stage__ghost');
                ghost.setAttribute('aria-hidden', 'true');
                ghost.style.cssText = 'left:' + (rect.left - frame.left) + 'px;top:' + (rect.top - frame.top) + 'px;width:' + rect.width + 'px;height:' + rect.height + 'px';
                ghost.appendChild(part);
                scene.appendChild(ghost);
                const gone = function () { ghost.remove(); };
                ghost.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: way }], { duration: LEAVE_MS, easing: 'ease-in', fill: 'forwards' }).finished.then(gone, gone);
            };
            before.forEach(function (old, key) {
                if (key === 'year' || staying.has(key) || !old.rect.width) return;
                out(old.tile.querySelector('.llv-plate'), old.rect, side ? 'translateX(' + -side * (old.front ? 44 : 20) + 'px)' : 'scale(.94)');
            });
        }

        /** The nominees side by side, as large as the stage allows. */
        function lineUp(part) {
            const count = nominees(part);
            part.style.paddingInline = part.style.bottom = '';
            if (!count) return;
            // On a phone the row of winners can stand over the lower end of the stage.
            const over = way ? part.getBoundingClientRect().bottom - way.getBoundingClientRect().top - 4 : 0;
            if (over > 0) part.style.bottom = over + 'px';
            const box = part.getBoundingClientRect();
            const head = part.querySelector('.llv-year__number').offsetHeight;
            const gap = box.width < 700 ? 8 : 18;
            const wordy = function (columns) { const rows = Math.ceil(count / columns); return rows === 1 || (rows === 2 && columns < 5); };
            const fit = function (named) {
                let best = 0, across = 1;
                for (let columns = 1; columns <= count; columns++) {
                    const rows = Math.ceil(count / columns);
                    const words = named && wordy(columns) ? rows === 1 ? 62 : 46 : 0;
                    const size = Math.min((box.width - (columns - 1) * gap) / columns, ((box.height - head - gap - (rows - 1) * gap) / rows - words) * 2 / 3);
                    if (size > best) { best = size; across = columns; }
                }
                return { size: Math.floor(Math.min(best, box.height * .5)), across: across };
            };
            let line = fit(true);
            const named = line.size > 88 && wordy(line.across); // Small pictures stand without names, and take the place of the names.
            if (!named) line = fit(false);
            const best = line.size, across = line.across;
            // The edges leave room for exactly this number in a line, or the last one would go to a line of its own.
            part.style.paddingInline = Math.max(0, Math.floor((box.width - across * best - (across - 1) * gap) / 2) - 1) + 'px';
            part.style.setProperty('--open', best + 'px');
            part.style.setProperty('--between', gap + 'px');
            part.classList.toggle('is-named', named);
            call(part, named);
        }

        /** Side by side the winner has a name below the picture, as the others have. Without it the line tells who won before the light goes on. */
        function call(part, side) {
            part.querySelectorAll('.llv-year__called').forEach(function (words) { words.remove(); });
            if (!side) return;
            part.querySelectorAll('[data-llv-name]').forEach(function (tile) {
                [tile.dataset.llvName, tile.dataset.llvFor].filter(Boolean).forEach(function (words, index) {
                    tile.appendChild(el('p', 'llv-year__called ' + (index ? 'llv-year__film' : 'llv-year__name'))).textContent = words;
                });
            });
        }

        /**
         * Puts a year on the stage. `how` is 'cast' (its nominees first, in the dark), 'flow' (the
         * winner at once, one scene gives way to the next) or 'cut' (no movement).
         */
        function show(index, how) {
            const moves = how !== 'cut' && !Atlas.reducedMotion();
            const before = places(), top = height(), tall = scene.offsetHeight;
            const held = scene.contains(document.activeElement); // The keyboard keeps its place on the stage.
            const side = index === at ? 0 : index > at ? 1 : -1; // Older years come from the right, as in the row.
            const next = take(index);
            scene.querySelectorAll('.llv-stage__ghost').forEach(function (ghost) { ghost.remove(); });
            const staying = new Set(Array.from(next.part.querySelectorAll('[data-llv-tile]')).map(function (tile) { return tile.dataset.llvTile; }));
            const old = year();
            if (moves) leave(before, staying, how === 'flow' ? side : 0);
            scene.classList.remove('is-quick');
            scene.style.height = '';
            scene.classList.toggle('is-moving', moves);
            const open = how === 'cast';
            next.part.classList.toggle('is-open', open);
            // The nominees stand side by side in the height that the stage has now.
            scene.style.minHeight = open ? tall + 'px' : '';
            if (old) old.remove();
            scene.insertBefore(next.part, scene.firstChild);
            at = want = index;
            if (open) {
                dark(true);
                lineUp(next.part);
                next.part.still = next.still;
            } else {
                dark(false);
                light(index, next.still, moves ? FADE_MS : 0);
            }
            if (moves) { travel(before, how === 'flow' ? side : 0); glide(top); }
            mark(!moves);
            links();
            if (held) scene.querySelector('.llv-year__number a').focus({ preventScroll: true });
            if (!open) settled();
        }

        /** The winner stands. The next year loads while the visitor looks. */
        function settled() {
            if (started && last) prepare(following());
            listeners.forEach(function (listener) { listener(at); });
        }

        /** The winner comes forward, and the light goes on. */
        function reveal() {
            const part = year();
            if (!part.classList.contains('is-open')) return;
            const before = places(), top = height();
            scene.style.minHeight = '';
            part.classList.remove('is-open', 'is-named');
            call(part, false);
            part.style.paddingInline = part.style.bottom = '';
            dark(false);
            Array.from(screen.children).forEach(function (old) { old.remove(); });
            light(at, part.still || null, Atlas.reducedMotion() ? 0 : FADE_MS);
            if (!Atlas.reducedMotion()) {
                travel(before, 0);
                glide(top);
                part.querySelectorAll('.llv-year__others :is(.llv-year__name, .llv-year__film)').forEach(function (words) { words.animate([{ opacity: 0.01 }, { opacity: 1 }], { duration: 420, delay: 460, fill: 'backwards' }); });
            }
            settled();
        }

        /** The small picture of the year that stands on the stage, or that the visitor asked for a moment ago. */
        function mark(atOnce, still) {
            steps.forEach(function (step, index) {
                if (index === want) step.setAttribute('aria-current', 'true');
                else if (step.hasAttribute('aria-current')) step.removeAttribute('aria-current');
                step.tabIndex = index === want ? 0 : -1; // The Tab key stops once in the row, and the arrow keys go through it.
            });
            if (row && !still) follow(atOnce);
        }

        /** Names are links only while the stage rests, because Safari on an iPhone gives up a tap when a link comes into view during that tap. */
        function links() {
            scene.querySelectorAll(playing ? 'a[href]' : 'a[data-llv-href]').forEach(function (link) {
                if (playing) {
                    link.dataset.llvHref = link.getAttribute('href');
                    link.removeAttribute('href');
                } else {
                    link.setAttribute('href', link.dataset.llvHref);
                    delete link.dataset.llvHref;
                }
            });
            scene.classList.toggle('is-playing', playing);
        }

        /* ---- The row of all winners -------------------------------------- */

        /*
         * The row has no empty end: the newest year stands at its left end and the first one at its
         * right end. So the place of the marked picture goes from left to right with the years, and
         * the place of the row alone says which year it means.
         */
        let goal = null; // Where the row goes by itself. As long as it comes closer, its movement asks for no year.
        let gap = 0;
        let resting = 0;
        const room = function () { return row.scrollWidth - row.clientWidth; };
        const slides = function () { return room() > last * 6; };

        function follow(atOnce) {
            if (!slides()) {
                const now = steps[want].parentNode;
                if (room() > 0) row.scrollTo({ left: now.offsetLeft - (row.clientWidth - now.offsetWidth) / 2, behavior: 'instant' });
                return;
            }
            const smooth = !atOnce && !Atlas.reducedMotion();
            goal = room() * want / last;
            gap = Infinity;
            row.scrollTo({ left: goal, behavior: smooth ? 'smooth' : 'instant' });
        }

        /** The year follows the finger: the words, the winner from the row, and the scene out of focus. None of them needs a file. */
        function glance(index) {
            const old = year(), quick = scene.classList.contains('is-quick');
            const stands = index === at && !quick && !old.classList.contains('is-open'); // The finger did not come to another year yet.
            window.clearTimeout(resting);
            if (!stands) resting = later(settle, REST_MS);
            if (index === want && (stands ? !playing : quick)) return;
            stop();
            want = index;
            ticket++;
            mark(true, true);
            if (stands) return;
            scene.querySelectorAll('.llv-stage__ghost').forEach(function (ghost) { ghost.remove(); });
            // The row must not move away from the finger, so the stage keeps its height until the finger rests.
            if (!quick) scene.style.height = scene.offsetHeight + 'px';
            scene.classList.remove('is-moving');
            scene.classList.add('is-quick');
            const part = copy(index), colors = tint(index);
            dress(undressed(part, '.llv-year__front'), address, function () { return 200; }, small(index));
            old.replaceWith(part);
            at = index;
            shot++; // A scene that is still on its way comes too late.
            dark(!colors);
            screen.replaceChildren.apply(screen, colors ? [colors] : []);
        }

        /** The row stands still: the whole year appears, and the scene becomes sharp. */
        function settle() {
            const index = want;
            const mine = ++ticket;
            ready(index, LOAD_MS).then(function () {
                if (mine !== ticket) return;
                const part = year();
                const next = take(index);
                const top = height();
                scene.classList.remove('is-quick');
                scene.style.height = '';
                part.replaceWith(next.part);
                glide(top);
                dark(false);
                light(index, next.still, Atlas.reducedMotion() ? 0 : 320);
                if (!Atlas.reducedMotion()) {
                    Array.from(next.part.querySelectorAll('.llv-year__others .llv-year__tile')).forEach(function (tile, place) {
                        tile.animate([{ opacity: 0.01, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }], { duration: 420, delay: 40 * place, easing: EASE, fill: 'backwards' });
                    });
                }
                started = true;
                spoken.textContent = said(index);
                note(index);
                settled();
            });
        }

        /** The pictures of the row load before they come into view. A browser alone waits until each of them is there. */
        let faces = null, far = 0;
        function ahead(pixels) {
            if (pixels <= far || controller.signal.aborted) return;
            far = pixels;
            if (faces) faces.disconnect();
            faces = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) { if (entry.isIntersecting) { faces.unobserve(entry.target); entry.target.loading = 'eager'; } });
            }, { root: row, rootMargin: '0px ' + pixels + 'px' });
            row.querySelectorAll('img[loading="lazy"]').forEach(function (img) { faces.observe(img); });
        }

        function moved() {
            if (!slides()) return;
            if (goal !== null) {
                const far = Math.abs(row.scrollLeft - goal);
                if (far < gap + 8) { gap = Math.min(gap, far); return; }
                goal = null;
            }
            glance(Math.round(Math.min(1, Math.max(0, row.scrollLeft / room())) * last));
        }

        /* ---- Playing ----------------------------------------------------- */

        const following = function () { return at === last ? 0 : at + 1; };
        const waits = function () { return document.hidden || !inView || Atlas.touched(); };

        function next() {
            window.clearTimeout(timer);
            if (!playing) return;
            if (waits()) { timer = later(next, 400); return; }
            if (limit === 0 || (at === last && !again)) { stop(); return; }
            const mine = ++ticket;
            const index = following();
            ready(index, LOAD_MS).then(function () {
                if (mine !== ticket || !playing) return;
                // On a slow connection the winner stays until the next year has its pictures.
                if (waits() || loading(index)) { timer = later(next, 400); return; }
                limit--;
                again = false;
                show(index, 'flow');
                timer = later(next, SCENE_MS);
            });
        }

        function start(wait, most) {
            window.clearTimeout(timer);
            ticket++;
            limit = most;
            again = at === last;
            started = true;
            playing = true;
            links();
            play.textContent = 'Pause';
            Atlas.complete(function () { if (playing) prepare(following()); }); // The first pictures of the page come first.
            timer = later(next, wait);
        }

        function stop() {
            started = true;
            ticket++;
            window.clearTimeout(timer);
            if (!playing) return;
            playing = false;
            links();
            play.textContent = at === last ? 'Play again' : 'Play';
            note(at);
        }

        /** The visitor asked for this year: its nominees for a moment, then the winner. */
        function ask(index, how) {
            window.clearTimeout(resting); // A row that comes to rest now has nothing to say any more.
            stop();
            want = index;
            mark();
            const mine = ++ticket;
            const here = index < turns && at < turns; // From one nominee to the next: their pictures change places.
            const cast = !how && !here && !Atlas.reducedMotion() && nominees(years[index]) > 1;
            ready(index, ASK_MS).then(function () {
                if (mine !== ticket) return;
                show(index, cast ? 'cast' : how || 'flow');
                if (cast) timer = later(reveal, BRIEF_MS);
                spoken.textContent = said(index);
                note(index);
            });
        }

        const turn = function (by) { ask((want + by + years.length) % years.length); };

        /** The address of the page names the year, so a copied link and the way back lead to it. */
        function note(index) {
            const hash = steps[index] && steps[index].dataset.llvHash;
            if (!hash || window.location.hash === '#' + hash || !window.history.replaceState) return;
            try { window.history.replaceState(window.history.state, '', '#' + hash); } catch (error) { /* Safari allows 100 changes in 30 seconds. */ }
        }

        const named = function () {
            const hash = window.location.hash.slice(1);
            return hash ? steps.findIndex(function (step) { return step.dataset.llvHash === hash; }) : -1;
        };

        /** A tap in the row changes what stands above it. When the winner is out of view, the stage comes back. */
        const back = function () { Atlas.bring(root, 'end', scene.querySelector('.llv-year__front, .llv-year__words')); };

        /* ---- Events ------------------------------------------------------ */

        root.addEventListener('click', function (event) {
            const step = event.target.closest('[data-llv-go]');
            const button = event.target.closest('button');
            if (swiped) { event.preventDefault(); swiped = false; return; }
            if (step) {
                if (event.metaKey || event.ctrlKey) return;
                event.preventDefault();
                ask(Number(step.dataset.llvGo));
                back();
            } else if (button === play && play) {
                if (playing) { stop(); return; }
                if (!inView) scene.scrollIntoView({ block: 'center', behavior: Atlas.reducedMotion() ? 'instant' : 'smooth' });
                start(at === last || play.textContent === 'Play all years' ? 0 : 300, last);
            } else if (button && button.dataset.llvTurn) {
                turn(Number(button.dataset.llvTurn));
                back();
            } else if (playing && (scene.contains(event.target) || button === large)) {
                event.preventDefault(); // The names are links again after stop(), and this tap asked for a pause only.
                stop(); // The stage is a second Pause button.
            } else if (button && button === large) {
                widen();
            } else if (event.target.closest('[data-llv-all] a') && more) {
                event.preventDefault();
                more(at);
            }
        }, on);

        root.addEventListener('keydown', function (event) {
            if ((event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') || event.altKey || event.ctrlKey || event.metaKey || !last) return;
            event.preventDefault();
            const by = event.key === 'ArrowRight' ? 1 : -1;
            const onStep = event.target.closest('[data-llv-go]');
            if (onStep) want = Number(onStep.dataset.llvGo); // From a small picture the way goes to the one beside it.
            turn(by);
            if (onStep) steps[want].focus({ preventScroll: true });
        }, on);

        // A finger that goes sideways turns to the next year. Up and down stays with the page.
        let from = null;
        frame.addEventListener('pointerdown', function (event) {
            swiped = false;
            from = event.pointerType === 'mouse' || !event.isPrimary || !last ? null : { x: event.clientX, y: event.clientY, id: event.pointerId }; // 2 fingers zoom.
        }, on);
        frame.addEventListener('pointerup', function (event) {
            if (!from || from.id !== event.pointerId) return;
            const x = event.clientX - from.x, y = event.clientY - from.y;
            from = null;
            if (Math.abs(x) < SWIPE_PX || Math.abs(x) < Math.abs(y) * 1.3) return;
            swiped = true;
            later(function () { swiped = false; }, 60);
            turn(x < 0 ? 1 : -1);
        }, on);
        frame.addEventListener('pointercancel', function () { from = null; }, on);

        if (row) {
            const mine = function () { goal = null; ahead(FACES_AHEAD[1]); };
            ['pointerdown', 'wheel', 'touchstart'].forEach(function (name) { row.addEventListener(name, mine, { signal: controller.signal, passive: true }); });
            Atlas.complete(function () { ahead(FACES_AHEAD[0]); });
            row.addEventListener('scroll', moved, { signal: controller.signal, passive: true });
            // A mouse has no finger to push the row with, so it takes hold of it.
            let hold = null;
            const under = function (x) {
                const index = steps.findIndex(function (step) { return x <= step.getBoundingClientRect().right; });
                return index < 0 ? last : index;
            };
            row.addEventListener('pointerdown', function (event) {
                if (event.button || !event.isPrimary) return;
                hold = { x: event.clientX, left: row.scrollLeft, id: event.pointerId, far: false, mouse: event.pointerType === 'mouse' };
            }, on);
            window.addEventListener('pointermove', function (event) {
                if (!hold || hold.id !== event.pointerId) return;
                const x = event.clientX - hold.x;
                if (!hold.far && Math.abs(x) < 6) return;
                hold.far = true;
                if (slides()) {
                    if (!hold.mouse) return; // The browser moves the row under a finger.
                    row.classList.add('is-held');
                    row.scrollLeft = hold.left - x;
                    return;
                }
                glance(under(event.clientX)); // All winners fit into the row: the finger means the one below it.
            }, on);
            const drop = function (event) {
                if (!hold || hold.id !== event.pointerId) return;
                if (hold.far && hold.mouse) { swiped = true; later(function () { swiped = false; }, 60); }
                hold = null;
                row.classList.remove('is-held');
            };
            window.addEventListener('pointerup', drop, on);
            window.addEventListener('pointercancel', drop, on);
            row.addEventListener('dragstart', function (event) { event.preventDefault(); }, on);
        }

        let resized = 0;
        window.addEventListener('resize', function () {
            window.cancelAnimationFrame(resized);
            resized = window.requestAnimationFrame(function () {
                waiting.clear();
                const part = year();
                if (part.classList.contains('is-open')) lineUp(part);
                if (row) follow(true);
            });
        }, on);
        window.addEventListener('hashchange', function () { const index = named(); if (index >= 0 && index !== want) ask(index, 'flow'); }, on);

        /* ---- Mount ------------------------------------------------------- */

        if (player) player.hidden = false;
        steps.forEach(function (step, index) { step.tabIndex = index ? -1 : 0; });
        set(year(), 0);
        const asked = named();
        if (asked > 0) { started = true; ask(asked, 'cut'); }
        if (asked === 0 || left.rests) started = true;
        if (started && play) play.textContent = 'Play';
        if (window.IntersectionObserver) {
            watch = new IntersectionObserver(function (entries) {
                inView = entries[entries.length - 1].isIntersecting;
                // It starts by itself when most of the stage is there, and only once.
                const saves = window.navigator.connection && window.navigator.connection.saveData;
                if (inView && !started && last && !saves && !Atlas.reducedMotion()) start(FIRST_MS, Math.max(BY_ITSELF, turns + 2)); // Every nominee, and then the last winners.
            }, { threshold: 0.5 });
            watch.observe(scene);
        }

        return {
            root: root,
            screen: screen,
            address: address,
            held: held,
            at: function () { return want; },
            ask: ask,
            turn: turn,
            stop: stop,
            /** Stands on this year at once, for the way to the whole screen. The old scene is gone before the new one lands. */
            stand: function (index) { window.clearTimeout(resting); stop(); want = index; if (index !== at) screen.replaceChildren(); show(index, 'cut'); note(index); },
            /** The row of winners lost its place on the way to another part of the page. */
            line: function () { if (row) follow(true); },
            note: function () { note(want); },
            heard: function (listener) { listeners.push(listener); },
            leadTo: function (record) { more = record; },
            /** The scene itself opens the whole screen. */
            enlarge: function (open) {
                large = el('button', 'llv-stage__open');
                large.type = 'button';
                large.setAttribute('aria-label', 'Show the scene on the whole screen');
                widen = open;
                screen.after(large);
            },
            state: function () { return { rests: started && !playing }; },
            dispose: function () {
                window.clearTimeout(timer);
                window.clearTimeout(resting);
                window.cancelAnimationFrame(resized);
                if (large) large.remove();
                ticket++;
                playing = false;
                controller.abort();
                if (watch) watch.disconnect();
                if (faces) faces.disconnect();
            }
        };
    }

    /* ---- The whole screen --------------------------------------------- */

    /** The stage alone on the whole screen. The scene grows out of its place, on the wall or on the stage, and goes back there. */
    function theater(show, wall) {
        const controller = new AbortController();
        const on = { signal: controller.signal };
        let dialog = null, place = null, noted = false, door = null, then = null, resets = 0, custom = '';

        /** The scene of a year: the one that opened the screen, or its place on the wall. */
        const tile = function (index) {
            return door && door.isConnected && Number(door.dataset.llvScene) === index ? door : wall && wall.querySelector('.llv-decade [data-llv-scene="' + index + '"]');
        };

        /** The box of the scene on the stage, without the movement that it comes to rest with. It is a little larger than its screen. */
        const bounds = function (img) {
            const box = show.screen.getBoundingClientRect();
            return img ? { left: box.left + img.offsetLeft, top: box.top + img.offsetTop, width: img.offsetWidth, height: img.offsetHeight } : box;
        };

        /** The still travels between its tile and the screen, as a guest above both. */
        function fly(index, out) {
            const from = tile(index), img = from && from.querySelector('img');
            if (!img || from.hasAttribute('data-llv-lost') || upright(from) || Atlas.reducedMotion()) return; // A film that lost is not the scene of that year, and a poster is no scene.
            const large = show.screen.querySelector('img.llv-stage__still');
            const small = img.getBoundingClientRect(), big = bounds(large);
            const guest = show.held(el('img', 'llv-theater__guest'), index);
            guest.alt = '';
            guest.src = out && large ? large.currentSrc || large.src : img.currentSrc || img.src;
            guest.style.width = big.width + 'px';
            guest.style.height = big.height + 'px';
            const at_tile = 'translate(' + small.left + 'px,' + small.top + 'px) scale(' + small.width / big.width + ',' + small.height / big.height + ')';
            const at_screen = 'translate(' + big.left + 'px,' + big.top + 'px)';
            (out ? document.body : dialog).appendChild(guest);
            const gone = function () { guest.remove(); };
            const end = function () { guest.animate([{ opacity: 1 }, { opacity: 0 }], { duration: out ? 1 : 260, fill: 'forwards' }).finished.then(gone, gone); };
            guest.animate([{ transform: out ? at_screen : at_tile }, { transform: out ? at_tile : at_screen }], { duration: out ? 380 : 460, easing: EASE, fill: 'forwards' }).finished.then(end, end);
        }

        /** Where the picture of the stage is painted: its first point and its scale. It fills its box, so its edges can lie outside. */
        function painted() {
            const img = show.screen.querySelector('img.llv-stage__still');
            if (!img || !img.naturalWidth || Atlas.reducedMotion()) return null;
            const box = bounds(img), at = window.getComputedStyle(img).objectPosition.split(' ').map(parseFloat);
            const scale = Math.max(box.width / img.naturalWidth, box.height / img.naturalHeight);
            return { img: img, box: box, scale: scale, x: box.left + (box.width - img.naturalWidth * scale) * at[0] / 100, y: box.top + (box.height - img.naturalHeight * scale) * at[1] / 100 };
        }

        /** The scene of the stage glides from where it was painted to where it is painted now. */
        function glide(old) {
            const now = old && painted();
            if (!now) return;
            const by = old.scale / now.scale;
            now.img.classList.remove('is-live');
            now.img.animate([
                { transformOrigin: '0 0', transform: 'translate(' + (old.x - now.box.left - (now.x - now.box.left) * by) + 'px,' + (old.y - now.box.top - (now.y - now.box.top) * by) + 'px) scale(' + by + ')' },
                { transformOrigin: '0 0', transform: 'none' }
            ], { duration: 460, easing: EASE });
        }

        /** `link` is a scene of the wall. Without one the year on the stage takes the whole screen. */
        function open(link) {
            if (dialog || !window.HTMLDialogElement) return false;
            const index = link ? Number(link.dataset.llvScene) : show.at();
            const old = link ? null : painted();
            door = link || null;
            dialog = el('dialog', 'llv-theater');
            const close_button = el('button', 'llv-theater__close');
            close_button.type = 'button';
            close_button.setAttribute('aria-label', 'Close');
            close_button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>';
            dialog.setAttribute('aria-label', show.root.getAttribute('aria-label'));
            place = el('div');
            place.style.height = show.root.offsetHeight + 'px'; // The page below keeps its place.
            show.root.replaceWith(place);
            dialog.append(show.root, close_button);
            place.parentNode.appendChild(dialog);
            dialog.showModal();
            document.documentElement.style.overflow = 'hidden';
            const inner = show.root.querySelector('.llv-stage__inner'), way = show.root.querySelector('.llv-stage__way');
            if (!link) { show.stop(); show.line(); }
            else if (link.hasAttribute('data-llv-lost') && !Atlas.reducedMotion()) show.ask(index); // The nominees of that year first, then the one who won.
            else show.stand(index);
            [inner, way].filter(Boolean).forEach(function (part) {
                if (!Atlas.reducedMotion()) part.animate([{ opacity: 0.01 }, { opacity: 1 }], { duration: 420, delay: 240, fill: 'backwards', easing: 'ease-out' });
            });
            if (link) fly(index, false); else glide(old);
            close_button.focus({ preventScroll: true });
            close_button.addEventListener('click', back, on);
            dialog.addEventListener('cancel', function (event) { event.preventDefault(); back(); }, on);
            dialog.addEventListener('click', function (event) { if (event.target === dialog) back(); }, on);
            // The Back gesture of a phone closes it and does not leave the page. close() puts the page to its place, not the browser.
            if (resets) release(); // It was closed a moment ago.
            custom = window.history.scrollRestoration;
            window.history.scrollRestoration = 'manual';
            try { window.history.pushState({ llvTheater: true }, '', window.location.href); noted = true; } catch (error) { noted = false; }
            return true;
        }

        const back = function () {
            if (!noted) { close(); return; }
            const mine = dialog;
            window.history.back();
            later(function () { if (dialog === mine) close(); }, 500); // Inside a frame a browser can leave out the event of the way back.
        };

        function close() {
            if (!dialog) return;
            const index = show.at(), home = door ? tile(index) : null;
            const old = dialog, was = home ? null : painted();
            show.stop();
            document.documentElement.style.overflow = '';
            if (home) {
                const box = home.getBoundingClientRect();
                if (box.top < 90 || box.bottom > window.innerHeight) home.scrollIntoView({ block: 'center', behavior: 'instant' });
                fly(index, true);
            }
            const stood = home ? home.getBoundingClientRect().top : 0;
            dialog = null;
            noted = false;
            place.replaceWith(show.root);
            // The year on the stage can be higher than the one before. The scenes below it stay where they were.
            if (home) window.scrollBy({ top: home.getBoundingClientRect().top - stood, behavior: 'instant' });
            show.line();
            show.note(); // The way back brought the address of the year that opened the screen.
            old.close();
            old.remove();
            if (!home) glide(was);
            (home || show.root.querySelector('.llv-stage__open')).focus({ preventScroll: true });
            resets = later(release, 600);
            if (then) then();
            then = null;
        }

        /** The browser, or the theme, looks after the place on the page again. */
        function release() {
            window.clearTimeout(resets);
            resets = 0;
            window.history.scrollRestoration = custom;
        }

        window.addEventListener('popstate', function () { close(); }, on);
        return { open: open, leave: function (after) { if (!dialog) { after(); return; } then = after; back(); }, dispose: function () { noted = false; close(); if (resets) release(); controller.abort(); } };
    }

    /* ---- The wall ------------------------------------------------------ */

    function wall(root, show, screen, left) {
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const scenes = new Map(Array.from(root.querySelectorAll('.llv-decade [data-llv-scene]')).map(function (link) { return [Number(link.dataset.llvScene), link]; })); // Place in the row => scene.
        const decades = Array.from(root.querySelectorAll('.llv-decade'));
        const lights = root.querySelector('[data-llv-lights]');
        const said = root.querySelector('[data-llv-said]');
        const lit = root.querySelector('[data-llv-lit]');
        const small = function () { return 110 * density(); };

        /** Until a scene of the wall is there, its place has the light and the colors of it. */
        const near = !show || !window.IntersectionObserver ? null : new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                const link = entry.target, img = link.querySelector('img');
                if (!entry.isIntersecting) return;
                near.unobserve(link);
                const colors = !img || img.naturalWidth || upright(link) || link.hasAttribute('data-llv-lost') ? null : show.address.soft(show.film(Number(link.dataset.llvScene)));
                if (colors) img.style.background = 'center / 100% 100% url(' + colors.toDataURL() + ')'; // Not the link: in a light the words stand in it too.
            });
        }, { rootMargin: '100% 0px' });
        const tint = function () { if (near && !controller.signal.aborted) scenes.forEach(function (link) { near.observe(link); }); };
        Atlas.complete(tint);
        window.addEventListener('scroll', tint, { signal: controller.signal, once: true, passive: true });

        /** Lights up the scenes that a button means, and brings them together in one row below it. */
        function shine(button, atOnce) {
            const wanted = button ? button.dataset.llvLight.split(' ').filter(Boolean).map(Number) : [];
            const words = button ? document.importNode(button.querySelector('template').content, true) : document.createDocumentFragment();
            const own = words.querySelector('ol'); // The films of one person.
            const top = decades[0].getBoundingClientRect().top;
            const moves = !atOnce && !Atlas.reducedMotion();
            if (own) own.remove();
            lights.querySelectorAll('[data-llv-light]').forEach(function (one) { one.setAttribute('aria-pressed', String(one === button)); });
            scenes.forEach(function (link, index) { link.parentNode.classList.toggle('is-on', wanted.includes(index)); });
            root.classList.toggle('is-lit', wanted.length > 0);
            said.replaceChildren(words);
            lit.replaceChildren.apply(lit, own ? Array.from(own.children) : wanted.map(function (index) {
                const one = scenes.get(index).parentNode.cloneNode(true);
                one.classList.remove('is-on');
                return one;
            }));
            lit.hidden = !lit.children.length;
            lit.scrollLeft = 0;
            if (!own && show) Array.from(lit.querySelectorAll('[data-llv-scene]')).slice(0, 12).forEach(sharpen);
            const row = lights.querySelector('.llv-lights__row');
            if (button && row.scrollWidth > row.clientWidth) row.scrollTo({ left: button.offsetLeft - row.offsetLeft - (row.clientWidth - button.offsetWidth) / 2, behavior: moves ? 'smooth' : 'instant' });
            if (!moves) return;
            const by = top - decades[0].getBoundingClientRect().top;
            if (Math.abs(by) > 1) decades.forEach(function (decade) { decade.animate([{ transform: 'translateY(' + by + 'px)' }, { transform: 'none' }], { duration: 420, easing: EASE }); });
            gather();
        }

        /** A scene of the wall is small. In the row it is larger. */
        function sharpen(link) {
            const film = show.film(Number(link.dataset.llvScene)), img = link.querySelector('img');
            if (!film || !img || upright(link)) return;
            const sharp = new Image();
            sharp.src = show.address.scene(film, 780);
            decoded(sharp).then(function () {
                if (!sharp.naturalWidth) return;
                img.removeAttribute('srcset'); // It would win over the new address.
                img.src = sharp.src;
            });
        }

        /** The scenes leave their places on the wall and come together. What has no place there arrives from below. */
        function gather() {
            const frame = root.getBoundingClientRect();
            Array.from(lit.children).every(function (card, index) {
                const link = card.querySelector('[data-llv-scene]'), img = card.querySelector('img');
                const to = (img || card).getBoundingClientRect();
                if (to.left > window.innerWidth) return false;
                const delay = 45 * index;
                const home = !img || link.hasAttribute('data-llv-lost') ? null : scenes.get(Number(link.dataset.llvScene)).getBoundingClientRect();
                if (!home) {
                    card.animate([{ opacity: 0.01, transform: 'translateY(26px)' }, { opacity: 1, transform: 'none' }], { duration: 480, delay: delay, easing: EASE, fill: 'backwards' });
                    return true;
                }
                const guest = el('img', 'llv-lit__guest');
                const scale = Math.min(home.width / to.width, home.height / to.height); // A poster stands as a whole in its place on the wall.
                const from = { top: Math.min(home.top, window.innerHeight + 60), left: home.left + (home.width - to.width * scale) / 2 }; // One from far below comes from the lower edge of the screen.
                guest.alt = '';
                guest.src = img.currentSrc || img.src;
                guest.style.cssText = 'left:' + (to.left - frame.left) + 'px;top:' + (to.top - frame.top) + 'px;width:' + to.width + 'px;height:' + to.height + 'px';
                root.appendChild(guest);
                const gone = function () { guest.remove(); };
                guest.animate([
                    { transform: 'translate(' + (from.left - to.left) + 'px,' + (from.top - to.top) + 'px) scale(' + scale + ')' },
                    { transform: 'none' }
                ], { duration: 620, delay: delay, easing: EASE, fill: 'backwards' }).finished.then(gone, gone);
                card.animate([{ opacity: 0.01 }, { opacity: 0.01, offset: 0.92 }, { opacity: 1 }], { duration: 620 + delay, fill: 'backwards' });
                return true;
            });
        }

        function open(button, is) {
            const record = document.getElementById(button.getAttribute('aria-controls'));
            button.setAttribute('aria-expanded', String(is));
            if (is) {
                record.removeAttribute('hidden');
                if (show) dress(undressed(record), show.address, small);
            } else {
                record.setAttribute('hidden', 'until-found');
            }
        }

        /** The whole year in the record of its decade. */
        function unfold(index) {
            const year = root.querySelector('.llv-year[data-llv-year="' + index + '"]');
            const button = root.querySelector('[aria-controls="' + year.closest('.llv-decade__record').id + '"]');
            const go = function () {
                if (button.getAttribute('aria-expanded') !== 'true') open(button, true);
                year.scrollIntoView({ block: 'start', behavior: Atlas.reducedMotion() ? 'instant' : 'smooth' });
                year.querySelector('a').focus({ preventScroll: true });
            };
            if (screen) screen.leave(go); else go();
        }
        if (show) show.leadTo(unfold);

        const doors = Array.from(root.querySelectorAll('.llv-decade__open'));
        doors.forEach(function (button, index) {
            const record = document.getElementById(button.getAttribute('aria-controls'));
            record.addEventListener('beforematch', function () { open(button, true); }, on);
            // A browser opens a record by itself when the address of the page leads into it.
            if (!record.hasAttribute('hidden') || (left.open || []).includes(index)) open(button, true);
        });

        /** The address of one year leads into a closed record. Not every browser opens it for that. */
        function reach() {
            const year = window.location.hash.length > 1 && document.getElementById(window.location.hash.slice(1));
            const record = year && root.contains(year) && year.closest('.llv-decade__record[hidden]');
            if (!record) return;
            open(root.querySelector('[aria-controls="' + record.id + '"]'), true);
            year.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
        window.addEventListener('hashchange', reach, on);
        reach();

        root.addEventListener('click', function (event) {
            const light = event.target.closest('[data-llv-light]');
            const door = event.target.closest('.llv-decade__open');
            const scene = event.target.closest('[data-llv-scene]');
            if (light) {
                const lights_up = light.getAttribute('aria-pressed') !== 'true';
                shine(lights_up ? light : null);
                if (lights_up) Atlas.bring(lit.hidden ? said : lit, 'nearest');
            } else if (door) {
                const opens = door.getAttribute('aria-expanded') !== 'true';
                open(door, opens);
                if (opens) Atlas.bring(document.getElementById(door.getAttribute('aria-controls'))); // It stands below the scenes of its decade.
            } else if (scene && screen && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
                hush();
                if (screen.open(scene)) event.preventDefault();
            }
        }, on);

        /* A scene under the mouse, or under the focus of the keyboard, comes forward with its words. */
        const peek = el('div', 'llv-peek');
        peek.setAttribute('aria-hidden', 'true');
        peek.hidden = true;
        root.style.position = 'relative';
        root.appendChild(peek);
        let waits = 0, on_scene = null;

        function hush() { window.clearTimeout(waits); on_scene = null; peek.hidden = true; }

        function come(link) {
            const img = link.querySelector('img');
            if (!img || on_scene === link) return;
            on_scene = link;
            const words = link.querySelector('.llv-scene__words');
            const large = el('img', 'llv-peek__img');
            const film = show && show.film(Number(link.dataset.llvScene));
            const tall = !film && upright(link); // A portrait or a poster comes as a whole.
            large.alt = '';
            large.src = img.currentSrc || img.src;
            peek.classList.toggle('is-upright', tall);
            peek.replaceChildren(large);
            if (film) {
                const sharp = el('img', 'llv-peek__img');
                sharp.alt = '';
                sharp.src = show.address.scene(film, 640);
                decoded(sharp).then(function () { if (large.parentNode && sharp.naturalWidth) large.replaceWith(sharp); });
            }
            const text = el('div', 'llv-peek__words');
            text.append(el('span', 'llv-peek__year', words.querySelector('.llv-scene__year').textContent), el('span', 'llv-peek__name', words.querySelector('.llv-scene__name').textContent));
            peek.appendChild(text);
            peek.hidden = false;
            const frame = root.getBoundingClientRect(), box = link.getBoundingClientRect();
            const wide = tall ? Math.max(210, Math.min(340, box.width * 1.6)) : Math.max(320, Math.min(520, box.width * 2.3));
            if (tall && img.srcset) { large.sizes = wide + 'px'; large.srcset = img.srcset; }
            peek.style.width = wide + 'px';
            const x = Math.min(Math.max(8, box.left - frame.left + box.width / 2 - wide / 2), frame.width - wide - 8);
            const y = box.top - frame.top + box.height / 2 - wide * (tall ? 3 / 4 : 9 / 32);
            peek.style.transform = 'translate(' + x + 'px,' + y + 'px)';
            if (!Atlas.reducedMotion()) {
                const scale = box.width / wide;
                peek.style.transformOrigin = '0 0';
                peek.animate([{ opacity: .4, transform: 'translate(' + (box.left - frame.left) + 'px,' + (box.top - frame.top) + 'px) scale(' + scale + ')' }, { opacity: 1, transform: 'translate(' + x + 'px,' + y + 'px)' }], { duration: 220, easing: EASE });
            }
        }

        root.addEventListener('pointerover', function (event) {
            if (event.pointerType !== 'mouse') return;
            const link = event.target.closest('.llv-decade [data-llv-scene]'); // In the row above, each scene has its words already.
            if (link === on_scene) return;
            window.clearTimeout(waits);
            if (!link) { hush(); return; }
            waits = later(come, peek.hidden ? 140 : 40, link);
        }, on);
        root.addEventListener('pointerleave', hush, on);
        root.addEventListener('focusin', function (event) {
            const link = event.target.closest('.llv-decade [data-llv-scene]');
            if (link && link.matches(':focus-visible')) come(link); else hush();
        }, on);
        root.addEventListener('focusout', hush, on);

        if (lights) {
            lights.hidden = false;
            const before = typeof left.light === 'number' ? lights.querySelectorAll('[data-llv-light]')[left.light] : null;
            if (before) shine(before, true);
        }

        return {
            state: function () {
                const lit = lights ? Array.from(lights.querySelectorAll('[data-llv-light]')).findIndex(function (one) { return one.getAttribute('aria-pressed') === 'true'; }) : -1;
                return { open: Array.from(doors.keys()).filter(function (index) { return doors[index].getAttribute('aria-expanded') === 'true'; }), light: lit < 0 ? null : lit };
            },
            dispose: function () {
                hush();
                peek.remove();
                controller.abort();
                if (near) near.disconnect();
            }
        };
    }

    const memory = Atlas.memory('lunara-category');

    function create(page) {
        const race = page.querySelector('[data-ledger-race]');
        const scenes = page.querySelector('[data-ledger-scenes]');
        const nominees = race && race.querySelector('[data-llv-turns]'); // Before the night each of them stands in front once.
        const turns = nominees ? Array.from(nominees.content.children) : [];
        let years = Array.from(page.querySelectorAll('.llv-decade__record > .llv-year'));
        if (turns.length) years = turns.concat(years.slice(1));
        if (!years.length) years = Array.from(page.querySelectorAll('.llv-stage__scene > .llv-year')).map(function (only) { return only.cloneNode(true); }); // A race with one year has no record.
        const left = memory.read();
        const controller = new AbortController();
        page.addEventListener('error', function (event) { if (event.target.tagName === 'IMG') lose(event.target); }, { capture: true, signal: controller.signal });
        page.querySelectorAll('img[src]').forEach(function (img) { if (img.complete && !img.naturalWidth) lose(img); }); // It failed before this script came.
        const show = race && stage(race, years, turns.length, left);
        if (show) show.film = function (index) { return years[index].dataset.llvStill || ''; };
        const screen = show && theater(show, scenes);
        if (screen && window.HTMLDialogElement) show.enlarge(function () { screen.open(null); });
        const parts = [show, scenes && wall(scenes, show, screen, left)].filter(Boolean);
        memory.stand(left);
        const keep = function () { memory.write(Object.assign.apply(null, [{}].concat(parts.map(function (part) { return part.state(); })))); };
        window.addEventListener('pagehide', keep);
        return function () {
            window.removeEventListener('pagehide', keep);
            controller.abort();
            if (screen) screen.dispose();
            parts.reverse().forEach(function (part) { part.dispose(); });
        };
    }

    window.LunaraLedgerCategory = { create: create };
    Atlas.register('ledger-category', '.llv-category', create);
})();
