const assertSquareSurfaces = require('./tools/assert-square-surfaces.cjs');
/* Computed presentation contracts. The component fixtures stress the template class
 * combinations without pretending to be a full WordPress site. The Explorer has its own
 * test, tests/ledger-explorer-browser.js. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { chromium } = require('playwright-core');
const root = path.resolve(__dirname, '..');
const output = process.env.LEDGER_VISUAL_OUTPUT || path.join(os.tmpdir(), 'lunara-ledger-editorial');
const assets = ['ledger-base', 'ledger-table', 'ballot'];
const css = assets.map(name => fs.readFileSync(path.join(root, 'assets/css', `${name}.css`), 'utf8')).join('\n');
const tracker = `<main class="aat-container aat-tracker-v2"><h1>Awards tracker</h1><div class="aat-tracker-season-selector"><label for="season">Season</label><select id="season" class="aat-tracker-season-select"><option>99th Academy Awards, 2027</option></select></div><div class="aat-tracker-tabs"><button class="aat-tracker-tab active">Predictions</button><button class="aat-tracker-tab">Watchlist</button></div><section class="aat-tracker-category"><h2 class="aat-tracker-category-title">Best Picture</h2><div class="aat-tracker-picks"><article class="aat-tracker-pick"><div class="aat-tracker-poster">Film</div><div><a class="aat-tracker-pick-title" href="#film">The complete title of a future film, without truncation</a><p class="aat-tracker-panel-kicker">The reasoning stays readable.</p></div></article></div></section></main>`;
const fixtures = { tracker };
const surfaces = '.aat-tracker-category,.aat-tracker-pick';

(async () => {
 fs.mkdirSync(output, { recursive: true });
 const browser = await chromium.launch({ headless: true, ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}) });
 let checks = 0;
 try {
  for (const width of [320, 390, 768, 1440]) {
   const context = await browser.newContext({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
   const page = await context.newPage();
   await page.route('**/*', route => route.request().resourceType()==='image'
     ? route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="200" height="300"><rect width="200" height="300" fill="#142a3d"/><path d="M0 200L200 70V300H0Z" fill="#29465a"/></svg>'})
     : route.abort());
   for (const [name, html] of Object.entries(fixtures)) {
    await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>html{font-size:16px}body{margin:0;background:#0a1520;color:#e6eef7;font-family:Georgia,serif}*,*::before,*::after{box-sizing:border-box}a{color:#eadbb3}button,input,select{font:inherit}${css}</style></head><body>${html}</body></html>`);
    await assertSquareSurfaces(page, `${name} at ${width}px`); checks++;
    const measured = await page.evaluate(surfaces => {
      const bad = [], detail = el => `${el.className || el.tagName}: ${el.textContent.slice(0,60)}`;
      for (const el of document.querySelectorAll(surfaces)) {
       const s = getComputedStyle(el);
       if (s.backgroundImage !== 'none' || s.boxShadow !== 'none' || parseFloat(s.borderLeftWidth)>1) bad.push(`ornament ${detail(el)}`);
       if(s.opacity==='0'||s.visibility==='hidden')bad.push(`hidden record ${detail(el)}`);
      }
      for(const el of document.querySelectorAll('.aat-tracker-tab')){
       if(el.getBoundingClientRect().height<44)bad.push(`small control ${detail(el)}`);
      }
      if(document.documentElement.scrollWidth>innerWidth+1)bad.push(`page overflow ${document.documentElement.scrollWidth}/${innerWidth}`);
      return bad;
    }, surfaces);
    assert.deepEqual(measured, [], `${name} at ${width}px`); checks++;
    if(width===390||width===1440)await page.screenshot({path:path.join(output,`${name}-${width}.png`),fullPage:true});
   }
   await context.close();
  }
 }finally{await browser.close()}
 console.log(`Ledger editorial browser passed: ${checks} checks; screenshots ${output}`);
})().catch(error=>{console.error(error);process.exit(1)});
