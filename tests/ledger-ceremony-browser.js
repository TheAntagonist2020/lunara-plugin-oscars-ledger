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
// 98: a wide field of 10. 41: two winners. 15: 4 winners of 25. 6: 7 winners of 18. 70: the usual shape. 1: 2 or 3 nominees. 99: a night that is still to come.
const pages = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-ceremony.php'), '98,70,41,15,6,1,99'], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }));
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

/**
 * Opens a ceremony with the clock stopped. `still` asks for reduced motion: then the stage changes at once and never by itself.
 * A stopped clock also hides how the visitor came to the page, so the test of the way back runs in real time (`stopped: false`).
 */
async function open(number, { phone = false, width = phone ? 390 : 1280, height = phone ? 664 : 800, still = true, javaScript = true, hash = '', slow = 0, stopped = true } = {}) {
    const session = await browser.newContext({ viewport: { width, height }, reducedMotion: still ? 'reduce' : 'no-preference', javaScriptEnabled: javaScript, ...(phone ? { isMobile: true, hasTouch: true } : {}) });
    const page = await session.newPage();
    const errors = [], loaded = [];
    let gate = null;
    page.on('pageerror', error => errors.push(error.message));
    if (javaScript && stopped) {
        await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
        await page.clock.pauseAt(new Date('2026-03-10T12:01:00')); // Without this the time runs on between two steps of a test. A busy machine needs seconds to come here, so the time stops a minute later.
    }
    const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${number}</title><style>${base}${css}${themeLinks}</style></head><body><header style="height:66px"></header><main>${pages[number]}</main>${scripts}</body></html>`;
    await page.route('**/*', async route => {
        const url = route.request().url();
        if (new URL(url).pathname.startsWith('/media/')) {
            loaded.push(url);
            if (slow) await new Promise(resolve => setTimeout(resolve, slow));
            await gate;
            return route.fulfill({ contentType: 'image/svg+xml', body: pixel }).catch(() => {});
        }
        return route.request().isNavigationRequest() ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: html }) : route.abort();
    });
    await page.goto(`${site}/oscars/ceremony/${number}/${hash}`);
    const race = () => page.locator('.llv-night__scene > .llv-night__race').innerText();
    /** Waits until a race stands on the stage, and is marked in the row of pictures. */
    const stands = index => page.waitForFunction(i => {
        const step = document.querySelectorAll('[data-llv-step]')[i];
        return step.getAttribute('aria-current') === 'true' && step.title.startsWith(`${document.querySelector('.llv-night__scene > .llv-night__race').textContent}: `);
    }, index);
    return {
        page, errors, loaded, race, stands,
        races: await page.locator('[data-llv-step]').count(),
        winner: () => page.locator('.llv-night__scene > .llv-night__words .llv-night__winner').innerText(),
        go: async index => { await page.locator('[data-llv-step]').nth(index).evaluate(step => step.click()); await stands(index); },
        pass: ms => page.clock.runFor(ms),
        /** From now on no picture arrives, until the test calls what this returns. */
        hold: () => { let open; gate = new Promise(resolve => { open = resolve; }); return () => { gate = null; open(); }; },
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
    // The lines of text: the names below the others meet neither the winner's name nor each other nor another picture.
    const lines = (node, text) => {
        const range = document.createRange(), box = node.getBoundingClientRect(), cut = getComputedStyle(node).overflowY === 'hidden';
        range.selectNodeContents(node);
        return Array.from(range.getClientRects()).filter(line => line.width > 1 && !(cut && line.top > box.bottom - 4)).map(line => ({ text, left: line.left, right: line.right, top: line.top + 2, bottom: line.bottom - 2 }));
    };
    const names = Array.from(document.querySelectorAll('.llv-night__scene > .llv-cast .llv-cast__tile')).filter(tile => seen(tile.querySelector('.llv-cast__name')))
        .map(tile => Array.from(tile.querySelectorAll('.llv-cast__name, .llv-cast__film')).flatMap(node => lines(node, node.textContent)));
    const below = Array.from(document.querySelectorAll('.llv-night__scene > .llv-night__words > p')).filter(seen).flatMap(node => lines(node, node.textContent));
    names.forEach((mine, i) => mine.forEach(line => {
        below.filter(other => cross(line, other)).forEach(other => wrong.push(`the name ${line.text} runs into ${other.text}`));
        names.slice(i + 1).flat().filter(other => cross(line, other)).forEach(other => wrong.push(`the name ${line.text} runs into ${other.text}`));
        tiles.filter(tile => tile.name !== line.text && cross(line, tile) && innerWidth >= 760).forEach(tile => { if (!mine.some(own => own.text === tile.name)) wrong.push(`the name ${line.text} lies on the picture of ${tile.name}`); });
    }));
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
        const large = loaded.filter(url => Number((url.match(/[?&]resize=(\d+)/) || [])[1]) > 200); // The small ones are 200 pixels wide.
        assert.ok(large.length > 0 && large.length <= 6, `${large.length} large pictures load at the start`);
        await done();
    });

    test('the winner and the name stand on the first screen', async () => {
        for (const [width, height] of [[390, 664], [393, 659], [430, 739], [1280, 680], [1366, 650], [1440, 900]]) {
            const { page, done } = await open(98, { phone: width < 760, width, height });
            const end = await page.evaluate(() => document.querySelector('.llv-night__scene .llv-night__winner').getBoundingClientRect().bottom);
            assert.ok(end <= height, `${width}x${height}: the name ends at ${Math.round(end)}`);
            await done();
        }
        // On its side a phone shows the race, the picture and the name together, below the header of the site.
        const { page, done } = await open(98, { phone: true, width: 844, height: 340 });
        const tall = await page.evaluate(() => document.querySelector('.llv-night__scene .llv-night__winner').getBoundingClientRect().bottom - document.querySelector('.llv-night__scene .llv-night__race').getBoundingClientRect().top);
        assert.ok(tall <= 340 - 66, `The race and its winner take ${Math.round(tall)}px`);
        await done();
    });

    test('next, previous, a picture in the row and the arrow keys change the race', async () => {
        const { page, race, races, stands, done } = await open(70);
        const names = await page.locator('[data-llv-step] .llv-sr').allTextContents();
        await page.click('[data-llv-turn="1"]');
        await page.waitForFunction(() => document.querySelector('[data-llv-spoken]').textContent !== '');
        assert.equal(await page.textContent('[data-llv-spoken]'), names[1], 'A screen reader hears the race and who won it');
        assert.ok(names[1].startsWith(await race()));
        await page.click('[data-llv-turn="-1"]');
        await page.click('[data-llv-turn="-1"]');
        await stands(races - 1);
        await page.locator('[data-llv-step]').nth(5).click();
        await stands(5);
        assert.equal(await page.locator('[data-llv-step][aria-current]').count(), 1);
        assert.ok(!page.url().includes('#'), 'A step stays on the stage when the script is there');
        await page.keyboard.press('ArrowRight');
        await stands(6);
        assert.equal(await page.evaluate(() => document.activeElement.dataset.llvStep), '6', 'The focus goes with the race');
        // From the small picture of another race the way goes to the one beside it, and on the stage the keys work again and again.
        await page.locator('[data-llv-step]').nth(9).focus();
        await page.keyboard.press('ArrowLeft');
        await stands(8);
        await page.locator('.llv-night__scene .llv-night__race-link').focus();
        for (const index of [9, 10]) {
            await page.keyboard.press('ArrowRight');
            await stands(index);
            assert.ok(await page.evaluate(() => document.activeElement.matches('.llv-night__scene > .llv-night__race a')), 'The focus stays on the stage');
        }
        await done();
    });

    test('quick taps count, also while the pictures of the next race still load', async () => {
        const { page, race, stands, pass, done } = await open(70, { slow: 250 });
        const first = await race();
        await page.evaluate(() => { for (let i = 0; i < 3; i++) document.querySelector('[data-llv-turn="1"]').click(); });
        assert.equal(await page.locator('[data-llv-step]').nth(3).getAttribute('aria-current'), 'true', 'The row of pictures answers at once');
        assert.equal(await race(), first);
        await pass(400);
        await stands(3);
        await done();
    });

    test('the pictures of a race are there when it begins', async () => {
        const { page, pass, done } = await open(70, { still: false, slow: 200 });
        await page.waitForFunction(() => document.querySelector('[data-ledger-night]').classList.contains('is-playing'));
        for (let index = 1; index < 4; index++) {
            await pass(3750);
            await page.waitForSelector('.llv-cast.is-open');
            const empty = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-night__scene > .llv-cast .llv-cast__picture > .llv-plate img')).filter(img => !img.complete || !img.naturalWidth).length);
            assert.equal(empty, 0, `Race ${index} begins with ${empty} empty pictures`);
            await pass(1550);
        }
        await done();
    });

    test('on a slow connection the winner stays until the next race has its pictures', async () => {
        const { page, race, pass, hold, done } = await open(70, { still: false });
        await page.waitForFunction(() => document.querySelector('[data-ledger-night]').classList.contains('is-playing'));
        await pass(3750);
        await page.waitForSelector('.llv-cast.is-open');
        const now = await race();
        const release = hold();
        await pass(1550);
        for (let turn = 0; turn < 10; turn++) await pass(2500);
        assert.equal(await race(), now, 'The night waits');
        assert.equal(await page.locator('.llv-cast.is-open').count(), 0, 'The winner stands while it waits');
        assert.equal(await page.innerText('[data-llv-play]'), 'Pause');
        release();
        for (let turn = 0; turn < 40 && await race() === now; turn++) { await page.waitForTimeout(25); await pass(450); }
        assert.notEqual(await race(), now, 'It goes on when they are there');
        assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-night__scene > .llv-cast .llv-cast__picture > .llv-plate img')).filter(img => !img.complete || !img.naturalWidth).length), 0);
        await done();
    });

    test('Play goes on from the race that the visitor asked for, and its winner comes first', async () => {
        const { page, race, go, stands, pass, done } = await open(70, { still: false });
        await go(4);
        await pass(300);
        await page.click('[data-llv-play]');
        assert.equal(await page.locator('.llv-cast.is-open').count(), 0, 'The winner stands');
        const now = await race();
        await pass(3000);
        assert.equal(await race(), now, 'The winner has its time');
        await pass(800);
        await stands(5);
        await done();
    });

    test('with reduced motion Play changes the race, and nothing flies', async () => {
        const { page, stands, pass, done } = await open(70);
        await page.click('[data-llv-play]');
        await pass(250);
        await stands(1);
        const moves = () => page.evaluate(() => document.querySelector('[data-llv-scene]').getAnimations({ subtree: true }).filter(move => !move.animationName && !move.transitionProperty).length);
        assert.equal(await moves(), 0);
        await pass(1550);
        assert.equal(await page.locator('.llv-cast.is-open').count(), 0);
        assert.equal(await moves(), 0);
        await done();
    });

    test('before the night every race shows its nominees side by side, and no winner', async () => {
        const { page, race, races, winner, go, pass, done } = await open(99, { still: false, phone: true });
        await page.click('[data-llv-play]');
        assert.equal(await winner(), 'No winner yet');
        for (const index of [0, 1, 5, races - 1]) {
            await go(index);
            await pass(1000);
            assert.equal(await page.locator('.llv-night__scene .is-won').count(), 0);
            const { tiles, wrong } = await page.evaluate(() => document.getAnimations().forEach(animation => animation.finish())).then(() => stage(page));
            assert.deepEqual(wrong, [], await race());
            assert.ok(Math.max(...tiles.map(tile => tile.right - tile.left)) - Math.min(...tiles.map(tile => tile.right - tile.left)) < 1, 'Nobody is larger');
            assert.ok(await page.locator('.llv-night__scene > .llv-night__words .llv-night__others').isVisible(), 'The names stand below');
        }
        await done();
    });

    test('the nominees side by side do not touch the edges of a phone', async () => {
        for (const [number, index] of [[1, 1], [98, 0], [15, 0]]) { // 3 nominees in one row, and two times 10.
            const { page, race, go, pass, done } = await open(number, { still: false, phone: true });
            await page.click('[data-llv-play]');
            await go(index + 1);
            await go(index);
            await pass(500);
            const { tiles, wrong } = await page.evaluate(() => document.getAnimations().forEach(animation => animation.finish())).then(() => stage(page));
            assert.deepEqual(wrong, [], `${number}, ${await race()}`);
            assert.ok(tiles.length >= 3 && await page.locator('.llv-cast.is-open').count() === 1, `${number}: the nominees stand side by side`);
            const left = Math.min(...tiles.map(tile => tile.left)), right = 390 - Math.max(...tiles.map(tile => tile.right));
            assert.ok(left >= 15 && right >= 15, `${number}, ${await race()}: ${Math.round(left)}px and ${Math.round(right)}px are free beside the pictures`);
            await done();
        }
    });

    test('a finger that goes sideways turns to the next race, and the page still scrolls up and down', async () => {
        const { page, stands, done } = await open(70, { phone: true });
        const marked = index => page.locator('[data-llv-step]').nth(index).getAttribute('aria-current');
        const swipe = (dx, dy, fingers = 1) => page.evaluate(([dx, dy, fingers]) => {
            const target = document.querySelector('.llv-night__scene .is-won .llv-cast__picture');
            const send = (type, finger, x, y) => target.dispatchEvent(new PointerEvent(type, { bubbles: true, isPrimary: finger === 0, pointerId: 7 + finger, pointerType: 'touch', clientX: x, clientY: y }));
            for (let finger = 0; finger < fingers; finger++) send('pointerdown', finger, 200, 300);
            for (let finger = 0; finger < fingers; finger++) send('pointerup', finger, 200 + (finger ? -dx : dx), 300 + dy);
        }, [dx, dy, fingers]);
        await swipe(-20, 0);
        await swipe(-60, 200);
        assert.equal(await marked(0), 'true', 'A short or a steep way is not a swipe');
        await swipe(-120, 10, 2);
        assert.equal(await marked(0), 'true', '2 fingers zoom');
        await swipe(-120, 10);
        await stands(1);
        await swipe(120, -10);
        await stands(0);
        const action = await page.evaluate(() => getComputedStyle(document.querySelector('.llv-night__scene')).touchAction);
        assert.ok(['pan-y pinch-zoom', 'manipulation', 'auto'].includes(action), `The stage must leave up, down and the zoom to the page: ${action}`);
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

    test('the way back shows the race, the view and the lines that the visitor left', async () => {
        const { page, go, race, stands, done } = await open(70, { still: false, stopped: false });
        const play = () => page.innerText('[data-llv-play]');
        await go(3);
        await page.click('.llv-record__races .llv-fold:nth-of-type(2) > summary');
        const left = await race(), unfolded = () => page.evaluate(() => Array.from(document.querySelectorAll('.llv-record details')).flatMap((fold, index) => fold.open ? [index] : []));
        const lines = await unfolded();
        assert.equal(lines.length, 1);
        const entry = page.locator('.llv-record__races .llv-fold[open] .llv-entry a').first();
        await entry.scrollIntoViewIfNeeded();
        await page.evaluate(() => addEventListener('pagehide', () => sessionStorage.setItem('place', scrollY)));
        await entry.click();
        await page.waitForURL(/\/oscars\/(title|name)\//);
        const place = await page.evaluate(() => Number(sessionStorage.getItem('place')));
        assert.equal(await race(), 'Best Picture', 'Another page starts at its own beginning');
        await page.goBack();
        await stands(3); // The page comes back at the same race.
        await page.waitForLoadState('load'); // Until then the browser itself can put the page to a place.
        const now = await page.evaluate(() => scrollY);
        assert.ok(place > 100 && Math.abs(now - place) < 3, `The page stands where it was: ${place} and ${now}`);
        assert.equal(await race(), left);
        assert.deepEqual(await unfolded(), lines);
        assert.equal(await play(), 'Play', 'The night that the visitor stopped does not start again by itself');
        await page.click('[data-llv-view="films"]');
        await page.evaluate(() => document.querySelector('.llv-films a').click());
        await page.waitForURL(/\/oscars\/title\//);
        await page.goBack();
        await stands(3);
        assert.ok(await page.isVisible('.llv-films'));
        // A new load is a new visit.
        await page.reload();
        assert.equal(await race(), 'Best Picture');
        assert.ok(await page.isVisible('.llv-record__races'));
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
