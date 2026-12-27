/*
 * The page of all races: one strip of film for each race, with one cut for every year.
 *
 * The strips, the names and the links are on the page already (includes/class-aat-races-page.php).
 * This script moves the lens, which shows the whole scene of one cut and leads to that year:
 *  - a mouse on a cut shows it at once, and a click opens that year of that race;
 *  - a finger slides all strips sideways, and the lens shows the year that it reaches in the line
 *    below the lens; a tap picks a cut;
 *  - by itself the lens goes back through the decades, from the newest winner to the first ones,
 *    and it stops at the first use;
 *  - a button lights up the Oscars of one film or of one person in all strips, and the lens
 *    goes from one to the next.
 * The sheet (ledger-races.css) turns a line and a year into a place. Movement is transform and
 * opacity only.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas || window.LunaraLedgerRaces) return;

    const el = Atlas.el;
    const WIDE = '(min-width: 1100px) and (hover: hover)'; // All lines stand on one screen, as in the sheet.
    const FIRST_MS = 2800;  // The newest winner, before the lens goes by itself.
    const SCENE_MS = 3300;  // One scene, while it goes.
    const LOAD_MS = 1500;   // The time that the next scene has, before the lens looks again.
    const REST_MS = 80;     // The lens stands still for so long: then the whole scene loads.
    const LEAVE_MS = 260;   // The mouse is gone for so long: then the lens itself is a link again.
    const LATE_MS = 150;    // A cut that needs longer: until it comes the lens is dark, because the scene in it is of another film.
    const FADE_MS = 260;
    const SLIDE_MS = 760;
    const MANY = 24;        // A light with more cuts shows each film once.
    const FIRST_LINES = 4;  // They are in view on a phone when the page opens.
    const EASE = 'cubic-bezier(.22, .78, .2, 1)';
    const later = window.setTimeout.bind(window);

    const density = function () { return Math.min(window.devicePixelRatio || 1, 2); };
    const between = function (low, value, high) { return Math.max(low, Math.min(high, value)); };
    const ease = function (t) { return 1 - Math.pow(1 - t, 3); };

    const ICONS = { play: 'M7 4l13 8-13 8z', pause: 'M6 4h4v16H6zM14 4h4v16h-4z' };

    function create(root) {
        const stage = root.querySelector('[data-llv-stage]');
        const lens = root.querySelector('[data-llv-lens]');
        const go = root.querySelector('[data-llv-go]');
        const screen = root.querySelector('[data-llv-screen]');
        const film = root.querySelector('[data-llv-film]');
        const list = root.querySelector('[data-llv-lines]');
        const lights = root.querySelector('[data-llv-lights]');
        const spoken = root.querySelector('[data-llv-spoken]');
        const words = ['year', 'name', 'race', 'mark'].map(function (part) { return root.querySelector('[data-llv-' + part + ']'); });
        const raw = root.querySelector('[data-llv-data]');
        if (!stage || !lens || !film || !list || !raw || !screen.animate) return null;

        const data = JSON.parse(raw.textContent);
        const address = Atlas.addresses(data);
        const lines = Array.from(list.children);
        const names = lines.map(function (line) { return line.querySelector('.llv-line__name'); });
        const cells = data.lines.map(function (line) { return line[1]; }); // Column, race, film, who, scene of that race.
        const last = data.years.length - 1;
        const wide = window.matchMedia(WIDE);
        const hovers = window.matchMedia('(hover: hover)');
        const controller = new AbortController();
        const on = { signal: controller.signal };

        let line = 0, index = 0;       // What the lens shows: a line, and the place of the winner in it.
        let lit = null;                // The button that lights up some of the winners.
        let sheet = null, bright = []; // The dark sheet of that light, and the winners that it leaves open.
        let stops = [], stop = 0;      // Where the lens goes by itself.
        let playing = false, inView = false, reading = 0;
        let asked = false;             // The visitor pressed Play: then a mouse on the lens does not hold it.
        let timer = 0, resting = 0, leaving = 0, late = 0, shot = 0, slide = 0, look = 0;
        let mouse = null;              // Where the mouse is, while it is on the strips.
        let over = false;              // It is on the lens.
        let whole = null;              // The winner whose whole scene stands in the lens.
        const files = new Map();       // The strips in their own pixels.
        const coming = new Set();      // The lines whose whole strip is on its way.
        let early = true;              // The first look at the page is not complete.
        let button = null;

        /** A picture that does not arrive leaves no empty frame. In the lens the cut of that winner takes its place. */
        root.addEventListener('error', function (event) {
            const img = event.target, one = img.closest && img.closest('.llv-light');
            if (img.tagName !== 'IMG') return;
            if (one) one.classList.remove('has-face');
            (img.closest('.llv-plate') || img).remove();
            if (!screen.firstChild) { whole = null; wash(); }
        }, { capture: true, signal: controller.signal });

        /** A tap leaves a mouse behind that is not there: what moves below that point counts as hovered. */
        const by_mouse = function (event) { return event.pointerType === 'mouse' && hovers.matches; };
        const cell = function () { return cells[line][index]; };
        const width = function () { return screen.offsetWidth * density(); };
        const sliding = function () { return !wide.matches; };
        const pitch = function () { return lines[1].offsetTop - lines[0].offsetTop; };

        /* ---- What stands on the strips ---------------------------------- */

        const shades = el('div', 'llv-weave__shades');
        for (let i = 0; i < 4; i++) shades.appendChild(el('i'));
        const marks = el('div', 'llv-weave__marks');
        const frame = el('i', 'llv-weave__frame');
        const door = el('a', 'llv-weave__door'); // A click on the cut under the mouse opens its race. The lens is the same link for all others.
        door.tabIndex = -1;
        marks.append(frame, door);
        [shades, marks].forEach(function (part) { part.setAttribute('aria-hidden', 'true'); film.appendChild(part); });

        function put(part, at, one) {
            part.style.setProperty('--line', at);
            part.style.setProperty('--col', one[0]);
            const of_year = cells[at].filter(function (other) { return other[0] === one[0]; }); // 2 winners of one year share a cut.
            part.style.setProperty('--part', of_year.indexOf(one));
            part.style.setProperty('--parts', of_year.length);
        }

        /** The other Oscars of the same film. */
        function same() {
            marks.querySelectorAll('.llv-weave__same').forEach(function (one) { one.remove(); });
            const now = cell();
            cells.forEach(function (row, at) {
                row.forEach(function (one) {
                    if (one[2] !== now[2] || one === now) return;
                    const mark = el('i', 'llv-weave__same');
                    put(mark, at, one);
                    marks.prepend(mark);
                });
            });
        }

        /* ---- The lens ---------------------------------------------------- */

        /** The words of one cut, as AAT_Races_Page::said() writes them. */
        function said(at, one) {
            const film_of = data.films[one[2]], race = data.lines[at][0][one[1]], who = one[3] || '', leads = who && race[2];
            return {
                words: [data.years[one[0]], leads ? who : film_of[0], race[0] + (who ? ', ' + (leads ? film_of[0] : who) : ''), film_of[1] > 1 ? film_of[1] + ' Oscars that night' : ''],
                url: race[1] + '#' + data.years[one[0]].slice(0, 4)
            };
        }

        const poster = function (one) { return typeof data.films[one[2]][2] === 'string' && !data.films[one[2]][2].includes(' ') && !one[4]; };
        const scene = function (one) { return poster(one) ? address.face(data.films[one[2]][2], screen.offsetHeight * 2 / 3 * density()) : address.still(one[4] || data.films[one[2]][2], width()); };

        function picture(one) {
            const img = el('img', 'llv-lens__img' + (poster(one) ? ' is-upright' : ''));
            img.alt = '';
            img.src = scene(one);
            return img;
        }

        /**
         * Gives the file of a strip in its own pixels: an image with a choice of files only knows the size in which it
         * is painted. Chrome names that file only when it is there.
         */
        function pixels(img, give) {
            const url = img.currentSrc;
            if (!url) {
                img.loading = 'eager';
                img.addEventListener('load', function () { pixels(img, give); }, { once: true });
                return;
            }
            if (!files.has(url)) {
                const file = new Image();
                file.src = url;
                files.set(url, file);
            }
            const file = files.get(url), here = function () { give(file); };
            if (file.complete && file.naturalWidth) here(); else file.decode().then(here, function () {});
        }

        /**
         * Whether nothing stands on a drawing yet: while Safari decodes a strip for the page, a canvas gets nothing of it,
         * and the next frame has it. The small picture of a single winner comes from another site, so it does not tell.
         */
        function blank(canvas) {
            try { return !canvas.getContext('2d').getImageData(8, 4, 1, 1).data[3]; } catch (error) { return false; }
        }

        /** The cut itself stands in the lens at once, large and soft, until the whole scene is there. */
        function wash() {
            const one = cell(), of_year = cells[line].filter(function (other) { return other[0] === one[0]; }), part = of_year.indexOf(one);
            const own = lines[line].querySelector('[data-llv-cut="' + one[0] + '.' + part + '"]');
            const strip = own || lines[line].querySelector('.llv-line__film');
            const due = function () { return one === cell() && whole !== one; };
            window.clearTimeout(late);
            late = later(function () { if (due()) screen.replaceChildren(); }, LATE_MS);
            if (!strip) return;
            const draw = function (file) {
                if (!due() || !strip.isConnected) return;
                const place = own ? 0 : one[0] - Number(strip.style.getPropertyValue('--at'));
                const count = own ? 1 : Math.round(file.naturalWidth / file.naturalHeight * 1.5); // Each cut is 2 wide and 3 high.
                if (place >= count) { window.clearTimeout(late); screen.replaceChildren(); return; } // It comes with the rest of the strip.
                const wide_cut = file.naturalWidth / count, high = file.naturalHeight / (own ? 1 : of_year.length);
                const part_high = Math.min(high, wide_cut * 9 / 16);
                const canvas = el('canvas');
                canvas.width = 16;
                canvas.height = 9;
                canvas.getContext('2d').drawImage(file, place * wide_cut, (own ? 0 : part * high) + (high - part_high) * .3, wide_cut, part_high, 0, 0, 16, 9);
                if (blank(canvas)) { window.requestAnimationFrame(function () { draw(file); }); return; }
                window.clearTimeout(late);
                screen.replaceChildren(Atlas.enlarge(canvas));
            };
            pixels(strip, draw);
        }

        /** Where the strips slide, a line has only its first cuts (AAT_Races_Page::START). The whole strip takes their place. */
        function fill(one) {
            const start = one.querySelector('.llv-line__start'), first = start && start.querySelector('img');
            if (!first || coming.has(one)) return;
            const strip = first.cloneNode(); // Outside of its <picture> it takes the whole file.
            const done = function () { coming.delete(one); };
            strip.loading = 'eager';
            strip.decoding = 'sync';
            coming.add(one);
            strip.decode().then(function () {
                start.replaceWith(strip);
                done();
                if (one === lines[line] && whole !== cell()) wash();
            }, done);
        }

        const rest = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { rest.unobserve(entry.target); fill(entry.target); } });
        });
        const complete = function () { early = false; lines.forEach(function (one) { rest.observe(one); }); };
        Atlas.complete(complete);
        Atlas.first(root, new Promise(Atlas.complete), controller.signal);
        ['scroll', 'pointerdown'].forEach(function (name) { film.addEventListener(name, complete, { signal: controller.signal, once: true, passive: true }); }); // A hand does not wait for it.

        /** The whole scene. The pictures below it go when it stands. */
        function reveal(slow) {
            const ticket = ++shot, one = cell(), img = picture(one);
            const stand = function () {
                if (ticket !== shot) return;
                whole = one;
                const old = Array.from(screen.children);
                const gone = function () { old.forEach(function (one) { one.remove(); }); };
                screen.append(img);
                if (Atlas.reducedMotion()) { gone(); return; }
                img.animate([{ opacity: .01 }, { opacity: 1 }], { duration: slow ? 800 : FADE_MS, easing: 'ease-out' }).finished.then(gone, gone);
            };
            img.decode().then(stand, function () { if (img.naturalWidth) stand(); else if (ticket === shot) wash(); });
        }

        /** `how` is "soft" when the lens goes by itself and the next scene is here already. */
        function show(at, place, how) {
            const one = cells[at][place], soft = how === 'soft';
            if (at === line && place === index && how !== 'first') return;
            lines[line].classList.remove('is-on');
            line = at;
            index = place;
            whole = how === 'first' && screen.firstChild ? one : null;
            lines[line].classList.add('is-on');
            const now = said(line, one);
            words.forEach(function (part, i) { part.textContent = now.words[i]; });
            fit();
            go.href = door.href = now.url;
            stage.classList.toggle('is-slow', soft);
            stage.classList.toggle('is-late', one[0] > last * .56);
            [lens, shades].forEach(function (part) { part.style.setProperty('--line', line); part.style.setProperty('--col', one[0]); });
            put(frame, line, one);
            put(door, line, one);
            if (sheet) open_up();
            same();
            if (how === 'first') return;
            window.clearTimeout(resting);
            if (soft) { reveal(true); return; }
            shot++; // A scene that is still on its way comes too late.
            wash();
            resting = later(reveal, REST_MS, false);
        }

        /** The winner of a line in this year, or the nearest one. */
        function near(at, column) {
            let best = 0;
            cells[at].forEach(function (one, i) { if (Math.abs(one[0] - column) < Math.abs(cells[at][best][0] - column)) best = i; });
            return best;
        }

        /** A long name that does not fit into its lines, or words that are higher than their field, get smaller letters. */
        function fit() {
            lens.classList.remove('is-long');
            const name = words[1], race = words[2].parentNode, above = words[0].offsetTop < name.offsetTop - 12 ? words[0].offsetHeight : 0;
            lens.classList.toggle('is-long', [name, race].some(function (part) { return part.scrollHeight > part.clientHeight + 2; }) || above + name.offsetHeight + race.offsetHeight > name.parentNode.clientHeight);
        }
        if (document.fonts) document.fonts.ready.then(fit);

        const speak = function () { spoken.textContent = words.map(function (part) { return part.textContent; }).filter(Boolean).join(', '); };

        /* ---- By itself --------------------------------------------------- */

        const waits = function () { return early || coming.size > 0 || document.hidden || !inView || mouse || (over && !asked) || Atlas.touched(); };

        function next() {
            if (waits()) { timer = later(next, 500); return; }
            if (stop + 1 >= stops.length) { halt(); return; }
            const to = stops[stop + 1], started = Date.now(), img = picture(cells[to[0]][to[1]]);
            const ready = function (how) {
                if (!playing) return;
                if (waits()) { timer = later(next, 500); return; }
                stop++;
                step(how);
                timer = later(next, SCENE_MS);
            };
            const wait = later(ready, LOAD_MS, 'quick');
            img.decode().then(function () { window.clearTimeout(wait); if (Date.now() - started < LOAD_MS) ready('soft'); }, function () {});
        }

        /** The lens goes to a stop, and on a phone the strips and the page go with it. */
        function step(how) {
            const to = stops[stop];
            show(to[0], to[1], how);
            if (sliding() && !lit) reading = lines[line].getBoundingClientRect().top; // The page stays where it is.
            if (sliding()) bring(lit !== null);
            if (lit) speak();
        }

        function play(first) {
            window.clearTimeout(timer);
            playing = true;
            label();
            timer = later(next, first);
        }

        function halt() {
            window.clearTimeout(timer);
            playing = asked = false;
            label();
        }

        function label() {
            if (!button) return;
            button.setAttribute('aria-label', playing ? 'Pause' : 'Play');
            button.querySelector('path').setAttribute('d', playing ? ICONS.pause : ICONS.play);
        }

        /** From the newest winner back through the decades: one film of each, always in a race further down. */
        function decades() {
            const first = lights && lights.querySelector('[data-llv-light]');
            const films = new Map();
            (first ? read(first) : []).forEach(function (to) { const key = cells[to[0]][to[1]][2]; films.set(key, (films.get(key) || []).concat([to])); });
            const all = Array.from(films.values());
            return [[0, 0]].concat(all.map(function (own, i) {
                const seen = sliding() ? own.filter(function (to) { return to[0] < FIRST_LINES; }) : own;
                return seen.length ? seen[Math.round((seen.length - 1) * i / Math.max(1, all.length - 1))] : own[0];
            }), [[0, 0]]);
        }

        /* ---- The strips below a finger ----------------------------------- */

        const room = function () { return film.scrollWidth - film.clientWidth; };
        /** The strips lie so that the first year stands at one side of the screen and the oldest at the other. */
        const place_of = function (column) { return room() * column / last; };

        /** The strips slide to the year of the lens. With `page` its line goes to the middle of the free screen, and the lights stay in view. */
        function bring(page) {
            window.cancelAnimationFrame(slide);
            const left = film.scrollLeft, to = place_of(cell()[0]), top = window.scrollY;
            let down = top;
            if (page) {
                const now = lines[line].getBoundingClientRect().top;
                const middle = (floor() + window.innerHeight - pitch()) / 2, end = root.getBoundingClientRect().bottom - window.innerHeight;
                down = Math.max(0, top + Math.min(now - middle, end));
                reading = now + top - down;
            }
            const begin = window.performance.now(), still = Atlas.reducedMotion();
            const run = function (now) {
                const t = still ? 1 : ease(between(0, (now - begin) / SLIDE_MS, 1));
                film.scrollLeft = left + (to - left) * t;
                if (page) window.scrollTo({ top: top + (down - top) * t, behavior: 'instant' });
                slide = t < 1 ? window.requestAnimationFrame(run) : 0;
            };
            run(begin);
        }

        /** Where the first line stands that the lens leaves free, when the page has moved: below it, or beside it below the header. */
        const floor = function () { return (parseFloat(window.getComputedStyle(lens).top) || 0) + (film.offsetLeft > 0 ? 0 : lens.offsetHeight); };

        function follow() {
            look = 0;
            if (!sliding() || slide || !inView) return;
            const top = list.getBoundingClientRect().top, high = pitch();
            const at = between(0, Math.floor((Math.max(floor(), reading) + high / 2 - top) / high), lines.length - 1);
            const column = Math.round(film.scrollLeft / Math.max(1, room()) * last);
            if (at === line && Math.abs(cell()[0] - column) < 1) return;
            halt();
            show(at, near(at, column), 'quick');
        }

        const ask = function () { if (!look) look = window.requestAnimationFrame(follow); };
        film.addEventListener('scroll', ask, on);
        window.addEventListener('scroll', function () { if (inView) ask(); }, { signal: controller.signal, passive: true });

        /** The line and the winner at a point of the screen. */
        function under(x, y) {
            const box = list.getBoundingClientRect(), left = names[0].getBoundingClientRect();
            const at = between(0, Math.floor((y - box.top) / pitch()), lines.length - 1);
            if (x < left.right) return [at, near(at, cell()[0])]; // On a name: this race in the same year.
            const strip = lines[at].querySelector('.llv-line__strip').getBoundingClientRect();
            const column = between(0, Math.floor((x - strip.left) / strip.width * (last + 1)), last);
            const first = near(at, column), two = cells[at].filter(function (one) { return one[0] === cells[at][first][0]; }).length;
            return [at, first + (two > 1 ? between(0, Math.floor((y - strip.top) / strip.height * two), two - 1) : 0)];
        }

        /* ---- Mouse, finger, keys ----------------------------------------- */

        const use = function () { halt(); window.cancelAnimationFrame(slide); slide = 0; };

        film.addEventListener('pointermove', function (event) {
            if (!by_mouse(event)) return;
            window.clearTimeout(leaving);
            mouse = [event.clientX, event.clientY];
            if (playing) halt();
            stage.classList.add('is-used');
            const to = under(event.clientX, event.clientY);
            show(to[0], to[1], 'quick');
        }, on);

        lens.addEventListener('pointerenter', function (event) { over = by_mouse(event); }, on);
        lens.addEventListener('pointerleave', function () { over = false; }, on);

        film.addEventListener('pointerleave', function () {
            window.clearTimeout(leaving);
            leaving = later(function () { mouse = null; stage.classList.remove('is-used'); }, LEAVE_MS);
        }, on);

        const hold = function () { window.cancelAnimationFrame(slide); slide = 0; };
        ['pointerdown', 'wheel'].forEach(function (name) { document.addEventListener(name, hold, { signal: controller.signal, capture: true, passive: true }); }); // Nothing pulls against a hand.
        film.addEventListener('pointerdown', use, on);
        film.addEventListener('wheel', function (event) { if (event.deltaX) use(); }, { signal: controller.signal, passive: true });

        film.addEventListener('click', function (event) {
            if (event.target.closest('a')) return;
            const to = under(event.clientX, event.clientY);
            reading = lines[to[0]].getBoundingClientRect().top;
            show(to[0], to[1], 'quick');
            if (sliding()) bring(false);
        }, on);

        list.addEventListener('focusin', function (event) {
            const at = names.indexOf(event.target);
            if (at < 0 || !event.target.matches(':focus-visible')) return;
            use();
            show(at, near(at, cell()[0]), 'quick');
            if (sliding()) bring(false);
        }, on);

        list.addEventListener('focusout', function (event) {
            const at = names.indexOf(event.target);
            if (at >= 0) names[at].href = data.lines[at][0][0][1];
        }, on);

        list.addEventListener('keydown', function (event) {
            const at = names.indexOf(event.target);
            const to = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: at < 0 ? 0 : cells[at].length - 1 }[event.key];
            if (at < 0 || to === undefined || event.metaKey || event.ctrlKey || event.altKey) return;
            event.preventDefault();
            use();
            show(at, between(0, to, cells[at].length - 1), 'quick');
            names[at].href = go.href; // Enter opens the year that the lens shows.
            if (sliding()) bring(false);
            speak();
        }, on);

        root.addEventListener('keydown', function (event) { if (event.key === 'Escape' && lit) { event.preventDefault(); shine(null); } }, on);

        /* ---- Lights ------------------------------------------------------ */

        const read = function (one) { return one.dataset.llvLight.split(' ').map(function (to) { return to.split('.').map(Number); }); };

        /** The dark sheet has a hole for each lit winner, and for the one in the lens. Its points are parts of the whole, so it fits every screen. */
        function open_up() {
            const places = bright.some(function (to) { return to[0] === line && to[1] === index; }) ? bright : bright.concat([[line, index]]);
            const x = function (column) { return 'calc(' + column + ' * var(--cut))'; };
            const y = function (at, part) { return 'calc(' + at + ' * var(--pitch) + ' + part + ' * var(--tall))'; };
            const points = ['0 0', '100% 0', '100% 100%', '0 100%', '0 0'];
            places.forEach(function (to) {
                const one = cells[to[0]][to[1]], of_year = cells[to[0]].filter(function (other) { return other[0] === one[0]; });
                const part = of_year.indexOf(one), top = y(to[0], part / of_year.length), end = y(to[0], (part + 1) / of_year.length);
                points.push(x(one[0]) + ' ' + top, x(one[0] + 1) + ' ' + top, x(one[0] + 1) + ' ' + end, x(one[0]) + ' ' + end, x(one[0]) + ' ' + top, '0 0');
            });
            sheet.style.clipPath = 'polygon(evenodd, ' + points.join(', ') + ')';
        }

        function shine(one, atOnce) {
            const old = Array.from(shades.querySelectorAll('.llv-weave__night'));
            const moves = !Atlas.reducedMotion();
            use();
            lit = one;
            lights.querySelectorAll('[data-llv-light]').forEach(function (other) { other.setAttribute('aria-pressed', String(other === one)); });
            stage.classList.toggle('is-lit', !!one);
            old.forEach(function (last_one) {
                const gone = function () { last_one.remove(); };
                if (moves) last_one.animate([{ opacity: 1 }, { opacity: .01 }], { duration: 420, fill: 'forwards' }).finished.then(gone, gone); else gone();
            });
            sheet = null;
            if (!one) return;
            const all = read(one), seen = new Set();
            sheet = el('div', 'llv-weave__night');
            bright = all;
            open_up();
            shades.appendChild(sheet);
            if (moves && !atOnce) sheet.animate([{ opacity: .01 }, { opacity: 1 }], { duration: 420 });
            stops = all.length <= MANY ? all : all.filter(function (to) { const key = cells[to[0]][to[1]][2]; return seen.has(key) ? false : seen.add(key); });
            stops = stops.slice().sort(function (a, b) { return cells[a[0]][a[1]][0] - cells[b[0]][b[1]][0] || a[0] - b[0]; });
            stop = 0;
            reading = 0;
            if (atOnce) return;
            const top = stage.getBoundingClientRect().top;
            if (!sliding() && (top < 68 || lens.getBoundingClientRect().bottom > window.innerHeight)) stage.scrollIntoView({ block: 'center', behavior: moves ? 'smooth' : 'instant' });
            step('quick');
            if (moves) play(SCENE_MS);
        }

        if (lights) {
            lights.hidden = false;
            lights.addEventListener('click', function (event) {
                const one = event.target.closest('[data-llv-light]');
                if (one) shine(one === lit ? null : one);
            }, on);
        }

        /* ---- Start ------------------------------------------------------- */

        if (!Atlas.reducedMotion()) {
            button = el('button', 'llv-lens__play');
            button.type = 'button';
            button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path/></svg>';
            button.addEventListener('click', function () {
                if (playing) { halt(); return; }
                if (!lit && (!stops.length || stop + 1 >= stops.length)) { stops = decades(); stop = 0; }
                if (lit && stop + 1 >= stops.length) stop = -1;
                window.clearTimeout(leaving);
                mouse = null;
                playing = asked = true;
                label();
                next();
            }, on);
            lens.appendChild(button);
            lens.classList.add('has-play');
        }

        const memory = Atlas.memory('lunara-races'), left = memory.read();
        show(0, 0, 'first');
        root.querySelectorAll('img[src]').forEach(function (img) { if (img.complete && !img.naturalWidth) img.dispatchEvent(new Event('error')); }); // It failed before this script came.
        stops = decades();
        const watch = new IntersectionObserver(function (entries) { inView = entries[entries.length - 1].isIntersecting; }, { rootMargin: '-68px 0px 0px' });
        watch.observe(stage);
        /** The strips are wider or narrower than before, for example on a phone that the visitor turned: the winner of the lens stays in view. */
        const turned = new ResizeObserver(function () {
            if (film.clientWidth === across) return;
            across = film.clientWidth;
            fit();
            hold();
            if (!sliding()) return;
            const at = lines[line].getBoundingClientRect().top;
            reading = at < window.innerHeight - pitch() ? at : 0;
            film.scrollLeft = place_of(cell()[0]);
            if (lit) bring(true);
        });
        let across = film.clientWidth;
        turned.observe(film);
        if (left.line >= 0 && cells[left.line] && cells[left.line][left.index]) { // The way back: everything stands as the visitor left it.
            if (left.light >= 0 && lights) shine(lights.querySelectorAll('[data-llv-light]')[left.light], true);
            show(left.line, left.index, 'quick');
            reading = left.reading; // The page stands where it was: then the same line stands there.
            if (sliding()) film.scrollLeft = place_of(cell()[0]);
            memory.stand(left);
        } else if (button) {
            play(FIRST_MS);
        }
        window.addEventListener('pagehide', function () {
            memory.write({ line: line, index: index, reading: reading, light: lit ? Array.from(lights.querySelectorAll('[data-llv-light]')).indexOf(lit) : -1 });
        }, on);

        return function () {
            halt();
            window.clearTimeout(resting);
            window.clearTimeout(leaving);
            window.clearTimeout(late);
            window.cancelAnimationFrame(slide);
            window.cancelAnimationFrame(look);
            shot++;
            watch.disconnect();
            rest.disconnect();
            turned.disconnect();
            controller.abort();
            shades.remove();
            marks.remove();
            if (button) button.remove();
        };
    }

    window.LunaraLedgerRaces = { create: create };
    Atlas.register('ledger-races', '[data-ledger-weave]', create);
})();
