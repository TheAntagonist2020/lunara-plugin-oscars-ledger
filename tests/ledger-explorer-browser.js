/* The Explorer in a real browser: the wall of pictures, the list below it, the closer look and two
 * people side by side. The pages come from the shipped PHP over data/oscars.csv, with the shipped
 * scripts and stylesheets (tests/tools/info-pages.cjs). Every check is about what a visitor sees or
 * can do. tests/explorer-page-runtime.php asks what stands on the wall, for each kind of address. */
const assert = require('node:assert/strict');
const { after, before, describe, test } = require('node:test');
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
const { WHITE, faint } = require('./tools/faint.cjs');
const { SITE, draw, faults, open, resize, start, stop, until } = require('./tools/info-pages.cjs');

const HOME = '/oscars/explore/';
const STREEP = 'nm0000658', HEPBURN = 'nm0000031', TITANIC = 'tt0120338';
const CONTROLS = '#main :is(button, select, input:not([type=checkbox])), .lle-toggle, .lle-wall__when a, .lle-wall__kinds a, .lle-pager a, .lle-chip__x, .lle-group__body';
const piece = page => page.locator('[data-wall-pieces] > li');
const title = page => page.locator('[data-wall-title]');
const query = page => decodeURIComponent(new URL(page.url()).search);
const status = page => page.locator('#lle-status').innerText();
/** Waits until the wall says this. */
const says = (page, words) => page.waitForFunction(words => { const head = document.querySelector('[data-wall-title]'); return (head.getAttribute('aria-label') || head.textContent) === words; }, words);

/** How the pictures hang: what lies on something else, and where the first screen of the wall shows its ground. */
const flaws = page => page.evaluate(() => {
    const list = document.querySelector('[data-wall-pieces]'), frame = list.getBoundingClientRect(), wrong = [];
    const boxes = Array.from(list.children, one => one.getBoundingClientRect());
    boxes.forEach((a, i) => boxes.slice(i + 1).forEach((b, j) => {
        if (Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 1) wrong.push(`pictures ${i} and ${i + 1 + j} lie on each other`);
    }));
    for (let x = frame.left + 8; x < Math.min(frame.right, innerWidth) - 8; x += 14) for (let y = frame.top + 8; y < frame.bottom - 8; y += 14) {
        if (!boxes.some(box => x > box.left - 5 && x < box.right + 5 && y > box.top - 5 && y < box.bottom + 5)) wrong.push(`no picture at ${Math.round(x)}, ${Math.round(y - frame.top)}`);
    }
    if (frame.height < innerHeight * 0.3) wrong.push(`the wall is only ${Math.round(frame.height)}px high`);
    const name = document.querySelector('[data-wall-title]').getBoundingClientRect().bottom + scrollY;
    if (name > innerHeight) wrong.push(`the name of the wall ends at ${Math.round(name)}px, below the first screen`);
    return wrong.slice(0, 6);
});

before(start);
after(stop);

describe('at every size', () => {
    const SIZES = [[320, 568], [390, 664], [664, 390], [874, 292], [768, 1024], [1024, 700], [1280, 800], [1920, 940], [2560, 1270], [3840, 1990]]; // Safari on an iPhone on its side, with its row of tabs, leaves 874 x 292.
    const STATES = {
        'all films': '', 'people': '?by=person', 'one person': `?entity=${STREEP}`, 'two people': `?entity=${STREEP},${HEPBURN}&compare=1`,
        'the winners of a night': '?ceremony=98&winner=1&by=film', 'a race': '?category=best-picture&decade=1930', 'a studio': '?by=company', 'years': '?by=year&pg=2'
    };
    for (const [name, state] of Object.entries(STATES)) {
        test(name, async () => {
            const { page, done } = await open(HOME + state);
            for (const [width, height] of SIZES) {
                await resize(page, width, height);
                const at = `${name} at ${width}x${height}`;
                assert.deepEqual(await faults(page, CONTROLS), [], at);
                assert.deepEqual(await flaws(page), [], at);
            }
            await assertSquareSurfaces(page, name);
            await done();
        });
    }

    test('without a script', async () => {
        for (const [width, height] of [[320, 568], [390, 664], [1280, 800]]) {
            const { page, done } = await open(HOME, { width, height, javaScript: false });
            assert.deepEqual(await faults(page, CONTROLS), []);
            assert.deepEqual(await flaws(page), []);
            const seen = await page.evaluate(() => Object.fromEntries(['#lle-q', 'select[name=category]', '.lle-apply', '.lle-play', '.lle-find', '.lle-mobile-bar'].map(name => [name, document.querySelector(name).checkVisibility({ visibilityProperty: true })])));
            assert.deepEqual(seen, { '#lle-q': true, 'select[name=category]': true, '.lle-apply': true, '.lle-play': false, '.lle-find': false, '.lle-mobile-bar': false }, 'What needs a script is not there, and the search and the filters are open');
            assert.match(await piece(page).first().locator('a').getAttribute('href'), /\/oscars\/title\/tt\d+\/$/);
            await done();
        }
    });
});

