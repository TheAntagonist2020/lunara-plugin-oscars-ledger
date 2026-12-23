/* Phase 3 interactive Playwright runtime test for F11, F12, and F13:
 *   - Grouped typeahead on /oscars/ landing (groups headings, keyboard nav, XSS safety,
 *     in-flow non-clipping under overflow:hidden shell, direct dossier jump, Swup teardown)
 *   - 6 Records & Milestones presets on /oscars/explore/ (active state sync, removable chip, 44px/0px)
 *   - Multi-entity comparison UX (2-4 entities, + Compare add mode, OR/AND toggle, Remove)
 *   - Progressive mobile filter drawer at 390px (JS-on sticky bar + 0px square slide-over
 *     open/filter/Escape/teardown) AND zero-JS fallback at 320px/390px keeping filters open in-flow.
 */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const { chromium } = require('playwright-core');

const jsSource = fs.readFileSync(path.join(__dirname, '../assets/js/ledger-explorer.js'), 'utf8');
const cssSource = fs.readFileSync(path.join(__dirname, '../assets/css/ledger-explorer.css'), 'utf8');

const PRESETS = [
    ['most-wins-film', 'Most Wins by Film', '?preset=most-wins-film&by=film'],
    ['most-nominated-people', 'Most Nominated People', '?preset=most-nominated-people&by=person&sort=nominations'],
    ['big-five', 'Big Five Winners', '?preset=big-five&by=film'],
    ['acting-sweeps', 'Acting Sweeps', '?preset=acting-sweeps&by=film'],
    ['international-milestones', 'International Milestones', '?preset=international-milestones&winner=1'],
    ['unwon', 'Most Nominated Without a Win', '?preset=unwon&by=person&sort=nominations'],
];

const ENTITIES = {
    nm0000658: { id: 'nm0000658', kind: 'Person', name: 'Meryl Streep', noms: 21, wins: 3, ceremonies: 21, url: '/oscars/name/nm0000658/' },
    nm0000370: { id: 'nm0000370', kind: 'Person', name: 'Walt Disney', noms: 64, wins: 26, ceremonies: 26, url: '/oscars/name/nm0000370/' },
    tt0120338: { id: 'tt0120338', kind: 'Film', name: 'Titanic', noms: 14, wins: 11, ceremonies: 1, url: '/oscars/title/tt0120338/' },
};

let origin = '';
let searchRequests = [];

