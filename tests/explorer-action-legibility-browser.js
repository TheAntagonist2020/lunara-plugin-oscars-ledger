/* Explorer actions stay readable and tappable when the Theme's global link rule
 * (body:not(.wp-admin) a:not(…)… { color: gold !important }) is on the page. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright-core');

const css = fs.readFileSync(path.join(__dirname, '../assets/css/ledger-explorer.css'), 'utf8');
const themeLinkRule = 'body:not(.wp-admin) a:not(.button):not(.wp-block-button__link):not(.lunara-button)'
    + ':not(.lunara-button-ghost):not(.lunara-btn):not(.aat-btn){color:#e0c481!important}';

const html = `<!doctype html><style>button{background:none;padding:0}</style><style>${css}</style><style>${themeLinkRule}</style>
<body><div class="lle"><nav class="lle-try lle-presets"><a class="lle-preset" href="#a">Big Five Winners</a>
<button type="button" class="lle-preset lle-preset--duel">Random Iconic Duel</button></nav>
<a class="lle-tl__action is-primary" href="#b">Filter Explorer</a></div></body>`;

function audit(selector) {
    const el = document.querySelector(selector);
    const style = getComputedStyle(el);
    const lum = value => {
        const [r, g, b] = value.match(/[\d.]+/g).slice(0, 3).map(n => n / 255)
            .map(n => (n <= 0.03928 ? n / 12.92 : ((n + 0.055) / 1.055) ** 2.4));
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };
    const [hi, lo] = [lum(style.color), lum(style.backgroundColor)].sort((a, b) => b - a);
    return {
        ratio: (hi + 0.05) / (lo + 0.05),
        height: el.getBoundingClientRect().height,
        border: style.borderTopWidth + ' ' + style.borderTopStyle,
        padding: style.paddingLeft,
        radius: style.borderTopLeftRadius,
    };
}

(async () => {
    const browser = await chromium.launch({ headless: true, ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}) });
    try {
        const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });
        await page.setContent(html);

        const primary = '.lle-tl__action.is-primary';
        const rest = await page.evaluate(audit, primary);
        assert.ok(rest.ratio >= 4.5, `Gold Explorer action needs dark ink (contrast ${rest.ratio.toFixed(2)})`);
        await page.hover(primary);
        const hover = await page.evaluate(audit, primary);
        assert.ok(hover.ratio >= 4.5, `Gold Explorer action needs dark ink on hover (contrast ${hover.ratio.toFixed(2)})`);

        const duel = await page.evaluate(audit, '.lle-preset--duel');
        const link = await page.evaluate(audit, 'a.lle-preset');
        assert.ok(duel.height >= 44, `Random Iconic Duel tap target is ${duel.height}px`);
        assert.equal(duel.border, link.border);
        assert.equal(duel.padding, link.padding);
        assert.equal(duel.radius, '0px');
        console.log('Explorer action legibility: ok');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
