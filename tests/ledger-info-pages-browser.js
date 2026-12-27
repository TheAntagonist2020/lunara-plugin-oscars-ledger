/* The list of ceremonies and the about page in a real browser: a scene from every Best Picture, and
 * 12,056 pieces that make 4 numbers. The pages come from the shipped PHP over data/oscars.csv, with
 * the shipped scripts and stylesheets (tests/tools/info-pages.cjs). Every check is about what a
 * visitor sees or can do. tests/ledger-info-pages-runtime.php asks if the facts are right. */
const assert = require('node:assert/strict');
const { after, before, describe, test } = require('node:test');
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
const { WHITE, faint } = require('./tools/faint.cjs');
const { drawn, faults, open, resize, start, stop, until } = require('./tools/info-pages.cjs');

const SIZES = [[320, 568], [390, 664], [664, 390], [874, 292], [768, 1024], [1024, 700], [1280, 800], [1920, 940], [2560, 1270], [3840, 1990]]; // Safari on an iPhone on its side, with its row of tabs, leaves 874 x 292.

/** Words that leave the screen, or stand on other words. The box of a letter is higher than its ink, by about a fifth of its size. */
const crowded = (page, words) => page.evaluate(words => {
    const wrong = [], all = Array.from(document.querySelectorAll(words)).filter(node => node.checkVisibility({ visibilityProperty: true, opacityProperty: true }) && node.textContent.trim());
    const boxes = all.map(node => { const range = document.createRange(); range.selectNodeContents(node); return range.getBoundingClientRect(); });
    const size = node => parseFloat(getComputedStyle(node).fontSize);
    all.forEach((node, i) => {
        if (boxes[i].left < -1 || boxes[i].right > innerWidth + 1) wrong.push(`"${node.textContent.trim()}" leaves the screen`);
        all.slice(i + 1).forEach((other, j) => {
            const a = boxes[i], b = boxes[i + 1 + j];
            if (!node.contains(other) && !other.contains(node) && Math.min(a.right, b.right) - Math.max(a.left, b.left) > 2 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 2 + 0.22 * Math.max(size(node), size(other))) wrong.push(`"${node.textContent.trim()}" and "${other.textContent.trim()}" stand on each other`);
        });
    });
    return wrong;
}, words);

/** The scenes and the files with all scenes that the browser asked for before the first look was complete. */
const early = page => page.evaluate(() => performance.getEntriesByType('resource').filter(one => one.startTime < performance.getEntriesByType('navigation')[0].loadEventStart)
    .map(one => new URL(one.name).pathname.split('/').pop()).filter(name => /^scenes?-|^\w{27}\.jpg$/.test(name)));

/** The middle color of a part of the screen: red, green and blue, each from 0 to 255. */
async function color(page, clip) {
    const file = (await page.screenshot({ clip })).toString('base64');
    return page.evaluate(async file => {
        const image = new Image(), pen = Object.assign(document.createElement('canvas'), { width: 8, height: 8 }).getContext('2d');
        image.src = `data:image/png;base64,${file}`;
        await image.decode();
        pen.drawImage(image, 0, 0, 8, 8);
        const data = pen.getImageData(0, 0, 8, 8).data;
        return [0, 1, 2].map(part => data.filter((_, i) => i % 4 === part).reduce((sum, one) => sum + one, 0) / 64);
    }, file);
}

/** How light a part of the screen is, from 0 to 255. */
const light = async (page, clip) => (await color(page, clip)).reduce((sum, one) => sum + one, 0) / 3;

/** How far 2 pictures of the same size are from each other: 0 for the same picture, to 255. */
const apart = (page, ...files) => page.evaluate(async files => {
    const [one, other] = await Promise.all(files.map(async file => {
        const image = new Image();
        image.src = `data:image/png;base64,${file}`;
        await image.decode();
        const pen = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height }).getContext('2d');
        pen.drawImage(image, 0, 0);
        return pen.getImageData(0, 0, image.width, image.height).data;
    }));
    return one.reduce((sum, value, index) => sum + Math.abs(value - other[index]), 0) / one.length;
}, files.map(file => file.toString('base64')));

before(start);
after(stop);