describe('the wall', () => {
    test('the script hangs every wall as the server does', async () => {
        const { page, done } = await open(HOME);
        for (const state of ['', '?by=person', '?decade=1920', '?ceremony=1&by=person', '?ceremony=98&winner=1&by=film', '?preset=big-five&by=film', '?category=directing', `?entity=${STREEP}`, `?entity=${TITANIC}`, `?entity=${STREEP},${HEPBURN}&compare=1`, '?ceremony=8&winner=1']) {
            const { regions } = await draw(`fragment${state}`);
            const [server, script] = await page.evaluate(html => {
                const holder = document.createElement('div');
                holder.innerHTML = html;
                const places = Array.from(holder.querySelectorAll('[data-wall-pieces] > li'), one => ['--c', '--r', '--k'].map(name => +one.style.getPropertyValue(name)));
                return [places, window.LunaraLedgerMosaic.hang(places.map(place => place[2])).map(at => [at.c, at.r, at.k])];
            }, regions.wall);
            assert.deepEqual(script, server, state);
        }
        await done();
    });

    test('a finger opens a picture, and a second touch opens its page', async () => {
        const { page, done } = await open(HOME, { phone: true });
        const before = await title(page).innerText(), one = piece(page).nth(3), name = await one.locator('img').getAttribute('alt');
        await one.tap();
        assert.equal(await title(page).innerText(), name);
        assert.match(await page.locator('[data-wall-line]').innerText(), /Oscars? from \d+ nominations?/);
        const [mine, wall] = await page.evaluate(() => ['li.is-open', '[data-wall-pieces]'].map(name => document.querySelector(name).getBoundingClientRect().height));
        assert.ok(Math.abs(mine - wall) < 2, `the open picture is ${mine}px high on a wall of ${wall}px`);
        assert.deepEqual(await flaws(page), [], 'The other pictures make room');
        assert.equal(query(page), '', 'The address stays');
        await page.locator('.lle-doors__title').tap();
        assert.equal(await page.locator('li.is-open').count(), 0, 'A touch below the wall closes it');
        assert.equal(await title(page).innerText(), before);
        await one.tap();
        await one.tap();
        await page.waitForURL('**/oscars/title/*/');
        await done();
    });

    test('on a phone the main thing of a scene is there at once, and its picture comes to rest', async () => {
        for (const id of [TITANIC, STREEP]) { // The test site has no portrait of Streep, so there the scene is the first picture.
            const { page, done } = await open(`${HOME}?entity=${id}`, { phone: true, still: false });
            const look = share => page.locator('li.is-scene').first().evaluate(async (scene, share) => { // The reader goes this share of the way to the end of the scene.
                const list = scene.parentNode, end = list.scrollLeft + scene.getBoundingClientRect().right - innerWidth;
                list.scrollTo({ left: end * share, behavior: 'instant' });
                await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                const image = scene.querySelector('img'), box = image.getBoundingClientRect(), frame = scene.getBoundingClientRect();
                const left = Math.max(0, frame.left), right = Math.min(innerWidth, frame.right), main = box.left + box.width * (parseFloat(getComputedStyle(image).getPropertyValue('--main')) || 50) / 100;
                return { full: box.left < left + 1 && box.right > right - 1, main: main > left && main < right, rests: Math.abs(box.left + box.right - frame.left - frame.right) < 2 };
            }, share);
            for (const share of [0, 0.3, 0.6, 0.9, 1]) assert.ok((await look(share)).full, `${id}: no empty place in the scene at ${share}`);
            assert.ok((await look(0)).main, `${id}: the first view shows what matters in the scene`);
            assert.ok((await look(1)).rests, `${id}: the picture stands still when all of it was on the screen`);
            await done();
        }
    });

    test('a thin light line at the edge of a film picture does not show, and the wall ends with its last picture', async () => {
        const lined = '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720"><rect width="1280" height="720" fill="#fff"/><rect x="5" y="4" width="1270" height="712" fill="#29465a"/></svg>';
        for (const size of [{ phone: true }, { width: 1280, height: 800 }, { width: 2560, height: 1270 }]) {
            const { page, done } = await open(`${HOME}?entity=${TITANIC}`, { ...size, still: false, answer: url => (url.hostname === 'image.tmdb.org' ? { contentType: 'image/svg+xml', body: lined } : null) });
            const scene = page.locator('li.is-scene').first();
            for (const share of [0, 1]) { // The start of the scene, then its end.
                const clip = await scene.evaluate(async (scene, share) => {
                    const list = scene.parentNode, end = list.scrollLeft + scene.getBoundingClientRect().right - innerWidth;
                    list.scrollTo({ left: Math.max(0, end * share), behavior: 'instant' });
                    await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));
                    const at = scene.getBoundingClientRect(), x = Math.max(0, at.left);
                    return { x, y: at.top, width: Math.min(innerWidth, at.right) - x, height: at.height };
                }, share);
                const light = await page.evaluate(async file => {
                    const image = new Image();
                    image.src = `data:image/png;base64,${file}`;
                    await image.decode();
                    const pen = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height }).getContext('2d');
                    pen.drawImage(image, 0, 0);
                    const data = pen.getImageData(0, 0, image.width, image.height).data;
                    let count = 0;
                    for (let i = 0; i < data.length; i += 4) if (Math.min(data[i], data[i + 1], data[i + 2]) > 120) count++;
                    return count;
                }, (await page.screenshot({ clip })).toString('base64'));
                assert.equal(light, 0, `light points at ${share} of the scene on ${size.width || 'a phone'}`);
            }
            const rest = await scene.evaluate(scene => {
                const list = scene.parentNode;
                list.scrollTo({ left: 1e6, behavior: 'instant' });
                return list.getBoundingClientRect().right - Math.max(...Array.from(list.children, one => one.getBoundingClientRect().right));
            });
            assert.ok(Math.abs(rest) < 1.5, `${rest}px of the wall are empty behind the last picture`);
            await done();
        }
    });

    test('the words change and nothing below them moves', async () => {
        for (const view of [{ phone: true }, { phone: true, width: 874, height: 292 }, {}]) {
            const { page, done } = await open(`${HOME}?by=film`, view);
            const top = () => page.locator('[data-wall-when]').evaluate(node => Math.round(node.getBoundingClientRect().top + scrollY));
            const before = await top();
            const names = await piece(page).evaluateAll(all => all.map(one => one.querySelector('img').alt).sort((a, b) => a.length - b.length));
            for (const name of [names[0], names.find(name => name.length > 15), names.find(name => name.length > 26), names.at(-1)]) {
                await piece(page).evaluateAll((all, name) => all.find(one => one.querySelector('img').alt === name).querySelector('a').dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, detail: 1 })), name);
                assert.equal(await title(page).innerText(), name);
                assert.equal(await top(), before, `${name}, ${JSON.stringify(view)}`);
            }
            await done();
        }
    });

    test('the words on a record are clear on a white picture', async () => {
        const answer = url => /\.(jpg|svg|png|webp)$/.test(url.pathname) && !url.pathname.startsWith('/plugin/') ? { contentType: 'image/svg+xml', body: WHITE } : null;
        for (const view of [{ phone: true }, { phone: true, width: 874, height: 292 }, { width: 1440, height: 789 }]) {
            const { page, done } = await open(HOME, { ...view, answer });
            await page.locator('.lle-door').first().evaluate(node => node.scrollIntoView({ block: 'end', behavior: 'instant' }));
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.lle-door img')).filter(image => image.getBoundingClientRect().left < innerWidth).every(image => image.complete && image.naturalWidth));
            assert.deepEqual(await faint(page, '.lle-door__words strong, .lle-door__words span'), [], JSON.stringify(view));
            await done();
        }
    });

    test('from a film to its people, and on to their films', async () => {
        const { page, done } = await open(HOME, { phone: true });
        const one = piece(page).first(), film = await one.locator('img').getAttribute('alt');
        await one.tap();
        await page.getByRole('link', { name: 'See its people' }).tap();
        await page.waitForFunction(() => /^\?entity=tt\d+$/.test(location.search)); // The open picture gave the wall this name already, so only the address tells that the answer is here.
        await says(page, film);
        await page.waitForSelector('[data-wall-pieces] a[href*="/oscars/name/"]');
        assert.deepEqual(await flaws(page), []);
        await piece(page).filter({ has: page.locator('a[href*="/oscars/name/"]') }).first().tap();
        await page.getByRole('link', { name: 'See their films' }).tap();
        await page.waitForFunction(() => /entity=nm/.test(location.search) && document.querySelector('[data-wall-pieces] a[href*="/oscars/title/"]'));
        await done();
    });

    test('decades, years, films and people, and the way back', async () => {
        const { page, done } = await open(HOME);
        const first = await piece(page).first().getAttribute('data-id');
        await page.getByRole('link', { name: '1970s', exact: true }).click();
        await says(page, '1970s');
        assert.equal(query(page), '?decade=1970');
        assert.notEqual(await piece(page).first().getAttribute('data-id'), first);
        assert.match(await status(page), /^1–25 of /, 'The list below follows');
        assert.equal(await page.locator('[data-wall-when] .is-year').count(), 10);
        await page.locator('[data-wall-when] .is-year', { hasText: '1972' }).click();
        await says(page, '45th Academy Awards');
        assert.equal(query(page), '?ceremony=45');
        await page.locator('[data-wall-kind=person]').click();
        await page.waitForFunction(() => document.querySelector('[data-wall-kind=person][aria-current]') && document.querySelector('[data-wall-pieces] a[href*="/oscars/name/"]'));
        assert.equal(query(page), '?ceremony=45&by=person');
        await page.goBack();
        await page.waitForFunction(() => document.querySelector('[data-wall-kind=film][aria-current]') && document.querySelector('[data-wall-pieces] a[href*="/oscars/title/"]'));
        await page.goBack();
        await says(page, '1970s');
        await page.goBack();
        await page.waitForFunction(id => document.querySelector('[data-wall-pieces] > li').dataset.id === id, first);
        assert.deepEqual(await flaws(page), []);
        await done();
    });

    test('a record from below the wall: the reader sees all of the new wall, and its name', async () => {
        const { page, done } = await open(HOME);
        const door = page.locator('[data-lle-preset]').first(), name = await door.locator('strong').innerText();
        await door.click();
        await page.waitForFunction(() => /^\?preset=/.test(location.search) && Math.abs(document.querySelector('.lle-stage').getBoundingClientRect().top - document.querySelector('header').getBoundingClientRect().bottom) < 1);
        await says(page, name);
        // The mouse stands on a picture now. The wall tells of that picture when the mouse moves.
        const { x, y } = await piece(page).nth(1).boundingBox();
        await page.mouse.move(x + 20, y + 20);
        assert.equal(await title(page).innerText(), await piece(page).nth(1).locator('img').getAttribute('alt'));
        await page.mouse.move(x + 20, y + 700);
        assert.equal(await title(page).innerText(), name, 'And of all of them again when it leaves');
        assert.deepEqual(await flaws(page), []);
        await done();
    });

    test('the keys', async () => {
        const { page, done } = await open(HOME);
        assert.equal(await page.locator('[data-wall-pieces] a[tabindex="0"]').count(), 1, 'The wall is one stop for the key Tab');
        await page.locator('[data-wall-pieces] a[tabindex="0"]').focus();
        const now = () => page.evaluate(() => { const box = document.activeElement.getBoundingClientRect(); return { name: document.activeElement.querySelector('img').alt, x: box.x + box.width / 2, y: box.y + box.height / 2, seen: box.left >= -1 && box.right <= innerWidth + 1 }; });
        let at = await now();
        for (const [key, ahead] of [['ArrowRight', (a, b) => b.x > a.x], ['ArrowDown', (a, b) => b.y > a.y], ['ArrowUp', (a, b) => b.y < a.y], ['ArrowLeft', (a, b) => b.x < a.x]]) {
            await page.keyboard.press(key);
            const next = await now();
            assert.ok(ahead(at, next), `${key} goes from ${at.name} to ${next.name}`);
            assert.equal(await title(page).innerText(), next.name, 'The words follow');
            at = next;
        }
        for (let press = 0; press < 25; press++) await page.keyboard.press('ArrowRight');
        assert.ok((await now()).seen, 'The wall slides with the keys');
        await page.keyboard.press('Enter');
        await page.waitForURL('**/oscars/title/*/');
        await done();
    });

    test('its pictures come before those below it, and nothing moves when they come', async () => {
        const below = async ({ page, asked }) => { // The pictures that the page asked for, without those of the wall.
            const own = await page.evaluate(() => Array.from(document.querySelectorAll('[data-wall-pieces] img'), image => `${image.src} ${image.srcset}`).join(' '));
            return () => asked.filter(file => /\.jpg/.test(file) && !own.includes(file));
        };
        for (const [state, phone] of [['', true], ['', false], ['?by=person', true], [`?entity=${STREEP},${HEPBURN}&compare=1`, true], ['?category=best-picture&decade=1930', false]]) {
            let come;
            const wall = new Promise(go => { come = go; });
            const { page, asked, done } = await open(HOME + state, { phone, complete: false, answer: async url => { if (/\.jpg$/.test(url.pathname)) await wall; } });
            await page.waitForSelector('[data-lle-stage].is-live');
            const stand = () => page.evaluate(() => Array.from(document.querySelectorAll('.lle > :not(.lle-stage), .lle > :not(.lle-stage) :not(img, noscript, option)'), node => { const box = node.getBoundingClientRect(); return [box.x, box.y, box.width, box.height].map(Math.round).join(' '); }));
            const others = await below({ page, asked }), files = () => asked.filter(file => /\.jpg/.test(file));
            const before = await stand();
            assert.ok(files().length > 5, `${state}: the wall asked for only ${files().length} pictures`);
            assert.deepEqual(others(), [], `${state}: these came before the wall was complete`);
            come();
            await until(() => others().length);
            assert.ok(others().length, `${state}: the pictures below the wall do not come`);
            assert.deepEqual(await stand(), before, `${state}: a part below the wall moved`);
            await done();
        }
        // A visitor who chooses another wall before that gets all its pictures. The pictures of the first wall never come here.
        let first = true;
        const early = await open(HOME, { phone: true, complete: false, answer: async url => { if (first && /\.jpg$/.test(url.pathname)) await new Promise(() => {}); } });
        await early.page.waitForSelector('[data-lle-stage].is-live');
        first = false;
        await early.page.locator('[data-wall-when] a', { hasText: '1940s' }).tap();
        const place = () => early.page.evaluate(() => Array.from(document.querySelectorAll('.lle-results img'), image => getComputedStyle(image).translate).filter(place => place !== 'none').length);
        await early.page.waitForFunction(() => /1940s/.test(document.querySelector('.lle-results').closest('.lle').textContent) && /decade=1940/.test(location.search));
        await until(async () => !await place());
        assert.equal(await place(), 0, 'The pictures below the wall still wait after a choice');
        await early.done();
        // The browser puts a visitor who comes back below the wall, before the script is there. No picture comes here, so the wall is never complete.
        let put;
        const there = new Promise(go => { put = go; });
        const back = await open(HOME, {
            phone: true, complete: false,
            before: () => (function go() {
                const list = document.querySelector('.lle-results');
                if (list) list.scrollIntoView({ behavior: 'instant' });
                requestAnimationFrame(window.scrollY ? () => requestAnimationFrame(() => fetch('/there').catch(() => {})) : go);
            })(),
            answer: async url => {
                if (url.pathname === '/there') put();
                if (url.pathname.endsWith('/ledger-explorer.js')) await there;
                if (/\.jpg$/.test(url.pathname)) await new Promise(() => {});
            }
        });
        const theirs = await below(back);
        await until(() => theirs().length);
        assert.ok(theirs().length, 'No picture for a visitor who starts below the wall');
        await back.done();
        const { page, asked, done } = await open(HOME, { answer: url => url.pathname.endsWith('/ledger-explorer.js') ? { status: 503, body: '' } : null }); // The script does not come at all.
        const doors = await page.evaluate(() => Array.from(document.querySelectorAll('.lle-door img'), image => image.src)), come = () => asked.filter(file => doors.includes(file)).length;
        assert.equal(come(), 0);
        await page.evaluate(() => document.getAnimations().forEach(wait => { wait.currentTime = 12001; }));
        await until(come);
        assert.ok(come(), 'No picture below the wall without the script');
        await done();
    });

    test('it plays by itself, until a visitor does something', async () => {
        const { page, pass, done } = await open(`${HOME}?fbclid=mark`, { still: false, stopped: true }); // A link on another site adds a mark. That is no choice of the visitor.
        const play = page.locator('[data-wall-play]');
        assert.equal(await play.innerText(), 'Play');
        await page.waitForSelector('[data-lle-stage].is-live');
        const steps = await page.evaluate(() => history.length);
        await until(async () => await play.innerText() !== 'Play', () => pass(300));
        assert.equal(await play.innerText(), 'Pause');
        await page.waitForFunction(() => /decade=1920/.test(location.search));
        await pass(900);
        await says(page, '1920s');
        await pass(6800);
        await says(page, '1920s');
        assert.equal(query(page), '?decade=1920', 'A reader has 8 seconds for each decade');
        await pass(1600);
        await page.waitForFunction(() => /decade=1930/.test(location.search));
        assert.equal(await page.evaluate(() => history.length), steps, 'The way back stays short');
        await page.locator('[data-wall-title]').click();
        assert.equal(await play.innerText(), 'Play');
        await pass(30000);
        assert.equal(query(page), '?decade=1930');
        const one = piece(page).nth(2), film = await one.locator('img').getAttribute('alt');
        await one.hover();
        assert.ok(await page.getByRole('heading', { name: film, exact: true }).isVisible(), 'After the digits of a decade, a screen reader hears the name of the film');
        await done();
    });

    test('by itself the wall never goes where it has nothing to show', async () => {
        const gates = [0, 1].map(() => { let open; const pass = new Promise(go => { open = go; }); return { open, pass }; });
        let gate = 0, broken = false;
        const { page, pass, done } = await open(HOME, { still: false, stopped: true, complete: false, answer: async url => {
            if (url.pathname.startsWith('/media/')) await gates[gate].pass; // On a slow line the pictures come late.
            return broken && url.searchParams.has('fragment') ? { status: 500, body: '' } : null;
        } });
        const play = page.locator('[data-wall-play]');
        await page.waitForSelector('[data-lle-stage].is-live');
        await pass(12000);
        assert.deepEqual([await play.innerText(), query(page)], ['Play', ''], 'It starts when the first wall has its pictures');
        gate = 1;
        gates[0].open();
        await until(async () => await play.innerText() === 'Pause', () => pass(300));
        await pass(12000);
        assert.deepEqual([await play.innerText(), query(page)], ['Pause', ''], 'The next wall comes when it has its pictures');
        broken = true;
        gates[1].open();
        await until(() => query(page) === '?decade=1920', () => pass(300));
        await says(page, '1920s');
        await until(async () => await play.innerText() === 'Play', () => pass(500));
        await pass(12000);
        assert.deepEqual([await play.innerText(), query(page)], ['Play', '?decade=1920'], 'Without a connection the wall stays, and so does the page');
        await says(page, '1920s');
        await play.click();
        assert.equal(await play.innerText(), 'Pause');
        await until(async () => await play.innerText() === 'Play', () => pass(300));
        assert.deepEqual([await play.innerText(), query(page)], ['Play', '?decade=1920'], 'Also when a visitor asks it to go on');
        broken = false;
        await play.click();
        await until(() => query(page) === '?decade=1930', () => pass(300));
        await says(page, '1930s');
        await done();
    });

    test('it never moves by itself with a filter, or for a visitor who asked for less motion', async () => {
        for (const [state, still] of [['?by=person&decade=1950', false], ['', true]]) {
            const { page, pass, done } = await open(HOME + state, { still, stopped: true });
            await page.waitForSelector('[data-lle-stage].is-live');
            await pass(30000);
            assert.equal(await page.locator('[data-wall-play]').innerText(), 'Play');
            assert.equal(query(page), state);
            await done();
        }
    });
});

