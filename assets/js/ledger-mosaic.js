/*
 * The wall of the Oscar Ledger Explorer in motion.
 *
 * The server hangs the pictures: each one has a column, a row and a size (class-aat-explorer-wall.php).
 * This script takes the reader from one wall to the next: a picture that hangs on both moves to its
 * new place, and the others turn over, from left to right. It makes room for the picture that the
 * reader touches, says its name, and leads from a film to its people and from a person to their
 * films. Until the reader touches something, it goes through the decades by itself.
 *
 * ledger-explorer.js owns the address, the requests and the list below. It gives this script `go`
 * and `ready`, and hands over each new wall.
 */
(function () {
    'use strict';

    if (window.LunaraLedgerMosaic) return;

    const ROWS = 5;
    const WHOLE = 5; // A picture that the reader opens is as high as the wall.
    const WAIT = 3200; // Before the wall starts by itself.
    const REST = 8000; // The time for each decade.
    const PATIENCE = 2600; // The wall that a reader asked for does not wait longer than this for its pictures.
    const SLOW = 20000; // One that comes by itself does: on a slow line nobody may see an empty wall.
    const TURN = 'perspective(900px) rotateY(';
    const still = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
    const mouse = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : { matches: false };

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function clamp(value, least, most) { return Math.max(least, Math.min(most, value)); }
    function within(time, job) { return Promise.race([job, new Promise(function (done) { window.setTimeout(done, time); })]); }

    /** The rule of AAT_Explorer_Wall::places(). A scene is wider than the wall is high. `open` keeps its columns for itself. */
    function hang(sizes, open) {
        const taken = [], long = sizes.filter(function (size) { return size === 1; }).length > 16; // As in AAT_Explorer_Wall::places().
        let large = 0;
        if (open) for (let at = open.column; at < open.column + WHOLE; at++) taken[at] = (1 << ROWS) - 1;
        return sizes.map(function (size, index) {
            const last = index === sizes.length - 1;
            if (open && index === open.index) return { c: open.column, r: 1, k: WHOLE, last: last };
            const high = Math.min(size, ROWS), tops = ROWS - high + 1;
            const turn = size === 1 || size >= ROWS ? 0 : long ? (index * 2) % tops : size === 3 && large % 4 > 1 ? 2 : 0;
            if (size === 3) large++;
            for (let column = 1; ; column++) {
                for (let step = 0; step < tops; step++) {
                    const row = 1 + (turn + step) % tops, mask = ((1 << high) - 1) << (row - 1);
                    let free = true;
                    for (let at = column; at < column + size; at++) free = free && !((taken[at] || 0) & mask);
                    if (!free) continue;
                    for (let at = column; at < column + size; at++) taken[at] = (taken[at] || 0) | mask;
                    return { c: column, r: row, k: size, last: last };
                }
            }
        });
    }

    /** The address of the same picture for a large frame. */
    function larger(src) {
        return src.replace(/resize=\d+(%2C|,)\d+/, 'resize=600$1900').replace(/(image\.tmdb\.org\/t\/p\/)w\d+\//, '$1w780/').replace(/(image\.tmdb\.org\/t\/p\/)h\d+\//, '$1h632/');
    }

    function create(root, explorer) {
        const stage = root.querySelector('[data-lle-stage]');
        const region = stage && stage.querySelector('[data-lle-region="wall"]');
        if (!region || !region.querySelector('[data-wall-pieces]')) return null;

        const controller = new AbortController(), on = { signal: controller.signal }, quiet = { signal: controller.signal, passive: true };
        const playing = stage.querySelector('[data-wall-play]');
        const one = function (name) { return region.querySelector('[data-wall-' + name + ']'); };
        const calm = function () { return still.matches || !Element.prototype.animate; };
        let list = one('pieces');
        let home = { title: one('title').textContent, line: Array.from(one('line').childNodes) }; // What the words say while nobody touches a picture.
        let sizes = [], spots = [], opened = null, told = null, old = null;
        let turn = 0, change = 0, gone = false, seen = true, over = false, dragged = false;
        let plays = false, began = false, clock = 0, round = 0;
        const ready = new Map(); // The text of a region => its nodes, with the pictures on their way.

        /* ---- Places ---- */

        function pieces(of) { return Array.from((of || list).children); }
        function spot(piece) { return { c: +piece.style.getPropertyValue('--c'), r: +piece.style.getPropertyValue('--r'), k: +piece.style.getPropertyValue('--k'), last: !piece.nextElementSibling }; }

        /** The size of one place in pixels, with the line between two pictures. */
        function measure() {
            const style = window.getComputedStyle(list), gap = parseFloat(style.columnGap) || 0;
            const row = parseFloat(style.gridTemplateRows), column = parseFloat(style.gridAutoColumns);
            return { gap: gap, x: column + gap, y: row + gap, w: list.clientWidth, h: list.clientHeight };
        }

        function tall(at) { return Math.min(at.k, ROWS); }
        function key(piece) { return piece.dataset.id + (piece.classList.contains('is-scene') ? ' scene' : ''); }
        /** Where a piece lies on the screen. A scene at the end reaches the edge (ledger-mosaic.css). */
        function box(at, unit, slid) {
            const x = (at.c - 1) * unit.x, wide = at.k * unit.x - unit.gap;
            return { x: x - slid, y: (at.r - 1) * unit.y, w: at.last && at.k > ROWS ? Math.max(wide, unit.w - x) : wide, h: tall(at) * unit.y - unit.gap };
        }
        function inside(b, unit) { return b.x < unit.w && b.x + b.w > 0; }

        /** How far the picture of a scene lies beside its frame: on a phone it shows its main thing first (ledger-mosaic.css). */
        function beside(piece) {
            if (!piece.classList.contains('is-scene')) return 0;
            const image = piece.querySelector('img').getBoundingClientRect(), frame = piece.getBoundingClientRect();
            return (image.left + image.right - frame.left - frame.right) / 2; // From middle to middle: the picture is a little larger than its frame.
        }

        /** `lay` is how far its picture lay beside the frame before. */
        function move(node, from, to, time, lay) {
            const how = { duration: time, easing: 'cubic-bezier(.3, .75, .15, 1)' }, slip = lay * to.w / from.w - beside(node);
            if (Math.abs(slip) > 1) node.querySelector('img').animate([{ transform: 'translateX(' + slip + 'px)' }, { transform: 'none' }], how);
            node.style.zIndex = 2;
            const run = node.animate([
                { transformOrigin: '0 0', transform: 'translate(' + (from.x - to.x) + 'px,' + (from.y - to.y) + 'px) scale(' + from.w / to.w + ',' + from.h / to.h + ')' },
                { transformOrigin: '0 0', transform: 'none' }
            ], how);
            run.onfinish = run.oncancel = function () { node.style.zIndex = ''; };
        }

        /* ---- The words ---- */

        function write(title, line, links) {
            const head = one('title'), says = one('line');
            const before = head.textContent;
            if (before !== title) {
                head.classList.toggle('is-long', title.length > 12 && title.length <= 24); // As in AAT_Explorer_Wall.
                head.classList.toggle('is-longer', title.length > 24);
                roll(head, before, title);
            }
            says.textContent = '';
            says.append.apply(says, [].concat(line));
            if (links) {
                const row = el('span', 'lle-wall__links');
                links.forEach(function (link) { row.appendChild(link); });
                says.appendChild(row);
            }
        }

        /** "1970s" becomes "1980s": only the digit that changes rolls. Other words arrive from below. */
        function roll(head, before, after) {
            head.textContent = after;
            head.removeAttribute('aria-label');
            if (calm()) return;
            const same = /^\d{4}s?$/.test(before) && /^\d{4}s?$/.test(after) && before.length === after.length;
            if (!same) { head.animate([{ transform: 'translateY(.3em)', opacity: 0.01 }, { transform: 'none', opacity: 1 }], { duration: 300, easing: 'ease-out' }); return; }
            const up = after > before ? 1 : -1;
            head.textContent = '';
            head.setAttribute('aria-label', after);
            after.split('').forEach(function (letter, index) {
                const window_ = el('span', 'lle-wall__digit', letter);
                window_.setAttribute('aria-hidden', 'true');
                head.appendChild(window_);
                if (letter === before[index]) return;
                const leaves = el('span', '', before[index]), comes = el('span', '', letter);
                window_.textContent = '';
                window_.appendChild(comes);
                window_.appendChild(leaves);
                const time = { duration: 520, easing: 'cubic-bezier(.3, .75, .15, 1)', fill: 'both' };
                comes.animate([{ transform: 'translateY(' + 105 * up + '%)' }, { transform: 'none' }], time);
                leaves.animate([{ transform: 'none' }, { transform: 'translateY(' + -105 * up + '%)' }], time).onfinish = function () { window_.textContent = letter; };
            });
        }

        function count(node, from) {
            const to = +node.dataset.wallCount;
            if (calm() || from === to) return;
            const start = performance.now();
            (function step(now) {
                const t = clamp((now - start) / 700, 0, 1);
                node.textContent = Math.round(from + (to - from) * (1 - Math.pow(1 - t, 3))).toLocaleString('en-US');
                if (t < 1 && node.isConnected) window.requestAnimationFrame(step);
            })(start);
        }

        /** Says the name and the Oscars of one picture. Without one the words are about the whole wall again. */
        function tell(piece) {
            if (told === piece) return;
            told = piece;
            if (!piece) { write(home.title, home.line); return; }
            const link = piece.querySelector('a'), film = piece.dataset.id.indexOf('tt') === 0;
            const page = el('a', '', film ? 'Open the film' : 'Open the person'), more = el('a', '', film ? 'See its people' : 'See their films');
            page.href = link.href;
            more.href = explorer.base + '?entity=' + piece.dataset.id;
            more.rel = 'nofollow';
            more.setAttribute('data-lle-nav', '');
            const here = new URL(window.location.href).searchParams.get('entity') === piece.dataset.id;
            write(piece.querySelector('img').alt.replace(/, a scene$/, ''), link.dataset.say, here ? [page] : [page, more]);
        }

        /* ---- One picture opens ---- */

        function place(all, now, before, time) {
            const unit = measure(), slid = list.scrollLeft;
            const from = before || { spots: spots, unit: unit, slid: slid }, lay = all.map(beside);
            spots = now;
            all.forEach(function (piece, index) {
                piece.style.setProperty('--c', now[index].c);
                piece.style.setProperty('--r', now[index].r);
                piece.style.setProperty('--k', now[index].k);
            });
            return function () { // After the wall slid to its new place.
                if (calm()) return;
                all.forEach(function (piece, index) {
                    const a = box(from.spots[index], from.unit, from.slid), b = box(now[index], unit, list.scrollLeft);
                    if ((inside(a, unit) || inside(b, unit)) && (a.x !== b.x || a.y !== b.y || a.w !== b.w)) move(piece, a, b, time, lay[index]);
                });
            };
        }

        /** The picture grows to the height of the wall, and the others make room. */
        function open(piece) {
            const all = pieces(), index = all.indexOf(piece), unit = measure(), at = spots[index];
            if (index < 0) return;
            if (at.k > ROWS) { // A scene is large already: it only moves to the middle.
                if (opened) shut(true);
                opened = piece;
                piece.classList.add('is-open');
                list.scrollTo({ left: (at.c - 1 + at.k / 2) * unit.x - unit.w / 2, behavior: calm() ? 'auto' : 'smooth' });
                tell(piece);
                return;
            }
            shut(false);
            const middle = at.c + at.k / 2, column = Math.max(1, Math.round(middle - WHOLE / 2));
            opened = piece;
            piece.classList.add('is-open');
            const go = place(all, hang(sizes, { index: index, column: column }), null, 460);
            const left = (column - 1) * unit.x, right = left + WHOLE * unit.x, room = Math.max(0, Math.min(56, (unit.w - WHOLE * unit.x) / 2));
            if (left - room < list.scrollLeft) list.scrollLeft = left - room;
            else if (right + room > list.scrollLeft + unit.w) list.scrollLeft = right + room - unit.w;
            go();
            const image = piece.querySelector('img');
            if (image.srcset) image.sizes = Math.round(WHOLE * unit.x) + 'px';
            else {
                const large = new Image();
                large.src = larger(image.src);
                large.decode().then(function () { if (!gone && image.isConnected) image.src = large.src; }, function () { /* The small one stays. */ });
            }
            tell(piece);
        }

        function shut(moves) {
            if (!opened) return;
            opened.classList.remove('is-open');
            opened = null;
            if (moves) { place(pieces(), hang(sizes), null, 380)(); tell(null); }
        }

        /* ---- From one wall to the next ---- */

        /** The pictures of a wall that a reader sees first are here. `lost` gets each piece whose picture does not come. */
        function arrive(wall, lost) {
            const unit = measure();
            return Promise.all(pieces(wall).filter(function (piece) { return (spot(piece).c - 1) * unit.x < unit.w; }).map(function (piece) {
                const image = piece.querySelector('img');
                image.loading = 'eager';
                return image.decode ? image.decode().catch(function () { if (image.complete && !image.naturalWidth) lost(piece); }) : null;
            }));
        }

        function build(html) {
            if (ready.has(html)) return ready.get(html);
            const holder = document.createElement('template');
            holder.innerHTML = html;
            const nodes = document.importNode(holder.content, true), wall = nodes.querySelector('[data-wall-pieces]');
            const all = wall ? arrive(wall, function (piece) { piece.remove(); }) : Promise.resolve();
            const entry = { nodes: nodes, wall: wall, pictures: within(PATIENCE, all), complete: within(SLOW, all) };
            ready.set(html, entry);
            if (ready.size > 4) ready.delete(ready.keys().next().value);
            return entry;
        }

        function put(name, node) {
            const now = name === 'kinds' ? region.querySelector('.lle-wall__kinds') : one(name);
            now.replaceWith(node);
            return now;
        }

        /** The explorer has a new wall. */
        function swap(html) {
            const mine = ++change, entry = build(html);
            if (!entry.wall) return;
            stage.classList.add('is-waiting');
            entry.pictures.then(function () {
                if (gone || mine !== change) return;
                ready.delete(html);
                stage.classList.remove('is-waiting');
                const focus = document.activeElement && region.contains(document.activeElement) ? document.activeElement.href : '';
                const counts = Array.from(region.querySelectorAll('[data-wall-count]')).map(function (node) { return +node.dataset.wallCount; });
                const when = one('when'), slid = when.scrollLeft;
                const title = entry.nodes.querySelector('[data-wall-title]').textContent, line = Array.from(entry.nodes.querySelector('[data-wall-line]').childNodes);
                const next_ = entry.nodes.querySelector('[data-wall-when]');
                put('when', next_);
                next_.scrollLeft = slid;
                put('kinds', entry.nodes.querySelector('.lle-wall__kinds'));
                region.querySelectorAll('[data-wall-count]').forEach(function (node, index) { count(node, counts[index] || 0); });
                home = { title: title, line: line };
                if (entry.wall.dataset.wallPieces !== list.dataset.wallPieces) turnOver(entry.wall);
                else shut(true);
                told = undefined;
                tell(null);
                centre(true);
                if (focus) {
                    const same = Array.from(region.querySelectorAll('a')).find(function (link) { return link.href === focus; });
                    if (same) same.focus({ preventScroll: true });
                }
                rest(REST);
            });
        }

        /** The chosen decade comes into view, with its years after it. */
        function centre(moves) {
            const when = one('when'), now = when.querySelector('[aria-current]');
            if (!now) return;
            const years = when.querySelectorAll('.is-year'), last = years.length ? years[years.length - 1] : now;
            const from = now.classList.contains('is-year') ? now.offsetLeft - when.clientWidth * 0.4 : now.offsetLeft - when.clientWidth * (years.length ? 0.06 : 0.38);
            const fits = last.offsetLeft + last.offsetWidth - when.offsetLeft <= when.clientWidth;
            const to = fits ? 0 : clamp(from - when.offsetLeft, 0, when.scrollWidth);
            when.scrollTo({ left: to, behavior: moves && !calm() ? 'smooth' : 'auto' });
        }

        function turnOver(wall) {
            const unit = measure(), slid = list.scrollLeft, leaves = new Map();
            pieces().forEach(function (piece, index) {
                const at = box(spots[index], unit, slid);
                if (inside(at, unit)) leaves.set(key(piece), { piece: piece, at: at, lay: beside(piece) });
            });
            if (old) old.remove();
            old = el('div', 'lle-wall__old');
            old.setAttribute('aria-hidden', 'true');
            list.replaceWith(wall);
            list = wall;
            opened = null;
            read();
            list.scrollLeft = 0;
            if (calm()) return;
            const wave = function (at) { return 460 * clamp((at.x + at.w / 2) / unit.w * 0.85 + at.y / unit.h * 0.15, 0, 1); };
            pieces().forEach(function (piece, index) {
                const to = box(spots[index], unit, 0);
                if (!inside(to, unit)) return;
                const from = leaves.get(key(piece));
                if (from) {
                    leaves.delete(key(piece));
                    move(piece, from.at, to, 760, from.lay);
                    return;
                }
                const image = piece.querySelector('img');
                const come = function (delay) { piece.animate([{ transform: TURN + '-90deg)' }, { transform: TURN + '0deg)' }], { duration: 360, delay: delay, easing: 'cubic-bezier(.2, .8, .3, 1)', fill: 'backwards' }); };
                if (image.complete) { come(wave(to) + 210); return; }
                piece.style.opacity = '0.01'; // Its picture is late: it comes when it is there.
                image.addEventListener('load', function () { piece.style.opacity = ''; come(0); }, { once: true });
            });
            leaves.forEach(function (entry) {
                const at = entry.at, piece = entry.piece;
                piece.style.cssText = 'position:absolute;left:' + at.x + 'px;top:' + at.y + 'px;width:' + at.w + 'px;height:' + at.h + 'px';
                piece.classList.remove('is-open');
                if (entry.lay) piece.querySelector('img').style.transform = 'translateX(' + entry.lay + 'px)'; // A scene leaves as it stood.
                old.appendChild(piece);
                piece.animate([{ transform: TURN + '0deg)' }, { transform: TURN + '90deg)' }], { duration: 210, delay: wave(at), easing: 'cubic-bezier(.5, 0, .9, .4)', fill: 'forwards' });
            });
            list.after(old);
            const mine = old;
            window.setTimeout(function () { mine.remove(); if (old === mine) old = null; }, 760);
        }

        /* ---- The wall slides ---- */

        /** What is not on the screen yet gets its picture before the reader slides there. */
        function hurry() { list.querySelectorAll('img[loading="lazy"]').forEach(function (image) { image.loading = 'eager'; }); }

        const arrows = [-1, 1].map(function (way) {
            const button = el('button', 'lle-wall__step' + (way < 0 ? ' is-back' : ''));
            button.type = 'button';
            button.tabIndex = -1;
            button.setAttribute('aria-hidden', 'true');
            button.addEventListener('click', function () { hurry(); list.scrollBy({ left: way * list.clientWidth * 0.8, behavior: calm() ? 'auto' : 'smooth' }); }, on);
            stage.appendChild(button);
            return button;
        });
        function reach() {
            arrows[0].hidden = list.scrollLeft < 4;
            arrows[1].hidden = list.scrollLeft > list.scrollWidth - list.clientWidth - 4;
        }

        let grip = null, mouseAt = '';
        function press(event) {
            hurry();
            dragged = false;
            if (event.pointerType !== 'mouse' || event.button !== 0) return;
            grip = { x: event.clientX, slid: list.scrollLeft };
        }
        window.addEventListener('pointermove', function (event) {
            mouseAt = event.clientX + ' ' + event.clientY;
            if (!grip) return;
            const far = event.clientX - grip.x;
            if (Math.abs(far) > 6) { dragged = true; stage.classList.add('is-dragged'); }
            if (dragged) list.scrollLeft = grip.slid - far;
        }, quiet);
        ['pointerup', 'pointercancel', 'blur'].forEach(function (name) { window.addEventListener(name, function () { grip = null; stage.classList.remove('is-dragged'); }, quiet); });

        /* ---- One wall: its places and what a reader does with it ---- */

        function near(piece, key) {
            const all = pieces(), from = spots[all.indexOf(piece)], mx = from.c + from.k / 2, my = from.r + tall(from) / 2;
            let best = null, least = Infinity;
            all.forEach(function (other, index) {
                const at = spots[index], x = at.c + at.k / 2 - mx, y = at.r + tall(at) / 2 - my;
                const ahead = key === 'ArrowRight' ? x : key === 'ArrowLeft' ? -x : key === 'ArrowDown' ? y : -y, aside = key === 'ArrowRight' || key === 'ArrowLeft' ? y : x;
                if (other === piece || ahead <= 0.2) return;
                const far = ahead + Math.abs(aside) * 2.2;
                if (far < least) { least = far; best = other; }
            });
            return best;
        }

        function read() {
            spots = pieces().map(spot);
            sizes = spots.map(function (at) { return at.k; });
            const links = list.querySelectorAll('a');
            links.forEach(function (link, index) { link.tabIndex = index ? -1 : 0; link.draggable = false; });
            list.addEventListener('scroll', reach, quiet);
            list.addEventListener('pointerdown', press, quiet);
            list.addEventListener('wheel', hurry, quiet);
            list.addEventListener('dragstart', function (event) { event.preventDefault(); }, on);
            list.addEventListener('click', function (event) {
                const piece = event.target.closest && event.target.closest('li');
                if (dragged) { event.preventDefault(); dragged = false; return; }
                if (!piece || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                if (!event.detail || piece === opened) return; // The key Enter, and a second touch, open the page.
                event.preventDefault();
                open(piece);
            }, on);
            // Only a mouse that moves asks for a name, not one that stands still while the page moves below it.
            list.addEventListener('pointermove', function (event) {
                const piece = event.target.closest && event.target.closest('li');
                if (!piece || event.pointerType !== 'mouse' || grip || opened || mouseAt === event.clientX + ' ' + event.clientY) return;
                over = true;
                tell(piece);
            }, quiet);
            list.addEventListener('pointerleave', function () { over = false; }, quiet);
            list.addEventListener('focusin', function (event) {
                const piece = event.target.closest('li'), link = piece && piece.querySelector('a');
                if (!piece || (opened && opened !== piece) || !link.matches(':focus-visible')) return;
                links.forEach(function (other) { other.tabIndex = other === link ? 0 : -1; });
                tell(piece);
            }, quiet);
            list.addEventListener('keydown', function (event) {
                const piece = event.target.closest('li');
                if (!piece || !/^Arrow/.test(event.key)) return;
                const to = near(piece, event.key);
                if (!to) return;
                event.preventDefault();
                hurry();
                const link = to.querySelector('a'), unit = measure(), at = box(spots[pieces().indexOf(to)], unit, list.scrollLeft);
                link.focus({ preventScroll: true });
                if (at.x < 0) list.scrollLeft += at.x - 40;
                else if (at.x + at.w > unit.w) list.scrollLeft += at.x + at.w - unit.w + 40;
            }, on);
            reach();
        }

        /* ---- It plays ---- */

        function decades() { return Array.from(one('when').querySelectorAll('.is-decade')); }

        /** The next decade; after the last one all years, and then the first one again. */
        function following() {
            const all = decades(), now = all.findIndex(function (link) { return link.getAttribute('aria-current') === 'true'; });
            return all[(now + 1) % all.length];
        }

        /** By itself the wall goes on after this time, and not before the next one is complete. Without a connection it stops here. */
        function rest(time) {
            window.clearTimeout(clock);
            if (!plays) return;
            const mine = ++round, link = following();
            const comes = !link ? false : explorer.ready(link.href).then(function (html) { return html && mine === round ? build(html).complete.then(function () { return true; }) : false; }).catch(function () { return false; });
            Promise.all([comes, new Promise(function (done) { clock = window.setTimeout(done, time); })]).then(function (is) {
                if (gone || mine !== round) return;
                if (is[0]) onward(); else play(false);
            });
        }

        function onward() {
            if (gone || !plays) return;
            if (over || document.hidden || !seen) { clock = window.setTimeout(onward, 1200); return; }
            const link = following();
            if (link) explorer.go(link.href, false);
        }

        function play(yes) {
            plays = yes;
            began = true;
            round++;
            window.clearTimeout(clock);
            playing.textContent = yes ? 'Pause' : 'Play';
            playing.classList.toggle('is-playing', yes);
            root.classList.toggle('is-playing', yes);
        }

        playing.addEventListener('click', function () { if (plays) play(false); else { play(true); rest(0); } }, on);
        ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach(function (name) {
            root.addEventListener(name, function (event) { if (!playing.contains(event.target)) { began = true; if (plays) play(false); } }, quiet);
        });
        /* A touch on a decade marks it at once: the wall follows when its pictures are there. */
        stage.addEventListener('click', function (event) {
            const link = event.target.closest && event.target.closest('.lle-wall__when a, .lle-wall__kinds a');
            if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button) return;
            Array.from(link.parentNode.children).forEach(function (other) { if (other === link) other.setAttribute('aria-current', 'true'); else other.removeAttribute('aria-current'); });
        }, on);
        stage.addEventListener('keydown', function (event) { if (event.key === 'Escape' && opened) shut(true); }, on);
        stage.addEventListener('pointerleave', function (event) { if (event.pointerType === 'mouse' && !opened) tell(null); }, quiet);
        document.addEventListener('pointerdown', function (event) { if (opened && event.target.closest && !event.target.closest('[data-lle-stage]')) shut(true); }, quiet);

        const sight = new IntersectionObserver(function (entries) { seen = entries[entries.length - 1].isIntersecting; }, { threshold: 0.4 });
        sight.observe(stage);

        read();
        centre(false);
        stage.classList.add('is-live');
        playing.hidden = false;
        const first = arrive(list, function () {});
        if (!calm() && !explorer.filtered) turn = window.setTimeout(function () {
            within(SLOW, first).then(function () {
                if (began || gone || !seen || document.hidden || window.scrollY > 40) return;
                play(true);
                rest(0);
            });
        }, WAIT);

        return {
            first: first,
            swap: swap,
            dispose: function () {
                gone = true;
                controller.abort();
                window.clearTimeout(clock);
                window.clearTimeout(turn);
                sight.disconnect();
                arrows.forEach(function (button) { button.remove(); });
                if (old) old.remove();
                stage.classList.remove('is-live', 'is-waiting', 'is-dragged');
            }
        };
    }

    window.LunaraLedgerMosaic = { create: create, hang: hang };
})();
