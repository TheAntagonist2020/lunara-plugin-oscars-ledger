/* The list of ceremonies and the about page in a real browser: a scene from every Best Picture, and
 * 12,056 pieces that make 4 numbers. The pages come from the shipped PHP over data/oscars.csv, with
 * the shipped scripts and stylesheets (tests/tools/info-pages.cjs). Every check is about what a
 * visitor sees or can do. tests/ledger-info-pages-runtime.php asks if the facts are right. */
const assert = require('node:assert/strict');
const { after, before, describe, test } = require('node:test');
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
const { faults, open, start, stop } = require('./tools/info-pages.cjs');

const SIZES = [[320, 568], [390, 664], [664, 390], [768, 1024], [1024, 700], [1280, 800], [1920, 940], [2560, 1270], [3840, 1990]];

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
                await page.setViewportSize({ width, height });
                const at = `${await film(page)} at ${width}x${height}`, more = page.locator('[data-reel-more]');
                assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], [], at);
                const low = await page.locator('[data-reel-time]').evaluate(node => Math.round(node.getBoundingClientRect().bottom + scrollY));
                assert.ok(low <= height + (height < 500 ? 130 : 0), `${at}: the strip of the years ends at ${low}px`); // A phone on its side is too low for all of it.
                if (!await more.isVisible()) continue; // A large screen shows the winners all the time.
                await more.click();
                assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], [], `${at}, winners`);
                await page.keyboard.press('Escape');
            }
        }
        await assertSquareSurfaces(page, 'The list of ceremonies');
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

    test('the journey begins by itself, until a visitor does something', async () => {
        const { page, pass, done } = await open(HOME, { still: false, stopped: true });
        const play = page.locator('[data-reel-play]'), at = () => page.locator('[data-reel-range]').inputValue();
        await page.waitForSelector('[data-ledger-reel].is-live');
        await pass(3100);
        assert.equal(await play.innerText(), 'Pause');
        for (let turn = 0; turn < 12 && await film(page) !== 'Wings'; turn++) await pass(500);
        assert.equal(await film(page), 'Wings');
        for (let turn = 0; turn < 14 && await at() === '1'; turn++) await pass(500);
        assert.equal(await film(page), 'The Broadway Melody');
        await play.click();
        assert.equal(await play.innerText(), 'Play');
        await pass(1500);
        const place = await at();
        await pass(20000);
        assert.equal(await at(), place);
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
            await page.setViewportSize({ width, height });
            for (const index of [0, 1, 2, 3]) {
                await tab(page, index).click();
                assert.deepEqual([...await faults(page, CONTROLS), ...await crowded(page, WORDS)], [], `number ${index} at ${width}x${height}`);
            }
            const low = await page.locator('.llv-about__numbers').evaluate(node => Math.round(node.getBoundingClientRect().bottom + scrollY));
            assert.ok(low <= height, `${width}x${height}: the 4 numbers end at ${low}px`);
        }
        await assertSquareSurfaces(page, 'About');
        await done();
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
        for (let turn = 0; turn < 20 && await play.innerText() === 'Play'; turn++) await pass(300);
        assert.equal(await play.innerText(), 'Pause');
        const way = [];
        for (let turn = 0; turn < 20 && way.at(-1) !== 12056; turn++) { await pass(300); way.push(+(await number(page)).replace(/,/g, '')); }
        assert.ok(way.filter(count => count > 0 && count < 12056).length > 3, `The number is on its way: ${way}`);
        assert.equal(way.at(-1), 12056);
        await play.click();
        await pass(20000);
        assert.equal(await number(page), '12,056');
        await done();
    });

    test('a finger on a piece names its film', async t => {
        const { page, done } = await open(HOME, { phone: true });
        if (!await page.evaluate(() => Boolean(document.createElement('canvas').getContext('webgl')))) { await done(); return t.skip('This browser draws no WebGL'); }
        const film = page.locator('[data-about-film]'), label = page.locator('.llv-about__label');
        await page.locator('.llv-about__half img').first().evaluate(image => image.decode());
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

    test('without WebGL the scenes stay, and the numbers still change', async () => {
        const { page, done } = await open(HOME, { before: () => { const get = HTMLCanvasElement.prototype.getContext; HTMLCanvasElement.prototype.getContext = function (kind, ...more) { return /webgl/.test(kind) ? null : get.call(this, kind, ...more); }; } });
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
            await done();
        }
    });
});
