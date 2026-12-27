/* The Wall, Connect, The Race and Beat the Academy in a real browser. The pages
 * and the atlas come from the shipped PHP over data/oscars.csv, the scripts and
 * the stylesheet are the shipped files, and the clock is the test's own, so
 * nothing waits for an animation. Every check is about what a visitor sees. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { after, before, describe, test } = require('node:test');
const { execFileSync } = require('node:child_process');
// LEDGER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LEDGER_ENGINE || 'chromium'];
const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
const { WHITE, faint } = require('./tools/faint.cjs');

const root = path.resolve(__dirname, '..');
const site = 'https://example.test';
const data = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-live.php')], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }));
const atlasFile = JSON.stringify(data.atlas);
const css = fs.readFileSync(path.join(root, 'assets/css/ledger-live.css'), 'utf8');
const script = name => fs.readFileSync(path.join(root, `assets/js/ledger-${name}.js`), 'utf8');
const modules = { wall: ['atlas', 'wall'], connect: ['atlas', 'engine', 'connect'], race: ['atlas', 'engine', 'race'], play: ['atlas', 'engine', 'play'], front: ['atlas', 'engine', 'race', 'doors', 'wall'] };
const base = 'html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3}button,input,select{font:inherit}';
// The theme colours every link gold, whatever a component says.
const themeLinks = 'body:not(.wp-admin) a:not(.button):not(.lunara-button):not(.aat-btn){color:#e0c481!important}';
const pixel = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#29465a"/></svg>';

let browser;
before(async () => { browser = await engine.launch({ headless: true, ...(process.env.CHROME_PATH && engine.name() === 'chromium' ? { executablePath: process.env.CHROME_PATH } : {}) }); });
after(() => browser.close());

/** Opens /oscars/{view}/ with the clock stopped at noon. `phone` is a touch screen; `edit` changes the page before the browser reads it.
 * A stopped clock also hides how the visitor came to the page, so the test of the way back runs in real time (`stopped: false`).
 * The file with the whole record waits for the promise `slow`. `scripts: false` is a page whose scripts did not come. `asked` holds the address of each picture that the page asked for. */