describe('below the wall', () => {
    test('a finger on a picture opens a closer look', async () => {
        const { page, done } = await open(`${HOME}?by=person`, { phone: true, density: 3 });
        const card = page.locator('.lle-group').nth(1), name = await card.locator('.lle-group__name').innerText(), look = page.locator('dialog.lle-look');
        await card.locator('.lle-media').tap();
        assert.equal(await look.locator('h2').innerText(), name);
        await look.locator('.lle-look__races li').first().waitFor();
        await look.locator('.lle-look__row li').first().waitFor();
        assert.deepEqual(await faults(page, 'dialog button'), []);
        assert.equal(await look.locator('.lle-look__row li').evaluateAll(all => all.filter(one => !one.querySelector('img')).length), 0, 'Each face is a picture');
        const soft = await look.locator('.lle-look__row img').evaluateAll(all => all.filter(image => /resize=/.test(image.currentSrc) && +image.currentSrc.match(/resize=(\d+)/)[1] < 2 * image.clientWidth).map(image => image.currentSrc));
        assert.deepEqual(soft, [], 'Each face has 2 pixels for each point of a sharp screen');
        const next = look.locator('.lle-look__row a[data-lle-look]').first(), person = await next.locator('strong').innerText();
        await next.tap();
        await page.waitForFunction(name => document.querySelector('#lle-look-name').textContent === name, person);
        await look.getByRole('link', { name: /^See (their|its)/ }).tap();
        await page.waitForFunction(() => !document.querySelector('dialog').open && /entity=/.test(location.search));
        await done();
    });

    test('before its night a film has not lost', async () => {
        const { page, done } = await open(`${HOME}?ceremony=99&by=film`, { state: 'nominations', phone: true });
        const film = (await draw('rest/groups?by=film&ceremony=98', 'nominations')).items.find(one => !one.wins), look = page.locator('dialog.lle-look'); // The new nominees are those of the 98th night once more, and some of them won there.
        await page.locator('.lle-group', { hasText: film.label }).first().locator('.lle-media').tap();
        await look.locator('.lle-look__races li').first().waitFor();
        assert.match(await look.locator('.lle-look__line').innerText(), /nominations?, no Oscar yet\.$/);
        await done();
    });

    test('the words below a picture open its page', async () => {
        const { page, done } = await open(`${HOME}?by=person`, { phone: true });
        const words = page.locator('.lle-group__body').first(), box = await words.boundingBox();
        await words.tap({ position: { x: box.width / 2, y: box.height - 6 } });
        await page.waitForURL('**/oscars/name/*/');
        await done();
    });

    test('each link below a picture has room for a finger', async () => {
        for (const view of ['?entity=nm0000658', '?ceremony=45']) {
            const { page, done } = await open(HOME + view, { phone: true });
            const links = page.locator('.lle-row__main a');
            assert.ok(await links.count() > 20, view);
            const narrow = await links.evaluateAll(all => all.slice(0, 200).filter(link => {
                link.scrollIntoView({ block: 'center', behavior: 'instant' });
                const { left, top, width, height } = link.getClientRects()[0];
                return ![-10, 10].every(away => link.contains(document.elementFromPoint(left + Math.min(width, 20) / 2, top + height / 2 + away)));
            }).map(link => link.textContent));
            assert.deepEqual(narrow, [], view);
            await done();
        }
    });

    test('a long list of names ends with a whole line', async () => {
        const { page, done } = await open(`${HOME}?ceremony=98`, { phone: true });
        const long = await page.locator('.lle-row__sub').evaluateAll(all => all.map(words => {
            words.scrollIntoView({ block: 'center', behavior: 'instant' });
            const end = words.getBoundingClientRect().bottom, walk = document.createTreeWalker(words, NodeFilter.SHOW_TEXT), tops = [];
            for (let text = walk.nextNode(); text; text = walk.nextNode()) {
                const range = document.createRange();
                range.selectNodeContents(text);
                tops.push(...Array.from(range.getClientRects()).filter(line => line.bottom > end + 2).map(line => Math.round(end - line.top)));
            }
            return tops.length ? { words: words.textContent.trim().slice(0, 40), shown: Math.max(...tops) } : null;
        }).filter(Boolean));
        assert.ok(long.length, 'No list of names is longer than its 3 lines.');
        assert.deepEqual(long.filter(one => one.shown > 1), [], 'the top of a hidden line shows');
        await done();
    });

    test('a closer look gives the focus back', async () => {
        const { page, done } = await open(`${HOME}?by=film`);
        const peek = page.locator('[data-lle-quick-peek]').first();
        await peek.focus();
        await page.keyboard.press('Enter');
        await page.locator('dialog.lle-look .lle-look__races li').first().waitFor();
        await page.keyboard.press('Escape');
        assert.ok(await peek.evaluate(button => document.activeElement === button && !document.querySelector('dialog').open));
        await done();
    });

    test('one more beside the first', async () => {
        const { page, asked, done } = await open(`${HOME}?entity=${STREEP}&q=streep`);
        await page.locator('[data-lle-compare-add]').click();
        assert.ok(await page.locator('[data-lle-compare-banner]').isVisible());
        await page.keyboard.type('hepburn');
        await page.locator('#lle-suggest [role=option]').first().waitFor();
        const kinds = await page.locator('#lle-suggest .lle-suggest__kind').allInnerTexts();
        assert.deepEqual(kinds.filter(kind => !['Film', 'Person', 'Studio'].includes(kind)), [], 'Only what can stand beside a person');
        await page.locator('#lle-suggest [role=option]', { hasText: 'Katharine Hepburn' }).click();
        await page.locator('.lle-duel__row').nth(1).waitFor();
        assert.equal(query(page), `?entity=${HEPBURN},${STREEP}&compare=1`);
        assert.ok(asked.some(url => url.includes('grouped=1')));
        const strips = await page.locator('.lle-duel__strip').evaluateAll(all => all.map(strip => [strip.children.length, strip.querySelectorAll('.is-won').length, Array.from(strip.children).filter(one => !one.querySelector('img')).length]));
        assert.ok(strips.length === 2 && strips.every(([all, won, bare]) => all > won && won > 0 && !bare), `Nominations of both, the Oscars among them, each with its picture: ${JSON.stringify(strips)}`);
        await page.locator('.lle-chip', { hasText: 'Katharine Hepburn' }).locator('.lle-chip__x').click();
        await page.waitForFunction(() => !document.querySelector('.lle-duel'));
        assert.equal(await page.locator('.lle-debrief__name').innerText(), 'Meryl Streep');
        await done();
    });

    test('the filters of a phone', async () => {
        const { page, done } = await open(HOME, { phone: true });
        const drawer = page.locator('#lle-filter-drawer'), button = page.locator('[data-lle-drawer-open]');
        assert.equal(await drawer.isVisible(), false);
        await button.tap();
        assert.ok(await drawer.isVisible());
        assert.equal(await button.getAttribute('aria-expanded'), 'true');
        assert.deepEqual(await faults(page, '#lle-filter-drawer :is(button, select)'), []);
        await drawer.locator('select[name=category]').selectOption('best-picture');
        await page.waitForFunction(() => document.querySelector('[data-lle-drawer-open]').textContent === 'Filters (1)');
        assert.equal(query(page), '?category=best-picture');
        await page.keyboard.press('Escape');
        assert.equal(await drawer.isVisible(), false);
        assert.ok(await button.evaluate(node => document.activeElement === node));
        await button.tap();
        await resize(page, 1280, 800);
        await page.waitForFunction(() => !document.querySelector('#lle').classList.contains('is-drawer-open') && !document.body.style.overflow);
        await done();
    });

    test('a page of the list', async () => {
        const { page, done } = await open(`${HOME}?by=film`);
        const first = await page.locator('.lle-group__name').first().innerText();
        await page.locator('.lle-pager a', { hasText: 'Next' }).click();
        await page.waitForFunction(first => document.querySelector('.lle-group__name').textContent !== first, first);
        assert.match(await status(page), /^26–50 of /);
        assert.ok(await page.locator('#lle-status').evaluate(node => { const top = node.getBoundingClientRect().top; return top > -20 && top < innerHeight * 0.75; }), 'The reader stands at the top of the list');
        await done();
    });
});

