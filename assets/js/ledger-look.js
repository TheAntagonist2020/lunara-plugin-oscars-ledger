/*
 * A closer look at one film or person of the Oscar Ledger Explorer.
 *
 * A touch on a picture of the list opens it: the picture, the Oscars of each category, the rivals
 * and the companions with their faces. From here a reader goes to the page, to the wall of that film
 * or person, to a comparison, or on to the next face. ledger-explorer.js opens it and loads what its
 * links ask for.
 */
(function () {
    'use strict';

    if (window.LunaraLedgerLook) return;

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function many(number, one, more) { return Number(number).toLocaleString('en-US') + ' ' + (+number === 1 ? one : more); }
    /** `lost` is what stands after the nominations of a film or a person without an Oscar. */
    function counts(wins, nominations, lost) { return (+wins ? many(wins, 'Oscar', 'Oscars') + ' from ' : '') + many(nominations, 'nomination', 'nominations') + (+wins ? '' : lost); }

    function create(root, explorer) {
        const routes = { entity: root.dataset.lleEntityBase, circle: root.dataset.lleConnectionsBase, faces: root.dataset.lleFaces };
        if (!routes.entity || typeof window.HTMLDialogElement !== 'function') return null;
        const calm = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: true };
        const known = new Map(); // The address of an answer => the answer.
        let dialog = null, sheet = null, turn = 0, controller = null, back = null;

        function ask(address) {
            if (known.has(address)) return Promise.resolve(known.get(address));
            return window.fetch(address, { credentials: 'same-origin', signal: controller.signal })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) { if (data) known.set(address, data); return data; });
        }

        function build() {
            dialog = el('dialog', 'lle-look');
            dialog.setAttribute('aria-labelledby', 'lle-look-name');
            const shut = el('button', 'lle-look__close', '\u00d7');
            shut.type = 'button';
            shut.setAttribute('aria-label', 'Close');
            shut.addEventListener('click', function () { dialog.close(); });
            sheet = el('div', 'lle-look__sheet');
            dialog.append(shut, sheet);
            dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
            dialog.addEventListener('close', function () {
                turn++;
                if (controller) controller.abort();
                document.documentElement.classList.remove('has-look');
                if (back && back.isConnected) back.focus({ preventScroll: true });
                back = null;
            });
            root.appendChild(dialog);
        }

        function link(label, address, stays) {
            const node = el('a', '', label);
            node.href = address;
            if (stays) { node.rel = 'nofollow'; node.setAttribute('data-lle-nav', ''); }
            return node;
        }

        /** One row of faces. Someone without a picture does not stand in it. */
        function row(title, people, pictures, says, address) {
            const shown = people.filter(function (person) { return pictures.faces[person.id]; });
            if (!shown.length) return null;
            const part = el('section', 'lle-look__row'), list = el('ul');
            shown.forEach(function (person) {
                const item = el('li'), card = link('', address(person), address === compare), image = el('img');
                if (pictures.sets && pictures.sets[person.id]) {
                    image.sizes = '(min-width: 700px) 126px, 75px'; // A phone has 3 pixels for each point. 2 are sharp.
                    image.srcset = pictures.sets[person.id];
                }
                image.src = pictures.faces[person.id];
                image.alt = '';
                image.width = 200;
                image.height = 300;
                image.decoding = 'async';
                card.append(image, el('strong', '', person.name), el('span', '', says(person)));
                if (address !== compare) card.dataset.lleLook = person.id;
                item.appendChild(card);
                list.appendChild(item);
            });
            part.append(el('h3', '', title), list);
            return part;
        }
        function compare(person) { return person.compare_url; }
        function page(person) { return person.url; }

        function show(id, name, picture) {
            const mine = ++turn, film = id.indexOf('tt') === 0;
            if (controller) controller.abort();
            controller = new AbortController();
            sheet.textContent = '';
            dialog.scrollTop = 0;
            const top = el('div', 'lle-look__top'), words = el('div', 'lle-look__words'), title = el('h2', '', name);
            title.id = 'lle-look-name';
            const line = el('p', 'lle-look__line', '\u00a0'), links = el('p', 'lle-look__links'), races = el('ul', 'lle-look__races');
            if (picture) top.appendChild(picture);
            words.append(title, line, links);
            top.appendChild(words);
            sheet.append(top, races);
            if (!calm.matches && sheet.animate) sheet.animate([{ transform: 'translateX(36px)', opacity: 0.01 }, { transform: 'none', opacity: 1 }], { duration: 260, easing: 'cubic-bezier(.2, .8, .2, 1)' });

            links.append(
                link(film ? 'See its people' : id.indexOf('co') === 0 ? 'See its films' : 'See their films', explorer.base + '?entity=' + id, true),
                link('+ Compare', explorer.compare(id), true)
            );
            const entity = ask(routes.entity + encodeURIComponent(id)).catch(function () { return null; }).then(function (data) {
                if (mine !== turn) return null;
                if (!data || !data.name) { line.textContent = 'The ledger did not answer. Please try again.'; return null; }
                const first = (data.first_ceremony || {}).year_label || '', last = (data.last_ceremony || {}).year_label || '';
                title.textContent = data.name;
                line.textContent = (first ? (first === last ? first : first + ' to ' + last) + '. ' : '') + counts(data.wins, data.nominations, (data.last_ceremony || {}).ceremony > +root.dataset.lleNight ? ', no Oscar yet' : ', no Oscar') + '.';
                if (data.url) links.prepend(link(film ? 'Open the film' : id.indexOf('co') === 0 ? 'Open the studio' : 'Open the person', data.url));
                (data.categories || []).slice(0, 8).forEach(function (race) {
                    const item = el('li'), door = link('', explorer.base + '?entity=' + id + '&category=' + encodeURIComponent(race.slug), true);
                    door.append(el('span', '', race.name), ' ', el('strong', '', +race.wins ? race.wins + ' of ' + race.nominations + ' won' : many(race.nominations, 'nomination', 'nominations')));
                    if (+race.wins) door.className = 'is-won';
                    item.appendChild(door);
                    races.appendChild(item);
                });
                return data;
            });
            if (!routes.circle || !routes.faces) return;
            Promise.all([entity, ask(routes.circle + encodeURIComponent(id))]).then(function (answers) {
                const rivals = ((answers[1] || {}).rivals || []).slice(0, 8), friends = ((answers[1] || {}).collaborators || []).slice(0, 8);
                const ids = rivals.concat(friends).map(function (person) { return person.id; });
                if (mine !== turn || !answers[0] || !ids.length) return null;
                return ask(routes.faces + (routes.faces.indexOf('?') < 0 ? '?' : '&') + 'ids=' + ids.join(',')).then(function (data) {
                    if (mine !== turn || !data || !data.faces) return;
                    const own = (answers[1] || {}).collaborators_mode !== 'alumni';
                    [
                        row(film ? 'Its people' : 'Worked with', friends, data, function (person) {
                            return own ? many(person.shared_films, 'film', 'films') + (+person.shared_wins ? ', ' + many(person.shared_wins, 'Oscar', 'Oscars') : '') : counts(person.career_wins, person.career_nominations, '');
                        }, page),
                        row('Met in the same race', rivals, data, function (person) {
                            return many(person.matchups, 'race', 'races') + ', ' + person.beat_them + ' to ' + person.lost_to_them;
                        }, compare)
                    ].forEach(function (part) { if (part) sheet.appendChild(part); });
                });
            }).catch(function () { /* The reader went on, or the network failed: the first part stays. */ });
        }

        return {
            open: function (id, trigger) {
                if (!dialog) build();
                const card = trigger && trigger.closest('li'), image = card && card.querySelector('img'), named = card && card.querySelector('.lle-group__name, .lle-row__lead, strong');
                let picture = null;
                if (image) {
                    picture = image.cloneNode();
                    picture.removeAttribute('loading');
                    picture.sizes = '240px';
                }
                const name = named ? named.textContent : '';
                if (!dialog.open) {
                    back = trigger || null;
                    dialog.showModal();
                    document.documentElement.classList.add('has-look');
                }
                show(String(id).toLowerCase(), name, picture);
            },
            close: function () { if (dialog && dialog.open) { back = null; dialog.close(); } },
            dispose: function () {
                if (!dialog) return;
                back = null;
                if (dialog.open) dialog.close();
                dialog.remove();
                dialog = null;
            }
        };
    }

    window.LunaraLedgerLook = { create: create };
})();