describe('the list of ceremonies', () => {
    const HOME = '/oscars/ceremonies/';
    const CONTROLS = '#main button, .llv-reel__range, .llv-reel__doors a, .llv-reel__enter';
    const WORDS = '.llv-reel__when, .llv-reel__title, .llv-reel__line, .llv-reel__doors, .llv-reel__names, .llv-reel__role';
    const film = page => page.locator('.llv-reel__title').innerText();
    const year = page => page.locator('[data-reel-when]').textContent();
    /** Winds the years: the strip is a range for a keyboard and for a screen reader. */
    const wind = (page, place) => page.locator('[data-reel-range]').evaluate((range, place) => { range.value = place; range.dispatchEvent(new Event('input', { bubbles: true })); }, place);

    test('at every size, also with the winners of the night', async () => {
        const { page, done } = await open(HOME);
        await page.waitForSelector('[data-ledger-reel].is-live');
        for (const place of [98, 76, 1]) { // A short name, the longest one, and the first night.
            await wind(page, place);
            for (const [width, height] of SIZES) {
                await resize(page, width, height);
                const at = `${await film(page)} at ${width}x${height}`, more = page.locator('[data-reel-more]');
                assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], [], at);
                const part = height < 500 ? '.llv-reel__line' : '[data-reel-time]'; // A phone on its side is too low for the strip of the years. Its first screen still names the film.
                const low = await page.locator(part).evaluate(node => Math.round(node.getBoundingClientRect().bottom + scrollY));
                assert.ok(low <= height, `${at}: ${part} ends at ${low}px`);
                if (!await more.isVisible()) continue; // A large screen shows the winners all the time.
                await more.click();
                assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], [], `${at}, winners`);
                await page.keyboard.press('Escape');
            }
        }
        await assertSquareSurfaces(page, 'The list of ceremonies');
        await done();
    });

    test('the first scene comes alone, and it stays until the film can show it', async () => {
        let free;
        const later = new Promise(resolve => { free = resolve; }), known = new Set();
        // The script asks for its pictures, and no answer comes for a while.
        const answer = async url => {
            if (!/\.(webp|jpg)$/.test(url.pathname) || url.pathname.startsWith('/media/')) return;
            if (known.has(url.pathname) || /scenes-sheet/.test(url.pathname)) await later;
            known.add(url.pathname);
        };
        const { page, asked, done } = await open(HOME, { phone: true, answer });
        await page.waitForSelector('[data-ledger-reel].is-live');
        await until(() => asked.some(one => one.includes('scenes-sheet')));
        assert.ok(asked.some(one => one.includes('scenes-sheet')), 'After the first look the other scenes come');
        assert.deepEqual((await early(page)).filter(name => !/^scene-/.test(name)), ['scenes-strip.webp'], 'Before it there is only the first scene, and the strip');
        const box = await page.locator('[data-reel-film]').boundingBox(), clip = { x: 100, y: box.y + 60, width: 180, height: 180 };
        const first = await light(page, clip);
        assert.ok(first > 50, `Nothing dark covers the scene of the server: ${first}`);
        free();
        await page.waitForSelector('[data-reel-film].is-drawn');
        await page.waitForTimeout(500);
        const second = await light(page, clip);
        assert.ok(Math.abs(second - first) < 12, `The film shows the same scene: ${first}, then ${second}`);
        await done();
    });

    test('nothing jumps when the script starts', async () => {
        const watch = () => {
            window.places = { link: [], year: [] };
            const look = () => {
                [['link', '[data-reel-open]'], ['year', '.llv-reel__year']].forEach(([name, one]) => { const node = document.querySelector(one); if (node) window.places[name].push(Math.round(node.getBoundingClientRect().left), Math.round(node.getBoundingClientRect().height)); });
                requestAnimationFrame(look);
            };
            requestAnimationFrame(look);
        };
        for (const phone of [false, true]) {
            const { page, done } = await open(HOME, { phone, still: false, before: watch });
            await page.waitForSelector('[data-ledger-reel].is-live');
            await page.waitForTimeout(700);
            const places = await page.evaluate(() => window.places);
            for (const name of ['link', 'year']) assert.equal(new Set(places[name]).size, 2, `The ${name} stays where it is: ${[...new Set(places[name])]}`);
            await done();
        }
    });

    test('a large scene also when the image CDN does not answer', async () => {
        const { page, asked, done } = await open(HOME, { width: 1920, height: 940, answer: url => url.host === 'i0.wp.com' ? { status: 503 } : null });
        await page.waitForSelector('[data-ledger-reel].is-live');
        asked.length = 0;
        // Only a scene with a large original needs the image CDN.
        await wind(page, 1 + await page.locator('[data-reel-nights]').evaluate(node => JSON.parse(node.textContent).nights.findIndex(night => night.scene[1] >= 1920)));
        await until(() => asked.some(one => one.includes('/w1280/')));
        assert.ok(asked.some(one => one.includes('i0.wp.com')) && asked.some(one => one.includes('/w1280/')), asked.join(' '));
        await done();
    });

    test('goes through the years', async () => {
        const { page, done } = await open(HOME);
        assert.equal(await film(page), 'One Battle after Another');
        await wind(page, 1);
        assert.deepEqual([await film(page), await year(page)], ['Wings', '1927/28']);
        await page.getByRole('button', { name: 'The next scene' }).click();
        assert.equal(await film(page), 'The Broadway Melody');
        assert.match(await page.locator('.llv-reel__open').getAttribute('href'), /\/oscars\/ceremony\/2\/$/);
        assert.equal(await page.locator('[data-reel-range]').getAttribute('aria-valuetext'), '1928/29, The Broadway Melody');
        assert.equal(await page.locator('[data-reel-spoken]').textContent(), '1928/29, The Broadway Melody', 'A screen reader hears the new scene');
        await page.getByRole('button', { name: 'The scene before' }).click();
        await page.getByRole('button', { name: 'The scene before' }).click();
        assert.equal(await film(page), 'Wings', 'Before the first one there is nothing');
        await page.locator('[data-reel-range]').focus();
        await page.keyboard.press('End');
        assert.equal(await film(page), 'One Battle after Another');
        await done();
    });

    test('a pull at the scene goes to the next year', async () => {
        for (const phone of [false, true]) {
            const { page, done } = await open(HOME, { phone });
            await wind(page, 50);
            const before = await film(page), box = await page.locator('[data-reel-film]').boundingBox();
            await page.mouse.move(box.x + box.width * 0.7, box.y + box.height * 0.3);
            await page.mouse.down();
            await page.mouse.move(box.x + box.width * 0.4, box.y + box.height * 0.3, { steps: 6 });
            await page.mouse.up();
            await page.waitForFunction(() => document.querySelector('[data-reel-range]').value === '51');
            assert.notEqual(await film(page), before);
            await done();
        }
    });

    test('who won that night', async () => {
        const { page, done } = await open(HOME, { phone: true });
        await wind(page, 67); // 1994.
        const more = page.locator('[data-reel-more]'), night = page.locator('[data-reel-night]');
        assert.equal(await night.isVisible(), false);
        await more.tap();
        assert.equal(await more.getAttribute('aria-expanded'), 'true');
        assert.match(await night.innerText(), /Robert Zemeckis[^]*Director[^]*Tom Hanks[^]*Actor/);
        const cells = await page.locator('.llv-reel__cell:not(.is-door)').evaluateAll(list => list.map(cell => {
            const words = document.createRange(), role = cell.querySelector('.llv-reel__role').getBoundingClientRect();
            words.selectNodeContents(cell.querySelector('.llv-reel__names'));
            return { picture: Math.round(cell.querySelector('.llv-reel__plates').getBoundingClientRect().height), room: Math.round(role.top - words.getBoundingClientRect().bottom) };
        }));
        assert.ok(cells.every(cell => cell.room < 6 && cell.picture === cells[0].picture), `Each role is right below its name, and the pictures are equal: ${JSON.stringify(cells)}`);
        assert.ok(await page.locator('[data-reel-shut]').evaluate(node => document.activeElement === node));
        await page.keyboard.press('Escape');
        assert.equal(await night.isVisible(), false);
        assert.ok(await more.evaluate(node => document.activeElement === node), 'The focus goes back');
        await done();
    });

    test('in the order of the Oscars and of the colors', async () => {
        const { page, done } = await open(HOME);
        const oscars = page.getByRole('button', { name: 'Oscars', exact: true });
        await oscars.click();
        assert.deepEqual([await oscars.getAttribute('aria-pressed'), await page.getByRole('button', { name: 'Year', exact: true }).getAttribute('aria-pressed')], ['true', 'false']);
        const wins = [];
        for (const place of [1, 2, 3, 4, 40, 98]) { await wind(page, place); wins.push(+(await page.locator('[data-reel-line]').innerText()).match(/(\d+) Oscars?/)[1]); }
        assert.deepEqual(wins, wins.slice().sort((a, b) => b - a));
        assert.deepEqual(wins.slice(0, 3), [11, 11, 11]);
        await page.getByRole('button', { name: 'Color', exact: true }).click();
        const films = new Set();
        for (let place = 1; place <= 98; place += 7) { await wind(page, place); films.add(await film(page)); }
        assert.equal(films.size, 14);
        await done();
    });

    test('the words are clear on a white scene', async () => {
        const answer = url => /\.jpg$/.test(url.pathname) ? { contentType: 'image/svg+xml', body: WHITE } : null;
        for (const [width, height] of [[390, 664], [768, 1024], [874, 292], [1280, 800], [2560, 1270]]) {
            const { page, done } = await open(HOME, { width, height, answer });
            await wind(page, 76); // The longest name.
            await until(async () => await light(page, { x: width * 0.72, y: 180, width: 40, height: 40 }) > 230);
            assert.deepEqual(await faint(page, '.llv-reel__heading, .llv-reel__when b, .llv-reel__when > span, .llv-reel__title, .llv-reel__line, .llv-reel__open, .llv-reel__tool, .llv-reel__names, .llv-reel__role'), [], `${width}x${height}`);
            await done();
        }
    });

    test('all 98 scenes at one time', async () => {
        const { page, done } = await open(HOME);
        const all = page.getByRole('button', { name: 'All 98' }), reel = page.locator('[data-ledger-reel]');
        await all.click();
        assert.equal(await all.getAttribute('aria-pressed'), 'true');
        assert.match(await reel.getAttribute('class'), /is-wall/);
        const box = await page.locator('[data-reel-film]').boundingBox();
        await page.mouse.click(box.x + box.width * 0.5, box.y + box.height * 0.5);
        await page.waitForFunction(() => !document.querySelector('[data-ledger-reel]').classList.contains('is-wall'));
        assert.notEqual(await film(page), 'One Battle after Another');
        await all.click();
        await page.keyboard.press('Escape');
        assert.doesNotMatch(await reel.getAttribute('class'), /is-wall/);
        await done();
    });

    test('a tap on a scene does one thing, also when a link comes up below the finger', async () => {
        const { page, done } = await open(HOME, { phone: true });
        const state = async () => [await page.locator('[data-ledger-reel]').evaluate(node => ['is-open', 'is-wall'].filter(name => node.classList.contains(name)).join()), new URL(page.url()).pathname];
        const tap = async ({ x, y, width, height }) => { await page.touchscreen.tap(x + width / 2, y + height / 2); await page.waitForTimeout(500); };
        await wind(page, 67); // 1994.
        await page.locator('[data-reel-more]').tap();
        const winners = await Promise.all([0, 1].map(n => page.locator('.llv-reel__cell').nth(n).boundingBox()));
        await page.keyboard.press('Escape');
        for (const winner of winners) {
            await tap(winner);
            assert.deepEqual(await state(), ['is-open', HOME], 'The scene shows the winners of its night');
            await page.keyboard.press('Escape');
        }
        for (const button of ['.llv-reel__more', '.llv-reel__open']) {
            const place = await page.locator(button).boundingBox(), before = await film(page);
            await page.getByRole('button', { name: 'All 98' }).tap();
            assert.deepEqual(await state(), ['is-wall', HOME]);
            await tap(place);
            assert.deepEqual(await state(), ['', HOME], 'A scene of the wall comes alone');
            assert.notEqual(await film(page), before);
        }
        await done();
    });

    test('a button below the screen shows what it does', async () => {
        for (const name of ['All 98', 'Play']) {
            const { page, done } = await open(HOME, { phone: true, width: 874, height: 292 });
            const button = page.getByRole('button', { name, exact: true }), stage = page.locator('[data-reel-stage]');
            await button.evaluate(node => node.scrollIntoView({ block: 'center', behavior: 'instant' }));
            const before = await stage.boundingBox();
            assert.ok(before.y + before.height < 40, 'The scene stands above the screen');
            await button.tap();
            await until(async () => Math.abs((await stage.boundingBox()).y) < 2);
            assert.ok(Math.abs((await stage.boundingBox()).y) < 2, `${name} brings the scene into view`);
            await done();
        }
    });

    test('the journey begins by itself, until a visitor does something', async () => {
        const { page, pass, done } = await open(HOME, { still: false, stopped: true });
        const play = page.locator('[data-reel-play]'), at = () => page.locator('[data-reel-range]').inputValue();
        await page.waitForSelector('[data-ledger-reel].is-live');
        await until(async () => await play.innerText() !== 'Play', () => pass(300));
        assert.equal(await play.innerText(), 'Pause');
        await until(async () => await film(page) === 'Wings', () => pass(500));
        assert.equal(await film(page), 'Wings');
        await until(async () => await at() !== '1', () => pass(500));
        assert.equal(await film(page), 'The Broadway Melody');
        await play.click();
        assert.equal(await play.innerText(), 'Play');
        await pass(1500);
        const place = await at();
        await pass(20000);
        assert.equal(await at(), place);
        await done();
    });

    test('on a slow line the journey stays at a year until its scene is there', async () => {
        let come;
        const later = new Promise(go => { come = go; });
        const answer = async url => { if (/\.jpg$/.test(url.pathname) && !/\/w300\//.test(url.pathname)) await later; };
        const { page, pass, done } = await open(HOME, { phone: true, still: false, stopped: true, answer });
        await page.waitForSelector('[data-ledger-reel].is-live');
        await until(async () => await film(page) === 'Wings', () => pass(500));
        await pass(12000);
        assert.equal(await film(page), 'Wings');
        come();
        await until(async () => await film(page) !== 'Wings', () => pass(300));
        assert.equal(await film(page), 'The Broadway Melody');
        await done();
    });

    test('a phone that turns ends the movement, and the words come back', async () => {
        const { page, pass, done } = await open(HOME, { phone: true, still: false, stopped: true });
        const words = page.locator('.llv-reel__title'), seen = () => words.evaluate(node => { let clear = 1; for (let one = node; one; one = one.parentElement) clear *= getComputedStyle(one).opacity; return clear > 0.9 && node.checkVisibility({ visibilityProperty: true }); });
        await page.waitForSelector('[data-ledger-reel].is-live');
        await page.locator('.llv-reel__cuts').evaluate(image => image.decode());
        const nights = await page.locator('[data-reel-nights]').evaluate(node => JSON.parse(node.textContent).nights.map(night => night.film));
        await wind(page, 40);
        await pass(500);
        assert.equal(await seen(), false, 'On the way the year is large, and the words rest');
        await page.setViewportSize({ width: 664, height: 390 }); // resize() waits for a frame, and here the clock stands still.
        await until(() => page.locator('[data-reel-film]').evaluate(film => film.width / devicePixelRatio === 664));
        await pass(1200);
        assert.equal(await film(page), nights[39]);
        assert.equal(await seen(), true);
        assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], []);
        await done();
    });

    test('a visitor comes back to the same year', async () => {
        const { page, done } = await open(HOME);
        await wind(page, 53);
        const before = [await film(page), await year(page)];
        await page.locator('.llv-reel__open').click();
        await page.waitForURL('**/oscars/ceremony/53/');
        await page.goBack();
        await page.waitForFunction(film => document.querySelector('.llv-reel__title').textContent.trim() === film, before[0]);
        assert.deepEqual([await film(page), await year(page)], before);
        await done();
    });

    test('without a script', async () => {
        for (const [width, height] of [[320, 568], [390, 664], [1280, 800]]) {
            const { page, done } = await open(HOME, { width, height, javaScript: false });
            assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], []);
            assert.equal(await page.locator('#main button').evaluateAll(all => all.filter(one => one.checkVisibility({ visibilityProperty: true })).length), 0, 'No button that does nothing');
            assert.ok(await page.getByRole('link', { name: 'Michael B. Jordan' }).isVisible(), 'The winners of the newest night');
            await page.locator('.llv-reel-list summary').click();
            const links = await page.locator('.llv-reel-list a').evaluateAll(all => all.filter(one => one.checkVisibility() && one.querySelector('img').getBoundingClientRect().width > 90).map(one => one.pathname));
            assert.deepEqual(links, Array.from({ length: 98 }, (_, i) => `/oscars/ceremony/${98 - i}/`));
            assert.deepEqual(await faults(page, CONTROLS), []);
            await done();
        }
    });
});