async function open(view, { phone = false, width = phone ? 390 : 1280, height = phone ? 664 : 900, query = '', still = true, stopped = true, status = 200, slow = null, scripts = true, edit = html => html, context } = {}) {
    const session = context || await browser.newContext({ viewport: { width, height }, reducedMotion: still ? 'reduce' : 'no-preference', ...(phone ? { isMobile: true, hasTouch: true, deviceScaleFactor: 3 } : {}) });
    const page = await session.newPage();
    await page.addInitScript(() => Object.defineProperty(navigator, 'clipboard', { value: { writeText: text => { window.copied = text; return Promise.resolve(); } } }));
    const errors = [], asked = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('request', request => { if (request.resourceType() === 'image') asked.push(request.url()); });
    if (stopped) await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
    const name = view.split('/')[0];
    const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${view}</title><style>${base}${css}${themeLinks}</style></head><body><main style="max-width:1200px;margin:0 auto;padding:24px 20px">${edit(data.pages[view])}</main>${(scripts ? modules[name] : []).map(file => `<script>${script(file)}</script>`).join('')}</body></html>`;
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.pathname.endsWith('/atlas')) {
            await slow;
            return route.fulfill({ status, contentType: 'application/json', body: atlasFile }).catch(() => {});
        }
        if (url.pathname.endsWith('/faces')) {
            const ids = url.searchParams.get('ids').split(',');
            const pictures = address => Object.fromEntries(ids.filter((id, i) => i % 3).map(id => [id, address(`${site}/media/${id}.svg`)]));
            return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ faces: pictures(url => url), sets: pictures(url => `${url}?w=200 200w, ${url}?w=400 400w`) }) });
        }
        if (url.pathname.startsWith('/media/')) return route.fulfill({ contentType: 'image/svg+xml', body: pixel });
        if (route.request().isNavigationRequest()) return route.fulfill({ contentType: 'text/html; charset=utf-8', body: html });
        return route.abort();
    });
    await page.goto(`${site}/oscars/${view === 'front' ? '' : view + '/'}${query}`);
    return {
        page, errors, asked, session,
        text: selector => page.locator(selector).first().innerText(),
        /** Lets time pass for timers and frames. */
        pass: ms => page.clock.runFor(ms),
        done: async () => { assert.deepEqual(errors, []); if (!context) await session.close(); }
    };
}

/** The share of painted pixels on the Wall that are gold (red above blue) and all others. */
const paint = page => page.evaluate(() => {
    const canvas = document.querySelector('.llv-wall__canvas');
    const { data: pixels } = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height);
    let gold = 0, other = 0;
    for (let i = 0; i < pixels.length; i += 4) if (pixels[i + 3] > 40) { if (pixels[i] > pixels[i + 2] + 40) gold++; else other++; }
    return { gold, other };
});
/** Where a picture does not come: how many such places there are, and how many show a box or letters after all answers. */
async function bare(page) {
    for (const end = Date.now() + 10000;;) { // A place keeps its box until the answer about its picture is here.
        const found = await page.evaluate(() => {
            const places = Array.from(document.querySelectorAll('.llv-plate:not(:has(img))'));
            const seen = places.filter(place => {
                const look = getComputedStyle(place);
                return place.textContent.trim() !== '' || (look.display !== 'none' && look.visibility !== 'hidden' && look.backgroundColor !== 'rgba(0, 0, 0, 0)');
            });
            return { places: places.length, seen: seen.length };
        });
        if (!found.seen || Date.now() > end) return found;
        await new Promise(go => setTimeout(go, 50));
    }
}
/** A place on the page, measured when it no longer changes. */
async function rest(place) {
    let last, now = await place();
    do { last = now; await new Promise(go => setTimeout(go, 150)); now = await place(); } while (String(last) !== String(now));
    return now;
}
const winsIn = keys => [...data.atlas.race].filter((code, row) => data.atlas.won[row] === '1' && (!keys || keys.includes(data.atlas.groups[data.atlas.races[code.charCodeAt(0) - 35][2]][0]))).length;
const inWords = n => n.toLocaleString('en-US');
const nominations = data.atlas.race.length - data.atlas.unofficial.length;

describe('live ledger', { concurrency: 4 }, () => {
    test('the Wall paints every nomination and says what it shows', async () => {
        const { page, text, done } = await open('wall');
        await page.waitForSelector('.llv-wall.is-ready');
        const all = await paint(page);
        assert.ok(all.gold > 1000 && all.other > all.gold, JSON.stringify(all));
        assert.match(await text('.llv-story__line'), new RegExp(`^${inWords(nominations)} nominations, ${inWords(winsIn(null))} wins`));
        await page.click('[data-llv-winners]');
        assert.match(await text('.llv-story__line'), new RegExp(`^${inWords(winsIn(null))} wins`));
        const won = await paint(page);
        assert.ok(won.other < all.other / 4, 'Winners only must leave the gold squares');
        await page.click('[data-llv-winners]');
        await page.click('[data-llv-family="picture"]');
        assert.equal(await page.locator('[data-llv-family][aria-pressed="true"]').getAttribute('data-llv-family'), 'picture');
        assert.match(await text('.llv-story__line'), new RegExp(`${winsIn(['picture', 'artistic'])} wins`));
        await done();
    });

    test('a name typed into the Wall lights its nominations, and the address keeps it', async () => {
        const { page, text, done } = await open('wall');
        await page.waitForSelector('.llv-wall.is-ready');
        await page.fill('[data-llv-find]', 'streep');
        await page.waitForSelector('.llv-menu__item');
        assert.equal(await page.getAttribute('[data-llv-find]', 'aria-expanded'), 'true');
        await page.keyboard.press('ArrowDown');
        assert.equal(await page.getAttribute('[data-llv-find]', 'aria-activedescendant'), await page.locator('.llv-menu__item[aria-selected="true"]').getAttribute('id'));
        await page.keyboard.press('Enter');
        assert.equal(await text('.llv-story__name'), 'Meryl Streep');
        assert.match(await text('.llv-story__line'), /3 wins/);
        assert.match(page.url(), /#nm0000658$/);
        const hash = await open('wall', { query: '#tt0120338' });
        await hash.page.waitForSelector('.llv-wall.is-ready');
        assert.equal(await hash.text('.llv-story__name'), 'Titanic');
        await hash.done();
        await done();
    });

    test('the Wall can be read with the keyboard', async () => {
        const { page, text, done } = await open('wall');
        await page.waitForSelector('.llv-wall.is-ready');
        await page.focus('.llv-wall__canvas');
        await page.keyboard.press('ArrowRight');
        const first = await page.textContent('[data-llv-spoken]');
        assert.match(first, /^\d{4}/);
        await page.keyboard.press('ArrowLeft');
        assert.notEqual(await page.textContent('[data-llv-spoken]'), first);
        const before = await text('.llv-story__name');
        await page.keyboard.press('Enter');
        assert.notEqual(await text('.llv-story__name'), before);
        await page.keyboard.press('Escape');
        await page.keyboard.press('Escape');
        assert.equal(await text('.llv-story__name'), before);
        await done();
    });

    test('spotlights play until the visitor pauses them, and never under reduced motion', async () => {
        const { page, text, pass, done } = await open('wall', { still: false });
        await page.waitForSelector('.llv-wall.is-ready');
        const button = page.locator('[data-llv-play]');
        await pass(2600);
        const first = await text('.llv-story__name');
        await pass(8200);
        assert.notEqual(await text('.llv-story__name'), first, 'The next spotlight must come');
        assert.equal(await button.innerText(), 'Pause');
        await button.click();
        const paused = await text('.llv-story__name');
        await pass(20000);
        assert.equal(await text('.llv-story__name'), paused, 'Pause must stop the spotlights');
        await done();
        const still = await open('wall');
        await still.page.waitForSelector('.llv-wall.is-ready');
        await still.pass(20000);
        assert.equal(await still.page.locator('[data-llv-play]').isVisible(), false);
        assert.equal(await still.text('.llv-story__name'), 'Every nomination');
        await still.done();
    });

    test('the name of a light is seen together with its squares, and a new light moves nothing', async () => {
        for (const [width, height] of [[1440, 790], [1366, 650], [390, 664]]) {
            const { page, text, done } = await open('wall', { width, height });
            await page.waitForSelector('.llv-wall.is-ready');
            const stands = () => page.evaluate(() => {
                const box = selector => document.querySelector(selector).getBoundingClientRect();
                return { name: box('.llv-story__name').top, line: box('.llv-story__line').bottom, wall: box('.llv-wall__stage').top + scrollY, controls: box('.llv-controls').top + scrollY };
            });
            const rest = await stands();
            const spotlights = page.locator('.llv-detail .llv-strip__button');
            const count = await spotlights.count();
            assert.ok(count > 9, 'The spotlights stand under the Wall');
            for (let i = 0; i < count; i++) {
                await page.evaluate(index => document.querySelectorAll('.llv-detail .llv-strip__button')[index].click(), i);
                const lit = await stands();
                const name = `${await text('.llv-story__name')} at ${width}px`;
                assert.deepEqual([lit.wall, lit.controls], [rest.wall, rest.controls], `${name} must not move the page`);
                assert.ok(lit.name > 0 && lit.line <= lit.wall && lit.wall < height - 110, `${name}: the name and the squares share the first screen`);
                await page.evaluate(() => document.querySelector('[data-llv-family="all"]').click());
            }
            await done();
        }
    });

    test('a page older than the ledger uses the rows of the ledger', async () => {
        const { page, text, done } = await open('wall', { edit: html => html.replace(/(data-llv-grid>)(.*?)(<\/script>)/s, (all, start, json, end) => {
            const grid = JSON.parse(json);
            const gone = grid.ceremonies.pop()[3];
            return start + JSON.stringify({ ...grid, key: 'older', race: grid.race.slice(0, -gone), won: grid.won.slice(0, -gone) }) + end;
        }) });
        await page.waitForSelector('.llv-wall.is-ready');
        assert.match(await text('.llv-story__line'), new RegExp(`^${inWords(nominations)} nominations`));
        await page.fill('[data-llv-find]', 'sinners');
        await page.waitForSelector('.llv-menu__item');
        assert.equal(await page.locator('.llv-menu').count(), 1);
        await page.keyboard.press('Enter');
        assert.equal(await text('.llv-story__name'), 'Sinners');
        await done();
    });

    test('without the ledger file the Wall still stands and its search leads to the Explorer', async () => {
        const { page, done } = await open('wall', { status: 503 });
        await page.waitForSelector('.llv-wall.is-offline');
        assert.ok((await paint(page)).gold > 1000);
        assert.ok(await page.locator('a[data-llv-spot]').count() > 5);
        await page.fill('[data-llv-find]', 'streep');
        await Promise.all([page.waitForURL(/\/oscars\/explore\/\?q=streep$/), page.keyboard.press('Enter')]);
        await done();
    });

    test('Connect draws the chain of a shared link and offers another one', async () => {
        const { page, text, done } = await open('connect', { query: '?from=nm0000658&to=nm0000217' });
        const chain = page.locator('.llv-chain');
        await chain.waitFor();
        const names = await chain.locator('.llv-chain__name').allInnerTexts();
        assert.deepEqual([names[0], names[names.length - 1]], ['Meryl Streep', 'Martin Scorsese']);
        assert.equal(await chain.locator('.llv-chain__film').count(), names.length - 1);
        assert.match(await text('.llv-subtitle.is-answer'), /connects? Meryl Streep and Martin Scorsese/);
        await page.locator('.llv-chain .is-bare').first().waitFor();
        assert.equal((await bare(page)).seen, 0, 'A person without a picture has no empty box');
        const titles = await chain.locator('.llv-chain__title').allInnerTexts();
        await page.click('[data-llv-another]');
        assert.notDeepEqual(await chain.locator('.llv-chain__title').allInnerTexts(), titles);
        await page.click('[data-llv-copy]');
        assert.equal(await page.evaluate(() => window.copied), page.url());
        await done();
    });

    test('Connect takes two typed names, one after the other', async () => {
        const { page, done } = await open('connect', { query: '?from=nm0000008' });
        await page.waitForSelector('.llv-reach__row');
        assert.equal(await page.inputValue('[data-llv-person="from"]'), 'Marlon Brando');
        assert.equal(await page.locator('.llv-chain').count(), 0, 'One name alone is not a chain');
        await page.fill('[data-llv-person="to"]', 'denzel');
        await page.waitForSelector('.llv-menu__item');
        await page.keyboard.press('Enter');
        await page.waitForSelector('.llv-chain');
        assert.match(page.url(), /\?from=nm0000008&to=nm0000243$/);
        // A name nobody has keeps the field and says so.
        await page.fill('[data-llv-person="to"]', 'zzqx');
        await page.click('.llv-pair [type="submit"]');
        await page.waitForFunction(() => /no nominee/.test(document.querySelector('[data-llv-spoken]').textContent));
        assert.equal(await page.evaluate(() => document.activeElement.dataset.llvPerson), 'to');
        await done();
    });

    test('each example of Connect shows its 2 people, and a tap on a face connects them', async () => {
        const { page, done } = await open('connect', { phone: true });
        await page.waitForSelector('.llv-chain');
        const examples = await page.locator('[data-llv-example]').evaluateAll(links => links.map(link => ({ faces: link.querySelectorAll('img').length, name: link.innerText.replace(/\s+/g, ' ').trim() })));
        assert.deepEqual(examples.map(one => one.faces), [0, 2, 2, 2, 2, 2, 2, 2], 'One portrait is missing: that pair has its names alone');
        assert.equal(examples[2].name, 'Meryl Streep to Chadwick Boseman');
        await page.locator('[data-llv-example]').nth(2).locator('img').last().tap();
        await page.waitForFunction(() => /Meryl Streep and Chadwick Boseman/.test(document.querySelector('.llv-subtitle.is-answer').textContent));
        assert.match(page.url(), /\?from=nm0000658&to=nm1569276$/);
        await done();
    });

    test('a tap that draws a chain shows its first face, at every size', async () => {
        const inView = async (page, height, what) => {
            const { y, height: high } = await page.locator('.llv-chain img').first().boundingBox();
            assert.ok(y >= 0 && y + high <= height, `${what}: the first face of the chain is from ${Math.round(y)} to ${Math.round(y + high)}, on a screen of ${height}`);
        };
        for (const [phone, width, height] of [[true, 390, 664], [true, 874, 292], [false, 1280, 800]]) {
            const example = await open('connect', { phone, width, height });
            await example.page.waitForSelector('.llv-chain');
            await example.page.locator('[data-llv-example]').nth(2).click();
            await example.page.waitForFunction(() => /Meryl Streep and Chadwick Boseman/.test(document.querySelector('.llv-subtitle.is-answer').textContent));
            await inView(example.page, height, 'a tap on an example');
            await example.done();

            const route = await open('connect', { phone, width, height, query: '?from=nm0000658&to=nm0000217' });
            const films = () => route.page.locator('.llv-chain__title').allInnerTexts();
            await route.page.waitForSelector('.llv-chain');
            const before = await films();
            await route.page.locator('[data-llv-another]').click();
            assert.notDeepEqual(await films(), before);
            await inView(route.page, height, 'a tap on "Another route"');
            await route.done();
        }
    });

    test('Surprise me fills both names and draws their chain', async () => {
        const { page, pass, done } = await open('connect', { still: false });
        await page.waitForSelector('.llv-chain');
        const before = page.url();
        await page.click('[data-llv-surprise]');
        await page.waitForFunction(() => document.querySelector('[data-llv-person="from"]').value !== '');
        await pass(1500);
        assert.notEqual(page.url(), before);
        const names = await page.locator('.llv-chain__name').allInnerTexts();
        assert.deepEqual([names[0], names[names.length - 1]], [await page.inputValue('[data-llv-person="from"]'), await page.inputValue('[data-llv-person="to"]')]);
        await done();
    });

    test('The Race plays from the first ceremony to the printed standings', async () => {
        const { page, text, pass, done } = await open('race', { still: false });
        await page.waitForSelector('[data-llv-player]:not([hidden])');
        const play = page.locator('[data-llv-play]');
        await page.waitForFunction(() => document.querySelector('[data-llv-play]').textContent === 'Pause');
        await pass(3000);
        await play.click();
        const early = await text('[data-llv-year]');
        assert.ok(parseInt(early, 10) < 1945, early);
        await pass(5000);
        assert.equal(await text('[data-llv-year]'), early, 'Pause must hold the year');
        await play.click();
        await pass(90000);
        assert.equal(await play.innerText(), 'Play again');
        const bars = await page.$$eval('.llv-bar:not(.is-away)', nodes => nodes.map(node => [Number(node.style.getPropertyValue('--place')), node.querySelector('.llv-bar__words').textContent, Number(node.querySelector('.llv-bar__value').textContent)]).sort((a, b) => a[0] - b[0]).map(bar => bar.slice(1)));
        assert.deepEqual(bars, data.atlas.leaders.map(leader => [leader[1], leader[2]]));
        assert.match(await text('[data-llv-lead]'), new RegExp(`^${data.atlas.leaders[0][1]} leads with ${data.atlas.leaders[0][2]} wins`));
        const empty = await bare(page);
        assert.ok(empty.places > 0 && empty.seen === 0, `A bar without a picture has no empty box: ${JSON.stringify(empty)}`);
        await done();
    });

    test('The Race goes to any year, keeps its choices in the address and stands still under reduced motion', async () => {
        const { page, text, pass, done } = await open('race', { query: '?who=films&measure=nominations' });
        await page.waitForSelector('[data-llv-player]:not([hidden])');
        await pass(5000);
        assert.equal(await page.innerText('[data-llv-play]'), 'Play again');
        assert.equal(await page.locator('[data-llv-who="films"]').getAttribute('aria-pressed'), 'true');
        assert.equal(await page.locator('[data-llv-family]').first().isVisible(), false, 'The race families are about people');
        await page.fill('[data-llv-range]', '11');
        assert.equal(await text('[data-llv-year]'), data.atlas.ceremonies[11][1]);
        await page.locator('[data-llv-jump]').last().click();
        assert.equal(await text('.llv-bar.is-first .llv-bar__words'), 'Sinners');
        await page.click('[data-llv-who="countries"]');
        assert.match(page.url(), /who=countries&measure=nominations$/);
        await done();
    });

    test('Beat the Academy opens the envelope of every race and counts the answers', async () => {
        const { page, text, pass, done } = await open('play/97');
        await page.waitForSelector('[data-llv-card]');
        const races = await page.locator('.llv-marks__mark').count();
        assert.match(await text('.llv-subtitle.is-answer'), /Best Picture for 2024/);
        await page.locator('.llv-nominee .is-bare').first().waitFor({ state: 'attached' });
        assert.equal((await bare(page)).seen, 0, 'A nominee without a picture has no empty box');
        const winner = await page.$$eval('[data-llv-card]', cards => cards.findIndex(card => /Anora/.test(card.textContent)));
        await page.evaluate(() => document.activeElement.blur());
        if (winner < 9) await page.keyboard.press(String(winner + 1)); else await page.locator('[data-llv-card]').nth(winner).click();
        await pass(10);
        assert.match(await text('[data-llv-verdict]'), /^Right\. Anora/);
        let right = 1;
        for (let race = 1; race < races; race++) {
            await page.click('[data-llv-next]');
            await page.locator('[data-llv-card]').first().click();
            await pass(10);
            if (/^Right/.test(await text('[data-llv-verdict]'))) right++;
            assert.ok(await page.locator('.llv-nominee.is-won').count() >= 1, 'The envelope must show a winner');
        }
        await page.click('[data-llv-next]');
        assert.equal(await text('.llv-subtitle.is-answer'), `${right} of ${races} right`);
        await page.click('[data-llv-copy]');
        const copied = await page.evaluate(() => window.copied);
        assert.equal((copied.match(/🟨/g) || []).length, right);
        assert.ok(copied.endsWith('/oscars/play/97/'), copied);
        assert.equal(await page.evaluate(() => localStorage.length), 0, 'Only the ballot of the day is remembered');
        await page.click('[data-llv-more]');
        assert.ok(await page.locator('.llv-marks__mark').count() > 5);
        await done();
    });

    test('the years of the game are a wall of scenes that fills the page', async () => {
        const { page, done } = await open('play/41', { width: 1440 });
        const rows = await page.locator('.llv-years__row').evaluateAll(list => list.map(row => {
            const boxes = Array.from(row.children, cell => cell.getBoundingClientRect());
            return { from: Math.round(boxes[0].left), to: Math.round(boxes[boxes.length - 1].right), high: boxes[0].height };
        }));
        const frame = await page.evaluate(() => { const box = document.querySelector('.llv-page').getBoundingClientRect(); return { from: box.left, to: box.right, over: document.documentElement.scrollWidth - innerWidth }; });
        assert.ok(frame.over <= 0, 'The wall makes the page no wider');
        rows.forEach(row => assert.ok(row.from === frame.from && row.to === frame.to && row.high >= 44, JSON.stringify([row, frame])));
        assert.equal(await page.locator('.llv-years__item[aria-current="page"]').getAttribute('href'), 'https://example.test/oscars/play/41/');
        // The picture under the pointer grows, and says which film it is.
        const year = page.locator('.llv-years__item[href$="/play/14/"]');
        const look = () => year.evaluate(link => ({ wide: link.getBoundingClientRect().width, film: link.querySelector('.llv-years__film').offsetHeight }));
        const before = await look();
        await year.hover();
        const after = await look();
        assert.ok(before.film < 2 && after.film > 13 && after.wide > before.wide * 1.5, JSON.stringify([before, after]));
        assert.equal(await year.innerText().then(words => words.replace(/\s+/g, ' ').trim()), '1941 Citizen Kane');
        await done();
    });

    test('on a phone a row of years slides, and the year of the page is in sight', async () => {
        const { page, done } = await open('play/41', { phone: true, still: false });
        await page.waitForSelector('[data-llv-card]');
        // The foot of the page, as the theme prints it.
        await page.evaluate(() => { document.body.insertAdjacentHTML('beforeend', '<footer style="height:200px"></footer>'); });
        // How much larger than its place the largest scene is, and how much of a place stays empty at an edge.
        const scenes = () => page.locator('.llv-years__item').evaluateAll(links => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(() => done(links.map(link => {
            const place = link.getBoundingClientRect(), scene = link.querySelector('img').getBoundingClientRect();
            return { larger: scene.width - place.width, empty: Math.max(scene.left - place.left, place.right - scene.right, scene.top - place.top, place.bottom - scene.bottom) };
        }).reduce((most, one) => ({ larger: Math.max(most.larger, one.larger), empty: Math.max(most.empty, one.empty) })))))));
        const end = await page.evaluate(() => document.documentElement.scrollHeight - innerHeight);
        const way = [];
        for (let top = end - 500; top <= end; top += 100) {
            await page.evaluate(to => window.scrollTo({ top: to, behavior: 'instant' }), top);
            way.push(await scenes());
        }
        for (let turn = 0; turn < 40 && way.at(-1).larger >= 1; turn++) way.push(await scenes()); // WebKit moves the scenes some frames after the page.
        assert.ok(way.every(one => one.empty < 0.6), 'A scene that glides leaves no part of its place empty ' + JSON.stringify(way));
        assert.ok(way[0].larger > 10 && way.at(-1).larger < 1, 'The scenes glide while the wall comes, and at the end of the page each one fits its place ' + JSON.stringify(way));
        assert.deepEqual([...new Set(await page.locator('.llv-years__row').evaluateAll(rows => rows.map(row => Math.round(row.firstElementChild.getBoundingClientRect().left - row.getBoundingClientRect().left + row.scrollLeft))))], [0], 'The places of a row stand still');
        // Safari on an iPhone stops a moving picture that a finger touches. So a finger finds the link, also at the upper edge of a scene.
        assert.equal(await page.locator('.llv-years__row').last().locator('.llv-years__item').first().evaluate(link => {
            const box = link.getBoundingClientRect();
            return document.elementFromPoint(box.left + 20, box.top + 8) === link;
        }), true, 'A finger on a scene finds its link');
        const seen = await page.locator('.llv-years__item[aria-current="page"]').evaluate(link => {
            const box = link.getBoundingClientRect(), row = link.closest('ul');
            return { left: box.left, right: innerWidth - box.right, slides: row.scrollWidth > row.clientWidth * 2, film: link.querySelector('.llv-years__film').offsetHeight };
        });
        assert.ok(seen.left >= 0 && seen.right >= 0 && seen.slides && seen.film > 13, JSON.stringify(seen));
        await done();
    });

    test('the years are clear on a white scene', async () => {
        const edit = html => html.replace(/(<a class="llv-years__item[^>]*>\s*<img)[^>]*>/g, `$1 src="data:image/svg+xml,${encodeURIComponent(WHITE)}" alt="">`);
        for (const size of [{ phone: true }, { width: 1440, height: 789 }, { width: 2560, height: 1270 }]) {
            const { page, done } = await open('play', { ...size, edit });
            await page.locator('.llv-years').evaluate(node => node.scrollIntoView({ block: 'start', behavior: 'instant' }));
            await page.waitForFunction(() => Array.from(document.querySelectorAll('.llv-years__item img')).every(image => image.complete && image.naturalWidth));
            assert.deepEqual(await faint(page, size.phone ? '.llv-years__year, .llv-years__film' : '.llv-years__year'), []); // On a computer the name comes with the mouse.
            await done();
        }
    });

    // Some browsers hold the page in its place while a part above it grows, and not every Safari does. So the page may not count on it, and it may not suffer from it.
    const alone = html => '<style>html{overflow-anchor:none}</style>' + html;

    test('the way back from another year finds the same scenes at the same place', async () => {
        for (const holds of [true, false]) {
            const { page, done } = await open('play/97', { phone: true, still: false, stopped: false, ...(holds ? {} : { edit: alone }) });
            await page.waitForSelector('[data-llv-card]');
            const year = page.locator('.llv-years__item[href$="/play/57/"]');
            const place = () => year.evaluate(link => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(() => { const box = link.getBoundingClientRect(); done([Math.round(box.left), Math.round(box.top)]); }))));
            await year.evaluate(link => link.scrollIntoView({ behavior: 'instant', block: 'center', inline: 'center' }));
            const left = await rest(place); // The rows arrive from the sides. The engine of Safari moves them in its next frame, and on a busy machine that takes a while.
            await year.click();
            await page.waitForURL(/\/play\/57\/$/);
            await page.waitForSelector('[data-llv-card]');
            assert.ok(await page.evaluate(() => scrollY) < 40, 'Another year starts at its own beginning');
            await page.goBack();
            await page.waitForSelector('[data-llv-card]');
            const near = now => now.every((at, index) => Math.abs(at - left[index]) <= 4);
            const same = async () => { let now = await place(); for (const end = Date.now() + 8000; !near(now) && Date.now() < end; now = await place()) await new Promise(resolve => setTimeout(resolve, 100)); return now; };
            const back = await same();
            assert.ok(near(back), JSON.stringify({ holds, left, back }));
            await page.reload(); // A phone does this by itself when it needs the room.
            await page.waitForSelector('[data-llv-card]');
            const again = await same();
            assert.ok(near(again), JSON.stringify({ holds, left, again }));
            await done();
        }
    });

    test('the way back from a film or a person finds the chain at the same place', async () => {
        for (const holds of [true, false]) {
            const { page, done } = await open('connect', { phone: true, still: false, stopped: false, query: '?from=nm0000658&to=nm0000138', ...(holds ? {} : { edit: alone }) });
            const last = page.locator('.llv-chain a').last(), place = () => last.evaluate(link => Math.round(link.getBoundingClientRect().top));
            const chain = async () => { // With all answers about its faces, and when each part has arrived.
                await last.waitFor();
                await bare(page);
                await page.waitForFunction(() => document.querySelector('.llv-chain').getAnimations({ subtree: true }).every(one => one.playState !== 'running'));
            };
            await chain();
            await last.evaluate(link => link.scrollIntoView({ behavior: 'instant', block: 'center' }));
            const left = await rest(place);
            await last.click();
            await page.waitForURL(/\/name\/nm0000138\/$/);
            await chain(); // The test gives the same page for every address.
            await page.goBack();
            await chain();
            const back = await rest(place);
            assert.ok(Math.abs(back - left) <= 4, JSON.stringify({ holds, left, back }));
            await done();
        }
    });

    test('the record comes before the pictures below a game, and nothing moves when they come', async () => {
        const never = new Promise(() => {}), bring = async asked => { for (const end = Date.now() + 10000; !asked.length && Date.now() < end;) await new Promise(go => setTimeout(go, 50)); return asked.length; };
        for (const view of ['play', 'connect']) {
            for (const phone of [true, false]) {
                let come;
                const { page, asked, done } = await open(view, { phone, height: 2400, slow: new Promise(go => { come = go; }) }); // The pictures stand on the first screen.
                const stand = () => page.evaluate(() => {
                    const part = document.querySelector('.llv-more'), top = part.getBoundingClientRect().top;
                    return Array.from(part.querySelectorAll(':not(img)'), node => { const box = node.getBoundingClientRect(); return [box.x, box.y - top, box.width, box.height].map(Math.round).join(' '); });
                });
                const before = await stand();
                assert.deepEqual(asked, [], `${view}: a picture came before the record`);
                come();
                assert.ok(await bring(asked), `${view}: the pictures do not come`);
                assert.deepEqual(await stand(), before, `${view}: a part moved`);
                await done();
            }
            const goes = await open(view, { phone: true, slow: never }); // The visitor goes on before the record is there.
            await goes.page.locator('.llv-more').scrollIntoViewIfNeeded();
            assert.ok(await bring(goes.asked), `${view}: no picture for a visitor who goes on`);
            await goes.done();
            const lost = await open(view, { height: 2400, scripts: false });
            assert.deepEqual(lost.asked, []);
            await lost.page.evaluate(() => document.getAnimations().forEach(wait => { wait.currentTime = 12001; }));
            assert.ok(await bring(lost.asked), `${view}: no picture without the scripts`);
            await lost.done();
            const below = await open(view, { phone: true, slow: never, scripts: false }); // The browser puts a visitor who comes back below the first view, before the scripts are there.
            await below.page.evaluate(() => new Promise(done => { document.querySelector('.llv-more').scrollIntoView({ behavior: 'instant' }); requestAnimationFrame(() => requestAnimationFrame(done)); }));
            assert.deepEqual(below.asked, []);
            for (const file of modules[view]) await below.page.addScriptTag({ content: script(file) });
            assert.ok(await bring(below.asked), `${view}: no picture for a visitor who starts below the first view`);
            await below.done();
        }
    });

    test('a tie is right for each of its winners', async () => {
        const { page, text, pass, done } = await open('play/41');
        await page.waitForSelector('[data-llv-card]');
        while (!/Actress/.test(await text('.llv-subtitle.is-answer')) || /Supporting/.test(await text('.llv-subtitle.is-answer'))) {
            await page.locator('[data-llv-card]').first().click();
            await pass(10);
            await page.click('[data-llv-next]');
        }
        await page.locator('[data-llv-card]', { hasText: 'Barbra Streisand' }).click();
        await pass(10);
        assert.match(await text('[data-llv-verdict]'), /^Right\. It was a tie: .*Katharine Hepburn/);
        assert.equal(await page.locator('.llv-nominee.is-won').count(), 2);
        await done();
    });

    test('the first question on the front page is the start of the ballot of the day', async () => {
        const { page, session, pass, text, done } = await open('front');
        await page.locator('[data-llv-door="play"]').scrollIntoViewIfNeeded();
        await page.waitForSelector('.llv-quick__card');
        for (const door of ['connect', 'race']) await page.waitForSelector(`[data-llv-door="${door}"].is-ready`);
        const question = await text('.llv-door__line.is-question');
        await page.waitForFunction(() => document.querySelectorAll('.llv-quick .llv-plate:is(.has-image, .is-bare)').length === document.querySelectorAll('.llv-quick__card').length);
        const posters = await page.$$eval('.llv-quick .llv-plate img', nodes => nodes.map(node => ({ room: Math.round(node.parentNode.getBoundingClientRect().width), sizes: parseInt(node.sizes, 10), file: node.currentSrc })));
        assert.ok(posters.length > 0 && posters.every(({ room, sizes, file }) => room > 150 && Math.abs(sizes - room) < 2 && /\?w=\d+$/.test(file)), JSON.stringify(posters));
        assert.ok(await page.locator('[data-llv-door="race"] .llv-bar .llv-plate').count() >= 5, 'the small race shows who runs');
        const pair = await page.getAttribute('[data-llv-door="connect"] [data-llv-open]', 'href');
        assert.match(pair, /\/connect\/\?from=nm\d+&to=nm\d+$/);
        await page.click('[data-llv-door="connect"] [data-llv-again]');
        assert.notEqual(await page.getAttribute('[data-llv-door="connect"] [data-llv-open]', 'href'), pair);
        const tall = () => page.$eval('[data-llv-door="play"]', node => node.offsetHeight);
        const before = await tall();
        await page.locator('.llv-quick__card').first().click();
        assert.equal(await page.locator('.llv-quick__card.is-won').count() > 0, true);
        assert.equal(await tall(), before, 'the answer moves nothing below it');
        assert.match(await text('[data-llv-door="play"] [data-llv-open]'), /the other 6 races/);
        const today = await open('play', { context: session });
        await today.page.waitForSelector('[data-llv-card]');
        assert.match(await today.text('.llv-ballot__note'), /race 2 of 7/);
        assert.notEqual(await today.text('.llv-subtitle.is-answer'), question);
        assert.equal(await today.page.locator('.llv-marks__mark.is-right, .llv-marks__mark.is-wrong').count(), 1);
        await pass(10);
        await today.done();
        await done();
        await session.close();
    });

    test('without scripts no view offers a control that does nothing', async () => {
        const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, javaScriptEnabled: false });
        for (const view of ['front', 'wall', 'connect', 'race', 'play']) {
            const { page } = await open(view, { context });
            const shown = await page.locator('.llv button[type="button"]:visible').allInnerTexts();
            assert.deepEqual(shown, [], `${view} without scripts`);
            assert.ok(await page.locator('.llv a:visible, .llv button[type="submit"]:visible').count(), `${view} must still lead somewhere`);
        }
        await context.close();
    });

    test('every view leaves the page as it was, and comes back', async () => {
        for (const [view, live] of [['wall', '.is-ready'], ['connect', '.llv-chain'], ['race', '.llv-bar'], ['play', '[data-llv-card]'], ['front', '.is-ready']]) {
            const { page, pass, done } = await open(view, { still: false });
            await page.waitForSelector(live, { state: 'attached' });
            await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document } })));
            assert.equal(await page.locator('.llv-menu').count(), 0, `${view} must take its menus away`);
            await pass(20000);
            await page.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:mount', { detail: { root: document } })));
            await page.waitForSelector(live, { state: 'attached' });
            await done();
        }
    });

    test('on a phone the keyboard goes away when the answer comes', async () => {
        const typing = page => page.evaluate(() => document.activeElement.tagName === 'INPUT' ? document.activeElement.id : '');
        const wall = await open('wall', { phone: true });
        await wall.page.waitForSelector('.llv-wall.is-ready');
        await wall.page.tap('[data-llv-find]');
        await wall.page.locator('[data-llv-find]').pressSequentially('streep');
        await wall.page.tap('.llv-menu__item');
        assert.equal(await wall.text('.llv-story__name'), 'Meryl Streep');
        assert.equal(await typing(wall.page), '', 'The keyboard would cover the Wall');
        assert.equal(await wall.page.locator('.llv-menu').isVisible(), false);
        await wall.done();

        const connect = await open('connect', { phone: true });
        await connect.page.waitForSelector('.llv-chain');
        await connect.page.locator('[data-llv-person="to"]').fill('');
        await connect.page.locator('[data-llv-person="from"]').fill('cher');
        await connect.page.waitForSelector('.llv-menu__item:visible');
        const below = await connect.page.locator('.llv-menu__item:visible').evaluateAll(list => list.map(item => item.lastElementChild.getBoundingClientRect().top >= item.firstElementChild.getBoundingClientRect().bottom - 1));
        assert.deepEqual([...new Set(below)], [true], 'What a person did stands below each name, a short one too');
        for (const [side, words, next] of [['from', 'kubrick', 'llv-connect-to'], ['to', 'nolan', '']]) {
            await connect.page.tap(`[data-llv-person="${side}"]`);
            await connect.page.locator(`[data-llv-person="${side}"]`).fill(words);
            await connect.page.locator('.llv-menu__item:visible').first().tap();
            assert.equal(await typing(connect.page), next, `after the ${side} name`);
        }
        assert.match(await connect.text('.llv-subtitle.is-answer'), /films? connects? Stanley Kubrick and Christopher Nolan/);
        await connect.done();
    });

    test('on a phone "Done" leaves the matches, a tap takes one, and a tap elsewhere closes them', async () => {
        const { page, text, done } = await open('wall', { phone: true });
        await page.waitForSelector('.llv-wall.is-ready');
        const ask = async words => {
            await page.tap('[data-llv-find]');
            await page.locator('[data-llv-find]').fill(words);
            await page.waitForSelector('.llv-menu__item');
            await page.evaluate(() => document.activeElement.blur());
        };
        await ask('titanic');
        assert.equal(await page.locator('.llv-menu').isVisible(), true, 'The matches must stay when the keyboard goes');
        await page.locator('.llv-menu__item', { hasText: 'Titanic' }).first().tap();
        assert.equal(await text('.llv-story__name'), 'Titanic');
        await ask('anora');
        await page.tap('.llv-title');
        assert.equal(await page.locator('.llv-menu').isVisible(), false);
        await done();
    });

    test('the matches open above the keyboard of a phone', async () => {
        for (const [view, field] of [['wall', '[data-llv-find]'], ['connect', '#llv-connect-to']]) {
            const { page, done } = await open(view, { phone: true, width: 402, height: 714 });
            await page.waitForSelector(view === 'wall' ? '.llv-wall.is-ready' : '.llv-reach__row');
            // No browser here has such a keyboard. These are the numbers of Safari on an iPhone 17 Pro with its
            // keyboard open: the page has moved up under the field, and offsetTop tells of it once more.
            await page.evaluate(() => Object.defineProperty(window, 'visualViewport', { value: { height: 404, get pageTop() { return scrollY; }, get offsetTop() { return Math.min(scrollY, 310); } } }));
            await page.tap(field);
            await page.evaluate(() => scrollTo({ top: 151, behavior: 'instant' }));
            await page.locator(field).fill('mar');
            await page.waitForSelector('.llv-menu__item');
            const seen = await page.evaluate(at => {
                const box = document.querySelector(at).getBoundingClientRect(), menu = document.querySelector('.llv-menu:not([hidden])');
                const inside = [...menu.children].filter(item => item.getBoundingClientRect().bottom <= 404).length;
                return { field: Math.round(box.top), end: Math.round(menu.getBoundingClientRect().bottom), inside, all: menu.children.length };
            }, field);
            assert.ok(seen.field >= 0 && seen.field < 30 && seen.end <= 404 && seen.inside >= 4, `${view}: ${JSON.stringify(seen)}`);
            await page.locator('.llv-menu:not([hidden]) .llv-menu__item').last().tap();
            assert.equal(await page.locator('.llv-menu:not([hidden])').count(), 0, 'the last match can be reached');
            await done();
        }
    });

    test('a finger that slides along the Wall reads the years, and the words stay a moment', async () => {
        const { page, text, pass, done } = await open('wall', { phone: true });
        await page.waitForSelector('.llv-wall.is-ready');
        const finger = (type, along, up = 0.6) => page.evaluate(([name, x, y]) => {
            const canvas = document.querySelector('.llv-wall__canvas'), box = canvas.getBoundingClientRect();
            canvas.dispatchEvent(new PointerEvent(name, { pointerType: 'touch', bubbles: true, clientX: box.left + box.width * x, clientY: box.top + box.height * y }));
        }, [type, along, up]);
        const tip = page.locator('.llv-tip');
        await finger('pointerdown', 0.2);
        await finger('pointermove', 0.205);
        assert.equal(await tip.isVisible(), false, 'A tap that trembles is not a slide');
        const years = [];
        for (const along of [0.3, 0.5, 0.7, 0.95]) { await finger('pointermove', along); years.push(parseInt(await text('.llv-tip__where'), 10)); }
        assert.deepEqual(years, [...years].sort((a, b) => a - b));
        assert.ok(years[0] < 1965 && years[3] > 2015, years.join());
        const place = await page.evaluate(() => { const box = document.querySelector('.llv-tip').getBoundingClientRect(); return [box.left, innerWidth - box.right]; });
        assert.ok(Math.min(...place) >= 0, 'The words stay on the screen');
        await finger('pointerup', 0.95);
        await finger('pointerleave', 0.95);
        await pass(3000);
        assert.equal(await tip.isVisible(), true);
        await pass(1000);
        assert.equal(await tip.isVisible(), false);
        await done();
    });

    test('a thumb takes hold of the slider and opens a whole row', async () => {
        const { page, done } = await open('race', { phone: true });
        await page.waitForSelector('.llv-bar');
        const range = page.locator('[data-llv-range]');
        await range.evaluate(node => { node.value = 49; node.dispatchEvent(new Event('input')); });
        const box = await range.boundingBox();
        const middle = box.x + 22 + (box.width - 44) * 49 / 97;
        await page.mouse.move(middle + 17, box.y + box.height / 2 + 17);
        await page.mouse.down();
        assert.equal(await range.inputValue(), '49', '17px beside the mark the thumb already holds it');
        await page.mouse.move(middle + 77, box.y + box.height / 2);
        await page.mouse.up();
        assert.ok(Number(await range.inputValue()) > 60);
        const missed = await page.evaluate(() => [...document.querySelectorAll('.llv-bar:not(.is-away)')].filter(row => {
            const box = row.getBoundingClientRect();
            row.scrollIntoView({ block: 'center' });
            const now = row.getBoundingClientRect();
            return [0.04, 0.5, 0.96].some(part => { const hit = document.elementFromPoint(now.left + box.width * part, now.top + now.height / 2); return !hit || !hit.closest('a.llv-bar__name'); });
        }).length);
        assert.equal(missed, 0);
        await done();
    });

    // Safari on an iPhone gives up a tap when a link or a picture comes into view during that tap,
    // and a step up from opacity 0 is such a moment. No engine that runs here does that, so these
    // tests keep such moments away.
    test('The Race brings no link into view while it plays, and a tap on it stops it', async () => {
        const { page, text, pass, done } = await open('race', { still: false, phone: true });
        await page.waitForSelector('[data-llv-player]:not([hidden])');
        await page.locator('[data-llv-bars]').scrollIntoViewIfNeeded();
        await page.waitForFunction(() => document.querySelector('[data-llv-play]').textContent === 'Pause');
        for (let step = 0; step < 12; step++) {
            await pass(420);
            assert.equal(await page.locator('.llv-bar a[href]').count(), 0, `a link in ${await text('[data-llv-year]')}`);
            // In one step: the race plays on, and a row that leaves between two steps has no style at all.
            assert.ok(await page.evaluate(() => [...document.querySelectorAll('.llv-bar')].every(row => Number(getComputedStyle(row).opacity) > 0)), `a hidden row in ${await text('[data-llv-year]')}`);
        }
        await page.tap('[data-llv-bars]');
        assert.equal(await text('[data-llv-play]'), 'Play');
        const year = await text('[data-llv-year]');
        await pass(3000);
        assert.equal(await text('[data-llv-year]'), year);
        const names = await page.$$eval('.llv-bar:not(.is-away) .llv-bar__name', nodes => nodes.map(node => node.getAttribute('href')));
        assert.ok(names.length > 1 && names.every(address => /\/oscars\/name\/nm\d+\/$/.test(address)), names.join());
        assert.equal(await page.locator('.llv-bar.is-away a[href]').count(), 0, 'a row that left the race cannot be reached');

        const front = await open('front', { still: false, phone: true });
        const small = front.page.locator('[data-llv-door="race"]');
        await small.scrollIntoViewIfNeeded();
        await front.page.waitForSelector('[data-llv-door="race"].is-ready');
        // This race takes less than 5 seconds. Without a stopped clock a slow machine is at its end before the last step.
        await front.page.clock.pauseAt(new Date('2026-03-10T12:05:00'));
        await small.locator('[data-llv-again]').click();
        for (let step = 0; step < 8; step++) {
            await front.pass(500);
            assert.equal(await small.locator('.llv-bar a[href]').count(), 0, 'a link in the small race');
        }
        await front.pass(2000);
        assert.equal(await small.locator('.llv-bar a[href]').count(), 5);
        await front.done();
        await done();
    });

    test('a spotlight and a pair from "Surprise me" wait until the finger has left the glass', async () => {
        for (const [view, ready, name] of [['wall', '.llv-wall.is-ready', '.llv-story__name'], ['connect', '.llv-chain', '.llv-result .is-answer']]) {
            const { page, text, pass, done } = await open(view, { still: false, phone: true });
            await page.waitForSelector(ready);
            await pass(2600);
            const first = await text(name);
            if (view === 'connect') await page.tap('[data-llv-surprise]');
            const finger = type => page.evaluate(event => document.querySelector('.llv-title').dispatchEvent(new PointerEvent(event, { pointerType: 'touch', bubbles: true })), type);
            await finger('pointerdown');
            await pass(15000);
            assert.equal(await text(name), first, view);
            await finger('pointerup');
            await pass(2600);
            assert.notEqual(await text(name), first, view);
            await done();
        }
    });

    test('what arrives one after the other is never hidden', async () => {
        for (const [view, items] of [['connect', '.llv-chain > li'], ['play', '.llv-nominees__item'], ['front', '.llv-mini__item']]) {
            const { page, done } = await open(view, { still: false, phone: true });
            if (view === 'front') await page.locator('[data-llv-door="connect"]').scrollIntoViewIfNeeded();
            await page.waitForSelector(items, { state: 'attached' });
            const start = await page.evaluate(selector => [...document.querySelectorAll(selector)].map(node => {
                const moves = node.getAnimations();
                moves.forEach(move => { move.pause(); move.currentTime = 0; });
                return moves.length ? Number(getComputedStyle(node).opacity) : -1;
            }), items);
            assert.ok(start.length > 2 && start.every(value => value > 0 && value < 0.1), `${view}: ${start.join()}`);
            await done();
        }
    });

    test('a finger leaves no hover on the button that it touched', async () => {
        const ground = page => page.locator('[data-llv-speed]').evaluate(node => getComputedStyle(node).backgroundColor);
        const phone = await open('race', { phone: true });
        await phone.page.waitForSelector('[data-llv-player]:not([hidden])');
        const before = await ground(phone.page);
        await phone.page.tap('[data-llv-speed]');
        assert.equal(await phone.text('[data-llv-speed]'), '2x');
        assert.equal(await ground(phone.page), before);
        await phone.done();
        const desk = await open('race');
        await desk.page.waitForSelector('[data-llv-player]:not([hidden])');
        await desk.page.hover('[data-llv-speed]');
        assert.equal(await ground(desk.page) !== before, await desk.page.evaluate(() => matchMedia('(hover: hover)').matches));
        await desk.done();
    });

    test('a phone on its side shows the name and the whole Wall in one screen', async () => {
        for (const [width, height] of [[667, 320], [844, 340], [932, 380]]) {
            const { page, done } = await open('wall', { phone: true, width, height });
            await page.waitForSelector('.llv-wall.is-ready');
            const tall = await page.evaluate(() => document.querySelector('.llv-wall__stage').getBoundingClientRect().bottom - document.querySelector('.llv-story').getBoundingClientRect().top);
            assert.ok(tall <= height, `${tall}px at ${width}x${height}`);
            const { gold, other } = await paint(page);
            assert.ok(gold > 1000 && other > gold);
            await done();
        }
    });

    for (const width of [320, 390, 1280]) {
        test(`every view fits ${width}px, can be tapped and can be read`, async () => {
            for (const [view, ready] of [['front', '.llv-door.is-ready .llv-quick__card'], ['connect', '.llv-reach__row'], ['race', '.llv-bar'], ['play/97', '[data-llv-card]']]) {
                const { page, done } = await open(view, { width, phone: width < 400 });
                if (view === 'front') await page.locator('[data-llv-door="play"]').scrollIntoViewIfNeeded();
                await page.waitForSelector(ready);
                const faults = await page.evaluate(() => {
                    const found = [];
                    const say = node => `${node.className || node.tagName}: ${node.textContent.trim().slice(0, 40)}`;
                    if (document.documentElement.scrollWidth > window.innerWidth) found.push(`the page is ${document.documentElement.scrollWidth}px wide`);
                    document.querySelectorAll('.llv button, .llv-links a, .llv input, .llv-actions a, a.llv-strip__button, .llv-years__item').forEach(node => {
                        const box = node.getBoundingClientRect();
                        if (box.width && box.height < 44) found.push(`${say(node)} is ${box.height}px high`);
                    });
                    const words = document.createTreeWalker(document.querySelector('.llv-page'), NodeFilter.SHOW_TEXT);
                    while (words.nextNode()) {
                        const node = words.currentNode.parentElement;
                        if (!words.currentNode.data.trim() || !node.getBoundingClientRect().width || node.closest('script, .llv-sr')) continue;
                        if (parseFloat(getComputedStyle(node).fontSize) < 13) found.push(`${say(node)} is set in ${getComputedStyle(node).fontSize}`);
                    }
                    // An iPhone zooms into a field with smaller letters, and stays there.
                    document.querySelectorAll('.llv input:not([type="range"])').forEach(node => { if (parseFloat(getComputedStyle(node).fontSize) < 16) found.push(`${node.id} zooms`); });
                    return found;
                });
                assert.deepEqual(faults, [], `${view} at ${width}px`);
                await assertSquareSurfaces(page, `${view} at ${width}px`);
                await done();
            }
        });
    }
});
