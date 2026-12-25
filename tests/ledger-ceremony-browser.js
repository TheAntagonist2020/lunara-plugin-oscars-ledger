/* The page of one ceremony in a real browser. The pages come from the shipped PHP over
 * data/oscars.csv, the scripts and the stylesheets are the shipped files, and the clock is
 * the test's own. Every check is about what a visitor sees or can do. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { after, before, describe, test } = require('node:test');
const { execFileSync } = require('node:child_process');
// LEDGER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LEDGER_ENGINE || 'chromium'];
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');

const root = path.resolve(__dirname, '..');
const site = 'https://example.test';
// 98: a wide field of 10. 41: two winners. 15: 4 winners of 25. 6: 7 winners of 18. 70: the usual shape. 1: 2 or 3 nominees.
const pages = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-ceremony.php'), '98,70,41,15,6,1'], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }));
const read = file => fs.readFileSync(path.join(root, 'assets', file), 'utf8');
const css = read('css/ledger-live.css') + read('css/ledger-ceremony.css');
const scripts = ['atlas', 'ceremony'].map(name => `<script>${read(`js/ledger-${name}.js`)}</script>`).join('');
const base = 'html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3}button,input,select{font:inherit}';
// The theme colours every link gold, whatever a component says.
const themeLinks = 'body:not(.wp-admin) a:not(.button):not(.lunara-button):not(.aat-btn){color:#e0c481!important}';
const pixel = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#29465a"/></svg>';

let browser;
before(async () => { browser = await engine.launch({ headless: true, ...(process.env.CHROME_PATH && engine.name() === 'chromium' ? { executablePath: process.env.CHROME_PATH } : {}) }); });
after(() => browser.close());

/** Opens a ceremony with the clock stopped. `still` asks for reduced motion: then the stage changes at once and never by itself. */
async function open(number, { phone = false, width = phone ? 390 : 1280, height = phone ? 664 : 800, still = true, javaScript = true, hash = '' } = {}) {
    const session = await browser.newContext({ viewport: { width, height }, reducedMotion: still ? 'reduce' : 'no-preference', javaScriptEnabled: javaScript, ...(phone ? { isMobile: true, hasTouch: true } : {}) });
    const page = await session.newPage();
    const errors = [], loaded = [];
    page.on('pageerror', error => errors.push(error.message));
    if (javaScript) {
        await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
        await page.clock.pauseAt(new Date('2026-03-10T12:00:01')); // Without this the time runs on between two steps of a test.
    }
    const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${number}</title><style>${base}${css}${themeLinks}</style></head><body><main>${pages[number]}</main>${scripts}</body></html>`;
    await page.route('**/*', route => {
        const url = route.request().url();
        if (new URL(url).pathname.startsWith('/media/')) { loaded.push(url); return route.fulfill({ contentType: 'image/svg+xml', body: pixel }); }
        return route.request().isNavigationRequest() ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: html }) : route.abort();
    });
    await page.goto(`${site}/oscars/ceremony/${number}/${hash}`);
    const race = () => page.locator('.llv-night__scene > .llv-night__race').innerText();
    return {
        page, errors, loaded, race,
        races: await page.locator('[data-llv-step]').count(),
        winner: () => page.locator('.llv-night__scene > .llv-night__words .llv-night__winner').innerText(),
        /** Goes to a race and waits until it stands there. */
        go: async index => {
            await page.locator('[data-llv-step]').nth(index).evaluate(step => step.click());
            await page.waitForFunction(i => document.querySelectorAll('[data-llv-step]')[i].getAttribute('aria-current') === 'true', index);
        },
        pass: ms => page.clock.runFor(ms),
        done: async () => { assert.deepEqual(errors, []); await session.close(); }
    };
}

/** What stands on the stage: the pictures that can be seen, and what is wrong with their places. */
const stage = page => page.evaluate(() => {
    const scene = document.querySelector('.llv-night__scene').getBoundingClientRect();
    const seen = node => { const style = getComputedStyle(node); return style.visibility !== 'hidden' && style.display !== 'none' && node.getClientRects().length > 0; };
    const tiles = Array.from(document.querySelectorAll('.llv-night__scene > .llv-cast .llv-cast__tile')).filter(seen).map(tile => {
        const box = tile.querySelector('.llv-cast__picture').getBoundingClientRect();
        return { name: tile.querySelector('.llv-cast__name').textContent, won: tile.classList.contains('is-won'), left: box.left, right: box.right, top: box.top, bottom: box.bottom };
    });
    const words = document.querySelector('.llv-night__scene > .llv-night__words').getBoundingClientRect();
    const title = document.querySelector('.llv-night__scene > .llv-night__race').getBoundingClientRect();
    const cross = (a, b) => a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1;
    const wrong = [];
    tiles.forEach((tile, i) => {
        if (tile.right - tile.left < 40) wrong.push(`${tile.name} is ${Math.round(tile.right - tile.left)}px wide`);
        if (tile.left < -1 || tile.right > document.documentElement.clientWidth + 1) wrong.push(`${tile.name} leaves the screen`);
        if (cross(tile, title)) wrong.push(`${tile.name} covers the title`);
        if (cross(tile, words)) wrong.push(`${tile.name} covers the words`);
        // On a phone the others stand behind the winner. A winner never covers another one.
        tiles.slice(i + 1).forEach(other => { if (cross(tile, other) && (innerWidth >= 760 || (tile.won && other.won))) wrong.push(`${tile.name} covers ${other.name}`); });
    });
    if (words.bottom > scene.bottom + 1) wrong.push(`the words end ${Math.round(words.bottom - scene.bottom)}px below the stage`);
    return { tiles, wrong, height: Math.round(scene.height) };
});

describe('page of a ceremony', { concurrency: 4 }, () => {
    test('the first screen shows the best picture, its winner and every way to go on', async () => {
        const { page, race, winner, races, loaded, done } = await open(70);
        assert.equal(await race(), 'Best Picture');
        assert.equal(await winner(), 'Titanic');
        assert.equal(await page.locator('.llv-night__scene .llv-cast__tile.is-won').count(), 1);
        assert.ok(races > 20);
        assert.equal(await page.locator('.llv-time [aria-current]').innerText(), '1997');
        const now = await page.locator('.llv-time [aria-current]').boundingBox();
        assert.ok(Math.abs(now.x + now.width / 2 - 640) < 4, `This year stands in the middle of the row, not at ${now.x}`);
        // Only this race and the small pictures near the screen load. The next races wait.
        const large = loaded.filter(url => /[?&]resize=/.test(url));
        assert.ok(large.length > 0 && large.length <= 6, `${large.length} large pictures load at the start`);
        await done();
    });

    test('next, previous, a picture in the row and the arrow keys change the race', async () => {
        const { page, race, races, done } = await open(70);
        const names = await page.locator('[data-llv-step] .llv-sr').allTextContents();
        await page.click('[data-llv-turn="1"]');
        await page.waitForFunction(() => document.querySelector('[data-llv-spoken]').textContent !== '');
        assert.equal(await page.textContent('[data-llv-spoken]'), names[1], 'A screen reader hears the race and who won it');
        assert.ok(names[1].startsWith(await race()));
        await page.click('[data-llv-turn="-1"]');
        await page.click('[data-llv-turn="-1"]');
        await page.waitForFunction(last => document.querySelectorAll('[data-llv-step]')[last].getAttribute('aria-current') === 'true', races - 1);
        await page.locator('[data-llv-step]').nth(5).click();
        await page.waitForFunction(() => document.querySelectorAll('[data-llv-step]')[5].getAttribute('aria-current') === 'true');
        assert.equal(await page.locator('[data-llv-step][aria-current]').count(), 1);
        assert.ok(!page.url().includes('#'), 'A step stays on the stage when the script is there');
        await page.keyboard.press('ArrowRight');
        await page.waitForFunction(() => document.querySelectorAll('[data-llv-step]')[6].getAttribute('aria-current') === 'true');
        assert.equal(await page.evaluate(() => document.activeElement.dataset.llvStep), '6', 'The focus goes with the race');
        await done();
    });

    test('a finger that goes sideways turns to the next race, and the page still scrolls up and down', async () => {
        const { page, race, done } = await open(70, { phone: true });
        const first = await race();
        const swipe = (dx, dy) => page.evaluate(([dx, dy]) => {
            const target = document.querySelector('.llv-night__scene .is-won .llv-cast__picture');
            const send = (type, x, y) => target.dispatchEvent(new PointerEvent(type, { bubbles: true, pointerId: 7, pointerType: 'touch', clientX: x, clientY: y }));
            send('pointerdown', 200, 300); send('pointerup', 200 + dx, 300 + dy);
        }, [dx, dy]);
        await swipe(-20, 0);
        await swipe(-60, 200);
        assert.equal(await race(), first, 'A short or a steep way is not a swipe');
        await swipe(-120, 10);
        await page.waitForFunction(() => document.querySelectorAll('[data-llv-step]')[1].getAttribute('aria-current') === 'true');
        assert.notEqual(await race(), first);
        await swipe(120, -10);
        await page.waitForFunction(() => document.querySelectorAll('[data-llv-step]')[0].getAttribute('aria-current') === 'true');
        const action = await page.evaluate(() => getComputedStyle(document.querySelector('.llv-night__scene')).touchAction);
        assert.ok(['pan-y', 'pan-y pinch-zoom', 'manipulation', 'auto'].includes(action), `The stage must leave up and down to the page: ${action}`);
        await done();
    });

    test('by itself the stage goes through the whole night once, nominees first', async () => {
        const { page, race, races, pass, done } = await open(1, { still: false });
        const names = await page.locator('[data-llv-step] .llv-sr').allTextContents();
        const best = await race();
        await page.waitForFunction(() => document.querySelector('[data-ledger-night]').classList.contains('is-playing'));
        assert.equal(await page.innerText('[data-llv-play]'), 'Pause');
        for (let index = 1; index <= races; index++) {
            await pass(3750);
            await page.waitForSelector('.llv-cast.is-open');
            const now = index % races;
            assert.ok(names[now].startsWith(await race()), `Race ${now}`);
            const order = await page.evaluate(() => { document.getAnimations().forEach(animation => animation.finish()); return Array.from(document.querySelectorAll('.llv-night__scene > .llv-cast .llv-cast__tile')).map(tile => { const box = tile.querySelector('.llv-cast__picture').getBoundingClientRect(); return { order: Number(tile.style.getPropertyValue('--order')), x: box.left, y: box.top, w: box.width }; }); });
            order.sort((a, b) => a.order - b.order);
            order.slice(1).forEach((tile, i) => assert.ok(tile.y > order[i].y + 1 || tile.x > order[i].x + 1, `The nominees of race ${now} stand side by side in their order`));
            assert.ok(Math.max(...order.map(tile => tile.w)) - Math.min(...order.map(tile => tile.w)) < 1, `Nobody is larger before the winner is known: race ${now}, ${order.map(tile => tile.w.toFixed(1)).join(' ')}`);
            assert.equal(await page.locator('.llv-night__scene > .llv-night__words.is-waiting').count(), 1, 'The words wait with the winner');
            await pass(1550);
            assert.equal(await page.locator('.llv-cast.is-open').count(), 0);
        }
        assert.equal(await race(), best, 'The night ends where it began');
        assert.equal(await page.innerText('[data-llv-play]'), 'Play again');
        await pass(30000);
        assert.equal(await race(), best, 'It does not start again by itself');
        await page.click('[data-llv-play]');
        await pass(50);
        await page.waitForSelector('.llv-cast.is-open');
        assert.notEqual(await race(), best);
        await done();
    });

    test('a touch stops the night, and a name is a link only while the stage rests', async () => {
        const { page, race, pass, done } = await open(70, { still: false, phone: true });
        await page.waitForFunction(() => document.querySelector('[data-ledger-night]').classList.contains('is-playing'));
        assert.equal(await page.locator('.llv-night__scene a[href]').count(), 0);
        const address = page.url();
        await page.locator('.llv-night__scene').click({ position: { x: 30, y: 200 } });
        assert.equal(await page.innerText('[data-llv-play]'), 'Play');
        assert.equal(page.url(), address, 'The tap that stops the night does not open a film');
        assert.ok(await page.locator('.llv-night__scene a[href]').count() > 5);
        const now = await race();
        await pass(20000);
        assert.equal(await race(), now, 'A stopped night stays where it is');
        assert.match(await page.locator('.llv-night__scene .llv-night__winner a').getAttribute('href'), /\/oscars\/title\/tt\d+\/$/);
        await done();
    });

    test('the night waits while the stage is out of view', async () => {
        const { page, race, pass, done } = await open(70, { still: false });
        await page.waitForFunction(() => document.querySelector('[data-ledger-night]').classList.contains('is-playing'));
        const first = await race();
        await page.evaluate(() => scrollTo(0, document.documentElement.scrollHeight));
        await page.evaluate(() => new Promise(resolve => { const io = new IntersectionObserver(([entry]) => { if (!entry.isIntersecting) { io.disconnect(); resolve(); } }); io.observe(document.querySelector('[data-llv-scene]')); }));
        await pass(15000);
        assert.equal(await race(), first);
        await page.evaluate(() => scrollTo(0, 0));
        await page.evaluate(() => new Promise(resolve => { const io = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) { io.disconnect(); resolve(); } }, { threshold: .6 }); io.observe(document.querySelector('[data-llv-scene]')); }));
        await pass(5000);
        await page.waitForSelector('.llv-cast.is-open, .llv-night__words:not(.is-waiting)');
        assert.notEqual(await race(), first);
        await done();
    });

    for (const [name, size] of Object.entries({ 'a small phone': { phone: true, width: 320, height: 568 }, 'a phone': { phone: true }, 'a phone on its side': { phone: true, width: 844, height: 390 }, 'a tablet': { width: 820, height: 1100 }, 'a computer': {}, 'a 4K screen': { width: 3840, height: 1990 } })) {
        test(`every race fits on ${name}, and the page below never moves`, async () => {
            for (const number of [98, 41, 15, 6, 1]) {
                const { page, race, races, go, done } = await open(number, size);
                const heights = new Set();
                for (let index = 0; index < races; index++) {
                    if (index) await go(index);
                    const { wrong, tiles, height } = await stage(page);
                    assert.deepEqual(wrong, [], `${number}, ${await race()}`);
                    assert.ok(tiles.some(tile => tile.won), `${number}, ${await race()}: the winner is there`);
                    const winner = tiles.find(tile => tile.won), other = tiles.find(tile => !tile.won);
                    // 4 or 7 winners share the middle. On a phone the others behind them keep their size.
                    if (other && tiles.filter(tile => tile.won).length < 4) assert.ok(winner.right - winner.left > other.right - other.left - 1, `${number}, ${await race()}: the winner is the largest`);
                    heights.add(height);
                }
                assert.equal(heights.size, 1, `${number}: the stage has ${[...heights].join(', ')}px`);
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `${number}: the page is wider than the screen`);
                await assertSquareSurfaces(page, `ceremony ${number} on ${name}`);
                await done();
            }
        });
    }

    test('every control is large enough for a finger, and no text is too small', async () => {
        const { page, done } = await open(98, { phone: true });
        const small = await page.evaluate(() => {
            const seen = node => node.getClientRects().length > 0;
            const low = Array.from(document.querySelectorAll('.llv-ceremony button, .llv-night__jump, .llv-time__year, .llv-fold__line, .llv-exit, .llv-button, .llv-trail a, .llv-film')).filter(seen).filter(node => node.getBoundingClientRect().height < 43.9).map(node => `${node.className} ${node.getBoundingClientRect().height}`);
            const tiny = Array.from(document.querySelectorAll('.llv-ceremony *')).filter(node => seen(node) && !node.closest('.llv-sr, script, template, svg') && Array.from(node.childNodes).some(child => child.nodeType === 3 && child.data.trim())).filter(node => parseFloat(getComputedStyle(node).fontSize) < 13).map(node => `${node.className} ${getComputedStyle(node).fontSize}`);
            return { low: Array.from(new Set(low)), tiny: Array.from(new Set(tiny)) };
        });
        assert.deepEqual(small, { low: [], tiny: [] });
        await done();
    });

    test('an address of a race opens it, also from the view by film', async () => {
        const { page, done } = await open(98, { hash: '#ceremony-category-directing' });
        assert.ok(await page.evaluate(() => document.getElementById('ceremony-category-directing').open));
        const top = await page.evaluate(() => document.getElementById('ceremony-category-directing').getBoundingClientRect().top);
        assert.ok(top >= 60 && top < 400, `The race stands below the header of the site, at ${top}`);
        await page.click('[data-llv-view="films"]');
        assert.ok(await page.isVisible('.llv-films') && !await page.isVisible('.llv-record__races'));
        assert.equal(await page.getAttribute('[data-llv-view="films"]', 'aria-pressed'), 'true');
        await page.evaluate(() => { location.hash = '#ceremony-category-honorary-award'; });
        await page.waitForSelector('#ceremony-honorary[open]');
        assert.ok(await page.isVisible('#ceremony-category-honorary-award'));
        assert.equal(await page.getAttribute('[data-llv-view="films"]', 'aria-pressed'), 'false');
        await done();
    });

    test('without the script the page still holds everything', async () => {
        const { page, race, done } = await open(98, { javaScript: false });
        assert.equal(await race(), 'Best Picture');
        assert.ok(!await page.isVisible('[data-llv-player]') && !await page.isVisible('[data-llv-views]'), 'No button that does nothing');
        assert.equal(await page.locator('.llv-night__scene img:not([src])').count(), 0);
        const target = await page.locator('[data-llv-step]').nth(3).getAttribute('href');
        assert.ok(await page.isVisible(target), 'A picture in the row leads to the race in the record');
        await page.click(`${target} > summary`);
        assert.ok(await page.locator(`${target} .llv-entry`).first().isVisible());
        await done();
    });

    test('when the page goes away the night stops', async () => {
        const { page, race, pass, done } = await open(70, { still: false });
        await page.waitForFunction(() => document.querySelector('[data-ledger-night]').classList.contains('is-playing'));
        const first = await race();
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document } })));
        await pass(20000);
        assert.equal(await race(), first);
        await done();
    });
});
