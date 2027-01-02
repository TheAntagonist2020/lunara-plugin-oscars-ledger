/*
 * The page of one film, person or company (includes/class-aat-entity-page.php).
 *
 * Every nomination is in the page already, with its words, its race and its links. This script
 * shows one at a time: a finger or the mouse moves through the strip as through a film, a new
 * scene rises out of its slice, and the light of the scene falls into the page. The pictures of
 * a nomination load when its turn comes. Until then the small picture of its slice stands in.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas) return;

    const STAY = 5200;          // A nomination stays so long when the page turns by itself.
    const OPENING = 820;        // The way of a scene from its slice to the full width.
    const PATIENCE = 900;       // So long a scene waits for its large picture. Then the small one goes first.
    const REST = 140;           // A finger that stays so long on a slice wants to see it well, with its faces.
    const EDGE = 24;            // The way back of the browser starts at the edge of a phone.
    /* Where the camera goes in a film with one still: size, and the point it looks at in percent. */
    const CAMERA = [[1.12, 26, 24], [1.36, 76, 30], [1.26, 50, 12], [1.3, 24, 66], [1.42, 62, 56], [1.2, 82, 20], [1.46, 46, 34], [1.28, 74, 66], [1.38, 18, 50]];

    const make = Atlas.el;

    /**
     * The addresses of all pictures of the page, by the width of their frame. A screen with 3 pixels for each point gets
     * 2 of them, as `sizes` in class-aat-entity-page.php says. A file may be 5 of 100 too narrow: nobody sees that.
     */
    function addresses(data) {
        const from = Atlas.addresses(data), density = Math.min(window.devicePixelRatio || 1, 2) * 0.95;
        return {
            face: function (id, box) { return from.face(id, box * density); },
            still: function (key, box) { return from.scene(key, box * density); },
            soft: from.soft
        };
    }

    /** Calls `done` when a loaded picture stands on the screen. */
    function painted(img, done) {
        const next = function () {
            const watch = new IntersectionObserver(function () { watch.disconnect(); done(); });
            watch.observe(img);
        };
        img.decode ? img.decode().then(next, next) : next();
    }

    function create(root) {
        const show = root.querySelector('[data-ledger-show]');
        const source = show && root.querySelector('[data-llv-pictures]');
        if (!source) return function () {};
        const data = JSON.parse(source.textContent);
        const at = addresses(data);
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const quiet = { signal: controller.signal, passive: true };

        const screen = show.querySelector('[data-llv-screen]');
        const reel = show.querySelector('[data-llv-reel]');
        const slices = reel ? Array.from(reel.querySelectorAll('[data-llv-go]')) : [];
        const noms = Array.from(show.querySelectorAll('[data-llv-nom]'));
        const player = show.querySelector('[data-llv-player]');
        const spoken = show.querySelector('[data-llv-spoken]');
        const count = noms.length;
        let index = noms.findIndex(function (nom) { return !nom.hidden; });
        let playing = null; // Until the first scene is there, or until the visitor does something.
        let visible = true, timer = 0, resting = 0, dressing = 0, ticket = 0;

        /* ---- Pictures ------------------------------------------------- */

        const lost = new Set(); // The pictures that did not arrive. Their frames are hidden until they do.
        const frame = function (img) { return img.closest('.llv-nom__faces li, .llv-band__picture, .llv-show__face') || img; };

        /** A picture that does not arrive leaves no empty frame: the words beside it stand alone. */
        function lose(img) {
            lost.add(img);
            frame(img).hidden = true;
        }

        /** Safari knows that an address failed and does not ask for it a second time, until the picture has let it go. */
        function again(img) {
            const file = img.src;
            img.removeAttribute('src');
            img.src = file;
        }

        /**
         * Asks again for each picture that did not arrive. One that is not complete is on its way, but not when
         * the browser has dropped everything: then nothing is. Safari also calls a lazy picture complete that it did not ask for yet.
         */
        function retry(part, dropped) {
            part.querySelectorAll('img[src]').forEach(function (img) {
                if (img.naturalWidth || !(img.complete || dropped)) return;
                if (lost.has(img)) img.loading = 'eager'; // A lazy picture would wait until its frame is in view.
                again(img);
            });
        }

        root.addEventListener('error', function (event) {
            if (event.target.matches('img:not(.llv-show__still, .llv-band__film)')) lose(event.target);
        }, { capture: true, passive: true, signal: controller.signal });
        root.addEventListener('load', function (event) {
            if (lost.delete(event.target)) frame(event.target).hidden = false;
        }, { capture: true, passive: true, signal: controller.signal });
        retry(root); // Some can fail before this script comes.

        /** The pictures of one nomination: the faces beside its words, and its race. */
        function dress(nom) {
            retry(nom);
            nom.querySelectorAll('img[data-llv-picture], img[data-llv-still]').forEach(function (img) {
                const id = img.dataset.llvPicture, key = img.dataset.llvStill;
                const box = img.parentNode.getBoundingClientRect();
                const need = id ? Math.max(box.width, box.height / 1.5) : Math.max(box.width, box.height * 16 / 9);
                const url = id ? at.face(id, need || 120) : at.still(key, need || 260);
                img.removeAttribute(id ? 'data-llv-picture' : 'data-llv-still');
                if (!url) { lose(img); return; }
                img.decoding = 'async';
                img.src = url;
            });
        }

        const phone = window.matchMedia('(max-width: 599px), (max-width: 860px) and (min-height: 461px)'); // On its side a phone has the wide stage.
        const isPoster = function (key) { return !!key && !data.stills[key]; }; // Of some films only the poster is known.
        const loaded = new Map(); // key => promise
        const here = new Map();   // key => picture

        /** The large picture of a nomination, asked for one time. Without a connection it does not come, and the next one who wants it asks again. */
        function large(key) {
            if (!key) return Promise.resolve(null);
            if (!loaded.has(key)) {
                loaded.set(key, new Promise(function (resolve) {
                    const img = new Image();
                    const box = screen.getBoundingClientRect();
                    const width = box.width * (phone.matches ? 1 : 0.74);
                    const done = function () { here.set(key, img); resolve(img); };
                    img.onload = function () { (img.decode ? img.decode() : Promise.resolve()).then(done, done); };
                    img.onerror = function () { loaded.delete(key); resolve(null); };
                    img.src = isPoster(key) ? at.face(key, box.height / 1.5) : at.still(key, Math.max(width, box.height * 16 / 9));
                }));
            }
            return loaded.get(key);
        }

        /* ---- Light ---------------------------------------------------- */

        const light = make('canvas', 'llv-show__light');
        light.width = 32;
        light.height = 18;
        light.setAttribute('aria-hidden', 'true');
        root.insertBefore(light, root.firstChild);
        const paint = light.getContext('2d');
        let fading = 0;

        /** The scene once more, 32 pixels wide: its colours fall into the page. No script can read this picture, but every browser draws it. */
        function shine(img, slow) {
            window.cancelAnimationFrame(fading);
            if (!img || !(img.naturalWidth || img.getContext) || !paint) return;
            const steps = slow && !Atlas.reducedMotion() ? 30 : 1;
            let step = 0;
            // One small picture with its shade first. Then each step lays a thin coat of it over the light that is there.
            const coat = make('canvas');
            coat.width = 32;
            coat.height = 18;
            const mix = coat.getContext('2d');
            mix.drawImage(img, 0, 0, 32, 18);
            mix.fillStyle = 'rgba(5, 11, 18, 0.76)';
            mix.fillRect(0, 0, 32, 18);
            const draw = function () {
                step++;
                paint.globalAlpha = step >= steps ? 1 : 0.14;
                paint.drawImage(coat, 0, 0);
                if (step < steps) fading = window.requestAnimationFrame(draw);
            };
            draw();
        }

        /* ---- The screen ----------------------------------------------- */

        let scene = null, shown = '';

        /** Where the slice of a nomination stands, as the edges of the scene that grows out of it. */
        function gate(i, box) {
            const frame = box.getBoundingClientRect(), left = frame.left, width = frame.width;
            const slice = slices[i] ? slices[i].getBoundingClientRect() : { left: left + width / 2, right: left + width / 2 };
            const start = Math.min(96, Math.max(0, (slice.left - left) / width * 100));
            const end = Math.min(96 - start, Math.max(0, (left + width - slice.right) / width * 100));
            return [start, end];
        }

        /** The place of a scene. When its main thing stands far on the left, the style moves it out of the dark behind the words. */
        function place(key) {
            const box = make('div', 'llv-show__scene');
            box.dataset.key = key;
            if (data.main[key]) {
                box.classList.add('is-aside');
                box.style.setProperty('--main', data.main[key]);
            }
            return box;
        }

        /** A scene for the stage, from its picture or from its colors alone. */
        function layer(img, key) {
            const box = place(key);
            const still = img.getContext ? img : make('img');
            still.className = 'llv-show__still' + (isPoster(key) ? ' is-upright' : '');
            if (still !== img) {
                still.alt = '';
                still.src = img.currentSrc || img.src;
            }
            box.appendChild(still);
            return box;
        }

        /** The picture of a slice, when it is loaded. A film that has only its poster shows its people there. */
        function small(i) {
            const poster = isPoster(data.scenes[i]);
            const img = slices[i] && !(poster && show.matches('.has-poster')) && slices[i].querySelector(poster ? 'img.is-upright' : 'img:not(.is-upright)');
            return img && img.complete && img.naturalWidth ? img : null;
        }

        /** What stands in for a scene that is on its way: the picture of its slice, or its colors alone. They are in the page already. */
        function stand(i) {
            const img = small(i), colors = img ? null : at.soft(data.scenes[i]);
            return img || (colors && Atlas.enlarge(colors));
        }

        /** The camera of a film with one still goes to the next part of it. */
        function look(i, quick) {
            const still = scene && scene.querySelector('.llv-show__still:not(.is-upright)');
            if (!still) return;
            const view = CAMERA[i % CAMERA.length];
            scene.classList.add('is-camera');
            scene.classList.toggle('is-quick', !!quick);
            still.style.transformOrigin = '50% 50%';
            still.style.transform = 'scale(' + view[0] + ') translate(' + ((50 - view[1]) * (view[0] - 1) / view[0]).toFixed(2) + '%, ' + ((50 - view[2]) * (view[0] - 1) / view[0]).toFixed(2) + '%)';
        }

        /** Takes away what stands below a scene, as soon as that scene covers it. A newer one can stand above it already. */
        function clear(top) {
            if (top.isConnected) Array.from(screen.children).forEach(function (child) { if (child.compareDocumentPosition(top) & Node.DOCUMENT_POSITION_FOLLOWING) child.remove(); });
        }

        /** The scene of another film must not stand beside a poster, or beside a film of which no picture exists. In the middle of a change there are 2 of them, so all go. */
        function leave(quick, next) {
            Array.from(screen.children).forEach(function (old) {
                if (old === next || old.matches('.is-beside')) return;
                if (quick || !old.animate || Atlas.reducedMotion()) { old.remove(); return; }
                old.animate([{ opacity: 1 }, { opacity: 0.01 }], { duration: OPENING / 2, fill: 'forwards' }).finished.then(function () { old.remove(); }, function () {});
            });
        }

        /** Puts the scene of a nomination on the screen: out of its slice, or at once while a finger moves. */
        function put(i, quick) {
            const key = data.scenes[i];
            if (!key) {
                ticket++;
                window.clearTimeout(resting);
                leave(quick);
                scene = null;
                shown = '';
                return;
            }
            if (key === shown) { look(i, quick); return; }
            const mine = ++ticket;
            const enter = function (img, moves) {
                if (mine !== ticket && moves) return;
                const old = scene, next = layer(img, key);
                screen.appendChild(next);
                scene = next;
                shown = key;
                shine(img, moves);
                if (!moves || !next.animate || Atlas.reducedMotion()) { clear(next); if (old && !moves) return; next.classList.add('is-live'); return; }
                const from = isPoster(key) ? [0, 0] : gate(i, next); // A poster stands in the middle, so it comes up there.
                if (isPoster(key)) leave(false, next);
                next.classList.add('is-live');
                next.animate([
                    { clipPath: 'inset(100% ' + from[1] + '% 0% ' + from[0] + '%)', easing: 'cubic-bezier(.3, 0, .2, 1)' },
                    { clipPath: 'inset(0% ' + from[1] + '% 0% ' + from[0] + '%)', offset: 0.42, easing: 'cubic-bezier(.6, 0, .1, 1)' },
                    { clipPath: 'inset(0% 0% 0% 0%)' }
                ], { duration: OPENING }).finished.then(function () { clear(next); }, function () {});
            };
            /** What is here goes on the stage: the scene of another film may not stand under these words. */
            const now = function (img, moves) {
                const ready = img || stand(i);
                if (ready) { enter(ready, moves); return; }
                leave(quick);
                scene = null;
                shown = '';
            };
            if (quick) {
                now(null, false);
                window.clearTimeout(resting);
                resting = window.setTimeout(function () {
                    large(key).then(function (img) { if (img && shown === key && scene) sharpen(img, scene); else if (img && index === i && shown !== key) enter(img, false); });
                }, REST);
                return;
            }
            let late = 0;
            const coming = large(key), wait = new Promise(function (resolve) { late = window.setTimeout(resolve, PATIENCE, null); });
            Promise.race([coming, wait]).then(function (img) {
                window.clearTimeout(late);
                if (mine !== ticket) return;
                now(img, true);
                if (img) return;
                // A slow network: the small picture went first, or the colors.
                coming.then(function (better) {
                    if (!better || mine !== ticket) return;
                    if (shown === key) sharpen(better, scene); else enter(better, true);
                });
            });
        }

        /** The large picture comes over what stood in for it. */
        function sharpen(img, box) {
            const still = box.querySelector('.llv-show__still');
            if (still === img || still.src === (img.currentSrc || img.src)) return;
            const over = layer(img, box.dataset.key).firstChild;
            over.style.cssText = still.style.cssText;
            box.appendChild(over);
            if (box === scene) {
                shine(img, false);
                box.classList.add('is-live');
            }
            const end = function () { still.remove(); };
            if (over.animate && !Atlas.reducedMotion()) over.animate([{ opacity: 0.01 }, { opacity: 1 }], { duration: 260 }).finished.then(end, end);
            else end();
        }

        /** After a pull that went back, and after a time without a connection: the scene of this nomination comes, and it is sharp. */
        function restore() {
            const key = data.scenes[index];
            if (key && key !== shown) { put(index); return; }
            large(key).then(function (img) { if (img && scene && shown === key) sharpen(img, scene); });
        }

        /* ---- From one nomination to the next --------------------------- */

        /** The address names the nomination on the screen, so that a copied link opens it. */
        function name() {
            try { window.history.replaceState(window.history.state, '', '#' + noms[index].id); } catch (error) { /* Safari allows 100 changes in 30 seconds. */ }
        }

        function go(i, how) {
            how = how || {};
            i = (i + count) % count;
            if (i === index) { if (how.settle) { settle(); name(); } return; }
            const old = noms[index];
            index = i;
            const nom = noms[i];
            old.hidden = true;
            nom.hidden = false;
            slices.forEach(function (link, k) { if (k === i) link.setAttribute('aria-current', 'true'); else link.removeAttribute('aria-current'); });
            if (!how.placed) put(i, how.quick);
            window.clearTimeout(dressing);
            if (how.quick) { dressing = window.setTimeout(dress, REST, nom); return; }
            settle();
            enter(nom);
            if (how.spoken) spoken.textContent = slices[i] ? slices[i].querySelector('.llv-sr').textContent : '';
            if (how.spoken || window.location.hash) name(); // A page that only plays by itself keeps its plain address.
        }

        /**
         * The finger rests: the pictures of this nomination load. Then everything of the next one, so that it is complete when it comes.
         * The next scene waits for this one, because on a slow line two of them take twice the time.
         */
        function settle() {
            const next = (index + 1) % count, still = function () { return next === (index + 1) % count; };
            dress(noms[index]);
            open();
            large(data.scenes[index])
                .then(function () { return still() ? large(data.scenes[next]) : null; })
                .then(function (img) { if (still() && noms[next].hidden && (img || !data.scenes[next])) ahead(noms[next]); });
        }

        /** The faces and the race of a nomination that is not there yet. It gets its place for a moment, because the size of a frame tells which file it takes. */
        function ahead(nom) {
            nom.hidden = false;
            dress(nom);
            nom.hidden = true;
        }

        /** The words come up one after the other, and the winner lights up last. */
        function enter(nom) {
            if (Atlas.reducedMotion() || !nom.animate) return;
            Array.from(nom.querySelector('.llv-nom__words').children).forEach(function (part, k) {
                part.animate([{ opacity: 0.01, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }], { duration: 420, delay: 30 + k * 45, easing: 'cubic-bezier(.2, .7, .2, 1)', fill: 'backwards' });
            });
            nom.querySelectorAll('.llv-band > .llv-band__item').forEach(function (rival, k) {
                rival.animate([{ opacity: 0.01, transform: 'translateY(18px)' }, { opacity: 1, transform: 'none' }], { duration: 420, delay: 60 + Math.min(k, 9) * 40, easing: 'cubic-bezier(.2, .7, .2, 1)', fill: 'backwards' });
                if (!rival.classList.contains('is-won')) return;
                const bar = rival.querySelector('.llv-band__bar');
                if (bar) bar.animate([{ transform: 'scaleX(0)' }, { transform: 'none' }], { duration: 620, delay: 620, easing: 'cubic-bezier(.3, 0, .1, 1)', fill: 'backwards' });
            });
        }

        /** Under the mouse a face opens and shows the scene of its film. */
        function rivals() {
            let ask = 0, open = null;
            show.addEventListener('pointerover', function (event) {
                const rival = event.pointerType === 'mouse' ? event.target.closest('[data-llv-film]') : null;
                if (rival === open) return;
                window.clearTimeout(ask);
                if (open) open.classList.remove('is-open');
                open = rival;
                if (!rival) return;
                ask = window.setTimeout(function () {
                    let film = rival.querySelector('.llv-band__film');
                    if (!film) {
                        const box = rival.querySelector('.llv-band__picture');
                        film = make('img', 'llv-band__film');
                        film.alt = '';
                        film.onload = function () { film.classList.add('is-here'); };
                        film.onerror = function () { film.remove(); };
                        film.src = at.still(rival.dataset.llvFilm, box.offsetHeight * 16 / 9);
                        box.appendChild(film);
                    }
                    rival.classList.add('is-open');
                }, 120);
            }, quiet);
            show.addEventListener('pointerleave', function () {
                window.clearTimeout(ask);
                if (open) open.classList.remove('is-open');
                open = null;
            }, quiet);
        }

        /* ---- The strip ------------------------------------------------ */

        /** At rest the slice of this nomination opens, as in the strip of a photo app. Under a finger all are the same. */
        function open() {
            if (!reel) return;
            const wide = reel.clientWidth, high = slices[0].querySelector('.llv-reel__slice').offsetHeight;
            const one = wide / count, want = Math.min(high * (slices[index].querySelector('.is-upright') ? 0.86 : 1.5), wide * 0.4);
            const grow = one >= want ? 1 : (want * (count - 1)) / (wide - want);
            slices.forEach(function (link, k) { link.parentNode.style.flexGrow = k === index ? grow.toFixed(2) : ''; });
        }

        function level() { slices.forEach(function (link) { link.parentNode.style.flexGrow = ''; }); }

        function under(x) {
            const box = reel.getBoundingClientRect();
            return Math.min(count - 1, Math.max(0, Math.floor((x - box.left) / box.width * count)));
        }

        function stop() {
            playing = false;
            show.classList.remove('is-playing');
            window.clearTimeout(timer);
            if (player) {
                const button = player.querySelector('[data-llv-play]');
                button.classList.add('is-paused');
                button.setAttribute('aria-label', 'Play');
            }
        }

        function play() {
            if (count < 2) return;
            playing = true;
            show.classList.add('is-playing');
            const button = player.querySelector('[data-llv-play]');
            button.classList.remove('is-paused');
            button.setAttribute('aria-label', 'Pause');
            wait();
        }

        function wait() {
            window.clearTimeout(timer);
            if (!playing) return;
            timer = window.setTimeout(function () {
                if (!visible || document.hidden || Atlas.touched()) { wait(); return; }
                onward(1);
            }, STAY);
        }

        /** Whether the race of a nomination comes, or most of it (without a race: its faces). What is still on its way after a time counts as coming. */
        function dressed(nom) {
            ahead(nom);
            const race = nom.querySelectorAll('.llv-nom__race img[src]');
            const all = Array.from(race.length ? race : nom.querySelectorAll('img[src]'), function (img) {
                return img.complete ? img.naturalWidth > 0 : new Promise(function (resolve) {
                    ['load', 'error'].forEach(function (end) { img.addEventListener(end, function () { resolve(img.naturalWidth > 0); }, { once: true, signal: controller.signal }); });
                    window.setTimeout(resolve, PATIENCE, true);
                });
            });
            return Promise.all(all).then(function (came) { return came.filter(Boolean).length * 2 >= came.length; });
        }

        /** To the next nomination that comes. Without a connection these are the ones that are here already, with most of the pictures of their race. */
        function onward(step) {
            const from = index, next = (from + step) % count, key = data.scenes[next], known = here.has(key);
            if (step === count) { wait(); return; }
            large(key).then(function (img) {
                if (key && !img) return false;
                return known ? dressed(noms[next]) : true; // 2 nominations can have the same scene. It is here, but the race of the second one may not come.
            }).then(function (comes) {
                if (!playing || index !== from) return;
                if (!comes) { onward(step + 1); return; }
                go(next);
                wait();
            });
        }

        if (reel) {
            player.hidden = false;
            let moving = false, from = 0, moved = false;
            reel.addEventListener('pointerdown', function (event) {
                if (event.button) return;
                moving = true;
                moved = false;
                from = event.clientX;
                stop();
            }, quiet);
            window.addEventListener('pointermove', function (event) {
                if (!moving) return;
                if (!moved && Math.abs(event.clientX - from) < 5) return;
                if (!moved) { moved = true; level(); }
                go(under(event.clientX), { quick: true });
            }, quiet);
            const end = function (event) {
                if (!moving) return;
                moving = false;
                if (moved) go(index, { settle: true });
            };
            window.addEventListener('pointerup', end, quiet);
            window.addEventListener('pointercancel', end, quiet);
            reel.addEventListener('click', function (event) {
                const link = event.target.closest('[data-llv-go]');
                if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
                event.preventDefault();
                if (moved) { moved = false; return; }
                stop(); // The keyboard and a screen reader click without a pointer.
                go(Number(link.dataset.llvGo), { spoken: true });
            }, on);
            reel.addEventListener('dragstart', function (event) { event.preventDefault(); }, on);
            reel.addEventListener('keydown', function (event) {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (!step || event.altKey || event.metaKey || event.ctrlKey) return;
                event.preventDefault();
                stop();
                go(index + step, { spoken: true });
                slices[index].focus({ preventScroll: true });
            }, on);
            player.addEventListener('click', function (event) {
                const button = event.target.closest('button');
                if (!button) return;
                if (button.dataset.llvTurn) { stop(); go(index + Number(button.dataset.llvTurn), { spoken: true }); return; }
                if (playing) stop();
                else { go(index + 1); play(); }
            }, on);

            swipe();
        }

        /** A finger that goes sideways over the scene pulls the next one in, as in a photo app. */
        function swipe() {
            let drag = null;
            const shift = function (box, x) { box.style.transform = x ? 'translateX(' + x.toFixed(1) + 'px)' : ''; };

            const beside = function (i) {
                const key = data.scenes[i];
                if (!key || !scene || key === shown) return null;
                const img = here.get(key) || stand(i);
                const next = img ? layer(img, key) : place(key);
                next.classList.add('is-beside');
                screen.appendChild(next);
                if (!here.has(key)) large(key).then(function (better) {
                    if (!better || !next.isConnected) return;
                    if (img) sharpen(better, next); else next.appendChild(layer(better, key).firstChild);
                });
                return { box: next, key: key, index: i };
            };

            screen.addEventListener('pointerdown', function (event) {
                drag = event.pointerType === 'mouse' || !event.isPrimary || event.clientX < EDGE || event.clientX > window.innerWidth - EDGE ? null
                    : { id: event.pointerId, x: event.clientX, began: event.timeStamp, step: 0, next: null, far: 0 };
            }, quiet);

            screen.addEventListener('pointermove', function (event) {
                if (!drag || event.pointerId !== drag.id) return;
                drag.far = event.clientX - drag.x;
                if (!drag.step && Math.abs(drag.far) < 8) return;
                const step = drag.far < 0 ? 1 : -1, wide = screen.clientWidth;
                if (step !== drag.step) {
                    if (!drag.step) { stop(); ticket++; }
                    if (drag.next) drag.next.box.remove();
                    drag.step = step;
                    drag.next = beside((index + step + count) % count);
                }
                if (!drag.next) return;
                shift(drag.next.box, drag.far + step * wide);
                shift(scene, drag.far * 0.3);
            }, quiet);

            const end = function (event) {
                if (!drag || event.pointerId !== drag.id) return;
                const own = drag, wide = screen.clientWidth;
                drag = null;
                if (!own.step) return;
                const on = event.type === 'pointerup' && (Math.abs(own.far) > wide * 0.24 || (Math.abs(own.far) > 24 && Math.abs(own.far) / Math.max(1, event.timeStamp - own.began) > 0.35));
                const to = (index + own.step + count) % count;
                if (!own.next) { if (on) go(to, { spoken: true }); else restore(); return; }
                const old = scene, next = own.next, time = Atlas.reducedMotion() ? 1 : 300;
                const glide = function (box, from, where) {
                    shift(box, 0);
                    return box.animate([{ transform: 'translateX(' + from + 'px)' }, { transform: 'translateX(' + where + 'px)' }], { duration: time, easing: 'cubic-bezier(.2, .8, .3, 1)', fill: 'forwards' });
                };
                const last = [glide(next.box, own.far + own.step * wide, on ? 0 : own.step * wide), glide(old, own.far * 0.3, on ? -own.step * wide * 0.3 : 0)];
                last[1].finished.then(function () {
                    last[0].cancel();
                    last[1].cancel();
                    if (!on) { next.box.remove(); restore(); return; }
                    next.box.classList.remove('is-beside');
                    next.box.classList.add('is-live');
                    clear(next.box);
                }, function () {});
                if (!on) return;
                scene = next.box;
                shown = next.key;
                shine(here.get(next.key) || stand(to), true);
                go(to, { spoken: true, placed: true });
            };
            screen.addEventListener('pointerup', end, quiet);
            screen.addEventListener('pointercancel', end, quiet);
        }

        /* ---- The opening ----------------------------------------------- */

        /** The pictures of the strip come up out of the colors of their slices, one after the other, each as soon as it is there. */
        function develop() {
            if (Atlas.reducedMotion() || !show.animate) return;
            const began = performance.now(), step = Math.min(46, 900 / count);
            slices.forEach(function (link, k) {
                const img = link.querySelector('img');
                if (!img) return;
                const motion = img.animate([{ clipPath: 'inset(100% 0 0 0)' }, { clipPath: 'inset(0 0 0 0)' }], { duration: 520, easing: 'cubic-bezier(.2, .8, .2, 1)', fill: 'backwards' });
                const up = function () {
                    motion.effect.updateTiming({ delay: Math.max(0, began + k * step - performance.now()) });
                    motion.play();
                };
                if (img.naturalWidth) { up(); return; }
                motion.pause(); // Else the first lines of a picture show before the rest of it is there.
                img.addEventListener('load', up, { once: true, signal: controller.signal });
                img.loading = 'eager'; // For Chrome a picture that is cut away is not in view, and it would never load.
            });
        }

        /* ---- Start ----------------------------------------------------- */

        // The connection is back, or the visitor comes back to the page: what did not arrive is asked for again.
        const recover = function (dropped) {
            if (dropped) loaded.forEach(function (promise, key) { if (!here.has(key) && !(arrive && key === opening)) loaded.delete(key); });
            retry(root, dropped);
            restore();
            settle();
        };
        window.addEventListener('online', function () { recover(false); }, quiet);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) recover(false); }, quiet);
        // The way back to a page that the browser kept. Safari dropped each picture that was still on its way when the visitor left, and tells nobody.
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;
            recover(true);
            wait();
        }, quiet);

        const watcher = new IntersectionObserver(function (entries) { visible = entries[entries.length - 1].isIntersecting; }, { threshold: 0.4 });
        watcher.observe(screen);
        window.addEventListener('resize', open, quiet);
        duel(root, dress, on);
        rivals();

        // The scene that the server wrote stands there in its colors. A visitor can go on before its file arrives.
        const first = screen.querySelector('.llv-show__still'), opening = data.scenes[index] || '';
        let arrive = null;
        if (first && opening) {
            loaded.set(opening, new Promise(function (resolve) { arrive = resolve; }));
            shown = opening;
            scene = place(opening);
            scene.classList.add('is-live');
            screen.appendChild(scene);
            scene.appendChild(first);
        }

        // The way back: the page stands as the visitor left it. Else an address can name a nomination.
        const memory = Atlas.memory('lunara-entity'), left = memory.read(), back = !!noms[left.index];
        window.addEventListener('pagehide', function () { memory.write({ index: index }); }, on);
        const wanted = back ? left.index : noms.findIndex(function (nom) { return '#' + nom.id === window.location.hash; });
        if (wanted >= 0) go(wanted);
        if (back) memory.stand(left);

        const begin = function () {
            const ready = first && first.naturalWidth > 0;
            if (ready) {
                here.set(opening, first);
                if (shown === opening) shine(first, false);
            } else if (first) {
                loaded.delete(opening);
                if (shown === opening) {
                    shown = '';
                    put(index);
                }
            }
            if (arrive) arrive(ready ? first : null);
            arrive = null;
            // Everything else waits until the scene is painted: the strip, the faces, and the next scene.
            const rest = function () {
                if (controller.signal.aborted) return;
                show.classList.add('is-lit');
                if (!back) develop();
                settle();
            };
            if (ready) painted(first, rest); else rest();
            if (playing === null && wanted < 0 && reel && !Atlas.reducedMotion()) play();
        };
        if (first && !first.complete) {
            first.addEventListener('load', begin, { once: true, signal: controller.signal });
            first.addEventListener('error', begin, { once: true, signal: controller.signal });
        } else {
            begin();
        }

        return function () {
            controller.abort();
            watcher.disconnect();
            window.clearTimeout(timer);
            window.clearTimeout(resting);
            window.clearTimeout(dressing);
            window.cancelAnimationFrame(fading);
            light.remove();
        };
    }

    /* ---- Face to face ------------------------------------------------- */

    /** Two rivals and the races in which they met. The two films come from both sides, and meet in the middle. */
    function duel(root, dress, on) {
        const section = root.querySelector('[data-ledger-duel]');
        if (!section) return;
        const meets = Array.from(section.querySelectorAll('[data-llv-meet]'));
        const years = section.querySelector('[data-llv-years]');
        const faces = Array.from(section.querySelectorAll('[data-llv-rival]'));
        let shown = meets[0];

        const show = function (meet) {
            const old = shown;
            old.hidden = true;
            meet.hidden = false;
            shown = meet;
            Atlas.bring(meet.querySelector('.is-mine'), 'nearest'); // The years and the faces stand below the two scenes.
            if (meet === old) return;
            dress(meet);
            mark();
            if (Atlas.reducedMotion() || !meet.animate) return;
            [['.is-mine', -1], ['.is-theirs', 1]].forEach(function (side) {
                meet.querySelector(side[0]).animate([{ transform: 'translateX(' + side[1] * 16 + '%)', opacity: 0.01 }, { transform: 'none', opacity: 1 }], { duration: 460, easing: 'cubic-bezier(.2, .9, .2, 1)' });
            });
        };

        const mark = function () {
            const rival = shown.dataset.llvMeet;
            faces.forEach(function (face) { face.setAttribute('aria-pressed', String(face.dataset.llvRival === rival)); });
            Atlas.clear(years);
            meets.filter(function (meet) { return meet.dataset.llvMeet === rival; }).forEach(function (meet) {
                const button = make('button', '', meet.dataset.llvYear);
                button.type = 'button';
                button.setAttribute('aria-pressed', String(meet === shown));
                button.addEventListener('click', function () { show(meet); years.querySelector('[aria-pressed="true"]').focus({ preventScroll: true }); }, on);
                years.appendChild(button);
            });
        };

        faces.forEach(function (face) {
            face.setAttribute('role', 'button');
            const pick = function () { show(meets.find(function (meet) { return meet.dataset.llvMeet === face.dataset.llvRival; })); };
            face.addEventListener('click', function (event) {
                if (event.metaKey || event.ctrlKey || event.shiftKey) return;
                event.preventDefault();
                pick();
            }, on);
            face.addEventListener('keydown', function (event) {
                if (event.key !== ' ') return;
                event.preventDefault();
                pick();
            }, on);
        });
        years.hidden = false;
        mark();
        on.signal.addEventListener('abort', Atlas.later(section, function () { dress(shown); }));
    }

    Atlas.register('ledger-entity', '.llv-entity', create);
})();
