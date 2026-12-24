/*
 * The Race: the ten best standings after every ceremony, played like a film.
 *
 * Each contestant is one row that keeps its face and its name while it climbs.
 * Rows and bars move with transforms only, so the browser does the animation and
 * the script only says where each row stands. The list the page came with (the
 * standings today) stays until the ledger is there.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    const Engine = Atlas && Atlas.engine;
    if (!Engine || window.LunaraLedgerRace) return;

    const el = Atlas.el;
    const clear = Atlas.clear;
    const STEP_MS = 420;  // One ceremony at normal speed.
    const HOLD_MS = 1100; // The extra moment when somebody takes the lead.
    const RISE_MS = 350;  // A new row is in view after this time.
    const PLACES = 10;
    const WHO = ['people', 'films', 'countries'];
    const MEASURES = ['wins', 'nominations'];
    const FAMILIES = ['all', 'directing', 'acting', 'writing', 'music', 'craft'];

    /**
     * The moving rows of one standings table. show(index, glide) puts every row
     * where it stands after that ceremony, over `glide` milliseconds.
     */
    function board(bars, table, options) {
        const rows = new Map();
        const places = options.places;
        let resting = true, timer = 0;
        clear(bars).classList.add('is-live');

        /**
         * The names are links only while the race rests. Safari on an iPhone gives up a tap
         * when something to tap comes into view under that finger: a link, or a picture with
         * its menu (the stylesheet takes the menu away). A row that rises comes into view, so
         * with a link in it, it took the tap away from Pause and from the rest of the page.
         */
        function links(on) {
            resting = on;
            window.clearTimeout(timer);
            if (on) timer = window.setTimeout(address, RISE_MS); else address();
        }

        function address() {
            rows.forEach(function (node, key) {
                const name = node.querySelector('a.llv-bar__name');
                if (!name) return;
                if (resting && !node.classList.contains('is-away')) name.href = options.atlas.url(table.entity(key));
                else name.removeAttribute('href');
            });
        }

        function row(key) {
            const entity = table.entity(key);
            const node = el('li', 'llv-bar');
            const known = entity.kind !== 'country';
            if (known && options.faces) node.appendChild(Atlas.plate(options.faces, entity));
            const name = el(known ? 'a' : 'span', 'llv-bar__name');
            name.appendChild(el('span', 'llv-bar__words', entity.name));
            node.appendChild(name);
            const track = el('span', 'llv-bar__track');
            const rail = el('span', 'llv-bar__rail');
            rail.appendChild(el('span', 'llv-bar__fill'));
            track.appendChild(rail);
            const end = el('span', 'llv-bar__end');
            end.appendChild(el('span', 'llv-bar__value'));
            track.appendChild(end);
            node.appendChild(track);
            node.style.setProperty('--place', places);
            node.style.setProperty('--share', '0');
            node.classList.add('is-away');
            return node;
        }

        function show(index, glide) {
            const frame = table.frames[index];
            const most = frame.length ? frame[0].value : 1;
            const standing = new Set();
            let fresh = false;
            bars.style.setProperty('--glide', glide + 'ms');
            frame.forEach(function (entry) {
                standing.add(entry.key);
                if (rows.has(entry.key)) return;
                rows.set(entry.key, bars.appendChild(row(entry.key)));
                fresh = true;
            });
            if (fresh) bars.getBoundingClientRect(); // New rows start below the last place and rise from there.
            frame.forEach(function (entry, place) {
                const node = rows.get(entry.key);
                node.classList.remove('is-away');
                node.classList.toggle('is-first', place === 0);
                node.style.setProperty('--place', place);
                node.style.setProperty('--share', String(entry.value / most));
                node.querySelector('.llv-bar__value').textContent = entry.value;
            });
            rows.forEach(function (node, key) {
                if (standing.has(key)) return;
                if (node.classList.contains('is-away')) { node.remove(); rows.delete(key); return; }
                node.classList.add('is-away');
                node.classList.remove('is-first');
                node.style.setProperty('--place', places);
            });
            if (fresh && resting) links(true);
        }

        return { show: show, links: links };
    }

    function create(root) {
        const bars = root.querySelector('[data-llv-bars]');
        const year = root.querySelector('[data-llv-year]');
        const lead = root.querySelector('[data-llv-lead]');
        const player = root.querySelector('[data-llv-player]');
        const play = root.querySelector('[data-llv-play]');
        const range = root.querySelector('[data-llv-range]');
        const leads = root.querySelector('[data-llv-leads]');
        const spoken = root.querySelector('[data-llv-spoken]');
        if (!bars || !player || !play || !range) return null;

        const faces = root.dataset.faces || '';
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const asked = new URLSearchParams(window.location.search);
        const pick = function (list, value) { return list.indexOf(value) >= 0 ? value : list[0]; };
        const state = { who: pick(WHO, asked.get('who')), measure: pick(MEASURES, asked.get('measure')), family: pick(FAMILIES, asked.get('family')) };
        let atlas = null, table = null, rows = null, at = 0, speed = 1, playing = false, timer = 0, alive = true, watch = null, started = false;

        /* ---- One ceremony --------------------------------------------- */

        function show(index, glide) {
            at = index;
            rows.show(index, glide);
            const ceremony = atlas.ceremonies[index];
            year.textContent = ceremony.year;
            lead.textContent = leader(index);
            range.value = String(index);
            range.setAttribute('aria-valuetext', ceremony.year + ', ' + ceremony.label + ' ceremony');
            mark();
        }

        function leader(index) {
            const first = table.frames[index][0];
            if (!first) return 'Nobody has a ' + (state.measure === 'wins' ? 'win' : 'nomination') + ' yet';
            return table.entity(first.key).name + ' leads with ' + Atlas.plural(first.value, state.measure === 'wins' ? 'win' : 'nomination');
        }

        /* ---- Lead changes --------------------------------------------- */

        function tellLeads() {
            clear(leads);
            leads.hidden = table.leads.length < 2;
            leads.appendChild(el('h2', 'llv-subtitle', 'When the lead changed'));
            const list = el('ul', 'llv-strip');
            table.leads.forEach(function (change) {
                const item = el('li', 'llv-strip__item');
                const button = el('button', 'llv-strip__button');
                button.type = 'button';
                button.dataset.llvJump = String(change.ceremony);
                button.appendChild(el('span', 'llv-strip__year', atlas.ceremonies[change.ceremony].year));
                button.appendChild(el('span', 'llv-strip__name', table.entity(change.key).name));
                item.appendChild(button);
                list.appendChild(item);
            });
            leads.appendChild(list);
        }

        function mark() {
            let now = -1;
            const buttons = Array.from(leads.querySelectorAll('[data-llv-jump]'));
            buttons.forEach(function (button, index) { if (Number(button.dataset.llvJump) <= at) now = index; });
            buttons.forEach(function (button, index) { button.classList.toggle('is-won', index === now); });
        }

        /* ---- Playing -------------------------------------------------- */

        function words() {
            play.textContent = playing ? 'Pause' : at >= table.frames.length - 1 ? 'Play again' : 'Play';
        }

        function stop() {
            window.clearTimeout(timer);
            if (playing) rows.links(true);
            playing = false;
            if (table) words();
        }

        function tick() {
            if (!playing) return;
            if (at >= table.frames.length - 1) { stop(); announce(); return; }
            const next = at + 1;
            const step = STEP_MS / speed;
            show(next, step);
            const took = table.leads.some(function (change) { return change.ceremony === next; });
            timer = window.setTimeout(tick, step + (took ? HOLD_MS / speed : 0));
        }

        function start() {
            rows.links(false);
            if (at >= table.frames.length - 1) show(0, 260);
            playing = true;
            words();
            timer = window.setTimeout(tick, 500);
        }

        function announce() { spoken.textContent = atlas.ceremonies[at].year + '. ' + leader(at) + '.'; }

        /* ---- Choices -------------------------------------------------- */

        function press() {
            ['who', 'measure', 'family'].forEach(function (name) {
                root.querySelectorAll('[data-llv-' + name + ']').forEach(function (button) {
                    button.setAttribute('aria-pressed', String(button.getAttribute('data-llv-' + name) === state[name]));
                });
            });
            // Films and countries are judged on the whole night; the race families are about people.
            const families = root.querySelector('[data-llv-family]');
            if (families) families.parentNode.hidden = state.who !== 'people';
        }

        function rebuild(from) {
            table = Engine.standings(atlas, { who: state.who, measure: state.measure, family: state.who === 'people' ? state.family : 'all', size: PLACES });
            rows = board(bars, table, { atlas: atlas, faces: faces, places: PLACES });
            bars.classList.toggle('has-no-faces', state.who === 'countries');
            press();
            tellLeads();
            show(from, 0);
            words();
        }

        function choose(name, value) {
            state[name] = value;
            const address = new URL(window.location.href);
            address.search = '?who=' + state.who + '&measure=' + state.measure + (state.who === 'people' && state.family !== 'all' ? '&family=' + state.family : '');
            window.history.replaceState(window.history.state, '', address);
            stop();
            if (Atlas.reducedMotion()) { rebuild(atlas.ceremonies.length - 1); announce(); return; }
            rebuild(0);
            start();
        }

        /* ---- Events --------------------------------------------------- */

        root.addEventListener('click', function (event) {
            // The race itself is a second Pause button, as large as the race.
            if (playing && bars.contains(event.target)) { stop(); announce(); return; }
            const button = event.target.closest('button');
            if (!button || !table) return;
            if (button === play) {
                started = true;
                if (playing) { stop(); announce(); } else start();
            } else if ('llvSpeed' in button.dataset) {
                speed = speed === 4 ? 1 : speed * 2;
                button.textContent = speed + 'x';
                button.setAttribute('aria-label', 'Speed: ' + speed + ' times');
            } else if (button.dataset.llvJump) {
                started = true;
                stop();
                show(Number(button.dataset.llvJump), Atlas.reducedMotion() ? 0 : 600);
                words();
                announce();
            } else {
                ['who', 'measure', 'family'].forEach(function (name) {
                    const value = button.getAttribute('data-llv-' + name);
                    if (value) { started = true; choose(name, value); }
                });
            }
        }, on);

        range.addEventListener('input', function () {
            if (!table) return;
            started = true;
            stop();
            show(Number(range.value), 140);
            words();
        }, on);
        range.addEventListener('change', function () { if (table) announce(); }, on);
        document.addEventListener('visibilitychange', function () { if (document.hidden && playing) stop(); }, on);

        Atlas.load(root.dataset.atlas).then(function (answer) {
            if (!alive) return;
            atlas = answer;
            range.max = String(atlas.ceremonies.length - 1);
            player.hidden = false;
            rebuild(atlas.ceremonies.length - 1);
            if (Atlas.reducedMotion()) return;
            // The first run starts by itself when the bars are in view, and only once.
            const begin = function () { if (!started && alive) { started = true; start(); } };
            if (!window.IntersectionObserver) { begin(); return; }
            watch = new IntersectionObserver(function (entries) {
                if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
                watch.disconnect();
                begin();
            }, { threshold: 0.2 });
            watch.observe(bars);
        }).catch(function () { if (alive) lead.textContent = 'The race needs the ledger file, and it did not load. Please try again.'; });

        return function () {
            alive = false;
            stop();
            controller.abort();
            if (watch) watch.disconnect();
        };
    }

    window.LunaraLedgerRace = { create: create, board: board };
    Atlas.register('ledger-race', '[data-ledger-race]', create);
})();