function renderRegions(params) {
    const preset = params.get('preset') || '';
    const entityCsv = params.get('entity') || '';
    const entities = entityCsv ? entityCsv.split(',').filter(Boolean) : [];
    const compare = params.get('compare') === '1' && entities.length >= 2;
    const category = params.get('category') || '';
    const activeCount = [preset, category, entities.length ? 'e' : ''].filter(Boolean).length;
    const summary = activeCount ? `${activeCount} filters active` : 'All nominations';

    const filters = `
        <div class="lle-mobile-bar" data-lle-mobile-bar>
            <span class="lle-mobile-bar__summary">${summary}</span>
            <button type="button" class="lle-mobile-bar__btn" data-lle-drawer-open aria-expanded="false" aria-controls="lle-filter-drawer">${activeCount ? `Filters (${activeCount})` : 'Filters'}</button>
        </div>
        <div class="lle-drawer-backdrop" data-lle-drawer-close aria-hidden="true"></div>
        <form id="lle-filter-drawer" class="lle-filters" action="${origin}/oscars/explore/" method="get" data-lle-filters>
            <div class="lle-drawer-head"><span class="lle-drawer-head__title">Filters</span><button type="button" class="lle-drawer-close" data-lle-drawer-close aria-label="Close filters">×</button></div>
            <div class="lle-filters__row">
                <label class="lle-field"><span class="lle-field__label">Category</span>
                    <select name="category" class="lle-select">
                        <option value="">All categories</option>
                        <option value="best-picture"${category === 'best-picture' ? ' selected' : ''}>Best Picture (601)</option>
                    </select>
                </label>
            </div>
            ${entityCsv ? `<input type="hidden" name="entity" value="${entityCsv}">` : ''}
            ${preset ? `<input type="hidden" name="preset" value="${preset}">` : ''}
            ${compare ? '<input type="hidden" name="compare" value="1">' : ''}
            <div class="lle-drawer-foot"><button type="button" class="lle-drawer-done" data-lle-drawer-close>Show results</button></div>
            <noscript><button class="lle-apply" type="submit">Apply</button></noscript>
        </form>`;

    const presetInfo = PRESETS.find(p => p[0] === preset);
    const chips = [
        presetInfo ? `<span class="lle-chip lle-chip--preset"><span class="lle-chip__kind">Milestone</span> ${presetInfo[1]} <a class="lle-chip__x" data-lle-nav href="${origin}/oscars/explore/">×</a></span>` : '',
        ...entities.map(id => {
            const rest = entities.filter(x => x !== id);
            const nextUrl = rest.length ? `${origin}/oscars/explore/?entity=${rest.join(',')}` : `${origin}/oscars/explore/`;
            return `<span class="lle-chip"><span class="lle-chip__kind">${(ENTITIES[id] && ENTITIES[id].kind) || 'Entry'}</span> ${(ENTITIES[id] && ENTITIES[id].name) || id} <a class="lle-chip__x" data-lle-nav href="${nextUrl}">×</a></span>`;
        }),
    ].filter(Boolean).join('');

    let debrief = '';
    if (entities.length === 1 && ENTITIES[entities[0]]) {
        const e = ENTITIES[entities[0]];
        debrief = `<aside class="lle-debrief"><div class="lle-debrief__body"><h2 class="lle-debrief__name">${e.name}</h2><p class="lle-debrief__links"><a href="${origin}${e.url}">Full Oscar profile</a> <button type="button" class="lle-compare-trigger" data-lle-compare-add>+ Compare</button></p></div></aside>`;
    } else if (entities.length >= 2) {
        const combinedUrl = `${origin}/oscars/explore/?entity=${entities.join(',')}&compare=1`;
        const sharedUrl = `${origin}/oscars/explore/?entity=${entities.join(',')}`;
        const cards = entities.map(id => {
            const e = ENTITIES[id] || { id, kind: 'Entry', name: id, noms: 1, wins: 0, ceremonies: 1, url: '#' };
            const rest = entities.filter(x => x !== id);
            const removeUrl = rest.length ? `${origin}/oscars/explore/?entity=${rest.join(',')}` : `${origin}/oscars/explore/`;
            return `<article class="lle-compare__card" data-compare-card="${id}"><h3 class="lle-compare__name"><a href="${origin}${e.url}">${e.name}</a></h3><dl class="lle-compare__stats"><div><dt>Nominations</dt><dd>${e.noms}</dd></div><div><dt>Wins</dt><dd>${e.wins}</dd></div></dl><div class="lle-compare__actions"><a class="lle-compare__remove" data-lle-nav href="${removeUrl}">Remove</a></div></article>`;
        }).join('');
        debrief = `<aside class="lle-debrief lle-compare"><div class="lle-compare__head"><h2 class="lle-compare__title">Comparing ${entities.length} records</h2><div class="lle-compare__controls"><div class="lle-compare__mode"><a class="lle-compare__mode-link${compare ? ' is-active' : ''}" data-lle-nav${compare ? ' aria-current="true"' : ''} href="${combinedUrl}">Combined (OR)</a><a class="lle-compare__mode-link${!compare ? ' is-active' : ''}" data-lle-nav${!compare ? ' aria-current="true"' : ''} href="${sharedUrl}">Shared (AND)</a></div><button type="button" class="lle-compare-trigger" data-lle-compare-add>+ Add to compare</button></div></div><div class="lle-compare__grid">${cards}</div></aside>`;
    }

    return {
        filters,
        chips: chips ? `<div class="lle-chips">${chips}</div>` : '',
        debrief,
        status: `<p id="lle-status" class="lle-status">${params.toString() || 'default'}</p>`,
        results: `<article class="lle-row">Row for ${params.toString() || 'default'}</article>`,
        pager: '',
    };
}

