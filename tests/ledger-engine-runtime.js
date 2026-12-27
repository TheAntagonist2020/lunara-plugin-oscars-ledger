/* What the live ledger computes, checked against the ledger itself: the atlas
 * comes from the real PHP over data/oscars.csv, the modules are the shipped ones,
 * and every answer is compared with a slower, independent calculation. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');
const { execFileSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const raw = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-live.php')], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 })).atlas;
const stored = new Map();
// Nothing mounts here: the lifecycle of the theme takes each part of the page and starts none.
const window = { LunaraApp: { register() {} }, localStorage: { getItem: key => stored.get(key) ?? null, setItem: (key, value) => stored.set(key, value) } };
for (const name of ['ledger-atlas', 'ledger-engine']) {
    vm.runInNewContext(fs.readFileSync(path.join(root, 'assets/js', name + '.js'), 'utf8'), { window });
}
const Atlas = window.LunaraLedgerAtlas;
const Engine = Atlas.engine;
const atlas = Atlas.decode(raw);
const person = id => atlas.find(id).index;
const random = Engine.seeded('ledger-engine-runtime');
const plain = value => JSON.parse(JSON.stringify(value));

/** Film => people, and distances by plain breadth-first search. */
const cast = new Map();
for (let row = 0; row < atlas.total; row++) {
    if (atlas.film[row] < 0) continue;
    const people = cast.get(atlas.film[row]) || cast.set(atlas.film[row], new Set()).get(atlas.film[row]);
    atlas.people[row].filter(index => !atlas.names.company[index]).forEach(index => people.add(index));
}
const filmsOf = new Map();
cast.forEach((people, film) => people.forEach(index => filmsOf.set(index, (filmsOf.get(index) || []).concat(film))));
function distances(from) {
    const far = new Map([[from, 0]]);
    for (let ring = [from], d = 1; ring.length; d++) {
        const next = [];
        ring.forEach(at => (filmsOf.get(at) || []).forEach(film => cast.get(film).forEach(other => {
            if (!far.has(other)) { far.set(other, d); next.push(other); }
        })));
        ring = next;
    }
    return far;
}

test('a film and a person carry the record of the ledger', () => {
    const titanic = atlas.find('tt0120338');
    assert.deepEqual([titanic.name, titanic.rows.length, titanic.wins, titanic.first.year], ['Titanic', 14, 11, '1997']);
    const streep = atlas.find('nm0000658');
    assert.deepEqual([streep.name, streep.wins, atlas.role(streep)], ['Meryl Streep', 3, 'Actress']);
    assert.equal(atlas.find('tt9999999'), null);
});

test('a name that the Academy only considered stands in the record, and no count holds it', () => {
    const wins = [...raw.won].filter(mark => mark === '1').length;
    assert.ok(raw.unofficial.length > 50 && raw.unofficial.every(row => !atlas.won[row] && atlas.result(row) === 'Not an official nominee'));
    assert.equal(atlas.official.reduce((sum, one) => sum + one, 0), atlas.total - raw.unofficial.length);
    assert.equal([...atlas.official.keys()].filter(row => atlas.result(row) === 'Won').length, wins);
    // The Academy took back the nomination of the score of The Godfather.
    const godfather = atlas.find('tt0068646');
    assert.deepEqual([godfather.rows.length, godfather.nominations, atlas.tally(godfather)], [11, 10, '10 nominations, 3 wins']);
    const considered = atlas.names.ids.findIndex((id, index) => atlas.names.rows[index].every(row => raw.unofficial.includes(row)));
    assert.equal(atlas.tally(atlas.find(atlas.names.ids[considered])), 'Not an official nominee');
});

test('search finds a name by its start, without its accents, with one wrong letter and by its initials', () => {
    const first = (query, options) => atlas.search(query, options)[0];
    assert.equal(first('streep').name, 'Meryl Streep');
    assert.equal(first('merly streep').name, 'Meryl Streep');
    assert.equal(first('merly streep').guessed, true);
    assert.equal(first('amelie').name, 'Amélie');
    assert.equal(first('eeaao').name, 'Everything Everywhere All at Once');
    assert.equal(first('best picture').kind, 'race');
    assert.equal(first('97th').kind, 'ceremony');
    assert.deepEqual(plain(atlas.search('zzqx vvk')), []);
    assert.ok(atlas.search('john', { kinds: ['person'], limit: 20 }).every(item => item.kind === 'person'));
    const williams = first('john williams', { kinds: ['person'] });
    assert.notEqual(first('john williams', { kinds: ['person'], except: williams })?.index, williams.index);
});

