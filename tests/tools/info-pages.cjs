/* The list of ceremonies, the Explorer and the about page in a browser, as a visitor gets them.
 * One PHP process (tests/fixtures/ledger-info-pages.php) draws every address over data/oscars.csv
 * and answers the REST routes. The files are those that the page asks for. Pictures are plain. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawn } = require('node:child_process');
const readline = require('node:readline');
// LEDGER_ENGINE=webkit runs the same checks in the engine of Safari, which every browser on an iPhone uses.
const engine = require('playwright-core')[process.env.LEDGER_ENGINE || 'chromium'];

const root = path.resolve(__dirname, '../..');
const SITE = 'https://example.test';
const PAGES = { '/oscars/ceremonies/': 'ceremonies', '/oscars/about/': 'about', '/oscars/explore/': 'explore' };
const TYPES = { '.css': 'text/css', '.js': 'text/javascript', '.webp': 'image/webp' };
// What the theme says about every page: a header, its own colors, the font of the text for every link and span, and gold for every link, whatever a component says.
const THEME = 'html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif;overflow-x:clip}header{height:66px}@media (min-width:1025px){header{position:sticky;top:0;z-index:99;background:#0a1520}}*,*::before,*::after{box-sizing:border-box}button,input,select{font:inherit}p,li,a,span,button,input,select{font-family:"Tiempos Text",Georgia,"Times New Roman",serif}'
    + 'body.aat-shell-page h1,body.aat-shell-page h2,body.aat-shell-page h3{font-size:40px;letter-spacing:.04em;margin:0 0 24px}'
    + 'body:not(.wp-admin) a:not(.button):not(.wp-block-button__link):not(.lunara-button):not(.lunara-button-ghost):not(.lunara-btn):not(.aat-btn){color:#e0c481!important}';
const picture = (w, h) => `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="${w}" height="${h}" fill="#29465a"/><path d="M0 ${h}L${w} 0V${h}Z" fill="#8a5a3c"/></svg>`;

let browser;
const sites = {};

/** The program that draws the site. `state` is "" or "nominations": the weeks before an Oscar night. */
function site(state) {
    if (sites[state]) return sites[state];
    // Node gives PHP a socket to read from, and PHP leaves a socket that is quiet for 60 seconds. Tests that need no new page take longer.
    const worker = spawn(process.env.PHP_BINARY || 'php', ['-d', 'default_socket_timeout=-1', path.join(root, 'tests/fixtures/ledger-info-pages.php'), state], { stdio: ['pipe', 'pipe', 'inherit'] });
    const waiting = [];
    readline.createInterface({ input: worker.stdout }).on('line', line => { const next = waiting.shift(); try { next.resolve(JSON.parse(line)); } catch { next.reject(new Error(`${next.name}: ${line.slice(0, 400)}`)); } });
    worker.on('exit', () => waiting.splice(0).forEach(one => one.reject(new Error(`${one.name}: PHP stopped`))));
    return sites[state] = { worker, waiting, known: new Map() };
}

/** What the site answers for one name, see tests/fixtures/ledger-info-pages.php. */
function draw(name, state = '') {
    const { worker, waiting, known } = site(state);
    if (!known.has(name)) {
        known.set(name, new Promise((resolve, reject) => {
            if (worker.exitCode !== null) throw new Error(`${name}: PHP stopped`);
            waiting.push({ resolve, reject, name });
            worker.stdin.write(name + '\n');
        }));
    }
    return known.get(name);
}

async function start() {
    site('');
    // The about page draws with WebGL. A test machine has no graphics card, and Chrome asks for this word before it draws without one.
    browser = await engine.launch({ headless: true, ...(engine.name() === 'chromium' ? { args: ['--enable-unsafe-swiftshader'], ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}) } : {}) });
}

async function stop() {
    await browser.close();
    Object.values(sites).forEach(one => one.worker.stdin.end());
}

/**
 * Opens an address of the site. `still` asks for reduced motion: then a page changes at once and never by itself.
 * `stopped` stops the clock of the page: only `pass` moves it. `answer` can take over a request: it gets the URL and
 * returns what page.route().fulfill() takes, or nothing. `before` runs in the page before its scripts. `density` is
 * how many pixels the screen has for each point. `camera` is how much of the screen a phone on its side keeps for its
 * camera, at the left and at the right. `state` is "nominations" for the site in the weeks before an Oscar night.
 * `complete` waits for all pictures of the page. A test that holds them back says no.
 */
