/* The ceremony page in a real browser: envelope mode hides every winner until its
 * envelope opens, and the links of a ballot card never cover its words. The page
 * is the real template, the script and the stylesheets are the shipped files. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { after, before, describe, test } = require('node:test');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright-core');

const root = path.resolve(__dirname, '..');
const fixture = (...args) => execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'fixtures/ledger-routes.php'), ...args], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const css = [...JSON.parse(fixture('stylesheets', 'hub')), 'assets/css/ledger-motion.css', 'assets/css/ceremony-dossier.css', 'assets/css/hub-polish.css'].map(read).join('\n');
const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3}button,input,select{font:inherit}${css}</style></head><body class="aat-shell-page"><main class="aat-container">${fixture('ceremony', 'latest')}</main><script>${read('assets/js/ceremony-dossier.js')}</script></body></html>`;

let browser;
before(async () => { browser = await chromium.launch({ headless: true, ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}) }); });
after(() => browser.close());

async function open(width) {
    const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
    await page.route('**/*', route => route.request().isNavigationRequest()
        ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: html })
        : route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"/>' }));
    await page.goto('https://example.test/oscars/ceremony/98/');
    return page;
}

/** What the ballot says, and which visible words outside it give a winner away: a winning film, or a count such as 4W. */
const state = page => page.evaluate(() => {
    const seen = node => node.getClientRects().length > 0;
    const rows = Array.from(document.querySelectorAll('.aat-ceremony-ballot-row.is-winner'));
    const films = Array.from(new Set(rows.map(row => row.dataset.rowFilm))).filter(Boolean);
    const words = document.createTreeWalker(document.querySelector('.aat-ceremony-dossier'), NodeFilter.SHOW_TEXT);
    const says = [];
    while (words.nextNode()) {
        const node = words.currentNode.parentElement;
        const text = words.currentNode.data.toLowerCase();
        if (!seen(node) || node.closest('script, .aat-ceremony-ballot-row')) continue;
        // The film buttons and the related reviews name winners and losers alike, so a name there tells nothing.
        if (/\b\d+w\b/.test(text) || (films.some(film => text.includes(film)) && !node.closest('[data-ceremony-film], .aat-related-reviews-section'))) says.push(`${node.className || node.tagName}: ${text.trim().slice(0, 50)}`);
    }
    return {
        winners: rows.length,
        sealed: rows.filter(row => row.querySelector('.aat-envelope-seal') && seen(row.querySelector('.aat-envelope-seal'))).length,
        tally: document.querySelector('[data-ceremony-envelope-tally]').textContent.trim(),
        says,
        parts: Array.from(document.querySelectorAll('.aat-ceremony-dossier > *')).filter(seen).length,
        top: Math.round(document.querySelector('[data-ceremony-ballot-groups]').getBoundingClientRect().top),
        atTop: window.scrollY === 0
    };
});

describe('ceremony page', { concurrency: 3 }, () => {
    test('envelope mode hides every winner, counts one envelope for each and gives the page back', async () => {
        const page = await open(1280);
        await page.locator('[data-ceremony-envelope-mode]').scrollIntoViewIfNeeded();
        const start = await state(page);
        assert.ok(start.winners > 3 && start.says.length > 3, 'The page must name its winners before the game');

        await page.click('[data-ceremony-envelope-mode]');
        const closed = await state(page);
        assert.deepEqual(closed.says, [], 'No other part of the page may give a winner away');
        assert.equal(closed.sealed, start.winners);
        assert.equal(closed.tally, `0 / ${start.winners} opened`);
        // With less above it the ballot can only move when the page is already at its top.
        assert.ok(Math.abs(closed.top - start.top) <= 1 || closed.atTop, `The ballot moved ${closed.top - start.top}px`);

        await page.locator('.aat-envelope-seal').first().click();
        const one = await state(page);
        assert.equal(one.tally, `1 / ${start.winners} opened`);
        assert.equal(one.sealed, start.winners - 1);
        assert.deepEqual(one.says, []);

        await page.click('[data-ceremony-envelope-reveal-all]');
        const all = await state(page);
        assert.equal(all.tally, `${start.winners} / ${start.winners} opened`);
        assert.equal(all.parts, start.parts, 'The whole page must come back after the last envelope');
        assert.ok(Math.abs(all.top - one.top) <= 1, `The ballot moved ${all.top - one.top}px`);

        await page.click('[data-ceremony-envelope-mode]');
        assert.equal((await state(page)).parts, start.parts);
        await page.close();
    });

    for (const width of [390, 1000, 1440]) {
        test(`the links of a ballot card stand clear of its words at ${width}px`, async () => {
            const page = await open(width);
            const covered = await page.evaluate(() => Array.from(document.querySelectorAll('.aat-ceremony-ballot-row')).filter(row => {
                const boxes = selector => Array.from(row.querySelectorAll(selector)).map(node => node.getBoundingClientRect()).filter(box => box.width);
                return boxes('.aat-ceremony-ballot-copy *').some(a => boxes('.aat-ceremony-ballot-actions > *').some(b => a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1));
            }).map(row => row.textContent.replace(/\s+/g, ' ').trim().slice(0, 60)));
            assert.deepEqual(covered, []);
            await page.close();
        });
    }
});