function explorerHtml(params) {
    const regions = renderRegions(params);
    const activePreset = params.get('preset') || '';
    const presetHtml = PRESETS.map(([slug, label, qs]) => {
        const active = slug === activePreset;
        return `<a class="lle-preset${active ? ' is-active' : ''}" data-lle-nav data-lle-preset="${slug}"${active ? ' aria-current="true"' : ''} href="${origin}/oscars/explore/${qs}">${label}</a>`;
    }).join('');
    return `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Oscar Ledger Explorer</title><link rel="stylesheet" href="/explorer.css"></head><body style="margin:0;background:#0a1520;color:#fafbfc"><main id="main"><div id="lle" class="lle" data-lle-root data-lle-base="${origin}/oscars/explore/" data-lle-search="${origin}/wp-json/lunara-ledger/v1/search" data-lle-snapshot="{}"><section class="lle-hero"><div class="lle-hero__inner"><h1 id="lle-title" class="lle-title">Oscar Ledger Explorer</h1><form class="lle-search" role="search" action="${origin}/oscars/explore/" method="get" data-lle-search-form><div class="lle-compare-banner" data-lle-compare-banner hidden><span>Search to add</span><button type="button" class="lle-compare-banner__cancel" data-lle-compare-cancel>Cancel</button></div><div class="lle-combobox"><input id="lle-q" class="lle-search__input" name="q" type="search" role="combobox" aria-expanded="false" aria-controls="lle-suggest" aria-autocomplete="list"><button class="lle-search__go" type="submit">Search</button><ul id="lle-suggest" class="lle-suggest" role="listbox" hidden></ul></div></form><nav class="lle-try lle-presets" aria-label="Records and milestones"><span class="lle-presets__label">Records &amp; Milestones</span>${presetHtml}</nav></div></section><div class="lle-bar" data-lle-region="filters">${regions.filters}</div><div class="lle-body"><div data-lle-region="chips">${regions.chips}</div><div data-lle-region="debrief">${regions.debrief}</div><div data-lle-region="status">${regions.status}</div><div class="lle-results" data-lle-region="results" aria-busy="false">${regions.results}</div><div data-lle-region="pager">${regions.pager}</div></div></div></main><script src="/explorer.js"></script></body></html>`;
}

function landingHtml() {
    const presetHtml = PRESETS.map(([slug, label, qs]) => `<a class="lle-preset" href="${origin}/oscars/explore/${qs}">${label}</a>`).join('');
    return `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lunara Film Oscar Ledger</title><link rel="stylesheet" href="/explorer.css"><style>.lunara-oscars-research-shell{overflow:hidden!important;padding:16px;}</style></head><body style="margin:0;background:#0a1520;color:#fafbfc"><main id="main"><div class="lunara-oscars-research-shell"><div class="lle lle--landing" data-lle-quick-search data-lle-base="${origin}/oscars/explore/" data-lle-search="${origin}/wp-json/lunara-ledger/v1/search"><form class="lle-search lle-search--landing" role="search" action="${origin}/oscars/explore/" method="get" data-lle-search-form><div class="lle-combobox"><input id="lle-landing-q" class="lle-search__input" name="q" type="search" role="combobox" aria-expanded="false" aria-controls="lle-landing-suggest" aria-autocomplete="list"><button class="lle-search__go" type="submit">Search</button></div><ul id="lle-landing-suggest" class="lle-suggest" role="listbox" hidden></ul></form><nav class="lle-try lle-presets lle-presets--landing" aria-label="Records and milestones"><span class="lle-presets__label">Records &amp; Milestones</span>${presetHtml}</nav></div></div></main><script src="/explorer.js"></script></body></html>`;
}