describe('the about page', () => {
    const HOME = '/oscars/about/';
    const CONTROLS = '#main button, .llv-about__door, .llv-about-record__parts a';
    const WORDS = '.llv-about__unit, .llv-about__line, .llv-about__door, .llv-about__tab, .llv-about-record__title, .llv-about-record__parts dt, .llv-about-record__parts dd';
    const number = page => page.locator('[data-about-number]').innerText();
    const tab = (page, index) => page.locator(`[data-about-go="${index}"]`);

    test('at every size, with each number', async () => {
        const { page, done } = await open(HOME);
        await page.waitForSelector('[data-ledger-about].is-live');
        for (const [width, height] of SIZES) {
            await resize(page, width, height);
            for (const index of [0, 1, 2, 3]) {
                await tab(page, index).click();
                assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], [], `number ${index} at ${width}x${height}`);
            }
            const part = height < 300 ? '.llv-about__door' : '.llv-about__numbers'; // The lowest screen has one number and its words, and the 4 numbers come with the finger.
            const low = await page.locator(part).evaluate(node => Math.round(node.getBoundingClientRect().bottom + scrollY));
            assert.ok(low <= height, `${width}x${height}: ${part} ends at ${low}px`);
        }
        await assertSquareSurfaces(page, 'About');
        await done();
    });

    const blind = () => { const get = HTMLCanvasElement.prototype.getContext; HTMLCanvasElement.prototype.getContext = function (kind, ...more) { return /webgl/.test(kind) ? null : get.call(this, kind, ...more); }; };

    test('the wall comes first, then the sharp one and the scenes further down', async () => {
        for (const before of [null, blind]) {
            const { page, done } = await open(HOME, { phone: true, before });
            const scene = page.locator('.llv-about-record__scene'), stage = await page.locator('.llv-about__stage').boundingBox(), clip = { x: 0, y: stage.y + 100, width: 390, height: 200 };
            const seen = [];
            await until(async () => await light(page, clip) > 30); // The browser paints a picture some frames after its file.
            for (let turn = 0; turn < 8; turn++) seen.push(Math.round(await light(page, clip)));
            assert.ok(Math.min(...seen) > 30 && Math.max(...seen) - Math.min(...seen) < 8, `The wall is there all the time, and the sharp one shows the same scenes: ${seen}`);
            await scene.waitFor({ state: 'attached' });
            assert.deepEqual(await early(page), ['scenes-sheet-small.webp']);
            await page.waitForFunction(() => {
                const wall = document.querySelector('.llv-about__half img');
                return wall.checkVisibility({ visibilityProperty: true }) ? /scenes-sheet\.webp/.test(wall.currentSrc) && wall.complete : getComputedStyle(document.querySelector('[data-about-film]')).opacity === '1';
            });
            await scene.scrollIntoViewIfNeeded();
            await scene.evaluate(image => image.decode());
            await done();
        }
    });

    test('the words are clear on the pieces, and on a scene that is not there yet', async () => {
        const answer = url => /\.jpg$/.test(url.pathname) ? { status: 404, body: '' } : null;
        for (const [width, height] of [[390, 664], [874, 292], [844, 330], [1280, 800], [2560, 1270]]) {
            const { page, done } = await open(HOME, { width, height, answer });
            await page.waitForFunction(() => document.querySelector('[data-about-film]').style.opacity === '1');
            for (const index of [0, 1, 2, 3]) {
                await tab(page, index).evaluate(node => node.click());
                await drawn(page);
                assert.deepEqual(await faint(page, '.llv-about__heading, .llv-about__play, .llv-about__unit, .llv-about__line, .llv-about__door'), [], `number ${index} at ${width}x${height}`);
            }
            for (const part of ['.llv-about-record__title', '.llv-about-record__parts dt, .llv-about-record__parts dd']) {
                await page.locator(part).first().evaluate(node => node.scrollIntoView({ block: 'center', behavior: 'instant' }));
                assert.deepEqual(await faint(page, part), [], `the record at ${width}x${height}`);
            }
            await done();
        }
    });

    test('the 4 numbers and the pages behind them', async () => {
        const { page, done } = await open(HOME, { phone: true });
        const seen = [];
        for (const index of [1, 2, 3, 0]) {
            await tab(page, index).tap();
            assert.equal(await tab(page, index).getAttribute('aria-pressed'), 'true');
            assert.equal(await page.locator('[data-about-go][aria-pressed=true]').count(), 1);
            seen.push([await number(page), await page.locator('[data-about-unit]').innerText(), new URL(await page.locator('[data-about-door]').getAttribute('href')).pathname]);
        }
        assert.deepEqual(seen, [['12,056', 'nominations', '/oscars/explore/'], ['3,516', 'wins', '/oscars/explore/'], ['66', 'categories', '/oscars/categories/'], ['98', 'ceremonies', '/oscars/ceremonies/']]);
        await done();
    });

    test('the numbers count up by themselves, until a visitor does something', async () => {
        const { page, pass, done } = await open(HOME, { still: false, stopped: true });
        const play = page.locator('[data-about-play]');
        await page.waitForSelector('[data-ledger-about].is-live');
        await page.locator('.llv-about__half img').first().evaluate(image => image.decode());
        await until(async () => await play.innerText() !== 'Play', () => pass(300));
        assert.equal(await play.innerText(), 'Pause');
        const [wide, ...bars] = await play.evaluate(node => ['width', 'borderLeftWidth', 'borderRightWidth'].map(part => parseFloat(getComputedStyle(node, '::before')[part])));
        assert.ok(wide - bars[0] - bars[1] >= 3, `Its sign has 2 bars: ${bars} of ${wide}`);
        const way = [];
        for (let turn = 0; turn < 20 && way.at(-1) !== 12056; turn++) { await pass(300); way.push(+(await number(page)).replace(/,/g, '')); }
        assert.ok(way.filter(count => count > 0 && count < 12056).length > 3, `The number is on its way: ${way}`);
        assert.equal(way.at(-1), 12056);
        await play.click();
        await pass(20000);
        assert.equal(await number(page), '12,056');
        await done();
    });

    test('on a slow line the numbers count up when the wall is there at last', async () => {
        // The page waits 5 seconds for its first look and then goes on. The wall comes only after that.
        let come;
        const over = new Promise(go => { come = go; });
        const { page, done } = await open(HOME, {
            phone: true, still: false,
            before: () => document.addEventListener('DOMContentLoaded', () => new MutationObserver((_, eye) => { if (!document.querySelector('[data-about-later]')) { eye.disconnect(); fetch('/goes-on').catch(() => {}); } }).observe(document, { childList: true, subtree: true })),
            answer: async url => { if (url.pathname === '/goes-on') come(); if (/scenes-sheet/.test(url.pathname)) await over; },
        });
        const play = page.locator('[data-about-play]');
        await until(async () => await play.innerText() !== 'Play');
        assert.equal(await play.innerText(), 'Pause');
        await done();
    });

    test('a finger on a piece names its film', async t => {
        const { page, done } = await open(HOME, { phone: true });
        if (!await page.evaluate(() => Boolean(document.createElement('canvas').getContext('webgl')))) { await done(); return t.skip('This browser draws no WebGL'); }
        const film = page.locator('[data-about-film]'), label = page.locator('.llv-about__label');
        await page.waitForFunction(() => document.querySelector('[data-about-film]').style.opacity === '1'); // The pieces are in the place of the wall.
        for (const [index, page_] of [[0, /\/oscars\/ceremony\/\d+\/$/], [1, /\/oscars\/ceremony\/\d+\/$/], [3, /\/oscars\/category\/[a-z-]+\/$/]]) {
            if (index) await tab(page, index).tap();
            const box = await film.boundingBox();
            await page.touchscreen.tap(box.x + box.width * (index === 3 ? 0.97 : 0.5), box.y + 90);
            await label.waitFor();
            assert.match(await label.getAttribute('href'), page_);
            assert.ok((await label.innerText()).length > 6);
            assert.deepEqual(await faults(page, '.llv-about__label'), []);
            await page.locator('[data-about-play]').focus();
            await page.keyboard.press('Escape');
            assert.equal(await label.isVisible(), false);
        }
        await done();
    });

    test('before an Oscar night the wall has no empty place', async t => {
        const walls = [];
        for (const state of ['', 'nominations']) {
            const { page, done } = await open(HOME, { state });
            if (!await page.evaluate(() => Boolean(document.createElement('canvas').getContext('webgl')))) { await done(); return t.skip('This browser draws no WebGL'); }
            await page.waitForFunction(() => document.querySelector('[data-about-film]').style.opacity === '1');
            const box = await page.locator('[data-about-film]').boundingBox(), clip = { x: box.x, y: box.y + 90, width: box.width, height: 300 };
            const seen = [await page.screenshot({ clip })];
            await tab(page, 1).click();
            assert.equal(await number(page) === '12,056', state === '', 'The new nominations count');
            await tab(page, 0).click(); // Now the pieces have made the wall again, with the newest scene at the top.
            assert.equal(await number(page), '98');
            await drawn(page);
            seen.push(await page.screenshot({ clip }));
            await page.mouse.move(box.x + 8, box.y + 8);
            assert.match(await page.locator('.llv-about__label').innerText(), /One Battle after Another/);
            walls.push(seen);
            if (walls.length === 2) for (const index of [0, 1]) assert.ok(await apart(page, walls[0][index], walls[1][index]) < 3, `The same scenes stand at the same places, wall ${index}: ${await apart(page, walls[0][index], walls[1][index])}`);
            await done();
        }
    });

    test('after that night the sheet has one more row, and each scene stays whole', async t => {
        const cells = Array.from({ length: 99 }, (_, cell) => `<rect x="${cell % 14 * 192}" y="${Math.floor(cell / 14) * 108}" width="192" height="108" fill="${cell === 98 ? '#f0f' : `rgb(${cell * 2}, ${cell * 5 % 200}, ${cell % 14 * 12})`}"/>`);
        const answer = url => /scenes-sheet/.test(url.pathname) ? { contentType: 'image/svg+xml', body: `<svg xmlns="http://www.w3.org/2000/svg" width="2688" height="864">${cells.join('')}</svg>` } : null;
        const next = () => document.addEventListener('readystatechange', () => { // One more ceremony with one nomination, and its scene is the first one of the new row.
            const node = document.querySelector('[data-about-ledger]'), told = JSON.parse(node.textContent);
            if (told.ceremonies.length > 98) return;
            told.ceremonies.push([99, '2026', 1, 98, 'The next one']);
            node.textContent = JSON.stringify({ ...told, race: told.race + '#', won: told.won + '1' });
        });
        const seen = [];
        for (const canvas of [false, true]) { // The wall of the server, then the pieces in its place.
            const { page, done } = await open(HOME, { answer, before: canvas ? next : blind });
            if (canvas && !await page.evaluate(() => Boolean(document.createElement('canvas').getContext('webgl')))) { await done(); return t.skip('This browser draws no WebGL'); }
            await page.addStyleTag({ content: '.llv-about__heading, .llv-about__play, .llv-about::after { visibility: hidden !important }' });
            if (canvas) await page.waitForFunction(() => document.querySelector('[data-about-film]').style.opacity === '1');
            else await page.locator('.llv-about__half img').first().evaluate(image => image.decode());
            const { x, y, width } = await page.locator('.llv-about__stage').boundingBox();
            seen.push(await page.screenshot({ clip: { x, y, width, height: 300 } }));
            if (canvas) {
                assert.ok(await apart(page, ...seen) < 3, `Nothing changes when the pieces take the place of the wall: ${await apart(page, ...seen)}`);
                await tab(page, 1).click();
                await tab(page, 0).click();
                await page.mouse.move(x + 8, y + 8);
                assert.match(await page.locator('.llv-about__label').innerText(), /The next one/);
                await page.mouse.move(x + 8, y - 20);
                await drawn(page);
                assert.deepEqual((await color(page, { x: x + 4, y: y + 4, width: 40, height: 30 })).map(Math.round), [255, 0, 255], 'Then the new scene stands at the top');
            }
            await done();
        }
    });

    test('without WebGL the scenes stay, and the numbers still change', async () => {
        const { page, done } = await open(HOME, { before: blind });
        await page.waitForSelector('[data-ledger-about].is-live');
        await tab(page, 2).click();
        assert.equal(await number(page), '3,516');
        assert.ok(await page.locator('.llv-about__half').first().evaluate(node => node.checkVisibility({ visibilityProperty: true }) && node.getBoundingClientRect().height > 100));
        await done();
    });

    test('without a script', async () => {
        for (const [width, height] of [[320, 568], [390, 664], [1280, 800]]) {
            const { page, done } = await open(HOME, { width, height, javaScript: false });
            assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], []);
            const words = await page.locator('[data-ledger-about]').innerText();
            for (const one of ['98', '12,056', '3,516', '66']) assert.ok(words.includes(one), `${one} at ${width}px`);
            assert.equal(await page.locator('[data-about-play]').isVisible(), false);
            assert.ok(await page.locator('.llv-about-record__scene').isVisible(), 'The scenes further down');
            await done();
        }
    });
});

