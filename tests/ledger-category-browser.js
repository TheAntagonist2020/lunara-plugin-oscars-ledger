/* The page of one race in a real browser. The pages come from the shipped PHP over
 * data/oscars.csv, the scripts and the stylesheets are the shipped files, and the clock is
 * the test's own. Every check is about what a visitor sees or can do. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { after, before, describe, test } = require('node:test');
const { execFileSync } = require('node:child_process');
// LEDGER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LEDGER_ENGINE || 'chromium'];
const slow = engine.name() === 'webkit'; // 3 times slower, so it gets fewer sizes and more time.
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
const { CAMERA, rules, behind } = require('./tools/behind-camera.cjs');

const root = path.resolve(__dirname, '..');
const site = 'https://example.test';
const SCIENCE = 'scientific-and-technical-award-technical-achievement-award';
const draw = (...what) => JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-category.php'), ...what], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }));
// A person, a film, a song, 20 nominees in one night, 25 of them with 4 winners, an honor, an award for a machine, 7 winners, a race that was given once, and 2 races that open with a poster: short films without a scene, and a director beside the poster of the film.
const pages = draw(['directing', 'best-picture', 'music-original-song', 'music-original-score', 'documentary-feature', 'honorary-award', SCIENCE, 'assistant-director', 'casting', 'short-subject-novelty', 'directing-comedy-picture', 'no-such-race'].join(','));
pages.next = draw('best-picture', 'next')['best-picture']; // The weeks before the night: 10 nominees and no winner.
/** The colors of a picture that is black at the left, and red, green and blue from the top to the bottom at the right. tests/tools/still-colors/mix.py wrote them. */
const CODE = 'KggeuuCfpfafkgcgfgggggggfggggggggggggggggfggg4AfTvgggwLf4A';
const read = file => fs.readFileSync(path.join(root, 'assets', file), 'utf8');
const css = read('css/ledger-live.css') + read('css/ledger-category.css');
const scripts = ['atlas', 'category'].map(name => `<script>${read(`js/ledger-${name}.js`)}</script>`).join('');
const base = 'html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3;text-decoration:none}button,input,select{font:inherit}';
// The theme colours every link gold and gives every span the font of the text, whatever a component says.
const themeLinks = 'body:not(.wp-admin) a:not(.button):not(.lunara-button):not(.aat-btn){color:#e0c481!important}span{font-family:"Tiempos Text",Georgia,"Times New Roman",serif}';
const drawing = (width, height, color = '#29465a') => `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="${width}" height="${height}" fill="${color}"/></svg>`;

let browser;
before(async () => { browser = await engine.launch({ headless: true, ...(process.env.CHROME_PATH && engine.name() === 'chromium' ? { executablePath: process.env.CHROME_PATH } : {}) }); });
after(() => browser.close());

