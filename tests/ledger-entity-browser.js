/* The page of one film, person or company in a real browser. The pages come from the shipped PHP
 * over data/oscars.csv, the scripts and the stylesheets are the shipped files, and the clock is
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
const { faint } = require('./tools/faint.cjs');

const root = path.resolve(__dirname, '..');
const site = 'https://example.test';
const draw = (...what) => JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-entity.php'), ...what], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }));
const TITANIC = 'tt0120338', STREEP = 'nm0000658', WILLIAMS = 'nm0002354', ONE_NOMINATION = 'tt19770238', FACELESS = 'nm0000706', HONOR = 'nm0000036', STUDIO = 'co0007143', REMARK = 'nm0933858', FACT = 'tt0070510', NOMINEE = 'tt30144839', WINNER = 'nm0000138';
const { still: ONE_STILL, poster: POSTER, bare: BARE, poster_after_scene: MIXED } = draw('examples');
const pages = draw([TITANIC, STREEP, WILLIAMS, ONE_STILL, ONE_NOMINATION, POSTER, BARE, MIXED, FACELESS, HONOR, STUDIO, REMARK, FACT].join(','));
const read = file => fs.readFileSync(path.join(root, 'assets', file), 'utf8');
const css = read('css/ledger-live.css') + read('css/ledger-entity.css');
const scripts = ['atlas', 'entity'].map(name => `<script>${read(`js/ledger-${name}.js`)}</script>`).join('');
const base = 'html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3}button,input,select{font:inherit}';
// The theme colours every link gold, whatever a component says.
const themeLinks = 'body:not(.wp-admin) a:not(.button):not(.lunara-button):not(.aat-btn){color:#e0c481!important}';
const drawing = (width, height, color) => `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="${width}" height="${height}" fill="${color}"/></svg>`;

let browser;
before(async () => { browser = await engine.launch({ headless: true, ...(process.env.CHROME_PATH && engine.name() === 'chromium' ? { executablePath: process.env.CHROME_PATH } : {}) }); });
after(() => browser.close());

/** The file of a scene. Its key is this file when it was chosen for the race, and else the film. Only a poster has none. */
const file_of = (data, index) => (data.stills[data.scenes[index]] || '').split(' ')[0];
/** What the script of a drawn page knows of its pictures. */
const pictures_of = id => JSON.parse(pages[id].match(/<script[^>]*data-llv-pictures[^>]*>([\s\S]*?)<\/script>/)[1]);

/** Where the main thing of a scene stands, as a part of its width. */
const points = Object.fromEntries(Array.from(fs.readFileSync(path.join(root, 'data/scene-points.php'), 'utf8').matchAll(/^ {4}'(\w{8})' => (\d+),/gm), line => [line[1], Number(line[2]) / 100]));