describe('the search', () => {
    const json = body => ({ contentType: 'application/json', body: JSON.stringify(body) });
    const found = (page, words) => page.locator('#lle-q').fill(words);

    test('finds a film, a person or a year', async () => {
        const { page, done } = await open(HOME, { phone: true });
        await page.locator('[data-lle-find]').tap();
        assert.ok(await page.locator('#lle-q').evaluate(field => document.activeElement === field));
        await found(page, 'titanic');
        await page.locator('#lle-suggest [role=option]').first().waitFor();
        assert.deepEqual(await faults(page, '#lle-suggest [role=option]'), []);
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
        await page.waitForFunction(() => /entity=tt/.test(location.search));
        assert.equal(await page.locator('#lle-suggest').isVisible(), false);
        await done();
    });

    test('on a phone the faces and the posters stand above the keyboard, and a finger takes one', async () => {
        const keyboard = () => Object.defineProperty(window, 'visualViewport', { value: { height: 380, get pageTop() { return scrollY; }, addEventListener() {}, removeEventListener() {} } });
        const { page, done } = await open(HOME, { phone: true, before: keyboard });
        await page.locator('[data-lle-find]').tap();
        await found(page, 'mer');
        const answer = page.getByRole('option', { name: /Meryl Streep.*21 nominations/ });
        await answer.waitFor();
        assert.deepEqual(await page.getByRole('group', { name: /Films|People/ }).evaluateAll(rows => rows.map(row => { const box = row.querySelector('img').getBoundingClientRect(); return box.top > 0 && box.bottom < 380; })), [true, true]);
        assert.ok(await page.locator('#lle-suggest').evaluate(list => list.getBoundingClientRect().bottom <= 380));
        await answer.tap();
        await says(page, 'Meryl Streep');
        assert.equal(query(page), `?entity=${STREEP}`);
        await done();
    });

    test('shows the words of an answer as words, and leaves out an empty one', async () => {
        const { page, done } = await open(HOME, { answer: url => url.pathname.endsWith('/search') && json({ groups: { films: [null, { type: 'film', name: '<img src=x onerror=alert(1)>', nominations: 1, wins: 0, explore: { entity: TITANIC } }] } }) });
        await found(page, 'evil');
        await page.locator('#lle-suggest [role=option]').first().waitFor();
        assert.equal(await page.locator('#lle-suggest [role=option]').count(), 1);
        assert.equal(await page.locator('#lle-suggest [role=option] img').count(), 0);
        await done();
    });

    test('closes when the site does not answer', async () => {
        let broken = false;
        const { page, done } = await open(HOME, { answer: url => broken && url.pathname.endsWith('/search') && { status: 500, contentType: 'text/plain', body: 'no' } });
        await found(page, 'streep');
        await page.locator('#lle-suggest [role=option]').first().waitFor();
        broken = true;
        await found(page, 'hepburn');
        await page.waitForFunction(() => document.querySelector('#lle-suggest').hidden);
        await done();
    });

    test('never leaves the site', async () => {
        const { page, done } = await open(HOME, { answer: url => url.pathname.endsWith('/search') && json({ groups: { films: [{ type: 'film', name: 'Away', url: 'https://evil.example/', nominations: 1, wins: 0, explore: { entity: TITANIC } }] } }) });
        await found(page, 'away');
        await page.locator('#lle-suggest [role=option]').first().click();
        await page.waitForFunction(id => location.search === `?entity=${id}`, TITANIC);
        assert.equal(new URL(page.url()).origin, SITE);
        await done();
    });
});