const server = http.createServer((req, res) => {
    const u = new URL(req.url, origin);
    if (u.pathname === '/explorer.js') { res.setHeader('Content-Type', 'text/javascript'); res.end(jsSource); return; }
    if (u.pathname === '/explorer.css') { res.setHeader('Content-Type', 'text/css'); res.end(cssSource); return; }
    if (u.pathname === '/wp-json/lunara-ledger/v1/search') {
        searchRequests.push(u.search);
        const q = u.searchParams.get('q') || '';
        if (q === 'broken') {
            res.statusCode = 500;
            res.setHeader('Content-Type', 'text/plain');
            res.end('not-json');
            return;
        }
        res.setHeader('Content-Type', 'application/json');
        if (q === 'eviltest') {
            res.end(JSON.stringify({
                query: q,
                results: [],
                groups: {
                    films: [{ type: 'film', id: 'tt0120338', name: 'Off Origin Film', nominations: 14, wins: 11, url: 'https://evil.example/phish', image: '', explore: { entity: 'tt0120338' } }],
                },
            }));
            return;
        }
        if (q === 'nullitem') {
            res.end(JSON.stringify({
                query: q,
                results: [],
                groups: {
                    films: [null, { type: 'film', id: 'tt0120338', name: 'Safe Valid Film', nominations: 14, wins: 11, url: `${origin}/oscars/title/tt0120338/`, image: '', explore: { entity: 'tt0120338' } }],
                },
            }));
            return;
        }
        res.end(JSON.stringify({
            query: q,
            results: [],
            groups: {
                films: [{ type: 'film', id: 'tt0120338', name: 'Titanic <img src=x onerror=alert(1)>', nominations: 14, wins: 11, url: `${origin}/oscars/title/tt0120338/`, image: '', explore: { entity: 'tt0120338' } }],
                people: [{ type: 'person', id: 'nm0000370', name: 'Walt Disney', nominations: 64, wins: 26, url: `${origin}/oscars/name/nm0000370/`, image: '', explore: { entity: 'nm0000370' } }],
                ceremonies: [{ type: 'ceremony', id: '96', name: '96th Academy Awards (films of 2023)', nominations: 120, wins: 23, url: `${origin}/oscars/ceremony/96/`, image: '', explore: { ceremony: 96 } }],
                categories: [{ type: 'category', id: 'best-picture', name: 'Best Picture', nominations: 601, wins: 97, url: `${origin}/oscars/category/best-picture/`, image: '', explore: { category: 'best-picture' } }],
                studios: [{ type: 'company', id: 'co0002663', name: 'Warner Bros.', nominations: 18, wins: 6, url: `${origin}/oscars/company/co0002663/`, image: '', explore: { entity: 'co0002663' } }],
            },
        }));
        return;
    }
    if (u.pathname === '/oscars/') {
        res.setHeader('Content-Type', 'text/html'); res.end(landingHtml()); return;
    }
    if (u.pathname === '/oscars/title/tt0120338/') {
        res.setHeader('Content-Type', 'text/html'); res.end('<!doctype html><html><body><h1>Titanic Dossier</h1></body></html>'); return;
    }
    if (u.pathname === '/oscars/explore/') {
        if (u.searchParams.get('fragment') === '1') {
            const p = new URLSearchParams(u.searchParams);
            p.delete('fragment');
            const qs = p.toString();
            res.setHeader('Content-Type', 'application/json');
            res.end(JSON.stringify({ url: `${origin}/oscars/explore/${qs ? '?' + qs : ''}`, title: `Explorer ${qs}`, regions: renderRegions(p) }));
            return;
        }
        res.setHeader('Content-Type', 'text/html'); res.end(explorerHtml(u.searchParams)); return;
    }
    res.statusCode = 404; res.end('Not found');
});