/** How wide a picture is, from its address. */
const width_of = url => Number((url.match(/\/t\/p\/w(\d+)\//) || url.match(/[?&]w=(\d+)/) || url.match(/[?&]resize=(\d+)/) || [])[1]);
const isStill = url => url.includes('image.tmdb.org');

/** Opens a page with the clock stopped. `still` asks for reduced motion: then a scene changes at once, and never by itself. With `held` no picture arrives before arrive(). `held` can also be a function that names the pictures which wait. `script: false` is the page of a browser that waits for the script. `camera` is what a phone on its side takes from the left and the right. A clock that is not `stopped` runs as in life: the browser says only then that a visitor came back. */
async function open(id, { phone = false, width = phone ? 390 : 1280, height = phone ? 664 : 800, dpr = 1, still = true, javaScript = true, script = true, hash = '', held = false, stopped = true, camera = 0, broken = () => false, scenes = '#a04628', html = pages[id] } = {}) {
    const session = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dpr, reducedMotion: still ? 'reduce' : 'no-preference', javaScriptEnabled: javaScript, ...(phone ? { isMobile: true, hasTouch: true } : {}) });
    const page = await session.newPage();
    page.setDefaultTimeout(25000); // GitHub has only 2 processors for all tests.
    const errors = [], loaded = [];
    let gate = null, arrive = () => {};
    const hold = () => { gate = new Promise(resolve => { arrive = () => { gate = null; resolve(); }; }); return arrive; };
    if (held) hold();
    page.on('pageerror', error => errors.push(error.message));
    if (javaScript && stopped) {
        await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
        await page.clock.pauseAt(new Date('2026-03-10T12:01:00')); // Without this the time runs on between two steps of a test. A busy machine needs seconds to come here, so the time stops a minute later.
    }
    const document = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${id}</title><style>${base}${rules(css, camera)}${themeLinks}</style></head><body><main>${html}</main>${script ? scripts : ''}</body></html>`;
    await page.route('**/*', async route => {
        const url = route.request().url();
        if (route.request().resourceType() === 'image') {
            loaded.push(url);
            if (typeof held !== 'function' || held(url)) await gate;
            if (broken(url)) return route.abort().catch(() => {});
            return route.fulfill({ contentType: 'image/svg+xml', body: isStill(url) ? drawing(1280, 720, scenes) : drawing(200, 300, '#29465a') }).catch(() => {});
        }
        return route.request().isNavigationRequest() ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: document }) : route.abort();
    });
    await page.goto(`${site}/oscars/${{ t: 'title', n: 'name', c: 'company' }[id[0]]}/${id}/${hash}`, { waitUntil: held ? 'domcontentloaded' : 'load' });
    if (javaScript && script) await page.waitForFunction(() => document.querySelector('.llv-show__light')); // The script stands.
    const data = javaScript ? await page.evaluate(() => JSON.parse(document.querySelector('[data-llv-pictures]').textContent)) : null;
    /** Waits until a nomination is on the stage with its scene. */
    const stands = index => page.waitForFunction(([i, key]) => {
        const open = Array.from(document.querySelectorAll('[data-llv-nom]')).findIndex(nom => !nom.hidden), scenes = document.querySelectorAll('.llv-show__scene:not(.is-beside)');
        return open === i && (!key || (scenes.length && scenes[scenes.length - 1].dataset.key === key));
    }, [index, data.scenes[index]]);
    return {
        page, errors, loaded, data, stands,
        file: index => file_of(data, index),
        /** Every picture that was asked for so far, without the ones of the parts below the stage. */
        asked: async () => { const all = loaded.slice(), below = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-entity img')).filter(img => !img.closest('[data-ledger-show]')).map(img => img.currentSrc)); return all.filter(url => !below.includes(url)); },
        count: await page.locator('[data-llv-nom]').count(),
        words: () => page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-nom]')).find(nom => !nom.hidden).querySelector('.llv-nom__title').textContent),
        go: async index => { await page.locator('[data-llv-go]').nth(index).evaluate(slice => slice.click()); await stands(index); },
        pass: ms => page.clock.runFor(ms),
        rest: () => page.evaluate(() => document.getAnimations().forEach(animation => animation.finish())),
        /** From now on no picture arrives, until the test calls what this returns. */
        hold, arrive: () => arrive(),
        done: async () => { assert.deepEqual(errors, []); await session.close(); }
    };
}

/** What is wrong with the places of the words, the strip and the race, for the nomination on the stage. */
const faults = page => page.evaluate(() => {
    const seen = node => node.getClientRects().length > 0 && getComputedStyle(node).visibility !== 'hidden', wide = document.documentElement.clientWidth, wrong = [];
    const nom = Array.from(document.querySelectorAll('[data-llv-nom]')).find(one => !one.hidden), way = document.querySelector('.llv-show__way');
    const lines = node => {
        const range = document.createRange(), size = parseFloat(getComputedStyle(node).fontSize) * .16, box = node.getBoundingClientRect(), cut = getComputedStyle(node).overflowY === 'hidden';
        range.selectNodeContents(node);
        return Array.from(range.getClientRects()).filter(line => line.width > 1 && !(cut && line.top > box.bottom - 4)).map(line => ({ node, text: node.textContent.trim().slice(0, 40), left: line.left, right: line.right, top: line.top + size, bottom: line.bottom - size }));
    };
    const cross = (a, b) => a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1;
    if (document.documentElement.scrollWidth > wide) wrong.push(`the page is ${document.documentElement.scrollWidth - wide}px too wide`);
    const texts = [...document.querySelectorAll('.llv-show__head :is(.llv-trail, h1, .llv-show__tally)'), ...nom.querySelectorAll('.llv-nom__words > :is(p, h2)')].filter(seen).flatMap(lines);
    const strip = way ? way.getBoundingClientRect() : null;
    texts.forEach((line, i) => {
        if (line.left < -1 || line.right > wide + 1) wrong.push(`"${line.text}" leaves the screen`);
        if (strip && line.top < strip.bottom - 1 && line.bottom > strip.top + 6 && innerWidth > 860) wrong.push(`"${line.text}" runs into the strip`);
        texts.slice(i + 1).filter(other => other.node !== line.node && cross(line, other)).forEach(other => wrong.push(`"${line.text}" runs into "${other.text}"`));
    });
    // The labels below the strip and the names of a race: next to each other, and never one over the other.
    ['.llv-reel__label', '.llv-band__name'].forEach(kind => {
        const labels = Array.from((kind === '.llv-reel__label' ? document : nom).querySelectorAll(kind)).filter(seen).flatMap(lines);
        labels.forEach((line, i) => labels.slice(i + 1).filter(other => other.node !== line.node && cross(line, other)).forEach(other => wrong.push(`"${line.text}" touches "${other.text}"`)));
    });
    return Array.from(new Set(wrong));
});

/** Waits for what the network brings, at most 10 seconds. */
const until = async look => { for (const end = Date.now() + 10000; !await look() && Date.now() < end;) await new Promise(go => setTimeout(go, 30)); };
const place = (page, what) => page.evaluate(what => { const box = document.querySelector(what).getBoundingClientRect(); return { left: box.left, top: box.top, right: box.right, bottom: box.bottom, width: box.width, height: box.height }; }, what);

describe('page of a film or a person', { concurrency: 4 }, () => {
    test('in the weeks before the night a nomination and its rivals have their colors, because nobody has lost', async () => {
        Object.assign(pages, Object.fromEntries(Object.entries(draw(`${NOMINEE},${WINNER}`, 'next')).map(([id, html]) => [`${id}-next`, html])));
        for (const id of [NOMINEE, WINNER]) { // Both also have a nomination of the years before.
            const { page, done } = await open(`${id}-next`, { phone: true });
            assert.equal(await page.locator('[data-llv-nom]:not([hidden]) .llv-nom__result').textContent(), 'Nominated, 2026', `${id} opens with the open race`);
            const { due, lost, rivals, bars } = await page.evaluate(() => {
                const filters = what => Array.from(new Set(Array.from(document.querySelectorAll(what), img => getComputedStyle(img).filter)));
                return {
                    due: filters('.llv-reel .is-due .llv-reel__slice img'), lost: filters('.llv-reel .is-lost .llv-reel__link:not([aria-current]) .llv-reel__slice img'),
                    rivals: filters('[data-llv-nom]:not([hidden]) .llv-nom__race .llv-band__picture img'),
                    bars: Array.from(document.querySelectorAll('.llv-reel .is-due .llv-reel__bar, [data-llv-nom]:not([hidden]) .llv-band__bar'), bar => getComputedStyle(bar).backgroundColor).filter(color => color !== 'rgba(0, 0, 0, 0)')
                };
            });
            assert.deepEqual([due, rivals, bars], [['none'], ['none'], []], `${id}: the open race`);
            assert.ok(lost.length === 1 && lost[0].includes('grayscale'), `${id}: ${lost}`);
            assert.equal(await page.locator('[data-llv-nom]:not([hidden]) .llv-nom__fact').textContent(), 'The winner is not known yet.');
            await done();
        }
    });

    test('a film opens with Best Picture, and the first screen holds its name, its scene and the strip of all nominations', async () => {
        for (const id of [TITANIC, STREEP, POSTER]) {
            for (const [width, height] of slow ? [[390, 664], [1280, 680]] : [[390, 664], [393, 659], [430, 739], [768, 954], [1280, 680], [1366, 650], [1440, 900], [1920, 940], [2560, 1270]]) {
                const { page, count, done } = await open(id, { phone: width < 760, width, height });
                const screen = await place(page, '.llv-show__screen'), title = await place(page, '.llv-title'), strip = await place(page, '.llv-reel');
                assert.ok(title.top >= 0 && title.bottom < height && strip.bottom <= height + 1 && screen.top < height / 3, `${id}, ${width}x${height}: ${JSON.stringify({ screen, title, strip })}`);
                assert.ok(screen.width >= width * .7 && strip.width >= width - 1, `${id}, ${width}x${height}: the scene and the strip fill the width`);
                assert.equal(await page.locator('[data-llv-go]').count(), count);
                assert.deepEqual(await faults(page), [], `${id}, ${width}x${height}`);
                await done();
            }
        }
        const { page, words, done } = await open(TITANIC);
        assert.equal(await words(), 'Best Picture');
        assert.equal(await page.locator('[data-llv-go][aria-current="true"]').getAttribute('data-llv-go'), '0');
        await done();
    });

    test('only the first scene loads in full, in the size in which it is painted', async () => {
        for (const [width, height, dpr] of [[390, 664, 3], [820, 1100, 2], [1280, 800, 1], [1920, 940, 1], [2560, 1270, 1.5]]) {
            const { page, loaded, asked, data, file, done } = await open(TITANIC, { phone: width < 760, width, height, dpr });
            const need = await page.evaluate(phone => { const box = document.querySelector('.llv-show__still').getBoundingClientRect(); return Math.max(box.width, box.height * 16 / 9); }, width < 861) * Math.min(dpr, 2);
            const first = width_of(loaded.find(isStill)), sizes = [780, 1280, 1920, 2560];
            assert.ok(first >= need * .8 || first === 2560 || first === Number(data.stills[data.scenes[0]].split(' ')[1]), `${width}x${height}, ${dpr} pixels for each point: painted ${Math.round(need)} pixels wide, the file has ${first}`);
            assert.ok(first <= (sizes.find(size => size >= need * .94) || 2560), `${width}x${height}: the file is not too large: ${first} for ${Math.round(need)}`);
            await page.waitForFunction(() => document.querySelector('.llv-nom__race img[src]')); // The first nomination has its race.
            const heavy = (await asked()).filter(url => width_of(url) > 780), large = Array.from(new Set(data.scenes.map((scene, i) => file(i)))).filter(file => heavy.some(url => url.includes(file)));
            assert.ok(large.length <= 2 && large.every(one => [file(0), file(1)].includes(one)), `This scene and the next one: ${large.join(' ')}`);
            const early = await page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-nom][hidden]')).filter(nom => nom.querySelector('img[src]')).map(nom => nom.dataset.llvNom));
            assert.ok(early.every(nom => nom === '1'), `Only the next nomination loads its pictures early: ${early}`);
            await done();
        }
    });

    test('a phone with 3 pixels for each point gets no picture that is too heavy', async () => {
        const widths = { still: [300, 500, 780, 1280], face: [240, 300, 400, 600, 800] };
        for (const id of [TITANIC, STREEP, FACELESS]) {
            const { page, count, go, done } = await open(id, { phone: true, dpr: 3 });
            if (count > 1) await go(1);
            await page.evaluate(() => document.querySelectorAll('.llv-later').forEach(part => part.classList.add('is-near')));
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel img, .llv-nom:not([hidden]) img')).every(img => img.currentSrc));
            const all = await page.evaluate(() => Array.from(document.images).filter(img => img.getClientRects().length && img.currentSrc && !img.closest('.llv-nom[hidden]')).map(img => {
                const box = img.getBoundingClientRect(), upright = img.matches('.is-upright') || !/tmdb/.test(img.currentSrc);
                return { src: img.currentSrc, upright, wide: Math.max(box.width, box.height * (upright ? 2 / 3 : 16 / 9)) };
            }));
            assert.ok(all.length > 10, `${id}: ${all.length} pictures`);
            all.forEach(({ src, upright, wide }) => {
                const most = widths[upright ? 'face' : 'still'].find(width => width >= wide * 2) || 1280;
                assert.ok(width_of(src) <= most, `${id}: ${Math.round(wide)} points wide, ${most} pixels are enough: ${src}`);
            });
            await done();
        }
    });

    test('the first scene is there at once, out of focus, and the next nomination is complete before it comes', async () => {
        for (const size of [{ phone: true, dpr: 3 }, {}]) {
            const { page, loaded, data, go, arrive, done } = await open(TITANIC, { ...size, held: true });
            assert.deepEqual(await page.evaluate(async () => {
                const scene = document.querySelector('.llv-show__still'), style = getComputedStyle(scene), soft = new Image();
                soft.src = style.backgroundImage.slice(5, -2);
                await soft.decode();
                return [scene.naturalWidth, soft.naturalWidth, soft.naturalHeight, style.backgroundSize, style.backgroundPosition === style.objectPosition];
            }), [0, 48, 27, 'cover', true]);
            const strip = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-reel__slice'), slice => ({ src: slice.querySelector('img').src, color: getComputedStyle(slice, '::before').backgroundColor })));
            assert.ok(strip.length === 14 && strip.every(slice => /^rgb\(/.test(slice.color)), 'Each slice stands there in a color');
            assert.equal(new Set(strip.map(slice => slice.color)).size, new Set(data.scenes.map((scene, i) => file_of(data, i))).size, 'It is the color of its own scene');
            assert.deepEqual(strip.filter(slice => loaded.includes(slice.src)), [], 'The pictures of the strip wait for the scene');
            arrive();
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel__slice img')).every(img => img.complete && img.naturalWidth && img.getClientRects().length));
            const next = () => page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-nom="1"] img'), img => ({ src: img.src, here: img.complete && img.naturalWidth > 0, painted: Math.max(img.getBoundingClientRect().width, img.dataset.llvStill || img.matches('.llv-band__picture img:not(.is-upright)') ? img.getBoundingClientRect().height * 16 / 9 : 0) })));
            await page.waitForFunction(() => { const all = Array.from(document.querySelectorAll('[data-llv-nom="1"] img')); return all.length > 4 && all.every(img => img.src && img.complete); });
            const before = await next();
            await go(1);
            const after = await next();
            assert.deepEqual(after.map(img => img.src), before.map(img => img.src));
            after.filter(img => img.painted).forEach(img => assert.ok(img.here && width_of(img.src) >= img.painted * Math.min(size.dpr || 1, 2) * .9, `The file fits its frame: ${JSON.stringify(img)}`));
            await done();
        }
    });

    test('everything stands at its place before the script comes', async () => {
        const sizes = [{ phone: true }, { width: 820, height: 1100 }, { width: 1280, height: 800 }, { phone: true, width: 874, height: 292 }];
        for (const id of [TITANIC, STREEP, WILLIAMS, ONE_STILL, ONE_NOMINATION, POSTER, BARE, HONOR, STUDIO, FACT]) {
            for (const size of slow ? sizes.slice(0, 1) : sizes) {
                const places = [];
                for (const script of [false, true]) {
                    const { page, done } = await open(id, { ...size, script });
                    await page.waitForFunction(() => !document.querySelector('.llv-show:not(.is-lit)') || !window.LunaraLedgerAtlas);
                    places.push(await page.evaluate(() => Array.from(document.querySelectorAll('h1, h2, h3, p, .llv-show__screen, .llv-show__way, .llv-reel__label, .llv-band__item, .llv-part, .llv-onward__item')).filter(part => part.getClientRects().length && getComputedStyle(part).visibility !== 'hidden').map(part => {
                        const box = part.getBoundingClientRect(), slides = part.matches('.llv-reel__label'); // The slice of the nomination on the stage opens.
                        return [part.className.replace(' is-near', '') || part.nodeName, ...(slides ? [box.top] : [box.left, box.top, box.width, box.height]).map(Math.round), part.textContent.trim().slice(0, 24)].join(' ');
                    })));
                    await done();
                }
                assert.ok(places[0].length > 5);
                assert.deepEqual(places[1], places[0], `${id}, ${JSON.stringify(size)}`);
            }
        }
    });

    test('nothing stands behind the camera of a phone that lies on its side', async () => {
        for (const id of slow ? [TITANIC, STREEP] : [TITANIC, STREEP, WILLIAMS, ONE_STILL, ONE_NOMINATION, POSTER, BARE, HONOR, STUDIO, REMARK, FACT]) {
            for (const [width, height] of slow ? [[874, 292], [844, 340]] : [[874, 292], [956, 320], [844, 340]]) {
                const { page, count, go, done } = await open(id, { phone: true, width, height, camera: CAMERA });
                for (const index of count > 1 ? [0, 1] : [0]) {
                    if (index) await go(index);
                    assert.deepEqual(await behind(page), [], `${id}, nomination ${index}, ${width}x${height}`);
                }
                await done();
            }
        }
    });

    test('a phone on its side shows nearly the whole scene, with the words beside it', async () => {
        for (const id of [TITANIC, STREEP, ONE_NOMINATION]) {
            for (const [width, height] of [[667, 331], [740, 320], [844, 340], [956, 320]]) {
                const { page, done } = await open(id, { phone: true, width, height });
                const [scene, words, shows, above] = await page.evaluate(() => {
                    const img = document.querySelector('.llv-show__scene .llv-show__still'), box = img.closest('.llv-show__scene').getBoundingClientRect(), own = img.getBoundingClientRect(), high = own.width * 9 / 16;
                    const top = (own.height - high) * parseFloat(getComputedStyle(img).objectPosition.split(' ')[1]) / 100; // The upper edge of the whole picture, from the box of its image.
                    return [box, document.querySelector('.llv-nom:not([hidden]) .llv-nom__words').getBoundingClientRect(), Math.min(box.height, high) / high, (box.top - own.top - top) / high];
                });
                assert.ok(shows > .55 && above < .1, `${id}, ${width}x${height}: ${Math.round(shows * 100)} % of the height shows, and ${Math.round(above * 100)} % is cut above it`);
                assert.ok(words.top < scene.bottom && words.right < scene.left + scene.width * .4, `${id}, ${width}x${height}: the words stand beside the scene, not below it`);
                await done();
            }
        }
    });

    test('the words never cover the main thing of a scene, and a phone shows the whole scene', async () => {
        for (const id of [TITANIC, STREEP]) {
            for (const [width, height] of [[1440, 900], [844, 340], [390, 664]]) {
                const { page, count, go, done } = await open(id, { phone: width < 900, width, height });
                let moved = 0;
                for (let index = 0; index < count; index++) {
                    if (index) await go(index);
                    const [file, words, scene, own, from] = await page.evaluate(() => {
                        const img = document.querySelector('.llv-show__scene.is-live .llv-show__still'), box = img.closest('.llv-show__scene').getBoundingClientRect(), style = getComputedStyle(img);
                        return [(img.currentSrc || img.src).split('/').pop().slice(0, 8), document.querySelector('.llv-nom:not([hidden]) .llv-nom__words').getBoundingClientRect().right, [box.left, box.right], [img.getBoundingClientRect().left, img.offsetWidth, img.offsetHeight], parseFloat(style.objectPosition) / 100];
                    });
                    if (width < 600) {
                        assert.ok(scene[0] <= 1 && scene[1] >= width - 1, `${id}, nomination ${index}: the phone shows ${file} from ${scene[0]} to ${scene[1]}`);
                        continue;
                    }
                    const wide = Math.max(own[1], own[2] * 16 / 9), main = own[0] + (own[1] - wide) * from + wide * (points[file] || .5);
                    assert.ok(main > words + width * .05, `${id}, nomination ${index}, ${width}x${height}: the main thing of ${file} stands at ${Math.round(main)}, and the words end at ${Math.round(words)}`);
                    moved += scene[1] > width + 1 ? 1 : 0;
                }
                assert.ok(width < 600 || moved > 0, `${id}, ${width}x${height}: the example has a scene that moves`);
                await done();
            }
        }
    });

    test('a small card shows the main thing of its scene: a face, or the ship', async () => {
        for (const size of [{ phone: true }, {}]) {
            const { page, count, go, done } = await open(TITANIC, size), far = [];
            for (let index = 0; index < count; index++) {
                await go(index);
                const cards = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-reel__slice img, .llv-nom:not([hidden]) .llv-band__picture img:not(.is-upright)')).map(img => {
                    const box = img.getBoundingClientRect(), shows = Math.min(1, box.width / (box.height * 16 / 9));
                    return [(img.currentSrc || img.src).split('/').pop().slice(0, 8), shows, (1 - shows) * parseFloat(getComputedStyle(img).objectPosition) / 100];
                }));
                assert.ok(cards.length >= count);
                for (const [file, shows, from] of cards) {
                    const main = points[file] || .5;
                    assert.ok(main > from && main < from + shows, `${file}: the main thing stands at ${main}, and the card shows ${from.toFixed(2)} to ${(from + shows).toFixed(2)}`);
                    if (main < (1 - shows) / 2 || main > (1 + shows) / 2) far.push(file);
                }
            }
            assert.ok(far.length > 5, `The middle of a scene does not hold them all: ${far.length}`);
            await done();
        }
    });

    test('the words are clear, also beside a scene that is completely white', async () => {
        for (const id of [TITANIC, STREEP]) {
            for (const [width, height] of [[1280, 800], [874, 292], [844, 340], [667, 331]]) {
                const { page, count, go, done } = await open(id, { phone: height < 400, width, height, camera: height < 400 ? CAMERA : 0, scenes: '#ffffff' }), ends = [];
                // The lines that go farthest into the scene are the test.
                for (let index = 0; index < count; index++) {
                    if (index) await go(index);
                    ends.push([index, await page.evaluate(() => { const range = document.createRange(); range.selectNodeContents(Array.from(document.querySelectorAll('[data-llv-nom]')).find(nom => !nom.hidden).querySelector('.llv-nom__words')); return Math.max(...Array.from(range.getClientRects(), line => line.right)); })]);
                }
                for (const [index] of ends.sort((a, b) => b[1] - a[1]).slice(0, 3)) {
                    await go(index);
                    assert.deepEqual(await faint(page, '.llv-show__head :is(.llv-trail, h1, .llv-show__tally), .llv-nom:not([hidden]) .llv-nom__words > :is(p, h2), .llv-nom:not([hidden]) .llv-nom__words a'), [], `${id}, nomination ${index}, ${width}x${height}`);
                }
                // The names of two rivals stand on their scenes.
                for (const scene of await page.locator('.llv-duel__picture').all()) {
                    await scene.evaluate(node => node.scrollIntoView({ block: 'end', behavior: 'instant' }));
                    assert.deepEqual(await faint(page, '.llv-duel__name, .llv-duel__film'), [], `${id}, face to face, ${width}x${height}`);
                }
                await done();
            }
        }
    });

    test('the strip never goes away at the start: each picture comes up out of the color of its slice', async () => {
        const { page, hold, arrive, rest, done } = await open(TITANIC, { still: false, held: true });
        const look = () => page.evaluate(() => Array.from(document.querySelectorAll('.llv-reel__link')).map(link => {
            const slice = link.querySelector('.llv-reel__slice'), img = slice.querySelector('img');
            const whole = [slice, link.querySelector('.llv-reel__bar'), link.querySelector('.llv-reel__label')].every(part => { const style = getComputedStyle(part); return part.getBoundingClientRect().height > 0 && style.clipPath === 'none' && style.opacity === '1' && style.transform === 'none'; });
            return [whole, img.getClientRects().length > 0 && getComputedStyle(img).clipPath];
        }));
        assert.ok((await look()).every(([whole, img]) => whole && !img), 'The colors stand there alone');
        arrive();
        const release = hold(); // The scene comes now, and the pictures of the strip later.
        await page.waitForFunction(() => document.querySelector('.llv-show.is-lit'));
        const waiting = await look();
        assert.ok(waiting.every(([whole, img]) => whole && /^inset\(100%/.test(img)), `No picture shows a part of itself: ${JSON.stringify(waiting)}`);
        release();
        await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel__slice img')).every(img => img.complete && img.naturalWidth && img.getAnimations().every(motion => motion.playState === 'running')));
        assert.ok((await look()).every(([whole]) => whole), 'The colors stay below them');
        await rest();
        assert.ok((await look()).every(([whole, img]) => whole && img === 'none'), 'Then all pictures stand there');
        await done();
    });

    test('pictures below the race wait for the first look, and nothing moves when they come', async () => {
        for (const id of [TITANIC, STREEP]) {
            for (const size of [{ phone: true }, {}]) {
                const { page, loaded, arrive, done } = await open(id, { ...size, held: true });
                const below = await page.evaluate(() => { // A face can stand in the strip too. Then it is there already.
                    const above = new Set(Array.from(document.images).filter(img => !img.closest('.llv-later')).map(img => img.src));
                    return Array.from(document.querySelectorAll('.llv-later img[src]'), img => img.src).filter(url => !above.has(url));
                });
                assert.ok(below.length > 2, 'There are other pictures below the race');
                assert.deepEqual(below.filter(url => loaded.includes(url)), [], `${id}: the scene, the strip and the race come first`);
                const high = await page.evaluate(() => document.documentElement.scrollHeight);
                arrive();
                for (let end = false; !end;) {
                    end = await page.evaluate(() => { scrollBy(0, innerHeight * .8); return scrollY + innerHeight > document.documentElement.scrollHeight - 2; });
                    await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-later img[src]')).filter(img => { const box = img.closest('li, a').getBoundingClientRect(); return box.top < innerHeight && box.bottom > 0; }).every(img => img.complete && img.naturalWidth && img.getClientRects().length));
                }
                assert.equal(await page.evaluate(() => document.documentElement.scrollHeight), high, `${id}: nothing moved`);
                await done();
            }
        }
        const { page, done } = await open(ONE_NOMINATION);
        assert.equal(await page.locator('.llv-later').count(), 0, 'With 1 nomination these parts begin in the first screen');
        await done();
    });

    test('a tap on a slice brings its nomination: the words, the scene, the race and an address', async () => {
        for (const size of [{ phone: true }, {}]) {
            const { page, file, words, go, done } = await open(TITANIC, size);
            const names = await page.locator('[data-llv-go]').evaluateAll(all => all.map(slice => slice.querySelector('.llv-sr').textContent));
            const costumes = names.indexOf('Costume Design. Won');
            assert.ok(costumes > 0);
            await go(costumes);
            assert.equal(await words(), 'Costume Design');
            assert.equal(await page.locator('[data-llv-go][aria-current="true"]').getAttribute('data-llv-go'), String(costumes));
            assert.equal(await page.textContent('[data-llv-spoken]'), 'Costume Design. Won', 'A screen reader hears it');
            assert.ok(page.url().endsWith('#oscar-costume-design'), 'The address names the nomination');
            assert.equal(await page.evaluate(() => window.history.length), 2, 'The way back leaves the page with one step'); // about:blank and the page
            assert.equal(await page.evaluate(() => window.scrollY), 0, 'The page stays where it is');
            const scene = await page.evaluate(() => { const all = document.querySelectorAll('.llv-show__scene'); return all[all.length - 1].querySelector('img').src; });
            assert.ok(scene.includes(file(costumes)), 'The scene is the one of this race');
            await page.waitForFunction(() => { const race = document.querySelectorAll('[data-llv-nom]:not([hidden]) .llv-nom__race img'); return race.length === 5 && Array.from(race).every(img => img.naturalWidth); });
            assert.deepEqual(await faults(page), []);
            await done();
        }
    });

    test('arrows, keys and buttons go through all nominations, and around the ends', async () => {
        const { page, count, stands, done } = await open(TITANIC);
        await page.click('[data-llv-turn="1"]');
        await stands(1);
        await page.click('[data-llv-turn="-1"]');
        await page.click('[data-llv-turn="-1"]');
        await stands(count - 1);
        await page.locator('[data-llv-go]').nth(count - 1).focus();
        for (const [key, index] of [['ArrowRight', 0], ['ArrowRight', 1], ['ArrowLeft', 0]]) {
            await page.keyboard.press(key);
            await stands(index);
            assert.equal(await page.evaluate(() => document.activeElement.dataset.llvGo), String(index), 'The focus goes with it');
        }
        await done();
    });

    test('the strip stands still while the words change', async () => {
        for (const id of [TITANIC, STREEP, STUDIO]) {
            for (const size of [{ phone: true }, {}, { width: 1366, height: 650 }]) {
                const { page, count, done } = await open(id, size);
                const moved = await page.evaluate(() => {
                    const noms = Array.from(document.querySelectorAll('[data-llv-nom]')), was = noms.findIndex(nom => !nom.hidden), top = () => Math.round(document.querySelector('.llv-show__way').getBoundingClientRect().top), start = top();
                    const all = noms.map((nom, i) => { noms.forEach((other, k) => { other.hidden = k !== i; }); return nom.classList.contains('is-tall') ? 0 : Math.abs(top() - start); });
                    noms.forEach((nom, i) => { nom.hidden = i !== was; });
                    return all.filter(way => way > 1);
                });
                assert.ok(moved.length <= count * .03, `${id}, ${JSON.stringify(size)}: the strip moves ${moved.length} times: ${moved}`);
                await done();
            }
        }
    });

    test('every nomination has room for its words, on a phone and on a computer', async () => {
        for (const id of [TITANIC, STREEP, ONE_STILL, REMARK, HONOR, FACELESS]) {
            for (const [width, height] of slow ? [[390, 664], [667, 331]] : [[320, 568], [390, 664], [667, 331], [844, 340], [874, 292], [1024, 700], [1366, 620]]) {
                const { page, count, done } = await open(id, { phone: width < 760 || height < 400, width, height });
                for (let index = 0; index < count; index++) {
                    await page.evaluate(index => document.querySelectorAll('[data-llv-nom]').forEach((nom, i) => { nom.hidden = i !== index; }), index);
                    assert.deepEqual(await faults(page), [], `${id}, ${width}x${height}, nomination ${index}`);
                }
                await done();
            }
        }
    });

    test('a finger moves through the strip as through a film', async () => {
        const { page, data, file, stands, words, pass, done } = await open(STREEP, { phone: true, still: false, dpr: 3 });
        await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel img')).every(img => img.complete));
        const strip = await place(page, '.llv-reel'), count = data.scenes.length, y = strip.top + strip.height / 2;
        const touch = (type, x) => page.evaluate(([type, x, y]) => (type === 'pointerdown' ? document.elementFromPoint(x, y) : window).dispatchEvent(new PointerEvent(type, { bubbles: true, isPrimary: true, pointerId: 5, pointerType: 'touch', clientX: x, clientY: y })), [type, x, y]);
        const middle = index => strip.left + strip.width * (index + .5) / count;
        const first = await words();
        await touch('pointerdown', middle(2));
        await touch('pointermove', middle(2) + 3);
        assert.equal(await words(), first, 'A finger that only shakes changes nothing');
        for (const index of [6, 12, count - 1, 9]) {
            await touch('pointermove', middle(index));
            await stands(index);
            assert.ok(Math.abs((await place(page, '.llv-reel')).top - strip.top) < 1, 'The strip does not move away from the finger');
            assert.equal(await page.locator('[data-llv-nom]:not([hidden]) .llv-nom__race img[src]').count(), 0, 'The race waits until the finger rests');
            assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-nom]:not([hidden]) img')).filter(img => getComputedStyle(img).visibility === 'visible').length), 0, 'A face that did not come yet shows no empty frame');
        }
        await pass(200);
        await page.waitForFunction(() => document.querySelector('[data-llv-nom]:not([hidden]) .llv-nom__race img[src]')); // The finger is still down.
        assert.equal(await page.locator('[data-llv-nom] img[src]').count(), await page.locator('[data-llv-nom]:not([hidden]) img[src], :is([data-llv-nom="1"], [data-llv-nom="2"]) img[src]').count(), 'The nominations under a quick finger load nothing'); // The first one, and the next one, were there before.
        assert.ok(!page.url().includes('#'), 'Under a finger the address stays as it is');
        await touch('pointerup', middle(9));
        assert.equal(await page.evaluate(() => location.hash), await page.evaluate(() => '#' + document.querySelector('[data-llv-nom="9"]').id), 'A link that the reader copies now opens this nomination');
        await page.waitForFunction(key => { const all = document.querySelectorAll('.llv-show__scene .llv-show__still'); const last = all[all.length - 1]; return last.src.includes(key) && !last.src.includes('/w300/') && !last.src.includes('/w500/'); }, file(9));
        assert.equal(await page.locator('.is-playing').count(), 0, 'The page stopped to turn by itself');
        assert.equal(await page.evaluate(() => getComputedStyle(document.querySelector('.llv-reel')).touchAction), 'pan-y pinch-zoom', 'Up and down still scroll the page, and 2 fingers still make it larger');
        await done();
    });

    test('a finger that goes sideways over the scene pulls the next one in', async () => {
        const { page, data, stands, words, rest, done } = await open(TITANIC, { phone: true, still: false });
        const screen = await place(page, '.llv-show__screen'), y = screen.top + screen.height / 2;
        const send = (type, x, dy = 0) => page.evaluate(([type, x, y]) => document.querySelector('[data-llv-screen]').dispatchEvent(new PointerEvent(type, { bubbles: true, isPrimary: true, pointerId: 7, pointerType: 'touch', clientX: x, clientY: y })), [type, x, y + dy]);
        const left = what => page.evaluate(what => { const node = document.querySelector(what); return node ? Math.round(node.getBoundingClientRect().left) : null; }, what);
        await send('pointerdown', 300);
        await send('pointermove', 200);
        assert.equal(await left('.is-beside'), 290, 'The next scene comes with the finger');
        await send('pointermove', 280);
        await page.waitForTimeout(80); // A slow finger that turns back.
        await page.clock.runFor(500);
        await send('pointercancel', 280);
        await rest();
        await page.waitForFunction(() => !document.querySelector('.is-beside'));
        assert.equal(await words(), 'Best Picture', 'A finger that goes back changes nothing');
        await send('pointerdown', 300);
        for (const x of [260, 180, 120]) await send('pointermove', x);
        await send('pointerup', 120);
        await stands(1);
        await rest();
        await page.waitForFunction(() => document.querySelectorAll('.llv-show__scene').length === 1);
        assert.equal(await left('.llv-show__scene'), 0, 'It fills the screen');
        assert.ok(page.url().endsWith('#oscar-best-director'));
        // The other way, and from the edge of the phone: that is the way back of the browser.
        await send('pointerdown', 100);
        for (const x of [140, 220, 300]) await send('pointermove', x);
        await send('pointerup', 300);
        await stands(0);
        await rest();
        await send('pointerdown', 10);
        for (const x of [60, 200, 330]) await send('pointermove', x);
        await send('pointerup', 330);
        assert.equal(await words(), 'Best Picture');
        assert.equal(data.scenes.length, 14);
        await done();
    });

    test('by itself the page turns to the next nomination, and the first touch stops it', async () => {
        const { page, stands, pass, rest, words, done } = await open(TITANIC, { still: false });
        await page.waitForFunction(() => document.querySelector('.llv-show.is-playing'));
        await page.evaluate(() => new Promise(resolve => new IntersectionObserver(([entry], io) => { if (entry.isIntersecting) { io.disconnect(); resolve(); } }, { threshold: .4 }).observe(document.querySelector('[data-llv-screen]'))));
        await page.waitForTimeout(100);
        await pass(5300);
        await stands(1);
        await pass(5300);
        await stands(2);
        assert.ok(!page.url().includes('#'), 'The address changes only when the visitor asks for something');
        await rest();
        await page.click('[data-llv-play]');
        assert.equal(await page.getAttribute('[data-llv-play]', 'aria-label'), 'Play');
        await pass(20000);
        assert.equal(await words(), 'Best Actress');
        await page.click('[data-llv-play]');
        await stands(3);
        assert.equal(await page.getAttribute('[data-llv-play]', 'aria-label'), 'Pause');
        await page.locator('[data-llv-go]').nth(7).click();
        await stands(7);
        await pass(20000);
        await stands(7);
        await page.click('[data-llv-play]');
        await stands(8);
        assert.equal(await page.evaluate(() => location.hash), await page.evaluate(() => '#' + document.querySelector('[data-llv-nom="8"]').id), 'An address that names a nomination goes on with the page');
        await done();
    });

    test('the way back shows the nomination and the place that the visitor left', async () => {
        // The page came to the next nomination by itself, or the visitor chose one that has a longer race.
        for (const [id, chosen] of [[STREEP, 0], [TITANIC, 13]]) {
            for (const size of [{ phone: true }, {}]) {
                const { page, stands, words, go, done } = await open(id, { ...size, still: false, stopped: false });
                const shown = () => page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-nom]')).findIndex(nom => !nom.hidden));
                const first = await shown(), index = chosen || first + 1;
                if (chosen) await go(chosen);
                await stands(index);
                const title = await words(), link = page.locator('.llv-later li a').last();
                await link.scrollIntoViewIfNeeded();
                const place = await page.evaluate(() => scrollY);
                await link.click();
                await page.waitForURL(url => !url.pathname.endsWith(`${id}/`));
                assert.deepEqual([await page.evaluate(() => scrollY), await shown()], [0, first], 'Another page starts at its own beginning');
                await page.goBack();
                await stands(index);
                await page.waitForLoadState('load'); // Until then the browser itself can put the page to a place.
                assert.equal(await words(), title);
                const now = await page.evaluate(() => scrollY);
                assert.ok(place > 300 && Math.abs(now - place) < 3, `${id}: the page stands where it was: ${place} and ${now}`);
                assert.equal(await page.getAttribute('[data-llv-play]', 'aria-label'), 'Play');
                assert.equal(await page.locator('.llv-show.is-playing').count(), 0, 'It does not start again by itself');
                await done();
            }
        }
    });

    test('with less motion nothing turns by itself, and nothing slides', async () => {
        const { page, go, pass, words, done } = await open(TITANIC);
        await pass(30000);
        assert.equal(await words(), 'Best Picture');
        await go(5);
        assert.equal(await page.evaluate(() => document.getAnimations().filter(animation => animation.playState === 'running').length), 0);
        assert.equal(await page.locator('.llv-show__scene').count(), 1);
        await done();
    });

    test('an address opens its nomination, and the page does not jump', async () => {
        for (const still of [true, false]) {
            const { page, words, pass, done } = await open(TITANIC, { hash: '#oscar-visual-effects', still, phone: true });
            await page.waitForFunction(() => location.hash === '#oscar-visual-effects' && !document.querySelector('#oscar-visual-effects').hidden);
            assert.equal(await words(), 'Visual Effects');
            assert.equal(await page.evaluate(() => window.scrollY), 0, 'The name and the scene stay on the screen');
            await pass(20000);
            assert.equal(await words(), 'Visual Effects', 'It stays until the visitor goes on');
            assert.equal(await page.getAttribute('[data-llv-play]', 'aria-label'), 'Play', 'The button says what a tap does');
            await done();
        }
        const { words, done } = await open(TITANIC, { hash: '#oscar-no-such-race' });
        assert.equal(await words(), 'Best Picture');
        await done();
    });

    test('without the script every nomination stands on the page, and the strip leads to it', async () => {
        const { page, count, done } = await open(TITANIC, { javaScript: false });
        assert.equal(await page.locator('.llv-show__still').isVisible(), true);
        for (let index = 0; index < count; index++) assert.equal(await page.locator('.llv-nom__title').nth(index).isVisible(), true, `Nomination ${index}`);
        assert.equal(await page.locator('[data-llv-player]').isVisible(), false, 'A button that can do nothing is not there');
        await page.locator('[data-llv-go]').nth(10).click();
        assert.ok(page.url().includes('#oscar-'));
        await done();
    });

    test('a film with one still: the slices show the people, and the camera looks at another part of the scene', async () => {
        const { page, count, go, done } = await open(ONE_STILL, { still: false });
        assert.ok(await page.locator('.llv-reel__item.is-face img').count() > count / 2, 'Faces stand on the strip');
        const looks = new Set();
        for (const index of [1, 2, 3]) {
            await go(index);
            looks.add(await page.evaluate(() => document.querySelector('.llv-show__scene:last-child .llv-show__still').style.transform));
        }
        assert.equal(looks.size, 3);
        assert.equal(await page.locator('.llv-show__scene').count(), 1, 'It is one and the same picture');
        await done();
    });

    test('one nomination: no strip and no buttons, and the race stands in their place', async () => {
        for (const id of [ONE_NOMINATION, FACELESS, HONOR]) {
            for (const [width, height] of [[390, 664], [1280, 720]]) {
                const { page, count, done } = await open(id, { phone: width < 760, width, height });
                assert.equal(count, 1);
                assert.equal(await page.locator('.llv-reel, [data-llv-player]').count(), 0);
                assert.deepEqual(await faults(page), [], `${id}, ${width}x${height}`);
                if (id !== HONOR) {
                    const race = await place(page, '.llv-nom__race');
                    assert.ok(race.top < height && race.height > 100, `${id}, ${width}x${height}: the race begins on the first screen: ${race.top}`);
                    await page.waitForFunction(() => document.querySelector('.llv-nom__race img').naturalWidth);
                }
                await done();
            }
        }
    });

    test('under the mouse a rival opens and shows the scene of the film', async () => {
        const { page, data, go, pass, done } = await open(STREEP, { still: false });
        await go(3);
        const rival = page.locator('[data-llv-nom]:not([hidden]) .llv-band__item[data-llv-film]').nth(1);
        const before = (await rival.boundingBox()).width;
        await rival.hover();
        await pass(200);
        await page.waitForFunction(() => document.querySelector('.is-open .llv-band__film.is-here'));
        await page.evaluate(() => document.getAnimations().forEach(animation => animation.finish()));
        assert.ok((await rival.boundingBox()).width > before * 1.3, 'It is wider now');
        assert.ok((await page.locator('.is-open .llv-band__film').getAttribute('src')).includes(data.stills[await rival.getAttribute('data-llv-film')].split(' ')[0]), 'The scene of the film');
        await page.mouse.move(5, 5);
        await page.waitForFunction(() => !document.querySelector('.llv-band__item.is-open'));
        await done();
    });

    test('face to face: a rival, and each year in which the two met', async () => {
        for (const size of [{ phone: true }, {}, { phone: true, width: 874, height: 292 }]) {
            const { page, done } = await open(STREEP, size);
            const told = () => page.locator('.llv-duel__meet:not([hidden]) .llv-duel__told').innerText();
            await page.locator('[data-ledger-duel]').scrollIntoViewIfNeeded();
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-duel__meet:not([hidden]) img')).every(img => img.naturalWidth));
            const first = await told();
            await page.locator('[data-llv-years]').evaluate(row => row.scrollIntoView({ block: 'center', behavior: 'instant' }));
            await page.locator('[data-llv-years] button').nth(1).click();
            assert.notEqual(await told(), first, 'Another year');
            const scenes = await place(page, '.llv-duel__meet:not([hidden]) .is-mine');
            assert.ok(scenes.bottom > scenes.height / 2, `The tap brings the two scenes into view: ${JSON.stringify(scenes)}`);
            assert.equal(await page.evaluate(() => document.activeElement.getAttribute('aria-pressed')), 'true', 'The focus stays on the year');
            await page.locator('[data-llv-rival]').nth(1).click();
            assert.equal(await page.locator('[data-llv-rival][aria-pressed="true"]').getAttribute('data-llv-rival'), '1');
            assert.equal(await page.locator('.llv-duel__meet:not([hidden])').count(), 1);
            const meet = await place(page, '.llv-duel__meet:not([hidden])'), years = await place(page, '[data-llv-years]'), high = size.height || (size.phone ? 664 : 800);
            assert.ok(meet.top > -meet.height / 2 && meet.top < high / 2, `The tap brings the two into view: ${JSON.stringify(meet)}`);
            if (high < 400) assert.ok(meet.top > -1 && years.bottom <= high + 1, `A phone on its side shows the scenes, the race and the years together: ${JSON.stringify([meet, years])}`);
            await page.locator('[data-llv-rival]').nth(2).focus();
            await page.keyboard.press('Space');
            assert.equal(await page.locator('[data-llv-rival][aria-pressed="true"]').getAttribute('data-llv-rival'), '2', 'The space key picks one too');
            const halves = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-duel__meet:not([hidden]) .llv-duel__half')).map(half => { const box = half.getBoundingClientRect(); return [Math.round(box.left), Math.round(box.right), Math.round(box.top)]; }));
            assert.ok(halves[0][1] - halves[1][0] < (size.width || (size.phone ? 390 : 1280)) * .12 && halves[0][2] === halves[1][2], `The two stand side by side, with a slanted cut: ${JSON.stringify(halves)}`);
            await done();
        }
    });

    test('a fact stands in large letters, with a picture of each film and person', async () => {
        for (const [id, count] of [[TITANIC, 3], [FACT, 2]]) {
            for (const size of [{ phone: true }, {}]) {
                const { page, done } = await open(id, size);
                await page.locator('.is-fact').scrollIntoViewIfNeeded();
                assert.equal(await page.locator('.is-fact .llv-band__item').count(), count);
                await page.waitForFunction(() => Array.from(document.querySelectorAll('.is-fact img')).slice(0, 2).every(img => img.naturalWidth));
                assert.ok(await page.evaluate(() => parseFloat(getComputedStyle(document.querySelector('.is-fact h2')).fontSize)) >= (size.phone ? 20 : 30));
                const words = await place(page, '.is-fact h2'), band = await place(page, '.is-fact .llv-band');
                if (id === FACT && !size.phone) assert.ok(band.left >= words.right - 1 && words.top > band.top, 'Beside 2 pictures the words stand on the left');
                else assert.ok(band.top >= words.bottom, 'The pictures stand below the words');
                await done();
            }
        }
    });

    test('a long text of the Academy is closed, and opens with a tap', async () => {
        for (const [id, invitation, length] of [[REMARK, 'Read more', 600], [STUDIO, 'Read the full citation', 200]]) {
            const { page, go, done } = await open(id, { phone: true });
            await go(await page.evaluate(words => Array.from(document.querySelectorAll('[data-llv-nom]')).findIndex(nom => nom.querySelector('details') && nom.querySelector('details').textContent.includes(words)), invitation));
            const remark = page.locator('[data-llv-nom]:not([hidden]) details.llv-nom__remark'), summary = remark.locator('summary');
            assert.ok((await summary.boundingBox()).height >= 44);
            assert.equal(await remark.locator('p').isVisible(), false);
            await summary.click();
            assert.ok((await remark.locator('p').innerText()).length > length);
            assert.deepEqual(await faults(page), []);
            await done();
        }
    });

    test('a picture that does not arrive leaves no empty frame', async () => {
        const { page, go, done } = await open(STREEP, { broken: url => !isStill(url) || width_of(url) < 780 });
        await go(4);
        await page.waitForFunction(() => !Array.from(document.querySelectorAll('[data-llv-nom]:not([hidden]) .llv-nom__race img')).some(img => img.getClientRects().length));
        assert.equal(await page.locator('[data-llv-nom]:not([hidden]) .llv-band__picture:visible').count(), 0);
        assert.equal(await page.locator('[data-llv-nom]:not([hidden]) .llv-nom__race .llv-band__name').count(), 5, 'The names stay');
        assert.equal(await page.locator('.llv-show__face:visible').count(), 0, 'Also the portrait beside the name, which failed before the script came');
        await done();
        const dark = await open(TITANIC, { broken: isStill });
        await dark.page.locator('[data-llv-go]').nth(4).click();
        assert.equal(await dark.words(), 'Cinematography', 'Also without any scene the page goes on');
        await dark.done();
    });

    test('a phone without a connection plays what it has, and gets the rest when the connection is back', async () => {
        let lost = false;
        const { page, file, words, stands, pass, rest, done } = await open(TITANIC, { phone: true, still: false, dpr: 3, broken: () => lost });
        /** The pictures in the race of the nomination on the stage: how many a visitor sees, and how many of them are there. */
        const race = () => page.evaluate(() => { const all = Array.from(document.querySelectorAll('[data-llv-nom]:not([hidden]) .llv-nom__race img')).filter(img => img.getClientRects().length); return [all.length, all.filter(img => img.naturalWidth).length]; });
        const complete = index => page.waitForFunction(index => Array.from(document.querySelectorAll(`[data-llv-nom="${index}"] .llv-nom__race img`)).every(img => img.naturalWidth), index);
        await page.waitForFunction(() => document.querySelector('.llv-show.is-playing') && Array.from(document.querySelectorAll('.llv-reel img')).every(img => img.naturalWidth));
        await complete(0);
        await complete(1);
        const names = await page.locator('.llv-nom__title').allTextContents();
        lost = true;
        const seen = [];
        for (let turn = 0; turn < 4; turn++) {
            const before = await words();
            await pass(5300);
            await until(async () => await words() !== before); // It asks for 12 lost scenes on its way, in real time.
            await rest();
            seen.push(await words());
            assert.deepEqual(await race(), [5, 5], `Each nomination that comes by itself is complete: ${await words()}`);
        }
        assert.deepEqual(Array.from(new Set(seen)).sort(), names.slice(0, 2).sort(), 'These two were there');
        await page.evaluate(() => {
            window.empty = 0;
            new MutationObserver(list => list.forEach(({ target }) => { if (!target.hidden && target.querySelector('img') && !target.matches('[data-llv-nom]')) window.empty++; })).observe(document.querySelector('.llv-entity'), { attributes: true, attributeFilter: ['hidden'], subtree: true });
        });
        for (const index of [7, 9, 7]) {
            await page.locator('[data-llv-go]').nth(index).tap();
            await pass(950);
            await stands(index);
        }
        await page.waitForFunction(() => Array.from(document.querySelectorAll('[data-llv-nom="7"] .llv-band__picture')).every(box => !box.getClientRects().length || box.querySelector('img').naturalWidth));
        assert.ok((await race())[0] < 2, 'Only the scene of Titanic is in the strip already');
        assert.equal(await page.locator('[data-llv-nom="7"] .llv-band__name:visible').count(), 5, 'The names stay, without an empty frame');
        assert.ok(/\/w(300|500)\//.test(await page.evaluate(() => document.querySelector('.llv-show__scene:last-child img:last-child').src)), 'The small scene of the slice stands in');
        assert.equal(await page.evaluate(() => window.empty), 0, 'No empty frame comes for a moment when it asks again');
        lost = false;
        await page.evaluate(() => window.dispatchEvent(new Event('online')));
        await complete(7);
        await page.waitForFunction(key => { const img = document.querySelector('.llv-show__scene:last-child img:last-child'); return img.src.includes(key) && !/\/w(300|500)\//.test(img.src); }, file(7));
        assert.deepEqual(await race(), [5, 5]);
        await complete(8);
        await done();
    });

    test('a page whose pictures all failed gets every one of them when the connection is back', async () => {
        for (const [id, sign] of [[STREEP, 'online'], [TITANIC, 'visibilitychange']]) { // Or the visitor comes back to the page.
            let lost = true;
            const { page, file, words, rest, done } = await open(id, { phone: true, still: false, broken: () => lost });
            const pictures = '.llv-show__face img, .llv-reel img, [data-llv-nom]:not([hidden]) .llv-nom__race img, .is-people img';
            const seen = () => page.evaluate(pictures => { const all = Array.from(document.querySelectorAll(pictures)).filter(img => img.getAttribute('src') && img.getClientRects().length); return [all.length, all.filter(img => img.naturalWidth).length]; }, pictures);
            await page.locator('.llv-way').scrollIntoViewIfNeeded(); // The pictures of the lower parts wait for this look.
            await page.waitForFunction(() => document.querySelector('.llv-show.is-lit') && document.querySelector('.llv-show__scene canvas') && !document.querySelector('.llv-show__scene img'));
            await until(async () => (await seen())[0] === 0);
            assert.deepEqual(await seen(), [0, 0], 'No empty frame');
            const name = await words();
            lost = false;
            await page.evaluate(sign => { scrollTo(0, 0); document.dispatchEvent(new Event(sign, { bubbles: true })); }, sign);
            const all = await page.locator(pictures).count();
            await until(async () => (await seen())[1] === all);
            assert.deepEqual(await seen(), [all, all], `${id}: every picture is there`);
            await page.waitForFunction(key => { const img = document.querySelector('.llv-show__scene:last-child img:last-child'); return img && img.naturalWidth && img.src.includes(key); }, file(await page.evaluate(() => Array.from(document.querySelectorAll('[data-llv-nom]')).findIndex(nom => !nom.hidden))));
            await rest();
            assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-reel img')).filter(img => getComputedStyle(img).clipPath.includes('100%')).length), 0, 'The strip shows them');
            assert.equal(await words(), name, 'The page waited');
            await done();
        }
    });

    test('while a scene is on its way the small one of its slice stands in, and a quick visitor gets the last one', async () => {
        const { page, file, stands, hold, pass, done } = await open(STREEP, { still: false });
        await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel img')).every(img => img.complete));
        const release = hold();
        await page.locator('[data-llv-go]').nth(8).click();
        await pass(950);
        await stands(8);
        assert.ok(/\/w(300|500)\//.test(await page.evaluate(() => document.querySelector('.llv-show__scene:last-child img').src)), 'The small picture');
        await page.locator('[data-llv-go]').nth(12).click();
        await page.locator('[data-llv-go]').nth(15).click();
        release();
        await stands(15);
        await page.waitForFunction(key => document.querySelector('.llv-show__scene:last-child img:last-child').src.includes(key), file(15));
        await page.evaluate(() => document.getAnimations().forEach(animation => animation.finish()));
        await page.waitForFunction(() => document.querySelectorAll('.llv-show__scene').length === 1);
        await done();
    });

    test('while nothing of a scene is there its own colors stand under the words, and never the scene of another film', async () => {
        // The still of her third nomination is newer than the list of colors here.
        const known = pictures_of(STREEP);
        delete known.colors[known.scenes[2]];
        const html = pages[STREEP].replace(/(<script[^>]*data-llv-pictures[^>]*>)[\s\S]*?(<\/script>)/, (all, start, end) => start + JSON.stringify(known) + end);
        const { page, data, file, words, stands, pass, rest, arrive, done } = await open(STREEP, { phone: true, still: false, held: true, html });
        // The nominations whose colors the page knows, and the one whose colors it does not know.
        const colored = Array.from(data.scenes.keys()).filter(i => i && data.colors[data.scenes[i]]), plain = data.scenes.findIndex(key => data.stills[key] && !data.colors[key]);
        const one = colored[0], far = colored[colored.length - 1], last = colored.find(i => i > one && i + 1 < far && colored.includes(i + 1) && data.scenes[i] !== data.scenes[i + 1]), after = last + 1;
        assert.ok(plain > 0 && last, 'This person has too few scenes for this test now: take another one');
        /** How far the picture on the stage is from the color of a slice, and how many scenes stand there. */
        const stage = index => page.evaluate(index => {
            const all = document.querySelectorAll('.llv-show__scene'), canvas = all[all.length - 1].querySelector('canvas');
            const color = getComputedStyle(document.querySelectorAll('.llv-reel__slice')[index]).getPropertyValue('--color').match(/\w\w/g).map(part => parseInt(part, 16));
            const pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data, sum = [0, 0, 0];
            pixels.forEach((value, at) => { if (at % 4 < 3) sum[at % 4] += value; });
            return [Math.max(...sum.map((value, at) => Math.abs(value * 4 / pixels.length - color[at]))) < 16, all.length];
        }, index);
        const alone = async number => { await rest(); await page.waitForFunction(number => document.querySelectorAll('.llv-show__scene').length === number, number); };
        await page.locator('[data-llv-go]').nth(far).tap();
        await pass(950);
        await stands(far);
        await alone(1);
        assert.deepEqual(await stage(far), [true, 1], await words());
        await page.locator('[data-llv-go]').nth(plain).tap();
        await pass(950);
        await alone(0); // Its words stand alone.
        const strip = await place(page, '.llv-reel'), screen = await place(page, '.llv-show__screen');
        const touch = (type, x, box) => page.evaluate(([type, x, y]) => (type === 'pointerdown' ? document.elementFromPoint(x, y) : window).dispatchEvent(new PointerEvent(type, { bubbles: true, isPrimary: true, pointerId: 5, pointerType: 'touch', clientX: x, clientY: y })), [type, x, box.top + box.height / 2]);
        await touch('pointerdown', strip.left + 4, strip);
        for (const index of [one, far, last]) {
            await touch('pointermove', strip.left + strip.width * (index + .5) / data.scenes.length, strip);
            assert.deepEqual(await stage(index), [true, 1], `a finger on ${await words()}`);
        }
        await touch('pointerup', strip.left, strip);
        const send = (type, x) => page.evaluate(([type, x, y]) => document.querySelector('[data-llv-screen]').dispatchEvent(new PointerEvent(type, { bubbles: true, isPrimary: true, pointerId: 7, pointerType: 'touch', clientX: x, clientY: y })), [type, x, screen.top + screen.height / 2]);
        for (const [type, x] of [['pointerdown', 300], ['pointermove', 200], ['pointermove', 90]]) await send(type, x);
        assert.deepEqual(await stage(after), [true, 2], 'The next scene comes with the finger, in its colors');
        await send('pointerup', 90);
        await stands(after);
        await rest();
        arrive();
        await page.waitForFunction(key => { const all = document.querySelectorAll('.llv-show__scene'), last = all[0].lastElementChild; return all.length === 1 && last.src && last.src.includes(key); }, file(after));
        await rest();
        await page.waitForFunction(() => !document.querySelector('.llv-show__screen canvas'));
        await done();
    });

    test('a visitor who leaves while the pictures are on their way, and comes back, gets all of them', async () => {
        const first = url => url.includes(file_of(pictures_of(TITANIC), 0));
        for (const [held, index] of [[true, 0], [url => !first(url), 0], [url => !first(url), 5]]) {
            const { page, file, pass, rest, stands, arrive, done } = await open(TITANIC, { phone: true, still: false, held });
            if (held !== true) await page.waitForFunction(() => document.querySelector('.llv-show.is-playing'));
            if (index) {
                await page.locator('[data-llv-go]').nth(index).tap();
                await pass(950);
                await stands(index);
            }
            // Safari keeps the page as it is, and drops what is still on its way. No event tells of it.
            await page.evaluate(() => window.stop());
            arrive();
            await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
            await page.waitForFunction(key => { const last = document.querySelector('.llv-show__scene:last-child').lastElementChild; return last.naturalWidth && last.src.includes(key); }, file(index));
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel img, [data-llv-nom]:not([hidden]) img')).every(img => img.naturalWidth && !img.closest('[hidden]')));
            if (!index) { // It goes on by itself, as before.
                await rest();
                await pass(5300);
                await stands(1);
            }
            await done();
        }
    });

    test('a pull that goes back while the scene is still on its way does not keep it from coming', async () => {
        const { page, file, words, stands, hold, pass, rest, done } = await open(STREEP, { phone: true, still: false, dpr: 3 });
        await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-reel img')).every(img => img.naturalWidth));
        const back = async () => {
            for (const [type, x] of [['pointerdown', 300], ['pointermove', 288], ['pointermove', 280], ['pointercancel', 280]]) await page.evaluate(([type, x]) => document.querySelector('[data-llv-screen]').dispatchEvent(new PointerEvent(type, { bubbles: true, isPrimary: true, pointerId: 7, pointerType: 'touch', clientX: x, clientY: 330 })), [type, x]);
            await rest();
        };
        for (const [index, wait] of [[14, 0], [11, 950]]) { // The first pull comes before anything of the scene is on the stage, the second one when the small picture stands there.
            const release = hold();
            await page.locator('[data-llv-go]').nth(index).tap();
            await pass(wait);
            if (wait) await stands(index);
            await back();
            await pass(950);
            await stands(index);
            release();
            await page.waitForFunction(key => { const all = document.querySelectorAll('.llv-show__scene'), last = all[all.length - 1].lastElementChild; return last.src.includes(key) && !/\/w(300|500)\//.test(last.src); }, file(index));
            await rest();
            await page.waitForFunction(() => document.querySelectorAll('.llv-show__scene').length === 1 && document.querySelectorAll('.llv-show__still').length === 1);
            assert.equal(await words(), await page.locator('.llv-nom__title').nth(index).textContent());
        }
        await done();
    });

    test('a visitor who chooses before the first scene is there gets the right scene, and then the page stands still', async () => {
        const first = url => url.includes(file_of(pictures_of(TITANIC), 0));
        for (const [name, how] of Object.entries({
            'every picture is late': {}, 'an address names it': { hash: '#oscar-film-editing' },
            'only the first scene is late': { held: first }, 'the first scene never comes': { broken: first }
        })) {
            const { page, file, words, asked, arrive, pass, go, stands, done } = await open(TITANIC, { phone: true, still: false, held: true, ...how });
            const scene = () => page.evaluate(() => document.querySelector('.llv-show__scene:last-child img:last-child').src);
            if (!how.hash) await page.locator('[data-llv-go]').nth(5).tap();
            assert.equal(await words(), 'Film Editing', `${name}: the words come at once`);
            const all = (await asked()).filter(url => isStill(url) && width_of(url) > 300); // A race shows its films in small pictures.
            if (!how.held) assert.deepEqual([5, 6].map(index => all.some(url => url.includes(file(index)))), [true, false], `${name}: its scene loads, and the next one waits for it: ${all.join(' ')}`);
            if (!how.held) arrive();
            await stands(5);
            await page.evaluate(() => document.getAnimations().forEach(animation => animation.playState === 'running' && animation.finish()));
            await page.waitForFunction(() => document.querySelectorAll('.llv-show__scene').length === 1);
            arrive();
            await page.waitForFunction(() => document.querySelector('.llv-show.is-lit') && Array.from(document.querySelectorAll('.llv-reel img')).some(img => img.naturalWidth)); // The strip has its pictures.
            assert.ok((await scene()).includes(file(5)), `${name}: ${await scene()}`);
            await pass(20000);
            assert.deepEqual([await words(), await page.getAttribute('[data-llv-play]', 'aria-label')], ['Film Editing', 'Play'], `${name}: it stays there`);
            if (how.broken) { await done(); continue; }
            await go(0);
            assert.ok(first(await scene()), `${name}: the first nomination keeps its own scene`);
            await done();
        }
    });

    test('a film without a scene shows its poster, and one without any picture its words alone', async () => {
        for (const size of [{ phone: true }, {}]) {
            const poster = await open(POSTER, size);
            assert.equal(await poster.page.locator('.llv-show.has-poster .llv-show__screen img').count() > 0, true);
            assert.deepEqual(await faults(poster.page), []);
            await poster.done();
            const bare = await open(BARE, size);
            assert.equal(await bare.page.locator('.llv-show.is-bare .llv-show__screen').evaluate(screen => screen.children.length), 0);
            assert.deepEqual(await faults(bare.page), []);
            assert.ok((await place(bare.page, '.llv-nom__title')).bottom < 664, 'The words begin at the top');
            // A rival without any picture stands as words behind the others: the film, and beside it the people.
            const words = await bare.page.locator('.llv-band-also .llv-band__link').evaluateAll(links => links.map(link => {
                link.closest('.llv-nom').hidden = false;
                const [name, more] = ['name', 'more'].map(part => link.querySelector(`.llv-band__${part}`));
                return name.offsetWidth > 20 && name.scrollWidth <= name.clientWidth + 1 && name.scrollHeight <= name.clientHeight + 1 && (!more || more.offsetLeft >= name.offsetLeft + name.offsetWidth - 1) ? '' : name.textContent;
            }));
            assert.ok(words.length > 0);
            assert.deepEqual(words.filter(Boolean), [], 'These names are cut');
            await bare.done();
        }
    });

    test('the poster of a film without a scene stays on the stage while the nominations change', async () => {
        for (const options of [{ phone: true }, {}, { phone: true, still: false }]) {
            const { page, count, go, rest, done } = await open(POSTER, options);
            const poster = () => page.locator('.llv-show__screen .llv-show__still').evaluateAll(all => all.filter(img => img.getClientRects().length).map(img => {
                const box = img.getBoundingClientRect();
                return [img.classList.contains('is-upright'), img.currentSrc, Math.round(box.left), Math.round(box.width), Math.round(box.height)];
            }));
            await rest();
            const [first, ...more] = await poster();
            assert.ok(count > 1 && first[0] && !more.length, `${POSTER} has ${count} nominations and 1 poster`);
            for (let index = 0; index < count; index++) {
                await go(index);
                await rest();
                assert.deepEqual(await poster(), [first], `Nomination ${index}, ${JSON.stringify(options)}`);
            }
            await done();
        }
    });

    test('a film of which only the poster is known shows it, and never the scene of the film before', async () => {
        for (const still of [true, false]) {
            const { page, data, go, rest, done } = await open(MIXED, { phone: true, still });
            const index = data.scenes.findIndex((key, i) => i && key && !data.stills[key] && data.stills[data.scenes[i - 1]]);
            assert.ok(index > 0, 'A film with a poster after one with a scene');
            const stage = () => page.locator('.llv-show__scene').evaluateAll(all => all.map(scene => ({ key: scene.dataset.key, poster: !!scene.querySelector('.llv-show__still.is-upright') })));
            await go(index - 1);
            await rest();
            await go(index);
            await rest();
            await page.waitForFunction(() => document.querySelectorAll('.llv-show__scene').length === 1);
            assert.deepEqual(await stage(), [{ key: data.scenes[index], poster: true }]);
            const poster = await place(page, '.llv-show__scene .llv-show__still'), screen = await place(page, '.llv-show__screen');
            assert.ok(Math.abs((poster.left + poster.right) / 2 - 195) < 1 && Math.abs(poster.bottom - poster.top - screen.bottom + screen.top) < 1 && Math.abs((poster.right - poster.left) * 1.5 - poster.bottom + poster.top) < 2, `The whole poster in the middle: ${JSON.stringify(poster)}`);
            await go(index - 1);
            await rest();
            await page.waitForFunction(() => document.querySelectorAll('.llv-show__scene').length === 1);
            assert.deepEqual(await stage(), [{ key: data.scenes[index - 1], poster: false }]);
            await done();
        }
    });

    test('a poster that did not arrive comes when the connection is back, and until then the words stand alone', async () => {
        let lost = true;
        const { page, data, pass, rest, done } = await open(MIXED, { phone: true, still: false, broken: () => lost });
        const index = data.scenes.findIndex((key, i) => i && key && !data.stills[key] && data.stills[data.scenes[i - 1]]);
        await page.locator('[data-llv-go]').nth(index).tap();
        await pass(950);
        await rest();
        await page.waitForFunction(() => !document.querySelector('.llv-show__scene'));
        lost = false;
        await page.evaluate(() => window.dispatchEvent(new Event('online')));
        await page.waitForFunction(() => { const poster = document.querySelector('.llv-show__scene .is-upright'); return poster && poster.naturalWidth; });
        await done();
    });

    test('no scene of another film stays beside a poster that does not arrive, also in the middle of a change', async () => {
        const { page, data, pass, rest, stands, done } = await open(MIXED, { phone: true, still: false, broken: url => !isStill(url) });
        const index = data.scenes.findIndex((key, i) => i > 1 && key && !data.stills[key] && data.stills[data.scenes[i - 1]]);
        await page.locator('[data-llv-go]').nth(index - 1).tap();
        await stands(index - 1); // Now it opens over the first scene, and both stand there.
        await page.locator('[data-llv-go]').nth(index).tap();
        await pass(950);
        await rest();
        await page.waitForFunction(() => !document.querySelector('.llv-show__scene'));
        await done();
    });

    test('no name is divided, and 5 faces fit a phone', async () => {
        for (const id of [TITANIC, STREEP, STUDIO]) {
            const { page, count, go, done } = await open(id, { phone: true });
            for (let index = 0; index < count; index += Math.ceil(count / 21)) {
                await go(index);
                const wrong = await page.evaluate(() => {
                    const wrong = [];
                    document.querySelectorAll('[data-llv-nom]:not([hidden]) .llv-band__name, .llv-part .llv-band__name').forEach(name => {
                        const text = name.firstChild, range = document.createRange();
                        for (const word of text.data.matchAll(/[^\s\u2013\u2014/-]+/g)) {
                            range.setStart(text, word.index);
                            range.setEnd(text, word.index + word[0].length);
                            if (new Set(Array.from(range.getClientRects()).map(line => Math.round(line.top))).size > 1) wrong.push(word[0]);
                        }
                    });
                    const band = document.querySelector('[data-llv-nom]:not([hidden]) .llv-band:not(.is-many)');
                    if (band && band.scrollWidth > band.clientWidth + 1) wrong.push(`the race is ${band.scrollWidth}px wide: ${band.innerText.replace(/\s+/g, ' ')}`);
                    return wrong;
                });
                assert.deepEqual(wrong, [], `${id}, nomination ${index + 1}`);
            }
            await done();
        }
    });

    test('60 nominations fit into the strip, with a word for each decade', async () => {
        const { page, count, go, done } = await open(WILLIAMS, { phone: true });
        assert.ok(count > 50);
        const strip = await place(page, '.llv-reel');
        assert.ok(strip.left >= -1 && strip.right <= 391);
        assert.deepEqual(await page.locator('.llv-reel__label').evaluateAll(all => all.map(label => label.textContent).filter(Boolean)), ['1960s', '1970s', '1980s', '1990s', '2000s', '2010s', '2020s']);
        assert.deepEqual(await faults(page), []);
        await go(count - 1);
        await done();
    });

    test('the page has square corners, large letters and room for a finger', async () => {
        for (const id of [TITANIC, STREEP, FACT]) {
            for (const size of [{ phone: true }, {}]) {
                const { page, done } = await open(id, size);
                await assertSquareSurfaces(page, id);
                const small = await page.evaluate(() => {
                    const wrong = [];
                    document.querySelectorAll('.llv-entity *').forEach(node => {
                        if (!node.getClientRects().length || !Array.from(node.childNodes).some(child => child.nodeType === 3 && child.data.trim()) || node.closest('.llv-sr, script, style, noscript')) return;
                        if (parseFloat(getComputedStyle(node).fontSize) < 13) wrong.push(`${node.className || node.tagName}: ${getComputedStyle(node).fontSize}`);
                    });
                    document.querySelectorAll('.llv-entity :is(button, .llv-button, .llv-link, .llv-reel__link, .llv-band__link, summary)').forEach(node => {
                        const box = node.getBoundingClientRect();
                        if (box.width && box.height < 43.5) wrong.push(`${node.className || node.tagName} is ${Math.round(box.height)}px high`);
                    });
                    return Array.from(new Set(wrong));
                });
                assert.deepEqual(small, [], `${id}, ${JSON.stringify(size)}`);
                await done();
            }
        }
    });

    test('an address that is not in the ledger leads on, with a button that is easy to read', async () => {
        for (const [fixture, id] of [['entity', 'tt0000000'], ['category', 'no-such-race'], ['ceremony', '999']]) {
            const html = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, `fixtures/ledger-${fixture}.php`), id], { encoding: 'utf8' }))[id];
            const page = await browser.newPage();
            await page.setContent(`<!doctype html><html lang="en"><head><style>${base}${css}${themeLinks}</style></head><body><main>${html}</main></body></html>`);
            assert.deepEqual(await faint(page, '.llv-actions .llv-button:not(:has(*)), .llv-actions .llv-button *'), [], fixture);
            await page.close();
        }
    });

    test('an address that is not in the ledger shows the last winners as a wall: scenes for a film, faces for a person', async () => {
        for (const id of ['tt0000000', 'nm0000000']) {
            const html = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-entity.php'), id], { encoding: 'utf8' }))[id];
            for (const [width, height, columns] of id.startsWith('tt') ? [[390, 664, 2], [844, 340, 3], [1280, 800, 4]] : [[390, 664, 3], [844, 340, 6], [1280, 800, 6]]) {
                const page = await browser.newPage({ viewport: { width, height } });
                await page.setContent(`<!doctype html><html lang="en"><head><style>${base}${css}${themeLinks}</style></head><body><main>${html}</main></body></html>`);
                const [places, wide] = await page.evaluate(() => [Array.from(document.querySelectorAll('.is-winners .llv-band__picture'), node => { const box = node.getBoundingClientRect(); return [Math.round(box.left), Math.round(box.top), box.width, box.height]; }), document.documentElement.scrollWidth - innerWidth]);
                assert.ok(places.length > 8 && places[0][1] < height && wide <= 0, `${id}, ${width}x${height}: ${places.length} pictures, the first at ${places[0]}`);
                assert.ok(places.every(([left, top, w, h], i) => left === places[i % columns][0] && top === places[i - i % columns][1] && w > width / columns - 3 && h > 60), `${id}, ${width}x${height}: ${JSON.stringify(places)}`);
                await page.close();
            }
        }
    });

    test('when the page goes away everything stops', async () => {
        const { page, pass, words, done } = await open(TITANIC, { still: false });
        await page.waitForFunction(() => document.querySelector('.llv-show.is-playing'));
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document } })));
        await pass(30000);
        assert.equal(await words(), 'Best Picture');
        assert.equal(await page.locator('.llv-show__light').count(), 0);
        await done();
    });
});