describe('the search field on the front page of the Oscars', () => {
    // The markup of templates/table-display.php, in a shell of the theme: a grid that cuts what leaves it.
    const front = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Oscars</title><link rel="stylesheet" href="/plugin/assets/css/ledger-explorer.css"><style>*{box-sizing:border-box}body{margin:0}.shell{display:grid;width:240px;padding:16px;overflow:hidden}</style></head><body><main id="main"><div class="shell">
        <div class="lle lle--landing" data-lle-quick-search data-lle-base="${SITE}${HOME}" data-lle-search="${SITE}/wp-json/lunara-ledger/v1/search"><form class="lle-search lle-search--landing" role="search" action="${SITE}${HOME}" method="get" data-lle-search-form><div class="lle-combobox"><input id="lle-landing-q" class="lle-search__input" name="q" type="search" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="lle-landing-suggest" aria-autocomplete="list"><button class="lle-search__go" type="submit">Search</button></div><ul id="lle-landing-suggest" class="lle-suggest" role="listbox" hidden></ul></form></div>
        </div></main><script src="/plugin/assets/js/ledger-explorer.js"></script></body></html>`;

    test('finds everything in groups, and leads straight to the page', async () => {
        const { page, done } = await open('/oscars/', { phone: true, answer: url => url.pathname === '/oscars/' && { contentType: 'text/html', body: front } });
        const field = page.locator('#lle-landing-q'), list = page.locator('#lle-landing-suggest'), option = list.locator('[role=option]');
        assert.equal(await page.locator('.lle--landing').evaluate(node => node.offsetWidth), 208, 'It is as wide as its shell, not as wide as its field');
        await field.fill('picture');
        await option.first().waitFor();
        assert.ok((await list.locator('[role=presentation]').allInnerTexts()).includes('Categories'));
        await field.fill('titanic');
        await page.waitForFunction(() => /Titanic/.test(document.querySelector('#lle-landing-suggest').textContent));
        assert.ok(await list.evaluate(node => { const box = node.getBoundingClientRect(), shell = node.closest('.shell').getBoundingClientRect(); return box.bottom <= shell.bottom + 1 && box.right <= shell.right + 1; }), 'The shell cuts no answer');
        await field.press('ArrowDown');
        assert.equal(await option.first().getAttribute('aria-selected'), 'true', 'The keys pass over the name of a group');
        await field.press('Enter');
        await page.waitForURL('**/oscars/title/*/');
        await done();
    });

    test('a page change takes it away', async () => {
        const { page, asked, done } = await open('/oscars/', { answer: url => url.pathname === '/oscars/' && { contentType: 'text/html', body: front } });
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document.querySelector('#main') } })));
        await page.locator('#lle-landing-q').fill('titanic');
        await page.waitForTimeout(400);
        assert.equal(asked.filter(url => url.includes('/search')).length, 0);
        await done();
    });
});

test('a page change takes everything away', async () => {
    const { page, asked, pass, done } = await open(HOME, { phone: true, still: false, stopped: true });
    await page.waitForSelector('[data-lle-stage].is-live');
    await page.locator('[data-lle-drawer-open]').tap();
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document.querySelector('#main') } })));
    const left = await page.evaluate(() => ({ drawer: Array.from(document.querySelector('#lle').classList).filter(name => /drawer|look/.test(name)).join(' '), live: document.querySelector('[data-lle-stage]').classList.contains('is-live'), arrows: document.querySelectorAll('.lle-wall__step').length, scroll: document.body.style.overflow }));
    assert.deepEqual(left, { drawer: '', live: false, arrows: 0, scroll: '' });
    const requests = asked.length;
    await pass(30000);
    assert.equal(asked.slice(requests).filter(url => url.includes('fragment')).length, 0, 'Nothing plays on');
    await done();
});
