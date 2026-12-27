/* The page of all races in a real browser. The page comes from the shipped PHP over data/oscars.csv,
 * the strips, the scripts and the stylesheets are the shipped files, and the clock is the test's own.
 * Every check is about what a visitor sees or can do. */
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
const draw = state => JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-races.php'), state], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 })).html;
// The page of today, 2 winners with another still since the strips were cut, and the morning after the next night.
const pages = { today: draw(''), changed: draw('changed'), won: draw('won') };
const read = file => fs.readFileSync(path.join(root, 'assets', file), 'utf8');
const css = read('css/ledger-live.css') + read('css/ledger-races.css');
const scripts = ['atlas', 'races'].map(name => `<script>${read(`js/ledger-${name}.js`)}</script>`).join('');
const base = 'html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3}button,input,select{font:inherit}';
// The theme colours every link gold and gives every span the font of the text, whatever a component says.
const themeLinks = 'body:not(.wp-admin) a:not(.button):not(.lunara-button):not(.aat-btn){color:#e0c481!important}span{font-family:"Tiempos Text",Georgia,"Times New Roman",serif}';
const drawing = (width, height) => `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="${width}" height="${height}" fill="#29465a"/></svg>`;

const data = JSON.parse(pages.today.match(/data-llv-data>(.*?)<\/script>/s)[1]);
const row = name => data.lines.findIndex(([[race]]) => race[0] === name);
/** What the lens must say about a winner: its year, the name, the race and the Oscars of the film, and where it leads. */
function wanted(line, index, from = data) {
    const [races, cells] = from.lines[line], [column, place, film, who = ''] = cells[index], [title, oscars] = from.films[film], [race, url, person] = races[place];
    return { words: [from.years[column], person && who ? who : title, race + (who ? `, ${person ? title : who}` : ''), oscars > 1 ? `${oscars} Oscars that night` : ''], url: `${url}#${from.years[column].slice(0, 4)}` };
}
/** The winner of a year in a line. */
const won_in = (line, year) => data.lines[line][1].findIndex(([column]) => data.years[column] === String(year));
/** The first winner with a scene in a line, from this place on. The film of any other winner has no sure frame, so its poster stands in the lens. */
const seen_in = (line, from) => data.lines[line][1].findIndex(([, , film, , scene], index) => index >= from && (scene || data.films[film][2].includes(' ')));

let browser;
before(async () => { browser = await engine.launch({ headless: true, ...(process.env.CHROME_PATH && engine.name() === 'chromium' ? { executablePath: process.env.CHROME_PATH } : {}) }); });
after(() => browser.close());

