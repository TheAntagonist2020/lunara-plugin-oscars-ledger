/*
 * What the live views compute from the atlas, without a screen:
 *
 *   route()      the shortest chain of films between two nominees
 *   reach()      how many nominees stand 1, 2, 3 … films away
 *   standings()  who led after each ceremony
 *   ballot()     the races of one ceremony as questions
 *   daily()      seven races for one date, the same for everyone
 *   diary        the visitor's answers of the day, kept in this browser only
 *
 * Every answer comes from the decoded ledger; nothing here is invented or random
 * without a seed the caller can repeat.
 */
(function () {
    'use strict';

    const Atlas = window.LunaraLedgerAtlas;
    if (!Atlas || Atlas.engine) return;

    /* ---- The network of nominees -------------------------------------- */

    const FACES = ['directing', 'actor', 'actress', 'supporting-actor', 'supporting-actress'];
    const RACE_COST = 6; // A shared race stands in for a film only when no chain of films exists.

    /**
     * People meet in hubs: a film that credits both, or a race that both ran in at
     * one ceremony. Studios stay out, or every MGM film would touch every other.
     */
    function network(atlas) {
        if (atlas.network) return atlas.network;
        const films = atlas.films.ids.length;
        const hubs = atlas.films.ids.map(function () { return []; });
        const hubsOf = atlas.names.ids.map(function () { return []; });
        const numbers = new Map();
        const contests = [];
        const join = function (hub, person) {
            if (atlas.names.company[person] || hubs[hub].indexOf(person) >= 0) return;
            hubs[hub].push(person);
            hubsOf[person].push(hub);
        };
        for (let row = 0; row < atlas.total; row++) {
            const contest = atlas.cer[row] * 256 + atlas.race[row];
            if (!numbers.has(contest)) {
                numbers.set(contest, hubs.length);
                contests.push({ ceremony: atlas.cer[row], race: atlas.race[row] });
                hubs.push([]);
            }
            atlas.people[row].forEach(function (person) {
                if (atlas.film[row] >= 0) join(atlas.film[row], person);
                join(numbers.get(contest), person);
            });
        }
        atlas.network = { films: films, hubs: hubs, hubsOf: hubsOf, contests: contests };
        return atlas.network;
    }

    /** Films to `target` for every person, -1 when there is no chain. raceCost 0 leaves races out. */
    function distances(net, target, raceCost) {
        const far = new Int32Array(net.hubsOf.length).fill(-1);
        const opened = new Uint8Array(net.hubs.length);
        const rings = [[target]];
        for (let d = 0; d < rings.length; d++) {
            (rings[d] || []).forEach(function (person) {
                if (far[person] >= 0) return;
                far[person] = d;
                net.hubsOf[person].forEach(function (hub) {
                    const cost = hub < net.films ? 1 : raceCost;
                    if (!cost || opened[hub]) return;
                    opened[hub] = 1;
                    const ring = rings[d + cost] || (rings[d + cost] = []);
                    net.hubs[hub].forEach(function (next) { if (far[next] < 0) ring.push(next); });
                });
            });
        }
        return far;
    }

    /** The rows that put a person in a hub: a win first, then a nomination, then the larger race. */
    function rowsIn(atlas, person, film, contest) {
        return atlas.names.rows[person].filter(function (row) {
            return contest ? atlas.cer[row] === contest.ceremony && atlas.race[row] === contest.race : atlas.film[row] === film;
        }).sort(function (a, b) {
            return atlas.won[b] - atlas.won[a] || atlas.official[b] - atlas.official[a] || atlas.races[atlas.race[a]].group - atlas.races[atlas.race[b]].group || a - b;
        });
    }

    function link(atlas, net, from, hub, to) {
        const film = hub < net.films ? hub : -1;
        const contest = film < 0 ? net.contests[hub - net.films] : null;
        const mine = rowsIn(atlas, from, film, contest);
        const theirs = rowsIn(atlas, to, film, contest);
        const both = mine.find(function (row) { return theirs.indexOf(row) >= 0; });
        const together = both !== undefined;
        return { from: from, to: to, film: film, contest: contest, together: together, rowFrom: together ? both : mine[0], rowTo: together ? both : theirs[0] };
    }

    /**
     * The shortest chain between two people. Of all the shortest ones this is the
     * chain through the best-known names and films; `used` (hubs and people of the
     * chains already shown) makes the next call prefer a different one.
     */
    function route(atlas, from, to, used) {
        const net = network(atlas);
        let raceCost = 0;
        let far = distances(net, to, 0);
        if (far[from] < 0) { raceCost = RACE_COST; far = distances(net, to, raceCost); }
        if (far[from] < 0 || from === to) return null;
        const seen = { hubs: (used && used.hubs) || new Set(), people: (used && used.people) || new Set() };
        const fame = function (rows, repeated) { return Math.log2(1 + rows) - (repeated ? 9 : 0); };
        // Between two equal chains, the one through faces: actors and directors before sound and score.
        const faces = function (person) {
            return atlas.names.rows[person].some(function (row) { return FACES.indexOf(atlas.groups[atlas.races[atlas.race[row]].group].key) >= 0; }) ? 2 : 0;
        };
        const best = new Map([[to, { score: 0 }]]);
        const walk = function (person) {
            if (best.has(person)) return best.get(person);
            let top = null;
            net.hubsOf[person].forEach(function (hub) {
                const cost = hub < net.films ? 1 : raceCost;
                if (!cost) return;
                const weight = fame(hub < net.films ? atlas.films.rows[hub].length : 1, seen.hubs.has(hub));
                net.hubs[hub].forEach(function (next) {
                    if (far[next] !== far[person] - cost) return;
                    const score = walk(next).score + weight + (next === to ? 0 : fame(atlas.names.rows[next].length, seen.people.has(next)) + faces(next));
                    if (!top || score > top.score) top = { score: score, hub: hub, next: next };
                });
            });
            best.set(person, top);
            return top;
        };
        const links = [], hubs = [];
        for (let at = from; at !== to;) {
            const step = walk(at);
            links.push(link(atlas, net, at, step.hub, step.next));
            hubs.push(step.hub);
            at = step.next;
        }
        return { from: from, to: to, links: links, films: links.filter(function (one) { return one.film >= 0; }).length, shared: !raceCost, hubs: hubs };
    }

    /** People at each distance from one person: steps[0] shares a film, steps[1] is two films away. */
    function reach(atlas, person) {
        const steps = [];
        let total = 0;
        distances(network(atlas), person, 0).forEach(function (d) {
            if (d < 1) return;
            steps[d - 1] = (steps[d - 1] || 0) + 1;
            total++;
        });
        return { steps: Array.from(steps, function (n) { return n || 0; }), total: total };
    }

    /** People with enough nominations that most visitors know the name. */
    function famous(atlas) {
        if (atlas.famous) return atlas.famous;
        const net = network(atlas);
        atlas.famous = atlas.names.ids.map(function (id, index) { return index; }).filter(function (index) {
            if (atlas.names.company[index] || !net.hubsOf[index].some(function (hub) { return hub < net.films && net.hubs[hub].length > 1; })) return false;
            const rows = atlas.names.rows[index].length;
            if (rows < 4) return false;
            const role = atlas.role(atlas.entity('name', index));
            return rows > 9 || role === 'Actor' || role === 'Actress' || role === 'Director';
        });
        return atlas.famous;
    }

    /** Two well-known people 2 to 4 films apart. `start` keeps the first one. */
    function surprise(atlas, random, start) {
        const names = famous(atlas);
        for (let tries = 0; tries < 30; tries++) {
            const from = start !== undefined && tries < 1 ? start : names[Math.floor(random() * names.length)];
            const far = distances(network(atlas), from, 0);
            const near = names.filter(function (index) { return far[index] > 1 && far[index] < 5; });
            if (near.length) return { from: from, to: near[Math.floor(random() * near.length)] };
        }
        return null;
    }

    /* ---- The standings ------------------------------------------------ */

    const COUNTRIES = {
        'Federal Republic of Germany - West': 'West Germany', 'Federal Republic of Germany': 'West Germany', 'German Federal Republic': 'West Germany',
        'German Democratic Republic': 'East Germany', 'Union of Soviet Socialist Republics': 'Soviet Union', "People's Republic of China": 'China'
    };

    // The first competitive year credited the producers and not the countries.
    const FIRST_COUNTRIES = { tt0047528: 'Italy', tt0049293: 'West Germany', tt0049259: 'France', tt0049012: 'Japan', tt0048523: 'Denmark' };

    /** The country behind an International Feature row, or ''. */
    function country(atlas, row) {
        const name = (atlas.plain[row] || '').split(';')[0].trim();
        return COUNTRIES[name] || name || FIRST_COUNTRIES[atlas.film[row] < 0 ? '' : atlas.films.ids[atlas.film[row]]] || '';
    }

    /** Honorary, special and scientific awards have no rivals, so they are not in the standings. */
    function competes(atlas, row) {
        const group = atlas.groups[atlas.races[atlas.race[row]].group].key;
        return group !== 'honorary' && group !== 'science' && (group !== 'international' || country(atlas, row) !== '');
    }

    /**
     * The first `size` places after every ceremony. A tie goes to whoever got there
     * first, so the lead changes only when somebody passes.
     *
     * options: who 'people' | 'films' | 'countries', family, measure 'wins' | 'nominations', size
     */
    function standings(atlas, options) {
        const who = options.who || 'people';
        const winsOnly = options.measure !== 'nominations';
        const size = options.size || 10;
        const keys = who === 'countries' ? Atlas.families.international : Atlas.families[options.family || 'all'];
        const wanted = atlas.races.map(function (race) { return !keys || keys.indexOf(atlas.groups[race.group].key) >= 0; });
        const countries = [];
        const length = who === 'people' ? atlas.names.ids.length : who === 'films' ? atlas.films.ids.length : 400;
        const value = new Int32Array(length);
        const since = new Int32Array(length);
        const active = [], frames = [], leads = [];
        const ahead = function (a, b) { return (value[a] - value[b] || since[b] - since[a] || b - a) > 0; };
        const score = function (key, ceremony) {
            if (!value[key]) active.push(key);
            value[key]++;
            since[key] = ceremony;
        };
        atlas.ceremonies.forEach(function (ceremony) {
            for (let row = ceremony.start; row < ceremony.start + ceremony.count; row++) {
                if (!wanted[atlas.race[row]] || !(winsOnly ? atlas.won : atlas.official)[row] || !competes(atlas, row)) continue;
                if (who === 'people') {
                    atlas.people[row].forEach(function (person, at, all) {
                        if (!atlas.names.company[person] && all.indexOf(person) === at) score(person, ceremony.index);
                    });
                } else if (who === 'films') {
                    if (atlas.film[row] >= 0) score(atlas.film[row], ceremony.index);
                } else {
                    const name = country(atlas, row);
                    let key = countries.indexOf(name);
                    if (key < 0) key = countries.push(name) - 1;
                    score(key, ceremony.index);
                }
            }
            const top = [];
            active.forEach(function (key) {
                let at = top.length;
                while (at > 0 && ahead(key, top[at - 1])) at--;
                if (at < size) { top.splice(at, 0, key); if (top.length > size) top.pop(); }
            });
            frames.push(top.map(function (key) { return { key: key, value: value[key] }; }));
            if (top.length && (!leads.length || leads[leads.length - 1].key !== top[0])) leads.push({ ceremony: ceremony.index, key: top[0], value: value[top[0]] });
        });
        return {
            who: who, frames: frames, leads: leads,
            entity: function (key) {
                return who === 'countries' ? { kind: 'country', index: key, id: '', name: countries[key] } : atlas.entity(who === 'films' ? 'film' : 'name', key);
            }
        };
    }

    /* ---- Ballots ------------------------------------------------------ */

    /** The races most people argue about come first; the rest follow as a second half. */
    const MAIN = ['picture', 'original-writing', 'adapted-writing'].concat(FACES);
    const FILM_ONLY = ['picture', 'artistic', 'animated'];

    /** Four numbers from a text, then mulberry32: the same text gives the same sequence everywhere. */
    function seeded(text) {
        let h = 2166136261;
        for (let i = 0; i < text.length; i++) h = Math.imul(h ^ text.charCodeAt(i), 16777619);
        return function () {
            h = (h + 0x6D2B79F5) | 0;
            let t = Math.imul(h ^ (h >>> 15), 1 | h);
            t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }

    /** One nominee as a card. In the races of FACES the person is the headline; elsewhere the film is. */
    function card(atlas, group, row) {
        const people = atlas.people[row];
        const film = atlas.film[row] >= 0 ? atlas.entity('film', atlas.film[row]) : null;
        const named = FACES.indexOf(group) >= 0 && people.length > 0;
        const song = group === 'song' && atlas.detail[row] ? '\u201c' + atlas.detail[row] + '\u201d' : '';
        const credit = atlas.credit(row, 2);
        const title = named ? credit : song || (film ? film.name : credit);
        let second = '';
        if (named || song) second = film ? film.name : '';
        else if (group === 'international') second = country(atlas, row);
        else if (FILM_ONLY.indexOf(group) < 0 && film) second = credit;
        // Without a portrait the film of this race stands there, not another film of that person.
        const face = named && film ? Object.assign(atlas.entity('name', people[0]), { poster: film.id }) : (named ? null : film) || (people.length ? atlas.entity('name', people[0]) : null);
        return { rows: [row], won: !!atlas.won[row], title: title, second: second, face: face, film: film };
    }

    /** One race of one ceremony, or null when there is nothing to guess. */
    function contest(atlas, ceremony, race) {
        const group = atlas.groups[atlas.races[race].group].key;
        if (group === 'honorary' || group === 'science') return null;
        const cards = [];
        const rows = [];
        for (let row = ceremony.start; row < ceremony.start + ceremony.count; row++) if (atlas.race[row] === race) rows.push(row);
        // A write-in candidate does not stand beside the real nominees. At the 2nd ceremony the Academy
        // named its winners alone, and there the names that it considered are the choice.
        const nominees = rows.filter(function (row) { return atlas.official[row]; });
        const real = nominees.some(function (row) { return !atlas.won[row]; });
        (real ? nominees : rows).forEach(function (row) {
            const next = card(atlas, group, row);
            // In 1930 one performance could stand in the race with two films: that is one choice, not two.
            const same = FACES.indexOf(group) >= 0 && cards.find(function (other) { return other.title === next.title; });
            if (same) {
                same.rows.push(row);
                same.won = same.won || next.won;
                if (next.second && same.second.split(', ').indexOf(next.second) < 0) same.second += ', ' + next.second;
            } else {
                cards.push(next);
            }
        });
        const winners = cards.filter(function (one) { return one.won; }).length;
        if (cards.length < 2 || !winners || winners === cards.length) return null;
        cards.sort(function (a, b) { return Atlas.fold(a.title).localeCompare(Atlas.fold(b.title)) || a.rows[0] - b.rows[0]; });
        return { ceremony: ceremony, race: race, group: group, name: atlas.raceName(race, ceremony.number), cards: cards, winners: winners };
    }

    /** Every race of a ceremony that can be guessed: `main` first, then `rest`. */
    function ballot(atlas, ceremony) {
        const races = [];
        for (let row = ceremony.start; row < ceremony.start + ceremony.count; row++) if (races.indexOf(atlas.race[row]) < 0) races.push(atlas.race[row]);
        const contests = races.sort(function (a, b) { return a - b; }).map(function (race) { return contest(atlas, ceremony, race); }).filter(Boolean);
        const main = contests.filter(function (one) { return MAIN.indexOf(one.group) >= 0; });
        return { main: main, rest: contests.filter(function (one) { return MAIN.indexOf(one.group) < 0; }) };
    }

    /**
     * Seven races for one date, each from an older stretch of Oscar history than the
     * one before. The date is the seed: everyone gets the same ballot that day.
     */
    function daily(atlas, date) {
        const random = seeded('Beat the Academy ' + date);
        const pick = function (list) { return list[Math.floor(random() * list.length)]; };
        const wishes = [['picture'], ['directing'], ['actor', 'actress'], ['supporting-actor', 'supporting-actress'], ['original-writing', 'adapted-writing'], ['song', 'score', 'cinematography', 'costume'], ['picture', 'animated', 'international']];
        for (let i = wishes.length - 1; i > 0; i--) {
            const j = Math.floor(random() * (i + 1));
            const held = wishes[i]; wishes[i] = wishes[j]; wishes[j] = held;
        }
        const total = atlas.ceremonies.length;
        return wishes.map(function (groups, turn) {
            const last = total - Math.floor(total * turn / wishes.length);
            const first = total - Math.floor(total * (turn + 1) / wishes.length);
            for (let tries = 0; tries < 12; tries++) {
                const ceremony = atlas.ceremonies[first + Math.floor(random() * (last - first))];
                const wanted = tries < 8 ? pick(groups) : 'picture';
                const all = ballot(atlas, ceremony);
                const found = all.main.concat(all.rest).filter(function (one) { return one.group === wanted; });
                if (found.length) return pick(found);
            }
            return null;
        }).filter(Boolean);
    }

    /* ---- The day's answers, in this browser only ---------------------- */

    const STORE = 'lunara-beat-the-academy';
    const diary = {
        /** A date as the visitor's own calendar shows it. */
        key: function (date) {
            return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
        },
        read: function () {
            try { return JSON.parse(window.localStorage.getItem(STORE)) || {}; } catch (error) { return {}; }
        },
        write: function (value) {
            try { window.localStorage.setItem(STORE, JSON.stringify(value)); } catch (error) { /* A private window plays without a memory. */ }
        },
        /** Saves the answers of `today`. A full ballot adds a day to the streak, once. */
        save: function (today, answers, races) {
            const saved = diary.read();
            const day = diary.key(today);
            const next = { day: day, answers: answers, streak: saved.streak || 0, last: saved.last || '' };
            if (answers.length === races && saved.last !== day) {
                next.streak = saved.last === diary.key(new Date(today.getFullYear(), today.getMonth(), today.getDate() - 1)) ? next.streak + 1 : 1;
                next.last = day;
            }
            diary.write(next);
        },
        /** The answers already given on `today`, or none. */
        answers: function (today) {
            const saved = diary.read();
            return saved.day === diary.key(today) && Array.isArray(saved.answers) ? saved.answers : [];
        },
        streak: function (today) {
            const saved = diary.read();
            return saved.last === diary.key(today) ? saved.streak || 0 : 0;
        }
    };

    /** The names in the envelope, with the film when the name is a person. */
    function verdict(contest) {
        return Atlas.list(contest.cards.filter(function (card) { return card.won; }).map(function (card) {
            return card.title + (card.second && card.face && card.face.kind !== 'film' ? ' for ' + card.second : '');
        }));
    }

    Atlas.engine = {
        route: route, reach: reach, famous: famous, surprise: surprise, standings: standings,
        country: country, seeded: seeded, ballot: ballot, daily: daily, diary: diary, verdict: verdict
    };
})();
