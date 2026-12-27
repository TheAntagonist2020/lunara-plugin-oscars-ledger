'use strict';
// Pages get the small copies of the stylesheets (tests/tools/build-css.cjs). The browser must read the same rules in both.
const fs = require('node:fs'), assert = require('node:assert/strict');
const { chromium } = require('playwright-core');
const { copies, old, small } = require('./tools/build-css.cjs');

/** The browser keeps the text of a value with var() as it is written. */
const plain = rule => rule.replace(/\s*([,()])\s*/g, '$1').replace(/\s+/g, ' ');

(async () => {
    assert.deepEqual(old(), [], 'Run: node tests/tools/build-css.cjs');
    const executablePath = process.env.LUNARA_BROWSER_EXECUTABLE || process.env.CHROME_PATH || ['C:/Program Files/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(fs.existsSync);
    const browser = await chromium.launch({ headless: true, ...(executablePath ? { executablePath } : {}) });
    try {
        const page = await browser.newPage();
        const rules = css => page.evaluate(css => {
            const sheet = new CSSStyleSheet();
            sheet.replaceSync(css);
            return [...sheet.cssRules].map(rule => rule.cssText);
        }, css);
        let count = 0;
        for (const { name, source, text } of copies()) {
            const wanted = await rules(fs.readFileSync(source, 'utf8'));
            assert.ok(wanted.length > 5, `${name} has rules`);
            assert.deepEqual((await rules(text)).map(plain), wanted.map(plain), `${name} and its copy have the same rules`);
            count += wanted.length;
        }
        const hard = `/* { */ .a > .b , .c:hover::before { content : "a ; } /* b */  c" ; color: red; } @media (min-width: 600px) and (hover: hover) { .d :not( .e ) { background: url(data:image/png;base64,AA==) , linear-gradient( to right , rgba( 0 , 0 , 0 , .5 ) , #fff ) ; width: calc( 100% - 2px ) ; --x: 1px ;; } }`;
        assert.deepEqual(await rules(small(hard)), await rules(hard), 'Strings, addresses and calculations stay');
        console.log(`Small stylesheets: ${count} rules in ${copies().length} files are the same.`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