test('Connect gives a shortest chain, and every link in it is real', () => {
    const known = [...filmsOf.keys()];
    let connected = 0;
    for (let i = 0; i < 80; i++) {
        const from = known[Math.floor(random() * known.length)];
        const to = known[Math.floor(random() * known.length)];
        if (from === to) continue;
        const shortest = distances(from).get(to);
        const route = Engine.route(atlas, from, to);
        if (shortest === undefined) { assert.ok(!route || !route.shared); continue; }
        connected++;
        assert.equal(route.films, shortest, `${atlas.names.names[from]} to ${atlas.names.names[to]}`);
        let at = from;
        route.links.forEach(link => {
            assert.equal(link.from, at);
            assert.ok(cast.get(link.film).has(link.from) && cast.get(link.film).has(link.to), 'Both names must be nominees of the film between them');
            assert.ok(atlas.people[link.rowFrom].includes(link.from) && atlas.film[link.rowFrom] === link.film);
            assert.ok(atlas.people[link.rowTo].includes(link.to) && atlas.film[link.rowTo] === link.film);
            at = link.to;
        });
        assert.equal(at, to);
    }
    assert.ok(connected > 15, `Only ${connected} pairs were connected`);
});

test('Connect offers another chain of the same length when there is one', () => {
    const [from, to] = [person('nm0000658'), person('nm0000217')];
    const first = Engine.route(atlas, from, to);
    const second = Engine.route(atlas, from, to, { hubs: new Set(first.hubs), people: new Set(first.links.slice(1).map(link => link.from)) });
    assert.equal(second.films, first.films);
    assert.notDeepEqual(plain(second.hubs), plain(first.hubs));
});

test('reach counts everyone at their real distance', () => {
    const far = distances(person('nm0000008'));
    const reach = Engine.reach(atlas, person('nm0000008'));
    assert.equal(reach.total, far.size - 1);
    reach.steps.forEach((count, index) => assert.equal(count, [...far.values()].filter(d => d === index + 1).length));
});

test('Surprise me chooses two connected names, and keeps the first one when it is known', () => {
    for (let i = 0; i < 10; i++) {
        const pair = Engine.surprise(atlas, random);
        assert.ok(Engine.route(atlas, pair.from, pair.to).films > 1);
    }
    assert.equal(Engine.surprise(atlas, random, person('nm0000658')).from, person('nm0000658'));
});

test('The Race ends with the standings the page prints without scripts', () => {
    const table = Engine.standings(atlas, { who: 'people', measure: 'wins' });
    const last = table.frames[table.frames.length - 1];
    assert.deepEqual(plain(last.map(entry => [table.entity(entry.key).id, entry.value])), raw.leaders.map(leader => [leader[0], leader[2]]));
});

test('every place in The Race is counted from the nominations', () => {
    const competes = row => !['honorary', 'science'].includes(atlas.groups[atlas.races[atlas.race[row]].group].key);
    for (const measure of ['wins', 'nominations']) {
        const table = Engine.standings(atlas, { who: 'films', measure });
        assert.equal(table.frames.length, atlas.ceremonies.length);
        for (const index of [0, 1, 7, 12, 40, atlas.ceremonies.length - 1]) {
            const count = new Map();
            const end = atlas.ceremonies[index].start + atlas.ceremonies[index].count;
            for (let row = 0; row < end; row++) {
                const country = atlas.groups[atlas.races[atlas.race[row]].group].key !== 'international' || Engine.country(atlas, row) !== '';
                if (atlas.film[row] >= 0 && competes(row) && country && (measure === 'nominations' ? !raw.unofficial.includes(row) : atlas.won[row])) count.set(atlas.film[row], (count.get(atlas.film[row]) || 0) + 1);
            }
            const best = [...count.values()].sort((a, b) => b - a).slice(0, 10);
            assert.deepEqual(plain(table.frames[index].map(entry => entry.value)), best);
            table.frames[index].forEach(entry => assert.equal(count.get(entry.key), entry.value));
        }
        table.leads.forEach((lead, index) => { if (index) assert.ok(lead.value > table.leads[index - 1].value, 'The lead changes only when somebody passes'); });
    }
});

