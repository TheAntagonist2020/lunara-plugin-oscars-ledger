/*
 * The Oscar atlas in the browser: every nomination, film and nominee decoded
 * from one immutable file (includes/class-aat-atlas.php documents the format).
 *
 * The Wall, Connect, The Race and Beat the Academy share this module: the
 * decoded ledger, an accent- and typo-tolerant search, the combobox that sits on
 * it, posters and portraits in batches, and one mount/teardown contract. Nothing
 * here writes HTML: every name reaches the page through textContent.
 */
(function () {
    'use strict';

    if (window.LunaraLedgerAtlas) return;

    const RACE_BASE = 35;
    const NOT_OFFICIAL = 'Not an official nominee';
    const FACES_PER_REQUEST = 24;
    const ROLES = {
        picture: 'Producer', artistic: 'Producer', directing: 'Director', actor: 'Actor', actress: 'Actress',
        'supporting-actor': 'Actor', 'supporting-actress': 'Actress', 'original-writing': 'Writer',
        'adapted-writing': 'Writer', international: 'Filmmaker', animated: 'Animation filmmaker',
        documentary: 'Documentary filmmaker', cinematography: 'Cinematographer', editing: 'Film editor',
        design: 'Production designer', costume: 'Costume designer', makeup: 'Makeup artist',
        score: 'Composer', song: 'Songwriter', sound: 'Sound artist', effects: 'Visual effects artist',
        casting: 'Casting director', shorts: 'Short filmmaker', honorary: 'Honoree',
        science: 'Scientific and technical honoree'
    };
    const ROLE_WEIGHTS = { Director: 2, Actor: 1.5, Actress: 1.5, Producer: 0.8 };
    /* The race groups behind each filter. `all` shows everything. */
    const FAMILIES = {
        all: null,
        picture: ['picture', 'artistic'],
        directing: ['directing'],
        acting: ['actor', 'actress', 'supporting-actor', 'supporting-actress'],
        writing: ['original-writing', 'adapted-writing'],
        music: ['score', 'song'],
        craft: ['cinematography', 'editing', 'design', 'costume', 'makeup', 'sound', 'effects', 'casting'],
        international: ['international']
    };

    /* ---- Small helpers ------------------------------------------------ */

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function clear(node) {
        while (node && node.firstChild) node.removeChild(node.firstChild);
        return node;
    }

    function fold(text) {
        return String(text).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
            .replace(/[øŒœæßłđð]/g, function (c) { return { 'ø': 'o', 'œ': 'oe', 'Œ': 'oe', 'æ': 'ae', 'ß': 'ss', 'ł': 'l', 'đ': 'd', 'ð': 'd' }[c]; })
            .replace(/['’.]/g, '').replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, ' ').trim();
    }

    function ordinal(n) {
        const v = n % 100;
        const suffix = ['th', 'st', 'nd', 'rd'];
        return n + (suffix[(v - 20) % 10] || suffix[v] || 'th');
    }

    function plural(n, one, many) {
        return n.toLocaleString('en-US') + ' ' + (n === 1 ? one : many || one + 's');
    }

    function list(items) {
        return items.length < 3 ? items.join(' and ') : items.slice(0, -1).join(', ') + ' and ' + items[items.length - 1];
    }

    /** Copies a text and says so on the button for two seconds. */
    function copy(text, button, done) {
        const before = button.dataset.llvWords || button.textContent;
        button.dataset.llvWords = before;
        const finish = function (worked) {
            button.textContent = worked ? done : 'Copy did not work';
            window.setTimeout(function () { button.textContent = before; }, 2000);
        };
        if (!window.navigator.clipboard) { finish(false); return; }
        window.navigator.clipboard.writeText(text).then(function () { finish(true); }, function () { finish(false); });
    }

    const still = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
    function reducedMotion() { return !!still.matches; }

    /**
     * Goes to a part of the page that a tap has changed, unless half of the screen shows it already.
     * With `block` 'nearest' it goes no farther than necessary, so the button stays in view too.
     * `heart` is what counts in a large part: the page stays only when all of it is in view.
     */
    function bring(node, block, heart) {
        const box = (heart || node).getBoundingClientRect(), high = window.innerHeight, whole = Math.min(box.height, high);
        if (Math.min(box.bottom, high) - Math.max(box.top, 0) >= (heart ? whole - 8 : whole / 2)) return;
        node.scrollIntoView({ block: block || 'start', behavior: reducedMotion() ? 'instant' : 'smooth' });
    }

    /**
     * What the visitor sees first comes first on a slow line. The pictures below it wait for `work`, or until the visitor
     * goes on (.is-complete in ledger-live.css and ledger-mosaic.css). Their frames stand from the start. A visitor whom
     * the browser has put below it already, on the way back, sees them first.
     */
    function first(root, work, signal) {
        const go = function () { root.classList.add('is-complete'); };
        if (window.scrollY > 0) { go(); return; }
        work.then(go, go);
        window.addEventListener('scroll', go, { once: true, passive: true, signal: signal });
    }

    const finger = window.matchMedia ? window.matchMedia('(pointer: coarse)') : { matches: false };

    /** The keyboard of a phone covers half the page. It goes away when the answer comes. */
    function hideKeyboard() {
        const field = document.activeElement;
        if (finger.matches && field && field.tagName === 'INPUT') field.blur();
    }

    let pressed = false, lifted = -Infinity;
    if (finger.matches) {
        document.addEventListener('pointerdown', function () { pressed = true; }, { capture: true, passive: true });
        ['pointerup', 'pointercancel'].forEach(function (name) {
            document.addEventListener(name, function () { pressed = false; lifted = Date.now(); }, { capture: true, passive: true });
        });
    }

    /**
     * A finger is on the glass, or was there a moment ago. What plays by itself waits for it:
     * Safari on an iPhone gives up a tap when a link or a picture comes into view during that tap.
     */
    function touched() { return pressed || Date.now() - lifted < 500; }

    /** Calls `done` when the first look of the page is complete. The pictures of later wait for it. */
    function complete(done) {
        let told = false;
        const tell = function () { if (!told) { told = true; done(); } };
        if (document.readyState === 'complete') { tell(); return; }
        window.addEventListener('load', tell, { once: true });
        window.setTimeout(tell, 5000); // A script of another site can hold that event back.
    }

    /**
     * Calls `done` when the first look of the page is complete, or the visitor goes on, and this part is one screen
     * away. On a slow line Chrome loads the pictures 4 screens ahead, and Safari only those in view.
     *
     * @return function that stops the wait.
     */
    function later(root, done) {
        if (!window.IntersectionObserver) { done(); return function () {}; }
        const watch = new IntersectionObserver(function (entries) {
            if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
            watch.disconnect();
            done();
        }, { rootMargin: '100% 0px' });
        const off = new AbortController(), start = function () { if (!off.signal.aborted) watch.observe(root); };
        complete(start);
        window.addEventListener('scroll', start, { signal: off.signal, once: true, passive: true });
        return function () { off.abort(); watch.disconnect(); };
    }

    /**
     * A picture of this site, ready for a canvas. The browser reads it beside the page: with an <img> the page
     * stands still at the first drawing, on a phone for 0.2 seconds.
     */
    function decoded(file) {
        const plain = function () { const image = new Image(); image.src = file; return image.decode().then(function () { return image; }); };
        if (!window.createImageBitmap) return plain();
        return window.fetch(file).then(function (answer) { return answer.blob(); }).then(function (blob) { return window.createImageBitmap(blob); }).catch(plain);
    }

    /* ---- Decoding ----------------------------------------------------- */

    /** What happened to one row. The Wall asks before the names load, so the grid answers too. */
    function result(row) { return this.won[row] ? 'Won' : this.official[row] ? 'Nominated' : NOT_OFFICIAL; }

    function decodeGrid(raw) {
        const total = raw.race.length;
        const cer = new Uint8Array(total);
        const race = new Uint8Array(total);
        const won = new Uint8Array(total);
        // What counts as a nomination. A name that the Academy only considered stands on the Wall, and no count holds it.
        const official = new Uint8Array(total).fill(1);
        const ceremonies = [];
        let at = 0;
        raw.ceremonies.forEach(function (entry, index) {
            ceremonies.push({ index: index, number: entry[0], year: entry[1], sort: entry[2], start: at, count: entry[3], label: ordinal(entry[0]) });
            cer.fill(index, at, at + entry[3]);
            at += entry[3];
        });
        if (at !== total || raw.won.length !== total) throw new Error('The atlas rows do not match its ceremonies.');
        for (let i = 0; i < total; i++) {
            race[i] = raw.race.charCodeAt(i) - RACE_BASE;
            won[i] = raw.won.charCodeAt(i) === 49 ? 1 : 0;
        }
        (raw.unofficial || []).forEach(function (row) { official[row] = 0; });
        return {
            key: raw.key, total: total, cer: cer, race: race, won: won, official: official, result: result, ceremonies: ceremonies,
            groups: raw.groups.map(function (entry, index) { return { index: index, key: entry[0], name: entry[1] }; }),
            races: raw.races.map(function (entry, index) { return { index: index, slug: entry[0], name: entry[1], group: entry[2], detail: !!entry[3], eras: entry[4] || [] }; })
        };
    }

    function unpackIds(packed, prefix) {
        return packed === '' ? [] : packed.split('|').map(function (id) {
            if (id.charAt(0) === '=') return id.slice(1);
            const company = id.slice(0, 2) === 'c.';
            return (company ? 'co' : prefix) + String(parseInt(company ? id.slice(2) : id, 36)).padStart(7, '0');
        });
    }

    function decode(raw) {
        const atlas = decodeGrid(raw);
        const total = atlas.total;
        const filmIds = unpackIds(raw.films.ids, 'tt');
        const nameIds = unpackIds(raw.names.ids, 'nm');
        const films = { ids: filmIds, names: raw.films.names.split('|'), rows: filmIds.map(function () { return []; }) };
        const names = {
            ids: nameIds, names: raw.names.names.split('|'), rows: nameIds.map(function () { return []; }),
            company: nameIds.map(function (id) { return id.slice(0, 2) === 'co'; })
        };
        const film = new Int32Array(total).fill(-1);
        const people = new Array(total);
        const detail = new Array(total);
        const details = raw.details.split('|');
        let nextFilm = 0, nextName = 0, nextDetail = 0;
        raw.credits.split(';').forEach(function (line, i) {
            const tokens = line.split(',');
            if (tokens[0] !== '') film[i] = tokens[0] === '*' ? nextFilm++ : parseInt(tokens[0], 36);
            people[i] = tokens.slice(1).map(function (token) { return token === '*' ? nextName++ : parseInt(token, 36); });
            detail[i] = atlas.races[atlas.race[i]].detail ? details[nextDetail++] || '' : '';
            if (film[i] >= 0) films.rows[film[i]].push(i);
            people[i].forEach(function (index) { names.rows[index].push(i); });
        });
        if (nextFilm !== films.ids.length || nextName !== names.ids.length || films.names.length !== films.ids.length || names.names.length !== names.ids.length) {
            throw new Error('The atlas credits do not match its names.');
        }
        return Object.assign(atlas, { base: raw.base, films: films, names: names, film: film, people: people, detail: detail, plain: raw.plain || {} }, methods);
    }

    /* ---- Reading the ledger ------------------------------------------- */

    const methods = {
        /** 'film', 'person' or 'company' plus a list position, from an IMDb ID. */
        find: function (id) {
            id = String(id || '').toLowerCase();
            const kind = id.slice(0, 2) === 'tt' ? 'film' : 'name';
            const book = kind === 'film' ? this.films : this.names;
            const index = book.ids.indexOf(id);
            return index < 0 ? null : this.entity(kind, index);
        },
        entity: function (kind, index) {
            const film = kind === 'film';
            const book = film ? this.films : this.names;
            const rows = book.rows[index];
            let wins = 0, nominations = 0, poster = -1, best = -1;
            rows.forEach(function (row) {
                wins += this.won[row];
                nominations += this.official[row];
                // The poster that stands for a person without a portrait: a film that won for them, else the newest one.
                const rank = this.won[row] * 2 + this.official[row];
                if (!film && this.film[row] >= 0 && rank >= best) { best = rank; poster = this.film[row]; }
            }, this);
            return {
                kind: film ? 'film' : (book.company[index] ? 'company' : 'person'), index: index, id: book.ids[index], name: book.names[index],
                rows: rows, nominations: nominations, wins: wins, first: this.ceremonies[this.cer[rows[0]]], last: this.ceremonies[this.cer[rows[rows.length - 1]]],
                poster: poster < 0 ? '' : this.films.ids[poster]
            };
        },
        url: function (entity) {
            return this.base + (entity.kind === 'film' ? 'title/' : entity.kind === 'company' ? 'company/' : 'name/') + entity.id + '/';
        },
        ceremonyUrl: function (number) { return this.base + 'ceremony/' + number + '/'; },
        raceUrl: function (slug) { return this.base + 'category/' + slug + '/'; },
        /** The race as it was called at that ceremony. */
        raceName: function (race, number) {
            let name = this.races[race].name;
            this.races[race].eras.forEach(function (era) { if (number && number >= era[0]) name = era[1]; });
            return name;
        },
        /** Who a row credits, in words. */
        credit: function (row, most) {
            const people = this.people[row];
            if (!people.length) return this.plain[row] || '';
            const shown = people.slice(0, most || people.length).map(function (index) { return this.names.names[index]; }, this);
            return people.length > shown.length ? shown.join(', ') + ' and ' + plural(people.length - shown.length, 'other') : list(shown);
        },
        filmName: function (row) { return this.film[row] < 0 ? '' : this.films.names[this.film[row]]; },
        /**
         * What a person is known for in this ledger. Directing and acting count for
         * more: a director who also produced is still a director.
         */
        role: function (entity) {
            if (entity.kind === 'film') return 'Film';
            if (entity.kind === 'company') return 'Studio';
            const scores = {};
            let best = 'Nominee';
            entity.rows.forEach(function (row) {
                const role = ROLES[this.groups[this.races[this.race[row]].group].key] || 'Nominee';
                scores[role] = (scores[role] || 0) + (ROLE_WEIGHTS[role] || 1);
                if (scores[role] > (scores[best] || 0)) best = role;
            }, this);
            return best;
        },
        /** "21 nominations, 3 wins" */
        tally: function (entity) {
            if (!entity.nominations) return NOT_OFFICIAL;
            return plural(entity.nominations, 'nomination') + ', ' + (entity.wins ? plural(entity.wins, 'win') : 'no wins');
        },
        years: function (entity) {
            return entity.first === entity.last ? entity.first.year : entity.first.year + ' to ' + entity.last.year;
        },
        search: function (query, options) { return search(this, query, options || {}); }
    };

    /* ---- Search ------------------------------------------------------- */

    function searchIndex(atlas) {
        if (atlas.index) return atlas.index;
        const entries = [];
        const add = function (entry) {
            entry.key = fold(entry.key || entry.name);
            entry.words = entry.key.split(' ');
            // "MGM" and "EEAAO": the letters people type for a long name.
            if (entry.words.length > 2 && (entry.kind === 'film' || entry.kind === 'company')) entry.letters = entry.words.map(function (word) { return word.charAt(0); }).join('');
            if (entry.also) entry.words = entry.words.concat(fold(entry.also).split(' '));
            entries.push(entry);
        };
        atlas.films.names.forEach(function (name, index) { add({ kind: 'film', name: name, index: index, weight: atlas.films.rows[index].length }); });
        atlas.names.names.forEach(function (name, index) { add({ kind: atlas.names.company[index] ? 'company' : 'person', name: name, index: index, weight: atlas.names.rows[index].length }); });
        atlas.groups.forEach(function (group) {
            const races = atlas.races.filter(function (race) { return race.group === group.index; });
            add({ kind: 'race', name: group.name, index: group.index, weight: 40, also: races.map(function (race) { return race.name + ' ' + race.slug; }).join(' ') });
        });
        atlas.ceremonies.forEach(function (ceremony) {
            add({ kind: 'ceremony', name: ceremony.label + ' Academy Awards', key: ceremony.year + ' ' + ceremony.number + ' ' + ceremony.label + ' academy awards ceremony', index: ceremony.index, weight: 30 });
        });
        atlas.index = entries;
        return entries;
    }

    /** One inserted, missing, changed or swapped letter between two words. */
    function nearly(a, b) {
        if (Math.abs(a.length - b.length) > 1) return false;
        let i = 0;
        while (i < a.length && i < b.length && a[i] === b[i]) i++;
        const x = a.slice(i), y = b.slice(i);
        return x.slice(1) === y.slice(1) || x.slice(1) === y || x === y.slice(1) || (x.length > 1 && x[0] === y[1] && x[1] === y[0] && x.slice(2) === y.slice(2));
    }

    function search(atlas, query, options) {
        const phrase = fold(query);
        if (phrase.length < 2) return [];
        const terms = phrase.split(' ');
        const kinds = options.kinds || null;
        const limit = options.limit || 8;
        const collect = function (matches) {
            const found = [];
            searchIndex(atlas).forEach(function (entry) {
                if (kinds && kinds.indexOf(entry.kind) < 0) return;
                if (options.except && options.except.kind === entry.kind && options.except.index === entry.index) return;
                if (!matches(entry)) return;
                let score = Math.log2(entry.weight + 1) * 22;
                if (entry.key === phrase) score += 420;
                else if (entry.key.indexOf(phrase) === 0) score += 180;
                else if ((' ' + entry.key).indexOf(' ' + phrase) >= 0) score += 120;
                // A film with one word more than the query is closer than one with six more.
                score -= Math.min(6, Math.max(0, entry.words.length - terms.length)) * 6;
                found.push({ entry: entry, score: score });
            });
            return found;
        };
        let found = collect(function (entry) {
            if (terms.length === 1 && phrase.length > 2 && entry.letters === phrase) return true;
            return terms.every(function (term) { return entry.words.some(function (word) { return word.indexOf(term) === 0; }); });
        });
        let guessed = false;
        if (!found.length) {
            guessed = true;
            found = collect(function (entry) {
                return terms.every(function (term) {
                    return entry.words.some(function (word) { return word.indexOf(term) === 0 || (term.length > 3 && nearly(term, word)); });
                });
            });
        }
        found.sort(function (a, b) { return b.score - a.score || b.entry.weight - a.entry.weight || a.entry.name.localeCompare(b.entry.name); });
        return found.slice(0, limit).map(function (item) { return Object.assign({ guessed: guessed }, describe(atlas, item.entry)); });
    }

    function describe(atlas, entry) {
        if (entry.kind === 'race') {
            return { kind: 'race', index: entry.index, name: entry.name, meta: 'Race' };
        }
        if (entry.kind === 'ceremony') {
            return { kind: 'ceremony', index: entry.index, name: entry.name, meta: atlas.ceremonies[entry.index].year };
        }
        const entity = atlas.entity(entry.kind === 'film' ? 'film' : 'name', entry.index);
        entity.meta = (entity.kind === 'film' ? 'Film, ' + entity.first.year : atlas.role(entity)) + ' · ' + atlas.tally(entity);
        return entity;
    }

    /* ---- Loading ------------------------------------------------------ */

    const files = new Map();

    /** One request per page for each address; a failed one can be tried again. The mode matches the preload in the head. */
    function load(url) {
        if (!files.has(url)) {
            const pending = window.fetch(url, { credentials: 'same-origin' }).then(function (response) {
                if (!response.ok) throw new Error('The atlas answered ' + response.status + '.');
                return response.json();
            }).then(decode);
            pending.catch(function () { files.delete(url); });
            files.set(url, pending);
        }
        return files.get(url);
    }

    const faceUrls = new Map();
    let waiting = new Map();
    let flushing = 0;

    function flush(endpoint) {
        const batch = waiting;
        waiting = new Map();
        flushing = 0;
        const ids = Array.from(batch.keys()).sort();
        for (let at = 0; at < ids.length; at += FACES_PER_REQUEST) {
            const some = ids.slice(at, at + FACES_PER_REQUEST);
            window.fetch(endpoint + (endpoint.indexOf('?') < 0 ? '?' : '&') + 'ids=' + some.join(','), { credentials: 'omit' })
                .then(function (response) { return response.ok ? response.json() : { faces: {} }; })
                .catch(function () { return { faces: {} }; })
                .then(function (answer) {
                    some.forEach(function (id) {
                        const url = String((answer.faces || {})[id] || '');
                        batch.get(id)(/^https:\/\//.test(url) ? { url: url, set: String((answer.sets || {})[id] || '') } : null);
                    });
                });
        }
    }

    /** The poster or portrait the site holds for an IMDb ID, with its other widths, or null. */
    function face(endpoint, id) {
        if (!endpoint || !/^(tt|nm)\d{6,10}$/.test(id)) return Promise.resolve(null);
        if (!faceUrls.has(id)) {
            faceUrls.set(id, new Promise(function (resolve) {
                waiting.set(id, resolve);
                if (!flushing) flushing = window.setTimeout(flush, 30, endpoint);
            }));
        }
        return faceUrls.get(id);
    }

    /**
     * A picture box: the poster or the portrait that the site holds, else the poster
     * of a film of that person (`poster`). Where no picture exists there is no box
     * (`is-bare`). The name is always beside it, so it is silent.
     */
    function plate(endpoint, entity, className) {
        const box = el('span', 'llv-plate' + (className ? ' ' + className : ''));
        box.setAttribute('aria-hidden', 'true');
        const bare = function () { box.classList.add('is-bare'); };
        face(endpoint, entity.id).then(function (picture) {
            return picture || face(endpoint, entity.poster);
        }).then(function (picture) {
            if (!picture) { bare(); return; }
            if (!box.isConnected && !box.parentNode) return;
            const img = el('img', 'llv-plate__img');
            img.alt = '';
            img.decoding = 'async';
            img.width = 200;
            img.height = 300;
            img.addEventListener('load', function () { box.classList.add('has-image'); });
            img.addEventListener('error', function () { img.remove(); bare(); });
            if (picture.set) {
                img.sizes = (box.offsetWidth || 100) + 'px';
                img.srcset = picture.set;
            }
            img.src = picture.url;
            box.appendChild(img);
        });
        return box;
    }

    /* ---- Combobox ----------------------------------------------------- */

    let sequence = 0;
    const MATCHES_PX = 320; // The room for five matches under a field.

    /**
     * An ARIA 1.2 combobox over the atlas search. The input stays an ordinary
     * form field: without a match, Enter submits the form to the Explorer.
     *
     * options: atlas () => Promise, kinds, except () => entity, limit, onPick
     */
    function combobox(input, options) {
        const box = input.closest('[data-llv-combobox]') || input.parentNode;
        const menu = el('ul', 'llv-menu');
        const status = el('span', 'llv-sr');
        const controller = new AbortController();
        const on = { signal: controller.signal };
        let items = [], active = -1, asked = 0;

        menu.id = 'llv-menu-' + (++sequence);
        menu.hidden = true;
        menu.setAttribute('role', 'listbox');
        menu.setAttribute('aria-label', 'Matches');
        status.setAttribute('role', 'status');
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', menu.id);
        input.autocomplete = 'off';
        box.appendChild(menu);
        box.appendChild(status);

        function close() {
            menu.hidden = true;
            active = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }

        function mark(next) {
            const nodes = menu.children;
            if (nodes[active]) nodes[active].setAttribute('aria-selected', 'false');
            active = next;
            if (!nodes[active]) { input.removeAttribute('aria-activedescendant'); return; }
            nodes[active].setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', nodes[active].id);
            nodes[active].scrollIntoView({ block: 'nearest' });
        }

        function pick(item) {
            asked++;
            close();
            options.onPick(item);
        }

        /**
         * The keyboard of a phone covers the lower half of the page, and the matches with it.
         * So the field goes up to its scroll-margin when they open, and the list ends above the keys.
         */
        function rise() {
            const view = window.visualViewport;
            if (!finger.matches || !view || document.activeElement !== input) return;
            // With its keyboard open, Safari on an iPhone counts these boxes from the visible part of the page,
            // and other browsers from the part behind the keys. Both know how far it is to the start of the page.
            const start = document.documentElement.getBoundingClientRect().top + view.pageTop;
            const place = input.getBoundingClientRect();
            const edge = parseFloat(window.getComputedStyle(box).scrollMarginTop) || 0;
            menu.style.maxHeight = '';
            if (view.height - (place.bottom - start) > MATCHES_PX) return;
            menu.style.maxHeight = Math.max(180, view.height - edge - place.height - 16) + 'px';
            window.scrollBy({ top: place.top - start - edge, behavior: reducedMotion() ? 'instant' : 'smooth' });
        }

        function show(found) {
            items = found;
            clear(menu);
            found.forEach(function (item, index) {
                const option = el('li', 'llv-menu__item');
                option.id = menu.id + '-' + index;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.appendChild(el('span', 'llv-menu__name', item.name));
                option.appendChild(el('span', 'llv-menu__meta', item.meta));
                // The field keeps the focus, so the list is still there for the click.
                option.addEventListener('mousedown', function (event) { event.preventDefault(); });
                option.addEventListener('click', function () { pick(item); });
                menu.appendChild(option);
            });
            const opens = menu.hidden && found.length > 0;
            active = -1;
            menu.hidden = !found.length;
            if (opens) rise();
            input.setAttribute('aria-expanded', String(!!found.length));
            input.removeAttribute('aria-activedescendant');
            status.textContent = found.length
                ? (found[0].guessed ? 'No exact match. Closest: ' : '') + plural(found.length, 'match', 'matches') + '.'
                : 'No match in the ledger.';
        }

        function look() {
            const query = input.value.trim();
            const ticket = ++asked;
            if (query.length < 2) { close(); clear(menu); items = []; status.textContent = ''; return; }
            options.atlas().then(function (atlas) {
                if (ticket !== asked || controller.signal.aborted || (document.activeElement !== input && !finger.matches)) return;
                show(atlas.search(query, { kinds: options.kinds, limit: options.limit || 8, except: options.except ? options.except() : null }));
            }).catch(function () { if (ticket === asked) close(); });
        }

        input.addEventListener('input', look, on);
        input.addEventListener('focus', function () { options.atlas().catch(function () {}); if (input.value.trim().length > 1 && options.reopen !== false) look(); }, on);
        input.addEventListener('blur', function (event) {
            // "Done" on the keyboard of a phone leaves the field for nothing else: the matches stay, to read and to tap.
            if (finger.matches && !event.relatedTarget) return;
            asked++;
            close();
        }, on);
        // A tap elsewhere closes them. A finger that scrolls the page ends in pointercancel, and they stay.
        document.addEventListener('pointerup', function (event) { if (!box.contains(event.target)) { asked++; close(); } }, on);
        input.addEventListener('keydown', function (event) {
            if (event.isComposing) return;
            if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && items.length) {
                event.preventDefault();
                menu.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                const step = event.key === 'ArrowDown' ? 1 : -1;
                mark(active < 0 ? (step > 0 ? 0 : items.length - 1) : (active + step + items.length) % items.length);
            } else if (event.key === 'Enter' && !menu.hidden && items.length) {
                event.preventDefault();
                pick(items[Math.max(0, active)]);
            } else if (event.key === 'Escape' && !menu.hidden) {
                event.preventDefault();
                close();
            }
        }, on);

        return {
            close: close,
            /** The best match for what the visitor typed, for a submit without a choice. */
            best: function () {
                return options.atlas().then(function (atlas) {
                    return atlas.search(input.value, { kinds: options.kinds, limit: 1, except: options.except ? options.except() : null })[0] || null;
                });
            },
            destroy: function () { controller.abort(); menu.remove(); status.remove(); }
        };
    }

    /* ---- Addresses of pictures ---------------------------------------- */

    const CROPS = [200, 400, 600, 780];
    const SCENES = [300, 500, 780, 1280];
    const WIDE_SCENES = [1920, 2560];

    /** The pictures that a page of the record names in its data (AAT_Record_Page::addresses()), each at least `need` pixels wide where the original allows it. */
    function addresses(data) {
        const enough = function (widths, need) { return widths.find(function (width) { return width >= need; }) || widths[widths.length - 1]; };
        /** Some pictures come with all of their addresses. */
        const listed = function (known, need) { return known[enough(Object.keys(known).map(Number).sort(function (a, b) { return a - b; }), need)]; };
        const parts = function (known) { const cut = known.lastIndexOf(' '); return [known.slice(0, cut), Number(known.slice(cut + 1))]; };
        const still = function (known, need) {
            if (!known || typeof known !== 'string') return known ? listed(known, need) : '';
            const file = parts(known);
            const wide = need <= 1280 || !data.wide.length ? [] : WIDE_SCENES.filter(function (width) { return width <= file[1]; });
            return wide.length ? data.wide[0] + file[0] + data.wide[1].replace('{w}', enough(wide, need)) : data.tmdb + 'w' + enough(SCENES, need) + file[0];
        };
        return {
            /** A poster or a portrait. */
            face: function (id, need) {
                const known = data.files[id];
                if (!known || typeof known !== 'string') return known ? listed(known, need) : '';
                const file = parts(known), width = Math.min(enough(CROPS, need), file[1]);
                return data.crop[0] + file[0] + data.crop[1].replace('{w}', width).replace('{h}', Math.round(width * 1.5));
            },
            still: still,
            /** The still of a film that the data names by its film. */
            scene: function (film, need) { return still(data.stills[film], need); },
            /** The same still out of focus, as a small canvas. It needs no file. */
            soft: function (film) { const code = data.colors && data.colors[film]; return code ? soft(code) : null; },
            /** Where a box that is narrower than this still holds it, from the left: its faces stay in the picture. */
            from: function (film) { return (data.places && film in data.places ? data.places[film] : 50) + '%'; }
        };
    }

    /* ---- A scene out of focus ------------------------------------------ */

    const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
    const WAVES = [[10, 6], [4, 3], [4, 3]]; // The light, yellow against blue, red against green: so many waves across and down.

    const waves = new Map();
    /** One wave of light, `count` halves of it on `size` pixels. */
    function wave(count, size) {
        const name = count + '/' + size;
        if (!waves.has(name)) waves.set(name, Float32Array.from({ length: size }, function (_, at) { return Math.cos(Math.PI * count * (at + .5) / size); }));
        return waves.get(name);
    }

    /** Draws a scene from its letters in data/still-colors.php. tests/tools/still-colors/mix.py tells what each of them means. */
    function soft(code) {
        const canvas = el('canvas'), wide = canvas.width = 32, high = canvas.height = 18;
        const brush = canvas.getContext('2d'), picture = brush.createImageData(wide, high);
        const number = function (at) { return LETTERS.indexOf(code[at]) / 63; };
        let at = 6;
        const planes = WAVES.map(function (size, channel) {
            const plane = new Float32Array(wide * high).fill(channel ? number(channel) * 2 - 1 : number(0)), scale = Math.pow(number(channel + 3), 2);
            for (let row = 0; row < size[1]; row++) {
                const down = wave(row, high), line = new Float32Array(wide); // All waves across, as one line.
                for (let column = row ? 0 : 1; column * size[1] < size[0] * (size[1] - row); column++) {
                    const strength = (number(at++) * 2 - 1) * scale;
                    const across = wave(column, wide);
                    for (let x = 0; x < wide; x++) line[x] += strength * across[x];
                }
                for (let i = 0; i < plane.length; i++) plane[i] += line[i % wide] * down[(i / wide) | 0];
            }
            return plane;
        });
        const pixels = picture.data;
        for (let i = 0; i < wide * high; i++) {
            const blue = planes[0][i] - planes[1][i] * 2 / 3, red = (3 * planes[0][i] - blue + planes[2][i]) / 2;
            pixels[i * 4] = red * 255;
            pixels[i * 4 + 1] = (red - planes[2][i]) * 255;
            pixels[i * 4 + 2] = blue * 255;
            pixels[i * 4 + 3] = 255;
        }
        brush.putImageData(picture, 0, 0);
        return canvas;
    }

    /** A small drawing grows to twice its size again and again, so that no pixel shows. The canvas of Safari has no blur. */
    function enlarge(canvas) {
        while (canvas.width < 128) {
            const next = el('canvas');
            next.width = canvas.width * 2;
            next.height = canvas.height * 2;
            next.getContext('2d').drawImage(canvas, 0, 0, next.width, next.height);
            canvas = next;
        }
        return canvas;
    }

    /* ---- The way back -------------------------------------------------- */

    /**
     * What the visitor left on a page, for the way back. A browser that keeps the whole page does
     * not need it, but no browser keeps the page of a person who is logged in.
     */
    function memory(name) {
        const key = function () { return name + ':' + window.location.pathname + window.location.search; };
        return {
            /** What the visitor left. `reload`: also after a new load. A phone does that by itself when it needs the room. */
            read: function (reload) {
                const way = window.performance.getEntriesByType('navigation')[0];
                if (!way || !(way.type === 'back_forward' || (reload && way.type === 'reload'))) return {};
                try { return JSON.parse(window.sessionStorage.getItem(key())) || {}; } catch (error) { return {}; }
            },
            write: function (state) {
                try { window.sessionStorage.setItem(key(), JSON.stringify(Object.assign({ top: window.scrollY }, state))); } catch (error) { /* The visitor allows no storage. */ }
            },
            /**
             * Puts the page back to its place. Call it when all parts are as the visitor left them. The browser does it
             * too early: the parts above are still closed then. Safari cuts a place that the page does not reach yet, and
             * goes to that wrong place again when the last picture is there. So it gets no turn until then.
             *
             * A `part` stands `left.part` pixels below the top of the screen again, and it stays there while the page
             * still finds its size, until the visitor does something. Not every Safari holds a page in its place by
             * itself, and one that does can hold it at another part than the one that the visitor left.
             */
            stand: function (left, part) {
                if (typeof left.top !== 'number') return;
                const free = function () { window.setTimeout(function () { window.history.scrollRestoration = 'auto'; }, 500); };
                const set = function () { window.scrollTo({ top: part ? window.scrollY + part.getBoundingClientRect().top - left.part : left.top, behavior: 'instant' }); };
                window.history.scrollRestoration = 'manual';
                set();
                if (document.readyState === 'complete') free(); else window.addEventListener('load', free, { once: true });
                if (!part || !window.ResizeObserver) return;
                const end = new AbortController(), stop = function () { end.abort(); };
                const again = function () { if (!end.signal.aborted && part.isConnected) set(); };
                const watch = new ResizeObserver(function () { again(); window.requestAnimationFrame(again); });
                watch.observe(document.body);
                end.signal.addEventListener('abort', function () { watch.disconnect(); });
                ['pointerdown', 'wheel', 'keydown'].forEach(function (name) { window.addEventListener(name, stop, { passive: true, signal: end.signal }); });
                window.setTimeout(stop, 10000);
            }
        };
    }

    /* ---- Mounting ----------------------------------------------------- */

    /**
     * Mounts create(root) => dispose() on every element that matches, once, with
     * the theme's page lifecycle when it is there and the document's when not.
     */
    function register(name, selector, create) {
        let live = [];
        const mount = function (scope) {
            scope = scope && scope.querySelectorAll ? scope : document;
            const roots = Array.from(scope.querySelectorAll(selector));
            if (scope.matches && scope.matches(selector)) roots.unshift(scope);
            roots.forEach(function (root) {
                if (!live.some(function (entry) { return entry.root === root; })) live.push({ root: root, dispose: create(root) || function () {} });
            });
        };
        const teardown = function (scope) {
            live = live.filter(function (entry) {
                if (scope && scope !== document && !scope.contains(entry.root)) return true;
                entry.dispose();
                return false;
            });
        };
        if (window.LunaraApp && typeof window.LunaraApp.register === 'function') {
            window.LunaraApp.register(name, function (scope) { mount(scope); return function () { teardown(scope); }; });
            return;
        }
        window.addEventListener('lunara:page:mount', function (event) { mount(event.detail && event.detail.root); });
        window.addEventListener('lunara:page:teardown', function (event) { teardown(event.detail && event.detail.root); });
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { mount(document); }, { once: true });
        else mount(document);
    }

    window.LunaraLedgerAtlas = {
        bring: bring, first: first,
        decode: decode, decodeGrid: decodeGrid, load: load, face: face, plate: plate, combobox: combobox, register: register, families: FAMILIES, copy: copy,
        el: el, clear: clear, fold: fold, ordinal: ordinal, plural: plural, list: list, reducedMotion: reducedMotion, hideKeyboard: hideKeyboard, touched: touched, addresses: addresses, enlarge: enlarge, memory: memory, complete: complete, later: later, decoded: decoded
    };

    /** A part further down on a page. Its pictures wait for later() (.llv-later in ledger-live.css). */
    register('ledger-later', '.llv-later', function (root) {
        return later(root, function () {
            root.querySelectorAll('img').forEach(function (img) { img.loading = 'eager'; });
            root.classList.add('is-near');
        });
    });
})();