(async () => {
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    origin = 'http://127.0.0.1:' + server.address().port;
    const browser = await chromium.launch({ headless: true, ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}) });
    let checks = 0;
    const check = (actual, expected, msg) => { assert.deepEqual(actual, expected, msg); checks++; };

    try {
        // 1. /oscars/ Landing Instant Grouped Typeahead + In-flow non-clipping + Direct Dossier Jump + Swup Teardown.
        const lp = await browser.newPage({ viewport: { width: 390, height: 844 } });
        const errors = []; lp.on('pageerror', e => errors.push(e.message));
        await lp.goto(`${origin}/oscars/`);
        check(await lp.locator('.lle-presets--landing .lle-preset').count(), 6, 'Landing renders all 6 Records & Milestones presets');
        // The live landing shell is a grid, and a grid column grows to the width of its content.
        const widths = await lp.locator('.lunara-oscars-research-shell').evaluate(shell => {
            shell.style.cssText = 'display:grid;width:240px;box-sizing:border-box';
            const block = shell.firstElementChild.offsetWidth;
            shell.style.cssText = '';
            return block;
        });
        check(widths, 208, 'The landing search is as wide as its shell on a phone, not as wide as its field');
        await lp.locator('#lle-landing-q').fill('titanic');
        await lp.waitForSelector('#lle-landing-suggest [role="option"]');
        check(searchRequests.some(s => s.includes('grouped=1')), true, 'Grouped typeahead requests grouped=1');
        const groupHeadings = await lp.locator('#lle-landing-suggest [role="presentation"]').allTextContents();
        check(groupHeadings, ['Films', 'People', 'Ceremonies', 'Categories', 'Studios'], 'Grouped typeahead renders all 5 canonical section headings');
        check(await lp.locator('#lle-landing-suggest [role="option"] img').count(), 0, 'Grouped typeahead escapes XSS payload via textContent');
        const landingSuggestPos = await lp.locator('#lle-landing-suggest').evaluate(el => getComputedStyle(el).position);
        check(landingSuggestPos, 'static', 'Landing suggestions render in-flow (position: static) so overflow:hidden shell cannot clip them');

        // Keyboard navigation skips presentation headings and selects options cleanly.
        await lp.locator('#lle-landing-q').press('ArrowDown');
        check(await lp.locator('#lle-landing-suggest [role="option"]').nth(0).getAttribute('aria-selected'), 'true', 'ArrowDown highlights first option skipping group heading');
        await lp.locator('#lle-landing-q').press('ArrowDown');
        check(await lp.locator('#lle-landing-suggest [role="option"]').nth(1).getAttribute('aria-selected'), 'true', 'Second ArrowDown advances to next option across group boundary');
        await lp.locator('#lle-landing-q').press('ArrowUp');
        await lp.locator('#lle-landing-q').press('Enter');
        await lp.waitForURL('**/oscars/title/tt0120338/');
        check(new URL(lp.url()).pathname, '/oscars/title/tt0120338/', 'Landing quick-search jumps directly to canonical film dossier');

        // Verify Swup teardown cleans up landing quick search.
        await lp.goto(`${origin}/oscars/`);
        await lp.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document.querySelector('#main') } })));
        check(errors, [], 'Landing quick-search raises no browser errors');
        await lp.close();

        // 2. /oscars/explore/: 6 Presets + Multi-Entity Comparison (2-4 entities, OR/AND toggle, add/remove).
        const ep = await browser.newPage({ viewport: { width: 1280, height: 900 } });
        ep.on('pageerror', e => errors.push(e.message));
        await ep.goto(`${origin}/oscars/explore/`);
        check(await ep.locator('.lle-presets .lle-preset').count(), 6, 'Explorer renders all 6 curated Records & Milestones presets');
        const presetHeights = await ep.locator('.lle-presets .lle-preset').evaluateAll(els => els.every(el => el.getBoundingClientRect().height >= 43.9 && getComputedStyle(el).borderRadius === '0px'));
        check(presetHeights, true, 'All 6 preset links keep >=44px touch target and 0px square corners');

        await ep.locator('[data-lle-preset="big-five"]').click();
        await ep.waitForURL('**/?preset=big-five&by=film');
        check(await ep.locator('[data-lle-preset="big-five"]').getAttribute('aria-current'), 'true', 'Active preset sets aria-current="true" after fragment swap');
        check(await ep.locator('.lle-chip--preset').count(), 1, 'Active preset renders a removable Milestone chip');

        // Single entity -> click "+ Compare" -> pick Walt Disney -> 2-entity comparison with Combined (OR) active!
        await ep.goto(`${origin}/oscars/explore/?entity=nm0000658`);
        await ep.locator('[data-lle-compare-add]').click();
        check(await ep.locator('[data-lle-compare-banner]').isVisible(), true, 'Clicking + Compare opens compare-add banner');
        await ep.locator('#lle-q').fill('disney');
        await ep.waitForSelector('#lle-suggest [role="option"]');
        // Compare mode filters out ceremonies and categories so only entities remain!
        const compareOptKinds = await ep.locator('#lle-suggest .lle-suggest__kind').allTextContents();
        check(compareOptKinds.includes('Ceremony') || compareOptKinds.includes('Category'), false, 'Compare-add mode restricts typeahead suggestions to comparable entities');
        await ep.locator('#lle-suggest [role="option"]').nth(1).dispatchEvent('mousedown');
        await ep.waitForURL('**/?entity=nm0000370%2Cnm0000658&compare=1');
        check(await ep.locator('[data-compare-card]').count(), 2, 'Comparison renders side-by-side cards for both entities');
        check(await ep.locator('.lle-compare__mode-link.is-active').textContent(), 'Combined (OR)', 'Adding a second entity enables Combined (OR) mode');

        // Toggle to Shared (AND) mode.
        await ep.locator('.lle-compare__mode-link', { hasText: 'Shared (AND)' }).click();
        await ep.waitForURL(u => u.searchParams.get('entity') === 'nm0000370,nm0000658' && !u.searchParams.has('compare'));
        check(await ep.locator('.lle-compare__mode-link.is-active').textContent(), 'Shared (AND)', 'Shared (AND) toggle drops compare=1');

        // Remove one entity -> returns cleanly to single entity debrief.
        await ep.locator('[data-compare-card="nm0000370"] .lle-compare__remove').click();
        await ep.waitForURL('**/?entity=nm0000658');
        check(await ep.locator('[data-compare-card]').count(), 0, 'Removing down to 1 entity exits comparison grid');
        check(await ep.locator('.lle-debrief__name').textContent(), 'Meryl Streep', 'Remaining entity renders standard single Debrief');
        check(errors, [], 'Explorer preset and comparison flows raise no browser errors');
        await ep.close();

        // 3. Progressive Mobile Filter Drawer (390px JS-on) + Zero-JS fallback (320px & 390px).
        const mp = await browser.newPage({ viewport: { width: 390, height: 844 } });
        mp.on('pageerror', e => errors.push(e.message));
        await mp.goto(`${origin}/oscars/explore/`);
        check(await mp.locator('#lle').evaluate(el => el.classList.contains('has-mobile-drawer')), true, 'JS mount enables .has-mobile-drawer on Explorer');
        check(await mp.locator('.lle-mobile-bar').isVisible(), true, 'Mobile sticky summary bar is visible at 390px with JS on');
        const drawerHiddenBefore = await mp.locator('#lle-filter-drawer').evaluate(el => getComputedStyle(el).visibility === 'hidden');
        check(drawerHiddenBefore, true, 'Filter drawer starts collapsed off-canvas before open');

        await mp.locator('[data-lle-drawer-open]').click();
        check(await mp.locator('#lle').evaluate(el => el.classList.contains('is-drawer-open')), true, 'Clicking Filters opens mobile drawer');
        check(await mp.locator('[data-lle-drawer-open]').getAttribute('aria-expanded'), 'true', 'Open drawer updates aria-expanded="true"');
        const drawerGeom = await mp.locator('#lle-filter-drawer').evaluate(el => ({
            vis: getComputedStyle(el).visibility,
            radius: getComputedStyle(el).borderRadius,
            overflow: document.documentElement.scrollWidth <= window.innerWidth + 1,
        }));
        check(drawerGeom, { vis: 'visible', radius: '0px', overflow: true }, 'Open mobile drawer is visible, strictly 0px square, and causes zero horizontal overflow');

        await mp.locator('#lle-filter-drawer select[name="category"]').selectOption('best-picture');
        await mp.waitForURL('**/?category=best-picture');
        check(await mp.locator('.lle-mobile-bar__btn').textContent(), 'Filters (1)', 'Selecting a filter inside the drawer updates active filter count');
        await mp.keyboard.press('Escape');
        check(await mp.locator('#lle').evaluate(el => el.classList.contains('is-drawer-open')), false, 'Escape closes mobile filter drawer');
        check(await mp.locator('[data-lle-drawer-open]').getAttribute('aria-expanded'), 'false', 'Closing drawer resets aria-expanded="false"');

        // Teardown removes .has-mobile-drawer and clears any scroll lock.
        await mp.locator('[data-lle-drawer-open]').click();
        await mp.evaluate(() => window.dispatchEvent(new CustomEvent('lunara:page:teardown', { detail: { root: document.querySelector('#main') } })));
        const afterTeardown = await mp.evaluate(() => ({
            hasDrawer: document.querySelector('#lle').classList.contains('has-mobile-drawer'),
            isOpen: document.querySelector('#lle').classList.contains('is-drawer-open'),
            bodyOverflow: document.body.style.overflow,
        }));
        check(afterTeardown, { hasDrawer: false, isOpen: false, bodyOverflow: '' }, 'Swup teardown removes drawer classes and restores body overflow');
        check(errors, [], 'Mobile drawer flow raises no browser errors');
        await mp.close();

        // Zero-JS fallback at 320px and 390px: filters stay visible in-flow, mobile bar stays hidden!
        for (const width of [320, 390]) {
            const nojsCtx = await browser.newContext({ javaScriptEnabled: false, viewport: { width, height: 844 } });
            const nojsPage = await nojsCtx.newPage();
            await nojsPage.goto(`${origin}/oscars/explore/`);
            const state = await nojsPage.evaluate(() => ({
                mobileBarDisplay: getComputedStyle(document.querySelector('.lle-mobile-bar')).display,
                selectVisible: document.querySelector('select[name="category"]').getBoundingClientRect().height >= 44,
                noOverflow: document.documentElement.scrollWidth <= window.innerWidth + 1,
            }));
            check(state, { mobileBarDisplay: 'none', selectVisible: true, noOverflow: true }, `Zero-JS Explorer at ${width}px keeps filters open in-flow with zero overflow`);
            await nojsCtx.close();
        }

        // 4. Regressions: off-origin URL rejection, malformed/500 search resilience, q-strip on compare, and resize drawer unlock.
        const rp = await browser.newPage({ viewport: { width: 390, height: 844 } });
        const rErrors = []; rp.on('pageerror', e => rErrors.push(e.message));
        await rp.goto(`${origin}/oscars/explore/?entity=nm0000658&q=titanic`);
        await rp.locator('#lle-q').fill('nullitem');
        await rp.waitForSelector('#lle-suggest [role="option"]');
        check(await rp.locator('#lle-suggest [role="option"]').count(), 1, 'Null suggestion entry is filtered cleanly without throwing');
        await rp.locator('#lle-q').fill('broken');
        await rp.waitForTimeout(320);
        check(await rp.locator('#lle-suggest').isVisible(), false, 'HTTP 500 non-JSON search closes stale typeahead listbox cleanly');
        await rp.locator('#lle-q').fill('eviltest');
        await rp.waitForSelector('#lle-suggest [role="option"]');
        await rp.locator('#lle-suggest [role="option"]').first().dispatchEvent('mousedown');
        await rp.waitForURL(u => u.origin === origin && u.searchParams.get('entity') === 'tt0120338');
        check(new URL(rp.url()).origin, origin, 'Off-origin /search result URL falls back safely to same-origin Explorer URL');

        // Verify q is stripped when adding to compare.
        await rp.goto(`${origin}/oscars/explore/?entity=nm0000658&q=streep`);
        await rp.locator('[data-lle-compare-add]').click();
        await rp.locator('#lle-q').fill('disney');
        await rp.waitForSelector('#lle-suggest [role="option"]');
        await rp.locator('#lle-suggest [role="option"]').nth(1).dispatchEvent('mousedown');
        await rp.waitForURL(u => u.searchParams.get('entity') === 'nm0000370,nm0000658' && u.searchParams.get('compare') === '1' && !u.searchParams.has('q'));

        // Verify desktop resize closes mobile filter drawer and restores body overflow.
        await rp.goto(`${origin}/oscars/explore/`);
        await rp.locator('#lle-q').fill('disney');
        await rp.waitForSelector('#lle-suggest [role="option"]');
        await rp.locator('[data-lle-drawer-open]').dispatchEvent('click');
        check(await rp.locator('#lle-suggest').isVisible(), false, 'Opening mobile drawer closes active typeahead listbox');
        await rp.setViewportSize({ width: 1280, height: 844 });
        await rp.waitForFunction(() => !document.querySelector('#lle').classList.contains('is-drawer-open'));
        check(await rp.evaluate(() => document.body.style.overflow), '', 'Resizing from mobile to desktop auto-closes drawer and restores body overflow');
        check(rErrors, [], 'M3 browser regression flows raise zero pageerrors');
        await rp.close();

        console.log(`Explorer Phase 3 browser runtime passed: ${checks} checks.`);
    } finally {
        await browser.close();
        server.closeAllConnections();
        await new Promise(resolve => server.close(resolve));
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
    server.closeAllConnections();
    server.close();
});