describe('a phone that lies on its side', () => {
    const CAMERA = 62; // What an iPhone keeps for its camera at the left and at the right.
    /** Words that begin or end there. A row that slides brings its words out. The box of a very large number begins up to 6px before its ink. */
    const behind = page => page.evaluate(camera => {
        const wrong = [], main = document.querySelector('#main'), walk = document.createTreeWalker(main, NodeFilter.SHOW_TEXT);
        const slides = node => { for (; node !== main; node = node.parentElement) if (/auto|scroll/.test(getComputedStyle(node).overflowX) && node.scrollWidth > node.clientWidth + 1) return true; return false; };
        for (let text = walk.nextNode(); text; text = walk.nextNode()) {
            const node = text.parentElement, style = getComputedStyle(node), range = document.createRange();
            if (!text.data.trim() || node.closest('script, style, noscript, option') || /rect|inset/.test(style.clip + style.clipPath) || !node.checkVisibility({ visibilityProperty: true, opacityProperty: true }) || slides(node)) continue;
            range.selectNodeContents(text);
            const { left, right, width } = range.getBoundingClientRect();
            if (width > 1 && (left < camera - 6 || right > document.documentElement.clientWidth - camera + 6)) wrong.push(`"${text.data.trim().slice(0, 40)}" from ${Math.round(left)} to ${Math.round(right)}`);
        }
        return wrong;
    }, CAMERA);
    const PAGES = {
        'the list of ceremonies': ['/oscars/ceremonies/'],
        'all 98 scenes': ['/oscars/ceremonies/', page => page.getByRole('button', { name: /all 98/i }).tap()],
        'the about page': ['/oscars/about/'],
        'the Explorer': ['/oscars/explore/'],
        'the filters of the Explorer': ['/oscars/explore/', async page => { await page.locator('.lle-mobile-bar__btn').tap(); await page.locator('.lle.is-drawer-open').waitFor(); }],
        'a closer look at a film': ['/oscars/explore/?by=film', async page => { await page.locator('.lle-group .lle-media').first().tap(); await page.locator('dialog .lle-look__races li').first().waitFor(); }]
    };

    for (const [name, [address, step]] of Object.entries(PAGES)) {
        test(`${name}: no word stands behind the camera`, async () => {
            const { page, done } = await open(address, { phone: true, width: 874, height: 292, camera: CAMERA }); // An iPhone 17 Pro.
            if (step) await step(page);
            for (const width of [874, 956]) { // The largest iPhone is 956 wide.
                await resize(page, width, 292);
                assert.deepEqual(await behind(page), [], `${width} wide`);
            }
            await done();
        });
    }

    test('a name that follows the finger stays clear of the camera', async () => {
        for (const [address, stage, label, step] of [
            ['/oscars/ceremonies/', '[data-reel-film]', '.llv-reel__label.is-on', page => page.getByRole('button', { name: /all 98/i }).tap()],
            ['/oscars/about/', '.llv-about__stage', '.llv-about__label', page => page.waitForFunction(() => document.querySelector('[data-about-film]').style.opacity === '1')]
        ]) {
            const { page, done } = await open(address, { phone: true, width: 874, height: 292, camera: CAMERA });
            await step(page);
            for (const side of [0, 1]) {
                const { y, height } = await page.locator(stage).boundingBox(), name = page.locator(label);
                await page.mouse.move(437, y + 4);
                for (let x = 2; x < 200; x += 12) { // The first scene from the edge.
                    await page.mouse.move(side ? 874 - x : x, y + height * 0.45);
                    await page.waitForTimeout(60);
                    if (await name.isVisible()) break;
                }
                const box = await name.boundingBox();
                assert.ok(box.x >= CAMERA - 1 && box.x + box.width <= 874 - CAMERA + 1, `${address}: "${await name.innerText()}" from ${Math.round(box.x)} to ${Math.round(box.x + box.width)}`);
            }
            await done();
        }
    });
});
