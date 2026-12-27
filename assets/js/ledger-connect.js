/*
 * Connect: two nominees, and the shortest chain of films between them.
 *
 * The chain builds one link at a time, from the first name to the second. Every
 * portrait and poster in it is a link into the ledger, and the address always
 * holds the pair, so a chain can be sent to someone else. Without scripts the
 * example links still open a page with both names in it.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    const Engine = Atlas && Atlas.engine;
    if (!Engine || window.LunaraLedgerConnect) return;

    const el = Atlas.el;
    const clear = Atlas.clear;
    const SIZES = [['is-large', 148, 206], ['is-medium', 108, 158], ['is-small', 92, 136]]; // Class, width of a person, width of a film.
    const REACH_ROWS = 6;

    function create(root) {
        const form = root.querySelector('[data-llv-pair]');
        const result = root.querySelector('[data-llv-result]');
        const spoken = root.querySelector('[data-llv-spoken]');
        const surprise = root.querySelector('[data-llv-surprise]');
        const inputs = { from: root.querySelector('[data-llv-person="from"]'), to: root.querySelector('[data-llv-person="to"]') };
        if (!form || !result || !inputs.from || !inputs.to) return null;

        const faces = root.dataset.faces || '';
        const controller = new AbortController();
        const on = { signal: controller.signal };
        const chosen = { from: null, to: null };
        const examples = Array.from(root.querySelectorAll('[data-llv-example]'));
        let atlas = null, used = null, drawn = null, boxes = [], shuffling = 0, alive = true;

        function ready() { return Atlas.load(root.dataset.atlas); }

        function person(index) { return atlas.entity('name', index); }

        function set(side, entity) {
            chosen[side] = entity;
            inputs[side].value = entity ? entity.name : '';
        }

        /* ---- The chain ------------------------------------------------ */

        function role(row) {
            return atlas.groups[atlas.races[atlas.race[row]].group].name;
        }

        function face(entity) {
            const item = el('li', 'llv-chain__person');
            const link = el('a', 'llv-chain__link');
            link.href = atlas.url(entity);
            link.appendChild(Atlas.plate(faces, entity));
            const words = el('span', 'llv-chain__words');
            words.appendChild(el('span', 'llv-chain__name', entity.name));
            words.appendChild(el('span', 'llv-chain__meta', atlas.role(entity)));
            link.appendChild(words);
            item.appendChild(link);
            return item;
        }

        /** What stands for a race: the film that won it, else the person who won it. */
        function winner(contest) {
            const ceremony = atlas.ceremonies[contest.ceremony];
            for (let row = ceremony.start; row < ceremony.start + ceremony.count; row++) {
                if (atlas.race[row] !== contest.race || !atlas.won[row]) continue;
                if (atlas.film[row] >= 0) return atlas.entity('film', atlas.film[row]);
                if (atlas.people[row].length) return person(atlas.people[row][0]);
            }
            return { id: '', name: ceremony.label };
        }

        /** The credit of one neighbour, with an arrow that points at that neighbour. */
        function credit(row, side) {
            const line = el('span', 'llv-chain__credit is-' + side + (atlas.won[row] ? ' is-won' : ''));
            line.appendChild(el('span', null, role(row) + (atlas.won[row] ? ', won' : '')));
            return line;
        }

        function bridge(step) {
            const item = el('li', 'llv-chain__film' + (step.film < 0 ? ' is-race' : ''));
            const link = el('a', 'llv-chain__link');
            const words = el('span', 'llv-chain__words');
            const from = person(step.from).name, to = person(step.to).name;
            let said;
            if (step.film >= 0) {
                const film = atlas.entity('film', step.film);
                link.href = atlas.url(film);
                link.appendChild(Atlas.plate(faces, film));
                words.appendChild(el('span', 'llv-chain__title', film.name));
                words.appendChild(el('span', 'llv-chain__meta', film.first.year));
                said = step.together
                    ? from + ' and ' + to + (atlas.official[step.rowFrom] ? ' were nominated together: ' : ' share one entry: ') + role(step.rowFrom) + '.'
                    : from + ' for ' + role(step.rowFrom) + ', ' + to + ' for ' + role(step.rowTo) + '.';
            } else {
                const ceremony = atlas.ceremonies[step.contest.ceremony];
                link.href = atlas.ceremonyUrl(ceremony.number);
                link.appendChild(Atlas.plate(faces, winner(step.contest)));
                words.appendChild(el('span', 'llv-chain__title', atlas.raceName(step.contest.race, ceremony.number)));
                words.appendChild(el('span', 'llv-chain__meta', ceremony.year));
                said = from + ' and ' + to + ' were in the same race.';
            }
            const credits = el('span', 'llv-chain__credits');
            credits.setAttribute('aria-hidden', 'true');
            if (step.film < 0) credits.appendChild(el('span', 'llv-chain__credit', 'Same race'));
            else if (step.together) credits.appendChild(el('span', 'llv-chain__credit' + (atlas.won[step.rowFrom] ? ' is-won' : ''), 'Together: ' + role(step.rowFrom) + (atlas.won[step.rowFrom] ? ', won' : '')));
            else { credits.appendChild(credit(step.rowFrom, 'from')); credits.appendChild(credit(step.rowTo, 'to')); }
            words.appendChild(credits);
            link.appendChild(words);
            item.appendChild(link);
            item.appendChild(el('span', 'llv-sr', said));
            return item;
        }

        /** Side by side when the whole chain fits the width, one under the other when not. */
        function arrange() {
            const chain = result.querySelector('.llv-chain');
            if (!chain || !drawn) return;
            const films = drawn.links.length;
            const room = result.clientWidth;
            const size = SIZES.find(function (one) { return (films + 1) * one[1] + films * one[2] <= room; });
            SIZES.forEach(function (one) { chain.classList.toggle(one[0], one === size && room >= 640); });
            chain.classList.toggle('is-wide', !!size && room >= 640);
        }

        function sentence(route) {
            const from = person(route.from).name, to = person(route.to).name;
            if (!route.shared) return 'No chain of films connects ' + from + ' and ' + to + '. This is the closest one.';
            return (route.films === 1 ? 'One film connects ' : route.films + ' films connect ') + from + ' and ' + to;
        }

        function draw(route) {
            drawn = route;
            clear(result);
            const words = sentence(route);
            result.appendChild(el('h2', 'llv-subtitle is-answer', words));
            const chain = el('ol', 'llv-chain');
            chain.appendChild(face(person(route.from)));
            route.links.forEach(function (step) {
                chain.appendChild(bridge(step));
                chain.appendChild(face(person(step.to)));
            });
            Array.from(chain.children).forEach(function (item, index) { item.style.setProperty('--turn', index); });
            result.appendChild(chain);
            arrange();

            const actions = el('div', 'llv-actions');
            const another = el('button', 'llv-button is-quiet', 'Another route');
            another.type = 'button';
            another.dataset.llvAnother = '';
            const copy = el('button', 'llv-button is-quiet', 'Copy the link');
            copy.type = 'button';
            copy.dataset.llvCopy = '';
            actions.appendChild(another);
            actions.appendChild(copy);
            result.appendChild(actions);
            result.appendChild(reach(person(route.from)));
            spoken.textContent = words;
        }

        /* ---- How far a name reaches ----------------------------------- */

        function reach(entity) {
            const box = el('div', 'llv-reach');
            const answer = Engine.reach(atlas, entity.index);
            if (!answer.total) return box;
            const rows = answer.steps.slice(0, REACH_ROWS - 1);
            const rest = answer.steps.slice(REACH_ROWS - 1).reduce(function (sum, n) { return sum + n; }, 0);
            const near = answer.steps.slice(0, 3).reduce(function (sum, n) { return sum + n; }, 0);
            const most = Math.max.apply(null, rows.concat(rest));
            box.appendChild(el('h3', 'llv-subtitle', near.toLocaleString('en-US') + ' nominees stand within 3 films of ' + entity.name));
            const list = el('ol', 'llv-reach__rows');
            rows.concat(rest ? [rest] : []).forEach(function (count, index) {
                const row = el('li', 'llv-reach__row');
                const last = index === REACH_ROWS - 1;
                row.appendChild(el('span', 'llv-reach__label', last ? REACH_ROWS + ' or more' : Atlas.plural(index + 1, 'film')));
                const track = el('span', 'llv-reach__track');
                const fill = el('span', 'llv-reach__fill');
                fill.style.setProperty('--share', String(Math.max(0.002, count / most)));
                fill.style.setProperty('--turn', index);
                track.appendChild(fill);
                row.appendChild(track);
                row.appendChild(el('span', 'llv-reach__count', count.toLocaleString('en-US')));
                list.appendChild(row);
            });
            box.appendChild(list);
            return box;
        }

        /** One name is known: the page shows how far it reaches until the other one is chosen. */
        function show(entity) {
            drawn = null;
            clear(result).appendChild(reach(entity));
        }

        /* ---- Choosing ------------------------------------------------- */

        function remember() {
            const address = new URL(window.location.href);
            address.search = '?from=' + chosen.from.id + '&to=' + chosen.to.id;
            address.hash = '';
            window.history.replaceState(window.history.state, '', address);
        }

        function say(text) {
            drawn = null;
            clear(result).appendChild(el('p', 'llv-subtitle is-answer', text));
            spoken.textContent = text;
        }

        function run(keepAddress) {
            if (!chosen.from || !chosen.to) return;
            used = { hubs: new Set(), people: new Set() };
            const route = Engine.route(atlas, chosen.from.index, chosen.to.index, used);
            if (!keepAddress) { remember(); Atlas.hideKeyboard(); }
            if (!route) { say(chosen.from.index === chosen.to.index ? 'Choose two different names.' : 'The ledger holds no link between these two.'); return; }
            draw(route);
        }

        function next() {
            drawn.hubs.forEach(function (hub) { used.hubs.add(hub); });
            drawn.links.slice(1).forEach(function (step) { used.people.add(step.from); });
            const before = drawn.hubs.join();
            const route = Engine.route(atlas, drawn.from, drawn.to, used);
            if (!route || route.hubs.join() === before) {
                const button = result.querySelector('[data-llv-another]');
                button.disabled = true;
                button.textContent = 'This is the only route';
                spoken.textContent = 'This is the only route of this length.';
                return;
            }
            draw(route);
            result.querySelector('[data-llv-another]').focus({ preventScroll: true });
            // On a phone the button stands below the chain, and the first face of the new one is above the screen.
            if (result.querySelector('.llv-chain').getBoundingClientRect().top < 0) result.scrollIntoView({ block: 'start', behavior: Atlas.reducedMotion() ? 'auto' : 'smooth' });
        }

        /** Names run past in both fields for half a second, then two of them stay. A finger on the glass keeps them running. */
        function shuffle(pair) {
            window.clearInterval(shuffling);
            const names = Engine.famous(atlas);
            const settle = function () {
                window.clearInterval(shuffling);
                shuffling = 0;
                set('from', person(pair.from));
                set('to', person(pair.to));
                run();
            };
            if (Atlas.reducedMotion()) { settle(); return; }
            let left = 9;
            shuffling = window.setInterval(function () {
                if (!alive) return;
                if (--left < 0 && !Atlas.touched()) { settle(); return; }
                inputs.from.value = person(names[Math.floor(Math.random() * names.length)]).name;
                inputs.to.value = person(names[Math.floor(Math.random() * names.length)]).name;
            }, 60);
        }

        function failed() { if (alive) say('The ledger did not load. Please try again.'); }

        /* ---- Events --------------------------------------------------- */

        ['from', 'to'].forEach(function (side) {
            const other = side === 'from' ? 'to' : 'from';
            boxes.push(Atlas.combobox(inputs[side], {
                atlas: ready, kinds: ['person'], limit: 7, reopen: false,
                except: function () { return chosen[other]; },
                onPick: function (entity) {
                    set(side, entity);
                    if (chosen[other]) { run(); return; }
                    show(entity);
                    inputs[other].focus();
                }
            }));
            inputs[side].addEventListener('input', function () { chosen[side] = null; }, on);
            inputs[side].addEventListener('focus', function () { inputs[side].select(); }, on);
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            ready().then(function (answer) {
                atlas = answer;
                return Promise.all(['from', 'to'].map(function (side, index) {
                    if (chosen[side] || !inputs[side].value.trim()) return chosen[side];
                    return boxes[index].best().then(function (match) { if (match) set(side, match); return match; });
                }));
            }).then(function (both) {
                if (!alive) return;
                if (both[0] && both[1]) { run(); return; }
                const missing = both[0] ? 'to' : 'from';
                spoken.textContent = inputs[missing].value.trim() ? 'The ledger has no nominee with that name.' : 'Choose a name.';
                inputs[missing].focus();
            }).catch(failed);
        }, on);

        if (surprise) surprise.addEventListener('click', function () {
            ready().then(function (answer) {
                atlas = answer;
                const pair = Engine.surprise(atlas, Math.random, chosen.from && !chosen.to ? chosen.from.index : undefined);
                if (alive && pair) shuffle(pair);
            }).catch(failed);
        }, on);

        root.addEventListener('click', function (event) {
            const example = event.target.closest('[data-llv-example]');
            if (example && atlas && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
                const pair = example.dataset.llvExample.split(',').map(function (id) { return atlas.find(id); });
                if (!pair[0] || !pair[1]) return;
                event.preventDefault();
                set('from', pair[0]);
                set('to', pair[1]);
                run();
                // The fields and the answer come into view together. A phone has room for the answer alone.
                const above = result.getBoundingClientRect().top - root.getBoundingClientRect().top;
                (above < window.innerHeight * 0.4 ? root : result).scrollIntoView({ block: 'start', behavior: Atlas.reducedMotion() ? 'auto' : 'smooth' });
                return;
            }
            if (event.target.closest('[data-llv-another]')) next();
            const copy = event.target.closest('[data-llv-copy]');
            if (copy) Atlas.copy(window.location.href, copy, 'Link copied');
        }, on);

        const watch = window.ResizeObserver ? new ResizeObserver(arrange) : null;
        if (watch) watch.observe(result);

        // The way back: the chain comes after the browser has put the page back, so the page goes to its place again.
        const memory = Atlas.memory('lunara-connect');
        const left = memory.read(true);
        window.addEventListener('pagehide', function () { memory.write({ part: result.getBoundingClientRect().top }); }, on);

        const example = ready().then(function (answer) {
            if (!alive) return;
            atlas = answer;
            if (chosen.from || chosen.to || inputs.from.value !== inputs.from.defaultValue || inputs.to.value !== inputs.to.defaultValue) return;
            const address = new URLSearchParams(window.location.search);
            const wanted = ['from', 'to'].map(function (side) {
                const entity = atlas.find(root.dataset[side] || address.get(side));
                return entity && entity.kind === 'person' ? entity : null;
            });
            if (wanted[0] && !wanted[1]) {
                // From a profile page: one name is known, and the visitor chooses the other.
                set('from', wanted[0]);
                show(wanted[0]);
                return;
            }
            // One example a day opens by itself. The visitor's own pair always comes first.
            const today = examples.length ? examples[Math.floor(Date.now() / 864e5) % examples.length].dataset.llvExample.split(',') : [];
            const pair = wanted[0] && wanted[1] ? wanted : today.map(function (id) { return atlas.find(id); });
            if (!pair[0] || !pair[1]) return;
            set('from', pair[0]);
            set('to', pair[1]);
            run(true);
            if (!Atlas.touched()) memory.stand(left, result);
        }).catch(failed);
        Atlas.first(root, example, controller.signal);

        return function () {
            alive = false;
            window.clearInterval(shuffling);
            controller.abort();
            if (watch) watch.disconnect();
            boxes.forEach(function (box) { box.destroy(); });
            ['from', 'to'].forEach(function (side) { inputs[side].value = inputs[side].defaultValue; });
            clear(result);
        };
    }

    window.LunaraLedgerConnect = { create: create };
    Atlas.register('ledger-connect', '[data-ledger-connect]', create);
})();