/** How wide a picture is, from its address. */
const width_of = url => Number((url.match(/\/t\/p\/w(\d+)\//) || url.match(/[?&]w=(\d+)/) || url.match(/[?&]resize=(\d+)/) || [])[1]);
const isStill = url => url.includes('image.tmdb.org');

/**
 * Opens a race with the clock stopped. `still` asks for reduced motion: then the stage changes at once and never by itself.
 * `script: false` is the page of a browser that has no script yet, `javaScript: false` of one that never runs one.
 * `camera` is what a phone on its side takes from the left and the right. `color` is the color of all scenes, `paper` the color of all posters and faces. `change` edits the page.
 * A stopped clock also hides how the visitor came to the page, so the test of the way back runs in real time (`stopped: false`).
 */
async function open(slug, { phone = false, width = phone ? 390 : 1280, height = phone ? 664 : 800, dpr = 1, still = true, javaScript = true, script = true, hash = '', broken = () => false, held = false, camera = 0, stopped = true, color = undefined, paper = undefined, change = html => html } = {}) {
    const session = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dpr, reducedMotion: still ? 'reduce' : 'no-preference', javaScriptEnabled: javaScript, ...(phone ? { isMobile: true, hasTouch: true } : {}) });
    const page = await session.newPage();
    page.setDefaultTimeout(slow ? 25000 : 20000);
    const errors = [], loaded = [];
    let gate = null;
    /** From now on no picture arrives, until the test calls what this returns. `held` starts so. */
    const hold = () => { let open; gate = new Promise(resolve => { open = resolve; }); return () => { gate = null; open(); }; };
    const arrive = held && hold();
    page.on('pageerror', error => errors.push(error.message));
    if (javaScript && stopped) {
        await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
        await page.clock.pauseAt(new Date('2026-03-10T12:01:00')); // Without this the time runs on between two steps of a test. A busy machine needs seconds to come here, so the time stops a minute later.
    }
    const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${slug}</title><style>${base}${rules(css, camera)}${themeLinks}</style></head><body><header style="height:66px"></header><main>${change(pages[slug])}</main>${script ? scripts : ''}</body></html>`;
    await page.route('**/*', async route => {
        const url = route.request().url();
        if (route.request().resourceType() === 'image') {
            loaded.push(url);
            await gate;
            if (broken(url)) return route.abort().catch(() => {});
            return route.fulfill({ contentType: 'image/svg+xml', body: isStill(url) ? drawing(1280, 720, color) : drawing(200, 300, paper) }).catch(() => {});
        }
        return route.request().isNavigationRequest() ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: html }) : route.abort();
    });
    await page.goto(`${site}/oscars/category/${slug}/${hash}`, { waitUntil: held ? 'domcontentloaded' : 'load' });
    const year = () => page.locator('.llv-stage__scene > .llv-year .llv-year__digits').textContent();
    /** Waits until a year stands on the stage, complete, and is marked in the row. */
    const stands = index => page.waitForFunction(i => {
        const now = document.querySelector('.llv-stage__scene:not(.is-quick) > .llv-year'), step = document.querySelectorAll('[data-llv-go]')[i];
        return now && Number(now.dataset.llvYear) === i && step.getAttribute('aria-current') === 'true';
    }, index);
    return {
        page, errors, loaded, year, stands,
        years: await page.locator('[data-llv-go]').count(),
        winner: () => page.locator('.llv-stage__scene > .llv-year .llv-year__winner').first().innerText(),
        /** The film whose scene is on the screen, "soft" while the scene is out of focus, or "poster" in a year without a scene. */
        scene: () => page.evaluate(() => { const shown = document.querySelector('.llv-stage__screen:not(.is-dark) > :last-child'); return !shown ? '' : shown.matches('canvas') ? 'soft' : shown.matches('.llv-stage__poster') ? 'poster' : (shown.currentSrc || shown.src).replace(/^.*\/|\.jpg.*$/g, ''); }),
        /** What belongs there: the scene of this year, or its poster. tests/ledger-category-runtime.php says that it is the right scene. */
        due: () => page.evaluate(() => {
            const { stills } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent), { llvStill, llvPoster } = document.querySelector('.llv-stage__scene > .llv-year').dataset;
            return llvStill ? stills[llvStill].replace(/^.*\/|\.jpg.*$/g, '') : llvPoster ? 'poster' : '';
        }),
        /** What stands there until the scene has arrived: its colors, or nothing for a scene that is newer than data/still-colors.php. */
        first: () => page.evaluate(() => { const { colors } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent); return colors[document.querySelector('.llv-stage__scene > .llv-year').dataset.llvStill] ? 'soft' : ''; }),
        go: async index => { await page.locator('[data-llv-go]').nth(index).evaluate(step => step.click()); await stands(index); },
        play: () => page.innerText('[data-llv-play]'),
        pass: ms => page.clock.runFor(ms),
        rest: () => page.evaluate(() => document.getAnimations().forEach(animation => animation.finish())),
        hold, arrive,
        done: async () => { assert.deepEqual(errors, []); await session.close(); }
    };
}

/** Asks the page again and again until its answer is right. */
const expectSoon = async (ask, right) => { let answer; for (let i = 0; i < (slow ? 200 : 80); i++) { answer = await ask(); if (right(answer)) return; await new Promise(resolve => setTimeout(resolve, 50)); } assert.fail(`Still ${JSON.stringify(answer)}`); };
const playing = page => page.waitForFunction(() => document.querySelector('.llv-stage__scene').classList.contains('is-playing'));
/** Waits until the page can say that a part of it is on the screen, or that it is not. */
const watched = (page, is) => page.evaluate(is => new Promise(resolve => { const io = new IntersectionObserver(([entry]) => { if (entry.isIntersecting === is) { io.disconnect(); resolve(); } }, { threshold: is ? .6 : 0 }); io.observe(document.querySelector('[data-llv-scene]')); }), is);

/** What stands on the stage: the pictures that can be seen, and what is wrong with their places. */
const stage = page => page.evaluate(() => {
    const seen = node => node.getClientRects().length > 0 && getComputedStyle(node).visibility !== 'hidden';
    const cross = (a, b) => a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1;
    const year = document.querySelector('.llv-stage__scene > .llv-year'), way = document.querySelector('.llv-stage__way'), wide = document.documentElement.clientWidth;
    const wrong = [], cards = innerWidth < 560 || (innerWidth < 1025 && innerHeight > innerWidth); // There the other nominees stand behind each other like cards.
    const tiles = Array.from(year.querySelectorAll('.llv-year__tile')).filter(tile => tile.querySelector('.llv-year__picture') && seen(tile.querySelector('.llv-year__picture'))).map(tile => {
        const box = tile.querySelector('.llv-year__picture').getBoundingClientRect();
        return { tile, name: (tile.querySelector('.llv-year__name') || {}).textContent || 'the winner', front: Boolean(tile.closest('.llv-year__front')), left: box.left, right: box.right, top: box.top, bottom: box.bottom };
    });
    tiles.forEach((tile, i) => {
        if (tile.right - tile.left < 36) wrong.push(`${tile.name} is ${Math.round(tile.right - tile.left)}px wide`);
        if (tile.left < -1 || tile.right > wide + 1) wrong.push(`${tile.name} leaves the screen`);
        tiles.slice(i + 1).forEach(other => { if (cross(tile, other) && (!cards || tile.front || other.front || year.matches('.is-open'))) wrong.push(`${tile.name} covers ${other.name}`); });
    });
    // The lines of text meet neither each other nor a picture, and they end above the row of winners.
    const lines = node => {
        const range = document.createRange(), box = node.getBoundingClientRect(), cut = getComputedStyle(node).overflowY === 'hidden';
        const free = parseFloat(getComputedStyle(node).fontSize) * .16; // Above and below the letters a line is empty.
        range.selectNodeContents(node);
        return Array.from(range.getClientRects()).filter(line => line.width > 1 && !(cut && line.top > box.bottom - 4)).map(line => ({ node, text: node.textContent.slice(0, 40), left: line.left, right: line.right, top: line.top + free, bottom: line.bottom - free }));
    };
    const texts = [...document.querySelectorAll('.llv-stage__head > :is(h1, p)'), ...year.querySelectorAll('.llv-year__digits, .llv-year__night, p')].filter(seen).flatMap(lines);
    const floor = way ? way.getBoundingClientRect().top : Infinity;
    texts.forEach((line, i) => {
        if (line.left < -1 || line.right > wide + 1) wrong.push(`"${line.text}" leaves the screen: ${Math.round(line.left)} to ${Math.round(line.right)}`);
        if (line.bottom > floor + 6) wrong.push(`"${line.text}" ends ${Math.round(line.bottom - floor)}px below the row of winners`);
        texts.slice(i + 1).filter(other => other.node !== line.node && cross(line, other)).forEach(other => wrong.push(`"${line.text}" runs into "${other.text}"`));
        tiles.filter(tile => !tile.tile.contains(line.node) && cross(line, tile)).forEach(tile => wrong.push(`"${line.text}" lies on the picture of ${tile.name}`));
    });
    // A poster beside a face: whole, and nothing lies on it.
    const poster = document.querySelector('.llv-stage__poster:last-child > .llv-stage__whole');
    if (poster && !year.matches('.is-open')) {
        const box = poster.getBoundingClientRect(), frame = document.querySelector('.llv-stage__screen').getBoundingClientRect();
        if (box.left < frame.left - 1 || box.right > frame.right + 1 || box.top < frame.top - 1 || box.bottom > Math.min(frame.bottom, floor) + 1) wrong.push(`the poster is cut: ${[box.left - frame.left, frame.right - box.right, box.top - frame.top, Math.min(frame.bottom, floor) - box.bottom].map(Math.round)}`);
        if (Math.abs(box.width / box.height - 2 / 3) > .01) wrong.push(`the poster has another shape: ${box.width} x ${box.height}`);
        texts.filter(line => cross(line, box)).forEach(line => wrong.push(`"${line.text}" lies on the poster`));
        tiles.filter(tile => cross(tile, box)).forEach(tile => wrong.push(`${tile.name} stands on the poster`));
    }
    return { wrong: Array.from(new Set(wrong)), tiles: tiles.map(tile => ({ name: tile.name, front: tile.front, width: tile.right - tile.left, left: tile.left, top: tile.top })), row: Math.round(floor + scrollY) };
});
/** The light of a part of the screen, from 0 to 1, as rows of pixels. */
async function light(page, clip) {
    const shot = (await page.screenshot({ clip })).toString('base64');
    return page.evaluate(async shot => {
        const image = new Image(), canvas = document.createElement('canvas'), one = c => (c /= 255) <= .03928 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4;
        image.src = `data:image/png;base64,${shot}`;
        await image.decode();
        canvas.width = image.width;
        canvas.height = image.height;
        const pen = canvas.getContext('2d');
        pen.drawImage(image, 0, 0);
        const { data } = pen.getImageData(0, 0, image.width, image.height);
        return Array.from({ length: image.height }, (_, y) => Array.from({ length: image.width }, (_, x) => { const at = (y * image.width + x) * 4; return .2126 * one(data[at]) + .7152 * one(data[at + 1]) + .0722 * one(data[at + 2]); }));
    }, shot);
}
/** On a phone the row of winners stands over the lower end of the stage until the page comes to its place. */
const below = page => page.evaluate(() => document.querySelector('.llv-stage').scrollIntoView({ block: 'end', behavior: 'instant' }));

describe('page of a race', { concurrency: 4 }, () => {
    test('the first screen shows the newest winner in a scene of the film, and every way to go on', async () => {
        const { page, year, winner, years, scene, due, loaded, done } = await open('directing');
        assert.equal(await year(), '2025');
        assert.equal(await winner(), 'Paul Thomas Anderson');
        assert.equal(await scene(), await due(), 'The scene of One Battle after Another that stands for its director');
        assert.ok(years > 96);
        assert.equal(await page.locator('[data-llv-go][aria-current]').getAttribute('title'), '2025: Paul Thomas Anderson, One Battle after Another');
        // Only this year loads in full. The next years wait, and of the rest of the page the browser fetches small pictures that are near the screen.
        const large = loaded.filter(url => width_of(url) > (isStill(url) ? 780 : 240));
        assert.ok(large.length > 0 && large.length <= 6, `${large.length} large pictures load at the start: ${large.join(' ')}`);
        await done();
    });

    test('the scene, the winner and the row of all winners stand on the first screen', async () => {
        for (const slug of ['directing', 'best-picture', 'music-original-song']) {
            for (const [width, height] of slow ? [[390, 664], [1280, 680], [1440, 900]] : [[390, 664], [393, 659], [430, 739], [1280, 680], [1366, 650], [1440, 900], [1920, 940], [2560, 1270]]) {
                const { page, done } = await open(slug, { phone: width < 760, width, height });
                const ends = await page.evaluate(() => ({ winner: document.querySelector('.llv-stage__scene .llv-year__winner').getBoundingClientRect().bottom, faces: document.querySelector('.llv-reel__link .llv-plate').getBoundingClientRect().bottom, scene: document.querySelector('.llv-stage__screen').getBoundingClientRect().top, wide: document.documentElement.scrollWidth - document.documentElement.clientWidth }));
                assert.ok(ends.winner <= height && ends.faces <= height + 1 && ends.scene < height / 3 && ends.wide <= 0, `${slug}, ${width}x${height}: ${JSON.stringify(ends)}`);
                await done();
            }
        }
    });

    test('the first scene loads in the size in which it is painted', async () => {
        for (const [width, height, dpr] of [[390, 664, 3], [667, 331, 2], [874, 330, 3], [820, 1100, 2], [1280, 800, 1], [1920, 940, 1], [2560, 1270, 1.5]]) {
            const { page, loaded, done } = await open('directing', { phone: width < 760 || height < 520, width, height, dpr });
            const need = await page.evaluate(() => { const box = document.querySelector('.llv-stage__screen').getBoundingClientRect(); return Math.max(box.width, box.height * 16 / 9); }) * Math.min(dpr, 2);
            const first = width_of(loaded.find(isStill));
            const sizes = [780, 1280, 1920, 2560], right = sizes.find(size => size >= need * .94) || 2560;
            assert.equal(first, right, `${width}x${height}, ${dpr} pixels for each point: the scene is painted ${Math.round(need)} pixels wide`);
            await done();
        }
    });

    test('a stage that is narrower than the scene shows its main point, also while it is out of focus', async () => {
        const { page, go, pass, hold, done } = await open('directing', { width: 1440, height: 900 });
        const held = () => page.evaluate(() => {
            const { places } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent), film = document.querySelector('.llv-stage__scene > .llv-year').dataset.llvStill;
            return [getComputedStyle(document.querySelector('.llv-stage__screen > :last-child')).objectPosition, `${film in places ? places[film] : 50}% 32%`];
        });
        const sides = await page.evaluate(() => {
            const { places } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent);
            return Array.from(document.querySelectorAll('[data-llv-year]')).filter(year => year.dataset.llvStill in places).map(year => [Number(year.dataset.llvYear), places[year.dataset.llvStill]]);
        });
        const left = sides.find(([, place]) => place < 30), right = sides.find(([, place]) => place > 60), middle = [...Array(40).keys()].find(index => !sides.some(([at]) => at === index));
        for (const index of [left[0], right[0], middle]) {
            await go(index);
            const [is, should] = await held();
            assert.equal(is, should);
        }
        const arrive = hold(), later = sides.find(([index]) => index > Math.max(left[0], right[0], middle) + 4)[0];
        await page.locator('[data-llv-go]').nth(later).evaluate(step => step.click());
        await pass(450); // The stage does not wait longer.
        await page.waitForSelector('.llv-stage__screen > canvas');
        const [is, should] = await held();
        assert.equal(is, should);
        arrive();
        await done();
    });

    test('small pictures load in the size in which they are painted', async () => {
        for (const [width, height, dpr] of [[390, 664, 3], [844, 390, 3], [820, 1100, 2], [1440, 900, 1], [1440, 900, 2], [3840, 1990, 1]]) {
            const { page, done } = await open('directing', { phone: dpr === 3, width, height, dpr });
            // Safari loads a small picture only when its place is near, so the test goes from decade to decade.
            for (const decade of await page.locator('.llv-decade').elementHandles()) {
                await decade.evaluate(node => node.scrollIntoView({ block: 'center', behavior: 'instant' }));
                await page.waitForFunction(node => Array.from(node.querySelectorAll('.llv-scene__img')).every(img => img.naturalWidth), decade);
            }
            // A picture fills its frame, so of a wide scene in an upright frame only the middle can be seen.
            const seen = await page.evaluate(() => ['.llv-stage__scene .llv-year__others', '.llv-reel__link', '.llv-light', '.llv-decade .llv-scene', '.llv-onward__link'].flatMap(place => Array.from(document.querySelectorAll(`${place} img`)).filter(img => img.naturalWidth).map(img => {
                const box = img.getBoundingClientRect();
                return { place, url: img.currentSrc, wide: Math.max(box.width, box.height * img.naturalWidth / img.naturalHeight), all: img.srcset };
            })));
            assert.ok(seen.length > 40);
            for (const { place, url, wide, all } of seen) {
                const need = wide * Math.min(dpr, 2), file = width_of(url), files = all ? Array.from(all.matchAll(/ (\d+)w/g), ([, size]) => Number(size)) : [file];
                const what = `${width}x${height}, ${dpr} pixels for each point, ${place}: ${Math.round(wide)} points wide, and the file has ${file} pixels`;
                assert.ok(file >= need * .85 || file === Math.max(...files), what);
                assert.ok(file <= need * 1.8 || file === Math.min(...files), what);
            }
            await done();
        }
    });

    test('an arrow, a small picture and the arrow keys change the year', async () => {
        const { page, year, years, go, stands, done } = await open('directing');
        const names = await page.locator('[data-llv-go] .llv-sr').allTextContents();
        await page.click('[data-llv-turn="1"]');
        await stands(1);
        assert.equal(await page.textContent('[data-llv-spoken]'), names[1], 'A screen reader hears the year and who won it');
        assert.ok(names[1].startsWith(`${await year()}: `));
        await page.click('[data-llv-turn="-1"]');
        await page.click('[data-llv-turn="-1"]');
        await stands(years - 1);
        assert.equal(await year(), '1928/29', 'From the newest year the way back leads to the first one');
        await go(9);
        await page.locator('[data-llv-go]').nth(9).focus();
        await page.keyboard.press('ArrowRight');
        await stands(10);
        assert.equal(await page.evaluate(() => document.activeElement.dataset.llvGo), '10', 'The focus goes with the year');
        // On the stage the keys work again and again.
        await page.locator('.llv-stage__scene .llv-year__number a').focus();
        for (const index of [9, 8]) {
            await page.keyboard.press('ArrowLeft');
            await stands(index);
            assert.ok(await page.evaluate(() => document.activeElement.matches('.llv-stage__scene > .llv-year .llv-year__number a')), 'The focus stays on the stage');
        }
        assert.equal(await page.locator('[data-llv-go][tabindex="0"]').count(), 1, 'The Tab key stops once in the row');
        await done();
    });

    test('side by side nothing tells who won: all nominees have a name below the picture, or none of them has', async () => {
        for (const [slug, index, called] of [['directing', 21, 'Clint EastwoodMillion Dollar Baby'], ['directing', 18, 'Joel Coen and Ethan CoenNo Country for Old Men'], ['music-original-song', 13, null]]) {
            for (const size of [{ phone: true }, {}]) {
                const { page, go, pass, rest, done } = await open(slug, { ...size, still: false });
                await go(index);
                await rest();
                assert.deepEqual((await stage(page)).wrong, []);
                const names = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year .llv-year__tile')).filter(tile => tile.getClientRects().length).map(tile => {
                    const name = Array.from(tile.querySelectorAll('.llv-year__name')).find(line => line.getClientRects().length);
                    return name ? getComputedStyle(name.querySelector('a') || name).color : 'no name';
                }));
                assert.equal(new Set(names).size, 1, `${slug}: ${names}`);
                if (!size.phone) assert.notEqual(names[0], 'no name', 'A computer has room for the names');
                const words = () => page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year .is-won :is(.llv-year__name, .llv-year__film)')).map(line => line.textContent).join(''));
                if (called && !size.phone) assert.equal(await words(), called);
                await pass(1200);
                await rest();
                assert.equal(await words(), '', 'The winner has one name again');
                await done();
            }
        }
    });

    test('a year that the visitor asked for shows its nominees side by side, and then its winner', async () => {
        const { page, go, scene, due, pass, rest, done } = await open('directing', { still: false });
        await go(12);
        assert.equal(await page.locator('.llv-stage__scene > .llv-year.is-open').count(), 1);
        await rest();
        const before = await stage(page);
        assert.deepEqual(before.wrong, []);
        assert.ok(before.tiles.length === 5 && Math.max(...before.tiles.map(tile => tile.width)) - Math.min(...before.tiles.map(tile => tile.width)) < 1, 'Nobody is larger before the winner is known');
        assert.equal(await scene(), '', 'The light is out');
        await pass(1200);
        await rest();
        const { tiles, wrong } = await stage(page);
        assert.deepEqual(wrong, []);
        assert.ok(tiles.filter(tile => tile.front).length === 1 && tiles.every(tile => tile.front || tile.width < tiles.find(one => one.front).width / 1.5), 'The winner is the largest');
        await page.waitForFunction(() => document.querySelector('.llv-stage__screen > img'));
        assert.equal(await scene(), await due(), 'The light goes on in the scene of the film');
        await done();
    });

    test('the years follow a finger on the row of winners', async () => {
        const { page, year, years, scene, first, stands, pass, done } = await open('directing', { phone: true, still: false });
        const push = share => page.evaluate(share => {
            const row = document.querySelector('.llv-reel');
            row.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, isPrimary: true, pointerId: 5, pointerType: 'touch' }));
            row.scrollLeft = (row.scrollWidth - row.clientWidth) * share;
        }, share);
        const at = index => page.waitForFunction(index => Number(document.querySelector('.llv-stage__scene > .llv-year').dataset.llvYear) === index, index);
        const top = () => page.evaluate(() => document.querySelector('.llv-stage__way').getBoundingClientRect().top);
        const place = await top();
        for (const share of [.25, .5, .75]) {
            const index = Math.round(share * (years - 1));
            await push(share);
            await at(index);
            assert.equal(await page.locator('.llv-stage__scene.is-quick').count(), 1);
            assert.equal(await scene(), await first(), 'No scene of another year stays');
            assert.ok(Math.abs(await top() - place) < 1, 'The row does not move away from the finger');
        }
        await push(1);
        await at(years - 1);
        assert.equal(await year(), '1928/29', 'The right end of the row is the first year');
        assert.equal(await page.locator('.llv-stage__scene .llv-year__others img[src]').count(), 0, 'The other nominees wait until the finger rests');
        await pass(200);
        await stands(years - 1);
        await page.waitForFunction(() => document.querySelectorAll('.llv-stage__scene .llv-year__others img[src]').length > 2);
        assert.ok(page.url().endsWith('#1928'), 'The address names the year');
        await push(0);
        await at(0);
        await pass(200);
        await stands(0);
        await done();
    });

    test('while pictures are on their way no frame is empty, and no scene of another film stays beside a name', async () => {
        const film = pages.directing.match(/data-llv-year="22" data-llv-still="([^"]+)"/)[1]; // This scene is newer than data/still-colors.php.
        const { page, years, scene, first, due, stands, pass, hold, loaded, done } = await open('directing', { phone: true, still: false, change: html => html.replace(new RegExp(`"${film}":"[\\w-]{58}",`), '') });
        await page.evaluate(() => Promise.all(Array.from(document.querySelectorAll('.llv-reel img'), img => { img.loading = 'eager'; return img.decode(); })));
        // A finger touches the row before it moves it. Without the touch, the page can take the first push for its own movement.
        const push = to => page.evaluate(to => {
            const row = document.querySelector('.llv-reel');
            row.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, isPrimary: true, pointerId: 5, pointerType: 'touch' }));
            row.scrollLeft = (row.scrollWidth - row.clientWidth) * to;
        }, to / (years - 1));
        const at = index => page.waitForFunction(index => Number(document.querySelector('.llv-stage__scene > .llv-year').dataset.llvYear) === index, index);
        const empty = () => page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year .llv-year__picture .llv-plate')).filter(plate => { const style = getComputedStyle(plate); return !plate.querySelector('img').naturalWidth && style.visibility !== 'hidden' && style.backgroundImage === 'none' && style.opacity > .02; }).length);
        const standing = await page.evaluateHandle(() => document.querySelector('.llv-stage__scene > .llv-year'));

        await push(.3);
        await page.waitForFunction(() => document.querySelector('.llv-reel').scrollLeft > 0);
        await pass(200);
        assert.ok(await standing.evaluate(year => year.isConnected), 'The year stays as it is until the finger comes to another one');

        const mixed = await page.evaluate(() => { const { colors } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent); return Array.from(document.querySelectorAll('.llv-decade__record > .llv-year'), year => year.dataset.llvStill ? year.dataset.llvStill in colors : null); });
        const arrive = hold(), before = loaded.length, shown = [], last = mixed.indexOf(true, 38);
        for (const index of [mixed.indexOf(true, 8), mixed.indexOf(false, 22), last]) {
            await push(index);
            await at(index);
            assert.ok(await page.evaluate(() => getComputedStyle(document.querySelector('.llv-stage__scene .is-won .llv-plate')).backgroundImage.includes(document.querySelector('[data-llv-go][aria-current] img').currentSrc)), 'The winner is there at once, from the row');
            shown.push(await scene());
            assert.equal(shown.at(-1), await first());
            assert.equal(await empty(), 0);
        }
        assert.deepEqual(shown, ['soft', '', 'soft'], 'A scene out of focus is there at once, and a scene without colors leaves the stage dark');
        assert.deepEqual(loaded.slice(before).filter(isStill), [], 'No scene loads for a year that the finger only passes');
        await pass(200);
        arrive();
        await stands(last);
        await page.waitForFunction(() => document.querySelector('.llv-stage__screen > img'));
        assert.equal(await scene(), await due(), 'The scene becomes sharp when the finger rests');

        const again = hold();
        await page.locator('[data-llv-go]').nth(mixed.indexOf(true, 12)).evaluate(step => step.click());
        await pass(450); // The stage does not wait longer.
        await page.waitForSelector('.llv-stage__scene > .llv-year.is-open');
        assert.equal(await empty(), 0);
        await pass(1100);
        await page.waitForSelector('.llv-stage__scene > .llv-year:not(.is-open)');
        assert.equal(await scene(), 'soft', 'The light goes on although the scene is still on its way');
        again();
        await page.waitForFunction(() => !document.querySelector('.llv-stage__scene .llv-plate.is-coming') && document.querySelector('.llv-stage__screen > img'));
        assert.equal(await scene(), await due());
        await done();
    });

    test('a scene that has loaded and needs long to stand there leaves no scene of another film beside a name', async () => {
        const { page, scene, due, stands, pass, done } = await open('directing');
        await page.waitForFunction(() => document.querySelector('.llv-stage__screen > img'));
        const before = await scene();
        await page.evaluate(() => {
            const decode = HTMLImageElement.prototype.decode, free = new Promise(resolve => { window.free = resolve; });
            HTMLImageElement.prototype.decode = function () { return free.then(() => decode.call(this)); };
            document.querySelectorAll('[data-llv-go]')[3].click();
        });
        await pass(450); // The stage does not wait longer for the pictures of a year.
        await stands(3);
        await page.waitForFunction(() => Array.from(document.images).every(img => img.loading === 'lazy' || img.complete));
        await pass(130);
        assert.equal(await scene(), 'soft', `${before} is gone`);
        await page.evaluate(() => window.free());
        await page.waitForFunction(() => document.querySelector('.llv-stage__screen > img'));
        assert.equal(await scene(), await due());
        await done();
    });

    test('a soft scene has the light and the colors of the scene itself', async () => {
        const { page, done } = await open('best-picture');
        // A picture with known colors: dark at the left, and red, green and blue from the top to the bottom at the right.
        const far = await page.evaluate(async code => {
            const wanted = [[.12, .5, [0, 0, 0]], [.75, .12, [255, 0, 0]], [.75, .5, [0, 255, 0]], [.75, .88, [0, 0, 255]]];
            const canvas = LunaraLedgerAtlas.addresses({ colors: { tt1: code } }).soft('tt1'), pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
            return wanted.map(([x, y, color]) => { const at = (Math.floor(y * canvas.height) * canvas.width + Math.floor(x * canvas.width)) * 4; return Math.max(...color.map((value, i) => Math.abs(value - pixels[at + i]))); });
        }, CODE);
        assert.ok(far.every(value => value < 90), far.join(' '));
        // The first scene stands in the page itself, so a visitor sees it before a file or a script has arrived.
        const apart = await page.evaluate(async () => {
            const still = document.querySelector('.llv-stage__still'), first = new Image(), canvas = document.createElement('canvas');
            first.src = getComputedStyle(still).backgroundImage.slice(5, -2);
            await first.decode();
            const soft = LunaraLedgerAtlas.addresses(JSON.parse(document.querySelector('[data-llv-pictures]').textContent)).soft(document.querySelector('.llv-year').dataset.llvStill);
            const points = [[.1, .1], [.5, .2], [.9, .1], [.2, .5], [.5, .5], [.8, .5], [.1, .9], [.5, .9], [.9, .9]];
            const read = (picture, wide, high) => { canvas.width = wide; canvas.height = high; const brush = canvas.getContext('2d'); brush.drawImage(picture, 0, 0); return points.map(([x, y]) => Array.from(brush.getImageData(Math.floor(x * wide), Math.floor(y * high), 1, 1).data)); };
            const one = read(first, first.naturalWidth, first.naturalHeight), two = read(soft, soft.width, soft.height);
            return Math.max(...one.flatMap((color, i) => color.map((value, j) => Math.abs(value - two[i][j]))));
        });
        assert.ok(apart < 40, `The page and the script draw the same colors: ${apart}`);
        await done();
    });

    test('the faces of the row are there before the finger comes to them', async () => {
        const { page, done } = await open('directing', { phone: true, still: false });
        /** How many pixels of the row have their faces, from the left end on. */
        const ready = () => page.evaluate(() => { const row = document.querySelector('.llv-reel'), missing = Array.from(row.querySelectorAll('img')).find(img => !img.naturalWidth); return missing ? missing.getBoundingClientRect().left + row.scrollLeft : row.scrollWidth; });
        const wide = await page.evaluate(() => document.querySelector('.llv-reel').clientWidth);
        await page.waitForFunction(() => document.readyState === 'complete');
        await expectSoon(ready, pixels => pixels >= wide + 500);
        assert.ok(await ready() < wide + 2000, 'The first look does not load them all');
        await page.evaluate(() => document.querySelector('.llv-reel').dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, isPrimary: true, pointerId: 5, pointerType: 'touch' })));
        await expectSoon(ready, pixels => pixels >= wide + 2300);
        await done();
    });

    test('the wall shows the colors of a scene until the scene is there', async () => {
        const { page, arrive, done } = await open('music-original-song', { held: true }); // Many of these films have no scene that somebody chose.
        await page.evaluate(() => document.querySelector('.llv-decade').scrollIntoView({ block: 'start', behavior: 'instant' }));
        const tiles = () => page.evaluate(() => {
            const { colors } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent), years = document.querySelectorAll('.llv-decade__record > .llv-year');
            return Array.from(document.querySelectorAll('.llv-decade [data-llv-scene]')).slice(0, 30).map(link => ({ has: Boolean(colors[years[Number(link.dataset.llvScene)].dataset.llvStill]), tinted: getComputedStyle(link.querySelector('img') || link).backgroundImage.startsWith('url("data:image/png'), there: Boolean((link.querySelector('img') || {}).naturalWidth) }));
        });
        await expectSoon(tiles, all => all.filter(tile => tile.tinted).length > 9);
        const waiting = await tiles();
        assert.ok(waiting.every(tile => !tile.there) && waiting.some(tile => !tile.has));
        assert.deepEqual(waiting.map(tile => tile.tinted), waiting.map(tile => tile.has), 'Each scene has its own colors, or none');
        // In a light the words stand below the scene, and not on its colors.
        await page.locator('[data-llv-light]').first().evaluate(button => button.click());
        assert.deepEqual(await page.evaluate(() => Array.from(new Set(Array.from(document.querySelectorAll('.llv-lit .llv-scene__words')).slice(0, 12).flatMap(words => { const grounds = []; for (let node = words; !node.matches('.llv-lit'); node = node.parentElement) grounds.push(getComputedStyle(node).backgroundImage); return grounds; })))), ['none']);
        arrive();
        await expectSoon(tiles, all => all.filter(tile => tile.there).length > 9);
        await done();
    });

    test('a year that the visitor picks while the row still comes to rest lights up like every other year', async () => {
        const { page, go, scene, due, pass, rest, done } = await open('directing', { still: false });
        await page.evaluate(() => { const row = document.querySelector('.llv-reel'); row.scrollLeft = (row.scrollWidth - row.clientWidth) * .4; });
        await page.waitForFunction(() => document.querySelector('.llv-stage__scene.is-quick'));
        await go(12);
        await pass(300);
        assert.equal(await page.locator('.llv-stage__scene > .llv-year.is-open').count(), 1, 'Its nominees stand side by side');
        await pass(1000);
        await rest();
        await page.waitForFunction(() => document.querySelector('.llv-stage__screen > img'));
        assert.equal(await scene(), await due(), 'The light goes on in the scene of the film');
        await done();
    });

    test('a mouse takes hold of the row, and letting it go is no click', async () => {
        const { page, years, stands, pass, done } = await open('directing', { width: 1280 });
        const row = await page.locator('.llv-reel').boundingBox();
        await page.evaluate(() => { const row = document.querySelector('.llv-reel'); row.addEventListener('scroll', () => { row.dataset.heard = row.scrollLeft; }); });
        await page.mouse.move(row.x + row.width - 80, row.y + 60);
        await page.mouse.down();
        await page.mouse.move(row.x + 120, row.y + 64, { steps: 6 });
        const index = await page.evaluate(last => { const row = document.querySelector('.llv-reel'); return Math.round(row.scrollLeft / (row.scrollWidth - row.clientWidth) * last); }, years - 1);
        assert.ok(index > 5, `The row moved to year ${index}`);
        await page.mouse.up();
        await page.waitForFunction(() => { const row = document.querySelector('.llv-reel'); return Number(row.dataset.heard) === row.scrollLeft; }); // The page heard of it. Only then its time goes on.
        await pass(200);
        await stands(index);
        await done();
        // All 5 years of this race fit into the row: the mouse means the one below it.
        const short = await open('assistant-director', { width: 1280 });
        const steps = await short.page.locator('[data-llv-go]').evaluateAll(all => all.map(step => { const box = step.getBoundingClientRect(); return { x: box.left + box.width / 2, y: box.top + 30 }; }));
        await short.page.mouse.move(steps[0].x, steps[0].y);
        await short.page.mouse.down();
        await short.page.mouse.move(steps[3].x, steps[3].y, { steps: 5 });
        await short.page.mouse.up();
        await short.pass(200);
        await short.stands(3);
        await short.done();
    });

    test('a finger that goes sideways turns to the next year, and the page still scrolls up and down', async () => {
        const { page, stands, done } = await open('directing', { phone: true });
        const marked = index => page.locator('[data-llv-go]').nth(index).getAttribute('aria-current');
        const swipe = (dx, dy, fingers = 1) => page.evaluate(([dx, dy, fingers]) => {
            const target = document.querySelector('.llv-stage__open');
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
        const action = await page.evaluate(() => getComputedStyle(document.querySelector('.llv-stage__frame')).touchAction);
        assert.ok(['pan-y pinch-zoom', 'manipulation', 'auto'].includes(action), `The stage must leave up, down and the zoom to the page: ${action}`);
        await done();
    });

    test('by itself the stage goes 7 years back, and then it rests', async () => {
        const { page, year, play, pass, rest, stands, done } = await open('directing', { still: false });
        await playing(page);
        assert.equal(await play(), 'Pause');
        await pass(4100);
        assert.equal(await year(), '2025', 'The newest winner has its time');
        for (let index = 1; index <= 7; index++) {
            for (let turn = 0; turn < 40 && !(await page.locator('[data-llv-go]').nth(index).getAttribute('aria-current')); turn++) { await page.waitForTimeout(5); await pass(150); }
            await stands(index);
            assert.equal(await page.locator('.llv-stage__scene > .llv-year.is-open').count(), 0, 'The winner stands at once');
            assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year img')).filter(img => !img.complete || !img.naturalWidth).length), 0, `The pictures of year ${index} are there when it begins`);
            await rest();
        }
        await pass(4000);
        assert.equal(await play(), 'Play');
        await pass(30000);
        assert.equal(await year(), '2018', 'It does not go on by itself');
        await page.click('[data-llv-play]');
        for (let turn = 0; turn < 40 && await year() === '2018'; turn++) { await page.waitForTimeout(5); await pass(150); }
        assert.equal(await year(), '2017', 'Play goes on from there');
        await done();
    });

    test('a year comes in from the side, and the page never gets wider for it', async () => {
        const { page, done } = await open('best-picture', { phone: true, width: 402, height: 714, still: false, stopped: false });
        await page.waitForSelector('.llv-stage__scene.is-playing');
        await page.evaluate(() => {
            window.widest = 0;
            const look = () => { window.widest = Math.max(window.widest, innerWidth, document.documentElement.scrollWidth); requestAnimationFrame(look); };
            look();
            const button = document.querySelector('[data-llv-play]');
            button.click(); // It stops,
            button.click(); // and goes on with the next year at once.
        });
        await page.waitForSelector('.llv-stage__scene.is-moving');
        await page.waitForTimeout(1200); // Until the pictures stand at their places.
        assert.equal(await page.evaluate(() => window.widest), 402);
        await done();
    });

    test('Play goes to the first year, and then it offers to begin again', async () => {
        const { page, year, years, play, go, pass, done } = await open('assistant-director', { still: false });
        await go(years - 2);
        await pass(1200);
        await page.click('[data-llv-play]');
        for (let turn = 0; turn < 60 && await play() !== 'Play again'; turn++) { await page.waitForTimeout(5); await pass(200); }
        assert.equal(await year(), '1932/33');
        await page.click('[data-llv-play]');
        for (let turn = 0; turn < 40 && await year() !== '1937'; turn++) { await page.waitForTimeout(5); await pass(150); }
        assert.equal(await year(), '1937', 'It begins again with the newest year');
        await done();
    });

    test('a touch stops it, and a name is a link only while the stage rests', async () => {
        const { page, year, play, pass, done } = await open('directing', { still: false, phone: true });
        await playing(page);
        assert.equal(await page.locator('.llv-stage__scene a[href]').count(), 0);
        const address = page.url();
        await page.locator('.llv-stage__scene .llv-year__winner').click();
        assert.equal(await play(), 'Play');
        assert.equal(page.url().split('#')[0], address, 'The tap that stops it does not open a page');
        assert.ok(await page.locator('.llv-stage__scene a[href]').count() > 5);
        const now = await year();
        await pass(20000);
        assert.equal(await year(), now);
        assert.match(await page.locator('.llv-stage__scene .llv-year__winner a').getAttribute('href'), /\/oscars\/name\/nm\d+\/$/);
        await done();
    });

    test('it waits while the stage is out of view, and while the next pictures are on their way', async () => {
        const { page, year, play, pass, hold, done } = await open('directing', { still: false });
        await playing(page);
        await page.evaluate(() => scrollTo(0, document.documentElement.scrollHeight));
        await watched(page, false);
        await pass(20000);
        assert.equal(await year(), '2025');
        await page.evaluate(() => scrollTo(0, 0));
        await watched(page, true);
        for (let turn = 0; turn < 40 && await year() === '2025'; turn++) { await page.waitForTimeout(5); await pass(300); }
        const now = await year();
        assert.notEqual(now, '2025');
        const release = hold();
        for (let turn = 0; turn < 12; turn++) await pass(2500);
        assert.ok(await year() === now || await page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year img')).every(img => img.complete)), 'No year begins without its pictures');
        const waits = await year();
        for (let turn = 0; turn < 6; turn++) await pass(2500);
        assert.equal(await year(), waits, 'The winner stays');
        assert.equal(await play(), 'Pause');
        release();
        for (let turn = 0; turn < 40 && await year() === waits; turn++) { await page.waitForTimeout(25); await pass(450); }
        assert.notEqual(await year(), waits, 'It goes on when they are there');
        await done();
    });

    test('with reduced motion nothing starts by itself, and nothing flies', async () => {
        const { page, year, go, pass, done } = await open('directing');
        await pass(20000);
        assert.equal(await year(), '2025');
        const moves = () => page.evaluate(() => document.querySelector('.llv-category').getAnimations({ subtree: true }).filter(move => !move.transitionProperty).length);
        await go(5);
        assert.equal(await moves(), 0);
        assert.equal(await page.locator('.llv-stage__scene > .llv-year.is-open').count(), 0, 'The winner stands at once');
        await page.locator('[data-llv-light]').nth(2).click();
        await page.locator('.llv-lit a').first().click();
        await page.waitForSelector('dialog[open]');
        assert.equal(await moves(), 0);
        await done();
    });

    const sizes = { 'a small phone': { phone: true, width: 320, height: 568 }, 'a phone': { phone: true }, 'a phone on its side': { phone: true, width: 844, height: 390 }, 'a tablet': { width: 820, height: 1100 }, 'a computer': {}, 'a 4K screen': { width: 3840, height: 1990 } };
    for (const [name, size] of Object.entries(sizes).filter(([name]) => !slow || ['a phone', 'a phone on its side', 'a computer'].includes(name))) {
        test(`the fullest years fit on ${name}`, async () => {
            for (const slug of ['directing', 'best-picture', 'music-original-song', 'music-original-score', 'documentary-feature', 'honorary-award', SCIENCE, 'assistant-director', 'casting']) {
                const { page, year, go, done } = await open(slug, size);
                // The longest words, the most nominees, several winners, and the years without a scene or a portrait.
                const full = await page.evaluate(() => {
                    const years = Array.from(document.querySelectorAll('.llv-decade__record > .llv-year')).map((year, index) => ({ index, words: year.querySelector('.llv-year__words').textContent.length, others: year.querySelectorAll('.llv-year__others > li').length, winners: year.querySelectorAll('.llv-year__front > li, .llv-year__winner').length, bare: year.matches('.is-bare'), poster: year.matches('[data-llv-poster]:not(.is-bare)'), plain: !year.querySelector('.llv-year__front') }));
                    const most = (key, count) => years.slice().sort((a, b) => b[key] - a[key]).slice(0, count);
                    return Array.from(new Set([years[0], ...most('words', 4), ...most('others', 3), ...most('winners', 2), ...years.filter(year => year.bare).slice(0, 2), ...years.filter(year => year.poster).slice(0, 2), ...years.filter(year => year.plain).slice(0, 2)].filter(Boolean).map(year => year.index)));
                });
                for (const index of full.length ? full : [0]) {
                    if (index) await go(index);
                    await below(page);
                    const { wrong, tiles } = await stage(page);
                    assert.deepEqual(wrong, [], `${slug}, ${await year()}`);
                    const winner = tiles.find(tile => tile.front), other = tiles.find(tile => !tile.front);
                    if (winner && other && tiles.filter(tile => tile.front).length < 4) assert.ok(winner.width > other.width, `${slug}, ${await year()}: the winner is the largest`);
                }
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `${slug}: the page is wider than the screen`);
                await done();
            }
        });
    }

    test('before the night each nominee stands in front once, in a scene of their film, and nobody has won', async () => {
        for (const size of [{ phone: true }, {}]) {
            const { page, year, winner, scene, due, go, done } = await open('next', size);
            const titles = await page.locator('[data-llv-go]').evaluateAll(steps => steps.map(step => step.title));
            const seen = new Set();
            for (const [index, title] of titles.slice(0, 10).entries()) {
                if (index) await go(index);
                assert.equal(await year(), '2026');
                assert.equal(title, `2026: ${await winner()}. No winner yet`);
                assert.equal(await page.innerText('.llv-stage__scene .llv-year__state'), 'Nominated. No winner yet.');
                assert.equal(await page.locator('.llv-stage__scene .is-won').count(), 0);
                assert.equal(await scene(), await due(), title);
                await below(page);
                const { tiles, wrong } = await stage(page), [front, ...others] = tiles;
                assert.deepEqual(wrong, [], title);
                assert.ok(front.front && others.length > 6 && others.every(tile => !tile.front && tile.width < front.width / 1.5), 'One stands in front, and the others beside them');
                seen.add(await winner());
            }
            assert.equal(seen.size, 10);
            await go(10);
            assert.equal(`${await year()}: ${await winner()}`, titles[10]);
            assert.equal(await page.locator('.llv-stage__scene .is-won').count(), 1, 'Then come the winners');
            await done();
        }
        const { stands, done } = await open('next', { hash: '#2026-4' });
        await stands(3); // The address leads to one nominee.
        await done();
    });

    test('before the night the pictures of 2 nominees change places, and Play shows them all before the last winners', async () => {
        const { page, winner, year, go, play, pass, rest, stands, done } = await open('next', { still: false });
        const side_by_side = () => page.locator('.llv-stage__scene > .llv-year.is-open').count();
        const place = name => page.evaluate(name => { const tile = Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year .llv-year__tile')).find(tile => (tile.dataset.llvName || (tile.querySelector('.llv-year__name') || {}).textContent) === name), box = tile.querySelector('.llv-year__picture').getBoundingClientRect(); return [box.left, box.top, box.width].map(Math.round); }, name);
        await playing(page);
        for (let index = 1; index <= 12; index++) {
            for (let turn = 0; turn < 40 && !(await page.locator('[data-llv-go]').nth(index).getAttribute('aria-current')); turn++) { await page.waitForTimeout(5); await pass(150); }
            await stands(index);
            await rest();
        }
        await pass(4000);
        assert.equal(await play(), 'Play');
        assert.equal(await year(), '2023', 'After the 10 nominees it goes 3 years back');
        await go(1);
        assert.equal(await side_by_side(), 1, 'From another year all nominees stand side by side first');
        await pass(1200);
        await rest();
        const name = await page.locator('.llv-stage__scene .llv-year__others .llv-year__name').first().textContent(), old = await winner(), small = await place(name), large = await place(old);
        const next = await page.locator('[data-llv-go]').evaluateAll((steps, name) => steps.findIndex(step => step.title.startsWith(`2026: ${name}. `)), name);
        await page.evaluate(() => { const { animate } = Element.prototype; Element.prototype.animate = function (...how) { const move = animate.apply(this, how); move.pause(); return move; }; }); // Every movement waits at its start.
        await go(next);
        assert.equal(await side_by_side(), 0);
        const starts = await place(name);
        assert.ok(starts.every((value, index) => Math.abs(value - small[index]) < 4), `${name} comes from their place among the others: ${small} and ${starts}`);
        await rest();
        assert.equal(await winner(), name);
        assert.deepEqual(await place(name), large, 'and takes the place in front');
        assert.ok((await place(old))[2] < large[2] / 1.5, `${old} goes back to the others`);
        await done();
    });

    test('a scene of the wall takes the whole screen, and the way back leads to its place', async () => {
        for (const size of [{ phone: true }, {}]) {
            const { page, year, stands, pass, rest, done } = await open('directing', { ...size, still: false });
            const link = page.locator('.llv-decade [data-llv-scene="20"]');
            await link.evaluate(scene => scene.scrollIntoView({ block: 'center' }));
            const top = () => page.evaluate(() => document.querySelector('.llv-decade [data-llv-scene="20"]').getBoundingClientRect().top);
            const place = await top();
            await link.click();
            await page.waitForSelector('dialog[open]');
            await stands(20);
            assert.equal(await year(), '2005');
            assert.ok(await page.evaluate(() => { const box = document.querySelector('dialog').getBoundingClientRect(), screen = document.querySelector('dialog .llv-stage__screen').getBoundingClientRect(); return box.top === 0 && box.height === innerHeight && screen.width > innerWidth - 20; }), 'It fills the screen');
            assert.equal(await page.evaluate(() => document.activeElement.getAttribute('aria-label')), 'Close');
            await page.click('[data-llv-turn="1"]');
            await stands(21);
            await pass(1200);
            await rest();
            const gone = page.waitForFunction(() => !document.querySelector('dialog'));
            await page.evaluate(() => history.back()); // The Back gesture of a phone.
            await gone;
            assert.equal(await year(), '2004', 'The stage keeps the year that the visitor saw last');
            assert.ok(page.url().includes('/oscars/category/directing/'), 'The visitor stays on the page');
            assert.equal(await page.evaluate(() => document.activeElement.dataset.llvScene), '21', 'The focus is at the scene of that year');
            assert.ok(Math.abs(await top() - place) < 2, `The wall stands where it was: ${place} and ${await top()}`);
            await page.locator('.llv-decade [data-llv-scene="30"]').evaluate(scene => scene.click());
            await page.waitForSelector('dialog[open]');
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => !document.querySelector('dialog'));
            assert.equal(await page.evaluate(() => document.documentElement.style.overflow), '', 'The page scrolls again');
            await done();
        }
    });

    test('short films without a scene stand on the wall as whole posters', async () => {
        for (const size of [{ phone: true }, {}]) {
            const { page, year, winner, rest, done } = await open('short-subject-novelty', { ...size, still: false });
            const posters = page.locator('.llv-decade .llv-scene.is-upright');
            assert.ok(await posters.count() > 1);
            await posters.first().scrollIntoViewIfNeeded();
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-decade .llv-scene.is-upright img')).every(img => img.naturalWidth));
            const cut = await posters.evaluateAll(tiles => tiles.map(tile => { const img = tile.querySelector('img'), box = img.getBoundingClientRect(); return Math.round(100 * box.width / box.height / (img.naturalWidth / img.naturalHeight)); }));
            assert.ok(cut.every(share => Math.abs(share - 100) < 3), `The frame has the shape of the poster: ${cut}`);
            if (!size.phone) {
                await posters.first().hover();
                await page.clock.runFor(300);
                await page.waitForFunction(() => { const img = document.querySelector('.llv-peek:not([hidden]) img'); return img && img.naturalWidth; });
                await rest();
                const near = await page.evaluate(() => { const box = document.querySelector('.llv-peek img').getBoundingClientRect(); return [box.width / box.height, box.left, document.documentElement.clientWidth - box.right]; });
                assert.ok(near[1] >= 0 && near[2] >= 0, `Under the mouse it comes forward inside the screen: ${near}`);
            }
            await posters.first().locator('a').click();
            await page.waitForSelector('dialog[open]');
            assert.equal(await page.locator('.llv-theater__guest').count(), 0, 'A poster does not fly over the screen as if it were the scene');
            assert.ok(await year() && await winner());
            await page.click('.llv-theater__close');
            await page.waitForFunction(() => !document.querySelector('dialog'));
            await done();
        }
    });

    test('a film without any picture stands on the wall with its name, in whole lines', async () => {
        for (const [width, height] of [[402, 714], [320, 568], [844, 390]]) {
            const { page, done } = await open('documentary-feature', { phone: true, width, height, change: html => html.replaceAll('Desert Victory', 'The Long March of Time') });
            const tile = page.locator('.llv-decade .llv-scene.is-plain');
            await tile.scrollIntoViewIfNeeded();
            const { lines, seen, inside } = await tile.evaluate(tile => {
                const words = tile.querySelector('.llv-scene__words'), box = words.getBoundingClientRect(), place = tile.querySelector('a').getBoundingClientRect(), style = getComputedStyle(words);
                return { lines: box.height / parseFloat(style.lineHeight), seen: style.clipPath === 'none' && style.opacity === '1', inside: box.top >= place.top - 1 && box.bottom <= place.bottom + 1 };
            });
            assert.ok(seen && inside && lines > 1.9 && Math.abs(lines - Math.round(lines)) < .06, `At ${width}px: ${lines} lines, ${seen}, ${inside}`);
            await done();
        }
    });

    test('after the whole screen the place on the page belongs to whoever looked after it before', async () => {
        for (const before of ['auto', 'manual']) { // The theme can look after it.
            const { page, pass, done } = await open('directing');
            const now = () => page.evaluate(() => history.scrollRestoration);
            await page.evaluate(before => { history.scrollRestoration = before; }, before);
            for (const wait of [100, 800]) { // The second time it opens before the first one is over.
                await page.click('.llv-stage__open');
                await page.waitForSelector('dialog[open]');
                assert.equal(await now(), 'manual');
                await page.click('.llv-theater__close');
                await page.waitForFunction(() => !document.querySelector('dialog'));
                await pass(wait);
            }
            assert.equal(await now(), before);
            await done();
        }
    });

    test('the scene of the stage opens the whole screen too', async () => {
        for (const [slug, width, height] of [['directing', 390, 664], ['casting', 390, 664], ['directing', 874, 292]]) {
            const { page, year, done } = await open(slug, { phone: true, width, height });
            const now = await year();
            await page.locator('.llv-stage__open').evaluate(open => open.click());
            await page.waitForSelector('dialog[open]');
            assert.equal(await year(), now);
            const { wrong } = await stage(page);
            assert.deepEqual(wrong, []);
            const seen = await page.locator('.llv-stage__screen').boundingBox();
            assert.ok(seen.height / (seen.width * 9 / 16) > .66, `${width}x${height}: the scene is so low and wide that it loses its faces, ${seen.width}x${seen.height}`);
            await page.click('.llv-theater__close');
            await page.waitForFunction(() => !document.querySelector('dialog'));
            assert.equal(await year(), now);
            assert.equal(await page.evaluate(() => document.activeElement.className), 'llv-stage__open', 'The focus goes back');
            assert.ok(await page.evaluate(() => document.querySelector('.llv-category > .llv-stage') !== null), 'The stage is in its place again');
            await done();
        }
    });

    test('on a phone that lies on its side no word, no face and no button stands behind the camera', async () => {
        for (const slug of slow ? ['documentary-feature'] : ['directing', 'best-picture', 'music-original-score', 'documentary-feature', 'assistant-director', 'honorary-award']) {
            for (const [width, height] of [[874, 292], [956, 320]]) { // An iPhone 17 Pro, and the largest iPhone.
                const { page, years, go, done } = await open(slug, { phone: true, width, height, camera: CAMERA });
                // The records of all years stand open. The years with the most nominees come onto the stage, and the oldest one.
                const full = await page.evaluate(() => {
                    document.querySelectorAll('.llv-decade__open').forEach(open => open.click());
                    const names = year => year.querySelectorAll('.llv-year__others .llv-year__tile').length;
                    return Array.from(document.querySelectorAll('.llv-decade__record .llv-year')).sort((a, b) => names(b) - names(a)).slice(0, 4).map(year => Number(year.dataset.llvYear));
                });
                for (const index of new Set([0, ...full, years - 1])) {
                    if (index) await go(index);
                    assert.deepEqual(await behind(page, 'main', '.llv-year__picture'), [], `${slug}, ${width}x${height}, year ${index}`);
                }
                await go(full[0]);
                await page.locator('.llv-stage__open').evaluate(open => open.click());
                await page.waitForSelector('dialog[open]');
                assert.deepEqual(await behind(page, 'dialog[open]', '.llv-year__picture'), [], `${slug}, ${width}x${height}, the whole screen`);
                await done();
            }
        }
    });

    test('a button at the lower end of a phone brings what it opens into view', async () => {
        for (const [width, height] of [[390, 664], [874, 292]]) {
            const { page, done } = await open('directing', { phone: true, width, height });
            const seen = what => page.evaluate(what => { const box = document.querySelector(what).getBoundingClientRect(); return Math.min(box.bottom, innerHeight) - Math.max(box.top, 0) >= Math.min(box.height, innerHeight) / 2; }, what);
            const tap = (what, name) => page.locator(what).filter({ hasText: name }).first().evaluate(button => { button.scrollIntoView({ block: 'end', behavior: 'instant' }); button.click(); });
            await tap('[data-llv-light]', 'John Ford');
            assert.ok(await seen('.llv-lit'), `${width}x${height}: the films of John Ford`);
            if (height > 500) assert.ok(await page.locator('[data-llv-light][aria-pressed="true"]').evaluate(button => button.getBoundingClientRect().top >= 0), 'The button is still there');
            await tap('.llv-decade__open', '1950s');
            assert.ok(await seen('.llv-decade__record:not([hidden])'), `${width}x${height}: the nominees of the 1950s`);
            await done();
        }
    });

    test('on a phone that lies on its side one screen holds the winner and the row, and a tap in the row brings both back', async () => {
        for (const [slug, width, height] of [['directing', 874, 292], ['best-picture', 667, 331], ['next', 874, 330], ['directing', 390, 664]]) { // An iPhone 17 Pro, and an iPhone SE.
            const { page, year, done } = await open(slug, { phone: true, width, height });
            /** The first and the last point of the winner and the row, from the edges of the screen. Only what is outside counts. */
            const outside = () => page.evaluate(() => {
                const boxes = ['.llv-stage__scene .llv-year__front', '.llv-stage__scene .llv-year__number', '.llv-stage__scene .llv-year__winner', '.llv-stage__way .llv-reel'].map(part => document.querySelector(part).getBoundingClientRect());
                return Math.max(0, -Math.min(...boxes.map(box => box.top)), Math.max(...boxes.map(box => box.bottom)) - innerHeight);
            });
            for (const tap of ['[data-llv-go="3"]', '[data-llv-turn="1"]', '[data-llv-go="12"]']) {
                const before = await year();
                // The visitor has gone so far down that only the row is left.
                await page.evaluate(() => window.scrollBy({ top: document.querySelector('.llv-reel').getBoundingClientRect().top, behavior: 'instant' }));
                assert.ok(await outside() > 100, 'The winner is out of view');
                await page.locator(tap).evaluate(button => button.click());
                await page.waitForFunction(before => { const now = document.querySelector('.llv-stage__scene:not(.is-quick) > .llv-year .llv-year__digits'); return now && now.textContent !== before; }, slug === 'next' && tap !== '[data-llv-go="12"]' ? '' : before);
                assert.ok(await outside() <= 8, `${slug}, ${width}x${height}, ${tap}: ${await outside()}px are outside`);
                assert.deepEqual((await stage(page)).wrong, []);
            }
            await done();
        }
    });

    test('a year without a scene shows a poster, whole and large, on the colors of that poster', async () => {
        for (const size of [{ phone: true }, { phone: true, width: 874, height: 402 }, {}]) {
            const large = await open('directing', size), usual = await large.page.evaluate(() => document.querySelector('.llv-stage__scene .is-won img').getBoundingClientRect().height);
            await large.done();
            for (const [slug, beside_a_face] of [['directing', true], ['directing-comedy-picture', true], ['documentary-feature', false], ['short-subject-novelty', false]]) {
                const { page, go, years, done } = await open(slug, size);
                const index = await page.evaluate(bare => Number(Array.from(document.querySelectorAll('.llv-year')).find(year => year.dataset.llvPoster && year.matches('.is-bare') === bare).dataset.llvYear), !beside_a_face);
                if (index) await go(index);
                const shown = () => page.evaluate(() => {
                    const { files } = JSON.parse(document.querySelector('[data-llv-pictures]').textContent), year = document.querySelector('.llv-stage__scene > .llv-year'), id = year.dataset.llvPoster;
                    const screen = document.querySelector('.llv-stage__screen'), front = year.querySelector('.llv-year__front img'), box = (screen.querySelector('.llv-stage__whole') || front).getBoundingClientRect();
                    const file = img => (img.currentSrc || img.src).match(/media\/(\d+)/)[1];
                    return { stills: screen.querySelectorAll('.llv-stage__still').length, right: Array.from(screen.querySelectorAll('img')).every(img => img.naturalWidth && JSON.stringify(files[id]).includes(file(img))), pictures: screen.querySelectorAll('img').length, face: front && !JSON.stringify(files[id]).includes(file(front)), height: box.height };
                });
                await expectSoon(shown, ({ stills, pictures }) => stills === 0 && pictures === (beside_a_face ? 2 : 1));
                const { right, face, height } = await shown();
                assert.ok(right, `${slug}: the poster is the one of this year`);
                assert.equal(face, beside_a_face, `${slug}: a face stands beside the poster of the film, and a poster stands there one time`);
                assert.ok(height > usual * (size.phone ? 1 : 1.6), `${slug}, ${JSON.stringify(size)}: the poster is ${Math.round(height)}px high, and a winner beside a scene ${Math.round(usual)}px`);
                await below(page);
                assert.deepEqual((await stage(page)).wrong, [], `${slug}, ${JSON.stringify(size)}`);
                const next = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-decade__record > .llv-year')).findIndex(year => year.dataset.llvStill));
                if (years && next >= 0) {
                    await go(next);
                    await page.waitForFunction(() => document.querySelector('.llv-stage__screen > .llv-stage__still:only-child')); // Nothing of the poster stays behind.
                }
                await done();
            }
        }
    });

    test('a scene is a little larger than its screen, so a dark line at the edge of its file stays outside', async () => {
        for (const size of [{ phone: true }, {}]) {
            const { page, go, done } = await open('directing', size);
            for (const index of [0, 5]) {
                if (index) await go(index);
                for (const whole of [false, true]) {
                    if (whole) {
                        await page.locator('.llv-stage__open').evaluate(open => open.click());
                        await page.waitForSelector('dialog[open]');
                    }
                    const over = await page.evaluate(() => { const screen = document.querySelector('.llv-stage__screen').getBoundingClientRect(), still = document.querySelector('.llv-stage__still').getBoundingClientRect(); return [(screen.left - still.left) / screen.width, (still.right - screen.right) / screen.width, (screen.top - still.top) / screen.height, (still.bottom - screen.bottom) / screen.height]; });
                    assert.ok(over.every(share => share > .015 && share < .04), `Year ${index}: ${over.map(share => share.toFixed(3))}`);
                    if (whole) {
                        await page.click('.llv-theater__close');
                        await page.waitForFunction(() => !document.querySelector('dialog'));
                    }
                }
            }
            await done();
        }
    });

    test('where a scene ends no thin line of its light stays', async () => {
        for (const [width, height, dpr] of [[393, 700, 2.625], [667, 331, 1.5]]) { // On these screens the scene ends between 2 rows of pixels.
            const { page, done } = await open('directing', { phone: width < 1000, width, height, dpr, color: '#fff' });
            const upright = height > width; // There the scene ends below. On a wide screen it begins beside the words.
            for (const whole of upright ? [false] : [false, true]) {
                if (whole) {
                    await page.locator('.llv-stage__open').evaluate(open => open.click());
                    await page.waitForSelector('dialog[open]');
                }
                const box = await page.evaluate(() => { const { left, right, top, bottom } = document.querySelector('.llv-stage__screen').getBoundingClientRect(); return { left, right, top, bottom }; });
                const rows = await light(page, upright ? { x: box.right - 24, y: Math.round(box.bottom) - 5, width: 16, height: 10 } : { x: Math.round(box.left) - 5, y: box.top + 2, width: 10, height: 6 });
                const from_dark = upright ? rows.map(row => row[8]).reverse() : rows[4];
                assert.ok(from_dark.every((value, i) => !i || value >= from_dark[i - 1] - .002), `${width}x${height}, ${dpr} pixels for each point${whole ? ', the whole screen' : ''}: ${from_dark.map(value => value.toFixed(3)).join(' ')}`);
            }
            await done();
        }
    });

    test('each word on the stage is clear, on a white scene too', async () => {
        for (const [slug, width, height] of [['best-picture', 1280, 800], ['best-picture', 874, 330], ['directing', 667, 331], [SCIENCE, 1280, 800]]) {
            const { page, go, done } = await open(slug, { phone: width < 1000, width, height, color: '#fff', paper: '#fff' });
            const posters = await page.evaluate(() => [':not(.is-bare)', '.is-bare'].map(kind => Array.from(document.querySelectorAll('.llv-decade__record > .llv-year')).findIndex(year => year.matches(`[data-llv-poster]${kind}`))).filter(index => index > 0));
            await page.addStyleTag({ content: '.is-asked .llv-stage__inner * { -webkit-text-fill-color: transparent !important; }' }); // The ground of the letters, without the letters.
            for (const whole of [false, true]) {
                if (whole) {
                    await page.locator('.llv-stage__open').evaluate(open => open.click());
                    await page.waitForSelector('dialog[open]');
                }
                for (const index of [0, 11, 24, ...posters]) {
                    await go(index);
                    const lines = await page.evaluate(() => {
                        document.querySelector('.llv-stage').scrollIntoView({ block: 'end', behavior: 'instant' });
                        const lines = [], one = c => (c /= 255) <= .03928 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4;
                        document.querySelectorAll('.llv-stage__inner :is(h1, h3, p, a, span)').forEach(node => Array.from(node.childNodes).filter(part => part.nodeType === 3 && part.data.trim().length > 2 && node.checkVisibility({ visibilityProperty: true }) && !node.closest('.llv-sr')).forEach(part => {
                            const range = document.createRange(), style = getComputedStyle(node), [r, g, b] = style.color.match(/[\d.]+/g).map(Number);
                            range.selectNodeContents(part);
                            Array.from(range.getClientRects()).filter(box => box.width > 20 && box.top >= 0 && box.bottom <= innerHeight).forEach(box => lines.push({ words: part.data.trim(), large: parseFloat(style.fontSize) >= 24, ink: .2126 * one(r) + .7152 * one(g) + .0722 * one(b), x: box.left, y: box.top, width: box.width, height: box.height }));
                        }));
                        document.documentElement.classList.add('is-asked');
                        return lines;
                    });
                    assert.ok(lines.length > 2);
                    for (const { words, large, ink, x, y, width: long, height: high } of lines) {
                        const part = Math.min(long, high), rows = await light(page, { x: x + long - part, y, width: part, height: high }); // The end of a line stands farthest in the scene.
                        const ground = rows.flat().reduce((sum, value) => sum + value, 0) / rows.flat().length, contrast = (ink + .05) / (ground + .05);
                        assert.ok(contrast >= (large ? 3 : 4.5), `${slug}, ${width}x${height}, ${whole ? 'the whole screen' : 'the page'}, year ${index}: "${words}" has a contrast of ${contrast.toFixed(2)}`);
                    }
                    await page.evaluate(() => document.documentElement.classList.remove('is-asked'));
                }
            }
            await done();
        }
    });

    test('the dark ground of the words does not show where the stage is dark itself', async () => {
        for (const [width, height] of [[1280, 800], [874, 330]]) {
            const { page, done } = await open('directing', { phone: width < 1000, width, height, color: '#0a1520' });
            await page.addStyleTag({ content: '.llv-stage__inner * { -webkit-text-fill-color: transparent !important; } .llv-year__picture * { visibility: hidden !important; }' });
            const rows = await light(page, await page.evaluate(() => { const box = document.querySelector('.llv-stage__inner').getBoundingClientRect(); return { x: 0, y: box.top, width: innerWidth, height: Math.min(box.bottom, innerHeight) - box.top }; }));
            const all = rows.flat().sort((a, b) => a - b), own = rows[0].at(-1), dark = all[Math.round(all.length / 20)];
            assert.ok(own > .006 && dark > own * .75, `${width}x${height}: the stage has a light of ${own.toFixed(4)}, its dark places ${dark.toFixed(4)}`); // Many soft shadows on top of each other make a black stain.
            await done();
        }
    });

    test('in the record of a phone a long name has smaller letters, so that it keeps together', async () => {
        const { page, done } = await open('directing', { phone: true });
        await page.locator('.llv-decade__open').filter({ hasText: '1950s' }).click();
        const size = name => page.locator('.llv-decade__record .llv-year__others .llv-year__name').filter({ hasText: name }).first().evaluate(node => parseFloat(getComputedStyle(node).fontSize));
        const [long, short] = [await size('Zinnemann'), await size('Wilder')];
        assert.ok(long < short && long >= 13, `Fred Zinnemann ${long}px, Billy Wilder ${short}px`);
        await done();
    });

    test('a light brings the winners of one person together, and a second tap puts it out', async () => {
        const { page, stands, done } = await open('directing');
        const light = name => page.locator('[data-llv-light]').filter({ hasText: name });
        const cards = () => page.locator('.llv-lit .llv-scene__name').allTextContents();
        await light('John Ford').click();
        assert.equal(await light('John Ford').getAttribute('aria-pressed'), 'true');
        assert.deepEqual(await cards(), ['The Quiet Man', 'How Green Was My Valley', 'The Grapes of Wrath', 'The Informer']);
        assert.equal(await page.innerText('[data-llv-said]'), 'John Ford won this race 4 times, from 5 nominations.');
        assert.deepEqual(await page.locator('.llv-decade .llv-scene.is-on .llv-scene__year').allTextContents(), ['1952', '1941', '1940', '1935'], 'The same years light up on the wall');
        assert.ok(await page.evaluate(() => Number(getComputedStyle(document.querySelector('.llv-decade .llv-scene:not(.is-on)')).opacity) < .6), 'The others go back');
        await light('Alfred Hitchcock').click();
        assert.deepEqual(await cards(), ['Psycho', 'Rear Window', 'Spellbound', 'Lifeboat', 'Rebecca']);
        assert.equal(await page.locator('.llv-scene.is-on').count(), 0);
        // The film did not win. So the whole screen shows the year in which it was nominated.
        await page.locator('.llv-lit a').nth(1).click();
        await page.waitForSelector('dialog[open]');
        await page.waitForFunction(() => document.querySelector('dialog .llv-year__digits').textContent === '1954');
        assert.match(await page.locator('dialog .llv-stage__scene > .llv-year').textContent(), /Rear Window/);
        await page.keyboard.press('Escape');
        await page.waitForFunction(() => !document.querySelector('dialog'));
        await stands(await page.evaluate(() => Number(document.querySelector('.llv-stage__scene > .llv-year').dataset.llvYear)));
        await light('Alfred Hitchcock').click();
        assert.equal(await page.isVisible('.llv-lit'), false);
        assert.equal(await page.innerText('[data-llv-said]'), '');
        await done();
    });

    test('a film without a scene stands there with its whole poster', async () => {
        for (const phone of [false, true]) {
            // On the wall the poster is as high as its place, on its own colors. They end where the place ends.
            const wall = await open('best-picture', { phone });
            const place = wall.page.locator('.llv-decade .is-whole').first();
            await place.scrollIntoViewIfNeeded();
            await wall.page.waitForFunction(() => { const img = document.querySelector('.llv-decade .is-whole img'); return img.complete && img.naturalWidth; });
            const box = await place.boundingBox();
            const [row] = await light(wall.page, { x: box.x - 3, y: Math.round(box.y + box.height / 2), width: box.width + 6, height: 1 });
            const poster = row[Math.round(row.length / 2)], beside = row[7], outside = row[0];
            assert.ok(poster > beside * 1.5 && beside > outside * 1.2, `The poster ${poster}, its colors ${beside}, the page ${outside}`);
            const wide = row.filter(value => value > poster * .95).length;
            assert.ok(Math.abs(wide - box.height * 2 / 3) < 3, `The poster is ${wide}px wide in a place of ${box.height}px`);
            await wall.done();

            // In the row it is as high as a scene and its words. Its own words stand beside it.
            const { page, done } = await open('directing', { phone });
            const which = await page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-light]')).findIndex(one => one.querySelector('template').content.querySelector('.is-whole')));
            await page.locator('[data-llv-light]').nth(which).click();
            const row_of = await page.evaluate(() => {
                const box = node => node.getBoundingClientRect(), card = document.querySelector('.llv-lit .is-whole'), scene = document.querySelector('.llv-lit .llv-scene:not(.is-upright)');
                const words = box(card.querySelector('.llv-scene__words')), poster = box(card.querySelector('img'));
                return { shape: poster.width / poster.height, larger: poster.height / box(scene.querySelector('img')).height, below: Math.abs(poster.bottom - box(scene).top - box(scene.querySelector('.llv-scene__year')).height * 2 - box(scene.querySelector('img')).height), gap: words.left - poster.right, end: words.bottom - poster.bottom, wide: box(card).width, pictures: card.querySelectorAll('img').length };
            });
            assert.ok(Math.abs(row_of.shape - 2 / 3) < .01 && row_of.larger > 1.25 && row_of.below < 14, JSON.stringify(row_of));
            assert.ok(row_of.gap >= 8 && Math.abs(row_of.end) < 2 && row_of.wide < (phone ? 300 : 400) && row_of.pictures === 1, JSON.stringify(row_of));
            await done();
        }
    });

    test('a poster flies from its place on the wall without a change of its shape', async () => {
        const { page, pass, done } = await open('best-picture', { still: false });
        const which = await page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-light]')).findIndex(one => one.querySelector('template').content.querySelector('.is-whole a:not([data-llv-lost])')));
        const off = await page.evaluate(which => document.querySelectorAll('[data-llv-light]')[which].click() || Array.from(document.querySelectorAll('.llv-lit > li')).slice(0, 4).map((card, index) => { // In one step: the flight starts at once.
            const guest = document.querySelectorAll('.llv-lit__guest')[index], place = document.querySelector(`.llv-decade [data-llv-scene="${card.querySelector('a').dataset.llvScene}"]`).getBoundingClientRect();
            const now = guest.getBoundingClientRect(), shape = card.classList.contains('is-whole') ? 2 / 3 : 16 / 9;
            return [now.width / now.height / shape - 1, (now.left + now.right - place.left - place.right) / 2, now.top - Math.min(place.top, innerHeight + 60), now.height - place.height].map(value => Math.round(value * 100) / 100);
        }), which);
        assert.ok(off.every(values => Math.abs(values[0]) < .02 && values.slice(1).every(value => Math.abs(value) < 2)), JSON.stringify(off));
        await pass(3000);
        await done();
    });

    test('a decade opens its record in place, and its pictures load only then', async () => {
        const { page, loaded, done } = await open('directing', { phone: true });
        const button = page.locator('#aat-decade-1990s .llv-decade__open'), record = page.locator('#aat-decade-1990s-record');
        assert.equal(await record.evaluate(node => node.getBoundingClientRect().height), 0);
        const mine = () => record.locator('img').evaluateAll(all => all.map(img => img.currentSrc || img.src));
        assert.ok((await record.locator('img').evaluateAll(all => all.every(img => !img.complete || !img.naturalWidth))), 'A closed record loads no picture');
        await button.click();
        assert.equal(await button.getAttribute('aria-expanded'), 'true');
        assert.equal(await record.locator('> .llv-year').count(), 10);
        assert.ok(await record.locator('.llv-year').first().isVisible());
        await page.waitForFunction(() => Array.from(document.querySelectorAll('#aat-decade-1990s-record img')).slice(0, 6).every(img => img.complete && img.naturalWidth));
        const faces = (await mine()).filter(url => loaded.includes(url));
        assert.ok(faces.length > 5 && faces.every(url => width_of(url) <= 240), `They are small: ${faces.map(width_of).join(' ')}`);
        await button.click();
        assert.equal(await record.evaluate(node => node.getBoundingClientRect().height), 0);
        // A search in the page finds a name in a closed record, and the browser says so before it scrolls there.
        await page.locator('#aat-decade-1970s-record').evaluate(node => node.dispatchEvent(new Event('beforematch', { bubbles: true })));
        assert.equal(await page.locator('#aat-decade-1970s .llv-decade__open').getAttribute('aria-expanded'), 'true');
        await done();
    });

    test('"14 awards" leads to all of them', async () => {
        const { page, go, done } = await open(SCIENCE, { phone: true });
        const index = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-decade__record > .llv-year')).findIndex(year => year.querySelectorAll('.llv-year__award').length > 4));
        await go(index);
        await page.click('.llv-stage__scene [data-llv-all] a');
        const year = page.locator('.llv-decade__record > .llv-year').nth(index);
        assert.ok(await year.isVisible() && await year.locator('.llv-year__award').last().isVisible());
        assert.ok(await year.evaluate(node => node.contains(document.activeElement)), 'The focus goes there');
        await page.waitForFunction(node => { const top = document.querySelectorAll('.llv-decade__record > .llv-year')[node].getBoundingClientRect().top; return top > 40 && top < 200; }, index);
        await done();
    });

    test('an address leads to one year', async () => {
        const { page, year, stands, done } = await open('directing', { hash: '#2007' });
        await stands(18);
        assert.equal(await year(), '2007');
        assert.equal(await page.evaluate(() => scrollY), 0);
        await page.evaluate(() => { location.hash = '#1994'; });
        await page.waitForFunction(() => document.querySelector('.llv-stage__scene .llv-year__digits').textContent === '1994');
        const face = await page.evaluate(() => { const box = document.querySelector('[data-llv-go][aria-current]').getBoundingClientRect(), row = document.querySelector('.llv-reel').getBoundingClientRect(); return box.left >= row.left - 1 && box.right <= row.right + 1; });
        assert.ok(face, 'The row shows that winner');
        await done();
        // The address of a year in the record opens its decade.
        const record = await open('directing', { hash: '#ceremony-80', phone: true });
        const top = await record.page.evaluate(() => { const year = document.getElementById('ceremony-80'); return [year.closest('.llv-decade__record').hidden, Math.round(year.getBoundingClientRect().top)]; });
        assert.ok(top[0] === false && top[1] > 40 && top[1] < 200, `The year stands below the header of the site: ${top}`);
        assert.equal(await record.page.locator('#aat-decade-2000s .llv-decade__open').getAttribute('aria-expanded'), 'true');
        await record.done();
    });

    test('the way back shows the year, the light and the records that the visitor left', async () => {
        const { page, year, play, go, stands, done } = await open('directing', { still: false, stopped: false });
        await go(9);
        await page.waitForSelector('.llv-stage__scene > .llv-year:not(.is-open)');
        await page.locator('[data-llv-light]').filter({ hasText: 'William Wyler' }).click();
        await page.click('#aat-decade-2000s .llv-decade__open');
        const name = page.locator('#aat-decade-2000s-record .llv-year__winner a').first();
        await name.scrollIntoViewIfNeeded();
        await page.evaluate(() => addEventListener('pagehide', () => sessionStorage.setItem('place', scrollY)));
        await name.click();
        await page.waitForURL(/\/oscars\/name\//);
        const place = await page.evaluate(() => Number(sessionStorage.getItem('place')));
        assert.ok(place > 300, `The visitor was far down on the page, at ${place}`);
        assert.equal(await year(), '2025', 'Another page starts at its own beginning');
        await page.goBack();
        await stands(9);
        assert.equal(await year(), '2016');
        assert.equal(await play(), 'Play', 'What the visitor stopped does not start again by itself');
        assert.equal(await page.locator('[data-llv-light][aria-pressed="true"] .llv-light__label').textContent(), 'William Wyler');
        assert.equal(await page.locator('#aat-decade-2000s .llv-decade__open').getAttribute('aria-expanded'), 'true');
        await page.waitForLoadState('load'); // Until then the browser itself can put the page to a place.
        const now = await page.evaluate(() => scrollY);
        assert.ok(Math.abs(now - place) < 3, `The page stands where it was: ${place} and ${now}`);
        await done();
    });

    test('every control is large enough for a finger, no text is too small, and bold words need no font of their own', async () => {
        for (const slug of ['directing', 'best-picture', SCIENCE]) {
            const { page, done } = await open(slug, { phone: true });
            await page.evaluate(() => { document.querySelectorAll('.llv-decade__open').forEach((button, index) => { if (index < 2) button.click(); }); const light = document.querySelectorAll('[data-llv-light]')[2]; if (light) light.click(); });
            const small = await page.evaluate(() => {
                const seen = node => node.getClientRects().length > 0 && node.getBoundingClientRect().height > 0;
                const low = Array.from(document.querySelectorAll('.llv-category button, .llv-reel__link, .llv-scene__link, .llv-shelf__link, .llv-onward__link, .llv-button, .llv-link, .llv-decade__record .llv-year__number a')).filter(seen).filter(node => node.getBoundingClientRect().height < 43.9).map(node => `${node.className} ${node.getBoundingClientRect().height}`);
                const words = Array.from(document.querySelectorAll('.llv-category *')).filter(node => seen(node) && !node.closest('.llv-sr, script, template, svg') && Array.from(node.childNodes).some(child => child.nodeType === 3 && child.data.trim()));
                const tiny = words.filter(node => parseFloat(getComputedStyle(node).fontSize) < 13).map(node => `${node.className} ${getComputedStyle(node).fontSize}`);
                // The titles bring a file with all its weights. A bold word in the font of the text costs one more file, and the first screen waits for it.
                const titles = getComputedStyle(document.querySelector('.llv-title')).fontFamily;
                const other = words.filter(node => Number(getComputedStyle(node).fontWeight) >= 500 && getComputedStyle(node).fontFamily !== titles).map(node => `${node.className || node.parentNode.className} ${getComputedStyle(node).fontFamily}`);
                return { low: Array.from(new Set(low)), tiny: Array.from(new Set(tiny)), other: Array.from(new Set(other)) };
            });
            assert.deepEqual(small, { low: [], tiny: [], other: [] }, slug);
            await assertSquareSurfaces(page, slug);
            await done();
        }
    });

    test('a link between other words has a line, because not everybody sees its color', async () => {
        const seen = new Set();
        for (const slug of ['directing', 'honorary-award', SCIENCE]) {
            const { page, done } = await open(slug, { phone: true });
            await page.evaluate(() => document.querySelectorAll('.llv-decade__open').forEach(button => button.click()));
            const lights = await page.locator('[data-llv-light]').count();
            for (let light = 0; light <= lights; light++) {
                const links = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-category p a')).flatMap(link => {
                    const rest = link.closest('p').cloneNode(true);
                    rest.querySelectorAll('a').forEach(other => other.remove());
                    const between = rest.textContent.replace(/\band\b|[\s,.;:]/g, '') !== ''; // Between names there are only commas.
                    return between && !link.closest('.llv-year__second') ? [[link.closest('p').className, getComputedStyle(link).textDecorationLine]] : [];
                }));
                assert.deepEqual(links.filter(([, line]) => line !== 'underline'), [], slug);
                links.forEach(([words]) => seen.add(words.split(' ')[0]));
                if (light < lights) await page.locator('[data-llv-light]').nth(light).evaluate(button => button.click());
            }
            await done();
        }
        assert.deepEqual([...seen].sort(), ['llv-lights__said', 'llv-year__also', 'llv-year__name', 'llv-year__scene']);
    });

    test('pictures further down come one screen before the visitor does, and the page keeps its height', async () => {
        for (const slug of ['directing', SCIENCE]) {
            const { page, loaded, done } = await open(slug, { phone: true });
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-later')).every(part => part.getBoundingClientRect().top > innerHeight * 1.9 || part.matches('.is-near')));
            const { early, high } = await page.evaluate(() => ({
                early: Array.from(document.querySelectorAll('.llv-later')).filter(part => part.getBoundingClientRect().top > innerHeight * 2.1).flatMap(part => part.matches('.is-near') ? [part.id || part.className] : Array.from(part.querySelectorAll('img')).filter(img => img.currentSrc && !Array.from(document.querySelectorAll('img:not(.llv-later img)')).some(soon => soon.currentSrc === img.currentSrc)).map(img => img.currentSrc)),
                high: document.documentElement.scrollHeight
            }));
            assert.deepEqual(early.filter(url => !/^https/.test(url) || loaded.includes(url)), [], `${slug}: they load too early`);
            assert.ok(high > 664 * 3, `${slug} is ${high}px long`);
            for (let end = false; !end;) {
                end = await page.evaluate(() => { scrollBy(0, innerHeight * .9); return scrollY + innerHeight > document.documentElement.scrollHeight - 2; });
                await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-later')).filter(part => { const box = part.getBoundingClientRect(); return box.top < innerHeight && box.bottom > 0; }).every(part => part.matches('.is-near') && Array.from(part.querySelectorAll('img[src]')).filter(img => img.getClientRects().length).every(img => img.complete && img.naturalWidth)));
            }
            assert.equal(await page.evaluate(() => document.documentElement.scrollHeight), high, `${slug}: nothing moved`);
            await done();
        }
    });

    test('a picture that does not arrive leaves no empty frame', async () => {
        const { page, go, year, done } = await open('directing', { broken: url => isStill(url) || /\/media\/\d*[02468]\.jpg/.test(url) });
        for (const index of [1, 2, 3, 4]) {
            await go(index);
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year img')).every(img => img.complete && img.naturalWidth));
            const { wrong } = await stage(page);
            assert.deepEqual(wrong, [], await year());
            assert.ok(await page.locator('.llv-stage__scene .llv-year__winner').isVisible());
            assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__screen img')).filter(img => img.complete && !img.naturalWidth).length), 0, 'No broken scene');
        }
        await done();
        // In a row of many nominees the others close up. On a phone each small picture has its own place, and there the space between them stays the same.
        for (const phone of [false, true]) {
            const many = await open('best-picture', { phone, broken: url => /\/media\/\d*[02468]\.jpg/.test(url) });
            await many.go(3);
            await many.page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-stage__scene > .llv-year img')).every(img => img.complete && img.naturalWidth));
            const { gaps, first } = await many.page.evaluate(() => {
                const row = document.querySelector('.llv-stage__scene .llv-year__others');
                const boxes = Array.from(row.querySelectorAll('.llv-year__picture')).filter(box => box.getClientRects().length).map(box => box.getBoundingClientRect());
                return { gaps: boxes.slice(1).map((box, i) => Math.round(box.left - boxes[i].right)), first: boxes[0].left - row.getBoundingClientRect().left };
            });
            assert.ok(gaps.length > 1 && Math.max(...gaps) < 30, `The space between the pictures: ${gaps.join(' ')}`);
            if (phone) assert.ok(Math.max(...gaps) - Math.min(...gaps) < 2 && Math.abs(first) < 2, `On a phone: ${gaps.join(' ')}, and the first stands at ${first}`);
            await many.done();
        }
    });

    test('without the script the page still holds everything', async () => {
        const { page, year, done } = await open('directing', { javaScript: false });
        assert.equal(await year(), '2025');
        assert.ok(!await page.isVisible('[data-llv-player]') && !await page.isVisible('[data-llv-lights]'), 'No button that does nothing');
        const target = await page.locator('[data-llv-go]').nth(40).getAttribute('href');
        assert.ok(await page.isVisible(target), 'A small picture leads to its year in the record');
        assert.equal(await page.locator('.llv-decade__record > .llv-year').nth(96).isVisible(), true);
        assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('img:not([src])')).filter(img => img.getClientRects().length).length), 0, 'No empty frame');
        assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-later img[src]')).filter(img => !img.getClientRects().length).length), 0, 'No picture waits for the script');
        await done();
    });

    test('the first year stands at its place before the script comes', async () => {
        const sizes = [{ phone: true }, { width: 820, height: 1100 }, { width: 1280, height: 800 }];
        for (const slug of ['directing', 'best-picture', 'music-original-score', 'honorary-award', SCIENCE, 'casting', 'short-subject-novelty', 'directing-comedy-picture']) {
            for (const size of slow ? sizes.slice(0, 1) : sizes) {
                const places = [];
                for (const script of [false, true]) {
                    const { page, done } = await open(slug, { ...size, script });
                    places.push(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-stage__screen, .llv-stage__screen > *, .llv-stage__poster > *, .llv-stage__scene, .llv-stage__scene > .llv-year *, .llv-reel__link, .llv-light, .llv-decade__title, .llv-scene'), part => {
                        const box = part.getBoundingClientRect();
                        return [part.className || part.nodeName, ...[box.left, box.top, box.width, box.height].map(Math.round)].join(' ');
                    })));
                    await done();
                }
                assert.deepEqual(places[1], places[0], `${slug}, ${JSON.stringify(size)}`);
            }
        }
    });

    test('the page of an unknown race shows scenes from other races, and each word is easy to read', async () => {
        for (const phone of [true, false]) {
            const { page, done } = await open('no-such-race', { phone });
            const seen = await page.evaluate(async () => {
                const first = document.querySelector('.llv-onward__img');
                await first.decode();
                const light = color => color.match(/[\d.]+/g).slice(0, 3).map(value => value / 255).map(value => value <= .04045 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4).reduce((sum, value, i) => sum + value * [.2126, .7152, .0722][i], 0);
                const button = document.querySelector('.llv-onward .llv-button'), [low, high] = [getComputedStyle(button.firstElementChild).color, getComputedStyle(button).backgroundColor].map(light).sort((a, b) => a - b);
                const box = first.getBoundingClientRect();
                return { scenes: document.querySelectorAll('.llv-onward__img').length, inView: box.top > 0 && box.bottom < innerHeight, contrast: (high + .05) / (low + .05), wide: document.documentElement.scrollWidth - innerWidth };
            });
            assert.ok(seen.scenes > 9 && seen.inView && seen.contrast > 4.5 && seen.wide <= 0, JSON.stringify(seen));
            await done();
        }
    });

    test('when the page goes away everything stops', async () => {
        const { page, year, pass, done } = await open('directing', { still: false });
        await playing(page);
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document } })));
        await pass(30000);
        assert.equal(await year(), '2025');
        assert.equal(await page.locator('.llv-stage__open, .llv-peek').count(), 0);
        await done();
    });
});
