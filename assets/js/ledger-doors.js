/*
 * The three doors on the Oscars front page: the first question of the day, a chain
 * between two names, and the race in five seconds.
 *
 * Each door plays once when it comes into view, stays still after that, and leads
 * to the full page. Nothing here loads before the doors are close to the screen.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    const Engine = Atlas && Atlas.engine;
    const Race = window.LunaraLedgerRace;
    if (!Engine || !Race || window.LunaraLedgerDoors) return;

    const el = Atlas.el;
    const clear = Atlas.clear;
    const RACE_MS = 4600; // All ceremonies, inside the five seconds that need no Pause button.
    const PLACES = 5;

    /* ---- Connect ------------------------------------------------------ */

    function chain(door, atlas, faces) {
        const live = door.querySelector('[data-llv-live]');
        const again = door.querySelector('[data-llv-again]');
        const link = door.querySelector('[data-llv-open]');
        const pairs = (door.dataset.pairs || '').split(' ').map(function (pair) {
            return pair.split(',').map(function (id) { return atlas.find(id); });
        }).filter(function (pair) { return pair[0] && pair[1]; });
        let turn = Math.floor(Date.now() / 864e5);

        function draw() {
            const pair = pairs[turn % pairs.length];
            const route = Engine.route(atlas, pair[0].index, pair[1].index);
            if (!route) return;
            clear(live);
            const row = el('ol', 'llv-mini');
            const films = route.links.filter(function (step) { return step.film >= 0; }).map(function (step) { return atlas.entity('film', step.film); });
            [pair[0]].concat(films, pair[1]).forEach(function (entity, index) {
                const item = el('li', 'llv-mini__item' + (entity.kind === 'film' ? ' is-film' : ''));
                item.style.setProperty('--turn', index);
                item.appendChild(Atlas.plate(faces, entity));
                item.appendChild(el('span', 'llv-sr', entity.name));
                row.appendChild(item);
            });
            live.appendChild(row);
            live.appendChild(el('p', 'llv-door__line', Atlas.plural(films.length, 'film') + ' from ' + pair[0].name + ' to ' + pair[1].name));
            const address = new URL(link.href);
            address.search = '?from=' + pair[0].id + '&to=' + pair[1].id;
            link.href = address.href;
        }

        if (!pairs.length) return;
        again.hidden = false;
        again.addEventListener('click', function () { turn++; draw(); });
        draw();
    }

    /* ---- The Race ------------------------------------------------------ */

    function race(door, atlas, faces) {
        const live = door.querySelector('[data-llv-live]');
        const again = door.querySelector('[data-llv-again]');
        const table = Engine.standings(atlas, { who: 'people', measure: 'wins', size: PLACES });
        const last = table.frames.length - 1;
        clear(live);
        const year = live.appendChild(el('p', 'llv-door__year'));
        const bars = live.appendChild(el('ol', 'llv-race__bars'));
        const rows = Race.board(bars, table, { atlas: atlas, faces: faces, places: PLACES });
        let timer = 0, at = 0;

        function show(index, glide) {
            at = index;
            rows.show(index, glide);
            year.textContent = atlas.ceremonies[index].year;
        }

        function tick() {
            if (at >= last) { rows.links(true); return; }
            show(at + 1, RACE_MS / last);
            timer = window.setTimeout(tick, RACE_MS / last);
        }

        function play() {
            window.clearTimeout(timer);
            rows.links(false);
            show(0, 0);
            timer = window.setTimeout(tick, 250);
        }

        again.hidden = false;
        again.addEventListener('click', play);
        if (Atlas.reducedMotion()) show(last, 0); else play();
        return function () { window.clearTimeout(timer); };
    }

    /* ---- Beat the Academy ---------------------------------------------- */

    function question(door, atlas, faces) {
        const live = door.querySelector('[data-llv-live]');
        const link = door.querySelector('[data-llv-open]');
        const today = new Date();
        const races = Engine.daily(atlas, Engine.diary.key(today));
        const first = races[0];
        if (!first) return;
        const given = Engine.diary.answers(today)[0];
        clear(live);
        live.appendChild(el('p', 'llv-door__line is-question', 'Who won ' + first.name + ' for ' + first.ceremony.year + '?'));
        const list = live.appendChild(el('ul', 'llv-quick' + (first.cards.length > 5 ? ' is-many' : '')));
        const line = live.appendChild(el('p', 'llv-door__line'));
        line.setAttribute('role', 'status');
        const buttons = first.cards.map(function (card) {
            const button = el('button', 'llv-quick__card');
            button.type = 'button';
            button.appendChild(Atlas.plate(faces, card.face || { id: '', name: card.title }));
            button.appendChild(el('span', 'llv-quick__name', card.title));
            list.appendChild(el('li', 'llv-quick__item')).appendChild(button);
            return button;
        });

        function open(pick) {
            const right = first.cards.some(function (card) { return card.won && card.title === pick; });
            buttons.forEach(function (button, index) {
                const card = first.cards[index];
                button.disabled = true;
                button.classList.toggle('is-won', card.won);
                button.classList.toggle('is-picked', card.title === pick);
            });
            list.classList.add('is-open');
            line.textContent = right ? 'Right.' : Engine.verdict(first) + (first.winners > 1 ? ' shared the Oscar.' : ' won the Oscar.');
            const left = races.length - Math.max(1, Engine.diary.answers(today).length);
            link.textContent = left ? 'Play the other ' + left + (left === 1 ? ' race' : ' races') : 'See your ballot';
        }

        if (given) { open(given.pick); return; }
        buttons.forEach(function (button, index) {
            button.addEventListener('click', function () {
                Engine.diary.save(today, [{ right: first.cards[index].won, pick: first.cards[index].title }], races.length);
                open(first.cards[index].title);
                link.focus({ preventScroll: true });
            });
        });
    }

    /* ---- Mounting ------------------------------------------------------ */

    const builders = { connect: chain, race: race, play: question };

    function create(root) {
        const doors = Array.from(root.querySelectorAll('[data-llv-door]'));
        const disposers = [];
        let alive = true;

        function build(door) {
            Atlas.load(root.dataset.atlas).then(function (atlas) {
                if (!alive) return;
                const dispose = builders[door.dataset.llvDoor](door, atlas, root.dataset.faces || '');
                door.classList.add('is-ready');
                if (dispose) disposers.push(dispose);
            }).catch(function () { /* The words and the link of the door stay. */ });
        }

        if (!window.IntersectionObserver) { doors.forEach(build); return function () { alive = false; }; }
        const watch = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                watch.unobserve(entry.target);
                build(entry.target);
            });
        }, { threshold: 0.25 });
        doors.forEach(function (door) { watch.observe(door); });
        return function () {
            alive = false;
            watch.disconnect();
            disposers.forEach(function (dispose) { dispose(); });
        };
    }

    window.LunaraLedgerDoors = { create: create };
    Atlas.register('ledger-doors', '[data-ledger-doors]', create);
})();