async function open(address, { state = '', phone = false, width = phone ? 390 : 1280, height = phone ? 664 : 800, still = true, stopped = false, javaScript = true, answer = null, before = null, density = 1, camera = 0, complete = true } = {}) {
    const session = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: density, reducedMotion: still ? 'reduce' : 'no-preference', javaScriptEnabled: javaScript, ...(phone ? { isMobile: true, hasTouch: true } : {}) });
    const page = await session.newPage();
    page.setDefaultTimeout(10000);
    const errors = [], asked = [], pending = new Set(); // What the page asked for, and what has no answer yet.
    page.on('pageerror', error => errors.push(error.message));
    if (before) await page.addInitScript(before);
    if (stopped) {
        await page.clock.install({ time: new Date('2026-03-10T12:00:00') });
        await page.clock.pauseAt(new Date('2026-03-10T12:01:00')); // Without this the time runs on between two steps of a test. A busy machine needs seconds to come here, so the time stops a minute later.
    }
    await page.route('**/*', route => {
        const url = new URL(route.request().url());
        asked.push(url.href);
        pending.add(url.href);
        return serve(route, url).finally(() => pending.delete(url.href));
    });
    async function serve(route, url) {
        const mine = answer && await answer(url);
        if (mine) return route.fulfill(mine).catch(() => {});
        if (url.origin !== SITE || url.pathname.startsWith('/media/')) { // The scenes of TMDB, and the pictures of the library.
            return /\.jpg$/.test(url.pathname) ? route.fulfill({ contentType: 'image/svg+xml', body: url.origin === SITE ? picture(200, 300) : picture(1280, 720) }).catch(() => {}) : route.abort();
        }
        if (url.pathname.startsWith('/plugin/')) {
            const file = path.join(root, url.pathname.slice(8));
            // Only a real phone knows env(safe-area-inset-left). The rules get its number here.
            const body = camera && file.endsWith('.css') ? fs.readFileSync(file, 'utf8').replace(/env\(safe-area-inset-(?:left|right),\s*0px\)/g, `${camera}px`) : fs.readFileSync(file);
            return route.fulfill({ contentType: TYPES[path.extname(file)], body });
        }
        const rest = url.pathname.match(/^\/wp-json\/lunara-ledger\/v1(\/.+)$/);
        if (rest) return route.fulfill({ contentType: 'application/json', body: JSON.stringify(await draw(`rest${rest[1]}${url.search}`, state)) }).catch(() => {});
        const name = PAGES[url.pathname];
        if (url.searchParams.get('fragment') === '1') {
            url.searchParams.delete('fragment');
            return route.fulfill({ contentType: 'application/json', body: JSON.stringify(await draw(`fragment${url.search}`, state)) }).catch(() => {});
        }
        if (!name) return route.request().isNavigationRequest() ? route.fulfill({ contentType: 'text/html', body: `<!doctype html><title>${url.pathname}</title>` }) : route.abort();
        const { html, files } = await draw(name + (name === 'explore' ? url.search : ''), state);
        const links = files.filter(file => file.endsWith('.css')).map(file => `<link rel="stylesheet" href="${file}">`).join('');
        const scripts = files.filter(file => file.endsWith('.js')).map(file => `<script src="${file}" defer></script>`).join('');
        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${name}</title>${links}<style>${THEME}</style></head><body class="aat-shell-page"><header></header><main id="main">${html}</main><footer style="height:300px"></footer>${scripts}</body></html>` });
    }
    await page.goto(SITE + address, { waitUntil: complete ? 'load' : 'domcontentloaded' }).catch(error => { throw new Error(`${address} did not load: ${error.message.split('\n')[0]} It asked for ${asked.length} files. No answer yet: ${Array.from(pending).join(', ') || 'none'}`); });
    return { page, errors, asked, pass: ms => page.clock.runFor(ms), done: async () => { assert.deepEqual(errors, []); await session.close(); } };
}

/** Waits until a canvas shows what the last tap asked for: it draws in the next frame. A picture of the page does not wait for that in the engine of Safari. */
const drawn = page => page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(() => setTimeout(done)))));

/** Another size of the window. The page answers in the next frame, in the engine of Safari one later. */
async function resize(page, width, height) {
    await page.setViewportSize({ width, height });
    await drawn(page);
}

/** Waits for what comes in real time, such as a decoded picture: 10 seconds, not a number of turns, because a busy machine needs longer. */
async function until(look, step = () => new Promise(go => setTimeout(go, 30))) {
    for (const end = Date.now() + 10000; !await look() && Date.now() < end;) await step();
}

/** What is wrong on the page for a hand or an eye: a list of words. `controls` are the things that a finger touches. */
const faults = (page, controls) => page.evaluate(controls => {
    const wrong = [], seen = node => { const box = node.getBoundingClientRect(), style = getComputedStyle(node); return box.width > 1 && box.height > 1 && style.visibility !== 'hidden' && +style.opacity > 0.05 && !node.closest('[aria-hidden="true"],noscript') && node.checkVisibility(); };
    const say = node => `${node.tagName.toLowerCase()}.${String(node.className).split(' ')[0]} "${node.textContent.trim().replace(/\s+/g, ' ').slice(0, 30)}"`;
    const wide = document.documentElement.scrollWidth;
    if (wide > innerWidth) wrong.push(`the page is ${wide}px wide on a screen of ${innerWidth}`);
    document.querySelectorAll(controls).forEach(node => {
        const box = node.getBoundingClientRect();
        if (seen(node) && (box.height < 43.5 || box.width < 43.5)) wrong.push(`${say(node)} is only ${Math.round(box.width)}x${Math.round(box.height)}`);
    });
    const walk = document.createTreeWalker(document.querySelector('#main'), NodeFilter.SHOW_TEXT);
    for (let text = walk.nextNode(); text; text = walk.nextNode()) {
        const node = text.parentElement;
        if (!text.data.trim() || /^(SCRIPT|STYLE|OPTION|NOSCRIPT)$/.test(node.tagName)) continue;
        // The font of the titles is one file with all its weights. A bold word in the font of the text costs one more file, and the first view waits for it.
        if (node.getClientRects().length && +getComputedStyle(node).fontWeight >= 500 && !getComputedStyle(node).fontFamily.includes('Headline')) wrong.push(`${say(node)} is bold in the font of the text`);
        if (!seen(node)) continue;
        if (parseFloat(getComputedStyle(node).fontSize) < 13) wrong.push(`${say(node)} has letters of ${getComputedStyle(node).fontSize}`);
    }
    // Safari on a phone makes the page larger when a finger takes a field with small letters, and leaves it so.
    document.querySelectorAll('#main :is(select, textarea, input:not([type=checkbox], [type=radio], [type=range]))').forEach(node => {
        if (seen(node) && parseFloat(getComputedStyle(node).fontSize) < 16) wrong.push(`the field ${node.name || node.id} has letters of ${getComputedStyle(node).fontSize}`);
    });
    // Letters on a ground of their own color: a button is never gold on gold.
    const light = color => { const [r, g, b, a = 1] = (color.match(/[\d.]+/g) || [0, 0, 0, 0]).map(Number); const one = c => (c /= 255) <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; return a < 0.9 ? null : 0.2126 * one(r) + 0.7152 * one(g) + 0.0722 * one(b); };
    document.querySelectorAll('#main :is(a,button)').forEach(node => {
        const ground = light(getComputedStyle(node).backgroundColor), inner = Array.from(node.querySelectorAll('span,b,strong')).filter(part => seen(part) && Array.from(part.childNodes).some(one => one.nodeType === 3 && one.data.trim()));
        if (ground === null || !seen(node) || !node.textContent.trim()) return;
        (inner.length ? inner : [node]).forEach(part => {
            const ink = light(getComputedStyle(part).color);
            if (ink !== null && (Math.max(ink, ground) + 0.05) / (Math.min(ink, ground) + 0.05) < 4.5) wrong.push(`${say(node)} has letters of nearly the same color as its ground`);
        });
    });
    return Array.from(new Set(wrong));
}, controls);

module.exports = { SITE, draw, drawn, faults, open, resize, start, stop, until };