test('countries race under one name each, and Italy leads', () => {
    const table = Engine.standings(atlas, { who: 'countries', measure: 'wins' });
    const names = table.frames[table.frames.length - 1].map(entry => table.entity(entry.key).name);
    assert.equal(names[0], 'Italy');
    assert.equal(new Set(names).size, names.length);
});

test('every ceremony has a ballot, and every race on it can be won and lost', () => {
    atlas.ceremonies.forEach(ceremony => {
        const { main, rest } = Engine.ballot(atlas, ceremony);
        assert.ok(main.length >= 4, `${ceremony.year}: ${main.length} main races`);
        main.concat(rest).forEach(race => {
            const winners = race.cards.filter(card => card.won).length;
            assert.ok(winners === race.winners && winners > 0 && winners < race.cards.length, `${ceremony.year} ${race.name}`);
            race.cards.forEach(card => assert.ok(card.title, `${ceremony.year} ${race.name} has a card without a title`));
        });
    });
});

test('a write-in candidate is no choice beside the real nominees', () => {
    const ballot = number => { const { main, rest } = Engine.ballot(atlas, atlas.ceremonies.find(one => one.number === number)); return main.concat(rest); };
    const names = (number, group) => ballot(number).find(race => race.group === group).cards.map(card => card.title);
    assert.deepEqual(plain(names(7, 'actress')), ['Claudette Colbert', 'Grace Moore', 'Norma Shearer']); // Bette Davis was a write-in.
    // The 2nd ceremony named only its winners. The names that the Academy considered are the choice there.
    assert.equal(names(2, 'actress').length, 6);
    atlas.ceremonies.forEach(ceremony => ballot(ceremony.number).forEach(race => {
        const official = race.cards.map(card => card.rows.some(row => atlas.official[row]));
        assert.ok(official.every(Boolean) || ceremony.number === 2, `${ceremony.year} ${race.name}`);
    }));
});

test('a tie counts for every winner', () => {
    const actress = Engine.ballot(atlas, atlas.ceremonies.find(one => one.number === 41)).main.find(race => race.group === 'actress');
    assert.deepEqual(plain(actress.cards.filter(card => card.won).map(card => card.title)).sort(), ['Barbra Streisand', 'Katharine Hepburn']);
    assert.match(Engine.verdict(actress), / and /);
});

test('the ballot of the day is the same for everyone and goes back in time', () => {
    const days = Array.from({ length: 60 }, (_, day) => Engine.diary.key(new Date(2026, 0, 1 + day)));
    const seen = new Set();
    days.forEach(day => {
        const races = Engine.daily(atlas, day);
        const names = races.map(race => race.ceremony.number + race.name).join();
        assert.equal(names, Engine.daily(atlas, day).map(race => race.ceremony.number + race.name).join());
        assert.equal(races.length, 7, day);
        races.forEach((race, index) => { if (index) assert.ok(race.ceremony.number < races[index - 1].ceremony.number, day); });
        seen.add(names);
    });
    assert.equal(seen.size, days.length);
});

test('a full ballot on two days in a row is a streak of two, and a missed day starts again', () => {
    const answers = Array(7).fill({ right: true, pick: 'x' });
    const day = n => new Date(2026, 1, n);
    Engine.diary.save(day(1), answers.slice(0, 3), 7);
    assert.equal(Engine.diary.streak(day(1)), 0);
    Engine.diary.save(day(1), answers, 7);
    Engine.diary.save(day(1), answers, 7);
    assert.equal(Engine.diary.streak(day(1)), 1);
    Engine.diary.save(day(2), answers, 7);
    assert.equal(Engine.diary.streak(day(2)), 2);
    assert.deepEqual(plain(Engine.diary.answers(day(3))), []);
    Engine.diary.save(day(4), answers, 7);
    assert.equal(Engine.diary.streak(day(4)), 1);
    stored.set('lunara-beat-the-academy', 'not json');
    assert.deepEqual(plain(Engine.diary.answers(day(4))), []);
});
