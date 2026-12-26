/*
 * The page of one ceremony: the scenes of the stage, and the two views of the record.
 *
 * Every race waits in a <template> the server printed (includes/class-aat-ceremony-page.php).
 * To change the scene, the script puts the next race in the place of the last one and lets
 * each picture travel from where it stood: a film that is nominated again keeps its picture
 * and moves to its new place. The way is transform and opacity only.
 *
 * A race has two moments. First its nominees stand side by side. Then the winner comes
 * forward. By itself the stage goes through the night once, while it is in view, and it
 * stops at the first use. A race without a winner yet keeps its nominees side by side.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas || window.LunaraLedgerCeremony) return;

    const el = Atlas.el;
    const LINE_UP_MS = 1500;  // The nominees stand side by side.
    const WINNER_MS = 3700;   // The winner stands in the middle.
    const BRIEF_MS = 950;     // The nominees, when the visitor asked for this race.
    const TRAVEL_MS = 780;
    const LEAVE_MS = 260;
    const LOAD_MS = 1600;     // The time that the pictures of the next race have, before the stage looks again.
    const ASK_MS = 350;       // The longest wait for them, when the visitor asked for this race.
    const EASE = 'cubic-bezier(.22, .78, .2, 1)';
    const SWIPE_PX = 44;
    const EDGE_PX = 16;       // The nominees keep this distance from the sides of a phone.

    /** `left` is what the visitor left here before the way back, or an empty object. */
    function stage(root, left) {
        const scene = root.querySelector('[data-llv-scene]');
        const steps = Array.from(root.querySelectorAll('[data-llv-step]'));
        const strip = root.querySelector('[data-llv-steps]');
        const player = root.querySelector('[data-llv-player]');
        const play = root.querySelector('[data-llv-play]');
        const spoken = root.querySelector('[data-llv-spoken]');
        const data = root.querySelector('[data-llv-pictures]');
        if (!scene || !steps.length || !player || !play || !data || !scene.animate) return null;

        const pictures = JSON.parse(data.textContent);
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const last = steps.length - 1;
        const waiting = new Map(); // Index => a race whose pictures load.
        let at = 0, want = 0, playing = false, started = false, inView = false, timer = 0, ticket = 0, watch = null, sizes = null, swiped = false;

        /* ---- Pictures ------------------------------------------------- */

        const cast = function () { return scene.querySelector('.llv-cast'); };
        const tiles = function () { return Array.from(scene.querySelectorAll('.llv-cast__tile')); };
        const picture = function (tile) { return tile.querySelector('.llv-cast__picture'); };

        /** Gives the pictures of a scene their addresses. Until then nothing of it loads. */
        function dress(part, width) {
            part.querySelectorAll('img[data-llv-picture]').forEach(function (img) {
                const known = pictures[img.dataset.llvPicture];
                if (!known) return;
                const wide = Math.ceil(img.closest('.llv-cast__inset') ? width / 3 : width);
                // A picture that is on the screen only changes to a larger file. To set its address again would empty it for a moment.
                if (known[1] && !(parseFloat(img.sizes) >= wide)) img.sizes = wide + 'px';
                if (img.hasAttribute('src')) return;
                if (known[1]) img.srcset = known[1];
                img.addEventListener('error', function () {
                    img.closest('.llv-plate').classList.add('is-bare'); // No picture, no box.
                    img.remove();
                }, { once: true });
                img.src = known[0];
            });
        }

        /** Takes a race out of its template and loads its pictures. importNode, because an element that still belongs to a template loads nothing. */
        function prepare(index) {
            if (!waiting.has(index)) {
                const part = document.importNode(steps[index].parentNode.querySelector('template').content, true);
                dress(part, reach());
                waiting.set(index, { part: part, loads: Promise.all(Array.from(part.querySelectorAll('img[src]')).map(function (img) {
                    return img.decode ? img.decode().catch(function () {}) : null;
                })) });
            }
            return waiting.get(index);
        }

        /** Resolves when the pictures of a race can stand on the screen at once, or after a short wait. */
        function ready(index, longest) {
            return Promise.race([prepare(index).loads, new Promise(function (resolve) { window.setTimeout(resolve, longest); })]);
        }

        /** A picture of this race is still on its way. One that fails is gone, so it holds nothing. */
        function loading(index) {
            return Array.from(prepare(index).part.querySelectorAll('img[src]')).some(function (img) { return !img.complete; });
        }

        const following = function () { return at === last ? 0 : at + 1; };

        /** The width a winner takes here, for the choice of the file. */
        function reach() {
            const won = scene.querySelector('.llv-cast:not(.is-open) .is-won .llv-cast__picture');
            if (won) sizes = won.offsetWidth;
            return sizes || 300;
        }

        /* ---- Light ---------------------------------------------------- */

        /** The colours of the winner's picture on the wall behind it: the picture itself, a few pixels large. */
        function light() {
            const img = scene.querySelector('.is-won .llv-plate__img');
            const old = root.querySelectorAll('.llv-night__light');
            old.forEach(function (canvas) {
                canvas.classList.remove('is-on');
                window.setTimeout(function () { canvas.remove(); }, 1300);
            });
            if (!img) return;
            const paint = function () {
                if (!img.naturalWidth || !scene.contains(img)) return;
                const small = el('canvas');
                const canvas = el('canvas', 'llv-night__light');
                small.width = 5; small.height = 4;
                canvas.width = 40; canvas.height = 32;
                canvas.setAttribute('aria-hidden', 'true');
                const from = small.getContext('2d'), to = canvas.getContext('2d');
                from.imageSmoothingQuality = to.imageSmoothingQuality = 'high';
                from.drawImage(img, 0, 0, 5, 4);
                to.drawImage(small, 0.5, 0.5, 4, 3, 0, 0, 40, 32);
                root.insertBefore(canvas, root.firstChild);
                canvas.getBoundingClientRect(); // It starts dark and fades in.
                canvas.classList.add('is-on');
            };
            if (img.complete && img.naturalWidth) paint();
            else img.addEventListener('load', paint, { once: true, signal: controller.signal });
        }

        /* ---- Moving --------------------------------------------------- */

        function places() {
            const seen = new Map();
            tiles().forEach(function (tile) {
                const style = window.getComputedStyle(tile);
                seen.set(tile.dataset.llvTile, { tile: tile, rect: picture(tile).getBoundingClientRect(), hidden: style.visibility === 'hidden', depth: parseInt(style.zIndex, 10) || 0 });
            });
            return seen;
        }

        function rest() {
            tiles().forEach(function (tile) {
                picture(tile).getAnimations().forEach(function (animation) { animation.cancel(); });
            });
        }

        /** Every picture travels from its old place to its new one. A new one arrives from below. */
        function travel(before) {
            const all = tiles(), gap = Math.min(40, 260 / all.length);
            let fresh = 0;
            all.forEach(function (tile) {
                const box = picture(tile);
                const now = box.getBoundingClientRect();
                const old = before.get(tile.dataset.llvTile);
                if (!now.width) return;
                if (old && !old.hidden && old.rect.width) {
                    box.animate([
                        { transform: 'translate(' + (old.rect.left - now.left) + 'px,' + (old.rect.top - now.top) + 'px) scale(' + old.rect.width / now.width + ')' },
                        { transform: 'none' }
                    ], { duration: TRAVEL_MS, easing: EASE });
                } else {
                    const opacity = window.getComputedStyle(box).opacity;
                    box.animate([{ opacity: 0.01, transform: 'translateY(28px) scale(.96)' }, { opacity: opacity, transform: 'none' }],
                        { duration: TRAVEL_MS * .8, delay: gap * fresh++, easing: EASE, fill: 'backwards' });
                }
            });
        }

        /** What is not in the next race goes out where it stands: pictures, and the words of the last race. */
        function leave(before, staying) {
            const frame = scene.getBoundingClientRect();
            const out = function (part, rect, strength, to, time) {
                const ghost = el('span', 'llv-night__ghost');
                ghost.setAttribute('aria-hidden', 'true');
                ghost.style.cssText = 'left:' + (rect.left - frame.left) + 'px;top:' + (rect.top - frame.top) + 'px;width:' + rect.width + 'px;height:' + rect.height + 'px';
                ghost.appendChild(part);
                scene.appendChild(ghost);
                ghost.animate([{ opacity: strength, transform: 'none' }, { opacity: 0, transform: to }], { duration: time, easing: 'ease-in', fill: 'forwards' })
                    .finished.then(function () { ghost.remove(); }, function () { ghost.remove(); });
            };
            // The one in front goes last, so on a phone the winner still covers the others while all of them fade.
            Array.from(before).sort(function (a, b) { return a[1].depth - b[1].depth; }).forEach(function (entry) {
                const old = entry[1];
                if (staying.has(entry[0]) || old.hidden || !old.rect.width) return;
                out(old.tile.querySelector('.llv-plate'), old.rect, old.tile.classList.contains('is-won') || cast().classList.contains('is-open') ? 1 : .6, 'scale(.94)', LEAVE_MS);
            });
            scene.querySelectorAll('.llv-night__race, .llv-night__words:not(.is-waiting)').forEach(function (words) {
                out(words, words.getBoundingClientRect(), 1, 'none', LEAVE_MS * .6);
            });
        }

        /** The nominees side by side, as large as the stage allows. */
        function lineUp(list) {
            const count = list.children.length;
            const style = window.getComputedStyle(list);
            const gap = parseFloat(style.columnGap) || 12;
            const full = list.clientWidth, wide = full - 2 * EDGE_PX, tall = parseFloat(style.height);
            let best = 0, across = 1;
            for (let columns = 1; columns <= count; columns++) {
                const rows = Math.ceil(count / columns);
                const words = rows === 1 ? 64 : 0; // One row has room for the names.
                const size = Math.min((wide - (columns - 1) * gap) / columns, ((tall - (rows - 1) * gap) / rows - words) * 2 / 3);
                if (size > best) { best = size; across = columns; }
            }
            best = Math.floor(Math.min(best, tall * .52));
            const rows = Math.ceil(count / across);
            // The edges leave room for exactly this number in a row or a column, or the last one would go to a line of its own.
            const edge = function (length, number, size) { return Math.max(0, Math.floor((length - number * size - (number - 1) * gap) / 2) - 1) + 'px'; };
            const down = style.flexDirection === 'column' && rows > 1;
            list.style.setProperty('--open', best + 'px');
            list.style.paddingInline = down ? '' : edge(full, across, best);
            list.style.paddingBlock = down ? edge(tall, rows, best * 1.5) : '';
            list.classList.toggle('is-named', rows === 1);
        }

        /** Puts race `index` on the stage. `open` shows its nominees first; without it the winner stands there at once. */
        function show(index, open, moves) {
            const before = places();
            const held = scene.contains(document.activeElement); // The keyboard keeps its place on the stage.
            const width = reach();
            rest();
            scene.querySelectorAll('.llv-night__ghost').forEach(function (ghost) { ghost.remove(); });
            const next = prepare(index).part;
            waiting.delete(index);
            const staying = new Set();
            next.querySelectorAll('.llv-cast__tile').forEach(function (tile) {
                const key = tile.dataset.llvTile;
                staying.add(key);
                const old = before.get(key);
                const plate = old && old.tile.querySelector('.llv-cast__picture > .llv-plate');
                // The picture that is on the screen stays on the screen.
                if (plate) picture(tile).replaceChild(plate, picture(tile).querySelector('.llv-plate'));
            });
            dress(next, width);
            const list = next.querySelector('.llv-cast');
            const words = next.querySelector('.llv-night__words');
            if (open) { list.classList.add('is-open'); words.classList.add('is-waiting'); }
            const apart = list.classList.contains('is-open');
            scene.classList.toggle('is-moving', moves);
            const old = Array.from(scene.childNodes);
            if (moves) leave(before, staying);
            old.forEach(function (node) { if (node.parentNode === scene) node.remove(); });
            scene.insertBefore(next, scene.firstChild);
            if (apart) lineUp(list);
            if (moves) travel(before);
            at = want = index;
            mark(!moves);
            links();
            if (held) scene.querySelector('.llv-night__race-link').focus({ preventScroll: true });
            if (!open) settled();
        }

        /** The winner stands. The light changes, and the next race loads while the visitor looks. */
        function settled() {
            light();
            if (started) prepare(following());
        }

        /** The winner comes forward. */
        function reveal() {
            const list = cast();
            if (!list.classList.contains('is-open')) return;
            scene.querySelector('.llv-night__words').classList.remove('is-waiting');
            if (list.querySelector('.is-won')) {
                const before = places();
                rest();
                list.classList.remove('is-open', 'is-named');
                list.style.padding = '';
                if (!Atlas.reducedMotion()) travel(before);
            }
            settled();
        }

        /** The small picture of the race that stands on the stage, or that the visitor asked for a moment ago. */
        function mark(atOnce) {
            steps.forEach(function (step, index) {
                if (index === want) step.setAttribute('aria-current', 'true'); else step.removeAttribute('aria-current');
            });
            const now = steps[want].parentNode;
            strip.scrollTo({ left: now.offsetLeft - (strip.clientWidth - now.offsetWidth) / 2, behavior: atOnce || Atlas.reducedMotion() ? 'instant' : 'smooth' });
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
            root.classList.toggle('is-playing', playing);
        }

        /* ---- Playing -------------------------------------------------- */

        const waits = function () { return document.hidden || !inView || Atlas.touched(); };

        function next() {
            window.clearTimeout(timer);
            if (!playing) return;
            if (waits()) { timer = window.setTimeout(next, 400); return; }
            const mine = ++ticket;
            const index = want === at ? following() : want;
            ready(index, LOAD_MS).then(function () {
                if (mine !== ticket || !playing) return;
                // On a slow connection the winner stays until the next race has its pictures.
                if (waits() || loading(index)) { timer = window.setTimeout(next, 400); return; }
                show(index, true, !Atlas.reducedMotion());
                timer = window.setTimeout(function () {
                    if (!playing) return;
                    reveal();
                    if (at === 0) { stop(); play.textContent = 'Play again'; return; } // The night ends where it began.
                    timer = window.setTimeout(next, WINNER_MS);
                }, LINE_UP_MS);
            });
        }

        function start(wait) {
            window.clearTimeout(timer);
            ticket++;
            started = true;
            playing = true;
            links();
            play.textContent = 'Pause';
            if (want === at && cast().querySelector('.is-won') && cast().classList.contains('is-open')) {
                reveal(); // The visitor asked for this race a moment ago, so its winner comes first.
                wait = WINNER_MS;
            }
            const early = function () { prepare(want === at ? following() : want); };
            // The first pictures of the page come first.
            if (document.readyState === 'complete') early(); else window.addEventListener('load', early, { once: true, signal: controller.signal });
            timer = window.setTimeout(next, wait);
        }

        function stop() {
            started = true;
            ticket++;
            window.clearTimeout(timer);
            if (!playing) return;
            playing = false;
            reveal();
            links();
            play.textContent = 'Play';
        }

        /** The visitor asked for this race: its nominees for a moment, then the winner. */
        function ask(index) {
            stop();
            want = index;
            mark();
            const mine = ++ticket;
            const moves = !Atlas.reducedMotion();
            const go = function () {
                if (mine !== ticket) return;
                show(index, moves, moves);
                if (moves) timer = window.setTimeout(reveal, BRIEF_MS);
                spoken.textContent = steps[index].title;
            };
            ready(index, ASK_MS).then(go);
        }

        const turn = function (by) { ask((want + by + steps.length) % steps.length); };

        /* ---- Room ----------------------------------------------------- */

        /** The words of every race need another height. The largest one is kept, so the page below never moves. */
        function room() {
            const sheet = el('div', 'llv-night__room');
            sheet.setAttribute('aria-hidden', 'true');
            steps.forEach(function (step) {
                sheet.appendChild(step.parentNode.querySelector('template').content.querySelector('.llv-night__words').cloneNode(true));
            });
            scene.appendChild(sheet);
            const most = Math.max.apply(null, Array.from(sheet.children).map(function (words) { return words.offsetHeight; }));
            sheet.remove();
            root.style.setProperty('--words', Math.ceil(most) + 'px');
        }

        /* ---- Events --------------------------------------------------- */

        root.addEventListener('click', function (event) {
            const step = event.target.closest('[data-llv-step]');
            const button = event.target.closest('button');
            if (swiped) { event.preventDefault(); swiped = false; return; }
            if (step) {
                event.preventDefault();
                ask(Number(step.dataset.llvStep));
            } else if (button === play) {
                if (playing) { stop(); return; }
                // On a phone that lies on its side the button and the stage do not fit on one screen.
                if (!inView) scene.scrollIntoView({ block: 'center', behavior: Atlas.reducedMotion() ? 'instant' : 'smooth' });
                start(at === last || play.textContent !== 'Play' ? 0 : 200);
            } else if (button && button.dataset.llvTurn) {
                turn(Number(button.dataset.llvTurn));
            } else if (playing && scene.contains(event.target)) {
                event.preventDefault(); // The names are links again after stop(), and this tap asked for a pause only.
                stop(); // The stage is a second Pause button.
            }
        }, on);

        root.addEventListener('keydown', function (event) {
            if ((event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') || event.altKey || event.ctrlKey || event.metaKey) return;
            event.preventDefault();
            const by = event.key === 'ArrowRight' ? 1 : -1;
            const onStep = event.target.closest('[data-llv-step]');
            if (onStep) want = Number(onStep.dataset.llvStep); // From a small picture the way goes to the one beside it.
            turn(by);
            if (onStep) steps[want].focus({ preventScroll: true });
        }, on);

        // A finger that goes sideways turns to the next race. Up and down stays with the page.
        let from = null;
        scene.addEventListener('pointerdown', function (event) {
            swiped = false;
            from = event.pointerType === 'mouse' || !event.isPrimary ? null : { x: event.clientX, y: event.clientY, id: event.pointerId }; // 2 fingers zoom.
        }, on);
        scene.addEventListener('pointerup', function (event) {
            if (!from || from.id !== event.pointerId) return;
            const x = event.clientX - from.x, y = event.clientY - from.y;
            from = null;
            if (Math.abs(x) < SWIPE_PX || Math.abs(x) < Math.abs(y) * 1.3) return;
            swiped = true;
            window.setTimeout(function () { swiped = false; }, 60);
            turn(x < 0 ? 1 : -1);
        }, on);
        scene.addEventListener('pointercancel', function () { from = null; }, on);

        let frame = 0;
        const resized = function () {
            window.cancelAnimationFrame(frame);
            frame = window.requestAnimationFrame(function () {
                room();
                const list = cast();
                if (list.classList.contains('is-open')) { list.style.padding = ''; lineUp(list); }
            });
        };
        window.addEventListener('resize', resized, on);

        /* ---- Mount ---------------------------------------------------- */

        player.hidden = false;
        room();
        if (left.race > 0 && left.race <= last) {
            show(left.race, false, false);
        } else {
            if (cast().classList.contains('is-open')) lineUp(cast());
            light();
        }
        if (left.rests) { started = true; play.textContent = 'Play'; } // The visitor stopped the night before.
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { if (!controller.signal.aborted) room(); });
        if (window.IntersectionObserver) {
            watch = new IntersectionObserver(function (entries) {
                inView = entries[entries.length - 1].isIntersecting;
                // It starts by itself when most of the stage is there, and only once.
                if (inView && !started && !Atlas.reducedMotion()) start(WINNER_MS);
            }, { threshold: 0.5 });
            watch.observe(scene);
        }

        return {
            state: function () { return { race: want, rests: started && !playing }; },
            dispose: function () {
                window.clearTimeout(timer);
                window.cancelAnimationFrame(frame);
                ticket++;
                playing = false;
                controller.abort();
                if (watch) watch.disconnect();
            }
        };
    }

    /** By race or by film, and the race an address asks for. */
    function record(root, left) {
        const views = root.querySelector('[data-llv-views]');
        const parts = Array.from(root.querySelectorAll('[data-llv-part]'));
        const folds = Array.from(root.querySelectorAll('details'));
        const controller = new AbortController();
        const on = { signal: controller.signal };

        function choose(view) {
            parts.forEach(function (part) { part.hidden = part.dataset.llvPart !== view; });
            views.querySelectorAll('[data-llv-view]').forEach(function (button) {
                button.setAttribute('aria-pressed', String(button.dataset.llvView === view));
            });
        }

        function open() {
            const id = window.location.hash.slice(1);
            const place = id && document.getElementById(id); // A race, or one award inside the line of the honorary ones.
            const fold = place && root.contains(place) && place.closest('details');
            if (!fold) return;
            choose('races');
            fold.open = true;
            place.scrollIntoView({ block: 'start', behavior: 'instant' });
        }

        views.hidden = false;
        views.addEventListener('click', function (event) {
            const button = event.target.closest('[data-llv-view]');
            if (button) choose(button.dataset.llvView);
        }, on);
        window.addEventListener('hashchange', open, on);
        // A second tap on the same address changes nothing in it, so no hashchange comes.
        document.addEventListener('click', function (event) {
            const link = event.target.closest('a[href^="#"]');
            if (link && !event.defaultPrevented && link.hash === window.location.hash) open();
        }, on);
        if (left.view) {
            // The browser goes to the old place on the page by itself, so the page needs its old height.
            choose(left.view);
            folds.forEach(function (fold, index) { fold.open = left.folds.includes(index); });
        } else {
            open();
        }
        return {
            state: function () {
                return {
                    view: parts.find(function (part) { return !part.hidden; }).dataset.llvPart,
                    folds: Array.from(folds.keys()).filter(function (index) { return folds[index].open; })
                };
            },
            dispose: function () { controller.abort(); }
        };
    }

    /**
     * What the visitor left on this page, for the way back. A browser that keeps the whole page does
     * not need it, but no browser keeps the page of a person who is logged in.
     */
    const memory = {
        key: 'lunara-ceremony:' + window.location.pathname,
        read: function () {
            const way = window.performance.getEntriesByType('navigation')[0];
            if (!way || way.type !== 'back_forward') return {};
            try { return JSON.parse(window.sessionStorage.getItem(memory.key)) || {}; } catch (error) { return {}; }
        },
        write: function (state) {
            try { window.sessionStorage.setItem(memory.key, JSON.stringify(state)); } catch (error) { /* The visitor allows no storage. */ }
        }
    };

    function create(page) {
        const row = page.querySelector('[data-llv-time]');
        const now = row && row.querySelector('[aria-current]');
        if (now && !row.scrollLeft) row.scrollLeft = now.offsetLeft - (row.clientWidth - now.offsetWidth) / 2;
        const night = page.querySelector('[data-ledger-night]');
        const full = page.querySelector('[data-ledger-record]');
        const left = memory.read();
        const parts = [night && stage(night, left), full && record(full, left)].filter(Boolean);
        const keep = function () { memory.write(Object.assign.apply(null, [{}].concat(parts.map(function (part) { return part.state(); })))); };
        window.addEventListener('pagehide', keep);
        return function () {
            window.removeEventListener('pagehide', keep);
            parts.forEach(function (part) { part.dispose(); });
        };
    }

    window.LunaraLedgerCeremony = { create: create };
    Atlas.register('ledger-ceremony', '.llv-ceremony', create);
})();