/** The file with the first cuts of a strip, and the whole strip when there is such a file for it. (likeness() asks for its own file.) */
const isStart = url => /\/races\/[\w-]+-start\.webp/.test(url), isStrip = url => { const [, race] = url.match(/\/races\/([\w-]+)-\d+\.webp(?!\?look)/) || []; return Boolean(race) && pages.today.includes(`${race}-start.webp`); };
/** How wide a picture is, from its address. */
const width_of = url => Number((url.match(/\/t\/p\/w(\d+)\//) || url.match(/[?&]resize=(\d+)/) || url.match(/[?&]w=(\d+)/) || [])[1]);
const isStill = url => url.includes('image.tmdb.org');

/**
 * Opens the page with the clock stopped. `still` asks for reduced motion: then nothing moves by itself.
 * A stopped clock also hides how the visitor came to the page, so the test of the way back runs in real time (`stopped: false`).
 * `late` says which pictures come only after release(), or after release(name) when it gives them a name.
 * `camera` is what a phone on its side takes from the left and the right.
 */
async function open(state = 'today', { phone = false, width = phone ? 390 : 1440, height = phone ? 664 : 900, dpr = 1, still = true, javaScript = true, script = true, broken = () => false, late = null, camera = 0, stopped = true } = {}) {
    const session = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dpr, reducedMotion: still ? 'reduce' : 'no-preference', javaScriptEnabled: javaScript, ...(phone ? { isMobile: true, hasTouch: true } : {}) });
    const page = await session.newPage();
    page.setDefaultTimeout(slow ? 25000 : 8000);
    const errors = [], loaded = [];
    const gates = {}, gate = name => { if (!gates[name]) { let open; gates[name] = { opens: new Promise(resolve => { open = resolve; }), open }; } return gates[name]; };
    const release = (name = 'true') => gate(name).open();
    page.on('pageerror', error => errors.push(error.message));
    if (javaScript && stopped) {
        await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
        await page.clock.pauseAt(new Date('2026-03-10T12:01:00')); // Without this the time runs on between two steps of a test. A busy machine needs seconds to come here, so the time stops a minute later.
    }
    const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Races</title><style>${base}${rules(css, camera)}${themeLinks}</style></head><body><header style="height:66px"></header><main>${pages[state]}</main>${script ? scripts : ''}</body></html>`;
    await page.route('**/*', async route => {
        const url = route.request().url();
        if (route.request().resourceType() === 'image') {
            loaded.push(url);
            const waits = late && late(url);
            if (waits) await gate(String(waits)).opens;
            if (broken(url)) return route.abort().catch(() => {});
            const strip = url.match(/\/assets\/races\/([\w-]+\.webp)/);
            if (strip) return route.fulfill({ contentType: 'image/webp', body: fs.readFileSync(path.join(root, 'assets/races', strip[1])) }).catch(() => {});
            return route.fulfill({ contentType: 'image/svg+xml', body: isStill(url) ? drawing(1280, 720) : drawing(200, 300) }).catch(() => {});
        }
        return route.request().isNavigationRequest() ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: html }) : route.abort();
    });
    await page.goto(`${site}/oscars/categories/`, { waitUntil: late ? 'domcontentloaded' : 'load' });
    const lens = () => page.evaluate(() => ({ words: ['year', 'name', 'race', 'mark'].map(part => document.querySelector(`[data-llv-${part}]`).textContent), url: document.querySelector('[data-llv-go]').href }));
    return {
        page, errors, loaded, lens, release,
        pass: ms => page.clock.runFor(ms),
        play: () => page.locator('.llv-lens__play').getAttribute('aria-label'),
        /** The place of one winner on the screen, and what stands there on top. */
        spot: (line, index) => page.evaluate(([line, index]) => {
            const cells = JSON.parse(document.querySelector('[data-llv-data]').textContent).lines[line][1], [column] = cells[index];
            const of_year = cells.filter(cell => cell[0] === column), part = of_year.indexOf(cells[index]);
            const strip = document.querySelectorAll('.llv-line__strip')[line].getBoundingClientRect(), cut = strip.width / Number(getComputedStyle(document.querySelector('.llv-weave')).getPropertyValue('--columns'));
            const box = { left: strip.left + column * cut, right: strip.left + (column + 1) * cut, top: strip.top + strip.height * part / of_year.length, bottom: strip.top + strip.height * (part + 1) / of_year.length };
            const x = (box.left + box.right) / 2, y = (box.top + box.bottom) / 2, top = document.elementFromPoint(x, y);
            return { ...box, x, y, top: box.top, on_top: top ? top.closest('.llv-lens, .llv-line__name, .llv-line__strip, .llv-weave__door')?.classList[0] || top.className : 'outside' };
        }, [line, index]),
        /** The mouse on one winner. It comes over the strips, because the lens stands on some of them. */
        point: async function (line, index) {
            const free = await this.spot(data.lines.length - 5, 60), at = await this.spot(line, index);
            await page.mouse.move(free.x, free.y);
            await page.mouse.move(at.x, at.y);
        },
        /** Runs `act` in the page, and waits until the page heard that something slid. */
        slides: (act, arg) => page.evaluate(`new Promise(done => {
            const places = () => [scrollY, ...Array.from(document.querySelectorAll('.llv-weave__film, .llv-line__strip'), one => one.scrollLeft)].join(), before = places();
            document.addEventListener('scroll', () => done(), { capture: true, once: true });
            (${act})(${JSON.stringify(arg)});
            if (places() === before) done();
        })`),
        rest: () => page.evaluate(() => document.getAnimations().forEach(animation => { try { animation.finish(); } catch { /* It has no end. */ } })),
        /** The scene in the lens, when it is complete. */
        scene: () => page.waitForFunction(() => { const shown = document.querySelector('[data-llv-screen] > :last-child'); return shown && shown.tagName === 'IMG' && shown.complete && shown.naturalWidth ? shown.currentSrc || shown.src : ''; }).then(found => found.jsonValue()),
        done: async () => { assert.deepEqual(errors, []); await session.close(); }
    };
}

/** What stands at a wrong place: names, words and the lens. And how many lines can be seen in full. */
const places = page => page.evaluate(() => {
    const wrong = [], round = Math.round;
    const lines = Array.from(document.querySelectorAll('.llv-line')), stage = document.querySelector('.llv-weave__stage').getBoundingClientRect(), lens = document.querySelector('.llv-lens').getBoundingClientRect();
    const wide = document.documentElement.scrollWidth - document.documentElement.clientWidth;
    if (wide > 0) wrong.push(`The page is ${wide}px wider than the screen`);
    const text = node => { const range = document.createRange(); range.selectNodeContents(node); return range.getBoundingClientRect(); };
    lines.forEach(line => {
        const name = line.querySelector('.llv-line__name'), box = name.getBoundingClientRect(), words = text(name.firstElementChild), strip = line.querySelector('.llv-line__strip').getBoundingClientRect();
        if (words.left < box.left - 1 || words.right > box.right + 1 || words.height > line.offsetHeight + 1) wrong.push(`"${name.textContent}" does not fit: ${round(words.width)}x${round(words.height)} in ${round(box.width)}x${line.offsetHeight}`);
        const since = line.querySelector('.llv-line__since');
        if (since && (text(since).right > strip.right + 1 || since.scrollHeight > strip.height + 1)) wrong.push(`"${since.textContent}" does not fit`);
    });
    document.querySelectorAll('.llv-lens__name, .llv-lens__race').forEach(words => { if (words.scrollHeight > words.clientHeight + 2) wrong.push(`"${words.textContent}" is cut off`); });
    const said = document.querySelector('.llv-lens__words').getBoundingClientRect(), ends = Math.max(...Array.from(document.querySelectorAll('.llv-lens__words > span')).map(part => part.getBoundingClientRect().bottom));
    if (ends > said.bottom + 1) wrong.push(`The words of the lens end ${round(ends - said.bottom)}px below it`);
    if (lens.left < stage.left - 1 || lens.right > stage.right + 1 || lens.right > innerWidth + 1) wrong.push('The lens leaves the page');
    const free = lens.left > lines[0].querySelector('.llv-line__strip').getBoundingClientRect().left || getComputedStyle(document.querySelector('.llv-lens')).position === 'absolute' || document.querySelector('.llv-weave__film').offsetLeft > 0 ? 0 : lens.bottom;
    return { wrong, lens: { left: lens.left, right: lens.right, top: lens.top, bottom: lens.bottom }, lines: lines.filter(line => { const box = line.querySelector('.llv-line__strip').getBoundingClientRect(); return box.top >= free - 1 && box.bottom <= innerHeight + 1; }).length };
});
/** The winners that the dark sheet leaves open, as the browser paints it. */
const bright = page => page.evaluate(() => {
        const sheet = document.querySelector('.llv-weave__night'), box = sheet.getBoundingClientRect(), cut = box.width / Number(getComputedStyle(document.querySelector('.llv-weave')).getPropertyValue('--columns'));
        const probe = document.createElement('div');
        sheet.appendChild(probe);
        probe.style.position = 'absolute';
        const length = (text, whole) => { const sum = Array.from(text.matchAll(/([-+]?)\s*(-?[\d.]+)(px|%)/g)); return sum.reduce((all, [, sign, value, unit]) => all + (sign === '-' ? -1 : 1) * value * (unit === '%' ? whole / 100 : 1), 0); };
        const shape = getComputedStyle(sheet).clipPath, points = shape.slice(shape.indexOf(',') + 1, -1).split(/,(?![^(]*\))/).map(point => { const [x, y] = point.trim().match(/calc\((?:[^()]|\([^()]*\))*\)|\S+/g); return [length(x, box.width), length(y, box.height)]; });
        const outline = new Path2D(), pen = document.createElement('canvas').getContext('2d');
        points.forEach(([x, y], i) => outline[i ? 'lineTo' : 'moveTo'](x, y));
        probe.remove();
        const lit = [];
        JSON.parse(document.querySelector('[data-llv-data]').textContent).lines.forEach(([, cells], line) => {
            const strip = document.querySelectorAll('.llv-line__strip')[line].getBoundingClientRect();
            cells.forEach((cell, index) => {
                const of_year = cells.filter(other => other[0] === cell[0]), part = of_year.indexOf(cell);
                if (!pen.isPointInPath(outline, (cell[0] + .5) * cut, strip.top - box.top + strip.height * (part + .5) / of_year.length, 'evenodd')) lit.push(`${line}.${index}`);
            });
        });
        return lit;
    });

/** How far the small scene in the lens is from the cut of this winner in its strip, and from the cuts beside it. */
const likeness = (page, line, index) => page.evaluate(async ([line, column]) => {
    const mean = (source, x, y, w, h) => { const canvas = document.createElement('canvas'); canvas.width = 32; canvas.height = 18; const pen = canvas.getContext('2d'); pen.drawImage(source, x, y, w, h, 0, 0, 32, 18); return Array.from({ length: 4 }, (_, i) => Array.from(pen.getImageData(i * 8, 4, 8, 10).data)).map(part => [0, 1, 2].map(c => part.filter((_, i) => i % 4 === c).reduce((a, b) => a + b, 0) / 80)); };
    const film = document.querySelectorAll('.llv-line')[line].querySelector('.llv-line__film'), at = column - Number(film.style.getPropertyValue('--at')), file = new Image();
    file.src = film.src.replace(/-\d+\.webp.*/, '-36.webp?look');
    await file.decode();
    const lens = document.querySelector('[data-llv-screen] > canvas'), shown = mean(lens, 0, 0, lens.width, lens.height);
    const far = cut => { const wanted = mean(file, cut * 36, (54 - 20.25) * .3, 36, 20.25); return Math.max(...shown.flatMap((part, i) => part.map((value, c) => Math.abs(value - wanted[i][c])))); };
    return { own: far(at), others: Math.min(...[-1, 1].filter(step => at + step >= 0).map(step => far(at + step))) };
}, [line, data.lines[line][1][index][0]]);

const apart = (a, b) => a.right <= b.left + 1 || b.right <= a.left + 1 || a.bottom <= b.top + 1 || b.bottom <= a.top + 1;

describe('page of all races', { concurrency: 4 }, () => {
    test('the first screen shows the newest winner in a scene, and its race among the others', async () => {
        const sizes = [[320, 568, 3], [390, 664, 4], [430, 739, 5], [820, 1100, 7], [844, 390, 3], [667, 375, 3], [1280, 680, 25], [1366, 650, 25], [1440, 900, 25], [1920, 940, 25], [2560, 1270, 25], [3840, 1990, 25]];
        for (const [width, height, lines] of slow ? sizes.filter(([width]) => [390, 844, 1280, 1920].includes(width)) : sizes) {
            const { page, lens, scene, done } = await open('today', { phone: width < 1000, width, height });
            assert.deepEqual(await lens(), wanted(0, 0));
            assert.ok((await scene()).endsWith(data.lines[0][1][0][4].split(' ')[0]), 'The scene is the one that was chosen for Best Picture');
            const seen = await places(page);
            assert.deepEqual(seen.wrong, [], `${width}x${height}`);
            assert.ok(seen.lines >= lines && seen.lens.bottom <= height, `${width}x${height}: ${seen.lines} strips stand on the first screen, below or beside a complete lens`);
            await done();
        }
    });

    test('a mouse shows every winner, and a click opens that year of that race', async () => {
        for (const [width, height] of slow ? [[1440, 900]] : [[1280, 680], [1920, 940]]) {
            const { page, lens, spot, done } = await open('today', { width, height });
            const all = data.lines.flatMap(([, cells], line) => cells.map((cell, index) => [line, index]));
            let last;
            for (let i = 0; i < all.length; i += slow ? 190 : 83) {
                const [line, index] = all[i], at = await spot(line, index);
                await page.mouse.move(at.x, at.y);
                last = wanted(line, index);
                assert.deepEqual(await lens(), last, `${data.lines[line][0][0][0]}, winner ${index}`);
                const [{ on_top }, { lens: box, wrong }] = [await spot(line, index), await places(page)];
                assert.equal(on_top, 'llv-weave__door', 'The cut under the mouse is a link');
                assert.ok(apart(box, at), `The lens never lies on its cut: ${JSON.stringify([box, at])}`);
                assert.deepEqual(wrong, [], `${width}x${height}, ${last.words}`);
            }
            await page.mouse.down();
            await page.mouse.up();
            await page.waitForURL(last.url);
            await done();
        }
    });

    test('2 winners of one year share a cut', async () => {
        const { page, lens, spot, done } = await open();
        const line = row('Best Actress'), first = won_in(line, 1968);
        assert.equal(data.lines[line][1][first + 1][0], data.lines[line][1][first][0]);
        for (const [index, name] of [[first, 'Katharine Hepburn'], [first + 1, 'Barbra Streisand']]) {
            const { x, y } = await spot(line, index);
            await page.mouse.move(x, y);
            assert.equal((await lens()).words[1], name);
        }
        await done();
    });

    test('until the scene is there, the cut of the same winner stands in the lens', async () => {
        // Another density of the screen means another file of the strip. The clock runs: Safari can need one more frame for a cut.
        for (const size of [{ width: 1280, height: 680 }, { width: 1440, height: 900, dpr: 2 }, { width: 2560, height: 1270, dpr: 1.5 }, { phone: true, dpr: 3 }]) {
            const opened = await open('today', { ...size, broken: isStill, stopped: false }), { page, lens, spot, done } = opened;
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-line__film')).slice(0, 4).every(film => film.complete && film.naturalWidth));
            await page.waitForFunction(() => document.querySelector('[data-llv-screen] > canvas'), null, { polling: 50 }); // The first scene did not come.
            for (const [line, from] of [[0, 0], [0, 4], [1, 5], [2, 2], [3, 6]]) {
                const index = seen_in(line, from);
                if (size.phone) {
                    const { x, y, on_top } = await spot(line, index);
                    if (on_top !== 'llv-line__strip') continue; // It lies behind the names, or outside of the screen.
                    await page.touchscreen.tap(x, y);
                } else if (index) {
                    await opened.point(line, index);
                }
                assert.deepEqual(await lens(), wanted(line, index));
                const apart = await likeness(page, line, index);
                assert.ok(apart.own < 25 && apart.own * 2 < apart.others, `${JSON.stringify(size)}, ${wanted(line, index).words}: ${JSON.stringify(apart)}`);
            }
            assert.equal(await page.locator('[data-llv-screen] > *').count(), 1);
            await done();
        }
    });

    test('a cut that the browser cannot draw yet never leaves an empty lens', async () => {
        const opened = await open('today', { broken: isStill }), { page, pass, done } = opened;
        await page.waitForFunction(() => document.querySelector('[data-llv-screen] > canvas'), null, { polling: 50 });
        // Safari draws nothing of a strip while it decodes it for the page.
        await page.evaluate(() => {
            const draw = CanvasRenderingContext2D.prototype.drawImage;
            window.decodes = true;
            CanvasRenderingContext2D.prototype.drawImage = function (source, ...places) { if (!window.decodes || !(source instanceof HTMLImageElement)) draw.call(this, source, ...places); };
            document.querySelector('[data-llv-screen] > canvas').id = 'before';
        });
        await opened.point(1, 5);
        assert.equal(await page.locator('[data-llv-screen] > #before').count(), 1, 'The cut before it stays for this moment');
        await page.evaluate(() => { window.decodes = false; });
        await pass(50);
        assert.deepEqual([await page.locator('[data-llv-screen] > *').count(), await page.locator('#before').count()], [1, 0]);
        const apart = await likeness(page, 1, 5);
        assert.ok(apart.own < 25 && apart.own * 2 < apart.others, JSON.stringify(apart));
        await done();
    });

    test('on a phone the first look needs only the newest years of each strip, and the rest comes after it', async () => {
        const starts = loaded => new Set(loaded.filter(isStart)).size, strips = loaded => new Set(loaded.filter(isStrip)).size;
        const { page, loaded, lens, play, pass, slides, release, done } = await open('today', { phone: true, dpr: 3, still: false, late: isStill });
        await page.waitForFunction(() => { const img = document.querySelector('.llv-line__film'); return img.complete && img.naturalWidth; });
        await pass(4000);
        const first = await page.locator('.llv-line__start img:not([loading="lazy"])').count();
        assert.ok(first > 3 && starts(loaded) === first && strips(loaded) === 0 && loaded.every(url => isStart(url) || isStill(url)), `Only the strips of the first screen come before the first scene: ${loaded.filter(url => !isStill(url)).join(' ')}`);
        assert.deepEqual([await lens(), await play()], [wanted(0, 0), 'Pause'], 'The lens waits too');
        release();
        await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-line')).every(line => line.getBoundingClientRect().top > innerHeight || !line.querySelector('.llv-line__start')));
        const further = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-line')).filter(line => line.getBoundingClientRect().top > innerHeight).map(line => Boolean(line.querySelector('.llv-line__start'))));
        assert.ok(further.length > 15 && further.filter(Boolean).length > further.length - 3, `The strips further down wait: ${further}`); // 2 races are too young for a second file.
        await slides(() => document.querySelectorAll('.llv-line')[16].scrollIntoView({ block: 'center' }));
        await page.waitForFunction(() => !document.querySelectorAll('.llv-line')[16].querySelector('.llv-line__start'));
        await done();
        // A hand does not wait for the first scene.
        const early = await open('today', { phone: true, late: isStill });
        await early.slides(() => { const film = document.querySelector('[data-llv-film]'); film.scrollLeft = film.scrollWidth; });
        await early.page.waitForFunction(() => { const film = document.querySelector('.llv-line > .llv-line__strip > .llv-line__film'); return film && film.complete && Math.abs(film.naturalWidth / film.naturalHeight * 1.5 - film.style.getPropertyValue('--cuts')) < 1; });
        assert.equal(await early.page.locator('.llv-line__start img[loading="lazy"]').evaluateAll(strips => strips.filter(strip => strip.naturalWidth).length), 0);
        await early.slides(() => scrollTo(0, innerHeight));
        await early.page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-line__film')).filter(strip => strip.getBoundingClientRect().top < innerHeight).every(strip => strip.naturalWidth));
        early.release();
        await early.done();
        // A computer has room for all of them.
        const computer = await open('today', { late: isStill });
        await computer.page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-line__film')).filter(img => img.getBoundingClientRect().top < innerHeight).every(img => img.naturalWidth));
        computer.release();
        await computer.done();
    });

    test('while a strip is on its way, the lens shows no scene of another film', async () => {
        // No scene arrives. On a phone the first cuts of a strip have a file of their own, and here each file waits until the test wants it.
        const late = url => isStart(url) ? (url.includes('/best-picture-') ? 'first' : 'others') : isStrip(url);
        const { page, loaded, lens, spot, slides, pass, release, done } = await open('today', { phone: true, broken: isStill, late });
        const shown = () => page.locator('[data-llv-screen] > *').count(), cut = () => page.waitForFunction(() => document.querySelector('[data-llv-screen] > canvas'), null, { polling: 50 });
        const is_of = async (line, index) => { const seen = await likeness(page, line, index); assert.ok(seen.own < 14 && seen.own < seen.others, `${wanted(line, index).words}: ${JSON.stringify(seen)}`); };
        await page.waitForFunction(() => !document.querySelector('[data-llv-screen] > img'), null, { polling: 50 });
        assert.equal(loaded.filter(isStrip).length, 0, 'The lens waits for the file that the strip shows, and asks for no other one');
        release('first');
        await cut();
        await is_of(0, 0);
        const { x, y } = await spot(1, 3);
        await page.touchscreen.tap(x, y);
        assert.deepEqual(await lens(), wanted(1, 3));
        await pass(300);
        assert.equal(await shown(), 0, 'Better no scene than a wrong one');
        release('others');
        await cut();
        await is_of(1, 3);
        await slides(() => { const film = document.querySelector('[data-llv-film]'); film.scrollLeft = (film.scrollWidth - film.clientWidth) * .6; });
        await pass(300);
        const { words } = await lens(), index = data.lines[1][1].findIndex((cell, i) => wanted(1, i).words.join() === words.join());
        assert.ok(index > 22, `${words}`);
        assert.equal(await shown(), 0, 'Its cut is not in the file of the first look');
        release();
        await cut();
        await is_of(1, index);
        await done();
    });

    test('the words of every winner fit into the lens, and nothing stands behind the camera of a phone', async () => {
        const sizes = [[320, 568], [390, 664], [667, 375], [874, 292, CAMERA], [956, 320, CAMERA], [820, 1100], [1280, 680], [1440, 900]];
        for (const [width, height, camera = 0] of slow ? [sizes[1], sizes[3]] : sizes) {
            const { page, done } = await open('today', { phone: width < 1000, width, height, camera, broken: isStill });
            const { seen, wrong } = await page.evaluate(counts => {
                const wrong = [], field = document.querySelector('.llv-lens__words'), parts = ['.llv-lens__name', '.llv-lens__race'].map(part => document.querySelector(part));
                let seen = 0;
                const check = () => {
                    const box = field.getBoundingClientRect(), high = Array.from(field.children).map(part => part.getBoundingClientRect());
                    seen++;
                    if (parts.some(part => part.scrollHeight > part.clientHeight + 2) || Math.min(...high.map(part => part.top)) < box.top - 1 || Math.max(...high.map(part => part.bottom)) > box.bottom + 1) wrong.push(parts.map(part => part.textContent).join(' | '));
                };
                document.querySelectorAll('.llv-line__name').forEach((name, line) => {
                    const key = key => name.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
                    key('Home');
                    for (let i = 0; i < counts[line]; i++) { check(); key('ArrowRight'); }
                });
                return { seen, wrong };
            }, data.lines.map(([, cells]) => cells.length));
            assert.ok(seen > 2000, `${seen} winners`);
            assert.deepEqual(wrong, [], `${width}x${height}`);
            if (camera) assert.deepEqual(await behind(page), [], `${width}x${height}: this stands behind the camera`);
            await done();
        }
    });

    test('the other Oscars of a film get a line in the strips of their races', async () => {
        const opened = await open(), { page, spot, done } = opened;
        const line = row('Cinematography'), index = won_in(line, 1997), film = data.lines[line][1][index][2];
        await opened.point(line, index);
        const marks = await page.evaluate(() => Array.from(document.querySelectorAll('.llv-weave__same')).map(mark => { const box = mark.getBoundingClientRect(); return [box.left + box.width / 2, box.top + box.height / 2].map(Math.round).join(); }));
        const others = [];
        for (const [at, [, cells]] of data.lines.entries()) for (const [i, cell] of cells.entries()) if (cell[2] === film && at !== line) { const place = await spot(at, i); others.push([place.x, place.y].map(Math.round).join()); }
        assert.equal(others.length, 10, 'Titanic won 11 Oscars');
        assert.deepEqual(marks.sort(), others.sort());
        await done();
    });

    test('by itself the lens goes back through the decades, and then it rests at the newest winner', async () => {
        for (const phone of [false, true]) {
            const { page, lens, pass, play, done } = await open('today', { phone, still: false });
            assert.equal(await play(), 'Pause');
            await pass(2700);
            assert.equal((await lens()).words[0], '2025', 'The newest winner has its time');
            const years = ['2025'], top = await page.evaluate(() => scrollY);
            for (let turn = 0; turn < 600 && await play() === 'Pause'; turn++) {
                await page.waitForTimeout(4);
                await pass(180);
                const { words } = await lens();
                if (years[years.length - 1] !== words[0]) years.push(words[0]);
                assert.equal(await page.evaluate(() => scrollY), top, 'The page stays where it is');
            }
            assert.equal(years.length, 13, years.join());
            assert.deepEqual(years.slice(1, -1).map(year => year.slice(0, 3)), ['202', '201', '200', '199', '198', '197', '196', '195', '194', '193', '192'], 'One film of each decade');
            assert.equal(years[years.length - 1], '2025');
            await pass(30000);
            assert.equal((await lens()).words[0], '2025', 'It does not begin again');
            await page.click('.llv-lens__play');
            assert.equal(await play(), 'Pause');
            for (let turn = 0; turn < 40 && (await lens()).words[0] === '2025'; turn++) { await page.waitForTimeout(4); await pass(100); }
            assert.equal((await lens()).words[0], years[1], 'Play begins again');
            await done();
        }
    });

    test('the first use stops it, and a mouse on the lens makes it wait', async () => {
        const { page, lens, spot, pass, play, done } = await open('today', { still: false });
        const { x, y } = await page.evaluate(() => { const box = document.querySelector('.llv-lens').getBoundingClientRect(); return { x: box.left + 60, y: box.top + 60 }; });
        await page.mouse.move(x, y);
        await pass(20000);
        assert.deepEqual(await lens(), wanted(0, 0), 'Whoever reads the lens keeps it');
        const at = await spot(8, 40);
        await page.mouse.move(at.x, at.y);
        assert.equal(await play(), 'Play');
        await page.mouse.move(at.x, 5);
        await pass(20000);
        assert.deepEqual(await lens(), wanted(8, 40), 'It does not go on by itself');
        await done();
    });

    test('with reduced motion nothing moves by itself, and a scene changes at once', async () => {
        const opened = await open(), { page, lens, scene, pass, done } = opened;
        assert.equal(await page.locator('.llv-lens__play').count(), 0);
        await pass(60000);
        assert.deepEqual(await lens(), wanted(0, 0));
        const line = row('Cinematography'), index = won_in(line, 2010), [, , film, , own] = data.lines[line][1][index];
        await opened.point(line, index);
        await pass(100);
        await page.waitForFunction(still => document.querySelector('[data-llv-screen]').children.length === 1 && document.querySelector('[data-llv-screen] img')?.src.endsWith(still), (own || data.films[film][2]).split(' ')[0]);
        assert.ok(await scene());
        assert.equal(await page.evaluate(() => document.getAnimations().filter(animation => animation.playState === 'running' && animation.effect.getComputedTiming().duration > 100).length), 0);
        await done();
    });

    test('a button lights up the Oscars of one film or one person, and leaves the others in the dark', async () => {
        for (const phone of [false, true]) {
            const at = await open('today', { phone }), { page, lens, pass, done } = at;
            let on;
            for (const name of ['Titanic', 'Walt Disney', 'Reviewed on Lunara Film', 'Edith Head']) {
                const button = page.locator('[data-llv-light]').filter({ hasText: name });
                await button.click();
                await pass(900);
                assert.equal(await button.getAttribute('aria-pressed'), 'true');
                assert.equal(await page.locator('[data-llv-light][aria-pressed="true"]').count(), 1);
                on = (await button.getAttribute('data-llv-light')).split(' ');
                assert.deepEqual((await bright(page)).sort(), on.slice().sort(), `${phone ? 'a phone' : 'a computer'}: ${name} lights its winners`);
                const { words } = await lens();
                assert.ok(on.some(place => { const [line, index] = place.split('.').map(Number); return wanted(line, index).words.join() === words.join(); }), `The lens shows one of them: ${words}`);
                assert.equal(await page.textContent('[data-llv-spoken]'), words.filter(Boolean).join(', '), 'A screen reader hears it');
            }
            // Edith Head won for costumes only. Another winner that the visitor picks is not in the dark either.
            const [line, index] = phone ? await page.evaluate(() => { const lens = document.querySelector('.llv-lens').getBoundingClientRect(), all = Array.from(document.querySelectorAll('.llv-line__strip')); return [all.findIndex(strip => strip.getBoundingClientRect().top > lens.bottom + 4), 0]; }) : [6, 30];
            if (phone) {
                const { x, y } = await page.evaluate(line => { const strip = document.querySelectorAll('.llv-line__strip')[line].getBoundingClientRect(); return { x: innerWidth - 60, y: strip.top + strip.height / 2 }; }, line);
                await page.touchscreen.tap(x, y);
                await pass(900);
            } else {
                await at.point(line, index);
            }
            const now = await lens();
            const own = data.lines[line][1].findIndex((cell, place) => wanted(line, place).words.join() === now.words.join());
            assert.ok(own >= 0 && !on.includes(`${line}.${own}`), `The visitor picked ${now.words}`);
            assert.deepEqual((await bright(page)).sort(), on.concat(`${line}.${own}`).sort(), 'The lit winners and the picked one stand in the light');
            await page.locator('[data-llv-light][aria-pressed="true"]').press('Escape');
            assert.equal(await page.locator('.llv-weave__night').count() + await page.locator('[data-llv-light][aria-pressed="true"]').count(), 0, 'Escape puts the light out');
            const first = page.locator('[data-llv-light]').first();
            await first.click();
            await first.click();
            assert.equal(await page.locator('.llv-weave__night').count(), 0, 'So does a second tap');
            await done();
        }
    });

    test('while a light is on, the lens goes from one winner to the next', async () => {
        for (const phone of [true, false]) {
            const { page, lens, pass, play, spot, done } = await open('today', { phone, still: false });
            const button = page.locator('[data-llv-light]').filter({ hasText: 'Titanic' });
            if (phone) {
                await button.tap();
                await pass(300);
                const at = () => page.evaluate(() => document.querySelector('.llv-weave__film').scrollLeft), early = await at();
                await pass(600);
                assert.ok(early > 20 && early < await at() - 20, 'The strips slide there, and do not jump');
            } else {
                await button.click();
            }
            const races = [];
            for (let turn = 0; turn < 500 && await play() === 'Pause'; turn++) {
                await page.waitForTimeout(4);
                await pass(200);
                const { words, url } = await lens();
                if (races[races.length - 1] === words[2]) continue;
                races.push(words[2]);
                if (phone) { // The strips and the page go with it, so the winner stands in the open.
                    await pass(800);
                    const at = data.lines.findIndex(([races]) => races.some(([, race]) => url.startsWith(race)));
                    const seen = await spot(at, data.lines[at][1].findIndex((cell, index) => wanted(at, index).words.join() === words.join()));
                    assert.ok(seen.on_top === 'llv-line__strip' && seen.left >= 0 && seen.right <= 390 && seen.bottom <= 664, `${words}: ${JSON.stringify(seen)}`);
                }
            }
            assert.equal(races.length, 11, `Titanic won ${races.join('; ')}`);
            await done();
        }
    });

    test('a finger slides through the years, and the page through the races', async () => {
        for (const size of [{ phone: true }, { phone: true, width: 844, height: 390 }, { phone: true, width: 820, height: 1100 }]) {
            const { page, lens, pass, play, rest, slides, done } = await open('today', { ...size, still: false });
            const slide = async share => {
                await slides(share => { const film = document.querySelector('.llv-weave__film'); film.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, isPrimary: true, pointerId: 5, pointerType: 'touch' })); film.scrollLeft = (film.scrollWidth - film.clientWidth) * share; document.dispatchEvent(new PointerEvent('pointerup', { pointerId: 5, pointerType: 'touch' })); }, share);
                await pass(40);
                await rest();
            };
            for (const share of [.2, .6, 1, 0]) {
                await slide(share);
                const { words } = await lens();
                assert.equal(words[0], data.years[Math.round(share * 97)], `${share} of the way`);
                assert.equal(await play(), 'Play', 'The visitor has it');
                const seen = await page.evaluate(() => { const frame = document.querySelector('.llv-weave__frame').getBoundingClientRect(); return { left: frame.left - document.querySelector('.llv-line__name').getBoundingClientRect().right, right: innerWidth - frame.right }; });
                assert.ok(seen.left >= -2 && seen.right >= -2, `The cut stands in the open: ${JSON.stringify(seen)}`);
            }
            await slide(.3);
            const year = (await lens()).words[0], races = new Set();
            for (const line of [3, 9, 18]) {
                await slides(line => { const lens = document.querySelector('.llv-lens').getBoundingClientRect(), beside = document.querySelector('.llv-weave__film').offsetLeft > 0; scrollTo(0, scrollY + document.querySelectorAll('.llv-line')[line].getBoundingClientRect().top - (beside ? 0 : lens.height) + 4); }, line);
                await pass(40);
                const { words } = await lens();
                assert.deepEqual([words[0], words[2].split(', ')[0]], [year, data.lines[line][0][0][0]], 'The lens shows the race below it, in the same year');
                races.add(words[2]);
                const { wrong, lens: box } = await places(page);
                assert.deepEqual(wrong, []);
                assert.ok(Math.abs(box.top) < 1, 'The lens stays at the top of the screen');
            }
            assert.equal(races.size, 3);
            await done();
        }
    });

    test('a phone that the visitor turns keeps the winner of the lens in view', async () => {
        const { page, lens, spot, pass, slides, done } = await open('today', { phone: true });
        await slides(() => { const film = document.querySelector('[data-llv-film]'); film.scrollLeft = (film.scrollWidth - film.clientWidth) * .6; });
        await pass(100);
        const { words } = await lens();
        assert.ok(words[0] < '1980', `The lens goes with the strips: ${words}`);
        const index = data.lines[0][1].findIndex(cell => data.years[cell[0]] === words[0]);
        for (const [width, height] of [[844, 390], [390, 664], [820, 1100]]) {
            await page.setViewportSize({ width, height });
            await page.waitForFunction(() => { const film = document.querySelector('[data-llv-film]'); return Math.abs(film.scrollLeft / (film.scrollWidth - film.clientWidth) - .6) < .02; });
            await pass(100);
            const { left, right, on_top } = await spot(0, index);
            assert.ok(left >= 0 && right <= width && ['llv-line__strip', 'llv-weave__door'].includes(on_top), `${width}x${height}: ${words[0]} stands at ${Math.round(left)} to ${Math.round(right)}, on top is ${on_top}`);
            assert.deepEqual((await lens()).words, words);
        }
        await done();
    });

    test('a tap picks a cut, and the lens leads to it', async () => {
        const { page, lens, spot, scene, pass, slides, done } = await open('today', { phone: true, still: false });
        await slides(() => scrollTo(0, 420));
        await pass(100);
        const top = await page.evaluate(() => scrollY);
        const picture = (line, index) => { const [, , film, , own] = data.lines[line][1][index]; return own || data.films[film][2]; };
        const places = [[9, 3], [11, 5]].map(([line, from]) => [line, data.lines[line][1].findIndex((cell, index) => index >= from && /^\/\w+\.jpg/.test(picture(line, index)))]); // Winners with a scene.
        for (const [line, index] of places) {
            const { x, y, on_top } = await spot(line, index);
            assert.equal(on_top, 'llv-line__strip');
            await page.touchscreen.tap(x, y);
            await pass(1200);
            assert.deepEqual(await lens(), wanted(line, index));
            assert.equal(await page.evaluate(() => scrollY), top, 'The page stays where it is');
            assert.ok((await scene()).endsWith(picture(line, index).split(' ')[0]), data.years[data.lines[line][1][index][0]]);
            const now = await spot(line, index);
            assert.equal(now.on_top, 'llv-line__strip', 'The cut stays in the open');
        }
        await page.locator('.llv-lens__screen').tap();
        await page.waitForURL(wanted(...places[1]).url);
        await done();
    });

    test('the keys go through the races and the years', async () => {
        const { page, lens, done } = await open();
        await page.locator('.llv-weave .llv-trail a').focus();
        await page.keyboard.press('Tab'); // The lens
        assert.ok(await page.evaluate(() => document.activeElement.matches('[data-llv-go]')));
        await page.keyboard.press('Tab');
        await page.keyboard.press('Tab');
        assert.deepEqual(await lens(), wanted(1, 0), 'The Tab key goes from race to race');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowRight');
        assert.deepEqual(await lens(), wanted(1, 2));
        assert.equal(await page.evaluate(() => document.activeElement.href), wanted(1, 2).url, 'Enter opens the year that the lens shows');
        assert.equal(await page.textContent('[data-llv-spoken]'), wanted(1, 2).words.filter(Boolean).join(', '), 'A screen reader hears who won');
        await page.keyboard.press('End');
        assert.deepEqual(await lens(), wanted(1, data.lines[1][1].length - 1));
        await page.keyboard.press('Home');
        await page.keyboard.press('Tab');
        assert.deepEqual(await lens(), wanted(2, 0));
        assert.equal(await page.locator('.llv-line__name').nth(1).getAttribute('href'), data.lines[1][0][0][1], 'A name that nobody uses leads to its race');
        await done();
    });

    test('the way back shows the winner and the light that the visitor left', async () => {
        for (const phone of [false, true]) {
            const { page, lens, spot, play, done } = await open('today', { phone, still: false, stopped: false });
            await page.locator('[data-llv-light]').filter({ hasText: 'Edith Head' }).click();
            await page.evaluate(() => scrollTo({ top: 260, behavior: 'instant' }));
            await page.waitForTimeout(1000);
            const line = row('Costume Design'), index = won_in(line, 1973);
            if (phone) {
                // On a slow machine the page moves after the strips have slid. Then the lens follows the page, and the tour has stopped already.
                await page.evaluate(() => { const button = document.querySelector('.llv-lens__play'); if (button.getAttribute('aria-label') === 'Pause') button.click(); });
            } else {
                const { x, y } = await spot(line, index);
                await page.mouse.move(x, y);
            }
            const before = await lens(), place = await page.evaluate(() => scrollY);
            assert.ok(place > 100, `The visitor is further down on the page, at ${place}`);
            await page.evaluate(() => document.querySelector('[data-llv-go]').click());
            await page.waitForURL(before.url);
            assert.equal((await lens()).words[0], '2025', 'Another page starts at its own beginning');
            await page.goBack();
            await page.waitForFunction(year => document.querySelector('[data-llv-year]').textContent === year, before.words[0]);
            assert.deepEqual(await lens(), before);
            assert.equal(await play(), 'Play', 'What the visitor stopped does not start again by itself');
            assert.equal(await page.locator('[data-llv-light][aria-pressed="true"] .llv-light__label').textContent(), 'Edith Head');
            if (phone) await page.waitForFunction(() => { const frame = document.querySelector('.llv-weave__frame').getBoundingClientRect(); return frame.left >= document.querySelector('.llv-line__name').getBoundingClientRect().right - 2 && frame.right <= innerWidth + 2; }); // The strips stand at that year.
            assert.deepEqual(await lens(), before, 'And there it stays');
            const now = await page.evaluate(() => scrollY);
            assert.ok(Math.abs(now - place) < 3, `The page stands where it was: ${place} and ${now}`);
            await done();
        }
    });

    test('strips and scenes load in the size in which they are painted', async () => {
        for (const [width, height, dpr] of slow ? [[390, 664, 3], [1440, 900, 2]] : [[390, 664, 3], [844, 390, 3], [820, 1100, 2], [1280, 680, 1], [1440, 900, 2], [1920, 940, 1], [2560, 1270, 1.5], [3840, 1990, 1]]) {
            const { page, loaded, scene, done } = await open('today', { phone: width < 1000, width, height, dpr });
            await scene();
            const files = () => loaded.map(url => url.match(/-(\d+)\.webp/)).filter(Boolean).map(([, size]) => Number(size));
            for (let look = 0; look < 200 && files().length < 4; look++) await page.waitForTimeout(25); // On a phone the whole strips come after the first look.
            const { cut, lens } = await page.evaluate(() => ({ cut: document.querySelector('.llv-line__strip').getBoundingClientRect().width / 98, lens: document.querySelector('[data-llv-screen]').getBoundingClientRect().width }));
            const pixels = Math.min(dpr, 2), strips = files();
            assert.ok(strips.length > 3 && new Set(strips).size === 1, `${width}x${height}: ${strips}`);
            assert.ok(strips[0] >= cut * pixels * .85 || strips[0] === 60, `${width}x${height}, ${dpr} pixels for each point: a cut is ${cut.toFixed(1)} points wide, and its file has ${strips[0]} pixels`);
            assert.ok(strips[0] <= cut * pixels * 1.8, `${width}x${height}, ${dpr} pixels for each point: a cut is ${cut.toFixed(1)} points wide, and its file has ${strips[0]} pixels`);
            const file = width_of(loaded.find(isStill));
            assert.ok((file >= lens * pixels * .85 || file === 1280) && file <= Math.max(500, lens * pixels * 1.8), `${width}x${height}, ${dpr} pixels for each point: the lens is ${Math.round(lens)} points wide, and the scene has ${file} pixels`);
            const stills = loaded.filter(isStill); // The pictures lower on the page can start at any time, so this list comes first.
            const lower = await page.locator('.llv-onward img').evaluateAll(all => all.map(img => img.currentSrc));
            assert.equal(stills.filter(url => !lower.includes(url)).length, 1, 'The scenes of the other winners wait until someone asks for them');
            await done();
        }
    });

    test('a winner that is not in its strip stands there with a picture of its own', async () => {
        const place = page => page.evaluate(() => Array.from(document.querySelectorAll('.llv-line__cut')).map(cut => {
            const line = cut.closest('.llv-line'), strip = line.querySelector('.llv-line__strip').getBoundingClientRect(), film = line.querySelector('.llv-line__film').getBoundingClientRect(), box = cut.getBoundingClientRect(), wide = film.width / Number(getComputedStyle(line.querySelector('.llv-line__film')).getPropertyValue('--cuts'));
            return { url: cut.src, column: (box.left - strip.left) / wide, wide: box.width / wide, high: box.height / strip.height, over: box.left >= film.left - 1, film: Math.round((film.left - strip.left) / wide) };
        }));
        const changed = await open('changed');
        const mine = (await place(changed.page)).filter(cut => /\/newtt/.test(cut.url));
        assert.ok(mine.length > 2);
        mine.forEach(cut => assert.ok(cut.over && Math.abs(cut.column - Math.round(cut.column)) < .05 && Math.abs(cut.wide - 1) < .05, JSON.stringify(cut)));
        await changed.done();
        const over = await open('won'), from = JSON.parse(pages.won.match(/data-llv-data>(.*?)<\/script>/s)[1]);
        const newest = (await place(over.page)).filter(cut => Math.round(cut.column) === 0);
        assert.ok(newest.length >= 24 && newest.every(cut => !cut.over && cut.film >= 1 && Math.abs(cut.wide - 1) < .05), 'The newest winners stand before the strips');
        assert.deepEqual((await places(over.page)).wrong, []);
        const { x, y } = await over.spot(8, 1);
        await over.page.mouse.move(x, y);
        assert.deepEqual(await over.lens(), wanted(8, 1, from), 'The strip stands one year further to the right, and the mouse knows it');
        await over.done();
    });

    test('a picture that does not arrive leaves no empty frame', async () => {
        const opened = await open('today', { broken: url => isStill(url) || /\/media\/\d*[02468]\.jpg/.test(url) }), { page, pass, done } = opened;
        await opened.point(8, seen_in(8, 20));
        await pass(200);
        await page.waitForTimeout(100);
        const left = await page.evaluate(() => ({ lens: Array.from(document.querySelector('[data-llv-screen]').children).map(part => part.tagName), broken: Array.from(document.querySelectorAll('.llv-weave img')).filter(img => img.complete && !img.naturalWidth && img.getClientRects().length).map(img => img.className), plates: document.querySelectorAll('.llv-light .llv-plate:not(:has(img))').length }));
        assert.deepEqual(left, { lens: ['CANVAS'], broken: [], plates: 0 }, 'The cut stands in the lens in place of the scene');
        await done();
    });

    test('every control is large enough for a finger, no text is too small, and bold words need no font of their own', async () => {
        for (const size of [{ phone: true }, { phone: true, width: 320, height: 568 }, { phone: true, width: 844, height: 390 }, { phone: true, width: 667, height: 375 }, { width: 1280, height: 680 }]) {
            const { page, done } = await open('today', { ...size, still: false });
            const small = await page.evaluate(finger => {
                const seen = node => node.getClientRects().length > 0 && node.getBoundingClientRect().height > 0;
                const low = finger ? Array.from(document.querySelectorAll('.llv-races button, .llv-line__name, .llv-line__strip, .llv-lens__link, .llv-onward__link, .llv-button, .llv-link')).filter(seen).filter(node => node.getBoundingClientRect().height < 43.9).map(node => `${node.className} ${node.getBoundingClientRect().height}`) : [];
                const words = Array.from(document.querySelectorAll('.llv-races *')).filter(node => seen(node) && !node.closest('.llv-sr, script, template, svg') && Array.from(node.childNodes).some(child => child.nodeType === 3 && child.data.trim()));
                const tiny = words.filter(node => parseFloat(getComputedStyle(node).fontSize) < 13).map(node => `${node.className} ${getComputedStyle(node).fontSize}`);
                // The titles bring a file with all its weights. A bold word in the font of the text costs one more file, and the first screen waits for it.
                const titles = getComputedStyle(document.querySelector('.llv-title')).fontFamily;
                const other = words.filter(node => Number(getComputedStyle(node).fontWeight) >= 500 && getComputedStyle(node).fontFamily !== titles).map(node => `${node.className || node.parentNode.className} ${getComputedStyle(node).fontFamily}`);
                return { low: Array.from(new Set(low)), tiny: Array.from(new Set(tiny)), other: Array.from(new Set(other)) };
            }, Boolean(size.phone));
            assert.deepEqual(small, { low: [], tiny: [], other: [] }, JSON.stringify(size));
            await assertSquareSurfaces(page, 'All races');
            await done();
        }
    });

    test('a link on gold ground is dark, and the names of the races are not gold', async () => {
        const { page, done } = await open();
        const color = selector => page.locator(selector).first().evaluate(node => getComputedStyle(node).color.match(/\d+/g).slice(0, 3).map(Number));
        const light = ([r, g, b]) => (r * 3 + g * 6 + b) / 10;
        assert.ok(light(await color('.llv-button > span')) < 60, 'The button can be read');
        assert.notDeepEqual(await color('.llv-line:not(.is-on) .llv-line__name span'), await color('.llv-line.is-on .llv-line__name span'), 'The race of the lens is marked');
        await done();
    });

    test('everything stands at its place before the script comes', async () => {
        for (const size of [{ phone: true }, { width: 820, height: 1100 }, { width: 1440, height: 900 }, { width: 2560, height: 1270 }]) {
            const places = [];
            for (const script of [false, true]) {
                const { page, done } = await open('today', { ...size, script });
                places.push(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-title, .llv-dek, .llv-lens, .llv-lens__screen, .llv-lens__words > *, .llv-line__name, .llv-line__strip, .llv-light, .llv-onward__item, h2'), part => {
                    const box = part.getBoundingClientRect();
                    return [part.className || part.nodeName, ...[box.left, box.top, box.width, box.height].map(Math.round)].join(' ');
                })));
                await done();
            }
            assert.deepEqual(places[1], places[0], JSON.stringify(size));
        }
    });

    test('without the script every race has its link, and the strips stand there', async () => {
        for (const phone of [false, true]) {
            const { page, loaded, done } = await open('today', { phone, javaScript: false });
            assert.equal(await page.locator('.llv-line__name:visible').count(), 25);
            assert.equal(await page.locator('.llv-onward__link').count(), 41);
            assert.ok(!await page.isVisible('[data-llv-lights]') && await page.locator('.llv-lens__play').count() === 0, 'No button that does nothing');
            assert.equal(await page.textContent('[data-llv-name]'), 'One Battle after Another');
            assert.ok(loaded.some(isStrip) && !loaded.some(isStart), 'Nobody could bring the rest of a strip later');
            assert.equal(await page.evaluate(() => Array.from(document.querySelectorAll('.llv-later img')).filter(img => !img.getClientRects().length).length), 0, 'Every picture has its place');
            assert.deepEqual((await places(page)).wrong, []);
            await done();
        }
    });

    test('when the page goes away everything stops', async () => {
        const { page, lens, pass, done } = await open('today', { still: false });
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document } })));
        await pass(30000);
        assert.deepEqual(await lens(), wanted(0, 0));
        assert.equal(await page.locator('.llv-lens__play, .llv-weave__shades, .llv-weave__marks').count(), 0);
        await done();
    });
});
